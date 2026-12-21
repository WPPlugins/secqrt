<?php
/**
 * Admin menu registration and the React shell mount point.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Admin;

defined( 'ABSPATH' ) || exit;

use SecQRT\Security\Capabilities;

/**
 * Adds the top-level SecQRT menu. Internal navigation is handled by the React app.
 */
final class AdminMenu {

	/**
	 * Admin page slug. The top-level hook suffix is derived from this value.
	 */
	public const PAGE_SLUG = 'secqrt';

	/**
	 * Registers the admin menu hook.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
	}

	/**
	 * Adds the menu page.
	 *
	 * @return void
	 */
	public function add_menu(): void {
		add_menu_page(
			__( 'SecQRT', 'secqrt' ),
			__( 'SecQRT', 'secqrt' ),
			Capabilities::VIEW_DASHBOARD,
			self::PAGE_SLUG,
			array( $this, 'render_page' ),
			'dashicons-shield',
			80
		);
	}

	/**
	 * Outputs the mount node for the React dashboard.
	 *
	 * @return void
	 */
	public function render_page(): void {
		if ( ! current_user_can( Capabilities::VIEW_DASHBOARD ) ) {
			wp_die( esc_html__( 'You do not have permission to access SecQRT.', 'secqrt' ), 403 );
		}

		echo '<div id="secqrt-root" class="secqrt-root">';

		if ( ! AdminAssets::assets_available() ) {
			echo '<div class="notice notice-error"><p>';
			echo esc_html__(
				'SecQRT interface files are missing. Reinstall the plugin from an official release package.',
				'secqrt'
			);
			echo '</p></div>';
		}

		echo '<noscript>';
		echo esc_html__( 'SecQRT requires JavaScript to display the dashboard.', 'secqrt' );
		echo '</noscript>';
		echo '</div>';
	}
}
