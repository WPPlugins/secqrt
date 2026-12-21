<?php
/**
 * Database access for scans and the background job queue.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Scanner;

defined( 'ABSPATH' ) || exit;

use SecQRT\Database\TableNames;

/**
 * Claims are atomic: one UPDATE selects and locks a job, so two workers cannot run the same batch.
 * A lock that expires is recovered by the next claim, and that recovery counts as a failed attempt.
 */
final class ScanRepository {

	// Every query uses a table name built from the trusted prefix and TableNames, and every value is a placeholder.
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

	/** Columns a scan row may be updated with. */
	private const SCAN_COLUMNS = array(
		'status',
		'files_scanned',
		'findings_count',
		'error_code',
		'started_at',
		'finished_at',
	);

	/** Columns a job row may be updated with. */
	private const JOB_COLUMNS = array( 'status', 'checkpoint', 'run_after', 'last_error_code', 'scan_id' );

	/**
	 * Creates a scan row.
	 *
	 * @param string $trigger Who or what started the scan.
	 * @param int    $user_id User that started the scan, or 0 for automatic runs.
	 * @param string $now     UTC timestamp.
	 * @return int Scan ID.
	 */
	public function create_scan( string $trigger, int $user_id, string $now ): int {
		global $wpdb;

		$wpdb->insert(
			TableNames::full( $wpdb->prefix, TableNames::SCANS ),
			array(
				'scan_type'      => 'full',
				'status'         => 'queued',
				'trigger_source' => $trigger,
				'created_by'     => $user_id,
				'created_at'     => $now,
			)
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * Finds a scan by ID.
	 *
	 * @param int $id Scan ID.
	 * @return array<string, mixed>|null
	 */
	public function find( int $id ): ?array {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::SCANS ) );
		$row   = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );

