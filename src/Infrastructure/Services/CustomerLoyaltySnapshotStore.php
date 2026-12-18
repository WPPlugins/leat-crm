<?php
/**
 * Local copy of each member's points balance and tier.
 *
 * @package Leat\Infrastructure\Services
 */

namespace Leat\Infrastructure\Services;

/**
 * Keeps the last known points balance and tier of every member, per subsite.
 *
 * Leat has no call that returns the balance and tier of a chosen set of contacts, so the
 * Customers list cannot ask Leat for the members on the page it shows. It reads this copy
 * instead. The copy is written when the admin opens a customer, when points are adjusted,
 * and by the background refresh (CustomerLoyaltyRefresh). Values are user options, so each
 * subsite of a network keeps its own, like the contact UUID itself.
 *
 * "No tier" is stored as an empty tier UUID; a member that was never read has no row at all,
 * so the two stay apart. The tier is a plain meta row so the list can filter on it in SQL.
 */
class CustomerLoyaltySnapshotStore {

	/**
	 * User option: points balance.
	 */
	public const CREDITS_OPTION = 'leat_loyalty_credits';

	/**
	 * User option: tier UUID, '' when the member has no tier.
	 */
	public const TIER_OPTION = 'leat_loyalty_tier';

	/**
	 * User option: tier name when it was read, shown while Leat cannot be reached.
	 */
	public const TIER_NAME_OPTION = 'leat_loyalty_tier_name';

	/**
	 * User option: unix time the balance and tier were read from Leat.
	 */
	public const SYNCED_AT_OPTION = 'leat_loyalty_synced_at';

	/**
	 * User option: unix time of the member's last loyalty transaction in Leat, '' when they have none.
	 */
	public const LAST_ACTIVITY_OPTION = 'leat_loyalty_last_activity';

	/**
	 * User option: total credits Leat says the member ever received.
	 */
	public const CREDITS_RECEIVED_OPTION = 'leat_loyalty_credits_received';

	/**
	 * User IDs per query.
	 */
	private const BATCH_SIZE = 500;

	/**
	 * Subsite-scoped contact identity store.
	 *
	 * @var ContactIdentityStore
	 */
	private ContactIdentityStore $identity_store;

	/**
	 * Constructor.
	 *
	 * @param ContactIdentityStore $identity_store Subsite-scoped contact identity store.
	 */
	public function __construct( ContactIdentityStore $identity_store ) {
		$this->identity_store = $identity_store;
	}

	/**
	 * Options that describe the stored copy as a whole, cleared with it.
	 */
	private const RESET_OPTIONS = array( 'leat_customers_known_tiers', 'leat_customer_loyalty_refresh' );

	/**
	 * Transient that pauses tier reads after a failure, cleared with the copy.
	 */
	private const RESET_TRANSIENT = 'leat_customers_tiers_unreachable';

	/**
	 * Query var naming the member ID a stale_member_ids() query starts after.
	 *
	 * @var string
	 */
	private const ID_AFTER_VAR = 'leat_id_after';

	/**
	 * Register hooks.
	 *
	 * Not tied to a complete connection: the copy must be cleared when the key changes,
	 * including on the request that reconnects a disconnected site.
	 *
	 * @return void
	 */
	public function init(): void {
		foreach ( array( 'leat_api_key', 'piggy_api_key' ) as $option ) {
			add_action( 'update_option_' . $option, array( $this, 'on_api_key_updated' ), 10, 2 );
		}
		add_action( 'delete_option', array( $this, 'on_api_key_deleted' ) );
	}

	/**
	 * Clear the copy when the site connects with another key, which may be another Leat account.
	 *
	 * @param mixed $old_value Previous key.
	 * @param mixed $value     New key.
	 * @return void
	 */
	public function on_api_key_updated( $old_value, $value ): void {
		if ( trim( (string) $old_value ) !== trim( (string) $value ) ) {
			$this->reset();
		}
	}

