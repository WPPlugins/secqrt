import type { ReactNode } from 'react';
import type { Severity } from '../types/api';

interface StatCardProps {
	label: string;
	value: number | string;
	description?: string;
	/** Severity tone for the accent bar. Omit for neutral figures. */
	tone?: Severity;
	footer?: ReactNode;
}

/**
 * Summary figure with an optional severity accent.
 */
export function StatCard({
	label,
	value,
	description,
	tone,
	footer,
}: StatCardProps) {
	const className = [
		'secqrt-card',
		'secqrt-stat',
		tone ? `secqrt-stat--${tone}` : '',
	]
		.filter(Boolean)
		.join(' ');

	return (
		<article className={className}>
			<header className="secqrt-stat__header">
				<h3 className="secqrt-stat__label">{label}</h3>
			</header>
			<p className="secqrt-stat__value">{value}</p>
			{description && <p className="secqrt-muted">{description}</p>}
			{footer}
		</article>
	);
}
