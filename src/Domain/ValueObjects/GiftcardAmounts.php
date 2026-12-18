<?php
/**
 * The amounts a Leat gift card product sells.
 *
 * @package Leat\Domain\ValueObjects
 */

namespace Leat\Domain\ValueObjects;

/**
 * What a Leat gift card product sells: one fixed amount, a list of preset amounts,
 * an amount the customer enters within a range, or a list of preset amounts together
 * with a customer-entered amount. Also used for the amount a
 * customer enters on a simple Legacy Gift Card Product, prepaid or voucher product.
 *
 * All amounts are integer cents and gross: the customer pays the amount they choose
 * and the card is funded with it. The one exception is a promotional fixed amount,
 * where the card is funded with a higher face value than the price.
 *
 * Stored as one array in product meta so a product's configuration is always read
 * and written as a whole.
 */
final class GiftcardAmounts {

	public const META_KEY = '_leat_giftcard_amounts';

	public const MODE_FIXED          = 'fixed';
	public const MODE_PRESETS        = 'presets';
	public const MODE_CUSTOM         = 'custom';
	public const MODE_PRESETS_CUSTOM = 'presets_custom';

	/**
	 * One of the MODE_* constants.
	 *
	 * @var string
	 */
	private string $mode;

	/**
	 * Fixed amount (one entry) or preset amounts, ascending, in cents.
	 *
	 * @var int[]
	 */
	private array $amounts;

	/**
	 * Custom range minimum in cents; also the base the step counts from. 0 = any positive amount.
	 *
	 * @var int
	 */
	private int $min;

	/**
	 * Custom range maximum in cents. 0 = no maximum.
	 *
	 * @var int
	 */
	private int $max;

	/**
	 * Custom amount increment in cents (1 = any cent amount).
	 *
	 * @var int
	 */
	private int $step;

	/**
	 * Promotional face value in cents for a fixed amount (0 = not promotional).
	 *
	 * @var int
	 */
	private int $face;

	/**
	 * Constructor.
	 *
	 * @param string $mode    One of the MODE_* constants.
	 * @param int[]  $amounts Fixed or preset amounts in cents.
	 * @param int    $min     Custom range minimum in cents.
	 * @param int    $max     Custom range maximum in cents.
	 * @param int    $step    Custom amount increment in cents.
	 * @param int    $face    Promotional face value in cents (fixed mode only).
	 */
	private function __construct( string $mode, array $amounts, int $min, int $max, int $step, int $face ) {
		$this->mode    = $mode;
		$this->amounts = $amounts;
		$this->min     = $min;
		$this->max     = $max;
		$this->step    = $step;
		$this->face    = $face;
	}

	/**
	 * A fixed amount, optionally promotional (funded with a higher face value).
	 *
	 * @param int $price Price in cents.
	 * @param int $face  Face value in cents; 0 or equal to the price when not promotional.
	 * @return self
	 */
	public static function fixed( int $price, int $face = 0 ): self {
		return new self( self::MODE_FIXED, array( $price ), 0, 0, 1, $face > $price ? $face : 0 );
	}

	/**
	 * A list of preset amounts.
	 *
	 * @param int[] $amounts Amounts in cents.
	 * @return self
	 */
	public static function presets( array $amounts ): self {
		$amounts = array_values( array_unique( array_map( 'intval', $amounts ) ) );
		sort( $amounts );

		return new self( self::MODE_PRESETS, $amounts, 0, 0, 1, 0 );
	}

	/**
	 * A customer-entered amount within a range.
	 *
	 * @param int $min  Minimum in cents, and the base the step counts from (0 = any positive amount).
	 * @param int $max  Maximum in cents (0 = no maximum).
	 * @param int $step Increment in cents (1 = any cent amount).
	 * @return self
	 */
	public static function custom( int $min, int $max, int $step = 1 ): self {
		return new self( self::MODE_CUSTOM, array(), $min, $max, max( 1, $step ), 0 );
	}

