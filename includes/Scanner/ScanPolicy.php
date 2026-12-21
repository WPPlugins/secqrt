<?php
/**
 * Fixed limits and classification rules for the scanner.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Scanner;

defined( 'ABSPATH' ) || exit;

/**
 * Every rule that decides what gets read, skipped, or flagged lives here, so it can be reviewed in one place.
 */
final class ScanPolicy {

	/** Files larger than this are skipped, never read into memory. */
	public const MAX_FILE_BYTES = 10485760;

	/** Files analysed per batch. */
	public const BATCH_SIZE = 50;

	/** Seconds one cron tick may spend working on batches. */
	public const TIME_BUDGET_SECONDS = 5;

	/** Seconds a claimed job stays locked before another worker may recover it. */
	public const LOCK_SECONDS = 120;

	/** Failed attempts allowed per job before the scan is marked failed. */
	public const MAX_ATTEMPTS = 3;

	/** Seconds to wait before retrying a failed batch. */
	public const RETRY_DELAY_SECONDS = 60;

	/** Files modified more recently than this are reported as recently changed (48 hours). */
	public const RECENT_WINDOW_SECONDS = 172800;

	/** Extensions WordPress may execute as PHP. These are analysed and never run. */
	public const PHP_EXTENSIONS = array(
		'php',
		'php3',
		'php4',
		'php5',
		'php7',
		'php8',
		'phtml',
		'phar',
		'phps',
		'inc',
	);

	/** Directory names pruned wherever they appear. */
	public const EXCLUDED_DIRECTORY_NAMES = array( 'node_modules', '.git', '.svn' );

	/**
	 * Normalises a filesystem path to forward slashes without a trailing slash.
	 *
	 * Uses wp_normalize_path() in WordPress so Windows drive letters and backslashes match the scanner's
	 * slash-separated paths.
	 *
	 * @param string $path Raw filesystem path.
	 * @return string
	 */
	public static function normalize_path( string $path ): string {
		if ( function_exists( 'wp_normalize_path' ) ) {
			$normalized = wp_normalize_path( $path );
		} else {
			$normalized = str_replace( '\\', '/', $path );
			$normalized = (string) preg_replace( '|(?<=.)/+|', '/', $normalized );

			if ( ':' === substr( $normalized, 1, 1 ) ) {
				$normalized = ucfirst( $normalized );
			}
		}

		return rtrim( $normalized, '/' );
	}

	/**
	 * Discovers the directories the scanner must walk: ABSPATH plus any WordPress content, plugins, or uploads
	 * directory stored outside ABSPATH.
	 *
	 * Directories already contained inside an earlier root are omitted so no file is scanned twice.
	 *
	 * @return list<array{prefix: string, path: string}>
	 */
	public static function scan_roots(): array {
		$content_dir = defined( 'WP_CONTENT_DIR' ) ? WP_CONTENT_DIR : null;
		$plugin_dir  = defined( 'WP_PLUGIN_DIR' ) ? WP_PLUGIN_DIR : null;
		$uploads_dir = self::uploads_base_dir();

		return self::build_scan_roots( ABSPATH, $content_dir, $plugin_dir, $uploads_dir );
	}

	/**
	 * Builds the deduplicated list of scan roots from candidate WordPress directory paths.
	 *
	 * @param string      $abspath     WordPress root directory.
	 * @param string|null $content_dir WP_CONTENT_DIR, when defined.
	 * @param string|null $plugin_dir  WP_PLUGIN_DIR, when defined.
	 * @param string|null $uploads_dir Uploads basedir from wp_upload_dir(), when available.
	 * @return list<array{prefix: string, path: string}>
	 */
	public static function build_scan_roots(
		string $abspath,
		?string $content_dir,
		?string $plugin_dir,
		?string $uploads_dir
	): array {
		$roots = array(
			array(
				'prefix' => '',
				'path'   => self::normalize_path( $abspath ),
			),
		);

		$candidates = array(
			'wp-content' => $content_dir,
			'wp-plugins' => $plugin_dir,
			'wp-uploads' => $uploads_dir,
		);

		foreach ( $candidates as $prefix => $candidate ) {
			if ( null === $candidate || '' === trim( $candidate ) ) {
				continue;
			}

			$normalized = self::normalize_path( $candidate );

			if ( '' === $normalized || self::is_covered_by_roots( $normalized, $roots ) ) {
				continue;
			}

			$roots[] = array(
				'prefix' => $prefix,
				'path'   => $normalized,
			);
		}

		return $roots;
	}

	/**
	 * Maps an absolute path to its scanner-relative path across the active scan roots.
	 *
	 * @param string                                    $absolute_path Absolute path on disk.
	 * @param list<array{prefix: string, path: string}> $roots         Active scan roots.
	 * @return string|null Relative path, or null when the path is outside every root.
	 */
	public static function relative_to_roots( string $absolute_path, array $roots ): ?string {
		$normalized = self::normalize_path( $absolute_path );
		$best       = null;
		$best_len   = -1;

		foreach ( $roots as $root ) {
			$root_path = self::normalize_path( $root['path'] );

			if ( ! self::is_within( $normalized, $root_path ) ) {
				continue;
			}

			$len = strlen( $root_path );

			if ( $len <= $best_len ) {
				continue;
			}

			$best_len = $len;
			$sub      = $normalized === $root_path ? '' : substr( $normalized, $len + 1 );
			$prefix   = trim( $root['prefix'], '/' );

			if ( '' === $prefix ) {
				$best = $sub;
			} elseif ( '' === $sub ) {
				$best = $prefix;
			} else {
				$best = $prefix . '/' . $sub;
			}
		}

		return $best;
	}

