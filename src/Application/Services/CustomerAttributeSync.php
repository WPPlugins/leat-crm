<?php
/**
 * Customer attribute sync.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Infrastructure\Repositories\LeatContactRepository;
use Leat\Infrastructure\Services\ContactIdentityStore;
use Leat\Logger;
use Leat\Traits\LogsExceptions;

/**
 * Handles synchronization of customer attributes during login/logout events.
 *
 * @package Leat\Application\Services
 */
class CustomerAttributeSync {
	use LogsExceptions;

	/**
	 * The contact repository.
	 *
	 * @var LeatContactRepository
	 */
	private $contact_repository;

	/**
	 * The logger.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Subsite-scoped contact identity store.
	 *
	 * @var ContactIdentityStore
	 */
	private $identity_store;

	/**
	 * Constructor.
	 *
	 * @param Logger                $logger             The logger.
	 * @param LeatContactRepository $contact_repository The contact repository.
	 * @param ContactIdentityStore  $identity_store     Contact identity store.
	 */
	public function __construct( Logger $logger, LeatContactRepository $contact_repository, ContactIdentityStore $identity_store ) {
		$this->logger             = $logger;
		$this->contact_repository = $contact_repository;
		$this->identity_store     = $identity_store;
	}

	/**
	 * Initialize the service.
	 */
	public function init(): void {
		add_action( 'profile_update', array( $this, 'sync_on_profile_update' ), 10, 2 );
		add_action( 'wp_login', array( $this, 'sync_on_login' ), 10, 2 );
		add_action( 'wp_logout', array( $this, 'sync_on_logout' ) );
	}

	/**
	 * Sync user attributes when profile is updated.
	 *
	 * @param int $user_id User ID.
	 */
	public function sync_on_profile_update( $user_id ): void {
		// The change came from Leat; sending it back would only echo it.
		if ( ContactCustomerSync::is_applying() ) {
			return;
		}

		try {
			$uuid = $this->identity_store->get_cached_uuid( (int) $user_id );

			if ( ! $uuid ) {
				return;
			}

			$this->logger->info(
				'Syncing user attributes on profile update',
				array(
					'user_id' => $user_id,
					'uuid'    => $uuid,
				)
			);

			$this->contact_repository->update_with_user_attributes( $uuid, $user_id );
		} catch ( \Throwable $th ) {
			$this->log_exception( $th, 'Error syncing attributes on profile update' );
		}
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

			update_user_meta( $user_id, 'leat_last_login', current_time( 'mysql' ) );

			$uuid = $this->identity_store->get_cached_uuid( (int) $user_id );

			if ( ! $uuid ) {
				return;
			}

			$this->logger->info(
				'Syncing user attributes on login',
				array(
					'user_id' => $user_id,
					'uuid'    => $uuid,
				),
			);

			$this->contact_repository->update_with_user_attributes( $uuid, $user_id );
		} catch ( \Throwable $th ) {
			$this->log_exception( $th, 'Error syncing attributes on login' );
		}
	}

	/**
	 * Sync user attributes on logout.
	 */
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
			$this->log_exception( $th, 'Error syncing attributes on logout' );
		}
	}
}
