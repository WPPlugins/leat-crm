<?php
/**
 * Post Type Registrar Service
 *
 * @package Leat\Infrastructure\Services
 */

namespace Leat\Infrastructure\Services;

use Leat\Logger;

/**
 * Registers custom post types for Leat loyalty program data.
 *
 * This service registers WordPress custom post types for:
 * - Earn Rules
 * - Spend Rules
 * - Promotion Rules
 *
 * @package Leat\Infrastructure\Services
 */
class PostTypeRegistrar {

	/**
	 * Post type prefix.
	 */
	const PREFIX = 'leat';

	/**
	 * The capability that may create, edit, publish and delete Leat rules.
	 *
	 * The same one the Leat admin and its REST endpoints require.
	 */
	const RULE_CAPABILITY = 'manage_woocommerce';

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
	 * Capabilities of the rule post types: every write needs RULE_CAPABILITY.
	 *
	 * The rules are edited in the Leat admin, which validates them. With the default
	 * post capabilities anyone who can edit posts, an Author for example, could open
	 * the post type's own edit screen and publish, change or trash rules there. With
	 * map_meta_cap, edit_post, delete_post and read_post on a single rule map to these
	 * as well. Reading a published rule keeps the plain read capability.
	 *
	 * @return array<string, string>
	 */
	public static function rule_capabilities(): array {
		$capabilities = array();
		foreach ( array(
			'create_posts',
			'edit_posts',
			'edit_others_posts',
			'edit_private_posts',
			'edit_published_posts',
			'publish_posts',
			'read_private_posts',
			'delete_posts',
			'delete_others_posts',
			'delete_private_posts',
			'delete_published_posts',
		) as $capability ) {
			$capabilities[ $capability ] = self::RULE_CAPABILITY;
		}

		return $capabilities;
	}

	/**
	 * Initialize the service by registering hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'init', array( $this, 'register_earn_rules_post_type' ) );
		add_action( 'init', array( $this, 'register_spend_rules_post_type' ) );
		add_action( 'init', array( $this, 'register_promotion_rules_post_type' ) );
	}

	/**
	 * Register Earn Rules post type.
	 *
	 * @return void
	 */
	public function register_earn_rules_post_type(): void {
		$labels = array(
			'name'                  => _x( 'Earn Rules', 'Post type general name', 'leat-crm' ),
			'singular_name'         => _x( 'Earn Rule', 'Post type singular name', 'leat-crm' ),
			'menu_name'             => _x( 'Earn Rules', 'Admin Menu text', 'leat-crm' ),
			'name_admin_bar'        => _x( 'Earn Rule', 'Add New on Toolbar', 'leat-crm' ),
			'add_new'               => __( 'Add New', 'leat-crm' ),
			'add_new_item'          => __( 'Add New Earn Rule', 'leat-crm' ),
			'new_item'              => __( 'New Earn Rule', 'leat-crm' ),
			'edit_item'             => __( 'Edit Earn Rule', 'leat-crm' ),
			'view_item'             => __( 'View Earn Rule', 'leat-crm' ),
			'all_items'             => __( 'All Earn Rules', 'leat-crm' ),
			'search_items'          => __( 'Search Earn Rules', 'leat-crm' ),
			'parent_item_colon'     => __( 'Parent Earn Rules:', 'leat-crm' ),
			'not_found'             => __( 'No earn rules found.', 'leat-crm' ),
			'not_found_in_trash'    => __( 'No earn rules found in Trash.', 'leat-crm' ),
			'featured_image'        => _x( 'Earn Rule Cover Image', 'Overrides the "Featured Image" phrase for this post type. Added in 4.3', 'leat-crm' ),
			'set_featured_image'    => _x( 'Set cover image', 'Overrides the "Set featured image" phrase for this post type. Added in 4.3', 'leat-crm' ),
			'remove_featured_image' => _x( 'Remove cover image', 'Overrides the "Remove featured image" phrase for this post type. Added in 4.3', 'leat-crm' ),
			'use_featured_image'    => _x( 'Use as cover image', 'Overrides the "Use as featured image" phrase for this post type. Added in 4.3', 'leat-crm' ),
			'archives'              => _x( 'Earn Rule archives', 'The post type archive label used in nav menus. Default "Post Archives". Added in 4.4', 'leat-crm' ),
			'insert_into_item'      => _x( 'Insert into earn rule', 'Overrides the "Insert into post"/"Insert into page" phrase (used when inserting media into a post). Added in 4.4', 'leat-crm' ),
			'uploaded_to_this_item' => _x( 'Uploaded to this earn rule', 'Overrides the "Uploaded to this post/page" phrase (used when viewing media attached to a post). Added in 4.4', 'leat-crm' ),
			'filter_items_list'     => _x( 'Filter earn rules list', 'Screen reader text for the filter links heading on the post type listing screen. Default "Filter posts list"/"Filter pages list". Added in 4.4', 'leat-crm' ),
			'items_list_navigation' => _x( 'Earn rules list navigation', 'Screen reader text for the pagination heading on the post type listing screen. Default "Posts list navigation"/"Pages list navigation". Added in 4.4', 'leat-crm' ),
			'items_list'            => _x( 'Earn rules list', 'Screen reader text for the items list heading on the post type listing screen. Default "Posts list"/"Pages list". Added in 4.4', 'leat-crm' ),
		);

		$args = array(
			'labels'             => $labels,
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => defined( 'WP_DEBUG' ) && WP_DEBUG ? true : false,
			'query_var'          => true,
			'rewrite'            => array( 'slug' => self::PREFIX . '_earn_rule' ),
			'capability_type'    => 'post',
			'map_meta_cap'       => true,
			'capabilities'       => self::rule_capabilities(),
			'has_archive'        => true,
			'hierarchical'       => false,
			'menu_position'      => null,
			'supports'           => array( 'title', 'editor', 'custom-fields' ),
		);

		register_post_type( self::PREFIX . '_earn_rule', $args );

		$this->logger->debug( 'Registered earn rules post type' );
	}

