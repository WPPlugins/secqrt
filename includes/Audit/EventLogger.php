<?php
/**
 * Writes sanitized entries to the activity log.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Audit;

defined( 'ABSPATH' ) || exit;

/**
 * Every value is validated before storage. Passwords, cookies, tokens and forwarded
 * IP headers are never recorded: the client address is REMOTE_ADDR only.
 */
final class EventLogger {

	/**
	 * Severities accepted by the log.
	 */
	public const SEVERITIES = array( 'info', 'low', 'medium', 'high', 'critical' );

	private const MAX_MESSAGE_LENGTH = 255;
	private const MAX_CONTEXT_ITEMS  = 10;
	private const MAX_CONTEXT_STRING = 200;

	/**
	 * Creates the logger.
	 *
	 * @param EventRepository $repository Storage for events.
	 */
	public function __construct( private EventRepository $repository ) {}

	/**
	 * Records one event for the current request.
	 *
	 * @param string               $event_type Lowercase identifier such as "settings_updated".
	 * @param string               $severity   One of SEVERITIES.
	 * @param string               $message    Human-readable summary. Truncated to 255 characters.
	 * @param array<string, mixed> $context    Small set of scalar details. Keys must be simple identifiers.
	 * @param string|null          $ip         Address to record. Defaults to REMOTE_ADDR.
	 * @return void
	 * @throws \InvalidArgumentException When the event type or severity is not valid.
	 */
	public function record(
		string $event_type,
		string $severity,
		string $message,
		array $context = array(),
		?string $ip = null
	): void {
		if ( ! in_array( $severity, self::SEVERITIES, true ) ) {
			throw new \InvalidArgumentException( 'Invalid event severity.' );
		}

		$this->repository->insert(
			array(
				'event_type' => self::sanitize_event_type( $event_type ),
				'severity'   => $severity,
				'user_id'    => get_current_user_id(),
				'ip_address' => null !== $ip ? $ip : self::client_ip(),
				'message'    => self::sanitize_message( $message ),
				'context'    => (string) wp_json_encode( self::sanitize_context( $context ) ),
				'created_at' => gmdate( 'Y-m-d H:i:s' ),
			)
		);

		do_action( 'secqrt_event_recorded', $event_type, $severity, $message, $context );
	}

	/**
	 * Validates an event type identifier.
	 *
	 * @param string $event_type Candidate identifier.
	 * @return string The identifier, unchanged.
	 * @throws \InvalidArgumentException When it is not lowercase snake_case of 1 to 64 characters.
	 */
	public static function sanitize_event_type( string $event_type ): string {
		if ( 1 !== preg_match( '/^[a-z][a-z_]{0,63}$/', $event_type ) ) {
			throw new \InvalidArgumentException( 'Invalid event type.' );
		}

		return $event_type;
	}

	/**
	 * Strips markup and control characters from a message and limits its length.
	 *
	 * @param string $message Raw message.
	 * @return string
	 */
	public static function sanitize_message( string $message ): string {
		return mb_substr( sanitize_text_field( $message ), 0, self::MAX_MESSAGE_LENGTH );
	}

	/**
	 * Keeps at most ten scalar values with identifier keys. Strings are truncated.
	 *
	 * @param array<string, mixed> $context Raw context.
	 * @return array<string, scalar>
	 */
	public static function sanitize_context( array $context ): array {
		$clean = array();

		foreach ( $context as $key => $value ) {
			if ( count( $clean ) >= self::MAX_CONTEXT_ITEMS ) {
				break;
			}

			if ( ! is_string( $key ) || 1 !== preg_match( '/^[a-z][a-z_]{0,31}$/', $key ) ) {
				continue;
			}

			if ( is_string( $value ) ) {
				$clean[ $key ] = mb_substr( sanitize_text_field( $value ), 0, self::MAX_CONTEXT_STRING );
			} elseif ( is_int( $value ) || is_bool( $value ) || is_float( $value ) ) {
				$clean[ $key ] = $value;
			}
		}

		return $clean;
	}

	/**
	 * Client address from REMOTE_ADDR only. Forwarded headers are client-controlled and are not trusted.
	 *
	 * @return string|null Valid IP address, or null when unavailable.
	 */
	public static function client_ip(): ?string {
		$address = '';

		if ( isset( $_SERVER['REMOTE_ADDR'] ) ) {
			$address = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		}
		$valid = filter_var( $address, FILTER_VALIDATE_IP );

		return false === $valid ? null : $valid;
	}
}
