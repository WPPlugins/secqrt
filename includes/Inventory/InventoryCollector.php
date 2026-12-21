<?php
/**
 * Reads installed components and their available updates from WordPress.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Inventory;

defined( 'ABSPATH' ) || exit;

use SecQRT\Vulnerabilities\VulnerabilityState;

/**
 * Update data comes from WordPress's cached update checks. SecQRT does not contact WordPress.org for it.
 * Vulnerability matches come from the NVD lookup (see Vulnerabilities), which is separate and off by default.
 */
final class InventoryCollector {

	/**
	 * Creates the collector.
	 *
	 * @param VulnerabilityState $state Whether the NVD lookup is on.
	 */
	public function __construct( private VulnerabilityState $state ) {}

	/**
	 * The full inventory.
	 *
	 * @return array<string, mixed>
	 */
	public function collect(): array {
		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		$plugins = $this->plugins();
		$themes  = $this->themes();

		return array(
			'wordpress'            => array(
				'version' => (string) get_bloginfo( 'version' ),
				'update'  => $this->core_update(),
			),
			'php'                  => PHP_VERSION,
			'plugins'              => $plugins,
			'themes'               => $themes,
			'summary'              => InventoryReport::summarise( $plugins, $themes ),
			'vulnerability_source' => $this->state->enabled() ? 'nvd' : 'not_configured',
		);
	}

	/**
	 * Installed plugins with their versions and available updates.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function plugins(): array {
		$updates = get_site_transient( 'update_plugins' );
		$offers  = is_object( $updates ) && isset( $updates->response ) && is_array( $updates->response )
			? $updates->response
			: array();
		$active  = (array) get_option( 'active_plugins', array() );
		$rows    = array();

		foreach ( get_plugins() as $file => $data ) {
			$offer = $offers[ $file ] ?? null;

			$rows[] = array(
				'slug'           => sanitize_title(
					dirname( $file ) === '.' ? basename( $file, '.php' ) : dirname( $file )
				),
				'name'           => (string) $data['Name'],
				'version'        => (string) $data['Version'],
				'active'         => in_array( $file, $active, true ),
				'update_version' => is_object( $offer ) && isset( $offer->new_version )
						? (string) $offer->new_version
						: null,
			);
		}

		return $rows;
	}

	/**
	 * Installed themes with their versions and available updates.
	 *
	 * @return list<array<string, mixed>>
	 */
	private function themes(): array {
		$updates = get_site_transient( 'update_themes' );
		$offers  = is_object( $updates ) && isset( $updates->response ) && is_array( $updates->response )
			? $updates->response
			: array();
		$active  = get_stylesheet();
		$rows    = array();

		foreach ( wp_get_themes() as $slug => $theme ) {
			$offer = $offers[ $slug ] ?? null;

			$rows[] = array(
				'slug'           => (string) $slug,
				'name'           => (string) $theme->get( 'Name' ),
				'version'        => (string) $theme->get( 'Version' ),
				'active'         => (string) $slug === $active,
				'update_version' => is_array( $offer ) && isset( $offer['new_version'] )
						? (string) $offer['new_version']
						: null,
			);
		}

		return $rows;
	}

	/**
	 * The newer WordPress core version offered, or null.
	 *
	 * @return string|null
	 */
	private function core_update(): ?string {
		$updates = get_site_transient( 'update_core' );

		if ( ! is_object( $updates ) || ! isset( $updates->updates ) || ! is_array( $updates->updates ) ) {
			return null;
		}

		foreach ( $updates->updates as $offer ) {
			if ( is_object( $offer ) && isset( $offer->response, $offer->version ) && 'upgrade' === $offer->response ) {
				return (string) $offer->version;
			}
		}

		return null;
	}
}
