<?php
/**
 * Inventory endpoint.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\REST;

defined( 'ABSPATH' ) || exit;

use SecQRT\Inventory\InventoryCollector;
use SecQRT\Security\Capabilities;
use WP_REST_Request;
use WP_REST_Server;

/**
 * GET /secqrt/v1/inventory
 */
final class InventoryController extends RestController {

	/**
	 * Creates the controller.
	 *
	 * @param InventoryCollector $collector Reads installed components.
	 */
	public function __construct( private InventoryCollector $collector ) {}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			self::REST_NAMESPACE,
			'/inventory',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_inventory' ),
				'permission_callback' => $this->require_capability( Capabilities::VIEW_DASHBOARD ),
			)
		);
	}

	/**
	 * The inventory.
	 *
	 * @param WP_REST_Request $request Request (unused).
	 * @return array<string, mixed>
	 */
	public function get_inventory( WP_REST_Request $request ): array {
		unset( $request );

		return $this->collector->collect();
	}
}
