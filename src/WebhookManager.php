<?php

namespace Leat;

use Leat\Api\Connection;
use Leat\Utils\Logger;
use Piggy\Api\Models\WebhookSubscriptions\WebhookSubscription;

class WebhookManager {

	private const WEBHOOK_PREFIX   = 'WordPress: ';
	private const LAST_SYNC_OPTION = 'leat_webhooks_last_sync';
	private const SYNC_INTERVAL    = 24 * 60 * 60;
	private const SYNC_LOCK_OPTION = 'leat_webhooks_sync_lock';
	private const SYNC_LOCK_TIMEOUT = 300; // 5 minutes

	/**
	 * @var Connection
	 */
	private $connection;

	/**
	 * @var Logger
	 */
	private $logger;

	private const REQUIRED_WEBHOOKS = [
		'voucher_updated'  => [
			'name'       => 'WordPress: Voucher Updated',
			'event_type' => 'voucher_updated',
		],
		'voucher_created'  => [
			'name'       => 'WordPress: Voucher Created',
			'event_type' => 'voucher_created',
		],
		'voucher_redeemed' => [
			'name'       => 'WordPress: Voucher Redeemed',
			'event_type' => 'voucher_redeemed',
		],
		'contact_updated'  => [
			'name'       => 'WordPress: Contact Updated',
			'event_type' => 'contact_updated',
			'attributes' => [ 'email', 'firstname', 'lastname' ],
		],
		'giftcard_transaction_created' => [
			'name'       => 'WordPress: Giftcard Transaction Created',
			'event_type' => 'giftcard_transaction_created',
		],
	];

	public function __construct( Connection $connection ) {
		$this->connection = $connection;
		$this->logger     = new Logger();
	}

	/**
	 * Initialize the webhook manager
	 */
	public function init(): void {
		// Register activation hook
		register_activation_hook( LEAT_URL, [ $this, 'install_webhooks' ] );

		// Register daily cron event for periodic checks
		add_action( 'leat_daily_webhook_check', [ $this, 'check_webhooks' ] );

		// Schedule the cron event if not already scheduled
		if ( ! wp_next_scheduled( 'leat_daily_webhook_check' ) ) {
			wp_schedule_event( time(), 'daily', 'leat_daily_webhook_check' );
		}
	}

	/**
	 * Install webhooks on plugin activation
	 */
	public function install_webhooks(): void {
		$this->sync_webhooks();
	}

	/**
	 * Periodic check of webhooks
	 */
	public function check_webhooks(): void {
		$last_sync = get_option( self::LAST_SYNC_OPTION, 0 );
		$now      = time();

		// Only sync if enough time has passed since last sync
		if ( ( $now - $last_sync ) >= self::SYNC_INTERVAL ) {
			$this->sync_webhooks();
		}
	}

	/**
	 * Sync webhooks with Leat API
	 */
	public function sync_webhooks(): void {
		// Prevent concurrent sync operations
		if ( ! $this->acquire_sync_lock() ) {
			$this->logger->debug( 'Webhook sync already in progress, skipping' );
			return;
		}

		try {
			$current_site_url = defined( 'WP_DEBUG' ) && defined( 'LEAT_WEBHOOK_URL' )
			? LEAT_WEBHOOK_URL
			: get_site_url();

			$current_webhook_url = trailingslashit( $current_site_url ) . 'wp-json/leat/private/webhooks';

			$client = $this->connection->init_client();
			if ( ! $client ) {
				return;
			}

			// Check existing webhooks first
			$existing_webhooks = WebhookSubscription::list();
			$needs_reinstall   = false;

			// Check if any webhook URL doesn't match current URL
			foreach ( $existing_webhooks as $webhook ) {
				if ( strpos( $webhook->getName(), self::WEBHOOK_PREFIX ) === 0 ) {
					if ( $webhook->getUrl() !== $current_webhook_url ) {
						$needs_reinstall = true;
						break;
					}
				}
			}

			$result = false;
			if ( $needs_reinstall ) {
				$this->logger->debug( 'Domain changed, reinstalling webhooks' );
				// Delete all existing WordPress webhooks
				foreach ( $existing_webhooks as $webhook ) {
					if ( strpos( $webhook->getName(), self::WEBHOOK_PREFIX ) === 0 ) {
						WebhookSubscription::delete( $webhook->getUuid() );
					}
				}
				$result = $this->ensure_webhooks_installed();
			} else {
				$result = $this->ensure_webhooks_installed();
			}

			if ( $result ) {
				update_option( self::LAST_SYNC_OPTION, time() );
				$this->logger->debug( 'Webhook sync completed successfully' );
			} else {
				$this->logger->error( 'Webhook sync failed' );
			}
		} catch ( \Exception $e ) {
			$this->logger->error( 'Leat webhook sync failed: ' . $e->getMessage() );
		} finally {
			$this->release_sync_lock();
		}
	}

