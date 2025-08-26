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

		/**
		 * Easy Login WooCommerce hooks
		 *
		 * @see https://wordpress.org/plugins/easy-login-woocommerce/
		 */
		add_action( 'xoo_el_user_created', [ $this, 'handle_easy_login_user_created' ], 10, 1 );
		add_action( 'xoo_el_after_user_register', [ $this, 'handle_easy_login_after_register' ], 10, 2 );
		add_action( 'xoo_el_registration_fields_save', [ $this, 'handle_easy_login_fields_save' ], 10, 2 );

		/**
		 * Allows for delayed contact sync after user registration.
		 */
		add_action( 'leat_delayed_contact_sync', [ $this, 'handle_delayed_contact_sync' ], 10, 2 );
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

			$this->logger->info(
				'Starting contact creation/update process',
				[
					'user_id'         => $user_id,
					'user_email'      => $user->user_email,
					'user_login'      => $user->user_login,
					'user_registered' => $user->user_registered,
				],
				true
			);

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
						],
						true
					);

					// Update with user attributes
					$update_success = $this->contact_repository->update_with_user_attributes( $existing_uuid, $user_id );

					if ( ! $update_success ) {
						$this->logger->error(
							'Failed to update contact with user attributes',
							[
								'user_id' => $user_id,
								'uuid'    => $existing_uuid,
							]
						);
					} else {
						$this->logger->info(
							'Successfully updated contact with user attributes',
							[
								'user_id' => $user_id,
								'uuid'    => $existing_uuid,
							],
							true
						);
					}

					return $contact;
				} else {
					$this->logger->warning(
						'Existing UUID found but contact not retrieved - contact may have been deleted',
						[
							'user_id' => $user_id,
							'uuid'    => $existing_uuid,
						]
					);
				}
			}

			// Create new contact
			$this->logger->info(
				'Creating new contact',
				[
					'user_id' => $user_id,
					'email'   => $user->user_email,
				],
				true
			);

			$contact = $this->contact_repository->find_or_create( $user->user_email );

			if ( $contact && isset( $contact['uuid'] ) ) {
				// Store UUID in user meta
				$meta_update_success = update_user_meta( $user_id, 'leat_uuid', $contact['uuid'] );

				if ( ! $meta_update_success ) {
					$this->logger->warning(
						'Failed to store Leat UUID in user meta',
						[
							'user_id' => $user_id,
							'uuid'    => $contact['uuid'],
						],
						true
					);
				}

				// Update with user attributes
				$update_success = $this->contact_repository->update_with_user_attributes( $contact['uuid'], $user_id );

				if ( ! $update_success ) {
					$this->logger->error(
						'Failed to update newly created contact with user attributes',
						[
							'user_id' => $user_id,
							'uuid'    => $contact['uuid'],
						],
						true
					);
				} else {
					$this->logger->info(
						'Successfully updated newly created contact with user attributes',
						[
							'user_id' => $user_id,
							'uuid'    => $contact['uuid'],
						],
						true
					);
				}

				$this->logger->info(
					'Contact created successfully',
					[
						'user_id'            => $user_id,
						'uuid'               => $contact['uuid'],
						'meta_stored'        => $meta_update_success,
						'attributes_updated' => $update_success,
					],
					true
				);

				return $contact;
			} else {
				$this->logger->error(
					'Contact creation failed - no contact or UUID returned',
					[
						'user_id'          => $user_id,
						'email'            => $user->user_email,
						'contact_response' => $contact,
					],
					true
				);
			}

			return null;
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Error creating/updating contact: ' . $e->getMessage(),
				[
					'user_id' => $user_id,
					'trace'   => $e->getTraceAsString(),
				],
				true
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
				],
				true
			);

			$contact = $this->contact_repository->create( $email );

			if ( $contact && isset( $contact['uuid'] ) ) {
				$this->logger->info(
					'Contact created successfully',
					[
						'uuid' => $contact['uuid'],
					],
					true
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
				],
				true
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

	/**
	 * Handle Easy Login WooCommerce user creation.
	 *
	 * @param int $user_id The user ID.
	 */
	public function handle_easy_login_user_created( $user_id ): void {
		$this->logger->info( 'Easy Login WooCommerce user created hook triggered', [ 'user_id' => $user_id ], true );

		$this->create_or_update_contact( $user_id );
	}

	/**
	 * Handle Easy Login WooCommerce after user registration.
	 *
	 * @param int   $user_id The user ID.
	 * @param array $form_data Form data from registration.
	 */
	public function handle_easy_login_after_register( $user_id, $form_data ): void {
		$this->logger->info(
			'Easy Login WooCommerce after register hook triggered',
			[
				'user_id'   => $user_id,
				'form_data' => $form_data,
			],
			true
		);

		$this->create_or_update_contact( $user_id );
	}

	/**
	 * Handle Easy Login WooCommerce registration fields save.
	 *
	 * @param int   $user_id The user ID.
	 * @param array $fields The saved fields.
	 */
	public function handle_easy_login_fields_save( $user_id, $fields ): void {
		$this->logger->info(
			'Easy Login WooCommerce fields save hook triggered',
			[
				'user_id' => $user_id,
				'fields'  => $fields,
			],
			true
		);

		// Delay the contact creation/update slightly to ensure all fields are saved
		wp_schedule_single_event( time() + 5, 'leat_delayed_contact_sync', [ $user_id, 'easy_login_fields_save' ] );
	}

	/**
	 * Handle delayed contact sync for Easy Login WooCommerce.
	 *
	 * @param int    $user_id The user ID.
	 * @param string $context The context for the sync.
	 */
	public function handle_delayed_contact_sync( $user_id, $context ): void {
		$this->logger->info(
			'Delayed contact sync triggered',
			[
				'user_id' => $user_id,
				'context' => $context,
			],
			true
		);

		$this->create_or_update_contact( $user_id );
	}
}
