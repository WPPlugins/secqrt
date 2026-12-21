import { __ } from '@wordpress/i18n';

/**
 * Placeholder blocks shown while data loads. Announced to assistive technology as a status.
 */
export function LoadingSkeleton({ rows = 3 }: { rows?: number }) {
	return (
		<div className="secqrt-skeleton" role="status" aria-busy="true">
			<span className="secqrt-visually-hidden">
				{__('Loading…', 'secqrt')}
			</span>
			{Array.from({ length: rows }, (_, index) => (
				<div
					key={index}
					className="secqrt-skeleton__row"
					aria-hidden="true"
				/>
			))}
		</div>
	);
}
