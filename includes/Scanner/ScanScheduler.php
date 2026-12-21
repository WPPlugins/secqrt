<?php
/**
 * Connects the scan worker to WP-Cron.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Scanner;

defined( 'ABSPATH' ) || exit;

/**
 * WP-Cron runs only when the site receives traffic. The scheduled event runs every minute, and when work
 * remains the scheduler asks WordPress to run cron again straight away, so a scan keeps moving without a
 * system cron job. On quiet sites a system cron calling wp-cron.php is still the reliable option.
 */
final class ScanScheduler {

	public const HOOK     = 'secqrt_process_jobs';
	public const INTERVAL = 'secqrt_every_minute';

	/**
	 * Creates the instance.
	 *
	 * @param ScanWorker $worker Worker run by each scheduled event.
	 */
	public function __construct( private ScanWorker $worker ) {}

	/**
	 * Attaches the cron handler and the custom interval.
	 *
	 * @return void
	 */
	public function register(): void {
		// phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval -- Registers a one-minute interval for the scan queue.
		add_filter( 'cron_schedules', array( self::class, 'add_interval' ) );
		add_action( self::HOOK, array( $this, 'run' ) );
	}

	/**
	 * Adds the one-minute interval.
	 *
	 * @param array<string, array{interval: int, display: string}> $schedules Existing schedules.
	 * @return array<string, array{interval: int, display: string}>
	 */
	public static function add_interval( array $schedules ): array {
		$schedules[ self::INTERVAL ] = array(
			'interval' => 60,
			'display'  => __( 'Every minute (SecQRT)', 'secqrt' ),
		);

		return $schedules;
	}

	/**
	 * Schedules the recurring event if it is missing.
	 *
	 * @return void
	 */
	public static function schedule(): void {
		// phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval -- Registers a one-minute interval for the scan queue.
		add_filter( 'cron_schedules', array( self::class, 'add_interval' ) );

		if ( false === wp_next_scheduled( self::HOOK ) ) {
			wp_schedule_event( time() + MINUTE_IN_SECONDS, self::INTERVAL, self::HOOK );
		}
	}

	/**
	 * Removes the recurring event.
	 *
	 * @return void
	 */
	public static function unschedule(): void {
		wp_clear_scheduled_hook( self::HOOK );
	}

	/**
	 * Asks WordPress to run cron soon, without waiting for traffic.
	 *
	 * @return void
	 */
	public static function request_run(): void {
		spawn_cron();
	}

	/**
	 * Cron callback.
	 *
	 * @return void
	 */
	public function run(): void {
		if ( $this->worker->run() ) {
			self::request_run();
		}
	}
}
