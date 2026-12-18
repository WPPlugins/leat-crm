<?php
/**
 * Content Block Manager Service
 *
 * Manages the content blocks custom post type and provides functionality
 * for displaying blocks at specified locations (hooks).
 *
 * @package Leat\Infrastructure\Services
 */

namespace Leat\Infrastructure\Services;

use Leat\Infrastructure\Constants\WPPostTypes;
use Leat\Logger;

/**
 * Content Block Manager
 *
 * This service registers the content blocks post type and manages
 * location-based display logic.
 *
 * @package Leat\Infrastructure\Services
 */
class ContentBlockManager {

	/**
	 * Meta key for storing the block location.
	 */
	const LOCATION_META_KEY = '_leat_content_block_location';

	/**
	 * Meta key for storing custom hook name.
	 */
	const CUSTOM_HOOK_META_KEY = '_leat_content_block_custom_hook';

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Constructor.
	 *
	 * @param Logger $logger Logger instance.
	 */
	public function __construct( Logger $logger ) {
		$this->logger = $logger;
	}

	/**
	 * Initialize the service by registering hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'init', array( $this, 'register_content_block_post_type' ) );
		add_action( 'admin_menu', array( $this, 'add_submenu_page' ), 20 );
		add_action( 'add_meta_boxes', array( $this, 'add_location_meta_box' ) );
		add_action( 'save_post', array( $this, 'save_location_meta' ) );
		add_filter( 'manage_' . WPPostTypes::CONTENT_BLOCK . '_posts_columns', array( $this, 'add_location_column' ) );
		add_action( 'manage_' . WPPostTypes::CONTENT_BLOCK . '_posts_custom_column', array( $this, 'display_location_column' ), 10, 2 );
		// Priority 100 ensures we run after plugins that disable Gutenberg site-wide (e.g. Classic Editor).
		add_filter( 'use_block_editor_for_post_type', array( $this, 'enforce_gutenberg_for_content_block' ), 100, 2 );
		add_filter( 'gutenberg_can_edit_post_type', array( $this, 'enforce_gutenberg_for_content_block' ), 100, 2 );
	}

	/**
	 * Register Content Block post type.
	 *
	 * @return void
	 */
	public function register_content_block_post_type(): void {
		$labels = array(
			'name'                  => _x( 'Content Blocks', 'Post type general name', 'leat-crm' ),
			'singular_name'         => _x( 'Content Block', 'Post type singular name', 'leat-crm' ),
			'menu_name'             => _x( 'Content Blocks', 'Admin Menu text', 'leat-crm' ),
			'name_admin_bar'        => _x( 'Content Block', 'Add New on Toolbar', 'leat-crm' ),
			'add_new'               => __( 'Add New', 'leat-crm' ),
			'add_new_item'          => __( 'Add New Content Block', 'leat-crm' ),
			'new_item'              => __( 'New Content Block', 'leat-crm' ),
			'edit_item'             => __( 'Edit Content Block', 'leat-crm' ),
			'view_item'             => __( 'View Content Block', 'leat-crm' ),
			'all_items'             => __( 'Content Blocks', 'leat-crm' ),
			'search_items'          => __( 'Search Content Blocks', 'leat-crm' ),
			'parent_item_colon'     => __( 'Parent Content Blocks:', 'leat-crm' ),
			'not_found'             => __( 'No content blocks found.', 'leat-crm' ),
			'not_found_in_trash'    => __( 'No content blocks found in Trash.', 'leat-crm' ),
			'archives'              => _x( 'Content Block archives', 'The post type archive label used in nav menus.', 'leat-crm' ),
			'insert_into_item'      => _x( 'Insert into content block', 'Overrides the "Insert into post" phrase.', 'leat-crm' ),
			'uploaded_to_this_item' => _x( 'Uploaded to this content block', 'Overrides the "Uploaded to this post" phrase.', 'leat-crm' ),
			'filter_items_list'     => _x( 'Filter content blocks list', 'Screen reader text for the filter links.', 'leat-crm' ),
			'items_list_navigation' => _x( 'Content blocks list navigation', 'Screen reader text for the pagination.', 'leat-crm' ),
			'items_list'            => _x( 'Content blocks list', 'Screen reader text for the items list.', 'leat-crm' ),
		);

		$args = array(
			'labels'              => $labels,
			'public'              => false,
			'publicly_queryable'  => false,
			'show_ui'             => true,
			'show_in_menu'        => false, // We'll add it manually via add_submenu_page.
			'show_in_admin_bar'   => true,
			'query_var'           => false,
			'rewrite'             => false,
			'capability_type'     => 'post',
			// Content blocks are shown in the store and managed from the Leat admin, so
			// writing them takes the same capability as writing Leat rules.
			'map_meta_cap'        => true,
			'capabilities'        => PostTypeRegistrar::rule_capabilities(),
			'has_archive'         => false,
			'hierarchical'        => false,
			'menu_position'       => null,
			'menu_icon'           => 'dashicons-admin-page',
			'supports'            => array( 'title', 'editor' ),
			'show_in_rest'        => true,
			'exclude_from_search' => true,
		);

		register_post_type( WPPostTypes::CONTENT_BLOCK, $args );
	}

