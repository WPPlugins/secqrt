<?php
/**
 * Immutable snapshot of the site configuration that security checks evaluate.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Hardening;

defined( 'ABSPATH' ) || exit;

/**
 * Checks read this snapshot instead of WordPress globals, so each check can be tested with plain values.
 *
 * Null counts mean the data is unavailable (for example, WordPress has not fetched update data yet).
 * Checks must report such cases as unknown, never as passes.
 */
final class SiteState {

	/**
	 * Site configuration at one point in time.
	 *
	 * @param bool      $uses_https             Both the home URL and the site URL use https://.
	 * @param bool      $debug_enabled          WP_DEBUG is enabled.
	 * @param bool      $file_editing_disabled  DISALLOW_FILE_EDIT is enabled.
	 * @param bool      $salts_configured       Every authentication salt is set to a non-placeholder value.
	 * @param int|null  $core_updates_available Number of core updates offered, or null when unknown.
	 * @param int|null  $plugin_updates_available Number of plugin updates offered, or null when unknown.
	 * @param string    $table_prefix           Database table prefix.
	 * @param bool      $admin_username_exists  A user with the login "admin" exists.
	 * @param bool      $xmlrpc_enabled         XML-RPC is enabled.
	 * @param int|null  $inactive_plugins       Installed plugins that are not active, or null when unknown.
	 * @param int|null  $inactive_themes        Installed themes that are not active, or null when unknown.
	 * @param bool      $rest_users_public      The REST users list answers anonymous requests.
	 * @param bool|null $config_permissions_safe wp-config.php is not writable by group or others, or null when unknown.
	 * @param bool      $application_passwords_enabled Application passwords are available.
	 */
	public function __construct(
		public readonly bool $uses_https,
		public readonly bool $debug_enabled,
		public readonly bool $file_editing_disabled,
		public readonly bool $salts_configured,
		public readonly ?int $core_updates_available,
		public readonly ?int $plugin_updates_available,
		public readonly string $table_prefix,
		public readonly bool $admin_username_exists,
		public readonly bool $xmlrpc_enabled,
		public readonly ?int $inactive_plugins = null,
		public readonly ?int $inactive_themes = null,
		public readonly bool $rest_users_public = false,
		public readonly ?bool $config_permissions_safe = null,
		public readonly bool $application_passwords_enabled = false
	) {}
}
