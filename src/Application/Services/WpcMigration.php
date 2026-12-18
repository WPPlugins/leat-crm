<?php
/**
 * One-time move off WPC Name Your Price.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\ValueObjects\GiftcardAmounts;
use Leat\Infrastructure\Constants\WCOrders;
use Leat\Infrastructure\Constants\WCProducts;
use Leat\Logger;

/**
 * Leat used to value simple Legacy Gift Card Products, prepaid and voucher products differently
 * whenever the WPC Name Your Price plugin was active, and relied on it for
 * customer-entered amounts. Leat now has its own amount field (CustomAmountService)
 * and no longer looks at WPC at all.
 *
 * This migration runs automatically, once, on the first request where WPC is active,
 * and keeps every product behaving and valuing exactly as before. A store where WPC is
 * not active on Leat's first request never had those rules applied, so it never migrates:
 *
 * - A product whose amount WPC drives gets the same amounts as a Leat amount field,
 *   and WPC is switched off for that product only, so it shows one amount field.
 *   A product that already has a Leat amount field keeps it.
 * - While WPC was active, simple gift cards and vouchers were funded with what was
 *   paid even when promotional, and simple prepaid top-ups were the line total after
 *   discounts. The migration pins that: it turns the promotional setting off and flags
 *   prepaid products, so issuance does not change when WPC is later removed. A simple
 *   gift card already converted to a Leat gift card product values the lines bought
 *   before its conversion by the settings it had then, so those are pinned the same way.
 *
 * Only Leat products are touched; WPC keeps working for everything else. What each
 * product was before is kept in BACKUP_META.
 *
 * Outside the migration, WPC stays off Leat products (keep_wpc_off()): Leat values them by
 * its own rules now, which a price the buyer typed into WPC's field would undercut.
 */
class WpcMigration {

	/**
	 * Option: 'done' once the migration has run with WPC active, NOT_NEEDED when WPC
	 * was not active on Leat's first request.
	 */
	public const OPTION = 'leat_wpc_migration';

	/**
	 * OPTION value for a store the old WPC rules never applied to.
	 */
	public const NOT_NEEDED = 'not-needed';

	/**
	 * Option: what the migration changed, for the admin notice.
	 */
	public const SUMMARY_OPTION = 'leat_wpc_migration_summary';

	/**
	 * Product meta: what the product looked like before the migration.
	 */
	public const BACKUP_META = '_leat_wpc_migration';

	/**
	 * Product meta ('yes'): value a simple prepaid top-up at the line total after
	 * discounts, as Leat did while WPC was active.
	 */
	public const PREPAID_AFTER_DISCOUNTS = '_leat_prepaid_value_after_discounts';

	private const LOCK_OPTION = 'leat_wpc_migration_lock';

	/**
	 * Option: time of the last attempt, so a store where the migration keeps failing retries hourly.
	 */
	private const ATTEMPT_OPTION = 'leat_wpc_migration_attempt';

	/**
	 * Logger.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * Gift card conversion, whose offer changes when products move off WPC.
	 *
	 * @var GiftcardProductConversion
	 */
	private GiftcardProductConversion $conversion;

	/**
	 * Per variable product: whether it has a prepaid variation (this request).
	 *
	 * @var array<int,bool>
	 */
	private array $prepaid_variation = array();

	/**
	 * Constructor.
	 *
	 * @param Logger                    $logger     Logger.
	 * @param GiftcardProductConversion $conversion Gift card conversion.
	 */
	public function __construct( Logger $logger, GiftcardProductConversion $conversion ) {
		$this->logger     = $logger;
		$this->conversion = $conversion;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		// After WooCommerce registers products (init:5), and before anything in the request can
		// value an order line: checkout, gateway callbacks and admin order saves all run later.
		add_action( 'init', array( $this, 'maybe_run' ), 20 );
		add_filter( 'get_post_metadata', array( $this, 'keep_wpc_off' ), 10, 3 );
		add_action( 'admin_notices', array( $this, 'render_notice' ) );
		add_action( 'admin_post_leat_wpc_migration_dismiss', array( $this, 'dismiss_notice' ) );
	}

