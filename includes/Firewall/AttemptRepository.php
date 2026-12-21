<?php
/**
 * Database access for login attempts.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Firewall;

defined( 'ABSPATH' ) || exit;

use SecQRT\Database\TableNames;

/**
 * Stores the address, the username that was tried, and the outcome. Passwords, hashes, cookies and tokens are
 * never passed to this class.
 */
final class AttemptRepository {

	// Every query uses a table name built from the trusted prefix and TableNames, and every value is a placeholder.
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

	/**
	 * Records one attempt.
	 *
	 * @param string $ip       Client address.
	 * @param string $username Username that was tried, truncated to the column width.
	 * @param string $outcome  failed or success.
	 * @param string $now      UTC timestamp.
	 * @return void
	 */
	public function record( string $ip, string $username, string $outcome, string $now ): void {
		global $wpdb;

		$wpdb->insert(
			TableNames::full( $wpdb->prefix, TableNames::LOGIN_ATTEMPTS ),
			array(
				'ip_address' => $ip,
				'username'   => mb_substr( $username, 0, 60 ),
				'outcome'    => $outcome,
				'created_at' => $now,
			)
		);
	}

	/**
	 * Failed attempts from an address since a time.
	 *
	 * @param string $ip    Client address.
	 * @param string $since UTC timestamp.
	 * @return int
	 */
	public function failures_since( string $ip, string $since ): int {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::LOGIN_ATTEMPTS ) );

		return (int) $wpdb->get_var(
			$wpdb->prepare(
				"SELECT COUNT(*) FROM {$table} WHERE ip_address = %s AND outcome = 'failed' AND created_at >= %s",
				$ip,
				$since
			)
		);
	}

	/**
	 * Most recent attempts, newest first.
	 *
	 * @param int $limit Maximum rows (1 to 200).
	 * @return list<array<string, mixed>>
	 */
	public function recent( int $limit ): array {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::LOGIN_ATTEMPTS ) );
		$rows  = $wpdb->get_results(
			$wpdb->prepare( "SELECT * FROM {$table} ORDER BY id DESC LIMIT %d", max( 1, min( 200, $limit ) ) ),
			ARRAY_A
		);

		return is_array( $rows ) ? array_values( $rows ) : array();
	}

	/**
	 * Deletes attempts older than the cutoff.
	 *
	 * @param string $cutoff UTC timestamp.
	 * @return void
	 */
	public function delete_older_than( string $cutoff ): void {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::LOGIN_ATTEMPTS ) );

		$wpdb->query( $wpdb->prepare( "DELETE FROM {$table} WHERE created_at < %s", $cutoff ) );
	}

	// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
}
