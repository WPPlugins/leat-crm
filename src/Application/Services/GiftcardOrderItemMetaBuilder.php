<?php
/**
 * Pure per-card order-item meta payload for gift card purchasing.
 *
 * Given one successfully minted card, decides exactly which order-item meta
 * entries get written, in which order, and under which keys. This is the
 * persistence contract a buyer depends on: the per-card UUID, its real expiry,
 * the refund transaction id, and the promotional audit trail. No WordPress or
 * WooCommerce dependencies — the WC-coupled caller (GiftcardProductService)
 * resolves the primitives, asks here for the write list, and replays it through
 * wc_add_order_item_meta(), so the risky "which meta did we persist" decision is
 * unit-tested in isolation.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Infrastructure\Constants\WCOrders;

/**
 * Class GiftcardOrderItemMetaBuilder
 *
 * @package Leat\Application\Services
 */
class GiftcardOrderItemMetaBuilder {

	/**
	 * Build the ordered list of order-item meta writes for a single minted card.
	 *
	 * The order mirrors the original inline sequence exactly:
	 *
	 *  1. Per-card UUID (`<uuid>_<index>`) — one entry per card on the line.
	 *  2. Bare UUID (`<uuid>`, no index) — last-write-wins; the most recent card.
	 *  3. Per-card expiry timestamp — only when a normalized expiry exists.
	 *  4. Per-card transaction id — only when the card payload carries one.
	 *  5. Promotional audit trail (mode flag + paid + issued) — only in
	 *     promotional regular-price mode, so accounting can reconcile face value
	 *     against the discounted amount actually paid.
	 *  6. Per-card protocol completion marker — always written last.
	 *
	 * Optional entries (3–5) are omitted, not written empty, so absent data never
	 * persists a misleading zero/blank meta row.
	 *
	 * @param array    $giftcard_data       Minted card payload; 'uuid' required, 'transaction_uuid' optional.
	 * @param int      $index               1-based per-card index on the order line.
	 * @param int|null $expiry_ts           Normalized UTC expiry timestamp, or null when the card has no expiry.
	 * @param bool     $is_promotional      Whether promotional regular-price mode applied to this line.
	 * @param int      $amount_issued_cents Face value the card was funded with, in cents.
	 * @param int      $amount_paid_cents   Amount the buyer actually paid for the card, in cents.
	 * @return array<int, array{key: string, value: mixed}> Ordered meta writes (key/value pairs).
	 */
	public static function build(
		array $giftcard_data,
		int $index,
		?int $expiry_ts,
		bool $is_promotional,
		int $amount_issued_cents,
		int $amount_paid_cents
	): array {
		$uuid   = $giftcard_data['uuid'];
		$writes = array(
			array(
				'key'   => WCOrders::GIFT_CARD_UUID . '_' . $index,
				'value' => $uuid,
			),
			array(
				'key'   => WCOrders::GIFT_CARD_UUID,
				'value' => $uuid,
			),
		);

		if ( null !== $expiry_ts ) {
			$writes[] = array(
				'key'   => WCOrders::GIFT_CARD_EXPIRES_AT . '_' . $index,
				'value' => $expiry_ts,
			);
		}

		if ( ! empty( $giftcard_data['transaction_uuid'] ) ) {
			$writes[] = array(
				'key'   => WCOrders::GIFT_CARD_TRANSACTION_ID . '_' . $index,
				'value' => $giftcard_data['transaction_uuid'],
			);
		}

		if ( $is_promotional ) {
			$writes[] = array(
				'key'   => '_leat_giftcard_promotional_mode_' . $index,
				'value' => 'yes',
			);
			$writes[] = array(
				'key'   => '_leat_giftcard_amount_paid_' . $index,
				'value' => $amount_paid_cents,
			);
			$writes[] = array(
				'key'   => '_leat_giftcard_amount_issued_' . $index,
				'value' => $amount_issued_cents,
			);
		}

		$writes[] = array(
			'key'   => WCOrders::GIFT_CARD_COMPLETE . '_' . $index,
			'value' => GiftcardSlotState::VERSION,
		);

		return $writes;
	}
}
