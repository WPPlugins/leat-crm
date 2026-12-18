<?php
/**
 * Touchpoints overview: where the loyalty program shows up in the storefront, and whether each place is live.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

/**
 * Decides the status of every storefront touchpoint from setting values and a scan of where Leat blocks sit.
 *
 * Pure: nothing here calls WordPress, so the rules can be tested on their own. {@see \Leat\Infrastructure\Services\TouchpointScanner}
 * gathers the inputs. Each touchpoint carries a structured action (never a URL); the scanner turns it into a link.
 *
 * Settings input (all bool unless noted):
 * - plugin_enabled, connected, has_api_key
 * - order_points_on, order_referral_on, pulse_on, opt_in_on
 * - out_of_stock_target_set, out_of_stock_available
 *
 * Scan input:
 * - pages: ['dashboard' => page|null, 'checkout' => page|null], where page is
 *   [id, title, published, blocks (list of Leat block names), classic, indirect].
 * - locations: Leat block name => list of [kind, id, slug, title]. Kinds: post, template, template_part, widget,
 *   content_block, shortcode and pattern.
 * - indirect_templates: whether a template, template part or content references a synced pattern, so a
 *   block could sit inside one we did not read.
 */
class TouchpointOverview {

	public const LIVE       = 'live';
	public const OFF        = 'off';
	public const NOT_PLACED = 'not_placed';
	public const UNKNOWN    = 'unknown';

	/**
	 * Blocks that make up a loyalty dashboard page.
	 */
	public const DASHBOARD_BLOCKS = array(
		'leat/loyalty-heading',
		'leat/loyalty-paragraph',
		'leat/join-program-button',
		'leat/earn-rules-list',
		'leat/spend-rules-list',
		'leat/coupons-list',
		'leat/tiers-list',
		'leat/referral-rewards',
		'leat/add-to-wallet-button',
	);

	/**
	 * Matches the opening comment of a Leat block, the way has_block() finds a block in raw content.
	 */
	private const BLOCK_PATTERN = '#<!--\s+wp:(leat/[a-z0-9-]+)(?=\s)#';

	/**
	 * Leat block names that appear in raw post content, each once, in order of appearance.
	 *
	 * @param string $content Raw post content.
	 * @return list<string>
	 */
	public static function blocks_in( string $content ): array {
		if ( false === strpos( $content, 'wp:leat/' ) ) {
			return array();
		}

		if ( ! preg_match_all( self::BLOCK_PATTERN, $content, $matches ) ) {
			return array();
		}

		return array_values( array_unique( $matches[1] ) );
	}

	/**
	 * Content ids of the Content Blocks that shortcodes in this content render.
	 *
	 * @param string $content Raw post content.
	 * @return list<int>
	 */
	public static function content_block_shortcode_ids( string $content ): array {
		if ( false === strpos( $content, '[leat_content_block' ) ) {
			return array();
		}

		if ( ! preg_match_all( '#\[leat_content_block\s[^\]]*?\bid=["\']?(\d+)#', $content, $matches ) ) {
			return array();
		}

		return array_values( array_unique( array_map( 'intval', $matches[1] ) ) );
	}

	/**
	 * Whether content renders another piece of content we have not read (a synced pattern or a pattern block).
	 *
	 * @param string $content Raw post content.
	 * @return bool
	 */
	public static function has_indirection( string $content ): bool {
		return false !== strpos( $content, '<!-- wp:block ' )
			|| false !== strpos( $content, '<!-- wp:pattern ' );
	}

	/**
	 * Whether content is the classic shortcode checkout, which Leat's checkout blocks cannot join.
	 *
	 * @param string $content Raw post content.
	 * @return bool
	 */
	public static function is_classic_checkout( string $content ): bool {
		return false !== strpos( $content, '[woocommerce_checkout' )
			|| false !== strpos( $content, '<!-- wp:woocommerce/classic-shortcode' );
	}

