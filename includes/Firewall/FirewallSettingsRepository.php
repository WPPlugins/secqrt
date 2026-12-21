<?php
/**
 * Stores firewall settings in a single option.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Firewall;

defined( 'ABSPATH' ) || exit;

/**
 * Values are re-validated on read, so a damaged option falls back to defaults instead of weakening protection.
 */
final class FirewallSettingsRepository {

	public const OPTION = 'secqrt_firewall';

	/**
	 * Current settings with defaults filled in.
	 *
	 * @return array<string, int|string|list<string>>
	 */
	public function all(): array {
		$stored   = get_option( self::OPTION, array() );
		$stored   = is_array( $stored ) ? $stored : array();
		$settings = FirewallSettings::defaults();

		$result = FirewallSettings::validate( $stored );

		return array_merge( $settings, $result['values'] );
	}

	/**
	 * An integer setting.
	 *
	 * @param string $name Setting name from FirewallSettings.
	 * @return int
	 */
	public function int( string $name ): int {
		$value = $this->all()[ $name ] ?? 0;

		return is_int( $value ) ? $value : 0;
	}

	/**
	 * A text setting.
	 *
	 * @param string $name Setting name from FirewallSettings.
	 * @return string
	 */
	public function text( string $name ): string {
		$value = $this->all()[ $name ] ?? '';

		return is_string( $value ) ? $value : '';
	}

	/**
	 * An address list setting.
	 *
	 * @param string $name Setting name from FirewallSettings.
	 * @return array<int, string>
	 */
	public function addresses( string $name ): array {
		$value = $this->all()[ $name ] ?? array();

		return is_array( $value ) ? array_values( $value ) : array();
	}

	/**
	 * Merges validated values into the stored settings.
	 *
	 * @param array<string, int|string|list<string>> $values Values from FirewallSettings::validate().
	 * @return array<string, int|string|list<string>> Settings after saving.
	 */
	public function save( array $values ): array {
		$merged = array_merge( $this->all(), $values );

		update_option( self::OPTION, $merged, false );

		return $merged;
	}
}
