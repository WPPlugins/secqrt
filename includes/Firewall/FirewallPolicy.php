<?php
/**
 * The firewall's decision rules, as pure functions.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Firewall;

defined( 'ABSPATH' ) || exit;

/**
 * Every rule that decides whether a request is refused or an address is locked out lives here, so it can be tested
 * without WordPress or a database.
 */
final class FirewallPolicy {

	/**
	 * Decides whether a request is refused.
	 *
	 * Order matters: the emergency switch and the allowlist win over everything, then an active block, then
	 * suspicious-URL blocking in block mode. In monitor mode, a match is logged by the caller and allowed.
	 *
	 * @param string      $suspicious_mode  off, monitor or block.
	 * @param bool        $ip_allowlisted   The client address is on the allowlist.
	 * @param bool        $ip_blocked       The client address has an active block.
	 * @param string|null $rule             Suspicious-URL rule that matched, or null.
	 * @param bool        $emergency        Protection is switched off in wp-config.php.
	 * @return Decision
	 */
	public static function evaluate(
		string $suspicious_mode,
		bool $ip_allowlisted,
		bool $ip_blocked,
		?string $rule,
		bool $emergency
	): Decision {
		if ( $emergency || $ip_allowlisted ) {
			return Decision::allow();
		}

		if ( $ip_blocked ) {
			return Decision::block( 'ip_blocked' );
		}

		if ( null !== $rule && 'block' === $suspicious_mode ) {
			return Decision::block( 'suspicious_request' );
		}

		return Decision::allow();
	}

	/**
	 * Whether a failed login should lock the address out now.
	 *
	 * @param int         $failures         Failures from this address in the window, including the one just recorded.
	 * @param int         $threshold        Failures that trigger a lockout.
	 * @param string|null $ip               Client address, or null when unknown.
	 * @param bool        $ip_allowlisted   Address is on the allowlist.
	 * @return bool
	 */
	public static function should_lock_out( int $failures, int $threshold, ?string $ip, bool $ip_allowlisted ): bool {
		if ( null === $ip || $ip_allowlisted || IpAddress::is_loopback( $ip ) ) {
			return false;
		}

		return $failures >= $threshold;
	}

	/**
	 * Whether a manual block may be placed on an address. Blocking loopback or the administrator's own address
	 * would lock them out of the site they are managing.
	 *
	 * @param string      $ip         Address to block.
	 * @param string|null $requester  The administrator's current address.
	 * @return bool
	 */
	public static function may_block_manually( string $ip, ?string $requester ): bool {
		return ! IpAddress::is_loopback( $ip ) && $ip !== $requester;
	}
}
