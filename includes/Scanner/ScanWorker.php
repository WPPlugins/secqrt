<?php
/**
 * Runs scan batches from the job queue within a time budget.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Scanner;

defined( 'ABSPATH' ) || exit;

use SecQRT\Audit\EventLogger;
use SecQRT\Settings\SettingsRepository;
use Throwable;

/**
 * Each batch processes up to BATCH_SIZE files and stops early when the time budget runs out. Progress is saved
 * as a checkpoint (the last path processed), so the next batch resumes exactly where this one stopped.
 *
 * Errors store a short code only. Exception messages and file paths are never written to the job row or sent
 * to the browser.
 */
final class ScanWorker {

	private const CHECKPOINT_DEFAULTS = array(
		'root_index' => 0,
		'cursor'     => null,
		'scanned'    => 0,
		'skipped'    => 0,
		'findings'   => 0,
		'new'        => 0,
	);

	/**
	 * Creates the instance.
	 *
	 * @param ScanRepository     $scans      Scan and job storage.
	 * @param BaselineRepository $baselines  File baseline.
	 * @param FindingRepository  $findings   Findings storage.
	 * @param SettingsRepository $settings   Exclusion settings.
	 * @param EventLogger        $logger     Activity log.
	 * @param float              $budget     Seconds this run may spend.
	 */
	public function __construct(
		private ScanRepository $scans,
		private BaselineRepository $baselines,
		private FindingRepository $findings,
		private SettingsRepository $settings,
		private EventLogger $logger,
		private float $budget
	) {}

	/**
	 * Processes due jobs until the time budget is spent or nothing is runnable.
	 *
	 * @return bool True when runnable work remains, so the caller can ask for another run.
	 */
	public function run(): bool {
		$deadline = microtime( true ) + $this->budget;

		while ( microtime( true ) < $deadline ) {
			$now      = gmdate( 'Y-m-d H:i:s' );
			$lock_for = gmdate( 'Y-m-d H:i:s', time() + ScanPolicy::LOCK_SECONDS );
			$job      = $this->scans->claim_next( wp_generate_uuid4(), $now, $lock_for );

			if ( null === $job ) {
				return false;
			}

			$this->process( $job, $deadline );
		}

		return true;
	}

	/**
	 * Runs one batch for a claimed job.
	 *
	 * @param array<string, mixed> $job      Claimed job row.
	 * @param float                $deadline Microtime after which the batch must stop.
	 * @return void
	 */
	private function process( array $job, float $deadline ): void {
		$job_id  = (int) $job['id'];
		$scan_id = (int) $job['scan_id'];
		$scan    = $this->scans->find( $scan_id );
		$now     = gmdate( 'Y-m-d H:i:s' );

		if ( null === $scan || 'cancelled' === $scan['status'] ) {
			$this->scans->release_job( $job_id, array( 'status' => 'cancelled' ) );
			return;
		}

		if ( $this->scans->attempts( $job_id ) >= ScanPolicy::MAX_ATTEMPTS ) {
			$this->fail( $job_id, $scan_id, 'attempts_exhausted' );
			return;
		}

		if ( 'queued' === $scan['status'] ) {
			$this->scans->update_scan(
				$scan_id,
				array(
					'status'     => 'running',
					'started_at' => $now,
				)
			);
		}

		try {
			$this->run_batch( $job, $scan_id, $deadline );
		} catch ( Throwable $exception ) {
			unset( $exception );
			$this->retry_or_fail( $job_id, $scan_id );
		}
	}

