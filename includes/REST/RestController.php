<?php
/**
 * Base class for SecQRT REST controllers.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\REST;

defined( 'ABSPATH' ) || exit;

/**
 * Shared namespace and permission helpers for REST controllers.
 *
 * Authentication for the dashboard uses WordPress cookie auth. WordPress itself
 * rejects cookie-authenticated requests without a valid wp_rest nonce, and each
 * route additionally requires a dedicated SecQRT capability. A valid nonce
 * alone never grants access.
 */
abstract class RestController {

	/**
	 * REST namespace, without a leading slash.
	 */
	protected const REST_NAMESPACE = 'secqrt/v1';

	/**
	 * Registers this controller's routes. Called from rest_api_init.
	 *
	 * @return void
	 */
	abstract public function register_routes(): void;

	/**
	 * Builds a permission callback that requires one capability.
	 *
	 * @param string $capability Capability required by the route.
	 * @return callable(): bool
	 */
	protected function require_capability( string $capability ): callable {
		return static fn (): bool => current_user_can( $capability );
	}
}
