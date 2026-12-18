<?php
/**
 * Contact formatter.
 *
 * @package Leat\Infrastructure\Formatters
 */

namespace Leat\Infrastructure\Formatters;

use Leat\Domain\Interfaces\LeatContactRepositoryInterface;

/**
 * Class ContactFormatter
 *
 * Formats contact data from API responses.
 *
 * `/contacts/find-one-by?email=` returns a
 * shape byte-identical to `/contacts/{uuid}`, so one alias serves both.
 * Docs mark the deprecated `attributes` list in favor of `current_values`;
 * live still populates both — this formatter reads the deprecated list only
 * to pull `firstname`/`lastname` (there is no first-class name field), but
 * exposes `current_values` verbatim as the formatted `attributes` key.
 *
 * @package Leat\Infrastructure\Formatters
 *
 * @phpstan-type LeatContactAttributeEntryRaw array{
 *   attribute?: array{name?: string},
 *   value?: mixed
 * }
 * @phpstan-type LeatContactSubscriptionRaw array{
 *   is_subscribed?: bool,
 *   status?: string,
 *   subscription_type?: array{
 *     uuid?: string,
 *     name?: string,
 *     description?: string,
 *     active?: bool,
 *     strategy?: string|null
 *   }
 * }
 * @phpstan-type LeatContactRaw array{
 *   uuid?: string,
 *   email?: string,
 *   attributes?: list<LeatContactAttributeEntryRaw>,
 *   current_values?: array<string, mixed>,
 *   subscriptions?: list<LeatContactSubscriptionRaw>,
 *   prepaid_balance?: array{balance_in_cents?: int},
 *   credit_balance?: array{balance?: int}
 * }
 * @phpstan-import-type LeatContact from LeatContactRepositoryInterface
 * @phpstan-import-type LeatContactSubscription from LeatContactRepositoryInterface
 * @phpstan-import-type LeatContactSubscriptionType from LeatContactRepositoryInterface
 * @phpstan-import-type LeatContactBalance from LeatContactRepositoryInterface
 */
class ContactFormatter {

	/**
	 * Format a contact from the API response.
	 *
	 * @param array $contact The raw contact payload from the API.
	 * @return LeatContact The formatted contact data.
	 *
	 * @phpstan-param LeatContactRaw $contact
	 */
	public function format( array $contact ): array {
		$subscriptions     = $contact['subscriptions'] ?? array();
		$subscription_list = array();

		if ( $subscriptions ) {
			foreach ( $subscriptions as $subscription ) {
				$type = $subscription['subscription_type'] ?? array();

				$subscription_list[] = array(
					'is_subscribed' => (bool) ( $subscription['is_subscribed'] ?? false ),
					'status'        => $subscription['status'] ?? '',
					'type'          => array(
						'uuid'        => $type['uuid'] ?? null,
						'name'        => $type['name'] ?? '',
						'description' => $type['description'] ?? '',
						'active'      => (bool) ( $type['active'] ?? false ),
						'strategy'    => $type['strategy'] ?? null,
					),
				);
			}
		}

		$attributes     = $contact['attributes'] ?? array();
		$attribute_list = array();

		if ( $attributes ) {
			foreach ( $attributes as $attribute ) {
				if ( isset( $attribute['attribute']['name'] ) ) {
					$attribute_list[ $attribute['attribute']['name'] ] = $attribute['value'] ?? null;
				}
			}
		}

		return array(
			'uuid'          => $contact['uuid'] ?? null,
			'email'         => $contact['email'] ?? '',
			'first_name'    => isset( $attribute_list['firstname'] ) ? $attribute_list['firstname'] : null,
			'last_name'     => isset( $attribute_list['lastname'] ) ? $attribute_list['lastname'] : null,
			'subscriptions' => $subscription_list,
			'attributes'    => $contact['current_values'] ?? array(),
			'balance'       => array(
				'prepaid' => $contact['prepaid_balance']['balance_in_cents'] ?? 0,
				'credits' => $contact['credit_balance']['balance'] ?? 0,
			),
		);
	}
}
