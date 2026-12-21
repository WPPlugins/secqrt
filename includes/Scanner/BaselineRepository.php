<?php
/**
 * File baseline: the first version of each file the scanner saw.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Scanner;

defined( 'ABSPATH' ) || exit;

use SecQRT\Database\TableNames;

/**
 * A first-observed baseline is not trusted: it is only a reference for change detection. Only a match against
 * the official WordPress checksums marks a baseline as verified.
 */
final class BaselineRepository {

	// Every query uses a table name built from the trusted prefix and TableNames, and every value is a placeholder.
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

	/**
	 * SHA-256 stored for a file's baseline.
	 *
	 * @param string $relative_path Path relative to the root.
	 * @return string|null
	 */
	public function sha256_for( string $relative_path ): ?string {
		global $wpdb;

		$table     = esc_sql( TableNames::full( $wpdb->prefix, TableNames::FILE_HASHES ) );
		$path_hash = hash( 'sha256', $relative_path );
		$value     = $wpdb->get_var( $wpdb->prepare( "SELECT sha256 FROM {$table} WHERE path_hash = %s", $path_hash ) );

		return is_string( $value ) ? $value : null;
	}

	/**
	 * Records the first observation of a file, or refreshes last-seen details for a known one.
	 *
	 * @param string $relative_path Path relative to the root.
	 * @param string $sha256        Content hash.
	 * @param int    $size          Size in bytes.
	 * @param int    $mtime         Modification time, Unix seconds.
	 * @param string $now           UTC timestamp.
	 * @return void
	 */
	public function record( string $relative_path, string $sha256, int $size, int $mtime, string $now ): void {
		$this->upsert( $relative_path, $sha256, $size, $mtime, $now, 'first_observed', 0 );
	}

	/**
	 * Stores a baseline that matched the official WordPress checksums.
	 *
	 * @param string $relative_path Path relative to the root.
	 * @param string $sha256        Content hash.
	 * @param int    $size          Size in bytes.
	 * @param int    $mtime         Modification time, Unix seconds.
	 * @param string $now           UTC timestamp.
	 * @return void
	 */
	public function verify( string $relative_path, string $sha256, int $size, int $mtime, string $now ): void {
		$this->upsert( $relative_path, $sha256, $size, $mtime, $now, 'wp_core_checksum', 1 );
	}

	/**
	 * Inserts a baseline, or updates it when the file was already known.
	 *
	 * @param string $relative_path Path relative to the root.
	 * @param string $sha256        Content hash.
	 * @param int    $size          Size in bytes.
	 * @param int    $mtime         Modification time.
	 * @param string $now           UTC timestamp.
	 * @param string $source        Baseline provenance.
	 * @param int    $verified      1 when matched against an official source.
	 * @return void
	 */
	private function upsert(
		string $relative_path,
		string $sha256,
		int $size,
		int $mtime,
		string $now,
		string $source,
		int $verified
	): void {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::FILE_HASHES ) );
		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (
					path,
					path_hash,
					sha256,
					file_size,
					file_mtime,
					baseline_source,
					baseline_verified,
					first_seen_at,
					last_seen_at
				)
				VALUES (%s, %s, %s, %d, %s, %s, %d, %s, %s)
				ON DUPLICATE KEY UPDATE
					file_size = VALUES(file_size),
					file_mtime = VALUES(file_mtime),
					last_seen_at = VALUES(last_seen_at),
					sha256 = IF(VALUES(baseline_verified) = 1, VALUES(sha256), sha256),
					baseline_source = IF(VALUES(baseline_verified) = 1, VALUES(baseline_source), baseline_source),
					baseline_verified = IF(VALUES(baseline_verified) = 1, 1, baseline_verified)",
				$relative_path,
				hash( 'sha256', $relative_path ),
				$sha256,
				$size,
				gmdate( 'Y-m-d H:i:s', $mtime > 0 ? $mtime : time() ),
				$source,
				$verified,
				$now,
				$now
			)
		);
	}

	// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
}
