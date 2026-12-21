<?php
/**
 * Main plugin bootstrap and service wiring.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Core;

defined( 'ABSPATH' ) || exit;

use SecQRT\Admin\AdminAssets;
use SecQRT\Admin\AdminMenu;
use SecQRT\Audit\EventLogger;
use SecQRT\Audit\EventRepository;
use SecQRT\Audit\SiteChangeHooks;
use SecQRT\Firewall\AttemptRepository;
use SecQRT\Firewall\BlockRepository;
use SecQRT\Firewall\FirewallHooks;
use SecQRT\Firewall\FirewallService;
use SecQRT\Firewall\FirewallSettingsRepository;
use SecQRT\Scanner\BaselineRepository;
use SecQRT\Scanner\FindingRepository;
use SecQRT\Scanner\ScanPolicy;
use SecQRT\Scanner\ScanRepository;
use SecQRT\Scanner\ScanScheduler;
use SecQRT\Scanner\ScanService;
use SecQRT\Scanner\ScanWorker;
use SecQRT\Dashboard\SecurityDashboardProvider;
use SecQRT\Hardening\SecurityAssessment;
use SecQRT\Hardening\SiteStateCollector;
use SecQRT\REST\ActivityController;
use SecQRT\REST\DashboardController;
use SecQRT\REST\HardeningController;
use SecQRT\REST\InventoryController;
use SecQRT\REST\NotificationsController;
use SecQRT\REST\ReportsController;
use SecQRT\Inventory\InventoryCollector;
use SecQRT\Notifications\NotificationRepository;
use SecQRT\Notifications\NotificationScheduler;
use SecQRT\Notifications\NotificationService;
use SecQRT\Notifications\NotificationSettingsRepository;
use SecQRT\REST\FindingsController;
use SecQRT\REST\FirewallController;
use SecQRT\REST\ScansController;
use SecQRT\REST\HealthController;
use SecQRT\REST\RestRouter;
use SecQRT\REST\SettingsController;
use SecQRT\REST\VulnerabilitiesController;
use SecQRT\Vulnerabilities\NvdClient;
use SecQRT\Vulnerabilities\VulnerabilityRepository;
use SecQRT\Vulnerabilities\VulnerabilityScheduler;
use SecQRT\Vulnerabilities\VulnerabilityState;
use SecQRT\Vulnerabilities\VulnerabilitySync;
use SecQRT\Settings\SettingsRepository;
use SecQRT\Support\SystemDiagnostics;

/**
 * Wires SecQRT services into WordPress hooks.
 *
 * Services are only constructed on the requests that need them: admin-only
 * services are skipped on the front end, and REST controllers are registered
 * only inside rest_api_init.
 */
final class Plugin {

	/**
	 * Shared instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Whether boot() has already run for this request.
	 *
	 * @var bool
	 */
	private bool $booted = false;

	/**
	 * Returns the shared plugin instance.
	 *
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Prevents direct instantiation; use instance().
	 */
	private function __construct() {}

	/**
	 * Registers all runtime hooks. Safe to call more than once.
	 *
	 * @return void
	 */
	public function boot(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		( new Installer() )->maybe_upgrade();

		$events    = new EventRepository();
		$settings  = new SettingsRepository();
		$logger    = new EventLogger( $events );
		$scans     = new ScanRepository();
		$findings  = new FindingRepository();
		$baselines = new BaselineRepository();

		$blocks      = new BlockRepository();
		$attempts    = new AttemptRepository();
		$fw_settings = new FirewallSettingsRepository();
		$firewall    = new FirewallService( $blocks, $attempts, $logger, $fw_settings );

		( new Maintenance( $events, $settings, $blocks, $attempts ) )->register();
		Maintenance::schedule();

		$worker = new ScanWorker(
			$scans,
			$baselines,
			$findings,
			$settings,
			$logger,
			(float) apply_filters( 'secqrt_scan_time_budget', ScanPolicy::TIME_BUDGET_SECONDS )
		);
		( new ScanScheduler( $worker ) )->register();
		ScanScheduler::schedule();

		( new FirewallHooks( $firewall, $fw_settings, $logger ) )->register();
		( new SiteChangeHooks( $logger ) )->register();

		$queue           = new NotificationRepository();
		$notify_settings = new NotificationSettingsRepository();
		$notifications   = new NotificationService( $queue, $notify_settings, $events, $findings );
		( new NotificationScheduler( $notifications ) )->register();
		NotificationScheduler::schedule();

		$assessment = new SecurityAssessment();
		$collector  = new SiteStateCollector();
		$overview   = new SecurityDashboardProvider( $collector, $assessment, $events, $settings, $scans );

		$vuln_state = new VulnerabilityState();
		$vuln_rows  = new VulnerabilityRepository();
		$inventory  = new InventoryCollector( $vuln_state );
		$vuln_sync  = new VulnerabilitySync( new NvdClient(), $vuln_rows, $vuln_state, $inventory );
		( new VulnerabilityScheduler( $vuln_sync ) )->register();
		VulnerabilityScheduler::schedule();

		$router = new RestRouter(
			array(
				new DashboardController( $overview ),
				new HealthController( new SystemDiagnostics() ),
				new SettingsController( $settings, $logger ),
				new ScansController( new ScanService( $scans, $logger ), $scans ),
				new FindingsController( $findings, $logger ),
				new FirewallController( $firewall, $fw_settings, $blocks, $attempts, $events, $logger ),
				new ActivityController( $events ),
				new HardeningController( $collector, $assessment ),
				new InventoryController( $inventory ),
				new VulnerabilitiesController( $vuln_state, $vuln_rows, $inventory, $logger ),
				new NotificationsController( $notify_settings, $queue, $logger ),
				new ReportsController( $overview, $findings, $events ),
			)
		);
		$router->register();

		if ( is_admin() ) {
			( new AdminMenu() )->register();
			( new AdminAssets() )->register();
		}
	}
}
