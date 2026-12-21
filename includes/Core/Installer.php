<?php
/**
 * Installs and upgrades the SecQRT database schema and capabilities.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Core;

defined( 'ABSPATH' ) || exit;

use SecQRT\Database\Migrations\AddNotificationBody;
use SecQRT\Database\Migrations\AddVulnerabilityStatus;
use SecQRT\Database\Migrations\CreateCoreTables;
use SecQRT\Database\Migrator;
use SecQRT\Security\Capabilities;

/**
 * Coordinates schema migrations and default capability grants.
 *
 * Called on activation and on every request via maybe_upgrade(), so sites
 * that were not active during an update (or new multisite sub-sites) are
 * brought up to date the first time SecQRT loads.
 */
final class Installer {

	/**
	 * Option storing the applied schema version (integer).
	 */
	public const OPTION_DB_VERSION = 'secqrt_db_version';

	/**
	 * Migration runner.
	 *
	 * @var Migrator
	 */
	private Migrator $migrator;

	/**
	 * Creates an installer using the production migration list.
	 */
	public function __construct() {
		$this->migrator = new Migrator(
			array(
				new CreateCoreTables(),
				new AddNotificationBody(),
				new AddVulnerabilityStatus(),
			),
			self::OPTION_DB_VERSION
		);
	}

	/**
	 * Runs pending migrations and grants default capabilities.
	 *
	 * @return void
	 * @throws \RuntimeException When a migration fails or a table is missing afterwards.
	 */
	public function install(): void {
		$this->migrator->migrate();
		Capabilities::grant_defaults();
	}

	/**
	 * Runs install() only when the stored schema version is behind the code.
	 *
	 * @return void
	 */
	public function maybe_upgrade(): void {
		if ( $this->migrator->is_up_to_date() ) {
			return;
		}

		$this->install();
	}
}