		return is_array( $row ) ? $row : null;
	}

	/**
	 * The scan currently queued or running, if any.
	 *
	 * @return array<string, mixed>|null
	 */
	public function active(): ?array {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::SCANS ) );
		$row   = $wpdb->get_row(
			"SELECT * FROM {$table} WHERE status IN ('queued', 'running') ORDER BY id DESC "
			. 'LIMIT 1',
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Most recent scans, newest first.
	 *
	 * @param int $limit Number of rows (1 to 50).
	 * @return list<array<string, mixed>>
	 */
	public function recent( int $limit ): array {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::SCANS ) );
		$rows  = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", max( 1, min( 50, $limit ) ) ),
			ARRAY_A
		);

		return is_array( $rows ) ? array_values( $rows ) : array();
	}

	/**
	 * Most recent scan, or null when none has run.
	 *
	 * @return array<string, mixed>|null
	 */
	public function latest(): ?array {
		$rows = $this->recent( 1 );

		return $rows[0] ?? null;
	}

	/**
	 * Updates whitelisted scan columns.
	 *
	 * @param int                  $id     Scan ID.
	 * @param array<string, mixed> $fields Column values.
	 * @return void
	 */
	public function update_scan( int $id, array $fields ): void {
		global $wpdb;

		$this->update( TableNames::full( $wpdb->prefix, TableNames::SCANS ), $id, $fields, self::SCAN_COLUMNS );
	}

	/**
	 * Queues the first job for a scan.
	 *
	 * @param int    $scan_id   Scan ID.
	 * @param string $run_after UTC timestamp before which the job may not run.
	 * @param string $now       UTC timestamp.
	 * @return int Job ID.
	 */
	public function create_job( int $scan_id, string $run_after, string $now ): int {
		global $wpdb;

		$wpdb->insert(
			TableNames::full( $wpdb->prefix, TableNames::JOBS ),
			array(
				'job_type'   => 'scan_batch',
				'status'     => 'queued',
				'scan_id'    => $scan_id,
				'checkpoint' => '{}',
				'run_after'  => $run_after,
				'created_at' => $now,
				'updated_at' => $now,
			)
		);

		return (int) $wpdb->insert_id;
	}

	/**
	 * Atomically claims the next runnable job, or recovers one whose lock expired.
	 *
	 * @param string $token       Unique token identifying this claim.
	 * @param string $now         UTC timestamp.
	 * @param string $lock_until  UTC timestamp when the lock expires.
	 * @return array<string, mixed>|null The claimed job, or null when nothing is runnable.
	 */
	public function claim_next( string $token, string $now, string $lock_until ): ?array {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::JOBS ) );

		// Assignments run left to right, so attempts sees the status before this claim changes it.
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table}
				SET attempts = attempts + IF(
					status = 'running',
					1,
					0
				), status = 'running', lock_token = %s, locked_until = %s, updated_at = %s
				WHERE status IN ('queued', 'running') AND run_after <= %s AND (status = 'queued' OR locked_until < %s)
				ORDER BY id ASC LIMIT 1",
				$token,
				$lock_until,
				$now,
				$now,
				$now
			)
		);

		$job = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE lock_token = %s", $token ), ARRAY_A );

		return is_array( $job ) ? $job : null;
	}

	/**
	 * Releases a job the worker holds, and stores its new state.
	 *
	 * @param int                  $job_id Job ID.
	 * @param array<string, mixed> $fields Columns to set. Lock fields are always cleared.
	 * @return void
	 */
	public function release_job( int $job_id, array $fields ): void {
		global $wpdb;

		$fields['lock_token']   = null;
		$fields['locked_until'] = null;

		$this->update(
			TableNames::full( $wpdb->prefix, TableNames::JOBS ),
			$job_id,
			$fields,
			array_merge( self::JOB_COLUMNS, array( 'lock_token', 'locked_until' ) )
		);
	}

	/**
	 * Records a failed attempt on a job, incrementing its attempt count.
	 *
	 * @param int    $job_id     Job ID.
	 * @param string $error_code Short, non-sensitive error identifier.
	 * @param string $run_after  UTC timestamp before which the job may not retry.
	 * @param string $now        UTC timestamp.
	 * @return void
	 */
	public function record_failed_attempt( int $job_id, string $error_code, string $run_after, string $now ): void {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::JOBS ) );

		// Table name is trusted; values are placeholders.
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET attempts = attempts + 1, last_error_code = %s, run_after = "
					. "%s, status = 'queued', lock_token = NULL, locked_until = NULL, updated_at = %s "
					. 'WHERE id = %d',
				$error_code,
				$run_after,
				$now,
				$job_id
			)
		);
	}

	/**
	 * Attempt count of a job.
	 *
	 * @param int $job_id Job ID.
	 * @return int
	 */
	public function attempts( int $job_id ): int {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::JOBS ) );

		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT attempts FROM {$table} WHERE id = %d", $job_id ) );
	}

	/**
	 * Cancels every unfinished job of a scan.
	 *
	 * @param int    $scan_id Scan ID.
	 * @param string $now     UTC timestamp.
	 * @return void
	 */
	public function cancel_jobs( int $scan_id, string $now ): void {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::JOBS ) );
		$wpdb->query(
			$wpdb->prepare(
				"UPDATE {$table} SET status = 'cancelled', lock_token = NULL, locked_until = "
				. "NULL, updated_at = %s WHERE scan_id = %d AND status IN ('queued', 'running')",
				$now,
				$scan_id
			)
		);
	}

	/**
	 * Applies a column update restricted to an allow-list.
	 *
	 * @param string               $table   Fully prefixed table name.
	 * @param int                  $id      Row ID.
	 * @param array<string, mixed> $fields  Values to set.
	 * @param array<int, string>   $allowed Columns that may be set.
	 * @return void
	 */
	private function update( string $table, int $id, array $fields, array $allowed ): void {
		global $wpdb;

		$data = array_intersect_key( $fields, array_flip( $allowed ) );

		if ( array() === $data ) {
			return;
		}

		$wpdb->update( $table, $data, array( 'id' => $id ) );
	}

	// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
}
