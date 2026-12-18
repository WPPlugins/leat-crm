<?php
/**
 * Trait containing helper methods for working with tools.
 *
 * @package Leat\Traits
 */

namespace Leat\Traits;

/**
 * Trait containing helper methods for working with tools.
 *
 * @package Leat\Traits
 */
trait ToolsConfig {
	/**
	 * Get the icon to use for the tool.
	 *
	 * @return string
	 */
	protected function get_icon(): string {
		return '✱';
	}

	/**
	 * Get the maximum batch size for bulk operations.
	 *
	 * @return int
	 */
	protected function get_max_batch_size(): int {
		return 250;
	}

	/**
	 * Get shared meta key for global status.
	 *
	 * @return string
	 */
	protected function get_shared_meta_key_global_status(): string {
		return '_leat_global_status';
	}

	/**
	 * Get shared meta key for last updated.
	 *
	 * @return string
	 */
	protected function get_shared_meta_key_last_updated(): string {
		return '_leat_last_updated';
	}

	/**
	 * Get Magic Descriptions meta key for status.
	 *
	 * @return string
	 */
	protected function get_magic_descriptions_meta_key_status(): string {
		return '_leat_magic_descriptions_status';
	}

	/**
	 * Get Magic Descriptions meta key for status ID.
	 *
	 * @return string
	 */
	protected function get_magic_descriptions_meta_key_status_id(): string {
		return '_leat_magic_descriptions_status_id';
	}

	/**
	 * Get Magic Descriptions meta key for error.
	 *
	 * @return string
	 */
	protected function get_magic_descriptions_meta_key_error(): string {
		return '_leat_magic_descriptions_error';
	}

	/**
	 * Get Magic Descriptions meta key for draft.
	 *
	 * @return string
	 */
	protected function get_magic_descriptions_meta_key_draft(): string {
		return '_leat_magic_descriptions_draft';
	}

	/**
	 * Get Magic Descriptions meta key for delivered.
	 *
	 * @return string
	 */
	protected function get_magic_descriptions_meta_key_delivered(): string {
		return '_leat_magic_descriptions_delivered';
	}

	/**
	 * Get Magic Descriptions meta key for declined.
	 *
	 * @return string
	 */
	protected function get_magic_descriptions_meta_key_declined(): string {
		return '_leat_magic_descriptions_declined';
	}

	/**
	 * Get available tools configuration.
	 *
	 * @return array
	 */
	protected function get_tools(): array {
		return array(
			'MAGIC_DESCRIPTIONS' => array(
				'id'           => 'magic-descriptions',
				'slug'         => 'magic-descriptions',
				/* translators: %s: Icon symbol for the action */
				'action_label' => sprintf( esc_html__( '%s Create AI description', 'leat-crm' ), $this->get_icon() ),
				'name'         => esc_html__( 'Magic Descriptions', 'leat-crm' ),
				'description'  => esc_html__( 'Create AI product descriptions using Leat\'s Magic Descriptions tool', 'leat-crm' ),
				'icon'         => 'magic-wand',
				'meta_keys'    => array(
					'generation_status' => $this->get_magic_descriptions_meta_key_status(),
					'status_id'         => $this->get_magic_descriptions_meta_key_status_id(),
					'error'             => $this->get_magic_descriptions_meta_key_error(),
					'description_draft' => $this->get_magic_descriptions_meta_key_draft(),
					'delivered'         => $this->get_magic_descriptions_meta_key_delivered(),
					'declined'          => $this->get_magic_descriptions_meta_key_declined(),
				),
				'endpoints'    => array(
					'bulk' => array(
						'method'            => 'POST',
						'endpoint'          => 'leat/v1/magic-descriptions/bulk',
						'callback_endpoint' => 'leat/v1/webhooks',
					),
				),
			),
		);
	}

	/**
	 * Get shared configuration that applies to all tools.
	 *
	 * @return array
	 */
	protected function get_shared_config(): array {
		return array(
			'shared_icon'             => $this->get_icon(),
			'max_batch_size'          => $this->get_max_batch_size(),
			'bulk_action_group_label' => 'leat_ai_options',
			'shared_meta_keys'        => array(
				'global_status' => $this->get_shared_meta_key_global_status(),
				'last_updated'  => $this->get_shared_meta_key_last_updated(),
			),
		);
	}

	/**
	 * Get the tool by name.
	 *
	 * @param string $name The name of the tool to retrieve.
	 * @return array|null
	 * @throws \Exception If the tool is not found.
	 */
	protected function get_tool_config( string $name ): ?array {
		$tool = $this->get_tools()[ $name ] ?? null;

		if ( ! $tool ) {
			// translators: %s: The name of the tool that was not found.
			throw new \Exception( sprintf( esc_html__( 'Tool not found: %s', 'leat-crm' ), esc_html( $name ) ) );
		}

		// Merge shared config with tool config.
		return array_merge( $this->get_shared_config(), $tool );
	}
}
