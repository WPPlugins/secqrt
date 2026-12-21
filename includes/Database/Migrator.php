<?php
/**
 * Applies pending schema migrations in version order.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Database;

defined( 'ABSPATH' ) || exit;

use SecQRT\Database\Migrations\Migration;

/**
 * Tracks the applied schema version in an option and runs anything newer.
 */
final class Migrator {

	/**
	 * Migrations sorted by ascending version.
	 *
	 * @var list<Migration>
	 */
	private array $migrations;

	/**
	 * Creates a migrator.
	 *
	 * @param array<int, Migration> $migrations Migrations in any order; they are sorted here.
	 * @param string                $option     Option name that stores the applied version.
	 * @throws \InvalidArgumentException When two migrations share a version.
	 */
	public function __construct( array $migrations, private string $option ) {
		usort(
			$migrations,
			static fn ( Migration $a, Migration $b ): int => $a->version() <=> $b->version()
		);

		$versions = array_map(
			static fn ( Migration $migration ): int => $migration->version(),
			$migrations
		);

		if ( count( $versions ) !== count( array_unique( $versions ) ) ) {
			throw new \InvalidArgumentException( 'SecQRT migration versions must be unique.' );
		}

		$this->migrations = $migrations;
	}

	/**
	 * Highest version this code can install.
	 *
	 * @return int
	 */
	public function latest_version(): int {
		if ( array() === $this->migrations ) {
			return 0;
		}

		return $this->migrations[ array_key_last( $this->migrations ) ]->version();
	}

	/**
	 * Version currently recorded for this site.
	 *
	 * @return int
	 */
	public function installed_version(): int {
		return (int) get_option( $this->option, 0 );
	}

	/**
	 * Whether the stored schema version matches the code.
	 *
	 * @return bool
	 */
	public function is_up_to_date(): bool {
		return $this->installed_version() >= $this->latest_version();
	}

	/**
	 * Runs every migration newer than the installed version.
	 *
	 * The version option is updated after each successful step, so a failure
	 * part-way through resumes from the failed step on the next attempt. Exceptions
	 * from a migration propagate unchanged so the original cause is preserved.
	 *
	 * @return list<int> Versions applied during this call.
	 * @throws \RuntimeException When a migration fails.
	 */
	public function migrate(): array {
		global $wpdb;

		$applied   = array();
		$installed = $this->installed_version();

		foreach ( $this->migrations as $migration ) {
			if ( $migration->version() <= $installed ) {
				continue;
			}

			$migration->up( $wpdb );

			update_option( $this->option, $migration->version(), true );
			$applied[] = $migration->version();
		}

		return $applied;
	}
}
