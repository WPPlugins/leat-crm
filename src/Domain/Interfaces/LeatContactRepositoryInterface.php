<?php

namespace Leat\Domain\Interfaces;

/**
 * Interface LeatContactRepositoryInterface
 *
 * Interface for Leat contact repository implementations.
 *
 * @package Leat\Domain\Interfaces
 */
interface LeatContactRepositoryInterface {

	/**
	 * Get a contact by WordPress user ID.
	 *
	 * @param  string $wp_user_id The WordPress user ID.
	 * @param  bool   $create     Whether to create the contact if not found.
	 * @return array|null
	 */
	public function get_by_wp_id( string $wp_user_id, bool $create = true ): ?array;

	/**
	 * Get a contact by email.
	 *
	 * @param  string $email The contact's email address.
	 * @return array|null
	 */
	public function get_by_email( string $email ): ?array;

	/**
	 * Get a contact by UUID.
	 *
	 * @param  string $uuid The contact UUID.
	 * @return array|null
	 */
	public function get_by_uuid( string $uuid ): ?array;

	/**
	 * Create a contact by email.
	 *
	 * @param  string $email The contact email.
	 * @return array|null
	 * @throws \Exception If the contact creation fails.
	 */
	public function create( string $email ): ?array;

	/**
	 * Find or create a contact by email.
	 *
	 * @param  string $email The contact email.
	 * @return array|null
	 * @throws \Exception If the contact creation fails.
	 */
	public function find_or_create( string $email ): ?array;

	/**
	 * Update a contact.
	 *
	 * @param  string $id         The contact ID.
	 * @param  array  $attributes The contact attributes.
	 * @return array|null
	 * @throws \Exception If the contact update fails.
	 */
	public function update( string $id, array $attributes ): ?array;

	/**
	 * Find or create WordPress user by contact UUID.
	 *
	 * @param  string $uuid              The contact UUID.
	 * @param  bool   $send_notification Whether to send notification emails.
	 * @return \WP_User|null
	 * @throws \Exception If user creation fails.
	 */
	public function find_or_create_wp_user_by_uuid( string $uuid, bool $send_notification = false ): ?\WP_User;

	/**
	 * Get contact UUID by WordPress user ID.
	 *
	 * @param  int  $wp_id  WordPress user ID.
	 * @param  bool $create Whether to create the contact if not found.
	 * @return string|null
	 */
	public function get_uuid_by_wp_id( $wp_id, $create = false ): ?string;

	/**
	 * Ensure custom attributes exist in Leat.
	 *
	 * @return void
	 */
	public function ensure_custom_attributes_exist(): void;

	/**
	 * Update contact with user attributes.
	 *
	 * @param  string $uuid    Contact UUID.
	 * @param  int    $user_id WordPress user ID.
	 * @return bool
	 */
	public function update_with_user_attributes( string $uuid, int $user_id ): bool;

	/**
	 * Update contact with guest attributes from order.
	 *
	 * @param  string    $uuid  Contact UUID.
	 * @param  \WC_Order $order Order object.
	 * @return bool
	 */
	public function update_with_guest_attributes( string $uuid, \WC_Order $order ): bool;

	/**
	 * Update contact with basic attributes from order.
	 *
	 * @param  string    $uuid     Contact UUID.
	 * @param  \WC_Order $order    Order object.
	 * @param  bool      $is_guest Whether this is a guest order.
	 * @return bool
	 */
	public function update_with_basic_attributes_from_order( string $uuid, \WC_Order $order, bool $is_guest ): bool;
}
