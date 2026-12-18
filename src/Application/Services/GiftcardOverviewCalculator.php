<?php
/**
 * Pure maths of the gift card and prepaid overviews.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Infrastructure\Constants\WCOrders;

/**
 * Turns the raw order-item rows of one issued gift card (or prepaid top-up) into the figures the
 * Gift cards tab shows, and adds them up for the KPIs.
 *
 * It reads only what the plugin stored on the order: the Leat API is never called here. A unit is
 * one card or one top-up; its item meta keys end in the unit's one-based index (`_leat_giftcard_uuid_2`).
 * No WordPress or WooCommerce dependencies, so it is unit-tested in isolation.
 */
class GiftcardOverviewCalculator {

	public const STATUS_WITHDRAWN = 'withdrawn';
	public const STATUS_SENT      = 'sent';
	public const STATUS_SCHEDULED = 'scheduled';
	public const STATUS_ISSUED    = 'issued';

	public const PREPAID_CREDITED    = 'credited';
	public const PREPAID_REVERSED    = 'reversed';
	public const PREPAID_UNCONFIRMED = 'unconfirmed';
	public const PREPAID_PROCESSING  = 'processing';

	/**
	 * Item meta value that marks a top-up whose outcome Leat never confirmed.
	 */
	public const ATTEMPT_UNCONFIRMED = 'unconfirmed';

	/**
	 * Gift card totals.
	 *
	 * @var array<string,int>
	 */
	private array $gift_cards = array(
		'issued'          => 0,
		'issued_cents'    => 0,
		'sent'            => 0,
		'withdrawn'       => 0,
		'withdrawn_cents' => 0,
		'estimated'       => 0,
	);

	/**
	 * Prepaid top-up totals.
	 *
	 * @var array<string,int>
	 */
	private array $prepaid = array(
		'credited'       => 0,
		'credited_cents' => 0,
		'reversed'       => 0,
		'reversed_cents' => 0,
		'unconfirmed'    => 0,
		'processing'     => 0,
	);

	/**
	 * One issued gift card, ready to show.
	 *
	 * @param array<string,mixed> $unit Raw unit from the repository: `index`, `value` (the card UUID),
	 *                                  `order_created`, `billing_email`, `item` and `order` meta maps.
	 * @return array<string,mixed>
	 */
	public static function gift_card( array $unit ): array {
		$index = (int) ( $unit['index'] ?? 0 );
		$item  = (array) ( $unit['item'] ?? array() );
		$order = (array) ( $unit['order'] ?? array() );

		$progress = self::progress( self::indexed( $item, WCOrders::GIFT_CARD_PROGRESS, $index ) );
		$value    = self::gift_card_value( $item, $progress, $index );

		$sent_at   = (int) self::indexed( $item, WCOrders::GIFT_CARD_EMAIL_SENT, $index );
		$withdrawn = '' !== (string) self::indexed( $item, WCOrders::GIFT_CARD_WITHDRAWN, $index );
		$send_date = self::send_date( $item, $order );
		$status    = self::gift_card_status( $withdrawn, $sent_at > 0, $send_date );

		$personalized = ! empty( $item[ WCOrders::GIFT_CARD_PERSONALIZED ] );
		$recipient    = '';
		$name         = '';
		if ( $personalized ) {
			$recipient = self::text( $item, array( WCOrders::GIFT_CARD_RECIPIENT_EMAIL ) );
			$name      = self::text( $item, array( WCOrders::GIFT_CARD_RECIPIENT_NAME ) );
		}
		if ( '' === $recipient ) {
			$recipient = self::text( $order, array( WCOrders::GIFT_CARD_RECIPIENT_EMAIL, WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_EMAIL ) );
			$name      = '' === $name ? self::text( $order, array( WCOrders::GIFT_CARD_RECIPIENT_NAME, WCOrders::BLOCKS_GIFT_CARD_RECIPIENT_NAME ) ) : $name;
		}
		$to_buyer = '' === $recipient;
		if ( $to_buyer ) {
			$recipient = (string) ( $unit['billing_email'] ?? '' );
		}

		$issued_at = (int) ( $progress['finalized_at'] ?? 0 );
		if ( $issued_at <= 0 ) {
			$issued_at = (int) ( $progress['created_at'] ?? 0 );
		}
		if ( $issued_at <= 0 ) {
			$issued_at = (int) ( $unit['order_created'] ?? 0 );
		}

		$expires_at = (int) self::indexed( $item, WCOrders::GIFT_CARD_EXPIRES_AT, $index );
		if ( $expires_at <= 0 ) {
			$expires_at = (int) ( $progress['expires_at'] ?? 0 );
		}

		return array(
			'uuid'            => (string) ( $unit['value'] ?? '' ),
			'code'            => self::mask_code( (string) ( $progress['card_hash'] ?? '' ) ),
			'order_id'        => (int) ( $unit['order_id'] ?? 0 ),
			'order_status'    => (string) ( $unit['order_status'] ?? '' ),
			'product_id'      => (int) ( $unit['product_id'] ?? 0 ),
			'value_cents'     => $value['cents'],
			'value_estimated' => $value['estimated'],
			'status'          => $status,
			'recipient_email' => $recipient,
			'recipient_name'  => $name,
			'to_buyer'        => $to_buyer,
			'issued_at'       => $issued_at,
			'send_date'       => $send_date,
			'sent_at'         => $sent_at,
			'expires_at'      => $expires_at,
		);
	}

