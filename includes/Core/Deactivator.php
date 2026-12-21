<?php
/**
 * Plugin deactivation handler.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Core;

defined( 'ABSPATH' ) || exit;

use SecQRT\Audit\EventLogger;
use SecQRT\Audit\EventRepository;
use SecQRT\Notifications\NotificationScheduler;
use SecQRT\Vulnerabilities\VulnerabilityScheduler;
use SecQRT\Scanner\ScanScheduler;

/**
 * Handles plugin deactivation.
 *
 * Deactivation is deliberately non-destructive: security logs, findings and
 * settings must survive a deactivate/reactivate cycle. Data is only removed by
 * uninstall.php.
 */
final class Deactivator {

	/**
	 * Logs the deactivation and removes SecQRT's scheduled events.
	 *
	 * @return void
	 */
	public static function deactivate(): void {
		( new EventLogger( new EventRepository() ) )->record(
			'plugin_deactivated',
			'info',
			__( 'SecQRT was deactivated.', 'secqrt' )
		);

		Maintenance::unschedule();
		ScanScheduler::unschedule();
		NotificationScheduler::unschedule();
		VulnerabilityScheduler::unschedule();
	}
}
