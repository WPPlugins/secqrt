<?php
/**
 * No plugins are installed but inactive.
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
 * No plugins are installed but inactive.
 */
final class InactivePluginsCheck extends SecurityCheck {

	/**
	 * Sets identifier, severity and weight.
	 */
	public function __construct() {
		parent::__construct( 'no_inactive_plugins', 'low', 1 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'No plugins are installed but inactive', 'secqrt' );
	}

	/**
	 * Evaluates the check against the site snapshot.
	 *
	 * @param SiteState $state Site configuration snapshot.
	 * @return CheckOutcome
	 */
	public function evaluate( SiteState $state ): CheckOutcome {
		if ( null === $state->inactive_plugins ) {
			return $this->unknown(
				__( 'Plugin list is not available, so this check is excluded from the score.', 'secqrt' )
			);
		}

		if ( 0 === $state->inactive_plugins ) {
			return $this->pass( __( 'Every installed plugin is active.', 'secqrt' ) );
		}

		return $this->fail(
			__( 'Installed plugins are inactive.', 'secqrt' ),
			__( 'Inactive plugins are not in use, but they are often forgotten during updates.', 'secqrt' ) . ' '
				. __( 'Their code stays on the server.', 'secqrt' ),
			__( 'Delete the plugins you no longer use.', 'secqrt' ),
			array(
				__( 'Open Plugins and review each inactive plugin.', 'secqrt' ),
				__( 'Delete plugins you do not need. Keep a backup first.', 'secqrt' ),
				__( 'Confirm the site still works after each removal.', 'secqrt' ),
			),
			__( 'Reload SecQRT. This check passes when no installed plugin is inactive.', 'secqrt' )
		);
	}
}
