<?php
/**
 * Moves legacy gift card products onto the Leat gift card product type.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

use Leat\Admin\Admin;
use Leat\Domain\ValueObjects\GiftcardAmounts;
use Leat\Infrastructure\Constants\WCProducts;
use Leat\Infrastructure\WooCommerce\GiftcardProduct;

/**
 * Converts a simple or variable gift card product (a WooCommerce product with a Leat
 * program) to a Leat gift card product in place, and undoes it.
 *
 * A product is only converted when its current setup maps exactly onto the new
 * type, so every card it sells keeps its value; otherwise it is left alone with the
 * reason. Conversion keeps the product ID, URL, SKU, images, reviews and categories,
 * keeps variations in the database, and backs up what it overwrites, so undo puts
 * the product back as it was. Orders placed before the switch keep being valued
 * the legacy way: only lines added through the new product page carry a face value.
 *
 * Nothing converts on its own: the merchant converts from the Products list or a
 * product's edit screen, after seeing what changes for customers.
 */
class GiftcardProductConversion {

	/**
	 * Product meta: what the product was before conversion, for undo.
	 */
	public const BACKUP_META = '_leat_giftcard_converted_from';

	private const COUNTS_TRANSIENT     = 'leat_giftcard_conversion_counts';
	private const OFFER_DISMISS_OPTION = 'leat_giftcard_conversion_offer_dismissed';
	private const ACTION_CONVERT       = 'leat_giftcard_convert';
	private const ACTION_UNDO          = 'leat_giftcard_undo';
	private const ACTION_DISMISS_OFFER = 'leat_giftcard_conversion_offer_dismiss';

	/**
	 * Register hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'admin_post_' . self::ACTION_DISMISS_OFFER, array( $this, 'dismiss_offer' ) );
		// A duplicate is a new product, not a converted one: without this it would offer an Undo that empties it.
		add_filter( 'woocommerce_duplicate_product_exclude_meta', array( $this, 'exclude_meta_from_duplicates' ) );
		foreach ( array( 'save_post_product', 'woocommerce_update_product', 'woocommerce_new_product', 'woocommerce_update_product_variation', 'woocommerce_new_product_variation', 'activated_plugin', 'deactivated_plugin' ) as $hook ) {
			add_action( $hook, array( $this, 'forget_counts' ) );
		}
		add_action( 'admin_notices', array( $this, 'render_notices' ) );
		add_action( 'admin_post_' . self::ACTION_CONVERT, array( $this, 'handle_convert' ) );
		add_action( 'admin_post_' . self::ACTION_UNDO, array( $this, 'handle_undo' ) );
		add_filter( 'woocommerce_cart_item_data_to_validate', array( $this, 'keep_cart_lines' ), 10, 2 );
	}

	/**
	 * How many legacy gift card products can be converted and how many can't, cached until a product changes.
	 *
	 * @return int[] [eligible, blocked]
	 */
	private function counts(): array {
		$counts = get_transient( self::COUNTS_TRANSIENT );
		if ( is_array( $counts ) && 2 === count( $counts ) ) {
			return array_map( 'intval', $counts );
		}

		$counts = array( 0, 0 );
		foreach ( $this->legacy_product_ids() as $id ) {
			$preflight = $this->preflight( $id );
			if ( null !== $preflight ) {
				++$counts[ null !== $preflight['amounts'] ? 0 : 1 ];
			}
		}
		set_transient( self::COUNTS_TRANSIENT, $counts, 24 * HOUR_IN_SECONDS );

		return $counts;
	}

	/**
	 * Drop the cached counts (a product was saved, converted or restored).
	 *
	 * @return void
	 */
	public function forget_counts(): void {
		delete_transient( self::COUNTS_TRANSIENT );
	}

