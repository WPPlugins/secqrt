<?php
/**
 * Settings endpoint.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\REST;

defined( 'ABSPATH' ) || exit;

use SecQRT\Audit\EventLogger;
use SecQRT\Security\Capabilities;
use SecQRT\Settings\Settings;
use SecQRT\Settings\SettingsRepository;
use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

/**
 * GET and POST /secqrt/v1/settings
 */
final class SettingsController extends RestController {

	/**
	 * Creates the controller.
	 *
	 * @param SettingsRepository $settings Stored settings.
	 * @param EventLogger        $logger   Activity log, used to record changes.
	 */
	public function __construct(
		private SettingsRepository $settings,
		private EventLogger $logger
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => $this->require_capability( Capabilities::MANAGE_SETTINGS ),
					'schema'              => array( $this, 'get_schema' ),
				),
				array(
					'methods'             => WP_REST_Server::EDITABLE,
					'callback'            => array( $this, 'update_settings' ),
					'permission_callback' => $this->require_capability( Capabilities::MANAGE_SETTINGS ),
					'schema'              => array( $this, 'get_schema' ),
				),
			)
		);
	}

	/**
	 * Returns the current settings.
	 *
	 * @param WP_REST_Request $request Incoming request (unused).
	 * @return array<string, array<string, mixed>>
	 */
	public function get_settings( WP_REST_Request $request ): array {
		unset( $request );

		return array( 'settings' => $this->settings->all() );
	}

	/**
	 * Validates and stores a partial update. Unknown keys and out-of-range values are rejected.
	 *
	 * @param WP_REST_Request $request Request with a JSON object body.
	 * @return array<string, array<string, mixed>>|WP_Error
	 */
	public function update_settings( WP_REST_Request $request ): array|WP_Error {
		$input = $request->get_json_params();

		if ( ! is_array( $input ) ) {
			return new WP_Error(
				'secqrt_invalid_body',
				__( 'Send the settings as a JSON object.', 'secqrt' ),
				array( 'status' => 400 )
			);
		}

		$result = Settings::validate( $input );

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
				'settings_updated',
				'info',
				__( 'SecQRT settings were updated.', 'secqrt' ),
				array( 'fields' => implode( ',', array_keys( $result['values'] ) ) )
			);
		}

		return array( 'settings' => $saved );
	}

	/**
	 * JSON Schema for the settings response.
	 *
	 * @return array<string, mixed>
	 */
	public function get_schema(): array {
		return array(
			'$schema'    => 'http://json-schema.org/draft-04/schema#',
			'title'      => 'secqrt_settings',
			'type'       => 'object',
			'required'   => array( 'settings' ),
			'properties' => array(
				'settings' => array(
					'type'       => 'object',
					'required'   => array( Settings::RETENTION_DAYS, Settings::FEED_LIMIT, Settings::EXCLUSIONS ),
					'properties' => array(
						Settings::RETENTION_DAYS => array( 'type' => 'integer' ),
						Settings::FEED_LIMIT     => array( 'type' => 'integer' ),
						Settings::EXCLUSIONS     => array(
							'type'  => 'array',
							'items' => array( 'type' => 'string' ),
						),
					),
				),
			),
		);
	}
}
