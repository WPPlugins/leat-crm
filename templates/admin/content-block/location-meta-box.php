<?php
/**
 * Content Block Location Meta Box Template
 *
 * Template Variables:
 *
 * @var string $location Current location value
 * @var string $custom_hook Custom hook name (if location is 'custom')
 * @var array  $locations Available locations array
 *
 * @package Leat
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<style>
	.leat-content-block-location {
		margin: 10px 0;
	}
	.leat-content-block-location label {
		display: block;
		margin-bottom: 5px;
		font-weight: 600;
	}
	.leat-content-block-location select,
	.leat-content-block-location input[type="text"] {
		width: 100%;
		max-width: 100%;
	}
	.leat-content-block-help {
		margin-top: 10px;
		padding: 10px;
		background: #f0f0f1;
		border-left: 3px solid #2271b1;
		font-size: 12px;
	}
	.leat-content-block-help p {
		margin: 0 0 8px 0;
	}
	.leat-content-block-help p:last-child {
		margin-bottom: 0;
	}
	.leat-content-block-help strong {
		display: block;
		margin-bottom: 4px;
		color: #1d2327;
	}
	.leat-content-block-custom-hook {
		display: none;
		margin-top: 10px;
	}
	.leat-content-block-custom-hook.is-visible {
		display: block;
	}
	.leat-content-block-custom-hook input {
		font-family: monospace;
		font-size: 13px;
	}
</style>

<div class="leat-content-block-location">
	<label for="leat_content_block_location">
		<?php esc_html_e( 'Where should this block appear?', 'leat-crm' ); ?>
	</label>
	<select name="leat_content_block_location" id="leat_content_block_location">
		<option value=""><?php esc_html_e( 'Select a location...', 'leat-crm' ); ?></option>
		<?php // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound ?>
		<?php foreach ( $locations as $value => $label ) : ?>
			<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $location, $value ); ?>>
				<?php echo esc_html( $label ); ?>
			</option>
		<?php endforeach; ?>
	</select>

	<div class="leat-content-block-custom-hook <?php echo 'custom' === $location ? 'is-visible' : ''; ?>" id="leat_custom_hook_field">
		<label for="leat_content_block_custom_hook">
			<?php esc_html_e( 'Custom Hook Name', 'leat-crm' ); ?>
		</label>
		<input
			type="text"
			name="leat_content_block_custom_hook"
			id="leat_content_block_custom_hook"
			value="<?php echo esc_attr( $custom_hook ); ?>"
			placeholder="<?php esc_attr_e( 'e.g., my_custom_hook', 'leat-crm' ); ?>"
		/>
		<p class="description">
			<?php esc_html_e( 'Enter the exact WordPress action hook name where you want this block to appear.', 'leat-crm' ); ?>
		</p>
	</div>
</div>

<div class="leat-content-block-help">
	<p><strong><?php esc_html_e( 'How to use:', 'leat-crm' ); ?></strong></p>
	<p><?php esc_html_e( '1. Select a location where you want this content block to appear', 'leat-crm' ); ?></p>
	<p><?php esc_html_e( '2. Use the editor above to add any Leat blocks (referral rewards, points display, etc.)', 'leat-crm' ); ?></p>
	<p><?php esc_html_e( '3. Configure all settings within the blocks themselves', 'leat-crm' ); ?></p>
	<p><?php esc_html_e( '4. Publish the content block', 'leat-crm' ); ?></p>
</div>

<script>
(function($) {
	'use strict';

	$(document).ready(function() {
		var $locationSelect = $('#leat_content_block_location');
		var $customHookField = $('#leat_custom_hook_field');

		// Toggle custom hook field visibility
		function toggleCustomHookField() {
			if ($locationSelect.val() === 'custom') {
				$customHookField.addClass('is-visible');
			} else {
				$customHookField.removeClass('is-visible');
			}
		}

		// Initial check
		toggleCustomHookField();

		// Listen for changes
		$locationSelect.on('change', toggleCustomHookField);
	});
})(jQuery);
</script>
