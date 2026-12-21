<?php
/**
 * User list is not public through the REST API.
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
 * User list is not public through the REST API.
 */
final class RestUsersNotPublicCheck extends SecurityCheck {

	/**
	 * Sets identifier, severity and weight.
	 */
	public function __construct() {
		parent::__construct( 'rest_users_not_public', 'medium', 2 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'User list is not public through the REST API', 'secqrt' );
	}

	/**
	 * Evaluates the check against the site snapshot.
	 *
	 * @param SiteState $state Site configuration snapshot.
	 * @return CheckOutcome
	 */
	public function evaluate( SiteState $state ): CheckOutcome {
		if ( ! $state->rest_users_public ) {
			return $this->pass( __( 'The REST API user list does not answer anonymous requests.', 'secqrt' ) );
		}

		return $this->fail(
			__( 'The REST API user list answers anonymous requests.', 'secqrt' ),
			__( 'A public user list shows usernames to anyone. Usernames are half of a sign-in attempt.', 'secqrt' ),
			__( 'Restrict the users endpoint to signed-in users.', 'secqrt' ),
			array(
				__( 'Add a must-use plugin that refuses anonymous requests to /wp/v2/users.', 'secqrt' ),
				__( 'Confirm that the users endpoint returns an authorisation error when signed out.', 'secqrt' ),
				__( 'Keep author archives and login names private, too.', 'secqrt' ),
			),
			__( 'Reload SecQRT. This check passes when the users endpoint refuses anonymous requests.', 'secqrt' )
		);
	}
}
