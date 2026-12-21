<?php
/**
 * Everything the scanner learned about one file.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Scanner;

defined( 'ABSPATH' ) || exit;

/**
 * The outcome of analysing one file.
 *
 * @param string|null          $skipped     Why the file was not analysed ('too_large' or 'unreadable'), or null.
 * @param string               $sha256      SHA-256 of the content (empty when skipped).
 * @param int                  $size        File size in bytes.
 * @param int                  $mtime       Modification time, Unix seconds.
 * @param bool                 $core_verified True when the content matches the official checksum.
 * @param array<int, Detection>      $detections  Findings for this file.
 */
final class FileAnalysis {

	/**
	 * Creates the analysis result.
	 *
	 * @param string|null           $skipped       Why the file was not analysed, or null.
	 * @param string                $sha256        SHA-256 of the content.
	 * @param int                   $size          Size in bytes.
	 * @param int                   $mtime         Modification time.
	 * @param bool                  $core_verified True when the content matches the official checksum.
	 * @param array<int, Detection> $detections Findings for this file.
	 */
	public function __construct(
		public readonly ?string $skipped,
		public readonly string $sha256,
		public readonly int $size,
		public readonly int $mtime,
		public readonly bool $core_verified,
		public readonly array $detections
	) {}
}
