<?php
/**
 * Markup of the Gift card overview tab.
 *
 * @package Leat\Admin
 */

namespace Leat\Admin;

/**
 * Renders the read-only gift card and prepaid overviews inside the Leat settings page.
 *
 * The markup is driven by the leatSettings Alpine component; its state and helpers come from
 * assets/js/admin/giftcards.js. The tab shows what the store's own orders say; the one thing that asks
 * Leat is the "Check balance" button on a card's row.
 */
class GiftcardOverviewView {

	/**
	 * Status chip for a JS expression that yields the status.
	 *
	 * @param string $expr     Alpine expression for the status.
	 * @param array  $statuses Status => translated label.
	 * @param array  $tones    Status => chip tone (success, info, warning).
	 * @return void
	 */
	private static function chip( string $expr, array $statuses, array $tones ): void {
		?>
		<span class="ls__an-chip" :class="{ <?php echo esc_attr( self::tone_map( $expr, $tones ) ); ?> }">
			<?php foreach ( $statuses as $status => $label ) : ?>
				<span x-show="<?php echo esc_attr( $expr ); ?> === '<?php echo esc_attr( $status ); ?>'"><?php echo esc_html( $label ); ?></span>
			<?php endforeach; ?>
		</span>
		<?php
	}

	/**
	 * Alpine class map: a tone class for each status.
	 *
	 * @param string $expr  Alpine expression for the status.
	 * @param array  $tones Status => tone.
	 * @return string
	 */
	private static function tone_map( string $expr, array $tones ): string {
		// One entry per tone: Alpine applies a class map entry by entry, so two statuses sharing a tone
		// as separate entries would have the later, false one remove the class the first one added.
		$by_tone = array();
		foreach ( $tones as $status => $tone ) {
			$by_tone[ $tone ][] = "'" . $status . "'";
		}

		$parts = array();
		foreach ( $by_tone as $tone => $statuses ) {
			$parts[] = "'ls__an-chip--" . $tone . "': [" . implode( ', ', $statuses ) . '].includes(' . $expr . ')';
		}

		return implode( ', ', $parts );
	}

	/**
	 * One KPI tile.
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
	 * Search box and pager shared by the two lists.
	 *
	 * @param string $kind     'cards' or 'prepaid'.
	 * @param string $state    Alpine name of the list state.
	 * @param string $label    Translated search label.
	 * @return void
	 */
	private static function list_toolbar( string $kind, string $state, string $label ): void {
		?>
		<div class="ls__an-toolbar">
			<label class="screen-reader-text" for="ls-gc-search-<?php echo esc_attr( $kind ); ?>"><?php echo esc_html( $label ); ?></label>
			<input id="ls-gc-search-<?php echo esc_attr( $kind ); ?>" type="search" class="ls__input ls__an-date" style="width:320px;max-width:100%" placeholder="<?php echo esc_attr( $label ); ?>" x-model="<?php echo esc_attr( $state ); ?>.search" @input="gcSearch('<?php echo esc_attr( $kind ); ?>')" />
			<div class="ls__an-toolbar-end">
				<span class="ls__an-updated" x-show="<?php echo esc_attr( $state ); ?>.total > 0">
					<?php
					printf(
						/* translators: 1: first row shown, 2: last row shown, 3: total rows. */
						esc_html__( '%1$s–%2$s of %3$s', 'leat-crm' ),
						'<span x-text="gcPager(\'' . esc_attr( $kind ) . '\').from"></span>', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed Alpine binding.
						'<span x-text="gcPager(\'' . esc_attr( $kind ) . '\').to"></span>', // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed Alpine binding.
						'<span x-text="gcNum(' . esc_attr( $state ) . '.total)"></span>' // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed Alpine binding.
					);
					?>
				</span>
				<button type="button" class="ls__btn ls__btn--outline ls__btn--sm" @click="gcStep('<?php echo esc_attr( $kind ); ?>', -1)" :disabled="<?php echo esc_attr( $state ); ?>.loading || <?php echo esc_attr( $state ); ?>.page <= 1"><?php esc_html_e( 'Previous', 'leat-crm' ); ?></button>
				<button type="button" class="ls__btn ls__btn--outline ls__btn--sm" @click="gcStep('<?php echo esc_attr( $kind ); ?>', 1)" :disabled="<?php echo esc_attr( $state ); ?>.loading || <?php echo esc_attr( $state ); ?>.page >= gcPager('<?php echo esc_attr( $kind ); ?>').pages"><?php esc_html_e( 'Next', 'leat-crm' ); ?></button>
			</div>
		</div>
		<div x-show="<?php echo esc_attr( $state ); ?>.error" class="ls__alert ls__alert--error" x-text="<?php echo esc_attr( $state ); ?>.error"></div>
		<?php
	}

