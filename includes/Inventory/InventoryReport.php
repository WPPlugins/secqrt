<?php
/**
 * Counts for the vulnerability inventory.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Inventory;

defined( 'ABSPATH' ) || exit;

/**
 * An outdated component is a component with a newer release on WordPress.org. It is not a confirmed vulnerability.
 */
final class InventoryReport {

	/**
	 * Counts components and pending updates.
	 *
	 * @param list<array<string, mixed>> $plugins Plugin rows with an update_version key (or null).
	 * @param list<array<string, mixed>> $themes  Theme rows with an update_version key (or null).
	 * @return array{plugins: int, plugins_active: int, plugins_outdated: int, themes: int, themes_outdated: int}
	 */
	public static function summarise( array $plugins, array $themes ): array {
		return array(
			'plugins'          => count( $plugins ),
			'plugins_active'   => count(
				array_filter( $plugins, static fn ( array $p ): bool => (bool) $p['active'] )
			),
			'plugins_outdated' => count(
				array_filter( $plugins, static fn ( array $p ): bool => null !== $p['update_version'] )
			),
			'themes'           => count( $themes ),
			'themes_outdated'  => count(
				array_filter( $themes, static fn ( array $t ): bool => null !== $t['update_version'] )
			),
		);
	}
}
