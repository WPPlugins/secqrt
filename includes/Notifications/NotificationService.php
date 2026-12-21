<?php
/**
 * Queues notifications for events, sends the queue, and builds the weekly summary.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Notifications;

defined( 'ABSPATH' ) || exit;

use SecQRT\Audit\EventRepository;
use SecQRT\Scanner\FindingRepository;

/**
 * Messages are plain text. They contain the event message and time only.
 * Context, addresses and file content are never included.
 */
final class NotificationService {

	public const BATCH_SIZE = 10;

	/**
	 * Creates the service.
	 *
	 * @param NotificationRepository         $queue    Queue storage.
	 * @param NotificationSettingsRepository $settings Recipient and preferences.
	 * @param EventRepository                $events   Activity counts for the summary.
	 * @param FindingRepository              $findings Open findings for the summary.
	 */
	public function __construct(
		private NotificationRepository $queue,
		private NotificationSettingsRepository $settings,
		private EventRepository $events,
		private FindingRepository $findings
	) {}

	/**
	 * Queues a notification for a recorded event, when the owner wants that category.
	 *
	 * @param string $event_type Event type.
	 * @param string $severity   Event severity.
	 * @param string $message    Event message.
	 * @return void
	 */
	public function on_event( string $event_type, string $severity, string $message ): void {
		$category = NotificationPolicy::category( $event_type, $severity );

		if ( null === $category ) {
			return;
		}

		$settings  = $this->settings->all();
		$recipient = (string) $settings[ NotificationSettings::RECIPIENT ];

		if ( '' === $recipient || true !== ( $settings[ $category ] ?? false ) ) {
			return;
		}

		$this->queue->enqueue(
			$category,
			$recipient,
			sprintf(
				/* translators: %s: site name. */
				__( '[SecQRT] Alert on %s', 'secqrt' ),
				wp_specialchars_decode( (string) get_bloginfo( 'name' ), ENT_QUOTES )
			),
			sprintf(
				"%s\n\n%s UTC\n\n%s\n",
				$message,
				gmdate( 'Y-m-d H:i:s' ),
				__( 'Sign in to SecQRT to review this event.', 'secqrt' )
			),
			gmdate( 'Y-m-d H:i:s' )
		);
	}

	/**
	 * Queues the weekly summary when it is enabled.
	 *
	 * @return void
	 */
	public function queue_weekly_summary(): void {
		$settings  = $this->settings->all();
		$recipient = (string) $settings[ NotificationSettings::RECIPIENT ];

		if ( '' === $recipient || true !== ( $settings[ NotificationSettings::WEEKLY ] ?? false ) ) {
			return;
		}

		$since = gmdate( 'Y-m-d H:i:s', time() - 7 * DAY_IN_SECONDS );
		$body  = WeeklySummary::compose(
			$this->events->counts_by_severity_since( $since ),
			$this->findings->count_by_status( 'open' ),
			gmdate( 'Y-m-d' )
		);

		$this->queue->enqueue(
			'weekly_summary',
			$recipient,
			__( '[SecQRT] Weekly security summary', 'secqrt' ),
			$body,
			gmdate( 'Y-m-d H:i:s' )
		);
	}

	/**
	 * Sends up to a batch of queued messages. A failed send is retried until the attempt limit.
	 *
	 * Takes no arguments on purpose: WordPress passes an empty string to actions fired without arguments,
	 * and that would fail a typed parameter on every scheduled run.
	 *
	 * @return void
	 */
	public function dispatch(): void {
		foreach ( $this->queue->pending( self::BATCH_SIZE ) as $message ) {
			$id       = (int) $message['id'];
			$attempts = (int) $message['attempts'] + 1;
			$ok       = wp_mail(
				(string) $message['recipient'],
				(string) $message['subject'],
				(string) $message['body']
			);

			if ( $ok ) {
				$this->queue->mark_sent( $id, gmdate( 'Y-m-d H:i:s' ) );
				continue;
			}

			$this->queue->mark_failed( $id, $attempts, 'mail_failed' );
		}
	}
}
