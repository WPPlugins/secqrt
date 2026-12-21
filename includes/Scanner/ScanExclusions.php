<?php
/**
 * User-defined paths the scanner skips.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Scanner;

defined( 'ABSPATH' ) || exit;

/**
 * Exclusions are relative paths (for example "wp-content/cache") that match the path itself and everything below it.
 * They are normalised on input, and anything that could escape the WordPress root is rejected.
 */
final class ScanExclusions {

	public const MAX_ENTRIES = 50;
	private const MAX_LENGTH = 200;

	/**
	 * Creates the value object.
	 *
	 * @param array<int, string> $paths Normalised exclusion paths.
	 */
	public function __construct( private array $paths ) {}

	/**
	 * Whether a relative path is excluded, either directly or through an excluded parent directory.
	 *
	 * @param string $relative_path Path relative to the WordPress root.
	 * @return bool
	 */
	public function excludes( string $relative_path ): bool {
		foreach ( $this->paths as $path ) {
			if ( $relative_path === $path || str_starts_with( $relative_path, $path . '/' ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Validates and normalises a list of exclusion paths submitted by a user.
	 *
	 * @param mixed $raw Candidate value, expected to be a list of strings.
	 * @return array{values: list<string>, errors: array<string, string>}
	 */
	public static function validate( mixed $raw ): array {
		if ( ! is_array( $raw ) || array_values( $raw ) !== $raw ) {
			return array(
				'values' => array(),
				'errors' => array( 'scan_exclusions' => __( 'Send exclusions as a list of paths.', 'secqrt' ) ),
			);
		}

		if ( count( $raw ) > self::MAX_ENTRIES ) {
			return array(
				'values' => array(),
				'errors' => array(
					'scan_exclusions' => sprintf(
						/* translators: %d: maximum number of exclusions allowed. */
						__( 'Use at most %d exclusions.', 'secqrt' ),
						self::MAX_ENTRIES
					),
				),
			);
		}

		$values = array();

		foreach ( $raw as $entry ) {
			$normalised = is_string( $entry ) ? self::normalise( $entry ) : null;

			if ( null === $normalised ) {
				return array(
					'values' => array(),
					'errors' => array(
						'scan_exclusions' => __(
							'Use paths inside the WordPress folder, e.g. wp-content/cache.',
							'secqrt'
						),
					),
				);
			}

			$values[] = $normalised;
		}

		return array(
			'values' => array_values( array_unique( $values ) ),
			'errors' => array(),
		);
	}

	/**
	 * Normalises one path, or returns null when it is unsafe or malformed.
	 *
	 * @param string $path Raw path.
	 * @return string|null
	 */
	public static function normalise( string $path ): ?string {
		if ( str_contains( $path, "\0" ) ) {
			return null;
		}

		$path = trim( str_replace( '\\', '/', $path ) );
		$path = trim( $path, '/' );

		if ( '' === $path || strlen( $path ) > self::MAX_LENGTH ) {
			return null;
		}

		foreach ( explode( '/', $path ) as $segment ) {
			if ( '' === $segment || '.' === $segment || '..' === $segment ) {
				return null;
			}
		}

		if ( 1 !== preg_match( '#^[A-Za-z0-9._/\-]+$#', $path ) ) {
			return null;
		}

		return $path;
	}
}
