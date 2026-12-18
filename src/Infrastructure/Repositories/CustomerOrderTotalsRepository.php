<?php
/**
 * Order count and total spent for a page of customers.
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

/**
 * Reads each customer's order count and total spent for many customers at once.
 *
 * Gives the same numbers as `wc_get_customer_order_count()` and `wc_get_customer_total_spent()`,
 * which the customer detail view shows, without building a WC_Customer per row. WooCommerce
 * caches both per customer in site-specific user meta; those caches are read in one query. For
 * customers WooCommerce has not cached yet, one grouped query per figure computes them with
 * WooCommerce's own definitions: every registered order status for the count, the paid statuses
 * for the total. Nothing is written, so WooCommerce stays the owner of its cache.
 *
 * Reads the HPOS orders table when High-Performance Order Storage is on, posts otherwise.
 */
class CustomerOrderTotalsRepository {

	/**
	 * WooCommerce's cached order count (site-specific user meta, without the site suffix).
	 */
	private const ORDER_COUNT_META = 'wc_order_count';

	/**
	 * WooCommerce's cached total spent (site-specific user meta, without the site suffix).
	 */
	private const MONEY_SPENT_META = 'wc_money_spent';

	/**
	 * Answers whether HPOS is the authoritative order storage.
	 *
	 * @var callable|null
	 */
	private $uses_hpos;

	/**
	 * Returns the order statuses counted as orders and the paid statuses, each with "wc-".
	 *
	 * @var callable|null
	 */
	private $statuses;

	/**
	 * Constructor.
	 *
	 * @param callable|null $uses_hpos Answers whether HPOS is on; WooCommerce decides when omitted.
	 * @param callable|null $statuses  Returns array{0: string[], 1: string[]}: all order statuses and the
	 *                                 paid ones, each with "wc-"; WooCommerce's lists when omitted.
	 */
	public function __construct( ?callable $uses_hpos = null, ?callable $statuses = null ) {
		$this->uses_hpos = $uses_hpos;
		$this->statuses  = $statuses;
	}

