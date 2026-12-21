import type { CheckStatus } from '../types/api';

const LABELS: Record<CheckStatus, string> = {
	ok: 'OK',
	warning: 'Needs attention',
	info: 'Info',
};

/**
 * Status label for a diagnostic check.
 */
export function StatusBadge({ status }: { status: CheckStatus }) {
	return (
		<span className={`secqrt-badge secqrt-badge--check-${status}`}>
			{LABELS[status]}
		</span>
	);
}
