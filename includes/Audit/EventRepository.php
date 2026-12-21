<?php
/**
 * Database access for the SecQRT activity log.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Audit;

defined( 'ABSPATH' ) || exit;

use SecQRT\Database\TableNames;

/**
 * Only this class writes to the events table. Table names come from TableNames, never from input.
 */
final class EventRepository {

	/**
	 * Inserts one event row.
	 *
	 * @param array<string, mixed> $row Column values, already sanitized by EventLogger.
	 * @return void
	 */
	public function insert( array $row ): void {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->insert( TableNames::full( $wpdb->prefix, TableNames::EVENTS ), $row );
	}

	/**
	 * Returns the most recent events, newest first. IP addresses are not returned.
	 *
	 * @param int $limit Maximum number of rows (1 to 100).
	 * @return list<array<string, mixed>>
	 */
	public function recent( int $limit ): array {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::EVENTS ) );
		$limit = max( 1, min( 100, $limit ) );

		// The table name is built from the trusted prefix and a fixed constant, so interpolating it is safe.
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, event_type, severity, message, user_id, created_at FROM {$table} " .
				'ORDER BY created_at DESC, id DESC LIMIT %d',
				$limit
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		if ( ! is_array( $rows ) ) {
			return array();
		}

		return array_values(
			array_map(
				static fn ( array $row ): array => array(
					'id'         => (int) $row['id'],
					'event_type' => (string) $row['event_type'],
					'severity'   => (string) $row['severity'],
					'message'    => (string) $row['message'],
					'user_id'    => (int) $row['user_id'],
					'created_at' => (string) $row['created_at'],
				),
				$rows
			)
		);
	}

	/**
	 * Casts database strings to their PHP types, so JSON responses carry numbers where the schema expects them.
	 *
	 * @param array<int, array<string, mixed>> $rows Rows from wpdb with ARRAY_A.
	 * @return list<array<string, mixed>>
	 */
	private static function hydrate( array $rows ): array {
		return array_values(
			array_map(
				static fn ( array $row ): array => array(
					'id'         => (int) $row['id'],
					'event_type' => (string) $row['event_type'],
					'severity'   => (string) $row['severity'],
					'message'    => (string) $row['message'],
					'user_id'    => (int) $row['user_id'],
					'created_at' => (string) $row['created_at'],
				),
				$rows
			)
		);
	}

	/**
	 * Most recent events of the given types, newest first.
	 *
	 * @param array<int, string> $types Event types to include.
	 * @param int                $limit Maximum rows (1 to 100).
	 * @return list<array<string, mixed>>
	 */
	public function recent_for_types( array $types, int $limit ): array {
		global $wpdb;

		if ( array() === $types ) {
			return array();
		}

		$table        = esc_sql( TableNames::full( $wpdb->prefix, TableNames::EVENTS ) );
		$placeholders = implode( ',', array_fill( 0, count( $types ), '%s' ) );
		$sql          = "SELECT id, event_type, severity, message, user_id, created_at FROM {$table} " .
			"WHERE event_type IN ({$placeholders}) ORDER BY created_at DESC, id DESC LIMIT %d";
		$params       = array_merge( $types, array( max( 1, min( 100, $limit ) ) ) );

		// The table name and the placeholder list are built from trusted values only, and every value is prepared.
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results( $wpdb->prepare( $sql, ...$params ), ARRAY_A );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return is_array( $rows ) ? array_values( $rows ) : array();
	}

	/**
	 * Event counts by severity since a time.
	 *
	 * @param string $since UTC timestamp.
	 * @return array<string, int>
	 */
	public function counts_by_severity_since( string $since ): array {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::EVENTS ) );
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT severity, COUNT(*) AS total FROM {$table} WHERE created_at >= %s GROUP BY severity",
				$since
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$counts = array();

		foreach ( is_array( $rows ) ? $rows : array() as $row ) {
			$counts[ (string) $row['severity'] ] = (int) $row['total'];
		}

		return $counts;
	}

	/**
	 * Events matching a filter, newest first, with the total for paging.
	 *
	 * @param ActivityFilter $filter Validated filter.
	 * @return array{items: list<array<string, mixed>>, total: int}
	 */
	public function search( ActivityFilter $filter ): array {
		global $wpdb;

		$table    = esc_sql( TableNames::full( $wpdb->prefix, TableNames::EVENTS ) );
		$severity = implode( ',', $filter->severities );
		$type     = $filter->type;
		$like     = '' === $filter->search ? '' : '%' . $wpdb->esc_like( $filter->search ) . '%';
		$offset   = ( $filter->page - 1 ) * $filter->per_page;

		// One fixed statement for every combination of filters. An empty value switches its filter off, so no
		// SQL is assembled at runtime and every value is prepared.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Prepared statement; the table name is passed through %i.
		$total = (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM %i WHERE ( %s = '' OR FIND_IN_SET( severity, %s ) > 0 )"
					. " AND ( %s = '' OR event_type = %s )"
					. " AND ( %s = '' OR message LIKE %s OR event_type LIKE %s )",
				$table,
				$severity,
				$severity,
				$type,
				$type,
				$like,
				$like,
				$like
			)
		);

		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT id, event_type, severity, message, user_id, created_at FROM %i'
					. " WHERE ( %s = '' OR FIND_IN_SET( severity, %s ) > 0 )"
					. " AND ( %s = '' OR event_type = %s )"
					. " AND ( %s = '' OR message LIKE %s OR event_type LIKE %s )"
					. ' ORDER BY created_at DESC, id DESC LIMIT %d OFFSET %d',
				$table,
				$severity,
				$severity,
				$type,
				$type,
				$like,
				$like,
				$like,
				$filter->per_page,
				$offset
			),
			ARRAY_A
		);

		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return array(
			'items' => is_array( $rows ) ? self::hydrate( $rows ) : array(),
			'total' => $total,
		);
	}

	/**
	 * Deletes events recorded before the cutoff.
	 *
	 * @param string $cutoff UTC timestamp in Y-m-d H:i:s format.
	 * @return int Number of rows deleted.
	 */
	public function delete_older_than( string $cutoff ): int {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::EVENTS ) );

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$deleted = $wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $cutoff ) );
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return is_int( $deleted ) ? $deleted : 0;
	}
}
