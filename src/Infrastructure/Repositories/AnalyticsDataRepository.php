<?php
/**
 * Read model for loyalty analytics.
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Domain\Interfaces\AnalyticsDataRepositoryInterface;
use Leat\Infrastructure\Constants\WCCoupons;
use Leat\Infrastructure\Constants\WPSpendRuleMetaKeys;
use Leat\Infrastructure\Services\ContactIdentityStore;

/**
 * Reads orders, refunds, reward logs and reward coupons in batches, straight from the tables.
 *
 * Analytics read every order of a period, which `wc_get_orders()` would load as full objects one at
 * a time. These queries read only the columns the formulas need, a batch of rows per query and no
 * query per order, from the tables WooCommerce is using: the HPOS order tables when High-Performance
 * Order Storage is on, posts and post meta when it is off. Coupons and reward logs live in the same
 * tables under both.
 *
 * The SQL sticks to plain SELECT, JOIN, IN and GROUP BY, with no date functions, so it runs on MySQL,
 * MariaDB and WordPress Playground's SQLite alike. Dates are compared as UTC strings.
 */
class AnalyticsDataRepository implements AnalyticsDataRepositoryInterface {

	/**
	 * Rows per query.
	 */
	public const BATCH_SIZE = 2000;

	/**
	 * Order statuses that are not real orders.
	 */
	private const IGNORED_STATUSES = array( 'trash', 'auto-draft', 'draft', 'wc-checkout-draft' );

	/**
	 * Order meta: points recorded for the order.
	 */
	private const POINTS_AWARDED_META = '_leat_points_awarded';

	/**
	 * Order meta: set when the order's points were taken back.
	 */
	private const POINTS_WITHDRAWN_META = '_leat_points_withdrawn';

	/**
	 * Coupon meta marking a reward (spend rule) coupon.
	 */
	private const SPEND_RULE_COUPON_META = '_leat_spend_rule_coupon';

	/**
	 * Coupon meta: the user the reward coupon was made for.
	 */
	private const COUPON_USER_META = '_leat_user_id';

	/**
	 * Subsite-scoped contact identity store.
	 *
	 * @var ContactIdentityStore
	 */
	private ContactIdentityStore $identity_store;

	/**
	 * Answers whether HPOS is the authoritative order storage.
	 *
	 * @var callable|null
	 */
	private $uses_hpos;

	/**
	 * Constructor.
	 *
	 * @param ContactIdentityStore $identity_store Subsite-scoped contact identity store.
	 * @param callable|null        $uses_hpos      Answers whether HPOS is on; WooCommerce decides when omitted.
	 */
	public function __construct( ContactIdentityStore $identity_store, ?callable $uses_hpos = null ) {
		$this->identity_store = $identity_store;
		$this->uses_hpos      = $uses_hpos;
	}

	/**
	 * Current members and when each joined: the recorded join time, or else the registration date.
	 *
	 * @return array<int, int> User ID => join timestamp.
	 */
	public function get_member_join_times(): array {
		global $wpdb;

		$query = new \WP_User_Query(
			array(
				'fields'      => 'ID',
				'number'      => -1,
				'count_total' => false,
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- the enrolled-member test is a meta query; it runs once per (cached) report.
				'meta_query'  => $this->identity_store->get_enrolled_meta_query(),
			)
		);

		$ids = array_values( array_unique( array_filter( array_map( 'intval', (array) $query->get_results() ) ) ) );
		if ( array() === $ids ) {
			return array();
		}

		$joined_key = $wpdb->get_blog_prefix() . ContactIdentityStore::JOINED_AT_OPTION;
		$members    = array();

		foreach ( array_chunk( $ids, self::BATCH_SIZE ) as $chunk ) {
			$in = implode( ',', array_map( 'intval', $chunk ) );

			// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- integer IN list built from intval(); table names come from $wpdb.
			$registered = $wpdb->get_results( "SELECT ID AS id, user_registered AS registered FROM {$wpdb->users} WHERE ID IN ({$in})", 'ARRAY_A' );
			$joined     = $wpdb->get_results(
				$wpdb->prepare( "SELECT user_id AS id, meta_value AS joined FROM {$wpdb->usermeta} WHERE meta_key = %s AND user_id IN ({$in})", $joined_key ),
				'ARRAY_A'
			);
			// phpcs:enable

			$joined_at = array();
			foreach ( (array) $joined as $row ) {
				if ( is_numeric( $row['joined'] ) && (int) $row['joined'] > 0 ) {
					$joined_at[ (int) $row['id'] ] = (int) $row['joined'];
				}
			}

			foreach ( (array) $registered as $row ) {
				$id             = (int) $row['id'];
				$members[ $id ] = $joined_at[ $id ] ?? self::utc_timestamp( (string) $row['registered'] );
			}
		}

		return $members;
	}

