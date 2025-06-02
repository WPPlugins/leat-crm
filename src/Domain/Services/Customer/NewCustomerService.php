<?php

namespace Leat\Domain\Services\Customer;

use Leat\Infrastructure\Repositories\LeatContactRepository;
use Leat\Utils\Logger;

/**
 * Service for handling new customer setup and initialization.
 *
 * This service manages the complete setup process for new customers, including
 * contact creation, user attribute synchronization, and initial account credit allocation.
 */
class NewCustomerService {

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
		add_action( 'user_register', [ $this, 'handle_user_registration' ], 10, 1 );
		add_action( 'woocommerce_created_customer', [ $this, 'handle_woocommerce_customer_creation' ], 10, 1 );
	}

	/**
	 * Handle user registration.
	 *
	 * @param int $user_id The user ID.
	 */
	public function handle_user_registration( $user_id ): void {
		$this->logger->info( 'User registration hook triggered', [ 'user_id' => $user_id ], true );

		$this->create_or_update_contact( $user_id );
	}

	/**
	 * Handle WooCommerce customer creation.
	 *
	 * @param int $customer_id The customer ID.
	 */
	public function handle_woocommerce_customer_creation( $customer_id ): void {
		$this->logger->info( 'WooCommerce customer creation hook triggered', [ 'customer_id' => $customer_id ], true );

		$this->create_or_update_contact( $customer_id );
	}

	/**
	 * Create or update a contact in Leat.
	 *
	 * @param  int $user_id The WordPress user ID.
	 * @return array|null The contact data or null on failure.
	 */
	public function create_or_update_contact( $user_id ) {
		try {
			$user = get_userdata( $user_id );
			if ( ! $user ) {
				$this->logger->error( 'User not found', [ 'user_id' => $user_id ] );
				return null;
			}

			// Check if user already has a Leat UUID
			$existing_uuid = get_user_meta( $user_id, 'leat_uuid', true );

			if ( $existing_uuid ) {
				// Update existing contact
				$contact = $this->contact_repository->get_by_uuid( $existing_uuid );
				if ( $contact ) {
					$this->logger->info(
						'Updating existing contact',
						[
							'user_id' => $user_id,
							'uuid'    => $existing_uuid,
						]
					);

					// Update with user attributes
					$this->contact_repository->update_with_user_attributes( $existing_uuid, $user_id );

					return $contact;
				}
			}

			// Create new contact
			$this->logger->info(
				'Creating new contact',
				[
					'user_id' => $user_id,
					'email'   => $user->user_email,
				]
			);

			$contact = $this->contact_repository->find_or_create( $user->user_email );

			if ( $contact && isset( $contact['uuid'] ) ) {
				// Store UUID in user meta
				update_user_meta( $user_id, 'leat_uuid', $contact['uuid'] );

				// Update with user attributes
				$this->contact_repository->update_with_user_attributes( $contact['uuid'], $user_id );

				$this->logger->info(
					'Contact created successfully',
					[
						'user_id' => $user_id,
						'uuid'    => $contact['uuid'],
					]
				);

				return $contact;
			}

			return null;
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Error creating/updating contact: ' . $e->getMessage(),
				[
					'user_id' => $user_id,
					'trace'   => $e->getTraceAsString(),
				]
			);
			return null;
		}
	}

	/*
	 * Create a contact in Leat.
	 *
	 * @param string $email The contact email.
	 * @return array|null The contact data or null on failure.
	 */
	public function create_contact( $email ) {
		try {
			// Create new contact
			$this->logger->info(
				'Creating new contact',
				[
					'email' => $email,
				]
			);

			$contact = $this->contact_repository->create( $email );

			if ( $contact && isset( $contact['uuid'] ) ) {
				$this->logger->info(
					'Contact created successfully',
					[
						'uuid' => $contact['uuid'],
					]
				);

				return $contact;
			}

			return null;
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Error creating/updating contact: ' . $e->getMessage(),
				[
					'trace' => $e->getTraceAsString(),
				]
			);
			return null;
		}
	}

	/**
	 * Sync guest attributes from an order.
	 *
	 * @param  \WC_Order $order The order object.
	 * @param  string    $uuid  The contact UUID.
	 * @return bool True on success, false on failure.
	 */
	public function sync_guest_from_order( \WC_Order $order, string $uuid ): bool {
		try {
			return $this->contact_repository->update_with_guest_attributes( $uuid, $order );
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Error syncing guest attributes: ' . $e->getMessage(),
				[
					'order_id' => $order->get_id(),
					'uuid'     => $uuid,
				]
			);
			return false;
		}
	}

	/**
	 * Sync basic attributes from an order.
	 *
	 * @param  \WC_Order $order    The order object.
	 * @param  string    $uuid     The contact UUID.
	 * @param  bool      $is_guest Whether this is a guest order.
	 * @return bool True on success, false on failure.
	 */
	public function sync_basic_from_order( \WC_Order $order, string $uuid, bool $is_guest ): bool {
		try {
			return $this->contact_repository->update_with_basic_attributes_from_order( $uuid, $order, $is_guest );
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Error syncing basic attributes: ' . $e->getMessage(),
				[
					'order_id' => $order->get_id(),
					'uuid'     => $uuid,
					'is_guest' => $is_guest,
				]
			);
			return false;
		}
	}
}
