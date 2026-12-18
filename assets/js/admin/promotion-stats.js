/**
 * Promotion stats for the Leat admin page.
 *
 * Adds a read-only stats panel to the promotion edit view of the leatSettings Alpine component:
 * settings.js spreads `window.leatPromotionStats.createState()` into its data object and calls
 * `psOpen( ruleId )` when the merchant opens a promotion. Nothing is fetched before that, and
 * nothing is fetched per row of the list. The figures come from the leat/v1/admin/promotions routes,
 * which cache them for a few minutes and report when they were fetched.
 *
 * Must load before settings.js.
 * @module promotion-stats
 */

'use strict';

( () => {
	const DASH = '—';
	const PER_PAGE = 25;

	/**
	 * Formats a count.
	 * @param {number|null|undefined} value - Count.
	 * @returns {string} Localised number, or a dash without a value.
	 */
	const formatNumber = ( value ) => ( typeof value === 'number' && Number.isFinite( value ) ? value.toLocaleString() : DASH );

	/**
	 * Formats an amount of money.
	 * @param {number} amount - Amount in the currency's main unit.
	 * @param {string} currency - ISO currency code.
	 * @returns {string} Currency text.
	 */
	const formatMoney = ( amount, currency ) => {
		try {
			return new Intl.NumberFormat( undefined, { style: 'currency', currency: currency || 'EUR' } ).format( amount );
		} catch {
			return ( currency ? currency + ' ' : '' ) + Number( amount ).toFixed( 2 );
		}
	};

	/**
	 * Sales as text, one amount per currency.
	 * @param {Record<string, number>|null|undefined} totals - Totals by currency.
	 * @returns {string} e.g. "€120.50", or a dash when there are none.
	 */
	const salesText = ( totals ) => {
		const entries = Object.entries( totals || {} );
		if ( entries.length === 0 ) {
			return DASH;
		}
		return entries.map( ( [ currency, amount ] ) => formatMoney( amount, currency ) ).join( ' + ' );
	};

	/**
	 * Formats a Unix timestamp as date and time.
	 * @param {number|null|undefined} timestamp - Seconds since the epoch.
	 * @returns {string} Local date and time, or a dash without a value.
	 */
	const formatFetchedAt = ( timestamp ) => {
		if ( typeof timestamp !== 'number' || ! ( timestamp > 0 ) ) {
			return DASH;
		}
		return new Date( timestamp * 1000 ).toLocaleString( undefined, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' } );
	};

	/**
	 * Formats an ISO date from Leat.
	 * @param {string|null|undefined} iso - Date string.
	 * @returns {string} Local date, or a dash when empty or unreadable.
	 */
	const formatDate = ( iso ) => {
		const time = iso ? Date.parse( iso ) : NaN;
		return Number.isNaN( time ) ? DASH : new Date( time ).toLocaleDateString( undefined, { day: 'numeric', month: 'short', year: 'numeric' } );
	};

	/**
	 * Which rows a page shows.
	 * @param {number} total - Rows.
	 * @param {number} page - One-based page.
	 * @param {number} perPage - Page size.
	 * @returns {{from: number, to: number, pages: number}} First and last row (0 when none) and the page count.
	 */
	const pageInfo = ( total, page, perPage ) => {
		if ( ! ( total > 0 ) ) {
			return { from: 0, to: 0, pages: 1 };
		}
		return { from: ( page - 1 ) * perPage + 1, to: Math.min( total, page * perPage ), pages: Math.max( 1, Math.ceil( total / perPage ) ) };
	};

	/**
	 * The figures on the stat tiles.
	 * @param {object|null} stats - Stats from the REST route.
	 * @returns {object|null} Display values, or null without stats.
	 */
	const figures = ( stats ) => {
		if ( ! stats || ! stats.vouchers ) {
			return null;
		}
		const v = stats.vouchers;
		const sales = stats.sales || {};
		return {
			issued: formatNumber( v.issued ),
			available: formatNumber( v.available ),
			used: formatNumber( v.used ),
			expired: formatNumber( v.expired ),
			deactivated: formatNumber( v.deactivated ),
			redemptions: formatNumber( stats.redemptions ),
			redemptionsApprox: stats.redemptions_exact === false,
			orders: formatNumber( sales.orders ),
			sales: ( sales.orders || 0 ) > 0 ? salesText( sales.totals ) : DASH,
			salesPartial: sales.truncated === true,
			fetchedAt: formatFetchedAt( stats.fetched_at ),
		};
	};

	/**
	 * Fetches JSON, throwing the REST error message on failure.
	 * @param {string} url - Absolute URL.
	 * @param {{method?: string}} [init] - Fetch options.
	 * @returns {Promise<any>} Parsed body.
	 */
	const fetchJson = async ( url, init = {} ) => {
		const nonce = ( window.leat && window.leat.nonce ) ? window.leat.nonce : '';
		const response = await fetch( url, { ...init, headers: { 'X-WP-Nonce': nonce } } );
		const data = await response.json();
		if ( ! response.ok ) {
			throw new Error( ( data && data.message ) ? data.message : 'HTTP ' + response.status );
		}
		return data;
	};

	/**
	 * Absolute URL of a promotion stats route.
	 * @param {number} ruleId - Post ID of the promotion rule.
	 * @param {string} path - Route below leat/v1/admin/promotions/{id}.
	 * @param {string} [query] - Query string.
	 * @returns {string} URL.
	 */
	const routeUrl = ( ruleId, path, query = '' ) => {
		let base = ( window.leat && window.leat.api_root_url ) ? window.leat.api_root_url : '/wp-json/';
		base = base.endsWith( '/' ) ? base : base + '/';
		const url = new URL( base + 'leat/v1/admin/promotions/' + Number( ruleId ) + path, window.location.origin );
		url.search = query;
		return url.toString();
	};

	/**
	 * Whether the current user may see store reports.
	 * @returns {boolean} False only when the page says so.
	 */
	const allowed = () => ! ( window.leat_admin && window.leat_admin.can_view_analytics === false );

	/**
	 * State and methods merged into the leatSettings component.
	 * @returns {object} Alpine data and methods.
	 */
	const createState = () => ( {
		/** @type {number|null} Promotion rule whose stats are shown. */
		psRuleId: null,
		/** @type {object|null} */
		psStats: null,
		psLoading: false,
		psRefreshing: false,
		/** @type {string|null} */
		psError: null,
		psVersion: 0,
		psVouchers: { items: [], total: 0, page: 1, loaded: false, loading: false, error: null, fetchedAt: null },
		psShowCodes: false,

		/**
		 * Whether the panel may be shown.
		 * @returns {boolean} True when the user may see reports.
		 */
		psAllowed() {
			return allowed();
		},

		/**
		 * Opens a promotion: forgets the previous one and fetches the stats (cached by the server).
		 * @param {number|null} ruleId - Post ID of the promotion rule, or null when closing.
		 * @returns {Promise<void>}
		 */
		async psOpen( ruleId ) {
			this.psVersion++;
			this.psRuleId = ruleId || null;
			this.psStats = null;
			this.psError = null;
			this.psLoading = false;
			this.psRefreshing = false;
			this.psShowCodes = false;
			this.psVouchers = { items: [], total: 0, page: 1, loaded: false, loading: false, error: null, fetchedAt: null };

			if ( ! ruleId || ! allowed() ) {
				return;
			}
			await this.psLoad( false );
		},

		/**
		 * Fetches the stats.
		 * @param {boolean} refresh - Fetch again from Leat instead of using the cache.
		 * @returns {Promise<void>}
		 */
		async psLoad( refresh ) {
			const version = this.psVersion;
			const ruleId = this.psRuleId;
			if ( ! ruleId ) {
				return;
			}
			this.psError = null;
			if ( refresh ) {
				this.psRefreshing = true;
			} else {
				this.psLoading = true;
			}
			try {
				const stats = await fetchJson( routeUrl( ruleId, refresh ? '/stats/refresh' : '/stats' ), { method: refresh ? 'POST' : 'GET' } );
				if ( version !== this.psVersion ) {
					return;
				}
				this.psStats = stats;
				if ( refresh && this.psShowCodes ) {
					await this.psLoadVouchers( this.psVouchers.page, true );
				}
			} catch ( error ) {
				if ( version === this.psVersion ) {
					this.psError = error.message;
				}
			} finally {
				if ( version === this.psVersion ) {
					this.psLoading = false;
					this.psRefreshing = false;
				}
			}
		},

		/**
		 * Shows or hides the voucher codes, loading the first page the first time.
		 * @returns {void}
		 */
		psToggleCodes() {
			this.psShowCodes = ! this.psShowCodes;
			if ( this.psShowCodes && ! this.psVouchers.loaded && ! this.psVouchers.loading ) {
				this.psLoadVouchers( 1, false );
			}
		},

		/**
		 * Loads a page of voucher codes.
		 * @param {number} page - One-based page.
		 * @param {boolean} refresh - Skip the server cache.
		 * @returns {Promise<void>}
		 */
		async psLoadVouchers( page, refresh ) {
			const version = this.psVersion;
			const ruleId = this.psRuleId;
			if ( ! ruleId ) {
				return;
			}
			this.psVouchers.loading = true;
			this.psVouchers.error = null;
			try {
				const query = new URLSearchParams( { page: String( Math.max( 1, page ) ), per_page: String( PER_PAGE ) } );
				if ( refresh ) {
					query.set( 'refresh', '1' );
				}
				const data = await fetchJson( routeUrl( ruleId, '/vouchers', query.toString() ) );
				if ( version !== this.psVersion ) {
					return;
				}
				this.psVouchers = { items: data.items || [], total: data.total || 0, page: data.page || page, loaded: true, loading: false, error: null, fetchedAt: data.fetched_at || null };
			} catch ( error ) {
				if ( version === this.psVersion ) {
					this.psVouchers.loading = false;
					this.psVouchers.error = error.message;
				}
			}
		},

		/**
		 * Steps the voucher list by pages.
		 * @param {number} delta - Pages to move.
		 * @returns {void}
		 */
		psStep( delta ) {
			const info = pageInfo( this.psVouchers.total, this.psVouchers.page, PER_PAGE );
			const next = this.psVouchers.page + delta;
			if ( next >= 1 && next <= info.pages && ! this.psVouchers.loading ) {
				this.psLoadVouchers( next, false );
			}
		},

		/**
		 * Paging text for the voucher list.
		 * @returns {{from: number, to: number, pages: number}} Page info.
		 */
		psPager() {
			return pageInfo( this.psVouchers.total, this.psVouchers.page, PER_PAGE );
		},

		/**
		 * Display figures of the loaded stats.
		 * @returns {object|null} Figures.
		 */
		psFigures() {
			return figures( this.psStats );
		},
	} );

	window.leatPromotionStats = {
		createState,
		helpers: { formatNumber, formatMoney, salesText, formatFetchedAt, formatDate, pageInfo, figures, routeUrl },
	};
} )();
