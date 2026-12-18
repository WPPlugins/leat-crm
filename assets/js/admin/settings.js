/**
 * Leat Settings Alpine.js component.
 *
 * Renders a tab-based settings UI for the Leat WordPress plugin admin page.
 * Reads from and writes to the /wp-json/leat/v1/settings REST endpoint.
 *
 * Depends on:
 *   - window.leat.api_root_url  — WP REST root URL (set by ScriptLocalization)
 *   - window.leat.nonce         — wp_rest nonce
 *   - window.leat_admin.all_languages — configured site language codes
 *   - window.leat_admin.api_key_set   — whether an API key is saved
 *   - window.leat_admin.adjust_unconfirmed_message — translated "may still have gone through" text
 *   - window.leat_admin.i18n — the other translated strings this script shows
 * @module settings
 */

'use strict';

// ─── Typedefs ────────────────────────────────────────────────────────────────

/**
 * A single option entry used in select and checkboxes fields.
 * @typedef {object} SettingOption
 * @property {string} label - Human-readable option label.
 * @property {string} [tooltip] - Optional tooltip for the option.
 */

/**
 * A single setting definition as returned by GET /leat/v1/settings.
 * @typedef {object} SettingDefinition
 * @property {string} id - Setting identifier (without leat_ prefix).
 * @property {string} type - Field type: 'switch'|'text'|'select'|'checkboxes'|'translatable_text'.
 * @property {string} tab - Tab slug this setting belongs to.
 * @property {string} label - Human-readable label.
 * @property {string} [description] - HTML description shown below the field.
 * @property {string} [tooltip] - Short tooltip shown on hover.
 * @property {unknown} value - Current value. Shape depends on type. The API key is always masked.
 * @property {boolean} [is_set] - API key only: whether a key is saved.
 * @property {boolean} [read_only] - API key only: true when the key is defined in wp-config.php.
 * @property {unknown} default - Default value.
 * @property {Record<string, SettingOption>} [options] - Available options for select/checkboxes.
 */

/**
 * A normalised option entry for rendering in a <select> or checkbox group.
 * @typedef {object} NormalisedOption
 * @property {string} value - Option value.
 * @property {string} label - Option label.
 */

/**
 * A settings section within a tab.
 * @typedef {object} SectionDef
 * @property {string} id - Section slug.
 * @property {string} title - Section heading.
 * @property {string} description - One-line description shown under the heading.
 * @property {'main'|'aside'} placement - Column this section belongs to.
 * @property {string[]} fields - Setting IDs, in order.
 * @property {boolean} [collapsed] - Whether the card starts collapsed.
 * @property {string} [badge] - 'connected' shows a green Connected badge.
 */

/**
 * Tab definition used in the sidebar.
 * @typedef {object} TabDef
 * @property {string} id - Tab slug.
 * @property {string} label - Human-readable tab label.
 * @property {string} icon - Lucide icon name.
 * @property {string} group - Sidebar group id ('' for the ungrouped top).
 * @property {Array<{id: string, label: string, sections: SectionDef[], custom: string, report: boolean}>} views - The page's views (its tabs).
 * @property {string} description - Short description shown in the page header.
 */

/**
 * Field-keyed server-side validation error map.
 * @typedef {Record<string, string>} FieldErrors
 */

/**
 * Top-level state shape for the leatSettings Alpine component.
 * @typedef {object} SettingsState
 * @property {string} activeTab - Currently active tab slug.
 * @property {boolean} loading - True while fetching settings.
 * @property {boolean} saving - True while saving settings.
 * @property {boolean} saved - True for 3 s after a successful save.
 * @property {string|null} error - Global error message, or null.
 * @property {FieldErrors} fieldErrors - Per-field error messages from the server.
 * @property {Record<string, SettingDefinition>} defs - All setting definitions keyed by ID.
 * @property {Record<string, unknown>} fields - Mutable copy of current values keyed by ID.
 * @property {string[]} langs - Available language codes (including 'default').
 * @property {string} activeLang - Currently active language tab for translatable fields.
 * @property {TabDef[]} tabs - Static sidebar tab definitions.
 */

// ─── Helpers ─────────────────────────────────────────────────────────────────

/**
 * Returns the REST base URL (with trailing slash) from window.leat.
 * @returns {string} Absolute REST base URL.
 */
const getRestUrl = () => {
	const base = ( window.leat && window.leat.api_root_url ) ? window.leat.api_root_url : '/wp-json/';
	return base.endsWith( '/' ) ? base : base + '/';
};

/**
 * Masks an API key the way the server does, so a just-saved key is not kept in
 * the page. Cosmetic only: the server treats any value containing the mask
 * character as "unchanged".
 * @param {string} apiKey - The API key.
 * @returns {string} The masked key.
 */
const maskApiKey = ( apiKey ) => ( apiKey ? '\u2022'.repeat( 8 ) + ( apiKey.length >= 12 ? apiKey.slice( -4 ) : '' ) : '' );

/**
 * Returns the wp_rest nonce string from window.leat.
 * @returns {string} WP REST nonce.
 */
const getNonce = () => ( window.leat && window.leat.nonce ) ? window.leat.nonce : '';

/**
 * A translated admin string from leat_admin.i18n, or the English fallback.
 * @param {string} key - Key in leat_admin.i18n.
 * @param {string} fallback - English text.
 * @returns {string} The text to show.
 */
const adminText = ( key, fallback ) => {
	const strings = ( window.leat_admin && window.leat_admin.i18n ) || {};
	return typeof strings[ key ] === 'string' && strings[ key ] ? strings[ key ] : fallback;
};

/**
 * A set-up step's translated title or description from leat_admin.i18n.onboardingSteps, or the English fallback.
 * @param {string} id - Step id.
 * @param {'title'|'description'} field - Which text.
 * @param {string} fallback - English text.
 * @returns {string} The text to show.
 */
const stepText = ( id, field, fallback ) => {
	const steps = ( window.leat_admin && window.leat_admin.i18n && window.leat_admin.i18n.onboardingSteps ) || {};
	const text = steps[ id ] && steps[ id ][ field ];
	return typeof text === 'string' && text ? text : fallback;
};

/**
 * What to tell the admin when a points adjustment may have gone through unconfirmed.
 * Translated in PHP (window.leat_admin.adjust_unconfirmed_message), with this as the fallback.
 * @returns {string} The message.
 */
const adjustUnconfirmedMessage = () => ( window.leat_admin && window.leat_admin.adjust_unconfirmed_message )
	? window.leat_admin.adjust_unconfirmed_message
	: 'Leat did not confirm this adjustment, so it may still have gone through. Check the customer\'s points balance and activity before you try again.';

/**
 * Formats an ISO date-time from the Customers list in the admin's locale.
 * @param {string} iso - ISO 8601 date-time.
 * @returns {string} Localized date and time, or '' when invalid.
 */
const formatCustomerDate = ( iso ) => {
	const date = new Date( iso );
	return Number.isNaN( date.getTime() ) ? '' : date.toLocaleString( undefined, { dateStyle: 'medium', timeStyle: 'short' } );
};

/**
 * Returns the configured language codes (always includes 'default').
 * @returns {string[]} Array of language codes starting with 'default'.
 */
const getSiteLangs = () => {
	const extra = ( window.leat_admin && Array.isArray( window.leat_admin.all_languages ) )
		? window.leat_admin.all_languages
		: [];
	return [ 'default', ...extra.filter( ( l ) => l !== 'default' ) ];
};

// ─── Component ───────────────────────────────────────────────────────────────

/**
 * Creates the leatSettings Alpine.js component data object.
 * @returns {SettingsState & object} Alpine component data with state and action methods.
 */
