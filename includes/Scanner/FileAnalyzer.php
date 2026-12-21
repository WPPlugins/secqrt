<?php
/**
 * Runs every file-level check on one file.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Scanner;

defined( 'ABSPATH' ) || exit;

/**
 * Reads each file at most once and never executes it. Analysis is read-only: the scanner records findings
 * and never removes, moves, or changes a file.
 */
final class FileAnalyzer {

	/**
	 * Creates the analyser.
	 *
	 * @param array<string, string>|null $core_checksums Official MD5 map, or null when unavailable.
	 * @param int                        $now            Current Unix time, used for recency checks.
	 * @param string                     $uploads_prefix Scanner-relative prefix for the uploads directory.
	 */
	public function __construct(
		private ?array $core_checksums,
		private int $now,
		private string $uploads_prefix = 'wp-content/uploads'
	) {}

	/**
	 * Analyses one file.
	 *
	 * @param string      $relative_path   Path relative to the WordPress root.
	 * @param string      $absolute_path   Absolute path on disk.
	 * @param string|null $baseline_sha256 SHA-256 recorded the first time this file was seen, or null.
	 * @return FileAnalysis
	 */
	public function analyse( string $relative_path, string $absolute_path, ?string $baseline_sha256 ): FileAnalysis {
		// phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- A failed stat is reported as unreadable below.
		$size  = (int) @filesize( $absolute_path );
		$mtime = (int) @filemtime( $absolute_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged

		if ( $size > ScanPolicy::MAX_FILE_BYTES ) {
			return $this->skipped( 'too_large', $size, $mtime );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file, read as bytes.
		$content = is_readable( $absolute_path ) ? file_get_contents( $absolute_path ) : false;

		if ( false === $content ) {
			return $this->skipped( 'unreadable', $size, $mtime );
		}

		$sha256        = hash( 'sha256', $content );
		$detections    = array();
		$core_verified = false;

		if ( ScanPolicy::is_core_path( $relative_path ) && null !== $this->core_checksums ) {
			[ $core_verified, $core_detections ] = $this->core_checks( $relative_path, $content );
			$detections                          = array_merge( $detections, $core_detections );
		}

		if ( ScanPolicy::is_php_file( $relative_path ) ) {
			$detections = array_merge( $detections, $this->code_checks( $relative_path, $content ) );
		}

		if ( ScanPolicy::is_upload_path( $relative_path, $this->uploads_prefix ) ) {
			$detections = array_merge( $detections, $this->upload_checks( $relative_path, $mtime ) );
		}

		if ( null !== $baseline_sha256 && $baseline_sha256 !== $sha256 && ! $core_verified ) {
			$detections[] = Detection::for_rule(
				'baseline_changed',
				$relative_path,
				'Content differs from the first recorded version.'
			);
		}

		return new FileAnalysis( null, $sha256, $size, $mtime, $core_verified, $detections );
	}

	/**
	 * Compares a core-location file with the official checksum list.
	 *
	 * @param string $relative_path Path relative to the root.
	 * @param string $content       File content.
	 * @return array{0: bool, 1: list<Detection>} Whether the file matches the official release, and any findings.
	 */
	private function core_checks( string $relative_path, string $content ): array {
		$checksums = $this->core_checksums ?? array();

		if ( ! isset( $checksums[ $relative_path ] ) ) {
			if ( ScanPolicy::is_php_file( $relative_path ) ) {
				$unexpected = Detection::for_rule(
					'core_unexpected',
					$relative_path,
					'Not part of the official WordPress release.'
				);

				return array(
					false,
					array( $unexpected ),
				);
			}

			return array( false, array() );
		}

		if ( hash_equals( $checksums[ $relative_path ], md5( $content ) ) ) {
			return array( true, array() );
		}

		return array(
			false,
			array( Detection::for_rule( 'core_modified', $relative_path, 'MD5 differs from the official release.' ) ),
		);
	}

	/**
	 * Signature and heuristic checks for PHP content.
	 *
	 * @param string $relative_path Path relative to the root.
	 * @param string $content       File content.
	 * @return list<Detection>
	 */
	private function code_checks( string $relative_path, string $content ): array {
		$detections = array();

		foreach ( SignatureScanner::matches( $content ) as $signature ) {
			$detections[] = Detection::for_rule( 'signature_webshell', $relative_path, 'Signature: ' . $signature );
		}

		$heuristic = HeuristicScanner::analyse( $content );

		if ( $heuristic['score'] >= HeuristicScanner::THRESHOLD ) {
			$confidence   = $heuristic['score'] >= HeuristicScanner::HIGH_CONFIDENCE_SCORE ? 'high' : null;
			$detections[] = Detection::for_rule(
				'heuristic_suspicious',
				$relative_path,
				sprintf(
					'Indicators: %s. Score %d. First at line %d.',
					implode( ', ', $heuristic['indicators'] ),
					$heuristic['score'],
					(int) $heuristic['first_line']
				),
				$confidence
			);
		}

		return $detections;
	}

	/**
	 * Location and recency checks for files in the uploads folder.
	 *
	 * @param string $relative_path Path relative to the root.
	 * @param int    $mtime         Modification time.
	 * @return list<Detection>
	 */
	private function upload_checks( string $relative_path, int $mtime ): array {
		$detections = array();
		$name       = basename( $relative_path );

		if ( ScanPolicy::has_php_extension( $name ) ) {
			$detections[] = Detection::for_rule(
				'php_in_uploads',
				$relative_path,
				'File name carries a PHP extension.'
			);
		}

		$age = $this->now - $mtime;

		if ( ScanPolicy::is_php_file( $relative_path ) && $mtime > 0 && $age <= ScanPolicy::RECENT_WINDOW_SECONDS ) {
			$detections[] = Detection::for_rule(
				'recently_modified',
				$relative_path,
				'Modified within the last 48 hours.'
			);
		}

		return $detections;
	}

	/**
	 * Result for a file that could not be analysed.
	 *
	 * @param string $reason Skip reason.
	 * @param int    $size   File size.
	 * @param int    $mtime  Modification time.
	 * @return FileAnalysis
	 */
	private function skipped( string $reason, int $size, int $mtime ): FileAnalysis {
		return new FileAnalysis( $reason, '', $size, $mtime, false, array() );
	}
}