	/**
	 * Call back once per order (not refund) placed in a range, its refunds summed into the row.
	 *
	 * @param int      $from     Start timestamp (included).
	 * @param int      $to       End timestamp (excluded).
	 * @param callable $callback Receives one order row (see LoyaltyAnalyticsCalculator::add_order()).
	 * @return void
	 */
	public function each_order( int $from, int $to, callable $callback ): void {
		global $wpdb;

		$hpos    = $this->uses_hpos();
		$last_id = 0;
		$ignored = self::quoted_list( self::IGNORED_STATUSES );

		do {
			if ( $hpos ) {
				$orders = self::orders_table();
				$meta   = self::orders_meta_table();
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names from $wpdb, status list is constant.
				$sql = "SELECT o.id AS id, o.status AS status, o.customer_id AS customer_id, o.billing_email AS email, o.total_amount AS total, o.date_created_gmt AS created, pa.meta_value AS points, pw.meta_value AS withdrawn
					FROM {$orders} o
					LEFT JOIN {$meta} pa ON pa.order_id = o.id AND pa.meta_key = %s
					LEFT JOIN {$meta} pw ON pw.order_id = o.id AND pw.meta_key = %s
					WHERE o.type = 'shop_order' AND o.status NOT IN ({$ignored}) AND o.date_created_gmt >= %s AND o.date_created_gmt < %s AND o.id > %d
					ORDER BY o.id ASC LIMIT %d";
			} else {
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names from $wpdb, status list is constant.
				$sql = "SELECT p.ID AS id, p.post_status AS status, cu.meta_value AS customer_id, em.meta_value AS email, tot.meta_value AS total, p.post_date_gmt AS created, pa.meta_value AS points, pw.meta_value AS withdrawn
					FROM {$wpdb->posts} p
					LEFT JOIN {$wpdb->postmeta} pa ON pa.post_id = p.ID AND pa.meta_key = %s
					LEFT JOIN {$wpdb->postmeta} pw ON pw.post_id = p.ID AND pw.meta_key = %s
					LEFT JOIN {$wpdb->postmeta} cu ON cu.post_id = p.ID AND cu.meta_key = '_customer_user'
					LEFT JOIN {$wpdb->postmeta} em ON em.post_id = p.ID AND em.meta_key = '_billing_email'
					LEFT JOIN {$wpdb->postmeta} tot ON tot.post_id = p.ID AND tot.meta_key = '_order_total'
					WHERE p.post_type = 'shop_order' AND p.post_status NOT IN ({$ignored}) AND p.post_date_gmt >= %s AND p.post_date_gmt < %s AND p.ID > %d
					ORDER BY p.ID ASC LIMIT %d";
			}

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- prepared here; see above.
			$rows = (array) $wpdb->get_results( $wpdb->prepare( $sql, self::POINTS_AWARDED_META, self::POINTS_WITHDRAWN_META, self::utc_string( $from ), self::utc_string( $to ), $last_id, self::BATCH_SIZE ), 'ARRAY_A' );

			$batch = array();
			foreach ( $rows as $row ) {
				$id = (int) $row['id'];
				if ( ! isset( $batch[ $id ] ) ) {
					$batch[ $id ] = $row;
				}
				$last_id = max( $last_id, $id );
			}

			$refunds = $this->refunds_for( array_keys( $batch ), $hpos );

			foreach ( $batch as $id => $row ) {
				$callback(
					array(
						'id'               => $id,
						'customer_id'      => (int) $row['customer_id'],
						'email'            => (string) $row['email'],
						'status'           => (string) $row['status'],
						'created'          => self::utc_timestamp( (string) $row['created'] ),
						'total'            => (float) $row['total'],
						'refunded'         => $refunds[ $id ] ?? 0.0,
						'points'           => is_numeric( $row['points'] ) ? (int) $row['points'] : 0,
						'points_withdrawn' => ! empty( $row['withdrawn'] ),
					)
				);
			}
			$fetched = count( $rows );
		} while ( self::BATCH_SIZE === $fetched );
	}

