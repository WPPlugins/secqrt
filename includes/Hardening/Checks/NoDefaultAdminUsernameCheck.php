<?php
/**
 * Checks that no account uses the login "admin".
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
 * "admin" is the first username attackers try.
 */
final class NoDefaultAdminUsernameCheck extends SecurityCheck {

	/**
	 * Sets identifier, severity and weight.
	 */
	public function __construct() {
		parent::__construct( 'no_default_admin_username', 'high', 2 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'No account uses the username "admin"', 'secqrt' );
	}

	/**
	 * Evaluates the check against the site snapshot.
	 *
	 * @param SiteState $state Site configuration snapshot.
	 * @return CheckOutcome
	 */
	public function evaluate( SiteState $state ): CheckOutcome {
		if ( ! $state->admin_username_exists ) {
			return $this->pass( __( 'No user has the login "admin".', 'secqrt' ) );
		}

		return $this->fail(
			__( 'A user account has the login "admin".', 'secqrt' ),
			__(
				'Brute-force attacks start with the username "admin". Removing it halves what an attacker must guess.',
				'secqrt'
			),
			__(
				'Create a new administrator with a different login, then delete the "admin" account.',
				'secqrt'
			),
			array(
				__(
					'Create a new administrator account with a unique login and a strong password.',
					'secqrt'
				),
				__( 'Log in as the new account and confirm it can manage the site.', 'secqrt' ),
				__(
					'Delete the "admin" account, and assign its content to the new account when WordPress asks.',
					'secqrt'
				),
			),
			__( 'Reload SecQRT. This check passes when no user has the login "admin".', 'secqrt' )
		);
	}
}
