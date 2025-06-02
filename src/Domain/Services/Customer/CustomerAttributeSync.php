<?php

namespace Leat\Domain\Services\Customer;

use Leat\Infrastructure\Repositories\LeatContactRepository;
use Leat\Utils\Logger;

/**
 * Handles synchronization of customer attributes during login/logout events.
 *
 * @package Leat\Domain\Services\Customer
 */
class CustomerAttributeSync {

	/**
	 * @var LeatContactRepository
	 */
	private $contact_repository;

	/**
	 * @var Logger
	 */
	private $logger;

	/**
	 * Constructor.
	 *
	 * @param LeatContactRepository $contact_repository
	 */
	public function __construct( LeatContactRepository $contact_repository ) {
		$this->contact_repository = $contact_repository;
		$this->logger             = new Logger();
	}

	/**
	 * Initialize the service and register hooks.
	 */
	public function init(): void {
		add_action( 'profile_update', [ $this, 'sync_on_profile_update' ], 10, 2 );
		add_action( 'wp_login', [ $this, 'sync_on_login' ], 10, 2 );
		add_action( 'wp_logout', [ $this, 'sync_on_logout' ] );
	}

	/**
	 * Sync user attributes when profile is updated.
	 *
	 * @param int      $user_id       User ID.
	 * @param \WP_User $old_user_data Old user data.
	 */
	public function sync_on_profile_update( $user_id, $old_user_data ): void {
		$uuid = get_user_meta( $user_id, 'leat_uuid', true );

		if ( ! $uuid ) {
			$this->logger->info( 'No Leat UUID found for user, skipping sync', [ 'user_id' => $user_id ] );
			return;
		}

		$this->logger->info(
			'Syncing user attributes on profile update',
			[
				'user_id' => $user_id,
				'uuid'    => $uuid,
			]
		);

		$this->contact_repository->update_with_user_attributes( $uuid, $user_id );
	}

	/**
	 * Sync user attributes and update last login on login.
	 *
	 * @param string   $user_login Username.
	 * @param \WP_User $user       User object.
	 */
	public function sync_on_login( $user_login, $user ): void {
		try {
			$user_id = $user->ID;

			// Update last login time
			update_user_meta( $user_id, 'leat_last_login', current_time( 'mysql' ) );

			$uuid = get_user_meta( $user_id, 'leat_uuid', true );

			if ( ! $uuid ) {
				$this->logger->info( 'No Leat UUID found for user, skipping sync', [ 'user_id' => $user_id ] );

				return;
			}

			$this->logger->info(
				'Syncing user attributes on login',
				[
					'user_id' => $user_id,
					'uuid'    => $uuid,
				],
				true
			);

			$this->contact_repository->update_with_user_attributes( $uuid, $user_id );
		} catch ( \Throwable $th ) {
			$this->logger->error( 'Error syncing attributes on login: ' . $th->getMessage() );
		}
	}

	public function sync_on_logout(): void {
		try {
			$user_id = get_current_user_id();

			if ( ! $user_id ) {
				return;
			}

			$contact = $this->contact_repository->get_by_wp_id( $user_id, false );

			if ( ! $contact ) {
				return;
			}

			$uuid = $contact['uuid'];

			$this->contact_repository->update_with_user_attributes( $uuid, $user_id );
		} catch ( \Throwable $th ) {
			$this->logger->error( 'Error syncing attributes on logout: ' . $th->getMessage() );
		}
	}
}