	/**
	 * The Gift card overview tab.
	 *
	 * @return void
	 */
	public static function render_tab(): void {
		$today = wp_date( 'Y-m-d' );
		?>
		<!-- ── Gift cards tab layout ─────────────────────────────────── -->
		<div class="ls__an" x-show="isView('gift-cards/overview')">

			<div class="ls__an-toolbar">
				<div class="ls__an-seg" role="group" aria-label="<?php esc_attr_e( 'Period', 'leat-crm' ); ?>">
					<button type="button" class="ls__an-seg-btn" :class="{ 'ls__an-seg-btn--active': gcPreset === 7 }" @click="gcSetPreset(7)"><?php esc_html_e( 'Last 7 days', 'leat-crm' ); ?></button>
					<button type="button" class="ls__an-seg-btn" :class="{ 'ls__an-seg-btn--active': gcPreset === 30 }" @click="gcSetPreset(30)"><?php esc_html_e( 'Last 30 days', 'leat-crm' ); ?></button>
					<button type="button" class="ls__an-seg-btn" :class="{ 'ls__an-seg-btn--active': gcPreset === 90 }" @click="gcSetPreset(90)"><?php esc_html_e( 'Last 90 days', 'leat-crm' ); ?></button>
					<button type="button" class="ls__an-seg-btn" :class="{ 'ls__an-seg-btn--active': gcPreset === null }" @click="gcSetPreset(null)"><?php esc_html_e( 'Custom', 'leat-crm' ); ?></button>
				</div>
				<form class="ls__an-custom" x-show="gcPreset === null" @submit.prevent="gcApplyPeriod()">
					<label class="screen-reader-text" for="ls-gc-start"><?php esc_html_e( 'Start date', 'leat-crm' ); ?></label>
					<input id="ls-gc-start" type="date" class="ls__input ls__an-date" x-model="gcStart" max="<?php echo esc_attr( $today ); ?>" />
					<span aria-hidden="true">&ndash;</span>
					<label class="screen-reader-text" for="ls-gc-end"><?php esc_html_e( 'End date', 'leat-crm' ); ?></label>
					<input id="ls-gc-end" type="date" class="ls__input ls__an-date" x-model="gcEnd" max="<?php echo esc_attr( $today ); ?>" />
					<button type="submit" class="ls__btn ls__btn--primary ls__btn--sm"><?php esc_html_e( 'Apply', 'leat-crm' ); ?></button>
				</form>
				<div class="ls__an-toolbar-end">
					<button type="button" class="ls__btn ls__btn--outline ls__btn--sm" @click="gcRefresh()" :disabled="gcRefreshing || gcLoading">
						<i data-lucide="refresh-cw" :class="{ 'ls__spinner': gcRefreshing }"></i> <?php esc_html_e( 'Refresh', 'leat-crm' ); ?>
					</button>
				</div>
			</div>

			<div x-show="gcError" class="ls__alert ls__alert--error" x-text="gcError"></div>
			<div x-show="gcLoading && !gcSummary" class="ls__rule-loading">
				<i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Calculating', 'leat-crm' ); ?>&hellip;
			</div>

			<template x-if="gcKpis()">
				<div class="ls__an-body" :class="{ 'ls__an-body--busy': gcLoading || gcRefreshing }">
					<p class="ls__an-period"><?php esc_html_e( 'Gift cards issued in this period', 'leat-crm' ); ?></p>
					<div class="ls__an-tiles ls__an-tiles--4">
						<?php
						self::tile( __( 'Cards issued', 'leat-crm' ), 'gcKpis().cardsIssued' );
						self::tile( __( 'Value issued', 'leat-crm' ), 'gcKpis().valueIssued' );
						self::tile( __( 'Sent to recipients', 'leat-crm' ), 'gcKpis().cardsSent', 'gcKpis().cardsNotSent + \' ' . esc_js( __( 'not sent yet', 'leat-crm' ) ) . '\'' );
						self::tile( __( 'Withdrawn', 'leat-crm' ), 'gcKpis().cardsWithdrawn', 'gcKpis().valueWithdrawn' );
						?>
					</div>
					<p class="ls__an-footnote" x-show="gcKpis().estimated">
						<?php esc_html_e( 'Some older cards did not record their face value, so the value issued uses what the order paid for them.', 'leat-crm' ); ?>
					</p>

					<p class="ls__an-period"><?php esc_html_e( 'Prepaid top-ups in this period', 'leat-crm' ); ?></p>
					<div class="ls__an-tiles ls__an-tiles--4">
						<?php
						self::tile( __( 'Top-ups credited', 'leat-crm' ), 'gcKpis().topUps' );
						self::tile( __( 'Value credited', 'leat-crm' ), 'gcKpis().topUpValue' );
						self::tile( __( 'Reversed', 'leat-crm' ), 'gcKpis().topUpsReversed', 'gcKpis().topUpValueReversed' );
						self::tile( __( 'Need attention', 'leat-crm' ), 'gcKpis().topUpsNeedAttentionText', 'gcKpis().topUpsRunning + \' ' . esc_js( __( 'still processing', 'leat-crm' ) ) . '\'' );
						?>
					</div>
					<p class="ls__an-footnote">
						<?php esc_html_e( 'Calculated from this store’s orders. Redeemed and outstanding value live with Leat, so they are not summed here: use Check balance on a card to ask Leat for its balance.', 'leat-crm' ); ?>
					</p>
				</div>
			</template>

			<div class="ls__an-seg" role="group" aria-label="<?php esc_attr_e( 'Section', 'leat-crm' ); ?>">
				<button type="button" class="ls__an-seg-btn" :class="{ 'ls__an-seg-btn--active': gcView === 'cards' }" @click="gcSetView('cards')"><?php esc_html_e( 'Gift cards', 'leat-crm' ); ?></button>
				<button type="button" class="ls__an-seg-btn" :class="{ 'ls__an-seg-btn--active': gcView === 'prepaid' }" @click="gcSetView('prepaid')"><?php esc_html_e( 'Prepaid top-ups', 'leat-crm' ); ?></button>
				<button type="button" class="ls__an-seg-btn" :class="{ 'ls__an-seg-btn--active': gcView === 'products' }" @click="gcSetView('products')"><?php esc_html_e( 'Products', 'leat-crm' ); ?></button>
			</div>

			<?php
			self::render_cards();
			self::render_prepaid();
			self::render_products();
			?>
		</div>
		<?php
	}

