<?php

namespace Leat\Infrastructure\Repositories;

use Leat\Domain\Services\ApiService;
use Leat\Domain\Services\ReferralTrackingService;
use Leat\Utils\Logger;
use Leat\Utils\Users;
use Piggy\Api\Models\Contacts\Contact;
use Piggy\Api\Models\CustomAttributes\CustomAttribute;
use Piggy\Api\ApiClient;
use Leat\Domain\Interfaces\LeatContactRepositoryInterface;
use Leat\Utils\Common;

/**
 * Repository for handling Leat contact operations.
 */
class LeatContactRepository implements LeatContactRepositoryInterface {

	/**
	 * API service instance.
	 *
	 * @var ApiService
	 */
	private $api_service;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Referral tracking service instance.
	 *
	 * @var ReferralTrackingService
	 */
	private $referral_service;

	/**
	 * Constructor.
	 *
	 * @param ApiService $api_service API service instance.
	 * @param Logger     $logger      Logger instance.
	 */
	public function __construct( ApiService $api_service, Logger $logger ) {
		$this->api_service      = $api_service;
		$this->logger           = $logger;
		$this->referral_service = new ReferralTrackingService( $logger );
	}

	/**
	 * Format a contact object into an array.
	 *
	 * @param  Contact $contact The contact object.
	 * @return array
	 */
	private function format_contact( Contact $contact ): array {
		$subscriptions     = $contact->getSubscriptions();
		$subscription_list = [];

		if ( $subscriptions ) {
			foreach ( $subscriptions as $subscription ) {
				$type = $subscription->getSubscriptionType();

				$subscription_list[] = [
					'is_subscribed' => $subscription->isSubscribed(),
					'status'        => $subscription->getStatus(),
					'type'          => [
						'uuid'        => $type->getUuid(),
						'name'        => $type->getName(),
						'description' => $type->getDescription(),
						'active'      => $type->isActive(),
						'strategy'    => $type->getStrategy(),
					],
				];
			}
		}

		$attributes     = $contact->getAttributes();
		$attribute_list = [];

		if ( $attributes ) {
			foreach ( $attributes as $attribute ) {
				$attribute_list[ $attribute->getAttribute()->getName() ] = $attribute->getValue();
			}
		}

		return [
			'uuid'          => $contact->getUuid(),
			'email'         => $contact->getEmail(),
			'first_name'    => isset( $attribute_list['firstname'] ) ? $attribute_list['firstname'] : null,
			'last_name'     => isset( $attribute_list['lastname'] ) ? $attribute_list['lastname'] : null,
			'subscriptions' => isset( $subscription_list ) ? $subscription_list : [],
			'attributes'    => $contact->getCurrentValues(),
			'balance'       => [
				'prepaid' => $contact->getPrepaidBalance()->getBalanceInCents(),
				'credits' => $contact->getCreditBalance()->getBalance(),
			],
		];
	}

	/**
	 * Get a contact by WordPress user ID.
	 *
	 * @param  string $wp_user_id The WordPress user ID.
	 * @param  bool   $create     Whether to create the contact if not found.
	 * @return array|null
	 */
	public function get_by_wp_id( string $wp_user_id, bool $create = true ): ?array {
		try {
			if ( ! $this->api_service->init_client() ) {
				return null;
			}

			$wp_user = get_user_by( 'id', $wp_user_id );
			if ( ! $wp_user ) {
				$this->logger->error( 'WordPress user not found', [ 'wp_user_id' => $wp_user_id ] );
				return null;
			}

			if ( $create ) {
				$params = [ 'email' => $wp_user->user_email ];

				// Add referral code if available
				$referral_code = $this->referral_service->get_referral_code();
				if ( $referral_code ) {
					$params['referral_code'] = $referral_code;
					$this->logger->info(
						'Adding referral code to contact creation',
						[
							'email'         => $wp_user->user_email,
							'referral_code' => $referral_code,
						]
					);
				}

				$contact = Contact::findOrCreate( $params );
			} else {
				$contact = Contact::findOneBy( [ 'email' => $wp_user->user_email ] );
			}

			if ( ! $contact ) {
				$this->logger->error(
					'Failed to find or create contact',
					[
						'wp_user_id' => $wp_user_id,
						'email'      => $wp_user->user_email,
					]
				);
				return null;
			}

			// Fire action on successful contact creation
			if ( $create && $contact ) {
				do_action( 'leat_contact_created', $contact );
			}

			return $this->format_contact( $contact );
		} catch ( \Throwable $th ) {
			$this->api_service->log_exception( $th, 'Get Contact By WP ID Error' );
			return null;
		}
	}