	/**
	 * Order count and total spent per customer.
	 *
	 * @param int[] $user_ids User IDs (one page of the list).
	 * @return array<int, array{orders_count: int, total_spent: float}> Keyed by every requested ID.
	 */
	public function get_for_users( array $user_ids ): array {
		global $wpdb;

		$ids = array_values(
			array_unique(
				array_filter(
					array_map( 'intval', $user_ids ),
					static function ( int $id ): bool {
						return $id > 0;
					}
				)
			)
		);

		$result = array();
		foreach ( $ids as $id ) {
			$result[ $id ] = array(
				'orders_count' => 0,
				'total_spent'  => 0.0,
			);
		}
		if ( array() === $ids ) {
			return $result;
		}

		$count_key = $this->site_meta_key( self::ORDER_COUNT_META );
		$spent_key = $this->site_meta_key( self::MONEY_SPENT_META );
		$in        = implode( ',', array_map( 'intval', $ids ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- integer IN list from intval(); prepared here.
		$cached = (array) $wpdb->get_results( $wpdb->prepare( "SELECT user_id, meta_key, meta_value FROM {$wpdb->usermeta} WHERE user_id IN ({$in}) AND meta_key IN (%s, %s)", $count_key, $spent_key ), 'ARRAY_A' );

		$count_missing = array_fill_keys( $ids, true );
		$spent_missing = array_fill_keys( $ids, true );
		foreach ( $cached as $row ) {
			$id    = (int) $row['user_id'];
			$value = (string) $row['meta_value'];
			// WooCommerce treats an empty string as "not cached yet".
			if ( '' === $value || ! isset( $result[ $id ] ) ) {
				continue;
			}
			if ( $count_key === $row['meta_key'] ) {
				$result[ $id ]['orders_count'] = (int) $value;
				unset( $count_missing[ $id ] );
			} else {
				$result[ $id ]['total_spent'] = (float) $value;
				unset( $spent_missing[ $id ] );
			}
		}

		$hpos                       = $this->uses_hpos();
		list( $orders, $paid_only ) = $this->statuses();

		if ( array() !== $count_missing ) {
			foreach ( $this->grouped( array_keys( $count_missing ), $orders, 'count', $hpos ) as $id => $value ) {
				$result[ $id ]['orders_count'] = (int) $value;
			}
		}

		if ( array() !== $spent_missing ) {
			foreach ( $this->grouped( array_keys( $spent_missing ), $paid_only, 'sum', $hpos ) as $id => $value ) {
				$result[ $id ]['total_spent'] = (float) $value;
			}
		}

		return $result;
	}

	/**
	 * Count or sum the orders of many customers in one grouped query.
	 *
	 * Mirrors WC_Customer_Data_Store::get_order_count() and ::get_total_spent().
	 *
	 * @param int[]    $ids      User IDs.
	 * @param string[] $statuses Order statuses with the "wc-" prefix.
	 * @param string   $kind     'count' or 'sum'.
	 * @param bool     $hpos     Whether HPOS is on.
	 * @return array<int, float|int> User ID => value; customers without orders are absent.
	 */
	private function grouped( array $ids, array $statuses, string $kind, bool $hpos ): array {
		global $wpdb;

		if ( array() === $ids || array() === $statuses ) {
			return array();
		}

		$in       = implode( ',', array_map( 'intval', $ids ) );
		$statuses = implode(
			',',
			array_map(
				static function ( $status ) {
					return "'" . esc_sql( (string) $status ) . "'";
				},
				$statuses
			)
		);

		if ( $hpos ) {
			$orders = $wpdb->prefix . 'wc_orders';
			// Like WooCommerce's own HPOS queries, no type filter: refunds carry no customer.
			$value = 'count' === $kind ? 'COUNT(o.id)' : 'SUM(o.total_amount)';
			$sql   = "SELECT o.customer_id AS user_id, {$value} AS value FROM {$orders} o
				WHERE o.customer_id IN ({$in}) AND o.status IN ({$statuses})
				GROUP BY o.customer_id";
		} elseif ( 'count' === $kind ) {
			$sql = "SELECT cu.meta_value AS user_id, COUNT(*) AS value FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} cu ON cu.post_id = p.ID AND cu.meta_key = '_customer_user'
				WHERE p.post_type = 'shop_order' AND p.post_status IN ({$statuses}) AND cu.meta_value IN ({$in})
				GROUP BY cu.meta_value";
		} else {
			$sql = "SELECT cu.meta_value AS user_id, SUM(tot.meta_value) AS value FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->postmeta} cu ON cu.post_id = p.ID AND cu.meta_key = '_customer_user'
				INNER JOIN {$wpdb->postmeta} tot ON tot.post_id = p.ID AND tot.meta_key = '_order_total'
				WHERE p.post_type = 'shop_order' AND p.post_status IN ({$statuses}) AND cu.meta_value IN ({$in})
				GROUP BY cu.meta_value";
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.NotPrepared -- integer IN list from intval(), statuses escaped above, table names from $wpdb.
		$rows = (array) $wpdb->get_results( $sql, 'ARRAY_A' );

		$values = array();
		foreach ( $rows as $row ) {
			$id = (int) $row['user_id'];
			if ( $id > 0 ) {
				$values[ $id ] = 'count' === $kind ? (int) $row['value'] : (float) $row['value'];
			}
		}

		return $values;
	}

	/**
	 * Every registered order status (as WooCommerce counts orders) and the paid ones (as it sums
	 * total spent), each with the "wc-" prefix.
	 *
	 * @return array{0: string[], 1: string[]}
	 */
	private function statuses(): array {
		if ( null !== $this->statuses ) {
			$statuses = (array) call_user_func( $this->statuses );

			return array( (array) ( $statuses[0] ?? array() ), (array) ( $statuses[1] ?? array() ) );
		}

		$all  = function_exists( 'wc_get_order_statuses' ) ? array_map( 'strval', array_keys( wc_get_order_statuses() ) ) : array();
		$paid = function_exists( 'wc_get_is_paid_statuses' )
			? array_map(
				static function ( $status ) {
					return 'wc-' . $status;
				},
				(array) wc_get_is_paid_statuses()
			)
			: array();

		return array( $all, $paid );
	}

	/**
	 * WooCommerce's site-specific user meta key (see Automattic\WooCommerce\Internal\Utilities\Users).
	 *
	 * @param string $key Meta key without the site suffix.
	 * @return string
	 */
	private function site_meta_key( string $key ): string {
		global $wpdb;

		return $key . '_' . rtrim( $wpdb->get_blog_prefix( get_current_blog_id() ), '_' );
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
}