	/**
	 * Map WPC Name Your Price settings onto a Leat amount field, mirroring WPC's own validation.
	 *
	 * @param array $settings {type:string, min:string, max:string, step:string, values:int[]}
	 *                        as WPC stores them; `values` is WPC's parsed select list.
	 * @return GiftcardAmounts|null Null when nothing sensible maps.
	 */
	public static function map( array $settings ): ?GiftcardAmounts {
		$cents = static function ( $value ): int {
			$value = str_replace( ',', '.', trim( (string) $value ) );
			return is_numeric( $value ) ? (int) round( (float) $value * 100 ) : 0;
		};

		if ( 'select' === ( $settings['type'] ?? '' ) ) {
			$values = array_values( array_unique( array_map( 'intval', (array) ( $settings['values'] ?? array() ) ) ) );
			$values = array_values( array_filter( $values, static fn( int $value ): bool => $value > 0 ) );
			if ( empty( $values ) ) {
				return null;
			}
			sort( $values );

			// A long run of consecutive whole amounts (WPC's "10-500") reads better as a range.
			$contiguous = count( $values ) - 1 === end( $values ) - $values[0];
			if ( count( $values ) > 20 && $contiguous ) {
				return GiftcardAmounts::custom( $values[0] * 100, end( $values ) * 100, 100 );
			}

			return GiftcardAmounts::presets( array_map( static fn( int $value ): int => $value * 100, $values ) );
		}

		$min  = max( 0, $cents( $settings['min'] ?? '' ) );
		$max  = max( 0, $cents( $settings['max'] ?? '' ) );
		$step = $cents( $settings['step'] ?? '' );

		// WPC treats an empty step as 1 (a whole currency unit), counted from the minimum.
		$amounts = GiftcardAmounts::custom( $min, $max, $step > 0 ? $step : 100 );

		return null === $amounts->problem() ? $amounts : null;
	}

	/**
	 * Whether Leat still values lines by the rules it applied while WPC was active.
	 *
	 * Until the migration has finished, a store with WPC active keeps exactly the old
	 * behavior: every simple Leat product is valued as a customer-entered amount. Only
	 * once the migration has pinned each product's settings do the new rules apply, so
	 * a request that values a line mid-update, or a store where the migration cannot
	 * finish, never changes a value.
	 *
	 * @param bool|null $wpc_active Whether WPC is active (null: detect).
	 * @return bool
	 */
	public static function is_pending( ?bool $wpc_active = null ): bool {
		return ( $wpc_active ?? class_exists( 'WPCleverWoonp' ) ) && ! in_array( get_option( self::OPTION ), array( 'done', self::NOT_NEEDED ), true );
	}

	/**
	 * Whether a line on this product is valued by the rules Leat applied while WPC was active.
	 *
	 * @param mixed     $product    Product in the line.
	 * @param bool|null $wpc_active Whether WPC is active (null: detect).
	 * @return bool
	 */
	public static function legacy_wpc_rules_apply( $product, ?bool $wpc_active = null ): bool {
		return self::is_pending( $wpc_active )
			&& is_object( $product )
			&& is_callable( array( $product, 'is_type' ) )
			&& $product->is_type( 'simple' );
	}

	/**
	 * Keep WPC Name Your Price off Leat products.
	 *
	 * WPC applies to every product unless its `_woonp_status` says otherwise, and it
	 * reads a posted `woonp` price even without its field on the page. Once Leat values
	 * lines by its own rules, a buyer could pay 1 for a promotional card funded at its
	 * regular price. Reading the status as "disable" turns WPC's field, validation and
	 * cart price off for the product and its variations (WPC checks a variation's parent).
	 *
	 * While the migration is pending the old rules still value at what was paid, and the
	 * migration reads the real status. A product it left on WPC keeps WPC until it has a
	 * Leat amount field.
	 *
	 * @param mixed  $value     Value short-circuiting the meta read (null = none).
	 * @param int    $object_id Post ID.
	 * @param string $meta_key  Meta key.
	 * @return mixed
	 */
	public function keep_wpc_off( $value, $object_id, $meta_key ) {
		if ( '_woonp_status' !== $meta_key || self::is_pending() ) {
			return $value;
		}

		$object_id = (int) $object_id;
		if ( '' === (string) get_post_meta( $object_id, '_leat_giftcard_program_uuid', true )
			&& '' === (string) get_post_meta( $object_id, '_leat_voucher_promotion_uuid', true )
			&& 'yes' !== get_post_meta( $object_id, WCOrders::IS_PREPAID_PRODUCT, true )
			&& ! $this->has_prepaid_variation( $object_id )
		) {
			return $value;
		}

		$backup = get_post_meta( $object_id, self::BACKUP_META, true );
		if ( is_array( $backup ) && ! empty( $backup['kept_on_wpc'] ) && empty( get_post_meta( $object_id, CustomAmountService::META_KEY, true ) ) ) {
			return $value;
		}

		return array( 'disable' );
	}

