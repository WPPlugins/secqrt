<?php
/**
 * Hardening checks endpoint.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\REST;

defined( 'ABSPATH' ) || exit;

use SecQRT\Hardening\HealthScore;
use SecQRT\Hardening\SecurityAssessment;
use SecQRT\Hardening\SiteStateCollector;
use SecQRT\Security\Capabilities;
use WP_REST_Request;
use WP_REST_Server;

/**
 * GET /secqrt/v1/hardening: every check, passing or not, with its explanation.
 */
final class HardeningController extends RestController {

	/**
	 * Creates the controller.
	 *
	 * @param SiteStateCollector $collector  Reads the site configuration.
	 * @param SecurityAssessment $assessment Runs the checks.
	 */
	public function __construct(
		private SiteStateCollector $collector,
		private SecurityAssessment $assessment
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/hardening',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_checks' ),
				'permission_callback' => $this->require_capability( Capabilities::VIEW_DASHBOARD ),
			)
		);
	}

	/**
	 * Every check outcome, in registry order, with the score they produce.
	 *
	 * @param WP_REST_Request $request Request (unused).
	 * @return array<string, mixed>
	 */
	public function get_checks( WP_REST_Request $request ): array {
		unset( $request );

		$result = $this->assessment->run( $this->collector->collect() );
		$score  = $result->score();

		return array(
			'score'  => array(
				'value'     => $score->value,
				'evaluated' => $score->evaluated,
				'unknown'   => $score->unknown,
				'method'    => HealthScore::explanation(),
			),
			'checks' => array_map(
				static fn ( $outcome ): array => $outcome->to_array() + array( 'weight' => $outcome->weight ),
				$result->outcomes()
			),
		);
	}
}
