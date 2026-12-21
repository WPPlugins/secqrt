<?php
/**
 * Registers REST controllers on rest_api_init.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\REST;

defined( 'ABSPATH' ) || exit;

/**
 * Connects the controller list to WordPress.
 */
final class RestRouter {

	/**
	 * Controllers to register.
	 *
	 * @var array<int, RestController>
	 */
	private array $controllers;

	/**
	 * Creates a router.
	 *
	 * @param array<int, RestController> $controllers Controllers to register.
	 */
	public function __construct( array $controllers ) {
		$this->controllers = $controllers;
	}

	/**
	 * Hooks route registration into WordPress.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action(
			'rest_api_init',
			function (): void {
				foreach ( $this->controllers as $controller ) {
					$controller->register_routes();
				}
			}
		);
	}
}
