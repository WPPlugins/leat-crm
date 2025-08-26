<?php

namespace Leat;

use Leat\Utils\TranslatedText;

/**
 * Handles WooCommerce account integration for Leat.
 * Adds and manages the Leat dashboard tab in the WooCommerce My Account area.
 */
class WooCommerceAccountTab {

	/**
	 * @var Settings
	 */
	protected $settings;

	/**
	 * Initialize dependencies.
	 *
	 * @param Settings $settings
	 */
	public function __construct( Settings $settings ) {
		$this->settings = $settings;
	}

	/**
	 * Initialize hooks.
	 */
	public function init() {
		// Register activation hook
		register_activation_hook( LEAT_URL, [ $this, 'set_flush_rewrite_rules' ] );

		// Add endpoint for the new tab - this needs to happen early
		add_action( 'init', array( $this, 'add_leat_dashboard_endpoint' ), 0 );

		// Add a new tab to the My Account page
		add_filter( 'woocommerce_account_menu_items', array( $this, 'add_leat_dashboard_tab' ) );

		// Add content to the new tab
		add_action( 'woocommerce_account_leat-dashboard_endpoint', array( $this, 'leat_dashboard_content' ) );

		// Ensure query vars are added
		add_filter( 'woocommerce_get_query_vars', array( $this, 'add_query_vars' ) );

		// Add admin action to manually flush rewrite rules
		add_action( 'wp_ajax_leat_flush_rewrite_rules', array( $this, 'ajax_flush_rewrite_rules' ) );

		// Check if endpoint is working on admin pages
		add_action( 'admin_notices', array( $this, 'check_endpoint_status' ) );
	}

	/**
	 * Flush rewrite rules if needed.
	 */
	public function set_flush_rewrite_rules() {
		update_option( 'leat_flush_rewrite_rules', 'yes' );
	}

	/**
	 * Add Leat Dashboard endpoint.
	 */
	public function add_leat_dashboard_endpoint() {
		add_rewrite_endpoint( 'leat-dashboard', EP_ROOT | EP_PAGES );

		// Check if we need to flush rewrite rules
		if ( get_option( 'leat_flush_rewrite_rules', 'no' ) === 'yes' ) {
			flush_rewrite_rules();
			update_option( 'leat_flush_rewrite_rules', 'no' );
		}

		// Force flush if this is the first time the endpoint is being added
		if ( get_option( 'leat_dashboard_endpoint_added', 'no' ) === 'no' ) {
			flush_rewrite_rules();
			update_option( 'leat_dashboard_endpoint_added', 'yes' );
		}
	}

	/**
	 * Add query vars for the endpoint.
	 *
	 * @param array $vars Existing query vars.
	 * @return array
	 */
	public function add_query_vars( $vars ) {
		$vars['leat-dashboard'] = 'leat-dashboard';
		return $vars;
	}

	/**
	 * Check if the endpoint is working and show admin notice if not.
	 */
	public function check_endpoint_status() {
		// Only show on WooCommerce and Leat admin pages
		$screen = get_current_screen();
		if ( ! $screen || ( strpos( $screen->id, 'woocommerce' ) === false && strpos( $screen->id, 'leat' ) === false ) ) {
			return;
		}

		// Check if the endpoint is in the rewrite rules
		$rewrite_rules  = get_option( 'rewrite_rules' );
		$endpoint_found = false;

		if ( is_array( $rewrite_rules ) ) {
			foreach ( $rewrite_rules as $rule => $rewrite ) {
				if ( strpos( $rule, 'leat-dashboard' ) !== false ) {
					$endpoint_found = true;
					break;
				}
			}
		}

		if ( ! $endpoint_found ) {
			echo '<div class="notice notice-warning is-dismissible">';
			echo '<p><strong>Leat Dashboard:</strong> The dashboard endpoint may not be working properly. ';
			echo '<a href="#" onclick="leatFlushRewriteRules(); return false;">Click here to fix it</a></p>';
			echo '</div>';

			// Add JavaScript to handle the flush
			echo '<script>
				function leatFlushRewriteRules() {
					if (confirm("This will flush WordPress rewrite rules to fix the Leat dashboard. Continue?")) {
						fetch(ajaxurl, {
							method: "POST",
							headers: {
								"Content-Type": "application/x-www-form-urlencoded",
							},
							body: "action=leat_flush_rewrite_rules&nonce=' . wp_create_nonce( 'leat_flush_rewrite_rules' ) . '"
						})
						.then(response => response.json())
						.then(data => {
							if (data.success) {
								alert("Rewrite rules flushed successfully! The Leat dashboard should now work.");
								location.reload();
							} else {
								alert("Error: " + (data.data || "Unknown error"));
							}
						})
						.catch(error => {
							alert("Error: " + error);
						});
					}
				}
			</script>';
		}
	}

	/**
	 * Manually flush rewrite rules via AJAX.
	 */
	public function ajax_flush_rewrite_rules() {
		// Check for admin capabilities
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}

		// Verify nonce
		check_ajax_referer( 'leat_flush_rewrite_rules', 'nonce' );

		// Flush rewrite rules
		flush_rewrite_rules();

		wp_send_json_success( array( 'message' => 'Rewrite rules flushed successfully.' ) );
	}

	/**
	 * Add Leat Dashboard tab to My Account menu.
	 *
	 * @param  array $items Account menu items.
	 * @return array
	 */
	public function add_leat_dashboard_tab( $items ) {
		$title_setting = $this->settings->get_setting_value_by_id( 'dashboard_myaccount_title' );
		$title_text    = TranslatedText::get_text( $title_setting );

		// Get the position where we want to insert our tab (after Dashboard)
		$dashboard_position = array_search( 'dashboard', array_keys( $items ), true );

		// Insert our item after the Dashboard
		$new_items                   = array_slice( $items, 0, $dashboard_position + 1, true );
		$new_items['leat-dashboard'] = $title_text;
		$new_items                  += array_slice( $items, $dashboard_position + 1, count( $items ), true );

		return $new_items;
	}

	/**
	 * Add content to the Leat Dashboard tab.
	 */
	public function leat_dashboard_content() {
		// Output the customer dashboard shortcode
		echo do_shortcode( '[leat_dashboard]' );
	}
}
