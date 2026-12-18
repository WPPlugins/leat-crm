<?php
/**
 * Gift card and prepaid overviews of the Leat admin.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\Interfaces\GiftcardOverviewRepositoryInterface as Repo;
use Leat\Domain\Interfaces\LeatGiftcardRepositoryInterface;
use Leat\Domain\ValueObjects\GiftcardAmounts;
use Leat\Infrastructure\Constants\WCOrders;
use Leat\Infrastructure\Constants\WCProducts;

/**
 * Read-only figures about the gift cards and prepaid top-ups this store sold.
 *
 * Everything comes from the orders. The only Leat call is balance(), made on demand for one card.
 * The KPIs and the product list are cached per period; the paged lists are read live.
 */
class GiftcardOverviewService {

	/**
	 * Cache lifetime of the KPIs, in seconds.
	 */
	public const CACHE_TTL = 3600;

	/**
	 * Option holding the cache version; bumped when a card is created, sent or withdrawn.
	 */
	public const VERSION_OPTION = 'leat_giftcard_overview_version';

	/**
	 * Most products listed.
	 */
	public const PRODUCT_LIMIT = 200;

	/**
	 * Largest page of cards or top-ups.
	 */
	public const MAX_PER_PAGE = 100;

	/**
	 * Transient prefix.
	 */
	private const CACHE_PREFIX = 'leat_giftcard_overview_';

	/**
	 * Cache shape; bump to drop every cached summary when it changes.
	 */
	private const CACHE_SHAPE = '1';

	/**
	 * Meta key prefixes whose change moves a figure.
	 */
	private const WATCHED_PREFIXES = array(
		'_leat_giftcard_uuid_',
		'_leat_giftcard_withdrawn_',
		'_leat_giftcard_email_sent_',
		'_leat_giftcard_amount_issued_',
		'_leat_prepaid_transaction_uuid_',
		'_leat_prepaid_transaction_reversed_',
		'_leat_prepaid_transaction_attempt_',
	);

	/**
	 * Read model.
	 *
	 * @var Repo
	 */
	private Repo $data;

	/**
	 * Leat gift cards, for the on-demand balance.
	 *
	 * @var LeatGiftcardRepositoryInterface
	 */
	private LeatGiftcardRepositoryInterface $giftcards;

	/**
	 * Constructor.
	 *
	 * @param Repo                            $data      Read model.
	 * @param LeatGiftcardRepositoryInterface $giftcards Leat gift cards.
	 */
	public function __construct( Repo $data, LeatGiftcardRepositoryInterface $giftcards ) {
		$this->data      = $data;
		$this->giftcards = $giftcards;
	}

	/**
	 * Bumps the cache version when a watched order-item meta key changes.
	 *
	 * Hooked to the `added_`, `updated_` and `deleted_order_item_meta` actions.
	 *
	 * @param mixed $meta_id    Meta ID (or IDs).
	 * @param mixed $object_id  Order item ID.
	 * @param mixed $meta_key   Meta key.
	 * @return void
	 */
	public function maybe_invalidate( $meta_id, $object_id, $meta_key = '' ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		if ( ! is_string( $meta_key ) ) {
			return;
		}

		foreach ( self::WATCHED_PREFIXES as $prefix ) {
			if ( 0 === strpos( $meta_key, $prefix ) ) {
				update_option( self::VERSION_OPTION, (string) ( (int) get_option( self::VERSION_OPTION, '0' ) + 1 ), false );
				return;
			}
		}
	}

	/**
	 * The KPIs of a period and the product list, from the cache when it is there.
	 *
	 * @param string $start   First day, Y-m-d.
	 * @param string $end     Last day, Y-m-d.
	 * @param bool   $refresh Recompute even when cached.
	 * @return array<string,mixed>
	 */
	public function get_summary( string $start, string $end, bool $refresh = false ): array {
		$timezone = wp_timezone();
		$key      = $this->cache_key( $start, $end, $timezone );

		if ( ! $refresh ) {
			$cached = get_transient( $key );
			if ( is_array( $cached ) ) {
				$cached['cached'] = true;
				return $cached;
			}
		}

		$summary = $this->compute( $start, $end, $timezone );
		set_transient( $key, $summary, self::CACHE_TTL );
		$summary['cached'] = false;

		return $summary;
	}

