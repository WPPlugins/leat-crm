<?php
/**
 * Public functions for other plugins and themes.
 *
 * Everything in this file is public API: names, parameters and return values stay compatible.
 *
 * @package Leat
 */

use Leat\Api\Client;
use Leat\Container;
use Leat\Domain\Interfaces\LeatContactRepositoryInterface;
use Leat\Infrastructure\Services\ConnectionStatus;
use Leat\Logger;
use Leat\Settings;

/**
 * Update the attributes of a Loyalty Contact in Leat.
 *
 * Available once the `leat_loaded` action has fired. Sends one update right away and never
 * retries it: scheduling another attempt is up to the caller.
 *
 * `status` in the result is one of:
 * - 'updated':           Leat saved the attributes. Comes with `contact_uuid`, and `created`, true
 *                        when this call created the contact.
 * - 'not_connected':     the plugin has not loaded yet, or the site is not connected to Leat.
 * - 'contact_not_found': Leat has no contact with this email address.
 * - 'refused':           Leat turned the request down, so the same call will fail again, and
 *                        nothing from it was saved. Comes with `error`: Leat's `code` and `message`,
 *                        the `http_status`, and `fields` (Leat's messages by attribute name) when
 *                        Leat named the attributes.
 * - 'unavailable':       Leat could not be reached or did not give a usable answer. The only status
 *                        with `retryable` true: the same call is safe to repeat later.
 * - 'invalid_input':     the email address is malformed, there are no attributes, `email` is one of
 *                        them, or a value is an empty array. Nothing was sent.
 *
 * A null or empty-string value clears the attribute.
 *
 * @since 5.14.0
 *
 * @param string $email      The contact's email address.
 * @param array  $attributes Attribute values by attribute name. Only these are changed.
 * @param array  $args       {
 *     Optional arguments.
 *
 *     @type bool $create_if_missing Whether to create the contact when Leat has none with this email
 *                                   address. Default false.
 * }
 * @return array
 *
 * @phpstan-param array<int|string, mixed> $attributes
 * @phpstan-param array{create_if_missing?: bool} $args
 * @phpstan-return array{
 *   status: 'updated'|'not_connected'|'contact_not_found'|'refused'|'unavailable'|'invalid_input',
 *   retryable: bool,
 *   contact_uuid?: string,
 *   created?: bool,
 *   error?: array{code: int, message: string, http_status: int, fields?: array<string, list<string>>}
 * }
 */
function leat_update_contact( string $email, array $attributes, array $args = array() ): array {
	try {
		if ( ! did_action( 'leat_loaded' ) || ! ( new ConnectionStatus() )->is_connected() ) {
			return array(
				'status'    => 'not_connected',
				'retryable' => false,
			);
		}

		$names = array_map( 'strtolower', array_map( 'strval', array_keys( $attributes ) ) );

		// A request body leaves empty arrays out, so Leat would never see them.
		$unsendable = array_filter(
			$attributes,
			static function ( $value ) {
				return array() === $value;
			}
		);

		// Null clears a value. A request body leaves null out, so it goes as the empty string, which Leat clears with.
		$attributes = array_map(
			static function ( $value ) {
				return null === $value ? '' : $value;
			},
			$attributes
		);

		if ( ! is_email( $email ) || array() === $attributes || array() !== $unsendable || in_array( 'email', $names, true ) ) {
			return array(
				'status'    => 'invalid_input',
				'retryable' => false,
			);
		}

		$container = Container::get();
		$client    = $container->get( Client::class );
		$api_key   = trim( (string) Settings::resolve_api_key() );

		// Removed since the connection check above, by another request.
		if ( '' === $api_key ) {
			return array(
				'status'    => 'not_connected',
				'retryable' => false,
			);
		}

		// The client keeps the key this request started with. When the key changed since, it would
		// still write to the previous Leat account; the next request has the new key.
		if ( $client->uses_key( $api_key ) ) {
			return $container->get( LeatContactRepositoryInterface::class )->update_by_email_status(
				$email,
				$attributes,
				! empty( $args['create_if_missing'] )
			);
		}
	} catch ( \Throwable $e ) {
		Logger::error( 'Unexpected error in leat_update_contact', array( 'exception' => get_class( $e ) ) );
	}

	return array(
		'status'    => 'unavailable',
		'retryable' => true,
	);
}
