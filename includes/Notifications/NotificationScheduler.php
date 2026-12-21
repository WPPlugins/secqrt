<?php
/**
 * Schedules notification dispatch and the weekly summary.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Notifications;

defined( 'ABSPATH' ) || exit;

/**
 * Sending runs from WP-Cron every five minutes, so a slow mail server never delays a request.
 * Like all WP-Cron work, it waits for traffic on quiet sites.
 */
final class NotificationScheduler {

	public const DISPATCH_HOOK = 'secqrt_send_notifications';
	public const WEEKLY_HOOK   = 'secqrt_weekly_summary';
	public const INTERVAL      = 'secqrt_five_minutes';

	/**
	 * Creates the scheduler.
	 *
	 * @param NotificationService $service Sends and queues.
	 */
	public function __construct( private NotificationService $service ) {}

	/**
	 * Attaches the event listener, the cron handlers and the interval.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'secqrt_event_recorded', array( $this->service, 'on_event' ), 10, 3 );
		add_action( self::DISPATCH_HOOK, array( $this->service, 'dispatch' ) );
		add_action( self::WEEKLY_HOOK, array( $this->service, 'queue_weekly_summary' ) );
		// phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval -- Five-minute interval.
		add_filter( 'cron_schedules', array( self::class, 'add_interval' ) );
	}

	/**
	 * Adds the five-minute interval.
	 *
	 * @param array<string, array{interval: int, display: string}> $schedules Existing schedules.
	 * @return array<string, array{interval: int, display: string}>
	 */
	public static function add_interval( array $schedules ): array {
		$schedules[ self::INTERVAL ] = array(
			'interval' => 5 * MINUTE_IN_SECONDS,
			'display'  => __( 'Every five minutes (SecQRT)', 'secqrt' ),
		);

		return $schedules;
	}

	/**
	 * Schedules both recurring events when they are missing.
	 *
	 * @return void
	 */
	public static function schedule(): void {
		// phpcs:ignore WordPress.WP.CronInterval.CronSchedulesInterval -- Five-minute interval.
		add_filter( 'cron_schedules', array( self::class, 'add_interval' ) );

		if ( false === wp_next_scheduled( self::DISPATCH_HOOK ) ) {
			wp_schedule_event( time() + 5 * MINUTE_IN_SECONDS, self::INTERVAL, self::DISPATCH_HOOK );
		}

		if ( false === wp_next_scheduled( self::WEEKLY_HOOK ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'weekly', self::WEEKLY_HOOK );
		}
	}

	/**
	 * Removes both recurring events.
	 *
	 * @return void
	 */
	public static function unschedule(): void {
		wp_clear_scheduled_hook( self::DISPATCH_HOOK );
		wp_clear_scheduled_hook( self::WEEKLY_HOOK );
	}
}