	/**
	 * Force the block editor for the Content Block CPT.
	 *
	 * Hooked to both `use_block_editor_for_post_type` (core) and
	 * `gutenberg_can_edit_post_type` (legacy Gutenberg plugin) so sites running
	 * Classic Editor or similar can't downgrade Content Blocks to the classic editor.
	 *
	 * @param bool   $use_block_editor Whether the block editor should be used.
	 * @param string $post_type        Post type slug.
	 * @return bool
	 */
	public function enforce_gutenberg_for_content_block( $use_block_editor, $post_type ) {
		if ( WPPostTypes::CONTENT_BLOCK === $post_type ) {
			return true;
		}
		return $use_block_editor;
	}

	/**
	 * Add Content Blocks as a submenu under Leat.
	 *
	 * @return void
	 */
	public function add_submenu_page(): void {
		add_submenu_page(
			'leat',
			__( 'Content Blocks', 'leat-crm' ),
			__( 'Content Blocks', 'leat-crm' ),
			'manage_options',
			'edit.php?post_type=' . WPPostTypes::CONTENT_BLOCK
		);
	}

	/**
	 * Add meta box for location selection.
	 *
	 * @return void
	 */
	public function add_location_meta_box(): void {
		add_meta_box(
			'leat_content_block_location',
			__( 'Display Location', 'leat-crm' ),
			array( $this, 'render_location_meta_box' ),
			WPPostTypes::CONTENT_BLOCK,
			'side',
			'high'
		);
	}

	/**
	 * Render the location meta box.
	 *
	 * @param \WP_Post $post Current post object.
	 * @return void
	 */
	public function render_location_meta_box( $post ): void {
		// Add nonce for security.
		wp_nonce_field( 'leat_content_block_location_nonce', 'leat_content_block_location_nonce' );

		// Get current location value.
		$location    = get_post_meta( $post->ID, self::LOCATION_META_KEY, true );
		$custom_hook = get_post_meta( $post->ID, self::CUSTOM_HOOK_META_KEY, true );

		// Available locations.
		$locations = $this->get_available_locations();

		// Load template.
		$plugin_root   = dirname( dirname( dirname( __DIR__ ) ) );
		$template_path = $plugin_root . '/templates/admin/content-block/location-meta-box.php';

		if ( file_exists( $template_path ) ) {
			include $template_path;
		}
	}

	/**
	 * Get available display locations.
	 *
	 * @return array Array of location slugs and labels.
	 */
	public function get_available_locations(): array {
		return array(
			// Thank You Page hooks.
			'woocommerce_before_thankyou'                 => __( 'Thank You Page - Before Thank You Message', 'leat-crm' ),
			'woocommerce_thankyou'                        => __( 'Thank You Page - After Thank You Message', 'leat-crm' ),
			'woocommerce_order_details_after_order_table' => __( 'Thank You Page - After Order Details Table', 'leat-crm' ),
			'woocommerce_after_order_details'             => __( 'Thank You Page - After All Order Details', 'leat-crm' ),

			// Product Page hooks.
			'woocommerce_single_product_summary'          => __( 'Product Page - In Summary (default)', 'leat-crm' ),
			'woocommerce_before_single_product_summary'   => __( 'Product Page - Before Summary', 'leat-crm' ),
			'woocommerce_after_single_product_summary'    => __( 'Product Page - After Summary', 'leat-crm' ),
			'woocommerce_before_add_to_cart_form'         => __( 'Product Page - Before Add to Cart Form', 'leat-crm' ),
			'woocommerce_before_add_to_cart_button'       => __( 'Product Page - Before Add to Cart Button', 'leat-crm' ),
			'woocommerce_after_add_to_cart_button'        => __( 'Product Page - After Add to Cart Button', 'leat-crm' ),
			'woocommerce_after_add_to_cart_form'          => __( 'Product Page - After Add to Cart Form', 'leat-crm' ),
			'woocommerce_product_meta_start'              => __( 'Product Page - Before Meta (SKU, categories)', 'leat-crm' ),
			'woocommerce_product_meta_end'                => __( 'Product Page - After Meta', 'leat-crm' ),
			'woocommerce_after_single_product'            => __( 'Product Page - After Product', 'leat-crm' ),
		);
	}

