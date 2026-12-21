<?php
/**
 * Registry of every security check SecQRT runs.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Hardening;

defined( 'ABSPATH' ) || exit;

use SecQRT\Hardening\Checks\CoreUpToDateCheck;
use SecQRT\Hardening\Checks\CustomTablePrefixCheck;
use SecQRT\Hardening\Checks\DebugModeCheck;
use SecQRT\Hardening\Checks\FileEditingCheck;
use SecQRT\Hardening\Checks\HttpsEnabledCheck;
use SecQRT\Hardening\Checks\NoDefaultAdminUsernameCheck;
use SecQRT\Hardening\Checks\PluginsUpToDateCheck;
use SecQRT\Hardening\Checks\SaltsConfiguredCheck;
use SecQRT\Hardening\Checks\XmlRpcDisabledCheck;
use SecQRT\Hardening\Checks\ApplicationPasswordsDisabledCheck;
use SecQRT\Hardening\Checks\InactivePluginsCheck;
use SecQRT\Hardening\Checks\InactiveThemesCheck;
use SecQRT\Hardening\Checks\RestUsersNotPublicCheck;
use SecQRT\Hardening\Checks\WpConfigPermissionsCheck;

/**
 * Single list of checks, so the score, the recommendations and the tests all see the same set.
 */
final class SecurityChecks {

	/**
	 * Every check, in display order.
	 *
	 * @return list<SecurityCheck>
	 */
	public static function all(): array {
		return array(
			new HttpsEnabledCheck(),
			new CoreUpToDateCheck(),
			new SaltsConfiguredCheck(),
			new NoDefaultAdminUsernameCheck(),
			new DebugModeCheck(),
			new FileEditingCheck(),
			new PluginsUpToDateCheck(),
			new XmlRpcDisabledCheck(),
			new CustomTablePrefixCheck(),
			new InactivePluginsCheck(),
			new InactiveThemesCheck(),
			new RestUsersNotPublicCheck(),
			new WpConfigPermissionsCheck(),
			new ApplicationPasswordsDisabledCheck(),
		);
	}
}
