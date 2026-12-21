<?php
/**
 * Pattern rules for suspicious requests in the URL.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Firewall;

defined( 'ABSPATH' ) || exit;

/**
 * These rules look only at the request target (path and query string), never at POST bodies, so editing
 * content in the admin is never affected. This is a narrow application-level check, not a web application firewall.
 */
final class RequestRules {

	/**
	 * Returns the ID of the first rule the request target matches, or null.
	 *
	 * @param string $request_target Raw request target, as sent by the client.
	 * @return string|null
	 */
	public static function match( string $request_target ): ?string {
		if ( str_contains( $request_target, "\0" ) ) {
			return 'null_byte';
		}

		$decoded = rawurldecode( $request_target );

		if ( str_contains( $decoded, "\0" ) ) {
			return 'null_byte';
		}

		if ( 1 === preg_match( '#(^|/)\.\.(/|\\\\|$)#', $decoded ) ) {
			return 'path_traversal';
		}

		if ( 1 === preg_match( '/union\s+(?:all\s+)?select/i', $decoded ) ) {
			return 'sql_injection';
		}

		return null;
	}

	/**
	 * Human-readable name of a rule, used in event messages.
	 *
	 * @param string $rule Rule ID.
	 * @return string
	 */
	public static function label( string $rule ): string {
		return match ( $rule ) {
			'null_byte'      => __( 'null byte in the URL', 'secqrt' ),
			'path_traversal' => __( 'directory traversal in the URL', 'secqrt' ),
			'sql_injection'  => __( 'SQL keyword pattern in the URL', 'secqrt' ),
			default          => __( 'suspicious URL pattern', 'secqrt' ),
		};
	}
}
