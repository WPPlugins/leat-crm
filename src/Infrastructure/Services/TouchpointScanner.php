<?php
/**
 * Gathers the facts behind the Touchpoints overview and caches the content scan.
 *
 * @package Leat\Infrastructure\Services
 */

namespace Leat\Infrastructure\Services;

use Leat\Admin\Admin;
use Leat\Application\Services\GiftcardOutOfStockPrompt;
use Leat\Application\Services\TouchpointOverview;
use Leat\Infrastructure\Constants\WPPostTypes;
use Leat\Settings;

/**
 * Reads settings and store content, never Leat, and hands the result to {@see TouchpointOverview}.
 *
 * The content scan (which Leat blocks sit in which pages, templates, widgets and Content Blocks) is the
 * expensive part, so it lives in a transient. Settings-driven statuses are computed on every request, so
 * they cannot go stale. The transient is dropped when a post that can hold a block changes, when settings
 * are saved, and when the theme, the checkout page or the widgets change.
 */
class TouchpointScanner {

	public const TRANSIENT = 'leat_touchpoints_scan';

	/**
	 * Safety net: even with no event the scan is redone this often.
	 */
	private const TTL = 86400;

	/**
	 * Most posts read for one scan.
	 */
	private const POST_LIMIT = 500;

	/**
	 * How deep synced patterns and pattern blocks are followed.
	 */
	private const MAX_DEPTH = 3;

	/**
	 * Post types that can hold a Leat block, and so invalidate the scan when saved.
	 */
	private const CONTENT_TYPES = array( 'page', 'post', 'product', 'wp_block', 'wp_template', 'wp_template_part', WPPostTypes::CONTENT_BLOCK );

	/**
	 * Settings.
	 *
	 * @var Settings
	 */
	private Settings $settings;

	/**
	 * Connection status.
	 *
	 * @var ConnectionStatus
	 */
	private ConnectionStatus $connection;

	/**
	 * Out-of-stock gift card prompt.
	 *
	 * @var GiftcardOutOfStockPrompt
	 */
	private GiftcardOutOfStockPrompt $out_of_stock;

	/**
	 * Constructor.
	 *
	 * @param Settings                 $settings     Settings.
	 * @param ConnectionStatus         $connection   Connection status.
	 * @param GiftcardOutOfStockPrompt $out_of_stock Out-of-stock gift card prompt.
	 */
	public function __construct( Settings $settings, ConnectionStatus $connection, GiftcardOutOfStockPrompt $out_of_stock ) {
		$this->settings     = $settings;
		$this->connection   = $connection;
		$this->out_of_stock = $out_of_stock;
	}

	/**
	 * Drop the cached scan when what it read changes.
	 *
	 * @return void
	 */
	public function register_invalidation(): void {
		add_action( 'save_post', array( $this, 'maybe_invalidate' ) );
		add_action( 'deleted_post', array( $this, 'maybe_invalidate' ) );
		add_action( 'trashed_post', array( $this, 'maybe_invalidate' ) );
		add_action( 'untrashed_post', array( $this, 'maybe_invalidate' ) );
		add_action( 'leat_settings_updated', array( $this, 'invalidate' ) );
		add_action( 'leat_settings_reset_all', array( $this, 'invalidate' ) );
		add_action( 'leat_settings_reset_except_key', array( $this, 'invalidate' ) );
		add_action( 'switch_theme', array( $this, 'invalidate' ) );
		add_action( 'update_option_woocommerce_checkout_page_id', array( $this, 'invalidate' ) );
		add_action( 'update_option_widget_block', array( $this, 'invalidate' ) );
		add_action( 'update_option_sidebars_widgets', array( $this, 'invalidate' ) );
	}

	/**
	 * Drop the cached scan if the post is one that can hold a block.
	 *
	 * @param int|mixed $post_id Post id.
	 * @return void
	 */
	public function maybe_invalidate( $post_id ): void {
		if ( in_array( get_post_type( (int) $post_id ), self::CONTENT_TYPES, true ) ) {
			$this->invalidate();
		}
	}

	/**
	 * Drop the cached scan.
	 *
	 * @return void
	 */
	public function invalidate(): void {
		delete_transient( self::TRANSIENT );
	}

