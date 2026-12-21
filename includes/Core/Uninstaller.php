<?php
/**
 * Removes all SecQRT data when the plugin is deleted.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Core;

defined( 'ABSPATH' ) || exit;

use SecQRT\Database\TableNames;
use SecQRT\Security\Capabilities;

/**
 * Deletes tables, options and capabilities for every site it applies to.
 *
 * Only called from uninstall.php, which WordPress runs when a user deletes the
 * plugin. It is never called on deactivation.
 */
final class Uninstaller {

	/**
	 * Every option the plugin stores. Autoloaded options are removed too, so nothing stays in the options table.
	 */
	private const OPTIONS = array(
		Installer::OPTION_DB_VERSION,
		\SecQRT\Settings\SettingsRepository::OPTION,
		\SecQRT\Firewall\FirewallSettingsRepository::OPTION,
		\SecQRT\Notifications\NotificationSettingsRepository::OPTION,
		\SecQRT\Vulnerabilities\VulnerabilityState::OPTION_SETTINGS,
		\SecQRT\Vulnerabilities\VulnerabilityState::OPTION_STATE,
	);

	/**
	 * Every cron hook the plugin schedules.
	 */
	private const HOOKS = array(
		\SecQRT\Core\Maintenance::HOOK,
		\SecQRT\Scanner\ScanScheduler::HOOK,
		\SecQRT\Notifications\NotificationScheduler::DISPATCH_HOOK,
		\SecQRT\Notifications\NotificationScheduler::WEEKLY_HOOK,
		\SecQRT\Vulnerabilities\VulnerabilityScheduler::HOOK,
	);

	/**
	 * Runs the cleanup for the current site, or for every site on multisite.
	 *
	 * @return void
	 */
	public static function run(): void {
		if ( ! is_multisite() ) {
			self::clean_current_site();
			return;
		}

		$site_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);

		foreach ( $site_ids as $site_id ) {
			switch_to_blog( (int) $site_id );
			self::clean_current_site();
			restore_current_blog();
		}
	}

	/**
	 * Drops SecQRT tables and removes options and capabilities for the active site.
	 *
	 * @return void
	 */
	private static function clean_current_site(): void {
		global $wpdb;

		// Table names come from the trusted $wpdb->prefix plus a fixed list, so they are safe to interpolate.
		// DROP TABLE cannot be prepared, and this runs once at uninstall, so caching does not apply.
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		foreach ( TableNames::all( $wpdb->prefix ) as $table ) {
			$wpdb->query( 'DROP TABLE IF EXISTS `' . esc_sql( $table ) . '`' );
		}
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange

		foreach ( self::OPTIONS as $option ) {
			delete_option( $option );
		}

		self::delete_checksum_cache( $wpdb );

		foreach ( self::HOOKS as $hook ) {
			wp_clear_scheduled_hook( $hook );
		}

		Capabilities::revoke_all();
	}

	/**
	 * Removes cached core checksum lists. Their names include a hash of the version and locale, so they are matched
	 * by prefix.
	 *
	 * @param \wpdb $wpdb Database handle.
	 * @return void
	 */
	private static function delete_checksum_cache( \wpdb $wpdb ): void {
		$value   = $wpdb->esc_like( '_transient_secqrt_core_checksums_' ) . '%';
		$timeout = $wpdb->esc_like( '_transient_timeout_secqrt_core_checksums_' ) . '%';

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Transients have no delete-by-prefix API.
		$wpdb->query(
			$wpdb->prepare(
				'DELETE FROM %i WHERE option_name LIKE %s OR option_name LIKE %s',
				$wpdb->options,
				$value,
				$timeout
			) ?? ''
		);
	}
}
