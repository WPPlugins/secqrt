<?php
/**
 * Builds the overview from real security checks and the activity log.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Dashboard;

defined( 'ABSPATH' ) || exit;

use SecQRT\Audit\EventRepository;
use SecQRT\Hardening\AssessmentResult;
use SecQRT\Hardening\HealthScore;
use SecQRT\Hardening\SecurityAssessment;
use SecQRT\Hardening\SiteStateCollector;
use SecQRT\Scanner\ScanRepository;
use SecQRT\Security\Capabilities;
use SecQRT\Settings\Settings;
use SecQRT\Settings\SettingsRepository;

/**
 * Every figure here is measured on the current site. last_scan is the most recent scan, or null when none has run.
 */
final class SecurityDashboardProvider implements DashboardDataProvider {

	/**
	 * Creates the provider.
	 *
	 * @param SiteStateCollector $collector  Reads the live site configuration.
	 * @param SecurityAssessment $assessment Runs the checks.
	 * @param EventRepository    $events     Activity log.
	 * @param SettingsRepository $settings   Stored settings (feed length).
	 * @param ScanRepository     $scans      Scan history.
	 */
	public function __construct(
		private SiteStateCollector $collector,
		private SecurityAssessment $assessment,
		private EventRepository $events,
		private SettingsRepository $settings,
		private ScanRepository $scans
	) {}

	/**
	 * {@inheritDoc}
	 */
	public function get_overview(): array {
		$result   = $this->assessment->run( $this->collector->collect() );
		$activity = current_user_can( Capabilities::VIEW_ACTIVITY )
			? $this->events->recent( $this->settings->int( Settings::FEED_LIMIT ) )
			: array();

		return self::compose( $result, $activity, self::module_readiness(), gmdate( 'c' ), $this->last_scan() );
	}

	/**
	 * Shapes assessment results into the REST payload.
	 *
	 * Pure, so the shape can be tested without WordPress.
	 *
	 * @param AssessmentResult                  $result       Assessment outcomes.
	 * @param array<int, array<string, mixed>>  $activity Recent events, newest first.
	 * @param array<int, array<string, string>> $modules  Module readiness.
	 * @param string                            $generated_at ISO 8601 timestamp.
	 * @param array<string, mixed>|null         $last_scan    Most recent scan, or null.
	 * @return array<string, mixed>
	 */
	public static function compose(
		AssessmentResult $result,
		array $activity,
		array $modules,
		string $generated_at,
		?array $last_scan
	): array {
		$score = $result->score();

		return array(
			'generated_at'    => $generated_at,
			'score'           => array(
				'value'       => $score->value,
				'status'      => null === $score->value ? 'not_calculated' : 'calculated',
				'explanation' => HealthScore::explanation(),
				'evaluated'   => $score->evaluated,
				'passed'      => $score->passed,
				'failed'      => $score->failed,
				'unknown'     => $score->unknown,
			),
			'issues'          => $result->issue_counts(),
			'recommendations' => array_map(
				static fn ( $failure ): array => $failure->to_array(),
				$result->failures()
			),
			'recent_activity' => array_map(
				static fn ( array $event ): array => array(
					'id'         => $event['id'],
					'event_type' => $event['event_type'],
					'severity'   => $event['severity'],
					'message'    => $event['message'],
					'user_id'    => $event['user_id'],
					'created_at' => $event['created_at'],
				),
				$activity
			),
			'last_scan'       => $last_scan,
			'modules'         => $modules,
		);
	}

	/**
	 * The most recent scan, with numeric fields typed for the REST schema.
	 *
	 * @return array<string, mixed>|null
	 */
	private function last_scan(): ?array {
		$scan = $this->scans->latest();

		if ( null === $scan ) {
			return null;
		}

		return array(
			'id'             => (int) $scan['id'],
			'status'         => (string) $scan['status'],
			'files_scanned'  => (int) $scan['files_scanned'],
			'findings_count' => (int) $scan['findings_count'],
			'finished_at'    => null === $scan['finished_at'] ? null : (string) $scan['finished_at'],
		);
	}

	/**
	 * Status of each planned module. Values are descriptive only: they never imply that a module runs.
	 *
	 * @return list<array{key: string, label: string, status: string, milestone: string}>
	 */
	private static function module_readiness(): array {
		return array();
	}
}
