/**
 * Lucide icon initialisation for the Leat admin settings page.
 *
 * Initialises Lucide icons after Alpine boots and re-initialises on any
 * Alpine-driven DOM mutation so dynamically-rendered icons stay visible.
 * @module icons
 */

'use strict';

/**
 * Creates a debounced version of a function.
 * @param {Function} fn - Function to debounce.
 * @param {number} ms - Debounce delay in milliseconds.
 * @returns {Function} Debounced wrapper.
 */
const debounce = ( fn, ms ) => {
	/** @type {number|undefined} */
	let timer;

	/**
	 * Debounced wrapper that resets the timer on every call.
	 * @returns {void}
	 */
	return () => {
		clearTimeout( timer );
		timer = setTimeout( fn, ms );
	};
};

/**
 * Calls lucide.createIcons() when the Lucide UMD bundle is available.
 *
 * Passes the full window.lucide namespace as the icon map so all bundled
 * icons are registered without an explicit whitelist.
 * @returns {void}
 */
const initIcons = () => {
	if ( window.lucide ) {
		window.lucide.createIcons( { icons: window.lucide } );
	}
};

document.addEventListener( 'alpine:initialized', () => {
	initIcons();
	const refresh = debounce( initIcons, 40 );
	new MutationObserver( refresh ).observe( document.body, { childList: true, subtree: true } );
} );