	/**
	 * A list of preset amounts together with a customer-entered amount.
	 *
	 * A preset doesn't have to fit the range or step: the range only limits what is typed.
	 *
	 * @param int[] $amounts Amounts in cents.
	 * @param int   $min     Minimum entered amount in cents, and the base the step counts from (0 = any positive amount).
	 * @param int   $max     Maximum entered amount in cents (0 = no maximum).
	 * @param int   $step    Entered amount increment in cents (1 = any cent amount).
	 * @return self
	 */
	public static function presets_custom( array $amounts, int $min, int $max, int $step = 1 ): self {
		return new self( self::MODE_PRESETS_CUSTOM, self::presets( $amounts )->amounts, $min, $max, max( 1, $step ), 0 );
	}

	/**
	 * Read a stored configuration.
	 *
	 * @param mixed $data Stored meta value.
	 * @return self|null Null when missing or malformed.
	 */
	public static function from_array( $data ): ?self {
		if ( ! is_array( $data ) ) {
			return null;
		}

		switch ( $data['mode'] ?? '' ) {
			case self::MODE_FIXED:
				return self::fixed( (int) ( $data['amounts'][0] ?? 0 ), (int) ( $data['face'] ?? 0 ) );
			case self::MODE_PRESETS:
				return self::presets( (array) ( $data['amounts'] ?? array() ) );
			case self::MODE_CUSTOM:
				return self::custom( (int) ( $data['min'] ?? 0 ), (int) ( $data['max'] ?? 0 ), (int) ( $data['step'] ?? 1 ) );
			case self::MODE_PRESETS_CUSTOM:
				return self::presets_custom( (array) ( $data['amounts'] ?? array() ), (int) ( $data['min'] ?? 0 ), (int) ( $data['max'] ?? 0 ), (int) ( $data['step'] ?? 1 ) );
			default:
				return null;
		}
	}

	/**
	 * The storable form.
	 *
	 * @return array{mode:string,amounts:int[],min:int,max:int,step:int,face:int}
	 */
	public function to_array(): array {
		return array(
			'mode'    => $this->mode,
			'amounts' => $this->amounts,
			'min'     => $this->min,
			'max'     => $this->max,
			'step'    => $this->step,
			'face'    => $this->face,
		);
	}

	/**
	 * The mode.
	 *
	 * @return string One of the MODE_* constants.
	 */
	public function mode(): string {
		return $this->mode;
	}

	/**
	 * Fixed or preset amounts in cents.
	 *
	 * @return int[]
	 */
	public function amounts(): array {
		return $this->amounts;
	}

	/**
	 * Whether a custom range has a maximum (see max_price()).
	 *
	 * @return bool
	 */
	public function has_max(): bool {
		return ( self::MODE_CUSTOM !== $this->mode && self::MODE_PRESETS_CUSTOM !== $this->mode ) || $this->max > 0;
	}

	/**
	 * The amount a customer can enter, on its own, without any preset amounts.
	 *
	 * The price methods describe everything on sale, presets included, so anything
	 * describing the entered amount (its label, input limits, error) reads this.
	 *
	 * @return self|null A custom range, or null when no amount can be entered.
	 */
	public function range(): ?self {
		switch ( $this->mode ) {
			case self::MODE_CUSTOM:
				return $this;
			case self::MODE_PRESETS_CUSTOM:
				return $this->own_range();
			default:
				return null;
		}
	}

	/**
	 * Whether presets sit beside an entered amount with neither a minimum nor a maximum.
	 *
	 * @return bool
	 */
	public function presets_with_open_range(): bool {
		return self::MODE_PRESETS_CUSTOM === $this->mode && 0 === $this->min && 0 === $this->max;
	}

	/**
	 * This configuration's range settings as a custom range.
	 *
	 * @return self
	 */
	private function own_range(): self {
		return self::custom( $this->min, $this->max, $this->step );
	}

	/**
	 * Custom amount increment in cents (1 = any cent amount).
	 *
	 * @return int
	 */
	public function step(): int {
		return $this->step;
	}

	/**
	 * Why the configuration cannot be sold, or null when it can.
	 *
	 * @return string|null A short machine-readable reason.
	 */
	public function problem(): ?string {
		switch ( $this->mode ) {
			case self::MODE_FIXED:
				return $this->amounts[0] > 0 ? null : 'no_amount';
			case self::MODE_PRESETS:
				return ! empty( $this->amounts ) && $this->amounts[0] > 0 ? null : 'no_amount';
			case self::MODE_PRESETS_CUSTOM:
				return ! empty( $this->amounts ) && $this->amounts[0] > 0 ? $this->own_range()->problem() : 'no_amount';
			default:
				if ( $this->min < 0 || ( $this->max > 0 && $this->max < $this->min ) ) {
					return 'invalid_range';
				}
				return null;
		}
	}

