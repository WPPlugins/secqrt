<?php
/**
 * Security health score calculated from check outcomes.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Hardening;

defined( 'ABSPATH' ) || exit;

/**
 * Score = weight of passed checks / weight of evaluated checks, as a percentage.
 *
 * Unknown outcomes are excluded from both sides, so missing data can neither
 * raise nor lower the score. With nothing evaluated there is no score (null).
 */
final class HealthScore {

	/**
	 * Creates an immutable score.
	 *
	 * @param int|null $value     Score from 0 to 100, or null when nothing could be evaluated.
	 * @param int      $evaluated Number of checks that could be evaluated.
	 * @param int      $passed    Number of evaluated checks that passed.
	 * @param int      $failed    Number of evaluated checks that failed.
	 * @param int      $unknown   Number of checks excluded because data was unavailable.
	 */
	private function __construct(
		public readonly ?int $value,
		public readonly int $evaluated,
		public readonly int $passed,
		public readonly int $failed,
		public readonly int $unknown
	) {}

	/**
	 * Calculates the score from a list of outcomes.
	 *
	 * @param array<int, CheckOutcome> $outcomes Outcomes of every check.
	 * @return self
	 */
	public static function from_outcomes( array $outcomes ): self {
		$evaluated_weight = 0;
		$passed_weight    = 0;
		$evaluated        = 0;
		$passed           = 0;
		$failed           = 0;
		$unknown          = 0;

		foreach ( $outcomes as $outcome ) {
			if ( CheckOutcome::UNKNOWN === $outcome->outcome ) {
				++$unknown;
				continue;
			}

			++$evaluated;
			$evaluated_weight += $outcome->weight;

			if ( CheckOutcome::PASS === $outcome->outcome ) {
				++$passed;
				$passed_weight += $outcome->weight;
			} else {
				++$failed;
			}
		}

		$value = 0 === $evaluated_weight
			? null
			: (int) round( 100 * $passed_weight / $evaluated_weight );

		return new self( $value, $evaluated, $passed, $failed, $unknown );
	}

	/**
	 * Plain-language description of how the score is calculated, shown next to the score.
	 *
	 * @return string
	 */
	public static function explanation(): string {
		return sprintf(
			'%1$s %2$s %3$s',
			__( 'Each check has a weight from 1 to 3, based on its severity.', 'secqrt' ),
			__( 'The score is passed weight divided by evaluated weight, as a percentage.', 'secqrt' ),
			__( 'Checks whose data is unavailable are left out, so they never count as passes.', 'secqrt' )
		);
	}
}
