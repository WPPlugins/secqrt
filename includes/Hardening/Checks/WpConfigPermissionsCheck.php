<?php
/**
 * Confirms that wp-config.php is not writable by others.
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
 * Confirms that wp-config.php is not writable by others.
 */
final class WpConfigPermissionsCheck extends SecurityCheck {

	/**
	 * Sets identifier, severity and weight.
	 */
	public function __construct() {
		parent::__construct( 'wp_config_permissions', 'medium', 2 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'wp-config.php is not writable by others', 'secqrt' );
	}

	/**
	 * Evaluates the check against the site snapshot.
	 *
	 * @param SiteState $state Site configuration snapshot.
	 * @return CheckOutcome
	 */
	public function evaluate( SiteState $state ): CheckOutcome {
		if ( null === $state->config_permissions_safe ) {
			return $this->unknown(
				__( 'The file permissions could not be read, so this check is excluded from the score.', 'secqrt' )
			);
		}

		if ( true === $state->config_permissions_safe ) {
			return $this->pass( __( 'wp-config.php is not writable by group or other users.', 'secqrt' ) );
		}

		return $this->fail(
			__( 'wp-config.php is writable by group or other users.', 'secqrt' ),
			__( 'wp-config.php holds database credentials and security keys.', 'secqrt' ) . ' '
				. __( 'A writable file lets other accounts on the server change them.', 'secqrt' ),
			__( 'Set the file to 0640, or 0600 if your host allows.', 'secqrt' ),
			array(
				__( 'Check the file permissions with your host\'s file manager or SFTP client.', 'secqrt' ),
				__( 'Set wp-config.php to 0640, or 0600 if your host runs PHP as the file owner.', 'secqrt' ),
				__( 'Reload the site and confirm it still loads.', 'secqrt' ),
			),
			__( 'Reload SecQRT. This check passes when group and other write permissions are cleared.', 'secqrt' )
		);
	}
}
