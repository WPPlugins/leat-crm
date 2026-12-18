/**
 * Gift card and prepaid overviews for the Leat admin page.
 *
 * Adds the Gift card overview tab to the leatSettings Alpine component: settings.js spreads
 * `window.leatGiftcards.createState()` into its data object. Everything is read-only. The figures,
 * lists and products come from the leat/v1/admin/giftcards routes, which read the store's own orders;
 * the only call that reaches Leat is the balance of ONE card, made when the merchant presses
 * "Check balance" on its row.
 *
 * Must load before settings.js.
 * @module giftcards
 */

'use strict';

( () => {
	/**
	 * A translated admin string from leat_admin.i18n, or the English fallback.
	 * @param {string} key - Key in leat_admin.i18n.
	 * @param {string} fallback - English text.
	 * @returns {string} The text to show.
	 */
	const text = ( key, fallback ) => {
		const strings = ( window.leat_admin && window.leat_admin.i18n ) || {};
		return typeof strings[ key ] === 'string' && strings[ key ] ? strings[ key ] : fallback;
	};
	// ─── Typedefs ────────────────────────────────────────────────────────

	/**
	 * One issued gift card, as the REST route returns it.
	 * @typedef {object} GiftCardRow
	 * @property {string} uuid - Leat card UUID.
	 * @property {string} code - Masked code, or '' when this store never kept it.
	 * @property {number} order_id - Order the card was sold in.
	 * @property {string} order_url - Where the order is edited.
	 * @property {number} value_cents - Face value in cents.
	 * @property {boolean} value_estimated - Whether the value is the line total, not a recorded face value.
	 * @property {'issued'|'sent'|'scheduled'|'withdrawn'} status - Status.
	 * @property {string} recipient_email - Who the card goes to.
	 * @property {boolean} to_buyer - Whether no recipient was given and the buyer gets it.
	 * @property {number} issued_at - Unix timestamp.
	 * @property {string} send_date - Scheduled send date ("Y-m-d H:i"), or ''.
	 */

	// ─── Constants ───────────────────────────────────────────────────────

	const PRESETS = [ 7, 30, 90 ];
	const DASH = '—';
	const PER_PAGE = 20;
	const SEARCH_DELAY_MS = 350;

	// ─── Pure helpers ────────────────────────────────────────────────────

	/**
	 * Formats a count.
	 * @param {number|null|undefined} value - Count.
	 * @returns {string} Formatted count, or a dash without a value.
	 */
	const formatNumber = ( value ) => (
		typeof value === 'number' && Number.isFinite( value ) ? Math.round( value ).toLocaleString() : DASH
	);

	/**
	 * Formats an amount held in cents.
	 * @param {number|null|undefined} cents - Amount in cents.
	 * @param {string} currency - ISO currency code.
	 * @returns {string} Formatted amount, or a dash without a value.
	 */
	const formatCents = ( cents, currency ) => {
		if ( typeof cents !== 'number' || ! Number.isFinite( cents ) ) {
			return DASH;
		}
		const amount = cents / 100;
		try {
			return new Intl.NumberFormat( undefined, {
				style: 'currency',
				currency: currency || 'EUR',
				minimumFractionDigits: Number.isInteger( amount ) ? 0 : 2,
			} ).format( amount );
		} catch {
			return ( currency ? currency + ' ' : '' ) + amount.toFixed( 2 );
		}
	};

	/**
	 * Formats a Unix timestamp as a date.
	 * @param {number|null|undefined} timestamp - Seconds since the epoch.
	 * @returns {string} Local date, or a dash without a value.
	 */
	const formatTimestamp = ( timestamp ) => {
		if ( typeof timestamp !== 'number' || ! ( timestamp > 0 ) ) {
			return DASH;
		}
		return new Date( timestamp * 1000 ).toLocaleDateString( undefined, { day: 'numeric', month: 'short', year: 'numeric' } );
	};

	/**
	 * Formats a stored "Y-m-d H:i" send date (the store's wall-clock time).
	 * @param {string|null|undefined} sendDate - Stored send date.
	 * @returns {string} e.g. "5 Dec 2026, 09:00", or a dash when none.
	 */
	const formatSendDate = ( sendDate ) => {
		const match = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})$/.exec( sendDate || '' );
		if ( ! match ) {
			return DASH;
		}
		const [ , y, m, d, hh, mm ] = match.map( Number );
		const date = new Date( Date.UTC( y, m - 1, d, hh, mm ) );
		return date.toLocaleString( undefined, { day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', timeZone: 'UTC' } );
	};

	/**
	 * Query string for a period.
	 * @param {number|null} preset - 7, 30 or 90, or null for a custom period.
	 * @param {string} start - Custom start, Y-m-d.
	 * @param {string} end - Custom end, Y-m-d.
	 * @returns {object} URLSearchParams with the period.
	 */
	const periodParams = ( preset, start, end ) => {
		const params = new URLSearchParams();
		if ( preset && PRESETS.includes( preset ) ) {
			params.set( 'preset', String( preset ) );
		} else {
			params.set( 'start', start );
			params.set( 'end', end );
		}
		return params;
	};

	/**
	 * Query string for a page of a list.
	 * @param {{preset: number|null, start: string, end: string, search: string, page: number}} options - Period, search and page.
	 * @returns {string} Query string without the leading "?".
	 */
	const listQuery = ( { preset, start, end, search, page } ) => {
		const params = periodParams( preset, start, end );
		params.set( 'page', String( Math.max( 1, page || 1 ) ) );
		params.set( 'per_page', String( PER_PAGE ) );
		if ( search && search.trim() !== '' ) {
			params.set( 'search', search.trim() );
		}
		return params.toString();
	};

	/**
	 * Which rows a page shows.
	 * @param {number} total - Matching rows.
	 * @param {number} page - One-based page.
	 * @param {number} perPage - Page size.
	 * @returns {{from: number, to: number, pages: number}} First and last row (0 when none) and the page count.
	 */
	const pageInfo = ( total, page, perPage ) => {
		if ( ! ( total > 0 ) ) {
			return { from: 0, to: 0, pages: 1 };
		}
		return {
			from: ( page - 1 ) * perPage + 1,
			to: Math.min( total, page * perPage ),
			pages: Math.max( 1, Math.ceil( total / perPage ) ),
		};
	};

	/**
	 * The amounts a product sells, as text.
	 * @param {{mode: string, amounts: number[], min: number, max: number}|null|undefined} amounts - Product amounts.
	 * @param {string} currency - ISO currency code.
	 * @returns {string} e.g. "€10, €25, €50", "€5 – €200", "€10, €25 · €5 – €200", or a dash.
	 */
	const amountsText = ( amounts, currency ) => {
		if ( ! amounts ) {
			return DASH;
		}
		const low = formatCents( amounts.min, currency );
		const range = amounts.max > 0 ? low + ' – ' + formatCents( amounts.max, currency ) : low + '+';
		if ( amounts.mode === 'custom' ) {
			return range;
		}
		if ( ! Array.isArray( amounts.amounts ) || amounts.amounts.length === 0 ) {
			return DASH;
		}
		const presets = amounts.amounts.map( ( cents ) => formatCents( cents, currency ) ).join( ', ' );
		return amounts.mode === 'presets_custom' ? presets + ' · ' + range : presets;
	};

	/**
	 * The figures on the KPI tiles.
	 * @param {object|null} summary - Summary from the REST route.
	 * @returns {object|null} Display values, or null without a summary.
	 */
	const kpiFigures = ( summary ) => {
		if ( ! summary || ! summary.gift_cards || ! summary.prepaid ) {
			return null;
		}
		const c = summary.currency;
		const g = summary.gift_cards;
		const p = summary.prepaid;
		return {
			cardsIssued: formatNumber( g.issued ),
			valueIssued: formatCents( g.issued_cents, c ),
			cardsSent: formatNumber( g.sent ),
			cardsNotSent: formatNumber( g.not_sent ),
			cardsWithdrawn: formatNumber( g.withdrawn ),
			valueWithdrawn: formatCents( g.withdrawn_cents, c ),
			estimated: g.estimated > 0,
			topUps: formatNumber( p.credited ),
			topUpValue: formatCents( p.credited_cents, c ),
			topUpsReversed: formatNumber( p.reversed ),
			topUpValueReversed: formatCents( p.reversed_cents, c ),
			topUpsNeedAttention: p.unconfirmed,
			topUpsNeedAttentionText: formatNumber( p.unconfirmed ),
			topUpsRunning: formatNumber( p.processing ),
		};
	};

	/**
	 * Fetches JSON, throwing the REST error message on failure.
	 * @param {string} url - Absolute URL.
	 * @param {{method?: string, headers?: Record<string, string>, body?: string}} [init] - Fetch options.
	 * @returns {Promise<any>} Parsed body.
	 */
	const fetchJson = async ( url, init = {} ) => {
		const nonce = ( window.leat && window.leat.nonce ) ? window.leat.nonce : '';
		const response = await fetch( url, {
			...init,
			headers: { 'X-WP-Nonce': nonce, ...( init.headers || {} ) },
		} );
		const data = await response.json();
		if ( ! response.ok ) {
			throw new Error( ( data && data.message ) ? data.message : 'HTTP ' + response.status );
		}
		return data;
	};

	/**
	 * Absolute URL of a gift card overview route.
	 * @param {string} path - Route below leat/v1/admin/giftcards.
	 * @param {string} [query] - Query string.
	 * @returns {string} URL.
	 */
	const routeUrl = ( path, query = '' ) => {
		let base = ( window.leat && window.leat.api_root_url ) ? window.leat.api_root_url : '/wp-json/';
		base = base.endsWith( '/' ) ? base : base + '/';
		const url = new URL( base + 'leat/v1/admin/giftcards' + path, window.location.origin );
		url.search = query;
		return url.toString();
	};

	/**
	 * Whether a custom period is complete and in order.
	 * @param {string} start - Y-m-d.
	 * @param {string} end - Y-m-d.
	 * @returns {boolean} True when both are set and the start is not after the end.
	 */
	const isValidCustomPeriod = ( start, end ) => /^\d{4}-\d{2}-\d{2}$/.test( start ) && /^\d{4}-\d{2}-\d{2}$/.test( end ) && start <= end;

	// ─── Component state and actions ─────────────────────────────────────

	/**
	 * A list's initial state.
	 * @returns {{items: object[], total: number, page: number, loading: boolean, error: string|null, search: string, loaded: boolean, version: number}} State.
	 */
	const emptyList = () => ( { items: [], total: 0, page: 1, loading: false, error: null, search: '', loaded: false, version: 0 } );

	/**
	 * State and methods merged into the leatSettings component.
	 * @returns {object} Alpine data and methods.
	 */
	const createState = () => ( {
		/** @type {number|null} Preset days, or null for the custom period. */
		gcPreset: 30,
		gcStart: '',
		gcEnd: '',
		/** @type {object|null} KPIs and products of the period. */
		gcSummary: null,
		gcLoading: false,
		gcRefreshing: false,
		/** @type {string|null} */
		gcError: null,
		gcRequestVersion: 0,
		/** @type {'cards'|'prepaid'|'products'} Section being shown. */
		gcView: 'cards',
		gcCards: emptyList(),
		gcPrepaid: emptyList(),
		/** @type {Record<string, {loading: boolean, cents: number|null, error: string|null}>} Balance lookups by card UUID. */
		gcBalances: {},
		gcSearchTimer: null,

		/**
		 * Loads the overview when the page opens on it. The navigation (AdminNavigation) already
		 * leaves the Overview tab out for users who may not see store reports.
		 * @returns {void}
		 */
		gcInit() {
			if ( window.leat_admin && window.leat_admin.can_view_analytics === false ) {
				return;
			}
			this.gcOnTab( this.viewKey ? this.viewKey() : this.activeTab );
		},

		/**
		 * Loads what the overview shows when it is opened.
		 * @param {string} tabId - View being shown ("page/view").
		 * @returns {void}
		 */
		gcOnTab( tabId ) {
			if ( tabId !== 'gift-cards/overview' ) {
				return;
			}
			if ( ! this.gcSummary && ! this.gcLoading ) {
				this.gcLoadSummary();
			}
			this.gcLoadView();
		},

		/**
		 * Shows a section and loads it.
		 * @param {'cards'|'prepaid'|'products'} view - Section.
		 * @returns {void}
		 */
		gcSetView( view ) {
			this.gcView = view;
			this.gcLoadView();
		},

		/**
		 * Loads the list of the section being shown, once.
		 * @returns {void}
		 */
		gcLoadView() {
			const list = this.gcView === 'cards' ? this.gcCards : ( this.gcView === 'prepaid' ? this.gcPrepaid : null );
			if ( list && ! list.loaded && ! list.loading ) {
				this.gcLoadList( this.gcView, 1 );
			}
		},

		/**
		 * Loads the KPIs and products for the selected period.
		 * @param {boolean} [refresh] - Recompute instead of using the cache.
		 * @returns {Promise<void>}
		 */
		async gcLoadSummary( refresh = false ) {
			const version = ++this.gcRequestVersion;
			const query = periodParams( this.gcPreset, this.gcStart, this.gcEnd ).toString();
			this.gcError = null;
			if ( refresh ) {
				this.gcRefreshing = true;
			} else {
				this.gcLoading = true;
			}
			try {
				const summary = refresh
					? await fetchJson( routeUrl( '/refresh', query ), { method: 'POST' } )
					: await fetchJson( routeUrl( '', query ) );
				if ( version === this.gcRequestVersion ) {
					this.gcSummary = summary;
				}
			} catch ( err ) {
				if ( version === this.gcRequestVersion ) {
					this.gcError = err instanceof Error ? err.message : String( err );
				}
			} finally {
				if ( version === this.gcRequestVersion ) {
					this.gcLoading = false;
					this.gcRefreshing = false;
				}
			}
		},

		/**
		 * Recomputes the KPIs and reloads the section.
		 * @returns {Promise<void>}
		 */
		async gcRefresh() {
			await this.gcLoadSummary( true );
			this.gcCards.loaded = false;
			this.gcPrepaid.loaded = false;
			this.gcLoadView();
		},

		/**
		 * Loads a page of one list.
		 * @param {'cards'|'prepaid'} kind - Which list.
		 * @param {number} page - One-based page.
		 * @returns {Promise<void>}
		 */
		async gcLoadList( kind, page ) {
			const list = kind === 'cards' ? this.gcCards : this.gcPrepaid;
			const version = ++list.version;
			list.loading = true;
			list.error = null;
			try {
				const query = listQuery( { preset: this.gcPreset, start: this.gcStart, end: this.gcEnd, search: list.search, page } );
				const result = await fetchJson( routeUrl( '/' + kind, query ) );
				if ( version !== list.version ) {
					return;
				}
				list.items = result.items;
				list.total = result.total;
				list.page = result.page;
				list.loaded = true;
			} catch ( err ) {
				if ( version === list.version ) {
					list.error = err instanceof Error ? err.message : String( err );
				}
			} finally {
				if ( version === list.version ) {
					list.loading = false;
				}
			}
		},

		/**
		 * Searches the list being shown once the merchant stops typing.
		 * @param {'cards'|'prepaid'} kind - Which list.
		 * @returns {void}
		 */
		gcSearch( kind ) {
			if ( this.gcSearchTimer ) {
				clearTimeout( this.gcSearchTimer );
			}
			this.gcSearchTimer = setTimeout( () => this.gcLoadList( kind, 1 ), SEARCH_DELAY_MS );
		},

		/**
		 * Steps a list by a number of pages.
		 * @param {'cards'|'prepaid'} kind - Which list.
		 * @param {number} delta - Pages to move by.
		 * @returns {void}
		 */
		gcStep( kind, delta ) {
			const list = kind === 'cards' ? this.gcCards : this.gcPrepaid;
			const { pages } = pageInfo( list.total, list.page, PER_PAGE );
			const next = list.page + delta;
			if ( next >= 1 && next <= pages ) {
				this.gcLoadList( kind, next );
			}
		},

		/**
		 * Selects a preset period and loads it.
		 * @param {number|null} preset - 7, 30 or 90, or null to pick custom dates.
		 * @returns {void}
		 */
		gcSetPreset( preset ) {
			this.gcPreset = preset;
			if ( preset === null ) {
				return;
			}
			this.gcReload();
		},

		/**
		 * Loads the custom period once both dates are set.
		 * @returns {void}
		 */
		gcApplyPeriod() {
			if ( ! isValidCustomPeriod( this.gcStart, this.gcEnd ) ) {
				this.gcError = text( 'dateOrder', 'Choose a start date on or before the end date.' );
				return;
			}
			this.gcReload();
		},

		/**
		 * Reloads everything for the selected period.
		 * @returns {void}
		 */
		gcReload() {
			this.gcCards.loaded = false;
			this.gcPrepaid.loaded = false;
			this.gcLoadSummary();
			this.gcLoadView();
		},

		/**
		 * Asks Leat for the balance of one card. Only runs when the merchant presses the button.
		 * @param {string} uuid - Card UUID.
		 * @returns {Promise<void>}
		 */
		async gcCheckBalance( uuid ) {
			if ( ! uuid || ( this.gcBalances[ uuid ] && this.gcBalances[ uuid ].loading ) ) {
				return;
			}
			this.gcBalances = { ...this.gcBalances, [ uuid ]: { loading: true, cents: null, error: null } };
			try {
				const result = await fetchJson( routeUrl( '/balance' ), {
					method: 'POST',
					headers: { 'Content-Type': 'application/json' },
					body: JSON.stringify( { uuid } ),
				} );
				this.gcBalances = { ...this.gcBalances, [ uuid ]: { loading: false, cents: result.balance_cents, error: null } };
			} catch ( err ) {
				this.gcBalances = { ...this.gcBalances, [ uuid ]: { loading: false, cents: null, error: err instanceof Error ? err.message : String( err ) } };
			}
		},

		/**
		 * The balance lookup of a card.
		 * @param {string} uuid - Card UUID.
		 * @returns {{loading: boolean, cents: number|null, error: string|null}|null} Lookup, or null before it was asked.
		 */
		gcBalance( uuid ) {
			return this.gcBalances[ uuid ] || null;
		},

		/**
		 * Display values for the KPI tiles.
		 * @returns {object|null} Values.
		 */
		gcKpis() {
			return kpiFigures( this.gcSummary );
		},

		/**
		 * Formats an amount in cents in the store's currency.
		 * @param {number|null} cents - Amount in cents.
		 * @returns {string} Formatted amount.
		 */
		gcMoney( cents ) {
			return formatCents( cents, ( this.gcSummary && this.gcSummary.currency ) || ( window.leat_admin && window.leat_admin.currency ) || '' );
		},

		/**
		 * The amounts of a product, as text.
		 * @param {object} product - Product from the summary.
		 * @returns {string} Amounts.
		 */
		gcAmounts( product ) {
			return amountsText( product.amounts, ( this.gcSummary && this.gcSummary.currency ) || '' );
		},

		/**
		 * Formats a count.
		 * @param {number|null} value - Count.
		 * @returns {string} Count.
		 */
		gcNum( value ) {
			return formatNumber( value );
		},

		/**
		 * Formats a Unix timestamp as a date.
		 * @param {number} timestamp - Seconds.
		 * @returns {string} Date.
		 */
		gcDate( timestamp ) {
			return formatTimestamp( timestamp );
		},

		/**
		 * Formats a stored send date.
		 * @param {string} sendDate - "Y-m-d H:i".
		 * @returns {string} Date and time.
		 */
		gcSend( sendDate ) {
			return formatSendDate( sendDate );
		},

		/**
		 * Which rows a list shows, for the pager.
		 * @param {'cards'|'prepaid'} kind - Which list.
		 * @returns {{from: number, to: number, pages: number}} Range.
		 */
		gcPager( kind ) {
			const list = kind === 'cards' ? this.gcCards : this.gcPrepaid;
			return pageInfo( list.total, list.page, PER_PAGE );
		},

		/**
		 * The products of a type.
		 * @param {'gift'|'prepaid'} group - Gift card products or prepaid products.
		 * @returns {object[]} Products.
		 */
		gcProducts( group ) {
			const products = ( this.gcSummary && this.gcSummary.products ) || [];
			return products.filter( ( p ) => ( group === 'prepaid' ? p.type === 'prepaid' : p.type !== 'prepaid' ) );
		},
	} );

	window.leatGiftcards = {
		createState,
		helpers: {
			formatNumber,
			formatCents,
			formatTimestamp,
			formatSendDate,
			periodParams,
			listQuery,
			pageInfo,
			amountsText,
			kpiFigures,
			isValidCustomPeriod,
			routeUrl,
		},
	};
} )();
