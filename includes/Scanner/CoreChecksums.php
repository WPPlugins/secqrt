<?php
/**
 * Official WordPress core checksums, fetched from WordPress.org and cached.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Scanner;

defined( 'ABSPATH' ) || exit;

/**
 * WordPress publishes MD5 checksums for every file in each core release. This is the only outbound request
 * the scanner makes: one request per WordPress version and locale, cached for 12 hours. The request carries
 * the WordPress version and locale only.
 */
final class CoreChecksums {

	private const ENDPOINT  = 'https://api.wordpress.org/core/checksums/1.0/';
	private const CACHE_TTL = 43200;
	private const CACHE_KEY = 'secqrt_core_checksums_';

	/**
	 * Returns the checksum map for the running WordPress version, or null when it cannot be obtained.
	 *
	 * @return array<string, string>|null Relative path => MD5 hex digest.
	 */
	public static function for_current_version(): ?array {
		$version = (string) get_bloginfo( 'version' );
		$locale  = (string) get_locale();
		$key     = self::CACHE_KEY . md5( $version . '|' . $locale );

		$cached = get_transient( $key );

		if ( is_array( $cached ) ) {
			return $cached;
		}

		$url      = add_query_arg(
			array(
				'version' => $version,
				'locale'  => $locale,
			),
			self::ENDPOINT
		);
		$response = wp_remote_get( $url, array( 'timeout' => 15 ) );

		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}

		$map = self::parse( json_decode( (string) wp_remote_retrieve_body( $response ), true ) );

		if ( null === $map ) {
			return null;
		}

		set_transient( $key, $map, self::CACHE_TTL );

		return $map;
	}

	/**
	 * Extracts the checksum map from a decoded API response.
	 *
	 * @param mixed $decoded Decoded JSON body.
	 * @return array<string, string>|null Null when the shape is not a checksum list.
	 */
	public static function parse( mixed $decoded ): ?array {
		if ( ! is_array( $decoded ) || ! isset( $decoded['checksums'] ) || ! is_array( $decoded['checksums'] ) ) {
			return null;
		}

		$map = array();

		foreach ( $decoded['checksums'] as $path => $md5 ) {
			$valid_md5 = is_string( $md5 ) && 1 === preg_match( '/^[a-f0-9]{32}$/', $md5 );

			if ( is_string( $path ) && $valid_md5 && ! str_contains( $path, '..' ) ) {
				$map[ $path ] = $md5;
			}
		}

		return array() === $map ? null : $map;
	}
}
