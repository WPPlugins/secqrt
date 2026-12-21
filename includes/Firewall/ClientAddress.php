<?php
/**
 * Works out the visitor's address without trusting headers the visitor controls.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Firewall;

defined( 'ABSPATH' ) || exit;

/**
 * Forwarded headers are set by the client, so they are ignored unless the direct connection comes from an
 * address the site owner has listed as a trusted proxy. Even then, the chain is read from the right, and the
 * first address that is not a trusted proxy is taken as the client.
 */
final class ClientAddress {

	/**
	 * Resolves the client address.
	 *
	 * @param string|null        $remote_addr    REMOTE_ADDR of the connection.
	 * @param string|null        $forwarded_for  X-Forwarded-For header value, if any.
	 * @param array<int, string> $trusted_proxies Proxies whose forwarded header may be read.
	 * @return string|null Null when the address cannot be determined reliably.
	 */
	public static function resolve( ?string $remote_addr, ?string $forwarded_for, array $trusted_proxies ): ?string {
		$remote = null === $remote_addr ? null : IpAddress::normalise( $remote_addr );

		if ( null === $remote ) {
			return null;
		}

		if ( null === $forwarded_for || ! in_array( $remote, $trusted_proxies, true ) ) {
			return $remote;
		}

		$hops = array_map( 'trim', explode( ',', $forwarded_for ) );

		for ( $index = count( $hops ) - 1; $index >= 0; $index-- ) {
			$candidate = IpAddress::normalise( $hops[ $index ] );

			// A malformed entry from a trusted proxy makes the chain unreliable, so the client is treated as unknown.
			if ( null === $candidate ) {
				return null;
			}

			if ( ! in_array( $candidate, $trusted_proxies, true ) ) {
				return $candidate;
			}
		}

		return null;
	}

	/**
	 * Resolves the address of the current request.
	 *
	 * @param array<int, string> $trusted_proxies Proxies whose forwarded header may be read.
	 * @return string|null
	 */
	public static function from_request( array $trusted_proxies ): ?string {
		// Addresses are read only to resolve the client; they are never output, stored as-is, or echoed back.
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Validated as IP addresses by resolve().
		$remote    = isset( $_SERVER['REMOTE_ADDR'] ) ? (string) $_SERVER['REMOTE_ADDR'] : null;
		$forwarded = isset( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ? (string) $_SERVER['HTTP_X_FORWARDED_FOR'] : null;
		// phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash

		return self::resolve( $remote, $forwarded, $trusted_proxies );
	}
}
