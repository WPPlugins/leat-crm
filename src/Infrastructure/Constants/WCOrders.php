<?php
/**
 * WooCommerce order constants.
 *
 * @package Leat\Infrastructure\Constants
 */

namespace Leat\Infrastructure\Constants;

/**
 * Class WCOrders
 *
 * Constants for WooCommerce orders.
 *
 * @package Leat\Infrastructure\Constants
 */
class WCOrders {

	// Related to selling gift cards.
	public const GIFT_CARD_RECIPIENT_EMAIL     = '_giftcard_recipient_email';
	public const GIFT_CARD_UUID                = '_leat_giftcard_uuid';
	public const GIFT_CARD_CREATED             = '_leat_giftcards_created';
	public const GIFT_CARD_TRANSACTION_ID      = '_leat_giftcard_transaction_id';
	public const GIFT_CARD_RECIPIENT_MESSAGE   = '_leat_giftcard_recipient_message';
	public const GIFT_CARD_RECIPIENT_NAME      = '_leat_giftcard_recipient_name';
	public const GIFT_CARD_PROTOCOL            = '_leat_giftcard_protocol';
	public const GIFT_CARD_PROGRESS            = '_leat_giftcard_progress';
	public const GIFT_CARD_COMPLETE            = '_leat_giftcard_complete';
	public const GIFT_CARD_WITHDRAWAL_PROGRESS = '_leat_giftcard_withdrawal_progress';

	// Payment gate for issuing purchased gift cards (#156). The gate marker is stamped on
	// orders created by a version that records payment; orders without it predate the gate.
	// The confirmation holds who or what confirmed the payment: WooCommerce's
	// payment_complete(), or a merchant through the Gift Card Delivery panel.
	public const GIFT_CARD_PAYMENT_GATE      = '_leat_giftcard_payment_gate';
	public const GIFT_CARD_PAYMENT_CONFIRMED = '_leat_giftcard_payment_confirmed';
	public const GIFT_CARD_PAYMENT_GATE_NOTE = '_leat_giftcard_payment_gate_note';
	// Set when a gateway payment arrived for an order whose gift card tender could no longer
	// be charged: the order total was raised back, but that amount was never collected.
	public const GIFT_CARD_SHORT_PAID = '_leat_giftcard_short_paid';
	// How many times in a row an automatic issuing retry found the order busy and was put off.
	public const GIFT_CARD_RETRY_BUSY = '_leat_giftcard_retry_busy';

	// WooCommerce Blocks "additional checkout fields" (location: order) persist their own
	// copy of the gift card recipient fields under this prefix. The plugin mirrors them into
	// its own keys during the Store API checkout request, but that mirror has been observed
	// to silently not happen — an order can carry the Blocks value while the plugin's own key
	// is absent, which used to strand the gift card with no recipient. Reads fall back here.
	public const BLOCKS_GIFT_CARD_RECIPIENT_EMAIL   = '_wc_other/leat/giftcard_recipient_email';
	public const BLOCKS_GIFT_CARD_RECIPIENT_MESSAGE = '_wc_other/leat/giftcard_recipient_message';
	public const BLOCKS_GIFT_CARD_RECIPIENT_NAME    = '_wc_other/leat/giftcard_recipient_name';
	// Raw buyer input ("Y-m-d\TH:i" from the picker) — needs ScheduledGiftcardCalculator::parse().
	public const BLOCKS_GIFT_CARD_SEND_DATE = '_wc_other/leat/giftcard_send_date';

	// Related to scheduled gift card sending.
	// Order-level: the buyer's chosen local wall-clock datetime + its timezone id.
	public const GIFT_CARD_SEND_DATE = '_leat_giftcard_send_date';
	public const GIFT_CARD_SEND_TZ   = '_leat_giftcard_send_tz';
	// Per-card item meta — ALWAYS suffixed with "_{i}" (1..quantity), never the bare key.
	public const GIFT_CARD_EMAIL_SENT = '_leat_giftcard_email_sent';
	public const GIFT_CARD_EXPIRES_AT = '_leat_giftcard_expires_at';
	public const GIFT_CARD_WITHDRAWN  = '_leat_giftcard_withdrawn';

	// Per-card: a reversal of the card's funding may have gone through without Leat confirming it.
	// Blocks reclaiming the balance on a later attempt, and holds the card's delivery.
	public const GIFT_CARD_REVERSAL_UNCONFIRMED = '_leat_giftcard_reversal_unconfirmed';

	// Per-card: when a card that was never funded was last sent its funding again (a Unix time).
	// A later pass waits out a settling delay from this time before it trusts an empty history.
	public const GIFT_CARD_FUNDING_RETRIED_AT = '_leat_giftcard_funding_retried_at';

	// Per-card: the time of the latest funding attempt Leat certainly did not apply (refused, or in
	// maintenance mode). Matching the latest attempt's time, it lets a later pass fund the card
	// again without waiting.
	public const GIFT_CARD_FUNDING_NOT_PROCESSED = '_leat_giftcard_funding_not_processed';

