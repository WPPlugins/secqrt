<?php
/**
 * Application passwords are disabled when unused.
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
 * Application passwords are disabled when unused.
 */
final class ApplicationPasswordsDisabledCheck extends SecurityCheck {

	/**
	 * Sets identifier, severity and weight.
	 */
	public function __construct() {
		parent::__construct( 'application_passwords_disabled', 'low', 1 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'Application passwords are disabled when unused', 'secqrt' );
	}

	/**
	 * Evaluates the check against the site snapshot.
	 *
	 * @param SiteState $state Site configuration snapshot.
	 * @return CheckOutcome
	 */
	public function evaluate( SiteState $state ): CheckOutcome {
		if ( ! $state->application_passwords_enabled ) {
			return $this->pass( __( 'Application passwords are disabled.', 'secqrt' ) );
		}

		return $this->fail(
			__( 'Application passwords are available on this site.', 'secqrt' ),
			__( 'Application passwords let apps sign in without the account password.', 'secqrt' ) . ' '
				. __( 'Each one is a credential that can be misused if it leaks.', 'secqrt' ),
			__( 'Disable application passwords if no app or service on this site uses them.', 'secqrt' ),
			array(
				__( 'Check whether an app, mobile client or integration needs application passwords.', 'secqrt' ),
				__( 'If none does, disable them with a must-use plugin.', 'secqrt' ) . ' '
					. __( 'The plugin makes wp_is_application_passwords_available() return false.', 'secqrt' ),
				__( 'Revoke any application password you do not recognise on each profile.', 'secqrt' ),
			),
			__( 'Reload SecQRT. This check passes when application passwords are disabled.', 'secqrt' )
		);
	}
}
