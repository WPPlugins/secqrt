<?php
/**
 * Turns NVD CVE API responses into vulnerability rows for one installed component.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Vulnerabilities;

defined( 'ABSPATH' ) || exit;

/**
 * Pure: arrays in, rows out. No network and no WordPress state, so the matching rules are tested directly.
 *
 * A CVE is reported in one of two ways:
 * - "affected": NVD lists a WordPress component with this slug, and the installed version falls in a listed range.
 * - "possible": the CVE text names the component, but NVD lists no version data. A person must check the advisory.
 * A CVE whose listed ranges all exclude the installed version is dropped.
 */
final class NvdParser {

	public const ADVISORY_BASE = 'https://nvd.nist.gov/vuln/detail/';

	/**
	 * Keys of the CPE match attributes that bound a version range, with their comparison operators.
	 */
	private const BOUNDS = array(
		'versionStartIncluding' => '>=',
		'versionStartExcluding' => '>',
		'versionEndIncluding'   => '<=',
		'versionEndExcluding'   => '<',
	);

	/**
	 * Rows for every CVE that affects, or may affect, the installed version of one component.
	 *
	 * @param array<string, mixed> $response  Decoded body of a CVE API 2.0 response.
	 * @param string               $slug      Component slug, lowercase.
	 * @param string               $installed Installed version.
	 * @return list<array<string, mixed>>
	 */
	public static function matches( array $response, string $slug, string $installed ): array {
		$rows = array();

		foreach ( self::items( $response ) as $cve ) {
			$id = self::string_at( $cve, 'id' );

			if ( 1 !== preg_match( '/^CVE-\d{4}-\d{4,}$/', $id ) ) {
				continue;
			}

			$description = self::english_description( $cve );

			if ( '' === $description ) {
				continue;
			}

			$entries = self::entries_for( $cve, $slug );
			$hits    = array();
			$status  = 'possible';

			if ( array() !== $entries ) {
				foreach ( $entries as $entry ) {
					$hit = self::evaluate( $installed, $entry );

					if ( null !== $hit ) {
						$hits[] = $hit;
					}
				}

				if ( array() === $hits ) {
					continue;
				}

				$status = 'affected';
			} elseif ( ! self::names_wordpress_component( $description, $slug ) ) {
				continue;
			}

			$rows[] = array(
				'cve_id'            => $id,
				'title'             => mb_substr( $description, 0, 255 ),
				'severity'          => self::severity( $cve ),
				'status'            => $status,
				'affected_versions' => 'affected' === $status ? self::ranges( $hits ) : null,
				'fixed_in'          => 'affected' === $status ? ( $hits[0]['fixed_in'] ?? null ) : null,
				'advisory_url'      => self::ADVISORY_BASE . $id,
				'published_at'      => self::published( $cve ),
			);
		}

		return $rows;
	}

	/**
	 * Whether the installed version falls inside one listed CPE entry.
	 *
	 * @param string               $installed Installed version.
	 * @param array<string, mixed> $entry     CPE match entry from the response.
	 * @return array{range: string, fixed_in: string|null}|null Null when the version is outside the entry.
	 */
	public static function evaluate( string $installed, array $entry ): ?array {
		$criteria = self::string_at( $entry, 'criteria' );
		$parts    = explode( ':', $criteria );
		$version  = $parts[5] ?? '*';
		$fixed_in = isset( $entry['versionEndExcluding'] ) && is_string( $entry['versionEndExcluding'] )
			? $entry['versionEndExcluding']
			: null;

		if ( ! in_array( $version, array( '*', '-', '' ), true ) ) {
			return version_compare( $installed, $version, '==' ) ? array(
				'range'    => $version,
				'fixed_in' => null,
			) : null;
		}

		$conditions = array();

		foreach ( self::BOUNDS as $key => $operator ) {
			if ( isset( $entry[ $key ] ) && is_string( $entry[ $key ] ) && '' !== $entry[ $key ] ) {
				$conditions[] = array( $operator, $entry[ $key ] );
			}
		}

		if ( array() === $conditions ) {
			// NVD marks every version of a product as vulnerable with "*" and no bounds.
			return array(
				'range'    => 'all versions',
				'fixed_in' => null,
			);
		}

		foreach ( $conditions as $condition ) {
			if ( ! version_compare( $installed, $condition[1], $condition[0] ) ) {
				return null;
			}
		}

		return array(
			'range'    => self::describe( $entry ),
			'fixed_in' => $fixed_in,
		);
	}

	/**
	 * CPE entries in a CVE that are marked vulnerable and name this component as the product.
	 *
	 * @param array<string, mixed> $cve  One CVE record.
	 * @param string               $slug Component slug.
	 * @return list<array<string, mixed>>
	 */
	private static function entries_for( array $cve, string $slug ): array {
		$entries = array();
		$nodes   = is_array( $cve['configurations'] ?? null ) ? $cve['configurations'] : array();

		foreach ( $nodes as $configuration ) {
			foreach ( self::list_at( is_array( $configuration ) ? $configuration : array(), 'nodes' ) as $node ) {
				foreach ( self::list_at( is_array( $node ) ? $node : array(), 'cpeMatch' ) as $entry ) {
					if ( ! is_array( $entry ) || true !== ( $entry['vulnerable'] ?? false ) ) {
						continue;
					}

					$parts = explode( ':', self::string_at( $entry, 'criteria' ) );

					if ( count( $parts ) >= 6 && strtolower( $parts[4] ) === $slug ) {
						$entries[] = $entry;
					}
				}
			}
		}

		return $entries;
	}