	/**
	 * Compute the KPIs and the product list.
	 *
	 * @param string        $start    First day, Y-m-d.
	 * @param string        $end      Last day, Y-m-d.
	 * @param \DateTimeZone $timezone The store's timezone.
	 * @return array<string,mixed>
	 */
	public function compute( string $start, string $end, \DateTimeZone $timezone ): array {
		list( $from, $to ) = self::bounds( $start, $end, $timezone );

		$calculator = new GiftcardOverviewCalculator();
		$this->data->each_unit_batch(
			Repo::KIND_GIFT_CARD,
			$from,
			$to,
			static function ( array $units ) use ( $calculator ) {
				foreach ( $units as $unit ) {
					$calculator->add_gift_card( GiftcardOverviewCalculator::gift_card( $unit ) );
				}
			}
		);
		$this->data->each_unit_batch(
			Repo::KIND_PREPAID,
			$from,
			$to,
			static function ( array $units ) use ( $calculator ) {
				foreach ( $units as $unit ) {
					$calculator->add_prepaid( GiftcardOverviewCalculator::prepaid( $unit ) );
				}
			}
		);

		return array(
			'start'        => $start,
			'end'          => $end,
			'gift_cards'   => $calculator->gift_card_totals(),
			'prepaid'      => $calculator->prepaid_totals(),
			'products'     => $this->products(),
			'currency'     => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : '',
			'generated_at' => gmdate( 'c' ),
		);
	}

	/**
	 * One page of issued gift cards.
	 *
	 * @param string $start    First day, Y-m-d; '' with $end for all time.
	 * @param string $end      Last day, Y-m-d.
	 * @param string $search   Search text.
	 * @param int    $page     One-based page.
	 * @param int    $per_page Page size.
	 * @return array{items:list<array<string,mixed>>,total:int,page:int,per_page:int}
	 */
	public function get_gift_cards( string $start, string $end, string $search, int $page, int $per_page ): array {
		return $this->page( Repo::KIND_GIFT_CARD, $start, $end, $search, $page, $per_page );
	}

	/**
	 * One page of prepaid top-ups.
	 *
	 * @param string $start    First day, Y-m-d.
	 * @param string $end      Last day, Y-m-d.
	 * @param string $search   Search text.
	 * @param int    $page     One-based page.
	 * @param int    $per_page Page size.
	 * @return array{items:list<array<string,mixed>>,total:int,page:int,per_page:int}
	 */
	public function get_prepaid( string $start, string $end, string $search, int $page, int $per_page ): array {
		return $this->page( Repo::KIND_PREPAID, $start, $end, $search, $page, $per_page );
	}

	/**
	 * The current balance of a card, asked of Leat on demand.
	 *
	 * @param string $uuid Card UUID.
	 * @return int|null Cents; null when Leat couldn't be read.
	 * @throws \InvalidArgumentException When this store didn't issue the card.
	 */
	public function balance( string $uuid ): ?int {
		// Only cards this store issued: the route must not become a way to probe any card UUID.
		if ( ! $this->data->gift_card_exists( $uuid ) ) {
			throw new \InvalidArgumentException( 'Unknown gift card.' );
		}

		return $this->giftcards->get_balance_in_cents( $uuid );
	}

