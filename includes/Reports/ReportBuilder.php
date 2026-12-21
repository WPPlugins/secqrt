<?php
/**
 * Builds CSV and HTML reports from already-filtered data.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Reports;

defined( 'ABSPATH' ) || exit;

/**
 * Pure: takes arrays and returns strings. No WordPress state is read, so the rules can be tested directly.
 */
final class ReportBuilder {

	/**
	 * Builds a CSV document.
	 *
	 * Every cell is quoted. A cell that starts with a formula character is prefixed with an apostrophe, so
	 * spreadsheet software cannot run it as a formula when the file is opened.
	 *
	 * @param array<int, string>            $headers Column headers.
	 * @param array<int, array<int, mixed>> $rows Rows, in header order.
	 * @return string
	 */
	public static function csv( array $headers, array $rows ): string {
		$lines = array( self::csv_line( $headers ) );

		foreach ( $rows as $row ) {
			$lines[] = self::csv_line( $row );
		}

		return implode( "\r\n", $lines ) . "\r\n";
	}

	/**
	 * Escapes one CSV line.
	 *
	 * @param array<int, mixed> $cells Cell values.
	 * @return string
	 */
	private static function csv_line( array $cells ): string {
		return implode(
			',',
			array_map(
				static function ( $cell ): string {
					$text = (string) $cell;

					if ( '' !== $text && in_array( $text[0], array( '=', '+', '-', '@', "\t", "\r" ), true ) ) {
						$text = "'" . $text;
					}

					return '"' . str_replace( '"', '""', $text ) . '"';
				},
				array_values( $cells )
			)
		);
	}

	/**
	 * Builds a standalone HTML summary. All values are escaped.
	 *
	 * @param array<string, mixed> $summary Summary: site, generated_at, score_value, open_findings,
	 *                                      recommendations, recent_activity.
	 * @return string
	 */
	public static function summary_html( array $summary ): string {
		$score = null === $summary['score_value']
			? esc_html__( 'Not calculated', 'secqrt' )
			: esc_html( (string) $summary['score_value'] ) . ' / 100';

		$recommendations = '';

		foreach ( (array) $summary['recommendations'] as $item ) {
			$recommendations .= sprintf(
				'<li><strong>%s</strong> <span class="sev">%s</span><br>%s</li>',
				esc_html( (string) $item['title'] ),
				esc_html( (string) $item['severity'] ),
				esc_html( (string) $item['solution'] )
			);
		}

		$activity = '';

		foreach ( (array) $summary['recent_activity'] as $event ) {
			$activity .= sprintf(
				'<li><time>%s UTC</time> %s</li>',
				esc_html( (string) $event['created_at'] ),
				esc_html( (string) $event['message'] )
			);
		}

		$style = 'body{font-family:system-ui,sans-serif;color:#172033;max-width:760px;margin:32px auto;padding:0 16px}'
			. 'h1{font-size:22px}h2{font-size:16px;margin-top:28px}'
			. '.sev{color:#68758a;font-size:12px;text-transform:uppercase}'
			. 'li{margin-bottom:12px}time{color:#68758a;font-size:12px;margin-right:6px}';

		$no_recommendations = '<p>' . esc_html__( 'No failing checks.', 'secqrt' ) . '</p>';
		$no_activity        = '<p>' . esc_html__( 'No activity recorded.', 'secqrt' ) . '</p>';
		$disclaimer         = esc_html__(
			'This summary covers the checks SecQRT can run today. It is not a full security audit.',
			'secqrt'
		);

		return '<!doctype html><html lang="en"><head><meta charset="utf-8"><title>'
			. esc_html__( 'SecQRT security summary', 'secqrt' ) . '</title>'
			. '<style>' . $style . '</style></head><body>'
			. '<h1>' . esc_html__( 'SecQRT security summary', 'secqrt' ) . '</h1>'
			. '<p>' . esc_html( (string) $summary['site'] ) . ' · '
			. esc_html( (string) $summary['generated_at'] ) . '</p>'
			. '<p><strong>' . esc_html__( 'Health score', 'secqrt' ) . ':</strong> ' . $score . '</p>'
			. '<p><strong>' . esc_html__( 'Open scanner findings', 'secqrt' ) . ':</strong> '
			. esc_html( (string) $summary['open_findings'] ) . '</p>'
			. '<h2>' . esc_html__( 'Recommendations', 'secqrt' ) . '</h2>'
			. ( '' === $recommendations ? $no_recommendations : '<ol>' . $recommendations . '</ol>' )
			. '<h2>' . esc_html__( 'Recent activity', 'secqrt' ) . '</h2>'
			. ( '' === $activity ? $no_activity : '<ul>' . $activity . '</ul>' )
			. '<p>' . $disclaimer . '</p>'
			. '</body></html>';
	}
}