	/**
	 * Evaluate every touchpoint.
	 *
	 * @param array<string,mixed> $settings Setting-driven facts.
	 * @param array<string,mixed> $scan     Where the blocks are.
	 * @return list<array{id:string,name:string,description:string,status:string,reason:string,action:array<string,mixed>}>
	 */
	public static function evaluate( array $settings, array $scan ): array {
		$settings = array_merge(
			array(
				'plugin_enabled'          => true,
				'connected'               => false,
				'has_api_key'             => false,
				'order_points_on'         => false,
				'order_referral_on'       => false,
				'pulse_on'                => false,
				'opt_in_on'               => false,
				'out_of_stock_target_set' => false,
				'out_of_stock_available'  => false,
			),
			$settings
		);
		$scan     = array_merge(
			array(
				'pages'              => array(),
				'locations'          => array(),
				'indirect_templates' => false,
			),
			$scan
		);

		return array(
			self::account_hub( $scan ),
			self::dashboard_page( $scan ),
			self::checkout_block( $scan, 'checkout_points', 'leat/points-display', __( 'Checkout points', 'leat-crm' ), __( 'Tells customers how many points their order earns, in the Checkout block.', 'leat-crm' ) ),
			self::checkout_block( $scan, 'checkout_rewards', 'leat/spend-rules-checkout', __( 'Checkout rewards', 'leat-crm' ), __( 'Lets customers redeem their rewards in the Checkout block.', 'leat-crm' ) ),
			self::placed_anywhere(
				$scan,
				array(
					'id'          => 'product_points',
					'block'       => 'leat/product-points',
					'name'        => __( 'Product points', 'leat-crm' ),
					'description' => __( 'Shows the points a product earns on its product page.', 'leat-crm' ),
					'docs'        => 'products',
					'not_placed'  => __( 'Add the Product Points block to your single product template, or to a Content Block on a product page hook.', 'leat-crm' ),
				)
			),
			self::placed_anywhere(
				$scan,
				array(
					'id'          => 'giftcard_balance',
					'block'       => 'leat/giftcard-balance',
					'name'        => __( 'Gift card balance checker', 'leat-crm' ),
					'description' => __( 'Lets customers check the balance and expiry date of a gift card.', 'leat-crm' ),
					'docs'        => 'gift-cards',
					'not_placed'  => __( 'Add the Gift Card Balance block to a page.', 'leat-crm' ),
					'off_when'    => ! $settings['has_api_key'],
					'off_reason'  => __( 'The block is placed but shows nothing until your Leat account is connected.', 'leat-crm' ),
					'off_tab'     => 'settings/general',
				)
			),
			self::placed_anywhere(
				$scan,
				array(
					'id'          => 'wallet_pass',
					'block'       => 'leat/add-to-wallet-button',
					'name'        => __( 'Wallet pass button', 'leat-crm' ),
					'description' => __( 'Gives enrolled members a button to add their loyalty card to a mobile wallet.', 'leat-crm' ),
					'docs'        => 'dashboard',
					'not_placed'  => __( 'Add the Add to Wallet Button block, for example to your loyalty dashboard page.', 'leat-crm' ),
				)
			),
			self::order_points( $settings ),
			self::order_referral( $settings ),
			self::out_of_stock( $settings ),
			self::pulse( $settings ),
			self::opt_in( $settings ),
		);
	}

	/**
	 * How many touchpoints are live, how many there are, and how many could not be told.
	 *
	 * @param array<int,array<string,mixed>> $touchpoints Result of {@see self::evaluate()}.
	 * @return array{live:int,total:int,unknown:int}
	 */
	public static function summarize( array $touchpoints ): array {
		$live    = 0;
		$unknown = 0;
		foreach ( $touchpoints as $touchpoint ) {
			if ( self::LIVE === $touchpoint['status'] ) {
				++$live;
			} elseif ( self::UNKNOWN === $touchpoint['status'] ) {
				++$unknown;
			}
		}

		return array(
			'live'    => $live,
			'total'   => count( $touchpoints ),
			'unknown' => $unknown,
		);
	}