	/**
	 * One prepaid top-up, ready to show.
	 *
	 * @param array<string,mixed> $unit Raw unit from the repository (see gift_card()); `key_type` is
	 *                                  `attempt` for a top-up with no stored transaction.
	 * @return array<string,mixed>
	 */
	public static function prepaid( array $unit ): array {
		$index = (int) ( $unit['index'] ?? 0 );
		$item  = (array) ( $unit['item'] ?? array() );

		$reversed = '' !== (string) self::indexed( $item, WCOrders::PREPAID_TRANSACTION_REVERSED, $index );
		if ( 'attempt' === ( $unit['key_type'] ?? 'uuid' ) ) {
			$status = self::ATTEMPT_UNCONFIRMED === (string) ( $unit['value'] ?? '' ) ? self::PREPAID_UNCONFIRMED : self::PREPAID_PROCESSING;
		} else {
			$status = $reversed ? self::PREPAID_REVERSED : self::PREPAID_CREDITED;
		}

		// A top-up is worth the line total per unit, before tax: how PrepaidProductService credits it.
		$quantity = max( 1, (int) ( $item['_qty'] ?? 1 ) );
		$cents    = (int) round( ( (float) ( $item['_line_total'] ?? 0 ) / $quantity ) * 100 );

		return array(
			'transaction_uuid' => 'attempt' === ( $unit['key_type'] ?? 'uuid' ) ? '' : (string) ( $unit['value'] ?? '' ),
			'order_id'         => (int) ( $unit['order_id'] ?? 0 ),
			'order_status'     => (string) ( $unit['order_status'] ?? '' ),
			'product_id'       => (int) ( $unit['product_id'] ?? 0 ),
			'value_cents'      => max( 0, $cents ),
			'status'           => $status,
			'customer_email'   => (string) ( $unit['billing_email'] ?? '' ),
			'created_at'       => (int) ( $unit['order_created'] ?? 0 ),
		);
	}

	/**
	 * Count one gift card in the KPIs.
	 *
	 * @param array<string,mixed> $card A card from gift_card().
	 * @return void
	 */
	public function add_gift_card( array $card ): void {
		++$this->gift_cards['issued'];
		$this->gift_cards['issued_cents'] += (int) $card['value_cents'];
		if ( ! empty( $card['value_estimated'] ) ) {
			++$this->gift_cards['estimated'];
		}
		if ( self::STATUS_WITHDRAWN === $card['status'] ) {
			++$this->gift_cards['withdrawn'];
			$this->gift_cards['withdrawn_cents'] += (int) $card['value_cents'];
		} elseif ( (int) $card['sent_at'] > 0 ) {
			++$this->gift_cards['sent'];
		}
	}

	/**
	 * Count one prepaid top-up in the KPIs.
	 *
	 * @param array<string,mixed> $top_up A top-up from prepaid().
	 * @return void
	 */
	public function add_prepaid( array $top_up ): void {
		switch ( $top_up['status'] ) {
			case self::PREPAID_CREDITED:
				++$this->prepaid['credited'];
				$this->prepaid['credited_cents'] += (int) $top_up['value_cents'];
				break;
			case self::PREPAID_REVERSED:
				++$this->prepaid['reversed'];
				$this->prepaid['reversed_cents'] += (int) $top_up['value_cents'];
				break;
			case self::PREPAID_UNCONFIRMED:
				++$this->prepaid['unconfirmed'];
				break;
			default:
				++$this->prepaid['processing'];
		}
	}

	/**
	 * The gift card KPIs.
	 *
	 * @return array<string,int>
	 */
	public function gift_card_totals(): array {
		return $this->gift_cards + array( 'not_sent' => max( 0, $this->gift_cards['issued'] - $this->gift_cards['sent'] - $this->gift_cards['withdrawn'] ) );
	}

	/**
	 * The prepaid KPIs.
	 *
	 * @return array<string,int>
	 */
	public function prepaid_totals(): array {
		return $this->prepaid;
	}

