<?php
/**
 * System diagnostics endpoint.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\REST;

defined( 'ABSPATH' ) || exit;

use SecQRT\Security\Capabilities;
use SecQRT\Support\SystemDiagnostics;
use WP_REST_Request;
use WP_REST_Server;

/**
 * GET /secqrt/v1/health
 *
 * In SecQRT 0.1 this returns live environment diagnostics only. The security
 * health score will be added in a later milestone.
 */
final class HealthController extends RestController {

	/**
	 * Diagnostics runner.
	 *
	 * @var SystemDiagnostics
	 */
	private SystemDiagnostics $diagnostics;

	/**
	 * Creates the controller.
	 *
	 * @param SystemDiagnostics $diagnostics Diagnostics runner.
	 */
	public function __construct( SystemDiagnostics $diagnostics ) {
		$this->diagnostics = $diagnostics;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/health',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_health' ),
				'permission_callback' => $this->require_capability( Capabilities::VIEW_DASHBOARD ),
				'schema'              => array( $this, 'get_schema' ),
			)
		);
	}

	/**
	 * Returns the diagnostic checks.
	 *
	 * @param WP_REST_Request $request Incoming request (unused; no parameters yet).
	 * @return array<string, mixed>
	 */
	public function get_health( WP_REST_Request $request ): array {
		unset( $request );

		return array(
			'generated_at' => gmdate( 'c' ),
			'plugin'       => array(
				'version' => SECQRT_VERSION,
			),
			'checks'       => $this->diagnostics->run(),
		);
	}

	/**
	 * JSON Schema for the response body.
	 *
	 * @return array<string, mixed>
	 */
	public function get_schema(): array {
		return array(
			'$schema'    => 'http://json-schema.org/draft-04/schema#',
			'title'      => 'secqrt_health',
			'type'       => 'object',
			'required'   => array( 'generated_at', 'plugin', 'checks' ),
			'properties' => array(
				'generated_at' => array( 'type' => 'string' ),
				'plugin'       => array(
					'type'       => 'object',
					'required'   => array( 'version' ),
					'properties' => array(
						'version' => array( 'type' => 'string' ),
					),
				),
				'checks'       => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'required'   => array( 'id', 'label', 'status', 'value', 'detail' ),
						'properties' => array(
							'id'     => array( 'type' => 'string' ),
							'label'  => array( 'type' => 'string' ),
							'status' => array(
								'type' => 'string',
								'enum' => array( 'ok', 'warning', 'info' ),
							),
							'value'  => array( 'type' => 'string' ),
							'detail' => array( 'type' => 'string' ),
						),
					),
				),
			),
		);
	}
}
