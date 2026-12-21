<?php
/**
 * Real, read-only environment diagnostics.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Support;

defined( 'ABSPATH' ) || exit;

use SecQRT\Core\Installer;
use SecQRT\Database\SchemaInspector;

/**
 * Produces the System Status checks.
 *
 * These are live measurements of the current site, not demo data. Results never
 * include filesystem paths, database credentials or other secrets.
 */
final class SystemDiagnostics {

	/**
	 * Runs every check.
	 *
	 * @return list<array{id: string, label: string, status: string, value: string, detail: string}>
	 */
	public function run(): array {
		return array(
			$this->php_version(),
			$this->wordpress_version(),
			$this->database_version(),
			$this->schema_version(),
			$this->tables_present(),
			$this->https(),
			$this->debug_mode(),
			$this->cron_mode(),
			$this->memory_limit(),
			$this->protection(),
		);
	}

	/**
	 * Checks the PHP version against the plugin minimum.
	 *
	 * @return array{id: string, label: string, status: string, value: string, detail: string}
	 */
	private function php_version(): array {
		$ok = version_compare( PHP_VERSION, '8.1', '>=' );

		return $this->check(
			'php_version',
			__( 'PHP version', 'secqrt' ),
			$ok ? 'ok' : 'warning',
			PHP_VERSION,
			$ok
				? __( 'Meets the SecQRT minimum of PHP 8.1.', 'secqrt' )
				: __( 'SecQRT requires PHP 8.1 or newer.', 'secqrt' )
		);
	}

	/**
	 * Checks the WordPress core version against the plugin minimum.
	 *
	 * @return array{id: string, label: string, status: string, value: string, detail: string}
	 */
	private function wordpress_version(): array {
		$version = (string) get_bloginfo( 'version' );
		$ok      = version_compare( $version, '6.4', '>=' );

		return $this->check(
			'wordpress_version',
			__( 'WordPress version', 'secqrt' ),
			$ok ? 'ok' : 'warning',
			$version,
			$ok
				? __( 'Meets the SecQRT minimum of WordPress 6.4.', 'secqrt' )
				: __( 'SecQRT requires WordPress 6.4 or newer.', 'secqrt' )
		);
	}

	/**
	 * Reports the MySQL or MariaDB server version.
	 *
	 * @return array{id: string, label: string, status: string, value: string, detail: string}
	 */
	private function database_version(): array {
		global $wpdb;

		$version = (string) $wpdb->db_version();

		return $this->check(
			'database_version',
			__( 'Database server', 'secqrt' ),
			'info',
			'' !== $version ? $version : __( 'Unknown', 'secqrt' ),
			__( 'MySQL or MariaDB version reported by the server.', 'secqrt' )
		);
	}

	/**
	 * Checks that the SecQRT schema version has been recorded.
	 *
	 * @return array{id: string, label: string, status: string, value: string, detail: string}
	 */
	private function schema_version(): array {
		$installed = (int) get_option( Installer::OPTION_DB_VERSION, 0 );
		$ok        = $installed > 0;

		return $this->check(
			'schema_version',
			__( 'Database schema', 'secqrt' ),
			$ok ? 'ok' : 'warning',
			sprintf(
				/* translators: %d: database schema version number. */
				__( 'Version %d', 'secqrt' ),
				$installed
			),
			$ok
				? __( 'The SecQRT schema has been installed.', 'secqrt' )
				: __( 'The SecQRT schema has not been installed. Deactivate and reactivate the plugin.', 'secqrt' )
		);
	}

	/**
	 * Checks that every SecQRT table exists.
	 *
	 * @return array{id: string, label: string, status: string, value: string, detail: string}
	 */
	private function tables_present(): array {
		global $wpdb;

		$counts = SchemaInspector::table_counts( $wpdb );
		$ok     = $counts['found'] === $counts['expected'];

		return $this->check(
			'tables_present',
			__( 'Database tables', 'secqrt' ),
			$ok ? 'ok' : 'warning',
			sprintf(
				/* translators: 1: number of SecQRT tables found, 2: number of SecQRT tables expected. */
				__( '%1$d of %2$d', 'secqrt' ),
				$counts['found'],
				$counts['expected']
			),
			$ok
				? __( 'All SecQRT tables exist.', 'secqrt' )
				: __( 'Some SecQRT tables are missing. Deactivate and reactivate the plugin to repair them.', 'secqrt' )
		);
	}

