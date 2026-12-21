<?php
/**
 * Runs firewall and login decisions and records what happened.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Firewall;

defined( 'ABSPATH' ) || exit;

use SecQRT\Audit\EventLogger;

/**
 * Gathers the facts (settings, active block, matching rule) and hands them to FirewallPolicy. Writes only what the
 * policy decides: block counters, lockouts and events.
 */
final class FirewallService {

	/** Event types written by the firewall, used to filter the firewall screen. */
	public const EVENT_TYPES = array(
		'firewall_block',
		'suspicious_request',
		'ip_locked_out',
		'ip_blocked_manual',
		'ip_unblocked',
		'firewall_settings_updated',
	);

	/**
	 * Creates the service.
	 *
	 * @param BlockRepository            $blocks   Active and expired blocks.
	 * @param AttemptRepository          $attempts Login attempts.
	 * @param EventLogger                $logger   Activity log.
	 * @param FirewallSettingsRepository $settings Stored settings.
	 */
	public function __construct(
		private BlockRepository $blocks,
		private AttemptRepository $attempts,
		private EventLogger $logger,
		private FirewallSettingsRepository $settings
	) {}

	/**
	 * Whether protection has been switched off with SECQRT_EMERGENCY_DISABLE in wp-config.php.
	 *
	 * @return bool
	 */
	public static function emergency_disabled(): bool {
		return defined( 'SECQRT_EMERGENCY_DISABLE' ) && true === SECQRT_EMERGENCY_DISABLE;
	}

	/**
	 * Decides whether a request may continue.
	 *
	 * @param string|null $ip     Resolved client address, or null when unknown.
	 * @param string      $target Request target (path and query), used only for pattern matching.
	 * @return Decision
	 */
	public function decide_request( ?string $ip, string $target ): Decision {
		$now         = gmdate( 'Y-m-d H:i:s' );
		$emergency   = self::emergency_disabled();
		$allowlisted = null !== $ip && in_array( $ip, $this->settings->addresses( FirewallSettings::ALLOWLIST ), true );
		$blocked     = null !== $ip && null !== $this->blocks->find_active( $ip, $now );
		$rule        = RequestRules::match( $target );
		$mode        = $this->settings->text( FirewallSettings::SUSPICIOUS_MODE );

		$decision = FirewallPolicy::evaluate( $mode, $allowlisted, $blocked, $rule, $emergency );

		if ( ! $emergency && null !== $rule && 'off' !== $mode ) {
			$this->logger->record(
				'suspicious_request',
				'medium',
				/* translators: %s: description of the URL pattern that matched. */
				sprintf( __( 'Request matched a rule for %s.', 'secqrt' ), RequestRules::label( $rule ) ),
				array(
					'rule'    => $rule,
					'mode'    => $mode,
					'refused' => ! $decision->allowed,
				),
				$ip
			);
		}

		if ( ! $emergency && ! $decision->allowed ) {
			if ( $blocked ) {
				$this->blocks->increment_hits( (string) $ip );
				$this->logger->record(
					'firewall_block',
					'medium',
					__( 'A request from a blocked address was refused.', 'secqrt' ),
					array( 'reason' => $decision->reason ),
					$ip
				);
			} else {
				$this->logger->record(
					'firewall_block',
					'medium',
					__( 'A request was refused.', 'secqrt' ),
					array( 'reason' => $decision->reason ),
					$ip
				);
			}
		}

		return $decision;
	}

	/**
	 * Records a failed login and locks the address out when the threshold is reached.
	 *
	 * @param string|null $ip       Client address, or null when unknown.
	 * @param string      $username Username that was tried.
	 * @return void
	 */
	public function on_failed_login( ?string $ip, string $username ): void {
		$now = gmdate( 'Y-m-d H:i:s' );

		if ( null === $ip ) {
			return;
		}

		$this->attempts->record( $ip, $username, 'failed', $now );

		$window      = $this->settings->int( FirewallSettings::FAILURE_WINDOW );
		$since       = gmdate( 'Y-m-d H:i:s', time() - $window * MINUTE_IN_SECONDS );
		$failures    = $this->attempts->failures_since( $ip, $since );
		$allowlisted = in_array( $ip, $this->settings->addresses( FirewallSettings::ALLOWLIST ), true );
		$threshold   = $this->settings->int( FirewallSettings::FAILURE_THRESHOLD );

		if ( self::emergency_disabled() ) {
			return;
		}

		if ( ! FirewallPolicy::should_lock_out( $failures, $threshold, $ip, $allowlisted ) ) {
			return;
		}

		if ( null !== $this->blocks->find_active( $ip, $now ) ) {
			return;
		}

		$minutes = $this->settings->int( FirewallSettings::LOCKOUT_MINUTES );
		$until   = gmdate( 'Y-m-d H:i:s', time() + $minutes * MINUTE_IN_SECONDS );

		$this->blocks->upsert( $ip, $until, 'failed_logins', 0, $now );

		$this->logger->record(
			'ip_locked_out',
			'high',
			__( 'An address was locked out after repeated failed sign-ins.', 'secqrt' ),
			array(
				'failures' => $failures,
				'minutes'  => $minutes,
			),
			$ip
		);
	}

	/**
	 * Records a successful sign-in. The password is never received or stored.
	 *
	 * @param string|null $ip       Client address, or null when unknown.
	 * @param string      $username Username that signed in.
	 * @return void
	 */
	public function on_successful_login( ?string $ip, string $username ): void {
		if ( null !== $ip ) {
			$this->attempts->record( $ip, $username, 'success', gmdate( 'Y-m-d H:i:s' ) );
		}
	}

	/**
	 * Blocks an address on request from an administrator.
	 *
	 * @param string   $ip      Address to block.
	 * @param int|null $hours   Hours until the block expires, or null for a permanent block.
	 * @param int      $user_id Administrator placing the block.
	 * @return void
	 */
	public function block( string $ip, ?int $hours, int $user_id ): void {
		$now   = gmdate( 'Y-m-d H:i:s' );
		$until = null === $hours ? null : gmdate( 'Y-m-d H:i:s', time() + $hours * HOUR_IN_SECONDS );

		$this->blocks->upsert( $ip, $until, 'manual', $user_id, $now );

		$this->logger->record(
			'ip_blocked_manual',
			'medium',
			__( 'An administrator blocked an address.', 'secqrt' ),
			array( 'hours' => $hours ?? 0 ),
			$ip
		);
	}

	/**
	 * Removes a block.
	 *
	 * @param string $ip Address to unblock.
	 * @return void
	 */
	public function unblock( string $ip ): void {
		$this->blocks->remove( $ip );

		$this->logger->record( 'ip_unblocked', 'info', __( 'An address was unblocked.', 'secqrt' ), array(), $ip );
	}
}