	/**
	 * Register Spend Rules post type.
	 *
	 * @return void
	 */
	public function register_spend_rules_post_type(): void {
		$labels = array(
			'name'                  => _x( 'Rewards', 'Post type general name', 'leat-crm' ),
			'singular_name'         => _x( 'Reward', 'Post type singular name', 'leat-crm' ),
			'menu_name'             => _x( 'Rewards', 'Admin Menu text', 'leat-crm' ),
			'name_admin_bar'        => _x( 'Reward', 'Add New on Toolbar', 'leat-crm' ),
			'add_new'               => __( 'Add New', 'leat-crm' ),
			'add_new_item'          => __( 'Add New Reward', 'leat-crm' ),
			'new_item'              => __( 'New Reward', 'leat-crm' ),
			'edit_item'             => __( 'Edit Reward', 'leat-crm' ),
			'view_item'             => __( 'View Reward', 'leat-crm' ),
			'all_items'             => __( 'All Rewards', 'leat-crm' ),
			'search_items'          => __( 'Search Rewards', 'leat-crm' ),
			'parent_item_colon'     => __( 'Parent Rewards:', 'leat-crm' ),
			'not_found'             => __( 'No rewards found.', 'leat-crm' ),
			'not_found_in_trash'    => __( 'No rewards found in Trash.', 'leat-crm' ),
			'featured_image'        => _x( 'Reward Cover Image', 'Overrides the "Featured Image" phrase for this post type. Added in 4.3', 'leat-crm' ),
			'set_featured_image'    => _x( 'Set cover image', 'Overrides the "Set featured image" phrase for this post type. Added in 4.3', 'leat-crm' ),
			'remove_featured_image' => _x( 'Remove cover image', 'Overrides the "Remove featured image" phrase for this post type. Added in 4.3', 'leat-crm' ),
			'use_featured_image'    => _x( 'Use as cover image', 'Overrides the "Use as featured image" phrase for this post type. Added in 4.3', 'leat-crm' ),
			'archives'              => _x( 'Reward archives', 'The post type archive label used in nav menus. Default "Post Archives". Added in 4.4', 'leat-crm' ),
			'insert_into_item'      => _x( 'Insert into reward', 'Overrides the "Insert into post"/"Insert into page" phrase (used when inserting media into a post). Added in 4.4', 'leat-crm' ),
			'uploaded_to_this_item' => _x( 'Uploaded to this reward', 'Overrides the "Uploaded to this post/page" phrase (used when viewing media attached to a post). Added in 4.4', 'leat-crm' ),
			'filter_items_list'     => _x( 'Filter rewards list', 'Screen reader text for the filter links heading on the post type listing screen. Default "Filter posts list"/"Filter pages list". Added in 4.4', 'leat-crm' ),
			'items_list_navigation' => _x( 'Rewards list navigation', 'Screen reader text for the pagination heading on the post type listing screen. Default "Posts list navigation"/"Pages list navigation". Added in 4.4', 'leat-crm' ),
			'items_list'            => _x( 'Rewards list', 'Screen reader text for the items list heading on the post type listing screen. Default "Posts list"/"Pages list". Added in 4.4', 'leat-crm' ),
		);

		$args = array(
			'labels'             => $labels,
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => defined( 'WP_DEBUG' ) && WP_DEBUG ? true : false,
			'query_var'          => true,
			'rewrite'            => array( 'slug' => self::PREFIX . '_spend_rule' ),
			'capability_type'    => 'post',
			'map_meta_cap'       => true,
			'capabilities'       => self::rule_capabilities(),
			'has_archive'        => true,
			'hierarchical'       => false,
			'menu_position'      => null,
			'supports'           => array( 'title', 'editor', 'custom-fields' ),
		);

		register_post_type( self::PREFIX . '_spend_rule', $args );

		$this->logger->debug( 'Registered spend rules post type' );
	}

