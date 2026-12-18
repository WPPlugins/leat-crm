<?php
/**
 * API services provider.
 *
 * @package Leat\Container
 */

namespace Leat\Container;

use Leat\Api\Client;
use Leat\Settings;

/**
 * Provides API-related services.
 *
 * @package Leat\Container
 * @since 0.1.0
 */
class ApiServiceProvider extends AbstractServiceProvider {

	/**
	 * Register API services.
	 *
	 * @return array
	 */
	public function get_definitions(): array {
		return array(
			// API Client with factory for configuration.
			Client::class => function ( Settings $settings ) {
				$api_key = $settings->get_api_key();

				// Return client with API key (empty string if not set).
				return new Client( $api_key ?? '' );
			},
		);
	}
}
