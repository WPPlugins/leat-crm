<?php
/**
 * Markup of the Touchpoints tab.
 *
 * @package Leat\Admin
 */

namespace Leat\Admin;

/**
 * Renders the read-only Touchpoints overview inside the Leat settings page.
 *
 * The rows come from the leat/v1/admin/touchpoints route through the nested `leatTouchpointsView` component in
 * assets/js/admin/touchpoints.js, so the statuses are never older than the last time the tab was opened.
 */
class TouchpointsView {

	/**
	 * The Touchpoints tab.
	 *
	 * @return void
	 */
	public static function render_tab(): void {
		// The Leat admin routes need manage_woocommerce; this keeps the markup behind the same check on its own.
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$statuses = array(
			'live'       => array( __( 'Live', 'leat-crm' ), 'success' ),
			'off'        => array( __( 'Off', 'leat-crm' ), 'neutral' ),
			'not_placed' => array( __( 'Not placed', 'leat-crm' ), 'warning' ),
			'unknown'    => array( __( 'Unknown', 'leat-crm' ), 'info' ),
		);
		?>
		<!-- ── Touchpoints tab ─────────────────────────────────────── -->
		<div class="ls__an" x-show="isView('touchpoints')" x-data="leatTouchpointsView()" x-init="$watch('activeTab', (tab) => tpOnTab(tab)); tpOnTab(activeTab)">

			<div x-show="tpError" class="ls__alert ls__alert--error" x-text="tpError"></div>
			<div x-show="tpLoading && !tpLoaded" class="ls__rule-loading">
				<i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Checking your store', 'leat-crm' ); ?>&hellip;
			</div>

			<div class="ls__card" x-show="tpLoaded">
				<div class="ls__card-body">
					<p class="ls__an-period" aria-live="polite">
						<?php
						printf(
							/* translators: 1: number of live touchpoints, 2: total number of touchpoints. */
							esc_html__( '%1$s of %2$s live', 'leat-crm' ),
							'<strong x-text="tpSummary.live"></strong>', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed Alpine binding.
							'<strong x-text="tpSummary.total"></strong>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed Alpine binding.
						);
						?>
						<span class="ls__an-muted" x-show="tpSummary.unknown > 0">
							<?php
							printf(
								/* translators: %s: number of touchpoints whose status could not be told. */
								esc_html__( '(%s could not be checked)', 'leat-crm' ),
								'<span x-text="tpSummary.unknown"></span>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed Alpine binding.
							);
							?>
						</span>
					</p>
					<p class="ls__an-footnote">
						<?php esc_html_e( 'Every place the loyalty program can show up in your store. Statuses come from your settings and from where the Leat blocks are placed; nothing is sent to Leat.', 'leat-crm' ); ?>
					</p>

					<table class="ls__table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Touchpoint', 'leat-crm' ); ?></th>
								<th><?php esc_html_e( 'Status', 'leat-crm' ); ?></th>
								<th><?php esc_html_e( 'Set up', 'leat-crm' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<template x-for="item in touchpoints" :key="item.id">
								<tr :data-touchpoint="item.id" :data-status="item.status">
									<td>
										<strong x-text="item.name"></strong>
										<div class="ls__an-muted" x-text="item.description"></div>
									</td>
									<td>
										<span class="ls__an-chip" :class="{ 'ls__an-chip--success': item.status === 'live', 'ls__an-chip--neutral': item.status === 'off', 'ls__an-chip--warning': item.status === 'not_placed', 'ls__an-chip--info': item.status === 'unknown' }">
											<?php foreach ( $statuses as $status => $label ) : ?>
												<span x-show="item.status === '<?php echo esc_attr( $status ); ?>'"><?php echo esc_html( $label[0] ); ?></span>
											<?php endforeach; ?>
										</span>
										<div class="ls__an-muted" x-show="item.reason" x-text="item.reason"></div>
									</td>
									<td>
										<a class="ls__link-btn" x-show="item.link.url && window.leatTouchpoints.helpers.isTabLink(item.link)" :href="item.link.url" @click.prevent="setTab(item.link.tab)" x-text="item.link.label"></a>
										<a class="ls__link-btn" x-show="item.link.url && !window.leatTouchpoints.helpers.isTabLink(item.link)" :href="item.link.url" :target="item.link.external ? '_blank' : null" :rel="item.link.external ? 'noopener noreferrer' : null" x-text="item.link.label"></a>
									</td>
								</tr>
							</template>
						</tbody>
					</table>
				</div>
			</div>
		</div>
		<?php
	}
}
