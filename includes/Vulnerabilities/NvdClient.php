<?php
/**
 * Sends one keyword search to the NVD CVE API and returns the decoded response.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Vulnerabilities;

defined( 'ABSPATH' ) || exit;

/**
 * The only outbound request for vulnerability checks. It sends a validated component slug and nothing else:
 * no site address, user data, versions or file content.
 */
final class NvdClient {

	public const ENDPOINT = 'https://services.nvd.nist.gov/rest/json/cves/2.0';

	/**
	 * Whether a value is a plausible WordPress slug. Anything else is never sent.
	 *
	 * @param string $slug Candidate slug.
	 * @return bool
	 */
	public static function is_slug( string $slug ): bool {
		return 1 === preg_match( '/^[a-z0-9][a-z0-9-]{0,190}$/', $slug );
	}

	/**
	 * Keyword search for one component. Returns null on any failure, so callers never see transport details.
	 *
	 * @param string $slug Component slug.
	 * @return array<string, mixed>|null Decoded response, or null.
	 */
	public function search( string $slug ): ?array {
		if ( ! self::is_slug( $slug ) ) {
			return null;
		}

		$url = add_query_arg(
			array(
				'keywordSearch'  => $slug,
				'resultsPerPage' => 50,
			),
			self::ENDPOINT
		);

		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => 15,
				'redirection' => 0,
				'headers'     => array( 'Accept' => 'application/json' ),
				'user-agent'  => 'SecQRT/' . SECQRT_VERSION,
			)
		);

		if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
			return null;
		}

		$decoded = json_decode( (string) wp_remote_retrieve_body( $response ), true );

		return is_array( $decoded ) ? $decoded : null;
	}
}
