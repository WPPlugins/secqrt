<?php
/**
 * Report downloads: findings and activity as CSV, and a summary as HTML.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\REST;

defined( 'ABSPATH' ) || exit;

use SecQRT\Audit\ActivityFilter;
use SecQRT\Audit\EventRepository;
use SecQRT\Dashboard\DashboardDataProvider;
use SecQRT\Reports\ReportBuilder;
use SecQRT\Scanner\FindingRepository;
use SecQRT\Security\Capabilities;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Reports are sent as raw files, not JSON. The rest_pre_serve_request filter below writes them unchanged, and only for
 * this controller's routes.
 */
final class ReportsController extends RestController {

	private const ROUTE_PREFIX = '/' . self::REST_NAMESPACE . '/reports/';
	private const MAX_PAGES    = 50;

	/**
	 * Creates the controller.
	 *
	 * @param DashboardDataProvider $overview Source of the summary figures.
	 * @param FindingRepository     $findings Findings for the CSV export.
	 * @param EventRepository       $events   Activity for the CSV export.
	 */
	public function __construct(
		private DashboardDataProvider $overview,
		private FindingRepository $findings,
		private EventRepository $events
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		$dashboard = $this->require_capability( Capabilities::VIEW_DASHBOARD );

		register_rest_route(
			self::REST_NAMESPACE,
			'/reports/findings.csv',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'findings_csv' ),
				'permission_callback' => $dashboard,
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/reports/activity.csv',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'activity_csv' ),
				'permission_callback' => $this->require_capability( Capabilities::VIEW_ACTIVITY ),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/reports/summary.html',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'summary_html' ),
				'permission_callback' => $dashboard,
			)
		);

		add_filter( 'rest_pre_serve_request', array( $this, 'serve_raw' ), 10, 4 );
	}

	/**
	 * Open and resolved findings as CSV.
	 *
	 * @return WP_REST_Response
	 */
	public function findings_csv(): WP_REST_Response {
		$rows = array();

		for ( $page = 1; $page <= self::MAX_PAGES; $page++ ) {
			$batch = $this->findings->list( 'all', array(), $page, 100 );

			foreach ( $batch['items'] as $finding ) {
				$rows[] = array(
					$finding['id'],
					$finding['status'],
					$finding['severity'],
					$finding['confidence'],
					$finding['category'],
					$finding['path'],
					$finding['title'],
					$finding['created_at'],
				);
			}

			if ( count( $batch['items'] ) < 100 ) {
				break;
			}
		}

		return $this->raw(
			ReportBuilder::csv(
				array( 'id', 'status', 'severity', 'confidence', 'category', 'path', 'title', 'first_seen' ),
				$rows
			),
			'text/csv; charset=utf-8',
			'secqrt-findings.csv'
		);
	}

	/**
	 * Activity as CSV, using the same filters as the activity screen.
	 *
	 * @param WP_REST_Request $request Filter parameters.
	 * @return WP_REST_Response
	 */
	public function activity_csv( WP_REST_Request $request ): WP_REST_Response {
		$base = ActivityFilter::from_params( $request->get_params() );
		$rows = array();

		for ( $page = 1; $page <= self::MAX_PAGES; $page++ ) {
			$filter = new ActivityFilter( $base->severities, $base->type, $base->search, $page, 100 );
			$batch  = $this->events->search( $filter );

			foreach ( $batch['items'] as $event ) {
				$rows[] = array(
					$event['created_at'],
					$event['severity'],
					$event['event_type'],
					$event['message'],
					$event['user_id'],
				);
			}

			if ( count( $batch['items'] ) < 100 ) {
				break;
			}
		}

		return $this->raw(
			ReportBuilder::csv( array( 'time_utc', 'severity', 'event_type', 'message', 'user_id' ), $rows ),
			'text/csv; charset=utf-8',
			'secqrt-activity.csv'
		);
	}

	/**
	 * A standalone HTML summary of the security overview.
	 *
	 * @return WP_REST_Response
	 */
	public function summary_html(): WP_REST_Response {
		$overview = $this->overview->get_overview();

		$summary = array(
			'site'            => (string) get_bloginfo( 'name' ),
			'generated_at'    => gmdate( 'Y-m-d H:i:s' ) . ' UTC',
			'score_value'     => $overview['score']['value'],
			'open_findings'   => $this->findings->count_by_status( 'open' ),
			'recommendations' => $overview['recommendations'],
			'recent_activity' => $overview['recent_activity'],
		);

		return $this->raw( ReportBuilder::summary_html( $summary ), 'text/html; charset=utf-8', 'secqrt-summary.html' );
	}

	/**
	 * Writes a raw report body for this controller's routes. Other responses are left to WordPress.
	 *
	 * @param bool            $served  Whether the request has already been served.
	 * @param mixed           $result  Route result.
	 * @param WP_REST_Request $request Request.
	 * @param WP_REST_Server  $server  REST server.
	 * @return bool
	 */
	public function serve_raw( $served, $result, $request, $server ) {
		if ( ! $request instanceof WP_REST_Request || ! str_starts_with( $request->get_route(), self::ROUTE_PREFIX ) ) {
			return $served;
		}

		if ( ! $result instanceof WP_REST_Response || ! is_string( $result->get_data() ) ) {
			return $served;
		}

		foreach ( $result->get_headers() as $name => $value ) {
			$server->send_header( (string) $name, (string) $value );
		}

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Built with escaping in ReportBuilder.
		echo $result->get_data();

		return true;
	}

	/**
	 * A response whose body is sent as-is, with a download name.
	 *
	 * @param string $body     Body.
	 * @param string $type     Content type.
	 * @param string $filename Suggested download name.
	 * @return WP_REST_Response
	 */
	private function raw( string $body, string $type, string $filename ): WP_REST_Response {
		$response = new WP_REST_Response( $body, 200 );
		$response->header( 'Content-Type', $type );
		$response->header( 'Content-Disposition', 'attachment; filename="' . $filename . '"' );
		$response->header( 'Cache-Control', 'no-store' );

		return $response;
	}
}
