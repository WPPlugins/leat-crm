/**
 * Loyalty analytics for the Leat admin page.
 *
 * Adds the Analytics tab and the 30-day figures on the admin home to the leatSettings Alpine
 * component: settings.js spreads `window.leatAnalytics.createState()` into its data object. The
 * figures come from GET /leat/v1/admin/analytics (see docs/analytics-metrics.md); this file only
 * fetches, formats and draws them. Charts are inline SVG built here, with no chart library.
 *
 * Must load before settings.js.
 * @module analytics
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
	 * One day of the report.
	 * @typedef {object} AnalyticsDay
	 * @property {string} date - Y-m-d in the store's timezone.
	 * @property {number} total_members - Members at the end of the day.
	 * @property {number} new_members - Members who joined that day.
	 * @property {number} engaged_30d - Members engaged in the 30 days ending that day.
	 * @property {number} engaged_90d - Members engaged in the 90 days ending that day.
	 * @property {number} points_earned - Points earned that day.
	 * @property {number} points_redeemed - Points redeemed that day.
	 * @property {number} rewards_redeemed - Rewards redeemed that day.
	 * @property {number} revenue - Net revenue of paid orders placed that day.
	 * @property {number} member_revenue - Net revenue of member orders placed that day.
	 * @property {number} orders - Paid orders placed that day.
	 * @property {number} member_orders - Member orders placed that day.
	 */

	/**
	 * The report returned by the REST route.
	 * @typedef {object} AnalyticsReport
	 * @property {{start: string, end: string, days: number}} period - The period.
	 * @property {object} members - Member figures.
	 * @property {object} points - Points and rewards figures.
	 * @property {object} retention - Retention figures.
	 * @property {object} revenue - Revenue figures.
	 * @property {AnalyticsDay[]} days - Daily series.
	 * @property {string} currency - Store currency code.
	 * @property {string} generated_at - ISO time the report was computed.
	 * @property {boolean} cached - Whether it came from the cache.
	 */

	/**
	 * A chart series.
	 * @typedef {object} ChartSeries
	 * @property {string} key - Day field to plot.
	 * @property {string} color - Stroke color.
	 */

	// ─── Constants ───────────────────────────────────────────────────────

	const PRESETS = [ 7, 30, 90 ];
	const DASH = '—';
	const MINUS = '−';

	/** Series colors, matched by the legend swatches in the markup. */
	const COLORS = {
		primary: '#3B4CE0',
		secondary: '#0EA5E9',
		muted: '#94A3B8',
	};

	// ─── Pure helpers ────────────────────────────────────────────────────

	/**
	 * Escapes text for use inside SVG markup.
	 * @param {unknown} value - Any value.
	 * @returns {string} Escaped text.
	 */
	const escapeXml = ( value ) => String( value )
		.replace( /&/g, '&amp;' )
		.replace( /</g, '&lt;' )
		.replace( />/g, '&gt;' )
		.replace( /"/g, '&quot;' );

	/**
	 * Formats a count.
	 * @param {number|null|undefined} value - Count.
	 * @returns {string} Formatted count, or a dash without a value.
	 */
	const formatNumber = ( value ) => (
		typeof value === 'number' && Number.isFinite( value ) ? Math.round( value ).toLocaleString() : DASH
	);

	/**
	 * Formats a share (0–1) as a percentage.
	 * @param {number|null|undefined} ratio - Share.
	 * @param {number} [digits] - Decimals to show; one below 10%, none above, by default.
	 * @returns {string} Percentage, or a dash without a value.
	 */
	const formatPercent = ( ratio, digits ) => {
		if ( typeof ratio !== 'number' || ! Number.isFinite( ratio ) ) {
			return DASH;
		}
		const pct = ratio * 100;
		const places = typeof digits === 'number' ? digits : ( pct !== 0 && Math.abs( pct ) < 10 ? 1 : 0 );
		return pct.toFixed( places ).replace( /\.0+$/, '' ) + '%';
	};

	/**
	 * Formats a relative change as a signed percentage.
	 * @param {number|null|undefined} ratio - Change, e.g. 0.12 for +12%.
	 * @returns {string} Signed percentage, or '' when there is nothing to compare with.
	 */
	const formatChange = ( ratio ) => {
		if ( typeof ratio !== 'number' || ! Number.isFinite( ratio ) ) {
			return '';
		}
		if ( ratio === 0 ) {
			return '0%';
		}
		const text = formatPercent( Math.abs( ratio ) );
		return ( ratio > 0 ? '+' : MINUS ) + text;
	};

	/**
	 * Tone of a change, for coloring.
	 * @param {number|null|undefined} ratio - Change.
	 * @returns {'up'|'down'|'flat'} Tone.
	 */
	const changeTone = ( ratio ) => {
		if ( typeof ratio !== 'number' || ratio === 0 ) {
			return 'flat';
		}
		return ratio > 0 ? 'up' : 'down';
	};

	/**
	 * Formats an amount in the store currency.
	 * @param {number|null|undefined} amount - Amount.
	 * @param {string} currency - ISO currency code.
	 * @param {boolean} [whole] - Leave out the cents.
	 * @returns {string} Formatted amount, or a dash without a value.
	 */
	const formatMoney = ( amount, currency, whole = false ) => {
		if ( typeof amount !== 'number' || ! Number.isFinite( amount ) ) {
			return DASH;
		}
		try {
			return new Intl.NumberFormat( undefined, {
				style: 'currency',
				currency: currency || 'EUR',
				minimumFractionDigits: whole ? 0 : undefined,
				maximumFractionDigits: whole || Math.abs( amount ) >= 1000 ? 0 : 2,
			} ).format( amount );
		} catch {
			return ( currency ? currency + ' ' : '' ) + amount.toFixed( 2 );
		}
	};

	/**
	 * Short label for a Y-m-d day.
	 * @param {string} date - Y-m-d.
	 * @returns {string} e.g. "5 Oct", in the browser's locale.
	 */
	const formatDay = ( date ) => {
		const parsed = new Date( date + 'T00:00:00Z' );
		if ( Number.isNaN( parsed.getTime() ) ) {
			return date;
		}
		return parsed.toLocaleDateString( undefined, { day: 'numeric', month: 'short', timeZone: 'UTC' } );
	};

	/**
	 * Label and tone for a redemption status.
	 * @param {string|null|undefined} status - 'low', 'healthy' or 'high'.
	 * @returns {{label: string, tone: string}|null} Chip, or null without a status.
	 */
	const redemptionChip = ( status ) => {
		const chips = {
			low: { label: text( 'redemptionLow', 'Too low' ), tone: 'warning' },
			healthy: { label: text( 'redemptionHealthy', 'Healthy' ), tone: 'success' },
			high: { label: text( 'redemptionHigh', 'High' ), tone: 'info' },
		};
		return chips[ status ] || null;
	};

	/**
	 * Query string for a period.
	 * @param {number|null} preset - 7, 30 or 90, or null for a custom period.
	 * @param {string} start - Custom start, Y-m-d.
	 * @param {string} end - Custom end, Y-m-d.
	 * @returns {string} Query string without the leading "?".
	 */
	const periodQuery = ( preset, start, end ) => {
		const params = new URLSearchParams();
		if ( preset && PRESETS.includes( preset ) ) {
			params.set( 'preset', String( preset ) );
		} else {
			params.set( 'start', start );
			params.set( 'end', end );
		}
		return params.toString();
	};

	/**
	 * Rounds a maximum up so the four axis steps land on tidy values.
	 * @param {number} max - Largest value plotted.
	 * @returns {number} Axis maximum (four times a tidy step), at least 4.
	 */
	const niceMax = ( max ) => {
		if ( ! ( max > 0 ) ) {
			return 4;
		}
		const rawStep = max / 4;
		const magnitude = Math.pow( 10, Math.floor( Math.log10( rawStep ) ) );
		// Below 10 the step stays a whole number, so count axes never show fractions.
		const steps = magnitude < 10 ? [ 1, 2, 3, 4, 5, 6, 8, 10 ] : [ 1, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10 ];
		const step = Math.max( 1, ( steps.find( ( s ) => s * magnitude >= rawStep ) || 10 ) * magnitude );
		return step * 4;
	};

	/**
	 * Points of a polyline for values in a box.
	 * @param {number[]} values - Values, one per day.
	 * @param {number} max - Value at the top of the box.
	 * @param {number} width - Box width.
	 * @param {number} height - Box height.
	 * @param {number} [left] - Left offset.
	 * @param {number} [top] - Top offset.
	 * @returns {string} SVG points attribute.
	 */
	const polylinePoints = ( values, max, width, height, left = 0, top = 0 ) => {
		if ( values.length === 0 ) {
			return '';
		}
		const step = values.length > 1 ? width / ( values.length - 1 ) : 0;
		return values.map( ( value, index ) => {
			const x = left + ( values.length > 1 ? index * step : width / 2 );
			const y = top + height - ( Math.max( 0, value ) / ( max || 1 ) ) * height;
			return x.toFixed( 1 ) + ',' + y.toFixed( 1 );
		} ).join( ' ' );
	};

	/**
	 * A small trend line with no axes.
	 * @param {number[]} values - Values, one per day.
	 * @param {string} [color] - Stroke color.
	 * @returns {string} SVG markup.
	 */
	const sparklineSvg = ( values, color = COLORS.primary ) => {
		const width = 120;
		const height = 32;
		const max = Math.max( 0, ...values );
		const points = polylinePoints( values, max || 1, width, height - 4, 0, 2 );
		return '<svg class="ls__an-spark" viewBox="0 0 ' + width + ' ' + height + '" preserveAspectRatio="none" aria-hidden="true" focusable="false">'
			+ '<polyline fill="none" stroke="' + escapeXml( color ) + '" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" vector-effect="non-scaling-stroke" points="' + points + '"/>'
			+ '</svg>';
	};

	/**
	 * A line chart of daily series, with a value axis and a few day labels.
	 * @param {AnalyticsDay[]} days - Days.
	 * @param {ChartSeries[]} series - Series to plot.
	 * @param {{label?: string, money?: string, width?: number}} [options] - Accessible label; currency for a money axis; drawing width (narrower draws larger text).
	 * @returns {string} SVG markup.
	 */
	const lineChartSvg = ( days, series, options = {} ) => {
		const width = options.width || 640;
		const height = Math.round( width * 0.36 );
		const pad = { top: 12, right: 12, bottom: 26, left: 52 };
		const plotW = width - pad.left - pad.right;
		const plotH = height - pad.top - pad.bottom;

		const all = [];
		series.forEach( ( s ) => days.forEach( ( d ) => all.push( Number( d[ s.key ] ) || 0 ) ) );
		const max = niceMax( Math.max( 0, ...all ) );

		const axisLabel = ( value ) => ( options.money ? formatMoney( value, options.money, true ) : formatNumber( value ) );

		let svg = '<svg class="ls__an-chart" viewBox="0 0 ' + width + ' ' + height + '" role="img" aria-label="' + escapeXml( options.label || '' ) + '">';

		// Horizontal gridlines with value labels.
		for ( let i = 0; i <= 4; i++ ) {
			const value = ( max / 4 ) * i;
			const y = pad.top + plotH - ( plotH / 4 ) * i;
			svg += '<line x1="' + pad.left + '" x2="' + ( width - pad.right ) + '" y1="' + y.toFixed( 1 ) + '" y2="' + y.toFixed( 1 ) + '" stroke="#E2E8F0" stroke-width="1"/>';
			svg += '<text x="' + ( pad.left - 8 ) + '" y="' + ( y + 4 ).toFixed( 1 ) + '" text-anchor="end" font-size="11" fill="#94A3B8">' + escapeXml( axisLabel( value ) ) + '</text>';
		}

		// Day labels: first, middle and last.
		if ( days.length > 0 ) {
			const marks = days.length === 1 ? [ 0 ] : [ 0, Math.floor( ( days.length - 1 ) / 2 ), days.length - 1 ];
			[ ...new Set( marks ) ].forEach( ( index ) => {
				const x = pad.left + ( days.length > 1 ? ( plotW / ( days.length - 1 ) ) * index : plotW / 2 );
				let anchor = 'middle';
				if ( days.length > 1 && index === 0 ) {
					anchor = 'start';
				} else if ( days.length > 1 && index === days.length - 1 ) {
					anchor = 'end';
				}
				svg += '<text x="' + x.toFixed( 1 ) + '" y="' + ( height - 6 ) + '" text-anchor="' + anchor + '" font-size="11" fill="#94A3B8">' + escapeXml( formatDay( days[ index ].date ) ) + '</text>';
			} );
		}

		series.forEach( ( s ) => {
			const values = days.map( ( d ) => Number( d[ s.key ] ) || 0 );
			svg += '<polyline fill="none" stroke="' + escapeXml( s.color ) + '" stroke-width="2" stroke-linejoin="round" stroke-linecap="round" points="' + polylinePoints( values, max, plotW, plotH, pad.left, pad.top ) + '"/>';
		} );

		return svg + '</svg>';
	};

	/**
	 * Activation funnel rows.
	 * @param {AnalyticsReport|null} report - Report.
	 * @returns {Array<{step: string, count: number, share: string, width: number}>} Rows, widest first.
	 */
	const funnelRows = ( report ) => {
		const funnel = ( report && report.members && Array.isArray( report.members.funnel ) ) ? report.members.funnel : [];
		return funnel.map( ( row ) => ( {
			step: row.step,
			count: row.count,
			share: formatPercent( row.share ),
			width: typeof row.share === 'number' ? Math.max( 0, Math.min( 100, row.share * 100 ) ) : 0,
		} ) );
	};

	/**
	 * Display values for the 30-day figures on the admin home.
	 * @param {AnalyticsReport|null} report - The last-30-days report.
	 * @returns {object|null} Display values, or null without a report.
	 */
	const homeFigures = ( report ) => {
		if ( ! report ) {
			return null;
		}
		const chip = redemptionChip( report.points.redemption_status );
		return {
			revenue: formatMoney( report.revenue.member_revenue, report.currency ),
			revenueShare: formatPercent( report.revenue.share ),
			engaged: formatNumber( report.members.engaged_90d ),
			members: formatNumber( report.members.total ),
			redemptionRate: formatPercent( report.points.redemption_rate ),
			chip,
			nudge: report.points.redemption_status === 'low',
		};
	};

	/**
	 * Whether a custom period is complete and in order.
	 * @param {string} start - Y-m-d.
	 * @param {string} end - Y-m-d.
	 * @returns {boolean} True when both are set and the start is not after the end.
	 */
	const isValidCustomPeriod = ( start, end ) => /^\d{4}-\d{2}-\d{2}$/.test( start ) && /^\d{4}-\d{2}-\d{2}$/.test( end ) && start <= end;

	/**
	 * Fetches JSON, throwing the REST error message on failure.
	 * @param {string} url - Absolute URL.
	 * @param {{method?: string, headers?: Record<string, string>}} [init] - Fetch options.
	 * @returns {Promise<AnalyticsReport>} Parsed body.
	 */
	const fetchReport = async ( url, init = {} ) => {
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
	 * Absolute URL of an analytics route.
	 * @param {string} path - Route below leat/v1/admin/analytics.
	 * @param {string} query - Query string.
	 * @returns {string} URL.
	 */
	const routeUrl = ( path, query ) => {
		let base = ( window.leat && window.leat.api_root_url ) ? window.leat.api_root_url : '/wp-json/';
		base = base.endsWith( '/' ) ? base : base + '/';
		const url = new URL( base + 'leat/v1/admin/analytics' + path, window.location.origin );
		url.search = query;
		return url.toString();
	};

	// ─── Component state and actions ─────────────────────────────────────

	/**
	 * State and methods merged into the leatSettings component.
	 * @returns {object} Alpine data and methods.
	 */
	const createState = () => ( {
		/** @type {number|null} Preset days, or null for the custom period. */
		analyticsPreset: 30,
		analyticsStart: '',
		analyticsEnd: '',
		/** @type {AnalyticsReport|null} */
		analyticsReport: null,
		analyticsLoading: false,
		analyticsRefreshing: false,
		/** @type {string|null} */
		analyticsError: null,
		/** @type {'members'|'points'|'retention'|'revenue'|null} Drill-down being shown. */
		analyticsView: null,
		analyticsRequestVersion: 0,
		/** @type {AnalyticsReport|null} Last-30-days report for the admin home. */
		analyticsHome: null,
		analyticsHomeLoading: false,
		/** @type {string|null} */
		analyticsHomeError: null,

		/**
		 * Loads the opening page. The navigation (AdminNavigation) already leaves Analytics out
		 * for users who may not see store reports.
		 * @returns {void}
		 */
		analyticsInit() {
			if ( ! this.analyticsAllowed() ) {
				return;
			}
			this.analyticsOnTab( this.activeTab );
		},

		/**
		 * Whether the current user may see store reports (view_woocommerce_reports).
		 * @returns {boolean} False only when the page says so.
		 */
		analyticsAllowed() {
			return ! ( window.leat_admin && window.leat_admin.can_view_analytics === false );
		},

		/**
		 * Loads what a tab shows when it is opened.
		 * @param {string} tabId - Tab being shown.
		 * @returns {void}
		 */
		analyticsOnTab( tabId ) {
			if ( tabId === 'analytics' && this.analyticsAllowed() ) {
				this.analyticsView = null;
				if ( ! this.analyticsReport && ! this.analyticsLoading ) {
					this.loadAnalytics();
				}
			}
			if ( tabId === 'home' && this.analyticsShowHome() && ! this.analyticsHome && ! this.analyticsHomeLoading ) {
				this.loadAnalyticsHome();
			}
		},

		/**
		 * Whether the home figures apply: once a Leat account is connected, for users who may see reports.
		 * @returns {boolean} True when an API key is set and reports are allowed.
		 */
		analyticsShowHome() {
			return Boolean( window.leat_admin && window.leat_admin.api_key_set ) && this.analyticsAllowed();
		},

		/**
		 * Loads the report for the selected period.
		 * @param {boolean} [refresh] - Recompute instead of using the cache.
		 * @returns {Promise<void>}
		 */
		async loadAnalytics( refresh = false ) {
			const version = ++this.analyticsRequestVersion;
			const query = periodQuery( this.analyticsPreset, this.analyticsStart, this.analyticsEnd );
			this.analyticsError = null;
			if ( refresh ) {
				this.analyticsRefreshing = true;
			} else {
				this.analyticsLoading = true;
			}
			try {
				const report = refresh
					? await fetchReport( routeUrl( '/refresh', query ), { method: 'POST' } )
					: await fetchReport( routeUrl( '', query ) );
				if ( version !== this.analyticsRequestVersion ) {
					return;
				}
				this.analyticsReport = report;
				if ( this.analyticsPreset === 30 ) {
					this.analyticsHome = report;
				}
			} catch ( err ) {
				if ( version === this.analyticsRequestVersion ) {
					this.analyticsError = err instanceof Error ? err.message : String( err );
				}
			} finally {
				if ( version === this.analyticsRequestVersion ) {
					this.analyticsLoading = false;
					this.analyticsRefreshing = false;
				}
			}
		},

		/**
		 * Recomputes the report for the selected period.
		 * @returns {Promise<void>}
		 */
		refreshAnalytics() {
			return this.loadAnalytics( true );
		},

		/**
		 * Selects a preset period and loads it.
		 * @param {number|null} preset - 7, 30 or 90, or null to pick custom dates.
		 * @returns {void}
		 */
		setAnalyticsPreset( preset ) {
			this.analyticsPreset = preset;
			if ( preset === null ) {
				if ( ! this.analyticsStart && this.analyticsReport ) {
					this.analyticsStart = this.analyticsReport.period.start;
					this.analyticsEnd = this.analyticsReport.period.end;
				}
				return;
			}
			this.loadAnalytics();
		},

		/**
		 * Loads the custom period once both dates are set.
		 * @returns {void}
		 */
		applyAnalyticsPeriod() {
			if ( ! isValidCustomPeriod( this.analyticsStart, this.analyticsEnd ) ) {
				this.analyticsError = text( 'dateOrder', 'Choose a start date on or before the end date.' );
				return;
			}
			this.loadAnalytics();
		},

		/**
		 * Loads the last-30-days figures for the admin home.
		 * @returns {Promise<void>}
		 */
		async loadAnalyticsHome() {
			this.analyticsHomeLoading = true;
			this.analyticsHomeError = null;
			try {
				this.analyticsHome = await fetchReport( routeUrl( '', periodQuery( 30, '', '' ) ) );
			} catch ( err ) {
				this.analyticsHomeError = err instanceof Error ? err.message : String( err );
			} finally {
				this.analyticsHomeLoading = false;
			}
		},

		/**
		 * Opens a drill-down, or the overview with null.
		 * @param {'members'|'points'|'retention'|'revenue'|null} view - Drill-down.
		 * @returns {void}
		 */
		openAnalyticsView( view ) {
			this.analyticsView = view;
		},

		/**
		 * Opens the Analytics tab on a drill-down.
		 * @param {'members'|'points'|'retention'|'revenue'|null} view - Drill-down.
		 * @returns {void}
		 */
		goToAnalytics( view ) {
			this.setTab( 'analytics' );
			this.analyticsView = view;
		},

		/**
		 * Formats an amount in the report's currency.
		 * @param {number|null} amount - Amount.
		 * @returns {string} Formatted amount.
		 */
		anMoney( amount ) {
			return formatMoney( amount, ( this.analyticsReport && this.analyticsReport.currency ) || ( this.analyticsHome && this.analyticsHome.currency ) || '' );
		},

		/**
		 * Formats a share as a percentage.
		 * @param {number|null} ratio - Share.
		 * @returns {string} Percentage.
		 */
		anPct( ratio ) {
			return formatPercent( ratio );
		},

		/**
		 * Formats a count.
		 * @param {number|null} value - Count.
		 * @returns {string} Count.
		 */
		anNum( value ) {
			return formatNumber( value );
		},

		/**
		 * Formats a change against the previous period.
		 * @param {number|null} ratio - Change.
		 * @returns {string} Signed percentage or ''.
		 */
		anChange( ratio ) {
			return formatChange( ratio );
		},

		/**
		 * CSS modifier for a change.
		 * @param {number|null} ratio - Change.
		 * @returns {string} Class name.
		 */
		anChangeClass( ratio ) {
			return 'ls__an-change--' + changeTone( ratio );
		},

		/**
		 * Redemption status chip.
		 * @param {string|null} status - Status.
		 * @returns {{label: string, tone: string}|null} Chip.
		 */
		anChip( status ) {
			return redemptionChip( status );
		},

		/**
		 * Display values for the home figures.
		 * @returns {object|null} Values.
		 */
		anHome() {
			return homeFigures( this.analyticsHome );
		},

		/**
		 * Activation funnel rows of the current report.
		 * @returns {Array<{step: string, count: number, share: string, width: number}>} Rows.
		 */
		anFunnel() {
			return funnelRows( this.analyticsReport );
		},

		/**
		 * Days of the current report.
		 * @returns {AnalyticsDay[]} Days.
		 */
		anDays() {
			return ( this.analyticsReport && this.analyticsReport.days ) || [];
		},

		/**
		 * Sparkline of one daily field.
		 * @param {string} key - Day field.
		 * @returns {string} SVG markup.
		 */
		anSpark( key ) {
			return sparklineSvg( this.anDays().map( ( d ) => Number( d[ key ] ) || 0 ) );
		},

		/**
		 * Member trends chart.
		 * @returns {string} SVG markup.
		 */
		anMembersChart() {
			return lineChartSvg( this.anDays(), [
				{ key: 'total_members', color: COLORS.muted },
				{ key: 'engaged_90d', color: COLORS.primary },
				{ key: 'engaged_30d', color: COLORS.secondary },
			], { label: text( 'memberTrends', 'Member trends' ), width: 460 } );
		},

		/**
		 * Points earned and redeemed chart.
		 * @returns {string} SVG markup.
		 */
		anPointsChart() {
			return lineChartSvg( this.anDays(), [
				{ key: 'points_earned', color: COLORS.primary },
				{ key: 'points_redeemed', color: COLORS.secondary },
			], { label: text( 'pointsEarnedRedeemed', 'Points earned and redeemed' ) } );
		},

		/**
		 * Revenue chart.
		 * @returns {string} SVG markup.
		 */
		anRevenueChart() {
			return lineChartSvg( this.anDays(), [
				{ key: 'revenue', color: COLORS.muted },
				{ key: 'member_revenue', color: COLORS.primary },
			], { label: 'Revenue', money: ( this.analyticsReport && this.analyticsReport.currency ) || '' } );
		},

		/**
		 * Width (0–100) of a retention bar.
		 * @param {number|null} ratio - Repeat rate.
		 * @returns {number} Width in percent.
		 */
		anBar( ratio ) {
			return typeof ratio === 'number' ? Math.max( 0, Math.min( 100, ratio * 100 ) ) : 0;
		},

		/**
		 * The period of the current report, for display.
		 * @returns {string} e.g. "5 Oct – 3 Nov".
		 */
		anPeriodLabel() {
			if ( ! this.analyticsReport ) {
				return '';
			}
			return formatDay( this.analyticsReport.period.start ) + ' – ' + formatDay( this.analyticsReport.period.end );
		},

		/**
		 * When the current report was computed, for display.
		 * @returns {string} Local time, or ''.
		 */
		anUpdatedAt() {
			if ( ! this.analyticsReport || ! this.analyticsReport.generated_at ) {
				return '';
			}
			const date = new Date( this.analyticsReport.generated_at );
			return Number.isNaN( date.getTime() ) ? '' : date.toLocaleString( undefined, { dateStyle: 'medium', timeStyle: 'short' } );
		},
	} );

	window.leatAnalytics = {
		createState,
		helpers: {
			escapeXml,
			formatNumber,
			formatPercent,
			formatChange,
			changeTone,
			formatMoney,
			formatDay,
			redemptionChip,
			periodQuery,
			niceMax,
			polylinePoints,
			sparklineSvg,
			lineChartSvg,
			funnelRows,
			homeFigures,
			isValidCustomPeriod,
		},
	};
} )();