	/**
	 * A card's status: withdrawn beats sent beats scheduled.
	 *
	 * @param bool   $withdrawn Whether its value was taken back.
	 * @param bool   $sent      Whether Leat accepted a send request.
	 * @param string $send_date Scheduled send date, '' when none.
	 * @return string One of the STATUS_* constants.
	 */
	public static function gift_card_status( bool $withdrawn, bool $sent, string $send_date ): string {
		if ( $withdrawn ) {
			return self::STATUS_WITHDRAWN;
		}
		if ( $sent ) {
			return self::STATUS_SENT;
		}

		return '' !== $send_date ? self::STATUS_SCHEDULED : self::STATUS_ISSUED;
	}

	/**
	 * Hide all but the last four characters of a card code.
	 *
	 * @param string $code Card code, '' when this store never kept it.
	 * @return string '' when there is no code.
	 */
	public static function mask_code( string $code ): string {
		$code = trim( $code );
		if ( '' === $code ) {
			return '';
		}

		return 'XXXX-XXXX-XXXX-' . strtoupper( substr( $code, -4 ) );
	}

	/**
	 * The face value of a card, in cents.
	 *
	 * In order of trust: what the issuance record says it funded, the promotional audit trail, the
	 * face value chosen on a Leat gift card product line, and last the line total per card, which is
	 * only an estimate (flagged).
	 *
	 * @param array<string,mixed> $item          Item meta.
	 * @param array<string,mixed> $progress      The card's progress record, or empty.
	 * @param int                 $index         One-based card index.
	 * @return array{cents:int,estimated:bool}
	 */
	private static function gift_card_value( array $item, array $progress, int $index ): array {
		$issued = (int) ( $progress['issued_cents'] ?? 0 );
		if ( $issued > 0 ) {
			return array(
				'cents'     => $issued,
				'estimated' => false,
			);
		}

		$promotional = (int) self::indexed( $item, '_leat_giftcard_amount_issued', $index );
		if ( $promotional > 0 ) {
			return array(
				'cents'     => $promotional,
				'estimated' => false,
			);
		}

		$face = (int) ( $item[ WCOrders::GIFT_CARD_FACE_VALUE ] ?? 0 );
		if ( $face > 0 ) {
			return array(
				'cents'     => $face,
				'estimated' => false,
			);
		}

		$quantity = max( 1, (int) ( $item['_qty'] ?? 1 ) );
		$total    = (float) ( $item['_line_total'] ?? 0 ) + (float) ( $item['_line_tax'] ?? 0 );

		return array(
			'cents'     => max( 0, (int) round( ( $total / $quantity ) * 100 ) ),
			'estimated' => true,
		);
	}

	/**
	 * The scheduled send date: the line's own, then the order's, then the Blocks checkout copy.
	 *
	 * @param array<string,mixed> $item  Item meta.
	 * @param array<string,mixed> $order Order meta.
	 * @return string "Y-m-d H:i", or '' when the card isn't scheduled.
	 */
	private static function send_date( array $item, array $order ): string {
		if ( ! empty( $item[ WCOrders::GIFT_CARD_PERSONALIZED ] ) ) {
			$line = self::text( $item, array( WCOrders::GIFT_CARD_SEND_DATE ) );
			if ( '' !== $line ) {
				return $line;
			}
		}

		return self::text( $order, array( WCOrders::GIFT_CARD_SEND_DATE, WCOrders::BLOCKS_GIFT_CARD_SEND_DATE ) );
	}

	/**
	 * The progress record: stored as an array, or as a serialized one.
	 *
	 * @param mixed $raw Stored value.
	 * @return array<string,mixed>
	 */
	private static function progress( $raw ): array {
		if ( is_string( $raw ) && '' !== $raw ) {
			// phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize, WordPress.PHP.NoSilencedErrors.Discouraged -- WooCommerce stores array item meta serialized; no objects are allowed.
			$raw = @unserialize( $raw, array( 'allowed_classes' => false ) );
		}

		return is_array( $raw ) ? $raw : array();
	}

	/**
	 * The value of a meta key that ends in a unit's index.
	 *
	 * @param array<string,mixed> $meta  Meta map.
	 * @param string              $key   Key without the index.
	 * @param int                 $index One-based index.
	 * @return mixed '' when missing.
	 */
	private static function indexed( array $meta, string $key, int $index ) {
		return $meta[ $key . '_' . $index ] ?? '';
	}

	/**
	 * The first non-empty text among some meta keys.
	 *
	 * @param array<string,mixed> $meta Meta map.
	 * @param string[]            $keys Keys, most trusted first.
	 * @return string
	 */
	private static function text( array $meta, array $keys ): string {
		foreach ( $keys as $key ) {
			$value = isset( $meta[ $key ] ) && is_scalar( $meta[ $key ] ) ? trim( (string) $meta[ $key ] ) : '';
			if ( '' !== $value ) {
				return $value;
			}
		}

		return '';
	}
}
