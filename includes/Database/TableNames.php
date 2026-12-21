<?php
/**
 * Canonical SecQRT table names.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Database;

defined( 'ABSPATH' ) || exit;

/**
 * Resolves SecQRT table names using the active site's $wpdb prefix.
 *
 * On multisite the prefix is already per-site (wp_2_, wp_3_, ...), so every
 * sub-site gets its own SecQRT tables without extra naming logic.
 */
final class TableNames {

	public const SCANS           = 'secqrt_scans';
	public const JOBS            = 'secqrt_jobs';
	public const FINDINGS        = 'secqrt_findings';
	public const FILE_HASHES     = 'secqrt_file_hashes';
	public const EVENTS          = 'secqrt_events';
	public const BLOCKED_IPS     = 'secqrt_blocked_ips';
	public const LOGIN_ATTEMPTS  = 'secqrt_login_attempts';
	public const RULES           = 'secqrt_rules';
	public const VULNERABILITIES = 'secqrt_vulnerabilities';
	public const NOTIFICATIONS   = 'secqrt_notifications';

	/**
	 * Returns every SecQRT table name, prefixed for the given site.
	 *
	 * @param string $prefix Table prefix, normally $wpdb->prefix.
	 * @return list<string>
	 */
	public static function all( string $prefix ): array {
		return array_map(
			static fn ( string $table ): string => $prefix . $table,
			self::logical_names()
		);
	}

	/**
	 * Returns the fully prefixed name for a logical table constant.
	 *
	 * @param string $prefix Table prefix, normally $wpdb->prefix.
	 * @param string $table  One of the table name constants on this class.
	 * @return string
	 */
	public static function full( string $prefix, string $table ): string {
		return $prefix . $table;
	}

	/**
	 * Logical (unprefixed) table names.
	 *
	 * @return list<string>
	 */
	private static function logical_names(): array {
		return array(
			self::SCANS,
			self::JOBS,
			self::FINDINGS,
			self::FILE_HASHES,
			self::EVENTS,
			self::BLOCKED_IPS,
			self::LOGIN_ATTEMPTS,
			self::RULES,
			self::VULNERABILITIES,
			self::NOTIFICATIONS,
		);
	}
}
