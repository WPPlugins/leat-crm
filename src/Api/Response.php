<?php
/**
 * Leat API response envelope.
 *
 * @package Leat
 */

namespace Leat\Api;

/**
 * Holds the data and metadata returned by Leat.
 */
class Response {

	/**
	 * Response data.
	 *
	 * @var mixed
	 */
	private $data;

	/**
	 * Response metadata.
	 *
	 * @var mixed
	 */
	private $meta;

	/**
	 * Create a response.
	 *
	 * @param mixed $data Response data.
	 * @param mixed $meta Response metadata.
	 */
	public function __construct( $data, $meta = array() ) {
		$this->data = $data;
		$this->meta = $meta;
	}

	/**
	 * Get response data.
	 *
	 * @return mixed
	 */
	public function get_data() {
		return $this->data;
	}

	/**
	 * Get response data, but only when it is an array.
	 *
	 * A 2xx response may legitimately carry a null or scalar `data` property, so
	 * callers that feed the payload into an `array`-typed formatter or normalizer
	 * must use this instead of get_data(): passing null to those would raise a
	 * TypeError, which is an \Error and escapes the repositories' catch blocks.
	 *
	 * @return array|null The data when it is an array, otherwise null.
	 */
	public function get_array_data(): ?array {
		return is_array( $this->data ) ? $this->data : null;
	}

	/**
	 * Get response data that must be a list, such as every promotion or program.
	 *
	 * A 2xx whose `data` is null or a scalar says nothing about what Leat holds, so a
	 * caller must not read it as an empty list: stored items synced from that list
	 * would be deleted (#338).
	 *
	 * @return array The data.
	 * @throws ApiException When the data is not an array.
	 */
	public function get_list_data(): array {
		if ( ! is_array( $this->data ) ) {
			throw new ApiException( 'Leat API returned no list in the data property.' );
		}

		return $this->data;
	}

	/**
	 * Get response metadata.
	 *
	 * @return mixed
	 */
	public function get_meta() {
		return $this->meta;
	}
}
