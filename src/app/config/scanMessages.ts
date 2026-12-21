import { __ } from '@wordpress/i18n';
import type { Scan } from '../types/api';

/**
 * Plain-language label for a scan status.
 *
 * @param status Status from the API.
 * @return Translated label.
 */
export function scanStatusLabel(status: Scan['status']): string {
	switch (status) {
		case 'queued':
			return __('Queued', 'secqrt');
		case 'running':
			return __('Running', 'secqrt');
		case 'completed':
			return __('Completed', 'secqrt');
		case 'failed':
			return __('Failed', 'secqrt');
		case 'cancelled':
			return __('Cancelled', 'secqrt');
	}
}

/**
 * Explains a non-fatal or fatal scan error code. Codes are short identifiers; the server never sends messages about internals.
 *
 * @param code Error code from the API, or null.
 * @return Translated explanation, or null when there is nothing to explain.
 */
export function scanErrorMessage(code: string | null): string | null {
	switch (code) {
		case null:
			return null;
		case 'core_checksums_unavailable':
			return __(
				'WordPress.org could not provide official checksums, so core file checks were skipped for this scan.',
				'secqrt'
			);
		case 'attempts_exhausted':
		case 'batch_failed':
			return __(
				'The scan stopped before it finished after repeated attempts.',
				'secqrt'
			);
		default:
			return __('The scan reported a problem.', 'secqrt');
	}
}
