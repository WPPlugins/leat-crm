<?php
/**
 * Structured Leat error collection.
 *
 * @package Leat
 */

namespace Leat\Api;

/**
 * Collection of field errors keyed by field name.
 */
class ErrorBag implements \JsonSerializable {

	/**
	 * Errors keyed by field.
	 *
	 * @var array<string, Error>
	 */
	private $errors = array();

	/**
	 * Create an error bag.
	 *
	 * @param array $errors Raw errors keyed by field name.
	 */
	public function __construct( array $errors ) {
		foreach ( $errors as $key => $messages ) {
			$this->errors[ (string) $key ] = new Error( (string) $key, $messages );
		}
	}

	/**
	 * Get the first error.
	 *
	 * @return Error|null
	 */
	public function first(): ?Error {
		$first = reset( $this->errors );
		return false === $first ? null : $first;
	}

	/**
	 * Get all errors.
	 *
	 * @return array<string, Error>
	 */
	public function all(): array {
		return $this->errors;
	}

	/**
	 * Get an error for a field.
	 *
	 * @param string $key Field key.
	 * @return Error|null
	 */
	public function get( string $key ): ?Error {
		return $this->errors[ $key ] ?? null;
	}

	/**
	 * Serialize the error bag.
	 *
	 * @return array<string, Error>
	 */
	public function jsonSerialize(): array {
		return $this->errors;
	}
}
