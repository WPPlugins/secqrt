<?php
/**
 * Read-only checks against the live SecQRT schema.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Database;

defined( 'ABSPATH' ) || exit;

/**
 * Reports which SecQRT tables exist on the current site.
 *
 * Shared by the migration verifier and the System Status diagnostics so both
 * use the same definition of "table present".
 */
final class SchemaInspector {

	/**
	 * Returns the SecQRT tables from the expected list that are missing.
	 *
	 * @param \wpdb $wpdb Global database handle.
	 * @return list<string> Missing table names, fully prefixed. Empty when the schema is complete.
	 */
	public static function missing_tables( \wpdb $wpdb ): array {
		return array_values( array_diff( TableNames::all( $wpdb->prefix ), self::existing_tables( $wpdb ) ) );
	}

	/**
	 * Returns how many expected SecQRT tables exist, and how many are expected.
	 *
	 * @param \wpdb $wpdb Global database handle.
	 * @return array{found: int, expected: int}
	 */
	public static function table_counts( \wpdb $wpdb ): array {
		$expected = count( TableNames::all( $wpdb->prefix ) );
		$missing  = count( self::missing_tables( $wpdb ) );

		return array(
			'found'    => $expected - $missing,
			'expected' => $expected,
		);
	}

	/**
	 * Lists every table on the current site whose name starts with the SecQRT prefix.
	 *
	 * @param \wpdb $wpdb Global database handle.
	 * @return list<string>
	 */
	private static function existing_tables( \wpdb $wpdb ): array {
		$pattern = $wpdb->esc_like( $wpdb->prefix . 'secqrt_' ) . '%';
		// SHOW TABLES has no WordPress API equivalent, and it runs only on the System Status screen.
		// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$found = $wpdb->get_col( $wpdb->prepare( 'SHOW TABLES LIKE %s', $pattern ) );
		// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		return is_array( $found ) ? array_values( array_map( 'strval', $found ) ) : array();
	}
}
