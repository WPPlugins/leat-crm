<?php
/**
 * A product field that picks one item from a list Leat sends.
 *
 * @package Leat\Application\Services
 */

namespace Leat\Application\Services;

/**
 * Builds the options for a product field such as the gift card program or the
 * voucher promotion, whose choices come from Leat.
 *
 * A select posts only a value it lists. When the list could not be loaded the
 * stored choice is listed on its own, so saving the product keeps it instead of
 * clearing it (#338). A list Leat did send that leaves the stored choice out is
 * shown as it is: the choice is gone in Leat, and saving clears it.
 */
final class LeatChoiceField {

	/**
	 * The select options.
	 *
	 * @param array<int, array{uuid: string, name?: string|null}>|null $items       The items Leat sent, or null when they could not be loaded.
	 * @param string                                                   $stored      The UUID the product holds now.
	 * @param string                                                   $placeholder The label of the empty choice.
	 * @return array<string, string> Escaped options keyed by escaped UUID.
	 */
	public static function options( ?array $items, string $stored, string $placeholder ): array {
		$options = array( '' => $placeholder );

		foreach ( $items ?? array() as $item ) {
			$options[ esc_attr( $item['uuid'] ) ] = esc_html( (string) ( $item['name'] ?? $item['uuid'] ) );
		}

		if ( null === $items && '' !== $stored ) {
			// Its name came with the list, so the UUID is all there is to show.
			$options[ esc_attr( $stored ) ] = esc_html( $stored );
		}

		return $options;
	}

	/**
	 * Print why the list is missing, above the field, when it could not be loaded.
	 *
	 * @param array|null $items The items Leat sent, or null when they could not be loaded.
	 * @return void
	 */
	public static function render_unavailable_notice( ?array $items ): void {
		if ( null !== $items ) {
			return;
		}

		echo '<p class="form-field leat-choice-unavailable"><span class="description" style="color: #d63638;">'
			. esc_html__( 'Leat could not be reached, so this list could not be loaded. Saving the product keeps the current choice.', 'leat-crm' )
			. '</span></p>';
	}
}