	/**
	 * Analyses files from the checkpoint onwards, then either saves progress or finishes the scan.
	 *
	 * @param array<string, mixed> $job        Claimed job row.
	 * @param int                  $scan_id    Scan ID.
	 * @param float                $deadline   Microtime after which the batch must stop.
	 * @return void
	 */
	private function run_batch( array $job, int $scan_id, float $deadline ): void {
		$job_id         = (int) $job['id'];
		$checkpoint     = $this->checkpoint( (string) $job['checkpoint'] );
		$checksums      = CoreChecksums::for_current_version();
		$now            = gmdate( 'Y-m-d H:i:s' );
		$roots          = ScanPolicy::scan_roots();
		$exclusions     = $this->exclusions( $roots );
		$uploads_prefix = ScanPolicy::uploads_relative_path( $roots );
		$analyzer       = new FileAnalyzer( $checksums, time(), $uploads_prefix );
		$finished       = true;
		$processed      = 0;

		$start_root = max( 0, (int) $checkpoint['root_index'] );
		$root_count = count( $roots );

		for ( $root_index = $start_root; $root_index < $root_count; ++$root_index ) {
			$root   = $roots[ $root_index ];
			$prefix = $root['prefix'];
			$walker = new FileWalker( $root['path'], $exclusions, $prefix );
			$cursor = is_string( $checkpoint['cursor'] ) ? $checkpoint['cursor'] : null;

			foreach ( $walker->files_after( $cursor ) as $local_relative ) {
				$relative_path = '' === $prefix ? $local_relative : $prefix . '/' . $local_relative;
				$analysis      = $analyzer->analyse(
					$relative_path,
					$root['path'] . '/' . $local_relative,
					$this->baselines->sha256_for( $relative_path )
				);

				$checkpoint['root_index'] = $root_index;
				$checkpoint['cursor']     = $local_relative;
				++$processed;

				if ( null !== $analysis->skipped ) {
					++$checkpoint['skipped'];
				} else {
					++$checkpoint['scanned'];
					$this->store_detections( $analysis->detections, $scan_id, $now, $checkpoint );

					if ( $analysis->core_verified ) {
						$this->baselines->verify(
							$relative_path,
							$analysis->sha256,
							$analysis->size,
							$analysis->mtime,
							$now
						);
					} else {
						$this->baselines->record(
							$relative_path,
							$analysis->sha256,
							$analysis->size,
							$analysis->mtime,
							$now
						);
					}
				}

				if ( ScanPolicy::BATCH_SIZE <= $processed || microtime( true ) >= $deadline ) {
					$finished = false;
					break 2;
				}
			}

			$checkpoint['root_index'] = $root_index + 1;
			$checkpoint['cursor']     = null;
		}

		if ( ! $finished ) {
			$this->scans->update_scan(
				$scan_id,
				array(
					'files_scanned'  => $checkpoint['scanned'],
					'findings_count' => $checkpoint['findings'],
				)
			);
			$this->scans->release_job(
				$job_id,
				array(
					'status'     => 'queued',
					'checkpoint' => (string) wp_json_encode( $checkpoint ),
					'run_after'  => $now,
				)
			);
			return;
		}

		if ( null !== $checksums ) {
			$this->report_missing_core_files( $checksums, $scan_id, $now, $checkpoint );
		}

		$this->complete( $job_id, $scan_id, $checkpoint, null === $checksums ? 'core_checksums_unavailable' : null );
	}

	/**
	 * Stores each detection and counts the new ones.
	 *
	 * @param array<int, Detection> $detections Detections for one file.
	 * @param int                   $scan_id    Scan ID.
	 * @param string                $now        UTC timestamp.
	 * @param array<string, mixed>  $checkpoint Running totals, updated in place.
	 * @return void
	 */
	private function store_detections( array $detections, int $scan_id, string $now, array &$checkpoint ): void {
		foreach ( $detections as $detection ) {
			++$checkpoint['findings'];

			if ( $this->findings->save( $detection, $scan_id, $now ) ) {
				++$checkpoint['new'];
			}
		}
	}

	/**
	 * Reports official core files that are absent from the tree.
	 *
	 * @param array<string, string> $checksums  Official MD5 map.
	 * @param int                   $scan_id    Scan ID.
	 * @param string                $now        UTC timestamp.
	 * @param array<string, mixed>  $checkpoint Running totals, updated in place.
	 * @return void
	 */
	private function report_missing_core_files(
		array $checksums,
		int $scan_id,
		string $now,
		array &$checkpoint
	): void {
		$root       = ScanPolicy::normalize_path( ABSPATH );
		$exclusions = $this->exclusions();

		foreach ( array_keys( $checksums ) as $relative_path ) {
			$path = (string) $relative_path;

			$excluded = ! ScanPolicy::is_core_path( $path ) || $exclusions->excludes( $path );

			if ( $excluded || is_file( $root . '/' . $path ) ) {
				continue;
			}

			$detection = Detection::for_rule(
				'core_missing',
				(string) $relative_path,
				'Listed in the official release, not found on disk.'
			);
			++$checkpoint['findings'];

			if ( $this->findings->save( $detection, $scan_id, $now ) ) {
				++$checkpoint['new'];
			}
		}
	}

