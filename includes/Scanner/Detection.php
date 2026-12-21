<?php
/**
 * One finding produced by an analyser, before it is stored.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Scanner;

defined( 'ABSPATH' ) || exit;

/**
 * Holds no file content. Evidence is a short label such as a signature name or indicator list, never code.
 */
final class Detection {

	/**
	 * Creates the instance.
	 *
	 * @param string $rule_key      Rule identifier from DetectionRules.
	 * @param string $category      core_integrity, malware, location, baseline or recent_change.
	 * @param string $severity      critical, high, medium or low.
	 * @param string $confidence    confirmed, high, medium or low.
	 * @param string $path          Path relative to the WordPress root.
	 * @param string $title         Short description of the rule.
	 * @param string $evidence      Short, code-free description of what matched.
	 * @param string $remediation   Manual steps. SecQRT never changes the file.
	 * @param string $fingerprint   Stable identity used to avoid duplicate findings across scans.
	 */
	public function __construct(
		public readonly string $rule_key,
		public readonly string $category,
		public readonly string $severity,
		public readonly string $confidence,
		public readonly string $path,
		public readonly string $title,
		public readonly string $evidence,
		public readonly string $remediation,
		public readonly string $fingerprint
	) {}

	/**
	 * Creates a detection from a rule definition.
	 *
	 * @param string      $rule       Key in DetectionRules.
	 * @param string      $path       Relative path.
	 * @param string      $evidence   Short evidence label.
	 * @param string|null $confidence Overrides the rule's default confidence when given.
	 * @return self
	 */
	public static function for_rule( string $rule, string $path, string $evidence, ?string $confidence = null ): self {
		$definition = DetectionRules::get( $rule );

		return new self(
			$rule,
			$definition['category'],
			$definition['severity'],
			$confidence ?? $definition['confidence'],
			$path,
			$definition['title'],
			$evidence,
			$definition['remediation'],
			hash( 'sha256', $rule . '|' . $path . '|' . $evidence )
		);
	}
}
