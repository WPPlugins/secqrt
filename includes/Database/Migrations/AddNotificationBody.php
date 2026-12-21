<?php
/**
 * Version 2: stores the message body of queued notifications.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Database\Migrations;

defined( 'ABSPATH' ) || exit;

use SecQRT\Database\TableNames;

/**
 * The version 1 queue table had no body column, so a queued email could not be sent later.
 * dbDelta() adds the column to an existing table and leaves the rows in place.
 */
final class AddNotificationBody implements Migration {

	/**
	 * {@inheritDoc}
	 */
	public function version(): int {
		return 2;
	}

	/**
	 * {@inheritDoc}
	 */
	public function description(): string {
		return 'Store notification message bodies';
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param \wpdb $wpdb Global database handle.
	 * @return void
	 * @throws \RuntimeException When the column is missing afterwards.
	 */
	public function up( \wpdb $wpdb ): void {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::NOTIFICATIONS ) );

		dbDelta( self::statement( $wpdb->prefix, $wpdb->get_charset_collate() ) );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Trusted table name from TableNames.
		$columns = $wpdb->get_results( "SHOW COLUMNS FROM {$table} LIKE 'body'" );

		if ( ! is_array( $columns ) || array() === $columns ) {
			throw new \RuntimeException( 'The notification body column is missing after migration.' );
		}
	}

	/**
	 * Builds the CREATE TABLE statement passed to dbDelta().
	 *
	 * @param string $prefix          WordPress table prefix.
	 * @param string $charset_collate Database charset and collation clause.
	 * @return string
	 */
	public static function statement( string $prefix, string $charset_collate ): string {
		$table = esc_sql( TableNames::full( $prefix, TableNames::NOTIFICATIONS ) );

		return "CREATE TABLE {$table} (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				channel VARCHAR(32) NOT NULL,
				notification_type VARCHAR(64) NOT NULL,
				recipient VARCHAR(191) NULL,
				subject VARCHAR(255) NOT NULL,
				body LONGTEXT NULL,
				status VARCHAR(20) NOT NULL,
				attempts TINYINT(3) UNSIGNED NOT NULL DEFAULT 0,
				last_error_code VARCHAR(64) NULL,
				created_at DATETIME NOT NULL,
				sent_at DATETIME NULL,
				PRIMARY KEY  (id),
				KEY status_created (status, created_at)
			) {$charset_collate};";
	}
}