	/**
	 * The list of issued gift cards.
	 *
	 * @return void
	 */
	private static function render_cards(): void {
		?>
		<div class="ls__card" x-show="gcView === 'cards'">
			<div class="ls__card-body">
				<?php self::list_toolbar( 'cards', 'gcCards', __( 'Search order, email or card ID', 'leat-crm' ) ); ?>
				<div x-show="gcCards.loading && !gcCards.loaded" class="ls__rule-loading"><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Loading', 'leat-crm' ); ?>&hellip;</div>
				<p class="ls__an-footnote" x-show="gcCards.loaded && gcCards.total === 0"><?php esc_html_e( 'No gift cards were issued in this period.', 'leat-crm' ); ?></p>
				<table class="ls__table" x-show="gcCards.items.length > 0" :class="{ 'ls__an-body--busy': gcCards.loading }">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Card', 'leat-crm' ); ?></th>
							<th><?php esc_html_e( 'Order', 'leat-crm' ); ?></th>
							<th><?php esc_html_e( 'Recipient', 'leat-crm' ); ?></th>
							<th><?php esc_html_e( 'Value', 'leat-crm' ); ?></th>
							<th><?php esc_html_e( 'Issued', 'leat-crm' ); ?></th>
							<th><?php esc_html_e( 'Send date', 'leat-crm' ); ?></th>
							<th><?php esc_html_e( 'Status', 'leat-crm' ); ?></th>
							<th><?php esc_html_e( 'Balance', 'leat-crm' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<template x-for="card in gcCards.items" :key="card.uuid">
							<tr>
								<td><code style="white-space:nowrap" x-text="card.code || '—'"></code></td>
								<td><a :href="card.order_url" x-text="'#' + card.order_id"></a></td>
								<td>
									<span x-text="card.recipient_email || '—'"></span>
									<span class="ls__an-muted" x-show="card.to_buyer && card.recipient_email"><?php esc_html_e( '(buyer)', 'leat-crm' ); ?></span>
								</td>
								<td>
									<span x-text="gcMoney(card.value_cents)"></span>
									<span class="ls__an-muted" x-show="card.value_estimated" title="<?php esc_attr_e( 'Estimated from the order total', 'leat-crm' ); ?>">~</span>
								</td>
								<td x-text="gcDate(card.issued_at)"></td>
								<td x-text="gcSend(card.send_date)"></td>
								<td>
									<?php
									self::chip(
										'card.status',
										array(
											'sent'      => __( 'Sent', 'leat-crm' ),
											'scheduled' => __( 'Scheduled', 'leat-crm' ),
											'issued'    => __( 'Not sent yet', 'leat-crm' ),
											'withdrawn' => __( 'Withdrawn', 'leat-crm' ),
										),
										array(
											'sent'      => 'success',
											'scheduled' => 'info',
											'issued'    => 'neutral',
											'withdrawn' => 'warning',
										)
									);
									?>
								</td>
								<td>
									<span x-show="gcBalance(card.uuid) && gcBalance(card.uuid).cents !== null" x-text="gcMoney((gcBalance(card.uuid) || {}).cents)"></span>
									<span class="ls__an-muted" x-show="gcBalance(card.uuid) && gcBalance(card.uuid).error" x-text="(gcBalance(card.uuid) || {}).error"></span>
									<button type="button" class="ls__link-btn" x-show="!gcBalance(card.uuid) || gcBalance(card.uuid).cents === null" @click="gcCheckBalance(card.uuid)" :disabled="gcBalance(card.uuid) && gcBalance(card.uuid).loading">
										<?php esc_html_e( 'Check balance', 'leat-crm' ); ?>
									</button>
								</td>
							</tr>
						</template>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}

	/**
	 * The list of prepaid top-ups.
	 *
	 * @return void
	 */
	private static function render_prepaid(): void {
		?>
		<div class="ls__card" x-show="gcView === 'prepaid'">
			<div class="ls__card-body">
				<?php self::list_toolbar( 'prepaid', 'gcPrepaid', __( 'Search order, email or transaction ID', 'leat-crm' ) ); ?>
				<div x-show="gcPrepaid.loading && !gcPrepaid.loaded" class="ls__rule-loading"><i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Loading', 'leat-crm' ); ?>&hellip;</div>
				<p class="ls__an-footnote" x-show="gcPrepaid.loaded && gcPrepaid.total === 0"><?php esc_html_e( 'No prepaid top-ups were sold in this period.', 'leat-crm' ); ?></p>
				<table class="ls__table" x-show="gcPrepaid.items.length > 0" :class="{ 'ls__an-body--busy': gcPrepaid.loading }">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Order', 'leat-crm' ); ?></th>
							<th><?php esc_html_e( 'Customer', 'leat-crm' ); ?></th>
							<th><?php esc_html_e( 'Value', 'leat-crm' ); ?></th>
							<th><?php esc_html_e( 'Ordered', 'leat-crm' ); ?></th>
							<th><?php esc_html_e( 'Status', 'leat-crm' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<template x-for="(topUp, i) in gcPrepaid.items" :key="topUp.transaction_uuid || (topUp.order_id + '-' + i)">
							<tr>
								<td><a :href="topUp.order_url" x-text="'#' + topUp.order_id"></a></td>
								<td x-text="topUp.customer_email || '—'"></td>
								<td x-text="gcMoney(topUp.value_cents)"></td>
								<td x-text="gcDate(topUp.created_at)"></td>
								<td>
									<?php
									self::chip(
										'topUp.status',
										array(
											'credited'    => __( 'Credited', 'leat-crm' ),
											'reversed'    => __( 'Reversed', 'leat-crm' ),
											'unconfirmed' => __( 'Not confirmed by Leat', 'leat-crm' ),
											'processing'  => __( 'Processing', 'leat-crm' ),
										),
										array(
											'credited'    => 'success',
											'reversed'    => 'warning',
											'unconfirmed' => 'warning',
											'processing'  => 'info',
										)
									);
									?>
								</td>
							</tr>
						</template>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}

	/**
	 * The gift card and prepaid products.
	 *
	 * @return void
	 */
	private static function render_products(): void {
		?>
		<div class="ls__card" x-show="gcView === 'products'">
			<div class="ls__card-body">
				<p class="ls__an-footnote" x-show="gcSummary && gcProducts('gift').length === 0 && gcProducts('prepaid').length === 0"><?php esc_html_e( 'No gift card or prepaid products yet.', 'leat-crm' ); ?></p>
				<?php
				foreach (
					array(
						'gift'    => array( __( 'Gift card products', 'leat-crm' ), __( 'Cards issued', 'leat-crm' ) ),
						'prepaid' => array( __( 'Prepaid products', 'leat-crm' ), __( 'Top-ups credited', 'leat-crm' ) ),
					) as $group => $labels
				) :
					?>
					<template x-if="gcProducts('<?php echo esc_attr( $group ); ?>').length > 0">
						<div>
							<h3 class="ls__an-drill-title" style="margin:16px 0 8px"><?php echo esc_html( $labels[0] ); ?></h3>
							<table class="ls__table">
								<thead>
									<tr>
										<th><?php esc_html_e( 'Product', 'leat-crm' ); ?></th>
										<th><?php esc_html_e( 'Amounts', 'leat-crm' ); ?></th>
										<th><?php echo esc_html( $labels[1] ); ?></th>
										<th><?php esc_html_e( 'Status', 'leat-crm' ); ?></th>
									</tr>
								</thead>
								<tbody>
									<template x-for="product in gcProducts('<?php echo esc_attr( $group ); ?>')" :key="product.id">
										<tr>
											<td>
												<a :href="product.edit_url" x-text="product.name"></a>
												<span class="ls__an-muted" x-show="product.type === 'legacy_giftcard'"><?php esc_html_e( '(legacy)', 'leat-crm' ); ?></span>
											</td>
											<td>
												<span x-text="gcAmounts(product)"></span>
												<span class="ls__an-muted" x-show="product.amounts.mode === 'custom'"><?php esc_html_e( '(customer enters an amount)', 'leat-crm' ); ?></span>
											</td>
											<td x-text="gcNum(product.units)"></td>
											<td x-text="product.status"></td>
										</tr>
									</template>
								</tbody>
							</table>
						</div>
					</template>
				<?php endforeach; ?>
				<p class="ls__an-footnote"><?php esc_html_e( 'Cards issued is counted over all time, not only the period above.', 'leat-crm' ); ?></p>
			</div>
		</div>
		<?php
	}
}