	/**
	 * Reports whether the current request was served over HTTPS.
	 *
	 * @return array{id: string, label: string, status: string, value: string, detail: string}
	 */
	private function https(): array {
		$ok = is_ssl();

		return $this->check(
			'https',
			__( 'HTTPS', 'secqrt' ),
			$ok ? 'ok' : 'warning',
			$ok ? __( 'Enabled', 'secqrt' ) : __( 'Not detected', 'secqrt' ),
			$ok
				? __( 'The current request was served over HTTPS.', 'secqrt' )
				: __( 'This request was not served over HTTPS. Use HTTPS for the admin area and logins.', 'secqrt' )
		);
	}

	/**
	 * Reports whether WP_DEBUG is enabled.
	 *
	 * @return array{id: string, label: string, status: string, value: string, detail: string}
	 */
	private function debug_mode(): array {
		$enabled = defined( 'WP_DEBUG' ) && WP_DEBUG;

		return $this->check(
			'debug_mode',
			__( 'Debug mode', 'secqrt' ),
			$enabled ? 'warning' : 'ok',
			$enabled ? __( 'Enabled', 'secqrt' ) : __( 'Disabled', 'secqrt' ),
			$enabled
				? __( 'WP_DEBUG is on. Disable it on production sites to avoid leaking error details.', 'secqrt' )
				: __( 'WP_DEBUG is off.', 'secqrt' )
		);
	}

	/**
	 * Describes how background work is scheduled.
	 *
	 * @return array{id: string, label: string, status: string, value: string, detail: string}
	 */
	private function cron_mode(): array {
		$system_cron = defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON;

		return $this->check(
			'cron_mode',
			__( 'Background scheduling', 'secqrt' ),
			'info',
			$system_cron ? __( 'System cron', 'secqrt' ) : __( 'WP-Cron', 'secqrt' ),
			$system_cron
				? __( 'WP-Cron is disabled, so a system cron job must trigger wp-cron.php.', 'secqrt' )
				: __(
					'WP-Cron runs when the site receives traffic, so background scans can be delayed on quiet sites.',
					'secqrt'
				)
		);
	}

	/**
	 * Reports the PHP memory limit that scanner batches must fit within.
	 *
	 * @return array{id: string, label: string, status: string, value: string, detail: string}
	 */
	private function memory_limit(): array {
		$limit = (string) ini_get( 'memory_limit' );

		return $this->check(
			'memory_limit',
			__( 'PHP memory limit', 'secqrt' ),
			'info',
			'' !== $limit ? $limit : __( 'Unknown', 'secqrt' ),
			__( 'Scanner batches are sized to stay within this limit.', 'secqrt' )
		);
	}

	/**
	 * Whether protection is switched on, or paused by the emergency switch.
	 *
	 * @return array{id: string, label: string, status: string, value: string, detail: string}
	 */
	private function protection(): array {
		$paused = \SecQRT\Firewall\FirewallService::emergency_disabled();

		return $this->check(
			'protection',
			__( 'Firewall and login protection', 'secqrt' ),
			$paused ? 'warning' : 'ok',
			$paused ? __( 'Paused', 'secqrt' ) : __( 'Active', 'secqrt' ),
			$paused
				? __(
					'SECQRT_EMERGENCY_DISABLE is set in wp-config.php. Blocks and URL checks are off.',
					'secqrt'
				)
				: __( 'Blocks, lockouts and URL checks are enforced.', 'secqrt' )
		);
	}

	/**
	 * Builds one check row.
	 *
	 * @param string $id     Stable identifier.
	 * @param string $label  Human-readable label.
	 * @param string $status ok, warning or info.
	 * @param string $value  Displayed value.
	 * @param string $detail Explanation.
	 * @return array{id: string, label: string, status: string, value: string, detail: string}
	 */
	private function check( string $id, string $label, string $status, string $value, string $detail ): array {
		return array(
			'id'     => $id,
			'label'  => $label,
			'status' => $status,
			'value'  => $value,
			'detail' => $detail,
		);
	}
}