	/**
	 * Path of this plugin's folder relative to its scan root. The scanner always excludes it: the plugin
	 * contains the signature strings it searches for, so scanning it would only report itself.
	 *
	 * @param list<array{prefix: string, path: string}>|null $roots      Optional scan roots.
	 * @param string|null                                    $plugin_dir Optional plugin directory override.
	 * @return string
	 */
	public static function own_plugin_path( ?array $roots = null, ?string $plugin_dir = null ): string {
		$resolved_roots = $roots ?? self::scan_roots();
		$plugin_path    = self::normalize_path( $plugin_dir ?? SECQRT_PLUGIN_DIR );
		$relative       = self::relative_to_roots( $plugin_path, $resolved_roots );

		if ( null !== $relative ) {
			return $relative;
		}

		$abspath = self::normalize_path( ABSPATH );

		return ltrim( str_replace( $abspath, '', $plugin_path ), '/' );
	}

	/**
	 * Scanner-relative prefix of the active WordPress uploads directory.
	 *
	 * @param list<array{prefix: string, path: string}>|null $roots       Optional scan roots.
	 * @param string|null                                    $uploads_dir Optional uploads basedir override.
	 * @return string
	 */
	public static function uploads_relative_path( ?array $roots = null, ?string $uploads_dir = null ): string {
		$resolved_dir = $uploads_dir ?? self::uploads_base_dir();

		if ( null === $resolved_dir || '' === trim( $resolved_dir ) ) {
			return 'wp-content/uploads';
		}

		$resolved_roots = $roots ?? self::scan_roots();
		$relative       = self::relative_to_roots( $resolved_dir, $resolved_roots );

		return ( null !== $relative && '' !== $relative ) ? $relative : 'wp-content/uploads';
	}

	/**
	 * Whether a file should be analysed as PHP code.
	 *
	 * @param string $relative_path Path relative to the WordPress root.
	 * @return bool
	 */
	public static function is_php_file( string $relative_path ): bool {
		return in_array( strtolower( pathinfo( $relative_path, PATHINFO_EXTENSION ) ), self::PHP_EXTENSIONS, true );
	}

	/**
	 * Whether the path is inside a WordPress core directory or at the WordPress root.
	 *
	 * @param string $relative_path Path relative to the WordPress root.
	 * @return bool
	 */
	public static function is_core_path( string $relative_path ): bool {
		if ( str_starts_with( $relative_path, 'wp-admin/' ) || str_starts_with( $relative_path, 'wp-includes/' ) ) {
			return true;
		}

		return ! str_contains( $relative_path, '/' ) && 'wp-config.php' !== $relative_path;
	}

	/**
	 * Whether the path is inside the media uploads directory.
	 *
	 * @param string $relative_path  Path relative to the scan root.
	 * @param string $uploads_prefix Relative path prefix of the uploads directory.
	 * @return bool
	 */
	public static function is_upload_path(
		string $relative_path,
		string $uploads_prefix = 'wp-content/uploads'
	): bool {
		$prefix = trim( $uploads_prefix, '/' );

		if ( '' === $prefix ) {
			return false;
		}

		return str_starts_with( $relative_path, $prefix . '/' );
	}

	/**
	 * Reads the WordPress uploads base directory without creating directories on disk.
	 *
	 * @return string|null
	 */
	private static function uploads_base_dir(): ?string {
		if ( ! function_exists( 'wp_upload_dir' ) ) {
			return null;
		}

		$uploads = wp_upload_dir( null, false );

		if ( false !== $uploads['error'] || '' === $uploads['basedir'] ) {
			return null;
		}

		return $uploads['basedir'];
	}

	/**
	 * Whether a normalized path is equal to or inside any existing scan root.
	 *
	 * @param string                                    $path  Normalized candidate path.
	 * @param list<array{prefix: string, path: string}> $roots Existing scan roots.
	 * @return bool
	 */
	private static function is_covered_by_roots( string $path, array $roots ): bool {
		foreach ( $roots as $root ) {
			if ( self::is_within( $path, $root['path'] ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Whether a normalized path is equal to or inside a normalized parent directory.
	 *
	 * @param string $path       Normalized child or equal path.
	 * @param string $parent_dir Normalized parent path.
	 * @return bool
	 */
	private static function is_within( string $path, string $parent_dir ): bool {
		if ( '' === $parent_dir ) {
			return false;
		}

		return $path === $parent_dir || str_starts_with( $path, $parent_dir . '/' );
	}

	/**
	 * Whether a file name carries a PHP extension anywhere, such as "shell.php.jpg" or "shell.phtml".
	 *
	 * @param string $file_name Base name of the file.
	 * @return bool
	 */
	public static function has_php_extension( string $file_name ): bool {
		return 1 === preg_match( '/\.(php\d?|phtml|phar|phps|inc)(\.|$)/i', $file_name );
	}
}