	/**
	 * Hide the Products list offer until the counts it shows change.
	 *
	 * @return void
	 */
	public function dismiss_offer(): void {
		if ( ! current_user_can( 'edit_products' ) ) {
			wp_die( esc_html__( 'You are not allowed to edit products.', 'leat-crm' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( self::ACTION_DISMISS_OFFER );

		list( $eligible, $blocked ) = $this->counts();
		update_option( self::OFFER_DISMISS_OPTION, "{$eligible}:{$blocked}", false );

		wp_safe_redirect( wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=product' ) );
		exit;
	}

	/**
	 * Keep conversion bookkeeping off duplicated products.
	 *
	 * @param array $meta_keys Meta keys WooCommerce leaves out of a duplicate.
	 * @return array
	 */
	public function exclude_meta_from_duplicates( $meta_keys ) {
		if ( ! is_array( $meta_keys ) ) {
			return $meta_keys;
		}

		$meta_keys[] = self::BACKUP_META;

		return $meta_keys;
	}

	/**
	 * Keep cart lines added before a product was converted.
	 *
	 * WooCommerce drops a cart line when its product's type changes. For a converted
	 * product, validate against the type it had, so a shopper mid-checkout keeps the
	 * card; the line is then bought and valued the legacy way.
	 *
	 * @param array       $data    Data WooCommerce hashes to detect a changed product.
	 * @param \WC_Product $product Product in the cart line.
	 * @return array
	 */
	public function keep_cart_lines( $data, $product ) {
		if ( is_array( $data ) && $product instanceof GiftcardProduct ) {
			$backup = $product->get_meta( self::BACKUP_META, true );
			if ( is_array( $backup ) && isset( $backup['type'] ) ) {
				$data['type'] = (string) $backup['type'];
			}
		}

		return $data;
	}

	/**
	 * Decide how a product's current setup maps onto the new type.
	 *
	 * Pure: takes the facts snapshot() gathers.
	 *
	 * @param array $facts Product facts (see snapshot()).
	 * @return array{amounts:GiftcardAmounts|null,reason:string} Amounts when convertible, else a reason.
	 */
	public static function decide( array $facts ): array {
		$no = static fn( string $reason ): array => array(
			'amounts' => null,
			'reason'  => $reason,
		);

		if ( '' === (string) ( $facts['program'] ?? '' ) ) {
			return $no( __( 'It is not linked to a Leat gift card program.', 'leat-crm' ) );
		}
		if ( ! empty( $facts['taxable_net_prices'] ) ) {
			return $no( __( 'Its prices are entered without tax while it is taxable, so the card value depends on the customer\'s tax rate.', 'leat-crm' ) );
		}

		// WPC Name Your Price lets the customer enter the amount, on simple and variable
		// product pages alike; that is not a fixed setup to map.
		if ( ! empty( $facts['wpc_driving'] ) ) {
			return $no( __( 'Its amount is entered by the customer through WPC Name Your Price.', 'leat-crm' ) );
		}

		$type = (string) ( $facts['type'] ?? '' );

		if ( 'simple' === $type ) {
			$delivery = self::delivery_problem( $facts );
			if ( null !== $delivery ) {
				return $no( $delivery );
			}

			// A customer-entered amount is valued at what was paid, which is exactly what the new type funds.
			$custom = GiftcardAmounts::from_array( $facts['custom_amount'] ?? null );
			if ( null !== $custom ) {
				return array(
					'amounts' => $custom,
					'reason'  => '',
				);
			}

			$regular = (int) ( $facts['regular'] ?? 0 );
			$sale    = (int) ( $facts['sale'] ?? 0 );
			// A sale price of 0 is a sale (a free card), not "no sale".
			$on_sale = isset( $facts['has_sale'] ) ? ! empty( $facts['has_sale'] ) && $sale < $regular : $sale > 0 && $sale < $regular;
			if ( $regular <= 0 ) {
				return $no( __( 'It has no price.', 'leat-crm' ) );
			}
			if ( ! empty( $facts['sale_scheduled'] ) ) {
				return $no( __( 'It has a scheduled sale.', 'leat-crm' ) );
			}
			if ( $on_sale ) {
				if ( $sale <= 0 ) {
					return $no( __( 'Its sale price is 0.', 'leat-crm' ) );
				}
				if ( empty( $facts['promotional'] ) ) {
					return $no( __( 'It is on sale, so the card value changes when the sale ends.', 'leat-crm' ) );
				}
				// Until the WPC migration has run, a simple gift card is funded with what was paid
				// while WPC Name Your Price is active, even when promotional.
				if ( ! empty( $facts['wpc_valuation'] ) ) {
					return $no( __( 'It is on sale while WPC Name Your Price is active, so its cards are funded with the sale price, which a Leat gift card can\'t match.', 'leat-crm' ) );
				}
				return array(
					'amounts' => GiftcardAmounts::fixed( $sale, $regular ),
					'reason'  => '',
				);
			}
			return array(
				'amounts' => GiftcardAmounts::fixed( $regular ),
				'reason'  => '',
			);
		}

		if ( 'variable' === $type ) {
			$variations = (array) ( $facts['variations'] ?? array() );
			if ( empty( $variations ) ) {
				return $no( __( 'It has no variations.', 'leat-crm' ) );
			}
			if ( 1 !== (int) ( $facts['variation_attributes'] ?? 0 ) ) {
				return $no( __( 'Its variations differ by more than their amount.', 'leat-crm' ) );
			}

			$amounts = array();
			foreach ( $variations as $variation ) {
				if ( 'publish' !== ( $variation['status'] ?? '' ) || (int) ( $variation['regular'] ?? 0 ) <= 0 ) {
					return $no( __( 'One of its variations is unpublished or has no price.', 'leat-crm' ) );
				}
				if ( empty( $variation['virtual'] ) ) {
					return $no( __( 'One of its variations is not virtual, so it may be shipped, and a Leat gift card is only sent by email.', 'leat-crm' ) );
				}
				if ( ! empty( $variation['downloads'] ) ) {
					return $no( __( 'One of its variations has downloadable files, which a Leat gift card does not deliver.', 'leat-crm' ) );
				}
				// The converted product is taxed with the parent's class, so a variation taxed differently would change.
				if ( ( $variation['tax_class'] ?? null ) !== ( $facts['tax_class'] ?? null ) ) {
					return $no( __( 'One of its variations uses a different tax class.', 'leat-crm' ) );
				}
				// Stock is kept on the product, not per amount, so a limited or sold-out amount would become unlimited.
				if ( ! empty( $variation['own_stock'] ) ) {
					return $no( __( 'One of its variations has its own stock, or is out of stock or on backorder.', 'leat-crm' ) );
				}
				if ( ! empty( $variation['has_sale'] ) || (int) ( $variation['sale'] ?? 0 ) > 0 ) {
					return $no( __( 'One of its variations is on sale.', 'leat-crm' ) );
				}
				// Orders would lose the per-amount SKU (which accounting and stock systems match on), image and description.
				if ( ! empty( $variation['own_data'] ) ) {
					return $no( __( 'One of its variations has its own SKU, barcode, image or description, which a Leat gift card can\'t keep per amount.', 'leat-crm' ) );
				}
				$amounts[] = (int) $variation['regular'];
			}
			if ( count( array_unique( $amounts ) ) !== count( $amounts ) ) {
				return $no( __( 'Two of its variations have the same price.', 'leat-crm' ) );
			}

			return array(
				'amounts' => GiftcardAmounts::presets( $amounts ),
				'reason'  => '',
			);
		}

		return $no( __( 'Only simple and variable products can be converted.', 'leat-crm' ) );
	}

	/**
	 * Why a simple product is not delivered like a Leat gift card (by email only), or null.
	 *
	 * @param array $facts Product facts with `virtual` and `downloads`.
	 * @return string|null
	 */
	private static function delivery_problem( array $facts ): ?string {
		if ( empty( $facts['virtual'] ) ) {
			return __( 'It is not virtual, so it may be shipped, and a Leat gift card is only sent by email.', 'leat-crm' );
		}
		if ( ! empty( $facts['downloads'] ) ) {
			return __( 'It has downloadable files, which a Leat gift card does not deliver.', 'leat-crm' );
		}
		return null;
	}

	/**
	 * The facts decide() needs about a product.
	 *
	 * @param \WC_Product $product Product.
	 * @return array
	 */
	public static function snapshot( $product ): array {
		$cents = static fn( $price ): int => '' === (string) $price ? 0 : GiftcardAmountCalculator::to_cents( (float) $price );

		$custom_amount = CustomAmountService::amounts_for( $product );

		$facts = array(
			'type'               => $product->get_type(),
			'program'            => (string) $product->get_meta( '_leat_giftcard_program_uuid', true ),
			'promotional'        => 'yes' === $product->get_meta( '_leat_giftcard_use_regular_price', true ),
			'regular'            => $cents( $product->get_regular_price( 'edit' ) ),
			'sale'               => $cents( $product->get_sale_price( 'edit' ) ),
			'has_sale'           => '' !== (string) $product->get_sale_price( 'edit' ),
			'sale_scheduled'     => null !== $product->get_date_on_sale_from( 'edit' ) || null !== $product->get_date_on_sale_to( 'edit' ),
			// Only a problem when a rate can actually apply: then the legacy card value varies with the customer's tax rate.
			'taxable_net_prices' => wc_tax_enabled() && ! wc_prices_include_tax() && 'taxable' === $product->get_tax_status( 'edit' )
				&& ! empty( \WC_Tax::get_rates_for_tax_class( $product->get_tax_class( 'edit' ) ) ),
			'wpc_valuation'      => WpcMigration::is_pending(),
			// What the storefront does, not what the product meta says: WPC decides per product.
			'wpc_driving'        => self::wpc_drives_amount( $product ),
			'virtual'            => $product->get_virtual( 'edit' ),
			'downloads'          => $product->get_downloadable( 'edit' ) && ! empty( $product->get_downloads( 'edit' ) ),
			'tax_class'          => $product->get_tax_class(),
			'custom_amount'      => null !== $custom_amount ? $custom_amount->to_array() : null,
		);

		if ( $product->is_type( 'variable' ) ) {
			$facts['variation_attributes'] = count( array_filter( $product->get_attributes(), static fn( $attribute ) => is_object( $attribute ) && $attribute->get_variation() ) );
			$facts['variations']           = array();
			foreach ( $product->get_children() as $child_id ) {
				$variation = wc_get_product( $child_id );
				if ( ! $variation ) {
					continue;
				}
				$facts['variations'][] = array(
					'status'    => $variation->get_status( 'edit' ),
					'regular'   => $cents( $variation->get_regular_price( 'edit' ) ),
					'sale'      => $cents( $variation->get_sale_price( 'edit' ) ),
					'has_sale'  => '' !== (string) $variation->get_sale_price( 'edit' ),
					'virtual'   => $variation->get_virtual( 'edit' ),
					'downloads' => $variation->get_downloadable( 'edit' ) && ! empty( $variation->get_downloads( 'edit' ) ),
					// Resolves "same as parent".
					'tax_class' => $variation->get_tax_class(),
					'own_stock' => true === $variation->get_manage_stock( 'edit' ) || 'instock' !== $variation->get_stock_status( 'edit' ),
					// A Leat gift card has one SKU, barcode, image and description for all its amounts.
					'own_data'  => '' !== (string) $variation->get_sku( 'edit' )
						|| ( method_exists( $variation, 'get_global_unique_id' ) && '' !== (string) $variation->get_global_unique_id( 'edit' ) )
						|| (int) $variation->get_image_id( 'edit' ) > 0
						|| '' !== trim( (string) $variation->get_description( 'edit' ) ),
				);
			}
		}

		return $facts;
	}

	/**
	 * Whether WPC Name Your Price lets the customer enter this product's amount.
	 *
	 * @param \WC_Product $product Product.
	 * @return bool
	 */
	private static function wpc_drives_amount( $product ): bool {
		if ( ! class_exists( 'WPCleverWoonp' ) && ! class_exists( 'WoonpCore' ) ) {
			return false;
		}

		// A WPC version without this check: assume it drives the amount rather than risk converting a customer-priced card.
		if ( ! is_callable( array( 'WoonpCore', 'is_valid_product' ) ) ) {
			return true;
		}

		return (bool) call_user_func( array( 'WoonpCore', 'is_valid_product' ), $product );
	}

	/**
	 * Whether a product is a legacy gift card product and how it would convert.
	 *
	 * @param int $product_id Product ID.
	 * @return array{amounts:GiftcardAmounts|null,reason:string}|null Null when not a legacy gift card product.
	 */
	public function preflight( int $product_id ): ?array {
		$product = wc_get_product( $product_id );
		if ( ! $product || $product instanceof GiftcardProduct || ! $product->get_meta( '_leat_giftcard_program_uuid', true ) ) {
			return null;
		}

		return self::decide( self::snapshot( $product ) );
	}

	/**
	 * Convert a product in place.
	 *
	 * @param int $product_id Product ID.
	 * @return true|\WP_Error
	 */
	public function convert( int $product_id ) {
		$preflight = $this->preflight( $product_id );
		if ( null === $preflight || null === $preflight['amounts'] ) {
			return new \WP_Error( 'leat_giftcard_not_convertible', null === $preflight ? __( 'This is not a gift card product.', 'leat-crm' ) : $preflight['reason'] );
		}

		$old = wc_get_product( $product_id );
		if ( ! $old ) {
			return new \WP_Error( 'leat_giftcard_not_convertible', __( 'This is not a gift card product.', 'leat-crm' ) );
		}

		$backup = array(
			'type'              => $old->get_type(),
			'regular_price'     => $old->get_regular_price( 'edit' ),
			'sale_price'        => $old->get_sale_price( 'edit' ),
			// What it sold at: a scheduled sale may not have been running.
			'price'             => $old->get_price( 'edit' ),
			'virtual'           => $old->get_virtual( 'edit' ),
			'downloadable'      => $old->get_downloadable( 'edit' ),
			'use_regular_price' => (string) $old->get_meta( '_leat_giftcard_use_regular_price', true ),
			'converted_at'      => time(),
			// What it was converted to: lines from before keep selling on the old terms only while this holds.
			'amounts'           => $preflight['amounts']->to_array(),
		);

		// Loads the same post as the new type; saving writes the type term, keeps the
		// variations (see GiftcardProductType::keep_variations()) and clears caches.
		$product = new GiftcardProduct( $product_id );
		GiftcardProductType::apply_amounts( $product, $preflight['amounts'] );
		$product->update_meta_data( self::BACKUP_META, $backup );
		$product->save();
		$this->forget_counts();

		return true;
	}

	/**
	 * What a converted simple product sold at just before its conversion, as the store enters prices.
	 *
	 * @param array $backup What the product was before (BACKUP_META).
	 * @return float|null Null when it had no price above zero.
	 */
	public static function price_before( array $backup ): ?float {
		$price = (string) ( $backup['price'] ?? '' );
		if ( '' === $price ) {
			// Converted before the backup recorded the price.
			$regular = (string) ( $backup['regular_price'] ?? '' );
			$sale    = (string) ( $backup['sale_price'] ?? '' );
			$price   = '' !== $sale && (float) $sale < (float) $regular ? $sale : $regular;
		}

		return (float) $price > 0 ? (float) $price : null;
	}

	/**
	 * Put a converted product back as it was before conversion.
	 *
	 * @param int $product_id Product ID.
	 * @return true|\WP_Error
	 */
	public function undo( int $product_id ) {
		$backup = get_post_meta( $product_id, self::BACKUP_META, true );
		$type   = is_array( $backup ) ? ( $backup['type'] ?? '' ) : '';
		if ( ! in_array( $type, array( 'simple', 'variable' ), true ) || WCProducts::GIFTCARD_TYPE !== \WC_Product_Factory::get_product_type( $product_id ) ) {
			return new \WP_Error( 'leat_giftcard_not_converted', __( 'This product was not converted, so there is nothing to undo.', 'leat-crm' ) );
		}

		$product = 'variable' === $type ? new \WC_Product_Variable( $product_id ) : new \WC_Product_Simple( $product_id );
		$product->set_regular_price( (string) $backup['regular_price'] );
		$product->set_sale_price( (string) $backup['sale_price'] );
		$product->set_price( '' !== (string) $backup['sale_price'] ? (string) $backup['sale_price'] : (string) $backup['regular_price'] );
		$product->set_virtual( (bool) $backup['virtual'] );
		$product->set_downloadable( (bool) $backup['downloadable'] );
		$product->update_meta_data( '_leat_giftcard_use_regular_price', (string) $backup['use_regular_price'] );
		$product->delete_meta_data( GiftcardAmounts::META_KEY );
		$product->delete_meta_data( self::BACKUP_META );
		$product->save();

		if ( 'variable' === $type ) {
			\WC_Product_Variable::sync( $product_id );
		}
		$this->forget_counts();

		return true;
	}

	/**
	 * IDs of legacy gift card products (simple or variable with a Leat program).
	 *
	 * @return int[]
	 */
	public function legacy_product_ids(): array {
		// Not wc_get_products(): it ignores meta_query and would return the whole catalog.
		$ids = get_posts(
			array(
				'post_type'      => 'product',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Admin-only; gift card products are few.
					array(
						'key'     => '_leat_giftcard_program_uuid',
						'value'   => '',
						'compare' => '!=',
					),
				),
			)
		);

		return array_values(
			array_filter(
				array_map( 'intval', $ids ),
				static fn( int $id ): bool => in_array( \WC_Product_Factory::get_product_type( $id ), array( 'simple', 'variable' ), true )
			)
		);
	}

	/**
	 * Admin notices: the store-wide offer on the products list, per product on its edit screen.
	 *
	 * @return void
	 */
	public function render_notices(): void {
		if ( ! current_user_can( 'edit_products' ) || ! function_exists( 'get_current_screen' ) ) {
			return;
		}

		$screen = get_current_screen();
		$this->render_result();

		if ( $screen && 'edit-product' === $screen->id ) {
			list( $eligible, $blocked ) = $this->counts();
			if ( ( 0 === $eligible && 0 === $blocked ) || get_option( self::OFFER_DISMISS_OPTION ) === "{$eligible}:{$blocked}" ) {
				return;
			}

			echo '<div class="notice notice-info"><p><strong>' . esc_html__( 'Leat gift cards have their own product type now.', 'leat-crm' ) . '</strong> ';
			echo esc_html__( 'Customers choose the amount and who each card is for on the product page, and one order can send cards to different people at different times. Converting keeps the product ID, URL, card values and past orders, and can be undone per product.', 'leat-crm' ) . '</p>';
			$this->render_changes();
			echo '<p>';
			if ( $eligible > 0 ) {
				$this->render_button(
					self::ACTION_CONVERT,
					'all',
					sprintf(
						/* translators: %d: number of products */
						_n( 'Convert %d gift card product', 'Convert %d gift card products', $eligible, 'leat-crm' ),
						$eligible
					),
					true
				);
			}
			if ( $blocked > 0 ) {
				echo ' ' . esc_html(
					sprintf(
						/* translators: %d: number of products */
						_n( '%d gift card product needs to be set up by hand; its edit screen says why.', '%d gift card products need to be set up by hand; their edit screens say why.', $blocked, 'leat-crm' ),
						$blocked
					)
				);
			}
			echo ' <a href="' . esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION_DISMISS_OFFER ), self::ACTION_DISMISS_OFFER ) ) . '">' . esc_html__( 'Dismiss', 'leat-crm' ) . '</a>';
			echo '</p></div>';
			return;
		}

		if ( ! $screen || 'product' !== $screen->id ) {
			return;
		}

		global $post;
		$product_id = $post ? (int) $post->ID : 0;
		if ( ! $product_id ) {
			return;
		}

		$backup = get_post_meta( $product_id, self::BACKUP_META, true );
		if ( is_array( $backup ) && WCProducts::GIFTCARD_TYPE === \WC_Product_Factory::get_product_type( $product_id ) ) {
			echo '<div class="notice notice-info"><p>' . esc_html(
				sprintf(
					/* translators: 1: previous product type, 2: date */
					__( 'This gift card was converted from a %1$s product on %2$s.', 'leat-crm' ),
					(string) $backup['type'],
					wp_date( get_option( 'date_format' ), (int) $backup['converted_at'] )
				)
			) . ' ';
			$this->render_button( self::ACTION_UNDO, (string) $product_id, __( 'Undo conversion', 'leat-crm' ), false );
			echo '</p></div>';
			return;
		}

		$preflight = $this->preflight( $product_id );
		if ( null === $preflight ) {
			return;
		}

		echo '<div class="notice notice-info"><p>';
		if ( null !== $preflight['amounts'] ) {
			echo esc_html__( 'This gift card can move to the Leat gift card product type: customers then choose the amount and recipient on this page. Card values, the URL and past orders stay the same, and you can undo it.', 'leat-crm' ) . '</p>';
			$this->render_changes();
			echo '<p>';
			$this->render_button( self::ACTION_CONVERT, (string) $product_id, __( 'Convert', 'leat-crm' ), true );
		} else {
			echo esc_html__( 'This gift card can\'t be converted to the Leat gift card product type:', 'leat-crm' ) . ' ' . esc_html( $preflight['reason'] ) . ' ' . esc_html__( 'You can create a Leat gift card product and set its amounts by hand.', 'leat-crm' );
		}
		echo '</p></div>';
	}