	/**
	 * The touchpoints with their summary and a link for each.
	 *
	 * @return array{touchpoints:list<array<string,mixed>>,summary:array{live:int,total:int,unknown:int}}
	 */
	public function get_report(): array {
		$touchpoints = TouchpointOverview::evaluate( $this->setting_facts(), $this->get_scan() );

		foreach ( $touchpoints as $index => $touchpoint ) {
			$touchpoints[ $index ]['link'] = $this->link( $touchpoint['action'] );
			unset( $touchpoints[ $index ]['action'] );
		}

		return array(
			'touchpoints' => $touchpoints,
			'summary'     => TouchpointOverview::summarize( $touchpoints ),
		);
	}

	/**
	 * The setting-driven facts, read fresh.
	 *
	 * @return array<string,bool>
	 */
	private function setting_facts(): array {
		$target_set = absint( $this->settings->get_setting_value_by_id( 'giftcard_out_of_stock_product' ) ) > 0;

		return array(
			'plugin_enabled'          => 'off' !== $this->settings->get_setting_value_by_id( 'plugin_enable' ),
			'connected'               => $this->connection->is_connected(),
			'has_api_key'             => $this->settings->has_api_key(),
			'order_points_on'         => 'on' === $this->settings->get_setting_value_by_id( 'order_points_display' ),
			'order_referral_on'       => 'on' === $this->settings->get_setting_value_by_id( 'order_referral_prompt' ),
			'pulse_on'                => 'on' === $this->settings->get_setting_value_by_id( 'pulse_enabled' ),
			'opt_in_on'               => 'on' === $this->settings->get_setting_value_by_id( 'loyalty_opt_in_enabled' ),
			'out_of_stock_target_set' => $target_set,
			'out_of_stock_available'  => $target_set && $this->out_of_stock->has_available_target(),
		);
	}

	/**
	 * The content scan, from the cache when it is still about the same dashboard and checkout pages.
	 *
	 * @return array<string,mixed>
	 */
	public function get_scan(): array {
		$dashboard_id = absint( $this->settings->get_setting_value_by_id( 'dashboard_page_id' ) );
		$checkout_id  = function_exists( 'wc_get_page_id' ) ? max( 0, (int) wc_get_page_id( 'checkout' ) ) : 0;

		$cached = get_transient( self::TRANSIENT );
		if ( is_array( $cached ) && ( $cached['dashboard_id'] ?? null ) === $dashboard_id && ( $cached['checkout_id'] ?? null ) === $checkout_id && is_array( $cached['scan'] ?? null ) ) {
			return $cached['scan'];
		}

		$scan = $this->build_scan( $dashboard_id, $checkout_id );
		set_transient(
			self::TRANSIENT,
			array(
				'dashboard_id' => $dashboard_id,
				'checkout_id'  => $checkout_id,
				'scan'         => $scan,
			),
			self::TTL
		);

		return $scan;
	}

	/**
	 * Read the store's content for Leat blocks.
	 *
	 * @param int $dashboard_id Dashboard page id, 0 for none.
	 * @param int $checkout_id  Checkout page id, 0 for none.
	 * @return array<string,mixed>
	 */
	private function build_scan( int $dashboard_id, int $checkout_id ): array {
		$locations = array();
		$indirect  = false;

		$add = static function ( array $blocks, string $kind, int $id, string $slug, string $title ) use ( &$locations ): void {
			foreach ( $blocks as $block ) {
				$locations[ $block ][] = array(
					'kind'  => $kind,
					'id'    => $id,
					'slug'  => $slug,
					'title' => $title,
				);
			}
		};

		// Pages, posts, products, synced patterns and Content Blocks that hold a Leat block or a Content Block shortcode.
		$rows = $this->query_posts();

		$content_block_blocks = array();
		foreach ( $rows as $row ) {
			if ( WPPostTypes::CONTENT_BLOCK === $row->post_type ) {
				$content_block_blocks[ (int) $row->ID ] = TouchpointOverview::blocks_in( $row->post_content );
			}
		}

		foreach ( $rows as $row ) {
			$id     = (int) $row->ID;
			$title  = '' !== $row->post_title ? $row->post_title : __( '(no title)', 'leat-crm' );
			$blocks = TouchpointOverview::blocks_in( $row->post_content );

			if ( WPPostTypes::CONTENT_BLOCK === $row->post_type ) {
				// Only a Content Block pinned to a location is shown by itself; the others need a shortcode.
				$pinned = '' !== (string) get_post_meta( $id, '_leat_content_block_location', true );
				$add( $pinned ? $blocks : array(), 'content_block', $id, '', $title );
				continue;
			}

			$add( $blocks, 'wp_block' === $row->post_type ? 'pattern' : 'post', $id, '', $title );

			foreach ( TouchpointOverview::content_block_shortcode_ids( $row->post_content ) as $block_id ) {
				$add( $content_block_blocks[ $block_id ] ?? array(), 'shortcode', $id, '', $title );
			}
		}

		// Block templates and template parts: the theme's files with the merchant's changes on top.
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() && function_exists( 'get_block_templates' ) ) {
			foreach ( array(
				'wp_template'      => 'template',
				'wp_template_part' => 'template_part',
			) as $type => $kind ) {
				foreach ( (array) get_block_templates( array(), $type ) as $template ) {
					$expanded = $this->expand( (string) $template->content );
					$indirect = $indirect || $expanded['unresolved'];
					$add( TouchpointOverview::blocks_in( $expanded['content'] ), $kind, 0, (string) $template->slug, (string) $template->title );
				}
			}
		}