	/**
	 * One touchpoint row.
	 *
	 * @param string              $id          Stable id.
	 * @param string              $name        Name.
	 * @param string              $description One line about what it is.
	 * @param string              $status      Status constant.
	 * @param string              $reason      Short explanation, '' when the status speaks for itself.
	 * @param array<string,mixed> $action      Structured action: type settings|edit_post|site_editor|docs.
	 * @return array{id:string,name:string,description:string,status:string,reason:string,action:array<string,mixed>}
	 */
	private static function row( string $id, string $name, string $description, string $status, string $reason, array $action ): array {
		return array(
			'id'          => $id,
			'name'        => $name,
			'description' => $description,
			'status'      => $status,
			'reason'      => $reason,
			'action'      => $action,
		);
	}

	/**
	 * The loyalty tab in My Account: it renders the dashboard page.
	 *
	 * @param array<string,mixed> $scan Scan.
	 * @return array<string,mixed>
	 */
	private static function account_hub( array $scan ): array {
		$page   = $scan['pages']['dashboard'] ?? null;
		$name   = __( 'My Account loyalty hub', 'leat-crm' );
		$desc   = __( 'A loyalty tab in My Account that shows the dashboard page to logged-in customers.', 'leat-crm' );
		$action = array(
			'type' => 'settings',
			'tab'  => 'touchpoints',
		);

		if ( ! is_array( $page ) ) {
			return self::row( 'account_hub', $name, $desc, self::NOT_PLACED, __( 'No dashboard page is selected, so the tab is empty for customers.', 'leat-crm' ), $action );
		}
		if ( empty( $page['published'] ) ) {
			return self::row( 'account_hub', $name, $desc, self::NOT_PLACED, __( 'The selected dashboard page is not published.', 'leat-crm' ), $action );
		}

		return self::row( 'account_hub', $name, $desc, self::LIVE, '', $action );
	}

	/**
	 * The dashboard page itself: it needs Leat blocks to show anything.
	 *
	 * @param array<string,mixed> $scan Scan.
	 * @return array<string,mixed>
	 */
	private static function dashboard_page( array $scan ): array {
		$page = $scan['pages']['dashboard'] ?? null;
		$name = __( 'Loyalty dashboard page', 'leat-crm' );
		$desc = __( 'The page built from Leat blocks (rewards, ways to earn, tiers, referrals) that the My Account tab shows.', 'leat-crm' );

		if ( ! is_array( $page ) ) {
			return self::row(
				'dashboard_page',
				$name,
				$desc,
				self::NOT_PLACED,
				__( 'No dashboard page is selected.', 'leat-crm' ),
				array(
					'type' => 'settings',
					'tab'  => 'touchpoints',
				)
			);
		}

		$edit = array(
			'type' => 'edit_post',
			'id'   => (int) $page['id'],
		);
		if ( empty( $page['published'] ) ) {
			return self::row( 'dashboard_page', $name, $desc, self::NOT_PLACED, __( 'The selected page is not published.', 'leat-crm' ), $edit );
		}
		if ( array() !== array_intersect( self::DASHBOARD_BLOCKS, (array) $page['blocks'] ) ) {
			return self::row( 'dashboard_page', $name, $desc, self::LIVE, '', $edit );
		}
		if ( ! empty( $page['indirect'] ) ) {
			return self::row( 'dashboard_page', $name, $desc, self::UNKNOWN, __( 'The page uses a synced pattern, and its blocks are not scanned.', 'leat-crm' ), $edit );
		}

		return self::row( 'dashboard_page', $name, $desc, self::NOT_PLACED, __( 'The page has no Leat blocks yet.', 'leat-crm' ), $edit );
	}

