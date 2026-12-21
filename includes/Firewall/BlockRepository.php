<?php
/**
 * Database access for IP blocks.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Firewall;

defined( 'ABSPATH' ) || exit;

use SecQRT\Database\TableNames;

/**
 * A block with no expiry (blocked_until NULL) is a manual permanent block. Temporary blocks expire by time, so
 * an expired row is inactive even before the daily cleanup removes it.
 */
final class BlockRepository {

	// Every query uses a table name built from the trusted prefix and TableNames, and every value is a placeholder.
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

	/**
	 * Active block for an address, if any.
	 *
	 * @param string $ip  Address.
	 * @param string $now UTC timestamp.
	 * @return array<string, mixed>|null
	 */
	public function find_active( string $ip, string $now ): ?array {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::BLOCKED_IPS ) );
		$row   = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE ip_address = %s " .
				'AND (blocked_until IS NULL OR blocked_until > %s) LIMIT 1',
				$ip,
				$now
			),
			ARRAY_A
		);

		return is_array( $row ) ? $row : null;
	}

	/**
	 * Creates or replaces the block for an address.
	 *
	 * @param string      $ip         Address.
	 * @param string|null $until      UTC expiry, or null for a permanent block.
	 * @param string      $reason     Short reason code.
	 * @param int         $created_by User who created the block, or 0 for automatic blocks.
	 * @param string      $now        UTC timestamp.
	 * @return void
	 */
	public function upsert( string $ip, ?string $until, string $reason, int $created_by, string $now ): void {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::BLOCKED_IPS ) );

		$wpdb->query(
			$wpdb->prepare(
				"INSERT INTO {$table} (ip_address, reason, hits, blocked_until, created_by, created_at)
				VALUES (%s, %s, 0, %s, %d, %s)
				ON DUPLICATE KEY UPDATE reason = VALUES(reason), blocked_until = VALUES(blocked_until),
				created_by = VALUES(created_by), created_at = VALUES(created_at)",
				$ip,
				$reason,
				$until,
				$created_by,
				$now
			)
		);
	}

	/**
	 * Removes the block for an address.
	 *
	 * @param string $ip Address.
	 * @return void
	 */
	public function remove( string $ip ): void {
		global $wpdb;

		$wpdb->delete( TableNames::full( $wpdb->prefix, TableNames::BLOCKED_IPS ), array( 'ip_address' => $ip ) );
	}

	/**
	 * Counts a request that hit an active block.
	 *
	 * @param string $ip Address.
	 * @return void
	 */
	public function increment_hits( string $ip ): void {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::BLOCKED_IPS ) );

		$wpdb->query( $wpdb->prepare( "UPDATE {$table} SET hits = hits + 1 WHERE ip_address = %s", $ip ) );
	}

	/**
	 * Active blocks, most recent first.
	 *
	 * @param string $now   UTC timestamp.
	 * @param int    $limit Maximum rows (1 to 200).
	 * @return list<array<string, mixed>>
	 */
	public function list_active( string $now, int $limit ): array {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::BLOCKED_IPS ) );
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE blocked_until IS NULL OR blocked_until > %s " .
				'ORDER BY created_at DESC LIMIT %d',
				$now,
				max( 1, min( 200, $limit ) )
			),
			ARRAY_A
		);

		return is_array( $rows ) ? array_values( $rows ) : array();
	}

	/**
	 * Deletes blocks whose expiry has passed.
	 *
	 * @param string $now UTC timestamp.
	 * @return void
	 */
	public function delete_expired( string $now ): void {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::BLOCKED_IPS ) );

		$wpdb->query(
			$wpdb->prepare( "DELETE FROM {$table} WHERE blocked_until IS NOT NULL AND blocked_until <= %s", $now )
		);
	}

	// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
}
