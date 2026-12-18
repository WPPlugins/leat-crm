<?php
/**
 * New customer service.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Logger;
use Leat\Traits\LogsExceptions;
use Leat\Infrastructure\Repositories\LeatContactRepository;
use Leat\Infrastructure\Services\ContactIdentityStore;

/**
 * Service for handling new customer setup and initialization.
 *
 * This service manages the complete setup process for new customers, including
 * contact creation, user attribute synchronization, and initial account credit allocation.
 *
 * @package Leat\Application\Services
 */
class NewCustomerService {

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
	 * The contact identity store.
	 *
	 * @var ContactIdentityStore
	 */
	private $identity_store;

	/**
	 * Constructor.
	 *
	 * @param LeatContactRepository $contact_repository The contact repository.
	 * @param Logger                $logger             The logger.
	 * @param ContactIdentityStore  $identity_store     The contact identity store.
	 */
	public function __construct( LeatContactRepository $contact_repository, Logger $logger, ContactIdentityStore $identity_store ) {
		$this->contact_repository = $contact_repository;
		$this->logger             = $logger;
		$this->identity_store     = $identity_store;
	}

	/**
	 * Initialize the service.
	 */
	public function init(): void {
		// Only register auto-enrollment hooks if the setting is enabled.
		$auto_enroll = get_option( 'leat_auto_enroll_on_registration', 'on' );

		if ( 'on' === $auto_enroll ) {
			add_action( 'user_register', array( $this, 'handle_user_registration' ), 10, 1 );
			add_action( 'woocommerce_created_customer', array( $this, 'handle_woocommerce_customer_creation' ), 10, 1 );

			/**
			 * Easy Login WooCommerce hooks
			 *
			 * @see https://wordpress.org/plugins/easy-login-woocommerce/
			 */
			add_action( 'xoo_el_user_created', array( $this, 'handle_easy_login_user_created' ), 10, 1 );
			add_action( 'xoo_el_after_user_register', array( $this, 'handle_easy_login_after_register' ), 10, 2 );
			add_action( 'xoo_el_registration_fields_save', array( $this, 'handle_easy_login_fields_save' ), 10, 2 );
		}

		/**
		 * Allows for delayed contact sync after user registration.
		 */
		add_action( 'leat_delayed_contact_sync', array( $this, 'handle_delayed_contact_sync' ), 10, 2 );

		// An account that signed up for an address that already was a contact is linked
		// once its owner proves the mailbox, whatever the auto-enroll setting says: the
		// sign-up form itself was the request to join.
		add_action( 'leat_email_proven', array( $this, 'handle_email_proven' ), 10, 2 );
	}

	/**
	 * Link an account to its contact once the owner has proven the mailbox.
	 *
	 * @param int  $user_id The user ID.
	 * @param bool $join    Whether the account signed up asking to join.
	 */
	public function handle_email_proven( $user_id, $join = false ): void {
		if ( ! $join ) {
			return;
		}

		try {
			$this->create_or_update_contact( $user_id );
		} catch ( \Throwable $th ) {
			$this->log_exception( $th, 'Error linking an account after its email was proven' );
		}
	}

	/**
	 * Handle user registration.
	 *
	 * @param int $user_id The user ID.
	 */
	public function handle_user_registration( $user_id ): void {
		// The account was made from a Leat contact and is linked to it already.
		if ( ContactCustomerSync::is_applying() ) {
			return;
		}

		try {
			$this->logger->info( 'User registration hook triggered', array( 'user_id' => $user_id ) );

			$this->create_or_update_contact( $user_id );
		} catch ( \Throwable $th ) {
			$this->log_exception( $th, 'Error handling user registration' );
		}
	}

	/**
	 * Handle WooCommerce customer creation.
	 *
	 * @param int $customer_id The customer ID.
	 */
	public function handle_woocommerce_customer_creation( $customer_id ): void {
		if ( ContactCustomerSync::is_applying() ) {
			return;
		}

		try {
			$this->logger->info( 'WooCommerce customer creation hook triggered', array( 'customer_id' => $customer_id ) );

			$this->create_or_update_contact( $customer_id );
		} catch ( \Throwable $th ) {
			$this->log_exception( $th, 'Error handling WooCommerce customer creation' );
		}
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
				$this->logger->error( 'User not found', array( 'user_id' => $user_id ) );
				return null;
			}