	/**
	 * A block that only works inside the WooCommerce Checkout block.
	 *
	 * @param array<string,mixed> $scan Scan.
	 * @param string              $id          Touchpoint id.
	 * @param string              $block       Block name.
	 * @param string              $name        Name.
	 * @param string              $description Description.
	 * @return array<string,mixed>
	 */
	private static function checkout_block( array $scan, string $id, string $block, string $name, string $description ): array {
		$page = $scan['pages']['checkout'] ?? null;
		$docs = array(
			'type' => 'docs',
			'slug' => 'checkout',
		);

		if ( ! is_array( $page ) ) {
			return self::row( $id, $name, $description, self::NOT_PLACED, __( 'WooCommerce has no checkout page set.', 'leat-crm' ), $docs );
		}

		$edit = array(
			'type' => 'edit_post',
			'id'   => (int) $page['id'],
		);
		if ( empty( $page['published'] ) ) {
			return self::row( $id, $name, $description, self::NOT_PLACED, __( 'The checkout page is not published.', 'leat-crm' ), $edit );
		}
		if ( in_array( $block, (array) $page['blocks'], true ) || self::in_templates( $scan, $block ) ) {
			return self::row( $id, $name, $description, self::LIVE, '', $edit );
		}
		if ( ! empty( $page['classic'] ) ) {
			return self::row( $id, $name, $description, self::NOT_PLACED, __( 'The checkout uses the classic shortcode. This block only works in the Checkout block.', 'leat-crm' ), $docs );
		}
		if ( ! empty( $page['indirect'] ) || ! empty( $scan['indirect_templates'] ) ) {
			return self::row( $id, $name, $description, self::UNKNOWN, __( 'The checkout uses a synced pattern or template part, and its blocks are not scanned.', 'leat-crm' ), $edit );
		}

		return self::row( $id, $name, $description, self::NOT_PLACED, __( 'Add the block inside the Checkout block.', 'leat-crm' ), $edit );
	}

