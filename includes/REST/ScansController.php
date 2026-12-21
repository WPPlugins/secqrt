<?php
/**
 * Scan endpoints.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\REST;

defined( 'ABSPATH' ) || exit;

use SecQRT\Scanner\ScanException;
use SecQRT\Scanner\ScanRepository;
use SecQRT\Scanner\ScanService;
use SecQRT\Security\Capabilities;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * GET and POST /secqrt/v1/scans, GET /scans/{id}, POST /scans/{id}/cancel
 */
final class ScansController extends RestController {

	/**
	 * Creates the controller.
	 *
	 * @param ScanService    $service Starts and cancels scans.
	 * @param ScanRepository $scans   Reads scan history.
	 */
	public function __construct(
		private ScanService $service,
		private ScanRepository $scans
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/scans',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_scans' ),
					'permission_callback' => $this->require_capability( Capabilities::VIEW_DASHBOARD ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'start_scan' ),
					'permission_callback' => $this->require_capability( Capabilities::RUN_SCANS ),
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/scans/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_scan' ),
				'permission_callback' => $this->require_capability( Capabilities::VIEW_DASHBOARD ),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/scans/(?P<id>\d+)/cancel',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'cancel_scan' ),
				'permission_callback' => $this->require_capability( Capabilities::RUN_SCANS ),
			)
		);
	}

	/**
	 * Recent scans, newest first.
	 *
	 * @param WP_REST_Request $request Request (unused).
	 * @return array<string, mixed>
	 */
	public function list_scans( WP_REST_Request $request ): array {
		unset( $request );

		$items  = array_map( array( $this, 'format' ), $this->scans->recent( 20 ) );
		$active = $this->scans->active();

		return array(
			'items'  => $items,
			'active' => null === $active ? null : (int) $active['id'],
		);
	}

	/**
	 * Queues a scan. The work runs in the background, so the response is 202 Accepted.
	 *
	 * @param WP_REST_Request $request Request (unused).
	 * @return WP_REST_Response|WP_Error
	 */
	public function start_scan( WP_REST_Request $request ) {
		unset( $request );

		try {
			$scan = $this->service->start( get_current_user_id() );
		} catch ( ScanException $exception ) {
			return new WP_Error(
				'secqrt_scan_active',
				$exception->user_message(),
				array(
					'status'         => 409,
					'active_scan_id' => (int) ( $this->scans->active()['id'] ?? 0 ),
				)
			);
		}

		return new WP_REST_Response( array( 'scan' => $this->format( $scan ) ), 202 );
	}

	/**
	 * One scan.
	 *
	 * @param WP_REST_Request $request Request with the scan ID.
	 * @return array<string, mixed>|WP_Error
	 */
	public function get_scan( WP_REST_Request $request ) {
		$scan = $this->scans->find( (int) $request['id'] );

		if ( null === $scan ) {
			return new WP_Error(
				'secqrt_scan_not_found',
				__( 'That scan does not exist.', 'secqrt' ),
				array( 'status' => 404 )
			);
		}

		return array( 'scan' => $this->format( $scan ) );
	}

	/**
	 * Cancels a queued or running scan.
	 *
	 * @param WP_REST_Request $request Request with the scan ID.
	 * @return array<string, mixed>|WP_Error
	 */
	public function cancel_scan( WP_REST_Request $request ) {
		try {
			$scan = $this->service->cancel( (int) $request['id'] );
		} catch ( ScanException $exception ) {
			$status = ScanException::NOT_FOUND === $exception->reason ? 404 : 409;

			return new WP_Error(
				'secqrt_scan_' . $exception->reason,
				$exception->user_message(),
				array( 'status' => $status )
			);
		}

		return array( 'scan' => $this->format( $scan ) );
	}

	/**
	 * The public fields of a scan row. Internal fields such as the creating user are not returned.
	 *
	 * @param array<string, mixed> $scan Database row.
	 * @return array<string, mixed>
	 */
	private function format( array $scan ): array {
		return array(
			'id'             => (int) $scan['id'],
			'status'         => (string) $scan['status'],
			'trigger_source' => (string) $scan['trigger_source'],
			'files_scanned'  => (int) $scan['files_scanned'],
			'findings_count' => (int) $scan['findings_count'],
			'error_code'     => null === $scan['error_code'] ? null : (string) $scan['error_code'],
			'created_at'     => (string) $scan['created_at'],
			'started_at'     => null === $scan['started_at'] ? null : (string) $scan['started_at'],
			'finished_at'    => null === $scan['finished_at'] ? null : (string) $scan['finished_at'],
		);
	}
}
