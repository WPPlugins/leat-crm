<?php

namespace Leat\Domain\Services;

use Leat\Infrastructure\Repositories\LeatContactRepository;
use Leat\Utils\Logger;

/**
 * Service for handling contact operations.
 *
 * This service provides a layer between the application and the contact repository,
 * handling business logic related to contacts.
 */
class ContactService {

	/**
	 * Contact repository instance.
	 *
	 * @var LeatContactRepository
	 */
	private $leat_contact_repository;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Constructor.
	 *
	 * @param LeatContactRepository $leat_contact_repository Contact repository instance.
	 * @param Logger                $logger                  Logger instance.
	 */
	public function __construct(
		LeatContactRepository $leat_contact_repository,
		Logger $logger
	) {
		$this->leat_contact_repository = $leat_contact_repository;
		$this->logger                  = $logger;
	}

	/**
	 * Get a contact by WordPress user ID.
	 *
	 * @param  string $wp_user_id The WordPress user ID.
	 * @param  bool   $create     Whether to create the contact if not found.
	 * @return array|null
	 */
	public function get_contact_by_wp_id( string $wp_user_id, bool $create = true ): ?array {
		return $this->leat_contact_repository->get_by_wp_id( $wp_user_id, $create );
	}

	/**
	 * Get a contact by email.
	 *
	 * @param  string $email The contact's email address.
	 * @return array|null
	 */
	public function get_contact_by_email( string $email ): ?array {
		return $this->repository->get_by_email( $email );
	}

	/**
	 * Get a contact by UUID.
	 *
	 * @param  string $uuid The contact UUID.
	 * @return array|null
	 */
	public function get_contact_by_uuid( string $uuid ): ?array {
		return $this->repository->get_by_uuid( $uuid );
	}

	/**
	 * Find or create a contact by email.
	 *
	 * @param  string $email The contact email.
	 * @return array|null
	 * @throws \Exception If the contact creation fails.
	 */
	public function find_or_create_contact( string $email ): ?array {
		return $this->repository->find_or_create( $email );
	}

	/**
	 * Update a contact.
	 *
	 * @param  string $id         The contact ID.
	 * @param  array  $attributes The contact attributes.
	 * @return array|null
	 * @throws \Exception If the contact update fails.
	 */
	public function update_contact( string $id, array $attributes ): ?array {
		return $this->repository->update( $id, $attributes );
	}

	/**
	 * Find or create WordPress user by contact UUID.
	 *
	 * @param  string $uuid              The contact UUID.
	 * @param  bool   $send_notification Whether to send notification emails.
	 * @return \WP_User|null
	 * @throws \Exception If user creation fails.
	 */
	public function find_or_create_wp_user_by_uuid( string $uuid, bool $send_notification = false ): ?\WP_User {
		return $this->repository->find_or_create_wp_user_by_uuid( $uuid, $send_notification );
	}

	/**
	 * Create a contact in Leat.
	 *
	 * @param  string $email The contact email.
	 * @return array|null The contact data or null on failure.
	 */
	public function create_contact( string $email ): ?array {
		return $this->repository->create( $email );
	}

	/**
	 * Get contact UUID by WordPress user ID.
	 *
	 * @param  int  $wp_id  WordPress user ID.
	 * @param  bool $create Whether to create the contact if not found.
	 * @return string|null
	 */
	public function get_contact_uuid_by_wp_id( $wp_id, $create = false ): ?string {
		return $this->repository->get_uuid_by_wp_id( $wp_id, $create );
	}

	/**
	 * Ensure custom attributes exist in Leat.
	 *
	 * @return void
	 */
	public function ensure_custom_attributes_exist(): void {
		$this->repository->ensure_custom_attributes_exist();
	}

	/**
	 * Sync user attributes to Leat.
	 *
	 * @param  int    $user_id The WordPress user ID.
	 * @param  string $uuid    The contact UUID.
	 * @return void
	 */
	public function update_with_user_attributes( string $uuid, int $user_id ): void {
		$this->repository->update_with_user_attributes( $uuid, $user_id );
	}
}
