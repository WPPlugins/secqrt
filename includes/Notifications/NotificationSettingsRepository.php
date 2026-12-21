<?php
/**
 * Stores notification settings in a single option.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Notifications;

defined( 'ABSPATH' ) || exit;

/**
 * Settings are re-validated on read, so a damaged option falls back to safe defaults.
 */
final class NotificationSettingsRepository {

	public const OPTION = 'secqrt_notifications';

	/**
	 * Current settings with defaults filled in.
	 *
	 * @return array<string, string|bool>
	 */
	public function all(): array {
		$stored = get_option( self::OPTION, array() );
		$stored = is_array( $stored ) ? $stored : array();

		return array_merge( NotificationSettings::defaults(), NotificationSettings::validate( $stored )['values'] );
	}

	/**
	 * Merges validated values into the stored settings.
	 *
	 * @param array<string, string|bool> $values Values from NotificationSettings::validate().
	 * @return array<string, string|bool> Settings after saving.
	 */
	public function save( array $values ): array {
		$merged = array_merge( $this->all(), $values );

		update_option( self::OPTION, $merged, false );

		return $merged;
	}
}
