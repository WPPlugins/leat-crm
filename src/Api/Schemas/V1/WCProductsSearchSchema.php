<?php

namespace Leat\Api\Schemas\V1;

use Leat\Api\Schemas\V1\AbstractSchema;

class WCProductsSearchSchema extends AbstractSchema {

	protected $title = 'wc-products';
	const IDENTIFIER = 'wc-products';

	public function get_properties() {
		return [
			'id'    => [
				'description' => __( 'Unique identifier for the product or variation', 'leat-crm' ),
				'type'        => 'integer',
			],
			'title' => [
				'description' => __( 'Title of the product or variation', 'leat-crm' ),
				'type'        => 'string',
			],
		];
	}

	/**
	 * Get the item response
	 *
	 * @param  \WC_Product $product_object
	 * @return array
	 */
	public function get_item_response( $product_object ) {
		$formatted_name = $product_object->get_formatted_name();

		if ( ! wc_products_array_filter_readable( $product_object ) ) {
			return [];
		}

		$is_variable = $product_object->is_type( 'variable' );
		$is_simple   = $product_object->is_type( 'simple' );
		$is_child    = $product_object->is_type( 'variation' );
		$parent_id   = $product_object->is_type( 'variation' ) ? $product_object->get_parent_id() : null;

		return [
			'id'          => $product_object->get_id(),
			'title'       => $formatted_name,
			'is_variable' => $is_variable,
			'is_simple'   => $is_simple,
			'is_child'    => $is_child,
			'parent_id'   => $parent_id,
		];
	}
}
