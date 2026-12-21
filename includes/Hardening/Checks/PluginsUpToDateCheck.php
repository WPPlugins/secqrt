<?php
/**
 * Checks for pending plugin updates.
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
 * Installed plugins should run their latest releases.
 */
final class PluginsUpToDateCheck extends SecurityCheck {

	/**
	 * Sets identifier, severity and weight.
	 */
	public function __construct() {
		parent::__construct( 'plugins_up_to_date', 'medium', 2 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'Plugins are up to date', 'secqrt' );
	}

	/**
	 * Evaluates the check against the site snapshot.
	 *
	 * @param SiteState $state Site configuration snapshot.
	 * @return CheckOutcome
	 */
	public function evaluate( SiteState $state ): CheckOutcome {
		if ( null === $state->plugin_updates_available ) {
			return $this->unknown(
				__( 'Update data is not available yet, so this check is excluded from the score.', 'secqrt' )
			);
		}

		if ( 0 === $state->plugin_updates_available ) {
			return $this->pass( __( 'No plugin update is pending.', 'secqrt' ) );
		}

		return $this->fail(
			sprintf(
				/* translators: %d: number of plugin updates available. */
				_n(
					'%d plugin update is available.',
					'%d plugin updates are available.',
					$state->plugin_updates_available,
					'secqrt'
				),
				$state->plugin_updates_available
			),
			__(
				'Outdated plugins are a common entry point for attacks, and vendors fix vulnerabilities in updates.',
				'secqrt'
			),
			__(
				'Update the listed plugins, testing each one on a staging site first when possible.',
				'secqrt'
			),
			array(
				__( 'Make a backup of files and the database.', 'secqrt' ),
				__( 'Open Dashboard > Updates and update the plugins one at a time.', 'secqrt' ),
				__( 'Remove plugins you no longer use instead of leaving them outdated.', 'secqrt' ),
			),
			__(
				'Reload SecQRT after updating. This check passes when no plugin update is pending.',
				'secqrt'
			)
		);
	}
}
