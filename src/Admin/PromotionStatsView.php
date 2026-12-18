<?php
/**
 * Markup of the promotion stats panel.
 *
 * @package Leat\Admin
 */

namespace Leat\Admin;

/**
 * Renders the read-only stats of a promotion inside its edit view in the Leat settings page.
 *
 * The markup is driven by the leatSettings Alpine component; its state and helpers come from
 * assets/js/admin/promotion-stats.js. Nothing is fetched until a promotion is opened.
 */
class PromotionStatsView {

	/**
	 * One stat tile.
	 *
	 * @param string $label Translated label.
	 * @param string $value Alpine expression for the value.
	 * @param string $sub   Alpine expression for the sub line, '' for none.
	 * @return void
	 */
	private static function tile( string $label, string $value, string $sub = '' ): void {
		?>
		<div class="ls__an-tile">
			<span class="ls__an-tile-label"><?php echo esc_html( $label ); ?></span>
			<span class="ls__an-tile-value" x-text="<?php echo esc_attr( $value ); ?>"></span>
			<?php if ( '' !== $sub ) : ?>
				<span class="ls__an-tile-sub" x-text="<?php echo esc_attr( $sub ); ?>"></span>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * The stats panel, to place inside the promotion edit card.
	 *
	 * @return void
	 */
	public static function render_panel(): void {
		$statuses = array(
			'ACTIVE'      => array( __( 'Available', 'leat-crm' ), 'success' ),
			'REDEEMED'    => array( __( 'Used', 'leat-crm' ), 'info' ),
			'EXPIRED'     => array( __( 'Expired', 'leat-crm' ), 'warning' ),
			'DEACTIVATED' => array( __( 'Deactivated', 'leat-crm' ), 'warning' ),
		);
		?>
		<div class="ls__field" x-show="psAllowed()">
			<div class="ls__an-toolbar">
				<h3 class="ls__field-label"><?php esc_html_e( 'Vouchers and redemptions', 'leat-crm' ); ?></h3>
				<div class="ls__an-toolbar-end">
					<span class="ls__an-updated" x-show="psFigures()">
						<?php
						printf(
							/* translators: %s: date and time the figures were fetched from Leat. */
							esc_html__( 'Fetched %s', 'leat-crm' ),
							'<span x-text="psFigures() && psFigures().fetchedAt"></span>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed Alpine binding.
						);
						?>
					</span>
					<button type="button" class="ls__btn ls__btn--outline ls__btn--sm" @click="psLoad(true)" :disabled="psRefreshing || psLoading">
						<i data-lucide="refresh-cw" :class="{ 'ls__spinner': psRefreshing }"></i> <?php esc_html_e( 'Refresh', 'leat-crm' ); ?>
					</button>
				</div>
			</div>

			<div x-show="psError" class="ls__alert ls__alert--error" x-text="psError"></div>
			<div x-show="psLoading && !psStats" class="ls__rule-loading">
				<i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Loading', 'leat-crm' ); ?>&hellip;
			</div>

			<template x-if="psFigures()">
				<div :class="{ 'ls__an-body--busy': psRefreshing }">
					<div class="ls__an-tiles ls__an-tiles--4">
						<?php
						self::tile( __( 'Vouchers issued', 'leat-crm' ), 'psFigures().issued' );
						self::tile( __( 'Available', 'leat-crm' ), 'psFigures().available', 'psFigures().expired + \' ' . esc_js( __( 'expired', 'leat-crm' ) ) . ', \' + psFigures().deactivated + \' ' . esc_js( __( 'deactivated', 'leat-crm' ) ) . '\'' );
						self::tile( __( 'Used', 'leat-crm' ), 'psFigures().used' );
						self::tile( __( 'Redemptions', 'leat-crm' ), '(psFigures().redemptionsApprox ? \'≥ \' : \'\') + psFigures().redemptions' );
						?>
					</div>
					<div class="ls__an-tiles ls__an-tiles--4">
						<?php
						self::tile( __( 'Orders with a voucher', 'leat-crm' ), 'psFigures().orders' );
						self::tile( __( 'Total sales', 'leat-crm' ), '(psFigures().salesPartial ? \'≥ \' : \'\') + psFigures().sales' );
						?>
					</div>
					<p class="ls__an-footnote">
						<?php esc_html_e( 'Vouchers and redemptions come from Leat. Total sales only counts paid orders in this store that used a voucher code of this promotion, net of refunds; vouchers redeemed elsewhere are not included.', 'leat-crm' ); ?>
					</p>

					<button type="button" class="ls__btn ls__btn--outline ls__btn--sm" @click="psToggleCodes()">
						<span x-show="!psShowCodes"><?php esc_html_e( 'View codes', 'leat-crm' ); ?></span>
						<span x-show="psShowCodes"><?php esc_html_e( 'Hide codes', 'leat-crm' ); ?></span>
					</button>

					<div x-show="psShowCodes">
						<div x-show="psVouchers.error" class="ls__alert ls__alert--error" x-text="psVouchers.error"></div>
						<div x-show="psVouchers.loading && !psVouchers.loaded" class="ls__rule-loading">
							<i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Loading', 'leat-crm' ); ?>&hellip;
						</div>
						<p class="ls__an-footnote" x-show="psVouchers.loaded && psVouchers.total === 0"><?php esc_html_e( 'This promotion has no vouchers yet.', 'leat-crm' ); ?></p>
						<table class="ls__table" x-show="psVouchers.items.length > 0" :class="{ 'ls__an-body--busy': psVouchers.loading }">
							<thead>
								<tr>
									<th><?php esc_html_e( 'Code', 'leat-crm' ); ?></th>
									<th><?php esc_html_e( 'Status', 'leat-crm' ); ?></th>
									<th><?php esc_html_e( 'Contact', 'leat-crm' ); ?></th>
									<th><?php esc_html_e( 'Used on', 'leat-crm' ); ?></th>
								</tr>
							</thead>
							<tbody>
								<template x-for="voucher in psVouchers.items" :key="voucher.uuid">
									<tr>
										<td><code style="white-space:nowrap" x-text="voucher.code || '—'"></code></td>
										<td>
											<?php foreach ( $statuses as $status => $definition ) : ?>
												<span class="ls__an-chip ls__an-chip--<?php echo esc_attr( $definition[1] ); ?>" x-show="voucher.status === '<?php echo esc_attr( $status ); ?>'"><?php echo esc_html( $definition[0] ); ?></span>
											<?php endforeach; ?>
										</td>
										<td x-text="voucher.contact_email || '—'"></td>
										<td x-text="window.leatPromotionStats.helpers.formatDate(voucher.redeemed_at)"></td>
									</tr>
								</template>
							</tbody>
						</table>
						<div class="ls__an-toolbar" x-show="psVouchers.total > 0">
							<span class="ls__an-updated">
								<?php
								printf(
									/* translators: 1: first row shown, 2: last row shown, 3: total rows. */
									esc_html__( '%1$s–%2$s of %3$s', 'leat-crm' ),
									'<span x-text="psPager().from"></span>', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed Alpine binding.
									'<span x-text="psPager().to"></span>', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed Alpine binding.
									'<span x-text="psVouchers.total"></span>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed Alpine binding.
								);
								?>
							</span>
							<div class="ls__an-toolbar-end">
								<button type="button" class="ls__btn ls__btn--outline ls__btn--sm" @click="psStep(-1)" :disabled="psVouchers.loading || psVouchers.page <= 1"><?php esc_html_e( 'Previous', 'leat-crm' ); ?></button>
								<button type="button" class="ls__btn ls__btn--outline ls__btn--sm" @click="psStep(1)" :disabled="psVouchers.loading || psVouchers.page >= psPager().pages"><?php esc_html_e( 'Next', 'leat-crm' ); ?></button>
							</div>
						</div>
					</div>
				</div>
			</template>
		</div>
		<?php
	}
}
