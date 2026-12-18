<?php
/**
 * Keeps a failed coupon insert from writing its meta onto another post.
 *
 * @package Leat\Infrastructure\Services
 */

namespace Leat\Infrastructure\Services;

/**
 * Blocks the meta writes WooCommerce makes after a failed coupon insert.
 *
 * WooCommerce doesn't stop when wp_insert_post() fails. It passes the WP_Error
 * to set_id(), which absint()s it to 1, and then adds, overwrites and deletes
 * the coupon's meta on post 1, which is usually a real post, page or coupon.
 * While the guard is attached, any meta write to the coupon's id is refused
 * unless that id is a coupon WordPress actually inserted during the save.
 *
 * @package Leat\Infrastructure\Services
 */
class CouponInsertMetaGuard {

	/**
	 * Short-circuit filters for post meta writes.
	 */
	private const META_WRITE_FILTERS = array(
		'add_post_metadata',
		'update_post_metadata',
		'delete_post_metadata',
	);

	/**
	 * The coupon being saved.
	 *
	 * @var \WC_Coupon
	 */
	private $coupon;

	/**
	 * Ids of the coupons WordPress inserted while the guard was attached.
	 *
	 * @var array<int, true>
	 */
	private $inserted_coupon_ids = array();

	/**
	 * Constructor.
	 *
	 * @param \WC_Coupon $coupon The coupon being saved.
	 */
	public function __construct( $coupon ) {
		$this->coupon = $coupon;
	}

	/**
	 * Save a new coupon without letting a failed insert write meta elsewhere.
	 *
	 * @param \WC_Coupon $coupon The new coupon.
	 * @return int The id save() reported. Still 1 after a failed insert.
	 */
	public static function save( $coupon ): int {
		// Only an insert can fail this way; updating an existing coupon is left alone.
		if ( (int) $coupon->get_id() > 0 ) {
			return (int) $coupon->save();
		}

		$guard = new self( $coupon );
		$guard->attach();

		try {
			return (int) $coupon->save();
		} finally {
			$guard->detach();
		}
	}

	/**
	 * Start watching inserts and meta writes.
	 *
	 * @return void
	 */
	public function attach(): void {
		add_action( 'wp_insert_post', array( $this, 'record_insert' ), 10, 3 );

		foreach ( self::META_WRITE_FILTERS as $filter ) {
			add_filter( $filter, array( $this, 'block_stray_meta_write' ), PHP_INT_MAX, 2 );
		}
	}

	/**
	 * Stop watching inserts and meta writes.
	 *
	 * @return void
	 */
	public function detach(): void {
		remove_action( 'wp_insert_post', array( $this, 'record_insert' ), 10 );

		foreach ( self::META_WRITE_FILTERS as $filter ) {
			remove_filter( $filter, array( $this, 'block_stray_meta_write' ), PHP_INT_MAX );
		}
	}

	/**
	 * Remember a coupon WordPress inserted.
	 *
	 * The action only fires after a successful insert.
	 *
	 * @param int   $post_id The inserted post id.
	 * @param mixed $post    The inserted post.
	 * @param bool  $update  Whether an existing post was updated.
	 * @return void
	 */
	public function record_insert( $post_id, $post, $update ): void {
		if ( ! $update && is_object( $post ) && isset( $post->post_type ) && 'shop_coupon' === $post->post_type ) {
			$this->inserted_coupon_ids[ (int) $post_id ] = true;
		}
	}

	/**
	 * Refuse a meta write to the coupon's id when no coupon was inserted there.
	 *
	 * @param mixed $check     Null, or the short-circuit value of an earlier filter.
	 * @param int   $object_id The post the meta is written to.
	 * @return mixed False to refuse the write, otherwise $check unchanged.
	 */
	public function block_stray_meta_write( $check, $object_id ) {
		$coupon_id = (int) $this->coupon->get_id();

		if ( $coupon_id > 0 && (int) $object_id === $coupon_id && ! isset( $this->inserted_coupon_ids[ $coupon_id ] ) ) {
			return false;
		}

		return $check;
	}
}
