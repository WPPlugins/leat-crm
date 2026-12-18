<?php
/**
 * Markup of the Analytics tab and the admin home figures.
 *
 * @package Leat\Admin
 */

namespace Leat\Admin;

/**
 * Renders the loyalty analytics inside the Leat settings page.
 *
 * The markup is driven by the leatSettings Alpine component; its analytics state and helpers come
 * from assets/js/admin/analytics.js. The figures are defined in docs/analytics-metrics.md.
 */
class AnalyticsView {

	/**
	 * Translated text with one placeholder filled by trusted markup.
	 *
	 * @param string $text      Translated text with placeholders (%s, or %1$s and %2$s).
	 * @param string ...$markup Markup for each placeholder; built here, never from input.
	 * @return void
	 */
	private static function fill( string $text, string ...$markup ): void {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the text is escaped; the markup is a fixed Alpine binding.
		vprintf( esc_html( $text ), $markup );
	}

	/**
	 * Redemption status chip for a JS expression that yields the status.
	 *
	 * @param string $status_expr Alpine expression for 'low', 'healthy', 'high' or null.
	 * @return void
	 */
	private static function chip( string $status_expr ): void {
		$expr = esc_attr( $status_expr );
		?>
		<span class="ls__an-chip" x-show="<?php echo $expr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>" :class="'ls__an-chip--' + ((anChip(<?php echo $expr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?>) || {}).tone || '')">
			<span x-show="<?php echo $expr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?> === 'low'"><?php esc_html_e( 'Too low', 'leat-crm' ); ?></span>
			<span x-show="<?php echo $expr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?> === 'healthy'"><?php esc_html_e( 'Healthy', 'leat-crm' ); ?></span>
			<span x-show="<?php echo $expr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above. ?> === 'high'"><?php esc_html_e( 'High', 'leat-crm' ); ?></span>
		</span>
		<?php
	}

