<?php
/**
 * Firewall and login protection settings: defaults and validation.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Firewall;

defined( 'ABSPATH' ) || exit;

/**
 * Only the keys defined here are accepted. Enumerated values and IP lists are checked against fixed rules.
 */
final class FirewallSettings {

	public const FAILURE_THRESHOLD = 'failure_threshold';
	public const FAILURE_WINDOW    = 'failure_window_minutes';
	public const LOCKOUT_MINUTES   = 'lockout_minutes';
	public const XMLRPC_MODE       = 'xmlrpc_mode';
	public const SUSPICIOUS_MODE   = 'suspicious_mode';
	public const TRUSTED_PROXIES   = 'trusted_proxies';
	public const ALLOWLIST         = 'allowlist';

	private const MAX_PROXIES   = 10;
	private const MAX_ALLOWLIST = 50;

	/**
	 * Default values.
	 *
	 * @return array<string, int|string|list<string>>
	 */
	public static function defaults(): array {
		return array(
			self::FAILURE_THRESHOLD => 5,
			self::FAILURE_WINDOW    => 15,
			self::LOCKOUT_MINUTES   => 30,
			self::XMLRPC_MODE       => 'allow',
			self::SUSPICIOUS_MODE   => 'monitor',
			self::TRUSTED_PROXIES   => array(),
			self::ALLOWLIST         => array(),
		);
	}

	/**
	 * Inclusive bounds for integer settings.
	 *
	 * @return array<string, array{0: int, 1: int}>
	 */
	public static function bounds(): array {
		return array(
			self::FAILURE_THRESHOLD => array( 3, 20 ),
			self::FAILURE_WINDOW    => array( 5, 60 ),
			self::LOCKOUT_MINUTES   => array( 5, 1440 ),
		);
	}

	/**
	 * Allowed values for enumerated settings.
	 *
	 * @return array<string, list<string>>
	 */
	public static function choices(): array {
		return array(
			self::XMLRPC_MODE     => array( 'allow', 'block' ),
			self::SUSPICIOUS_MODE => array( 'off', 'monitor', 'block' ),
		);
	}

	/**
	 * Validates a partial update. Only keys present in the input appear in the result.
	 *
	 * @param array<mixed> $input Values keyed by setting name.
	 * @return array{values: array<string, int|string|list<string>>, errors: array<string, string>}
	 */
	public static function validate( array $input ): array {
		$values = array();
		$errors = array();

		foreach ( $input as $key => $raw ) {
			$name = (string) $key;

			if ( isset( self::bounds()[ $name ] ) ) {
				$number        = self::integer( $raw );
				[ $min, $max ] = self::bounds()[ $name ];

				if ( null === $number || $number < $min || $number > $max ) {
					$errors[ $name ] = sprintf(
						/* translators: 1: minimum allowed value, 2: maximum allowed value. */
						__( 'Enter a whole number from %1$d to %2$d.', 'secqrt' ),
						$min,
						$max
					);
					continue;
				}

				$values[ $name ] = $number;
				continue;
			}

			if ( isset( self::choices()[ $name ] ) ) {
				if ( ! is_string( $raw ) || ! in_array( $raw, self::choices()[ $name ], true ) ) {
					$errors[ $name ] = __( 'Choose one of the listed options.', 'secqrt' );
					continue;
				}

				$values[ $name ] = $raw;
				continue;
			}

			if ( self::TRUSTED_PROXIES === $name || self::ALLOWLIST === $name ) {
				$max  = self::TRUSTED_PROXIES === $name ? self::MAX_PROXIES : self::MAX_ALLOWLIST;
				$list = self::address_list( $raw, $max );

				if ( null === $list ) {
					$errors[ $name ] = sprintf(
						/* translators: %d: maximum number of addresses allowed. */
						__( 'Enter up to %d valid IP addresses, one per line.', 'secqrt' ),
						$max
					);
					continue;
				}

				$values[ $name ] = $list;
				continue;
			}

			$errors[ $name ] = __( 'This setting does not exist.', 'secqrt' );
		}

		return array(
			'values' => $values,
			'errors' => $errors,
		);
	}

	/**
	 * Accepts an int, or a string of digits.
	 *
	 * @param mixed $raw Candidate value.
	 * @return int|null
	 */
	private static function integer( mixed $raw ): ?int {
		if ( is_int( $raw ) ) {
			return $raw;
		}

		return is_string( $raw ) && 1 === preg_match( '/^\d{1,6}$/', $raw ) ? (int) $raw : null;
	}

	/**
	 * Accepts a list of IP addresses, or null when any entry is invalid or the list is too long.
	 *
	 * @param mixed $raw Candidate list.
	 * @param int   $max Maximum number of entries.
	 * @return list<string>|null
	 */
	private static function address_list( mixed $raw, int $max ): ?array {
		if ( ! is_array( $raw ) || array_values( $raw ) !== $raw || count( $raw ) > $max ) {
			return null;
		}

		$addresses = array();

		foreach ( $raw as $entry ) {
			$ip = is_string( $entry ) ? IpAddress::normalise( $entry ) : null;

			if ( null === $ip ) {
				return null;
			}

			$addresses[] = $ip;
		}

		return array_values( array_unique( $addresses ) );
	}
}
