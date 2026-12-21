<?php
/**
 * Plugin Name:       SecQRT
 * Description:       Protect. Detect. Secure. A lightweight, local-first WordPress security platform.
 * Version:           0.5.2
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Aidweb Solutions LLP
 * Author URI:        https://aidwebsolutions.com/secqrt/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       secqrt
 * Domain Path:       /languages
 *
 * @package SecQRT
 */

defined( 'ABSPATH' ) || exit;

define( 'SECQRT_VERSION', '0.5.2' );
define( 'SECQRT_PLUGIN_FILE', __FILE__ );
define( 'SECQRT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'SECQRT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// This file must stay parseable on every PHP version WordPress still supports, so the
// version gate runs before any namespaced code is loaded.
if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			echo '<div class="notice notice-error"><p>';
			echo esc_html__( 'SecQRT requires PHP 8.1 or newer. The plugin has not been loaded.', 'secqrt' );
			echo '</p></div>';
		}
	);
	return;
}

$secqrt_autoloader = SECQRT_PLUGIN_DIR . 'vendor/autoload.php';

if ( ! is_readable( $secqrt_autoloader ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			echo '<div class="notice notice-error"><p>';
			echo esc_html__(
				'SecQRT is missing its autoloader. Reinstall the plugin from an official release package.',
				'secqrt'
			);
			echo '</p></div>';
		}
	);
	return;
}

require_once $secqrt_autoloader;

register_activation_hook( SECQRT_PLUGIN_FILE, array( \SecQRT\Core\Activator::class, 'activate' ) );
register_deactivation_hook( SECQRT_PLUGIN_FILE, array( \SecQRT\Core\Deactivator::class, 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function (): void {
		\SecQRT\Core\Plugin::instance()->boot();
	}
);
