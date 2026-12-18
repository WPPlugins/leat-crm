<?php
/**
 * Custom event earn rules.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\Interfaces\WPEarnRuleRepositoryInterface;
use Leat\Logger;
use Leat\Utils\EarnRuleFields;

/**
 * Awards custom event earn rules when another plugin or theme reports that a customer completed the action.
 *
 * Example: `do_action( 'leat_custom_event', $user_id, 'left-a-review' );`
 *
 * The active custom event rule with that event key awards its credits once
 * per customer. The customer must already be a member of the loyalty program;
 * nothing happens for guests, unknown users, unknown keys or a store that is
 * not connected to Leat. Custom event rules can never be claimed from the
 * storefront or through the /leat/v1/earn-reward endpoint.
 *
 * After each attempt the `leat_custom_event_result` action reports the
 * outcome (one of the EarnRuleAwarder constants) for every matching rule.
 *
 * @package Leat\Application\Services
 */
class CustomEventService {

	/**
	 * The public action other code fires.
	 */
	public const ACTION = 'leat_custom_event';

	/**
	 * Logger.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Earn rule repository.
	 *
	 * @var WPEarnRuleRepositoryInterface
	 */
	private $earn_rules;

	/**
	 * Server-side award service.
	 *
	 * @var EarnRuleAwarder
	 */
	private $awarder;

	/**
	 * Constructor.
	 *
	 * @param Logger                        $logger     Logger.
	 * @param WPEarnRuleRepositoryInterface $earn_rules Earn rule repository.
	 * @param EarnRuleAwarder               $awarder    Server-side award service.
	 */
	public function __construct( Logger $logger, WPEarnRuleRepositoryInterface $earn_rules, EarnRuleAwarder $awarder ) {
		$this->logger     = $logger;
		$this->earn_rules = $earn_rules;
		$this->awarder    = $awarder;
	}

	/**
	 * Hook the public action.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( self::ACTION, array( $this, 'handle' ), 10, 2 );
	}

	/**
	 * Award the custom event rule that matches an event key.
	 *
	 * @param mixed $user_id   WordPress user ID of the customer.
	 * @param mixed $event_key Event key of the rule, as entered in the admin.
	 * @return void
	 */
	public function handle( $user_id = 0, $event_key = '' ): void {
		$user_id   = is_numeric( $user_id ) ? (int) $user_id : 0;
		$event_key = EarnRuleFields::normalize_event_key( $event_key );

		if ( $user_id <= 0 || null === $event_key || '' === $event_key ) {
			$this->logger->warning( 'leat_custom_event ignored: it needs a user ID and an event key' );
			return;
		}

		if ( ! get_userdata( $user_id ) ) {
			$this->logger->warning( 'leat_custom_event ignored: no such user', array( 'user_id' => $user_id ) );
			return;
		}

		foreach ( $this->earn_rules->get_custom_event_rules( $event_key ) as $rule ) {
			$outcome = $this->awarder->award_once( $user_id, $rule );

			/**
			 * Fires after a custom event was matched to an earn rule.
			 *
			 * @param string $outcome   One of the EarnRuleAwarder outcome constants: 'awarded', 'already_claimed',
			 *                          'not_eligible', 'not_a_member', 'not_in_tier' (the rule is limited to
			 *                          tiers the member is not in), 'busy', 'failed' (also when the member's
			 *                          tier could not be read for a rule limited to tiers) or 'unconfirmed'
			 *                          (Leat's answer to the award was lost: the claim is kept so it is not
			 *                          paid twice, and the merchant is shown it to check in Leat).
			 * @param int    $user_id   WordPress user ID of the customer.
			 * @param string $event_key Event key.
			 * @param int    $rule_id   Earn rule ID.
			 */
			do_action( 'leat_custom_event_result', $outcome, $user_id, $event_key, (int) ( $rule['id'] ?? 0 ) );
		}
	}
}