	/**
	 * Paid orders per registered customer placed before a moment.
	 *
	 * @param int      $before        End timestamp (excluded).
	 * @param string[] $paid_statuses Paid statuses, with or without "wc-".
	 * @return array<int, int> User ID => paid orders.
	 */
	public function get_lifetime_order_counts( int $before, array $paid_statuses ): array {
		global $wpdb;

		$statuses = array();
		foreach ( $paid_statuses as $status ) {
			$statuses[] = 0 === strpos( (string) $status, 'wc-' ) ? (string) $status : 'wc-' . $status;
		}
		if ( array() === $statuses ) {
			return array();
		}

		$in = self::quoted_list( $statuses );

		if ( $this->uses_hpos() ) {
			$orders = self::orders_table();
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table name from $wpdb, statuses escaped by quoted_list().
			$sql = "SELECT customer_id AS customer_id, COUNT(*) AS orders FROM {$orders}
				WHERE type = 'shop_order' AND customer_id > 0 AND status IN ({$in}) AND date_created_gmt < %s
				GROUP BY customer_id";
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names from $wpdb, statuses escaped by quoted_list().
			$sql = "SELECT cu.meta_value AS customer_id, COUNT(*) AS orders FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} cu ON cu.post_id = p.ID AND cu.meta_key = '_customer_user'
				WHERE p.post_type = 'shop_order' AND p.post_status IN ({$in}) AND p.post_date_gmt < %s AND cu.meta_value NOT IN ('', '0')
				GROUP BY cu.meta_value";
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- prepared here; see above.
		$rows = (array) $wpdb->get_results( $wpdb->prepare( $sql, self::utc_string( $before ) ), 'ARRAY_A' );

		$counts = array();
		foreach ( $rows as $row ) {
			$customer_id = (int) $row['customer_id'];
			if ( $customer_id > 0 ) {
				$counts[ $customer_id ] = ( $counts[ $customer_id ] ?? 0 ) + (int) $row['orders'];
			}
		}

		return $counts;
	}

	/**
	 * Call back once per reward log row written in a range.
	 *
	 * @param int      $from     Start timestamp (included).
	 * @param int      $to       End timestamp (excluded).
	 * @param callable $callback Receives one row (see LoyaltyAnalyticsCalculator::add_reward_log()).
	 * @return void
	 */
	public function each_reward_log( int $from, int $to, callable $callback ): void {
		global $wpdb;

		$table   = $wpdb->prefix . 'leat_reward_logs';
		$last_id = 0;

		do {
			// The table may be missing on a site whose install never finished; that is "no rows".
			$previous = $wpdb->suppress_errors( true );
			// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- internal table name from $wpdb->prefix.
			$rows = (array) $wpdb->get_results(
				$wpdb->prepare(
					"SELECT id AS id, wp_user_id AS user_id, earn_rule_id AS earn_rule_id, credits AS credits, timestamp AS created FROM {$table}
					WHERE timestamp >= %s AND timestamp < %s AND id > %d ORDER BY id ASC LIMIT %d",
					self::utc_string( $from ),
					self::utc_string( $to ),
					$last_id,
					self::BATCH_SIZE
				),
				'ARRAY_A'
			);
			// phpcs:enable
			$wpdb->suppress_errors( $previous );

			foreach ( $rows as $row ) {
				$last_id = max( $last_id, (int) $row['id'] );
				$callback(
					array(
						'user_id'      => (int) $row['user_id'],
						'earn_rule_id' => (int) $row['earn_rule_id'],
						'credits'      => (int) $row['credits'],
						'created'      => self::utc_timestamp( (string) $row['created'] ),
					)
				);
			}
			$fetched = count( $rows );
		} while ( self::BATCH_SIZE === $fetched );
	}

	/**
	 * Call back once per reward coupon created in a range.
	 *
	 * @param int      $from     Start timestamp (included).
	 * @param int      $to       End timestamp (excluded).
	 * @param callable $callback Receives one row (see LoyaltyAnalyticsCalculator::add_redemption()).
	 * @return void
	 */
	public function each_redemption( int $from, int $to, callable $callback ): void {
		global $wpdb;

		$last_id    = 0;
		$rule_costs = array();

		do {
			// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names from $wpdb.
			$rows = (array) $wpdb->get_results(
				$wpdb->prepare(
					"SELECT p.ID AS id, p.post_date_gmt AS created, cr.meta_value AS credits, sr.meta_value AS spend_rule_id, us.meta_value AS user_id
					FROM {$wpdb->posts} p
					INNER JOIN {$wpdb->postmeta} flag ON flag.post_id = p.ID AND flag.meta_key = %s
					LEFT JOIN {$wpdb->postmeta} cr ON cr.post_id = p.ID AND cr.meta_key = %s
					LEFT JOIN {$wpdb->postmeta} sr ON sr.post_id = p.ID AND sr.meta_key = %s
					LEFT JOIN {$wpdb->postmeta} us ON us.post_id = p.ID AND us.meta_key = %s
					WHERE p.post_type = 'shop_coupon' AND p.post_date_gmt >= %s AND p.post_date_gmt < %s AND p.ID > %d
					ORDER BY p.ID ASC LIMIT %d",
					self::SPEND_RULE_COUPON_META,
					WCCoupons::REWARD_RECEPTION_CREDITS,
					WCCoupons::SPEND_RULE_ID,
					self::COUPON_USER_META,
					self::utc_string( $from ),
					self::utc_string( $to ),
					$last_id,
					self::BATCH_SIZE
				),
				'ARRAY_A'
			);
			// phpcs:enable

			$batch   = array();
			$missing = array();
			foreach ( $rows as $row ) {
				$id = (int) $row['id'];
				if ( isset( $batch[ $id ] ) ) {
					continue;
				}
				$batch[ $id ] = $row;
				$last_id      = max( $last_id, $id );

				$rule_id = (int) $row['spend_rule_id'];
				if ( ! ( is_numeric( $row['credits'] ) && (int) $row['credits'] > 0 ) && $rule_id > 0 && ! array_key_exists( $rule_id, $rule_costs ) ) {
					$missing[ $rule_id ] = true;
				}
			}

			$rule_costs += $this->spend_rule_costs( array_keys( $missing ) );

			foreach ( $batch as $row ) {
				$credits = ( is_numeric( $row['credits'] ) && (int) $row['credits'] > 0 )
					? (int) $row['credits']
					// Older reward coupons don't record their cost; use the spend rule's current cost.
					: ( $rule_costs[ (int) $row['spend_rule_id'] ] ?? 0 );

				$callback(
					array(
						'user_id' => (int) $row['user_id'],
						'credits' => $credits,
						'created' => self::utc_timestamp( (string) $row['created'] ),
					)
				);
			}
			$fetched = count( $rows );
		} while ( self::BATCH_SIZE === $fetched );
	}

	/**
	 * Refunded amount per order, as positive amounts.
	 *
	 * @param int[] $order_ids Order IDs.
	 * @param bool  $hpos      Whether HPOS is on.
	 * @return array<int, float>
	 */
	private function refunds_for( array $order_ids, bool $hpos ): array {
		global $wpdb;

		if ( array() === $order_ids ) {
			return array();
		}

		$in = implode( ',', array_map( 'intval', $order_ids ) );

		if ( $hpos ) {
			$orders = self::orders_table();
			$sql    = "SELECT parent_order_id AS parent, total_amount AS amount FROM {$orders} WHERE type = 'shop_order_refund' AND parent_order_id IN ({$in})";
		} else {
			$sql = "SELECT p.post_parent AS parent, pm.meta_value AS amount FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_refund_amount'
				WHERE p.post_type = 'shop_order_refund' AND p.post_parent IN ({$in})";
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- integer IN list built from intval(); table names from $wpdb.
		$rows = (array) $wpdb->get_results( $sql, 'ARRAY_A' );

		$refunds = array();
		foreach ( $rows as $row ) {
			$parent             = (int) $row['parent'];
			$refunds[ $parent ] = ( $refunds[ $parent ] ?? 0.0 ) + abs( (float) $row['amount'] );
		}

		return $refunds;
	}

	/**
	 * Current credit cost of spend rules.
	 *
	 * @param int[] $rule_ids Spend rule post IDs.
	 * @return array<int, int> Rule ID => cost, 0 when unknown.
	 */
	private function spend_rule_costs( array $rule_ids ): array {
		global $wpdb;

		if ( array() === $rule_ids ) {
			return array();
		}

		$costs = array_fill_keys( array_map( 'intval', $rule_ids ), 0 );
		$in    = implode( ',', array_keys( $costs ) );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- integer IN list built from intval().
		$rows = (array) $wpdb->get_results(
			$wpdb->prepare( "SELECT post_id AS id, meta_value AS cost FROM {$wpdb->postmeta} WHERE meta_key = %s AND post_id IN ({$in})", WPSpendRuleMetaKeys::CREDIT_COST ),
			'ARRAY_A'
		);
		// phpcs:enable

		foreach ( $rows as $row ) {
			if ( is_numeric( $row['cost'] ) && (int) $row['cost'] > 0 ) {
				$costs[ (int) $row['id'] ] = (int) $row['cost'];
			}
		}

		return $costs;
	}

	/**
	 * Whether the HPOS order tables are the authoritative order storage.
	 *
	 * @return bool
	 */
	private function uses_hpos(): bool {
		if ( null !== $this->uses_hpos ) {
			return (bool) call_user_func( $this->uses_hpos );
		}

		return class_exists( \Automattic\WooCommerce\Utilities\OrderUtil::class )
			&& \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
	}

	/**
	 * HPOS orders table.
	 *
	 * @return string
	 */
	private static function orders_table(): string {
		global $wpdb;

		return $wpdb->prefix . 'wc_orders';
	}

	/**
	 * HPOS order meta table.
	 *
	 * @return string
	 */
	private static function orders_meta_table(): string {
		global $wpdb;

		return $wpdb->prefix . 'wc_orders_meta';
	}

	/**
	 * Comma-separated, quoted and escaped SQL list.
	 *
	 * @param string[] $values Values.
	 * @return string
	 */
	private static function quoted_list( array $values ): string {
		return implode(
			',',
			array_map(
				static function ( $value ) {
					return "'" . esc_sql( (string) $value ) . "'";
				},
				$values
			)
		);
	}

	/**
	 * A UTC timestamp as a MySQL datetime string.
	 *
	 * @param int $timestamp UTC timestamp.
	 * @return string
	 */
	private static function utc_string( int $timestamp ): string {
		return gmdate( 'Y-m-d H:i:s', $timestamp );
	}

	/**
	 * A MySQL datetime string in UTC as a timestamp.
	 *
	 * @param string $datetime Datetime string.
	 * @return int 0 when empty or invalid.
	 */
	private static function utc_timestamp( string $datetime ): int {
		if ( '' === $datetime || 0 === strpos( $datetime, '0000-00-00' ) ) {
			return 0;
		}

		$date = \DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $datetime, new \DateTimeZone( 'UTC' ) );

		return $date ? $date->getTimestamp() : 0;
	}
}
