/**
 * Touchpoints overview for the Leat admin page.
 *
 * The Touchpoints tab is a nested Alpine component (`x-data="leatTouchpointsView()"`) inside the settings
 * page. It reads leat/v1/admin/touchpoints, which looks at settings and the store's own content and never
 * calls Leat, each time the tab is opened, so a setting just saved or a block just placed shows up without
 * a page reload.
 *
 * Must load before Alpine starts.
 * @module touchpoints
 */

'use strict';

( () => {
	/**
	 * One touchpoint, as the REST route returns it.
	 * @typedef {object} Touchpoint
	 * @property {string} id - Stable id.
	 * @property {string} name - Name.
	 * @property {string} description - One line about what it is.
	 * @property {'live'|'off'|'not_placed'|'unknown'} status - Status.
	 * @property {string} reason - Short explanation, or ''.
	 * @property {{label:string,url:string,tab:string,external:boolean}} link - Where to go.
	 */

	/**
	 * Absolute URL of the touchpoints route.
	 * @returns {string} URL.
	 */
	const routeUrl = () => {
		let base = ( window.leat && window.leat.api_root_url ) ? window.leat.api_root_url : '/wp-json/';
		base = base.endsWith( '/' ) ? base : base + '/';
		return new URL( base + 'leat/v1/admin/touchpoints', window.location.origin ).toString();
	};

	/**
	 * Whether the link opens another settings tab inside the page instead of leaving it.
	 * @param {{tab?:string}|null|undefined} link - A touchpoint's link.
	 * @returns {boolean} True for a link to a settings tab.
	 */
	const isTabLink = ( link ) => !! ( link && link.tab );

	/**
	 * The state and methods of the Touchpoints tab.
	 * @returns {object} Alpine data.
	 */
	const createState = () => ( {
		tpLoading: false,
		tpLoaded: false,
		tpError: null,
		/** @type {Touchpoint[]} */
		touchpoints: [],
		tpSummary: { live: 0, total: 0, unknown: 0 },

		/**
		 * Loads the touchpoints. A load already under way is not repeated.
		 * @returns {Promise<void>}
		 */
		async tpLoad() {
			if ( this.tpLoading ) {
				return;
			}
			this.tpLoading = true;
			this.tpError = null;
			try {
				const nonce = ( window.leat && window.leat.nonce ) ? window.leat.nonce : '';
				const response = await fetch( routeUrl(), { headers: { 'X-WP-Nonce': nonce } } );
				const data = await response.json();
				if ( ! response.ok ) {
					throw new Error( ( data && data.message ) ? data.message : 'HTTP ' + response.status );
				}
				this.touchpoints = Array.isArray( data.touchpoints ) ? data.touchpoints : [];
				this.tpSummary = data.summary || { live: 0, total: this.touchpoints.length, unknown: 0 };
				this.tpLoaded = true;
			} catch ( error ) {
				this.tpError = error && error.message ? error.message : String( error );
			} finally {
				this.tpLoading = false;
			}
		},

		/**
		 * Loads when the tab is open, now and every time it is opened again.
		 * @param {string} activeTab - The settings page's active tab.
		 * @returns {void}
		 */
		tpOnTab( activeTab ) {
			if ( activeTab === 'touchpoints' ) {
				this.tpLoad();
			}
		},
	} );

	window.leatTouchpointsView = createState;
	window.leatTouchpoints = { createState, helpers: { routeUrl, isTabLink } };
} )();
