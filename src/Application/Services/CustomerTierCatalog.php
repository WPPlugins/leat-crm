<?php
/**
 * The tiers the Customers list filters by.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\Interfaces\LeatTierRepositoryInterface;

/**
 * The program's tiers for the Customers list tabs, also while Leat cannot be reached.
 *
 * Reads the tier list through LeatTierRepository (cached by it for five minutes). The last list
 * that loaded is kept, so the tabs and tier names still show during an outage. After a failed
 * read the list does not ask Leat again for a short while, so an outage does not make every list
 * load wait for a timeout.
 */
class CustomerTierCatalog {

	/**
	 * Option: the last tier list that loaded.
	 */
	public const KNOWN_TIERS_OPTION = 'leat_customers_known_tiers';

	/**
	 * Transient set after a failed read, to skip Leat for a while.
	 */
	public const UNREACHABLE_TRANSIENT = 'leat_customers_tiers_unreachable';

	/**
	 * How long to skip Leat after a failed read.
	 */
	private const UNREACHABLE_TTL = 120;

	/**
	 * Tier repository.
	 *
	 * @var LeatTierRepositoryInterface
	 */
	private LeatTierRepositoryInterface $tier_repository;

	/**
	 * Constructor.
	 *
	 * @param LeatTierRepositoryInterface $tier_repository Tier repository.
	 */
	public function __construct( LeatTierRepositoryInterface $tier_repository ) {
		$this->tier_repository = $tier_repository;
	}

	/**
	 * The tiers, lowest position first, and whether Leat answered.
	 *
	 * @return array{tiers: list<array{uuid: string, name: string, position: int}>, available: bool}
	 */
	public function get(): array {
		if ( false === get_transient( self::UNREACHABLE_TRANSIENT ) ) {
			$listed = $this->tier_repository->list();

			if ( is_array( $listed ) ) {
				$tiers = self::normalize( $listed );
				if ( get_option( self::KNOWN_TIERS_OPTION ) !== $tiers ) {
					update_option( self::KNOWN_TIERS_OPTION, $tiers, false );
				}

				return array(
					'tiers'     => $tiers,
					'available' => true,
				);
			}

			set_transient( self::UNREACHABLE_TRANSIENT, '1', self::UNREACHABLE_TTL );
		}

		$known = get_option( self::KNOWN_TIERS_OPTION, array() );

		return array(
			'tiers'     => is_array( $known ) ? self::normalize( $known ) : array(),
			'available' => false,
		);
	}

	/**
	 * Tiers as UUID, name and position, ordered by position.
	 *
	 * Accepts both the formatted tiers (`id`) and the stored list (`uuid`).
	 *
	 * @param array $tiers Tiers.
	 * @return list<array{uuid: string, name: string, position: int}>
	 */
	public static function normalize( array $tiers ): array {
		$result = array();
		foreach ( $tiers as $tier ) {
			if ( ! is_array( $tier ) ) {
				continue;
			}
			$uuid = (string) ( $tier['uuid'] ?? $tier['id'] ?? '' );
			if ( '' === $uuid ) {
				continue;
			}
			$result[] = array(
				'uuid'     => $uuid,
				'name'     => (string) ( $tier['name'] ?? '' ),
				'position' => (int) ( $tier['position'] ?? 0 ),
			);
		}

		usort(
			$result,
			static function ( array $a, array $b ): int {
				return $a['position'] <=> $b['position'];
			}
		);

		return $result;
	}
}