	/**
	 * Whether a variable product has a prepaid variation; the prepaid flag is saved per variation.
	 *
	 * @param int $product_id Product ID.
	 * @return bool
	 */
	private function has_prepaid_variation( int $product_id ): bool {
		if ( ! isset( $this->prepaid_variation[ $product_id ] ) ) {
			$this->prepaid_variation[ $product_id ] = has_term( 'variable', 'product_type', $product_id )
				&& array() !== get_posts(
					array(
						'post_type'      => 'product_variation',
						'post_parent'    => $product_id,
						'post_status'    => 'any',
						'posts_per_page' => 1,
						'fields'         => 'ids',
						'no_found_rows'  => true,
						'meta_key'       => WCOrders::IS_PREPAID_PRODUCT, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Once per variable product per request.
						'meta_value'     => 'yes', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
					)
				);
		}

		return $this->prepaid_variation[ $product_id ];
	}

	/**
	 * Run once, the first time WPC is active.
	 *
	 * @return void
	 */
	public function maybe_run(): void {
		// The old rules only applied while WPC was active. Without it now, nothing was valued
		// by them, and activating WPC later must not rewrite products set up since.
		if ( false === get_option( self::OPTION ) && ! class_exists( 'WPCleverWoonp' ) ) {
			update_option( self::OPTION, self::NOT_NEEDED, true );
			return;
		}

		if ( ! self::is_pending() || ! class_exists( 'WoonpCore' ) ) {
			return;
		}

		// A store where the migration keeps failing retries at most hourly (and meanwhile keeps the old rules).
		if ( time() - (int) get_option( self::ATTEMPT_OPTION, 0 ) < HOUR_IN_SECONDS ) {
			return;
		}

		if ( ! $this->lock() ) {
			return;
		}

		update_option( self::ATTEMPT_OPTION, time(), false );

		try {
			$this->run();
		} finally {
			delete_option( self::LOCK_OPTION );
		}
	}

	/**
	 * Migrate every simple Leat product.
	 *
	 * @return void
	 */
	public function run(): void {
		$previous = get_option( self::SUMMARY_OPTION );
		$summary  = array(
			'products'           => 0,
			'amount_fields'      => 0,
			'kept_on_wpc'        => array(),
			'promotions_off'     => 0,
			'promotions_off_ids' => array(),
			'prepaid'            => 0,
			'failed'             => array(),
			'at'                 => time(),
		);
		// A retry adds to what an earlier, partly failed run already did.
		if ( is_array( $previous ) ) {
			foreach ( array( 'products', 'amount_fields', 'promotions_off', 'prepaid' ) as $count ) {
				$summary[ $count ] += (int) ( $previous[ $count ] ?? 0 );
			}
			$summary['kept_on_wpc']        = array_map( 'intval', (array) ( $previous['kept_on_wpc'] ?? array() ) );
			$summary['promotions_off_ids'] = array_map( 'intval', (array) ( $previous['promotions_off_ids'] ?? array() ) );
		}

		foreach ( $this->product_ids() as $product_id ) {
			try {
				$result = $this->migrate_product( $product_id );
			} catch ( \Throwable $e ) {
				// Leave it unmigrated; the old rules keep applying until a retry succeeds.
				$summary['failed'][] = $product_id;
				$this->logger->error(
					'Could not move product off WPC Name Your Price.',
					array(
						'product_id' => $product_id,
						'error'      => $e->getMessage(),
					)
				);
				continue;
			}
			if ( null === $result ) {
				continue;
			}

			if ( in_array( true, $result, true ) ) {
				++$summary['products'];
			}
			$summary['amount_fields']  += $result['amount_field'] ? 1 : 0;
			$summary['promotions_off'] += $result['promotion_off'] ? 1 : 0;
			if ( $result['promotion_off'] ) {
				$summary['promotions_off_ids'][] = $product_id;
			}
			$summary['prepaid'] += $result['prepaid'] ? 1 : 0;
			if ( $result['kept_on_wpc'] ) {
				$summary['kept_on_wpc'][] = $product_id;
			}
		}

		update_option( self::SUMMARY_OPTION, $summary, false );

		// Products were changed without a WooCommerce save, so the conversion offer would not
		// notice that gift cards on Leat's amount field can now move to the Leat gift card type.
		$this->conversion->forget_counts();

		// Only a clean run is done; a partial one retries later, keeping the old rules meanwhile.
		if ( empty( $summary['failed'] ) ) {
			update_option( self::OPTION, 'done', true );
		}

		$this->logger->info( 'Moved Leat products off WPC Name Your Price.', $summary );
	}

