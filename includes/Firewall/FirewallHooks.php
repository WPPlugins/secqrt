<?php
/**
 * Connects the firewall and account monitoring to WordPress.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Firewall;

defined( 'ABSPATH' ) || exit;

use SecQRT\Audit\EventLogger;

/**
 * The request check runs at init priority 0, before most plugins and themes, so a blocked address is refused
 * before any other code runs. Nothing is changed unless the owner has turned the option on or added a block.
 */
final class FirewallHooks {

	/**
	 * Creates the hooks.
	 *
	 * @param FirewallService            $service  Decisions and records.
	 * @param FirewallSettingsRepository $settings Stored settings.
	 * @param EventLogger                $logger   Activity log.
	 */
	public function __construct(
		private FirewallService $service,
		private FirewallSettingsRepository $settings,
		private EventLogger $logger
	) {}

	/**
	 * Attaches every hook.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'init', array( $this, 'enforce_request' ), 0 );
		add_action( 'wp_login_failed', array( $this, 'handle_failed_login' ), 10, 1 );
		add_action( 'wp_login', array( $this, 'handle_login' ), 10, 1 );
		add_filter( 'xmlrpc_enabled', array( $this, 'filter_xmlrpc' ) );
		add_action( 'user_register', array( $this, 'handle_user_register' ) );
		add_action( 'set_user_role', array( $this, 'handle_role_change' ), 10, 3 );
	}

	/**
	 * Refuses blocked or suspicious requests.
	 *
	 * @return void
	 */
	public function enforce_request(): void {
		$decision = $this->service->decide_request( $this->client_address(), $this->request_target() );

		if ( $decision->allowed ) {
			return;
		}

		status_header( 403 );
		nocache_headers();

		wp_die(
			esc_html__(
				'Access from your network is temporarily restricted. Contact the site administrator.',
				'secqrt'
			),
			esc_html__( 'Access restricted', 'secqrt' ),
			array( 'response' => 403 )
		);
	}

	/**
	 * Records a failed sign-in.
	 *
	 * @param string $username Username that was tried.
	 * @return void
	 */
	public function handle_failed_login( string $username ): void {
		$this->service->on_failed_login( $this->client_address(), $username );
	}

	/**
	 * Records a successful sign-in.
	 *
	 * @param string $user_login Username.
	 * @return void
	 */
	public function handle_login( string $user_login ): void {
		$this->service->on_successful_login( $this->client_address(), $user_login );
	}

	/**
	 * Turns XML-RPC off when the owner has chosen block mode.
	 *
	 * @param bool $enabled Whether WordPress would enable XML-RPC.
	 * @return bool
	 */
	public function filter_xmlrpc( bool $enabled ): bool {
		$xmlrpc_mode = $this->settings->text( FirewallSettings::XMLRPC_MODE );

		if ( FirewallService::emergency_disabled() || 'block' !== $xmlrpc_mode ) {
			return $enabled;
		}

		return false;
	}

	/**
	 * Logs an account created with the administrator role.
	 *
	 * @param int $user_id New user.
	 * @return void
	 */
	public function handle_user_register( int $user_id ): void {
		$user = get_userdata( $user_id );

		if ( false !== $user && in_array( 'administrator', (array) $user->roles, true ) ) {
			$this->logger->record(
				'admin_created',
				'high',
				__( 'An administrator account was created.', 'secqrt' ),
				array( 'user_id' => $user_id )
			);
		}
	}

	/**
	 * Logs a change to administrator status.
	 *
	 * @param int                $user_id   User whose role changed.
	 * @param string             $role      New role, or an empty string when roles were removed.
	 * @param array<int, string> $old_roles Roles before the change.
	 * @return void
	 */
	public function handle_role_change( int $user_id, string $role, array $old_roles ): void {
		$new_roles = '' === $role ? array() : array( $role );
		$change    = AccountChanges::classify( array_values( $old_roles ), $new_roles );

		if ( 'admin_granted' === $change ) {
			$this->logger->record(
				'admin_granted',
				'high',
				__( 'Administrator privileges were granted.', 'secqrt' ),
				array( 'user_id' => $user_id )
			);
		} elseif ( 'admin_revoked' === $change ) {
			$this->logger->record(
				'admin_revoked',
				'medium',
				__( 'Administrator privileges were removed.', 'secqrt' ),
				array( 'user_id' => $user_id )
			);
		}
	}

	/**
	 * The client address, resolved with trusted-proxy rules.
	 *
	 * @return string|null
	 */
	public function client_address(): ?string {
		return ClientAddress::from_request( $this->settings->addresses( FirewallSettings::TRUSTED_PROXIES ) );
	}

	/**
	 * The raw request target, used only for pattern matching. It is never displayed or stored.
	 *
	 * @return string
	 */
	private function request_target(): string {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- Matched against patterns only; never output, stored or logged.
		return isset( $_SERVER['REQUEST_URI'] ) ? (string) wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
	}
}
