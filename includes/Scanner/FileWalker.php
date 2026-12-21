<?php
/**
 * Resumable, deterministic walk of the WordPress file tree.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Scanner;

defined( 'ABSPATH' ) || exit;

/**
 * Yields files in a fixed order (directories and files sorted by name at each level), so a scan can stop
 * after any file and resume from that file's path. Resuming reads only the directories on the cursor's path,
 * not the whole tree.
 *
 * Symbolic links are never followed, so the walk cannot leave the WordPress root.
 */
final class FileWalker {

	/**
	 * Normalised absolute root directory.
	 *
	 * @var string
	 */
	private string $root;

	/**
	 * Optional logical prefix prepended when checking exclusions.
	 *
	 * @var string
	 */
	private string $prefix;

	/**
	 * Creates the walker.
	 *
	 * @param string         $root       Absolute directory root, with or without a trailing slash.
	 * @param ScanExclusions $exclusions User-defined exclusions.
	 * @param string         $prefix     Optional logical prefix for external roots (e.g. "wp-content").
	 */
	public function __construct(
		string $root,
		private ScanExclusions $exclusions,
		string $prefix = ''
	) {
		$this->root   = ScanPolicy::normalize_path( $root );
		$this->prefix = trim( $prefix, '/' );
	}

	/**
	 * Files strictly after the cursor, in walk order.
	 *
	 * @param string|null $cursor Relative path of the last file already processed, or null to start from the beginning.
	 * @return \Generator<int, string> Relative paths.
	 */
	public function files_after( ?string $cursor ): \Generator {
		if ( '' !== $this->prefix && $this->exclusions->excludes( $this->prefix ) ) {
			return;
		}

		$after = ( null === $cursor || '' === $cursor ) ? array() : explode( '/', $cursor );

		yield from $this->walk( '', $after );
	}

	/**
	 * Walks one directory level, then recurses into subdirectories.
	 *
	 * @param string             $relative_dir Directory relative to the root ('' for the root).
	 * @param array<int, string> $after        Remaining path segments of the cursor at this level.
	 * @return \Generator<int, string>
	 */
	private function walk( string $relative_dir, array $after ): \Generator {
		$absolute_dir = '' === $relative_dir ? $this->root : $this->root . '/' . $relative_dir;
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- Unreadable directories are skipped by design.
		$names = @scandir( $absolute_dir );

		if ( false === $names ) {
			return;
		}

		$names = array_values( array_diff( $names, array( '.', '..' ) ) );
		sort( $names, SORT_STRING );

		$first = $after[0] ?? null;

		foreach ( $names as $name ) {
			if ( null !== $first && strcmp( $name, $first ) < 0 ) {
				continue;
			}

			$is_cursor_entry = null !== $first && $name === $first;
			$child_after     = $is_cursor_entry ? array_slice( $after, 1 ) : array();
			$child_relative  = '' === $relative_dir ? $name : $relative_dir . '/' . $name;
			$excluded_path   = '' === $this->prefix ? $child_relative : $this->prefix . '/' . $child_relative;
			$child_absolute  = $absolute_dir . '/' . $name;

			if ( is_link( $child_absolute ) ) {
				continue;
			}

			if ( is_dir( $child_absolute ) ) {
				$excluded_name  = in_array( $name, ScanPolicy::EXCLUDED_DIRECTORY_NAMES, true );
				$skip_directory = $excluded_name || $this->exclusions->excludes( $excluded_path );

				if ( $skip_directory ) {
					continue;
				}

				yield from $this->walk( $child_relative, $child_after );
				continue;
			}

			// The cursor file itself was already processed.
			if ( $is_cursor_entry || ! is_file( $child_absolute ) || $this->exclusions->excludes( $excluded_path ) ) {
				continue;
			}

			yield $child_relative;
		}
	}
}
