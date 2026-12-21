<?php
/**
 * Dashboard overview endpoint.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\REST;

defined( 'ABSPATH' ) || exit;

use SecQRT\Dashboard\DashboardDataProvider;
use SecQRT\Security\Capabilities;
use WP_REST_Request;
use WP_REST_Server;

/**
 * GET /secqrt/v1/dashboard
 */
final class DashboardController extends RestController {

	/**
	 * Data source for the overview.
	 *
	 * @var DashboardDataProvider
	 */
	private DashboardDataProvider $provider;

	/**
	 * Creates the controller.
	 *
	 * @param DashboardDataProvider $provider Overview data source.
	 */
	public function __construct( DashboardDataProvider $provider ) {
		$this->provider = $provider;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/dashboard',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_overview' ),
				'permission_callback' => $this->require_capability( Capabilities::VIEW_DASHBOARD ),
				'schema'              => array( $this, 'get_schema' ),
			)
		);
	}

	/**
	 * Returns the overview payload.
	 *
	 * @param WP_REST_Request $request Incoming request (unused; no parameters yet).
	 * @return array<string, mixed>
	 */
	public function get_overview( WP_REST_Request $request ): array {
		unset( $request );

		return $this->provider->get_overview();
	}

	/**
	 * JSON Schema for the response body.
	 *
	 * @return array<string, mixed>
	 */
	public function get_schema(): array {
		$severity_counts = array(
			'type'       => 'object',
			'required'   => array(
				'critical',
				'high',
				'medium',
				'low',
			),
			'properties' => array(
				'critical' => array( 'type' => 'integer' ),
				'high'     => array( 'type' => 'integer' ),
				'medium'   => array( 'type' => 'integer' ),
				'low'      => array( 'type' => 'integer' ),
			),
		);

		return array(
			'$schema'    => 'http://json-schema.org/draft-04/schema#',
			'title'      => 'secqrt_dashboard',
			'type'       => 'object',
			'required'   => array(
				'generated_at',
				'score',
				'issues',
				'recommendations',
				'recent_activity',
				'last_scan',
				'modules',
			),
			'properties' => array(
				'generated_at'    => array( 'type' => 'string' ),
				'score'           => array(
					'type'       => 'object',
					'required'   => array(
						'value',
						'status',
						'explanation',
						'evaluated',
						'passed',
						'failed',
						'unknown',
					),
					'properties' => array(
						'value'       => array( 'type' => array( 'integer', 'null' ) ),
						'status'      => array(
							'type' => 'string',
							'enum' => array( 'calculated', 'not_calculated' ),
						),
						'explanation' => array( 'type' => 'string' ),
						'evaluated'   => array( 'type' => 'integer' ),
						'passed'      => array( 'type' => 'integer' ),
						'failed'      => array( 'type' => 'integer' ),
						'unknown'     => array( 'type' => 'integer' ),
					),
				),
				'issues'          => $severity_counts,
				'recommendations' => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'required'   => array(
							'id',
							'title',
							'outcome',
							'severity',
							'description',
							'why_it_matters',
							'solution',
							'remediation_steps',
							'verification',
						),
						'properties' => array(
							'id'                => array( 'type' => 'string' ),
							'title'             => array( 'type' => 'string' ),
							'outcome'           => array(
								'type' => 'string',
								'enum' => array( 'fail' ),
							),
							'severity'          => array(
								'type' => 'string',
								'enum' => array( 'critical', 'high', 'medium', 'low' ),
							),
							'description'       => array( 'type' => 'string' ),
							'why_it_matters'    => array( 'type' => 'string' ),
							'solution'          => array( 'type' => 'string' ),
							'remediation_steps' => array(
								'type'  => 'array',
								'items' => array( 'type' => 'string' ),
							),
							'verification'      => array( 'type' => 'string' ),
						),
					),
				),
				'recent_activity' => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'required'   => array(
							'id',
							'event_type',
							'severity',
							'message',
							'user_id',
							'created_at',
						),
						'properties' => array(
							'id'         => array( 'type' => 'integer' ),
							'event_type' => array( 'type' => 'string' ),
							'severity'   => array( 'type' => 'string' ),
							'message'    => array( 'type' => 'string' ),
							'user_id'    => array( 'type' => 'integer' ),
							'created_at' => array( 'type' => 'string' ),
						),
					),
				),
				'last_scan'       => array(
					'type'       => array( 'object', 'null' ),
					'properties' => array(
						'id'             => array( 'type' => 'integer' ),
						'status'         => array( 'type' => 'string' ),
						'files_scanned'  => array( 'type' => 'integer' ),
						'findings_count' => array( 'type' => 'integer' ),
						'finished_at'    => array( 'type' => array( 'string', 'null' ) ),
					),
				),
				'modules'         => array(
					'type'  => 'array',
					'items' => array(
						'type'       => 'object',
						'required'   => array(
							'key',
							'label',
							'status',
							'milestone',
						),
						'properties' => array(
							'key'       => array( 'type' => 'string' ),
							'label'     => array( 'type' => 'string' ),
							'status'    => array(
								'type' => 'string',
								'enum' => array( 'planned', 'partial' ),
							),
							'milestone' => array( 'type' => 'string' ),
						),
					),
				),
			),
		);
	}
}
