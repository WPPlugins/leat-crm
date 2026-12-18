<?php
/**
 * Pure gift card slot progress snapshots and transitions.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use InvalidArgumentException;

/**
 * Class GiftcardSlotState
 *
 * @package Leat\Application\Services
 */
class GiftcardSlotState {

	public const VERSION                   = 1;
	public const CREATING                  = 'creating';
	public const CREATION_AMBIGUOUS        = 'creation_ambiguous';
	public const LEGACY_CREATION_AMBIGUOUS = 'legacy_creation_ambiguous';
	public const CREATED                   = 'created';
	public const FUNDING                   = 'funding';
	public const FUNDING_AMBIGUOUS         = 'funding_ambiguous';
	public const FUNDED                    = 'funded';
	public const FINALIZED                 = 'finalized';
	public const INVALID                   = 'invalid';

	/**
	 * Create the immutable snapshot written before card creation.
	 *
	 * @param string $operation_uuid Immutable operation identity.
	 * @param int    $order_id       WooCommerce order ID.
	 * @param int    $item_id        WooCommerce order-item ID.
	 * @param int    $index          One-based card index.
	 * @param string $program_uuid   Gift card program identity.
	 * @param int    $issued_cents   Face value in cents.
	 * @param int    $paid_cents     Purchase amount in cents.
	 * @param bool   $promotional    Whether promotional pricing applies.
	 * @param int    $now            Snapshot timestamp.
	 */
	public static function snapshot(
		string $operation_uuid,
		int $order_id,
		int $item_id,
		int $index,
		string $program_uuid,
		int $issued_cents,
		int $paid_cents,
		bool $promotional,
		int $now
	): array {
		return array(
			'version'        => self::VERSION,
			'state'          => self::CREATING,
			'operation_uuid' => $operation_uuid,
			'order_id'       => $order_id,
			'item_id'        => $item_id,
			'index'          => $index,
			'program_uuid'   => $program_uuid,
			'issued_cents'   => $issued_cents,
			'paid_cents'     => $paid_cents,
			'promotional'    => $promotional,
			'created_at'     => $now,
			'updated_at'     => $now,
		);
	}

	/**
	 * Add remote evidence without allowing snapshot values to change.
	 *
	 * @param array  $progress Existing slot progress.
	 * @param string $state    Declared next state.
	 * @param array  $changes  Remote evidence to merge.
	 * @param int    $now      Transition timestamp.
	 *
	 * @throws InvalidArgumentException When the state or transition payload is invalid.
	 */
	public static function transition( array $progress, string $state, array $changes, int $now ): array {
		if ( ! in_array( $state, self::states(), true ) ) {
			throw new InvalidArgumentException( 'Unknown gift card slot state.' );
		}

		if ( ! self::has_valid_snapshot( $progress ) || ! self::has_valid_evidence( $progress ) ) {
			throw new InvalidArgumentException( 'Malformed gift card slot progress.' );
		}
		if (
			self::VERSION !== $progress['version']
			|| ! in_array( $progress['state'], self::states(), true )
			|| ! self::has_evidence_for_state( $progress )
		) {
			throw new InvalidArgumentException( 'Invalid gift card slot source state.' );
		}
		if ( ! in_array( $state, self::allowed_transitions( $progress['state'] ), true ) ) {
			throw new InvalidArgumentException( 'Gift card slot transition is not monotonic.' );
		}

		foreach ( self::immutable_fields() as $field ) {
			if ( array_key_exists( $field, $changes ) ) {
				throw new InvalidArgumentException( 'Gift card slot snapshot fields are immutable.' );
			}
		}
		foreach ( self::write_once_evidence_fields() as $field ) {
			if (
				array_key_exists( $field, $progress )
				&& array_key_exists( $field, $changes )
				&& $progress[ $field ] !== $changes[ $field ]
			) {
				throw new InvalidArgumentException( 'Gift card slot remote evidence is immutable once established.' );
			}
		}

		$next = array_merge(
			$progress,
			$changes,
			array(
				'state'      => $state,
				'updated_at' => $now,
			)
		);

		if ( ! self::has_valid_evidence( $next ) || ! self::has_evidence_for_state( $next ) ) {
			throw new InvalidArgumentException( 'Malformed gift card slot evidence.' );
		}

		return $next;
	}

	/**
	 * Validate persisted progress and fail closed for interrupted operations.
	 *
	 * @param mixed $raw Persisted progress payload.
	 * @param int   $now Resume timestamp.
	 */
	public static function resume( $raw, int $now ): array {
		if ( ! is_array( $raw ) || ! self::has_valid_snapshot( $raw ) || ! self::has_valid_evidence( $raw ) ) {
			return self::invalid( 'malformed_payload', $raw, $now );
		}

		if ( self::VERSION !== $raw['version'] ) {
			return self::invalid( 'unknown_version', $raw, $now );
		}

		if ( ! in_array( $raw['state'], self::states(), true ) ) {
			return self::invalid( 'unknown_state', $raw, $now );
		}
		if ( ! self::has_evidence_for_state( $raw ) ) {
			return self::invalid( 'missing_state_evidence', $raw, $now );
		}

		if ( self::CREATING === $raw['state'] ) {
			return self::transition( $raw, self::CREATION_AMBIGUOUS, array(), $now );
		}

		if ( self::FUNDING === $raw['state'] ) {
			return self::transition( $raw, self::FUNDING_AMBIGUOUS, array(), $now );
		}

		return $raw;
	}

