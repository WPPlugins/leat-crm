<?php
/**
 * Debug toolbar for local development.
 *
 * @package Leat\Admin
 */

namespace Leat\Admin;

use Leat\Utils;
use Leat\Logger;
use Leat\Settings;
use Leat\Application\Services\OrderProcessor;
use Leat\Application\Services\OrderSyncReplayService;
use Leat\Infrastructure\Constants\WCOrders;
use Leat\Infrastructure\Repositories\WPContactRepository;
use Leat\Infrastructure\Services\ConnectionStatus;
use Leat\Infrastructure\Services\ContactIdentityStore;

/**
 * Displays a floating debug toolbar for Leat order information.
 *
 * Shown only to administrators, and only on a local site or with WP_DEBUG on: it
 * lists every Leat meta value of the order or user on screen, and can replay an
 * order's Leat sync. Its settings reset buttons need both a local site and WP_DEBUG.
 */
class DebugToolbar {

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Settings instance.
	 *
	 * @var Settings
	 */
	private $settings;

	/**
	 * WP Contact Repository instance.
	 *
	 * @var WPContactRepository
	 */
	private $wp_contact_repository;

	/**
	 * Connection status service.
	 *
	 * @var ConnectionStatus
	 */
	private $connection_status;

	/**
	 * Order sync replay service.
	 *
	 * @var OrderSyncReplayService
	 */
	private $order_sync_replay_service;

	/**
	 * Subsite-scoped contact identity store.
	 *
	 * @var ContactIdentityStore
	 */
	private ContactIdentityStore $identity_store;

	/**
	 * Constructor.
	 *
	 * @param Logger                 $logger                    Logger instance.
	 * @param Settings               $settings                  Settings instance.
	 * @param WPContactRepository    $wp_contact_repository     WP Contact Repository instance.
	 * @param ConnectionStatus       $connection_status         Connection status service.
	 * @param OrderSyncReplayService $order_sync_replay_service Order sync replay service.
	 * @param ContactIdentityStore   $identity_store            Contact identity store.
	 */
	public function __construct( Logger $logger, Settings $settings, WPContactRepository $wp_contact_repository, ConnectionStatus $connection_status, OrderSyncReplayService $order_sync_replay_service, ContactIdentityStore $identity_store ) {
		$this->logger                    = $logger;
		$this->settings                  = $settings;
		$this->wp_contact_repository     = $wp_contact_repository;
		$this->connection_status         = $connection_status;
		$this->order_sync_replay_service = $order_sync_replay_service;
		$this->identity_store            = $identity_store;
	}

	/**
	 * Initialize the debug toolbar by registering hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		if ( ! self::is_available() ) {
			return;
		}

		add_action( 'wp_footer', array( $this, 'render_toolbar' ), 9999 );
		add_action( 'admin_footer', array( $this, 'render_toolbar' ), 9999 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'wp_ajax_leat_reset_settings', array( $this, 'handle_reset_settings' ) );
		add_action( 'wp_ajax_leat_retry_order_sync', array( $this, 'handle_retry_order_sync' ) );
	}

	/**
	 * Whether the current user gets the toolbar: administrators on a local or debug site.
	 *
	 * @return bool
	 */
	public static function is_available(): bool {
		return current_user_can( 'manage_options' ) && ( self::is_debug_mode() || Utils::is_local_site() );
	}

	/**
	 * Whether the settings reset actions are allowed: a local site with WP_DEBUG on.
	 *
	 * @return bool
	 */
	private static function allows_settings_reset(): bool {
		return Utils::is_local_site() && self::is_debug_mode();
	}

	/**
	 * Whether WP_DEBUG is on.
	 *
	 * @return bool
	 */
	private static function is_debug_mode(): bool {
		return defined( 'WP_DEBUG' ) && WP_DEBUG;
	}

	/**
	 * Enqueue toolbar assets.
	 *
	 * @return void
	 */
	public function enqueue_assets(): void {
		// Enqueue CSS.
		wp_enqueue_style(
			'leat-debug-toolbar',
			LEAT_PLUGIN_URL . 'assets/css/debug-toolbar.css',
			array(),
			filemtime( LEAT_PLUGIN_DIR . 'assets/css/debug-toolbar.css' ),
			'all'
		);

		// Enqueue JavaScript.
		wp_enqueue_script(
			'leat-debug-toolbar',
			LEAT_PLUGIN_URL . 'assets/js/debug-toolbar.js',
			array( 'jquery' ),
			filemtime( LEAT_PLUGIN_DIR . 'assets/js/debug-toolbar.js' ),
			true
		);

		// Localize script with nonce and the AJAX endpoint. The global `ajaxurl`
		// is only defined in wp-admin, but this toolbar also renders on the
		// front-end order pages (thank-you + My Account view-order), so the
		// retry/reset handlers must use an explicitly localized URL.
		wp_localize_script(
			'leat-debug-toolbar',
			'leatDebugToolbar',
			array(
				'nonce'   => wp_create_nonce( 'leat_debug_action' ),
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			)
		);

		// Add inline script for backward compatibility with existing code that uses leat_debug_nonce.
		wp_add_inline_script(
			'leat-debug-toolbar',
			'var leat_debug_nonce = "' . wp_create_nonce( 'leat_debug_action' ) . '";',
			'before'
		);
	}

