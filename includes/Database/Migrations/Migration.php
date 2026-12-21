<?php
/**
 * Contract for a versioned schema migration.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Database\Migrations;

defined( 'ABSPATH' ) || exit;

/**
 * A single, numbered schema change.
 *
 * Implementations must be idempotent: running up() against an already-migrated
 * schema must be harmless (dbDelta() provides this for table definitions).
 */
interface Migration {

	/**
	 * Monotonically increasing version. Never reuse or renumber a released version.
	 *
	 * @return int
	 */
	public function version(): int;

	/**
	 * Short human-readable summary, used in diagnostics and logs.
	 *
	 * @return string
	 */
	public function description(): string;

	/**
	 * Applies the change.
	 *
	 * @param \wpdb $wpdb Global database handle.
	 * @return void
	 * @throws \RuntimeException When the change cannot be verified as applied.
	 */
	public function up( \wpdb $wpdb ): void;
}
