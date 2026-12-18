<?php
/**
 * Tier gating for earn rules.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Domain\Interfaces\LeatTierRepositoryInterface;
use Leat\Infrastructure\Constants\EarnRuleTypes;
use Leat\Logger;
use Leat\Utils\EarnRuleFields;

/**
 * Decides whether a member may earn a rule that is limited to chosen tiers.
 *
 * A rule with no tiers is open to every member, as before tiers could be set,
 * and costs no Leat call. A rule with tiers is only awarded to a member whose
 * current Leat tier is one of them. It fails closed: when the member's tier
 * cannot be read, nothing is awarded and the refusal is logged.
 *
 * Place order rules are never gated here: Leat computes order points itself,
 * so the plugin has no say in them.
 *
 * @package Leat\Application\Services
 */
class EarnRuleTierGate {

	public const ALLOWED          = 'allowed';
	public const NOT_IN_TIER      = 'not_in_tier';
	public const TIER_UNAVAILABLE = 'tier_unavailable';

	/**
	 * Leat tier repository.
	 *
	 * @var LeatTierRepositoryInterface
	 */
	private $tiers;

	/**
	 * Logger.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Constructor.
	 *
	 * @param LeatTierRepositoryInterface $tiers  Leat tier repository.
	 * @param Logger                      $logger Logger.
	 */
	public function __construct( LeatTierRepositoryInterface $tiers, Logger $logger ) {
		$this->tiers  = $tiers;
		$this->logger = $logger;
	}

	/**
	 * The tiers a formatted earn rule is limited to.
	 *
	 * @param array $rule Formatted earn rule.
	 * @return string[] Tier UUIDs; [] when every member may earn it.
	 */
	public static function rule_tier_uuids( array $rule ): array {
		if ( EarnRuleTypes::PLACE_ORDER === ( $rule['type']['value'] ?? '' ) ) {
			return array();
		}

		return EarnRuleFields::stored_tier_uuids( $rule['leatTierUuids'] ?? null );
	}

	/**
	 * Whether a member may earn a rule, given the rule's tiers.
	 *
	 * @param array  $rule         Formatted earn rule.
	 * @param string $contact_uuid The member's Leat contact UUID.
	 * @param int    $user_id      WordPress user ID, for the log.
	 * @return string One of the constants of this class.
	 */
	public function check( array $rule, string $contact_uuid, int $user_id ): string {
		$allowed = self::rule_tier_uuids( $rule );
		if ( array() === $allowed ) {
			return self::ALLOWED;
		}

		$context = array(
			'user_id'      => $user_id,
			'earn_rule_id' => (int) ( $rule['id'] ?? 0 ),
			'tiers'        => $allowed,
		);

		$result = '' === $contact_uuid ? array( 'status' => 'unavailable' ) : $this->tiers->get_by_contact_uuid_status( $contact_uuid );

		if ( 'ok' !== $result['status'] ) {
			$this->logger->warning( 'Earn rule not awarded: the member\'s Leat tier could not be read, and this rule is limited to tiers', $context );
			return self::TIER_UNAVAILABLE;
		}

		$tier_uuid = $result['tier']['id'] ?? null;

		if ( is_string( $tier_uuid ) && in_array( $tier_uuid, $allowed, true ) ) {
			return self::ALLOWED;
		}

		$context['member_tier'] = $tier_uuid;
		$this->logger->info( 'Earn rule not awarded: the member is not in one of the rule\'s tiers', $context );

		return self::NOT_IN_TIER;
	}
}
