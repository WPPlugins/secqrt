<?php
/**
 * Vulnerability matches and the NVD lookup switch.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\REST;

defined( 'ABSPATH' ) || exit;

use SecQRT\Audit\EventLogger;
use SecQRT\Inventory\InventoryCollector;
use SecQRT\Security\Capabilities;
use SecQRT\Vulnerabilities\VulnerabilityRepository;
use SecQRT\Vulnerabilities\VulnerabilityState;
use WP_Error;
use WP_REST_Request;
use WP_REST_Server;

/**
 * GET /secqrt/v1/vulnerabilities, GET and POST /vulnerabilities/settings
 */
final class VulnerabilitiesController extends RestController {

	/**
	 * Creates the controller.
	 *
	 * @param VulnerabilityState      $state     Switch and sync bookkeeping.
	 * @param VulnerabilityRepository $rows      Stored matches.
	 * @param InventoryCollector      $inventory Installed versions, to show what each match was checked against.
	 * @param EventLogger             $logger    Activity log.
	 */
	public function __construct(
		private VulnerabilityState $state,
		private VulnerabilityRepository $rows,
		private InventoryCollector $inventory,
		private EventLogger $logger
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		$view   = $this->require_capability( Capabilities::VIEW_DASHBOARD );
		$manage = $this->require_capability( Capabilities::MANAGE_SETTINGS );

		register_rest_route(
			self::REST_NAMESPACE,
			'/vulnerabilities',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_matches' ),
				'permission_callback' => $view,
			)
		);

		register_rest_route(
			self::REST_NAMESPACE,
			'/vulnerabilities/settings',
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
	}

	/**
	 * Stored matches with the state of the last sync.
	 *
	 * @return array<string, mixed>
	 */
	public function get_matches(): array {
		$state     = $this->state->state();
		$inventory = $this->inventory->collect();
		$versions  = array();

		foreach ( array( 'plugins', 'themes' ) as $group ) {
			foreach ( is_array( $inventory[ $group ] ?? null ) ? $inventory[ $group ] : array() as $row ) {
				if ( is_array( $row ) && is_string( $row['slug'] ?? null ) ) {
					$versions[ $group . ':' . $row['slug'] ] = (string) ( $row['version'] ?? '' );
				}
			}
		}

		$items = array();

		foreach ( $this->rows->list( 200 ) as $row ) {
			$type = (string) $row['component_type'];
			$slug = (string) $row['component_slug'];
			$key  = ( 'plugin' === $type ? 'plugins' : 'themes' ) . ':' . $slug;

			$items[] = array(
				'component_type'    => $type,
				'component_slug'    => $slug,
				'installed_version' => $versions[ $key ] ?? null,
				'cve_id'            => (string) $row['cve_id'],
				'title'             => (string) $row['title'],
				'severity'          => (string) $row['severity'],
				'status'            => 'affected' === $row['match_status'] ? 'affected' : 'possible',
				'affected_versions' => null === $row['affected_versions'] ? null : (string) $row['affected_versions'],
				'fixed_in'          => null === $row['fixed_in'] ? null : (string) $row['fixed_in'],
				'advisory_url'      => (string) $row['advisory_url'],
				'published_at'      => null === $row['published_at'] ? null : (string) $row['published_at'],
				'fetched_at'        => (string) $row['fetched_at'],
			);
		}

		return array(
			'enabled'    => $this->state->enabled(),
			'source'     => VulnerabilityRepository::SOURCE,
			'last_run'   => $state['last_run'],
			'last_error' => $state['last_error'],
			'checked'    => count( $state['checked'] ),
			'components' => count( $versions ),
			'items'      => $items,
		);
	}

	/**
	 * Current lookup switch.
	 *
	 * @return array<string, mixed>
	 */
	public function get_settings(): array {
		return array( 'settings' => array( 'enabled' => $this->state->enabled() ) );
	}

	/**
	 * Turns the lookup on or off. The value must be a boolean.
	 *
	 * @param WP_REST_Request $request Request with an "enabled" boolean.
	 * @return array<string, mixed>|WP_Error
	 */
	public function update_settings( WP_REST_Request $request ) {
		$enabled = $request->get_param( 'enabled' );

		if ( ! is_bool( $enabled ) ) {
			return new WP_Error(
				'secqrt_invalid_settings',
				__( 'Some settings are not valid.', 'secqrt' ),
				array(
					'status' => 400,
					'fields' => array( 'enabled' => __( 'Use true or false.', 'secqrt' ) ),
				)
			);
		}

		$this->state->set_enabled( $enabled );
		$this->logger->record(
			'vulnerability_lookup_changed',
			'info',
			$enabled
				? __( 'Vulnerability lookup was turned on.', 'secqrt' )
				: __( 'Vulnerability lookup was turned off.', 'secqrt' ),
			array( 'enabled' => $enabled )
		);

		return $this->get_settings();
	}
}
