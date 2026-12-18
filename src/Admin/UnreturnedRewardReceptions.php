<?php
/**
 * Admin list of reward redemptions whose credits were not returned.
 *
 * @package Leat\Admin
 */

namespace Leat\Admin;

use Leat\Application\Services\GiftcardRewardIssuer;
use Leat\Domain\Interfaces\LeatRewardRepositoryInterface;
use Leat\Infrastructure\Services\WooCommerceCouponManager;
use Leat\Logger;
use Leat\Rest\SpendRulesEndpoint;

/**
 * Shows staff the reward receptions whose credits could not be returned.
 *
 * When a reward's coupon cannot be created and Leat also refuses to reverse
 * the reward reception, {@see SpendRulesEndpoint} keeps the failure in the
 * customer's user meta. This lists those entries on the Leat Customers tab,
 * with a notice on Leat screens while any exist. Staff can retry the return
 * or mark an entry resolved; either removes it and keeps an audit row in
 * the customer's user meta. A store credit or gift card reward whose card has
 * history that matches no funding shows the card's code, so staff can check
 * it in Leat and, when it holds the value, record it as funded.
 *
 * @package Leat\Admin
 */
class UnreturnedRewardReceptions {

	/**
	 * User meta that keeps one row per resolved entry, for the audit trail.
	 */
	public const RESOLVED_META_KEY = '_leat_resolved_reward_receptions';

	/**
	 * Capability staff need to see and act on the entries.
	 */
	private const CAPABILITY = 'manage_woocommerce';

	/**
	 * The admin-post action and nonce prefix for retrying a return.
	 */
	public const RETRY_ACTION = 'leat_retry_reward_reception_return';

	/**
	 * The admin-post action and nonce prefix for marking an entry resolved.
	 */
	public const RESOLVE_ACTION = 'leat_resolve_reward_reception';

	/**
	 * The admin-post action and nonce prefix for recording that an unmatched gift card holds the reward's value.
	 */
	public const CARD_FUNDED_ACTION = 'leat_reward_giftcard_holds_value';

	/**
	 * Query arg that carries an action's result back to the Customers tab.
	 */
	public const RESULT_QUERY_ARG = 'leat_unreturned_result';

	/**
	 * The most entries the list shows.
	 */
	public const LIST_LIMIT = 100;

	/**
	 * DOM id for the notice wrapper, used to target the visibility override.
	 */
	private const NOTICE_WRAPPER_ID = 'leat-unreturned-rewards-notice';

	/**
	 * Screens the notice is shown on.
	 */
	private const NOTICE_SCREENS = array( 'toplevel_page_leat', 'leat_page_leat-logs' );

	/**
	 * Leat reward repository.
	 *
	 * @var LeatRewardRepositoryInterface
	 */
	private $reward_repository;

	/**
	 * WooCommerce coupon manager.
	 *
	 * @var WooCommerceCouponManager
	 */
	private $coupon_manager;

	/**
	 * Logger.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Issues and reconciles the gift cards of store credit and gift card rewards.
	 *
	 * @var GiftcardRewardIssuer
	 */
	private $giftcard_reward_issuer;

	/**
	 * Constructor.
	 *
	 * @param LeatRewardRepositoryInterface $reward_repository      Leat reward repository.
	 * @param WooCommerceCouponManager      $coupon_manager         WooCommerce coupon manager.
	 * @param Logger                        $logger                 Logger.
	 * @param GiftcardRewardIssuer          $giftcard_reward_issuer Reconciles reward gift cards.
	 */
	public function __construct(
		LeatRewardRepositoryInterface $reward_repository,
		WooCommerceCouponManager $coupon_manager,
		Logger $logger,
		GiftcardRewardIssuer $giftcard_reward_issuer
	) {
		$this->reward_repository      = $reward_repository;
		$this->coupon_manager         = $coupon_manager;
		$this->logger                 = $logger;
		$this->giftcard_reward_issuer = $giftcard_reward_issuer;
	}

