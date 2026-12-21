<?php
/**
 * Database access for the notification queue.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Notifications;

defined( 'ABSPATH' ) || exit;

use SecQRT\Database\TableNames;

/**
 * Queued messages are stored with their body so the dispatcher can send them later.
 */
final class NotificationRepository {

	/** Attempts before a message is marked failed. */
	public const MAX_ATTEMPTS = 3;

	// Every query uses a table name built from the trusted prefix and TableNames, and every value is a placeholder.
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

	/**
	 * Adds a message to the queue.
	 *
	 * @param string $category  Notification category.
	 * @param string $recipient Email address.
	 * @param string $subject   Subject line.
	 * @param string $body      Plain-text body.
	 * @param string $now       UTC timestamp.
	 * @return void
	 */
	public function enqueue( string $category, string $recipient, string $subject, string $body, string $now ): void {
		global $wpdb;

		$wpdb->insert(
			TableNames::full( $wpdb->prefix, TableNames::NOTIFICATIONS ),
			array(
				'channel'           => 'email',
				'notification_type' => $category,
				'recipient'         => $recipient,
				'subject'           => mb_substr( $subject, 0, 255 ),
				'body'              => $body,
				'status'            => 'queued',
				'attempts'          => 0,
				'created_at'        => $now,
			)
		);
	}

	/**
	 * Messages waiting to be sent.
	 *
	 * @param int $limit Maximum rows.
	 * @return list<array<string, mixed>>
	 */
	public function pending( int $limit ): array {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::NOTIFICATIONS ) );
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE status = 'queued' AND attempts < %d ORDER BY id ASC LIMIT %d",
				self::MAX_ATTEMPTS,
				max( 1, min( 50, $limit ) )
			),
			ARRAY_A
		);

		return is_array( $rows ) ? array_values( $rows ) : array();
	}

	/**
	 * Marks a message as sent.
	 *
	 * @param int    $id  Row ID.
	 * @param string $now UTC timestamp.
	 * @return void
	 */
	public function mark_sent( int $id, string $now ): void {
		global $wpdb;

		$wpdb->update(
			TableNames::full( $wpdb->prefix, TableNames::NOTIFICATIONS ),
			array(
				'status'  => 'sent',
				'sent_at' => $now,
				'body'    => null,
			),
			array( 'id' => $id )
		);
	}

	/**
	 * Records a failed send. The message is retried until the attempt limit, then marked failed.
	 *
	 * @param int    $id         Row ID.
	 * @param int    $attempts   Attempts so far, including this one.
	 * @param string $error_code Short code.
	 * @return void
	 */
	public function mark_failed( int $id, int $attempts, string $error_code ): void {
		global $wpdb;

		$wpdb->update(
			TableNames::full( $wpdb->prefix, TableNames::NOTIFICATIONS ),
			array(
				'attempts'        => $attempts,
				'last_error_code' => $error_code,
				'status'          => $attempts >= self::MAX_ATTEMPTS ? 'failed' : 'queued',
			),
			array( 'id' => $id )
		);
	}

	/**
	 * Most recent notifications, for the notifications screen. Bodies are not returned.
	 *
	 * @param int $limit Maximum rows.
	 * @return list<array<string, mixed>>
	 */
	public function recent( int $limit ): array {
		global $wpdb;

		$table = esc_sql( TableNames::full( $wpdb->prefix, TableNames::NOTIFICATIONS ) );
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT id, notification_type, subject, status, attempts, last_error_code, created_at, sent_at '
					. "FROM {$table} ORDER BY id DESC LIMIT %d",
				max( 1, min( 100, $limit ) )
			),
			ARRAY_A
		);

		if ( ! is_array( $rows ) ) {
			return array();
		}

		return array_values(
			array_map(
				static fn ( array $row ): array => array(
					'id'                => (int) $row['id'],
					'notification_type' => (string) $row['notification_type'],
					'subject'           => (string) $row['subject'],
					'status'            => (string) $row['status'],
					'attempts'          => (int) $row['attempts'],
					'last_error_code'   => null === $row['last_error_code'] ? null : (string) $row['last_error_code'],
					'created_at'        => (string) $row['created_at'],
					'sent_at'           => null === $row['sent_at'] ? null : (string) $row['sent_at'],
				),
				$rows
			)
		);
	}

	// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
}
