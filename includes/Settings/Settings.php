<?php
/**
 * Setting definitions, defaults and validation rules.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Settings;

defined( 'ABSPATH' ) || exit;

use SecQRT\Scanner\ScanExclusions;

/**
 * Only the keys defined here are accepted. Anything else is rejected, not stored.
 */
final class Settings {

	public const RETENTION_DAYS = 'activity_retention_days';
	public const FEED_LIMIT     = 'activity_feed_limit';
	public const EXCLUSIONS     = 'scan_exclusions';

	/**
	 * Default value for each setting.
	 *
	 * @return array<string, int|list<string>>
	 */
	public static function defaults(): array {
		return array(
			self::RETENTION_DAYS => 90,
			self::FEED_LIMIT     => 5,
			self::EXCLUSIONS     => array(),
		);
	}

	/**
	 * Inclusive minimum and maximum for each integer setting.
	 *
	 * @return array<string, array{0: int, 1: int}>
	 */
	public static function bounds(): array {
		return array(
			self::RETENTION_DAYS => array( 7, 365 ),
			self::FEED_LIMIT     => array( 5, 20 ),
		);
	}

	/**
	 * Validates a partial update. Only keys present in $input appear in the result.
	 *
	 * @param array<mixed> $input Values to validate, keyed by setting name.
	 * @return array{values: array<string, int|list<string>>, errors: array<string, string>}
	 */
	public static function validate( array $input ): array {
		$values = array();
		$errors = array();
		$bounds = self::bounds();

		foreach ( $input as $key => $raw ) {
			$name = (string) $key;

			if ( self::EXCLUSIONS === $name ) {
				$result = ScanExclusions::validate( $raw );

				if ( array() !== $result['errors'] ) {
					$errors[ $name ] = $result['errors'][ $name ] ?? __( 'Enter valid exclusions.', 'secqrt' );
					continue;
				}

				$values[ $name ] = $result['values'];
				continue;
			}

			if ( ! isset( $bounds[ $name ] ) ) {
				$errors[ $name ] = __( 'This setting does not exist.', 'secqrt' );
				continue;
			}

			$number = self::to_integer( $raw );

			if ( null === $number ) {
				$errors[ $name ] = __( 'Enter a whole number.', 'secqrt' );
				continue;
			}

			[ $min, $max ] = $bounds[ $name ];

			if ( $number < $min || $number > $max ) {
				$errors[ $name ] = sprintf(
					/* translators: 1: minimum allowed value, 2: maximum allowed value. */
					__( 'Enter a value from %1$d to %2$d.', 'secqrt' ),
					$min,
					$max
				);
				continue;
			}

			$values[ $name ] = $number;
		}

		return array(
			'values' => $values,
			'errors' => $errors,
		);
	}

	/**
	 * Accepts an int, or a string of digits, and returns an int. Anything else is rejected.
	 *
	 * @param mixed $raw Candidate value.
	 * @return int|null
	 */
	private static function to_integer( mixed $raw ): ?int {
		if ( is_int( $raw ) ) {
			return $raw;
		}

		if ( is_string( $raw ) && 1 === preg_match( '/^\d{1,6}$/', $raw ) ) {
			return (int) $raw;
		}

		return null;
	}
}