	// Per-card: issuing stopped for good because the line was refunded, or the order cancelled,
	// before the card was issued (a Unix time). The card is never funded or sent after it.
	public const GIFT_CARD_ISSUING_STOPPED = '_leat_giftcard_issuing_stopped';

	// Per-line item meta for gift cards personalized on the product page. Marks the line as
	// carrying its own personalization, stored under the order-level key names above
	// (recipient email/name/message, send date/tz) but on the item, where they override the
	// order-level values for that line's cards. An empty recipient email means the buyer.
	public const GIFT_CARD_PERSONALIZED = '_leat_giftcard_personalized';
	// Per-line item meta: set when an admin changed the line's recipient in the delivery panel,
	// so the panel no longer presents the address as the customer's choice.
	public const GIFT_CARD_RECIPIENT_EDITED = '_leat_giftcard_recipient_edited';

	// Per-line item meta for Leat gift card products: the face value and price (gross, cents)
	// of one card as chosen in the cart. Issuance funds the face value from here, never from
	// the product, so editing the product cannot change a card already bought.
	public const GIFT_CARD_FACE_VALUE     = '_leat_giftcard_face_value';
	public const GIFT_CARD_PURCHASE_PRICE = '_leat_giftcard_purchase_price';

	// Per-line item meta: a Leat gift card product line bought from a cart filled before the
	// product was converted, so it is valued with the product's settings from before conversion.
	public const GIFT_CARD_LEGACY_LINE = '_leat_giftcard_legacy_line';

	// Order meta: the earliest send date among lines personalized on the product page, when one
	// was scheduled, so the orders list can find orders with per-line scheduled delivery.
	public const GIFT_CARD_LINE_SEND_DATE = '_leat_giftcard_line_send_date';

	// Per-line item meta: the customer-entered amount (cents, in the store's tax mode) on a simple
	// Legacy Gift Card Product, prepaid or voucher product. Issuance values these lines at what was paid.
	public const CUSTOM_AMOUNT = '_leat_custom_amount';

	// Related to processing gift cards.
	public const GIFT_CARD_PROCESSED                       = '_leat_processed_giftcard';
	public const GIFT_CARD_PROCESSED_TRANSACTION_ID_PREFIX = '_leat_processed_giftcard_transaction_id_';
	public const GIFT_CARD_REFUND_TRANSACTION_ID_PREFIX    = '_leat_giftcard_refund_transaction_id_';

	// Related to selling prepaid credit.
	public const IS_PREPAID_PRODUCT           = '_leat_is_prepaid_product';
	public const PREPAID_TRANSACTION_UUID     = '_leat_prepaid_transaction_uuid';
	public const PREPAID_TRANSACTIONS_CREATED = '_leat_prepaid_transactions_created';

	// Per-unit item meta (suffixed with the unit's index): set once that top-up has been reversed.
	public const PREPAID_TRANSACTION_REVERSED = '_leat_prepaid_transaction_reversed';

	// Per-unit item meta (suffixed with the unit's index): written before the top-up is requested and
	// removed once Leat's answer is known for certain. One that is left behind, with no transaction UUID,
	// means Leat may have credited that unit, so it is never requested again automatically.
	public const PREPAID_TRANSACTION_ATTEMPT = '_leat_prepaid_transaction_attempt';

	// Related to selling vouchers.
	public const VOUCHER_UUID             = '_leat_voucher_uuid';
	public const VOUCHER_CODE             = '_leat_voucher_code';
	public const VOUCHER_CREATED          = '_leat_vouchers_created';
	public const VOUCHER_PROMOTIONAL_MODE = '_leat_voucher_promotional_mode';
	public const VOUCHER_AMOUNT_PAID      = '_leat_voucher_amount_paid';
	public const VOUCHER_DISCOUNT_VALUE   = '_leat_voucher_discount_value';

	// Per-unit item meta (suffixed with the voucher's index): set once that voucher has been deactivated.
	public const VOUCHER_WITHDRAWN = '_leat_voucher_withdrawn';

	// Per-unit item meta (suffixed with the voucher's index): written before the voucher is requested and
	// removed once Leat's answer is known for certain. One that is left behind, with no voucher UUID,
	// means Leat may have created that voucher, so it is never requested again automatically.
	public const VOUCHER_ATTEMPT = '_leat_voucher_attempt';

	// Related to reward coupons. Set on an unpaid order whose reward coupon moved to a newer order of the
	// same customer (a changed cart at checkout): the codes, the total before and, once known, the new order.
	public const REWARD_MOVED = '_leat_reward_moved';

	// Set when a payment still arrived for an order whose reward coupon moved; the order is held for review.
	public const REWARD_MOVED_LATE_PAYMENT = '_leat_reward_moved_late_payment';
}