	/**
	 * Gift card and prepaid products with their amounts and how many units were issued.
	 *
	 * @return list<array<string,mixed>>
	 */
	public function products(): array {
		$issued  = $this->data->get_product_unit_counts( Repo::KIND_GIFT_CARD );
		$topups  = $this->data->get_product_unit_counts( Repo::KIND_PREPAID );
		$rows    = array();
		$listed  = array();
		$sources = array(
			'leat_giftcard'   => $this->leat_gift_card_product_ids(),
			'legacy_giftcard' => $this->legacy_gift_card_product_ids(),
			'prepaid'         => $this->prepaid_product_ids(),
		);

		foreach ( $sources as $type => $ids ) {
			foreach ( $ids as $id ) {
				if ( isset( $listed[ $id ] ) ) {
					continue;
				}
				$product = wc_get_product( $id );
				if ( ! $product ) {
					continue;
				}
				$listed[ $id ] = true;

				$rows[] = array(
					'id'       => $id,
					'name'     => $product->get_name(),
					'type'     => $type,
					'status'   => $product->get_status(),
					'amounts'  => $this->amounts( $type, $product ),
					'units'    => 'prepaid' === $type ? ( $topups[ $id ] ?? 0 ) : ( $issued[ $id ] ?? 0 ),
					'edit_url' => (string) get_edit_post_link( $id, 'raw' ),
				);
			}
		}

		usort(
			$rows,
			static function ( array $a, array $b ): int {
				if ( $a['units'] !== $b['units'] ) {
					return $b['units'] <=> $a['units'];
				}

				return strcmp( $a['name'], $b['name'] );
			}
		);

		return $rows;
	}

	/**
	 * Transient key for a period on this site and timezone.
	 *
	 * @param string        $start    First day.
	 * @param string        $end      Last day.
	 * @param \DateTimeZone $timezone Timezone.
	 * @return string
	 */
	public function cache_key( string $start, string $end, \DateTimeZone $timezone ): string {
		$blog_id = function_exists( 'get_current_blog_id' ) ? get_current_blog_id() : 1;
		$version = (string) get_option( self::VERSION_OPTION, '0' );

		return self::CACHE_PREFIX . md5( implode( '|', array( self::CACHE_SHAPE, $version, $blog_id, $timezone->getName(), $start, $end ) ) );
	}

	/**
	 * First moment (included) and last (excluded) of a range of days, as UTC timestamps.
	 *
	 * @param string        $start    First day, Y-m-d.
	 * @param string        $end      Last day, Y-m-d.
	 * @param \DateTimeZone $timezone The store's timezone.
	 * @return array{0:int,1:int}
	 */
	public static function bounds( string $start, string $end, \DateTimeZone $timezone ): array {
		$first = new \DateTimeImmutable( $start . ' 00:00:00', $timezone );
		$last  = ( new \DateTimeImmutable( $end . ' 00:00:00', $timezone ) )->modify( '+1 day' );

		return array( $first->getTimestamp(), $last->getTimestamp() );
	}

	/**
	 * Read a page of units and shape it.
	 *
	 * @param string $kind     KIND_* constant.
	 * @param string $start    First day, Y-m-d.
	 * @param string $end      Last day, Y-m-d.
	 * @param string $search   Search text.
	 * @param int    $page     One-based page.
	 * @param int    $per_page Page size.
	 * @return array{items:list<array<string,mixed>>,total:int,page:int,per_page:int}
	 */
	private function page( string $kind, string $start, string $end, string $search, int $page, int $per_page ): array {
		$per_page = max( 1, min( self::MAX_PER_PAGE, $per_page ) );
		$page     = max( 1, $page );
		$from     = null;
		$to       = null;
		if ( '' !== $start && '' !== $end ) {
			list( $from, $to ) = self::bounds( $start, $end, wp_timezone() );
		}

		$total = $this->data->count_units( $kind, $from, $to, $search );
		$units = $total > 0 ? $this->data->get_units( $kind, $from, $to, $search, $per_page, ( $page - 1 ) * $per_page ) : array();
		$items = array();

		foreach ( $units as $unit ) {
			$item              = Repo::KIND_PREPAID === $kind ? GiftcardOverviewCalculator::prepaid( $unit ) : GiftcardOverviewCalculator::gift_card( $unit );
			$item['order_url'] = self::order_url( (int) $item['order_id'] );
			$items[]           = $item;
		}

		return array(
			'items'    => $items,
			'total'    => $total,
			'page'     => $page,
			'per_page' => $per_page,
		);
	}

