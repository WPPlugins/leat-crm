<?php
/**
 * Server-side earn rule awards.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\Interfaces\LeatContactRepositoryInterface;
use Leat\Domain\Interfaces\LeatCreditReceptionRepositoryInterface;
use Leat\Domain\Interfaces\OperationLockInterface;
use Leat\Domain\Interfaces\WPContactRepositoryInterface;
use Leat\Domain\Interfaces\WPEarnRuleRepositoryInterface;
use Leat\Domain\ValueObjects\LoyaltyMutationOutcome;
use Leat\Logger;
use Leat\Utils\RuleSchedule;

/**
 * Awards a once-only earn rule to a customer from a trusted server-side
 * trigger, such as a custom event fired by another plugin.
 *
 * It follows the same sequence as the /leat/v1/earn-reward claim: the rule
 * must be active, the customer must already be a member (a contact is never
 * created here) in one of the rule's tiers when it is limited to tiers (an
 * unreadable tier awards nothing), the claim is recorded before credits are issued so the
 * reward log's unique key refuses a second award, and the record is removed
 * again when issuing fails so a later trigger can retry.
 *
 * @package Leat\Application\Services
 */
class EarnRuleAwarder {

	public const AWARDED         = 'awarded';
	public const ALREADY_CLAIMED = 'already_claimed';
	public const NOT_ELIGIBLE    = 'not_eligible';
	public const NOT_A_MEMBER    = 'not_a_member';
	public const NOT_IN_TIER     = 'not_in_tier';
	public const BUSY            = 'busy';
	public const FAILED          = 'failed';
	// Leat did not confirm the credits: the claim stands and the award is kept for the merchant.
	public const UNCONFIRMED = 'unconfirmed';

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
	 * Reward log repository.
	 *
	 * @var WPContactRepositoryInterface
	 */
	private $reward_logs;

	/**
	 * Leat contact repository.
	 *
	 * @var LeatContactRepositoryInterface
	 */
	private $contacts;

	/**
	 * Leat credit reception repository.
	 *
	 * @var LeatCreditReceptionRepositoryInterface
	 */
	private $credit_receptions;

	/**
	 * Cross-request operation lock.
	 *
	 * @var OperationLockInterface
	 */
	private $operation_lock;

	/**
	 * Tier gate for rules limited to chosen tiers.
	 *
	 * @var EarnRuleTierGate
	 */
	private $tier_gate;

	/**
	 * Constructor.
	 *
	 * @param Logger                                 $logger            Logger.
	 * @param WPEarnRuleRepositoryInterface          $earn_rules        Earn rule repository.
	 * @param WPContactRepositoryInterface           $reward_logs       Reward log repository.
	 * @param LeatContactRepositoryInterface         $contacts          Leat contact repository.
	 * @param LeatCreditReceptionRepositoryInterface $credit_receptions Leat credit reception repository.
	 * @param OperationLockInterface                 $operation_lock    Cross-request operation lock.
	 * @param EarnRuleTierGate                       $tier_gate         Tier gate for rules limited to chosen tiers.
	 */
	public function __construct(
		Logger $logger,
		WPEarnRuleRepositoryInterface $earn_rules,
		WPContactRepositoryInterface $reward_logs,
		LeatContactRepositoryInterface $contacts,
		LeatCreditReceptionRepositoryInterface $credit_receptions,
		OperationLockInterface $operation_lock,
		EarnRuleTierGate $tier_gate
	) {
		$this->logger            = $logger;
		$this->earn_rules        = $earn_rules;
		$this->reward_logs       = $reward_logs;
		$this->contacts          = $contacts;
		$this->credit_receptions = $credit_receptions;
		$this->operation_lock    = $operation_lock;
		$this->tier_gate         = $tier_gate;
	}

