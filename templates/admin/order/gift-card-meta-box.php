<?php
/**
 * Gift Cards Meta Box Template
 * Shows detailed gift card information in admin order page
 *
 * Template Variables:
 *
 * @var array $gift_cards Array of gift card data passed into template scope
 *
 * @package Leat
 */

if ( ! isset( $gift_cards ) || empty( $gift_cards ) ) {
	return;
}
?>

<style>
	.gift-card-details-table {
		width: 100%;
		border-collapse: collapse;
		margin-top: 10px;
	}
	.gift-card-details-table th {
		text-align: left;
		padding: 8px;
		background: #f8f8f8;
		border-bottom: 1px solid #ddd;
	}
	.gift-card-details-table td {
		padding: 8px;
		border-bottom: 1px solid #eee;
	}
	.gift-card-status {
		display: inline-block;
		padding: 3px 8px;
		border-radius: 3px;
		font-size: 11px;
		font-weight: bold;
	}
	.status-processed {
		background: #d4edda;
		color: #155724;
	}
	.status-pending {
		background: #fff3cd;
		color: #856404;
	}
	.status-refunded {
		background: #f8d7da;
		color: #721c24;
	}
</style>

<table class="gift-card-details-table">
	<thead>
		<tr>
			<th><?php esc_html_e( 'Gift Card Code', 'leat-crm' ); ?></th>
			<th><?php esc_html_e( 'Amount Used', 'leat-crm' ); ?></th>
			<th><?php esc_html_e( 'Status', 'leat-crm' ); ?></th>
			<th><?php esc_html_e( 'Transaction ID', 'leat-crm' ); ?></th>
		</tr>
	</thead>
	<tbody>
		<?php // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound ?>
		<?php foreach ( $gift_cards as $card ) : ?>
		<tr>
			<td>
				<strong><?php echo esc_html( $card['card_code'] ); ?></strong>
				<?php if ( ! empty( $card['card_uuid'] ) ) : ?>
					<br><small style="color: #666;">UUID: <?php echo esc_html( $card['card_uuid'] ); ?></small>
				<?php endif; ?>
			</td>
			<td>
				<?php echo wp_kses_post( wc_price( $card['amount'] / 100 ) ); ?>
			</td>
			<td>
				<?php
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
				$status = 'pending';
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
				$status_text = __( 'Pending', 'leat-crm' );

				if ( ! empty( $card['transaction_uuid'] ) ) {
					// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
					$status = 'processed';
					// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
					$status_text = __( 'Processed', 'leat-crm' );
				}

				if ( ! empty( $card['amount_refunded'] ) && $card['amount_refunded'] > 0 ) {
					// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
					$status = 'refunded';
					// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
					$status_text = __( 'Refunded', 'leat-crm' );
				}
				?>
				<span class="gift-card-status status-<?php echo esc_attr( $status ); ?>">
					<?php echo esc_html( $status_text ); ?>
				</span>
			</td>
			<td>
				<?php if ( ! empty( $card['transaction_uuid'] ) ) : ?>
					<code style="font-size: 11px;"><?php echo esc_html( $card['transaction_uuid'] ); ?></code>
					<button type="button" class="button-link" onclick="navigator.clipboard.writeText('<?php echo esc_js( $card['transaction_uuid'] ); ?>')">
						<span class="dashicons dashicons-clipboard" style="font-size: 14px;"></span>
					</button>
				<?php else : ?>
					<em style="color: #999;"><?php esc_html_e( 'Not processed yet', 'leat-crm' ); ?></em>
				<?php endif; ?>
			</td>
		</tr>
		<?php endforeach; ?>
	</tbody>
	<tfoot>
		<tr>
			<th><?php esc_html_e( 'Total', 'leat-crm' ); ?></th>
			<th colspan="3">
				<?php
				// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
				$total = array_sum( array_column( $gift_cards, 'amount' ) ) / 100;
				echo wp_kses_post( wc_price( $total ) );
				?>
			</th>
		</tr>
	</tfoot>
</table>

<?php
// Get the order object to display accounting information.
global $post;
$order = wc_get_order( $post->ID );
if ( $order && $order->get_meta( '_leat_original_order_total' ) ) :
	?>
<div style="margin-top: 15px; padding: 10px; background: #f0f0f0; border-left: 4px solid #007cba;">
	<strong><?php esc_html_e( 'Accounting Information:', 'leat-crm' ); ?></strong><br>
	<?php esc_html_e( 'Original Order Total:', 'leat-crm' ); ?> <?php echo wp_kses_post( wc_price( $order->get_meta( '_leat_original_order_total' ) ) ); ?><br>
	<?php esc_html_e( 'Gift Cards Applied:', 'leat-crm' ); ?> -<?php echo wp_kses_post( wc_price( $total ) ); ?><br>
	<?php esc_html_e( 'Customer Payment:', 'leat-crm' ); ?> <?php echo wp_kses_post( wc_price( $order->get_total() ) ); ?>
</div>
<?php endif; ?>