<?php
/**
 * Checks that the dashboard theme and plugin editors are disabled.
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
 * DISALLOW_FILE_EDIT prevents anyone with dashboard access from editing PHP files.
 */
final class FileEditingCheck extends SecurityCheck {

	/**
	 * Sets identifier, severity and weight.
	 */
	public function __construct() {
		parent::__construct( 'file_editing_disabled', 'medium', 2 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'Dashboard file editing is disabled', 'secqrt' );
	}

	/**
	 * Evaluates the check against the site snapshot.
	 *
	 * @param SiteState $state Site configuration snapshot.
	 * @return CheckOutcome
	 */
	public function evaluate( SiteState $state ): CheckOutcome {
		if ( $state->file_editing_disabled ) {
			return $this->pass( __( 'DISALLOW_FILE_EDIT is enabled.', 'secqrt' ) );
		}

		return $this->fail(
			__( 'Theme and plugin file editing is available from the dashboard.', 'secqrt' ),
			__(
				'An attacker with an administrator session can insert PHP code through the built-in editor.',
				'secqrt'
			),
			__( 'Add define( "DISALLOW_FILE_EDIT", true ); to wp-config.php.', 'secqrt' ),
			array(
				__( 'Make a backup of wp-config.php.', 'secqrt' ),
				__(
					"Add define( 'DISALLOW_FILE_EDIT', true ); above the line that says 'That's all, stop editing!'.",
					'secqrt'
				),
				__( 'Confirm that Appearance > Theme File Editor is no longer available.', 'secqrt' ),
			),
			__( 'Reload SecQRT. This check passes when DISALLOW_FILE_EDIT is true.', 'secqrt' )
		);
	}
}
