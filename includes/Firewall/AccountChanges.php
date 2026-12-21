<?php
/**
 * Detects changes to administrator accounts.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Firewall;

defined( 'ABSPATH' ) || exit;

/**
 * Pure classification of role changes, so the rule can be tested without WordPress.
 */
final class AccountChanges {

	/**
	 * Classifies a change in a user's roles.
	 *
	 * @param array<int, string> $old_roles Roles before the change.
	 * @param array<int, string> $new_roles Roles after the change.
	 * @return string|null admin_granted, admin_revoked, or null when administrator status did not change.
	 */
	public static function classify( array $old_roles, array $new_roles ): ?string {
		$was_admin = in_array( 'administrator', $old_roles, true );
		$is_admin  = in_array( 'administrator', $new_roles, true );

		if ( ! $was_admin && $is_admin ) {
			return 'admin_granted';
		}

		if ( $was_admin && ! $is_admin ) {
			return 'admin_revoked';
		}

		return null;
	}
}
