<?php
/**
 * WooCommerce Account Tab Service
 *
 * @package Leat\Application\Services
 */

namespace Leat\Infrastructure\Services;

use Leat\Admin\AdminPageUrl;
use Leat\Domain\Interfaces\LeatContactRepositoryInterface;
use Leat\Settings;
use Leat\Utils\TranslatedText;

/**
 * Handles WooCommerce account integration for Leat.
 * Adds and manages the Leat dashboard tab in the WooCommerce My Account area.
 */
class WooCommerceAccountTab {

	/**
	 * The plugin settings instance.
	 *
	 * @var Settings
	 */
	protected $settings;

	/**
	 * Contact repository for checking enrollment status.
	 *
	 * @var LeatContactRepositoryInterface
	 */
	private $contact_repository;

	/**
	 * Initialize dependencies.
	 *
	 * @param Settings                       $settings Settings instance.
	 * @param LeatContactRepositoryInterface $contact_repository Contact repository.
	 */
	public function __construct( Settings $settings, LeatContactRepositoryInterface $contact_repository ) {
		$this->settings           = $settings;
		$this->contact_repository = $contact_repository;
	}

	/**
	 * Initialize hooks.
	 */
	public function init() {
		register_activation_hook( LEAT_URL, array( $this, 'set_flush_rewrite_rules' ) );

		// Add endpoint for the new tab - this needs to happen early.
		add_action( 'init', array( $this, 'add_leat_dashboard_endpoint' ), 0 );

		// Add a new tab to the My Account page.
		add_filter( 'woocommerce_account_menu_items', array( $this, 'add_leat_dashboard_tab' ) );

		// Add content to the new tab.
		add_action( 'woocommerce_account_leat-dashboard_endpoint', array( $this, 'leat_dashboard_content' ) );

		// Ensure query vars are added.
		add_filter( 'woocommerce_get_query_vars', array( $this, 'add_query_vars' ) );

		// Add admin action to manually flush rewrite rules.
		add_action( 'wp_ajax_leat_flush_rewrite_rules', array( $this, 'ajax_flush_rewrite_rules' ) );

		// Check if endpoint is working on admin pages.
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

		// Check if we need to flush rewrite rules.
		if ( get_option( 'leat_flush_rewrite_rules', 'no' ) === 'yes' ) {
			flush_rewrite_rules();
			update_option( 'leat_flush_rewrite_rules', 'no' );
		}

		// Force flush if this is the first time the endpoint is being added.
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
		// Only show on WooCommerce and Leat admin pages.
		$screen = get_current_screen();
		if ( ! $screen || ( strpos( $screen->id, 'woocommerce' ) === false && strpos( $screen->id, 'leat-crm' ) === false ) ) {
			return;
		}

		// Check if the endpoint is in the rewrite rules.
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

			// Add JavaScript to handle the flush.
			echo '<script>
				function leatFlushRewriteRules() {
					if (confirm("This will flush WordPress rewrite rules to fix the Leat dashboard. Continue?")) {
						fetch(ajaxurl, {
							method: "POST",
							headers: {
								"Content-Type": "application/x-www-form-urlencoded",
							},
							body: "action=leat_flush_rewrite_rules&nonce=' . esc_attr( wp_create_nonce( 'leat_flush_rewrite_rules' ) ) . '"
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
		// Check for admin capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Unauthorized' );
		}

		// Verify nonce.
		check_ajax_referer( 'leat_flush_rewrite_rules', 'nonce' );

		// Flush rewrite rules.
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

		// Get the position where we want to insert our tab (after Dashboard).
		$dashboard_position = array_search( 'dashboard', array_keys( $items ), true );

		// Insert our item after the Dashboard.
		$new_items                   = array_slice( $items, 0, $dashboard_position + 1, true );
		$new_items['leat-dashboard'] = $title_text;
		$new_items                  += array_slice( $items, $dashboard_position + 1, count( $items ), true );

		return $new_items;
	}

	/**
	 * Add content to the Leat Dashboard tab.
	 */
	public function leat_dashboard_content() {
		$dashboard_page_id = $this->settings->get_setting_value_by_id( 'dashboard_page_id' );

		// If page is set, render that page's content.
		if ( ! empty( $dashboard_page_id ) ) {
			$this->render_page_content( $dashboard_page_id );
			return;
		}

		// No dashboard page is configured. The legacy [leat_dashboard] shortcode
		// that used to back this fallback was removed in 5.0.0 in favour of the
		// Gutenberg loyalty blocks, so there is nothing left to render here.
		$this->render_missing_dashboard_page_notice();
	}

	/**
	 * Render guidance when no dashboard page is configured.
	 *
	 * The legacy [leat_dashboard] shortcode fallback was removed in 5.0.0, so a
	 * connected customer sees nothing until an administrator builds a loyalty
	 * dashboard page with the Gutenberg blocks and selects it in the settings.
	 * Administrators get an actionable message; everyone else gets nothing.
	 *
	 * @return void
	 */
	private function render_missing_dashboard_page_notice() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		echo '<div class="leat-dashboard-error" style="padding: 2rem; background: #f9f9f9; border: 1px solid #ddd; border-radius: 4px; margin: 1rem 0;">';
		echo '<h3>' . esc_html__( 'No loyalty dashboard page configured', 'leat-crm' ) . '</h3>';
		echo '<p>' . esc_html__( 'The legacy [leat_dashboard] shortcode was removed in Leat 5.0. Build a loyalty dashboard with the Leat Gutenberg blocks, then select that page in the Leat settings so it shows here.', 'leat-crm' ) . '</p>';
		echo '<p>';
		echo '<a href="' . esc_url( AdminPageUrl::get( 'dashboard' ) ) . '">';
		echo esc_html__( 'Update dashboard settings', 'leat-crm' );
		echo '</a> &middot; ';
		echo '<a href="' . esc_url( 'https://leat-docs.vercel.app/wordpress-plugin/migrating-from-shortcodes' ) . '" target="_blank" rel="noopener noreferrer">';
		echo esc_html__( 'Migrating from shortcodes', 'leat-crm' );
		echo '</a>';
		echo '</p>';
		echo '</div>';
	}

	/**
	 * Render the content of a specific page.
	 *
	 * @param int|string $page_id The page ID to render.
	 * @return void
	 */
	private function render_page_content( $page_id ) {
		$page = get_post( $page_id );

		// Handle edge case: page doesn't exist or is not published.
		if ( ! $page || 'publish' !== $page->post_status ) {
			echo '<div class="leat-dashboard-error" style="padding: 2rem; background: #f9f9f9; border: 1px solid #ddd; border-radius: 4px; margin: 1rem 0;">';
			echo '<h3>' . esc_html__( 'Dashboard Page Not Found', 'leat-crm' ) . '</h3>';
			echo '<p>' . esc_html__( 'The selected dashboard page could not be found or is not published.', 'leat-crm' ) . '</p>';

			// Show link to settings for administrators.
			if ( current_user_can( 'manage_options' ) ) {
				echo '<p><a href="' . esc_url( AdminPageUrl::get( 'dashboard' ) ) . '">';
				echo esc_html__( 'Update dashboard settings', 'leat-crm' );
				echo '</a></p>';
			}

			echo '</div>';
			return;
		}

		// Handle edge case: page has no content.
		if ( empty( trim( $page->post_content ) ) ) {
			echo '<div class="leat-dashboard-error" style="padding: 2rem; background: #f9f9f9; border: 1px solid #ddd; border-radius: 4px; margin: 1rem 0;">';
			echo '<h3>' . esc_html__( 'Dashboard Page Is Empty', 'leat-crm' ) . '</h3>';
			echo '<p>' . esc_html__( 'The selected dashboard page does not contain any content.', 'leat-crm' ) . '</p>';

			// Show link to edit page for administrators.
			if ( current_user_can( 'edit_pages' ) ) {
				echo '<p><a href="' . esc_url( get_edit_post_link( $page_id ) ) . '">';
				echo esc_html__( 'Edit dashboard page', 'leat-crm' );
				echo '</a> ' . esc_html__( 'or', 'leat-crm' ) . ' ';
				echo '<a href="' . esc_url( AdminPageUrl::get( 'dashboard' ) ) . '">';
				echo esc_html__( 'change dashboard settings', 'leat-crm' );
				echo '</a></p>';
			}

			echo '</div>';
			return;
		}

		// Manually enqueue block assets since has_block() won't detect blocks from another page.
		$this->enqueue_block_assets_for_page( $page->post_content );

		// Render Gutenberg blocks from the page content.
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Output is rendered block content from Gutenberg.
		echo do_blocks( $page->post_content );
	}

	/**
	 * Enqueue block assets for a given page content.
	 *
	 * This is necessary because has_block() checks the current page, not the page
	 * we're rendering via do_blocks(). We need to manually enqueue assets.
	 *
	 * @param string $content The page content containing blocks.
	 * @return void
	 */
	private function enqueue_block_assets_for_page( $content ) {
		$leat_blocks = array(
			'leat/loyalty-paragraph',
			'leat/loyalty-heading',
			'leat/join-program-button',
			'leat/earn-rules-list',
			'leat/spend-rules-list',
			'leat/coupons-list',
			'leat/giftcard-balance',
			'leat/referral-rewards',
			'leat/tiers-list',
			'leat/points-display',
		);

		$has_leat_blocks = false;
		foreach ( $leat_blocks as $block_name ) {
			if ( has_block( $block_name, $content ) ) {
				$has_leat_blocks = true;
				break;
			}
		}

		if ( ! $has_leat_blocks ) {
			return;
		}

		wp_enqueue_script( 'leat-frontend-init' );
		wp_enqueue_style( 'leat-frontend-init' );

		if ( ! wp_script_is( 'wp-api-fetch', 'enqueued' ) ) {
			wp_enqueue_script( 'wp-api-fetch' );
		}

		wp_localize_script(
			'leat-frontend-init',
			'wpApiSettings',
			array(
				'root'  => esc_url_raw( rest_url() ),
				'nonce' => wp_create_nonce( 'wp_rest' ),
			)
		);

		if ( has_block( 'leat/referral-rewards', $content ) ) {
			$this->enqueue_referral_data();
		}
	}

	/**
	 * Enqueue inline scripts with referral configuration data.
	 *
	 * @return void
	 */
	private function enqueue_referral_data(): void {
		$referral_code  = '';
		$referral_stats = array(
			'referred_contacts'   => 0,
			'completed_referrals' => 0,
		);

		if ( is_user_logged_in() ) {
			$user_id = get_current_user_id();
			// Don't auto-create contact - respect auto-enroll setting.
			$contact = $this->contact_repository->get_by_wp_id( $user_id, false );

			if ( $contact ) {
				$referral_code  = isset( $contact['attributes']['referral_code'] ) ? $contact['attributes']['referral_code'] : '';
				$referral_stats = array(
					'referred_contacts'   => isset( $contact['attributes']['number_of_referred_contacts'] ) ? (int) $contact['attributes']['number_of_referred_contacts'] : 0,
					'completed_referrals' => isset( $contact['attributes']['number_of_completed_referrals'] ) ? (int) $contact['attributes']['number_of_completed_referrals'] : 0,
				);
			}
		}

		wp_add_inline_script(
			'leat-frontend-init',
			sprintf(
				'window.leatReferralConfig = %s;',
				wp_json_encode(
					array(
						'referralCode'       => $referral_code,
						'referredContacts'   => $referral_stats['referred_contacts'],
						'completedReferrals' => $referral_stats['completed_referrals'],
						'homeUrl'            => home_url(),
						'isLoggedIn'         => is_user_logged_in(),
						'ajaxUrl'            => admin_url( 'admin-ajax.php' ),
						'nonce'              => wp_create_nonce( 'leat_referral_nonce' ),
					)
				)
			),
			'before'
		);
	}
}
