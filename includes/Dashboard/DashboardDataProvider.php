<?php
/**
 * Source of dashboard overview data.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Dashboard;

defined( 'ABSPATH' ) || exit;

/**
 * Abstraction over where dashboard figures come from.
 *
 * SecQRT\Dashboard\SecurityDashboardProvider is the production implementation. A new data source
 * can replace it without touching the REST layer or the frontend contract.
 */
interface DashboardDataProvider {

	/**
	 * Returns the overview payload. Keys are defined by DashboardController::schema().
	 *
	 * @return array<string, mixed>
	 */
	public function get_overview(): array;
}
