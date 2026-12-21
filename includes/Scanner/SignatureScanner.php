<?php
/**
 * Matches file content against confirmed web shell signatures.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Scanner;

defined( 'ABSPATH' ) || exit;

/**
 * Signatures are identifiers that only known web shells use. A match is reported as confirmed, but the file
 * is still reviewed by a person before anything is done to it.
 */
final class SignatureScanner {

	/**
	 * Signature name => pattern.
	 *
	 * @var array<string, string>
	 */
	private const SIGNATURES = array(
		'c99shell'  => '/\bc99shell\b/i',
		'r57shell'  => '/\br57shell\b/i',
		'b374k'     => '/\bb374k\b/i',
		'FilesMan'  => '/\bFilesMan\b/',
		'WSO shell' => '/\bWSO\s+\d+\.\d+\b/',
	);

	/**
	 * Names of every signature that matches the content.
	 *
	 * @param string $content File content.
	 * @return list<string>
	 */
	public static function matches( string $content ): array {
		$found = array();

		foreach ( self::SIGNATURES as $name => $pattern ) {
			if ( 1 === preg_match( $pattern, $content ) ) {
				$found[] = $name;
			}
		}

		return $found;
	}
}
