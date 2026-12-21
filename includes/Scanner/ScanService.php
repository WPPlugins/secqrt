<?php
/**
 * Starts and cancels scans.
 *
 * @package SecQRT
 */

declare(strict_types=1);

namespace SecQRT\Scanner;

defined( 'ABSPATH' ) || exit;

use SecQRT\Audit\EventLogger;

/**
 * Enforces the one-active-scan rule. Work itself happens in ScanWorker, never in the request that starts it.
 */
final class ScanService {

	/**
	 * Creates the instance.
	 *
	 * @param ScanRepository $scans  Scan and job storage.
	 * @param EventLogger    $logger Activity log.
	 */
	public function __construct(
		private ScanRepository $scans,
		private EventLogger $logger
	) {}

	/**
	 * Queues a new scan.
	 *
	 * @param int $user_id User starting the scan.
	 * @return array<string, mixed> The queued scan.
	 * @throws ScanException When another scan is already queued or running.
	 */
	public function start( int $user_id ): array {
		$active = $this->scans->active();

		if ( null !== $active ) {
			throw new ScanException( 'conflict' );
		}

		$now     = gmdate( 'Y-m-d H:i:s' );
		$scan_id = $this->scans->create_scan( 'manual', $user_id, $now );
		$this->scans->create_job( $scan_id, $now, $now );

		$this->logger->record(
			'scan_started',
			'info',
			__( 'A malware and file integrity scan was started.', 'secqrt' ),
			array( 'scan_id' => $scan_id )
		);

		ScanScheduler::request_run();

		return (array) $this->scans->find( $scan_id );
	}

	/**
	 * Cancels a queued or running scan.
	 *
	 * @param int $scan_id Scan ID.
	 * @return array<string, mixed> The cancelled scan.
	 * @throws ScanException When the scan does not exist or is already finished.
	 */
	public function cancel( int $scan_id ): array {
		$scan = $this->scans->find( $scan_id );

		if ( null === $scan ) {
			throw new ScanException( 'not_found' );
		}

		if ( ! in_array( $scan['status'], array( 'queued', 'running' ), true ) ) {
			throw new ScanException( 'invalid_state' );
		}

		$now = gmdate( 'Y-m-d H:i:s' );

		$this->scans->update_scan(
			$scan_id,
			array(
				'status'      => 'cancelled',
				'finished_at' => $now,
			)
		);
		$this->scans->cancel_jobs( $scan_id, $now );

		$this->logger->record(
			'scan_cancelled',
			'info',
			__( 'A scan was cancelled.', 'secqrt' ),
			array( 'scan_id' => $scan_id )
		);

		return (array) $this->scans->find( $scan_id );
	}
}