	/**
	 * Clean up when plugin is deactivated
	 */
	public function cleanup(): void {
		// Remove scheduled cron event
		wp_clear_scheduled_hook( 'leat_daily_webhook_check' );

		// Clean up options
		delete_option( self::LAST_SYNC_OPTION );
		delete_option( self::SYNC_LOCK_OPTION );
	}

	/**
	 * Acquire a sync lock to prevent concurrent webhook sync operations
	 *
	 * @return bool True if lock was acquired, false if another sync is in progress
	 */
	private function acquire_sync_lock(): bool {
		$lock_time = get_option( self::SYNC_LOCK_OPTION, 0 );
		$current_time = time();

		// Check if lock exists and is still valid
		if ( $lock_time && ( $current_time - $lock_time ) < self::SYNC_LOCK_TIMEOUT ) {
			return false;
		}

		// Acquire the lock
		update_option( self::SYNC_LOCK_OPTION, $current_time );
		return true;
	}

	/**
	 * Release the sync lock
	 */
	private function release_sync_lock(): void {
		delete_option( self::SYNC_LOCK_OPTION );
	}

	public function ensure_webhooks_installed() {
		$client = $this->connection->init_client();

		// If no client, we don't have an API key, so we can't install webhooks
		if ( ! $client ) {
			return false;
		}

		$site_url = defined( 'WP_DEBUG' ) && defined( 'LEAT_WEBHOOK_URL' )
		? LEAT_WEBHOOK_URL
		: get_site_url();

		$webhook_url = trailingslashit( $site_url ) . 'wp-json/leat/private/webhooks';

		// Generate or get existing webhook secret
		$webhook_secret = get_option( 'leat_webhook_secret' );
		if ( ! $webhook_secret ) {
			$webhook_secret = wp_generate_password( 32, false );
			update_option( 'leat_webhook_secret', $webhook_secret );
		}

		if ( ! $client ) {
			return false;
		}

		try {
			$this->logger->debug( 'Attempting to list existing webhooks', [], true );

			$existing_webhooks = WebhookSubscription::list();
			$webhooks_deleted = false;

						// First, clean up duplicates and unwanted webhooks
			$webhook_groups = [];
			$webhooks_to_delete = [];

			// Group webhooks by event type
			foreach ( $existing_webhooks as $existing_webhook ) {
				if ( strpos( $existing_webhook->getName(), self::WEBHOOK_PREFIX ) === 0 ) {
					$event_type = $existing_webhook->getEventType();

					if ( ! isset( $webhook_groups[ $event_type ] ) ) {
						$webhook_groups[ $event_type ] = [];
					}

					$webhook_groups[ $event_type ][] = $existing_webhook;
				}
			}

			// Process each webhook type
			foreach ( $webhook_groups as $event_type => $webhooks ) {
				$is_required = false;
				$required_config = null;

				// Check if this webhook type is required
				foreach ( self::REQUIRED_WEBHOOKS as $webhook_config ) {
					if ( $webhook_config['event_type'] === $event_type ) {
						$is_required = true;
						$required_config = $webhook_config;
						break;
					}
				}

				if ( ! $is_required ) {
					// Delete all webhooks of this type as they're not required
					foreach ( $webhooks as $webhook ) {
						$webhooks_to_delete[] = $webhook;
					}
				} else {
					// Keep only one webhook of this type, delete the rest
					$kept_webhook = null;

					foreach ( $webhooks as $webhook ) {
						if ( $kept_webhook === null ) {
							// Keep the first one, but check if it needs updating
							$kept_webhook = $webhook;

							// Check if it needs updating
							$needs_update = false;
							$update_data = [
								'url'    => $webhook_url,
								'status' => 'ACTIVE',
								'secret' => $webhook_secret,
							];

							if ( $webhook->getUrl() !== $webhook_url ) {
								$needs_update = true;
							}

							if ( isset( $required_config['attributes'] ) ) {
								$update_data['attributes'] = $required_config['attributes'];
								$needs_update = true; // Always update attributes to ensure they're correct
							}

							if ( $needs_update ) {
								try {
									WebhookSubscription::update( $webhook->getUuid(), $update_data );
									$this->logger->debug( 'Updated webhook ' . $event_type . ' with correct configuration', [], true );
								} catch ( \Exception $e ) {
									$this->logger->error( 'Failed to update webhook ' . $event_type . ': ' . $e->getMessage() );
								}
							}
						} else {
							// Delete duplicate
							$webhooks_to_delete[] = $webhook;
						}
					}
				}
			}

			// Delete all webhooks marked for deletion
			foreach ( $webhooks_to_delete as $webhook ) {
				try {
					WebhookSubscription::delete( $webhook->getUuid() );
					$this->logger->debug( 'Deleted webhook: ' . $webhook->getName() . ' (UUID: ' . $webhook->getUuid() . ')', [], true );
					$webhooks_deleted = true;
				} catch ( \Exception $e ) {
					$this->logger->error( 'Failed to delete webhook ' . $webhook->getName() . ': ' . $e->getMessage() );
				}
			}

			// If we deleted any webhooks, refresh the list to get current state
			if ( $webhooks_deleted ) {
				$this->logger->debug( 'Refreshing webhook list after cleanup', [], true );
				$existing_webhooks = WebhookSubscription::list();
			}

			// Now create any missing webhooks
			foreach ( self::REQUIRED_WEBHOOKS as $key => $webhook_config ) {
				try {
					$exists = false;

					// Check if this webhook type exists
					foreach ( $existing_webhooks as $existing_webhook ) {
						if ( $existing_webhook->getEventType() === $webhook_config['event_type']
							&& strpos( $existing_webhook->getName(), self::WEBHOOK_PREFIX ) === 0
						) {
							$exists = true;
							break;
						}
					}

					if ( ! $exists ) {
						$webhook_data = [
							'name'       => $webhook_config['name'],
							'event_type' => $webhook_config['event_type'],
							'url'        => $webhook_url,
							'status'     => 'ACTIVE',
							'secret'     => $webhook_secret,
						];

						if ( isset( $webhook_config['attributes'] ) ) {
							$webhook_data['attributes'] = $webhook_config['attributes'];
						}

						WebhookSubscription::create( $webhook_data );

						$this->logger->debug( 'Created webhook ' . $webhook_config['event_type'] . ' with URL ' . $webhook_url, [], true );
					}
				} catch ( \Exception $e ) {
					$this->logger->error( 'Failed to process webhook ' . $webhook_config['event_type'] . ': ' . $e->getMessage() );
					continue;
				}
			}

			return true;
		} catch ( \Piggy\Api\Exceptions\Error $e ) {
			$this->logger->error( 'API Error details:', wp_json_encode( $e->getErrors() ) );
			return false;
		} catch ( \TypeError $e ) {
			$this->logger->error(
				'Type Error in SDK:',
				[
					'message' => $e->getMessage(),
					'file'    => $e->getFile(),
					'line'    => $e->getLine(),
				]
			);
			return false;
		} catch ( \Throwable $th ) {
			$this->logger->error(
				'Unexpected error while listing webhooks:',
				[
					'message' => $th->getMessage(),
					'type'    => get_class( $th ),
				]
			);
			return false;
		}
	}