	/**
	 * Migrate one product.
	 *
	 * @param int $product_id Product ID.
	 * @return array{amount_field:bool,kept_on_wpc:bool,promotion_off:bool,prepaid:bool,converted_promotion_off:bool}|null Null when skipped.
	 * @throws \RuntimeException When the installed WPC version can't be read.
	 */
	public function migrate_product( int $product_id ): ?array {
		$product = wc_get_product( $product_id );
		if ( ! $product || '' !== get_post_meta( $product_id, self::BACKUP_META, true ) ) {
			return null;
		}

		if ( $product->is_type( WCProducts::GIFTCARD_TYPE ) ) {
			return $this->migrate_converted_giftcard( $product_id );
		}

		if ( ! $product->is_type( 'simple' ) ) {
			return null;
		}

		$result       = self::result();
		$leat_amounts = get_post_meta( $product_id, CustomAmountService::META_KEY, true );
		$backup       = array(
			'woonp_status'                     => (string) get_post_meta( $product_id, '_woonp_status', true ),
			'amounts'                          => $leat_amounts,
			'_leat_giftcard_use_regular_price' => (string) get_post_meta( $product_id, '_leat_giftcard_use_regular_price', true ),
			'_leat_voucher_use_regular_price'  => (string) get_post_meta( $product_id, '_leat_voucher_use_regular_price', true ),
			'migrated_at'                      => time(),
		);

		if ( ! empty( $leat_amounts ) ) {
			// Already on a Leat amount field: it keeps its amounts, and WPC stays off it.
			update_post_meta( $product_id, '_woonp_status', 'disable' );
			$result['amount_field'] = true;
		} else {
			if ( ! method_exists( 'WoonpCore', 'is_valid_product' ) || ! method_exists( 'WPCleverWoonp', 'get_values' ) ) { // @phpstan-ignore-line -- WPC's classes, checked because WPC versions differ.
				throw new \RuntimeException( 'This version of WPC Name Your Price is not supported by the migration.' );
			}

			if ( \WoonpCore::is_valid_product( $product ) ) { // @phpstan-ignore-line -- WPC's class; maybe_run() only runs with WPC loaded.
				$amounts = self::map( $this->wpc_settings( $product_id ) );
				if ( null !== $amounts ) {
					update_post_meta( $product_id, CustomAmountService::META_KEY, $amounts->to_array() );
					update_post_meta( $product_id, '_woonp_status', 'disable' );
					$result['amount_field'] = true;
				} else {
					// Nothing maps: WPC keeps driving it, and the pinned valuation below still holds.
					$result['kept_on_wpc'] = true;
					$backup['kept_on_wpc'] = true;
				}
			}
		}

		foreach ( array( '_leat_giftcard_use_regular_price', '_leat_voucher_use_regular_price' ) as $key ) {
			if ( 'yes' === $backup[ $key ] ) {
				update_post_meta( $product_id, $key, 'no' );
				$result['promotion_off'] = true;
			}
		}

		if ( 'yes' === get_post_meta( $product_id, '_leat_is_prepaid_product', true ) ) {
			update_post_meta( $product_id, self::PREPAID_AFTER_DISCOUNTS, 'yes' );
			$result['prepaid'] = true;
		}

		update_post_meta( $product_id, self::BACKUP_META, $backup );
		wc_delete_product_transients( $product_id );

		$this->logger->info( 'Moved product off WPC Name Your Price.', array_merge( array( 'product_id' => $product_id ), $result ) );

		return $result;
	}

