<?php
/**
 * Version 1: creates the SecQRT core tables.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Database\Migrations;

defined( 'ABSPATH' ) || exit;

use SecQRT\Database\SchemaInspector;
use SecQRT\Database\TableNames;

/**
 * Creates the ten SecQRT tables defined in the product specification.
 *
 * Design notes:
 * - Timestamps are stored in UTC (DATETIME, written by the application).
 * - Paths are stored relative to ABSPATH, with a fixed-length SHA-256 path hash for indexing.
 * - Indexes stay within the 767-byte InnoDB key prefix limit under utf8mb4 for older MySQL/MariaDB.
 * - High-volume logs live in custom tables, never in wp_options.
 */
final class CreateCoreTables implements Migration {

	/**
	 * {@inheritDoc}
	 */
	public function version(): int {
		return 1;
	}

	/**
	 * {@inheritDoc}
	 */
	public function description(): string {
		return 'Create core SecQRT tables';
	}

	/**
	 * Creates the tables with dbDelta() and verifies that each one exists.
	 *
	 * @param \wpdb $wpdb Global database handle.
	 * @return void
	 * @throws \RuntimeException When a table is missing after dbDelta().
	 */
	public function up( \wpdb $wpdb ): void {
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		dbDelta( self::statements( $wpdb->prefix, $wpdb->get_charset_collate() ) );

		$this->verify_tables_exist( $wpdb );
	}

	/**
	 * Builds the CREATE TABLE statements for all ten core tables.
	 *
	 * @param string $prefix          WordPress table prefix.
	 * @param string $charset_collate Database charset and collation clause.
	 * @return list<string>
	 */
	public static function statements( string $prefix, string $charset_collate ): array {
		$scans        = esc_sql( TableNames::full( $prefix, TableNames::SCANS ) );
		$jobs         = esc_sql( TableNames::full( $prefix, TableNames::JOBS ) );
		$findings     = esc_sql( TableNames::full( $prefix, TableNames::FINDINGS ) );
		$file_hashes  = esc_sql( TableNames::full( $prefix, TableNames::FILE_HASHES ) );
		$events       = esc_sql( TableNames::full( $prefix, TableNames::EVENTS ) );
		$blocked_ips  = esc_sql( TableNames::full( $prefix, TableNames::BLOCKED_IPS ) );
		$login_tries  = esc_sql( TableNames::full( $prefix, TableNames::LOGIN_ATTEMPTS ) );
		$rules        = esc_sql( TableNames::full( $prefix, TableNames::RULES ) );
		$vulns        = esc_sql( TableNames::full( $prefix, TableNames::VULNERABILITIES ) );
		$notification = esc_sql( TableNames::full( $prefix, TableNames::NOTIFICATIONS ) );

		return array(
			"CREATE TABLE {$scans} (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				scan_type VARCHAR(32) NOT NULL,
				status VARCHAR(20) NOT NULL,
				trigger_source VARCHAR(20) NOT NULL,
				files_total INT(10) UNSIGNED NOT NULL DEFAULT 0,
				files_scanned INT(10) UNSIGNED NOT NULL DEFAULT 0,
				findings_count INT(10) UNSIGNED NOT NULL DEFAULT 0,
				error_code VARCHAR(64) NULL,
				created_by BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
				created_at DATETIME NOT NULL,
				started_at DATETIME NULL,
				finished_at DATETIME NULL,
				PRIMARY KEY  (id),
				KEY status_created (status, created_at),
				KEY created_at (created_at)
			) {$charset_collate};",

			"CREATE TABLE {$jobs} (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				job_type VARCHAR(32) NOT NULL,
				status VARCHAR(20) NOT NULL,
				scan_id BIGINT(20) UNSIGNED NULL,
				payload LONGTEXT NULL,
				checkpoint LONGTEXT NULL,
				attempts TINYINT(3) UNSIGNED NOT NULL DEFAULT 0,
				max_attempts TINYINT(3) UNSIGNED NOT NULL DEFAULT 3,
				lock_token CHAR(36) NULL,
				locked_until DATETIME NULL,
				run_after DATETIME NOT NULL,
				last_error_code VARCHAR(64) NULL,
				created_at DATETIME NOT NULL,
				updated_at DATETIME NOT NULL,
				PRIMARY KEY  (id),
				KEY status_run_after (status, run_after),
				KEY scan_id (scan_id),
				KEY locked_until (locked_until)
			) {$charset_collate};",

