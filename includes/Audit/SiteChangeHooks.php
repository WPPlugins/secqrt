<?php
/**
 * Records changes to plugins, themes and non-administrator roles.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Audit;

defined( 'ABSPATH' ) || exit;

use SecQRT\Firewall\AccountChanges;

/**
 * Names only: plugin and theme slugs. Nothing about file contents or credentials is recorded.
 */
final class SiteChangeHooks {

	/**
	 * Creates the hooks.
	 *
	 * @param EventLogger $logger Activity log.
	 */
	public function __construct( private EventLogger $logger ) {}

	/**
	 * Attaches the hooks.
	 *
	 * @return void
	 */
	public function register(): void {
		add_action( 'activated_plugin', array( $this, 'plugin_activated' ) );
		add_action( 'deactivated_plugin', array( $this, 'plugin_deactivated' ) );
		add_action( 'deleted_plugin', array( $this, 'plugin_deleted' ), 10, 2 );
		add_action( 'switch_theme', array( $this, 'theme_switched' ), 10, 2 );
		add_action( 'upgrader_process_complete', array( $this, 'upgrade_complete' ), 10, 2 );
		add_action( 'set_user_role', array( $this, 'role_changed' ), 10, 3 );
	}

	/**
	 * A plugin was activated.
	 *
	 * @param string $plugin Plugin file, such as akismet/akismet.php.
	 * @return void
	 */
	public function plugin_activated( string $plugin ): void {
		$this->logger->record(
			'plugin_enabled',
			'info',
			__( 'A plugin was activated.', 'secqrt' ),
			array( 'plugin' => self::slug( $plugin ) )
		);
	}

	/**
	 * A plugin was deactivated.
	 *
	 * @param string $plugin Plugin file.
	 * @return void
	 */
	public function plugin_deactivated( string $plugin ): void {
		$this->logger->record(
			'plugin_disabled',
			'info',
			__( 'A plugin was deactivated.', 'secqrt' ),
			array( 'plugin' => self::slug( $plugin ) )
		);
	}

	/**
	 * A plugin was deleted.
	 *
	 * @param string $plugin  Plugin file.
	 * @param bool   $deleted Whether the deletion succeeded.
	 * @return void
	 */
	public function plugin_deleted( string $plugin, bool $deleted ): void {
		if ( ! $deleted ) {
			return;
		}

		$this->logger->record(
			'plugin_deleted',
			'medium',
			__( 'A plugin was deleted.', 'secqrt' ),
			array( 'plugin' => self::slug( $plugin ) )
		);
	}

	/**
	 * The active theme changed.
	 *
	 * @param string $new_name  Name of the new theme.
	 * @param mixed  $new_theme Theme object (unused).
	 * @return void
	 */
	public function theme_switched( string $new_name, $new_theme ): void {
		unset( $new_theme );

		$this->logger->record(
			'theme_switched',
			'info',
			__( 'The active theme was changed.', 'secqrt' ),
			array( 'theme' => sanitize_title( $new_name ) )
		);
	}

	/**
	 * A plugin or theme was installed or updated.
	 *
	 * @param mixed                $upgrader Upgrader object (unused).
	 * @param array<string, mixed> $options  Upgrade details.
	 * @return void
	 */
	public function upgrade_complete( $upgrader, array $options ): void {
		unset( $upgrader );

		$type   = $options['type'] ?? '';
		$action = $options['action'] ?? '';

		if (
			! in_array( $action, array( 'install', 'update' ), true )
			|| ! in_array( $type, array( 'plugin', 'theme' ), true )
		) {
			return;
		}

		$items = 'plugin' === $type
			? (array) ( $options['plugins'] ?? array() )
			: (array) ( $options['themes'] ?? array() );

		foreach ( $items as $item ) {
			if ( ! is_string( $item ) ) {
				continue;
			}

			$slug    = 'plugin' === $type ? self::slug( $item ) : sanitize_title( $item );
			$event   = $type . '_' . ( 'install' === $action ? 'installed' : 'updated' );
			$message = 'plugin' === $type
				? ( 'install' === $action
					? __( 'A plugin was installed.', 'secqrt' )
					: __( 'A plugin was updated.', 'secqrt' ) )
				: ( 'install' === $action
					? __( 'A theme was installed.', 'secqrt' )
					: __( 'A theme was updated.', 'secqrt' ) );

			$this->logger->record( $event, 'info', $message, array( $type => $slug ) );
		}
	}

	/**
	 * A user's role changed. Administrator changes are logged by the firewall's account hooks instead.
	 *
	 * @param int                $user_id   User.
	 * @param string             $role      New role.
	 * @param array<int, string> $old_roles Roles before the change.
	 * @return void
	 */
	public function role_changed( int $user_id, string $role, array $old_roles ): void {
		$new_roles = '' === $role ? array() : array( $role );

		if ( null !== AccountChanges::classify( array_values( $old_roles ), $new_roles ) ) {
			return;
		}

		if ( in_array( 'administrator', $old_roles, true ) || 'administrator' === $role ) {
			return;
		}

		$this->logger->record(
			'user_role_changed',
			'info',
			__( 'A user role was changed.', 'secqrt' ),
			array( 'user_id' => $user_id )
		);
	}

	/**
	 * Plugin slug from a plugin file path.
	 *
	 * @param string $plugin Plugin file.
	 * @return string
	 */
	private static function slug( string $plugin ): string {
		return sanitize_title( dirname( $plugin ) === '.' ? basename( $plugin, '.php' ) : dirname( $plugin ) );
	}
}