	/**
	 * Render the debug toolbar.
	 *
	 * @return void
	 */
	public function render_toolbar(): void {
		// Get current order if on order page.
		$order = $this->get_current_order();

		// Get current user if on user edit page.
		$user = $this->get_current_user();

		// Check if we're on the Leat admin page.
		$on_admin_page = $this->is_leat_admin_page();

		// Only show on single order pages, user edit pages, or Leat admin page.
		if ( ! $order && ! $user && ! $on_admin_page ) {
			return;
		}

		// Determine if we should use inline positioning.
		$is_inline = ( $order || $user ) ? true : false;
		$classes   = array( 'leat-debug-toolbar', 'leat-debug-collapsed' );
		if ( $is_inline ) {
			$classes[] = 'leat-debug-inline';
			$classes[] = 'leat-debug-positioning';
		}

		$icon_url = LEAT_PLUGIN_URL . 'assets/images/icon-white.svg';

		?>
		<div id="leat-debug-toolbar" class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>">
			<button class="leat-debug-launcher" type="button" aria-label="Open Leat Debug Panel">
				<img src="<?php echo esc_url( $icon_url ); ?>" alt="Leat" class="leat-debug-launcher-icon" />
			</button>
			<div class="leat-debug-panel">
				<div class="leat-debug-header">
					<span class="leat-debug-title">
						<img src="<?php echo esc_url( $icon_url ); ?>" alt="Leat" class="leat-debug-title-icon" />
						Leat
					</span>
					<button class="leat-debug-close" type="button" aria-label="Close">
						<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
							<path d="M18 6L6 18M6 6l12 12"/>
						</svg>
					</button>
				</div>
				<div class="leat-debug-body">
					<?php if ( $order ) : ?>
						<?php $this->render_order_info( $order ); ?>
					<?php endif; ?>
					<?php if ( $user ) : ?>
						<?php $this->render_user_info( $user ); ?>
					<?php endif; ?>
					<?php if ( $on_admin_page ) : ?>
						<?php $this->render_admin_page_info(); ?>
					<?php endif; ?>
					<?php $this->render_environment_info(); ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Render order information.
	 *
	 * @param \WC_Order $order The order object.
	 * @return void
	 */
	private function render_order_info( $order ): void {
		$order_id     = $order->get_id();
		$contact_uuid = $order->get_meta( '_leat_contact_uuid' );
		$order_uuid   = $order->get_meta( '_leat_order_uuid' );

		// Gift card debugging.
		$original_total          = $order->get_meta( '_leat_original_order_total' );
		$gift_cards_applied_flag = $order->get_meta( '_leat_gift_cards_total_applied' );
		$gift_cards              = $order->get_meta( '_leat_gift_cards_processed' );
		if ( empty( $gift_cards ) ) {
			$gift_cards = $order->get_meta( '_leat_gift_cards_pending' );
		}

		$total_gift_card_amount = 0;
		if ( is_array( $gift_cards ) ) {
			foreach ( $gift_cards as $gift_card ) {
				if ( is_array( $gift_card ) ) {
					$total_gift_card_amount += ( $gift_card['amount'] ?? 0 );
				}
			}
		}
		$total_gift_card_amount = $total_gift_card_amount / 100;

		$current_total  = $order->get_total();
		$expected_total = $original_total ? ( $original_total - $total_gift_card_amount ) : $current_total;

		?>
		<div class="leat-debug-section">
			<h4 class="leat-debug-section-title">Order Information</h4>
			<table class="leat-debug-table">
				<tr>
					<th>WC Order ID:</th>
					<td><code><?php echo esc_html( $order_id ); ?></code></td>
				</tr>
				<tr>
					<th>Order Number:</th>
					<td><code><?php echo esc_html( $order->get_order_number() ); ?></code></td>
				</tr>
				<tr>
					<th>Status:</th>
					<td><span class="leat-debug-badge leat-debug-badge-<?php echo esc_attr( $order->get_status() ); ?>"><?php echo esc_html( $order->get_status() ); ?></span></td>
				</tr>
				<tr>
					<th>Total:</th>
					<td><strong><?php echo wp_kses_post( wc_price( $current_total ) ); ?></strong></td>
				</tr>
			</table>
		</div>

		<?php if ( $total_gift_card_amount > 0 ) : ?>
		<div class="leat-debug-section">
			<h4 class="leat-debug-section-title">Gift Card Calculation Debug</h4>
			<table class="leat-debug-table leat-debug-table-small">
				<tr>
					<th>Original Total:</th>
					<td><code><?php echo $original_total ? wp_kses_post( wc_price( $original_total ) ) : '<span class="leat-debug-danger">NOT SET</span>'; ?></code></td>
				</tr>
				<tr>
					<th>Gift Cards Applied:</th>
					<td><code><?php echo wp_kses_post( wc_price( $total_gift_card_amount ) ); ?></code></td>
				</tr>
				<tr>
					<th>Expected Total:</th>
					<td><code><?php echo wp_kses_post( wc_price( $expected_total ) ); ?></code></td>
				</tr>
				<tr>
					<th>Actual Total:</th>
					<td><strong><?php echo wp_kses_post( wc_price( $current_total ) ); ?></strong></td>
				</tr>
				<tr>
					<th>Difference:</th>
					<td>
						<?php
						$difference = $current_total - $expected_total;
						if ( abs( $difference ) < 0.01 ) {
							echo '<span class="leat-debug-badge leat-debug-badge-success">✓ Correct</span>';
						} else {
							echo '<span class="leat-debug-badge leat-debug-badge-error">✗ Incorrect (' . wp_kses_post( wc_price( $difference ) ) . ')</span>';
						}
						?>
					</td>
				</tr>
				<tr>
					<th>Total Applied Flag:</th>
					<td>
						<?php if ( $gift_cards_applied_flag ) : ?>
							<span class="leat-debug-badge leat-debug-badge-success">✓ Set (<?php echo esc_html( $gift_cards_applied_flag ); ?>)</span>
						<?php else : ?>
							<span class="leat-debug-badge leat-debug-badge-error">✗ Not Set</span>
						<?php endif; ?>
					</td>
				</tr>
			</table>
		</div>
		<?php endif; ?>

		<?php $this->render_leat_metadata( $order ); ?>
		<?php $this->render_prepaid_info( $order ); ?>
		<?php $this->render_points_info( $order ); ?>
		<?php $this->render_opt_in_info( $order ); ?>
		<?php $this->render_gift_cards_info( $order ); ?>
		<?php $this->render_all_metadata( $order ); ?>
		<?php
	}

	/**
	 * Render user information.
	 *
	 * @param \WP_User $user The user object.
	 * @return void
	 */
	private function render_user_info( $user ): void {
		$user_id      = $user->ID;
		$contact_uuid = $this->identity_store->get_cached_uuid( $user_id );

		?>
		<div class="leat-debug-section">
			<h4 class="leat-debug-section-title">User Information</h4>
			<table class="leat-debug-table">
				<tr>
					<th>User ID:</th>
					<td><code><?php echo esc_html( $user_id ); ?></code></td>
				</tr>
				<tr>
					<th>Username:</th>
					<td><code><?php echo esc_html( $user->user_login ); ?></code></td>
				</tr>
				<tr>
					<th>Email:</th>
					<td><code><?php echo esc_html( $user->user_email ); ?></code></td>
				</tr>
				<tr>
					<th>Display Name:</th>
					<td><?php echo esc_html( $user->display_name ); ?></td>
				</tr>
				<tr>
					<th>Role:</th>
					<td>
						<?php
						$roles = $user->roles;
						echo esc_html( ! empty( $roles ) ? implode( ', ', $roles ) : 'No role' );
						?>
					</td>
				</tr>
			</table>
		</div>

		<div class="leat-debug-section">
			<h4 class="leat-debug-section-title">Leat Integration</h4>
			<table class="leat-debug-table">
				<tr>
					<th>Contact Email:</th>
					<td>
						<?php if ( $user->user_email ) : ?>
							<code class="leat-debug-uuid"><?php echo esc_html( $user->user_email ); ?></code>
							<?php if ( $user->user_email ) : ?>
								<a href="<?php echo esc_url( 'https://business.leat.com/crm/contacts/all?keyword=' . rawurlencode( $user->user_email ) ); ?>"
									target="_blank"
									class="leat-debug-link"
									title="View in Leat CRM">
									↗
								</a>
							<?php endif; ?>
						<?php else : ?>
							<span class="leat-debug-empty">Not linked</span>
						<?php endif; ?>
					</td>
				</tr>
			</table>
		</div>

		<?php $this->render_user_orders( $user ); ?>
		<?php $this->render_reward_logs( $user ); ?>
		<?php
	}

	/**
	 * Render user's recent orders.
	 *
	 * @param \WP_User $user The user object.
	 * @return void
	 */
	private function render_user_orders( $user ): void {
		$customer_orders = wc_get_orders(
			array(
				'customer_id' => $user->ID,
				'limit'       => 5,
				'orderby'     => 'date',
				'order'       => 'DESC',
			)
		);

		if ( empty( $customer_orders ) ) {
			return;
		}

		?>
		<div class="leat-debug-section">
			<h4 class="leat-debug-section-title">Recent Orders (<?php echo count( $customer_orders ); ?>)</h4>
			<table class="leat-debug-table">
				<thead>
					<tr>
						<th>Order</th>
						<th>Date</th>
						<th>Status</th>
						<th>Total</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $customer_orders as $order ) : ?>
						<tr>
							<td>
								<a href="<?php echo esc_url( admin_url( 'post.php?post=' . $order->get_id() . '&action=edit' ) ); ?>"
									class="leat-debug-link"
									target="_blank">
									#<?php echo esc_html( $order->get_order_number() ); ?>
								</a>
							</td>
							<td class="leat-debug-cell-muted">
								<?php echo esc_html( $order->get_date_created()->date_i18n( 'M j, Y' ) ); ?>
							</td>
							<td>
								<span class="leat-debug-badge leat-debug-badge-<?php echo esc_attr( $order->get_status() ); ?>">
									<?php echo esc_html( $order->get_status() ); ?>
								</span>
							</td>
							<td><strong><?php echo wp_kses_post( wc_price( $order->get_total() ) ); ?></strong></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Render user's reward logs.
	 *
	 * @param \WP_User $user The user object.
	 * @return void
	 */
	private function render_reward_logs( $user ): void {
		$reward_logs = $this->wp_contact_repository->get_user_reward_logs( $user->ID );

		if ( empty( $reward_logs ) ) {
			return;
		}

		// Calculate total credits.
		$total_credits = array_sum( array_column( $reward_logs, 'credits' ) );

		?>
		<div class="leat-debug-section">
			<h4 class="leat-debug-section-title">Reward Logs (<?php echo count( $reward_logs ); ?>)</h4>

			<table class="leat-debug-table leat-debug-table-small">
				<tr>
					<th>Total Credits Earned:</th>
					<td><strong class="leat-debug-points">+<?php echo esc_html( number_format( $total_credits ) ); ?></strong></td>
				</tr>
			</table>

			<h5 class="leat-debug-subsection-title">Recent Activity</h5>
			<table class="leat-debug-table">
				<thead>
					<tr>
						<th>Date</th>
						<th>Earn Rule</th>
						<th>Credits</th>
					</tr>
				</thead>
				<tbody>
					<?php
					// Show most recent first, limit to 10.
					$recent_logs = array_slice( array_reverse( $reward_logs ), 0, 10 );
					foreach ( $recent_logs as $log ) :
						$earn_rule_id = $log['earn_rule_id'] ?? 0;
						$earn_rule    = $earn_rule_id ? get_post( $earn_rule_id ) : null;
						$timestamp    = $log['timestamp'] ?? '';
						?>
						<tr>
							<td class="leat-debug-cell-muted">
								<?php
								if ( $timestamp ) {
									$date = new \DateTime( $timestamp );
									echo esc_html( $date->format( 'M j, Y g:i A' ) );
								} else {
									echo esc_html( 'N/A' );
								}
								?>
							</td>
							<td>
								<?php if ( $earn_rule && 'publish' === $earn_rule->post_status ) : ?>
									<a href="<?php echo esc_url( admin_url( 'post.php?post=' . $earn_rule_id . '&action=edit' ) ); ?>"
										class="leat-debug-link"
										target="_blank">
										<?php echo esc_html( $earn_rule->post_title ); ?>
									</a>
								<?php elseif ( $earn_rule ) : ?>
									<?php echo esc_html( $earn_rule->post_title ); ?>
									<span class="leat-debug-muted-sm">(<?php echo esc_html( $earn_rule->post_status ); ?>)</span>
								<?php else : ?>
									<span class="leat-debug-empty">Rule #<?php echo esc_html( $earn_rule_id ); ?> (deleted)</span>
								<?php endif; ?>
							</td>
							<td><strong class="leat-debug-points">+<?php echo esc_html( number_format( $log['credits'] ?? 0 ) ); ?></strong></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>

			<?php if ( count( $reward_logs ) > 10 ) : ?>
				<p class="leat-debug-hint" style="margin-top: 8px;">Showing 10 most recent logs of <?php echo esc_html( count( $reward_logs ) ); ?> total.</p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render Leat metadata section.
	 *
	 * @param \WC_Order $order The order object.
	 * @return void
	 */
	private function render_leat_metadata( $order ): void {
		$contact_uuid = $order->get_meta( '_leat_contact_uuid' );
		$contact_id   = $order->get_meta( '_leat_contact_id' );
		$order_uuid   = $order->get_meta( '_leat_order_uuid' );

		?>
		<div class="leat-debug-section">
			<h4 class="leat-debug-section-title">Leat Integration</h4>
			<table class="leat-debug-table">
				<tr>
					<th>Contact Email:</th>
					<td>
						<?php if ( $order->get_billing_email() ) : ?>
							<code class="leat-debug-uuid"><?php echo esc_html( $order->get_billing_email() ); ?></code>
							<?php if ( $order->get_billing_email() ) : ?>
								<a href="<?php echo esc_url( 'https://business.leat.com/crm/contacts/all?keyword=' . rawurlencode( $order->get_billing_email() ) ); ?>"
									target="_blank"
									class="leat-debug-link"
									title="View in Leat CRM">
									↗
								</a>
							<?php endif; ?>
						<?php else : ?>
							<span class="leat-debug-empty">Not linked</span>
						<?php endif; ?>
					</td>
				</tr>
				<?php if ( $contact_id ) : ?>
				<tr>
					<th>Contact ID:</th>
					<td><code><?php echo esc_html( $contact_id ); ?></code></td>
				</tr>
				<?php endif; ?>
				<tr>
					<th>Order UUID:</th>
					<td>
						<?php if ( $order_uuid ) : ?>
							<code class="leat-debug-uuid"><?php echo esc_html( $order_uuid ); ?></code>
						<?php else : ?>
							<span class="leat-debug-empty">Not created</span>
						<?php endif; ?>
					</td>
				</tr>
			</table>
			<?php $this->render_order_sync_retry_action( $order ); ?>
		</div>
		<?php
	}

	/**
	 * Render the "Retry normal Leat sync" action for a single order.
	 *
	 * @param \WC_Order $order The order object.
	 * @return void
	 */
	private function render_order_sync_retry_action( $order ): void {
		$order_id     = $order->get_id();
		$is_connected = $this->connection_status->is_connected();

		?>
		<div class="leat-debug-actions">
			<button
				type="button"
				class="leat-debug-order-sync"
				data-order-id="<?php echo esc_attr( (string) $order_id ); ?>"
				<?php disabled( ! $is_connected ); ?>
			>
				<?php esc_html_e( 'Retry normal Leat sync', 'leat-crm' ); ?>
			</button>
			<?php if ( ! $is_connected ) : ?>
				<p class="leat-debug-hint">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=leat#/onboarding' ) ); ?>" class="leat-debug-link">
						<?php esc_html_e( 'Finish connecting Leat', 'leat-crm' ); ?>
					</a>
				</p>
			<?php endif; ?>
			<p class="leat-debug-order-sync-result" aria-live="polite"></p>
		</div>
		<?php
	}

	/**
	 * Render prepaid products information.
	 *
	 * @param \WC_Order $order The order object.
	 * @return void
	 */
	private function render_prepaid_info( $order ): void {
		$pending_items            = $order->get_meta( '_leat_prepaid_items_pending' );
		$transactions_created     = $order->get_meta( '_leat_prepaid_transactions_created' );
		$has_prepaid_transactions = false;

		// Check if there are any prepaid transaction UUIDs stored.
		$items = $order->get_items();
		foreach ( $items as $item ) {
			$item_meta = $item->get_meta_data();
			foreach ( $item_meta as $meta ) {
				$key = $meta->get_data()['key'] ?? '';
				// Match both indexed (_leat_prepaid_transaction_uuid_1) and non-indexed versions.
				if ( '_leat_prepaid_transaction_uuid' === $key || 0 === strpos( $key, '_leat_prepaid_transaction_uuid_' ) ) {
					$has_prepaid_transactions = true;
					break 2;
				}
			}
		}

		// Show section if there are pending items OR completed transactions.
		if ( empty( $pending_items ) && ! $has_prepaid_transactions ) {
			return;
		}

		// Collect all transaction items first.
		$transaction_items = array();
		foreach ( $items as $item ) {
			$item_id   = $item->get_id();
			$item_meta = $item->get_meta_data();

			foreach ( $item_meta as $meta ) {
				$key   = $meta->get_data()['key'] ?? '';
				$value = $meta->get_data()['value'] ?? '';

				// Only collect indexed transaction UUIDs (_leat_prepaid_transaction_uuid_1, _2, etc).
				// Skip the non-indexed version to avoid duplicates.
				if ( strpos( $key, '_leat_prepaid_transaction_uuid_' ) === 0 ) {
					if ( ! isset( $transaction_items[ $item_id ] ) ) {
						$transaction_items[ $item_id ] = array(
							'name'         => $item->get_name(),
							'quantity'     => $item->get_quantity(),
							'transactions' => array(),
						);
					}
					$transaction_items[ $item_id ]['transactions'][] = $value;
				}
			}
		}

		?>
		<div class="leat-debug-section">
			<h4 class="leat-debug-section-title">Prepaid Top-ups</h4>

			<?php if ( ! empty( $transaction_items ) ) : ?>
				<table class="leat-debug-table leat-debug-table-small">
					<tr>
						<th>Status:</th>
						<td><span class="leat-debug-badge leat-debug-badge-success">✓ Processed</span></td>
					</tr>
				</table>

				<h5 class="leat-debug-subsection-title">Transactions</h5>
				<table class="leat-debug-table">
					<thead>
						<tr>
							<th>Product</th>
							<th>Qty</th>
							<th>Transaction IDs</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $transaction_items as $item_id => $item_data ) : ?>
							<tr>
								<td><?php echo esc_html( $item_data['name'] ); ?></td>
								<td><?php echo esc_html( $item_data['quantity'] ); ?></td>
								<td>
									<?php foreach ( $item_data['transactions'] as $tx_uuid ) : ?>
										<code class="leat-debug-uuid" style="margin-bottom: 4px;"><?php echo esc_html( $tx_uuid ); ?></code>
									<?php endforeach; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

			<?php elseif ( ! empty( $pending_items ) && is_array( $pending_items ) ) : ?>
				<table class="leat-debug-table leat-debug-table-small">
					<tr>
						<th>Status:</th>
						<td><span class="leat-debug-badge leat-debug-badge-warning">⏳ Pending Processing</span></td>
					</tr>
				</table>

				<h5 class="leat-debug-subsection-title">Pending Items</h5>
				<table class="leat-debug-table">
					<thead>
						<tr>
							<th>Product</th>
							<th>Quantity</th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $pending_items as $item_data ) : ?>
							<?php
							// Handle both old format (with 'item' object) and new format (simple array).
							if ( ! is_array( $item_data ) ) {
								continue;
							}

							// Extract name and quantity, handling potential old format gracefully.
							$name     = isset( $item_data['name'] ) ? $item_data['name'] : 'N/A';
							$quantity = isset( $item_data['quantity'] ) ? $item_data['quantity'] : 0;
							?>
							<tr>
								<td><?php echo esc_html( $name ); ?></td>
								<td><?php echo esc_html( $quantity ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render points information.
	 *
	 * @param \WC_Order $order The order object.
	 * @return void
	 */
	private function render_points_info( $order ): void {
		$points_awarded = $order->get_meta( '_leat_points_awarded' );
		$new_balance    = $order->get_meta( '_leat_points_new_balance' );
		$transaction_id = $order->get_meta( '_leat_earn_rule_credit_transaction_uuid' );
		$no_points      = OrderProcessor::settled_without_points( $order );

		if ( ! $points_awarded && ! $new_balance && ! $transaction_id && null === $no_points ) {
			return;
		}

		?>
		<div class="leat-debug-section">
			<h4 class="leat-debug-section-title">Loyalty Points</h4>
			<table class="leat-debug-table">
				<?php if ( $points_awarded ) : ?>
				<tr>
					<th>Points Awarded:</th>
					<td><strong class="leat-debug-points">+<?php echo esc_html( $points_awarded ); ?></strong></td>
				</tr>
				<?php endif; ?>
				<?php if ( $new_balance ) : ?>
				<tr>
					<th>New Balance:</th>
					<td><code><?php echo esc_html( $new_balance ); ?></code></td>
				</tr>
				<?php endif; ?>
				<?php if ( null !== $no_points ) : ?>
				<tr>
					<th>Points Awarded:</th>
					<td>None: Leat processed the order and booked nothing (no points due, or already booked)</td>
				</tr>
					<?php if ( '' !== $no_points['reason'] ) : ?>
				<tr>
					<th>Leat's reason:</th>
					<td><?php echo esc_html( $no_points['reason'] ); ?></td>
				</tr>
					<?php endif; ?>
				<?php endif; ?>
				<?php if ( $transaction_id ) : ?>
				<tr>
					<th>Award evidence:</th>
					<td><code class="leat-debug-uuid"><?php echo esc_html( $transaction_id ); ?></code></td>
				</tr>
				<?php endif; ?>
			</table>
		</div>
		<?php
	}

	/**
	 * Render opt-in information.
	 *
	 * @param \WC_Order $order The order object.
	 * @return void
	 */
	private function render_opt_in_info( $order ): void {
		$opt_in_meta = $order->get_meta( '_leat_loyalty_opt_in' );

		if ( '' === $opt_in_meta ) {
			return;
		}

		?>
		<div class="leat-debug-section">
			<h4 class="leat-debug-section-title">Opt-In Status</h4>
			<table class="leat-debug-table">
				<tr>
					<th>Customer Opt-In:</th>
					<td>
						<?php if ( '1' === $opt_in_meta ) : ?>
							<span class="leat-debug-badge leat-debug-badge-success">✓ Opted In</span>
						<?php else : ?>
							<span class="leat-debug-badge leat-debug-badge-error">✗ Opted Out</span>
						<?php endif; ?>
					</td>
				</tr>
			</table>
		</div>
		<?php
	}

	/**
	 * Read an order meta value, falling back to WooCommerce's Blocks additional-field copy.
	 *
	 * Mirrors the repository's own fallback: an order can carry WooCommerce's value while
	 * the plugin's mirrored key was never written, and a toolbar that only knew our key
	 * would report "no recipient" on exactly the orders worth debugging.
	 *
	 * @param \WC_Order $order      The order.
	 * @param string    $own_key    The plugin's own meta key.
	 * @param string    $blocks_key The WooCommerce Blocks additional-field meta key.
	 * @return string The value, or an empty string when neither key holds one.
	 */
	private function meta_with_blocks_fallback( $order, $own_key, $blocks_key ): string {
		$value = $order->get_meta( $own_key );
		if ( empty( $value ) ) {
			$value = $order->get_meta( $blocks_key );
		}

		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Render gift cards information.
	 *
	 * @param \WC_Order $order The order object.
	 * @return void
	 */
	private function render_gift_cards_info( $order ): void {
		// Collect all gift card data from order items.
		$gift_cards = array();
		$items      = $order->get_items();

		foreach ( $items as $item_id => $item ) {
			$item_meta = $item->get_meta_data();

			// Check if this item has any gift card UUIDs.
			$item_gift_cards = array();
			foreach ( $item_meta as $meta ) {
				$key   = $meta->get_data()['key'] ?? '';
				$value = $meta->get_data()['value'] ?? '';

				// Match gift card UUID pattern (_leat_giftcard_uuid_1, _leat_giftcard_uuid_2, etc).
				if ( preg_match( '/^_leat_giftcard_uuid_(\d+)$/', $key, $matches ) ) {
					$index                                  = $matches[1];
					$item_gift_cards[ $index ]['uuid']      = $value;
					$item_gift_cards[ $index ]['item_id']   = $item_id;
					$item_gift_cards[ $index ]['item_name'] = $item->get_name();
				} elseif ( preg_match( '/^_leat_giftcard_hash_(\d+)$/', $key, $matches ) ) {
					$index                             = $matches[1];
					$item_gift_cards[ $index ]['hash'] = $value;
				} elseif ( preg_match( '/^_leat_giftcard_code_(\d+)$/', $key, $matches ) ) {
					$index                             = $matches[1];
					$item_gift_cards[ $index ]['code'] = $value;
				} elseif ( preg_match( '/^_leat_giftcard_transaction_uuid_(\d+)$/', $key, $matches ) ) {
					$index = $matches[1];
					$item_gift_cards[ $index ]['transaction_uuid'] = $value;
				} elseif ( preg_match( '/^_leat_giftcard_amount_(\d+)$/', $key, $matches ) ) {
					$index                               = $matches[1];
					$item_gift_cards[ $index ]['amount'] = $value;
				} elseif ( preg_match( '/^_leat_giftcard_promotional_mode_(\d+)$/', $key, $matches ) ) {
					$index = $matches[1];
					$item_gift_cards[ $index ]['promotional_mode'] = $value;
				} elseif ( preg_match( '/^_leat_giftcard_amount_paid_(\d+)$/', $key, $matches ) ) {
					$index                                    = $matches[1];
					$item_gift_cards[ $index ]['amount_paid'] = $value;
				} elseif ( preg_match( '/^_leat_giftcard_amount_issued_(\d+)$/', $key, $matches ) ) {
					$index                                      = $matches[1];
					$item_gift_cards[ $index ]['amount_issued'] = $value;
				} elseif ( preg_match( '/^_leat_giftcard_email_sent_(\d+)$/', $key, $matches ) ) {
					$index                                   = $matches[1];
					$item_gift_cards[ $index ]['email_sent'] = $value;
				} elseif ( preg_match( '/^_leat_giftcard_withdrawn_(\d+)$/', $key, $matches ) ) {
					$index                                  = $matches[1];
					$item_gift_cards[ $index ]['withdrawn'] = $value;
				} elseif ( preg_match( '/^_leat_giftcard_expires_at_(\d+)$/', $key, $matches ) ) {
					$index                                   = $matches[1];
					$item_gift_cards[ $index ]['expires_at'] = $value;
				}
			}

			if ( ! empty( $item_gift_cards ) ) {
				$gift_cards = array_merge( $gift_cards, $item_gift_cards );
			}
		}

		// Check if there's any gift card data to display.
		if ( empty( $gift_cards ) ) {
			return;
		}

		// Get recipient email and message from order meta. Falls back to WooCommerce's own
		// Blocks additional-field copy exactly as the repository does — otherwise the toolbar
		// reports "no recipient" on precisely the orders where the mirror failed, which is
		// when you are most likely to be looking at it.
		$recipient_email   = $this->meta_with_blocks_fallback( $order, WCOrders::GIFT_CARD_RECIPIENT_EMAIL, WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_EMAIL );
		$recipient_message = $this->meta_with_blocks_fallback( $order, WCOrders::GIFT_CARD_RECIPIENT_MESSAGE, WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_MESSAGE );
		$recipient_name    = $this->meta_with_blocks_fallback( $order, WCOrders::GIFT_CARD_RECIPIENT_NAME, WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_NAME );

		// Scheduled delivery (order-level): the buyer's chosen send datetime + tz.
		$send_date = $order->get_meta( WCOrders::GIFT_CARD_SEND_DATE );
		$send_tz   = $order->get_meta( WCOrders::GIFT_CARD_SEND_TZ );

		$has_recipient_meta = $recipient_email || $recipient_name || $recipient_message || $send_date;

		?>
		<div class="leat-debug-section">
			<h4 class="leat-debug-section-title">Gift Cards (<?php echo count( $gift_cards ); ?>)</h4>

			<?php if ( $has_recipient_meta ) : ?>
				<table class="leat-debug-table leat-debug-table-small">
					<?php if ( $recipient_email ) : ?>
						<tr>
							<th>Recipient Email:</th>
							<td>
								<code><?php echo esc_html( $recipient_email ); ?></code>
								<span class="leat-debug-badge leat-debug-badge-success" style="margin-left: 8px;">✓ Saved</span>
							</td>
						</tr>
					<?php endif; ?>
					<?php if ( $recipient_name ) : ?>
						<tr>
							<th>Recipient Name:</th>
							<td><code><?php echo esc_html( $recipient_name ); ?></code></td>
						</tr>
					<?php endif; ?>
					<?php if ( $recipient_message ) : ?>
						<tr>
							<th>Personal Message:</th>
							<td><em>"<?php echo esc_html( $recipient_message ); ?>"</em></td>
						</tr>
					<?php endif; ?>
					<tr>
						<th>Scheduled Delivery:</th>
						<td>
							<?php if ( $send_date ) : ?>
								<code><?php echo esc_html( $send_date ); ?></code>
								<?php if ( $send_tz ) : ?>
									<span class="leat-debug-muted">(<?php echo esc_html( $send_tz ); ?>)</span>
								<?php endif; ?>
							<?php else : ?>
								<span class="leat-debug-empty">Immediate / not scheduled</span>
							<?php endif; ?>
						</td>
					</tr>
				</table>

				<h5 class="leat-debug-subsection-title">Gift Cards Created</h5>
			<?php endif; ?>

			<table class="leat-debug-table">
				<thead>
					<tr>
						<th>Product</th>
						<th>Code</th>
						<th>Amount</th>
						<th>Status</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $gift_cards as $index => $card ) : ?>
						<tr>
							<td><?php echo esc_html( $card['item_name'] ?? 'N/A' ); ?></td>
							<td>
								<?php if ( ! empty( $card['code'] ) ) : ?>
									<code><?php echo esc_html( $card['code'] ); ?></code>
								<?php elseif ( ! empty( $card['hash'] ) ) : ?>
									<code><?php echo esc_html( $card['hash'] ); ?></code>
								<?php else : ?>
									<span class="leat-debug-empty">N/A</span>
								<?php endif; ?>
							</td>
							<td>
								<?php if ( ! empty( $card['amount'] ) ) : ?>
									<?php echo wp_kses_post( wc_price( $card['amount'] / 100 ) ); ?>
								<?php else : ?>
									<span class="leat-debug-empty">N/A</span>
								<?php endif; ?>
							</td>
							<td>
								<?php if ( ! empty( $card['withdrawn'] ) ) : ?>
									<span class="leat-debug-badge leat-debug-badge-error">↩ Withdrawn</span>
								<?php elseif ( ! empty( $card['email_sent'] ) ) : ?>
									<span class="leat-debug-badge leat-debug-badge-success">✓ Sent</span>
								<?php else : ?>
									<span class="leat-debug-badge leat-debug-badge-warning">⏳ Pending</span>
								<?php endif; ?>
							</td>
						</tr>
						<?php if ( ! empty( $card['uuid'] ) ) : ?>
							<tr>
								<td colspan="4" style="padding-top: 0; padding-bottom: 12px;">
									<small class="leat-debug-meta-note">
										Gift Card UUID: <code class="leat-debug-uuid"><?php echo esc_html( $card['uuid'] ); ?></code>
										<?php if ( ! empty( $card['transaction_uuid'] ) ) : ?>
											<br>Transaction UUID: <code class="leat-debug-uuid"><?php echo esc_html( $card['transaction_uuid'] ); ?></code>
										<?php endif; ?>
										<?php if ( ! empty( $card['expires_at'] ) ) : ?>
											<br>Expires: <code><?php echo esc_html( wp_date( 'Y-m-d H:i', (int) $card['expires_at'] ) ); ?></code>
										<?php endif; ?>
										<?php if ( ! empty( $card['promotional_mode'] ) && 'yes' === $card['promotional_mode'] ) : ?>
											<br><strong class="leat-debug-promo">⚡ Promotional Sale:</strong>
											Customer paid <?php echo wp_kses_post( wc_price( $card['amount_paid'] / 100 ) ); ?>,
											received <?php echo wp_kses_post( wc_price( $card['amount_issued'] / 100 ) ); ?>
											(+<?php echo wp_kses_post( wc_price( ( $card['amount_issued'] - $card['amount_paid'] ) / 100 ) ); ?> bonus)
										<?php endif; ?>
									</small>
								</td>
							</tr>
						<?php endif; ?>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	/**
	 * Render all Leat-related metadata.
	 *
	 * @param \WC_Order $order The order object.
	 * @return void
	 */
	private function render_all_metadata( $order ): void {
		$meta_data = $order->get_meta_data();
		$leat_meta = array();

		foreach ( $meta_data as $meta ) {
			$key   = $meta->get_data()['key'] ?? '';
			$value = $meta->get_data()['value'] ?? '';

			if ( strpos( $key, '_leat_' ) === 0 ) {
				$leat_meta[ $key ] = $value;
			}
		}

		if ( empty( $leat_meta ) ) {
			return;
		}

		?>
		<div class="leat-debug-section leat-debug-collapsible">
			<h4 class="leat-debug-section-title leat-debug-toggle-section">
				All Metadata (<?php echo count( $leat_meta ); ?>)
				<span class="leat-debug-toggle-icon">▼</span>
			</h4>
			<div class="leat-debug-section-content" style="display: none;">
				<?php foreach ( $leat_meta as $key => $value ) : ?>
					<?php $formatted_value = $this->format_meta_value( $value ); ?>
					<div class="leat-debug-meta-item">
						<div class="leat-debug-meta-key">
							<?php echo esc_html( str_replace( '_leat_', '', $key ) ); ?>
							<button class="leat-debug-copy" type="button" data-copy="<?php echo esc_attr( $formatted_value ); ?>" title="Copy to clipboard">
								<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
									<rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect>
									<path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
								</svg>
							</button>
						</div>
						<div class="leat-debug-meta-value">
							<pre class="leat-debug-pre"><?php echo esc_html( $formatted_value ); ?></pre>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render environment information.
	 *
	 * @return void
	 */
	private function render_environment_info(): void {
		?>
		<div class="leat-debug-section leat-debug-section-footer">
			<table class="leat-debug-table leat-debug-table-small">
				<tr>
					<th>Environment:</th>
					<td><span class="leat-debug-badge leat-debug-badge-local"><?php echo Utils::is_local_site() ? 'Local' : 'Not local'; ?></span></td>
				</tr>
				<tr>
					<th>WP_DEBUG:</th>
					<td><span class="leat-debug-badge <?php echo self::is_debug_mode() ? 'leat-debug-badge-success' : 'leat-debug-badge-local'; ?>"><?php echo self::is_debug_mode() ? 'Enabled' : 'Disabled'; ?></span></td>
				</tr>
				<tr>
					<th>Shop UUID:</th>
					<td><code><?php echo esc_html( get_option( 'leat_shop_uuid', 'Not configured' ) ); ?></code></td>
				</tr>
			</table>
		</div>
		<?php
	}

	/**
	 * Check if we're on the Leat admin page.
	 *
	 * @return bool
	 */
	private function is_leat_admin_page(): bool {
		if ( ! function_exists( 'get_current_screen' ) ) {
			return false;
		}

		$screen = get_current_screen();
		return $screen && 'toplevel_page_leat' === $screen->id;
	}

	/**
	 * Render admin page information.
	 *
	 * @return void
	 */
	private function render_admin_page_info(): void {
		?>
		<div class="leat-debug-section">
			<h4 class="leat-debug-section-title">Admin Page Info</h4>
			<table class="leat-debug-table">
				<tr>
					<th>Page:</th>
					<td><code>Leat Settings</code></td>
				</tr>
				<tr>
					<th>Current User:</th>
					<td>
						<?php
						$user = wp_get_current_user();
						echo esc_html( $user->display_name . ' (' . $user->user_email . ')' );
						?>
					</td>
				</tr>
				<tr>
					<th>API Key Set:</th>
					<td>
						<?php
						if ( $this->settings->has_api_key() ) :
							?>
							<span class="leat-debug-badge leat-debug-badge-success">✓ Configured</span>
						<?php else : ?>
							<span class="leat-debug-badge leat-debug-badge-error">✗ Not Set</span>
						<?php endif; ?>
					</td>
				</tr>
			</table>
		</div>

		<?php $this->render_settings_actions(); ?>
		<?php
	}

	/**
	 * Render settings reset actions.
	 *
	 * @return void
	 */
	private function render_settings_actions(): void {
		// Only show destructive actions on local sites with WP_DEBUG enabled.
		if ( ! self::allows_settings_reset() ) {
			return;
		}

		?>
		<div class="leat-debug-section">
			<h4 class="leat-debug-section-title">Settings Actions</h4>
			<div class="leat-debug-actions">
				<button type="button" class="leat-debug-action-button leat-debug-reset-all" data-action="reset-all">
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
						<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
						<path d="M3 3v5h5"/>
					</svg>
					Reset All Settings
				</button>
				<button type="button" class="leat-debug-action-button leat-debug-reset-except-key" data-action="reset-except-key">
					<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
						<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/>
						<path d="M3 3v5h5"/>
					</svg>
					Reset (Keep API Key & Shop UUID)
				</button>
			</div>
			<p class="leat-debug-hint">Use these actions to reset settings during development and testing.</p>
		</div>
		<?php
	}

	/**
	 * Get the current user if on a user edit page.
	 *
	 * @return \WP_User|null
	 */
	private function get_current_user(): ?\WP_User {
		if ( ! is_admin() ) {
			return null;
		}

		// Check if on profile.php (current user's own profile).
		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		if ( strpos( $request_uri, 'profile.php' ) !== false ) {
			$current_user = wp_get_current_user();
			if ( $current_user && $current_user->ID ) {
				return $current_user;
			}
		}

		// Check if on user-edit.php (editing another user).
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only debug display.
		if ( isset( $_GET['user_id'] ) && strpos( $request_uri, 'user-edit.php' ) !== false ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only debug display.
			if ( ! current_user_can( 'edit_user', absint( wp_unslash( $_GET['user_id'] ) ) ) ) {
				return null;
			}
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only debug display.
			$user = get_user_by( 'id', absint( wp_unslash( $_GET['user_id'] ) ) );
			if ( $user ) {
				return $user;
			}
		}

		return null;
	}

	/**
	 * Get the current order if on an order page.
	 *
	 * @return \WC_Order|null
	 */
	private function get_current_order(): ?\WC_Order {
		global $post;

		// Admin order page.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only debug display.
		if ( is_admin() && isset( $_GET['post'] ) && 'shop_order' === get_post_type( absint( wp_unslash( $_GET['post'] ) ) ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only debug display.
			return wc_get_order( absint( wp_unslash( $_GET['post'] ) ) );
		}

		// HPOS order page.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only debug display.
		if ( is_admin() && isset( $_GET['id'] ) && isset( $_GET['action'] ) && 'edit' === sanitize_text_field( wp_unslash( $_GET['action'] ) ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only debug display.
			$order = wc_get_order( absint( wp_unslash( $_GET['id'] ) ) );
			if ( $order ) {
				return $order;
			}
		}

		// Thank you page.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only debug display.
		if ( is_order_received_page() && isset( $_GET['key'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended,WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- wc_clean() sanitizes the input.
			$order_id = wc_get_order_id_by_order_key( wc_clean( wp_unslash( $_GET['key'] ) ) );
			if ( $order_id ) {
				return wc_get_order( $order_id );
			}
		}

		// View order page.
		if ( is_account_page() && is_wc_endpoint_url( 'view-order' ) ) {
			global $wp;
			if ( isset( $wp->query_vars['view-order'] ) ) {
				return wc_get_order( absint( $wp->query_vars['view-order'] ) );
			}
		}

		return null;
	}

	/**
	 * Format meta value for display.
	 *
	 * @param mixed $value The meta value.
	 * @return string
	 */
	private function format_meta_value( $value ): string {
		if ( is_array( $value ) || is_object( $value ) ) {
			return wp_json_encode( $value, JSON_PRETTY_PRINT );
		}

		return (string) $value;
	}

	/**
	 * Handle AJAX request to reset settings.
	 *
	 * @return void
	 */
	public function handle_reset_settings(): void {
		// Verify nonce.
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'leat_debug_action' ) ) {
			wp_send_json_error( 'Invalid nonce' );
			return;
		}

		// Check user capabilities.
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorized' );
			return;
		}

		// The buttons only render on a local site with WP_DEBUG on; refuse the request anywhere else too.
		if ( ! self::allows_settings_reset() ) {
			wp_send_json_error( 'Settings can only be reset on a local site with WP_DEBUG enabled' );
			return;
		}

		$reset_type = isset( $_POST['reset_type'] ) ? sanitize_text_field( wp_unslash( $_POST['reset_type'] ) ) : '';

		try {
			if ( 'reset-all' === $reset_type ) {
				$this->settings->reset_all_settings();
				$this->logger->info( 'All settings and custom posts reset to defaults by user ' . wp_get_current_user()->user_login );
				wp_send_json_success( 'All settings have been reset and custom posts deleted.' );
			} elseif ( 'reset-except-key' === $reset_type ) {
				$this->settings->reset_settings_except_key();
				$this->logger->info( 'Settings reset and custom posts deleted (kept API key and Shop UUID) by user ' . wp_get_current_user()->user_login );
				wp_send_json_success( 'Settings have been reset and custom posts deleted (API key and Shop UUID preserved).' );
			} else {
				wp_send_json_error( 'Invalid reset type' );
			}
		} catch ( \Exception $e ) {
			$this->logger->error( 'Failed to reset settings: ' . $e->getMessage() );
			wp_send_json_error( 'Failed to reset settings: ' . $e->getMessage() );
		}
	}

	/**
	 * Handle AJAX request to retry normal Leat order sync for a single order.
	 *
	 * @return void
	 */
	public function handle_retry_order_sync(): void {
		check_ajax_referer( 'leat_debug_action', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error(
				array( 'message' => __( 'You do not have permission to retry Leat sync.', 'leat-crm' ) )
			);
			return;
		}

		$order_id = isset( $_POST['order_id'] ) ? absint( $_POST['order_id'] ) : 0;

		if ( ! $order_id ) {
			wp_send_json_error(
				array( 'message' => __( 'Invalid order ID.', 'leat-crm' ) )
			);
			return;
		}

		if ( ! $this->connection_status->is_connected() ) {
			wp_send_json_error(
				array(
					'success'  => false,
					'status'   => 'disconnected',
					'message'  => __( 'Leat is not connected.', 'leat-crm' ),
					'order_id' => $order_id,
				)
			);
			return;
		}

		$result = $this->order_sync_replay_service->replay( $order_id );

		if ( $result['success'] ) {
			wp_send_json_success( $result );
		} else {
			wp_send_json_error( $result );
		}
	}
}