	/**
	 * Marks the scan and job as done and logs the outcome.
	 *
	 * @param int                  $job_id     Job ID.
	 * @param int                  $scan_id    Scan ID.
	 * @param array<string, mixed> $checkpoint Final totals.
	 * @param string|null          $warning    Non-fatal code, such as unavailable checksums.
	 * @return void
	 */
	private function complete( int $job_id, int $scan_id, array $checkpoint, ?string $warning ): void {
		$now = gmdate( 'Y-m-d H:i:s' );

		$this->scans->update_scan(
			$scan_id,
			array(
				'status'         => 'completed',
				'files_scanned'  => $checkpoint['scanned'],
				'findings_count' => $checkpoint['findings'],
				'error_code'     => $warning,
				'finished_at'    => $now,
			)
		);
		$this->scans->release_job( $job_id, array( 'status' => 'done' ) );

		$this->findings->resolve_not_seen_in( $scan_id, null === $warning, $now );

		$this->logger->record(
			'scan_completed',
			$checkpoint['new'] > 0 ? 'medium' : 'info',
			__( 'A scan finished.', 'secqrt' ),
			array(
				'scan_id'  => $scan_id,
				'scanned'  => $checkpoint['scanned'],
				'findings' => $checkpoint['findings'],
			)
		);
	}

	/**
	 * Schedules a retry, or fails the scan once the attempt limit is reached.
	 *
	 * @param int $job_id  Job ID.
	 * @param int $scan_id Scan ID.
	 * @return void
	 */
	private function retry_or_fail( int $job_id, int $scan_id ): void {
		$now = gmdate( 'Y-m-d H:i:s' );

		$this->scans->record_failed_attempt(
			$job_id,
			'batch_failed',
			gmdate( 'Y-m-d H:i:s', time() + ScanPolicy::RETRY_DELAY_SECONDS ),
			$now
		);

		if ( $this->scans->attempts( $job_id ) >= ScanPolicy::MAX_ATTEMPTS ) {
			$this->fail( $job_id, $scan_id, 'batch_failed' );
		}
	}

	/**
	 * Marks a scan as failed with a short, non-sensitive code.
	 *
	 * @param int    $job_id     Job ID.
	 * @param int    $scan_id    Scan ID.
	 * @param string $error_code Short code.
	 * @return void
	 */
	private function fail( int $job_id, int $scan_id, string $error_code ): void {
		$now = gmdate( 'Y-m-d H:i:s' );

		$this->scans->update_scan(
			$scan_id,
			array(
				'status'      => 'failed',
				'error_code'  => $error_code,
				'finished_at' => $now,
			)
		);
		$this->scans->release_job(
			$job_id,
			array(
				'status'          => 'failed',
				'last_error_code' => $error_code,
			)
		);

		$this->logger->record(
			'scan_failed',
			'high',
			__( 'A scan could not finish and was stopped.', 'secqrt' ),
			array(
				'scan_id' => $scan_id,
				'code'    => $error_code,
			)
		);
	}

	/**
	 * Exclusions for one run: the user's exclusions plus this plugin's own folder.
	 *
	 * @param list<array{prefix: string, path: string}>|null $roots Optional scan roots.
	 * @return ScanExclusions
	 */
	private function exclusions( ?array $roots = null ): ScanExclusions {
		$paths = array_merge( $this->settings->exclusions(), array( ScanPolicy::own_plugin_path( $roots ) ) );

		return new ScanExclusions( $paths );
	}

	/**
	 * Decodes a checkpoint, filling in defaults for missing keys.
	 *
	 * @param string $raw JSON from the job row.
	 * @return array<string, mixed>
	 */
	private function checkpoint( string $raw ): array {
		$decoded = json_decode( $raw, true );

		return array_merge( self::CHECKPOINT_DEFAULTS, is_array( $decoded ) ? $decoded : array() );
	}
}