	/**
	 * What converting changes for customers, shown before the merchant converts.
	 *
	 * @return void
	 */
	private function render_changes(): void {
		$changes = array(
			__( 'Customers enter the amount, recipient, message and delivery date on the product page instead of at checkout. Cards added without the product page, such as through an add-to-cart link, still use the checkout recipient fields.', 'leat-crm' ),
			__( 'Coupons no longer discount the gift card.', 'leat-crm' ),
			__( 'VAT-exempt customers pay the full amount they choose, not the price without tax.', 'leat-crm' ),
			__( 'Shop and category pages link to the product page instead of adding the card to the cart.', 'leat-crm' ),
			__( 'Apple Pay and Google Pay express buttons from the Stripe and WooPayments plugins are hidden on the product page and whenever a gift card is in the cart.', 'leat-crm' ),
			__( 'Google for WooCommerce no longer syncs the product to Google Merchant Center.', 'leat-crm' ),
		);

		echo '<p>' . esc_html__( 'What changes for your customers:', 'leat-crm' ) . '</p><ul style="list-style:disc;margin-left:2em">';
		foreach ( $changes as $change ) {
			echo '<li>' . esc_html( $change ) . '</li>';
		}
		echo '</ul><p><a href="' . esc_url( Admin::docs_url( 'gift-cards#moving-existing-gift-card-products' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Read more about converting gift card products', 'leat-crm' ) . '</a></p>';
	}

	/**
	 * Convert one product, or every eligible one.
	 *
	 * @return void
	 */
	public function handle_convert(): void {
		$target = $this->verify_request( self::ACTION_CONVERT );
		$ids    = 'all' === $target ? $this->legacy_product_ids() : array( (int) $target );

		$converted = 0;
		$failed    = 0;
		foreach ( $ids as $id ) {
			$result = $this->convert( $id );
			true === $result ? ++$converted : ++$failed;
		}

		$this->redirect( 'converted', $converted, 'all' === $target ? 0 : $failed );
	}

	/**
	 * Undo one product's conversion.
	 *
	 * @return void
	 */
	public function handle_undo(): void {
		$result = $this->undo( (int) $this->verify_request( self::ACTION_UNDO ) );
		$this->redirect( 'undone', true === $result ? 1 : 0, true === $result ? 0 : 1 );
	}

	/**
	 * Check capability and nonce; return the posted target.
	 *
	 * @param string $action Action name.
	 * @return string
	 */
	private function verify_request( string $action ): string {
		if ( ! current_user_can( 'edit_products' ) ) {
			wp_die( esc_html__( 'You are not allowed to edit products.', 'leat-crm' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );

		return isset( $_POST['target'] ) ? sanitize_text_field( wp_unslash( $_POST['target'] ) ) : '';
	}

	/**
	 * Back to where the admin came from, with the outcome.
	 *
	 * @param string $what   'converted' or 'undone'.
	 * @param int    $done   How many succeeded.
	 * @param int    $failed How many failed.
	 * @return void
	 */
	private function redirect( string $what, int $done, int $failed ): void {
		wp_safe_redirect(
			add_query_arg(
				array(
					'leat_giftcard_' . $what => $done,
					'leat_giftcard_failed'   => $failed,
				),
				wp_get_referer() ? wp_get_referer() : admin_url( 'edit.php?post_type=product' )
			)
		);
		exit;
	}

	/**
	 * A one-button form posting to admin-post.php.
	 *
	 * @param string $action  Action name.
	 * @param string $target  Product ID or 'all'.
	 * @param string $label   Button label.
	 * @param bool   $primary Primary button style.
	 * @return void
	 */
	private function render_button( string $action, string $target, string $label, bool $primary ): void {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="display:inline">';
		wp_nonce_field( $action );
		echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '" />';
		echo '<input type="hidden" name="target" value="' . esc_attr( $target ) . '" />';
		echo '<button type="submit" class="button' . ( $primary ? ' button-primary' : '' ) . '">' . esc_html( $label ) . '</button>';
		echo '</form>';
	}

	/**
	 * Report the outcome of the last action.
	 *
	 * @return void
	 */
	private function render_result(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Display-only counts from our own redirect.
		$converted = isset( $_GET['leat_giftcard_converted'] ) ? absint( $_GET['leat_giftcard_converted'] ) : null;
		$undone    = isset( $_GET['leat_giftcard_undone'] ) ? absint( $_GET['leat_giftcard_undone'] ) : null;
		$failed    = isset( $_GET['leat_giftcard_failed'] ) ? absint( $_GET['leat_giftcard_failed'] ) : 0;
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( null !== $converted ) {
			$message = sprintf(
				/* translators: %d: number of products */
				_n( '%d gift card product converted.', '%d gift card products converted.', $converted, 'leat-crm' ),
				$converted
			);
		} elseif ( null !== $undone ) {
			$message = $undone ? __( 'Conversion undone.', 'leat-crm' ) : '';
		} else {
			return;
		}

		if ( $failed > 0 ) {
			$message .= ' ' . __( 'The product could not be changed; its edit screen says why.', 'leat-crm' );
		}

		echo '<div class="notice ' . ( $failed > 0 ? 'notice-warning' : 'notice-success' ) . ' is-dismissible"><p>' . esc_html( trim( $message ) ) . '</p></div>';
	}
}
