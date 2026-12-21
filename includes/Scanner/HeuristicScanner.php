<?php
/**
 * Scores PHP content on indicators that malicious code tends to share.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Scanner;

defined( 'ABSPATH' ) || exit;

/**
 * No single indicator is enough to flag a file. Each indicator adds one point, and requests that drive code
 * execution, dynamic calls or file writes add a bonus of two, so a file is flagged only when several
 * indicators appear together.
 */
final class HeuristicScanner {

	/** Score at which a file is reported. */
	public const THRESHOLD = 3;

	/** Score at which the report's confidence rises from medium to high. */
	public const HIGH_CONFIDENCE_SCORE = 5;

	/**
	 * Indicators: id => [pattern, bonus].
	 *
	 * @var array<string, array{0: string, 1: bool}>
	 */
	// phpcs:disable Generic.Files.LineLength -- Each pattern is kept on one line so it can be reviewed whole.
	private const INDICATORS = array(
		'eval_call'            => array( '/\beval\s*\(/i', false ),
		'base64_decode'        => array( '/\bbase64_decode\s*\(/i', false ),
		'decode_chain'         => array( '/\b(?:gzinflate|gzuncompress|gzdecode|str_rot13)\s*\(/i', false ),
		'create_function'      => array( '/\bcreate_function\s*\(/i', false ),
		'encoded_blob'         => array( '/[A-Za-z0-9+\/]{300,}={0,2}/', false ),
		'hex_escapes'          => array( '/(?:\\\\x[0-9a-f]{2}){20,}/i', false ),
		'request_eval'         => array( '/\b(?:eval|assert)\s*\([^;]{0,120}\$_(?:POST|GET|REQUEST|COOKIE)\b/i', true ),
		'request_exec'         => array( '/\b(?:system|exec|passthru|shell_exec|proc_open|popen)\s*\([^;]{0,120}\$_(?:POST|GET|REQUEST|COOKIE)\b/i', true ),
		'request_dynamic_call' => array( '/\$_(?:POST|GET|REQUEST|COOKIE)\s*\[[^\]]{0,40}\]\s*\(/i', true ),
		'request_file_write'   => array( '/\b(?:file_put_contents|fwrite)\s*\([^;]{0,200}\$_(?:POST|GET|REQUEST|FILES)\b/i', true ),
	);
	// phpcs:enable Generic.Files.LineLength

	/**
	 * Scores a file's content.
	 *
	 * @param string $content File content.
	 * @return array{score: int, indicators: list<string>, first_line: int|null}
	 */
	public static function analyse( string $content ): array {
		$indicators = array();
		$score      = 0;
		$bonus      = false;
		$first_line = null;

		foreach ( self::INDICATORS as $id => [ $pattern, $is_bonus ] ) {
			if ( 1 !== preg_match( $pattern, $content, $match, PREG_OFFSET_CAPTURE ) ) {
				continue;
			}

			$indicators[] = $id;
			++$score;
			$bonus = $bonus || $is_bonus;

			$line = substr_count( $content, "\n", 0, $match[0][1] ) + 1;

			if ( null === $first_line || $line < $first_line ) {
				$first_line = $line;
			}
		}

		if ( $bonus ) {
			$score += 2;
		}

		return array(
			'score'      => $score,
			'indicators' => $indicators,
			'first_line' => $first_line,
		);
	}
}
