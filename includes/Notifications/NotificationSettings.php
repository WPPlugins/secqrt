<?php
/**
 * Notification recipient and preferences: defaults and validation.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Notifications;

defined( 'ABSPATH' ) || exit;

/**
 * Notifications go to one address. Nothing is sent until an address is set.
 */
final class NotificationSettings {

	public const RECIPIENT = 'recipient';
	public const WEEKLY    = 'weekly_summary';

	/**
	 * Defaults. Nothing is sent until the owner sets a recipient.
	 *
	 * @return array<string, string|bool>
	 */
	public static function defaults(): array {
		return array(
			self::RECIPIENT              => '',
			NotificationPolicy::CRITICAL => true,
			NotificationPolicy::ADMIN    => true,
			NotificationPolicy::SCANS    => true,
			self::WEEKLY                 => false,
		);
	}

	/**
	 * Validates a partial update.
	 *
	 * @param array<mixed> $input Values keyed by setting name.
	 * @return array{values: array<string, string|bool>, errors: array<string, string>}
	 */
	public static function validate( array $input ): array {
		$values = array();
		$errors = array();

		foreach ( $input as $key => $raw ) {
			$name = (string) $key;

			if ( self::RECIPIENT === $name ) {
				$address = is_string( $raw ) ? sanitize_email( trim( $raw ) ) : '';

				if ( '' !== $address && false === is_email( $address ) ) {
					$errors[ $name ] = __(
						'Enter a valid email address, or leave it empty to turn notifications off.',
						'secqrt'
					);
					continue;
				}

				$values[ $name ] = $address;
				continue;
			}

			if ( ! array_key_exists( $name, self::defaults() ) ) {
				$errors[ $name ] = __( 'This setting does not exist.', 'secqrt' );
				continue;
			}

			if ( ! is_bool( $raw ) ) {
				$errors[ $name ] = __( 'Use true or false.', 'secqrt' );
				continue;
			}

			$values[ $name ] = $raw;
		}

		return array(
			'values' => $values,
			'errors' => $errors,
		);
	}
}
