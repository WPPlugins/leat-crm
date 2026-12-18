<?php
/**
 * Read model for the gift card and prepaid overviews.
 *
 * @package Leat\Infrastructure\Repositories
 */

namespace Leat\Infrastructure\Repositories;

use Leat\Domain\Interfaces\GiftcardOverviewRepositoryInterface;
use Leat\Infrastructure\Constants\WCOrders;

/**
 * Finds the order lines that hold an issued gift card or a prepaid top-up, straight from the tables.
 *
 * Both are recorded as order-item meta whose key ends in the unit's index (`_leat_giftcard_uuid_2`).
 * The queries start from that meta key (indexed), join the line and the order, and page in SQL, so a
 * page costs a few queries however many orders the store has. Item meta lives in the same table under
 * HPOS and legacy post storage; only the order join differs. The SQL is plain SELECT/JOIN/IN/LIKE/
 * GROUP BY, so it runs on MySQL, MariaDB and WordPress Playground's SQLite alike.
 */
class GiftcardOverviewRepository implements GiftcardOverviewRepositoryInterface {

	/**
	 * Rows per query when scanning a period.
	 */
	public const BATCH_SIZE = 1000;

	/**
	 * Order statuses that are not real orders.
	 */
	private const IGNORED_STATUSES = array( 'trash', 'auto-draft', 'draft', 'wc-checkout-draft' );

	/**
	 * Answers whether HPOS is the authoritative order storage.
	 *
	 * @var callable|null
	 */
	private $uses_hpos;

	/**
	 * Constructor.
	 *
	 * @param callable|null $uses_hpos Answers whether HPOS is on; WooCommerce decides when omitted.
	 */
	public function __construct( ?callable $uses_hpos = null ) {
		$this->uses_hpos = $uses_hpos;
	}