	/**
	 * Pin a Leat gift card product converted from a promotional simple gift card.
	 *
	 * A line bought before the conversion is valued by the settings the product had then
	 * (GiftcardProductConversion::BACKUP_META). While WPC was active those lines were funded
	 * with what was paid even though the product was promotional, so the promotional setting
	 * kept for them is turned off. The Leat gift card's own amounts are left as they are.
	 *
	 * @param int $product_id Product ID.
	 * @return array{amount_field:bool,kept_on_wpc:bool,promotion_off:bool,prepaid:bool,converted_promotion_off:bool}|null Null when there is nothing to pin.
	 */
	private function migrate_converted_giftcard( int $product_id ): ?array {
		$converted_from = get_post_meta( $product_id, GiftcardProductConversion::BACKUP_META, true );
		// A converted variable product was never valued as a customer-entered amount.
		if ( ! is_array( $converted_from ) || 'simple' !== ( $converted_from['type'] ?? '' ) || 'yes' !== ( $converted_from['use_regular_price'] ?? '' ) ) {
			return null;
		}

		$converted_from['use_regular_price'] = 'no';
		update_post_meta( $product_id, GiftcardProductConversion::BACKUP_META, $converted_from );
		update_post_meta(
			$product_id,
			self::BACKUP_META,
			array(
				'converted_use_regular_price' => 'yes',
				'migrated_at'                 => time(),
			)
		);
		wc_delete_product_transients( $product_id );

		$result                            = self::result();
		$result['converted_promotion_off'] = true;

		$this->logger->info( 'Moved product off WPC Name Your Price.', array_merge( array( 'product_id' => $product_id ), $result ) );

		return $result;
	}

	/**
	 * What migrating one product changed; nothing yet.
	 *
	 * @return array{amount_field:bool,kept_on_wpc:bool,promotion_off:bool,prepaid:bool,converted_promotion_off:bool}
	 */
	private static function result(): array {
		return array(
			'amount_field'            => false,
			'kept_on_wpc'             => false,
			'promotion_off'           => false,
			'prepaid'                 => false,
			'converted_promotion_off' => false,
		);
	}

	/**
	 * The WPC settings that apply to a product, as WPC itself resolves them.
	 *
	 * @param int $product_id Product ID.
	 * @return array{type:string,min:string,max:string,step:string,values:int[]}
	 * @throws \RuntimeException When the installed WPC version can't be read.
	 */
	private function wpc_settings( int $product_id ): array {
		$status = (string) get_post_meta( $product_id, '_woonp_status', true );

		if ( 'overwrite' === $status ) {
			$settings = array(
				'type'   => (string) get_post_meta( $product_id, '_woonp_type', true ),
				'min'    => (string) get_post_meta( $product_id, '_woonp_min', true ),
				'max'    => (string) get_post_meta( $product_id, '_woonp_max', true ),
				'step'   => (string) get_post_meta( $product_id, '_woonp_step', true ),
				'values' => (string) get_post_meta( $product_id, '_woonp_values', true ),
			);
		} else {
			if ( ! method_exists( 'WoonpHelper', 'get_setting' ) ) { // @phpstan-ignore-line -- WPC's class, checked because WPC versions differ.
				throw new \RuntimeException( 'WPC Name Your Price settings could not be read.' );
			}
			$get      = static fn( string $key, string $fallback = '' ): string => (string) \WoonpHelper::get_setting( $key, $fallback ); // @phpstan-ignore-line -- WPC's class, only loaded with WPC.
			$settings = array(
				'type'   => $get( 'type', 'default' ),
				'min'    => $get( 'min' ),
				'max'    => $get( 'max' ),
				'step'   => $get( 'step' ),
				'values' => $get( 'values' ),
			);
		}

		$settings['values'] = 'select' === $settings['type']
			? array_map( static fn( $value ) => (int) ( $value['value'] ?? 0 ), (array) \WPCleverWoonp::get_values( $settings['values'] ) ) // @phpstan-ignore-line -- WPC's class, only loaded with WPC.
			: array();

		return $settings;
	}

