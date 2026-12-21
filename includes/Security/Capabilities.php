<?php
/**
 * SecQRT capability registry.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Security;

defined( 'ABSPATH' ) || exit;

/**
 * Defines SecQRT's dedicated capabilities and grants them to administrators.
 *
 * Capabilities are checked with current_user_can() everywhere; they are never
 * inferred from nonces or from admin screen access.
 */
final class Capabilities {

	public const VIEW_DASHBOARD   = 'secqrt_view_dashboard';
	public const RUN_SCANS        = 'secqrt_run_scans';
	public const MANAGE_FIREWALL  = 'secqrt_manage_firewall';
	public const MANAGE_HARDENING = 'secqrt_manage_hardening';
	public const VIEW_ACTIVITY    = 'secqrt_view_activity';
	public const MANAGE_SETTINGS  = 'secqrt_manage_settings';
	public const MANAGE_FINDINGS  = 'secqrt_manage_findings';

	/**
	 * Every SecQRT capability.
	 *
	 * @return list<string>
	 */
	public static function all(): array {
		return array(
			self::VIEW_DASHBOARD,
			self::RUN_SCANS,
			self::MANAGE_FIREWALL,
			self::MANAGE_HARDENING,
			self::VIEW_ACTIVITY,
			self::MANAGE_SETTINGS,
			self::MANAGE_FINDINGS,
		);
	}

	/**
	 * Grants every SecQRT capability to the administrator role.
	 *
	 * Other roles receive nothing by default; site owners can grant specific
	 * capabilities to custom roles with a role-management plugin.
	 *
	 * @return void
	 */
	public static function grant_defaults(): void {
		$role = get_role( 'administrator' );

		if ( null === $role ) {
			return;
		}

		foreach ( self::all() as $capability ) {
			$role->add_cap( $capability );
		}
	}

	/**
	 * Removes every SecQRT capability from every role on the current site.
	 *
	 * @return void
	 */
	public static function revoke_all(): void {
		foreach ( array_keys( wp_roles()->roles ) as $role_name ) {
			$role = get_role( $role_name );

			if ( null === $role ) {
				continue;
			}

			foreach ( self::all() as $capability ) {
				$role->remove_cap( $capability );
			}
		}
	}

	/**
	 * Map of capability => whether the current user holds it.
	 *
	 * Used to gate UI elements. Server-side checks remain authoritative.
	 *
	 * @return array<string, bool>
	 */
	public static function for_current_user(): array {
		$map = array();

		foreach ( self::all() as $capability ) {
			$map[ $capability ] = current_user_can( $capability );
		}

		return $map;
	}
}
