<?php
/**
 * Unused themes are removed.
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
 * Unused themes are removed.
 */
final class InactiveThemesCheck extends SecurityCheck {

	/**
	 * Sets identifier, severity and weight.
	 */
	public function __construct() {
		parent::__construct( 'no_inactive_themes', 'low', 1 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'Unused themes are removed', 'secqrt' );
	}

	/**
	 * Evaluates the check against the site snapshot.
	 *
	 * @param SiteState $state Site configuration snapshot.
	 * @return CheckOutcome
	 */
	public function evaluate( SiteState $state ): CheckOutcome {
		if ( null === $state->inactive_themes ) {
			return $this->unknown(
				__( 'Theme list is not available, so this check is excluded from the score.', 'secqrt' )
			);
		}

		if ( $state->inactive_themes <= 2 ) {
			return $this->pass( __( 'Two or fewer inactive themes are installed.', 'secqrt' ) );
		}

		return $this->fail(
			__( 'More than two inactive themes are installed.', 'secqrt' ),
			__( 'Unused themes add code that is not maintained as closely as the active theme.', 'secqrt' ) . ' '
				. __( 'One default theme as a fallback is reasonable.', 'secqrt' ),
			__( 'Delete themes you do not use, keeping the active theme and one default fallback.', 'secqrt' ),
			array(
				__( 'Open Appearance > Themes.', 'secqrt' ),
				__( 'Delete inactive themes you do not need.', 'secqrt' ),
				__( 'Keep the active theme and one WordPress default theme as a fallback.', 'secqrt' ),
			),
			__( 'Reload SecQRT. This check passes when no more than two inactive themes remain.', 'secqrt' )
		);
	}
}