	/**
	 * Get a contact by email.
	 *
	 * @param  string $email The contact's email address.
	 * @return array|null
	 */
	public function get_by_email( string $email ): ?array {
		try {
			if ( ! $this->api_service->init_client() ) {
				return null;
			}

			$contact = Contact::findOneBy( [ 'email' => $email ] );

			if ( ! $contact ) {
				$this->logger->error( 'Contact not found', [ 'email' => $email ] );
				return null;
			}

			return $this->format_contact( $contact );
		} catch ( \Throwable $th ) {
			$this->api_service->log_exception( $th, 'Get Contact By Email Error' );
			return null;
		}
	}

	/**
	 * Get a contact by UUID.
	 *
	 * @param  string $uuid The contact UUID.
	 * @return array|null
	 */
	public function get_by_uuid( string $uuid ): ?array {
		try {
			if ( ! $this->api_service->init_client() ) {
				return null;
			}

			$contact = Contact::get( $uuid );

			if ( ! $contact ) {
				$this->logger->error( 'Contact not found', [ 'uuid' => $uuid ] );
				return null;
			}

			return $this->format_contact( $contact );
		} catch ( \Throwable $th ) {
			$this->api_service->log_exception( $th, 'Get Contact By UUID Error' );
			return null;
		}
	}

	/**
	 * Create a contact by email.
	 *
	 * @param  string $email The contact email.
	 * @return array|null
	 * @throws \Exception If the contact creation fails.
	 */
	public function create( string $email ): ?array {
		if ( ! $this->api_service->init_client() ) {
			return null;
		}

		try {
			$referral_code = $this->referral_service->get_referral_code();
			$params        = [ 'email' => $email ];

			if ( $referral_code ) {
				$params['referral_code'] = $referral_code;

				$this->logger->info(
					'Adding referral code to contact creation',
					[
						'email'         => $email,
						'referral_code' => $referral_code,
					]
				);
			}

			$contact = Contact::create( $params );

			if ( ! $contact ) {
				throw new \Exception( 'Contact creation failed - returned null' );
			}

			$contact = Contact::get( $contact->uuid );

			do_action( 'leat_contact_created', $contact );

			return $this->format_contact( $contact );
		} catch ( \Throwable $th ) {
			$this->api_service->log_exception( $th, 'Contact Create Error' );
			throw $th;
		}
	}

	/**
	 * Find or create a contact by email.
	 *
	 * @param  string $email The contact email.
	 * @return array|null
	 * @throws \Exception If the contact creation fails.
	 */
	public function find_or_create( string $email ): ?array {
		if ( ! $this->api_service->init_client() ) {
			return null;
		}

		try {
			$contact = Contact::findOneBy( [ 'email' => $email ] );

			if ( $contact ) {
				return $this->format_contact( $contact );
			}
		} catch ( \Throwable $th ) {
			// Check if this is a "Contact not found" error (code 55031)
			// This is expected when the contact doesn't exist yet
			if ( $th->getCode() !== 55031 ) {
				$this->api_service->log_exception( $th, 'Contact Find Error' );
				throw $th;
			}

			// If it's a "Contact not found" error, continue to create the contact
		}

		try {
			// If no contact exists, check for referral code
			$referral_code = $this->referral_service->get_referral_code();
			$params        = [ 'email' => $email ];

			if ( $referral_code ) {
				$params['referral_code'] = $referral_code;

				$this->logger->info(
					'Adding referral code to contact creation',
					[
						'email'         => $email,
						'referral_code' => $referral_code,
					]
				);
			}

			$contact = Contact::create( $params );

			if ( ! $contact ) {
				throw new \Exception( 'Contact creation failed - returned null' );
			}

			$contact = Contact::get( $contact->uuid );

			do_action( 'leat_contact_created', $contact );

			return $this->format_contact( $contact );
		} catch ( \Throwable $th ) {
			$this->api_service->log_exception( $th, 'Contact Create Error' );
			throw $th;
		}
	}