	/**
	 * Where an order is edited.
	 *
	 * @param int $order_id Order ID.
	 * @return string
	 */
	private static function order_url( int $order_id ): string {
		if ( class_exists( \Automattic\WooCommerce\Utilities\OrderUtil::class ) && is_callable( array( \Automattic\WooCommerce\Utilities\OrderUtil::class, 'get_order_admin_edit_url' ) ) ) {
			return (string) \Automattic\WooCommerce\Utilities\OrderUtil::get_order_admin_edit_url( $order_id );
		}

		return admin_url( 'post.php?post=' . $order_id . '&action=edit' );
	}

	/**
	 * The amounts a product sells, for display.
	 *
	 * @param string      $type    leat_giftcard, legacy_giftcard or prepaid.
	 * @param \WC_Product $product Product.
	 * @return array{mode:string,amounts:int[],min:int,max:int,face:int}
	 */
	private function amounts( string $type, $product ): array {
		if ( 'leat_giftcard' === $type && is_callable( array( $product, 'get_amounts' ) ) ) {
			$amounts = $product->get_amounts();
			if ( $amounts instanceof GiftcardAmounts ) {
				$data = $amounts->to_array();

				return array(
					'mode'    => (string) $data['mode'],
					'amounts' => array_values( array_map( 'intval', (array) $data['amounts'] ) ),
					'min'     => (int) $data['min'],
					'max'     => (int) $data['max'],
					'face'    => (int) $data['face'],
				);
			}
		}

		$prices = array();
		if ( $product->is_type( 'variable' ) && is_callable( array( $product, 'get_variation_prices' ) ) ) {
			$variation_prices = $product->get_variation_prices();
			foreach ( (array) ( $variation_prices['price'] ?? array() ) as $price ) {
				$prices[] = (int) round( (float) $price * 100 );
			}
		} elseif ( '' !== (string) $product->get_price() ) {
			$prices[] = (int) round( (float) $product->get_price() * 100 );
		}
		$prices = array_values( array_unique( $prices ) );
		sort( $prices );

		return array(
			'mode'    => count( $prices ) > 1 ? GiftcardAmounts::MODE_PRESETS : GiftcardAmounts::MODE_FIXED,
			'amounts' => $prices,
			'min'     => 0,
			'max'     => 0,
			'face'    => 0,
		);
	}

	/**
	 * Leat gift card products.
	 *
	 * @return int[]
	 */
	private function leat_gift_card_product_ids(): array {
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'      => 'product',
					'post_status'    => array( 'publish', 'draft', 'private', 'pending' ),
					'posts_per_page' => self::PRODUCT_LIMIT,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- one query per cached summary.
					'tax_query'      => array(
						array(
							'taxonomy' => 'product_type',
							'field'    => 'slug',
							'terms'    => WCProducts::GIFTCARD_TYPE,
						),
					),
				)
			)
		);
	}

	/**
	 * Simple and variable products that issue gift cards through the legacy per-product program.
	 *
	 * @return int[]
	 */
	private function legacy_gift_card_product_ids(): array {
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'      => 'product',
					'post_status'    => array( 'publish', 'draft', 'private', 'pending' ),
					'posts_per_page' => self::PRODUCT_LIMIT,
					'fields'         => 'ids',
					'no_found_rows'  => true,
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one query per cached summary.
					'meta_query'     => array(
						array(
							'key'     => '_leat_giftcard_program_uuid',
							'value'   => '',
							'compare' => '!=',
						),
					),
				)
			)
		);
	}

	/**
	 * Products flagged as prepaid; a flagged variation counts as its parent.
	 *
	 * @return int[]
	 */
	private function prepaid_product_ids(): array {
		$ids = array();
		foreach (
			get_posts(
				array(
					'post_type'      => array( 'product', 'product_variation' ),
					'post_status'    => array( 'publish', 'draft', 'private', 'pending' ),
					'posts_per_page' => self::PRODUCT_LIMIT,
					'no_found_rows'  => true,
					// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- one query per cached summary.
					'meta_query'     => array(
						array(
							'key'   => WCOrders::IS_PREPAID_PRODUCT,
							'value' => 'yes',
						),
					),
				)
			) as $post
		) {
			$ids[] = 'product_variation' === $post->post_type ? (int) $post->post_parent : (int) $post->ID;
		}

		return array_values( array_unique( array_filter( $ids ) ) );
	}
}
