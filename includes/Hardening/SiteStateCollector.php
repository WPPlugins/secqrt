<?php
/**
 * Reads the live WordPress configuration into a SiteState snapshot.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Hardening;

defined( 'ABSPATH' ) || exit;

/**
 * The only place in the hardening module that touches WordPress globals, constants or options.
 * It only reads: it never writes configuration, and it never includes secret values in its output.
 */
final class SiteStateCollector {

	/**
	 * Placeholder text that ships in wp-config-sample.php and must be replaced.
	 */
	private const SALT_PLACEHOLDER = 'put your unique phrase here';

	/**
	 * Authentication constants that must be unique per installation.
	 */
	private const SALT_CONSTANTS = array(
		'AUTH_KEY',
		'SECURE_AUTH_KEY',
		'LOGGED_IN_KEY',
		'NONCE_KEY',
		'AUTH_SALT',
		'SECURE_AUTH_SALT',
		'LOGGED_IN_SALT',
		'NONCE_SALT',
	);

	/**
	 * Reads the current site configuration.
	 *
	 * @return SiteState
	 */
	public function collect(): SiteState {
		global $wpdb;

		return new SiteState(
			uses_https: str_starts_with( home_url(), 'https://' ) && str_starts_with( site_url(), 'https://' ),
			debug_enabled: defined( 'WP_DEBUG' ) && WP_DEBUG,
			file_editing_disabled: defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT,
			salts_configured: $this->salts_configured(),
			core_updates_available: $this->core_update_count(),
			plugin_updates_available: $this->plugin_update_count(),
			table_prefix: (string) $wpdb->prefix,
			admin_username_exists: (bool) get_user_by( 'login', 'admin' ),
			// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Reads WordPress's own filter.
			xmlrpc_enabled: (bool) apply_filters( 'xmlrpc_enabled', true ),
			inactive_plugins: $this->inactive_plugins(),
			inactive_themes: $this->inactive_themes(),
			rest_users_public: $this->rest_users_public(),
			config_permissions_safe: $this->config_permissions_safe(),
			application_passwords_enabled: $this->application_passwords_enabled(),
		);
	}

	/**
	 * Whether every salt constant is defined and differs from the sample placeholder.
	 *
	 * @return bool
	 */
	private function salts_configured(): bool {
		foreach ( self::SALT_CONSTANTS as $constant ) {
			if ( ! defined( $constant ) ) {
				return false;
			}

			$value = (string) constant( $constant );

			if ( '' === $value || str_contains( $value, self::SALT_PLACEHOLDER ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Installed plugins that are not active, or null when the list cannot be read.
	 *
	 * @return int|null
	 */
	private function inactive_plugins(): ?int {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		$installed = get_plugins();
		$active    = get_option( 'active_plugins', array() );

		if ( ! is_array( $active ) ) {
			return null;
		}

		return count( array_diff_key( $installed, array_flip( $active ) ) );
	}

	/**
	 * Installed themes that are not the active theme, or null when unknown.
	 *
	 * @return int|null
	 */
	private function inactive_themes(): ?int {
		$themes = wp_get_themes();

		if ( array() === $themes ) {
			return null;
		}

		return count( $themes ) - ( isset( $themes[ get_stylesheet() ] ) ? 1 : 0 );
	}

	/**
	 * Whether the REST users list answers a request from someone who is not signed in.
	 * The current user is restored afterwards.
	 *
	 * @return bool
	 */
	private function rest_users_public(): bool {
		$previous = get_current_user_id();

		wp_set_current_user( 0 );

		try {
			$response = rest_do_request( new \WP_REST_Request( 'GET', '/wp/v2/users' ) );
		} finally {
			wp_set_current_user( $previous );
		}

		return 200 === $response->get_status();
	}

	/**
	 * Whether wp-config.php is free of group and other write permission, or null when it cannot be read.
	 *
	 * @return bool|null
	 */
	private function config_permissions_safe(): ?bool {
		$root = wp_normalize_path( untrailingslashit( ABSPATH ) );
		$path = $root . '/wp-config.php';

		if ( ! file_exists( $path ) ) {
			$parent_dir  = dirname( $root );
			$parent_path = $parent_dir . '/wp-config.php';

			if ( file_exists( $parent_path ) && ! file_exists( $parent_dir . '/wp-settings.php' ) ) {
				$path = $parent_path;
			}
		}

		if ( ! is_readable( $path ) ) {
			return null;
		}

		$mode = fileperms( $path );

		return false === $mode ? null : 0 === ( $mode & 0022 );
	}

	/**
	 * Whether application passwords are available on this site.
	 *
	 * @return bool
	 */
	private function application_passwords_enabled(): bool {
		return function_exists( 'wp_is_application_passwords_available' ) && wp_is_application_passwords_available();
	}

	/**
	 * Counts core updates WordPress has offered, from the cached update_core transient.
	 *
	 * @return int|null Count, or null when WordPress has not checked for core updates yet.
	 */
	private function core_update_count(): ?int {
		$data = get_site_transient( 'update_core' );

		if ( ! is_object( $data ) || ! isset( $data->updates ) || ! is_array( $data->updates ) ) {
			return null;
		}

		$count = 0;

		foreach ( $data->updates as $offer ) {
			if ( is_object( $offer ) && isset( $offer->response ) && 'upgrade' === $offer->response ) {
				++$count;
			}
		}

		return $count;
	}

	/**
	 * Counts plugin updates WordPress has offered, from the cached update_plugins transient.
	 *
	 * @return int|null Count, or null when WordPress has not checked for plugin updates yet.
	 */
	private function plugin_update_count(): ?int {
		$data = get_site_transient( 'update_plugins' );

		if ( ! is_object( $data ) || ! isset( $data->response ) || ! is_array( $data->response ) ) {
			return null;
		}

		return count( $data->response );
	}
}
