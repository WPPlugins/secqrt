<?php
/**
 * Runs when the user deletes SecQRT from the Plugins screen.
 *
 * Removes all SecQRT tables, options and capabilities. Deactivation does not
 * run this file, so logs and settings survive a deactivate/reactivate cycle.
 *
 * @package SecQRT
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$secqrt_autoloader = __DIR__ . '/vendor/autoload.php';

if ( is_readable( $secqrt_autoloader ) ) {
	require_once $secqrt_autoloader;

	\SecQRT\Core\Uninstaller::run();
}
