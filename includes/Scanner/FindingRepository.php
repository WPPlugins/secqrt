<?php
/**
 * Database access for scanner findings.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Scanner;

defined( 'ABSPATH' ) || exit;

use SecQRT\Database\TableNames;

/**
 * A finding is identified by its fingerprint. Repeat detections update the existing row instead of creating
 * duplicates, and a resolved finding that reappears is reopened.
 */
final class FindingRepository {

	// Every query uses a table name built from the trusted prefix and TableNames, and every value is a placeholder.
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

	public const STATUSES = array( 'open', 'ignored', 'resolved' );

	/**
	 * Stores a detection, or refreshes the existing finding with the same fingerprint.
	 *
	 * @param Detection $detection Detection to store.
	 * @param int       $scan_id   Scan that produced it.
	 * @param string    $now       UTC timestamp.
	 * @return bool True when a new finding was created.
	 */
	public function save( Detection $detection, int $scan_id, string $now ): bool {
		global $wpdb;

		$table    = esc_sql( TableNames::full( $wpdb->prefix, TableNames::FINDINGS ) );
		$existing = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT id, status FROM {$table} WHERE fingerprint = %s ORDER BY id DESC LIMIT 1",
				$detection->fingerprint
			),
			ARRAY_A
		);

		if ( is_array( $existing ) ) {
			$fields = array(
				'scan_id'    => $scan_id,
				'updated_at' => $now,
			);

			if ( 'resolved' === $existing['status'] ) {
				$fields['status']      = 'open';
				$fields['resolved_at'] = null;
			}

			$wpdb->update( $table, $fields, array( 'id' => (int) $existing['id'] ) );

			return false;
		}

		$wpdb->insert(
			$table,
			array(
				'scan_id'     => $scan_id,
				'rule_key'    => $detection->rule_key,
				'category'    => $detection->category,
				'severity'    => $detection->severity,
				'confidence'  => $detection->confidence,
				'path'        => $detection->path,
				'path_hash'   => hash( 'sha256', $detection->path ),
				'title'       => $detection->title,
				'evidence'    => $detection->evidence,
				'remediation' => $detection->remediation,
				'status'      => 'open',
				'fingerprint' => $detection->fingerprint,
				'created_at'  => $now,
				'updated_at'  => $now,
			)
		);

		return true;
	}

	/**
	 * Finds a finding by ID.
	 *
	 * @param int $id Finding ID.
	 * @return array<string, mixed>|null
	 */
	public function find( int $id ): ?array {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::FINDINGS ) );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Lists findings with optional status and category filters.
	 *
	 * @param string             $status     One of STATUSES, or 'all'.
	 * @param array<int, string> $categories Categories to include. Empty means all.
	 * @param int                $page       Page number, from 1.
	 * @param int                $per_page   Rows per page (1 to 100).
	 * @return array{items: list<array<string, mixed>>, total: int}
	 */
	public function list( string $status, array $categories, int $page, int $per_page ): array {
		global $wpdb;

		$table    = esc_sql( TableNames::full( $wpdb->prefix, TableNames::FINDINGS ) );
		$status   = in_array( $status, self::STATUSES, true ) ? $status : '';
		$category = implode( ',', $categories );
		$per_page = max( 1, min( 100, $per_page ) );
		$offset   = ( max( 1, $page ) - 1 ) * $per_page;

		// One fixed statement. An empty value switches its filter off, so no SQL is assembled at runtime.
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i WHERE ( %s = '' OR status = %s )"
					. " AND ( %s = '' OR FIND_IN_SET( category, %s ) > 0 )",
				$table,
				$status,
				$status,
				$category,
				$category
			)
		);

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM %i WHERE ( %s = '' OR status = %s )"
					. " AND ( %s = '' OR FIND_IN_SET( category, %s ) > 0 )"
					. ' ORDER BY FIELD(severity, %s, %s, %s, %s), id DESC LIMIT %d OFFSET %d',
				$table,
				$status,
				$status,
				$category,
				$category,
				'critical',
				'high',
				'medium',
				'low',
				$per_page,
				$offset
			),
			ARRAY_A
		);

		return array(
			'items' => is_array( $rows ) ? array_values( $rows ) : array(),
			'total' => $total,
		);
	}

	/**
	 * Resolves open findings that a complete scan did not detect again.
	 *
	 * @param int    $scan_id      Scan that just completed.
	 * @param bool   $include_core Whether core-integrity findings may be resolved.
	 * @param string $now          UTC timestamp.
	 * @return int Number of findings resolved.
	 */
	public function resolve_not_seen_in( int $scan_id, bool $include_core, string $now ): int {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::FINDINGS ) );

		// Two complete statements, so no SQL fragment is assembled at runtime.
		if ( $include_core ) {
			$resolved = $wpdb->query(
				$wpdb->prepare(
					"UPDATE {$table} SET status = 'resolved', resolved_at = %s, updated_at = %s "
						. "WHERE status = 'open' AND (scan_id IS NULL OR scan_id <> %d)",
					$now,
					$now,
					$scan_id
				)
			);
		} else {
			$resolved = $wpdb->query(
				$wpdb->prepare(
					"UPDATE {$table} SET status = 'resolved', resolved_at = %s, updated_at = %s "
						. "WHERE status = 'open' AND (scan_id IS NULL OR scan_id <> %d) "
						. "AND category <> 'core_integrity'",
					$now,
					$now,
					$scan_id
				)
			);
		}

		return is_int( $resolved ) ? $resolved : 0;
	}

	/**
	 * Number of findings with a status.
	 *
	 * @param string $status open, ignored or resolved.
	 * @return int
	 */
	public function count_by_status( string $status ): int {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::FINDINGS ) );

		return (int) $wpdb->get_var(
			$wpdb->prepare( "SELECT COUNT(*) FROM {$table} WHERE status = %s", $status )
		);
	}

	/**
	 * Changes a finding's status.
	 *
	 * @param int    $id     Finding ID.
	 * @param string $status One of STATUSES.
	 * @param string $now    UTC timestamp.
	 * @return void
	 */
	public function set_status( int $id, string $status, string $now ): void {
		global $wpdb;

		$wpdb->update(
			TableNames::full( $wpdb->prefix, TableNames::FINDINGS ),
			array(
				'status'      => $status,
				'resolved_at' => 'resolved' === $status ? $now : null,
				'updated_at'  => $now,
			),
			array( 'id' => $id )
		);
	}

	// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
}
