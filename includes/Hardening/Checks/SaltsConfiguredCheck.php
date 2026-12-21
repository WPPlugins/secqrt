<?php
/**
 * Checks that the authentication salts are unique.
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
 * Authentication salts must be set to values unique to this installation.
 */
final class SaltsConfiguredCheck extends SecurityCheck {

	/**
	 * Sets identifier, severity and weight.
	 */
	public function __construct() {
		parent::__construct( 'unique_salts', 'high', 3 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'Authentication salts are unique', 'secqrt' );
	}

	/**
	 * Evaluates the check against the site snapshot.
	 *
	 * @param SiteState $state Site configuration snapshot.
	 * @return CheckOutcome
	 */
	public function evaluate( SiteState $state ): CheckOutcome {
		if ( $state->salts_configured ) {
			return $this->pass( __( 'All authentication keys and salts are set to unique values.', 'secqrt' ) );
		}

		return $this->fail(
			__(
				'One or more authentication keys or salts are missing or still use a placeholder value.',
				'secqrt'
			),
			__(
				'Predictable salts make stolen cookies easier to forge and weaken password hashing.',
				'secqrt'
			),
			__(
				'Generate new keys at the WordPress secret-key service and replace the values in wp-config.php.',
				'secqrt'
			),
			array(
				__( 'Open https://api.wordpress.org/secret-key/1.1/salt/ and copy the output.', 'secqrt' ),
				__(
					'Back up wp-config.php, then replace the AUTH_KEY to NONCE_SALT lines with the new values.',
					'secqrt'
				),
				__( 'Log out and log back in. Existing sessions stop working, which is expected.', 'secqrt' ),
			),
			__( 'Reload SecQRT. This check passes when every salt is set to a unique value.', 'secqrt' )
		);
	}
}
