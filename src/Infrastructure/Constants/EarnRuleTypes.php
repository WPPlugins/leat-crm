<?php
/**
 * Earn rule types.
 *
 * @package Leat\Infrastructure\Constants
 */

namespace Leat\Infrastructure\Constants;

/**
 * The earn rule types the plugin knows, and how each one is earned.
 *
 * @package Leat\Infrastructure\Constants
 */
class EarnRuleTypes {

	public const PLACE_ORDER         = 'PLACE_ORDER';
	public const CREATE_ACCOUNT      = 'CREATE_ACCOUNT';
	public const CELEBRATE_BIRTHDAY  = 'CELEBRATE_BIRTHDAY';
	public const LIKE_ON_FACEBOOK    = 'LIKE_ON_FACEBOOK';
	public const FOLLOW_ON_INSTAGRAM = 'FOLLOW_ON_INSTAGRAM';
	public const FOLLOW_ON_TIKTOK    = 'FOLLOW_ON_TIKTOK';
	public const FOLLOW_ON_X         = 'FOLLOW_ON_X';
	public const VISIT_LINK          = 'VISIT_LINK';
	public const NEWSLETTER_SIGNUP   = 'NEWSLETTER_SIGNUP';
	public const CUSTOM_EVENT        = 'CUSTOM_EVENT';

	/**
	 * Types a customer may claim directly through the client-facing
	 * /leat/v1/earn-reward endpoint (the "click to claim" social, link,
	 * newsletter, account, and birthday rules). Every other type is awarded
	 * server-side from a verified trigger and must never be claimable from a
	 * client-supplied request. The newsletter and birthday claims each take
	 * their own path that performs the action (subscribing, saving the
	 * birthday) before awarding.
	 *
	 * @var string[]
	 */
	public const MANUAL_CLAIM = array(
		self::LIKE_ON_FACEBOOK,
		self::FOLLOW_ON_TIKTOK,
		self::FOLLOW_ON_INSTAGRAM,
		self::FOLLOW_ON_X,
		self::VISIT_LINK,
		self::NEWSLETTER_SIGNUP,
		self::CREATE_ACCOUNT,
		self::CELEBRATE_BIRTHDAY,
	);

	/**
	 * Types awarded at most once per customer and rule.
	 *
	 * This overlaps with self::MANUAL_CLAIM, but the two lists express
	 * different concerns (manual-claim eligibility vs. duplicate guarding) and
	 * are kept separate on purpose: the server-side custom event rules are
	 * once-only without being claimable.
	 *
	 * @var string[]
	 */
	public const ONCE_ONLY = array(
		self::LIKE_ON_FACEBOOK,
		self::FOLLOW_ON_TIKTOK,
		self::FOLLOW_ON_INSTAGRAM,
		self::FOLLOW_ON_X,
		self::VISIT_LINK,
		self::CREATE_ACCOUNT,
		self::CELEBRATE_BIRTHDAY,
		self::NEWSLETTER_SIGNUP,
		self::CUSTOM_EVENT,
	);
}
