<?php
/**
 * Checks whether XML-RPC is disabled.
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
 * XML-RPC accepts password guesses through system.multicall, and it is rarely needed today.
 */
final class XmlRpcDisabledCheck extends SecurityCheck {

	/**
	 * Sets identifier, severity and weight.
	 */
	public function __construct() {
		parent::__construct( 'xmlrpc_disabled', 'low', 1 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'XML-RPC sign-in is blocked', 'secqrt' );
	}

	/**
	 * Evaluates the check against the site snapshot.
	 *
	 * @param SiteState $state Site configuration snapshot.
	 * @return CheckOutcome
	 */
	public function evaluate( SiteState $state ): CheckOutcome {
		if ( ! $state->xmlrpc_enabled ) {
			return $this->pass( __( 'XML-RPC sign-in is refused. Public methods may still answer.', 'secqrt' ) );
		}

		return $this->fail(
			__( 'XML-RPC sign-in is allowed.', 'secqrt' ),
			__(
				'XML-RPC can be used to try many passwords in one request, which bypasses simple login rate limits.',
				'secqrt'
			),
			__( 'Disable XML-RPC unless a mobile app or service you use requires it.', 'secqrt' ),
			array(
				__(
					'Check whether any app, Jetpack, or remote publishing tool depends on XML-RPC.',
					'secqrt'
				),
				__(
					'If none does, disable it with a must-use plugin using the xmlrpc_enabled filter.',
					'secqrt'
				),
				__( 'Blocking xmlrpc.php at the web server is also an option.', 'secqrt' ),
			),
			__( 'Reload SecQRT. This check passes when XML-RPC is disabled.', 'secqrt' )
		);
	}
}
