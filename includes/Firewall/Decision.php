<?php
/**
 * Outcome of a firewall check for one request.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Firewall;

defined( 'ABSPATH' ) || exit;

/**
 * Immutable result. A block carries a short reason code for the log, never a message for the visitor.
 */
final class Decision {

	/**
	 * Creates a decision.
	 *
	 * @param bool   $allowed Whether the request may continue.
	 * @param string $reason  Reason code when blocked, empty when allowed.
	 */
	private function __construct(
		public readonly bool $allowed,
		public readonly string $reason
	) {}

	/**
	 * The request may continue.
	 *
	 * @return self
	 */
	public static function allow(): self {
		return new self( true, '' );
	}

	/**
	 * The request is refused.
	 *
	 * @param string $reason Reason code.
	 * @return self
	 */
	public static function block( string $reason ): self {
		return new self( false, $reason );
	}
}