	/**
	 * IDs of gift card, prepaid and voucher products (migrate_product() skips all but simple ones and converted gift cards).
	 *
	 * @return int[]
	 */
	private function product_ids(): array {
		$ids = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => CustomAmountService::leat_products_meta_query(), // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- One-time; Leat products are few.
			)
		);

		return array_map( 'intval', $ids );
	}

	/**
	 * Take the migration lock; a lock older than five minutes is stale.
	 *
	 * @return bool
	 */
	private function lock(): bool {
		if ( add_option( self::LOCK_OPTION, time(), '', false ) ) {
			return true;
		}

		if ( time() - (int) get_option( self::LOCK_OPTION ) > 300 ) {
			delete_option( self::LOCK_OPTION );
			return add_option( self::LOCK_OPTION, time(), '', false );
		}

		return false;
	}

	/**
	 * Tell the admin what changed, until dismissed.
	 *
	 * @return void
	 */
	public function render_notice(): void {
		$summary = get_option( self::SUMMARY_OPTION );
		if ( ! is_array( $summary ) || ! empty( $summary['dismissed'] ) || ! current_user_can( 'edit_products' ) ) {
			return;
		}

		$failed = array_map( 'intval', (array) ( $summary['failed'] ?? array() ) );
		if ( empty( $summary['products'] ) && empty( $failed ) ) {
			return;
		}

		echo '<div class="notice ' . ( empty( $failed ) ? 'notice-info' : 'notice-warning' ) . '"><p><strong>'
			. ( empty( $failed ) ? esc_html__( 'Leat no longer needs WPC Name Your Price.', 'leat-crm' ) : esc_html__( 'Leat could not finish moving off WPC Name Your Price.', 'leat-crm' ) )
			. '</strong> ';
		if ( ! empty( $summary['products'] ) ) {
			echo esc_html(
				sprintf(
					/* translators: %d: number of products */
					_n(
						'Gift card, prepaid and voucher products now use Leat\'s own amount field. %d product was moved over and values its cards and top-ups exactly as before.',
						'Gift card, prepaid and voucher products now use Leat\'s own amount field. %d products were moved over and value their cards and top-ups exactly as before.',
						(int) $summary['products'],
						'leat-crm'
					),
					(int) $summary['products']
				)
			) . ' ';
		}
		if ( ! empty( $summary['promotions_off_ids'] ) ) {
			echo esc_html(
				sprintf(
					/* translators: %s: comma-separated product IDs */
					__( 'While WPC was active these promotional products were funded with what was paid, so their "Enable Sale Price" setting was turned off to keep that: %s. Turn it back on if you want them funded at the regular price.', 'leat-crm' ),
					implode( ', ', array_map( 'intval', $summary['promotions_off_ids'] ) )
				)
			) . ' ';
		}
		if ( ! empty( $summary['kept_on_wpc'] ) ) {
			echo esc_html(
				sprintf(
					/* translators: %s: comma-separated product IDs */
					__( 'These products still take their amount from WPC Name Your Price because their settings could not be copied: %s. Set up "Customer enters an amount" on them before removing WPC.', 'leat-crm' ),
					implode( ', ', array_map( 'intval', $summary['kept_on_wpc'] ) )
				)
			) . ' ';
		}
		if ( ! empty( $failed ) ) {
			// Deactivating WPC now would value these products by the new rules before they are pinned.
			echo esc_html(
				sprintf(
					/* translators: %s: comma-separated product IDs */
					__( 'These products could not be moved yet and keep working exactly as before: %s. Leat tries again every hour; keep WPC Name Your Price active until then.', 'leat-crm' ),
					implode( ', ', $failed )
				)
			) . ' ';
		} elseif ( empty( $summary['kept_on_wpc'] ) ) {
			echo esc_html__( 'If you don\'t use WPC Name Your Price for other products, you can deactivate it.', 'leat-crm' ) . ' ';
		}
		echo '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=leat_wpc_migration_dismiss' ), 'leat_wpc_migration_dismiss' ) ) . '">' . esc_html__( 'Dismiss', 'leat-crm' ) . '</a></p></div>';
	}

	/**
	 * Hide the notice.
	 *
	 * @return void
	 */
	public function dismiss_notice(): void {
		if ( ! current_user_can( 'edit_products' ) ) {
			wp_die( esc_html__( 'You are not allowed to edit products.', 'leat-crm' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'leat_wpc_migration_dismiss' );

		$summary = get_option( self::SUMMARY_OPTION );
		if ( is_array( $summary ) ) {
			$summary['dismissed'] = true;
			update_option( self::SUMMARY_OPTION, $summary, false );
		}

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url() );
		exit;
	}
}