	/**
	 * Award a once-only earn rule to a customer.
	 *
	 * @param int         $user_id      WordPress user ID of the customer.
	 * @param array       $rule         Formatted earn rule.
	 * @param string|null $contact_uuid The customer's Leat contact UUID when the caller already
	 *                                  knows it; looked up (never created) otherwise.
	 * @return string One of the outcome constants of this class.
	 */
	public function award_once( int $user_id, array $rule, ?string $contact_uuid = null ): string {
		$rule_id = (int) ( $rule['id'] ?? 0 );
		$type    = (string) ( $rule['type']['value'] ?? '' );
		$credits = (int) ( $rule['credits']['value'] ?? 0 );

		if ( $user_id <= 0 || $rule_id <= 0 || $credits <= 0 ) {
			return self::NOT_ELIGIBLE;
		}

		if ( 'publish' !== ( $rule['status']['value'] ?? '' ) || ! RuleSchedule::is_rule_active( $rule ) ) {
			return self::NOT_ELIGIBLE;
		}

		// Only once-only types may be awarded here: the reward log refuses a second row per rule.
		if ( ! $this->earn_rules->is_rule_claimable_once( $rule_id ) ) {
			return self::NOT_ELIGIBLE;
		}

		if ( $this->earn_rules->has_user_claimed_rule( $user_id, $rule_id ) ) {
			return self::ALREADY_CLAIMED;
		}

		if ( null === $contact_uuid || '' === $contact_uuid ) {
			$contact_uuid = $this->find_member_uuid( $user_id );
			if ( null === $contact_uuid ) {
				return self::NOT_A_MEMBER;
			}
		}

		// A rule limited to tiers is only awarded to members in one of them; an unreadable tier awards nothing.
		$tier_check = $this->tier_gate->check( $rule, $contact_uuid, $user_id );
		if ( EarnRuleTierGate::NOT_IN_TIER === $tier_check ) {
			return self::NOT_IN_TIER;
		}
		if ( EarnRuleTierGate::ALLOWED !== $tier_check ) {
			// Nothing retries a custom event on its own: the code that fired it has to fire it again.
			$this->log_outcome( 'error', 'Earn rule award failed: the member\'s Leat tier could not be read, so nothing was awarded. Fire the event again to retry.', $user_id, $rule_id, $type );
			return self::FAILED;
		}

		// Same lock as the /leat/v1/earn-reward claim, so a claim and a trigger never both award.
		$lock = $this->operation_lock->acquire( "earn-reward:{$user_id}:{$rule_id}" );
		if ( null === $lock ) {
			$this->log_outcome( 'warning', 'Earn rule award skipped: another award for this customer and rule is in progress', $user_id, $rule_id, $type );
			return self::BUSY;
		}

		try {
			// Revalidate inside the lock so concurrent triggers cannot both award.
			// @phpstan-ignore-next-line Another request may have recorded the claim while this one waited for the lock.
			if ( $this->earn_rules->has_user_claimed_rule( $user_id, $rule_id ) ) {
				return self::ALREADY_CLAIMED;
			}

			// Record the claim first: the database refuses a second row for the same user and rule.
			if ( ! $this->reward_logs->add_reward_log( $user_id, $rule_id, $credits ) ) {
				// @phpstan-ignore-next-line The claimed state can change between the two checks.
				if ( $this->earn_rules->has_user_claimed_rule( $user_id, $rule_id ) ) {
					return self::ALREADY_CLAIMED;
				}

				$this->log_outcome( 'error', 'Earn rule award failed: the claim could not be recorded', $user_id, $rule_id, $type );
				return self::FAILED;
			}

			try {
				$outcome = $this->credit_receptions->apply_credits_with_outcome( $contact_uuid, $credits );
			} catch ( \Throwable $e ) {
				$outcome = LoyaltyMutationOutcome::ambiguous( $e->getMessage() );
			}

			if ( $outcome->is_rejected() ) {
				// Leat refused, so nothing was issued: a later trigger must be able to award again.
				$this->reward_logs->remove_reward_log( $user_id, $rule_id );
				$this->log_outcome( 'error', 'Earn rule award failed: Leat refused the credits (' . $outcome->get_message() . ')', $user_id, $rule_id, $type );
				return self::FAILED;
			}

			if ( ! $outcome->is_confirmed() ) {
				// The credits may have been issued. Keep the claim, so they are never issued twice.
				UnconfirmedEarnAwards::record( $user_id, $rule_id, (int) $credits, $outcome->get_message() );
				$this->log_outcome( 'warning', 'Earn rule award not confirmed by Leat: the claim is kept, check the customer\'s balance in Leat (' . $outcome->get_message() . ')', $user_id, $rule_id, $type, $credits );
				return self::UNCONFIRMED;
			}
		} finally {
			$this->operation_lock->release( $lock );
		}

		$this->log_outcome( 'info', 'Earn rule awarded', $user_id, $rule_id, $type, $credits );

		return self::AWARDED;
	}

	/**
	 * The Leat contact UUID of an enrolled customer.
	 *
	 * @param int $user_id WordPress user ID.
	 * @return string|null Null when the customer has no contact or Leat cannot be reached.
	 */
	private function find_member_uuid( int $user_id ): ?string {
		$result = $this->contacts->get_by_wp_id_status( (string) $user_id );

		if ( 'ok' !== ( $result['status'] ?? '' ) ) {
			return null;
		}

		$uuid = $result['contact']['uuid'] ?? null;

		return is_string( $uuid ) && '' !== $uuid ? $uuid : null;
	}

	/**
	 * Log an award outcome.
	 *
	 * @param string   $level   Logger method: info, warning or error.
	 * @param string   $message Message.
	 * @param int      $user_id WordPress user ID.
	 * @param int      $rule_id Earn rule ID.
	 * @param string   $type    Earn rule type.
	 * @param int|null $credits Credits awarded, when any.
	 * @return void
	 */
	private function log_outcome( string $level, string $message, int $user_id, int $rule_id, string $type, ?int $credits = null ): void {
		$context = array(
			'user_id'      => $user_id,
			'earn_rule_id' => $rule_id,
			'type'         => $type,
		);

		if ( null !== $credits ) {
			$context['credits'] = $credits;
		}

		$this->logger->{$level}( $message, $context );
	}
}
