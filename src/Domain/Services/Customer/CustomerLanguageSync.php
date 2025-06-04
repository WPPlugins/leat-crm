<?php

namespace Leat\Domain\Services\Customer;

use Leat\Infrastructure\Repositories\LeatContactRepository;
use Leat\Utils\Logger;
use Leat\Utils\Common;

/**
 * Handles synchronization of customer language preferences.
 *
 * @package Leat\Domain\Services\Customer
 */
class CustomerLanguageSync {

	/**
	 * @var LeatContactRepository
	 */
	private $contact_repository;

	/**
	 * @var Logger
	 */
	private $logger;

	/**
	 * Constructor.
	 *
	 * @param LeatContactRepository $contact_repository
	 */
	public function __construct( LeatContactRepository $contact_repository ) {
		$this->contact_repository = $contact_repository;
		$this->logger             = new Logger();
	}

	/**
	 * Initialize the service and register hooks.
	 */
	public function init(): void {
		// Hook into language switching for logged-in users
		add_action( 'init', [ $this, 'sync_language_on_init' ], 20 );

		// WPML language switch hook
		add_action( 'wpml_language_has_switched', [ $this, 'sync_language_on_wpml_switch' ] );

		// Polylang language switch hook
		add_action( 'pll_language_defined', [ $this, 'sync_language_on_polylang_switch' ] );
	}

	/**
	 * Sync language on init for logged-in users.
	 * This captures language changes between page loads.
	 */
	public function sync_language_on_init(): void {
		if ( ! is_user_logged_in() ) {
			return;
		}

		$user_id = get_current_user_id();
		$this->sync_user_language( $user_id );
	}

	/**
	 * Sync language when WPML language is switched.
	 */
	public function sync_language_on_wpml_switch(): void {
		if ( ! is_user_logged_in() ) {
			return;
		}

		$user_id = get_current_user_id();
		$this->sync_user_language( $user_id );
	}

	/**
	 * Sync language when Polylang language is switched.
	 */
	public function sync_language_on_polylang_switch(): void {
		if ( ! is_user_logged_in() ) {
			return;
		}

		$user_id = get_current_user_id();
		$this->sync_user_language( $user_id );
	}

	/**
	 * Sync user language to Leat.
	 *
	 * @param int $user_id User ID.
	 */
	private function sync_user_language( int $user_id ): void {
		try {
			$uuid = get_user_meta( $user_id, 'leat_uuid', true );

			if ( ! $uuid ) {
				$this->logger->debug( 'No Leat UUID found for user, skipping language sync', [ 'user_id' => $user_id ] );
				return;
			}

			// Get the current language
			$current_language = Common::get_current_language();

			// Get the last synced language from user meta
			$last_synced_language = get_user_meta( $user_id, 'leat_last_synced_language', true );

			// Only sync if language has changed
			if ( $current_language === $last_synced_language ) {
				return;
			}

			$this->logger->info(
				'Syncing user language',
				[
					'user_id'          => $user_id,
					'uuid'             => $uuid,
					'current_language' => $current_language,
					'previous_language' => $last_synced_language,
				]
			);

			// Update only the language attribute
			$attributes = [
				'wp_current_language' => $current_language,
			];

			$result = $this->contact_repository->update( $uuid, $attributes );

			if ( $result ) {
				// Update the last synced language
				update_user_meta( $user_id, 'leat_last_synced_language', $current_language );

				$this->logger->info(
					'Language synced successfully',
					[
						'user_id'  => $user_id,
						'language' => $current_language,
					]
				);
			}
		} catch ( \Throwable $th ) {
			$this->logger->error( 'Error syncing user language: ' . $th->getMessage() );
		}
	}
}