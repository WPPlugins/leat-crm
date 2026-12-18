<?php
/**
 * Admin order panel for managing a gift card order's scheduled send.
 *
 * @package Leat\Admin
 */

namespace Leat\Admin;

use Leat\Application\Services\GiftcardPaymentGate;
use Leat\Application\Services\GiftcardPersonalization;
use Leat\Application\Services\GiftcardProductService;
use Leat\Application\Services\ScheduledGiftcardCalculator;
use Leat\Infrastructure\Constants\WCOrders;
use Leat\Infrastructure\Repositories\WPGiftcardRepository;

/**
 * Class GiftcardSchedulePanel
 *
 * @package Leat\Admin
 */
class GiftcardSchedulePanel {

	/**
	 * Characters of a long message an order note quotes.
	 */
	private const NOTE_EXCERPT_LENGTH = 80;

	/**
	 * Gift card product service.
	 *
	 * @var GiftcardProductService
	 */
	private GiftcardProductService $giftcard_service;

	/**
	 * WordPress gift card repository.
	 *
	 * @var WPGiftcardRepository
	 */
	private WPGiftcardRepository $wp_giftcard_repository;

	/**
	 * Constructor.
	 *
	 * @param GiftcardProductService $giftcard_service        Gift card product service.
	 * @param WPGiftcardRepository   $wp_giftcard_repository  WordPress gift card repository.
	 */
	public function __construct(
		GiftcardProductService $giftcard_service,
		WPGiftcardRepository $wp_giftcard_repository
	) {
		$this->giftcard_service       = $giftcard_service;
		$this->wp_giftcard_repository = $wp_giftcard_repository;
	}

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'add_meta_boxes', array( $this, 'register_meta_box' ), 10, 2 );
		add_action( 'wp_ajax_leat_giftcard_schedule_action', array( $this, 'handle_ajax' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Register the order meta box (supports both classic post + HPOS screens).
	 *
	 * @param string $post_type     Current post type / screen id (unused; passed by add_meta_boxes).
	 * @param mixed  $post_or_order WP_Post or WC_Order for the current screen.
	 * @return void
	 */
	public function register_meta_box( $post_type = '', $post_or_order = null ): void {
		// Only show the panel for orders that actually sold gift cards, and
		// render it in the main column under the order details rather than the
		// sidebar.
		$order = is_a( $post_or_order, 'WC_Order' )
			? $post_or_order
			: ( $post_or_order instanceof \WP_Post ? wc_get_order( $post_or_order->ID ) : null );
		if ( ! is_a( $order, 'WC_Order' ) ) {
			return;
		}
		// Issued cards give the panel its delivery actions; a gift card order without them
		// yet still gets the panel, because the recipient is correctable (and best corrected)
		// before the card is created and sent.
		if ( empty( $this->collect_card_rows( $order ) ) && ! $this->giftcard_service->order_has_giftcard_items( $order ) ) {
			return;
		}

		$screen = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';
		add_meta_box(
			'leat_giftcard_schedule',
			__( 'Leat: Gift Card Delivery', 'leat-crm' ),
			array( $this, 'render_meta_box' ),
			array( 'shop_order', $screen ),
			'normal'
		);
	}

	/**
	 * Render the panel.
	 *
	 * @param mixed $post_or_order Post or WC_Order depending on screen.
	 * @return void
	 */
	public function render_meta_box( $post_or_order ): void {
		$order = ( $post_or_order instanceof \WC_Order ) ? $post_or_order : wc_get_order( $post_or_order->ID );
		if ( ! $order ) {
			return;
		}

		$rows = $this->collect_card_rows( $order );
		if ( empty( $rows ) ) {
			if ( ! $this->giftcard_service->order_has_giftcard_items( $order ) ) {
				echo '<p>' . esc_html__( 'No gift cards on this order.', 'leat-crm' ) . '</p>';
				return;
			}

			// Gift card order, cards not created yet. There is nothing to schedule or
			// re-send, but the recipient can be fixed now — before anything is delivered.
			echo '<div class="leat-giftcard-schedule" data-order-id="' . esc_attr( (string) $order->get_id() ) . '">';
			$this->render_payment_state( $order );
			$this->render_recipient_rows( $order, $this->personalized_lines( $order ) );
			echo '<p class="leat-schedule-result" style="color:#2271b1;"></p>';
			echo '</div>';
			return;
		}

		// Aggregate delivery state across all cards on the order.
		$pending = 0;
		$sent    = 0;
		foreach ( $rows as $row ) {
			if ( $row['withdrawn'] ) {
				continue;
			}
			if ( $row['sent_at'] ) {
				++$sent;
			} else {
				++$pending;
			}
		}

		$personalized = $this->personalized_lines( $order );
		$send_date    = $this->wp_giftcard_repository->get_send_date_for_order( $order->get_id() );
		$has_schedule = ! empty( $send_date );
		foreach ( $rows as $row ) {
			$send_at = isset( $personalized[ $row['item_id'] ] ) ? $personalized[ $row['item_id'] ]['personalization']['send_at'] : null;
			if ( ! $row['withdrawn'] && ! $row['sent_at'] && null !== $send_at && $send_at->getTimestamp() > time() ) {
				$has_schedule = true;
			}
		}
		$actions = ScheduledGiftcardCalculator::panel_actions( $pending, $sent, $has_schedule );

		echo '<div class="leat-giftcard-schedule" data-order-id="' . esc_attr( (string) $order->get_id() ) . '">';

		// One-line delivery summary reflecting the current state.
		if ( $pending > 0 && ! empty( $send_date ) ) {
			echo '<p><strong>' . esc_html__( 'Scheduled delivery:', 'leat-crm' ) . '</strong> ' . esc_html( $send_date ) . '</p>';
		} elseif ( $pending > 0 && $has_schedule ) {
			echo '<p><strong>' . esc_html__( 'Scheduled delivery:', 'leat-crm' ) . '</strong> ' . esc_html__( 'per card, see below', 'leat-crm' ) . '</p>';
		} elseif ( $pending > 0 ) {
			echo '<p><strong>' . esc_html__( 'Delivery:', 'leat-crm' ) . '</strong> ' . esc_html__( 'not scheduled; sends on order completion', 'leat-crm' ) . '</p>';
		} elseif ( $sent > 0 ) {
			echo '<p><strong>' . esc_html__( 'Delivery:', 'leat-crm' ) . '</strong> ' . esc_html__( 'delivered', 'leat-crm' ) . '</p>';
		} else {
			echo '<p><strong>' . esc_html__( 'Delivery:', 'leat-crm' ) . '</strong> ' . esc_html__( 'no cards left to deliver', 'leat-crm' ) . '</p>';
		}

		// With the disable setting on, every card goes to the buyer whatever its line says.
		$to_buyer = 'billing_forced' === $this->giftcard_service->resolve_recipient_for_order( $order )['source'];

		echo '<ul style="margin:0 0 8px;">';
		foreach ( $rows as $row ) {
			echo '<li>' . esc_html( $row['uuid'] ) . ': <em>' . esc_html( $row['status'] ) . '</em>';
			if ( isset( $personalized[ $row['item_id'] ] ) ) {
				$email = (string) $personalized[ $row['item_id'] ]['personalization']['email'];
				/* translators: %s: recipient email address, or "the buyer". */
				echo ' ' . esc_html( sprintf( __( 'for %s', 'leat-crm' ), '' !== $email && ! $to_buyer ? $email : __( 'the buyer', 'leat-crm' ) ) );
			}
			$send_at = isset( $personalized[ $row['item_id'] ] ) ? $personalized[ $row['item_id'] ]['personalization']['send_at'] : null;
			if ( ! $row['sent_at'] && ! $row['withdrawn'] && null !== $send_at && $send_at->getTimestamp() > time() ) {
				/* translators: %s: scheduled send datetime. */
				echo ' <span style="color:#646970;">(' . esc_html( sprintf( __( 'scheduled for %s', 'leat-crm' ), wp_date( 'Y-m-d H:i', $send_at->getTimestamp() ) ) ) . ')</span>';
			} elseif ( $row['sent_at'] ) {
				echo ' <span style="color:#646970;">(' . esc_html( wp_date( 'Y-m-d H:i', $row['sent_at'] ) ) . ')</span>';
			} elseif ( $row['expires'] ) {
				/* translators: %s: expiry datetime. */
				echo ' <span style="color:#646970;">(' . esc_html( sprintf( __( 'expires %s', 'leat-crm' ), $row['expires'] ) ) . ')</span>';
			}
			echo '</li>';
		}
		echo '</ul>';

		$this->render_recipient_rows( $order, $personalized, $rows );

		if ( $actions['reschedule'] ) {
			echo '<p><input type="datetime-local" class="leat-reschedule-value" /> ';
			echo '<button type="button" class="button leat-schedule-btn" data-action="reschedule">' . esc_html__( 'Reschedule', 'leat-crm' ) . '</button></p>';
		}

		if ( $actions['cancel'] || $actions['send_now'] ) {
			echo '<p>';
			if ( $actions['cancel'] ) {
				echo '<button type="button" class="button leat-schedule-btn" data-action="cancel">' . esc_html__( 'Cancel send', 'leat-crm' ) . '</button> ';
			}
			if ( $actions['send_now'] ) {
				echo '<button type="button" class="button button-primary leat-schedule-btn" data-action="send_now">' . esc_html__( 'Send now', 'leat-crm' ) . '</button>';
			}
			echo '</p>';
		}

		if ( $actions['resend'] ) {
			echo '<p><button type="button" class="button leat-schedule-btn" data-action="resend">' . esc_html__( 'Re-send', 'leat-crm' ) . '</button> ';
			echo '<span class="description">' . esc_html__( 'Re-sends cards already delivered.', 'leat-crm' ) . '</span></p>';
		}

		echo '<p class="leat-schedule-result" style="color:#2271b1;"></p>';
		echo '</div>';
	}

	/**
	 * Explain when the order's unissued gift cards will be created, and offer the payment
	 * confirmation when only a merchant can unlock them.
	 *
	 * @param \WC_Order $order The order.
	 * @return void
	 */
	private function render_payment_state( $order ): void {
		$state        = $this->giftcard_service->payment_gate_state( $order );
		$confirmation = $this->giftcard_service->payment_confirmation( $order );

		if ( GiftcardPaymentGate::PAID === $state ) {
			// Paid, at a status that creates gift cards, yet none were: the status was
			// reached before the order counted as paid.
			$awaits_issuance = $this->giftcard_service->paid_order_awaits_issuance( $order );
			if ( $awaits_issuance ) {
				echo '<p>' . esc_html__( 'This order is paid, but its gift cards were not created when it reached its current status, because the payment was not recorded yet at that moment.', 'leat-crm' ) . '</p>';
			} else {
				echo '<p>' . esc_html__( 'The gift cards for this order have not been issued yet; they are created when the order reaches the status configured in settings.', 'leat-crm' ) . '</p>';
			}
			if ( GiftcardPaymentGate::SOURCE_MERCHANT === ( $confirmation['source'] ?? '' ) ) {
				echo '<p class="description">' . esc_html(
					sprintf(
						/* translators: 1: user login, 2: date and time. */
						__( 'Payment confirmed by %1$s on %2$s.', 'leat-crm' ),
						(string) ( $confirmation['user_login'] ?? '' ),
						wp_date( 'Y-m-d H:i', (int) ( $confirmation['at'] ?? 0 ) )
					)
				) . '</p>';
				$this->render_confirm_payment_button( $order, __( 'Retry creating the gift cards after the confirmed payment.', 'leat-crm' ) );
			} elseif ( GiftcardPaymentGate::SOURCE_GIFTCARD_TENDER === ( $confirmation['source'] ?? '' ) ) {
				echo '<p class="description">' . esc_html(
					sprintf(
						/* translators: 1: amount paid with gift cards, 2: date and time. */
						__( 'Paid in full with Leat gift cards (%1$s) on %2$s.', 'leat-crm' ),
						wp_strip_all_tags( wc_price( ( (int) ( $confirmation['tender_cents'] ?? 0 ) ) / 100, array( 'currency' => $order->get_currency() ) ) ),
						wp_date( 'Y-m-d H:i', (int) ( $confirmation['at'] ?? 0 ) )
					)
				) . '</p>';
			}
			if ( $awaits_issuance && GiftcardPaymentGate::SOURCE_MERCHANT !== ( $confirmation['source'] ?? '' ) ) {
				$this->render_confirm_payment_button(
					$order,
					__( 'Creates and sends the gift cards now. Records your name and the time on the order.', 'leat-crm' ),
					__( 'Create gift cards now', 'leat-crm' )
				);
			}
			return;
		}

		echo '<p><strong>' . esc_html__( 'Waiting for payment:', 'leat-crm' ) . '</strong> ' . esc_html( $this->giftcard_service->payment_gate_message( $order, $state ) ) . '</p>';
		$this->render_confirm_payment_button( $order, __( 'Only use this once you have received the payment. Records your name and the time on the order, then creates and sends the gift cards.', 'leat-crm' ) );
	}

	/**
	 * Render the "Confirm payment for gift cards" button for users allowed to use it, on
	 * orders whose status allows it.
	 *
	 * @param \WC_Order   $order       The order.
	 * @param string      $description Text shown next to the button.
	 * @param string|null $label       Button label; default "Confirm payment for gift cards".
	 * @return void
	 */
	private function render_confirm_payment_button( $order, string $description, ?string $label = null ): void {
		if ( ! current_user_can( $this->giftcard_service->confirm_payment_capability() ) || ! $this->giftcard_service->can_confirm_payment_for_status( $order ) ) {
			return;
		}

		echo '<p><button type="button" class="button button-primary leat-schedule-btn" data-action="confirm_payment">' . esc_html( $label ?? __( 'Confirm payment for gift cards', 'leat-crm' ) ) . '</button> ';
		echo '<span class="description">' . esc_html( $description ) . '</span></p>';
	}

	/**
	 * Gift card lines personalized on the product page, keyed by order item ID.
	 *
	 * @param \WC_Order $order The order.
	 * @return array<int,array{name:string,personalization:array}>
	 */
	private function personalized_lines( $order ): array {
		$lines = array();
		foreach ( $order->get_items() as $item ) {
			$personalization = $this->giftcard_service->line_personalization( (int) $item->get_id() );
			if ( null !== $personalization ) {
				$lines[ (int) $item->get_id() ] = array(
					'name'            => (string) $item->get_name(),
					'personalization' => $personalization,
				);
			}
		}
		return $lines;
	}

	/**
	 * Render the order-level recipient (when any card uses it) and each personalized line's own.
	 *
	 * @param \WC_Order $order        The order.
	 * @param array     $personalized Personalized lines, see personalized_lines().
	 * @param array     $rows         Issued card rows, see collect_card_rows(); labels each line with its cards.
	 * @return void
	 */
	private function render_recipient_rows( $order, array $personalized, array $rows = array() ): void {
		if ( empty( $personalized ) || $this->giftcard_service->order_has_order_level_giftcards( $order ) ) {
			$this->render_recipient_row( $order );
		}

		if ( empty( $personalized ) ) {
			return;
		}

		// With the disable setting on, every card goes to the buyer whatever the line says.
		$forced = 'billing_forced' === $this->giftcard_service->resolve_recipient_for_order( $order )['source'];

		foreach ( $personalized as $item_id => $line ) {
			$email = (string) $line['personalization']['email'];
			$label = self::line_label( $line['name'], $rows, (int) $item_id );

			echo '<div class="leat-giftcard-line" data-item-id="' . esc_attr( (string) $item_id ) . '">';
			echo '<p><strong>' . esc_html( $label ) . ':</strong> ';
			// The source span is rendered empty for the buyer too, so the panel script can label
			// an address an admin sets there without a reload.
			if ( $forced || '' === $email ) {
				echo '<span class="leat-line-recipient-display">' . esc_html__( 'the buyer', 'leat-crm' ) . '</span> <span class="description leat-line-recipient-source"></span></p>';
			} else {
				echo '<code class="leat-line-recipient-display">' . esc_html( $email ) . '</code> <span class="description leat-line-recipient-source">' . esc_html( $this->describe_line_recipient_source( (bool) wc_get_order_item_meta( $item_id, WCOrders::GIFT_CARD_RECIPIENT_EDITED, true ) ) ) . '</span></p>';
			}

			if ( ! $forced ) {
				echo '<p><input type="email" class="leat-line-recipient-value" style="min-width:260px;" value="' . esc_attr( $email ) . '" placeholder="' . esc_attr__( 'recipient@example.com', 'leat-crm' ) . '" /> ';
				echo '<button type="button" class="button leat-schedule-btn" data-action="update_item_recipient">' . esc_html__( 'Update recipient', 'leat-crm' ) . '</button>';
				// Only a line with a live card has anything to re-send: none before issuance, none once refunded.
				if ( self::line_has_sendable_card( $rows, (int) $item_id ) ) {
					echo ' <button type="button" class="button leat-schedule-btn" data-action="resend_item">' . esc_html__( 'Re-send this line', 'leat-crm' ) . '</button>';
				}
				echo '</p>';
			}
			// Offered whoever receives the card: the date is the line's own either way.
			if ( self::line_has_unsent_card( $rows, (int) $item_id ) ) {
				echo '<p><input type="datetime-local" class="leat-line-reschedule-value" /> ';
				echo '<button type="button" class="button leat-schedule-btn" data-action="reschedule_item">' . esc_html__( 'Reschedule this line', 'leat-crm' ) . '</button></p>';
			}
			$this->render_details_editor( 'update_item_details', (string) $line['personalization']['name'], (string) $line['personalization']['message'] );
			echo '</div>';
		}
	}

	/**
	 * Whether a line has an issued card that is not withdrawn, i.e. something "Re-send this line" can send.
	 *
	 * @param array $rows    Issued card rows, see collect_card_rows().
	 * @param int   $item_id Order item ID.
	 * @return bool
	 */
	private static function line_has_sendable_card( array $rows, int $item_id ): bool {
		foreach ( $rows as $row ) {
			if ( $row['item_id'] === $item_id && ! $row['withdrawn'] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Whether a line has an issued card still waiting to be sent, i.e. something "Reschedule this line" can move.
	 *
	 * @param array $rows    Issued card rows, see collect_card_rows().
	 * @param int   $item_id Order item ID.
	 * @return bool
	 */
	private static function line_has_unsent_card( array $rows, int $item_id ): bool {
		foreach ( $rows as $row ) {
			if ( $row['item_id'] === $item_id && ! $row['withdrawn'] && ! $row['sent_at'] ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * A line's product name with the start of its cards' UUIDs, which tells apart two lines of one product.
	 *
	 * @param string $name    Product name.
	 * @param array  $rows    Issued card rows, see collect_card_rows().
	 * @param int    $item_id Order item ID.
	 * @return string
	 */
	private static function line_label( string $name, array $rows, int $item_id ): string {
		$cards = array();
		foreach ( $rows as $row ) {
			if ( $row['item_id'] === $item_id ) {
				$cards[] = substr( $row['uuid'], 0, 8 );
			}
		}
		return empty( $cards ) ? $name : $name . ' (' . implode( ', ', $cards ) . ')';
	}

	/**
	 * Human-readable note on who chose a personalized line's recipient.
	 *
	 * @param bool $edited_by_admin Whether an admin changed it in this panel.
	 * @return string
	 */
	private function describe_line_recipient_source( bool $edited_by_admin ): string {
		return $edited_by_admin
			? __( '(changed by admin)', 'leat-crm' )
			: __( '(chosen by the customer)', 'leat-crm' );
	}

	/**
	 * Render the resolved recipient, where it came from, and (when it is editable)
	 * a field to correct it.
	 *
	 * This is the panel's answer to the most common gift card support case: the buyer
	 * mistyped the recipient address. Editing the order's own email field does not fix
	 * that — the send path reads the dedicated recipient meta, which only checkout
	 * writes — so without this the address could only be corrected with a snippet.
	 *
	 * @param \WC_Order $order The order.
	 * @return void
	 */
	private function render_recipient_row( $order ): void {
		$resolved = $this->giftcard_service->resolve_recipient_for_order( $order );

		echo '<p class="leat-giftcard-recipient-line"><strong>' . esc_html__( 'Delivers to:', 'leat-crm' ) . '</strong> ';
		if ( '' === $resolved['email'] ) {
			echo '<em>' . esc_html__( 'no recipient or billing email on this order', 'leat-crm' ) . '</em>';
		} else {
			echo '<code class="leat-giftcard-recipient-value">' . esc_html( $resolved['email'] ) . '</code> ';
			echo '<span class="description leat-giftcard-recipient-source">' . esc_html( $this->describe_recipient_source( $resolved['source'] ) ) . '</span>';
		}
		echo '</p>';

		// With the disable setting on, the recipient field is ignored at send time, so an
		// edit here would change nothing: point the admin at the field that does apply.
		if ( 'billing_forced' === $resolved['source'] ) {
			echo '<p class="description">' . esc_html__( 'Gift cards always go to the buyer while "Ask for the recipient\'s email" is off. Change the order billing email to redirect this card.', 'leat-crm' ) . '</p>';
		} else {
			echo '<p><input type="email" class="leat-recipient-value" style="min-width:260px;" value="' . esc_attr( 'recipient' === $resolved['source'] ? $resolved['email'] : '' ) . '" placeholder="' . esc_attr__( 'recipient@example.com', 'leat-crm' ) . '" /> ';
			echo '<button type="button" class="button leat-schedule-btn" data-action="update_recipient">' . esc_html__( 'Update recipient', 'leat-crm' ) . '</button> ';
			echo '<span class="description">' . esc_html__( 'Corrects the address for this order. Re-send afterwards to deliver an already-sent card.', 'leat-crm' ) . '</span></p>';
		}

		$order_id = (int) $order->get_id();
		$this->render_details_editor(
			'update_details',
			(string) ( $this->wp_giftcard_repository->get_recipient_name_for_order( $order_id ) ?? '' ),
			(string) ( $this->wp_giftcard_repository->get_recipient_message_for_order( $order_id ) ?? '' )
		);
	}

	/**
	 * Render the recipient name and message the gift card email uses, editable where an edit applies.
	 *
	 * The name is only used while the recipient email is asked for (otherwise the card goes to
	 * the buyer), so it is read-only then, with the reason. A detail whose setting is off stays
	 * editable while the order already has one, so an admin can still correct or remove it.
	 * Users who may not save see the details read-only.
	 *
	 * @param string $action  AJAX action of the save button: update_details or update_item_details.
	 * @param string $name    Current recipient name.
	 * @param string $message Current message.
	 * @return void
	 */
	private function render_details_editor( string $action, string $name, string $message ): void {
		$in_use = $this->giftcard_service->recipient_details_in_use();
		// Saving needs manage_woocommerce (see update_details()); others see the details read-only.
		$can_edit         = current_user_can( 'manage_woocommerce' );
		$name_editable    = $can_edit && self::name_editable( $in_use, $name );
		$message_editable = $can_edit && self::message_editable( $in_use, $message );
		$name_locked      = ! $in_use['email'];
		if ( ! $name_editable && ! $message_editable && ! $name_locked && '' === $name && '' === $message ) {
			return;
		}

		echo '<div class="leat-giftcard-details">';
		if ( $name_editable ) {
			echo '<p><label>' . esc_html__( 'Recipient name', 'leat-crm' ) . '<br /><input type="text" class="leat-details-name" style="min-width:260px;" value="' . esc_attr( $name ) . '" /></label>';
			if ( ! $in_use['name'] ) {
				echo '<br /><span class="description">' . esc_html__( 'Not included in the gift card email while "Ask for the recipient\'s name" is off.', 'leat-crm' ) . '</span>';
			}
			echo '</p>';
		} elseif ( '' !== $name || $name_locked ) {
			echo '<p>';
			if ( '' !== $name ) {
				echo '<strong>' . esc_html__( 'Recipient name:', 'leat-crm' ) . '</strong> ' . esc_html( $name );
			}
			if ( $name_locked ) {
				echo ( '' !== $name ? '<br />' : '' ) . '<span class="description">' . esc_html( self::name_locked_reason() ) . '</span>';
			}
			echo '</p>';
		}

		if ( $message_editable ) {
			echo '<p><label>' . esc_html__( 'Message', 'leat-crm' ) . '<br /><textarea class="leat-details-message" rows="3" style="width:100%;max-width:520px;">' . esc_textarea( $message ) . '</textarea></label>';
			if ( ! $in_use['message'] ) {
				echo '<br /><span class="description">' . esc_html__( 'Not included in the gift card email while "Ask for a personal message" is off.', 'leat-crm' ) . '</span>';
			}
			echo '</p>';
		} elseif ( '' !== $message ) {
			echo '<p><strong>' . esc_html__( 'Message:', 'leat-crm' ) . '</strong> <span style="white-space:pre-wrap;">' . esc_html( $message ) . '</span></p>';
		}

		if ( $name_editable || $message_editable ) {
			if ( $name_editable && $message_editable ) {
				$label = __( 'Update name and message', 'leat-crm' );
			} elseif ( $name_editable ) {
				$label = __( 'Update name', 'leat-crm' );
			} else {
				$label = __( 'Update message', 'leat-crm' );
			}
			echo '<p><button type="button" class="button leat-schedule-btn" data-action="' . esc_attr( $action ) . '">' . esc_html( $label ) . '</button></p>';
		}
		echo '</div>';
	}

	/**
	 * Whether the recipient name can be edited: only while the recipient email is asked for,
	 * and while the name is asked for or the order already has one.
	 *
	 * @param array{email:bool,name:bool,message:bool} $in_use See GiftcardProductService::recipient_details_in_use().
	 * @param string                                   $name   Current recipient name.
	 * @return bool
	 */
	private static function name_editable( array $in_use, string $name ): bool {
		return $in_use['email'] && ( $in_use['name'] || '' !== $name );
	}

	/**
	 * Whether the message can be edited: while a personal message is asked for, or the order already has one.
	 *
	 * @param array{email:bool,name:bool,message:bool} $in_use  See GiftcardProductService::recipient_details_in_use().
	 * @param string                                   $message Current message.
	 * @return bool
	 */
	private static function message_editable( array $in_use, string $message ): bool {
		return $in_use['message'] || '' !== $message;
	}

	/**
	 * Why the recipient name is read-only while the recipient email is not asked for.
	 *
	 * @return string
	 */
	private static function name_locked_reason(): string {
		return __( 'The name can\'t be changed while "Ask for the recipient\'s email" is off: gift cards then go to the buyer, and their email doesn\'t use it.', 'leat-crm' );
	}

	/**
	 * Human-readable note on which field the resolved recipient came from.
	 *
	 * @param string $source Source as reported by GiftcardProductService::resolve_recipient_for_order().
	 * @return string
	 */
	private function describe_recipient_source( string $source ): string {
		switch ( $source ) {
			case 'recipient':
				return __( '(gift card recipient field)', 'leat-crm' );
			case 'billing_forced':
				return __( '(buyer billing email; recipient email is disabled in settings)', 'leat-crm' );
			case 'billing':
				return __( '(buyer billing email; no recipient was entered at checkout)', 'leat-crm' );
			default:
				return '';
		}
	}

	/**
	 * Build per-card status rows.
	 *
	 * @param \WC_Order $order The order.
	 * @return array
	 */
	private function collect_card_rows( $order ): array {
		$rows = array();
		foreach ( $order->get_items() as $item ) {
			$quantity = $item->get_quantity();
			for ( $i = 1; $i <= $quantity; $i++ ) {
				$uuid = wc_get_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_UUID . '_' . $i, true );
				if ( ! $uuid ) {
					continue;
				}
				$withdrawn = wc_get_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_WITHDRAWN . '_' . $i, true );
				$on_hold   = wc_get_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_REVERSAL_UNCONFIRMED . '_' . $i, true );
				$sent      = wc_get_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_EMAIL_SENT . '_' . $i, true );
				$expiry_ts = wc_get_order_item_meta( $item->get_id(), WCOrders::GIFT_CARD_EXPIRES_AT . '_' . $i, true );

				if ( $withdrawn ) {
					$status = __( 'withdrawn', 'leat-crm' );
				} elseif ( $on_hold ) {
					$status = __( 'delivery on hold', 'leat-crm' );
				} elseif ( $sent ) {
					$status = __( 'sent', 'leat-crm' );
				} else {
					$status = __( 'pending', 'leat-crm' );
				}

				$rows[] = array(
					'item_id'   => (int) $item->get_id(),
					'uuid'      => (string) $uuid,
					'status'    => $status,
					// A card on hold can't be sent either, and this panel offers sends by this key.
					'withdrawn' => $withdrawn || $on_hold,
					'sent_at'   => $sent ? (int) $sent : 0,
					'expires'   => $expiry_ts ? wp_date( 'Y-m-d H:i', (int) $expiry_ts ) : '',
				);
			}
		}
		return $rows;
	}

	/**
	 * AJAX handler for the panel's actions: reschedule (order or one line), cancel, send_now, resend, and the recipient edits.
	 *
	 * @return void
	 */
	public function handle_ajax(): void {
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'leat-crm' ) ), 403 );
		}
		check_ajax_referer( 'leat_giftcard_schedule', 'nonce' );

		$order_id = isset( $_POST['order_id'] ) ? absint( wp_unslash( $_POST['order_id'] ) ) : 0;
		$action   = isset( $_POST['schedule_action'] ) ? sanitize_text_field( wp_unslash( $_POST['schedule_action'] ) ) : '';
		$order    = wc_get_order( $order_id );
		if ( ! $order ) {
			wp_send_json_error( array( 'message' => __( 'Order not found.', 'leat-crm' ) ), 404 );
		}

		$as_args = array( 'order_id' => $order_id );

		switch ( $action ) {
			case 'reschedule':
				$parsed = $this->posted_send_date( $order );
				// Cards personalized on the product page are scheduled per line; the
				// order-level schedule only exists for cards delivered via checkout.
				$personalized = $this->personalized_lines( $order );
				if ( empty( $personalized ) || $this->giftcard_service->order_has_order_level_giftcards( $order ) ) {
					if ( function_exists( 'as_unschedule_action' ) ) {
						as_unschedule_action( 'leat_giftcard_send_scheduled', $as_args, 'leat-giftcards' );
					}
					$this->wp_giftcard_repository->save_send_date_for_order(
						$order_id,
						$parsed->format( ScheduledGiftcardCalculator::CANONICAL_FORMAT ),
						wp_timezone()->getName()
					);
					if ( function_exists( 'as_schedule_single_action' ) ) {
						as_schedule_single_action( $parsed->getTimestamp(), 'leat_giftcard_send_scheduled', $as_args, 'leat-giftcards' );
					}
				}
				if ( ! empty( $personalized ) ) {
					$this->reschedule_personalized_lines( $order, $parsed );
				}
				$order->add_order_note( sprintf( /* translators: %s: datetime */ __( 'Gift card delivery rescheduled to %s.', 'leat-crm' ), $parsed->format( 'Y-m-d H:i' ) ) );
				wp_send_json_success( array( 'message' => __( 'Rescheduled.', 'leat-crm' ) ) );
				// wp_send_json_success() exits.

			case 'reschedule_item':
				// Move one personalized line's delivery; every other line keeps its date and its job.
				$item_id = isset( $_POST['item_id'] ) ? absint( wp_unslash( $_POST['item_id'] ) ) : 0;
				$line    = $this->personalized_lines( $order )[ $item_id ] ?? null;
				if ( null === $line ) {
					wp_send_json_error( array( 'message' => __( 'Gift card line not found on this order.', 'leat-crm' ) ) );
				}
				$rows = $this->collect_card_rows( $order );
				if ( ! self::line_has_unsent_card( $rows, $item_id ) ) {
					wp_send_json_error( array( 'message' => __( 'This line has no gift card waiting to be sent, so there is nothing to reschedule.', 'leat-crm' ) ) );
				}
				$parsed = $this->posted_send_date( $order, $item_id );
				if ( function_exists( 'as_unschedule_all_actions' ) ) {
					as_unschedule_all_actions( GiftcardProductService::LINE_SEND_HOOK, GiftcardProductService::line_send_args( $order_id, $item_id ), 'leat-giftcards' );
				}
				$this->schedule_personalized_line( $order_id, $item_id, $parsed );
				$this->refresh_line_send_date( $order );
				$order->add_order_note(
					sprintf(
						/* translators: 1: product name and gift card IDs, 2: new send datetime. */
						__( 'Gift card delivery for %1$s rescheduled to %2$s.', 'leat-crm' ),
						self::line_label( $line['name'], $rows, $item_id ),
						$parsed->format( 'Y-m-d H:i' )
					)
				);
				wp_send_json_success( array( 'message' => __( 'Rescheduled.', 'leat-crm' ) ) );
				// wp_send_json_success() exits.

			case 'cancel':
				if ( function_exists( 'as_unschedule_action' ) ) {
					as_unschedule_action( 'leat_giftcard_send_scheduled', $as_args, 'leat-giftcards' );
				}
				$this->giftcard_service->unschedule_personalized_sends( $order );
				$order->add_order_note( __( 'Gift card scheduled delivery cancelled by admin.', 'leat-crm' ) );
				wp_send_json_success( array( 'message' => __( 'Cancelled.', 'leat-crm' ) ) );
				// wp_send_json_success() exits.

			case 'update_recipient':
				$email = isset( $_POST['recipient_email'] ) ? sanitize_email( wp_unslash( $_POST['recipient_email'] ) ) : '';
				if ( '' === $email || ! is_email( $email ) ) {
					wp_send_json_error( array( 'message' => __( 'Enter a valid email address.', 'leat-crm' ) ) );
				}

				// Re-check the setting server-side: the render hides the field when the
				// recipient email is disabled, but a posted request must not be able to
				// write meta the send path would then ignore.
				$resolved = $this->giftcard_service->resolve_recipient_for_order( $order );
				if ( 'billing_forced' === $resolved['source'] ) {
					wp_send_json_error(
						array( 'message' => __( 'Gift cards go to the buyer while "Ask for the recipient\'s email" is off. Change the order billing email instead.', 'leat-crm' ) )
					);
				}

				// Only a no-op when the recipient field already holds this address. Typing the
				// billing address in is still a write: it pins the recipient, so a later edit to
				// the billing email no longer silently moves where the gift card goes.
				if ( 'recipient' === $resolved['source'] && $email === $resolved['email'] ) {
					wp_send_json_success( array( 'message' => __( 'Recipient unchanged.', 'leat-crm' ) ) );
				}

				$previous = $resolved['email'];
				$this->wp_giftcard_repository->save_recipient_email_for_order( $order_id, $email, true );
				$order->add_order_note(
					'' !== $previous
						/* translators: 1: previous recipient email, 2: new recipient email. */
						? sprintf( __( 'Gift card recipient email changed by admin from %1$s to %2$s.', 'leat-crm' ), $previous, $email )
						/* translators: %s: new recipient email. */
						: sprintf( __( 'Gift card recipient email set by admin to %s.', 'leat-crm' ), $email )
				);
				wp_send_json_success(
					array(
						'message'   => __( 'Recipient updated. Use Re-send to deliver to the new address.', 'leat-crm' ),
						'recipient' => $email,
						// The address is now held by the recipient field whatever it was read
						// from before, so the panel's source label is refreshed with it.
						'source'    => $this->describe_recipient_source( 'recipient' ),
					)
				);
				// wp_send_json_success() exits.

			case 'update_item_recipient':
				$item_id = isset( $_POST['item_id'] ) ? absint( wp_unslash( $_POST['item_id'] ) ) : 0;
				$email   = isset( $_POST['recipient_email'] ) ? sanitize_email( wp_unslash( $_POST['recipient_email'] ) ) : '';
				$line    = $this->personalized_lines( $order )[ $item_id ] ?? null;
				if ( null === $line ) {
					wp_send_json_error( array( 'message' => __( 'Gift card line not found on this order.', 'leat-crm' ) ) );
				}
				if ( '' === $email || ! is_email( $email ) ) {
					wp_send_json_error( array( 'message' => __( 'Enter a valid email address.', 'leat-crm' ) ) );
				}
				if ( 'billing_forced' === $this->giftcard_service->resolve_recipient_for_order( $order )['source'] ) {
					wp_send_json_error(
						array( 'message' => __( 'Gift cards go to the buyer while "Ask for the recipient\'s email" is off. Change the order billing email instead.', 'leat-crm' ) )
					);
				}

				$previous = (string) $line['personalization']['email'];
				if ( $email === $previous ) {
					wp_send_json_success( array( 'message' => __( 'Recipient unchanged.', 'leat-crm' ) ) );
				}

				wc_update_order_item_meta( $item_id, WCOrders::GIFT_CARD_RECIPIENT_EMAIL, $email );
				wc_update_order_item_meta( $item_id, WCOrders::GIFT_CARD_RECIPIENT_EDITED, time() );
				$order->add_order_note(
					'' !== $previous
						/* translators: 1: product name, 2: previous recipient email, 3: new recipient email. */
						? sprintf( __( 'Gift card recipient for %1$s changed by admin from %2$s to %3$s.', 'leat-crm' ), $line['name'], $previous, $email )
						/* translators: 1: product name, 2: new recipient email. */
						: sprintf( __( 'Gift card recipient for %1$s set by admin to %2$s.', 'leat-crm' ), $line['name'], $email )
				);
				wp_send_json_success(
					array(
						'message'   => null !== $this->pending_send_at( $order, $item_id, $line )
							? __( 'Recipient updated. The gift card goes to the new address on its delivery date.', 'leat-crm' )
							: __( 'Recipient updated. Use "Re-send this line" to deliver to the new address.', 'leat-crm' ),
						'recipient' => $email,
						'source'    => $this->describe_line_recipient_source( true ),
					)
				);
				// wp_send_json_success() exits.

			case 'update_details':
			case 'update_item_details':
				$this->update_details( $order, 'update_item_details' === $action );
				return;

			case 'resend_item':
				// Re-send one personalized line (after correcting its recipient), not every card on the order.
				$item_id = isset( $_POST['item_id'] ) ? absint( wp_unslash( $_POST['item_id'] ) ) : 0;
				$line    = $this->personalized_lines( $order )[ $item_id ] ?? null;
				if ( null === $line ) {
					wp_send_json_error( array( 'message' => __( 'Gift card line not found on this order.', 'leat-crm' ) ) );
				}
				// Nothing to send (no card created yet, or every card cancelled): say so rather than note a send.
				if ( ! self::line_has_sendable_card( $this->collect_card_rows( $order ), $item_id ) ) {
					wp_send_json_error( array( 'message' => __( 'This line has no gift card to send yet.', 'leat-crm' ) ) );
				}
				// A card waiting for its delivery date isn't sent early; its job sends it then, to the current recipient.
				$pending_send_at = $this->pending_send_at( $order, $item_id, $line );
				if ( null !== $pending_send_at ) {
					wp_send_json_error(
						array(
							/* translators: %s: scheduled send datetime. */
							'message' => sprintf( __( 'This gift card is scheduled for %s and goes to its recipient then. Use Send now to send the whole order early.', 'leat-crm' ), wp_date( 'Y-m-d H:i', $pending_send_at->getTimestamp() ) ),
						)
					);
				}
				$this->giftcard_service->send_order_giftcard_emails( $order_id, true, 'resend', array( $item_id ) );
				/* translators: %s: product name. */
				$order->add_order_note( sprintf( __( 'Gift card delivery for %s re-sent by admin.', 'leat-crm' ), $line['name'] ) );
				wp_send_json_success( array( 'message' => __( 'Send triggered. The order notes show the result.', 'leat-crm' ) ) );
				// wp_send_json_success() exits.

			case 'send_now':
				if ( function_exists( 'as_unschedule_action' ) ) {
					as_unschedule_action( 'leat_giftcard_send_scheduled', $as_args, 'leat-giftcards' );
				}
				$this->giftcard_service->unschedule_personalized_sends( $order );
				$this->giftcard_service->send_order_giftcard_emails( $order_id, false, 'manual' );
				$order->add_order_note( __( 'Gift card delivery triggered manually by admin.', 'leat-crm' ) );
				wp_send_json_success( array( 'message' => __( 'Send triggered.', 'leat-crm' ) ) );
				// wp_send_json_success() exits.

			case 'confirm_payment':
				// Unlocks gift cards that are money: needs more than editing orders.
				if ( ! current_user_can( $this->giftcard_service->confirm_payment_capability() ) ) {
					wp_send_json_error( array( 'message' => __( 'You are not allowed to confirm payments for gift cards.', 'leat-crm' ) ), 403 );
				}
				$user    = wp_get_current_user();
				$outcome = $this->giftcard_service->confirm_payment_for_giftcards( $order_id, (int) $user->ID, (string) $user->user_login );
				switch ( $outcome ) {
					case 'issued':
						wp_send_json_success(
							array(
								'message' => __( 'Gift cards created. Reloading…', 'leat-crm' ),
								'reload'  => true,
							)
						);
						// wp_send_json_success() exits.
					case 'already_issued':
						wp_send_json_error( array( 'message' => __( 'The gift cards on this order have already been created.', 'leat-crm' ) ) );
						// wp_send_json_error() exits.
					case 'in_progress':
						wp_send_json_error( array( 'message' => __( 'Creating the gift cards on this order has already started. The order notes show how far it got.', 'leat-crm' ) ) );
						// wp_send_json_error() exits.
					case 'not_needed':
						wp_send_json_error( array( 'message' => __( 'WooCommerce already recorded the payment for this order. Its gift cards are created when it reaches the status configured in settings.', 'leat-crm' ) ) );
						// wp_send_json_error() exits.
					case 'status_not_allowed':
						wp_send_json_error( array( 'message' => __( 'Gift cards cannot be issued for an order with this status.', 'leat-crm' ) ) );
						// wp_send_json_error() exits.
					case 'not_found':
						wp_send_json_error( array( 'message' => __( 'No gift cards on this order.', 'leat-crm' ) ) );
						// wp_send_json_error() exits.
					default:
						wp_send_json_error( array( 'message' => __( 'Payment confirmed, but the gift cards could not be created yet. The order notes show why; use the button again to retry.', 'leat-crm' ) ) );
				}
				// wp_send_json_error() exits.

			case 'resend':
				// Only cards already delivered: pending ones keep their schedule and go out on their date.
				$delivered = array_filter(
					$this->collect_card_rows( $order ),
					static fn( array $row ): bool => $row['sent_at'] && ! $row['withdrawn']
				);
				if ( empty( $delivered ) ) {
					wp_send_json_error( array( 'message' => __( 'No gift card on this order has been delivered yet, so there is nothing to re-send.', 'leat-crm' ) ) );
				}
				$this->giftcard_service->resend_delivered_giftcard_emails( $order_id );
				$order->add_order_note( __( 'Delivered gift cards re-sent by admin.', 'leat-crm' ) );
				wp_send_json_success( array( 'message' => __( 'Send triggered.', 'leat-crm' ) ) );
				// wp_send_json_success() exits.

			default:
				wp_send_json_error( array( 'message' => __( 'Unknown action.', 'leat-crm' ) ) );
		}
	}

	/**
	 * The new send date an admin posted, or an error response when it can't be used.
	 *
	 * Exits through wp_send_json_error() for a date that is invalid, past or too close to expiry.
	 *
	 * @param \WC_Order $order   The order.
	 * @param int       $item_id Line being rescheduled, or 0 for the whole order.
	 * @return \DateTimeImmutable
	 */
	private function posted_send_date( $order, int $item_id = 0 ): \DateTimeImmutable {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- handle_ajax() verified the nonce.
		$raw    = isset( $_POST['send_date'] ) ? sanitize_text_field( wp_unslash( $_POST['send_date'] ) ) : '';
		$parsed = ScheduledGiftcardCalculator::parse( $raw, wp_timezone() );
		if ( null === $parsed || $parsed <= new \DateTimeImmutable( 'now', wp_timezone() ) ) {
			wp_send_json_error( array( 'message' => __( 'Enter a valid future date.', 'leat-crm' ) ) );
		}
		// Apply the same expiry-safety guard the automatic arm step uses: a
		// rescheduled job sends directly (it is not re-evaluated when it fires),
		// so a date too close to expiry would otherwise deliver an almost-dead card.
		if ( ScheduledGiftcardCalculator::ARM_SEND_NOW_TOO_CLOSE === $this->giftcard_service->decide_arm_action_for_order( $order, $parsed, $item_id ) ) {
			wp_send_json_error( array( 'message' => __( 'That date is too close to the gift card expiry. Choose an earlier date, or use Send now.', 'leat-crm' ) ) );
		}

		return $parsed;
	}

	/**
	 * Save an admin's edit of the recipient name and message, for the order or one line.
	 *
	 * Writes exactly what the send path reads: line meta for a card personalized on the product
	 * page, the order's own meta (and WooCommerce's Blocks copy, when it has one) for checkout
	 * fields. An unsent card picks the edit up when it is sent; a delivered one needs a re-send.
	 * Exits through wp_send_json_*().
	 *
	 * @param \WC_Order $order    The order.
	 * @param bool      $per_line Whether the edit is for one personalized line (item_id posted).
	 * @return void
	 */
	private function update_details( $order, bool $per_line ): void {
		// Changes what a gift card says to its recipient: shop managers only.
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'You are not allowed to change gift card details.', 'leat-crm' ) ), 403 );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- handle_ajax() verified the nonce.
		$order_id     = (int) $order->get_id();
		$personalized = $this->personalized_lines( $order );
		$item_id      = 0;
		$line         = null;
		if ( $per_line ) {
			$item_id = isset( $_POST['item_id'] ) ? absint( wp_unslash( $_POST['item_id'] ) ) : 0;
			$line    = $personalized[ $item_id ] ?? null;
			if ( null === $line ) {
				wp_send_json_error( array( 'message' => __( 'Gift card line not found on this order.', 'leat-crm' ) ) );
			}
			$current = array(
				'name'    => (string) $line['personalization']['name'],
				'message' => (string) $line['personalization']['message'],
			);
		} else {
			if ( ! empty( $personalized ) && ! $this->giftcard_service->order_has_order_level_giftcards( $order ) ) {
				wp_send_json_error( array( 'message' => __( 'Every gift card on this order has its own recipient. Change the name and message on its line.', 'leat-crm' ) ) );
			}
			$current = array(
				'name'    => (string) ( $this->wp_giftcard_repository->get_recipient_name_for_order( $order_id ) ?? '' ),
				'message' => (string) ( $this->wp_giftcard_repository->get_recipient_message_for_order( $order_id ) ?? '' ),
			);
		}

		// Check every posted detail before writing any, so a refused one leaves the others alone.
		$in_use = $this->giftcard_service->recipient_details_in_use();
		$posted = array();
		if ( isset( $_POST['recipient_name'] ) ) {
			if ( ! self::name_editable( $in_use, $current['name'] ) ) {
				wp_send_json_error( array( 'message' => $in_use['email'] ? __( 'Turn on "Ask for the recipient\'s name" to add a name.', 'leat-crm' ) : self::name_locked_reason() ) );
			}
			$posted['name'] = sanitize_text_field( wp_unslash( $_POST['recipient_name'] ) );
		}
		if ( isset( $_POST['recipient_message'] ) ) {
			if ( ! self::message_editable( $in_use, $current['message'] ) ) {
				wp_send_json_error( array( 'message' => __( 'Turn on "Ask for a personal message" to add a message.', 'leat-crm' ) ) );
			}
			// Cleaned the way each was captured: the product page keeps "<3" and "&" in a line's message.
			$posted['message'] = $per_line
				? GiftcardPersonalization::sanitize_message( (string) wp_unslash( $_POST['recipient_message'] ) ) // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitize_message() is the product page's sanitizer.
				: sanitize_textarea_field( wp_unslash( $_POST['recipient_message'] ) );
		}
		// phpcs:enable WordPress.Security.NonceVerification.Missing
		if ( empty( $posted ) ) {
			wp_send_json_error( array( 'message' => __( 'Nothing to update.', 'leat-crm' ) ) );
		}
		// The same limit as the product page and the checkout.
		$too_long = GiftcardProductService::recipient_length_problems( $posted['name'] ?? null, $posted['message'] ?? null );
		if ( ! empty( $too_long ) ) {
			wp_send_json_error( array( 'message' => implode( ' ', $too_long ) ) );
		}

		$changed = array();
		foreach ( $posted as $field => $value ) {
			if ( $value !== $current[ $field ] ) {
				$changed[ $field ] = $value;
			}
		}
		// Unchanged: what is stored is what was posted.
		if ( empty( $changed ) ) {
			wp_send_json_success(
				array(
					'message' => __( 'Nothing changed.', 'leat-crm' ),
					'details' => $current,
				)
			);
		}

		// The values are unslashed already. WooCommerce's order item data store slashes what it
		// passes to update_metadata(), so a line takes the value as is; the repository unslashes
		// what it is given, so the order's values are slashed for it.
		if ( $per_line ) {
			foreach ( $changed as $field => $value ) {
				wc_update_order_item_meta( $item_id, 'name' === $field ? WCOrders::GIFT_CARD_RECIPIENT_NAME : WCOrders::GIFT_CARD_RECIPIENT_MESSAGE, $value );
			}
		} else {
			// One order save for both details.
			$this->wp_giftcard_repository->save_recipient_details_for_order(
				$order_id,
				isset( $changed['name'] ) ? wp_slash( $changed['name'] ) : null,
				isset( $changed['message'] ) ? wp_slash( $changed['message'] ) : null,
				true
			);
		}

		// Note and answer with what was stored, not with what was posted.
		$saved = $this->read_details( $order_id, $per_line ? $item_id : 0 );
		foreach ( array_keys( $changed ) as $field ) {
			$note = self::details_note( $field, $current[ $field ], $saved[ $field ] );
			$order->add_order_note(
				null !== $line
					/* translators: 1: product name, 2: what changed, e.g. "Gift card message removed by admin." */
					? sprintf( __( '%1$s: %2$s', 'leat-crm' ), $line['name'], $note )
					: $note
			);
		}

		// Delivered cards keep what they said; tell the admin how to send the new version.
		$delivered     = false;
		$scope_cards   = 0;
		$scope_stopped = 0;
		foreach ( $this->collect_card_rows( $order ) as $row ) {
			$in_scope = $per_line ? $row['item_id'] === $item_id : ! isset( $personalized[ $row['item_id'] ] );
			if ( ! $in_scope ) {
				continue;
			}
			++$scope_cards;
			if ( $row['withdrawn'] ) {
				++$scope_stopped;
			} elseif ( $row['sent_at'] ) {
				$delivered = true;
			}
		}

		if ( ! $delivered && $scope_cards > 0 && $scope_cards === $scope_stopped ) {
			$message = __( 'Saved, but this gift card isn\'t being sent, because it was cancelled or refunded.', 'leat-crm' );
		} elseif ( ! $delivered ) {
			$message = __( 'Saved. The gift card is sent with the new details.', 'leat-crm' );
		} else {
			$button = $per_line ? __( 'Re-send this line', 'leat-crm' ) : __( 'Re-send', 'leat-crm' );
			if ( count( $changed ) > 1 ) {
				/* translators: %s: the re-send button label. */
				$message = sprintf( __( 'Saved. Use %s to deliver the new message and name.', 'leat-crm' ), '"' . $button . '"' );
			} elseif ( isset( $changed['name'] ) ) {
				/* translators: %s: the re-send button label. */
				$message = sprintf( __( 'Saved. Use %s to deliver the new name.', 'leat-crm' ), '"' . $button . '"' );
			} else {
				/* translators: %s: the re-send button label. */
				$message = sprintf( __( 'Saved. Use %s to deliver the new message.', 'leat-crm' ), '"' . $button . '"' );
			}
		}

		wp_send_json_success(
			array(
				'message' => $message,
				'details' => $saved,
			)
		);
	}

	/**
	 * The recipient name and message as stored, for the order or one personalized line.
	 *
	 * @param int $order_id The order ID.
	 * @param int $item_id  Personalized line, or 0 for the order-level details.
	 * @return array{name:string,message:string}
	 */
	private function read_details( int $order_id, int $item_id ): array {
		if ( $item_id ) {
			return array(
				'name'    => (string) wc_get_order_item_meta( $item_id, WCOrders::GIFT_CARD_RECIPIENT_NAME, true ),
				'message' => (string) wc_get_order_item_meta( $item_id, WCOrders::GIFT_CARD_RECIPIENT_MESSAGE, true ),
			);
		}

		return array(
			'name'    => (string) ( $this->wp_giftcard_repository->get_recipient_name_for_order( $order_id ) ?? '' ),
			'message' => (string) ( $this->wp_giftcard_repository->get_recipient_message_for_order( $order_id ) ?? '' ),
		);
	}

	/**
	 * The order note for one changed detail: old and new value, or the start of a long message.
	 *
	 * @param string $field  'name' or 'message'.
	 * @param string $before Previous value.
	 * @param string $after  New value.
	 * @return string
	 */
	private static function details_note( string $field, string $before, string $after ): string {
		// Notes are one line: a message's line breaks become spaces.
		$before = trim( (string) preg_replace( '/\s+/u', ' ', $before ) );
		$after  = trim( (string) preg_replace( '/\s+/u', ' ', $after ) );

		if ( 'name' === $field ) {
			if ( '' === $after ) {
				/* translators: %s: previous recipient name. */
				return sprintf( __( 'Gift card recipient name removed by admin (was "%s").', 'leat-crm' ), $before );
			}
			if ( '' === $before ) {
				/* translators: %s: new recipient name. */
				return sprintf( __( 'Gift card recipient name set by admin to "%s".', 'leat-crm' ), $after );
			}
			/* translators: 1: previous recipient name, 2: new recipient name. */
			return sprintf( __( 'Gift card recipient name changed by admin from "%1$s" to "%2$s".', 'leat-crm' ), $before, $after );
		}

		if ( '' === $after ) {
			return __( 'Gift card message removed by admin.', 'leat-crm' );
		}
		if ( mb_strlen( $after ) > self::NOTE_EXCERPT_LENGTH ) {
			/* translators: %s: the first characters of the new message. */
			return sprintf( __( 'Gift card message changed by admin. The new message starts: "%s"', 'leat-crm' ), rtrim( mb_substr( $after, 0, self::NOTE_EXCERPT_LENGTH ) ) . '…' );
		}
		if ( mb_strlen( $before ) > self::NOTE_EXCERPT_LENGTH ) {
			/* translators: %s: new message. */
			return sprintf( __( 'Gift card message changed by admin to "%s".', 'leat-crm' ), $after );
		}
		if ( '' === $before ) {
			/* translators: %s: new message. */
			return sprintf( __( 'Gift card message set by admin to "%s".', 'leat-crm' ), $after );
		}
		/* translators: 1: previous message, 2: new message. */
		return sprintf( __( 'Gift card message changed by admin from "%1$s" to "%2$s".', 'leat-crm' ), $before, $after );
	}

	/**
	 * When a personalized line's unsent cards are due, if that is still in the future.
	 *
	 * @param \WC_Order $order   The order.
	 * @param int       $item_id Order item ID.
	 * @param array     $line    The line from personalized_lines().
	 * @return \DateTimeImmutable|null
	 */
	private function pending_send_at( $order, int $item_id, array $line ): ?\DateTimeImmutable {
		$send_at = $line['personalization']['send_at'] ?? null;
		if ( ! $send_at instanceof \DateTimeImmutable || $send_at->getTimestamp() <= time() ) {
			return null;
		}
		// Its job was cancelled from this panel: nothing will send it then, so it isn't pending.
		if ( function_exists( 'as_has_scheduled_action' ) && ! as_has_scheduled_action( GiftcardProductService::LINE_SEND_HOOK, GiftcardProductService::line_send_args( (int) $order->get_id(), $item_id ), 'leat-giftcards' ) ) {
			return null;
		}

		foreach ( $this->collect_card_rows( $order ) as $row ) {
			if ( $row['item_id'] === $item_id && ! $row['withdrawn'] && ! $row['sent_at'] ) {
				return $send_at;
			}
		}

		return null;
	}

	/**
	 * Move every personalized line that still has an undelivered card to a new send time.
	 *
	 * @param \WC_Order          $order   The order.
	 * @param \DateTimeImmutable $send_at New send instant.
	 * @return void
	 */
	private function reschedule_personalized_lines( $order, \DateTimeImmutable $send_at ): void {
		$pending = array();
		foreach ( $this->collect_card_rows( $order ) as $row ) {
			if ( ! $row['withdrawn'] && ! $row['sent_at'] ) {
				$pending[ $row['item_id'] ] = true;
			}
		}

		$this->giftcard_service->unschedule_personalized_sends( $order );

		foreach ( $this->personalized_lines( $order ) as $item_id => $line ) {
			if ( ! isset( $pending[ $item_id ] ) ) {
				continue;
			}
			$this->schedule_personalized_line( (int) $order->get_id(), (int) $item_id, $send_at );
		}

		if ( ! empty( $pending ) ) {
			$order->update_meta_data( WCOrders::GIFT_CARD_LINE_SEND_DATE, $send_at->format( ScheduledGiftcardCalculator::CANONICAL_FORMAT ) );
			$order->save_meta_data();
		}
	}

	/**
	 * Save a personalized line's send date and schedule its job. The caller has unscheduled the old job.
	 *
	 * @param int                $order_id Order ID.
	 * @param int                $item_id  Order item ID.
	 * @param \DateTimeImmutable $send_at  New send instant.
	 * @return void
	 */
	private function schedule_personalized_line( int $order_id, int $item_id, \DateTimeImmutable $send_at ): void {
		wc_update_order_item_meta( $item_id, WCOrders::GIFT_CARD_SEND_DATE, $send_at->format( ScheduledGiftcardCalculator::CANONICAL_FORMAT ) );
		wc_update_order_item_meta( $item_id, WCOrders::GIFT_CARD_SEND_TZ, $send_at->getTimezone()->getName() );
		if ( function_exists( 'as_schedule_single_action' ) ) {
			as_schedule_single_action( $send_at->getTimestamp(), GiftcardProductService::LINE_SEND_HOOK, GiftcardProductService::line_send_args( $order_id, $item_id ), 'leat-giftcards' );
		}
	}

	/**
	 * Set the order's earliest per-line send date, as arming does, from the lines still scheduled.
	 *
	 * The orders list's "Scheduled gift cards" filter finds the order by it. Dates are compared as
	 * instants and stored in the site's timezone, because each line keeps its own timezone.
	 *
	 * @param \WC_Order $order The order.
	 * @return void
	 */
	private function refresh_line_send_date( $order ): void {
		$earliest = null;
		foreach ( $this->personalized_lines( $order ) as $item_id => $line ) {
			$send_at = $this->pending_send_at( $order, (int) $item_id, $line );
			if ( null !== $send_at && ( null === $earliest || $send_at < $earliest ) ) {
				$earliest = $send_at;
			}
		}

		if ( null !== $earliest ) {
			$order->update_meta_data( WCOrders::GIFT_CARD_LINE_SEND_DATE, $earliest->setTimezone( wp_timezone() )->format( ScheduledGiftcardCalculator::CANONICAL_FORMAT ) );
			$order->save_meta_data();
		}
	}

	/**
	 * Enqueue the panel script on order screens.
	 *
	 * @param string $hook Current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( $hook ): void {
		if ( false === strpos( (string) $hook, 'wc-orders' ) && 'post.php' !== $hook && 'post-new.php' !== $hook ) {
			return;
		}

		wp_enqueue_script( 'leat-giftcard-schedule-panel' );
		wp_localize_script(
			'leat-giftcard-schedule-panel',
			'leatGiftcardSchedule',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'leat_giftcard_schedule' ),
			)
		);
	}
}