	/**
	 * Save location meta data.
	 *
	 * @param int $post_id Post ID.
	 * @return void
	 */
	public function save_location_meta( $post_id ): void {
		// Check if this is the right post type.
		if ( get_post_type( $post_id ) !== WPPostTypes::CONTENT_BLOCK ) {
			return;
		}

		// Check nonce.
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( ! isset( $_POST['leat_content_block_location_nonce'] ) ||
			! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['leat_content_block_location_nonce'] ) ), 'leat_content_block_location_nonce' ) ) {
			return;
		}

		// Check autosave.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Check permissions.
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Save location. The stored value becomes a hook name in ContentBlockRenderer, so only the
		// locations offered in the meta box are accepted; an arbitrary hook ('custom') is for administrators.
		if ( isset( $_POST['leat_content_block_location'] ) ) {
			$location = sanitize_text_field( wp_unslash( $_POST['leat_content_block_location'] ) );

			$is_allowed_location = '' === $location
				|| array_key_exists( $location, $this->get_available_locations() )
				|| ( 'custom' === $location && current_user_can( 'manage_options' ) );

			if ( $is_allowed_location ) {
				update_post_meta( $post_id, self::LOCATION_META_KEY, $location );
			}
		}

		// The custom hook only matters for the 'custom' location, which only administrators may choose,
		// so everyone else leaves the stored hook alone.
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Save custom hook if location is 'custom'.
		if ( isset( $_POST['leat_content_block_custom_hook'] ) ) {
			$custom_hook = sanitize_text_field( wp_unslash( $_POST['leat_content_block_custom_hook'] ) );
			// Validate hook name format (must start with letter/underscore, contain only alphanumeric/underscores).
			if ( ! empty( $custom_hook ) && preg_match( '/^[a-zA-Z_][a-zA-Z0-9_]*$/', $custom_hook ) ) {
				update_post_meta( $post_id, self::CUSTOM_HOOK_META_KEY, $custom_hook );
			} else {
				delete_post_meta( $post_id, self::CUSTOM_HOOK_META_KEY );
			}
		} else {
			// Clear custom hook if not provided.
			delete_post_meta( $post_id, self::CUSTOM_HOOK_META_KEY );
		}
	}

	/**
	 * Add location column to admin list.
	 *
	 * @param array $columns Existing columns.
	 * @return array Modified columns.
	 */
	public function add_location_column( $columns ): array {
		$new_columns = array();

		foreach ( $columns as $key => $value ) {
			$new_columns[ $key ] = $value;

			// Add location and shortcode columns after title.
			if ( 'title' === $key ) {
				$new_columns['location']  = __( 'Location', 'leat-crm' );
				$new_columns['shortcode'] = __( 'Shortcode', 'leat-crm' );
			}
		}

		return $new_columns;
	}

	/**
	 * Display location column content.
	 *
	 * @param string $column Column name.
	 * @param int    $post_id Post ID.
	 * @return void
	 */
	public function display_location_column( $column, $post_id ): void {
		if ( 'shortcode' === $column ) {
			if ( 'auto-draft' === get_post_status( $post_id ) ) {
				echo '<em>' . esc_html__( 'Save post first', 'leat-crm' ) . '</em>';
			} else {
				echo '<code>[leat_content_block id="' . absint( $post_id ) . '"]</code>';
			}
			return;
		}

		if ( 'location' !== $column ) {
			return;
		}

		$location    = get_post_meta( $post_id, self::LOCATION_META_KEY, true );
		$custom_hook = get_post_meta( $post_id, self::CUSTOM_HOOK_META_KEY, true );
		$locations   = $this->get_available_locations();

		if ( empty( $location ) ) {
			echo '<em>' . esc_html__( 'Not set', 'leat-crm' ) . '</em>';
			return;
		}

		if ( 'custom' === $location && ! empty( $custom_hook ) ) {
			echo '<code>' . esc_html( $custom_hook ) . '</code>';
		} elseif ( isset( $locations[ $location ] ) ) {
			echo esc_html( $locations[ $location ] );
		} else {
			echo '<code>' . esc_html( $location ) . '</code>';
		}
	}
}