	/**
	 * Clear the copy when the key is removed.
	 *
	 * @param mixed $option Option being deleted.
	 * @return void
	 */
	public function on_api_key_deleted( $option ): void {
		if ( in_array( (string) $option, array( 'leat_api_key', 'piggy_api_key' ), true ) ) {
			$this->reset();
		}
	}

	/**
	 * Forget every member's stored balance and tier, the known tiers and the refresh state.
	 *
	 * Balances and tier UUIDs belong to one Leat account; after a key change they may name
	 * tiers the new account does not have. The next list load starts a fresh refresh.
	 *
	 * @return void
	 */
	public function reset(): void {
		global $wpdb;

		$keys = implode(
			',',
			array_map(
				array( $this, 'quote' ),
				array(
					$this->meta_key( self::CREDITS_OPTION ),
					$this->meta_key( self::TIER_OPTION ),
					$this->meta_key( self::TIER_NAME_OPTION ),
					$this->meta_key( self::SYNCED_AT_OPTION ),
					$this->meta_key( self::LAST_ACTIVITY_OPTION ),
					$this->meta_key( self::CREDITS_RECEIVED_OPTION ),
				)
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- keys escaped by quote(); one statement on a key change.
		$wpdb->query( "DELETE FROM {$wpdb->usermeta} WHERE meta_key IN ({$keys})" );
		// Cached user meta would otherwise keep the old values until it expires (WordPress 6.1+).
		if ( function_exists( 'wp_cache_flush_group' ) ) {
			wp_cache_flush_group( 'user_meta' );
		}

		foreach ( self::RESET_OPTIONS as $option ) {
			delete_option( $option );
		}
		delete_transient( self::RESET_TRANSIENT );
	}

	/**
	 * Store a member's balance and tier as read from Leat now.
	 *
	 * @param int                                                             $user_id User ID.
	 * @param int                                                             $credits Points balance.
	 * @param array{uuid: string, name: string}|null                          $tier The tier, or null when the member has none.
	 * @param int|null                                                        $now     Read time; defaults to now.
	 * @param array{last_activity: int|null, credits_received: int|null}|null $engagement Loyalty activity from Leat; kept as it was when null or when Leat did not send it.
	 * @return void
	 */
	public function record( int $user_id, int $credits, ?array $tier, ?int $now = null, ?array $engagement = null ): void {
		if ( $user_id <= 0 ) {
			return;
		}

		$tier_uuid = null !== $tier ? trim( (string) $tier['uuid'] ) : '';
		$tier_name = null !== $tier && '' !== $tier_uuid ? (string) $tier['name'] : '';

		update_user_option( $user_id, self::CREDITS_OPTION, (string) $credits, false );
		update_user_option( $user_id, self::TIER_OPTION, $tier_uuid, false );
		update_user_option( $user_id, self::TIER_NAME_OPTION, $tier_name, false );
		update_user_option( $user_id, self::SYNCED_AT_OPTION, (string) ( null !== $now ? $now : time() ), false );

		if ( null !== $engagement && null !== $engagement['credits_received'] ) {
			update_user_option( $user_id, self::LAST_ACTIVITY_OPTION, null !== $engagement['last_activity'] ? (string) $engagement['last_activity'] : '', false );
			update_user_option( $user_id, self::CREDITS_RECEIVED_OPTION, (string) $engagement['credits_received'], false );
		}
	}

	/**
	 * Store a fresh balance alone, keeping the stored tier and read time.
	 *
	 * @param int $user_id User ID.
	 * @param int $credits Points balance.
	 * @return void
	 */
	public function record_credits( int $user_id, int $credits ): void {
		if ( $user_id > 0 ) {
			update_user_option( $user_id, self::CREDITS_OPTION, (string) $credits, false );
		}
	}

	/**
	 * Stored values for a set of members, in one query per batch.
	 *
	 * @param int[] $user_ids User IDs.
	 * @return array<int, array{credits: int|null, tier_uuid: string|null, tier_name: string, synced_at: int|null, last_activity: int|null, credits_received: int|null, joined_at: int|null}>
	 *   Keyed by every requested ID; null values mean nothing was stored yet.
	 */
	public function get_many( array $user_ids ): array {
		global $wpdb;

		$ids    = self::clean_ids( $user_ids );
		$result = array();
		foreach ( $ids as $id ) {
			$result[ $id ] = array(
				'credits'          => null,
				'tier_uuid'        => null,
				'tier_name'        => '',
				'synced_at'        => null,
				'last_activity'    => null,
				'credits_received' => null,
				'joined_at'        => null,
			);
		}
		if ( array() === $ids ) {
			return $result;
		}

		$keys     = array(
			$this->meta_key( self::CREDITS_OPTION )       => 'credits',
			$this->meta_key( self::TIER_OPTION )          => 'tier_uuid',
			$this->meta_key( self::TIER_NAME_OPTION )     => 'tier_name',
			$this->meta_key( self::SYNCED_AT_OPTION )     => 'synced_at',
			$this->meta_key( self::LAST_ACTIVITY_OPTION ) => 'last_activity',
			$this->meta_key( self::CREDITS_RECEIVED_OPTION ) => 'credits_received',
			$this->meta_key( ContactIdentityStore::JOINED_AT_OPTION ) => 'joined_at',
		);
		$key_list = implode( ',', array_map( array( $this, 'quote' ), array_keys( $keys ) ) );

		foreach ( array_chunk( $ids, self::BATCH_SIZE ) as $chunk ) {
			$in = implode( ',', array_map( 'intval', $chunk ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- integer IN list from intval(), keys escaped by quote(); one query per page of members.
			$rows = (array) $wpdb->get_results( "SELECT user_id, meta_key, meta_value FROM {$wpdb->usermeta} WHERE user_id IN ({$in}) AND meta_key IN ({$key_list})", 'ARRAY_A' );

			foreach ( $rows as $row ) {
				$id    = (int) $row['user_id'];
				$field = $keys[ (string) $row['meta_key'] ] ?? null;
				if ( null === $field || ! isset( $result[ $id ] ) ) {
					continue;
				}

				$value = (string) $row['meta_value'];
				if ( 'tier_uuid' !== $field && 'tier_name' !== $field ) {
					$result[ $id ][ $field ] = is_numeric( $value ) ? (int) $value : null;
				} else {
					$result[ $id ][ $field ] = $value;
				}
			}
		}

		return $result;
	}

	/**
	 * The meta query clause that keeps members whose stored tier is the given one.
	 *
	 * @param string $tier_uuid Tier UUID.
	 * @return array
	 */
	public function get_tier_meta_clause( string $tier_uuid ): array {
		return array(
			'key'     => $this->meta_key( self::TIER_OPTION ),
			'value'   => $tier_uuid,
			'compare' => '=',
		);
	}

	/**
	 * The meta query that keeps members not read from Leat since a moment.
	 *
	 * @param int $cutoff Unix time.
	 * @return array
	 */
	public function get_stale_meta_clause( int $cutoff ): array {
		$key = $this->meta_key( self::SYNCED_AT_OPTION );

		return array(
			'relation' => 'OR',
			array(
				'key'     => $key,
				'compare' => 'NOT EXISTS',
			),
			array(
				'key'     => $key,
				'value'   => $cutoff,
				'compare' => '<',
				'type'    => 'NUMERIC',
			),
		);
	}

	/**
	 * Members whose balance and tier were not read from Leat since a moment, lowest ID first.
	 *
	 * IDs only, and bounded: the refresh asks for one batch after the last member it
	 * read (an ID cursor, so members whose read failed and stay stale are not read
	 * again in the same refresh) or for just enough to choose how to refresh.
	 *
	 * @param int $cutoff Unix time.
	 * @param int $after  Only members with a higher ID.
	 * @param int $limit  At most this many; 0 for all.
	 * @return int[]
	 */
	public function stale_member_ids( int $cutoff, int $after = 0, int $limit = 0 ): array {
		$args = array(
			'fields'      => 'ID',
			'number'      => $limit > 0 ? $limit : -1,
			'count_total' => false,
			'orderby'     => 'ID',
			'order'       => 'ASC',
			// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- membership and staleness are user meta; one bounded query per background refresh step.
			'meta_query'  => array(
				'relation' => 'AND',
				$this->identity_store->get_enrolled_meta_query(),
				$this->get_stale_meta_clause( $cutoff ),
			),
		);

		if ( $after > 0 ) {
			$args[ self::ID_AFTER_VAR ] = $after;
		}

		// WP_User_Query has no "ID greater than" argument; the constructor runs the
		// query, so the clause is added for exactly this one.
		add_action( 'pre_user_query', array( $this, 'apply_id_cursor' ) );
		try {
			$query = new \WP_User_Query( $args );
		} finally {
			remove_action( 'pre_user_query', array( $this, 'apply_id_cursor' ) );
		}

		return array_map( 'intval', (array) $query->get_results() );
	}

	/**
	 * Limit a stale_member_ids() query to members after its cursor.
	 *
	 * Only acts on queries that carry the cursor query var.
	 *
	 * @param mixed $query The WP_User_Query being prepared.
	 * @return void
	 */
	public function apply_id_cursor( $query ): void {
		global $wpdb;

		if ( ! $query instanceof \WP_User_Query || ! isset( $query->query_vars[ self::ID_AFTER_VAR ] ) ) {
			return;
		}

		$query->query_where .= $wpdb->prepare( " AND {$wpdb->users}.ID > %d", (int) $query->query_vars[ self::ID_AFTER_VAR ] );
	}

	/**
	 * Members of this subsite linked to each of the given contact UUIDs.
	 *
	 * Matches the way ContactIdentityStore reads membership: the subsite key, or the
	 * network-wide key from older versions while that one still counts for the account.
	 *
	 * @param string[] $uuids Contact UUIDs.
	 * @return array<string, int[]> UUID => user IDs (usually one).
	 */
	public function find_user_ids_by_uuids( array $uuids ): array {
		global $wpdb;

		$uuids = array_values( array_unique( array_filter( array_map( 'strval', $uuids ) ) ) );
		if ( array() === $uuids ) {
			return array();
		}

		$keys     = implode( ',', array_map( array( $this, 'quote' ), array( $this->identity_store->get_meta_key(), 'leat_uuid' ) ) );
		$in_uuids = implode( ',', array_map( array( $this, 'quote' ), $uuids ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- values escaped by quote(); one query per page of contacts.
		$rows = (array) $wpdb->get_results( "SELECT user_id, meta_value FROM {$wpdb->usermeta} WHERE meta_key IN ({$keys}) AND meta_value IN ({$in_uuids})", 'ARRAY_A' );

		$candidates = array();
		foreach ( $rows as $row ) {
			$candidates[ (int) $row['user_id'] ] = (string) $row['meta_value'];
		}
		if ( array() === $candidates ) {
			return array();
		}

		// One query primes the meta of every candidate, so the membership check below reads from cache.
		update_meta_cache( 'user', array_keys( $candidates ) );

		$matches = array();
		foreach ( $candidates as $user_id => $uuid ) {
			if ( $this->identity_store->get_cached_uuid( $user_id ) === $uuid ) {
				$matches[ $uuid ][] = $user_id;
			}
		}

		return $matches;
	}

	/**
	 * The physical meta key WordPress uses for a user option on this subsite.
	 *
	 * @param string $option User option name.
	 * @return string
	 */
	public function meta_key( string $option ): string {
		global $wpdb;

		return $wpdb->get_blog_prefix( get_current_blog_id() ) . $option;
	}

	/**
	 * A quoted, escaped SQL string literal.
	 *
	 * @param string $value Value.
	 * @return string
	 */
	private function quote( string $value ): string {
		return "'" . esc_sql( $value ) . "'";
	}

	/**
	 * Positive, unique user IDs.
	 *
	 * @param array $user_ids User IDs.
	 * @return int[]
	 */
	private static function clean_ids( array $user_ids ): array {
		return array_values(
			array_unique(
				array_filter(
					array_map( 'intval', $user_ids ),
					static function ( int $id ): bool {
						return $id > 0;
					}
				)
			)
		);
	}
}
