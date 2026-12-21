<?php
/**
 * Finding endpoints.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\REST;

defined( 'ABSPATH' ) || exit;

use SecQRT\Audit\EventLogger;
use SecQRT\Scanner\FindingRepository;
use SecQRT\Security\Capabilities;
use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

/**
 * GET /secqrt/v1/findings, GET /findings/{id}, POST /findings/{id}/ignore, POST /findings/{id}/resolve
 */
final class FindingsController extends RestController {

	private const CATEGORIES = array( 'core_integrity', 'malware', 'location', 'baseline', 'recent_change' );

	/**
	 * Creates the controller.
	 *
	 * @param FindingRepository $findings Findings storage.
	 * @param EventLogger       $logger   Activity log.
	 */
	public function __construct(
		private FindingRepository $findings,
		private EventLogger $logger
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/findings',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'list_findings' ),
				'permission_callback' => $this->require_capability( Capabilities::VIEW_DASHBOARD ),
				'args'                => array(
					'status'   => array(
						'type'    => 'string',
						'default' => 'open',
						'enum'    => array( 'open', 'ignored', 'resolved', 'all' ),
					),
					'category' => array(
						'type'    => 'string',
						'default' => '',
					),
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
				),
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/findings/(?P<id>\d+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_finding' ),
				'permission_callback' => $this->require_capability( Capabilities::VIEW_DASHBOARD ),
			)
		);

		foreach ( array(
			'ignore'  => 'ignored',
			'resolve' => 'resolved',
		) as $action => $status ) {
			register_rest_route(
				self::REST_NAMESPACE,
				'/findings/(?P<id>\d+)/' . $action,
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => fn ( WP_REST_Request $request ) => $this->set_status( $request, $status ),
					'permission_callback' => $this->require_capability( Capabilities::MANAGE_FINDINGS ),
				)
			);
		}
	}

	/**
	 * Paginated findings.
	 *
	 * @param WP_REST_Request $request Request with filters.
	 * @return array<string, mixed>
	 */
	public function list_findings( WP_REST_Request $request ): array {
		$categories = array_values(
			array_filter(
				array_map( 'trim', explode( ',', (string) $request['category'] ) ),
				static fn ( string $category ): bool => in_array( $category, self::CATEGORIES, true )
			)
		);

		$result = $this->findings->list(
			(string) $request['status'],
			$categories,
			(int) $request['page'],
			(int) $request['per_page']
		);

		return array(
			'items'    => array_map( array( $this, 'format' ), $result['items'] ),
			'total'    => $result['total'],
			'page'     => (int) $request['page'],
			'per_page' => (int) $request['per_page'],
		);
	}

	/**
	 * One finding, including the explanation and remediation text.
	 *
	 * @param WP_REST_Request $request Request with the finding ID.
	 * @return array<string, mixed>|WP_Error
	 */
	public function get_finding( WP_REST_Request $request ) {
		$finding = $this->findings->find( (int) $request['id'] );

		if ( null === $finding ) {
			return new WP_Error(
				'secqrt_finding_not_found',
				__( 'That finding does not exist.', 'secqrt' ),
				array( 'status' => 404 )
			);
		}

		return array( 'finding' => $this->format( $finding ) );
	}

	/**
	 * Ignores or resolves a finding.
	 *
	 * @param WP_REST_Request $request Request with the finding ID.
	 * @param string          $status  New status: ignored or resolved.
	 * @return array<string, mixed>|WP_Error
	 */
	private function set_status( WP_REST_Request $request, string $status ) {
		$id      = (int) $request['id'];
		$finding = $this->findings->find( $id );

		if ( null === $finding ) {
			return new WP_Error(
				'secqrt_finding_not_found',
				__( 'That finding does not exist.', 'secqrt' ),
				array( 'status' => 404 )
			);
		}

		$this->findings->set_status( $id, $status, gmdate( 'Y-m-d H:i:s' ) );

		$this->logger->record(
			'ignored' === $status ? 'finding_ignored' : 'finding_resolved',
			'info',
			'ignored' === $status ? __(
				'A scanner finding was ignored.',
				'secqrt'
			) : __( 'A scanner finding was marked resolved.', 'secqrt' ),
			array(
				'finding_id' => $id,
				'rule'       => (string) $finding['rule_key'],
			)
		);

		return array( 'finding' => $this->format( $this->findings->find( $id ) ?? $finding ) );
	}

	/**
	 * Public fields of a finding. Paths are relative to the WordPress root, never absolute.
	 *
	 * @param array<string, mixed> $row Database row.
	 * @return array<string, mixed>
	 */
	private function format( array $row ): array {
		return array(
			'id'          => (int) $row['id'],
			'scan_id'     => null === $row['scan_id'] ? null : (int) $row['scan_id'],
			'rule_key'    => (string) $row['rule_key'],
			'category'    => (string) $row['category'],
			'severity'    => (string) $row['severity'],
			'confidence'  => (string) $row['confidence'],
			'path'        => (string) $row['path'],
			'title'       => (string) $row['title'],
			'evidence'    => (string) $row['evidence'],
			'remediation' => (string) $row['remediation'],
			'status'      => (string) $row['status'],
			'created_at'  => (string) $row['created_at'],
			'updated_at'  => (string) $row['updated_at'],
			'resolved_at' => null === $row['resolved_at'] ? null : (string) $row['resolved_at'],
		);
	}
}