	/**
	 * Register Promotion Rules post type.
	 *
	 * @return void
	 */
	public function register_promotion_rules_post_type(): void {
		$labels = array(
			'name'                  => _x( 'Promotions', 'Post type general name', 'leat-crm' ),
			'singular_name'         => _x( 'Promotion', 'Post type singular name', 'leat-crm' ),
			'menu_name'             => _x( 'Promotions', 'Admin Menu text', 'leat-crm' ),
			'name_admin_bar'        => _x( 'Promotion', 'Add New on Toolbar', 'leat-crm' ),
			'add_new'               => __( 'Add New', 'leat-crm' ),
			'add_new_item'          => __( 'Add New Promotion', 'leat-crm' ),
			'new_item'              => __( 'New Promotion', 'leat-crm' ),
			'edit_item'             => __( 'Edit Promotion', 'leat-crm' ),
			'view_item'             => __( 'View Promotion', 'leat-crm' ),
			'all_items'             => __( 'All Promotions', 'leat-crm' ),
			'search_items'          => __( 'Search Promotions', 'leat-crm' ),
			'parent_item_colon'     => __( 'Parent Promotions:', 'leat-crm' ),
			'not_found'             => __( 'No promotions found.', 'leat-crm' ),
			'not_found_in_trash'    => __( 'No promotions found in Trash.', 'leat-crm' ),
			'featured_image'        => _x( 'Promotion Cover Image', 'Overrides the "Featured Image" phrase for this post type. Added in 4.3', 'leat-crm' ),
			'set_featured_image'    => _x( 'Set cover image', 'Overrides the "Set featured image" phrase for this post type. Added in 4.3', 'leat-crm' ),
			'remove_featured_image' => _x( 'Remove cover image', 'Overrides the "Remove featured image" phrase for this post type. Added in 4.3', 'leat-crm' ),
			'use_featured_image'    => _x( 'Use as cover image', 'Overrides the "Use as featured image" phrase for this post type. Added in 4.3', 'leat-crm' ),
			'archives'              => _x( 'Promotion archives', 'The post type archive label used in nav menus. Default "Post Archives". Added in 4.4', 'leat-crm' ),
			'insert_into_item'      => _x( 'Insert into promotion', 'Overrides the "Insert into post"/"Insert into page" phrase (used when inserting media into a post). Added in 4.4', 'leat-crm' ),
			'uploaded_to_this_item' => _x( 'Uploaded to this promotion', 'Overrides the "Uploaded to this post/page" phrase (used when viewing media attached to a post). Added in 4.4', 'leat-crm' ),
			'filter_items_list'     => _x( 'Filter promotions list', 'Screen reader text for the filter links heading on the post type listing screen. Default "Filter posts list"/"Filter pages list". Added in 4.4', 'leat-crm' ),
			'items_list_navigation' => _x( 'Promotions list navigation', 'Screen reader text for the pagination heading on the post type listing screen. Default "Posts list navigation"/"Pages list navigation". Added in 4.4', 'leat-crm' ),
			'items_list'            => _x( 'Promotions list', 'Screen reader text for the items list heading on the post type listing screen. Default "Posts list"/"Pages list". Added in 4.4', 'leat-crm' ),
		);

		$args = array(
			'labels'             => $labels,
			'public'             => true,
			'publicly_queryable' => true,
			'show_ui'            => true,
			'show_in_menu'       => defined( 'WP_DEBUG' ) && WP_DEBUG ? true : false,
			'query_var'          => true,
			'rewrite'            => array( 'slug' => self::PREFIX . '_promotion' ),
			'capability_type'    => 'post',
			'map_meta_cap'       => true,
			'capabilities'       => self::rule_capabilities(),
			'has_archive'        => true,
			'hierarchical'       => false,
			'menu_position'      => null,
			'supports'           => array( 'title', 'editor', 'custom-fields' ),
		);

		register_post_type( self::PREFIX . '_promotion_rule', $args );

		$this->logger->debug( 'Registered promotion rules post type' );
	}
}
