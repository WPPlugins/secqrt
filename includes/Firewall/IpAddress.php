<?php
/**
 * IP address validation helpers.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Firewall;

defined( 'ABSPATH' ) || exit;

/**
 * Single IPv4 or IPv6 addresses only. CIDR ranges are not accepted, so every list entry is exact and easy to review.
 */
final class IpAddress {

	/**
	 * Returns the trimmed address if it is a valid IP, otherwise null.
	 *
	 * @param string $raw Candidate address.
	 * @return string|null
	 */
	public static function normalise( string $raw ): ?string {
		$address = trim( $raw );

		return false === filter_var( $address, FILTER_VALIDATE_IP ) ? null : $address;
	}

	/**
	 * Whether the address is loopback. Loopback is never locked out automatically, so a local request
	 * cannot lock out the server itself.
	 *
	 * @param string $ip Valid IP address.
	 * @return bool
	 */
	public static function is_loopback( string $ip ): bool {
		return '::1' === $ip || str_starts_with( $ip, '127.' );
	}
}
