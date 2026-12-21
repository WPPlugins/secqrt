<?php
/**
 * Result of evaluating one security check.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Hardening;

defined( 'ABSPATH' ) || exit;

/**
 * Every outcome carries the full explanation, so the UI never has to guess what a check means.
 */
final class CheckOutcome {

	public const PASS    = 'pass';
	public const FAIL    = 'fail';
	public const UNKNOWN = 'unknown';

	/**
	 * Creates the outcome of one check.
	 *
	 * @param string             $id                Stable check identifier.
	 * @param string             $title             Short name of the check.
	 * @param string             $outcome           One of PASS, FAIL or UNKNOWN.
	 * @param string             $severity          critical, high, medium or low.
	 * @param int                $weight            Contribution to the health score (1 to 3).
	 * @param string             $description       What was found on this site.
	 * @param string             $why_it_matters    Risk explanation.
	 * @param string             $solution          Recommended fix.
	 * @param array<int, string> $remediation_steps Safe manual steps. SecQRT never applies them itself.
	 * @param string             $verification      How to confirm the fix worked.
	 */
	public function __construct(
		public readonly string $id,
		public readonly string $title,
		public readonly string $outcome,
		public readonly string $severity,
		public readonly int $weight,
		public readonly string $description,
		public readonly string $why_it_matters,
		public readonly string $solution,
		public readonly array $remediation_steps,
		public readonly string $verification
	) {}

	/**
	 * Whether this outcome is a confirmed failure.
	 *
	 * @return bool
	 */
	public function is_failure(): bool {
		return self::FAIL === $this->outcome;
	}

	/**
	 * Serializes the outcome for REST responses.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'id'                => $this->id,
			'title'             => $this->title,
			'outcome'           => $this->outcome,
			'severity'          => $this->severity,
			'description'       => $this->description,
			'why_it_matters'    => $this->why_it_matters,
			'solution'          => $this->solution,
			'remediation_steps' => $this->remediation_steps,
			'verification'      => $this->verification,
		);
	}
}
