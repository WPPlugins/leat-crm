<?php
/**
 * Filters the WooCommerce order list by scheduled gift card delivery.
 *
 * @package Leat\Admin
 */

namespace Leat\Admin;

use Leat\Infrastructure\Constants\WCOrders;

/**
 * Class GiftcardOrderFilter
 *
 * Supports both the legacy posts-backed order screen and the HPOS order list.
 *
 * @package Leat\Admin
 */
class GiftcardOrderFilter {

	/**
	 * Order-list query parameter.
	 */
	public const QUERY_VAR = 'leat_giftcard_delivery';

	/**
	 * Query parameter value for scheduled gift cards.
	 */
	public const FILTER_SCHEDULED = 'scheduled';

	/**
	 * Date shape accepted by ScheduledGiftcardCalculator::parse().
	 *
	 * The month, day, hour, and minute ranges exclude empty and obviously
	 * malformed checkout metadata before it reaches the order list.
	 */
	private const SEND_DATE_PATTERN = '^[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[12][0-9]|3[01])[ T]([01][0-9]|2[0-3]):[0-5][0-9]$';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'restrict_manage_posts', array( $this, 'render_legacy_filter' ), 10, 2 );
		add_action( 'woocommerce_order_list_table_restrict_manage_orders', array( $this, 'render_hpos_filter' ), 10, 2 );
		add_action( 'pre_get_posts', array( $this, 'filter_legacy_query' ) );
		add_filter( 'woocommerce_order_list_table_prepare_items_query_args', array( $this, 'filter_hpos_query_args' ) );
	}

	/**
	 * Render the filter on the legacy orders list.
	 *
	 * @param string $post_type Current post type.
	 * @param string $which     Filter position, top or bottom.
	 * @return void
	 */
	public function render_legacy_filter( $post_type, $which = 'top' ): void {
		if ( 'shop_order' !== $post_type || 'top' !== $which ) {
			return;
		}

		$this->render_filter();
	}

	/**
	 * Render the filter on the HPOS orders list.
	 *
	 * @param string $order_type Current order type.
	 * @param string $which      Filter position, top or bottom.
	 * @return void
	 */
	public function render_hpos_filter( $order_type, $which = 'top' ): void {
		if ( 'shop_order' !== $order_type || 'top' !== $which ) {
			return;
		}

		$this->render_filter();
	}

	/**
	 * Apply the filter to the legacy posts-backed order query.
	 *
	 * @param mixed $query WP_Query instance.
	 * @return void
	 */
	public function filter_legacy_query( $query ): void {
		if (
			self::FILTER_SCHEDULED !== $this->get_current_filter()
			|| ! is_admin()
			|| ! is_object( $query )
			|| ! $query->is_main_query()
			|| 'shop_order' !== $query->get( 'post_type' )
		) {
			return;
		}

		$query->set( 'meta_query', $this->add_schedule_meta_query( $query->get( 'meta_query' ) ) );
	}

	/**
	 * Apply the filter to the HPOS order query.
	 *
	 * @param array<string,mixed> $query_args Arguments passed to wc_get_orders().
	 * @return array<string,mixed>
	 */
	public function filter_hpos_query_args( array $query_args ): array {
		if (
			self::FILTER_SCHEDULED !== $this->get_current_filter()
			|| 'shop_order' !== ( $query_args['type'] ?? 'shop_order' )
		) {
			return $query_args;
		}

		// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Filtering custom order metadata is the HPOS-supported query API.
		$query_args['meta_query'] = $this->add_schedule_meta_query( $query_args['meta_query'] ?? array() );

		return $query_args;
	}

	/**
	 * Render the shared delivery filter dropdown.
	 *
	 * @return void
	 */
	private function render_filter(): void {
		$current = $this->get_current_filter();
		?>
		<label class="screen-reader-text" for="leat-filter-by-giftcard-delivery">
			<?php esc_html_e( 'Filter by gift card delivery', 'leat-crm' ); ?>
		</label>
		<select name="<?php echo esc_attr( self::QUERY_VAR ); ?>" id="leat-filter-by-giftcard-delivery">
			<option value=""><?php esc_html_e( 'All delivery schedules', 'leat-crm' ); ?></option>
			<option value="<?php echo esc_attr( self::FILTER_SCHEDULED ); ?>" <?php echo selected( $current, self::FILTER_SCHEDULED, false ); ?>>
				<?php esc_html_e( 'Scheduled gift cards', 'leat-crm' ); ?>
			</option>
		</select>
		<?php
	}

	/**
	 * Get the sanitized order-list filter value.
	 *
	 * @return string
	 */
	private function get_current_filter(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only order-list filter.
		return isset( $_GET[ self::QUERY_VAR ] ) ? sanitize_key( wp_unslash( $_GET[ self::QUERY_VAR ] ) ) : '';
	}

	/**
	 * Add the scheduled-delivery predicate without changing existing relations.
	 *
	 * The plugin's canonical metadata is authoritative. The WooCommerce Blocks
	 * copy is included because older orders can legitimately contain only that
	 * field when the checkout mirror did not run.
	 *
	 * @param mixed $meta_query Existing metadata query.
	 * @return array<string|int,mixed>
	 */
	private function add_schedule_meta_query( $meta_query ): array {
		$existing  = is_array( $meta_query ) ? $meta_query : array();
		$scheduled = array(
			'relation' => 'OR',
			array(
				'key'     => WCOrders::GIFT_CARD_SEND_DATE,
				'value'   => self::SEND_DATE_PATTERN,
				'compare' => 'REGEXP',
			),
			array(
				'key'     => WCOrders::BLOCKS_GIFT_CARD_SEND_DATE,
				'value'   => self::SEND_DATE_PATTERN,
				'compare' => 'REGEXP',
			),
			// Lines personalized on the product page, scheduled per line.
			array(
				'key'     => WCOrders::GIFT_CARD_LINE_SEND_DATE,
				'value'   => self::SEND_DATE_PATTERN,
				'compare' => 'REGEXP',
			),
		);

		if ( empty( $existing ) ) {
			return array( $scheduled );
		}

		return array(
			'relation' => 'AND',
			$existing,
			$scheduled,
		);
	}
}
