<?php
/**
 * Plain-text weekly summary.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Notifications;

defined( 'ABSPATH' ) || exit;

/**
 * Pure text composition, so the content can be tested without WordPress.
 */
final class WeeklySummary {

	/**
	 * Builds the summary body.
	 *
	 * @param array<string, int> $counts_by_severity Events in the last seven days, by severity.
	 * @param int                $open_findings      Open scanner findings.
	 * @param string             $date               Date the summary covers up to (Y-m-d).
	 * @return string
	 */
	public static function compose( array $counts_by_severity, int $open_findings, string $date ): string {
		$lines = array(
			sprintf(
				/* translators: %s: date (Y-m-d). */
				__( 'SecQRT weekly summary, up to %s.', 'secqrt' ),
				$date
			),
			'',
			__( 'Activity in the last seven days:', 'secqrt' ),
		);

		$total = array_sum( $counts_by_severity );

		if ( 0 === $total ) {
			$lines[] = __( '  No events were recorded.', 'secqrt' );
		}

		foreach ( array( 'critical', 'high', 'medium', 'low', 'info' ) as $severity ) {
			if ( isset( $counts_by_severity[ $severity ] ) && $counts_by_severity[ $severity ] > 0 ) {
				$lines[] = sprintf( '  %s: %d', ucfirst( $severity ), $counts_by_severity[ $severity ] );
			}
		}

		$lines[] = '';
		$lines[] = sprintf(
			/* translators: %d: number of open scanner findings. */
			__( 'Open scanner findings: %d', 'secqrt' ),
			$open_findings
		);
		$lines[] = '';
		$lines[] = __( 'Sign in to SecQRT to review the details.', 'secqrt' );

		return implode( "\n", $lines ) . "\n";
	}
}
