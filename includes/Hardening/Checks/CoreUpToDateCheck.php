<?php
/**
 * Checks for pending WordPress core updates.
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
 * WordPress core should run the latest release.
 */
final class CoreUpToDateCheck extends SecurityCheck {

	/**
	 * Sets identifier, severity and weight.
	 */
	public function __construct() {
		parent::__construct( 'core_up_to_date', 'high', 3 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'WordPress core is up to date', 'secqrt' );
	}

	/**
	 * Evaluates the check against the site snapshot.
	 *
	 * @param SiteState $state Site configuration snapshot.
	 * @return CheckOutcome
	 */
	public function evaluate( SiteState $state ): CheckOutcome {
		if ( null === $state->core_updates_available ) {
			return $this->unknown(
				__( 'Update data is not available yet, so this check is excluded from the score.', 'secqrt' )
			);
		}

		if ( 0 === $state->core_updates_available ) {
			return $this->pass( __( 'No core update is pending.', 'secqrt' ) );
		}

		return $this->fail(
			__( 'A WordPress core update is available.', 'secqrt' ),
			__( 'Security fixes in core updates are not applied until the update is installed.', 'secqrt' ),
			__( 'Back up the site, then update WordPress from Dashboard > Updates.', 'secqrt' ),
			array(
				__( 'Create a full backup of files and the database.', 'secqrt' ),
				__( 'Open Dashboard > Updates and select Update Now.', 'secqrt' ),
				__( 'Check the front end and the admin area after the update finishes.', 'secqrt' ),
			),
			__( 'Reload SecQRT after updating. This check passes when no core update is pending.', 'secqrt' )
		);
	}
}