	/**
	 * Return all declared progress states.
	 *
	 * @return string[]
	 */
	private static function states(): array {
		return array(
			self::CREATING,
			self::CREATION_AMBIGUOUS,
			self::LEGACY_CREATION_AMBIGUOUS,
			self::CREATED,
			self::FUNDING,
			self::FUNDING_AMBIGUOUS,
			self::FUNDED,
			self::FINALIZED,
			self::INVALID,
		);
	}

	/**
	 * Return snapshot fields that transitions may never replace.
	 *
	 * @return string[]
	 */
	private static function immutable_fields(): array {
		return array(
			'version',
			'operation_uuid',
			'order_id',
			'item_id',
			'index',
			'program_uuid',
			'issued_cents',
			'paid_cents',
			'promotional',
			'created_at',
		);
	}

	/**
	 * Return the permitted targets for one source state.
	 *
	 * @param string $state Current declared state.
	 * @return string[]
	 */
	private static function allowed_transitions( string $state ): array {
		$transitions = array(
			self::CREATING          => array(
				self::CREATION_AMBIGUOUS,
				self::LEGACY_CREATION_AMBIGUOUS,
				self::CREATED,
			),
			self::CREATED           => array(
				self::FUNDING,
			),
			self::FUNDING           => array(
				self::FUNDING_AMBIGUOUS,
				self::FUNDED,
			),
			self::FUNDING_AMBIGUOUS => array(
				self::FUNDED,
			),
			self::FUNDED            => array(
				self::FINALIZED,
			),
		);

		return $transitions[ $state ] ?? array();
	}

	/**
	 * Return remote fields that become immutable after their first write.
	 *
	 * @return string[]
	 */
	private static function write_once_evidence_fields(): array {
		return array(
			'card_uuid',
			'card_hash',
			'card_id',
			'expires_at',
			'shop_uuid',
			'attempted_at',
			'transaction_uuid',
			'finalized_at',
		);
	}

	/**
	 * Check every required snapshot field with strict scalar types.
	 *
	 * @param array $progress Persisted progress payload.
	 */
	private static function has_valid_snapshot( array $progress ): bool {
		$types = array(
			'version'        => 'integer',
			'state'          => 'string',
			'operation_uuid' => 'string',
			'order_id'       => 'integer',
			'item_id'        => 'integer',
			'index'          => 'integer',
			'program_uuid'   => 'string',
			'issued_cents'   => 'integer',
			'paid_cents'     => 'integer',
			'promotional'    => 'boolean',
			'created_at'     => 'integer',
			'updated_at'     => 'integer',
		);

		foreach ( $types as $field => $type ) {
			if ( ! array_key_exists( $field, $progress ) || gettype( $progress[ $field ] ) !== $type ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Validate known remote evidence without discarding unknown evidence.
	 *
	 * @param array $progress Persisted progress payload.
	 */
	private static function has_valid_evidence( array $progress ): bool {
		$types = array(
			'card_uuid'        => 'string',
			'card_hash'        => 'string',
			'card_id'          => 'integer',
			'expires_at'       => 'integer',
			'shop_uuid'        => 'string',
			'attempted_at'     => 'integer',
			'transaction_uuid' => 'string',
			'finalized_at'     => 'integer',
		);

		foreach ( $types as $field => $type ) {
			if ( array_key_exists( $field, $progress ) && gettype( $progress[ $field ] ) !== $type ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Require the remote evidence needed to safely resume a declared state.
	 *
	 * @param array $progress Persisted progress payload.
	 */
	private static function has_evidence_for_state( array $progress ): bool {
		$creation_fields = array( 'card_uuid', 'card_hash', 'card_id', 'expires_at' );
		$funding_fields  = array( 'shop_uuid', 'attempted_at' );
		$required        = array();

		switch ( $progress['state'] ) {
			case self::FINALIZED:
				$required[] = 'finalized_at';
				// Fall through.
			case self::FUNDED:
				$required[] = 'transaction_uuid';
				// Fall through.
			case self::FUNDING:
			case self::FUNDING_AMBIGUOUS:
				$required = array_merge( $funding_fields, $required );
				// Fall through.
			case self::CREATED:
				$required = array_merge( $creation_fields, $required );
				break;
		}

		foreach ( $required as $field ) {
			if ( ! array_key_exists( $field, $progress ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Preserve invalid evidence in a terminal fail-closed record.
	 *
	 * @param string $reason  Validation failure reason.
	 * @param mixed  $payload Original persisted value.
	 * @param int    $now     Validation timestamp.
	 */
	private static function invalid( string $reason, $payload, int $now ): array {
		return array(
			'version'         => self::VERSION,
			'state'           => self::INVALID,
			'invalid_reason'  => $reason,
			'invalid_payload' => $payload,
			'updated_at'      => $now,
		);
	}
}
