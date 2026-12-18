<?php
/**
 * What needs the merchant's attention, for the Leat admin Home page.
 *
 * @package Leat\Admin
 */

namespace Leat\Admin;

use Leat\Domain\Services\RewardOrderStatuses;
use Leat\Infrastructure\Services\ConnectionStatus;
use Leat\Infrastructure\Services\WebhookManager;

/**
 * Gathers the problems the Leat admin notices report, so Home lists them in one place with a
 * link to the page that fixes each (#298). The notices themselves are unchanged; the same
 * conditions and the same capability apply here.
 */
class HomeAttention {

	/**
	 * Connection state.
	 *
	 * @var ConnectionStatus
	 */
	private ConnectionStatus $connection_status;

	/**
	 * Reward and withdraw statuses that overlap.
	 *
	 * @var RewardStatusOverlapNotice
	 */
	private RewardStatusOverlapNotice $overlap;

	/**
	 * Reward redemptions whose points were not returned.
	 *
	 * @var UnreturnedRewardReceptions
	 */
	private UnreturnedRewardReceptions $unreturned;

	/**
	 * Constructor.
	 *
	 * @param ConnectionStatus           $connection_status Connection state.
	 * @param RewardStatusOverlapNotice  $overlap           Overlapping order statuses.
	 * @param UnreturnedRewardReceptions $unreturned        Unreturned reward redemptions.
	 */
	public function __construct( ConnectionStatus $connection_status, RewardStatusOverlapNotice $overlap, UnreturnedRewardReceptions $unreturned ) {
		$this->connection_status = $connection_status;
		$this->overlap           = $overlap;
		$this->unreturned        = $unreturned;
	}

	/**
	 * The problems to show, each with where to fix it.
	 *
	 * @return array<int, array{message:string, route:string, action:string}>
	 */
	public function items(): array {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return array();
		}

		$items = array();

		if ( ! $this->connection_status->is_connected() ) {
			$missing = $this->connection_status->missing_fields();
			$items[] = array(
				'message' => array() === $missing
					? __( 'The configured Leat Shop ID does not belong to the connected Leat account. Orders cannot be synced and gift cards cannot be funded until the correct shop is selected.', 'leat-crm' )
					/* translators: %s: comma-separated list of missing Leat connection fields, e.g. "API Key, Shop ID". */
					: sprintf( __( 'Leat is not fully connected. Missing: %s.', 'leat-crm' ), implode( ', ', array_map( array( self::class, 'field_label' ), $missing ) ) ),
				'route'   => 'settings/general',
				'action'  => array() === $missing ? __( 'Review Leat settings', 'leat-crm' ) : __( 'Finish connecting Leat', 'leat-crm' ),
			);
		}

		$previous = count( WebhookManager::recorded_previous_address_subscriptions() );
		if ( $previous > 0 ) {
			$items[] = array(
				/* translators: %d: number of webhook subscriptions. */
				'message' => sprintf( _n( '%d Leat webhook subscription still points at a previous address of this site, or at a copy of another site.', '%d Leat webhook subscriptions still point at a previous address of this site, or at a copy of another site.', $previous, 'leat-crm' ), $previous ),
				'route'   => 'settings/webhooks',
				'action'  => __( 'Review webhooks', 'leat-crm' ),
			);
		}

		$conflicts = count( WebhookManager::recorded_conflicts() );
		if ( $conflicts > 0 ) {
			$items[] = array(
				/* translators: %d: number of webhook events. */
				'message' => sprintf( _n( '%d Leat webhook event goes to another site connected to this Leat account, so this site does not receive it.', '%d Leat webhook events go to another site connected to this Leat account, so this site does not receive them.', $conflicts, 'leat-crm' ), $conflicts ),
				'route'   => 'settings/webhooks',
				'action'  => __( 'Review webhooks', 'leat-crm' ),
			);
		}

		$overlap = $this->overlap->overlapping_statuses();
		if ( array() !== $overlap ) {
			$items[] = array(
				/* translators: %s: comma-separated order status names. */
				'message' => sprintf( __( 'Leat awards no points on %s, because that status also takes points back. Untick it under "Reward order statuses" or "Take points back on these order statuses".', 'leat-crm' ), RewardOrderStatuses::names( $overlap ) ),
				'route'   => 'points-on-orders',
				'action'  => __( 'Points on orders', 'leat-crm' ),
			);
		}

		$unreturned = count( $this->unreturned->get_entries() );
		if ( $unreturned > 0 ) {
			$items[] = array(
				'message' => $unreturned >= UnreturnedRewardReceptions::LIST_LIMIT
					/* translators: %d: the most reward redemptions the list shows, e.g. 100. */
					? sprintf( __( 'At least %d reward redemptions failed and their points were not returned to the customers.', 'leat-crm' ), UnreturnedRewardReceptions::LIST_LIMIT )
					/* translators: %d: number of reward redemptions whose points were not returned. */
					: sprintf( _n( '%d reward redemption failed and its points were not returned to the customer.', '%d reward redemptions failed and their points were not returned to the customers.', $unreturned, 'leat-crm' ), $unreturned ),
				'route'   => 'customers',
				'action'  => __( 'Review them', 'leat-crm' ),
			);
		}

		return $items;
	}

	/**
	 * The label of a missing connection field, as the connection notice names it.
	 *
	 * @param string $field "api_key" or "shop_uuid".
	 * @return string
	 */
	private static function field_label( string $field ): string {
		switch ( $field ) {
			case 'api_key':
				return __( 'API Key', 'leat-crm' );
			case 'shop_uuid':
				return __( 'Shop ID', 'leat-crm' );
			default:
				return $field;
		}
	}
}
