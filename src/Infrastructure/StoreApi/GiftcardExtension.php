<?php
/**
 * WooCommerce Store API Giftcard Extension.
 *
 * Extends the WooCommerce Store API to include giftcard data
 * in the cart response, making it available for conditional
 * checkout field visibility.
 *
 * @package Leat\Infrastructure\StoreApi
 */

namespace Leat\Infrastructure\StoreApi;

use Leat\Infrastructure\Repositories\WPGiftcardRepository;
use Leat\Logger;

/**
 * Store API Giftcard Extension class.
 *
 * @since 1.6.0
 */
class GiftcardExtension {

	/**
	 * Giftcard repository instance.
	 *
	 * @var WPGiftcardRepository
	 */
	private $wp_giftcard_repository;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Constructor.
	 *
	 * @param WPGiftcardRepository $wp_giftcard_repository Giftcard repository.
	 * @param Logger               $logger Logger instance.
	 */
	public function __construct(
		WPGiftcardRepository $wp_giftcard_repository,
		Logger $logger
	) {
		$this->wp_giftcard_repository = $wp_giftcard_repository;
		$this->logger                 = $logger;
	}

	/**
	 * Initialize the extension.
	 *
	 * @return void
	 */
	public function init(): void {
		// Try to register immediately if function already exists.
		if ( function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			$this->register_store_api_extension();
		} else {
			// Register on woocommerce_blocks_loaded hook.
			add_action( 'woocommerce_blocks_loaded', array( $this, 'register_store_api_extension' ), 10 );
		}
	}

	/**
	 * Register the Store API extension.
	 *
	 * @return void
	 */
	public function register_store_api_extension(): void {
		// Check if WooCommerce Store API is available.
		if ( ! function_exists( 'woocommerce_store_api_register_endpoint_data' ) ) {
			return;
		}

		// Prevent double registration.
		static $registered = false;
		if ( $registered ) {
			return;
		}
		$registered = true;

		// Register the extension for the cart endpoint.
		woocommerce_store_api_register_endpoint_data(
			array(
				'endpoint'        => \Automattic\WooCommerce\StoreApi\Schemas\V1\CartSchema::IDENTIFIER,
				'namespace'       => 'leat',
				'data_callback'   => array( $this, 'get_cart_data' ),
				'schema_callback' => array( $this, 'get_schema' ),
				'schema_type'     => ARRAY_A,
			)
		);
	}

	/**
	 * Get giftcard data for the cart.
	 *
	 * @return array Array of giftcard data.
	 */
	public function get_cart_data(): array {
		try {
			$has_giftcard = false;

			if ( function_exists( 'WC' ) && WC()->cart ) {
				foreach ( WC()->cart->get_cart() as $cart_item ) {
					$product_id = $cart_item['product_id'];
					if ( $this->wp_giftcard_repository->get_program_uuid_for_product( $product_id ) ) {
						$has_giftcard = true;
						break;
					}
				}
			}

			return array(
				'has_giftcard' => $has_giftcard,
			);
		} catch ( \Exception $e ) {
			$this->logger->error(
				'Error checking giftcard presence in Store API extension',
				array(
					'error' => $e->getMessage(),
				)
			);

			return array(
				'has_giftcard' => false,
			);
		}
	}

	/**
	 * Define the schema for giftcard data.
	 *
	 * @return array Schema definition.
	 */
	public function get_schema(): array {
		return array(
			'properties' => array(
				'has_giftcard' => array(
					'description' => __( 'Whether the cart contains gift card products', 'leat-crm' ),
					'type'        => 'boolean',
					'context'     => array( 'view', 'edit' ),
					'readonly'    => true,
				),
			),
		);
	}
}