	/**
	 * Bootstraps the hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'admin_notices', array( $this, 'render_notice' ) );
		// The Leat settings screen removes every admin_notices callback at
		// admin_head priority 1; add the notice back afterwards, as
		// ConnectionNotice does.
		add_action( 'admin_head', array( $this, 'reregister_notice' ), 2 );
		add_action( 'admin_post_' . self::RETRY_ACTION, array( $this, 'handle_retry' ) );
		add_action( 'admin_post_' . self::RESOLVE_ACTION, array( $this, 'handle_resolve' ) );
		add_action( 'admin_post_' . self::CARD_FUNDED_ACTION, array( $this, 'handle_card_funded' ) );
	}

	/**
	 * Re-adds the notice after the Leat settings screen's notice cleanup.
	 *
	 * @return void
	 */
	public function reregister_notice(): void {
		if ( false === has_action( 'admin_notices', array( $this, 'render_notice' ) ) ) {
			add_action( 'admin_notices', array( $this, 'render_notice' ) );
		}
	}

	/**
	 * Entries whose credits were not returned, newest first.
	 *
	 * @return array<int, array{id: int, user_id: int, data: array}>
	 */
	public function get_entries(): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the row id identifies one entry of a non-unique meta key; admin-only and rare.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT umeta_id, user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key = %s ORDER BY umeta_id DESC LIMIT %d",
				SpendRulesEndpoint::UNRETURNED_REWARD_RECEPTIONS_META_KEY,
				self::LIST_LIMIT
			)
		);

		$entries = array();

		foreach ( (array) $rows as $row ) {
			$data = maybe_unserialize( $row->meta_value );

			if ( ! is_array( $data ) ) {
				continue;
			}

			$entries[] = array(
				'id'      => (int) $row->umeta_id,
				'user_id' => (int) $row->user_id,
				'data'    => $data,
			);
		}

		return $entries;
	}

	/**
	 * Return an entry's credits through Leat and remove the entry.
	 *
	 * Leat answers a reception it already reversed with 80210, which the
	 * repository counts as reversed, so a retry can never refund twice. A
	 * coupon saved for the reception means the customer has the reward, so
	 * the credits are not returned.
	 *
	 * @param int $id The entry's user meta row id.
	 * @return string The result code shown on the Customers tab.
	 */
	public function retry_return( int $id ): string {
		$entry = $this->get_entry( $id );

		if ( null === $entry ) {
			return 'missing';
		}

		$uuid    = $entry['data']['reward_reception_uuid'] ?? null;
		$context = $this->audit_context( $entry );

		if ( ! is_string( $uuid ) || '' === $uuid ) {
			return 'no_reception';
		}

		// A store credit or gift card reward: returning the credits while its card holds the
		// value would give the customer both.
		try {
			$giftcard = $this->giftcard_reward_issuer->reconcile( $entry['user_id'], $uuid );
		} catch ( \Throwable $e ) {
			$giftcard = GiftcardRewardIssuer::RECONCILED_UNKNOWN;
		}

		if ( GiftcardRewardIssuer::RECONCILED_FUNDED === $giftcard ) {
			$this->logger->warning( 'Did not return reward reception credits: the reward\'s gift card holds its value.', $context );

			return 'giftcard_exists';
		}

		if ( GiftcardRewardIssuer::RECONCILED_UNMATCHED === $giftcard ) {
			$this->logger->error( 'Did not return reward reception credits: the reward\'s gift card has transactions that match no funding, so it may hold value.', $context );

			return 'giftcard_check_card';
		}

		// Only a reward without a gift card, or one whose card provably holds nothing, may be reversed.
		if ( GiftcardRewardIssuer::RECONCILED_NONE !== $giftcard && GiftcardRewardIssuer::RECONCILED_UNFUNDED !== $giftcard ) {
			$this->logger->error( 'Did not return reward reception credits: could not confirm whether the reward\'s gift card holds its value.', $context );

			return 'giftcard_unconfirmed';
		}

		try {
			$coupon_code = $this->coupon_manager->find_spend_rule_coupon_code_by_reward_reception( $uuid );
		} catch ( \Throwable $e ) {
			// Without knowing whether a coupon exists, returning the credits
			// could give the customer both.
			$this->logger->error( 'Could not check for a saved coupon before returning reward reception credits.', array_merge( $context, array( 'lookup_error' => $e->getMessage() ) ) );

			return 'failed';
		}

		if ( null !== $coupon_code ) {
			$this->logger->warning( 'Did not return reward reception credits: a coupon exists for this reception.', array_merge( $context, array( 'coupon_code' => $coupon_code ) ) );

			return 'coupon_exists';
		}

		if ( ! $this->reward_repository->reverse_reward_reception( $uuid ) ) {
			$this->logger->error( 'Retrying the reward reception reversal from the admin failed; the credits are still not returned.', $context );

			return 'failed';
		}

		$this->remove_entry( $entry, 'returned' );

		return 'returned';
	}

	/**
	 * Remove an entry without returning its credits.
	 *
	 * For staff who handled the credits in Leat themselves.
	 *
	 * @param int $id The entry's user meta row id.
	 * @return string The result code shown on the Customers tab.
	 */
	public function resolve( int $id ): string {
		$entry = $this->get_entry( $id );

		if ( null === $entry ) {
			return 'missing';
		}

		$this->remove_entry( $entry, 'marked_resolved' );

		return 'resolved';
	}

	/**
	 * Record that an entry's unmatched gift card holds the reward's value, and remove the entry.
	 *
	 * For staff who checked the card in Leat. Calls nothing in Leat: the card is recorded
	 * funded, so the credits stay spent and the customer's dashboard lists the card.
	 *
	 * @param int $id The entry's user meta row id.
	 * @return string The result code shown on the Customers tab.
	 */
	public function mark_card_funded( int $id ): string {
		$entry = $this->get_entry( $id );

		if ( null === $entry ) {
			return 'missing';
		}

		$uuid    = $entry['data']['reward_reception_uuid'] ?? null;
		$context = $this->audit_context( $entry );

		if ( ! is_string( $uuid ) || '' === $uuid || null === $this->giftcard_reward_issuer->find_unmatched( $entry['user_id'], $uuid ) ) {
			return 'giftcard_not_unmatched';
		}

		if ( ! $this->giftcard_reward_issuer->confirm_funded_by_staff( $entry['user_id'], $uuid, get_current_user_id() ) ) {
			$this->logger->error( 'Could not record the reward\'s gift card as funded.', $context );

			return 'giftcard_not_saved';
		}

		$this->remove_entry( $entry, 'marked_funded' );

		return 'marked_funded';
	}

	/**
	 * Handles the "Card holds value" form.
	 *
	 * @return void
	 */
	public function handle_card_funded(): void {
		$id = $this->authorize_request( self::CARD_FUNDED_ACTION );
		$this->redirect_with_result( $this->mark_card_funded( $id ) );
	}

	/**
	 * Handles the "Retry return" form.
	 *
	 * @return void
	 */
	public function handle_retry(): void {
		$id = $this->authorize_request( self::RETRY_ACTION );
		$this->redirect_with_result( $this->retry_return( $id ) );
	}

	/**
	 * Handles the "Mark resolved" form.
	 *
	 * @return void
	 */
	public function handle_resolve(): void {
		$id = $this->authorize_request( self::RESOLVE_ACTION );
		$this->redirect_with_result( $this->resolve( $id ) );
	}

	/**
	 * Renders the notice on Leat screens while entries exist.
	 *
	 * @return void
	 */
	public function render_notice(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( ! $screen || ! in_array( $screen->id, self::NOTICE_SCREENS, true ) ) {
			return;
		}

		$count = count( $this->get_entries() );

		if ( 0 === $count ) {
			return;
		}

		printf(
			'<style>#%1$s{display:block!important}</style><div id="%1$s" class="notice notice-warning"><p>%2$s <a href="%3$s">%4$s</a></p></div>',
			esc_attr( self::NOTICE_WRAPPER_ID ),
			esc_html(
				sprintf(
					/* translators: %d: number of reward redemptions whose points were not returned. */
					_n(
						'%d reward redemption failed and its points were not returned to the customer.',
						'%d reward redemptions failed and their points were not returned to the customers.',
						$count,
						'leat-crm'
					),
					$count
				)
			),
			esc_url( admin_url( 'admin.php?page=leat#/customers' ) ),
			esc_html__( 'Review them', 'leat-crm' )
		);
	}

	/**
	 * Renders the list card on the Customers tab.
	 *
	 * Renders nothing when there are no entries and no result to report.
	 *
	 * @return void
	 */
	public function render_list(): void {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}

		$entries = $this->get_entries();
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display-only result code from our own redirect.
		$result  = isset( $_GET[ self::RESULT_QUERY_ARG ] ) ? sanitize_key( wp_unslash( $_GET[ self::RESULT_QUERY_ARG ] ) ) : '';
		$message = $this->result_message( $result );

		if ( array() === $entries && null === $message ) {
			return;
		}

		$datetime_format = get_option( 'date_format' ) . ' ' . get_option( 'time_format' );
		?>
		<div class="ls__card" id="leat-unreturned-reward-receptions" style="margin-bottom:16px">
			<div class="ls__card-hdr">
				<div class="ls__card-hdr-text">
					<h2 class="ls__card-title"><?php esc_html_e( 'Points not returned', 'leat-crm' ); ?></h2>
					<p class="ls__card-desc"><?php esc_html_e( 'These customers spent points on a reward whose coupon could not be created, and Leat did not return the points automatically. Retry the return, or mark an entry resolved once you have handled it in Leat.', 'leat-crm' ); ?></p>
				</div>
			</div>

			<?php if ( null !== $message ) : ?>
				<div class="ls__alert <?php echo esc_attr( $message['class'] ); ?>"><?php echo esc_html( $message['text'] ); ?></div>
			<?php endif; ?>

			<?php if ( array() !== $entries ) : ?>
			<table class="ls__table">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Customer', 'leat-crm' ); ?></th>
						<th><?php esc_html_e( 'Points', 'leat-crm' ); ?></th>
						<th><?php esc_html_e( 'Reward', 'leat-crm' ); ?></th>
						<th><?php esc_html_e( 'Date', 'leat-crm' ); ?></th>
						<th><?php esc_html_e( 'Error', 'leat-crm' ); ?></th>
						<th><span class="screen-reader-text"><?php esc_html_e( 'Actions', 'leat-crm' ); ?></span></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $entries as $entry ) : ?>
						<?php
						$data        = $entry['data'];
						$user        = get_userdata( $entry['user_id'] );
						$rule_id     = isset( $data['spend_rule_id'] ) ? (int) $data['spend_rule_id'] : 0;
						$rule_title  = $rule_id > 0 ? get_the_title( $rule_id ) : '';
						$recorded_at = isset( $data['recorded_at'] ) ? strtotime( (string) $data['recorded_at'] ) : false;
						$card        = $this->unmatched_card( $entry );
						?>
						<tr>
							<td>
								<?php if ( $user ) : ?>
									<a href="<?php echo esc_url( get_edit_user_link( $user->ID ) ); ?>"><?php echo esc_html( $user->display_name ); ?></a><br>
									<span class="ls__field-desc"><?php echo esc_html( $user->user_email ); ?></span>
								<?php else : ?>
									<?php
									/* translators: %d: WordPress user ID of a customer account that no longer exists. */
									echo esc_html( sprintf( __( 'Deleted user #%d', 'leat-crm' ), $entry['user_id'] ) );
									?>
								<?php endif; ?>
							</td>
							<?php // A reward reception books the spent credits as a negative amount. ?>
							<td><?php echo esc_html( isset( $data['credits'] ) && is_numeric( $data['credits'] ) ? number_format_i18n( abs( (float) $data['credits'] ) ) : '—' ); ?></td>
							<td><?php echo esc_html( '' !== $rule_title ? $rule_title : ( $rule_id > 0 ? '#' . $rule_id : '—' ) ); ?></td>
							<td><?php echo esc_html( false !== $recorded_at ? wp_date( $datetime_format, $recorded_at ) : '—' ); ?></td>
							<td><?php echo esc_html( isset( $data['error'] ) && is_scalar( $data['error'] ) ? (string) $data['error'] : '—' ); ?></td>
							<td>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline">
									<input type="hidden" name="action" value="<?php echo esc_attr( self::RETRY_ACTION ); ?>" />
									<input type="hidden" name="entry_id" value="<?php echo esc_attr( (string) $entry['id'] ); ?>" />
									<?php wp_nonce_field( self::RETRY_ACTION . '_' . $entry['id'] ); ?>
									<button type="submit" class="ls__btn ls__btn--sm ls__btn--outline"><?php esc_html_e( 'Retry return', 'leat-crm' ); ?></button>
								</form>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline" onsubmit="return window.confirm('<?php echo esc_js( __( 'Mark this entry resolved without returning the points? Only do this when you have returned them in Leat yourself.', 'leat-crm' ) ); ?>');">
									<input type="hidden" name="action" value="<?php echo esc_attr( self::RESOLVE_ACTION ); ?>" />
									<input type="hidden" name="entry_id" value="<?php echo esc_attr( (string) $entry['id'] ); ?>" />
									<?php wp_nonce_field( self::RESOLVE_ACTION . '_' . $entry['id'] ); ?>
									<button type="submit" class="ls__btn ls__btn--sm ls__btn--ghost ls__btn--danger"><?php esc_html_e( 'Mark resolved', 'leat-crm' ); ?></button>
								</form>
								<?php if ( null !== $card ) : ?>
									<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="display:inline" onsubmit="return window.confirm('<?php echo esc_js( __( 'The customer keeps the card and the points stay spent. Continue?', 'leat-crm' ) ); ?>');">
										<input type="hidden" name="action" value="<?php echo esc_attr( self::CARD_FUNDED_ACTION ); ?>" />
										<input type="hidden" name="entry_id" value="<?php echo esc_attr( (string) $entry['id'] ); ?>" />
										<?php wp_nonce_field( self::CARD_FUNDED_ACTION . '_' . $entry['id'] ); ?>
										<button type="submit" class="ls__btn ls__btn--sm ls__btn--outline"><?php esc_html_e( 'Card holds value', 'leat-crm' ); ?></button>
									</form>
								<?php endif; ?>
							</td>
						</tr>
						<?php if ( null !== $card ) : ?>
							<tr class="leat-unmatched-card">
								<td colspan="6">
									<p><?php esc_html_e( 'Check this card in Leat. If it holds the reward\'s value, send the code to the customer and mark it as funded; if it is empty, return the points.', 'leat-crm' ); ?></p>
									<p>
										<?php esc_html_e( 'Gift card code:', 'leat-crm' ); ?>
										<code class="leat-unmatched-card__code" data-masked="<?php echo esc_attr( $card['masked'] ); ?>" data-code="<?php echo esc_attr( $card['code'] ); ?>"><?php echo esc_html( $card['masked'] ); ?></code>
										<button type="button" class="ls__btn ls__btn--sm ls__btn--ghost" data-show="<?php esc_attr_e( 'Show code', 'leat-crm' ); ?>" data-hide="<?php esc_attr_e( 'Hide code', 'leat-crm' ); ?>" onclick="var c=this.parentNode.querySelector('code'),s=c.textContent===c.dataset.code;c.textContent=s?c.dataset.masked:c.dataset.code;this.textContent=s?this.dataset.show:this.dataset.hide;"><?php esc_html_e( 'Show code', 'leat-crm' ); ?></button>
										<button type="button" class="ls__btn ls__btn--sm ls__btn--ghost" onclick="if(navigator.clipboard){navigator.clipboard.writeText(this.parentNode.querySelector('code').dataset.code);}"><?php esc_html_e( 'Copy code', 'leat-crm' ); ?></button>
									</p>
								</td>
							</tr>
						<?php endif; ?>
					<?php endforeach; ?>
				</tbody>
			</table>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * The unmatched gift card of an entry, for staff to check in Leat.
	 *
	 * Read from the card's record, which the last retry classified; rendering calls nothing in Leat.
	 *
	 * @param array{id: int, user_id: int, data: array} $entry The entry.
	 * @return array{code: string, masked: string}|null Null when the entry has no unmatched card.
	 */
	private function unmatched_card( array $entry ): ?array {
		$uuid = $entry['data']['reward_reception_uuid'] ?? null;

		if ( ! is_string( $uuid ) || '' === $uuid ) {
			return null;
		}

		try {
			$record = $this->giftcard_reward_issuer->find_unmatched( $entry['user_id'], $uuid );
		} catch ( \Throwable $e ) {
			return null;
		}

		if ( null === $record ) {
			return null;
		}

		$code = (string) $record['card_hash'];

		return array(
			'code'   => $code,
			'masked' => self::mask_code( $code ),
		);
	}

	/**
	 * A card code with all but its last 4 characters hidden.
	 *
	 * @param string $code The card code.
	 * @return string
	 */
	public static function mask_code( string $code ): string {
		$length = strlen( $code );

		if ( $length <= 4 ) {
			return str_repeat( '•', 4 );
		}

		return str_repeat( '•', $length - 4 ) . substr( $code, -4 );
	}

	/**
	 * Checks the capability and nonce, then returns the entry id.
	 *
	 * @param string $action The admin-post action, also the nonce prefix.
	 * @return int The entry's user meta row id.
	 */
	private function authorize_request( string $action ): int {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to manage unreturned points.', 'leat-crm' ), '', array( 'response' => 403 ) );
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- the nonce action carries this id and is verified on the next line.
		$id = isset( $_POST['entry_id'] ) ? absint( wp_unslash( $_POST['entry_id'] ) ) : 0;

		check_admin_referer( $action . '_' . $id );

		return $id;
	}

	/**
	 * Sends staff back to the Customers tab with the result.
	 *
	 * @param string $result The result code.
	 * @return void
	 */
	private function redirect_with_result( string $result ): void {
		wp_safe_redirect( add_query_arg( self::RESULT_QUERY_ARG, $result, admin_url( 'admin.php?page=leat' ) ) . '#/customers' );
		exit;
	}

	/**
	 * Loads one entry by its user meta row id.
	 *
	 * @param int $id The user meta row id.
	 * @return array{id: int, user_id: int, data: array}|null Null when the row is gone or is not an entry.
	 */
	private function get_entry( int $id ): ?array {
		if ( $id <= 0 ) {
			return null;
		}

		$meta = get_metadata_by_mid( 'user', $id );

		if ( ! is_object( $meta )
			|| SpendRulesEndpoint::UNRETURNED_REWARD_RECEPTIONS_META_KEY !== $meta->meta_key
			|| ! is_array( $meta->meta_value )
		) {
			return null;
		}

		return array(
			'id'      => $id,
			'user_id' => (int) $meta->user_id,
			'data'    => $meta->meta_value,
		);
	}

	/**
	 * Removes an entry and records who resolved it and how.
	 *
	 * @param array{id: int, user_id: int, data: array} $entry      The entry.
	 * @param string                                    $resolution "returned", "marked_resolved" or "marked_funded".
	 * @return void
	 */
	private function remove_entry( array $entry, string $resolution ): void {
		$context = array_merge(
			$this->audit_context( $entry ),
			array(
				'resolution'  => $resolution,
				'resolved_by' => get_current_user_id(),
				'resolved_at' => gmdate( 'c' ),
			)
		);

		if ( ! delete_metadata_by_mid( 'user', $entry['id'] ) ) {
			$this->logger->error( 'Could not remove the unreturned reward reception entry.', $context );
		}

		if ( ! add_user_meta( $entry['user_id'], self::RESOLVED_META_KEY, array_merge( $entry['data'], $context ) ) ) {
			$this->logger->error( 'Could not record the resolved reward reception on the customer.', $context );
		}

		switch ( $resolution ) {
			case 'returned':
				$message = 'Returned the credits of an unreturned reward reception from the admin.';
				break;
			case 'marked_funded':
				$message = 'Recorded from the admin that the reward\'s gift card holds its value; its credits stay spent.';
				break;
			default:
				$message = 'Marked an unreturned reward reception resolved from the admin without returning its credits.';
		}

		$this->logger->info( $message, $context );
	}

	/**
	 * The entry details logged with every action.
	 *
	 * @param array{id: int, user_id: int, data: array} $entry The entry.
	 * @return array
	 */
	private function audit_context( array $entry ): array {
		return array(
			'entry_id'              => $entry['id'],
			'user_id'               => $entry['user_id'],
			'reward_reception_uuid' => $entry['data']['reward_reception_uuid'] ?? null,
			'credits'               => $entry['data']['credits'] ?? null,
			'spend_rule_id'         => $entry['data']['spend_rule_id'] ?? null,
		);
	}

	/**
	 * The message for an action's result.
	 *
	 * A switch keeps every `__()` call a literal string.
	 *
	 * @param string $result The result code.
	 * @return array{class: string, text: string}|null Null for no or an unknown result.
	 */
	private function result_message( string $result ): ?array {
		switch ( $result ) {
			case 'returned':
				return array(
					'class' => 'ls__alert--info',
					'text'  => __( 'The points were returned to the customer in Leat.', 'leat-crm' ),
				);

			case 'resolved':
				return array(
					'class' => 'ls__alert--info',
					'text'  => __( 'The entry was marked resolved. No points were returned.', 'leat-crm' ),
				);

			case 'failed':
				return array(
					'class' => 'ls__alert--error',
					'text'  => __( 'Leat did not return the points. Check the Leat logs, then try again or return them in Leat yourself.', 'leat-crm' ),
				);

			case 'coupon_exists':
				return array(
					'class' => 'ls__alert--warning',
					'text'  => __( 'A coupon exists for this reward, so the points were not returned. Mark the entry resolved once you have confirmed the customer has the coupon.', 'leat-crm' ),
				);

			case 'giftcard_exists':
				return array(
					'class' => 'ls__alert--warning',
					'text'  => __( 'The gift card for this reward holds its value, so the points were not returned. Mark the entry resolved: the customer can see the card in their account.', 'leat-crm' ),
				);

			case 'giftcard_unconfirmed':
				return array(
					'class' => 'ls__alert--error',
					'text'  => __( 'Leat could not confirm whether the gift card for this reward holds its value, so the points were not returned. Try again in 15 minutes, or check the card in Leat yourself.', 'leat-crm' ),
				);

			case 'giftcard_check_card':
				return array(
					'class' => 'ls__alert--error',
					'text'  => __( 'The gift card for this reward has transactions in Leat that could not be matched to its funding, so it may hold value and the points were not returned. Check the card in Leat: if it holds nothing, return the points there yourself, then mark this entry resolved.', 'leat-crm' ),
				);

			case 'marked_funded':
				return array(
					'class' => 'ls__alert--info',
					'text'  => __( 'The gift card was recorded as funded. The customer can see it in their account, and the points stay spent.', 'leat-crm' ),
				);

			case 'giftcard_not_unmatched':
				return array(
					'class' => 'ls__alert--error',
					'text'  => __( 'This reward has no gift card waiting to be checked, so nothing was changed. Retry the return to check the card again.', 'leat-crm' ),
				);

			case 'giftcard_not_saved':
				return array(
					'class' => 'ls__alert--error',
					'text'  => __( 'The gift card could not be recorded as funded. Try again.', 'leat-crm' ),
				);

			case 'no_reception':
				return array(
					'class' => 'ls__alert--error',
					'text'  => __( 'This entry has no Leat reward reception to reverse. Return the points in Leat yourself, then mark it resolved.', 'leat-crm' ),
				);

			case 'missing':
				return array(
					'class' => 'ls__alert--info',
					'text'  => __( 'This entry was already handled.', 'leat-crm' ),
				);

			default:
				return null;
		}
	}
}
