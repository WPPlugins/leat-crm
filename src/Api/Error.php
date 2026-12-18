<?php
/**
 * Structured Leat field error.
 *
 * @package Leat
 */

namespace Leat\Api;

/**
 * One field and its error messages.
 */
class Error implements \JsonSerializable {

	/**
	 * Field key.
	 *
	 * @var string
	 */
	private $key;

	/**
	 * Error messages.
	 *
	 * @var array
	 */
	private $errors;

	/**
	 * Create a field error.
	 *
	 * @param string       $key    Field key.
	 * @param string|array $errors Error message or messages.
	 */
	public function __construct( string $key, $errors ) {
		$this->key    = $key;
		$this->errors = is_array( $errors ) ? $errors : array( (string) $errors );
	}

	/**
	 * Get the field key.
	 *
	 * @return string
	 */
	public function get_key(): string {
		return $this->key;
	}

	/**
	 * Get the error messages.
	 *
	 * @return array
	 */
	public function get_errors(): array {
		return $this->errors;
	}

	/**
	 * Serialize the error.
	 *
	 * @return array
	 */
	public function jsonSerialize(): array {
		return array(
			'key'    => $this->key,
			'errors' => $this->errors,
		);
	}
}
