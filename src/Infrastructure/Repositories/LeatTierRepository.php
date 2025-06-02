<?php

namespace Leat\Infrastructure\Repositories;

use Leat\Domain\Services\ApiService;
use Leat\Domain\Interfaces\LeatTierRepositoryInterface;
use Piggy\Api\Models\Tiers\Tier;

/**
 * Class LeatGiftcardRepository
 *
 * Leat-specific implementation for gift card data access.
 *
 * @package Leat\Infrastructure\Repositories
 */
class LeatTierRepository implements LeatTierRepositoryInterface {

	/**
	 * Leat connection instance.
	 *
	 * @var ApiService
	 */
	private ApiService $api_service;

	/**
	 * Constructor.
	 *
	 * @param ApiService $api_service The Leat API service instance.
	 */
	public function __construct( ApiService $api_service ) {
		$this->api_service = $api_service;
	}

	public function list(): ?array {
		try {
			$client = $this->api_service->init_client();

			if ( ! $client ) {

				return null;
			}

			$tiers = Tier::list();

			return $tiers;
		} catch ( \Exception $e ) {
			$this->api_service->log_exception( $e, 'Error finding tiers' );

			return null;
		}
	}

	public function get_by_contact_uuid( string $contact_uuid ): ?Tier {
		try {
			$client = $this->api_service->init_client();

			if ( ! $client ) {
				return null;
			}

			$tier = Tier::findBy( $contact_uuid );

			return $tier;
		} catch ( \Exception $e ) {
			$this->api_service->log_exception( $e, 'Error finding tier by contact UUID' );

			return null;
		}
	}
}