	/**
	 * How many units match.
	 *
	 * @param string   $kind   KIND_* constant.
	 * @param int|null $from   First moment (included), or null.
	 * @param int|null $to     Last moment (excluded), or null.
	 * @param string   $search Search text.
	 * @return int
	 */
	public function count_units( string $kind, ?int $from, ?int $to, string $search ): int {
		global $wpdb;

		list( $where, $args ) = $this->where( $kind, $from, $to, $search );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- tables from $wpdb; values are prepared.
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) ' . $this->from() . ' WHERE ' . $where, $args ) );
	}

	/**
	 * One page of units, newest first, with the order's recipient and send-date meta.
	 *
	 * @param string   $kind   KIND_* constant.
	 * @param int|null $from   First moment (included), or null.
	 * @param int|null $to     Last moment (excluded), or null.
	 * @param string   $search Search text.
	 * @param int      $limit  Page size.
	 * @param int      $offset Rows to skip.
	 * @return list<array<string,mixed>>
	 */
	public function get_units( string $kind, ?int $from, ?int $to, string $search, int $limit, int $offset ): array {
		global $wpdb;

		list( $where, $args ) = $this->where( $kind, $from, $to, $search );
		$args[]               = max( 1, $limit );
		$args[]               = max( 0, $offset );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- tables from $wpdb; values are prepared.
		$rows = (array) $wpdb->get_results( $wpdb->prepare( $this->select() . $this->from() . ' WHERE ' . $where . ' ORDER BY m.meta_id DESC LIMIT %d OFFSET %d', $args ), 'ARRAY_A' );

		return $this->hydrate( $kind, $rows, true );
	}

	/**
	 * Call back with every batch of units placed in a period.
	 *
	 * @param string   $kind     KIND_* constant.
	 * @param int      $from     First moment (included).
	 * @param int      $to       Last moment (excluded).
	 * @param callable $callback Receives a list of units.
	 * @return void
	 */
	public function each_unit_batch( string $kind, int $from, int $to, callable $callback ): void {
		global $wpdb;

		list( $where, $args ) = $this->where( $kind, $from, $to, '' );
		$last_id              = 0;

		do {
			$batch_args = array_merge( $args, array( $last_id, self::BATCH_SIZE ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- tables from $wpdb; values are prepared.
			$rows = (array) $wpdb->get_results( $wpdb->prepare( $this->select() . $this->from() . ' WHERE ' . $where . ' AND m.meta_id > %d ORDER BY m.meta_id ASC LIMIT %d', $batch_args ), 'ARRAY_A' );

			if ( array() === $rows ) {
				break;
			}

			$callback( $this->hydrate( $kind, $rows, false ) );
			$last_id = (int) $rows[ count( $rows ) - 1 ]['meta_id'];
			$fetched = count( $rows );
		} while ( self::BATCH_SIZE === $fetched );
	}

	/**
	 * Units per product, over all time.
	 *
	 * @param string $kind KIND_* constant.
	 * @return array<int,int> Product ID => units.
	 */
	public function get_product_unit_counts( string $kind ): array {
		global $wpdb;

		list( $where, $args ) = $this->where( $kind, null, null, '' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- tables from $wpdb; values are prepared.
		$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT pm.meta_value AS product_id, COUNT(*) AS units ' . $this->from() . ' INNER JOIN ' . self::item_meta_table() . " pm ON pm.order_item_id = m.order_item_id AND pm.meta_key = '_product_id' WHERE " . $where . ' GROUP BY pm.meta_value', $args ), 'ARRAY_A' );

		$counts = array();
		foreach ( $rows as $row ) {
			$product_id = (int) $row['product_id'];
			if ( $product_id > 0 ) {
				$counts[ $product_id ] = ( $counts[ $product_id ] ?? 0 ) + (int) $row['units'];
			}
		}

		return $counts;
	}

	/**
	 * Whether this store issued a gift card with that UUID.
	 *
	 * @param string $uuid Card UUID.
	 * @return bool
	 */
	public function gift_card_exists( string $uuid ): bool {
		global $wpdb;

		if ( '' === $uuid ) {
			return false;
		}

		list( $where, $args ) = $this->where( self::KIND_GIFT_CARD, null, null, '' );
		$args[]               = $uuid;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- tables from $wpdb; values are prepared.
		return (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) ' . $this->from() . ' WHERE ' . $where . ' AND m.meta_value = %s', $args ) ) > 0;
	}

	/**
	 * The meta key patterns (LIKE) that mark a unit of a kind.
	 *
	 * @param string $kind KIND_* constant.
	 * @return string[]
	 */
	private static function unit_key_patterns( string $kind ): array {
		global $wpdb;

		// Escaped so the leading "_" is a literal: an unescaped "_" is a wildcard, and a pattern that
		// starts with a wildcard cannot use the meta_key index.
		$prefixes = self::KIND_PREPAID === $kind
			? array( WCOrders::PREPAID_TRANSACTION_UUID . '_', WCOrders::PREPAID_TRANSACTION_ATTEMPT . '_' )
			: array( WCOrders::GIFT_CARD_UUID . '_' );

		return array_map(
			static function ( string $prefix ) use ( $wpdb ): string {
				return $wpdb->esc_like( $prefix ) . '%';
			},
			$prefixes
		);
	}

	/**
	 * The item meta key prefix (LIKE) that holds everything the plugin recorded for a kind.
	 *
	 * @param string $kind KIND_* constant.
	 * @return string
	 */
	private static function item_meta_pattern( string $kind ): string {
		global $wpdb;

		return $wpdb->esc_like( self::KIND_PREPAID === $kind ? '_leat_prepaid_' : '_leat_giftcard_' ) . '%';
	}

	/**
	 * Item meta keys read besides the plugin's own.
	 *
	 * @return string[]
	 */
	private static function extra_item_keys(): array {
		return array( '_product_id', '_qty', '_line_total', '_line_tax', WCOrders::GIFT_CARD_RECIPIENT_EMAIL );
	}

	/**
	 * Order meta keys that hold the recipient and the send date.
	 *
	 * @return string[]
	 */
	private static function order_keys(): array {
		return array(
			WCOrders::GIFT_CARD_RECIPIENT_EMAIL,
			WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_EMAIL,
			WCOrders::GIFT_CARD_RECIPIENT_NAME,
			WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_NAME,
			WCOrders::GIFT_CARD_SEND_DATE,
			WCOrders::BLOCKS_GIFT_CARD_SEND_DATE,
		);
	}

	/**
	 * Columns read for a unit.
	 *
	 * @return string
	 */
	private function select(): string {
		if ( $this->uses_hpos() ) {
			return 'SELECT m.meta_id AS meta_id, m.order_item_id AS item_id, m.meta_key AS meta_key, m.meta_value AS meta_value, oi.order_id AS order_id, o.status AS order_status, o.date_created_gmt AS order_created, o.billing_email AS billing_email ';
		}

		return "SELECT m.meta_id AS meta_id, m.order_item_id AS item_id, m.meta_key AS meta_key, m.meta_value AS meta_value, oi.order_id AS order_id, p.post_status AS order_status, p.post_date_gmt AS order_created, '' AS billing_email ";
	}

	/**
	 * The unit meta row, its line and its order.
	 *
	 * @return string
	 */
	private function from(): string {
		global $wpdb;

		$ignored = self::quoted_list( self::IGNORED_STATUSES );
		$from    = 'FROM ' . self::item_meta_table() . ' m INNER JOIN ' . $wpdb->prefix . "woocommerce_order_items oi ON oi.order_item_id = m.order_item_id AND oi.order_item_type = 'line_item' ";

		if ( $this->uses_hpos() ) {
			return $from . 'INNER JOIN ' . $wpdb->prefix . "wc_orders o ON o.id = oi.order_id AND o.type = 'shop_order' AND o.status NOT IN ({$ignored})";
		}

		return $from . "INNER JOIN {$wpdb->posts} p ON p.ID = oi.order_id AND p.post_type = 'shop_order' AND p.post_status NOT IN ({$ignored})";
	}

	/**
	 * WHERE clause and its arguments.
	 *
	 * @param string   $kind   KIND_* constant.
	 * @param int|null $from   First moment (included), or null.
	 * @param int|null $to     Last moment (excluded), or null.
	 * @param string   $search Search text.
	 * @return array{0:string,1:array<int,mixed>}
	 */
	private function where( string $kind, ?int $from, ?int $to, string $search ): array {
		global $wpdb;

		$hpos     = $this->uses_hpos();
		$patterns = self::unit_key_patterns( $kind );
		$args     = $patterns;
		$where    = '(' . implode( ' OR ', array_fill( 0, count( $patterns ), 'm.meta_key LIKE %s' ) ) . ')';
		$date_col = $hpos ? 'o.date_created_gmt' : 'p.post_date_gmt';

		if ( null !== $from ) {
			$where .= " AND {$date_col} >= %s";
			$args[] = gmdate( 'Y-m-d H:i:s', $from );
		}
		if ( null !== $to ) {
			$where .= " AND {$date_col} < %s";
			$args[] = gmdate( 'Y-m-d H:i:s', $to );
		}

		$search = trim( $search );
		if ( '' !== $search ) {
			$like       = '%' . $wpdb->esc_like( $search ) . '%';
			$meta_table = $hpos ? $wpdb->prefix . 'wc_orders_meta' : $wpdb->postmeta;
			$fk         = $hpos ? 'order_id' : 'post_id';
			$keys       = array_merge( self::KIND_GIFT_CARD === $kind ? self::order_keys() : array(), array( '_billing_email' ) );

			$clause  = '(oi.order_id = %d OR m.meta_value = %s';
			$args[]  = ctype_digit( ltrim( $search, '#' ) ) ? (int) ltrim( $search, '#' ) : 0;
			$args[]  = $search;
			$clause .= " OR EXISTS (SELECT 1 FROM {$meta_table} sm WHERE sm.{$fk} = oi.order_id AND sm.meta_key IN (" . self::quoted_list( $keys ) . ') AND sm.meta_value LIKE %s)';
			$args[]  = $like;
			if ( $hpos ) {
				$clause .= ' OR o.billing_email LIKE %s';
				$args[]  = $like;
			}
			$where .= ' AND ' . $clause . ')';
		}

		return array( $where, $args );
	}

	/**
	 * Turn unit rows into units: pick the index off the key, then read the line and order meta.
	 *
	 * @param string                         $kind       KIND_* constant.
	 * @param array<int,array<string,mixed>> $rows       Rows from select().
	 * @param bool                           $with_order Whether to read the order's recipient and send-date meta.
	 * @return list<array<string,mixed>>
	 */
	private function hydrate( string $kind, array $rows, bool $with_order ): array {
		$units = array();
		foreach ( $rows as $row ) {
			$parsed = self::parse_key( $kind, (string) $row['meta_key'] );
			if ( null === $parsed ) {
				continue;
			}

			$units[] = array(
				'meta_id'       => (int) $row['meta_id'],
				'order_id'      => (int) $row['order_id'],
				'item_id'       => (int) $row['item_id'],
				'index'         => $parsed['index'],
				'key_type'      => $parsed['type'],
				'value'         => (string) $row['meta_value'],
				'order_status'  => (string) $row['order_status'],
				'order_created' => self::utc_timestamp( (string) $row['order_created'] ),
				'billing_email' => (string) $row['billing_email'],
				'product_id'    => 0,
				'item'          => array(),
				'order'         => array(),
			);
		}

		if ( array() === $units ) {
			return array();
		}

		$item_meta = $this->item_meta( $kind, array_values( array_unique( array_column( $units, 'item_id' ) ) ) );
		foreach ( $units as $i => $unit ) {
			$units[ $i ]['item']       = $item_meta[ $unit['item_id'] ] ?? array();
			$units[ $i ]['product_id'] = (int) ( $units[ $i ]['item']['_product_id'] ?? 0 );
		}

		$hpos = $this->uses_hpos();
		if ( $with_order || ! $hpos ) {
			$order_meta = $this->order_meta( array_values( array_unique( array_column( $units, 'order_id' ) ) ), $kind );
			foreach ( $units as $i => $unit ) {
				$meta = $order_meta[ $unit['order_id'] ] ?? array();
				if ( '' === $unit['billing_email'] ) {
					$units[ $i ]['billing_email'] = (string) ( $meta['_billing_email'] ?? '' );
				}
				if ( $with_order ) {
					$units[ $i ]['order'] = $meta;
				}
			}
		}

		return $units;
	}

	/**
	 * The index and type a unit meta key carries.
	 *
	 * @param string $kind KIND_* constant.
	 * @param string $key  Meta key.
	 * @return array{index:int,type:string}|null Null when the key isn't a per-unit key.
	 */
	private static function parse_key( string $kind, string $key ): ?array {
		if ( self::KIND_PREPAID === $kind ) {
			$types = array(
				'uuid'    => WCOrders::PREPAID_TRANSACTION_UUID . '_',
				'attempt' => WCOrders::PREPAID_TRANSACTION_ATTEMPT . '_',
			);
		} else {
			$types = array( 'uuid' => WCOrders::GIFT_CARD_UUID . '_' );
		}

		foreach ( $types as $type => $prefix ) {
			if ( 0 === strpos( $key, $prefix ) ) {
				$suffix = substr( $key, strlen( $prefix ) );
				if ( '' !== $suffix && ctype_digit( $suffix ) && (int) $suffix > 0 ) {
					return array(
						'index' => (int) $suffix,
						'type'  => $type,
					);
				}
			}
		}

		return null;
	}

	/**
	 * Item meta of some lines.
	 *
	 * @param string $kind     KIND_* constant.
	 * @param int[]  $item_ids Order item IDs.
	 * @return array<int,array<string,mixed>> Item ID => key => value.
	 */
	private function item_meta( string $kind, array $item_ids ): array {
		global $wpdb;

		$in  = implode( ',', array_map( 'intval', $item_ids ) );
		$out = array();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- integer IN list from intval(); table from $wpdb.
		$rows = (array) $wpdb->get_results( $wpdb->prepare( 'SELECT order_item_id AS item_id, meta_key, meta_value FROM ' . self::item_meta_table() . " WHERE order_item_id IN ({$in}) AND (meta_key LIKE %s OR meta_key IN (" . self::quoted_list( self::extra_item_keys() ) . '))', self::item_meta_pattern( $kind ) ), 'ARRAY_A' );

		foreach ( $rows as $row ) {
			$out[ (int) $row['item_id'] ][ (string) $row['meta_key'] ] = $row['meta_value'];
		}

		return $out;
	}

	/**
	 * Order meta of some orders.
	 *
	 * @param int[]  $order_ids Order IDs.
	 * @param string $kind      KIND_* constant.
	 * @return array<int,array<string,mixed>> Order ID => key => value.
	 */
	private function order_meta( array $order_ids, string $kind ): array {
		global $wpdb;

		$in    = implode( ',', array_map( 'intval', $order_ids ) );
		$keys  = self::quoted_list( array_merge( self::KIND_GIFT_CARD === $kind ? self::order_keys() : array(), array( '_billing_email' ) ) );
		$table = $this->uses_hpos() ? $wpdb->prefix . 'wc_orders_meta' : $wpdb->postmeta;
		$fk    = $this->uses_hpos() ? 'order_id' : 'post_id';
		$out   = array();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared -- integer IN list from intval(); keys escaped; tables from $wpdb.
		$rows = (array) $wpdb->get_results( "SELECT {$fk} AS order_id, meta_key, meta_value FROM {$table} WHERE {$fk} IN ({$in}) AND meta_key IN ({$keys})", 'ARRAY_A' );

		foreach ( $rows as $row ) {
			$out[ (int) $row['order_id'] ][ (string) $row['meta_key'] ] = $row['meta_value'];
		}

		return $out;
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
	 * Order item meta table.
	 *
	 * @return string
	 */
	private static function item_meta_table(): string {
		global $wpdb;

		return $wpdb->prefix . 'woocommerce_order_itemmeta';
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
