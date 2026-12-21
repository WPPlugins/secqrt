<?php
/**
 * Notification settings and queue endpoints.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\REST;

defined( 'ABSPATH' ) || exit;

use SecQRT\Audit\EventLogger;
use SecQRT\Notifications\NotificationRepository;
use SecQRT\Notifications\NotificationSettings;
use SecQRT\Notifications\NotificationSettingsRepository;
use SecQRT\Security\Capabilities;
use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

/**
 * GET and POST /secqrt/v1/notifications/settings, GET /notifications/queue
 */
final class NotificationsController extends RestController {

	/**
	 * Creates the controller.
	 *
	 * @param NotificationSettingsRepository $settings Stored settings.
	 * @param NotificationRepository         $queue    Queue reads.
	 * @param EventLogger                    $logger   Activity log.
	 */
	public function __construct(
		private NotificationSettingsRepository $settings,
		private NotificationRepository $queue,
		private EventLogger $logger
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		$manage = $this->require_capability( Capabilities::MANAGE_SETTINGS );

		register_rest_route(
			self::REST_NAMESPACE,
			'/notifications/settings',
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
			'/notifications/queue',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_queue' ),
				'permission_callback' => $manage,
			)
		);
	}

	/**
	 * Current notification settings.
	 *
	 * @return array<string, mixed>
	 */
	public function get_settings(): array {
		return array( 'settings' => $this->settings->all() );
	}

	/**
	 * Validates and stores notification settings.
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

		$result = NotificationSettings::validate( $input );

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
				'notification_settings_updated',
				'info',
				__( 'Notification settings were updated.', 'secqrt' ),
				array( 'fields' => implode( ',', array_keys( $result['values'] ) ) )
			);
		}

		return array( 'settings' => $saved );
	}

	/**
	 * Recent queued and sent notifications. Message bodies are not returned.
	 *
	 * @return array<string, mixed>
	 */
	public function get_queue(): array {
		return array( 'items' => $this->queue->recent( 50 ) );
	}
}