	/**
	 * Update a contact.
	 *
	 * @param  string $id         The contact ID.
	 * @param  array  $attributes The contact attributes.
	 * @return array|null
	 * @throws \Exception If the contact update fails.
	 */
	public function update( string $id, array $attributes ): ?array {
		if ( ! $this->api_service->init_client() ) {
			return null;
		}

		try {
			$this->logger->info( 'Getting contact with ID: ' . $id );
			$contact = Contact::get( $id );

			if ( ! $contact ) {
				$this->logger->error( 'Contact not found with ID: ' . $id );
				return null;
			}

			$contact = Contact::update( $id, [ 'attributes' => $attributes ] );

			if ( ! $contact ) {
				throw new \Exception( 'Contact update failed - returned null' );
			}

			return $this->format_contact( $contact );
		} catch ( \Exception $e ) {
			$this->api_service->log_exception( $e, 'Contact Update Error' );
			throw $e;
		}
	}

	/**
	 * Find or create WordPress user by contact UUID.
	 *
	 * @param  string $uuid              The contact UUID.
	 * @param  bool   $send_notification Whether to send notification emails.
	 * @return \WP_User|null
	 * @throws \Exception If user creation fails.
	 */
	public function find_or_create_wp_user_by_uuid( string $uuid, bool $send_notification = false ): ?\WP_User {
		try {
			$contact       = $this->get_by_uuid( $uuid );
			$contact_email = $contact['email'] ?? null;

			if ( ! $contact ) {
				throw new \Exception( 'No contact found for uuid ' . $uuid );
			}

			$existing_wp_user = get_user_by( 'email', $contact['email'] );

			if ( $existing_wp_user ) {
				return $existing_wp_user;
			} elseif ( $contact_email ) {
					$new_wp_user = Users::create_woocommerce_user_from_email(
						$contact_email,
						$send_notification,
						[
							'first_name' => $contact['first_name'],
							'last_name'  => $contact['last_name'],
							'username'   => isset( $contact['first_name'] ) && isset( $contact['last_name'] )
								? $contact['first_name'] . $contact['last_name']
								: Users::create_username_from_email( $contact_email ),
						]
					);

					$this->logger->info(
						'Created new user for email ' . $contact_email,
						[
							'new_wp_user' => $new_wp_user,
						]
					);

				if ( is_wp_error( $new_wp_user ) ) {
					$err = $new_wp_user->get_error_message();
					throw new \Exception( 'Failed to create user for voucher: ' . $err );
				}

					return $new_wp_user;
			} else {
				throw new \Exception( 'No contact email found for voucher' );
			}
		} catch ( \Throwable $th ) {
			$this->api_service->log_exception( $th, 'Contact Create Error' );
			throw $th;
		}
	}

	/**
	 * Get contact UUID by WordPress user ID.
	 *
	 * @param  int  $wp_id  WordPress user ID.
	 * @param  bool $create Whether to create the contact if not found.
	 * @return string|null
	 */
	public function get_uuid_by_wp_id( $wp_id, $create = false ): ?string {
		$uuid = get_user_meta( $wp_id, 'leat_uuid', true );

		if ( ! $uuid && $create ) {
			try {
				$contact = $this->find_or_create( get_the_author_meta( 'email', $wp_id ) );
				if ( $contact && isset( $contact['uuid'] ) ) {
					$uuid = $contact['uuid'];

					update_user_meta( $wp_id, 'leat_uuid', $uuid );
				}
			} catch ( \Throwable $th ) {
				$this->api_service->log_exception( $th, 'Get Contact UUID by WP ID Error' );
				return null;
			}
		}

		return $uuid;
	}

