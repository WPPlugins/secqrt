<?php
/**
 * Outcome of a full security assessment.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Hardening;

defined( 'ABSPATH' ) || exit;

/**
 * Holds every outcome plus derived views: the score, failing checks and issue counts by severity.
 */
final class AssessmentResult {

	/**
	 * Holds the outcome of every check from one assessment.
	 *
	 * @param array<int, CheckOutcome> $outcomes Outcome of every registered check.
	 */
	public function __construct( private array $outcomes ) {}

	/**
	 * All outcomes in registry order.
	 *
	 * @return array<int, CheckOutcome>
	 */
	public function outcomes(): array {
		return $this->outcomes;
	}

	/**
	 * The calculated health score.
	 *
	 * @return HealthScore
	 */
	public function score(): HealthScore {
		return HealthScore::from_outcomes( $this->outcomes );
	}

	/**
	 * Confirmed failures, most severe first, then by weight.
	 *
	 * @return list<CheckOutcome>
	 */
	public function failures(): array {
		$failures = array_values(
			array_filter(
				$this->outcomes,
				static fn ( CheckOutcome $outcome ): bool => $outcome->is_failure()
			)
		);

		usort(
			$failures,
			static function ( CheckOutcome $a, CheckOutcome $b ): int {
				$rank = array_flip( array( 'critical', 'high', 'medium', 'low' ) );

				$by_severity = $rank[ $a->severity ] <=> $rank[ $b->severity ];

				return 0 !== $by_severity ? $by_severity : ( $b->weight <=> $a->weight );
			}
		);

		return $failures;
	}

	/**
	 * Count of failing checks per severity.
	 *
	 * @return array<string, int>
	 */
	public function issue_counts(): array {
		$counts = array(
			'critical' => 0,
			'high'     => 0,
			'medium'   => 0,
			'low'      => 0,
		);

		foreach ( $this->failures() as $failure ) {
			++$counts[ $failure->severity ];
		}

		return $counts;
	}
}