			"CREATE TABLE {$findings} (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				scan_id BIGINT(20) UNSIGNED NULL,
				rule_key VARCHAR(100) NOT NULL,
				category VARCHAR(32) NOT NULL,
				severity VARCHAR(16) NOT NULL,
				confidence VARCHAR(16) NOT NULL,
				path VARCHAR(512) NULL,
				path_hash CHAR(64) NULL,
				title VARCHAR(255) NOT NULL,
				evidence TEXT NULL,
				remediation TEXT NULL,
				status VARCHAR(20) NOT NULL DEFAULT 'open',
				fingerprint CHAR(64) NOT NULL,
				created_at DATETIME NOT NULL,
				updated_at DATETIME NOT NULL,
				resolved_at DATETIME NULL,
				PRIMARY KEY  (id),
				KEY scan_id (scan_id),
				KEY status_severity (status, severity),
				KEY path_hash (path_hash),
				KEY fingerprint (fingerprint)
			) {$charset_collate};",

			"CREATE TABLE {$file_hashes} (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				path VARCHAR(512) NOT NULL,
				path_hash CHAR(64) NOT NULL,
				sha256 CHAR(64) NOT NULL,
				file_size BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
				file_mtime DATETIME NULL,
				baseline_source VARCHAR(32) NOT NULL,
				baseline_verified TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
				first_seen_at DATETIME NOT NULL,
				last_seen_at DATETIME NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY path_hash (path_hash),
				KEY baseline_source (baseline_source)
			) {$charset_collate};",

			"CREATE TABLE {$events} (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				event_type VARCHAR(64) NOT NULL,
				severity VARCHAR(16) NOT NULL,
				user_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
				ip_address VARCHAR(45) NULL,
				object_type VARCHAR(32) NULL,
				object_id BIGINT(20) UNSIGNED NULL,
				message VARCHAR(255) NOT NULL,
				context LONGTEXT NULL,
				created_at DATETIME NOT NULL,
				PRIMARY KEY  (id),
				KEY created_at (created_at),
				KEY event_type_created (event_type, created_at),
				KEY user_id (user_id)
			) {$charset_collate};",

			"CREATE TABLE {$blocked_ips} (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				ip_address VARCHAR(45) NOT NULL,
				reason VARCHAR(64) NOT NULL,
				hits INT(10) UNSIGNED NOT NULL DEFAULT 0,
				blocked_until DATETIME NULL,
				created_by BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
				created_at DATETIME NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY ip_address (ip_address),
				KEY blocked_until (blocked_until)
			) {$charset_collate};",

			"CREATE TABLE {$login_tries} (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				ip_address VARCHAR(45) NOT NULL,
				username VARCHAR(60) NULL,
				outcome VARCHAR(20) NOT NULL,
				created_at DATETIME NOT NULL,
				PRIMARY KEY  (id),
				KEY ip_created (ip_address, created_at),
				KEY created_at (created_at)
			) {$charset_collate};",

			"CREATE TABLE {$rules} (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				rule_key VARCHAR(100) NOT NULL,
				rule_type VARCHAR(32) NOT NULL,
				severity VARCHAR(16) NOT NULL,
				enabled TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
				config LONGTEXT NULL,
				source VARCHAR(32) NOT NULL,
				rule_version INT(10) UNSIGNED NOT NULL DEFAULT 1,
				updated_at DATETIME NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY rule_key (rule_key),
				KEY rule_type (rule_type)
			) {$charset_collate};",

			"CREATE TABLE {$vulns} (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				source VARCHAR(32) NOT NULL,
				advisory_id VARCHAR(64) NOT NULL,
				cve_id VARCHAR(32) NULL,
				component_type VARCHAR(16) NOT NULL,
				component_slug VARCHAR(191) NOT NULL,
				affected_versions VARCHAR(191) NULL,
				fixed_in VARCHAR(64) NULL,
				severity VARCHAR(16) NOT NULL,
				title VARCHAR(255) NOT NULL,
				advisory_url VARCHAR(512) NULL,
				published_at DATETIME NULL,
				fetched_at DATETIME NOT NULL,
				PRIMARY KEY  (id),
				UNIQUE KEY advisory_component (source(16), advisory_id(48), component_slug(120)),
				KEY component (component_type, component_slug(170))
			) {$charset_collate};",

			"CREATE TABLE {$notification} (
				id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
				channel VARCHAR(32) NOT NULL,
				notification_type VARCHAR(64) NOT NULL,
				recipient VARCHAR(191) NULL,
				subject VARCHAR(255) NOT NULL,
				status VARCHAR(20) NOT NULL,
				attempts TINYINT(3) UNSIGNED NOT NULL DEFAULT 0,
				last_error_code VARCHAR(64) NULL,
				created_at DATETIME NOT NULL,
				sent_at DATETIME NULL,
				PRIMARY KEY  (id),
				KEY status_created (status, created_at)
			) {$charset_collate};",
		);
	}

	/**
	 * Confirms every expected table exists after dbDelta().
	 *
	 * The dbDelta() function reports problems only through its return value and does not throw,
	 * so a silent failure would otherwise be recorded as a successful migration.
	 *
	 * @param \wpdb $wpdb Global database handle.
	 * @return void
	 * @throws \RuntimeException When a table is missing.
	 */
	private function verify_tables_exist( \wpdb $wpdb ): void {
		$missing = SchemaInspector::missing_tables( $wpdb );

		if ( array() !== $missing ) {
			throw new \RuntimeException( 'Missing tables after migration: ' . esc_html( implode( ', ', $missing ) ) );
		}
	}
}
