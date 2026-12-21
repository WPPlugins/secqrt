<?php
/**
 * Raised when a scan action cannot be performed in the current state.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Scanner;

defined( 'ABSPATH' ) || exit;

/**
 * Carries a reason code, so the REST layer can choose the status code and the message.
 */
final class ScanException extends \RuntimeException {

	public const CONFLICT      = 'conflict';
	public const NOT_FOUND     = 'not_found';
	public const INVALID_STATE = 'invalid_state';

	/**
	 * Creates the exception.
	 *
	 * @param string $reason One of the reason constants.
	 */
	public function __construct( public readonly string $reason ) {
		parent::__construct( 'Scan request rejected: ' . $reason );
	}

	/**
	 * Safe, translated message for the reason.
	 *
	 * @return string
	 */
	public function user_message(): string {
		return match ( $this->reason ) {
			self::CONFLICT      => __(
				'A scan is already running. Wait for it to finish or cancel it first.',
				'secqrt'
			),
			self::NOT_FOUND     => __( 'That scan does not exist.', 'secqrt' ),
			self::INVALID_STATE => __( 'Only a queued or running scan can be cancelled.', 'secqrt' ),
			default             => __( 'The scan request could not be completed.', 'secqrt' ),
		};
	}
}
