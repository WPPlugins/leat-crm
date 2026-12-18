<?php
/**
 * Marketing consent service.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Api\Client;
use Leat\Domain\Interfaces\LeatContactRepositoryInterface;
use Leat\Logger;

/**
 * Subscribes newly created contacts to the configured marketing subscription type.
 *
 * Listens for the `leat_contact_created` action (fired by LeatContactRepository)
 * and, when a subscription type is selected in settings, subscribes the contact.
 *
 * @package Leat\Application\Services
 */
class MarketingConsentService {

	/**
	 * The logger.
	 *
	 * @var Logger
	 */
	private Logger $logger;

	/**
	 * API client.
	 *
	 * @var Client
	 */
	private Client $client;

	/**
	 * Constructor.
	 *
	 * @param Logger $logger The logger.
	 * @param Client $client The API client.
	 */
	public function __construct( Logger $logger, Client $client ) {
		$this->logger = $logger;
		$this->client = $client;
	}

	/**
	 * Initialize the service.
	 */
	public function init(): void {
		add_action( 'leat_contact_created', array( $this, 'subscribe_contact' ), 10, 2 );
	}

	/**
	 * Subscribe a newly created contact to the configured marketing subscription type.
	 *
	 * A gift card recipient never joined or opted in, only a shopper typed their address,
	 * and a contact another plugin asked for may belong to anyone, so both are created
	 * without a marketing subscription.
	 *
	 * @param array  $contact The newly created contact.
	 * @param string $origin  Why the contact was created, when the creator says.
	 */
	public function subscribe_contact( array $contact, string $origin = '' ): void {
		if ( in_array( $origin, LeatContactRepositoryInterface::ORIGINS_WITHOUT_JOINING, true ) ) {
			return;
		}

		$contact_uuid = $contact['uuid'] ?? null;

		if ( empty( $contact_uuid ) ) {
			return;
		}

		$this->subscribe( (string) $contact_uuid );
	}

	/**
	 * The subscription type selected under "Marketing consent subscription".
	 *
	 * @return string The subscription type UUID, or '' when the setting is off.
	 */
	public function get_subscription_type_uuid(): string {
		$subscription_type_uuid = get_option( 'leat_marketing_consent_subscription', 'off' );

		if ( ! is_string( $subscription_type_uuid ) || '' === $subscription_type_uuid || 'off' === $subscription_type_uuid ) {
			return '';
		}

		return $subscription_type_uuid;
	}

	/**
	 * Subscribe a contact to the configured marketing subscription type.
	 *
	 * @param string $contact_uuid The contact UUID.
	 * @return bool Whether Leat accepted the subscription; false when the setting is off.
	 */
	public function subscribe( string $contact_uuid ): bool {
		$subscription_type_uuid = $this->get_subscription_type_uuid();

		if ( '' === $subscription_type_uuid || '' === $contact_uuid ) {
			return false;
		}

		try {
			$this->client->put(
				"/api/v3/oauth/clients/contact-subscriptions/{$contact_uuid}/subscribe",
				array( 'subscription_type_uuid' => $subscription_type_uuid )
			);

			$this->logger->info(
				'Subscribed contact to marketing subscription type',
				array(
					'contact_uuid'           => $contact_uuid,
					'subscription_type_uuid' => $subscription_type_uuid,
				)
			);

			return true;
		} catch ( \Throwable $e ) {
			$this->logger->error(
				'Failed to subscribe contact to marketing subscription type',
				array(
					'contact_uuid'           => $contact_uuid,
					'subscription_type_uuid' => $subscription_type_uuid,
					'error'                  => $e->getMessage(),
				)
			);

			return false;
		}
	}
}
