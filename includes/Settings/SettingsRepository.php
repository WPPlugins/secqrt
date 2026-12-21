<?php
/**
 * Stores SecQRT settings in a single option.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Settings;

defined( 'ABSPATH' ) || exit;

use SecQRT\Scanner\ScanExclusions;

/**
 * Settings are small and read on admin requests, so they live in one non-autoloaded option.
 */
final class SettingsRepository {

	public const OPTION = 'secqrt_settings';

	/**
	 * Current settings, with defaults filled in for anything missing or invalid.
	 *
	 * @return array<string, int|list<string>>
	 */
	public function all(): array {
		$stored   = get_option( self::OPTION, array() );
		$stored   = is_array( $stored ) ? $stored : array();
		$settings = Settings::defaults();

		foreach ( Settings::bounds() as $name => [ $min, $max ] ) {
			$value = $stored[ $name ] ?? null;

			if ( is_int( $value ) && $value >= $min && $value <= $max ) {
				$settings[ $name ] = $value;
			}
		}

		$exclusions = ScanExclusions::validate( $stored[ Settings::EXCLUSIONS ] ?? array() );

		if ( array() === $exclusions['errors'] ) {
			$settings[ Settings::EXCLUSIONS ] = $exclusions['values'];
		}

		return $settings;
	}

	/**
	 * An integer setting.
	 *
	 * @param string $name Setting name from Settings.
	 * @return int
	 */
	public function int( string $name ): int {
		$value = $this->all()[ $name ] ?? 0;

		return is_int( $value ) ? $value : 0;
	}

	/**
	 * Paths excluded from scans.
	 *
	 * @return list<string>
	 */
	public function exclusions(): array {
		$value = $this->all()[ Settings::EXCLUSIONS ] ?? array();

		return is_array( $value ) ? array_values( $value ) : array();
	}

	/**
	 * Merges validated values into the stored settings.
	 *
	 * @param array<string, int|list<string>> $values Validated values from Settings::validate().
	 * @return array<string, int|list<string>> The complete settings after saving.
	 */
	public function save( array $values ): array {
		$merged = array_merge( $this->all(), $values );

		update_option( self::OPTION, $merged, false );

		return $merged;
	}
}
