<?php
/**
 * Shop UUID validity verdict.
 *
 * @package Leat\Infrastructure\Services
 */

namespace Leat\Infrastructure\Services;

use Leat\Domain\Interfaces\LeatShopRepositoryInterface;
use Leat\Infrastructure\Repositories\LeatShopRepository;

/**
 * Maintains a stored verdict on whether the configured shop UUID belongs to
 * the connected Leat account.
 *
 * A present-but-foreign shop UUID (for example one left behind after switching
 * a site between two Leat accounts) passes the presence checks in
 * {@see ConnectionStatus}, yet makes every API call that carries a shop UUID —
 * gift card funding, credit receptions, prepaid transactions — fail with
 * "Shop not found", silently, order after order. This service closes that gap:
 * it periodically checks the stored UUID against the account's actual shop
 * list and records a verdict that {@see ConnectionStatus::shop_uuid_invalid()}
 * and the site-wide {@see \Leat\Admin\ConnectionNotice} read.
 *
 * The verdict lives in an option so per-request consumers only ever pay an
 * option read; the API lookup runs at most once per hour, from admin requests
 * only. Fail-open by design: only a successfully fetched, non-empty shop list
 * may change the verdict. Transport failures and empty responses keep the
 * previous state, so an API outage can never degrade a healthy site.
 *
 * @package Leat\Infrastructure\Services
 */
class ShopValidity {

	/**
	 * Option storing the current verdict (VERDICT_VALID or VERDICT_INVALID).
	 * Absent means unverified, which consumers must treat as valid.
	 */
	public const VERDICT_OPTION = 'leat_shop_uuid_validity';

	/**
	 * Throttle transient: while present, maybe_refresh() does nothing.
	 */
	public const RECHECK_TRANSIENT = 'leat_shop_validity_checked';

	/**
	 * One-shot cron hook scheduled after a settings save.
	 *
	 * Settings are saved through the admin SPA's REST endpoints, which never
	 * fire admin_init — without this event, a session that saves and closes
	 * the SPA would leave the verdict absent (fail-open) until the next
	 * classic admin page load. Running in a fresh cron request also
	 * guarantees the API client is built with the just-saved credentials.
	 */
	public const RECHECK_EVENT = 'leat_shop_validity_recheck';

	/**
	 * Verdict value: the stored shop UUID is in the connected account's list.
	 */
	public const VERDICT_VALID = 'valid';

	/**
	 * Verdict value: the stored shop UUID is definitively not in the connected
	 * account's shop list.
	 */
	public const VERDICT_INVALID = 'invalid';

	/**
	 * Shop repository.
	 *
	 * @var LeatShopRepositoryInterface
	 */
	private LeatShopRepositoryInterface $shops;

	/**
	 * Constructor.
	 *
	 * @param LeatShopRepositoryInterface $shops Shop repository.
	 */
	public function __construct( LeatShopRepositoryInterface $shops ) {
		$this->shops = $shops;
	}

	/**
	 * Registers the refresh hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'admin_init', array( $this, 'maybe_refresh' ) );
		add_action( 'leat_settings_updated', array( $this, 'invalidate' ) );
		add_action( self::RECHECK_EVENT, array( $this, 'refresh' ) );
	}

	/**
	 * Refreshes the verdict at most once per throttle window.
	 *
	 * @return void
	 */
	public function maybe_refresh(): void {
		if ( false !== get_transient( self::RECHECK_TRANSIENT ) ) {
			return;
		}

		// Set the throttle before refreshing so a failing API is retried once
		// per window, not on every admin request.
		set_transient( self::RECHECK_TRANSIENT, 1, HOUR_IN_SECONDS );

		$this->refresh();
	}

	/**
	 * Drops the stored verdict and caches so the next admin request recomputes.
	 *
	 * Deliberately does NOT recompute inline: a settings save may have just
	 * changed the API key, and services built earlier in the same request (the
	 * API client, the repository's cached shop list) can still reflect the old
	 * account — validating now could pin a verdict computed against the wrong
	 * tenant. An absent verdict counts as valid, so the site runs normally
	 * until the next admin request re-verifies with fresh state.
	 *
	 * @return void
	 */
	public function invalidate(): void {
		delete_option( self::VERDICT_OPTION );
		delete_transient( self::RECHECK_TRANSIENT );
		delete_transient( LeatShopRepository::LIST_TRANSIENT );

		// Recompute soon in a fresh request (see RECHECK_EVENT).
		if ( ! wp_next_scheduled( self::RECHECK_EVENT ) ) {
			wp_schedule_single_event( time() + MINUTE_IN_SECONDS, self::RECHECK_EVENT );
		}
	}

	/**
	 * Computes and stores the verdict from the account's live shop list.
	 *
	 * @return void
	 */
	public function refresh(): void {
		$shop_uuid = trim( (string) get_option( 'leat_shop_uuid', '' ) );

		if ( '' === $shop_uuid ) {
			// Presence is ConnectionStatus's concern; a validity verdict for a
			// shop that is no longer configured must not linger.
			delete_option( self::VERDICT_OPTION );
			return;
		}

		$shops = $this->shops->list();

		if ( null === $shops || array() === $shops ) {
			// Indeterminate: the API was unreachable (null) or returned no
			// shops (which a connected account should never do). Keep the
			// previous verdict rather than guessing.
			return;
		}

		foreach ( $shops as $shop ) {
			if ( isset( $shop['uuid'] ) && $shop['uuid'] === $shop_uuid ) {
				update_option( self::VERDICT_OPTION, self::VERDICT_VALID );
				return;
			}
		}

		update_option( self::VERDICT_OPTION, self::VERDICT_INVALID );
	}
}