	public function handle_webhook( $event_type, $data ) {
		switch ( $event_type ) {
			case 'contact_updated':
				$this->handle_contact_updated( $data );
				break;
			case 'voucher_updated':
				$this->handle_voucher_updated( $data );
				break;
			case 'voucher_created':
				$this->handle_voucher_created( $data );
				break;
			case 'voucher_deleted':
				$this->handle_voucher_deleted( $data );
				break;
			case 'voucher_redeemed':
				$this->handle_voucher_redeemed( $data );
				break;
			case 'giftcard_transaction_created':
				$this->handle_giftcard_transaction_created( $data );
				break;
		}
	}

	private function handle_voucher_updated( $data ) {
		if ( empty( $data['voucher'] ) ) {
			$this->logger->error(
				'Voucher data missing from webhook payload',
				[
					'data' => $data,
				]
			);
			return;
		}

		$voucher = $data['voucher'];

		do_action( 'leat_webhook_voucher_updated', $voucher );

		$this->logger->debug(
			'Voucher updated webhook processed',
			[
				'voucher' => $voucher,
			]
		);
	}

	private function handle_voucher_created( $data ) {
		if ( empty( $data['voucher'] ) ) {
			$this->logger->error(
				'Voucher data missing from webhook payload',
				[
					'data' => $data,
				]
			);
			return;
		}

		$voucher = $data['voucher'];

		do_action( 'leat_webhook_voucher_created', $voucher );

		$this->logger->debug(
			'Voucher created webhook processed',
			[
				'voucher' => $voucher,
			]
		);
	}

	private function handle_voucher_deleted( $data ) {
		if ( empty( $data['voucher'] ) ) {
			$this->logger->error(
				'Voucher data missing from webhook payload',
				[
					'data' => $data,
				]
			);
			return;
		}

		$voucher = $data['voucher'];

		do_action( 'leat_webhook_voucher_deleted', $voucher );

		$this->logger->debug(
			'Voucher deleted webhook processed',
			[
				'voucher' => $voucher,
			]
		);
	}

