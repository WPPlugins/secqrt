<?php
/**
 * Validates the filters for the activity log.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Audit;

defined( 'ABSPATH' ) || exit;

/**
 * Filters are allow-listed. Unknown severities are dropped, the search text is length-limited,
 * and paging is bounded.
 */
final class ActivityFilter {

	public const MAX_SEARCH = 100;

	/**
	 * Creates a filter from validated values.
	 *
	 * @param array<int, string> $severities Severities to include. Empty means all.
	 * @param string             $type       Exact event type, or empty for all.
	 * @param string             $search     Text to find in the message or event type.
	 * @param int                $page       Page number from 1.
	 * @param int                $per_page   Rows per page, 1 to 100.
	 */
	public function __construct(
		public readonly array $severities,
		public readonly string $type,
		public readonly string $search,
		public readonly int $page,
		public readonly int $per_page
	) {}

	/**
	 * Builds a filter from request parameters. Anything invalid is ignored rather than trusted.
	 *
	 * @param array<string, mixed> $params Request parameters.
	 * @return self
	 */
	public static function from_params( array $params ): self {
		$severities = array();

		if ( isset( $params['severity'] ) && is_string( $params['severity'] ) ) {
			foreach ( explode( ',', $params['severity'] ) as $candidate ) {
				$candidate = strtolower( trim( $candidate ) );

				if ( in_array( $candidate, EventLogger::SEVERITIES, true ) ) {
					$severities[] = $candidate;
				}
			}
		}

		$type = '';

		if (
			isset( $params['type'] ) &&
			is_string( $params['type'] ) &&
			1 === preg_match( '/^[a-z][a-z_]{0,63}$/', $params['type'] )
		) {
			$type = $params['type'];
		}

		$search = '';

		if ( isset( $params['q'] ) && is_string( $params['q'] ) ) {
			$search = mb_substr( trim( $params['q'] ), 0, self::MAX_SEARCH );
		}

		$page     = isset( $params['page'] ) ? max( 1, (int) $params['page'] ) : 1;
		$per_page = isset( $params['per_page'] ) ? max( 1, min( 100, (int) $params['per_page'] ) ) : 20;

		return new self( array_values( array_unique( $severities ) ), $type, $search, $page, $per_page );
	}
}