			// The address has not been proven to belong to the account's owner, so the
			// contact that holds it is not theirs yet. It is linked when they prove it.
			if ( $this->identity_store->is_email_unproven( (int) $user_id, (string) $user->user_email ) ) {
				$this->logger->info( 'Skipped contact sync: the account email is not proven yet', array( 'user_id' => $user_id ) );
				return null;
			}

			$this->logger->info(
				'Starting contact creation/update process',
				array(
					'user_id'         => $user_id,
					'user_email'      => $user->user_email,
					'user_login'      => $user->user_login,
					'user_registered' => $user->user_registered,
				),
				true
			);

			$contact = $this->contact_repository->get_by_wp_id( (string) $user_id, true );
			if ( ! $contact || empty( $contact['uuid'] ) ) {
				$this->logger->error(
					'Contact resolution failed - no contact or UUID returned',
					array(
						'user_id'          => $user_id,
						'email'            => $user->user_email,
						'contact_response' => $contact,
					)
				);
				return null;
			}

			$update_success = $this->contact_repository->update_with_user_attributes( (string) $contact['uuid'], (int) $user_id );
			if ( ! $update_success ) {
				$this->logger->error(
					'Failed to update contact with user attributes',
					array(
						'user_id' => $user_id,
						'uuid'    => $contact['uuid'],
					)
				);
			}

			return $contact;
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Error creating/updating contact: ' . $e->getMessage(),
				array(
					'user_id' => $user_id,
					'trace'   => $e->getTraceAsString(),
				),
			);
			return null;
		}
	}

	/**
	 * Create a contact in Leat.
	 *
	 * @param string $email The contact email.
	 * @return array|null The contact data or null on failure.
	 */
	public function create_contact( $email ) {
		try {
			$this->logger->info(
				'Creating new contact',
				array(
					'email' => $email,
				)
			);

			$contact = $this->contact_repository->create( $email );

			if ( $contact && isset( $contact['uuid'] ) ) {
				$this->logger->info(
					'Contact created successfully',
					array(
						'uuid' => $contact['uuid'],
					)
				);

				return $contact;
			}

			return null;
		} catch ( \Exception $e ) {
			$this->log_exception( $e, 'Error creating/updating contact' );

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
			$this->log_exception( $e, 'Error syncing guest attributes' );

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
			$this->log_exception( $e, 'Error syncing basic attributes' );

			return false;
		}
	}


	/**
	 * Handle Easy Login WooCommerce user creation.
	 *
	 * @param int $user_id The user ID.
	 */
	public function handle_easy_login_user_created( $user_id ): void {
		$this->logger->debug( 'Easy Login WooCommerce user created hook triggered', array( 'user_id' => $user_id ), true );

		$this->create_or_update_contact( $user_id );
	}

	/**
	 * Handle Easy Login WooCommerce after user registration.
	 *
	 * @param int   $user_id The user ID.
	 * @param array $form_data Form data from registration.
	 */
	public function handle_easy_login_after_register( $user_id, $form_data ): void {
		$this->logger->debug(
			'Easy Login WooCommerce after register hook triggered',
			array(
				'user_id'   => $user_id,
				'form_data' => $form_data,
			),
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
		$this->logger->debug(
			'Easy Login WooCommerce fields save hook triggered',
			array(
				'user_id' => $user_id,
				'fields'  => $fields,
			)
		);

		// Delay the contact creation/update slightly to ensure all fields are saved.
		wp_schedule_single_event( time() + 5, 'leat_delayed_contact_sync', array( $user_id, 'easy_login_fields_save' ) );
	}

	/**
	 * Handle delayed contact sync for Easy Login WooCommerce.
	 *
	 * @param int    $user_id The user ID.
	 * @param string $context The context for the sync.
	 */
	public function handle_delayed_contact_sync( $user_id, $context ): void {
		$this->logger->debug(
			'Delayed contact sync triggered',
			array(
				'user_id' => $user_id,
				'context' => $context,
			),
		);

		$this->create_or_update_contact( $user_id );
	}
}