const leatSettings = () => ( {

	// ── Static configuration ──────────────────────────────────────────────

	/**
	 * Pages in sidebar order, from PHP (AdminNavigation), so their labels are translated and the
	 * report views a user may not see are already left out. Each page has one or more views
	 * (its tabs); a view lists its settings sections and any hand-built markup.
	 * @type {TabDef[]}
	 */
	tabs: ( window.leat_admin && window.leat_admin.navigation && window.leat_admin.navigation.pages ) || [],

	/** @type {Array<{id:string,label:string}>} Sidebar groups, in order. */
	navGroups: ( window.leat_admin && window.leat_admin.navigation && window.leat_admin.navigation.groups ) || [],

	/** @type {Record<string,string>} Old tab id => "page" or "page/view"; old links keep working. */
	tabAliases: ( window.leat_admin && window.leat_admin.navigation && window.leat_admin.navigation.aliases ) || {},

	// ── Runtime state ─────────────────────────────────────────────────────

	activeTab: 'home',
	/** @type {string} The open view (tab) of the active page; '' when the page has no tabs. */
	activeSub: '',
	/** @type {boolean} Whether the hashchange listener is installed. */
	_routeListener: false,
	/** @type {Record<string, boolean>} Collapsed sections the admin opened, by section id. */
	openSections: {},
	/** @type {boolean} Whether a completed set-up checklist is shown again on Home. */
	onboardingReview: false,
	loading: true,
	saving: false,
	saved: false,
	disconnecting: false,
	/** @type {string|null} */
	error: null,
	/** @type {FieldErrors} */
	fieldErrors: {},
	/** @type {Record<string, SettingDefinition>} */
	defs: {},
	/** @type {Record<string, unknown>} */
	fields: {},
	/** @type {string[]} */
	langs: [ 'default' ],
	activeLang: 'default',

	// ── API Key state ─────────────────────────────────────────────────
	showApiKey: false,
	/** The masked key the page was rendered with; the field holds this until it is edited. */
	apiKeyMasked: '',

	// ── Shops state ───────────────────────────────────────────────────
	/** @type {Array<{uuid:string,name:string}>} */
	shops: [],
	shopsLoading: false,
	shopsError: null,

	// ── Webhook state ─────────────────────────────────────────────────
	/** @type {Array<{name:string,url:string,status:string,event_type:string}>} */
	webhooks: [],
	previousAddressWebhooks: [],
	webhookConflicts: [],
	webhookTakeOverBusy: false,
	webhookTakeOverError: null,
	previousAddressRemoving: false,
	previousAddressRemoveError: null,
	/** @type {Record<string,{name:string,event_type:string}>} */
	requiredWebhooks: {},
	webhooksLoading: false,
	webhooksSyncing: false,
	webhookSyncError: null,
	webhookSyncSuccess: false,

	// ── Earn Rules state ──────────────────────────────────────────────
	/** @type {Array} */
	earnRules: [],
	earnRulesLoading: false,
	earnRulesSaving: false,
	earnRuleSaved: false,
	/** @type {object|null} */
	activeEarnRule: null,
	earnRuleError: null,
	earnRuleSaveMenuOpen: false,

	// ── Earn rule icon picker state (WordPress 7.1+ icon registry) ────
	earnRuleIconsSupported: !! window.leat_admin?.earn_rule_icons_supported,
	earnRuleIconPickerOpen: false,
	/** @type {Array<{slug: string, label: string}>} */
	earnRuleIconCollections: [],
	/** @type {Array<{name: string, label: string, content: string, collection: string}>} */
	earnRuleIcons: [],
	earnRuleIconsLoaded: false,
	earnRuleIconsLoading: false,
	earnRuleIconsError: null,
	earnRuleIconSearch: '',
	earnRuleIconCollection: '',
	earnRuleIconUploading: false,
	earnRuleIconUploadError: null,

	// Leat tiers offered in the earn rule editor's Tiers field.
	earnRuleTiers: [],
	earnRuleTiersLoaded: false,
	earnRuleTiersLoading: false,
	earnRuleTiersError: null,

	// ── Create Earn Rule dialog state ────────────────────────────────
	earnRuleDialogOpen: false,
	earnRuleNewTitle: '',
	earnRuleNewType: 'PLACE_ORDER',
	earnRuleCreating: false,
	earnRuleCreateError: '',
	earnRuleTypes: [
		{ label: 'Like on Facebook', value: 'LIKE_ON_FACEBOOK' },
		{ label: 'Follow on TikTok', value: 'FOLLOW_ON_TIKTOK' },
		{ label: 'Follow on Instagram', value: 'FOLLOW_ON_INSTAGRAM' },
		{ label: 'Place an order', value: 'PLACE_ORDER' },
		{ label: 'Create an account', value: 'CREATE_ACCOUNT' },
		{ label: 'Add your birthday', value: 'CELEBRATE_BIRTHDAY' },
		{ label: 'Follow on X (Twitter)', value: 'FOLLOW_ON_X' },
		{ label: 'Visit a link', value: 'VISIT_LINK' },
		{ label: 'Sign up for newsletter', value: 'NEWSLETTER_SIGNUP' },
		{ label: 'Custom event', value: 'CUSTOM_EVENT' },
	],

	// ── Spend Rules state ─────────────────────────────────────────────
	/** @type {Array} */
	spendRules: [],
	spendRulesLoading: false,
	spendRulesSaving: false,
	spendRuleSaved: false,
	/** @type {object|null} */
	activeSpendRule: null,
	spendRuleError: null,
	spendRuleSaveMenuOpen: false,
	spendRulesSyncing: false,
	spendRulesSyncSuccess: false,
	// Leat gift card programs for store credit and gift card rewards (null until loaded).
	/** @type {Array|null} */
	spendRuleGiftcardPrograms: null,
	spendRuleGiftcardProgramsLoading: false,
	spendRuleGiftcardProgramsError: null,

	// ── Promotions state ──────────────────────────────────────────────
	/** @type {Array} */
	promotionRules: [],
	promotionRulesLoading: false,
	promotionRulesSaving: false,
	promotionRuleSaved: false,
	promotionRulesSyncing: false,
	promotionRulesSyncSuccess: false,
	/** @type {object|null} */
	activePromotionRule: null,
	promotionRuleError: null,

	// ── Customers ─────────────────────────────────────────────────────────
	customers: [],
	customersLoading: false,
	customersError: null,
	customersSearch: '',
	customersPage: 1,
	customersTotalPages: 1,
	customersSearchTimer: null,
	customersTier: '',            // tier UUID of the active tab; '' = All
	customersTiers: [],           // [{ uuid, name }] from the list response
	customersLoyalty: null,       // { leat_available, refreshing, refreshed_at, refresh_failed }
	customersListVersion: 0,      // drops list responses older than the latest request
	selectedCustomer: null,       // detail payload { state, customer }
	customerDetailLoading: false,
	customerRequestVersion: 0,    // invalidates in-flight detail data when the selection changes
	activities: [],
	activitiesPage: 1,
	activitiesHasMore: false,
	activitiesLoading: false,
	customerGiftcards: { purchased: [], redeemed: [] },
	customerGiftcardsLoading: false,
	adjustModalOpen: false,
	adjustAmount: '',
	adjustBusy: false,
	adjustError: null,
	adjustConfirmOverdraw: false,   // must be checked to submit a below-zero adjustment
	unconfirmedAwardBusy: false,    // clearing an unconfirmed earn rule award
	unconfirmedAwardError: null,
	customerCopied: null,           // key of the most recently copied action, for transient "Copied!" feedback
	customerCopiedTimer: null,
	customerCopyMenuOpen: false,    // "Copy" actions dropdown
	customerOpenMenuOpen: false,    // "Open link" actions dropdown
	// Reward refunds (detail view activity rows).
	rewardRefunds: {},              // reward reception uuid → refund state from /reward-refunds
	rewardRefundDialog: null,       // { uuid, credits, coupon } while the confirmation is open
	rewardRefundBusy: false,
	rewardRefundError: null,
	rewardRefundNotice: null,       // { type: 'success'|'error', message } after a refund attempt
	rewardRefundChecking: null,     // reception uuid whose unconfirmed refund is being checked again

	// ── Analytics (assets/js/admin/analytics.js) ──────────────────────────
	...( window.leatAnalytics ? window.leatAnalytics.createState() : {} ),

	// ── Gift card overviews (assets/js/admin/giftcards.js) ────────────────
	...( window.leatGiftcards ? window.leatGiftcards.createState() : {} ),

	// ── Promotion stats (assets/js/admin/promotion-stats.js) ──────────────
	...( window.leatPromotionStats ? window.leatPromotionStats.createState() : {} ),

	// ── Product / Category search state ──────────────────────────────
	/** @type {Array<{id:number,title:string}>} */
	productSearchResults: [],
	productSearchLoading: false,
	productSearchTerm: '',
	/** @type {number|null} */
	_productSearchTimeout: null,

	/** @type {Array<{id:number,title:string}>} */
	categorySearchResults: [],
	categorySearchLoading: false,
	categorySearchTerm: '',
	/** @type {number|null} */
	_categorySearchTimeout: null,

	/** @type {Record<string,{id:number,title:string}>} */
	productCache: {},
	/** @type {Record<string,{id:number,title:string}>} */
	categoryCache: {},

	// ── Voucher sync status (per promotion rule) ─────────────────────
	/** @type {object|null} Sync status from GET /leat/v1/admin/sync?service=vouchers&id={ruleId} */
	voucherSyncStatus: null,
	voucherSyncStatusLoading: false,
	vouchersSyncing: false,
	vouchersSyncSuccess: false,
	voucherSyncError: null,
	/** @type {number|null} Polling interval ID for voucher sync */
	_voucherPollInterval: null,

	// ── Onboarding state ─────────────────────────────────────────────
	/** @type {string|null} Current expanded onboarding step ID, or null */
	onboardingExpandedStep: null,
	/** @type {boolean} */
	onboardingHasAccount: null,
	/** @type {string} */
	onboardingApiKey: '',
	/** @type {boolean} */
	onboardingConnecting: false,
	/** @type {string|null} */
	onboardingConnectError: null,
	/** @type {string} */
	onboardingSelectedShop: '',
	/** @type {boolean} */
	onboardingChangingShop: false,
	/** @type {boolean} */
	onboardingCreatingPage: false,
	/** @type {{page_id:number,edit_url:string,view_url:string}|null} */
	onboardingLoyaltyPage: null,
	/** @type {string} */
	onboardingGiftcardType: 'simple',
	/** @type {number[]} */
	onboardingGiftcardPrices: [25],
	/** @type {number|null} */
	onboardingGiftcardMinPrice: null,
	/** @type {number|null} */
	onboardingGiftcardMaxPrice: null,
	/** @type {number|null} */
	onboardingGiftcardStep: null,
	/** @type {string} */
	onboardingGiftcardProgramUuid: '',
	/** @type {Array<{uuid:string,name:string}>} */
	onboardingGiftcardPrograms: [],
	/** @type {boolean} */
	onboardingProgramsLoading: false,
	/** @type {boolean} */
	onboardingCreatingProduct: false,
	/** @type {{product_id:number,edit_url:string}|null} */
	onboardingGiftcardProduct: null,
	/** @type {string|null} */
	onboardingSavingLoyaltyBehavior: false,
	onboardingGiftcardError: null,
	/** @type {Record<string,boolean>} Checked earn rule types in onboarding */
	onboardingEarnRuleSelections: {
		PLACE_ORDER: true,
		CREATE_ACCOUNT: true,
		CELEBRATE_BIRTHDAY: false,
		LIKE_ON_FACEBOOK: false,
		FOLLOW_ON_INSTAGRAM: false,
		FOLLOW_ON_TIKTOK: false,
	},
	/** @type {boolean} */
	onboardingCreatingEarnRules: false,
	/** @type {string|null} */
	onboardingEarnRulesError: null,

	// ── Lifecycle ─────────────────────────────────────────────────────────

	/**
	 * Initialises the component: restores active tab from URL hash, loads settings.
	 * @returns {void}
	 */
	init() {
		this.langs = getSiteLangs();
		const typeLabels = ( window.leat_admin && window.leat_admin.i18n && window.leat_admin.i18n.earnRuleTypes ) || {};
		this.earnRuleTypes = this.earnRuleTypes.map( ( t ) => ( { ...t, label: typeLabels[ t.value ] || t.label } ) );

		// Another anchor (WordPress's "Skip to main content", another plugin's link) is not a route.
		const routed = this.isRouteHash( window.location.hash );
		const route = this.resolveRoute( routed ? window.location.hash : '' );
		this.activeTab = route.page;
		this.activeSub = route.sub;
		// An old or partial link (#/loyalty, #analytics) shows its canonical address, in place.
		if ( routed && window.location.hash !== this.routeHash( route.page, route.sub ) ) {
			this.replaceHash( this.routeHash( route.page, route.sub ) );
		}
		if ( ! this._routeListener ) {
			this._routeListener = true;
			window.addEventListener( 'hashchange', () => this.onHashChange() );
		}
		this.syncWpSubmenu();

		this.loadSettings();
		if ( this.hasApiKey() ) {
			this.loadShops();
		}
		this.openViewData( false );
		if ( this.analyticsInit ) {
			this.analyticsInit();
		}
		if ( this.gcInit ) {
			this.gcInit();
		}
	},

	// ── Navigation ────────────────────────────────────────────────────────

	/**
	 * Switches the active tab and updates the URL hash.
	 * @param {string} tabId - Tab slug to activate.
	 * @param {boolean} [replace] - Rewrite the current history entry instead of adding one.
	 * @returns {void}
	 */
	setTab( tabId, replace = false ) {
		const route = this.resolveRoute( tabId );
		this.activeTab = route.page;
		this.activeSub = route.sub;
		this.fieldErrors = {};
		this.error = null;
		this.saved = false;
		const hash = this.routeHash( route.page, route.sub );
		if ( window.location.hash !== hash ) {
			if ( replace ) {
				this.replaceHash( hash );
			} else {
				window.location.hash = hash;
			}
		}
		this.openViewData( true );
		this.syncWpSubmenu();
		if ( this.analyticsOnTab ) {
			this.analyticsOnTab( this.activeTab );
		}
		if ( this.gcOnTab ) {
			this.gcOnTab( this.viewKey() );
		}
	},

	/**
	 * Highlights the WordPress submenu item (Leat › Home, Customers, Settings) for the open page.
	 *
	 * WordPress marks the item by page slug, and every shortcut opens the same `page=leat`, so it
	 * always marked Home. The item whose link routes to the open page is marked instead; any other
	 * page keeps Home. Links to other screens (Logs, Content Blocks) are left alone.
	 * @returns {void}
	 */
	syncWpSubmenu() {
		const menu = document.getElementById( 'toplevel_page_leat' );
		if ( ! menu ) {
			return;
		}
		const items = [ ...menu.querySelectorAll( '.wp-submenu li' ) ].filter( ( li ) => li.querySelector( 'a' ) );
		let home = null;
		let match = null;
		for ( const li of items ) {
			const href = li.querySelector( 'a' ).getAttribute( 'href' ) || '';
			if ( ! /[?&]page=leat(?:$|[&#])/.test( href ) ) {
				continue;
			}
			const hashAt = href.indexOf( '#' );
			if ( hashAt === -1 ) {
				home = home || li;
			} else if ( ! match && this.resolveRoute( href.slice( hashAt ) ).page === this.activeTab ) {
				match = li;
			}
		}
		const current = match || home;
		if ( ! current ) {
			return;
		}
		for ( const li of items ) {
			const link = li.querySelector( 'a' );
			if ( ! /[?&]page=leat(?:$|[&#])/.test( link.getAttribute( 'href' ) || '' ) ) {
				continue;
			}
			const on = li === current;
			li.classList.toggle( 'current', on );
			link.classList.toggle( 'current', on );
			if ( on ) {
				link.setAttribute( 'aria-current', 'page' );
			} else {
				link.removeAttribute( 'aria-current' );
			}
		}
	},

	/**
	 * Opens the view a hash points at, unless it is already open: setTab() writing the hash
	 * fires this too, and must not load everything twice.
	 * @returns {void}
	 */
	onHashChange() {
		const hash = window.location.hash;
		// Back to the bare admin.php?page=leat: that address opens Home, so the screen follows it there.
		if ( '' === hash.replace( /^#/, '' ) ) {
			if ( 'home' !== this.activeTab ) {
				this.setTab( 'home', true );
			}
			return;
		}
		if ( ! this.isRouteHash( hash ) ) {
			return;
		}
		const route = this.resolveRoute( hash );
		// An old link (#/webhooks) is rewritten in place, so Back doesn't stop on it a second time.
		const canonical = this.routeHash( route.page, route.sub );
		if ( hash !== canonical ) {
			this.replaceHash( canonical );
		}
		if ( route.page !== this.activeTab || route.sub !== this.activeSub ) {
			this.setTab( route.sub ? `${ route.page }/${ route.sub }` : route.page, true );
		}
	},

	/**
	 * Whether a hash addresses a page of this screen: "#/…", or a bare page id or old tab id
	 * ("#analytics", as setTab() used to write). Any other anchor is left alone.
	 * @param {string} hash - The hash, with or without "#".
	 * @returns {boolean} True for a route.
	 */
	isRouteHash( hash ) {
		const path = String( hash || '' ).replace( /^#/, '' );
		if ( '' === path ) {
			return false;
		}
		if ( path.startsWith( '/' ) ) {
			return true;
		}
		const first = path.split( '/' )[ 0 ];
		return this.tabs.some( ( t ) => t.id === first ) || Object.prototype.hasOwnProperty.call( this.tabAliases, first );
	},

	/**
	 * Show a hash without adding a history entry.
	 * @param {string} hash - The hash, with "#".
	 * @returns {void}
	 */
	replaceHash( hash ) {
		if ( window.history && window.history.replaceState ) {
			window.history.replaceState( null, '', hash );
		} else {
			window.location.replace( hash );
		}
	},

	/**
	 * Which page and view a hash, an old tab id or "page/view" leads to.
	 *
	 * Accepts "#/x", "#x" and "x". An old tab id goes where its settings went; a page the user
	 * can't see (a report without permission) or an unknown id goes to the first page, Home;
	 * a view that doesn't exist opens the page's first view.
	 * @param {string} raw - A hash, a tab id or "page/view".
	 * @returns {{page: string, sub: string}} The page id and view id ('' for a page without tabs).
	 */
	resolveRoute( raw ) {
		const path = String( raw || '' ).replace( /^#?\/*/, '' );
		const parts = path.split( '/' );
		let target = parts;
		if ( ! this.tabs.some( ( t ) => t.id === parts[ 0 ] ) && this.tabAliases[ parts[ 0 ] ] ) {
			target = this.tabAliases[ parts[ 0 ] ].split( '/' );
		}
		const page = this.tabs.find( ( t ) => t.id === target[ 0 ] ) || this.tabs[ 0 ];
		if ( ! page ) {
			return { page: '', sub: '' };
		}
		const views = page.views || [];
		const view = views.find( ( v ) => v.id === ( target[ 1 ] || '' ) ) || views[ 0 ];
		return { page: page.id, sub: view ? view.id : '' };
	},

	/**
	 * The address of a page or view.
	 * @param {string} page - Page id.
	 * @param {string} sub - View id, or ''.
	 * @returns {string} "#/page" or "#/page/view".
	 */
	routeHash( page, sub ) {
		return sub ? `#/${ page }/${ sub }` : `#/${ page }`;
	},

	/**
	 * The open view: "page", or "page/view" for a page with tabs.
	 * @returns {string} The view key.
	 */
	viewKey() {
		return this.activeSub ? `${ this.activeTab }/${ this.activeSub }` : this.activeTab;
	},

	/**
	 * Whether a view is open.
	 * @param {string} key - "page" or "page/view".
	 * @returns {boolean} True when it is the open page or view.
	 */
	isView( key ) {
		return key === this.viewKey() || ( ! key.includes( '/' ) && key === this.activeTab );
	},

	/**
	 * The open view's definition.
	 * @returns {{id: string, label: string, sections: SectionDef[], custom: string, report: boolean}} The view.
	 */
	currentView() {
		const views = this.currentTabInfo().views || [];
		return views.find( ( v ) => v.id === this.activeSub ) || views[ 0 ] || { id: '', label: '', sections: [], custom: '', report: false };
	},

	/**
	 * The tabs of the active page; empty when it has only one view.
	 * @returns {Array<{id: string, label: string}>} The page's tabs.
	 */
	pageSubtabs() {
		const views = this.currentTabInfo().views || [];
		return views.length > 1 ? views : [];
	},

	/**
	 * Whether the open view shows settings (and so the Save button).
	 * @returns {boolean} True when it has settings sections.
	 */
	viewHasSettings() {
		return this.currentTabSections().length > 0;
	},

	/**
	 * The sidebar entries of a group.
	 * @param {string} group - Group id.
	 * @returns {TabDef[]} Its pages, in order.
	 */
	groupTabs( group ) {
		return this.tabs.filter( ( t ) => ( t.group || '' ) === group );
	},

	/**
	 * Loads what the open view needs. From the sidebar (reset) a list opens on its list, not on
	 * the rule that was open before.
	 * @param {boolean} reset - Whether to go back to the list views.
	 * @returns {void}
	 */
	openViewData( reset ) {
		if ( this.isView( 'settings/webhooks' ) && this.webhooks.length === 0 ) {
			this.loadWebhooks();
		}
		if ( this.isView( 'earn-rules' ) ) {
			if ( reset ) {
				this.activeEarnRule = null;
			}
			if ( this.earnRules.length === 0 ) {
				this.loadEarnRules();
			}
		}
		if ( this.isView( 'rewards' ) ) {
			if ( reset ) {
				this.activeSpendRule = null;
			}
			if ( this.spendRules.length === 0 ) {
				this.loadSpendRules();
			}
		}
		if ( this.isView( 'promotions' ) ) {
			if ( reset ) {
				this.activePromotionRule = null;
			}
			if ( this.promotionRules.length === 0 ) {
				this.loadPromotionRules();
			}
		}
		if ( this.isView( 'customers' ) ) {
			if ( reset ) {
				this.selectedCustomer = null;
			}
			if ( this.customers.length === 0 ) {
				this.loadCustomers();
			}
		}
		if ( this.isView( 'home' ) ) {
			if ( this.earnRules.length === 0 ) {
				this.loadEarnRules();
			}
			const firstIncomplete = this.onboardingSteps().find( ( s ) => ! s.isComplete );
			this.onboardingExpandedStep = firstIncomplete ? firstIncomplete.id : null;
			if ( this.isConnected() && this.onboardingGiftcardPrograms.length === 0 ) {
				this.onboardingLoadGiftcardPrograms();
			}
		}
	},

	// ── Computed helpers ──────────────────────────────────────────────────

	/**
	 * Returns all setting definitions that belong to the active tab.
	 * @returns {SettingDefinition[]} Ordered list of setting definitions for the current tab.
	 */
	currentTabFields() {
		// Every field of the open view's sections, shown or not (an unticked opt-in hides its
		// children, which are still saved). Settings no view shows are never posted.
		return this.currentTabSections()
			.flatMap( ( section ) => section.fields || [] )
			.map( ( id ) => this.defs[ id ] )
			.filter( Boolean );
	},

	/**
	 * Returns the TabDef for the currently active tab.
	 * @returns {TabDef} Active tab metadata.
	 */
	currentTabInfo() {
		return this.tabs.find( ( t ) => t.id === this.activeTab ) || this.tabs[ 0 ];
	},

	/**
	 * Returns the absolute documentation URL for the active tab, or '' when
	 * no tab-specific docs page is configured. The base URL is provided by
	 * PHP via window.leat_admin.docs_url so it can be changed in one place.
	 * @returns {string} The docs URL for the current tab.
	 */
	currentTabDocsUrl() {
		const base = ( window.leat_admin && window.leat_admin.docs_url ) || '';
		if ( ! base ) {
			return '';
		}
		const slug = this.currentTabInfo().docs;
		const trimmedBase = base.replace( /\/+$/, '' );
		return slug ? `${ trimmedBase }/${ slug }` : trimmedBase;
	},

	/**
	 * Returns all section definitions for the active tab.
	 * @returns {SectionDef[]} Ordered section definitions.
	 */
	currentTabSections() {
		return this.currentView().sections || [];
	},

	/**
	 * Returns section definitions placed in the main column.
	 * @returns {SectionDef[]} Main-column sections.
	 */
	mainSections() {
		return this.currentTabSections().filter( ( s ) => s.placement === 'main' );
	},

	/**
	 * Returns section definitions placed in the aside column.
	 * @returns {SectionDef[]} Aside-column sections.
	 */
	asideSections() {
		return this.currentTabSections().filter( ( s ) => s.placement === 'aside' );
	},

	/**
	 * Returns setting definitions for the given section.
	 * When section.fields is null, returns all tab fields not claimed by any named section.
	 * @param {SectionDef} section - The section to resolve fields for.
	 * @returns {SettingDefinition[]} Ordered list of setting definitions.
	 */
	sectionFields( section ) {
		return ( section.fields || [] )
			.map( ( id ) => this.defs[ id ] )
			.filter( Boolean );
	},

	/**
	 * Whether a section shows its fields: always, unless it starts collapsed and wasn't opened.
	 * @param {SectionDef} section - The section.
	 * @returns {boolean} True when its fields are shown.
	 */
	isSectionOpen( section ) {
		return ! section.collapsed || Boolean( this.openSections[ section.id ] );
	},

	/**
	 * Opens or closes a collapsed section.
	 * @param {string} id - Section id.
	 * @returns {void}
	 */
	toggleSection( id ) {
		this.openSections = { ...this.openSections, [ id ]: ! this.openSections[ id ] };
	},

	/**
	 * Whether the loyalty behaviour onboarding step was completed in this browser.
	 * @returns {boolean} Whether the loyalty behaviour step was completed.
	 */
	isLoyaltyBehaviorConfigured() {
		try {
			return !! localStorage.getItem( 'leat_onboarding_loyalty_behavior' );
		} catch ( e ) {
			return false;
		}
	},

	/**
	 * Whether a switch shows as on.
	 *
	 * A definition with `shown_inverted` keeps its stored meaning ("disable …")
	 * but is labelled positively ("Ask for …"), so it shows as on while its
	 * stored value is 'off'. Clicking flips the stored value either way, so a
	 * save posts the stored value unchanged in meaning (#298, decision 6).
	 * @param {{id:string, shown_inverted?:boolean}} def - The setting definition.
	 * @returns {boolean} True when the switch shows as on.
	 */
	isSwitchOn( def ) {
		const on = this.fields[ def.id ] === 'on';
		return def.shown_inverted ? ! on : on;
	},

	/**
	 * Flip a switch's stored value.
	 * @param {{id:string}} def - The setting definition.
	 */
	toggleSwitch( def ) {
		this.fields[ def.id ] = this.fields[ def.id ] === 'on' ? 'off' : 'on';
	},

	isFieldVisible( def ) {
		const optInChildren = [ 'loyalty_opt_in_show_for_authenticated', 'loyalty_opt_in_default_checked', 'loyalty_opt_in_checkbox_label' ];
		if ( optInChildren.includes( def.id ) ) {
			return this.fields.loyalty_opt_in_enabled === 'on';
		}
		if ( [ 'pulse_position', 'pulse_brand_color' ].includes( def.id ) ) {
			return this.fields.pulse_enabled === 'on';
		}
		// The recipient's name is only asked together with their email (GiftcardPersonalization). Hidden, it is still saved unchanged.
		if ( 'giftcard_disable_recipient_name' === def.id ) {
			return this.fields.giftcard_disable_recipient_email !== 'on';
		}
		return true;
	},

	/**
	 * Returns true when an API key is saved or has just been entered.
	 *
	 * An API key alone is not a complete connection — it is enough to fetch
	 * the shop list so the user can complete onboarding by selecting a Shop ID.
	 * @returns {boolean} True when an API key is saved or has just been entered.
	 */
	hasApiKey() {
		return !! ( window.leat_admin && window.leat_admin.api_key_set ) || !! this.fields.api_key;
	},

	/**
	 * Returns true when the API key is defined in wp-config.php and cannot be edited here.
	 * @returns {boolean} True when the key is read-only.
	 */
	isApiKeyLocked() {
		return !! ( this.defs.api_key && this.defs.api_key.read_only );
	},

	/**
	 * Returns the API key the admin typed, or null when the field is untouched,
	 * empty, or the key is defined in wp-config.php.
	 * @returns {string|null} The new key, trimmed.
	 */
	typedApiKey() {
		const value = typeof this.fields.api_key === 'string' ? this.fields.api_key.trim() : '';
		if ( this.isApiKeyLocked() || value === '' || value === this.apiKeyMasked ) {
			return null;
		}
		return value;
	},

	/**
	 * Swaps a key that was just saved for its masked form, so the page never
	 * holds a full key and the next save does not send it again.
	 * @param {string} apiKey - The key that was saved.
	 * @returns {void}
	 */
	applySavedApiKey( apiKey ) {
		const masked = maskApiKey( apiKey );
		this.apiKeyMasked = masked;
		this.fields.api_key = masked;
		if ( this.defs.api_key ) {
			this.defs.api_key.value = masked;
			this.defs.api_key.is_set = true;
		}
		if ( window.leat_admin ) {
			window.leat_admin.api_key_set = true;
		}
	},

	/**
	 * Returns true when a saved API key can be removed from this page: a key is
	 * saved and it is not defined in wp-config.php.
	 * @returns {boolean} True when the Disconnect button applies.
	 */
	canDisconnect() {
		return ! this.isApiKeyLocked() && !! ( this.defs.api_key && this.defs.api_key.is_set );
	},

	/**
	 * Reverses applySavedApiKey(): the page holds no key and no shop afterwards.
	 * @returns {void}
	 */
	clearSavedConnection() {
		this.apiKeyMasked = '';
		this.fields.api_key = '';
		this.showApiKey = false;
		if ( this.defs.api_key ) {
			this.defs.api_key.value = '';
			this.defs.api_key.is_set = false;
		}
		this.fields.shop_uuid = '';
		if ( this.defs.shop_uuid ) {
			this.defs.shop_uuid.value = '';
		}
		this.shops = [];
		if ( window.leat_admin ) {
			window.leat_admin.api_key_set = false;
		}
	},

	/**
	 * Clears the masked placeholder when the admin starts typing a new key.
	 * @returns {void}
	 */
	onApiKeyFocus() {
		if ( ! this.isApiKeyLocked() && this.fields.api_key === this.apiKeyMasked ) {
			this.fields.api_key = '';
		}
	},

	/**
	 * Restores the masked placeholder if the admin left the field empty.
	 * @returns {void}
	 */
	onApiKeyBlur() {
		if ( ! this.fields.api_key ) {
			this.fields.api_key = this.apiKeyMasked;
		}
	},

	/**
	 * Returns true when the plugin has a complete Leat connection: both an
	 * API key and a Shop ID. Connection-required functionality must gate on
	 * this rather than `hasApiKey()`.
	 * @returns {boolean} True when both an API key and a Shop ID are present.
	 */
	isConnected() {
		return this.hasApiKey() && !! this.fields.shop_uuid;
	},

	/**
	 * Returns the onboarding step definitions.
	 * @returns {Array<{id:string,title:string,description:string,requiresConnection:boolean,isComplete:boolean}>} The onboarding steps.
	 */
	onboardingSteps() {
		return [
			{
				id: 'connect',
				title: stepText( 'connect', 'title', 'Connect to Leat' ),
				description: stepText( 'connect', 'description', 'Link your Leat account to WordPress.' ),
				requiresConnection: false,
				isComplete: !! this.fields.api_key && !! this.fields.shop_uuid,
			},
			{
				id: 'earn-rules-setup',
				title: stepText( 'earn-rules-setup', 'title', 'Set up Earn Rules' ),
				description: stepText( 'earn-rules-setup', 'description', 'Choose how customers earn points.' ),
				requiresConnection: true,
				isComplete: this.earnRules.length > 0,
			},
			{
				id: 'loyalty-behavior',
				title: stepText( 'loyalty-behavior', 'title', 'Configure Loyalty Behavior' ),
				description: stepText( 'loyalty-behavior', 'description', 'Choose how customers join and participate in your loyalty program.' ),
				requiresConnection: true,
				isComplete: this.isLoyaltyBehaviorConfigured(),
			},
			{
				id: 'loyalty-page',
				title: stepText( 'loyalty-page', 'title', 'Create Loyalty Page' ),
				description: stepText( 'loyalty-page', 'description', 'Set up a customer-facing loyalty dashboard.' ),
				requiresConnection: true,
				isComplete: !! this.fields.dashboard_page_id,
			},
			{
				id: 'giftcard',
				title: stepText( 'giftcard', 'title', 'Set up Gift Cards' ),
				description: stepText( 'giftcard', 'description', 'Create a gift card product for your store.' ),
				requiresConnection: true,
				isComplete: !! ( window.leat_admin && window.leat_admin.has_giftcard_product ) || !! this.onboardingGiftcardProduct,
			},
		];
	},

	/**
	 * The sidebar set-up widget's "1/5 complete".
	 * @returns {string} The progress text.
	 */
	onboardingProgressText() {
		return adminText( 'setupProgress', '%1$d/%2$d complete' )
			.replace( '%1$d', String( this.onboardingCompletedCount() ) )
			.replace( '%2$d', String( this.onboardingSteps().length ) );
	},

	onboardingCompletedCount() {
		return this.onboardingSteps().filter( ( s ) => s.isComplete ).length;
	},

	onboardingAllComplete() {
		return this.onboardingCompletedCount() === this.onboardingSteps().length;
	},

	showOnboardingWidget() {
		if ( this.onboardingAllComplete() ) return false;
		try {
			return ! localStorage.getItem( 'leat_onboarding_dismissed' );
		} catch ( e ) {
			return true;
		}
	},

	dismissOnboardingWidget() {
		try {
			localStorage.setItem( 'leat_onboarding_dismissed', '1' );
		} catch ( e ) {
			// Ignore storage errors.
		}
	},

	toggleOnboardingStep( stepId ) {
		if ( this.onboardingExpandedStep === stepId ) {
			this.onboardingExpandedStep = null;
			return;
		}
		this.onboardingExpandedStep = stepId;
		if ( stepId === 'giftcard' && this.isConnected() && this.onboardingGiftcardPrograms.length === 0 ) {
			this.onboardingLoadGiftcardPrograms();
		}
	},

	// ── Onboarding API methods ───────────────────────────────────────

	async onboardingConnect() {
		this.onboardingConnecting = true;
		this.onboardingConnectError = null;

		const apiKey = this.onboardingApiKey.trim();

		try {
			const response = await fetch( getRestUrl() + 'leat/v1/settings', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': getNonce(),
				},
				body: JSON.stringify( {
					settings: {
						api_key: { id: 'api_key', type: 'text', value: apiKey },
					},
				} ),
			} );

			if ( ! response.ok ) {
				const data = await response.json();
				throw new Error( data.message || `HTTP ${ response.status }` );
			}

			this.applySavedApiKey( apiKey );
			this.onboardingApiKey = '';

			await this.loadShops();
		} catch ( err ) {
			this.onboardingConnectError = err instanceof Error ? err.message : String( err );
		} finally {
			this.onboardingConnecting = false;
		}
	},

	async onboardingSaveShop() {
		this.onboardingConnecting = true;
		this.onboardingConnectError = null;

		try {
			const response = await fetch( getRestUrl() + 'leat/v1/settings', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': getNonce(),
				},
				body: JSON.stringify( {
					settings: {
						shop_uuid: { id: 'shop_uuid', type: 'text', value: this.onboardingSelectedShop },
					},
				} ),
			} );

			if ( ! response.ok ) {
				const data = await response.json();
				throw new Error( data.message || `HTTP ${ response.status }` );
			}

			// Only update fields after successful save so the UI stays on the selector until confirmed.
			this.fields.shop_uuid = this.onboardingSelectedShop;
			this.onboardingExpandedStep = null;
		} catch ( err ) {
			this.onboardingConnectError = err instanceof Error ? err.message : String( err );
		} finally {
			this.onboardingConnecting = false;
		}
	},

	async onboardingSaveLoyaltyBehavior() {
		this.onboardingSavingLoyaltyBehavior = true;

		const settingsToSave = {};
		const ids = [ 'enable_order_processing', 'include_guests', 'auto_enroll_on_registration', 'only_reward_known_contacts', 'loyalty_opt_in_enabled', 'loyalty_opt_in_show_for_authenticated', 'loyalty_opt_in_default_checked', 'loyalty_opt_in_checkbox_label' ];

		ids.forEach( ( id ) => {
			if ( this.defs[ id ] ) {
				settingsToSave[ id ] = {
					id,
					type: this.defs[ id ].type,
					value: this.fields[ id ],
				};
			}
		} );

		try {
			const response = await fetch( getRestUrl() + 'leat/v1/settings', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': getNonce(),
				},
				body: JSON.stringify( { settings: settingsToSave } ),
			} );

			if ( ! response.ok ) {
				const data = await response.json();
				throw new Error( data.message || `HTTP ${ response.status }` );
			}

			try { localStorage.setItem( 'leat_onboarding_loyalty_behavior', '1' ); } catch ( e ) { /* ignore */ }
			const nextStep = this.onboardingSteps().find( ( s ) => ! s.isComplete && s.id !== 'loyalty-behavior' );
			this.onboardingExpandedStep = nextStep ? nextStep.id : null;
		} catch ( err ) {
			this.error = err instanceof Error ? err.message : String( err );
		} finally {
			this.onboardingSavingLoyaltyBehavior = false;
		}
	},

	async onboardingCreateEarnRules() {
		this.onboardingCreatingEarnRules = true;
		this.onboardingEarnRulesError = null;

		const selected = Object.entries( this.onboardingEarnRuleSelections )
			.filter( ( [ , checked ] ) => checked )
			.map( ( [ type ] ) => type );

		if ( selected.length === 0 ) {
			this.onboardingEarnRulesError = adminText( 'selectEarnRule', 'Select at least one earn rule.' );
			this.onboardingCreatingEarnRules = false;
			return;
		}

		const typeLabels = {};
		this.earnRuleTypes.forEach( ( t ) => { typeLabels[ t.value ] = t.label; } );

		try {
			for ( const type of selected ) {
				const response = await fetch( getRestUrl() + 'leat/v1/admin/earn-rules', {
					method: 'POST',
					headers: {
						'Content-Type': 'application/json',
						'X-WP-Nonce': getNonce(),
					},
					body: JSON.stringify( {
						title: typeLabels[ type ] || type,
						type,
						status: 'publish',
					} ),
				} );

				const data = await response.json();

				if ( ! response.ok ) {
					throw new Error( ( data && data.message ) ? data.message : 'HTTP ' + response.status );
				}

				this.earnRules.push( data );
			}
		} catch ( err ) {
			this.onboardingEarnRulesError = err instanceof Error ? err.message : String( err );
		} finally {
			this.onboardingCreatingEarnRules = false;
		}
	},

	async onboardingCreateLoyaltyPage() {
		this.onboardingCreatingPage = true;

		try {
			const response = await fetch( getRestUrl() + 'leat/v1/onboarding/create-loyalty-page', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': getNonce(),
				},
			} );

			if ( ! response.ok ) {
				throw new Error( `HTTP ${ response.status }` );
			}

			const data = await response.json();
			this.onboardingLoyaltyPage = data;
			this.fields.dashboard_page_id = String( data.page_id );
			this.onboardingExpandedStep = null;
		} catch ( err ) {
			this.error = err instanceof Error ? err.message : String( err );
		} finally {
			this.onboardingCreatingPage = false;
		}
	},

	async onboardingLoadGiftcardPrograms() {
		this.onboardingProgramsLoading = true;

		try {
			const response = await fetch( getRestUrl() + 'leat/v1/onboarding/giftcard-programs', {
				headers: { 'X-WP-Nonce': getNonce() },
			} );

			if ( ! response.ok ) {
				throw new Error( `HTTP ${ response.status }` );
			}

			this.onboardingGiftcardPrograms = await response.json();
		} catch ( err ) {
			this.onboardingGiftcardError = err instanceof Error ? err.message : String( err );
		} finally {
			this.onboardingProgramsLoading = false;
		}
	},

	onboardingAddPriceTier() {
		this.onboardingGiftcardPrices.push( 0 );
	},

	onboardingRemovePriceTier( index ) {
		if ( this.onboardingGiftcardPrices.length > 1 ) {
			this.onboardingGiftcardPrices.splice( index, 1 );
		}
	},

	async onboardingCreateGiftcardProduct() {
		this.onboardingCreatingProduct = true;
		this.onboardingGiftcardError = null;

		const body = {
			type: this.onboardingGiftcardType,
			prices: this.onboardingGiftcardPrices.map( Number ),
			program_uuid: this.onboardingGiftcardProgramUuid,
		};

		if ( this.onboardingGiftcardType === 'nyp' ) {
			if ( this.onboardingGiftcardMinPrice !== null ) body.min_price = Number( this.onboardingGiftcardMinPrice );
			if ( this.onboardingGiftcardMaxPrice !== null ) body.max_price = Number( this.onboardingGiftcardMaxPrice );
			if ( this.onboardingGiftcardStep !== null ) body.step = Number( this.onboardingGiftcardStep );
		}

		try {
			const response = await fetch( getRestUrl() + 'leat/v1/onboarding/create-giftcard-product', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': getNonce(),
				},
				body: JSON.stringify( body ),
			} );

			if ( ! response.ok ) {
				const data = await response.json();
				throw new Error( data.message || `HTTP ${ response.status }` );
			}

			const data = await response.json();
			this.onboardingGiftcardProduct = data;
			this.onboardingExpandedStep = null;
		} catch ( err ) {
			this.onboardingGiftcardError = err instanceof Error ? err.message : String( err );
		} finally {
			this.onboardingCreatingProduct = false;
		}
	},

	/**
	 * Returns normalised option entries for a given select/checkboxes field.
	 * @param {string} fieldId - Setting ID.
	 * @returns {NormalisedOption[]} Array of {value, label} pairs.
	 */
	selectOptions( fieldId ) {
		const def = this.defs[ fieldId ];
		if ( ! def || ! def.options ) {
			return [];
		}
		return Object.entries( def.options ).map( ( [ value, opt ] ) => ( {
			value,
			label: ( opt && typeof opt === 'object' && opt.label ) ? opt.label : String( value ),
		} ) );
	},

	/**
	 * Returns the option keys for a checkboxes field.
	 * @param {string} fieldId - Setting ID.
	 * @returns {string[]} Option keys.
	 */
	checkboxKeys( fieldId ) {
		const def = this.defs[ fieldId ];
		return ( def && def.options ) ? Object.keys( def.options ) : [];
	},

	/**
	 * Returns the checked state for one checkbox within a checkboxes field.
	 * @param {string} fieldId - Setting ID.
	 * @param {string} optionKey - Option key within the checkboxes map.
	 * @returns {boolean} True when the option is checked ('on').
	 */
	checkboxValue( fieldId, optionKey ) {
		const val = this.fields[ fieldId ];
		if ( ! val || typeof val !== 'object' ) {
			return false;
		}
		return /** @type {Record<string,string>} */ ( val )[ optionKey ] === 'on';
	},

	/**
	 * Toggles the checked state for one checkbox within a checkboxes field.
	 * @param {string} fieldId - Setting ID.
	 * @param {string} optionKey - Option key to update.
	 * @param {boolean} checked - New checked state.
	 * @returns {void}
	 */
	setCheckboxValue( fieldId, optionKey, checked ) {
		const current = this.fields[ fieldId ];
		const map = ( current && typeof current === 'object' )
			? { .../** @type {Record<string,string>} */ ( current ) }
			: {};
		map[ optionKey ] = checked ? 'on' : 'off';
		this.fields[ fieldId ] = map;
	},

	/**
	 * Returns the value for a translatable_text field in the active language,
	 * falling back to 'default'.
	 * @param {string} fieldId - Setting ID.
	 * @returns {string} Current language value or empty string.
	 */
	translatableValue( fieldId ) {
		const val = this.fields[ fieldId ];
		if ( ! val || typeof val !== 'object' ) {
			return '';
		}
		const map = /** @type {Record<string,string>} */ ( val );
		return ( map[ this.activeLang ] !== undefined ) ? map[ this.activeLang ] : ( map.default || '' );
	},

	/**
	 * Updates the value for a translatable_text field in the active language.
	 * @param {string} fieldId - Setting ID.
	 * @param {string} value - New value for the active language.
	 * @returns {void}
	 */
	setTranslatableValue( fieldId, value ) {
		const current = this.fields[ fieldId ];
		const map = ( current && typeof current === 'object' )
			? { .../** @type {Record<string,string>} */ ( current ) }
			: { default: '' };
		map[ this.activeLang ] = value;
		this.fields[ fieldId ] = map;
	},

	/**
	 * Returns the tooltip text for a checkbox option.
	 * @param {string} fieldId - Setting ID.
	 * @param {string} optionKey - Option key.
	 * @returns {string} Tooltip text, or empty string.
	 */
	checkboxOptionTooltip( fieldId, optionKey ) {
		const def = this.defs[ fieldId ];
		if ( ! def || ! def.options ) {
			return '';
		}
		const opt = def.options[ optionKey ];
		return ( opt && typeof opt === 'object' && opt.tooltip ) ? opt.tooltip : '';
	},

	// ── Rule helpers ──────────────────────────────────────────────────

	/**
	 * Returns the display label for a rule's type value.
	 * @param {object} rule - Rule object with type.value and type.options.
	 * @returns {string} The type label.
	 */
	ruleTypeLabel( rule ) {
		const opts = rule?.type?.options || {};
		return opts[ rule?.type?.value ]?.label || rule?.type?.value || '';
	},

	/**
	 * Returns the value of a translatable rule field in the active language,
	 * falling back to 'default'.
	 * @param {object|null} fieldObj - Field object with a value property.
	 * @returns {string} The text for the current locale.
	 */
	ruleTranslatableValue( fieldObj ) {
		const val = fieldObj?.value;
		if ( ! val || typeof val !== 'object' ) return val || '';
		return ( val[ this.activeLang ] !== undefined ) ? val[ this.activeLang ] : ( val.default || '' );
	},

	/**
	 * Sets the value of a translatable rule field in the active language.
	 * @param {object} fieldObj - Field object with a value property.
	 * @param {string} text - New value for the active language.
	 * @returns {void}
	 */
	setRuleTranslatableValue( fieldObj, text ) {
		if ( ! fieldObj ) return;
		const current = fieldObj.value;
		const map = ( current && typeof current === 'object' ) ? { ...current } : { default: '' };
		map[ this.activeLang ] = text;
		fieldObj.value = map;
	},

	// ── Webhook helpers ───────────────────────────────────────────────

	/**
	 * Strips "WordPress:" prefix from a webhook name for display.
	 * @param {string} name - Raw webhook name.
	 * @returns {string} The display name.
	 */
	formatWebhookName( name ) {
		return name
			.replace( /^(WordPress|Leat CRM):\s*/i, '' )
			.replace( /\s*\([^()]*, site [0-9a-f]{12}\)$/, '' )
			.trim();
	},

	/**
	 * Formats a Unix time as a date for the webhooks tab.
	 * @param {number} timestamp - Seconds since the epoch.
	 * @returns {string} The date, YYYY-MM-DD.
	 */
	formatWebhookDate( timestamp ) {
		return new Date( timestamp * 1000 ).toISOString().slice( 0, 10 );
	},

	/**
	 * Groups the conflicting subscriptions by the exact URL they deliver to.
	 *
	 * The whole URL, not the host: two stores at /nl and /be on one host are different sites.
	 * `sharedKey` is set when a subscription there carries this site's own API key fingerprint.
	 * @returns {Array<{url:string,events:string[],sharedKey:boolean}>} One entry per URL.
	 */
	webhookConflictGroups() {
		const groups = {};
		for ( const conflict of this.webhookConflicts ) {
			groups[ conflict.url ] = groups[ conflict.url ] || { url: conflict.url, events: [], sharedKey: false };
			groups[ conflict.url ].sharedKey = groups[ conflict.url ].sharedKey || 'shared_key' === conflict.kind;
			if ( ! groups[ conflict.url ].events.includes( conflict.event_type ) ) {
				groups[ conflict.url ].events.push( conflict.event_type );
			}
		}
		return Object.values( groups );
	},

	/**
	 * The take-over button's label for a group of conflicting subscriptions.
	 *
	 * A site that shares this site's API key may be a staging copy that still runs, so its button
	 * does not say the address is no longer used.
	 * @param {{sharedKey:boolean}} group - A group from webhookConflictGroups().
	 * @param {string} sharedKeyLabel - The label for a site that shares this site's API key.
	 * @param {string} label - The label for any other site.
	 * @returns {string} The label.
	 */
	takeOverLabel( group, sharedKeyLabel, label ) {
		return group.sharedKey ? sharedKeyLabel : label;
	},

	/**
	 * The take-over confirmation for a group of conflicting subscriptions, with its URL filled in.
	 * @param {{url:string,sharedKey:boolean}} group - A group from webhookConflictGroups().
	 * @param {string} sharedKeyText - The text for a site that shares this site's API key, with %s for the URL.
	 * @param {string} text - The text for any other site, with %s for the URL.
	 * @returns {string} The confirmation.
	 */
	takeOverConfirm( group, sharedKeyText, text ) {
		return ( group.sharedKey ? sharedKeyText : text ).replace( '%s', group.url );
	},

	/**
	 * Returns required webhooks that are not present in the registered list.
	 * @returns {Array<{name:string,event_type:string}>} The missing webhooks.
	 */
	missingWebhooks() {
		// Event types held at a previous address or by another site have their own card, and a sync doesn't add them.
		const explained = [ ...this.previousAddressWebhooks, ...this.webhookConflicts ].map( ( w ) => w.event_type );
		return Object.values( this.requiredWebhooks ).filter( ( rw ) =>
			! this.webhooks.some( ( w ) => w.event_type === rw.event_type ) && ! explained.includes( rw.event_type )
		);
	},

	/**
	 * Returns true when a webhook's URL doesn't match the current site URL.
	 * @param {{url:string}} webhook - The registered webhook.
	 * @returns {boolean} Whether the URL points elsewhere.
	 */
	webhookUrlMismatch( webhook ) {
		const homeUrl = window.leat && window.leat.home_url;
		return !! ( homeUrl && ! webhook.url.startsWith( homeUrl ) );
	},

	// ── API ───────────────────────────────────────────────────────────────

	/**
	 * Loads the settings the server rendered into the page and populates state.
	 */
	loadSettings() {
		this.loading = true;
		this.error = null;

		try {
			// Use pre-loaded settings from the server-rendered page data
			// to avoid an extra REST round-trip and capability mismatches.
			const data = ( window.leat_admin && window.leat_admin.settings )
				? window.leat_admin.settings
				: {};

			if ( ! Object.keys( data ).length ) {
				throw new Error( adminText( 'noSettings', 'No settings data available.' ) );
			}

			this.defs = data;
			this.apiKeyMasked = data.api_key && typeof data.api_key.value === 'string' ? data.api_key.value : '';

			// Populate mutable fields copy.
			Object.entries( data ).forEach( ( [ id, def ] ) => {
				this.fields[ id ] = def.value;
			} );

			this.loadIdListNames();

			// Merge any language codes found in stored translatable values.
			Object.values( data ).forEach( ( def ) => {
				if ( def.type === 'translatable_text' && def.value && typeof def.value === 'object' ) {
					Object.keys( def.value ).forEach( ( lang ) => {
						if ( lang !== 'default' && ! this.langs.includes( lang ) ) {
							this.langs.push( lang );
						}
					} );
				}
			} );
		} catch ( err ) {
			this.error = err instanceof Error ? err.message : String( err );
		} finally {
			this.loading = false;
		}
	},

	/**
	 * Saves the settings for the active tab to POST /leat/v1/settings.
	 *
	 * On success sets saved=true for 3 s. On server-validation failure
	 * populates fieldErrors. On network failure sets error.
	 * @returns {Promise<void>} Resolves when the save request completes.
	 */
	async saveSettings() {
		this.saving = true;
		this.saved = false;
		this.error = null;
		this.fieldErrors = {};

		/** @type {Record<string, {id: string, type: string, value: unknown}>} */
		const settings = {};

		/** @type {string|null} */
		let newApiKey = null;

		this.currentTabFields().forEach( ( def ) => {
			if ( def.id === 'api_key' ) {
				// The field holds a masked key; only a key the admin typed is sent.
				newApiKey = this.typedApiKey();
				if ( newApiKey === null ) {
					return;
				}
				settings.api_key = { id: 'api_key', type: def.type, value: newApiKey };
				return;
			}

			settings[ def.id ] = {
				id: def.id,
				type: def.type,
				value: this.fields[ def.id ],
			};
		} );

		try {
			const response = await fetch( getRestUrl() + 'leat/v1/settings', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': getNonce(),
				},
				body: JSON.stringify( { settings } ),
			} );

			/** @type {unknown} */
			const data = await response.json();

			if ( ! response.ok ) {
				const payload = /** @type {{field_errors?: FieldErrors, message?: string}} */ ( data );
				if ( payload.field_errors && Object.keys( payload.field_errors ).length > 0 ) {
					this.fieldErrors = payload.field_errors;
				} else {
					this.error = payload.message || `HTTP ${ response.status }`;
				}
				return;
			}

			if ( newApiKey !== null ) {
				this.applySavedApiKey( newApiKey );
			}

			this.saved = true;
			setTimeout( () => {
				this.saved = false;
			}, 3000 );
		} catch ( err ) {
			this.error = err instanceof Error ? err.message : String( err );
		} finally {
			this.saving = false;
		}
	},
	/**
	 * Removes the saved API key and shop through POST /leat/v1/settings/disconnect.
	 *
	 * The server keeps every other setting and does not contact Leat.
	 * @returns {Promise<void>} Resolves when the request completes.
	 */
	async disconnectSite() {
		this.disconnecting = true;
		this.saved = false;
		this.error = null;
		this.fieldErrors = {};

		try {
			const response = await fetch( getRestUrl() + 'leat/v1/settings/disconnect', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': getNonce(),
				},
			} );

			/** @type {unknown} */
			const data = await response.json();

			if ( ! response.ok ) {
				const payload = /** @type {{message?: string}} */ ( data );
				this.error = payload.message || `HTTP ${ response.status }`;
				return;
			}

			this.clearSavedConnection();

			this.saved = true;
			setTimeout( () => {
				this.saved = false;
			}, 3000 );
		} catch ( err ) {
			this.error = err instanceof Error ? err.message : String( err );
		} finally {
			this.disconnecting = false;
		}
	},

	/**
	 * Fetches available shops from GET /leat/v1/shops.
	 * @returns {Promise<void>}
	 */
	async loadShops() {
		this.shopsLoading = true;
		this.shopsError = null;

		try {
			const response = await fetch( getRestUrl() + 'leat/v1/shops', {
				headers: { 'X-WP-Nonce': getNonce() },
			} );

			if ( ! response.ok ) {
				throw new Error( `HTTP ${ response.status }` );
			}

			const data = await response.json();
			this.shops = Array.isArray( data ) ? data : [];

		} catch ( err ) {
			this.shopsError = err instanceof Error ? err.message : String( err );
		} finally {
			this.shopsLoading = false;
		}
	},

	/**
	 * Fetches the registered webhooks from GET /leat/v1/admin/webhooks.
	 * @returns {Promise<void>}
	 */
	async loadWebhooks() {
		this.webhooksLoading = true;
		this.webhookSyncError = null;

		try {
			const response = await fetch( getRestUrl() + 'leat/v1/admin/webhooks', {
				headers: { 'X-WP-Nonce': getNonce() },
			} );

			if ( ! response.ok ) {
				throw new Error( `HTTP ${ response.status }` );
			}

			const data = await response.json();
			this.webhooks = data.webhooks || [];
			this.requiredWebhooks = data.required_webhooks || {};
			this.previousAddressWebhooks = data.previous_address_webhooks || [];
			this.webhookConflicts = data.webhook_conflicts || [];
		} catch ( err ) {
			this.webhookSyncError = err instanceof Error ? err.message : String( err );
		} finally {
			this.webhooksLoading = false;
		}
	},

	/**
	 * Posts to POST /leat/v1/admin/webhooks to re-register all webhooks.
	 * @returns {Promise<void>}
	 */
	async triggerSyncWebhooks() {
		this.webhooksSyncing = true;
		this.webhookSyncError = null;
		this.webhookSyncSuccess = false;

		try {
			const response = await fetch( getRestUrl() + 'leat/v1/admin/webhooks', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': getNonce(),
				},
				body: JSON.stringify( {} ),
			} );

			const data = await response.json();

			if ( ! response.ok ) {
				throw new Error( ( data && data.message ) ? data.message : `HTTP ${ response.status }` );
			}

			this.webhooks = data.webhooks || [];
			this.previousAddressWebhooks = data.previous_address_webhooks || [];
			this.webhookConflicts = data.webhook_conflicts || [];
			this.webhookSyncSuccess = true;
			setTimeout( () => { this.webhookSyncSuccess = false; }, 3000 );
		} catch ( err ) {
			this.webhookSyncError = err instanceof Error ? err.message : String( err );
		} finally {
			this.webhooksSyncing = false;
		}
	},
	/**
	 * Removes this site's webhook subscriptions at a previous address, after the merchant confirmed.
	 * @returns {Promise<void>}
	 */
	async removePreviousAddressWebhooks() {
		this.previousAddressRemoving = true;
		this.previousAddressRemoveError = null;

		try {
			const response = await fetch( getRestUrl() + 'leat/v1/admin/webhooks/previous-address/remove', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': getNonce(),
				},
				body: JSON.stringify( {} ),
			} );

			const data = await response.json();

			if ( ! response.ok ) {
				throw new Error( ( data && data.message ) ? data.message : `HTTP ${ response.status }` );
			}

			this.webhooks = data.webhooks || [];
			this.previousAddressWebhooks = data.previous_address_webhooks || [];
			this.webhookConflicts = data.webhook_conflicts || [];
		} catch ( err ) {
			this.previousAddressRemoveError = err instanceof Error ? err.message : String( err );
		} finally {
			this.previousAddressRemoving = false;
		}
	},
	/**
	 * Takes over the webhooks another site holds at a URL, after the merchant confirmed.
	 * @param {string} url - The webhook URL no store uses any more, exactly as listed.
	 * @returns {Promise<void>}
	 */
	async takeOverConflictWebhooks( url ) {
		this.webhookTakeOverBusy = true;
		this.webhookTakeOverError = null;

		try {
			const response = await fetch( getRestUrl() + 'leat/v1/admin/webhooks/conflicts/take-over', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': getNonce(),
				},
				body: JSON.stringify( { url } ),
			} );

			const data = await response.json();

			if ( ! response.ok ) {
				throw new Error( ( data && data.message ) ? data.message : `HTTP ${ response.status }` );
			}

			this.webhooks = data.webhooks || [];
			this.previousAddressWebhooks = data.previous_address_webhooks || [];
			this.webhookConflicts = data.webhook_conflicts || [];
		} catch ( err ) {
			this.webhookTakeOverError = err instanceof Error ? err.message : String( err );
		} finally {
			this.webhookTakeOverBusy = false;
		}
	},


	/**
	 * Fetches all earn rules from GET /leat/v1/admin/earn-rules.
	 * @returns {Promise<void>}
	 */
	async loadEarnRules() {
		this.earnRulesLoading = true;
		this.earnRuleError = null;

		try {
			const response = await fetch(
				getRestUrl() + 'leat/v1/admin/earn-rules?status=publish,draft',
				{ headers: { 'X-WP-Nonce': getNonce() } }
			);

			if ( ! response.ok ) {
				throw new Error( `HTTP ${ response.status }` );
			}

			const data = await response.json();
			this.earnRules = Array.isArray( data ) ? data : [];
		} catch ( err ) {
			this.earnRuleError = err instanceof Error ? err.message : String( err );
		} finally {
			this.earnRulesLoading = false;
		}
	},

	/**
	 * Loads a page of enrolled members, for the active tier tab.
	 * @returns {Promise<void>}
	 */
	async loadCustomers() {
		const version = ++this.customersListVersion;
		this.customersLoading = true;
		this.customersError = null;
		try {
			const url = new URL( getRestUrl() + 'leat/v1/admin/customers', window.location.origin );
			url.searchParams.set( 'page', String( this.customersPage ) );
			url.searchParams.set( 'per_page', '20' );
			if ( this.customersSearch ) {
				url.searchParams.set( 'search', this.customersSearch );
			}
			if ( this.customersTier ) {
				url.searchParams.set( 'tier', this.customersTier );
			}
			const response = await fetch( url.toString(), { headers: { 'X-WP-Nonce': getNonce() } } );
			const data = await response.json();
			if ( version !== this.customersListVersion ) {
				return;
			}
			if ( ! response.ok ) {
				throw new Error( ( data && data.message ) ? data.message : 'HTTP ' + response.status );
			}
			this.customers = data.customers || [];
			this.customersTotalPages = ( data.pagination && data.pagination.total_pages ) || 1;
			this.customersTiers = Array.isArray( data.tiers ) ? data.tiers : [];
			this.customersLoyalty = data.loyalty || null;
		} catch ( err ) {
			if ( version === this.customersListVersion ) {
				this.customersError = err instanceof Error ? err.message : String( err );
			}
		} finally {
			if ( version === this.customersListVersion ) {
				this.customersLoading = false;
			}
		}
	},

	/**
	 * Switches the tier tab and reloads from page 1.
	 * @param {string} tierUuid - Tier UUID, or '' for All.
	 * @returns {void}
	 */
	selectCustomersTier( tierUuid ) {
		if ( this.customersTier === tierUuid ) {
			return;
		}
		this.customersTier = tierUuid;
		this.customersPage = 1;
		this.loadCustomers();
	},

	/**
	 * Points cell: the stored balance, or a dash when it was never read from Leat.
	 * @param {{ points: number|null, loyalty_known: boolean }} customer - List row.
	 * @returns {string} The points as text, or an em dash.
	 */
	customerPointsLabel( customer ) {
		if ( ! customer || ! customer.loyalty_known || customer.points === null || customer.points === undefined ) {
			return '\u2014';
		}
		return Number( customer.points ).toLocaleString();
	},

	/**
	 * Tooltip for the points and tier cells: when they were read from Leat.
	 * @param {{ loyalty_known: boolean, loyalty_as_of: string|null }} customer - List row.
	 * @param {string} asOfTemplate - Translated "As of %s".
	 * @param {string} notReadText - Translated "Not read from Leat yet".
	 * @returns {string} The tooltip text.
	 */
	customerLoyaltyTitle( customer, asOfTemplate, notReadText ) {
		if ( ! customer || ! customer.loyalty_known || ! customer.loyalty_as_of ) {
			return notReadText || '';
		}
		return String( asOfTemplate || '%s' ).replace( '%s', formatCustomerDate( customer.loyalty_as_of ) );
	},

	/**
	 * Footer line: the oldest read time on this page, or nothing when none was read.
	 * @param {string} template - Translated "Points and tiers as of %s."
	 * @returns {string} The line, or '' when nothing on the page was read.
	 */
	customersAsOfLabel( template ) {
		const times = ( this.customers || [] )
			.filter( ( c ) => c && c.loyalty_known && c.loyalty_as_of )
			.map( ( c ) => Date.parse( c.loyalty_as_of ) )
			.filter( ( t ) => ! Number.isNaN( t ) );
		if ( times.length === 0 ) {
			return '';
		}
		return String( template || '%s' ).replace( '%s', formatCustomerDate( new Date( Math.min( ...times ) ).toISOString() ) );
	},

	/**
	 * Whether any row has an engagement label; the column stays hidden until one does.
	 * @returns {boolean} True when the Segment column should show.
	 */
	customersHaveSegments() {
		return ( this.customers || [] ).some( ( c ) => c && c.segment );
	},

	/**
	 * Debounced search handler; resets to page 1.
	 * @returns {void}
	 */
	onCustomersSearch() {
		clearTimeout( this.customersSearchTimer );
		this.customersSearchTimer = setTimeout( () => {
			this.customersPage = 1;
			this.loadCustomers();
		}, 300 );
	},

	/**
	 * Changes the list page.
	 * @param {number} page - Target page number.
	 * @returns {void}
	 */
	goToCustomersPage( page ) {
		if ( page < 1 || page > this.customersTotalPages ) {
			return;
		}
		this.customersPage = page;
		this.loadCustomers();
	},

	/**
	 * Opens the detail view for a member and loads their activity.
	 * @param {number} userId - WP user ID.
	 * @returns {Promise<void>}
	 */
	async openCustomer( userId ) {
		const requestVersion = ++this.customerRequestVersion;
		this.customerDetailLoading = true;
		this.selectedCustomer = { state: 'loading', userId };
		this.activities = [];
		this.activitiesPage = 1;
		this.activitiesHasMore = false;
		this.customerGiftcards = { purchased: [], redeemed: [] };
		this.resetRewardRefunds();
		try {
			const response = await fetch( getRestUrl() + 'leat/v1/admin/customers/' + userId, {
				headers: { 'X-WP-Nonce': getNonce() },
			} );
			const data = await response.json();
			if ( ! response.ok ) {
				throw new Error( ( data && data.message ) ? data.message : 'HTTP ' + response.status );
			}
			if ( requestVersion !== this.customerRequestVersion ) {
				return;
			}
			this.selectedCustomer = Object.assign( { userId }, data );
			if ( data.state === 'ok' ) {
				this.loadActivities();
				this.loadGiftcards();
			}
		} catch ( err ) {
			if ( requestVersion === this.customerRequestVersion ) {
				this.selectedCustomer = { state: 'leat_unavailable', userId };
			}
		} finally {
			if ( requestVersion === this.customerRequestVersion ) {
				this.customerDetailLoading = false;
			}
		}
	},

	/**
	 * Returns to the list view.
	 * @returns {void}
	 */
	closeCustomer() {
		this.customerRequestVersion += 1;
		this.selectedCustomer = null;
		this.customerDetailLoading = false;
		this.adjustModalOpen = false;
		this.customerCopied = null;
		this.customerCopyMenuOpen = false;
		this.customerOpenMenuOpen = false;
		this.customerGiftcards = { purchased: [], redeemed: [] };
		this.resetRewardRefunds();
	},

	/**
	 * Full display name for the open contact, falling back to the email.
	 * @returns {string} The display name, or an empty string.
	 */
	customerFullName() {
		if ( ! this.selectedCustomer || this.selectedCustomer.state !== 'ok' ) {
			return '';
		}
		const contact = this.selectedCustomer.customer.contact;
		const name = [ contact.first_name, contact.last_name ].filter( Boolean ).join( ' ' ).trim();
		return name || contact.email || '';
	},

	/**
	 * Humanises a raw activity type slug (e.g. "credit_reception" → "Credit reception").
	 * @param {string} type - Raw type string from the activity feed.
	 * @returns {string} The readable label.
	 */
	activityTypeLabel( type ) {
		if ( ! type ) {
			return '';
		}
		const spaced = String( type ).replace( /[_-]+/g, ' ' ).trim();
		return spaced.charAt( 0 ).toUpperCase() + spaced.slice( 1 );
	},

	/**
	 * Deep-link to the contact in the Leat CRM (keyword search by email —
	 * the numeric contact ID is not exposed by the API here).
	 * @returns {string} The Leat dashboard URL, or an empty string.
	 */
	leatContactUrl() {
		if ( ! this.selectedCustomer || this.selectedCustomer.state !== 'ok' ) {
			return '';
		}
		const email = this.selectedCustomer.customer.contact.email || '';
		return 'https://business.leat.com/crm/contacts?keyword=' + encodeURIComponent( email );
	},

	/**
	 * Copies text to the clipboard and shows a transient "Copied!" state for the given key.
	 * @param {string} text - Value to copy.
	 * @param {string} key - Identifier of the button that triggered the copy.
	 * @returns {Promise<void>} Resolves once the text is copied.
	 */
	async copyToClipboard( text, key ) {
		if ( ! text ) {
			return;
		}
		let copied = false;

		// Prefer the async Clipboard API (secure contexts), but it can reject
		// when the document lacks focus or permission — fall through to the
		// legacy execCommand path in that case rather than failing.
		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			try {
				await navigator.clipboard.writeText( text );
				copied = true;
			} catch ( err ) {
				copied = false;
			}
		}
		if ( ! copied ) {
			try {
				const el = document.createElement( 'textarea' );
				el.value = text;
				el.setAttribute( 'readonly', '' );
				el.style.position = 'absolute';
				el.style.left = '-9999px';
				document.body.appendChild( el );
				el.select();
				copied = document.execCommand( 'copy' );
				document.body.removeChild( el );
			} catch ( err ) {
				copied = false;
			}
		}
		if ( ! copied ) {
			return;
		}

		this.customerCopied = key;
		if ( this.customerCopiedTimer ) {
			clearTimeout( this.customerCopiedTimer );
		}
		this.customerCopiedTimer = setTimeout( () => {
			this.customerCopied = null;
		}, 1500 );
	},

	/**
	 * Loads the next page of activity for the open customer.
	 * @param {boolean} append - Append to the existing list.
	 * @returns {Promise<void>}
	 */
	async loadActivities( append = false ) {
		if ( ! this.selectedCustomer || this.selectedCustomer.state !== 'ok' ) {
			return;
		}
		this.activitiesLoading = true;
		const requestVersion = this.customerRequestVersion;
		const userId = this.selectedCustomer.userId;
		try {
			const url = new URL( getRestUrl() + 'leat/v1/admin/customers/' + userId + '/activities', window.location.origin );
			url.searchParams.set( 'page', String( this.activitiesPage ) );
			url.searchParams.set( 'limit', '10' );
			const response = await fetch( url.toString(), { headers: { 'X-WP-Nonce': getNonce() } } );
			const data = await response.json();
			if ( ! response.ok ) {
				throw new Error( ( data && data.message ) ? data.message : 'HTTP ' + response.status );
			}
			if ( requestVersion !== this.customerRequestVersion || ! this.selectedCustomer || this.selectedCustomer.userId !== userId ) {
				return;
			}
			this.activities = append ? this.activities.concat( data.activities || [] ) : ( data.activities || [] );
			this.activitiesHasMore = !! ( data.pagination && data.pagination.has_more );
			this.loadRewardRefunds( data.activities || [] );
		} catch ( err ) {
			if ( requestVersion === this.customerRequestVersion && this.selectedCustomer && this.selectedCustomer.userId === userId ) {
				this.activitiesHasMore = false;
			}
		} finally {
			if ( requestVersion === this.customerRequestVersion && this.selectedCustomer && this.selectedCustomer.userId === userId ) {
				this.activitiesLoading = false;
			}
		}
	},

	/**
	 * Loads more activity rows.
	 * @returns {void}
	 */
	loadMoreActivities() {
		this.activitiesPage += 1;
		this.loadActivities( true );
	},

	// ── Reward refunds ────────────────────────────────────────────────────
	// A reward redemption whose coupon was never used can be refunded from its
	// activity row. The server decides every state; the UI only shows it.

	/**
	 * Clears the reward refund state when the open customer changes.
	 * @returns {void}
	 */
	resetRewardRefunds() {
		this.rewardRefunds = {};
		this.rewardRefundDialog = null;
		this.rewardRefundBusy = false;
		this.rewardRefundError = null;
		this.rewardRefundNotice = null;
		this.rewardRefundChecking = null;
	},

	/**
	 * Loads the refund state of the reward redemptions among these activity rows.
	 * @param {Array<{uuid?: string, type?: string}>} activities - Activity rows just loaded.
	 * @returns {Promise<void>}
	 */
	async loadRewardRefunds( activities ) {
		if ( ! this.selectedCustomer || this.selectedCustomer.state !== 'ok' ) {
			return;
		}
		const uuids = ( activities || [] )
			.filter( ( a ) => a && a.uuid && ( a.type === 'reward_reception' || a.type === 'digital_reward_reception' ) )
			.map( ( a ) => a.uuid );
		if ( uuids.length === 0 ) {
			return;
		}
		const requestVersion = this.customerRequestVersion;
		const userId = this.selectedCustomer.userId;
		try {
			const url = new URL( getRestUrl() + 'leat/v1/admin/customers/' + userId + '/reward-refunds', window.location.origin );
			url.searchParams.set( 'receptions', uuids.join( ',' ) );
			const response = await fetch( url.toString(), { headers: { 'X-WP-Nonce': getNonce() } } );
			const data = await response.json();
			if ( ! response.ok ) {
				throw new Error( ( data && data.message ) ? data.message : 'HTTP ' + response.status );
			}
			if ( requestVersion !== this.customerRequestVersion || ! this.selectedCustomer || this.selectedCustomer.userId !== userId ) {
				return;
			}
			this.rewardRefunds = Object.assign( {}, this.rewardRefunds, ( data && data.statuses ) || {} );
		} catch ( err ) {
			// No state means no refund action: the rows stay as they were.
		}
	},

	/**
	 * The refund state of an activity row, or null when it can't be refunded here.
	 * @param {{uuid?: string}} activity - Activity row.
	 * @returns {object|null} The row's refund state.
	 */
	rewardRefundFor( activity ) {
		if ( ! activity || ! activity.uuid ) {
			return null;
		}
		return this.rewardRefunds[ activity.uuid ] || null;
	},

	/**
	 * How a used reward's coupon is used, for the row label.
	 * @param {{uuid?: string}} activity - Activity row.
	 * @returns {string} One of 'returned' (an order refund returned its points), 'paid' (a paid order), 'used' (a refunded order), 'awaiting' (an order awaiting payment), 'order' (any other order still lists it), 'none' (no order known), or ''.
	 */
	rewardRefundUseKind( activity ) {
		const status = this.rewardRefundFor( activity );
		if ( ! status || status.state !== 'used' ) {
			return '';
		}
		const use = status.use || {};
		if ( use.returned && use.order_number ) {
			return 'returned';
		}
		if ( ! use.order_number ) {
			return 'none';
		}
		if ( use.paid ) {
			return 'paid';
		}
		if ( use.order_status === 'refunded' ) {
			return 'used';
		}
		return use.order_status === 'pending' || use.order_status === 'on-hold' ? 'awaiting' : 'order';
	},

	/**
	 * Asks Leat again about a refund whose answer was lost. Sending the same reversal twice is
	 * safe: Leat refuses a second one (80210), which the server records as refunded.
	 * @param {{uuid: string}} activity - Activity row.
	 * @returns {Promise<void>}
	 */
	async checkRewardRefund( activity ) {
		const status = this.rewardRefundFor( activity );
		if ( ! status || status.state !== 'unconfirmed' || this.rewardRefundChecking || ! this.selectedCustomer || this.selectedCustomer.state !== 'ok' ) {
			return;
		}
		const uuid = activity.uuid;
		const userId = this.selectedCustomer.userId;
		const requestVersion = this.customerRequestVersion;
		this.rewardRefundChecking = uuid;
		this.rewardRefundNotice = null;
		try {
			const response = await fetch( getRestUrl() + 'leat/v1/admin/customers/' + userId + '/reward-receptions/' + encodeURIComponent( uuid ) + '/refund/check', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': getNonce() },
				body: '{}',
			} );
			let data = null;
			try {
				data = await response.json();
			} catch ( parseErr ) {
				data = null;
			}
			if ( requestVersion !== this.customerRequestVersion ) {
				return;
			}
			const next = response.ok ? ( data && data.status ) : ( data && data.data && data.data.refund );
			if ( next ) {
				this.rewardRefunds = Object.assign( {}, this.rewardRefunds, { [ uuid ]: next } );
			}
			const message = ( data && data.message ) || ( response.ok ? '' : 'HTTP ' + response.status );
			this.rewardRefundNotice = { type: response.ok ? 'success' : 'error', message };
			if ( response.ok ) {
				this.refreshCustomerBalance();
			}
		} catch ( err ) {
			if ( requestVersion === this.customerRequestVersion ) {
				this.rewardRefundNotice = { type: 'error', message: err instanceof Error ? err.message : String( err ) };
			}
		} finally {
			if ( requestVersion === this.customerRequestVersion ) {
				this.rewardRefundChecking = null;
			}
		}
	},

	/**
	 * Points a refund of this row returns: what the coupon recorded, else what the row spent.
	 * @param {{uuid?: string, credits?: number}} activity - Activity row.
	 * @returns {number} Points, or 0 when unknown.
	 */
	rewardRefundCredits( activity ) {
		const status = this.rewardRefundFor( activity );
		if ( status && status.credits > 0 ) {
			return status.credits;
		}
		const spent = activity ? Math.abs( parseInt( activity.credits, 10 ) ) : 0;
		return isNaN( spent ) ? 0 : spent;
	},

	/**
	 * Opens the confirmation for refunding a reward redemption.
	 * @param {{uuid: string, credits?: number}} activity - Activity row.
	 * @returns {void}
	 */
	openRewardRefund( activity ) {
		const status = this.rewardRefundFor( activity );
		if ( ! status || status.state !== 'available' ) {
			return;
		}
		this.rewardRefundError = null;
		this.rewardRefundNotice = null;
		this.rewardRefundDialog = {
			uuid: activity.uuid,
			credits: this.rewardRefundCredits( activity ),
			coupon: status.coupon || '',
		};
	},

	/**
	 * Closes the confirmation unless a refund is running.
	 * @returns {void}
	 */
	closeRewardRefund() {
		if ( ! this.rewardRefundBusy ) {
			this.rewardRefundDialog = null;
		}
	},

	/**
	 * Fills the dialog's question with the number of points.
	 * @param {string} template - Translated text with a %d placeholder.
	 * @returns {string} The question.
	 */
	rewardRefundQuestion( template ) {
		const credits = this.rewardRefundDialog ? this.rewardRefundDialog.credits : 0;
		return String( template ).replace( '%d', String( credits ) );
	},

	/**
	 * Refunds the reward in the open confirmation and shows what happened.
	 * @returns {Promise<void>}
	 */
	async submitRewardRefund() {
		if ( ! this.rewardRefundDialog || this.rewardRefundBusy || ! this.selectedCustomer || this.selectedCustomer.state !== 'ok' ) {
			return;
		}
		const { uuid } = this.rewardRefundDialog;
		const userId = this.selectedCustomer.userId;
		const requestVersion = this.customerRequestVersion;
		this.rewardRefundBusy = true;
		this.rewardRefundError = null;
		try {
			const response = await fetch( getRestUrl() + 'leat/v1/admin/customers/' + userId + '/reward-receptions/' + encodeURIComponent( uuid ) + '/refund', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': getNonce() },
				body: '{}',
			} );
			let data = null;
			try {
				data = await response.json();
			} catch ( parseErr ) {
				data = null;
			}
			if ( requestVersion !== this.customerRequestVersion ) {
				return;
			}
			const status = response.ok ? ( data && data.status ) : ( data && data.data && data.data.refund );
			if ( status ) {
				this.rewardRefunds = Object.assign( {}, this.rewardRefunds, { [ uuid ]: status } );
			}
			if ( ! response.ok ) {
				throw new Error( ( data && data.message ) ? data.message : 'HTTP ' + response.status );
			}
			this.rewardRefundDialog = null;
			this.rewardRefundNotice = { type: 'success', message: ( data && data.message ) || '' };
			this.refreshCustomerBalance();
		} catch ( err ) {
			if ( requestVersion === this.customerRequestVersion ) {
				this.rewardRefundError = err instanceof Error ? err.message : String( err );
			}
		} finally {
			if ( requestVersion === this.customerRequestVersion ) {
				this.rewardRefundBusy = false;
			}
		}
	},

	/**
	 * Re-reads the open customer's balance from Leat after a refund.
	 * @returns {Promise<void>}
	 */
	async refreshCustomerBalance() {
		if ( ! this.selectedCustomer || this.selectedCustomer.state !== 'ok' ) {
			return;
		}
		const requestVersion = this.customerRequestVersion;
		const userId = this.selectedCustomer.userId;
		try {
			const response = await fetch( getRestUrl() + 'leat/v1/admin/customers/' + userId, {
				headers: { 'X-WP-Nonce': getNonce() },
			} );
			const data = await response.json();
			if ( ! response.ok || ! data || data.state !== 'ok' ) {
				return;
			}
			if ( requestVersion !== this.customerRequestVersion || ! this.selectedCustomer || this.selectedCustomer.userId !== userId || this.selectedCustomer.state !== 'ok' ) {
				return;
			}
			this.selectedCustomer.customer.contact = data.customer.contact;
		} catch ( err ) {
			// Keep the shown balance; a reload shows the new one.
		}
	},

	/**
	 * Loads the gift cards the open customer has bought and redeemed.
	 * Read-only, order-local — never hits the Leat API.
	 * @returns {Promise<void>}
	 */
	async loadGiftcards() {
		if ( ! this.selectedCustomer || this.selectedCustomer.state !== 'ok' ) {
			return;
		}
		this.customerGiftcardsLoading = true;
		const requestVersion = this.customerRequestVersion;
		const userId = this.selectedCustomer.userId;
		try {
			const response = await fetch( getRestUrl() + 'leat/v1/admin/customers/' + userId + '/giftcards', {
				headers: { 'X-WP-Nonce': getNonce() },
			} );
			const data = await response.json();
			if ( ! response.ok ) {
				throw new Error( ( data && data.message ) ? data.message : 'HTTP ' + response.status );
			}
			if ( requestVersion !== this.customerRequestVersion || ! this.selectedCustomer || this.selectedCustomer.userId !== userId ) {
				return;
			}
			this.customerGiftcards = {
				purchased: data.purchased || [],
				redeemed: data.redeemed || [],
			};
		} catch ( err ) {
			if ( requestVersion === this.customerRequestVersion && this.selectedCustomer && this.selectedCustomer.userId === userId ) {
				this.customerGiftcards = { purchased: [], redeemed: [] };
			}
		} finally {
			if ( requestVersion === this.customerRequestVersion && this.selectedCustomer && this.selectedCustomer.userId === userId ) {
				this.customerGiftcardsLoading = false;
			}
		}
	},

	/**
	 * Formats a unix timestamp (seconds) as a YYYY-MM-DD date, or '' when absent.
	 * @param {number} ts - Unix timestamp in seconds.
	 * @returns {string} The date, or an empty string.
	 */
	giftcardExpiryLabel( ts ) {
		if ( ! ts ) {
			return '';
		}
		const d = new Date( ts * 1000 );
		if ( isNaN( d.getTime() ) ) {
			return '';
		}
		return d.toISOString().substring( 0, 10 );
	},

	/**
	 * Opens the adjust-points modal.
	 * @returns {void}
	 */
	openAdjustModal() {
		this.adjustAmount = '';
		this.adjustError = null;
		this.adjustConfirmOverdraw = false;
		this.adjustModalOpen = true;
	},

	/**
	 * True when the entered adjustment would drop the balance below zero.
	 * @returns {boolean} Whether the balance would go below zero.
	 */
	adjustWouldGoNegative() {
		const amount = parseInt( this.adjustAmount, 10 );
		if ( isNaN( amount ) || ! this.selectedCustomer || this.selectedCustomer.state !== 'ok' ) {
			return false;
		}
		const current = this.selectedCustomer.customer.contact.balance.credits;
		return ( current + amount ) < 0;
	},

	/**
	 * Submits a points adjustment and refreshes balance + activity.
	 * @returns {Promise<void>}
	 */
	async submitAdjustPoints() {
		const amount = parseInt( this.adjustAmount, 10 );
		if ( isNaN( amount ) || amount === 0 ) {
			this.adjustError = adminText( 'nonZeroWhole', 'Enter a non-zero whole number.' );
			return;
		}
		// Spec decision 5: over-deduction is warn-AND-confirm, not blocked.
		if ( this.adjustWouldGoNegative() && ! this.adjustConfirmOverdraw ) {
			this.adjustError = adminText( 'confirmNegative', 'Tick the confirmation to allow a negative balance.' );
			return;
		}
		this.adjustBusy = true;
		this.adjustError = null;
		try {
			const userId = this.selectedCustomer.userId;
			const prevBalance = this.selectedCustomer.customer.contact.balance.credits;
			let response;
			let data;
			try {
				response = await fetch( getRestUrl() + 'leat/v1/admin/customers/' + userId + '/adjust-points', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': getNonce() },
					body: JSON.stringify( { credits: amount } ),
				} );
				data = await response.json();
			} catch ( err ) {
				// No readable answer (the connection dropped, or a proxy's error page or a PHP
				// fatal came back): the request may still have reached Leat.
				this.adjustmentUnconfirmed( adjustUnconfirmedMessage() );
				return;
			}
			if ( ! response.ok && data && data.code === 'adjust_unconfirmed' ) {
				this.adjustmentUnconfirmed( data.message || adjustUnconfirmedMessage() );
				return;
			}
			if ( ! response.ok ) {
				throw new Error( ( data && data.message ) ? data.message : 'HTTP ' + response.status );
			}
			// data.balance can be null if the re-fetch failed; keep the optimistic value then.
			this.selectedCustomer.customer.contact.balance.credits =
				( data.balance === null || data.balance === undefined ) ? ( prevBalance + amount ) : data.balance;
			this.adjustModalOpen = false;
			this.activitiesPage = 1;
			this.loadActivities();
		} catch ( err ) {
			this.adjustError = err instanceof Error ? err.message : String( err );
		} finally {
			this.adjustBusy = false;
		}
	},

	/**
	 * Handles an adjustment Leat may have booked without confirming it (#247).
	 *
	 * Doesn't invite a blind retry: clears the amount, says to check first, and
	 * shows what Leat has now.
	 * @param {string} message - What to tell the admin.
	 * @returns {void}
	 */
	adjustmentUnconfirmed( message ) {
		this.adjustAmount = '';
		this.adjustConfirmOverdraw = false;
		this.adjustError = message;
		this.refreshCustomerBalance();
		this.activitiesPage = 1;
		this.loadActivities();
	},

	/**
	 * Forgets an unconfirmed earn rule award once the merchant checked it in Leat.
	 * The claim stays, so the customer still can't claim the rule again.
	 * @param {number} ruleId - Earn rule ID.
	 * @returns {Promise<void>}
	 */
	async clearUnconfirmedAward( ruleId ) {
		if ( ! this.selectedCustomer || ! this.selectedCustomer.customer ) {
			return;
		}
		this.unconfirmedAwardBusy = true;
		this.unconfirmedAwardError = null;
		try {
			const userId = this.selectedCustomer.userId;
			const response = await fetch( getRestUrl() + 'leat/v1/admin/customers/' + userId + '/unconfirmed-awards/' + ruleId, {
				method: 'DELETE',
				headers: { 'X-WP-Nonce': getNonce() },
			} );
			const data = await response.json();
			if ( ! response.ok ) {
				throw new Error( ( data && data.message ) ? data.message : 'HTTP ' + response.status );
			}
			this.selectedCustomer.customer.unconfirmed_awards = Array.isArray( data.unconfirmed_awards ) ? data.unconfirmed_awards : [];
		} catch ( err ) {
			this.unconfirmedAwardError = err instanceof Error ? err.message : String( err );
		} finally {
			this.unconfirmedAwardBusy = false;
		}
	},

	/**
	 * Sets the active earn rule for editing (deep-clones to avoid mutating the list).
	 * @param {object|null} rule - Rule object, or null to deselect.
	 * @returns {void}
	 */
	selectEarnRule( rule ) {
		this.activeEarnRule = rule ? JSON.parse( JSON.stringify( rule ) ) : null;
		this.earnRuleError = null;
		this.earnRuleSaved = false;
		this.earnRuleIconPickerOpen = false;

		if ( this.activeEarnRule ) {
			// Rules saved before tiers existed may carry no list at all.
			if ( ! Array.isArray( this.activeEarnRule.leatTierUuids ) ) {
				this.activeEarnRule.leatTierUuids = [];
			}

			// Leat computes Place order points itself, so those rules have no Tiers field.
			if ( this.activeEarnRule.type?.value !== 'PLACE_ORDER' ) {
				this.loadEarnRuleTiers();
			}
		}
	},

	/**
	 * Loads the store's Leat tiers once per page load, for the Tiers field.
	 * @returns {Promise<void>}
	 */
	async loadEarnRuleTiers() {
		if ( this.earnRuleTiersLoaded || this.earnRuleTiersLoading ) return;

		this.earnRuleTiersLoading = true;
		this.earnRuleTiersError = null;

		try {
			const response = await fetch( getRestUrl() + 'leat/v1/tiers', {
				headers: { 'X-WP-Nonce': getNonce() },
			} );
			const data = await response.json();

			if ( ! response.ok ) {
				throw new Error( ( data && data.message ) ? data.message : `HTTP ${ response.status }` );
			}

			this.earnRuleTiers = ( Array.isArray( data?.tiers ) ? data.tiers : [] )
				.filter( ( tier ) => tier && typeof tier.id === 'string' && tier.id !== '' );
			this.earnRuleTiersLoaded = true;
		} catch ( err ) {
			this.earnRuleTiersError = err instanceof Error ? err.message : String( err );
		} finally {
			this.earnRuleTiersLoading = false;
		}
	},

	/**
	 * The tiers the active earn rule can be limited to: the store's Leat tiers,
	 * then any stored tier Leat no longer lists, so it can be seen and unticked.
	 * @returns {Array<{id: string, name: string, unknown: boolean}>} Tier options, known tiers first.
	 */
	earnRuleTierOptions() {
		const options = this.earnRuleTiers.map( ( tier ) => ( {
			id: tier.id,
			name: tier.name || tier.id,
			unknown: false,
		} ) );
		const selected = Array.isArray( this.activeEarnRule?.leatTierUuids ) ? this.activeEarnRule.leatTierUuids : [];

		// Only flag stored tiers as unknown once Leat's list has loaded.
		if ( this.earnRuleTiersLoaded ) {
			selected
				.filter( ( id ) => ! options.some( ( option ) => option.id === id ) )
				.forEach( ( id ) => options.push( { id, name: id, unknown: true } ) );
		}

		return options;
	},

	/**
	 * Fetches every page of a WordPress REST collection.
	 * @param {string} path - Route plus query string, without the REST root.
	 * @returns {Promise<Array>} All items across pages.
	 */
	async fetchAllRestPages( path ) {
		const items = [];
		let page = 1;
		let totalPages = 1;

		do {
			const separator = path.includes( '?' ) ? '&' : '?';
			const response = await fetch( `${ getRestUrl() }${ path }${ separator }per_page=100&page=${ page }`, {
				headers: { 'X-WP-Nonce': getNonce() },
			} );
			const data = await response.json();

			if ( ! response.ok ) {
				throw new Error( ( data && data.message ) ? data.message : `HTTP ${ response.status }` );
			}

			items.push( ...( Array.isArray( data ) ? data : [] ) );
			totalPages = parseInt( response.headers.get( 'X-WP-TotalPages' ) || '1', 10 ) || 1;
			page++;
		} while ( page <= totalPages );

		return items;
	},

	/**
	 * Loads the registered icon collections and icons once per page load.
	 * @returns {Promise<void>}
	 */
	async loadEarnRuleIcons() {
		if ( ! this.earnRuleIconsSupported || this.earnRuleIconsLoaded || this.earnRuleIconsLoading ) return;

		this.earnRuleIconsLoading = true;
		this.earnRuleIconsError = null;

		try {
			const [ collections, icons ] = await Promise.all( [
				this.fetchAllRestPages( 'wp/v2/icon-collections?_fields=slug,label' ),
				this.fetchAllRestPages( 'wp/v2/icons?_fields=name,label,content,collection' ),
			] );
			this.earnRuleIconCollections = collections;
			this.earnRuleIcons = icons;
			this.earnRuleIconsLoaded = true;
		} catch ( err ) {
			this.earnRuleIconsError = err instanceof Error ? err.message : String( err );
		} finally {
			this.earnRuleIconsLoading = false;
		}
	},

	/**
	 * Opens the icon picker for the active earn rule.
	 * @returns {void}
	 */
	openEarnRuleIconPicker() {
		this.earnRuleIconSearch = '';
		this.earnRuleIconCollection = '';
		this.earnRuleIconUploadError = null;
		this.earnRuleIconPickerOpen = true;
		this.loadEarnRuleIcons();
	},

	/**
	 * Icons in the selected collection tab that match the search term.
	 * @returns {Array} Matching icons.
	 */
	filteredEarnRuleIcons() {
		const term = this.earnRuleIconSearch.trim().toLowerCase();
		return this.earnRuleIcons.filter( ( icon ) => {
			if ( this.earnRuleIconCollection && icon.collection !== this.earnRuleIconCollection ) return false;
			if ( ! term ) return true;
			return icon.name.toLowerCase().includes( term ) || ( icon.label || '' ).toLowerCase().includes( term );
		} );
	},

	/**
	 * Picks an icon for the active earn rule and closes the picker.
	 * @param {{name: string}} icon - Registered icon.
	 * @returns {void}
	 */
	selectEarnRuleIcon( icon ) {
		if ( ! this.activeEarnRule?.icon ) return;
		this.activeEarnRule.icon.value = icon.name;
		this.earnRuleIconPickerOpen = false;
	},

	/**
	 * Uploads an SVG to the "Your icons" collection and selects it.
	 *
	 * The server sanitizes the file and rejects outline (stroke) icons and
	 * basic shapes with a reason, which is shown in the picker.
	 * @param {object} event - Change event of the file input.
	 * @returns {Promise<void>} Resolves once the upload finishes.
	 */
	async uploadEarnRuleIcon( event ) {
		const input = event.target;
		const file = input.files && input.files[ 0 ];
		input.value = '';
		if ( ! file ) return;

		this.earnRuleIconUploadError = null;

		if ( ! /\.svg$/i.test( file.name ) && file.type !== 'image/svg+xml' ) {
			this.earnRuleIconUploadError = input.dataset.errorType;
			return;
		}
		if ( file.size > Number( input.dataset.maxBytes ) ) {
			this.earnRuleIconUploadError = input.dataset.errorSize;
			return;
		}

		this.earnRuleIconUploading = true;

		try {
			const label = file.name.replace( /\.svg$/i, '' ).replace( /[-_]+/g, ' ' ).trim() || input.dataset.defaultLabel;
			const response = await fetch( getRestUrl() + 'leat/v1/admin/icons', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': getNonce(),
				},
				body: JSON.stringify( { label, svg: await file.text() } ),
			} );
			const data = await response.json();

			if ( ! response.ok ) {
				throw new Error( ( data && data.message ) ? data.message : `HTTP ${ response.status }` );
			}

			// The new icon is registered from the next request on, so reload
			// the registry (and the "Your icons" collection) before selecting it.
			this.earnRuleIconsLoaded = false;
			await this.loadEarnRuleIcons();
			this.selectEarnRuleIcon( data );
		} catch ( err ) {
			this.earnRuleIconUploadError = err instanceof Error ? err.message : String( err );
		} finally {
			this.earnRuleIconUploading = false;
		}
	},

	/**
	 * Deletes an uploaded icon. Rules that use it fall back to their type icon.
	 * @param {{name: string}} icon - Icon from the "Your icons" collection.
	 * @returns {Promise<void>}
	 */
	async deleteEarnRuleIcon( icon ) {
		this.earnRuleIconUploadError = null;

		try {
			const slug = icon.name.split( '/' )[ 1 ];
			const response = await fetch( getRestUrl() + 'leat/v1/admin/icons/' + encodeURIComponent( slug ), {
				method: 'DELETE',
				headers: { 'X-WP-Nonce': getNonce() },
			} );

			if ( ! response.ok ) {
				const data = await response.json().catch( () => null );
				throw new Error( ( data && data.message ) ? data.message : `HTTP ${ response.status }` );
			}

			this.earnRuleIcons = this.earnRuleIcons.filter( ( i ) => i.name !== icon.name );
			if ( this.activeEarnRule?.icon?.value === icon.name ) {
				this.activeEarnRule.icon.value = '';
			}
		} catch ( err ) {
			this.earnRuleIconUploadError = err instanceof Error ? err.message : String( err );
		}
	},

	/**
	 * Reverts the active earn rule to its rule-type default icon.
	 * @returns {void}
	 */
	clearEarnRuleIcon() {
		if ( ! this.activeEarnRule?.icon ) return;
		this.activeEarnRule.icon.value = '';
		// The default's preview comes from the registry list.
		this.loadEarnRuleIcons();
	},

	/**
	 * The icon name saved on the server for the active earn rule.
	 * @returns {string} Saved icon name, or '' for the default.
	 */
	savedEarnRuleIcon() {
		const saved = this.earnRules.find( ( r ) => r.id === this.activeEarnRule?.id );
		return saved?.icon?.value || '';
	},

	/**
	 * SVG markup previewing the active earn rule's current icon selection.
	 *
	 * Uses the server-rendered `svg` while the selection is unchanged, and the
	 * registry's sanitized content once the merchant picks something else.
	 * @returns {string} SVG markup, or '' when nothing can be previewed yet.
	 */
	earnRuleIconPreview() {
		const rule = this.activeEarnRule;
		if ( ! rule ) return '';

		const value = rule.icon?.value || '';
		if ( value === this.savedEarnRuleIcon() && rule.svg ) {
			return rule.svg;
		}

		const name = value || rule.icon?.default || '';
		const icon = this.earnRuleIcons.find( ( i ) => i.name === name );
		return icon ? icon.content : '';
	},

	/**
	 * Human-readable label of the selected icon.
	 * @returns {string} Icon label, or the raw name when it is not loaded.
	 */
	earnRuleIconLabel() {
		const value = this.activeEarnRule?.icon?.value || '';
		const icon = this.earnRuleIcons.find( ( i ) => i.name === value );
		return icon ? icon.label : value;
	},

	/**
	 * The request body that saves an earn rule.
	 * @param {object} rule - Earn rule being edited.
	 * @returns {object} Body for POST /leat/v1/admin/earn-rules.
	 */
	earnRuleSaveBody( rule ) {
		const type = rule.type?.value;
		const body = {
			id: rule.id,
			type,
			label: rule.label?.value,
			status: rule.status?.value,
			title: rule.title?.value || adminText( 'newRule', 'New rule' ),
			startsAt: rule.startsAt?.value,
			expiresAt: rule.expiresAt?.value,
			minimumOrderAmount: rule.minimumOrderAmount?.value,
			credits: type === 'PLACE_ORDER' ? 0 : Number( rule.credits?.value || 0 ),
			socialHandle: rule.socialHandle?.value,
		};

		// Type-specific fields: only sent for the types that use them. A "Visit a
		// link" rule opens its link on claim; Place order and custom event rules
		// can link their "Automatic" badge to a page.
		if ( [ 'VISIT_LINK', 'PLACE_ORDER', 'CUSTOM_EVENT' ].includes( type ) ) {
			body.linkUrl = rule.linkUrl?.value || '';
		}
		if ( type === 'CUSTOM_EVENT' ) {
			body.eventKey = rule.eventKey?.value || '';
		}

		// Tiers, never for Place order rules: Leat computes order points itself.
		if ( type !== 'PLACE_ORDER' && Array.isArray( rule.leatTierUuids ) ) {
			body.leatTierUuids = rule.leatTierUuids.filter( ( id ) => typeof id === 'string' && id !== '' );
		}

		// Optional copy; empty keeps the block's button text and shows no instructions.
		if ( rule.buttonText ) {
			body.buttonText = rule.buttonText.value ?? '';
		}
		if ( rule.instructions ) {
			body.instructions = rule.instructions.value ?? '';
		}

		// Only send the icon when this site can pick one; older WordPress
		// versions leave any stored icon untouched.
		if ( this.earnRuleIconsSupported ) {
			body.icon = rule.icon?.value || '';
		}

		return body;
	},

	/**
	 * Saves the active earn rule to POST /leat/v1/admin/earn-rules.
	 * @param {boolean} [activate] - Publish the rule while saving.
	 * @returns {Promise<void>}
	 */
	async saveEarnRule( activate ) {
		if ( ! this.activeEarnRule ) return;

		if ( activate ) {
			this.activeEarnRule.status.value = 'publish';
		}

		this.earnRulesSaving = true;
		this.earnRuleError = null;
		this.earnRuleSaved = false;

		const body = this.earnRuleSaveBody( this.activeEarnRule );

		try {
			const response = await fetch( getRestUrl() + 'leat/v1/admin/earn-rules', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': getNonce(),
				},
				body: JSON.stringify( body ),
			} );

			const data = await response.json();

			if ( ! response.ok ) {
				throw new Error( ( data && data.message ) ? data.message : `HTTP ${ response.status }` );
			}

			const idx = this.earnRules.findIndex( ( r ) => r.id === data.id );
			if ( idx >= 0 ) {
				this.earnRules[ idx ] = data;
			} else {
				this.earnRules.push( data );
			}
			this.activeEarnRule = JSON.parse( JSON.stringify( data ) );
			this.earnRuleSaved = true;
			setTimeout( () => { this.earnRuleSaved = false; }, 3000 );
		} catch ( err ) {
			this.earnRuleError = err instanceof Error ? err.message : String( err );
		} finally {
			this.earnRulesSaving = false;
		}
	},

	/**
	 * Fetches all spend rules from GET /leat/v1/admin/spend-rules.
	 * @returns {Promise<void>}
	 */
	async loadSpendRules() {
		this.spendRulesLoading = true;
		this.spendRuleError = null;

		try {
			const response = await fetch(
				getRestUrl() + 'leat/v1/admin/spend-rules?status=publish,draft',
				{ headers: { 'X-WP-Nonce': getNonce() } }
			);

			if ( ! response.ok ) {
				throw new Error( `HTTP ${ response.status }` );
			}

			const data = await response.json();
			this.spendRules = Array.isArray( data ) ? data : [];
		} catch ( err ) {
			this.spendRuleError = err instanceof Error ? err.message : String( err );
		} finally {
			this.spendRulesLoading = false;
		}
	},

	/**
	 * Sets the active spend rule for editing (deep-clones to avoid mutating the list).
	 * @param {object|null} rule - Rule object, or null to deselect.
	 * @returns {void}
	 */
	selectSpendRule( rule ) {
		this.activeSpendRule = rule ? this.prepareSpendRuleForEdit( rule ) : null;
		this.spendRuleError = null;
		this.spendRuleSaved = false;
		this.productSearchTerm = '';
		this.productSearchResults = [];
		this.categorySearchTerm = '';
		this.categorySearchResults = [];

		// Pre-load product/category names for display.
		if ( rule ) {
			const productIds = rule.selectedProducts?.value;
			if ( Array.isArray( productIds ) && productIds.length ) {
				this.loadProductsByIds( productIds );
			}
			const categoryIds = rule.selectedCategories?.value;
			if ( Array.isArray( categoryIds ) && categoryIds.length ) {
				this.loadCategoriesByIds( categoryIds );
			}
		}
	},

	// ── Reward coupon options (expiry, combinations, minimum requirement, button text) ──

	/**
	 * Deep-clones a spend rule for the edit form and derives the form-only state:
	 * which minimum purchase requirement is chosen, and a combinations array for
	 * the checkbox bindings.
	 * @param {object} rule - Spend rule from the REST API.
	 * @returns {object} The rule to bind to the edit form.
	 */
	prepareSpendRuleForEdit( rule ) {
		const clone = JSON.parse( JSON.stringify( rule ) );

		if ( clone.combinesWith && ! Array.isArray( clone.combinesWith.value ) ) {
			clone.combinesWith.value = [];
		}

		if ( Number( clone.minimumQuantity?.value ) > 0 ) {
			clone.minimumRequirement = 'quantity';
		} else if ( Number( clone.minimumPurchaseAmount?.value ) > 0 ) {
			clone.minimumRequirement = 'amount';
		} else {
			clone.minimumRequirement = 'none';
		}

		return clone;
	},

	/**
	 * The combination checkboxes for a spend rule. A free shipping reward can't
	 * be combined with shipping discounts.
	 * @param {object|null} rule - Spend rule being edited.
	 * @returns {Array<[string, {label: string}]>} Option key and label pairs.
	 */
	spendRuleCombinationOptions( rule ) {
		const options = Object.entries( rule?.combinesWith?.options || {} );
		return rule?.type?.value === 'FREE_SHIPPING'
			? options.filter( ( [ key ] ) => key !== 'shipping' )
			: options;
	},

	/**
	 * The largest discount expiration for the chosen unit: ten years.
	 * @param {object|null} rule - Spend rule being edited.
	 * @returns {number} The largest number of days, months or years.
	 */
	spendRuleExpiryMax( rule ) {
		return { days: 3650, months: 120, years: 10 }[ rule?.discountExpiryUnit?.value ] || 1;
	},

	/**
	 * The coupon option fields of the save request. Every field is sent with a
	 * concrete value, because the server keeps a stored value for a missing one.
	 * @param {object} rule - Spend rule being edited.
	 * @returns {object} Request fields keyed by REST parameter name.
	 */
	spendRuleCouponOptionsBody( rule ) {
		const body = {};
		const requirement = rule.minimumRequirement || 'none';

		if ( rule.discountExpiryUnit ) {
			body.discountExpiryUnit = rule.discountExpiryUnit.value || 'never';
		}

		if ( rule.discountExpiryAmount ) {
			const amount = parseInt( rule.discountExpiryAmount.value, 10 );
			body.discountExpiryAmount = Number.isFinite( amount ) ? amount : 1;
		}

		if ( rule.combinesWith ) {
			const allowed = this.spendRuleCombinationOptions( rule ).map( ( [ key ] ) => key );
			body.combinesWith = ( Array.isArray( rule.combinesWith.value ) ? rule.combinesWith.value : [] )
				.filter( ( key ) => allowed.includes( key ) );
		}

		if ( rule.minimumPurchaseAmount ) {
			body.minimumPurchaseAmount = requirement === 'amount' ? Number( rule.minimumPurchaseAmount.value ) || 0 : 0;
		}

		if ( rule.minimumQuantity ) {
			const quantity = parseInt( rule.minimumQuantity.value, 10 );
			body.minimumQuantity = requirement === 'quantity' && Number.isFinite( quantity ) ? quantity : 0;
		}

		if ( rule.buttonText && rule.buttonText.value !== null && rule.buttonText.value !== undefined ) {
			body.buttonText = rule.buttonText.value;
		}

		return body;
	},

	// ── Store credit and gift card rewards ──

	/**
	 * Whether a spend rule issues a Leat gift card (store credit or gift card)
	 * instead of a coupon.
	 * @param {object|null} rule - Spend rule.
	 * @returns {boolean} True for store credit and gift card rewards.
	 */
	isGiftcardRewardType( rule ) {
		return [ 'STORE_CREDIT', 'GIFT_CARD' ].includes( rule?.type?.value );
	},

	/**
	 * Loads the Leat gift card programs for the program picker, once.
	 * @returns {Promise<void>}
	 */
	async loadSpendRuleGiftcardPrograms() {
		if ( this.spendRuleGiftcardPrograms !== null || this.spendRuleGiftcardProgramsLoading ) return;

		this.spendRuleGiftcardProgramsLoading = true;
		this.spendRuleGiftcardProgramsError = null;

		try {
			const response = await fetch( getRestUrl() + 'leat/v1/onboarding/giftcard-programs', {
				headers: { 'X-WP-Nonce': getNonce() },
			} );
			const data = await response.json();

			if ( ! response.ok ) {
				throw new Error( ( data && data.message ) ? data.message : `HTTP ${ response.status }` );
			}

			this.spendRuleGiftcardPrograms = Array.isArray( data ) ? data : [];
		} catch ( err ) {
			this.spendRuleGiftcardProgramsError = err instanceof Error ? err.message : String( err );
		} finally {
			this.spendRuleGiftcardProgramsLoading = false;
		}
	},

	/**
	 * The program picker label: the name, its card value limits, and whether it is inactive.
	 * @param {{name: string, active?: boolean, min_amount_in_cents?: number|null, max_amount_in_cents?: number|null}} program - Leat gift card program.
	 * @returns {string} The option label.
	 */
	giftcardProgramOptionLabel( program ) {
		const amount = ( cents ) => ( cents / 100 ).toFixed( 2 );
		const min = Number( program?.min_amount_in_cents ) > 0 ? program.min_amount_in_cents : null;
		const max = Number( program?.max_amount_in_cents ) > 0 ? program.max_amount_in_cents : null;
		let label = program?.name || '';

		if ( min !== null && max !== null ) {
			label += ` (${ amount( min ) }–${ amount( max ) })`;
		} else if ( min !== null ) {
			label += ` (min ${ amount( min ) })`;
		} else if ( max !== null ) {
			label += ` (max ${ amount( max ) })`;
		}

		return program?.active === false ? `${ label } [inactive]` : label;
	},

	/**
	 * The gift card fields of the save request; only store credit and gift card
	 * rewards send them.
	 * @param {object} rule - Spend rule being edited.
	 * @returns {object} Request fields keyed by REST parameter name.
	 */
	spendRuleGiftcardBody( rule ) {
		if ( ! this.isGiftcardRewardType( rule ) ) return {};

		const value = Number( rule.giftcardValue?.value );

		return {
			giftcardValue: Number.isFinite( value ) && rule.giftcardValue?.value !== '' && rule.giftcardValue?.value !== null ? value : null,
			giftcardProgramUuid: rule.giftcardProgramUuid?.value || null,
		};
	},

	/**
	 * Saves the active spend rule to POST /leat/v1/admin/spend-rules.
	 * @param {boolean} [activate] - Whether to publish the rule as part of the save.
	 * @returns {Promise<void>} Resolves once the rule is saved.
	 */
	async saveSpendRule( activate ) {
		if ( ! this.activeSpendRule ) return;

		if ( activate ) {
			this.activeSpendRule.status.value = 'publish';
		}

		this.spendRulesSaving = true;
		this.spendRuleError = null;
		this.spendRuleSaved = false;

		const rule = this.activeSpendRule;
		const body = {
			id: rule.id,
			type: rule.type?.value,
			title: rule.title?.value || adminText( 'newRule', 'New rule' ),
			label: rule.label?.value,
			status: rule.status?.value,
			startsAt: rule.startsAt?.value,
			expiresAt: rule.expiresAt?.value,
			description: rule.description?.value,
			rewardTerms: rule.rewardTerms?.value,
			discountValue: rule.discountValue?.value,
			discountType: rule.discountType?.value,
			minimumPurchaseAmount: rule.minimumPurchaseAmount?.value,
			limitUsageToXItems: rule.limitUsageToXItems?.value,
			offlineOnly: rule.offlineOnly?.value,
			selectedProducts: rule.selectedProducts?.value,
			selectedCategories: rule.selectedCategories?.value,
			...this.spendRuleCouponOptionsBody( rule ),
			...this.spendRuleGiftcardBody( rule ),
		};

		try {
			const response = await fetch( getRestUrl() + 'leat/v1/admin/spend-rules', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': getNonce(),
				},
				body: JSON.stringify( body ),
			} );

			const data = await response.json();

			if ( ! response.ok ) {
				throw new Error( ( data && data.message ) ? data.message : `HTTP ${ response.status }` );
			}

			const idx = this.spendRules.findIndex( ( r ) => r.id === data.id );
			if ( idx >= 0 ) {
				this.spendRules[ idx ] = data;
			} else {
				this.spendRules.push( data );
			}
			this.activeSpendRule = this.prepareSpendRuleForEdit( data );
			this.spendRuleSaved = true;
			setTimeout( () => { this.spendRuleSaved = false; }, 3000 );
		} catch ( err ) {
			this.spendRuleError = err instanceof Error ? err.message : String( err );
		} finally {
			this.spendRulesSaving = false;
		}
	},

	/**
	 * Deletes an earn rule by ID via DELETE /leat/v1/admin/earn-rules/{id}.
	 * @param {number} id - Earn rule post ID.
	 * @returns {Promise<void>}
	 */
	/**
	 * Returns the earn rule types that can still be created.
	 * Restricted types (social, account, and birthday) can only exist once.
	 * PLACE_ORDER, VISIT_LINK (one per link) and CUSTOM_EVENT (one per event
	 * key) can have multiple instances.
	 * @returns {Array<{label:string,value:string}>} The types that can still be added.
	 */
	allowedEarnRuleTypes() {
		const restricted = [ 'LIKE_ON_FACEBOOK', 'FOLLOW_ON_TIKTOK', 'FOLLOW_ON_INSTAGRAM', 'FOLLOW_ON_X', 'NEWSLETTER_SIGNUP', 'CREATE_ACCOUNT', 'CELEBRATE_BIRTHDAY' ];
		const existing = this.earnRules.map( ( r ) => r.type?.value );
		return this.earnRuleTypes.filter( ( t ) => {
			if ( t.value === 'PLACE_ORDER' ) return true;
			return ! restricted.includes( t.value ) || ! existing.includes( t.value );
		} );
	},

	/**
	 * Opens the create earn rule dialog, resetting state.
	 */
	openCreateEarnRuleDialog() {
		const allowed = this.allowedEarnRuleTypes();
		this.earnRuleNewTitle = '';
		this.earnRuleNewType = allowed.length > 0 ? allowed[ 0 ].value : 'PLACE_ORDER';
		this.earnRuleCreateError = '';
		this.earnRuleDialogOpen = true;
	},

	/**
	 * Creates a new earn rule from the dialog form.
	 * @returns {Promise<void>}
	 */
	async createEarnRule() {
		this.earnRuleCreateError = '';

		if ( ! this.earnRuleNewTitle.trim() ) {
			this.earnRuleCreateError = adminText( 'titleRequired', 'Title is required.' );
			return;
		}

		this.earnRuleCreating = true;

		try {
			const response = await fetch( getRestUrl() + 'leat/v1/admin/earn-rules', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': getNonce(),
				},
				body: JSON.stringify( {
					title: this.earnRuleNewTitle.trim(),
					type: this.earnRuleNewType,
					status: 'draft',
				} ),
			} );

			const data = await response.json();

			if ( ! response.ok ) {
				throw new Error( ( data && data.message ) ? data.message : `HTTP ${ response.status }` );
			}

			this.earnRules.push( data );
			this.earnRuleDialogOpen = false;
			this.selectEarnRule( data );
		} catch ( err ) {
			this.earnRuleCreateError = err instanceof Error ? err.message : String( err );
		} finally {
			this.earnRuleCreating = false;
		}
	},

	async deleteEarnRule( id ) {
		this.earnRulesSaving = true;
		this.earnRuleError = null;

		try {
			const response = await fetch( getRestUrl() + `leat/v1/admin/earn-rules/${ id }`, {
				method: 'DELETE',
				headers: { 'X-WP-Nonce': getNonce() },
			} );

			if ( ! response.ok ) {
				const data = await response.json();
				throw new Error( ( data && data.message ) ? data.message : `HTTP ${ response.status }` );
			}

			this.earnRules = this.earnRules.filter( ( r ) => r.id !== id );
			this.activeEarnRule = null;
		} catch ( err ) {
			this.earnRuleError = err instanceof Error ? err.message : String( err );
		} finally {
			this.earnRulesSaving = false;
		}
	},

	/**
	 * Deletes a spend rule by ID via DELETE /leat/v1/admin/spend-rules/{id}.
	 * @param {number} id - Spend rule post ID.
	 * @returns {Promise<void>}
	 */
	async deleteSpendRule( id ) {
		this.spendRulesSaving = true;
		this.spendRuleError = null;

		try {
			const response = await fetch( getRestUrl() + `leat/v1/admin/spend-rules/${ id }`, {
				method: 'DELETE',
				headers: { 'X-WP-Nonce': getNonce() },
			} );

			if ( ! response.ok ) {
				const data = await response.json();
				throw new Error( ( data && data.message ) ? data.message : `HTTP ${ response.status }` );
			}

			this.spendRules = this.spendRules.filter( ( r ) => r.id !== id );
			this.activeSpendRule = null;
		} catch ( err ) {
			this.spendRuleError = err instanceof Error ? err.message : String( err );
		} finally {
			this.spendRulesSaving = false;
		}
	},

	/**
	 * Syncs rewards from Leat via POST /leat/v1/admin/sync?service=rewards.
	 * @returns {Promise<void>}
	 */
	async syncSpendRules() {
		this.spendRulesSyncing = true;
		this.spendRuleError = null;
		this.spendRulesSyncSuccess = false;

		try {
			const response = await fetch( getRestUrl() + 'leat/v1/admin/sync?service=rewards', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': getNonce(),
				},
				body: JSON.stringify( {} ),
			} );

			const data = await response.json();

			if ( ! response.ok ) {
				throw new Error( ( data && data.message ) ? data.message : `HTTP ${ response.status }` );
			}

			this.spendRulesSyncSuccess = true;
			setTimeout( () => { this.spendRulesSyncSuccess = false; }, 3000 );
			// Reload rules after sync
			await this.loadSpendRules();
		} catch ( err ) {
			this.spendRuleError = err instanceof Error ? err.message : String( err );
		} finally {
			this.spendRulesSyncing = false;
		}
	},

	/**
	 * Fetches all promotion rules from GET /leat/v1/admin/promotion-rules.
	 * @returns {Promise<void>}
	 */
	async loadPromotionRules() {
		this.promotionRulesLoading = true;
		this.promotionRuleError = null;

		try {
			const response = await fetch(
				getRestUrl() + 'leat/v1/admin/promotion-rules?status=publish,draft',
				{ headers: { 'X-WP-Nonce': getNonce() } }
			);

			if ( ! response.ok ) {
				throw new Error( `HTTP ${ response.status }` );
			}

			const data = await response.json();
			this.promotionRules = Array.isArray( data ) ? data : [];
		} catch ( err ) {
			this.promotionRuleError = err instanceof Error ? err.message : String( err );
		} finally {
			this.promotionRulesLoading = false;
		}

	},

	/**
	 * Sets the active promotion rule for editing (deep-clones to avoid mutating the list).
	 * @param {object|null} rule - Rule object, or null to deselect.
	 * @returns {void}
	 */
	selectPromotionRule( rule ) {
		this.activePromotionRule = rule ? JSON.parse( JSON.stringify( rule ) ) : null;
		this.promotionRuleError = null;
		this.promotionRuleSaved = false;
		this.voucherSyncStatus = null;
		this.voucherSyncError = null;
		this.vouchersSyncSuccess = false;
		this.productSearchTerm = '';
		this.productSearchResults = [];
		this.stopVoucherPoll();

		// Stats are fetched when a promotion is opened, never for the list.
		if ( typeof this.psOpen === 'function' ) {
			this.psOpen( rule ? rule.id : null );
		}

		// Load voucher sync status when selecting a rule.
		if ( rule ) {
			this.loadVoucherSyncStatus( rule.id );

			// Pre-load product names for display.
			const productIds = rule.selectedProducts?.value;
			if ( Array.isArray( productIds ) && productIds.length ) {
				this.loadProductsByIds( productIds );
			}
		}
	},

	/**
	 * Saves the active promotion rule to POST /leat/v1/admin/promotion-rules.
	 * @returns {Promise<void>}
	 */
	async savePromotionRule() {
		if ( ! this.activePromotionRule ) return;

		this.promotionRulesSaving = true;
		this.promotionRuleError = null;
		this.promotionRuleSaved = false;

		const rule = this.activePromotionRule;
		const body = {
			id: rule.id,
			uuid: rule.leatPromotionUuid?.value,
			title: rule.title?.value || adminText( 'newRule', 'New rule' ),
			label: rule.label?.value,
			status: rule.status?.value,
			discountValue: rule.discountValue?.value,
			discountType: rule.discountType?.value,
			minimumPurchaseAmount: rule.minimumPurchaseAmount?.value,
			voucherLimit: rule.voucherLimit?.value,
			limitPerContact: rule.limitPerContact?.value,
			individualUse: rule.individualUse?.value,
			selectedProducts: rule.selectedProducts?.value,
		};

		try {
			const response = await fetch( getRestUrl() + 'leat/v1/admin/promotion-rules', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': getNonce(),
				},
				body: JSON.stringify( body ),
			} );

			const data = await response.json();

			if ( ! response.ok ) {
				throw new Error( ( data && data.message ) ? data.message : `HTTP ${ response.status }` );
			}

			const idx = this.promotionRules.findIndex( ( r ) => r.id === data.id );
			if ( idx >= 0 ) {
				this.promotionRules[ idx ] = data;
			} else {
				this.promotionRules.push( data );
			}
			this.activePromotionRule = JSON.parse( JSON.stringify( data ) );
			this.promotionRuleSaved = true;
			setTimeout( () => { this.promotionRuleSaved = false; }, 3000 );
		} catch ( err ) {
			this.promotionRuleError = err instanceof Error ? err.message : String( err );
		} finally {
			this.promotionRulesSaving = false;
		}
	},

	/**
	 * Syncs promotions from Leat via POST /leat/v1/admin/sync?service=promotions.
	 * @returns {Promise<void>}
	 */
	async syncPromotionRules() {
		this.promotionRulesSyncing = true;
		this.promotionRuleError = null;
		this.promotionRulesSyncSuccess = false;

		try {
			const response = await fetch( getRestUrl() + 'leat/v1/admin/sync?service=promotions', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': getNonce(),
				},
				body: JSON.stringify( {} ),
			} );

			const data = await response.json();

			if ( ! response.ok ) {
				throw new Error( ( data && data.message ) ? data.message : `HTTP ${ response.status }` );
			}

			this.promotionRulesSyncSuccess = true;
			setTimeout( () => { this.promotionRulesSyncSuccess = false; }, 3000 );
			// Reload rules after sync
			await this.loadPromotionRules();
		} catch ( err ) {
			this.promotionRuleError = err instanceof Error ? err.message : String( err );
		} finally {
			this.promotionRulesSyncing = false;
		}
	},

	/**
	 * Fetches voucher sync status for a specific promotion rule.
	 * Starts polling every 2 s while the background task is still processing.
	 * @param {string|number} ruleId - The promotion rule ID.
	 * @returns {Promise<void>}
	 */
	async loadVoucherSyncStatus( ruleId ) {
		if ( ! ruleId ) return;

		this.voucherSyncStatusLoading = true;

		try {
			const response = await fetch(
				getRestUrl() + 'leat/v1/admin/sync?service=vouchers&id=' + encodeURIComponent( ruleId ),
				{ headers: { 'X-WP-Nonce': getNonce() } }
			);

			if ( ! response.ok ) {
				throw new Error( `HTTP ${ response.status }` );
			}

			const data = await response.json();
			this.voucherSyncStatus = data;

			// Poll while the background task is still running.
			if ( data && ( data.is_queued || data.is_processing ) ) {
				this.startVoucherPoll( ruleId );
			} else {
				this.stopVoucherPoll();
			}
		} catch ( err ) {
			this.voucherSyncStatus = null;
		} finally {
			this.voucherSyncStatusLoading = false;
		}
	},

	/**
	 * Starts polling voucher sync status every 2 seconds.
	 * @param {string|number} ruleId - The promotion rule ID.
	 */
	startVoucherPoll( ruleId ) {
		this.stopVoucherPoll();
		this._voucherPollInterval = setInterval( () => {
			this.loadVoucherSyncStatus( ruleId );
		}, 2000 );
	},

	/**
	 * Stops the voucher sync status polling.
	 */
	stopVoucherPoll() {
		if ( this._voucherPollInterval ) {
			clearInterval( this._voucherPollInterval );
			this._voucherPollInterval = null;
		}
	},

	/**
	 * Syncs vouchers for the active promotion rule via POST /leat/v1/admin/sync?service=vouchers.
	 * @returns {Promise<void>}
	 */
	async syncVouchers() {
		const rule = this.activePromotionRule;
		if ( ! rule || rule.status?.value !== 'publish' ) return;

		this.vouchersSyncing = true;
		this.voucherSyncError = null;
		this.vouchersSyncSuccess = false;

		try {
			const response = await fetch( getRestUrl() + 'leat/v1/admin/sync?service=vouchers', {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': getNonce(),
				},
				body: JSON.stringify( { id: String( rule.id ) } ),
			} );

			const data = await response.json();

			if ( ! response.ok ) {
				throw new Error( ( data && data.message ) ? data.message : `HTTP ${ response.status }` );
			}

			this.vouchersSyncSuccess = true;
			setTimeout( () => { this.vouchersSyncSuccess = false; }, 3000 );
			// Reload voucher sync status
			await this.loadVoucherSyncStatus( rule.id );
		} catch ( err ) {
			this.voucherSyncError = err instanceof Error ? err.message : String( err );
		} finally {
			this.vouchersSyncing = false;
		}
	},

	// ── Product / Category search & select ───────────────────────────────────

	/**
	 * Debounced product search via POST /leat/v1/wc-products.
	 * @param {string} term - Search term.
	 * @returns {void}
	 */
	searchProducts( term ) {
		if ( this._productSearchTimeout ) {
			clearTimeout( this._productSearchTimeout );
		}
		if ( ! term || term.length < 2 ) {
			this.productSearchResults = [];
			this.productSearchLoading = false;
			return;
		}
		this.productSearchLoading = true;
		this._productSearchTimeout = setTimeout( async () => {
			try {
				const response = await fetch( getRestUrl() + 'leat/v1/wc-products', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': getNonce() },
					body: JSON.stringify( { term } ),
				} );
				const data = await response.json();
				if ( Array.isArray( data ) ) {
					this.productSearchResults = data;
					data.forEach( ( p ) => { this.productCache[ String( p.id ) ] = p; } );
				}
			} catch ( err ) {
				this.productSearchResults = [];
			} finally {
				this.productSearchLoading = false;
			}
		}, 500 );
	},

	/**
	 * Debounced grouped product search for Free / Discounted Product rules.
	 * @param {string} term - Search term.
	 * @returns {void}
	 */
	searchSpendRuleProducts( term ) {
		if ( this._productSearchTimeout ) {
			clearTimeout( this._productSearchTimeout );
		}
		if ( ! term || term.length < 2 ) {
			this.productSearchResults = [];
			this.productSearchLoading = false;
			return;
		}
		this.productSearchLoading = true;
		this._productSearchTimeout = setTimeout( async () => {
			try {
				const response = await fetch( getRestUrl() + 'leat/v1/wc-products', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': getNonce() },
					body: JSON.stringify( { term, grouped: true } ),
				} );
				const data = await response.json();
				if ( Array.isArray( data ) ) {
					this.productSearchResults = data;
					data.forEach( ( group ) => {
						if ( group.product ) {
							this.productCache[ String( group.product.id ) ] = group.product;
						}
						( group.variations || [] ).forEach( ( variation ) => {
							this.productCache[ String( variation.id ) ] = variation;
						} );
					} );
				}
			} catch ( err ) {
				this.productSearchResults = [];
			} finally {
				this.productSearchLoading = false;
			}
		}, 500 );
	},

	/**
	 * Debounced category search via POST /leat/v1/wc-categories.
	 * @param {string} term - Search term.
	 * @returns {void}
	 */
	searchCategories( term ) {
		if ( this._categorySearchTimeout ) {
			clearTimeout( this._categorySearchTimeout );
		}
		if ( ! term || term.length < 2 ) {
			this.categorySearchResults = [];
			this.categorySearchLoading = false;
			return;
		}
		this.categorySearchLoading = true;
		this._categorySearchTimeout = setTimeout( async () => {
			try {
				const response = await fetch( getRestUrl() + 'leat/v1/wc-categories', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': getNonce() },
					body: JSON.stringify( { term } ),
				} );
				const data = await response.json();
				if ( Array.isArray( data ) ) {
					this.categorySearchResults = data;
					data.forEach( ( c ) => { this.categoryCache[ String( c.id ) ] = c; } );
				}
			} catch ( err ) {
				this.categorySearchResults = [];
			} finally {
				this.categorySearchLoading = false;
			}
		}, 500 );
	},

	/**
	 * Loads product metadata by IDs and caches them.
	 * @param {string[]} ids - Array of product ID strings.
	 * @returns {Promise<void>}
	 */
	async loadProductsByIds( ids ) {
		const uncached = ids.filter( ( id ) => ! this.productCache[ String( id ) ] );
		if ( ! uncached.length ) return;
		try {
			const response = await fetch( getRestUrl() + 'leat/v1/wc-products?ids=' + uncached.join( ',' ), {
				headers: { 'X-WP-Nonce': getNonce() },
			} );
			const data = await response.json();
			if ( Array.isArray( data ) ) {
				data.forEach( ( p ) => { this.productCache[ String( p.id ) ] = p; } );
			}
		} catch ( err ) {
			// Silently fail — fallback names will show.
		}
	},

	/**
	 * Loads category metadata by IDs and caches them.
	 * @param {string[]} ids - Array of category ID strings.
	 * @returns {Promise<void>}
	 */
	async loadCategoriesByIds( ids ) {
		const uncached = ids.filter( ( id ) => ! this.categoryCache[ String( id ) ] );
		if ( ! uncached.length ) return;
		try {
			const response = await fetch( getRestUrl() + 'leat/v1/wc-categories?ids=' + uncached.join( ',' ), {
				headers: { 'X-WP-Nonce': getNonce() },
			} );
			const data = await response.json();
			if ( Array.isArray( data ) ) {
				data.forEach( ( c ) => { this.categoryCache[ String( c.id ) ] = c; } );
			}
		} catch ( err ) {
			// Silently fail — fallback names will show.
		}
	},

	/**
	 * Returns a cached product name or a fallback.
	 * @param {string|number} id - Product ID.
	 * @returns {string} The product name.
	 */
	getProductName( id ) {
		const cached = this.productCache[ String( id ) ];
		if ( ! cached ) return `Product #${ id }`;

		// WooCommerce's formatted variation names contain descriptive HTML.
		// Tags are useful in search results rendered with x-html, but selected
		// product chips use text content and should display a readable name.
		const container = document.createElement( 'span' );
		container.innerHTML = cached.title;
		return container.textContent || container.innerText || cached.title;
	},

	/**
	 * Returns a cached category name or a fallback.
	 * @param {string|number} id - Category ID.
	 * @returns {string} The category name.
	 */
	getCategoryName( id ) {
		const cached = this.categoryCache[ String( id ) ];
		return cached ? cached.title : `Category #${ id }`;
	},

	/**
	 * Adds a product ID to a rule's selectedProducts field.
	 * @param {object} field - The rule's selectedProducts field object (has .value array).
	 * @param {string} productId - Product ID string.
	 * @returns {void}
	 */
	addProductToRule( field, productId ) {
		if ( ! field ) return;
		if ( ! Array.isArray( field.value ) ) {
			field.value = [];
		}
		const id = String( productId );
		if ( ! field.value.includes( id ) ) {
			field.value.push( id );
		}
	},

	/**
	 * Select a simple product, a variable parent, or one child variation.
	 *
	 * Parent IDs represent all variations. Selecting a parent removes explicit
	 * child IDs; selecting a child removes its parent while preserving any
	 * other explicitly selected siblings.
	 * @param {object} field - The rule's selectedProducts field.
	 * @param {object} product - Product summary selected by the admin.
	 * @param {object} group - Grouped product search result.
	 * @returns {void}
	 */
	selectSpendRuleProduct( field, product, group ) {
		if ( ! field || ! product || ! group?.product ) return;
		if ( ! Array.isArray( field.value ) ) {
			field.value = [];
		}

		const selectedId = String( product.id );
		const parentId = String( group.product.id );
		const childIds = ( group.variations || [] ).map( ( variation ) => String( variation.id ) );

		if ( selectedId === parentId ) {
			field.value = field.value.filter( ( id ) => ! childIds.includes( String( id ) ) );
		} else {
			field.value = field.value.filter( ( id ) => String( id ) !== parentId );
		}

		if ( ! field.value.includes( selectedId ) ) {
			field.value.push( selectedId );
		}
	},

	/**
	 * Removes a product ID from a rule's selectedProducts field.
	 * @param {object} field - The rule's selectedProducts field object (has .value array).
	 * @param {string} productId - Product ID string.
	 * @returns {void}
	 */
	removeProductFromRule( field, productId ) {
		if ( ! field || ! Array.isArray( field.value ) ) return;
		field.value = field.value.filter( ( id ) => String( id ) !== String( productId ) );
	},

	/**
	 * Adds a category ID to a rule's selectedCategories field.
	 * @param {object} field - The rule's selectedCategories field object (has .value array).
	 * @param {string} categoryId - Category ID string.
	 * @returns {void}
	 */
	addCategoryToRule( field, categoryId ) {
		if ( ! field ) return;
		if ( ! Array.isArray( field.value ) ) {
			field.value = [];
		}
		const id = String( categoryId );
		if ( ! field.value.includes( id ) ) {
			field.value.push( id );
		}
	},

	// ── Product / category ID list settings (loyalty exclusions) ────────────

	/**
	 * The IDs held by a products_select or categories_select setting, as strings.
	 * @param {string} fieldId - Setting ID.
	 * @returns {string[]} The IDs, empty when the setting holds none.
	 */
	idListValue( fieldId ) {
		const value = this.fields[ fieldId ];
		return Array.isArray( value ) ? value.map( ( id ) => String( id ) ) : [];
	},

	/**
	 * Adds an ID to a products_select or categories_select setting, once.
	 * @param {string} fieldId - Setting ID.
	 * @param {string|number} id - Product or category ID.
	 * @returns {void}
	 */
	addIdToSetting( fieldId, id ) {
		const current = this.idListValue( fieldId );
		if ( ! current.includes( String( id ) ) ) {
			this.fields[ fieldId ] = [ ...current, String( id ) ];
		}
	},

	/**
	 * Removes an ID from a products_select or categories_select setting.
	 * @param {string} fieldId - Setting ID.
	 * @param {string|number} id - Product or category ID.
	 * @returns {void}
	 */
	removeIdFromSetting( fieldId, id ) {
		this.fields[ fieldId ] = this.idListValue( fieldId ).filter( ( current ) => current !== String( id ) );
	},

	/**
	 * Loads the names of the products and categories held by ID list settings, so their tags read well.
	 * @returns {void}
	 */
	loadIdListNames() {
		Object.entries( this.defs ).forEach( ( [ id, def ] ) => {
			const ids = this.idListValue( id );
			if ( ! ids.length ) return;
			if ( def.type === 'products_select' ) {
				this.loadProductsByIds( ids );
			} else if ( def.type === 'categories_select' ) {
				this.loadCategoriesByIds( ids );
			}
		} );
	},

	/**
	 * Removes a category ID from a rule's selectedCategories field.
	 * @param {object} field - The rule's selectedCategories field object (has .value array).
	 * @param {string} categoryId - Category ID string.
	 * @returns {void}
	 */
	removeCategoryFromRule( field, categoryId ) {
		if ( ! field || ! Array.isArray( field.value ) ) return;
		field.value = field.value.filter( ( id ) => String( id ) !== String( categoryId ) );
	},

	/**
	 * Formats a unix timestamp for display.
	 * @param {number} timestamp - Unix timestamp in seconds.
	 * @returns {string} Formatted date string.
	 */
	formatSyncTimestamp( timestamp ) {
		if ( ! timestamp ) return '';
		return new Date( timestamp * 1000 ).toLocaleString();
	},
} );

document.addEventListener( 'alpine:init', () => {
	window.Alpine.data( 'leatSettings', leatSettings );
} );
