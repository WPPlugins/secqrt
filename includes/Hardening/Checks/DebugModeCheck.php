<?php
/**
 * Checks that WP_DEBUG is off.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Hardening\Checks;

defined( 'ABSPATH' ) || exit;

use SecQRT\Hardening\CheckOutcome;
use SecQRT\Hardening\SecurityCheck;
use SecQRT\Hardening\SiteState;

/**
 * Debug mode should be disabled on live sites.
 */
final class DebugModeCheck extends SecurityCheck {

	/**
	 * Sets identifier, severity and weight.
	 */
	public function __construct() {
		parent::__construct( 'debug_mode_disabled', 'medium', 2 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'Debug mode is disabled', 'secqrt' );
	}

	/**
	 * Evaluates the check against the site snapshot.
	 *
	 * @param SiteState $state Site configuration snapshot.
	 * @return CheckOutcome
	 */
	public function evaluate( SiteState $state ): CheckOutcome {
		if ( ! $state->debug_enabled ) {
			return $this->pass( __( 'WP_DEBUG is off.', 'secqrt' ) );
		}

		return $this->fail(
			__( 'WP_DEBUG is on.', 'secqrt' ),
			__(
				'Debug output can reveal file paths, database errors and plugin internals to visitors.',
				'secqrt'
			),
			__(
				'Set WP_DEBUG to false in wp-config.php on live sites. Use a staging site for debugging.',
				'secqrt'
			),
			array(
				__( 'Make a backup of wp-config.php.', 'secqrt' ),
				__( "Change define( 'WP_DEBUG', true ); to define( 'WP_DEBUG', false );.", 'secqrt' ),
				__( 'Reload the site and confirm that no warnings appear on the front end.', 'secqrt' ),
			),
			__( 'Reload SecQRT. This check passes when WP_DEBUG is off.', 'secqrt' )
		);
	}
}
