<?php
/**
 * Firewall, block, event and login-history endpoints.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\REST;

defined( 'ABSPATH' ) || exit;

use SecQRT\Audit\EventLogger;
use SecQRT\Audit\EventRepository;
use SecQRT\Firewall\AttemptRepository;
use SecQRT\Firewall\BlockRepository;
use SecQRT\Firewall\ClientAddress;
use SecQRT\Firewall\FirewallPolicy;
use SecQRT\Firewall\FirewallService;
use SecQRT\Firewall\FirewallSettings;
use SecQRT\Firewall\FirewallSettingsRepository;
use SecQRT\Firewall\IpAddress;
use SecQRT\Security\Capabilities;
use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

/**
 * Firewall routes need the manage-firewall capability. Login history needs the view-activity capability.
 */
final class FirewallController extends RestController {

	/**
	 * Creates the controller.
	 *
	 * @param FirewallService            $service   Blocks and decisions.
	 * @param FirewallSettingsRepository $settings  Stored settings.
	 * @param BlockRepository            $blocks    Active blocks.
	 * @param AttemptRepository          $attempts  Login attempts.
	 * @param EventRepository            $events    Activity log reads.
	 * @param EventLogger                $logger    Activity log writes.
	 */
	public function __construct(
		private FirewallService $service,
		private FirewallSettingsRepository $settings,
		private BlockRepository $blocks,
		private AttemptRepository $attempts,
		private EventRepository $events,
		private EventLogger $logger
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		$manage = $this->require_capability( Capabilities::MANAGE_FIREWALL );

		register_rest_route(
			self::REST_NAMESPACE,
			'/firewall/settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => $manage,
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_settings' ),
					'permission_callback' => $manage,
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/firewall/events',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_events' ),
				'permission_callback' => $manage,
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/firewall/blocks',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_blocks' ),
					'permission_callback' => $manage,
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'create_block' ),
					'permission_callback' => $manage,
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/firewall/blocks/remove',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'remove_block' ),
				'permission_callback' => $manage,
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/login/history',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_login_history' ),
				'permission_callback' => $this->require_capability( Capabilities::VIEW_ACTIVITY ),
			)
		);
	}

	/**
	 * Current settings, the emergency state, and the administrator's own address.
	 *
	 * @return array<string, mixed>
	 */
	public function get_settings(): array {
		return array(
			'settings' => $this->settings->all(),
			'status'   => array(
				'emergency_disabled' => FirewallService::emergency_disabled(),
				'current_address'    => $this->current_address(),
			),
		);
	}

	/**
	 * Validates and stores firewall settings.
	 *
	 * @param WP_REST_Request $request JSON object with any subset of settings.
	 * @return array<string, mixed>|WP_Error
	 */
	public function update_settings( WP_REST_Request $request ) {
		$input = $request->get_json_params();

		if ( ! is_array( $input ) ) {
			return new WP_Error(
				'secqrt_invalid_body',
				__( 'Send the settings as a JSON object.', 'secqrt' ),
				array( 'status' => 400 )
			);
		}

		$result = FirewallSettings::validate( $input );

		if ( array() !== $result['errors'] ) {
			return new WP_Error(
				'secqrt_invalid_settings',
				__( 'Some settings are not valid.', 'secqrt' ),
				array(
					'status' => 400,
					'fields' => $result['errors'],
				)
			);
		}

		$saved = $this->settings->save( $result['values'] );

		if ( array() !== $result['values'] ) {
			$this->logger->record(
				'firewall_settings_updated',
				'info',
				__( 'Firewall settings were updated.', 'secqrt' ),
				array( 'fields' => implode( ',', array_keys( $result['values'] ) ) )
			);
		}

		return array( 'settings' => $saved );
	}

	/**
	 * Recent firewall events.
	 *
	 * @return array<string, mixed>
	 */
	public function get_events(): array {
		$rows = $this->events->recent_for_types( FirewallService::EVENT_TYPES, 50 );

		return array( 'items' => $rows );
	}

	/**
	 * Active blocks.
	 *
	 * @return array<string, mixed>
	 */
	public function get_blocks(): array {
		$rows = $this->blocks->list_active( gmdate( 'Y-m-d H:i:s' ), 200 );

		return array(
			'items' => array_map(
				static fn ( array $row ): array => array(
					'ip'            => (string) $row['ip_address'],
					'reason'        => (string) $row['reason'],
					'hits'          => (int) $row['hits'],
					'blocked_until' => null === $row['blocked_until'] ? null : (string) $row['blocked_until'],
					'created_at'    => (string) $row['created_at'],
				),
				$rows
			),
		);
	}

	/**
	 * Blocks an address. Zero hours means permanent.
	 *
	 * @param WP_REST_Request $request Body with ip and hours.
	 * @return array<string, mixed>|WP_Error
	 */
	public function create_block( WP_REST_Request $request ) {
		$ip    = IpAddress::normalise( (string) $request->get_param( 'ip' ) );
		$hours = (int) $request->get_param( 'hours' );

		if ( null === $ip ) {
			return new WP_Error(
				'secqrt_invalid_ip',
				__( 'Enter a valid IP address.', 'secqrt' ),
				array( 'status' => 400 )
			);
		}

		if ( $hours < 0 || $hours > 720 ) {
			return new WP_Error(
				'secqrt_invalid_duration',
				__( 'Choose a duration of up to 720 hours, or 0 for permanent.', 'secqrt' ),
				array( 'status' => 400 )
			);
		}

		if ( ! FirewallPolicy::may_block_manually( $ip, $this->current_address() ) ) {
			return new WP_Error(
				'secqrt_self_block',
				__( 'You cannot block this address because it is yours or the server\'s.', 'secqrt' ),
				array( 'status' => 400 )
			);
		}

		$this->service->block( $ip, 0 === $hours ? null : $hours, get_current_user_id() );

		return $this->get_blocks();
	}

	/**
	 * Removes a block.
	 *
	 * @param WP_REST_Request $request Body with ip.
	 * @return array<string, mixed>|WP_Error
	 */
	public function remove_block( WP_REST_Request $request ) {
		$ip = IpAddress::normalise( (string) $request->get_param( 'ip' ) );

		if ( null === $ip ) {
			return new WP_Error(
				'secqrt_invalid_ip',
				__( 'Enter a valid IP address.', 'secqrt' ),
				array( 'status' => 400 )
			);
		}

		$this->service->unblock( $ip );

		return $this->get_blocks();
	}

	/**
	 * Recent sign-in attempts. Passwords are never stored, so none are returned.
	 *
	 * @return array<string, mixed>
	 */
	public function get_login_history(): array {
		$rows = $this->attempts->recent( 100 );

		return array(
			'items' => array_map(
				static fn ( array $row ): array => array(
					'ip'         => (string) $row['ip_address'],
					'username'   => (string) $row['username'],
					'outcome'    => (string) $row['outcome'],
					'created_at' => (string) $row['created_at'],
				),
				$rows
			),
		);
	}

	/**
	 * The administrator's address, resolved with the same trusted-proxy rules as the firewall.
	 *
	 * @return string|null
	 */
	private function current_address(): ?string {
		return ClientAddress::from_request( $this->settings->addresses( FirewallSettings::TRUSTED_PROXIES ) );
	}
}
