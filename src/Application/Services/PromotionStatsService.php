<?php
/**
 * Promotion stats service.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\Interfaces\LeatVoucherRepositoryInterface;
use Leat\Domain\Interfaces\PromotionSalesRepositoryInterface;

/**
 * Read-only figures for one promotion: vouchers issued, available and used, redemptions, sales
 * from local orders, and a paginated list of voucher codes.
 *
 * Nothing here runs on page load. The admin asks for a promotion's stats when the merchant opens
 * it; they are cached in a short transient together with the time they were fetched, and a
 * refresh skips the cache. When Leat cannot be read nothing is cached and null is returned.
 */
class PromotionStatsService {

	public const CACHE_TTL = 300;

	public const MAX_PER_PAGE = 100;

	/**
	 * Vouchers scanned to add up redemptions of a multi-use promotion: pages of 250.
	 */
	public const REDEMPTION_SCAN_PAGES = 4;

	private const SCAN_PAGE_SIZE = 250;

	/**
	 * Voucher statuses Leat reports, each counted on its own.
	 */
	private const STATUSES = array( 'ACTIVE', 'REDEEMED', 'EXPIRED', 'DEACTIVATED' );

	/**
	 * Leat vouchers.
	 *
	 * @var LeatVoucherRepositoryInterface
	 */
	private LeatVoucherRepositoryInterface $vouchers;

	/**
	 * Local order sales.
	 *
	 * @var PromotionSalesRepositoryInterface
	 */
	private PromotionSalesRepositoryInterface $sales;

	/**
	 * Constructor.
	 *
	 * @param LeatVoucherRepositoryInterface    $vouchers Leat vouchers.
	 * @param PromotionSalesRepositoryInterface $sales    Local order sales.
	 */
	public function __construct( LeatVoucherRepositoryInterface $vouchers, PromotionSalesRepositoryInterface $sales ) {
		$this->vouchers = $vouchers;
		$this->sales    = $sales;
	}

	/**
	 * Stats of a promotion, from the cache when it is there.
	 *
	 * @param string   $promotion_uuid         Leat promotion UUID.
	 * @param int|null $redemptions_per_voucher How often one voucher can be redeemed, when known.
	 * @param bool     $refresh                Skip the cache.
	 * @return array<string,mixed>|null Null when Leat could not be read.
	 */
	public function get_stats( string $promotion_uuid, ?int $redemptions_per_voucher, bool $refresh = false ): ?array {
		$key = $this->stats_key( $promotion_uuid );

		if ( ! $refresh ) {
			$cached = get_transient( $key );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$total = $this->count( $promotion_uuid, null );
		if ( null === $total ) {
			return null;
		}

		$counts = array();
		foreach ( self::STATUSES as $status ) {
			$count = $this->count( $promotion_uuid, $status );
			if ( null === $count ) {
				return null;
			}
			$counts[ $status ] = $count;
		}

		$redemptions = $this->redemptions( $promotion_uuid, $counts['REDEEMED'], $total, $redemptions_per_voucher );
		if ( null === $redemptions ) {
			return null;
		}

		$sales = $this->sales->get_sales( $promotion_uuid );

		$stats = array(
			'promotion_uuid'    => $promotion_uuid,
			'fetched_at'        => time(),
			'vouchers'          => array(
				'issued'      => $total,
				'available'   => $counts['ACTIVE'],
				'used'        => $counts['REDEEMED'],
				'expired'     => $counts['EXPIRED'],
				'deactivated' => $counts['DEACTIVATED'],
			),
			'redemptions'       => $redemptions['count'],
			'redemptions_exact' => $redemptions['exact'],
			'sales'             => array(
				'orders'    => $sales['orders'],
				'totals'    => (object) $sales['totals'],
				'truncated' => $sales['truncated'],
			),
		);

		set_transient( $key, $stats, self::CACHE_TTL );

		return $stats;
	}

	/**
	 * One page of a promotion's voucher codes, from the cache when it is there.
	 *
	 * @param string $promotion_uuid Leat promotion UUID.
	 * @param int    $page           Page, from 1.
	 * @param int    $per_page       Vouchers per page.
	 * @param bool   $refresh        Skip the cache.
	 * @return array<string,mixed>|null Null when Leat could not be read.
	 */
	public function get_vouchers( string $promotion_uuid, int $page, int $per_page, bool $refresh = false ): ?array {
		$page     = max( 1, $page );
		$per_page = max( 1, min( self::MAX_PER_PAGE, $per_page ) );
		$key      = 'leat_promo_vouchers_' . md5( $promotion_uuid . '|' . $page . '|' . $per_page );

		if ( ! $refresh ) {
			$cached = get_transient( $key );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$result = $this->vouchers->get_promotion_voucher_page( $promotion_uuid, $page, $per_page, null );
		if ( null === $result ) {
			return null;
		}

		$list = array(
			'fetched_at' => time(),
			'items'      => $result['items'],
			'total'      => $result['total'],
			'page'       => $page,
			'per_page'   => $per_page,
			'last_page'  => $result['last_page'],
		);

		set_transient( $key, $list, self::CACHE_TTL );

		return $list;
	}

	/**
	 * Redemptions of a promotion.
	 *
	 * A single-use promotion has exactly one redemption per redeemed voucher. Otherwise the
	 * `times_redeemed` of the vouchers are added up, over at most REDEMPTION_SCAN_PAGES pages; past
	 * that the figure is a lower bound.
	 *
	 * @param string   $promotion_uuid         Leat promotion UUID.
	 * @param int      $redeemed               Vouchers with the REDEEMED status.
	 * @param int      $total                  All vouchers.
	 * @param int|null $redemptions_per_voucher How often one voucher can be redeemed, when known.
	 * @return array{count:int, exact:bool}|null
	 */
	private function redemptions( string $promotion_uuid, int $redeemed, int $total, ?int $redemptions_per_voucher ): ?array {
		if ( 1 === $redemptions_per_voucher || 0 === $total ) {
			return array(
				'count' => $redeemed,
				'exact' => true,
			);
		}

		$sum   = 0;
		$last  = 1;
		$limit = self::REDEMPTION_SCAN_PAGES;

		for ( $page = 1; $page <= $limit && $page <= $last; $page++ ) {
			$result = $this->vouchers->get_promotion_voucher_page( $promotion_uuid, $page, self::SCAN_PAGE_SIZE, null );
			if ( null === $result ) {
				return null;
			}

			$last = $result['last_page'];
			foreach ( $result['items'] as $voucher ) {
				$sum += (int) ( $voucher['times_redeemed'] ?? 0 );
			}
		}

		return array(
			'count' => max( $sum, $redeemed ),
			'exact' => $last <= self::REDEMPTION_SCAN_PAGES,
		);
	}

	/**
	 * Count a promotion's vouchers, optionally of one status.
	 *
	 * @param string      $promotion_uuid Leat promotion UUID.
	 * @param string|null $status         Status, or null for all.
	 * @return int|null
	 */
	private function count( string $promotion_uuid, ?string $status ): ?int {
		$result = $this->vouchers->get_promotion_voucher_page( $promotion_uuid, 1, 1, $status );

		return null === $result ? null : $result['total'];
	}

	/**
	 * Transient key of a promotion's stats.
	 *
	 * @param string $promotion_uuid Leat promotion UUID.
	 * @return string
	 */
	private function stats_key( string $promotion_uuid ): string {
		return 'leat_promo_stats_' . md5( $promotion_uuid );
	}
}