	/**
	 * Ensure custom attributes exist in Leat.
	 *
	 * @return void
	 */
	public function ensure_custom_attributes_exist(): void {
		if ( ! $this->api_service->init_client() ) {
			return;
		}

		try {
			$attributes_list = CustomAttribute::list( [ 'entity' => 'contact' ] );
			$currency        = strtolower( get_woocommerce_currency() );

			// Define required attributes with proper format
			$required_attributes = $this->get_required_attributes( $currency );

			foreach ( $required_attributes as $attr ) {
				if ( ! $this->attribute_exists( $attributes_list, $attr['name'] ) ) {
					try {
						ApiClient::post( CustomAttribute::resourceUri, $attr );
					} catch ( \Exception $e ) {
						$this->api_service->log_exception( $e, 'Attribute "' . $attr['name'] . '" Create Error' );
					}
				}
			}
		} catch ( \Exception $e ) {
			$this->api_service->log_exception( $e, 'Ensure Custom Attributes Error' );
		}
	}

	/**
	 * Check if an attribute exists in the list.
	 *
	 * @param  array  $attributes_list List of attributes.
	 * @param  string $name            Attribute name.
	 * @return bool
	 */
	private function attribute_exists( $attributes_list, $name ): bool {
		foreach ( $attributes_list as $attribute ) {
			if ( $attribute->getName() === $name ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Get required attributes configuration.
	 *
	 * @param  string $currency Currency code.
	 * @return array
	 */
	private function get_required_attributes( string $currency ): array {
		$core_attributes = [
			[
				'entity' => 'contact',
				'name'   => 'wp_user_id',
				'label'  => 'WordPress User ID',
				'type'   => 'number',
			],
			[
				'entity' => 'contact',
				'name'   => 'wp_user_role',
				'label'  => 'WordPress User Role',
				'type'   => 'text',
			],
			[
				'entity' => 'contact',
				'name'   => 'wp_multisite_blogs',
				'label'  => 'WordPress Multisite Blogs',
				'type'   => 'text',
			],
			[
				'entity' => 'contact',
				'name'   => 'wp_account_age_days',
				'label'  => 'WordPress Account Age (Days)',
				'type'   => 'number',
			],
			[
				'entity' => 'contact',
				'name'   => 'wp_last_login',
				'label'  => 'WordPress Last Login',
				'type'   => 'date_time',
			],
			[
				'entity' => 'contact',
				'name'   => 'wp_post_count',
				'label'  => 'WordPress Post Count',
				'type'   => 'number',
			],
			[
				'entity' => 'contact',
				'name'   => 'wp_wc_total_spent_' . $currency,
				'label'  => 'WooCommerce Total Spent (' . strtoupper( $currency ) . ')',
				'type'   => 'float',
			],
			[
				'entity' => 'contact',
				'name'   => 'wp_wc_orders_count',
				'label'  => 'WooCommerce Orders Count',
				'type'   => 'number',
			],
			[
				'entity' => 'contact',
				'name'   => 'wp_create_date',
				'label'  => 'WordPress Create Date',
				'type'   => 'date_time',
			],
			[
				'entity' => 'contact',
				'name'   => 'wp_wc_last_order_amount_' . $currency,
				'label'  => 'WooCommerce Last Order Amount (' . strtoupper( $currency ) . ')',
				'type'   => 'float',
			],
			[
				'entity' => 'contact',
				'name'   => 'wp_wc_last_order_date',
				'label'  => 'WooCommerce Last Order Date',
				'type'   => 'date_time',
			],
			[
				'entity' => 'contact',
				'name'   => 'wp_wc_last_order_id',
				'label'  => 'WooCommerce Last Order ID',
				'type'   => 'number',
			],
			[
				'entity' => 'contact',
				'name'   => 'wp_wc_average_order_value_' . $currency,
				'label'  => 'WooCommerce Average Order Value (' . strtoupper( $currency ) . ')',
				'type'   => 'float',
			],
			[
				'entity' => 'contact',
				'name'   => 'wp_wc_first_order_date',
				'label'  => 'WooCommerce First Order Date',
				'type'   => 'date_time',
			],
			[
				'entity'  => 'contact',
				'name'    => 'wp_wc_product_categories_purchased',
				'label'   => 'WooCommerce Product Categories Purchased',
				'type'    => 'multi_select',
				'options' => array_map(
					function ( $option ) {
						return [
							'value' => (string) $option['value'],
							'label' => $option['label'],
						];
					},
					$this->get_product_categories_options()
				),
			],
			[
				'entity' => 'contact',
				'name'   => 'wp_wc_total_products_purchased',
				'label'  => 'WooCommerce Total Products Purchased',
				'type'   => 'number',
			],
			[
				'entity' => 'contact',
				'name'   => 'wp_current_language',
				'label'  => 'WordPress Current Language',
				'type'   => 'text',
			],
		];

		/**
		 * Add custom attribute definitions to be registered in Leat.
		 * These attributes will be created in Leat if they don't already exist.
		 *
		 * @param array  $custom_definitions Array of custom attribute definitions.
		 * @param string $currency           Current WooCommerce currency code.
		 */
		$custom_attribute_definitions = apply_filters( 'leat_custom_attribute_definitions', [], $currency );

		return array_merge( $core_attributes, $custom_attribute_definitions );
	}

	/**
	 * Get product categories options.
	 *
	 * @return array
	 */
	private function get_product_categories_options(): array {
		$categories = get_terms(
			[
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
			]
		);
		$options    = [];

		foreach ( $categories as $category ) {
			$options[] = [
				'label' => $category->name,
				'value' => $category->term_id,
			];
		}

		return $options;
	}

	/**
	 * Update contact with user attributes.
	 *
	 * @param  string $uuid    Contact UUID.
	 * @param  int    $user_id WordPress user ID.
	 * @return bool
	 */
	public function update_with_user_attributes( string $uuid, int $user_id ): bool {
		try {
			$user = get_userdata( $user_id );
			if ( ! $user ) {
				throw new \Exception( 'User not found' );
			}

			$attributes = $this->get_user_attributes( $user_id );
			$this->ensure_custom_attributes_exist();

			$update_result = $this->update( $uuid, $attributes );
			if ( null === $update_result ) {
				$this->logger->error( 'Update contact returned null' );
				return false;
			}

			return true;
		} catch ( \Exception $e ) {
			$this->logger->error( 'Update With User Attributes Error: ' . $e->getMessage() );
			return false;
		}
	}

	/**
	 * Update contact with guest attributes from order.
	 *
	 * @param  string    $uuid  Contact UUID.
	 * @param  \WC_Order $order Order object.
	 * @return bool
	 */
	public function update_with_guest_attributes( string $uuid, \WC_Order $order ): bool {
		try {
			$email = $order->get_billing_email();
			if ( ! $email ) {
				throw new \Exception( 'No email provided for guest order' );
			}

			$attributes = $this->get_wc_guest_data( $email, $order );
			$this->ensure_custom_attributes_exist();

			$update_result = $this->update( $uuid, $attributes );
			if ( null === $update_result ) {
				$this->logger->error( 'Update contact returned null' );
				return false;
			}

			return true;
		} catch ( \Exception $e ) {
			$this->logger->error( 'Update With Guest Attributes Error: ' . $e->getMessage() );
			return false;
		}
	}

	/**
	 * Update contact with basic attributes from order.
	 *
	 * @param  string    $uuid     Contact UUID.
	 * @param  \WC_Order $order    Order object.
	 * @param  bool      $is_guest Whether this is a guest order.
	 * @return bool
	 */
	public function update_with_basic_attributes_from_order( string $uuid, \WC_Order $order, bool $is_guest ): bool {
		try {
			if ( $is_guest ) {
				$attributes = [
					'firstname'           => $order->get_billing_first_name(),
					'lastname'            => $order->get_billing_last_name(),
					'wp_user_role'        => 'guest',
					'wp_current_language' => Common::get_current_language(),
				];
			} else {
				$user_id = $order->get_user_id();
				$user    = get_userdata( $user_id );

				$attributes = [
					'wp_user_id'          => $user_id,
					'firstname'           => $user->first_name,
					'lastname'            => $user->last_name,
					'wp_user_role'        => implode( ', ', $user->roles ),
					'wp_account_age_days' => floor( ( time() - strtotime( $user->user_registered ) ) / ( 60 * 60 * 24 ) ),
					'wp_last_login'       => get_user_meta( $user_id, 'leat_last_login', true ) ?: '',
					'wp_post_count'       => count_user_posts( $user_id ),
					'wp_current_language' => Common::get_current_language(),
				];
			}

			$this->ensure_custom_attributes_exist();

			$update_result = $this->update( $uuid, $attributes );
			if ( null === $update_result ) {
				$this->logger->error( 'Update contact returned null' );
				return false;
			}

			return true;
		} catch ( \Exception $e ) {
			$this->logger->error( 'Update With Basic Attributes Error: ' . $e->getMessage() );
			return false;
		}
	}

	/**
	 * Get user attributes for Leat.
	 *
	 * @param  int $user_id WordPress user ID.
	 * @return array
	 */
	private function get_user_attributes( int $user_id ): array {
		$user = get_userdata( $user_id );

		$attributes = [
			'wp_user_id'          => $user_id,
			'firstname'           => $user->first_name,
			'lastname'            => $user->last_name,
			'wp_user_role'        => implode( ', ', $user->roles ),
			'wp_account_age_days' => floor( ( time() - strtotime( $user->user_registered ) ) / ( 60 * 60 * 24 ) ),
			'wp_last_login'       => get_user_meta( $user_id, 'leat_last_login', true ) ?: '',
			'wp_post_count'       => count_user_posts( $user_id ),
			'wp_multisite_blogs'  => is_multisite() ? $this->get_multisite_blogs( $user_id ) : '',
			'wp_current_language' => Common::get_current_language(),
		];

		/**
		 * Filter core contact attributes before they are sent to Leat.
		 *
		 * @param array    $attributes Core attributes array.
		 * @param int      $user_id    WordPress user ID.
		 * @param \WP_User $user       WordPress user object.
		 */
		$attributes = apply_filters( 'leat_contact_core_attributes', $attributes, $user_id, $user );

		/**
		 * Add custom contact attributes to be synced to Leat.
		 *
		 * @param array    $custom_attributes Empty array to add custom attributes to.
		 * @param int      $user_id           WordPress user ID.
		 * @param \WP_User $user              WordPress user object.
		 */
		$custom_attributes = apply_filters( 'leat_contact_custom_attributes', [], $user_id, $user );

		$wc_attributes = $this->get_wc_order_data( $user_id );
		
		return array_merge( $attributes, $wc_attributes, $custom_attributes );
	}

	/**
	 * Get WooCommerce user data.
	 *
	 * @param  int $user_id WordPress user ID.
	 * @return array
	 */
	private function get_wc_order_data( int $user_id ): array {
		if ( ! function_exists( 'wc_get_customer_total_spent' ) || ! function_exists( 'wc_get_customer_order_count' ) ) {
			return $this->get_default_wc_attributes();
		}

		$user = get_user_by( 'id', $user_id );

		if ( ! $user ) {
			return $this->get_default_wc_attributes();
		}

		$total_spent  = wc_get_customer_total_spent( $user_id );
		$orders_count = wc_get_customer_order_count( $user_id );
		$create_date  = $user->user_registered;

		$customer_orders = wc_get_orders(
			[
				'customer' => $user_id,
				'limit'    => 1,
				'orderby'  => 'date',
				'order'    => 'DESC',
			]
		);

		$last_order_amount = 0;
		$last_order_date   = '';
		$last_order_id     = '';

		if ( ! empty( $customer_orders ) ) {
			$last_order        = $customer_orders[0];
			$last_order_amount = $last_order->get_total();
			$last_order_date   = $last_order->get_date_created()->format( 'Y-m-d H:i:s' );
			$last_order_id     = $last_order->get_id();
		}

		$currency         = strtolower( get_woocommerce_currency() );
		$first_order_date = $this->get_first_order_data( $user_id );

		return [
			'wp_wc_total_spent_' . $currency         => (float) $total_spent,
			'wp_wc_orders_count'                     => (int) $orders_count,
			'wp_create_date'                         => $create_date,
			'wp_wc_last_order_amount_' . $currency   => (float) $last_order_amount,
			'wp_wc_last_order_date'                  => $last_order_date,
			'wp_wc_last_order_id'                    => $last_order_id,
			'wp_wc_average_order_value_' . $currency => $orders_count > 0 ? round( $total_spent / $orders_count, 2 ) : 0,
			'wp_wc_first_order_date'                 => $first_order_date,
			'wp_wc_product_categories_purchased'     => $this->get_purchased_categories( $user_id ),
			'wp_wc_total_products_purchased'         => $this->get_total_products_purchased( $user_id ),
		];
	}

	/**
	 * Get default WooCommerce attributes.
	 *
	 * @return array
	 */
	private function get_default_wc_attributes(): array {
		$currency = strtolower( get_woocommerce_currency() );
		return [
			'wp_wc_total_spent_' . $currency         => 0,
			'wp_wc_orders_count'                     => 0,
			'wp_create_date'                         => '',
			'wp_wc_last_order_amount_' . $currency   => 0,
			'wp_wc_last_order_date'                  => '',
			'wp_wc_average_order_value_' . $currency => 0,
			'wp_wc_first_order_date'                 => '',
			'wp_wc_product_categories_purchased'     => [],
			'wp_wc_total_products_purchased'         => 0,
		];
	}

	/**
	 * Get first order date for a user.
	 *
	 * @param  int $user_id WordPress user ID.
	 * @return string
	 */
	private function get_first_order_data( int $user_id ): string {
		$customer_orders = wc_get_orders(
			[
				'customer' => $user_id,
				'limit'    => 1,
				'orderby'  => 'date',
				'order'    => 'ASC',
			]
		);

		if ( ! empty( $customer_orders ) ) {
			$first_order = $customer_orders[0];
			return $first_order->get_date_created()->format( 'Y-m-d H:i:s' );
		}

		return '';
	}

	/**
	 * Get purchased categories for a user.
	 *
	 * @param  int|null       $user_id       WordPress user ID.
	 * @param  \WC_Order|null $current_order Current order (for guests).
	 * @return array
	 */
	private function get_purchased_categories( ?int $user_id, ?\WC_Order $current_order = null ): array {
		$categories = [];

		// Handle current order if provided (for guests)
		if ( $current_order ) {
			foreach ( $current_order->get_items() as $item ) {
				/**
 * @var \WC_Order_Item_Product $item
*/
				$product = $item->get_product();
				if ( $product ) {
					$categories = array_merge( $categories, $product->get_category_ids() );
				}
			}

			$customer_orders = wc_get_orders(
				[
					'customer' => $current_order->get_billing_email(),
					'status'   => [ 'completed', 'processing', 'on-hold' ],
					'limit'    => -1,
					'exclude'  => [ $current_order->get_id() ],
				]
			);
		} else {
			$customer_orders = wc_get_orders( [ 'customer' => $user_id ] );
		}

		// Process historical orders
		foreach ( $customer_orders as $order ) {
			foreach ( $order->get_items() as $item ) {
				/**
 * @var \WC_Order_Item_Product $item
*/
				$product = $item->get_product();
				if ( $product ) {
					$categories = array_merge( $categories, $product->get_category_ids() );
				}
			}
		}

		return array_map( 'strval', array_unique( $categories ) );
	}

	/**
	 * Get total products purchased by a user.
	 *
	 * @param  int $user_id WordPress user ID.
	 * @return int
	 */
	private function get_total_products_purchased( int $user_id ): int {
		$total_products  = 0;
		$customer_orders = wc_get_orders( [ 'customer' => $user_id ] );

		foreach ( $customer_orders as $order ) {
			foreach ( $order->get_items() as $item ) {
				$total_products += $item->get_quantity();
			}
		}

		return $total_products;
	}

	/**
	 * Get multisite blogs for a user.
	 *
	 * @param  int $user_id WordPress user ID.
	 * @return string
	 */
	private function get_multisite_blogs( int $user_id ): string {
		$blogs    = get_blogs_of_user( $user_id );
		$blog_ids = array_map(
			function ( $blog ) {
				return $blog->userblog_id;
			},
			$blogs
		);

		return implode( ',', $blog_ids );
	}

	/**
	 * Get WooCommerce guest data from order history.
	 *
	 * @param  string    $email         Customer email.
	 * @param  \WC_Order $current_order Current order being processed.
	 * @return array
	 */
	private function get_wc_guest_data( string $email, \WC_Order $current_order ): array {
		$currency = strtolower( get_woocommerce_currency() );

		// Get guest's order history - exclude current order
		$customer_orders = wc_get_orders(
			[
				'customer' => $email,
				'status'   => [ 'completed', 'processing', 'on-hold' ],
				'limit'    => -1,
				'exclude'  => [ $current_order->get_id() ],
			]
		);

		$this->logger->info( 'Found ' . count( $customer_orders ) . ' previous orders for guest email: ' . $email );

		$total_spent    = $current_order->get_total(); // Start with current order
		$total_products = 0;
		$orders_count   = 1; // Start with 1 for current order

		// Set initial dates from current order
		$current_order_date = $current_order->get_date_created()->format( 'Y-m-d H:i:s' );
		$first_order_date   = $current_order_date;
		$last_order_date    = $current_order_date;
		$last_order_amount  = $current_order->get_total();

		// Process current order products
		foreach ( $current_order->get_items() as $item ) {
			$total_products += $item->get_quantity();
		}

		// Process historical orders
		foreach ( $customer_orders as $order ) {
			$total_spent += $order->get_total();
			++$orders_count;

			foreach ( $order->get_items() as $item ) {
				$total_products += $item->get_quantity();
			}

			$order_date = $order->get_date_created()->format( 'Y-m-d H:i:s' );
			if ( $order_date < $first_order_date ) {
				$first_order_date = $order_date;
			}
		}

		$average_order_value = $orders_count > 0 ? $total_spent / $orders_count : 0;

		$attributes = [
			'wp_wc_total_spent_' . $currency         => (float) $total_spent,
			'wp_wc_orders_count'                     => (int) $orders_count,
			'wp_wc_last_order_amount_' . $currency   => (float) $last_order_amount,
			'wp_wc_last_order_date'                  => $last_order_date,
			'wp_wc_last_order_id'                    => $current_order->get_id(),
			'wp_wc_average_order_value_' . $currency => (float) $average_order_value,
			'wp_wc_first_order_date'                 => $first_order_date,
			'wp_wc_product_categories_purchased'     => $this->get_purchased_categories( null, $current_order ),
			'wp_wc_total_products_purchased'         => (int) $total_products,
			'wp_user_id'                             => $current_order->get_user_id(),
			'firstname'                              => $current_order->get_billing_first_name(),
			'lastname'                               => $current_order->get_billing_last_name(),
			'wp_user_role'                           => 'guest',
			'wp_current_language'                    => Common::get_current_language(),
		];

		/**
		 * Add custom contact attributes for guest customers.
		 *
		 * @param array      $custom_attributes Empty array to add custom attributes to.
		 * @param string     $email             Guest email address.
		 * @param \WC_Order  $current_order     Current order object.
		 * @param array      $attributes        Core guest attributes.
		 */
		$custom_attributes = apply_filters( 'leat_contact_guest_custom_attributes', [], $email, $current_order, $attributes );

		return array_merge( $attributes, $custom_attributes );
	}
}
