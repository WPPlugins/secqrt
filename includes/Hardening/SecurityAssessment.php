<?php
/**
 * Runs every security check against a site snapshot.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Hardening;

defined( 'ABSPATH' ) || exit;

/**
 * Pure orchestration: takes a snapshot and returns results. It reads no WordPress state.
 */
final class SecurityAssessment {

	/**
	 * Evaluates every registered check.
	 *
	 * @param SiteState $state Site configuration snapshot.
	 * @return AssessmentResult
	 */
	public function run( SiteState $state ): AssessmentResult {
		$outcomes = array_map(
			static fn ( SecurityCheck $check ): CheckOutcome => $check->evaluate( $state ),
			SecurityChecks::all()
		);

		return new AssessmentResult( $outcomes );
	}
}