	/**
	 * The lowest price, for catalog display, sorting and purchasability.
	 *
	 * @return int Cents.
	 */
	public function min_price(): int {
		if ( self::MODE_CUSTOM === $this->mode ) {
			// With no minimum the step counts from zero, so the lowest amount is one step.
			return $this->min > 0 ? $this->min : $this->step;
		}

		$lowest = (int) ( $this->amounts[0] ?? 0 );

		// With no minimum, the lowest preset: the catalog shouldn't say "from 0.01".
		return self::MODE_PRESETS_CUSTOM === $this->mode && $this->min > 0 ? min( $lowest, $this->min ) : $lowest;
	}

	/**
	 * The highest price.
	 *
	 * @return int Cents; 0 when an entered amount has no maximum.
	 */
	public function max_price(): int {
		if ( self::MODE_CUSTOM === $this->mode ) {
			return $this->max;
		}

		if ( self::MODE_PRESETS_CUSTOM === $this->mode ) {
			return $this->max > 0 ? (int) max( array_merge( $this->amounts, array( $this->max ) ) ) : 0;
		}

		return empty( $this->amounts ) ? 0 : (int) max( $this->amounts );
	}

	/**
	 * Face value of the default (fixed) amount; the price unless promotional.
	 *
	 * @return int Cents.
	 */
	public function fixed_face(): int {
		return $this->face > 0 ? $this->face : (int) ( $this->amounts[0] ?? 0 );
	}

	/**
	 * Whether this is a fixed amount whose face value exceeds its price.
	 *
	 * @return bool
	 */
	public function is_promotional(): bool {
		return self::MODE_FIXED === $this->mode && $this->fixed_face() > $this->min_price();
	}

	/**
	 * Resolve the amount a customer chose.
	 *
	 * @param int|null $chosen Chosen amount in cents; ignored in fixed mode.
	 * @return array{face:int,price:int}|null Face value and price in cents, or null when not on offer.
	 */
	public function resolve( ?int $chosen ): ?array {
		if ( null !== $this->problem() ) {
			return null;
		}

		switch ( $this->mode ) {
			case self::MODE_FIXED:
				return array(
					'face'  => $this->fixed_face(),
					'price' => $this->amounts[0],
				);
			case self::MODE_PRESETS:
				$ok = null !== $chosen && in_array( $chosen, $this->amounts, true );
				break;
			case self::MODE_PRESETS_CUSTOM:
				$ok = in_array( $chosen, $this->amounts, true ) || null !== $this->own_range()->resolve( $chosen );
				break;
			default:
				$ok = null !== $chosen
					&& $chosen > 0
					&& $chosen >= $this->min
					&& ( 0 === $this->max || $chosen <= $this->max )
					&& 0 === ( $chosen - $this->min ) % $this->step;
		}

		return $ok ? array(
			'face'  => (int) $chosen,
			'price' => (int) $chosen,
		) : null;
	}

	/**
	 * Parse a decimal money string ("25", "25.5", "25,50") into cents.
	 *
	 * @param string $value Money string.
	 * @return int|null Cents, or null when not a non-negative amount below a billion with at most two decimals.
	 */
	public static function parse_cents( string $value ): ?int {
		$value = str_replace( ',', '.', trim( $value ) );
		// Capped so the cents always fit an integer, whatever is posted.
		if ( ! preg_match( '/^\d{1,9}(\.\d{1,2})?$/', $value ) ) {
			return null;
		}

		$parts = explode( '.', $value );

		return (int) $parts[0] * 100 + (int) str_pad( $parts[1] ?? '0', 2, '0' );
	}

	/**
	 * Format cents as a plain decimal string ("25.00").
	 *
	 * @param int $cents Cents.
	 * @return string
	 */
	public static function format_cents( int $cents ): string {
		return sprintf( '%d.%02d', intdiv( $cents, 100 ), $cents % 100 );
	}
}