		// Block widgets in a sidebar that is in use.
		foreach ( $this->active_widget_contents() as $content ) {
			$add( TouchpointOverview::blocks_in( $content ), 'widget', 0, '', '' );
		}

		return array(
			'pages'              => array(
				'dashboard' => $this->page_facts( $dashboard_id ),
				'checkout'  => $this->page_facts( $checkout_id ),
			),
			'locations'          => $locations,
			'indirect_templates' => $indirect,
		);
	}

	/**
	 * Published posts whose content mentions a Leat block or a Content Block shortcode.
	 *
	 * @return list<object>
	 */
	private function query_posts(): array {
		global $wpdb;

		$types        = self::CONTENT_TYPES;
		$types        = array_values( array_diff( $types, array( 'wp_template', 'wp_template_part' ) ) );
		$placeholders = implode( ', ', array_fill( 0, count( $types ), '%s' ) );
		$args         = array_merge(
			$types,
			array(
				'%' . $wpdb->esc_like( '<!-- wp:leat/' ) . '%',
				'%' . $wpdb->esc_like( '[leat_content_block' ) . '%',
				self::POST_LIMIT,
			)
		);

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.UnfinishedPrepare, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- the placeholder list is built from fixed post types; the result is cached in a transient.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT ID, post_type, post_title, post_content FROM {$wpdb->posts}
				WHERE post_status = 'publish' AND post_type IN ( {$placeholders} )
				AND ( post_content LIKE %s OR post_content LIKE %s )
				ORDER BY ID ASC LIMIT %d",
				$args
			)
		);
		// phpcs:enable

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * What the overview needs to know about the dashboard or checkout page.
	 *
	 * @param int $page_id Page id, 0 for none.
	 * @return array<string,mixed>|null Null when there is no such page.
	 */
	private function page_facts( int $page_id ): ?array {
		if ( $page_id <= 0 ) {
			return null;
		}

		$post = get_post( $page_id );
		if ( ! is_object( $post ) ) {
			return null;
		}

		$expanded = $this->expand( (string) $post->post_content );

		return array(
			'id'        => $page_id,
			'title'     => get_the_title( $post ),
			'published' => 'publish' === $post->post_status,
			'blocks'    => TouchpointOverview::blocks_in( $expanded['content'] ),
			'classic'   => TouchpointOverview::is_classic_checkout( (string) $post->post_content ),
			'indirect'  => $expanded['unresolved'],
		);
	}

	/**
	 * Content with the synced patterns and pattern blocks it uses appended, so their blocks can be found too.
	 *
	 * @param string $content Raw content.
	 * @param int    $depth   Current depth.
	 * @return array{content:string,unresolved:bool} Unresolved is true when a reference could not be followed.
	 */
	private function expand( string $content, int $depth = 0 ): array {
		$unresolved = false;
		$extra      = '';

		if ( ! TouchpointOverview::has_indirection( $content ) ) {
			return array(
				'content'    => $content,
				'unresolved' => false,
			);
		}

		if ( $depth >= self::MAX_DEPTH ) {
			return array(
				'content'    => $content,
				'unresolved' => true,
			);
		}

		if ( preg_match_all( '#<!-- wp:block \{[^}]*"ref":(\d+)#', $content, $refs ) ) {
			foreach ( array_unique( $refs[1] ) as $ref ) {
				$post = get_post( (int) $ref );
				if ( ! is_object( $post ) || 'wp_block' !== $post->post_type ) {
					$unresolved = true;
					continue;
				}
				$inner      = $this->expand( (string) $post->post_content, $depth + 1 );
				$extra     .= "\n" . $inner['content'];
				$unresolved = $unresolved || $inner['unresolved'];
			}
		}

		if ( preg_match_all( '#<!-- wp:pattern \{[^}]*"slug":"([^"]+)"#', $content, $slugs ) ) {
			$registry = \WP_Block_Patterns_Registry::get_instance();
			foreach ( array_unique( $slugs[1] ) as $slug ) {
				$pattern = $registry->get_registered( $slug );
				if ( ! is_array( $pattern ) || ! isset( $pattern['content'] ) ) {
					$unresolved = true;
					continue;
				}
				$inner      = $this->expand( (string) $pattern['content'], $depth + 1 );
				$extra     .= "\n" . $inner['content'];
				$unresolved = $unresolved || $inner['unresolved'];
			}
		}

		return array(
			'content'    => $content . $extra,
			'unresolved' => $unresolved,
		);
	}

	/**
	 * Content of the block widgets that sit in a sidebar that is in use.
	 *
	 * @return list<string>
	 */
	private function active_widget_contents(): array {
		$widgets  = get_option( 'widget_block' );
		$sidebars = function_exists( 'wp_get_sidebars_widgets' ) ? wp_get_sidebars_widgets() : array();
		if ( ! is_array( $widgets ) || ! is_array( $sidebars ) ) {
			return array();
		}

		$contents = array();
		foreach ( $sidebars as $sidebar => $ids ) {
			if ( 'wp_inactive_widgets' === $sidebar || ! is_array( $ids ) ) {
				continue;
			}
			foreach ( $ids as $widget_id ) {
				if ( preg_match( '/^block-(\d+)$/', (string) $widget_id, $match ) && isset( $widgets[ (int) $match[1] ]['content'] ) ) {
					$contents[] = (string) $widgets[ (int) $match[1] ]['content'];
				}
			}
		}

		return $contents;
	}

	/**
	 * Turn a structured action into a link.
	 *
	 * @param array<string,mixed> $action Action from {@see TouchpointOverview}.
	 * @return array{label:string,url:string,tab:string,external:bool}
	 */
	private function link( array $action ): array {
		$link = array(
			'label'    => __( 'Open', 'leat-crm' ),
			'url'      => '',
			'tab'      => '',
			'external' => false,
		);

		switch ( $action['type'] ?? '' ) {
			case 'settings':
				$link['label'] = __( 'Open setting', 'leat-crm' );
				$link['tab']   = (string) $action['tab'];
				$link['url']   = admin_url( 'admin.php?page=leat#/' . $action['tab'] );
				break;
			case 'edit_post':
				$link['label'] = __( 'Edit', 'leat-crm' );
				$link['url']   = (string) get_edit_post_link( (int) $action['id'], 'raw' );
				break;
			case 'site_editor':
				$post_type     = 'template_part' === $action['kind'] ? 'wp_template_part' : 'wp_template';
				$link['label'] = __( 'Open in editor', 'leat-crm' );
				$link['url']   = admin_url( 'site-editor.php?postType=' . $post_type . '&postId=' . rawurlencode( get_stylesheet() . '//' . $action['slug'] ) . '&canvas=edit' );
				break;
			case 'widgets':
				$link['label'] = __( 'Open widgets', 'leat-crm' );
				$link['url']   = admin_url( 'widgets.php' );
				break;
			case 'docs':
				$link['label']    = __( 'Read the guide', 'leat-crm' );
				$link['url']      = Admin::docs_url( (string) $action['slug'] );
				$link['external'] = true;
				break;
		}

		return $link;
	}
}
