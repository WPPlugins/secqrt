<?php
/**
 * Base class for a single read-only security check.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Hardening;

defined( 'ABSPATH' ) || exit;

/**
 * A check inspects a SiteState and returns a CheckOutcome. Checks never change site configuration.
 */
abstract class SecurityCheck {

	/**
	 * Sets the identifier, severity and weight that every check shares.
	 *
	 * @param string $id       Stable identifier, used in REST responses.
	 * @param string $severity critical, high, medium or low.
	 * @param int    $weight   Contribution to the health score (1 to 3).
	 */
	public function __construct(
		public readonly string $id,
		public readonly string $severity,
		public readonly int $weight
	) {}

	/**
	 * Translated, user-facing name of the check.
	 *
	 * @return string
	 */
	abstract public function title(): string;

	/**
	 * Evaluates the check against a site snapshot.
	 *
	 * @param SiteState $state Site configuration snapshot.
	 * @return CheckOutcome
	 */
	abstract public function evaluate( SiteState $state ): CheckOutcome;

	/**
	 * Builds a passing outcome.
	 *
	 * @param string $description What was found.
	 * @return CheckOutcome
	 */
	protected function pass( string $description ): CheckOutcome {
		return new CheckOutcome(
			$this->id,
			$this->title(),
			CheckOutcome::PASS,
			$this->severity,
			$this->weight,
			$description,
			'',
			'',
			array(),
			''
		);
	}

	/**
	 * Builds a failing outcome with its full explanation.
	 *
	 * @param string             $description What was found.
	 * @param string             $why         Why it matters.
	 * @param string             $solution    Recommended fix.
	 * @param array<int, string> $steps Safe manual steps.
	 * @param string             $verification How to confirm the fix.
	 * @return CheckOutcome
	 */
	protected function fail(
		string $description,
		string $why,
		string $solution,
		array $steps,
		string $verification
	): CheckOutcome {
		return new CheckOutcome(
			$this->id,
			$this->title(),
			CheckOutcome::FAIL,
			$this->severity,
			$this->weight,
			$description,
			$why,
			$solution,
			$steps,
			$verification
		);
	}

	/**
	 * Builds an outcome for a check whose data is unavailable. It does not count for or against the score.
	 *
	 * @param string $description Why the check could not be evaluated.
	 * @return CheckOutcome
	 */
	protected function unknown( string $description ): CheckOutcome {
		return new CheckOutcome(
			$this->id,
			$this->title(),
			CheckOutcome::UNKNOWN,
			$this->severity,
			$this->weight,
			$description,
			'',
			'',
			array(),
			''
		);
	}
}