	/**
	 * Nudge shown when the redemption rate is too low.
	 *
	 * @param string $show_expr Alpine expression: when to show it.
	 * @param string $rate_expr Alpine expression: the formatted rate.
	 * @return void
	 */
	private static function nudge( string $show_expr, string $rate_expr ): void {
		?>
		<div class="ls__an-nudge" x-show="<?php echo esc_attr( $show_expr ); ?>">
			<span class="ls__an-nudge-icon"><i data-lucide="lightbulb"></i></span>
			<p class="ls__an-nudge-text">
				<?php
				self::fill(
					/* translators: %s: the redemption rate, e.g. "4%". */
					__( 'Your redemption rate is %s; healthy programs sit between 15–35%%. A lower-cost reward that members can reach faster usually helps.', 'leat-crm' ),
					'<strong x-text="' . esc_attr( $rate_expr ) . '"></strong>'
				);
				?>
			</p>
			<button type="button" class="ls__btn ls__btn--secondary ls__btn--sm" @click="setTab('rewards')"><?php esc_html_e( 'Review points economy', 'leat-crm' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Back link from a drill-down to the overview.
	 *
	 * @return void
	 */
	private static function back_link(): void {
		?>
		<button type="button" class="ls__link-btn ls__an-back" @click="openAnalyticsView(null)">&larr; <?php esc_html_e( 'All analytics', 'leat-crm' ); ?></button>
		<?php
	}

	/**
	 * Legend entry.
	 *
	 * @param string $color Swatch color (one of analytics.js COLORS).
	 * @param string $label Translated label.
	 * @return void
	 */
	private static function legend( string $color, string $label ): void {
		?>
		<span class="ls__an-legend-item"><span class="ls__an-swatch" style="background:<?php echo esc_attr( $color ); ?>"></span><?php echo esc_html( $label ); ?></span>
		<?php
	}

	/**
	 * The 30-day figures on the admin home (General and Get Started tabs), once connected.
	 *
	 * @return void
	 */
	public static function render_home(): void {
		?>
		<!-- ── Loyalty performance, last 30 days ───────────────────── -->
		<div class="ls__an-home" x-show="isView('home') && analyticsShowHome()">
			<div class="ls__card">
				<div class="ls__card-hdr">
					<div class="ls__card-hdr-text">
						<h2 class="ls__card-title"><?php esc_html_e( 'Loyalty performance', 'leat-crm' ); ?></h2>
						<p class="ls__card-desc"><?php esc_html_e( 'Last 30 days', 'leat-crm' ); ?></p>
					</div>
					<button type="button" class="ls__link-btn" @click="goToAnalytics(null)"><?php esc_html_e( 'View analytics', 'leat-crm' ); ?> &rarr;</button>
				</div>
				<div class="ls__card-body">
					<div x-show="analyticsHomeLoading && !analyticsHome" class="ls__rule-loading">
						<i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Loading', 'leat-crm' ); ?>&hellip;
					</div>
					<div x-show="analyticsHomeError && !analyticsHome" class="ls__alert ls__alert--error" style="margin:0" x-text="analyticsHomeError"></div>
					<template x-if="anHome()">
						<div>
							<div class="ls__an-tiles">
								<button type="button" class="ls__an-tile" @click="goToAnalytics('revenue')">
									<span class="ls__an-tile-label"><?php esc_html_e( 'Loyalty-driven revenue', 'leat-crm' ); ?></span>
									<span class="ls__an-tile-value" x-text="anHome().revenue"></span>
									<span class="ls__an-tile-sub">
										<?php
										/* translators: %s: share of total revenue, e.g. "42%". */
										self::fill( __( '%s of total revenue', 'leat-crm' ), '<span x-text="anHome().revenueShare"></span>' );
										?>
									</span>
								</button>
								<button type="button" class="ls__an-tile" @click="goToAnalytics('members')">
									<span class="ls__an-tile-label"><?php esc_html_e( 'Engaged customers (90d)', 'leat-crm' ); ?></span>
									<span class="ls__an-tile-value" x-text="anHome().engaged"></span>
									<span class="ls__an-tile-sub">
										<?php
										/* translators: %s: number of members. */
										self::fill( __( 'of %s members', 'leat-crm' ), '<span x-text="anHome().members"></span>' );
										?>
									</span>
								</button>
								<button type="button" class="ls__an-tile" @click="goToAnalytics('points')">
									<span class="ls__an-tile-label"><?php esc_html_e( 'Redemption rate', 'leat-crm' ); ?></span>
									<span class="ls__an-tile-value"><span x-text="anHome().redemptionRate"></span> <?php self::chip( 'analyticsHome.points.redemption_status' ); ?></span>
									<span class="ls__an-tile-sub"><?php esc_html_e( 'Points redeemed ÷ points earned', 'leat-crm' ); ?></span>
								</button>
							</div>
							<?php self::nudge( 'anHome().nudge', 'anHome().redemptionRate' ); ?>
						</div>
					</template>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * The Analytics tab: period picker, overview cards and the four drill-downs.
	 *
	 * @return void
	 */
	public static function render_tab(): void {
		$today = wp_date( 'Y-m-d' );
		?>
		<!-- ── Analytics tab layout ──────────────────────────────────── -->
		<div class="ls__an" x-show="isView('analytics')">

			<div class="ls__an-toolbar">
				<div class="ls__an-seg" role="group" aria-label="<?php esc_attr_e( 'Period', 'leat-crm' ); ?>">
					<button type="button" class="ls__an-seg-btn" :class="{ 'ls__an-seg-btn--active': analyticsPreset === 7 }" @click="setAnalyticsPreset(7)"><?php esc_html_e( 'Last 7 days', 'leat-crm' ); ?></button>
					<button type="button" class="ls__an-seg-btn" :class="{ 'ls__an-seg-btn--active': analyticsPreset === 30 }" @click="setAnalyticsPreset(30)"><?php esc_html_e( 'Last 30 days', 'leat-crm' ); ?></button>
					<button type="button" class="ls__an-seg-btn" :class="{ 'ls__an-seg-btn--active': analyticsPreset === 90 }" @click="setAnalyticsPreset(90)"><?php esc_html_e( 'Last 90 days', 'leat-crm' ); ?></button>
					<button type="button" class="ls__an-seg-btn" :class="{ 'ls__an-seg-btn--active': analyticsPreset === null }" @click="setAnalyticsPreset(null)"><?php esc_html_e( 'Custom', 'leat-crm' ); ?></button>
				</div>
				<form class="ls__an-custom" x-show="analyticsPreset === null" @submit.prevent="applyAnalyticsPeriod()">
					<label class="screen-reader-text" for="ls-an-start"><?php esc_html_e( 'Start date', 'leat-crm' ); ?></label>
					<input id="ls-an-start" type="date" class="ls__input ls__an-date" x-model="analyticsStart" max="<?php echo esc_attr( $today ); ?>" />
					<span aria-hidden="true">&ndash;</span>
					<label class="screen-reader-text" for="ls-an-end"><?php esc_html_e( 'End date', 'leat-crm' ); ?></label>
					<input id="ls-an-end" type="date" class="ls__input ls__an-date" x-model="analyticsEnd" max="<?php echo esc_attr( $today ); ?>" />
					<button type="submit" class="ls__btn ls__btn--primary ls__btn--sm"><?php esc_html_e( 'Apply', 'leat-crm' ); ?></button>
				</form>
				<div class="ls__an-toolbar-end">
					<span class="ls__an-updated" x-show="analyticsReport && anUpdatedAt()">
						<?php
						/* translators: %s: date and time the figures were calculated. */
						self::fill( __( 'Updated %s', 'leat-crm' ), '<span x-text="anUpdatedAt()"></span>' );
						?>
					</span>
					<button type="button" class="ls__btn ls__btn--outline ls__btn--sm" @click="refreshAnalytics()" :disabled="analyticsRefreshing || analyticsLoading">
						<i data-lucide="refresh-cw" :class="{ 'ls__spinner': analyticsRefreshing }"></i> <?php esc_html_e( 'Refresh', 'leat-crm' ); ?>
					</button>
				</div>
			</div>

			<div x-show="analyticsError" class="ls__alert ls__alert--error" x-text="analyticsError"></div>
			<div x-show="analyticsLoading && !analyticsReport" class="ls__rule-loading">
				<i data-lucide="loader-2" class="ls__spinner"></i> <?php esc_html_e( 'Calculating', 'leat-crm' ); ?>&hellip;
			</div>

			<template x-if="analyticsReport">
				<div class="ls__an-body" :class="{ 'ls__an-body--busy': analyticsLoading || analyticsRefreshing }">

					<p class="ls__an-period" x-text="anPeriodLabel()"></p>

					<?php
					self::render_overview();
					self::render_members();
					self::render_points();
					self::render_retention();
					self::render_revenue();
					?>

					<p class="ls__an-footnote">
						<?php esc_html_e( 'Calculated from this store’s orders and loyalty records. Points earned or spent outside this store are not included; balances in the Leat dashboard stay the source of truth.', 'leat-crm' ); ?>
					</p>
				</div>
			</template>
		</div>
		<?php
	}

	/**
	 * Overview: the four cards.
	 *
	 * @return void
	 */
	private static function render_overview(): void {
		?>
		<div x-show="!analyticsView">
			<div class="ls__an-cards">
				<button type="button" class="ls__card ls__an-card" @click="openAnalyticsView('members')">
					<span class="ls__an-eyebrow"><?php esc_html_e( 'Activate', 'leat-crm' ); ?> &middot; <?php esc_html_e( 'Members', 'leat-crm' ); ?></span>
					<span class="ls__an-question"><?php esc_html_e( 'Are your members active in the program?', 'leat-crm' ); ?></span>
					<span class="ls__an-card-value" x-text="anNum(analyticsReport.members.engaged_90d)"></span>
					<span class="ls__an-card-label"><?php esc_html_e( 'Engaged customers (90d)', 'leat-crm' ); ?></span>
					<span class="ls__an-card-sub">
						<?php
						/* translators: 1: share of members, e.g. "40%", 2: number of members. */
						self::fill( __( '%1$s of %2$s members', 'leat-crm' ), '<span x-text="anPct(analyticsReport.members.engaged_share)"></span>', '<span x-text="anNum(analyticsReport.members.total)"></span>' );
						?>
					</span>
					<span class="ls__an-card-link"><?php esc_html_e( 'View members', 'leat-crm' ); ?> &rarr;</span>
				</button>

				<button type="button" class="ls__card ls__an-card" @click="openAnalyticsView('points')">
					<span class="ls__an-eyebrow"><?php esc_html_e( 'Redeem', 'leat-crm' ); ?> &middot; <?php esc_html_e( 'Points & rewards', 'leat-crm' ); ?></span>
					<span class="ls__an-question"><?php esc_html_e( 'Are points turning into rewards?', 'leat-crm' ); ?></span>
					<span class="ls__an-card-value"><span x-text="anPct(analyticsReport.points.redemption_rate)"></span> <?php self::chip( 'analyticsReport.points.redemption_status' ); ?></span>
					<span class="ls__an-card-label"><?php esc_html_e( 'Redemption rate', 'leat-crm' ); ?></span>
					<span class="ls__an-card-sub">
						<?php
						/* translators: 1: points redeemed, 2: points earned. */
						self::fill( __( '%1$s of %2$s points redeemed', 'leat-crm' ), '<span x-text="anNum(analyticsReport.points.redeemed)"></span>', '<span x-text="anNum(analyticsReport.points.earned)"></span>' );
						?>
					</span>
					<span class="ls__an-card-link"><?php esc_html_e( 'View points & rewards', 'leat-crm' ); ?> &rarr;</span>
				</button>

				<button type="button" class="ls__card ls__an-card" @click="openAnalyticsView('retention')">
					<span class="ls__an-eyebrow"><?php esc_html_e( 'Return', 'leat-crm' ); ?> &middot; <?php esc_html_e( 'Retention', 'leat-crm' ); ?></span>
					<span class="ls__an-question"><?php esc_html_e( 'Are members coming back more often?', 'leat-crm' ); ?></span>
					<span class="ls__an-card-value" x-text="anPct(analyticsReport.retention.members.repeat_rate)"></span>
					<span class="ls__an-card-label"><?php esc_html_e( 'Repeat-purchase rate of members', 'leat-crm' ); ?></span>
					<span class="ls__an-card-sub">
						<?php
						/* translators: %s: repeat-purchase rate of non-members, e.g. "12%". */
						self::fill( __( 'Non-members: %s', 'leat-crm' ), '<span x-text="anPct(analyticsReport.retention.non_members.repeat_rate)"></span>' );
						?>
					</span>
					<span class="ls__an-card-link"><?php esc_html_e( 'View retention', 'leat-crm' ); ?> &rarr;</span>
				</button>

				<button type="button" class="ls__card ls__an-card" @click="openAnalyticsView('revenue')">
					<span class="ls__an-eyebrow"><?php esc_html_e( 'Revenue', 'leat-crm' ); ?></span>
					<span class="ls__an-question"><?php esc_html_e( 'What is your loyalty program worth?', 'leat-crm' ); ?></span>
					<span class="ls__an-card-value" x-text="anMoney(analyticsReport.revenue.member_revenue)"></span>
					<span class="ls__an-card-label"><?php esc_html_e( 'Loyalty-driven revenue', 'leat-crm' ); ?></span>
					<span class="ls__an-card-sub">
						<?php
						/* translators: %s: share of total revenue, e.g. "42%". */
						self::fill( __( '%s of total revenue', 'leat-crm' ), '<span x-text="anPct(analyticsReport.revenue.share)"></span>' );
						?>
					</span>
					<span class="ls__an-card-link"><?php esc_html_e( 'View revenue', 'leat-crm' ); ?> &rarr;</span>
				</button>
			</div>

			<?php self::nudge( "analyticsReport.points.redemption_status === 'low'", 'anPct(analyticsReport.points.redemption_rate)' ); ?>
		</div>
		<?php
	}

	/**
	 * A figure tile with an optional change against the previous period.
	 *
	 * @param string      $label       Translated label.
	 * @param string      $value_expr  Alpine expression for the formatted value.
	 * @param string|null $change_expr Alpine expression for the change ratio, or null.
	 * @param string|null $spark_key   Day field to draw a sparkline of, or null.
	 * @return void
	 */
	private static function tile( string $label, string $value_expr, ?string $change_expr = null, ?string $spark_key = null ): void {
		?>
		<div class="ls__an-tile ls__an-tile--static">
			<span class="ls__an-tile-label"><?php echo esc_html( $label ); ?></span>
			<span class="ls__an-tile-value" x-text="<?php echo esc_attr( $value_expr ); ?>"></span>
			<?php if ( null !== $change_expr ) : ?>
				<span class="ls__an-change" :class="anChangeClass(<?php echo esc_attr( $change_expr ); ?>)" x-show="anChange(<?php echo esc_attr( $change_expr ); ?>)">
					<span x-text="anChange(<?php echo esc_attr( $change_expr ); ?>)"></span> <?php esc_html_e( 'vs previous period', 'leat-crm' ); ?>
				</span>
			<?php endif; ?>
			<?php if ( null !== $spark_key ) : ?>
				<span class="ls__an-tile-spark" x-html="anSpark('<?php echo esc_attr( $spark_key ); ?>')"></span>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Members drill-down.
	 *
	 * @return void
	 */
	private static function render_members(): void {
		$steps = array(
			'members'   => __( 'Members', 'leat-crm' ),
			'ordered'   => __( 'Placed an order', 'leat-crm' ),
			'ordered_2' => __( '2+ orders', 'leat-crm' ),
			'ordered_3' => __( '3+ orders', 'leat-crm' ),
		);
		?>
		<div x-show="analyticsView === 'members'" class="ls__an-drill">
			<?php self::back_link(); ?>
			<h2 class="ls__an-drill-title"><?php esc_html_e( 'Members', 'leat-crm' ); ?></h2>
			<p class="ls__an-drill-desc"><?php esc_html_e( 'Are your members active in the program? Engaged members earned or redeemed points, claimed an earn rule or placed an order.', 'leat-crm' ); ?></p>

			<div class="ls__an-tiles ls__an-tiles--4">
				<?php
				self::tile( __( 'Engaged customers (90d)', 'leat-crm' ), 'anNum(analyticsReport.members.engaged_90d)', null, 'engaged_90d' );
				self::tile( __( 'Total members', 'leat-crm' ), 'anNum(analyticsReport.members.total)', 'analyticsReport.members.total_change' );
				self::tile( __( 'New members', 'leat-crm' ), 'anNum(analyticsReport.members.new)' );
				self::tile( __( 'Engaged (30d)', 'leat-crm' ), 'anNum(analyticsReport.members.engaged_30d)', null, 'engaged_30d' );
				?>
			</div>

			<div class="ls__an-grid">
				<div class="ls__card">
					<div class="ls__card-hdr">
						<div class="ls__card-hdr-text">
							<h3 class="ls__card-title"><?php esc_html_e( 'Activation funnel', 'leat-crm' ); ?></h3>
							<p class="ls__card-desc"><?php esc_html_e( 'Members by paid orders placed up to the end of the period.', 'leat-crm' ); ?></p>
						</div>
					</div>
					<div class="ls__card-body">
						<template x-for="row in anFunnel()" :key="row.step">
							<div class="ls__an-funnel-row">
								<div class="ls__an-funnel-head">
									<span class="ls__an-funnel-label" x-text="<?php echo esc_attr( (string) wp_json_encode( $steps ) ); ?>[row.step]"></span>
									<span class="ls__an-funnel-count"><span x-text="anNum(row.count)"></span> <span class="ls__an-muted" x-text="row.share"></span></span>
								</div>
								<div class="ls__an-bar"><span class="ls__an-bar-fill" :style="'width:' + row.width + '%'"></span></div>
							</div>
						</template>
					</div>
				</div>

				<div class="ls__card">
					<div class="ls__card-hdr">
						<div class="ls__card-hdr-text">
							<h3 class="ls__card-title"><?php esc_html_e( 'Member trends', 'leat-crm' ); ?></h3>
							<p class="ls__card-desc"><?php esc_html_e( 'By day', 'leat-crm' ); ?></p>
						</div>
					</div>
					<div class="ls__card-body">
						<div class="ls__an-legend">
							<?php
							self::legend( '#94A3B8', __( 'Total members', 'leat-crm' ) );
							self::legend( '#3B4CE0', __( 'Engaged (90d)', 'leat-crm' ) );
							self::legend( '#0EA5E9', __( 'Engaged (30d)', 'leat-crm' ) );
							?>
						</div>
						<div class="ls__an-chart-wrap" x-html="anMembersChart()"></div>
					</div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Points & rewards drill-down.
	 *
	 * @return void
	 */
	private static function render_points(): void {
		?>
		<div x-show="analyticsView === 'points'" class="ls__an-drill">
			<?php self::back_link(); ?>
			<h2 class="ls__an-drill-title"><?php esc_html_e( 'Points & rewards', 'leat-crm' ); ?></h2>
			<p class="ls__an-drill-desc"><?php esc_html_e( 'Are points turning into rewards? Healthy programs redeem 15–35% of the points they award.', 'leat-crm' ); ?></p>

			<div class="ls__an-tiles ls__an-tiles--4">
				<div class="ls__an-tile ls__an-tile--static">
					<span class="ls__an-tile-label"><?php esc_html_e( 'Redemption rate', 'leat-crm' ); ?></span>
					<span class="ls__an-tile-value"><span x-text="anPct(analyticsReport.points.redemption_rate)"></span> <?php self::chip( 'analyticsReport.points.redemption_status' ); ?></span>
				</div>
				<?php
				self::tile( __( 'Points earned', 'leat-crm' ), 'anNum(analyticsReport.points.earned)', 'analyticsReport.points.earned_change', 'points_earned' );
				self::tile( __( 'Points redeemed', 'leat-crm' ), 'anNum(analyticsReport.points.redeemed)', 'analyticsReport.points.redeemed_change', 'points_redeemed' );
				self::tile( __( 'Rewards redeemed', 'leat-crm' ), 'anNum(analyticsReport.points.rewards_redeemed)' );
				?>
			</div>

			<?php self::nudge( "analyticsReport.points.redemption_status === 'low'", 'anPct(analyticsReport.points.redemption_rate)' ); ?>

			<div class="ls__card">
				<div class="ls__card-hdr">
					<div class="ls__card-hdr-text">
						<h3 class="ls__card-title"><?php esc_html_e( 'Points earned and redeemed', 'leat-crm' ); ?></h3>
						<p class="ls__card-desc"><?php esc_html_e( 'By day', 'leat-crm' ); ?></p>
					</div>
				</div>
				<div class="ls__card-body">
					<div class="ls__an-legend">
						<?php
						self::legend( '#3B4CE0', __( 'Points earned', 'leat-crm' ) );
						self::legend( '#0EA5E9', __( 'Points redeemed', 'leat-crm' ) );
						?>
					</div>
					<div class="ls__an-chart-wrap" x-html="anPointsChart()"></div>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Retention drill-down.
	 *
	 * @return void
	 */
	private static function render_retention(): void {
		?>
		<div x-show="analyticsView === 'retention'" class="ls__an-drill">
			<?php self::back_link(); ?>
			<h2 class="ls__an-drill-title"><?php esc_html_e( 'Retention', 'leat-crm' ); ?></h2>
			<p class="ls__an-drill-desc"><?php esc_html_e( 'Are members coming back more often? Customers who placed two or more paid orders in the period, out of everyone who ordered.', 'leat-crm' ); ?></p>

			<div class="ls__an-tiles ls__an-tiles--4">
				<?php
				self::tile( __( 'Repeat-purchase rate, members', 'leat-crm' ), 'anPct(analyticsReport.retention.members.repeat_rate)' );
				self::tile( __( 'Repeat-purchase rate, non-members', 'leat-crm' ), 'anPct(analyticsReport.retention.non_members.repeat_rate)' );
				self::tile( __( 'Orders per member', 'leat-crm' ), "analyticsReport.retention.members.orders_per_customer === null ? '—' : analyticsReport.retention.members.orders_per_customer.toFixed(2)" );
				self::tile( __( 'Orders per non-member', 'leat-crm' ), "analyticsReport.retention.non_members.orders_per_customer === null ? '—' : analyticsReport.retention.non_members.orders_per_customer.toFixed(2)" );
				?>
			</div>

			<div class="ls__card">
				<div class="ls__card-hdr">
					<div class="ls__card-hdr-text">
						<h3 class="ls__card-title"><?php esc_html_e( 'Members vs non-members', 'leat-crm' ); ?></h3>
						<p class="ls__card-desc"><?php esc_html_e( 'Guests are told apart by billing email.', 'leat-crm' ); ?></p>
					</div>
				</div>
				<div class="ls__card-body">
					<?php
					$groups = array(
						'members'     => __( 'Members', 'leat-crm' ),
						'non_members' => __( 'Non-members', 'leat-crm' ),
					);
					foreach ( $groups as $group => $label ) :
						$path = 'analyticsReport.retention.' . $group;
						?>
						<div class="ls__an-funnel-row">
							<div class="ls__an-funnel-head">
								<span class="ls__an-funnel-label"><?php echo esc_html( $label ); ?></span>
								<span class="ls__an-funnel-count">
									<span x-text="anPct(<?php echo esc_attr( $path ); ?>.repeat_rate)"></span>
									<span class="ls__an-muted">
										<?php
										/* translators: 1: repeat customers, 2: customers who ordered. */
										self::fill( __( '%1$s of %2$s customers', 'leat-crm' ), '<span x-text="anNum(' . esc_attr( $path ) . '.repeat_customers)"></span>', '<span x-text="anNum(' . esc_attr( $path ) . '.customers)"></span>' );
										?>
									</span>
								</span>
							</div>
							<div class="ls__an-bar"><span class="ls__an-bar-fill<?php echo 'members' === $group ? '' : ' ls__an-bar-fill--muted'; ?>" :style="'width:' + anBar(<?php echo esc_attr( $path ); ?>.repeat_rate) + '%'"></span></div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Revenue drill-down.
	 *
	 * @return void
	 */
	private static function render_revenue(): void {
		?>
		<div x-show="analyticsView === 'revenue'" class="ls__an-drill">
			<?php self::back_link(); ?>
			<h2 class="ls__an-drill-title"><?php esc_html_e( 'Revenue', 'leat-crm' ); ?></h2>
			<p class="ls__an-drill-desc"><?php esc_html_e( 'What is your loyalty program worth? Net revenue of paid (Processing and Completed) orders, after refunds.', 'leat-crm' ); ?></p>

			<div class="ls__an-tiles ls__an-tiles--4">
				<?php
				self::tile( __( 'Loyalty-driven revenue', 'leat-crm' ), 'anMoney(analyticsReport.revenue.member_revenue)', 'analyticsReport.revenue.member_revenue_change', 'member_revenue' );
				self::tile( __( 'Share of total revenue', 'leat-crm' ), 'anPct(analyticsReport.revenue.share)' );
				self::tile( __( 'Total revenue', 'leat-crm' ), 'anMoney(analyticsReport.revenue.total_revenue)', 'analyticsReport.revenue.total_revenue_change', 'revenue' );
				self::tile( __( 'Average order, members', 'leat-crm' ), 'anMoney(analyticsReport.revenue.member_aov)' );
				?>
			</div>

			<div class="ls__card">
				<div class="ls__card-hdr">
					<div class="ls__card-hdr-text">
						<h3 class="ls__card-title"><?php esc_html_e( 'Revenue by day', 'leat-crm' ); ?></h3>
						<p class="ls__card-desc">
							<?php
							/* translators: %s: average order value of non-members. */
							self::fill( __( 'Average order of non-members: %s', 'leat-crm' ), '<span x-text="anMoney(analyticsReport.revenue.non_member_aov)"></span>' );
							?>
						</p>
					</div>
				</div>
				<div class="ls__card-body">
					<div class="ls__an-legend">
						<?php
						self::legend( '#94A3B8', __( 'Total revenue', 'leat-crm' ) );
						self::legend( '#3B4CE0', __( 'Loyalty-driven revenue', 'leat-crm' ) );
						?>
					</div>
					<div class="ls__an-chart-wrap" x-html="anRevenueChart()"></div>
				</div>
			</div>
		</div>
		<?php
	}
}
