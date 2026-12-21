import type { ReactNode } from 'react';

interface EmptyStateProps {
	icon?: ReactNode;
	title: string;
	description: string;
}

/**
 * Placeholder for screens with no data yet. Never used to hide errors.
 */
export function EmptyState({ icon, title, description }: EmptyStateProps) {
	return (
		<div className="secqrt-empty">
			{icon && (
				<div className="secqrt-empty__icon" aria-hidden="true">
					{icon}
				</div>
			)}
			<h2 className="secqrt-empty__title">{title}</h2>
			<p className="secqrt-muted">{description}</p>
		</div>
	);
}
