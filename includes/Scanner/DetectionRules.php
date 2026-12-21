<?php
/**
 * Catalogue of every rule the scanner can report.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Scanner;

defined( 'ABSPATH' ) || exit;

/**
 * Titles and remediation text are defined once here and reused by every finding of that rule.
 * Changing a rule's identifier breaks existing finding fingerprints, so identifiers are permanent.
 */
final class DetectionRules {

	/**
	 * Definition for one rule.
	 *
	 * @param string $rule Rule key.
	 * @return array<string, string>
	 * @throws \InvalidArgumentException When the rule is unknown.
	 */
	public static function get( string $rule ): array {
		$rules = self::all();

		if ( ! isset( $rules[ $rule ] ) ) {
			throw new \InvalidArgumentException( 'Unknown detection rule.' );
		}

		return $rules[ $rule ];
	}

	/**
	 * Every rule definition.
	 *
	 * @return array<string, array<string, string>>
	 */
	public static function all(): array {
		// phpcs:disable Generic.Files.LineLength -- Rule copy is kept whole; wrapping would split translatable sentences.
		return array(
			'core_modified'        => array(
				'category'    => 'core_integrity',
				'severity'    => 'high',
				'confidence'  => 'confirmed',
				'title'       => __( 'WordPress core file differs from the official release', 'secqrt' ),
				'remediation' => __( 'Compare the file with a fresh copy from WordPress.org. If you did not edit it, replace it with the official file. Do not delete it first, and keep wp-config.php and wp-content.', 'secqrt' ),
			),
			'core_unexpected'      => array(
				'category'    => 'core_integrity',
				'severity'    => 'medium',
				'confidence'  => 'high',
				'title'       => __( 'Unexpected PHP file in a WordPress core location', 'secqrt' ),
				'remediation' => __( 'Check whether you added this file. If not, review its contents in a text editor, keep a copy, and consult your host or a security professional before removing it.', 'secqrt' ),
			),
			'core_missing'         => array(
				'category'    => 'core_integrity',
				'severity'    => 'medium',
				'confidence'  => 'confirmed',
				'title'       => __( 'Official WordPress core file is missing', 'secqrt' ),
				'remediation' => __( 'Restore the file from a fresh copy of the same WordPress version. Some hosts remove optional files, so confirm the site still works.', 'secqrt' ),
			),
			'signature_webshell'   => array(
				'category'    => 'malware',
				'severity'    => 'critical',
				'confidence'  => 'confirmed',
				'title'       => __( 'Known web shell signature found', 'secqrt' ),
				'remediation' => __( 'Treat the site as compromised. Take a full backup for forensics, change all administrator and FTP passwords, and remove the file from a clean copy of the site. Consider a professional incident review.', 'secqrt' ),
			),
			'heuristic_suspicious' => array(
				'category'    => 'malware',
				'severity'    => 'high',
				'confidence'  => 'medium',
				'title'       => __( 'PHP file shows patterns common in malicious code', 'secqrt' ),
				'remediation' => __( 'Patterns like these are sometimes legitimate in plugins. Check the file\'s source: if it came from a plugin or theme you installed, reinstall that package from its official source. If not, treat it as suspicious and seek a professional review before deleting it.', 'secqrt' ),
			),
			'php_in_uploads'       => array(
				'category'    => 'location',
				'severity'    => 'high',
				'confidence'  => 'high',
				'title'       => __( 'PHP file inside the uploads folder', 'secqrt' ),
				'remediation' => __( 'The uploads folder should only hold media. Check where the file came from. If you did not put it there, treat the site as possibly compromised and review it before removing it.', 'secqrt' ),
			),
			'baseline_changed'     => array(
				'category'    => 'baseline',
				'severity'    => 'low',
				'confidence'  => 'low',
				'title'       => __( 'File differs from its first recorded version', 'secqrt' ),
				'remediation' => __( 'Updates change files, so this is often expected after an update. If you did not update or edit this file, review it.', 'secqrt' ),
			),
			'recently_modified'    => array(
				'category'    => 'recent_change',
				'severity'    => 'low',
				'confidence'  => 'low',
				'title'       => __( 'PHP file in uploads was modified recently', 'secqrt' ),
				'remediation' => __( 'Uploads rarely change code. Confirm that you or a trusted plugin made this change.', 'secqrt' ),
			),
		);
		// phpcs:enable Generic.Files.LineLength
	}
}
