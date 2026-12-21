<?php
/**
 * Decides which events produce a notification.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Notifications;

defined( 'ABSPATH' ) || exit;

/**
 * Pure rules, so the choice of what to announce can be tested without WordPress or mail.
 */
final class NotificationPolicy {

	public const CRITICAL = 'critical_alerts';
	public const ADMIN    = 'admin_alerts';
	public const SCANS    = 'scan_alerts';

	/**
	 * Category of notification an event belongs to, or null when it is not announced.
	 *
	 * @param string $event_type Event type.
	 * @param string $severity   Event severity.
	 * @return string|null One of the category constants.
	 */
	public static function category( string $event_type, string $severity ): ?string {
		if ( in_array( $event_type, array( 'admin_granted', 'admin_created', 'admin_revoked' ), true ) ) {
			return self::ADMIN;
		}

		$serious = in_array( $severity, array( 'medium', 'high', 'critical' ), true );

		if ( 'scan_failed' === $event_type || ( 'scan_completed' === $event_type && $serious ) ) {
			return self::SCANS;
		}

		if ( in_array( $severity, array( 'high', 'critical' ), true ) ) {
			return self::CRITICAL;
		}

		return null;
	}
}
