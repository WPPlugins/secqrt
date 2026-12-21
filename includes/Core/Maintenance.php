<?php
/**
 * Daily housekeeping: enforces the activity log retention setting.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Core;

defined( 'ABSPATH' ) || exit;

use DateTimeImmutable;
use DateTimeZone;
use SecQRT\Audit\EventRepository;
use SecQRT\Firewall\AttemptRepository;
use SecQRT\Firewall\BlockRepository;
use SecQRT\Settings\Settings;
use SecQRT\Settings\SettingsRepository;

/**
 * Runs from WP-Cron. WP-Cron only runs when the site receives traffic, so on quiet sites
 * retention can run late. Sites that need a strict schedule should trigger wp-cron.php from a system cron job.
 */
final class Maintenance {

	public const HOOK = 'secqrt_daily_maintenance';

	/**
	 * Creates the maintenance handler.
	 *
	 * @param EventRepository    $events   Activity log storage.
	 * @param SettingsRepository $settings Settings source for the retention period.
	 * @param BlockRepository    $blocks   IP blocks, whose expired rows are removed.
	 * @param AttemptRepository  $attempts Login attempts, kept for the retention period.
	 */
	public function __construct(
		private EventRepository $events,
		private SettingsRepository $settings,
		private BlockRepository $blocks,
		private AttemptRepository $attempts
	) {}

	/**
	 * Attaches the cron handler.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( self::HOOK, array( $this, 'run' ) );
	}

	/**
	 * Schedules the daily event if it is not already scheduled.
	 *
	 * @return void
	 */
	public static function schedule(): void {
		if ( false === wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', self::HOOK );
		}
	}

	/**
	 * Removes every scheduled SecQRT maintenance event.
	 *
	 * @return void
	 */
	public static function unschedule(): void {
		wp_clear_scheduled_hook( self::HOOK );
	}

	/**
	 * Deletes activity older than the configured retention period.
	 *
	 * @return void
	 */
	public function run(): void {
		$days   = $this->settings->int( Settings::RETENTION_DAYS );
		$cutoff = self::cutoff( $days, new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) ) );

		$this->events->delete_older_than( $cutoff );
		$this->attempts->delete_older_than( $cutoff );
		$this->blocks->delete_expired( gmdate( 'Y-m-d H:i:s' ) );
	}

	/**
	 * Timestamp before which events are removed.
	 *
	 * @param int               $days Retention period in days.
	 * @param DateTimeImmutable $now  Current time (UTC).
	 * @return string UTC timestamp in Y-m-d H:i:s format.
	 */
	public static function cutoff( int $days, DateTimeImmutable $now ): string {
		return $now->modify( sprintf( '-%d days', $days ) )->format( 'Y-m-d H:i:s' );
	}
}
