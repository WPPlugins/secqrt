<?php
/**
 * Checks that the site is served over HTTPS.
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
 * HTTPS for the site and home URLs.
 */
final class HttpsEnabledCheck extends SecurityCheck {

	/**
	 * Sets identifier, severity and weight.
	 */
	public function __construct() {
		parent::__construct( 'https_enabled', 'high', 3 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'HTTPS is enabled', 'secqrt' );
	}

	/**
	 * Evaluates the check against the site snapshot.
	 *
	 * @param SiteState $state Site configuration snapshot.
	 * @return CheckOutcome
	 */
	public function evaluate( SiteState $state ): CheckOutcome {
		if ( $state->uses_https ) {
			return $this->pass( __( 'The site address and home address both use HTTPS.', 'secqrt' ) );
		}

		return $this->fail(
			__( 'The site address or home address does not use HTTPS.', 'secqrt' ),
			__(
				'Passwords and session cookies sent over plain HTTP can be intercepted on shared networks.',
				'secqrt'
			),
			__( 'Install an SSL certificate and switch both WordPress addresses to https://.', 'secqrt' ),
			array(
				__( 'Confirm that the site loads over https:// in a browser.', 'secqrt' ),
				__(
					'In Settings > General, change WordPress Address (URL) and Site Address (URL) to https://.',
					'secqrt'
				),
				__( 'Redirect all HTTP requests to HTTPS in your web server configuration.', 'secqrt' ),
			),
			__( 'Reload SecQRT. This check passes when both addresses start with https://.', 'secqrt' )
		);
	}
}