	/**
	 * Whether a description names the component as a WordPress plugin or theme. The name must be a whole word, the
	 * description must say WordPress, and the name must sit within a few words of "plugin" or "theme". This drops most
	 * CVEs about unrelated products that happen to share a name.
	 *
	 * @param string $description CVE description.
	 * @param string $slug        Component slug.
	 * @return bool
	 */
	private static function names_wordpress_component( string $description, string $slug ): bool {
		$names_slug = self::mentions( $description, $slug );
		$says_wp    = 1 === preg_match( '/(?<![a-z])WordPress(?![a-z])/i', $description );

		if ( ! $names_slug || ! $says_wp ) {
			return false;
		}

		$name    = preg_quote( $slug, '/' );
		$between = '(?:[^\s.,;]+[\s,-]+){0,3}';
		$kind    = '(?:plugin|theme)';

		// "<name> plugin", "<name> for WordPress plugin", and "plugin <name>" with up to three words between.
		$name_first = '/(?<![a-z0-9])' . $name . '(?![a-z0-9])[\s,-]+' . $between . $kind . '\b/i';
		$kind_first = '/\b' . $kind . '[\s,-]+' . $between . $name . '(?![a-z0-9])/i';

		return 1 === preg_match( $name_first, $description ) || 1 === preg_match( $kind_first, $description );
	}

	/**
	 * Whether a description names the component as a whole word.
	 *
	 * @param string $description CVE description.
	 * @param string $slug        Component slug.
	 * @return bool
	 */
	private static function mentions( string $description, string $slug ): bool {
		return 1 === preg_match( '/(?<![a-z0-9])' . preg_quote( $slug, '/' ) . '(?![a-z0-9])/i', $description );
	}

	/**
	 * Normalised severity from the newest CVSS score, or "unrated".
	 *
	 * @param array<string, mixed> $cve CVE record.
	 * @return string One of critical, high, medium, low, unrated.
	 */
	private static function severity( array $cve ): string {
		$metrics = is_array( $cve['metrics'] ?? null ) ? $cve['metrics'] : array();

		foreach ( array( 'cvssMetricV31', 'cvssMetricV30', 'cvssMetricV2' ) as $key ) {
			$first = self::list_at( $metrics, $key )[0] ?? null;

			if ( ! is_array( $first ) ) {
				continue;
			}

			$data  = is_array( $first['cvssData'] ?? null ) ? $first['cvssData'] : array();
			$label = strtolower( self::string_at( $data, 'baseSeverity', self::string_at( $first, 'baseSeverity' ) ) );

			if ( 'none' === $label ) {
				return 'low';
			}

			if ( in_array( $label, array( 'critical', 'high', 'medium', 'low' ), true ) ) {
				return $label;
			}
		}

		return 'unrated';
	}

	/**
	 * The English description, or an empty string.
	 *
	 * @param array<string, mixed> $cve CVE record.
	 * @return string
	 */
	private static function english_description( array $cve ): string {
		foreach ( self::list_at( $cve, 'descriptions' ) as $text ) {
			if ( is_array( $text ) && 'en' === ( $text['lang'] ?? '' ) && is_string( $text['value'] ?? null ) ) {
				return trim( $text['value'] );
			}
		}

		return '';
	}

	/**
	 * Publication time in UTC, or null when NVD did not send one.
	 *
	 * @param array<string, mixed> $cve CVE record.
	 * @return string|null
	 */
	private static function published( array $cve ): ?string {
		$value = self::string_at( $cve, 'published' );

		if ( 1 !== preg_match( '/^(\d{4}-\d{2}-\d{2})T(\d{2}:\d{2}:\d{2})/', $value, $matches ) ) {
			return null;
		}

		return $matches[1] . ' ' . $matches[2];
	}

	/**
	 * Readable range text for one entry, such as ">= 1.0, < 2.4".
	 *
	 * @param array<string, mixed> $entry CPE match entry.
	 * @return string
	 */
	private static function describe( array $entry ): string {
		$parts = array();

		foreach ( self::BOUNDS as $key => $operator ) {
			if ( isset( $entry[ $key ] ) && is_string( $entry[ $key ] ) && '' !== $entry[ $key ] ) {
				$parts[] = $operator . ' ' . $entry[ $key ];
			}
		}

		return implode( ', ', $parts );
	}

	/**
	 * Joined, unique range texts from the matching entries.
	 *
	 * @param list<array{range: string, fixed_in: string|null}> $hits Matching entries.
	 * @return string
	 */
	private static function ranges( array $hits ): string {
		return implode( '; ', array_values( array_unique( array_column( $hits, 'range' ) ) ) );
	}

	/**
	 * CVE records from the response.
	 *
	 * @param array<string, mixed> $response Decoded response.
	 * @return list<array<string, mixed>>
	 */
	private static function items( array $response ): array {
		$items = array();

		foreach ( self::list_at( $response, 'vulnerabilities' ) as $item ) {
			if ( is_array( $item ) && is_array( $item['cve'] ?? null ) ) {
				$items[] = $item['cve'];
			}
		}

		return $items;
	}

	/**
	 * A list value under a key, or an empty list.
	 *
	 * @param array<string, mixed> $data Source array.
	 * @param string               $key  Key to read.
	 * @return list<mixed>
	 */
	private static function list_at( array $data, string $key ): array {
		$value = $data[ $key ] ?? null;

		return is_array( $value ) ? array_values( $value ) : array();
	}

	/**
	 * A string value under a key, or a fallback.
	 *
	 * @param array<string, mixed> $data     Source array.
	 * @param string               $key      Key to read.
	 * @param string               $fallback Value when the key is missing or not a string.
	 * @return string
	 */
	private static function string_at( array $data, string $key, string $fallback = '' ): string {
		$value = $data[ $key ] ?? null;

		return is_string( $value ) ? $value : $fallback;
	}
}
