import type { Severity } from '../types/api';

const LABELS: Record<Severity, string> = {
	critical: 'Critical',
	high: 'High',
	medium: 'Medium',
	low: 'Low',
};

/**
 * Colour-coded severity label. The text carries the meaning, so colour is never the only signal.
 */
export function SeverityBadge({ severity }: { severity: Severity }) {
	return (
		<span className={`secqrt-badge secqrt-badge--${severity}`}>
			{LABELS[severity]}
		</span>
	);
}
