<?php
/**
 * Leat work that waits in Action Scheduler.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Infrastructure\Services\ConnectionStatus;
use Leat\Logger;

/**
 * Keeps scheduled Leat work pending while the site is not connected to Leat.
 *
 * Several kinds of Leat work wait in Action Scheduler, and each needs Leat:
 *
 * - a retry of a gift card tender hold release Leat did not confirm (GiftcardManager);
 * - a check of an order's unconfirmed returns, or a retry of return work that found
 *   the order busy (ReturnHandler);
 * - a retry of returning a reward's points for a busy order (RewardPointsReturnService);
 * - a scheduled gift card send, or an automatic retry of issuing an order's gift cards
 *   (GiftcardProductService).
 *
 * While the site is disconnected, the services behind the first three are not loaded,
 * so a due action would find no callback and Action Scheduler would mark it failed for
 * good: the customer's gift card stays debited, the order's returns stay unconfirmed and
 * the reward's points stay spent, with nothing scheduling them again. Instead this
 * service stands in for them while disconnected and schedules each due action again,
 * with the same arguments and group, an hour later, until the site is connected again
 * and it runs as usual. A due send or issuing retry runs in GiftcardProductService, which
 * waits the same way.
 *
 * The same arguments matter: they carry the attempt, which is not counted because nothing
 * was tried, and refunds and cancellations unschedule gift card sends by their exact
 * arguments, so a copy with other arguments would be sent anyway.
 *
 * Not connection-gated, by design: it is what runs while disconnected.
 */
class PendingLeatActions {

	/**
	 * Action Scheduler group of every gift card action.
	 *
	 * @var string
	 */
	public const GROUP = 'leat-giftcards';

	/**
	 * Hook of a scheduled send of an order's gift cards.
	 *
	 * @var string
	 */
	public const ORDER_SEND_HOOK = 'leat_giftcard_send_scheduled';

	/**
	 * Seconds a due action waits before it checks the connection again.
	 *
	 * An hour: each wait leaves a completed action in the Action Scheduler log, and
	 * after reconnecting the work is at most an hour late.
	 *
	 * @var int
	 */
	public const DEFER_DELAY = 3600;

	/**
	 * Most arguments a stood-in action has (ReturnHandler: order ID, work, attempt).
	 *
	 * @var int
	 */
	private const MAX_ARGS = 3;

	/**
	 * Connection state.
	 *
	 * @var ConnectionStatus
	 */
	private $connection_status;

	/**
	 * Logger.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Constructor.
	 *
	 * @param ConnectionStatus $connection_status Connection state.
	 * @param Logger           $logger            Logger.
	 */
	public function __construct( ConnectionStatus $connection_status, Logger $logger ) {
		$this->connection_status = $connection_status;
		$this->logger            = $logger;
	}

	/**
	 * The hooks whose real callback is not loaded while disconnected, with their group.
	 *
	 * Each passes a plain list of arguments, so the arguments a callback receives are
	 * exactly the stored ones.
	 *
	 * @return array<string, string> Hook => group.
	 */
	public static function stand_in_hooks(): array {
		return array(
			GiftcardManager::RETRY_RELEASE_HOOK   => GiftcardManager::RETRY_RELEASE_GROUP,
			ReturnHandler::CHECK_HOOK             => ReturnHandler::CHECK_GROUP,
			RewardPointsReturnService::RETRY_HOOK => RewardPointsReturnService::RETRY_GROUP,
			OrderProcessor::AWARD_RETRY_HOOK      => OrderProcessor::AWARD_RETRY_GROUP,
			OrderEditPointsAdjuster::RETRY_HOOK   => OrderEditPointsAdjuster::RETRY_GROUP,
		);
	}

	/**
	 * Every hook counted as pending Leat work, with its group.
	 *
	 * @return array<string, string> Hook => group.
	 */
	public static function pending_hooks(): array {
		return self::stand_in_hooks() + array(
			self::ORDER_SEND_HOOK                       => self::GROUP,
			GiftcardProductService::LINE_SEND_HOOK      => self::GROUP,
			GiftcardProductService::ISSUANCE_RETRY_HOOK => self::GROUP,
		);
	}

	/**
	 * While disconnected, stand in for the callbacks that are not loaded.
	 *
	 * The Container skips their services on exactly this condition, so each hook
	 * always has one callback: the real one or this one.
	 *
	 * @return void
	 */
	public function init(): void {
		if ( $this->connection_status->is_connected() ) {
			return;
		}

		foreach ( array_keys( self::stand_in_hooks() ) as $hook ) {
			add_action( $hook, array( $this, 'defer_current' ), 10, self::MAX_ARGS );
		}
	}

	/**
	 * Keep the due action that is running now for when the site is connected again.
	 *
	 * Action Scheduler passes the stored arguments positionally, and WordPress passes
	 * no more than were stored, so these are the action's exact arguments.
	 *
	 * @param mixed ...$args The action's arguments.
	 * @return void
	 */
	public function defer_current( ...$args ): void {
		$hook   = (string) current_action();
		$groups = self::stand_in_hooks();
		if ( ! isset( $groups[ $hook ] ) ) {
			return;
		}

		$this->defer( $hook, $args, $groups[ $hook ] );
	}

	/**
	 * Schedule a due action again, unchanged, for later.
	 *
	 * No duplicate check: the action running now still counts as scheduled for
	 * Action Scheduler, so a check would always find it and drop the copy.
	 *
	 * @param string $hook  Action hook.
	 * @param array  $args  The action's exact arguments.
	 * @param string $group Action group.
	 * @return void
	 */
	public function defer( string $hook, array $args, string $group = self::GROUP ): void {
		if ( ! function_exists( 'as_schedule_single_action' ) ) {
			return;
		}

		as_schedule_single_action( time() + self::DEFER_DELAY, $hook, $args, $group );

		$this->logger->info(
			'A Leat action waits until the site is connected to Leat again',
			array(
				'hook'  => $hook,
				'args'  => $args,
				'delay' => self::DEFER_DELAY,
			)
		);
	}

	/**
	 * How many Leat actions are waiting: gift card hold release retries and scheduled
	 * sends, order return checks and reward point return retries.
	 *
	 * @return int
	 */
	public function count(): int {
		if ( ! function_exists( 'as_get_scheduled_actions' ) ) {
			return 0;
		}

		$count = 0;
		foreach ( self::pending_hooks() as $hook => $group ) {
			$ids = as_get_scheduled_actions(
				array(
					'hook'     => $hook,
					'group'    => $group,
					'status'   => 'pending',
					'per_page' => -1,
				),
				'ids'
			);

			$count += is_array( $ids ) ? count( $ids ) : 0;
		}

		return $count;
	}
}
