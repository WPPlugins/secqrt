<?php
/**
 * Activity log endpoint.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\REST;

defined( 'ABSPATH' ) || exit;

use SecQRT\Audit\ActivityFilter;
use SecQRT\Audit\EventRepository;
use SecQRT\Audit\EventLogger;
use SecQRT\Security\Capabilities;
use WP_REST_Request;
use WP_REST_Server;

/**
 * GET /secqrt/v1/activity
 */
final class ActivityController extends RestController {

	/**
	 * Creates the controller.
	 *
	 * @param EventRepository $events Activity log storage.
	 */
	public function __construct( private EventRepository $events ) {}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/activity',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'list_activity' ),
				'permission_callback' => $this->require_capability( Capabilities::VIEW_ACTIVITY ),
				'args'                => array(
					'page'     => array(
						'type'    => 'integer',
						'default' => 1,
						'minimum' => 1,
					),
					'per_page' => array(
						'type'    => 'integer',
						'default' => 20,
						'minimum' => 1,
						'maximum' => 100,
					),
					'severity' => array(
						'type'    => 'string',
						'default' => '',
					),
					'type'     => array(
						'type'    => 'string',
						'default' => '',
					),
					'q'        => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	/**
	 * A page of activity, filtered.
	 *
	 * @param WP_REST_Request $request Request with filter parameters.
	 * @return array<string, mixed>
	 */
	public function list_activity( WP_REST_Request $request ): array {
		$filter = ActivityFilter::from_params( $request->get_params() );
		$result = $this->events->search( $filter );

		return array(
			'items'      => $result['items'],
			'total'      => $result['total'],
			'page'       => $filter->page,
			'per_page'   => $filter->per_page,
			'severities' => EventLogger::SEVERITIES,
		);
	}
}
