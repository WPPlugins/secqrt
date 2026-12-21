<?php
/**
 * Checks that the database table prefix is not the default.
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
 * The default "wp_" prefix makes SQL injection attacks easier to target.
 */
final class CustomTablePrefixCheck extends SecurityCheck {

	/**
	 * Sets identifier, severity and weight.
	 */
	public function __construct() {
		parent::__construct( 'custom_table_prefix', 'low', 1 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function title(): string {
		return __( 'Database table prefix is not the default', 'secqrt' );
	}

	/**
	 * Evaluates the check against the site snapshot.
	 *
	 * @param SiteState $state Site configuration snapshot.
	 * @return CheckOutcome
	 */
	public function evaluate( SiteState $state ): CheckOutcome {
		if ( 'wp_' !== $state->table_prefix ) {
			return $this->pass( __( 'The site uses a custom table prefix.', 'secqrt' ) );
		}

		return $this->fail(
			__( 'The site uses the default table prefix "wp_".', 'secqrt' ),
			__(
				'Attacks often assume the default "wp_" prefix. A custom prefix removes that assumption.',
				'secqrt'
			),
			__(
				'Renaming the prefix on a live site is risky. Use a tested backup and a migration tool.',
				'secqrt'
			),
			array(
				__(
					'Low priority. Do not rename the prefix on a live site without a tested backup.',
					'secqrt'
				),
				__( 'For new installations, choose a custom prefix during setup.', 'secqrt' ),
			),
			__(
				'Reload SecQRT after any change. This check passes when the prefix differs from wp_.',
				'secqrt'
			)
		);
	}
}