	private function handle_contact_updated( $data ) {
		if ( empty( $data['contact'] ) ) {
			$this->logger->error( 'Contact data missing from webhook payload' );
			return;
		}

		$contact = $data['contact'];

		do_action( 'leat_webhook_contact_updated', $contact );

		$this->logger->debug(
			'Contact updated webhook processed',
			[
				'contact_uuid'  => $contact['uuid'],
				'contact_email' => $contact['email'],
			]
		);
	}

	private function handle_voucher_redeemed( $data ) {
		if ( empty( $data['voucher'] ) ) {
			$this->logger->error(
				'Voucher data missing from webhook payload',
				[
					'data' => $data,
				]
			);
			return;
		}

		$voucher = $data['voucher'];

		do_action( 'leat_webhook_voucher_redeemed', $voucher );

		$this->logger->debug(
			'Voucher redeemed webhook processed',
			[
				'voucher' => $voucher,
			]
		);
	}

	private function handle_giftcard_transaction_created( $data ) {
		if ( empty( $data['giftcard_transaction'] ) ) {
			$this->logger->error(
				'Giftcard transaction data missing from webhook payload',
				[
					'data' => $data,
				]
			);
			return;
		}

		$giftcard_transaction = $data['giftcard_transaction'];

		do_action( 'leat_webhook_giftcard_transaction_created', $giftcard_transaction );

		$this->logger->debug(
			'Giftcard transaction created webhook processed',
			[
				'giftcard_transaction' => $giftcard_transaction,
			]
		);
	}

	/**
	 * Clean up duplicate webhooks immediately
	 * This method can be called to fix existing duplicates
	 */
	public function cleanup_duplicate_webhooks(): bool {
		try {
			$client = $this->connection->init_client();
			if ( ! $client ) {
				return false;
			}

			$existing_webhooks = WebhookSubscription::list();
			$webhook_groups = [];
			$webhooks_to_delete = [];

			// Group webhooks by event type
			foreach ( $existing_webhooks as $existing_webhook ) {
				if ( strpos( $existing_webhook->getName(), self::WEBHOOK_PREFIX ) === 0 ) {
					$event_type = $existing_webhook->getEventType();

					if ( ! isset( $webhook_groups[ $event_type ] ) ) {
						$webhook_groups[ $event_type ] = [];
					}

					$webhook_groups[ $event_type ][] = $existing_webhook;
				}
			}

			// Find duplicates and mark for deletion
			foreach ( $webhook_groups as $event_type => $webhooks ) {
				if ( count( $webhooks ) > 1 ) {
					$this->logger->debug( 'Found ' . count( $webhooks ) . ' duplicate webhooks for event type: ' . $event_type, [], true );

					// Keep the first one, delete the rest
					for ( $i = 1; $i < count( $webhooks ); $i++ ) {
						$webhooks_to_delete[] = $webhooks[ $i ];
					}
				}
			}

			// Delete duplicates
			$deleted_count = 0;
			foreach ( $webhooks_to_delete as $webhook ) {
				try {
					WebhookSubscription::delete( $webhook->getUuid() );
					$this->logger->debug( 'Deleted duplicate webhook: ' . $webhook->getName() . ' (UUID: ' . $webhook->getUuid() . ')', [], true );
					$deleted_count++;
				} catch ( \Exception $e ) {
					$this->logger->error( 'Failed to delete duplicate webhook ' . $webhook->getName() . ': ' . $e->getMessage() );
				}
			}

			if ( $deleted_count > 0 ) {
				$this->logger->debug( 'Cleaned up ' . $deleted_count . ' duplicate webhooks', [], true );
			}

			return true;
		} catch ( \Exception $e ) {
			$this->logger->error( 'Failed to cleanup duplicate webhooks: ' . $e->getMessage() );
			return false;
		}
	}

	/**
	 * Returns the required webhooks for the plugin
	 *
	 * @return array List of webhooks with their details
	 */
	public function get_required_webhooks(): array {
		return self::REQUIRED_WEBHOOKS;
	}

	/**
	 * Get the current list of WordPress webhooks
	 *
	 * @return array List of webhooks with their details
	 */
	public function get_webhooks(): array {
		try {
			$client = $this->connection->init_client();
			if ( ! $client ) {
				return [];
			}

			$existing_webhooks  = WebhookSubscription::list();
			$wordpress_webhooks = [];

			foreach ( $existing_webhooks as $webhook ) {
				if ( strpos( $webhook->getName(), self::WEBHOOK_PREFIX ) === 0 ) {
					$wordpress_webhooks[] = [
						'id'         => $webhook->getUuid(),
						'name'       => $webhook->getName(),
						'event_type' => $webhook->getEventType(),
						'url'        => $webhook->getUrl(),
						'status'     => $webhook->getStatus(),
					];
				}
			}

			return $wordpress_webhooks;
		} catch ( \Exception $e ) {
			$this->logger->error( 'Failed to get webhooks: ' . $e->getMessage() );
			return [];
		}
	}
}