	/**
	 * Whether a block sits in a block template or template part.
	 *
	 * @param array<string,mixed> $scan  Scan.
	 * @param string              $block Block name.
	 * @return bool
	 */
	private static function in_templates( array $scan, string $block ): bool {
		foreach ( (array) ( $scan['locations'][ $block ] ?? array() ) as $location ) {
			if ( in_array( $location['kind'], array( 'template', 'template_part' ), true ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * A block that can sit anywhere: a page, a template, a widget area or a Content Block.
	 *
	 * @param array<string,mixed> $scan   Scan.
	 * @param array<string,mixed> $config id, block, name, description, docs, not_placed and optionally off_when, off_reason, off_tab.
	 * @return array<string,mixed>
	 */
	private static function placed_anywhere( array $scan, array $config ): array {
		$locations = (array) ( $scan['locations'][ $config['block'] ] ?? array() );
		$docs      = array(
			'type' => 'docs',
			'slug' => $config['docs'],
		);

		$direct  = null;
		$pattern = false;
		foreach ( $locations as $location ) {
			if ( 'pattern' === $location['kind'] ) {
				$pattern = true;
			} elseif ( null === $direct ) {
				$direct = $location;
			}
		}

		if ( null !== $direct ) {
			$action = self::location_action( $direct, $docs );
			if ( ! empty( $config['off_when'] ) ) {
				return self::row(
					$config['id'],
					$config['name'],
					$config['description'],
					self::OFF,
					$config['off_reason'],
					array(
						'type' => 'settings',
						'tab'  => $config['off_tab'],
					)
				);
			}

			return self::row( $config['id'], $config['name'], $config['description'], self::LIVE, self::where( $direct ), $action );
		}
		if ( $pattern ) {
			return self::row( $config['id'], $config['name'], $config['description'], self::UNKNOWN, __( 'The block is in a synced pattern, and where the pattern is used is not scanned.', 'leat-crm' ), $docs );
		}
		if ( ! empty( $scan['indirect_templates'] ) ) {
			return self::row( $config['id'], $config['name'], $config['description'], self::UNKNOWN, __( 'Your templates use synced patterns, and their blocks are not scanned.', 'leat-crm' ), $docs );
		}

		return self::row( $config['id'], $config['name'], $config['description'], self::NOT_PLACED, $config['not_placed'], $docs );
	}

	/**
	 * The action for a place a block was found.
	 *
	 * @param array<string,mixed> $location Location.
	 * @param array<string,mixed> $fallback Action when the location cannot be edited directly.
	 * @return array<string,mixed>
	 */
	private static function location_action( array $location, array $fallback ): array {
		switch ( $location['kind'] ) {
			case 'post':
			case 'content_block':
			case 'shortcode':
				return $location['id'] > 0
					? array(
						'type' => 'edit_post',
						'id'   => (int) $location['id'],
					)
					: $fallback;
			case 'template':
			case 'template_part':
				return array(
					'type' => 'site_editor',
					'kind' => $location['kind'],
					'slug' => (string) $location['slug'],
				);
			case 'widget':
				return array( 'type' => 'widgets' );
		}

		return $fallback;
	}

	/**
	 * A short note on where a block was found.
	 *
	 * @param array<string,mixed> $location Location.
	 * @return string
	 */
	private static function where( array $location ): string {
		$title = (string) ( $location['title'] ?? '' );
		switch ( $location['kind'] ) {
			case 'template':
			case 'template_part':
				/* translators: %s: template name. */
				return sprintf( __( 'In the template “%s”.', 'leat-crm' ), $title );
			case 'widget':
				return __( 'In a widget area.', 'leat-crm' );
			case 'content_block':
				/* translators: %s: Content Block title. */
				return sprintf( __( 'In the Content Block “%s”.', 'leat-crm' ), $title );
			case 'shortcode':
				/* translators: %s: page title. */
				return sprintf( __( 'On “%s”, through a Content Block shortcode.', 'leat-crm' ), $title );
		}

		/* translators: %s: page title. */
		return sprintf( __( 'On “%s”.', 'leat-crm' ), $title );
	}

	/**
	 * Order points on the thank-you page and in My Account > View order.
	 *
	 * @param array<string,mixed> $settings Settings.
	 * @return array<string,mixed>
	 */
	private static function order_points( array $settings ): array {
		$name   = __( 'Order points', 'leat-crm' );
		$desc   = __( 'Shows the points an order earns on the thank-you page and in My Account > View order.', 'leat-crm' );
		$action = array(
			'type' => 'settings',
			'tab'  => 'touchpoints',
		);

		if ( ! $settings['order_points_on'] ) {
			return self::row( 'order_points', $name, $desc, self::OFF, __( 'Switched off in the loyalty settings.', 'leat-crm' ), $action );
		}
		if ( ! $settings['plugin_enabled'] ) {
			return self::row(
				'order_points',
				$name,
				$desc,
				self::OFF,
				__( 'The plugin is disabled, so nothing shows in your store.', 'leat-crm' ),
				array(
					'type' => 'settings',
					'tab'  => 'settings/general',
				)
			);
		}

		return self::row( 'order_points', $name, $desc, self::LIVE, '', $action );
	}

	/**
	 * The referral prompt on the order-received page.
	 *
	 * @param array<string,mixed> $settings Setting-driven facts.
	 * @return array{id:string,name:string,description:string,status:string,reason:string,action:array<string,mixed>}
	 */
	private static function order_referral( array $settings ): array {
		$name   = __( 'Post-purchase referral', 'leat-crm' );
		$desc   = __( 'Invites customers who have a referral link to share it on the thank-you page.', 'leat-crm' );
		$action = array(
			'type' => 'settings',
			'tab'  => 'touchpoints',
		);

		if ( ! $settings['order_referral_on'] ) {
			return self::row( 'order_referral', $name, $desc, self::OFF, __( 'Switched off in the loyalty settings.', 'leat-crm' ), $action );
		}

		$connection = array(
			'type' => 'settings',
			'tab'  => 'settings/general',
		);

		if ( ! $settings['plugin_enabled'] ) {
			return self::row( 'order_referral', $name, $desc, self::OFF, __( 'The plugin is disabled, so nothing shows in your store.', 'leat-crm' ), $connection );
		}
		if ( ! $settings['connected'] ) {
			return self::row( 'order_referral', $name, $desc, self::OFF, __( 'It shows nothing until your Leat account is connected.', 'leat-crm' ), $connection );
		}

		return self::row( 'order_referral', $name, $desc, self::LIVE, '', $action );
	}

	/**
	 * The gift card suggestion on out-of-stock product pages.
	 *
	 * @param array<string,mixed> $settings Settings.
	 * @return array<string,mixed>
	 */
	private static function out_of_stock( array $settings ): array {
		$name   = __( 'Out-of-stock gift card button', 'leat-crm' );
		$desc   = __( 'On an out-of-stock product page, suggests buying a gift card instead.', 'leat-crm' );
		$action = array(
			'type' => 'settings',
			'tab'  => 'gift-cards/gift-cards',
		);

		if ( ! $settings['out_of_stock_target_set'] ) {
			return self::row( 'out_of_stock_giftcard', $name, $desc, self::OFF, __( 'No gift card product is chosen.', 'leat-crm' ), $action );
		}
		if ( ! $settings['out_of_stock_available'] ) {
			return self::row( 'out_of_stock_giftcard', $name, $desc, self::OFF, __( 'The chosen gift card cannot be bought right now: it is unpublished, no longer a gift card, or out of stock.', 'leat-crm' ), $action );
		}

		return self::row( 'out_of_stock_giftcard', $name, $desc, self::LIVE, '', $action );
	}

	/**
	 * The floating loyalty widget.
	 *
	 * @param array<string,mixed> $settings Settings.
	 * @return array<string,mixed>
	 */
	private static function pulse( array $settings ): array {
		$name   = __( 'Loyalty widget (Pulse)', 'leat-crm' );
		$desc   = __( 'A floating widget on your store pages showing points, rewards and sign-up. Never shown on the checkout.', 'leat-crm' );
		$action = array(
			'type' => 'settings',
			'tab'  => 'touchpoints',
		);

		$visible = PulseWidget::is_visible(
			array(
				'enabled'        => (bool) $settings['pulse_on'],
				'plugin_enabled' => (bool) $settings['plugin_enabled'],
				'connected'      => (bool) $settings['connected'],
				'is_admin'       => false,
				'is_checkout'    => false,
				'is_storefront'  => true,
			)
		);
		if ( $visible ) {
			return self::row( 'pulse', $name, $desc, self::LIVE, '', $action );
		}
		if ( ! $settings['pulse_on'] ) {
			return self::row( 'pulse', $name, $desc, self::OFF, __( 'Switched off in the dashboard settings.', 'leat-crm' ), $action );
		}
		if ( ! $settings['plugin_enabled'] ) {
			return self::row(
				'pulse',
				$name,
				$desc,
				self::OFF,
				__( 'The plugin is disabled, so nothing shows in your store.', 'leat-crm' ),
				array(
					'type' => 'settings',
					'tab'  => 'settings/general',
				)
			);
		}

		return self::row(
			'pulse',
			$name,
			$desc,
			self::OFF,
			__( 'Your Leat account is not connected.', 'leat-crm' ),
			array(
				'type' => 'settings',
				'tab'  => 'settings/general',
			)
		);
	}

	/**
	 * The loyalty opt-in checkbox at checkout.
	 *
	 * @param array<string,mixed> $settings Settings.
	 * @return array<string,mixed>
	 */
	private static function opt_in( array $settings ): array {
		$name   = __( 'Checkout loyalty opt-in', 'leat-crm' );
		$desc   = __( 'A checkbox at checkout that lets customers join the loyalty program.', 'leat-crm' );
		$action = array(
			'type' => 'settings',
			'tab'  => 'joining',
		);

		return $settings['opt_in_on']
			? self::row( 'opt_in', $name, $desc, self::LIVE, '', $action )
			: self::row( 'opt_in', $name, $desc, self::OFF, __( 'Switched off in the loyalty settings.', 'leat-crm' ), $action );
	}
}
