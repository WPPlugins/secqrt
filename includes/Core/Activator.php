<?php
/**
 * Plugin activation handler.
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
 * Handles plugin activation.
 */
final class Activator {

	/**
	 * Creates or upgrades the database schema, grants default capabilities, and logs the activation.
	 *
	 * Migrations are idempotent, so re-activating an already-installed site is safe.
	 *
	 * @return void
	 */
	public static function activate(): void {
		( new Installer() )->install();

		( new EventLogger( new EventRepository() ) )->record(
			'plugin_activated',
			'info',
			__( 'SecQRT was activated.', 'secqrt' ),
			array( 'version' => SECQRT_VERSION )
		);

		Maintenance::schedule();
		ScanScheduler::schedule();
		NotificationScheduler::schedule();
		VulnerabilityScheduler::schedule();
	}
}
