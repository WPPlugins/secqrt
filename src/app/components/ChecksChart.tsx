import { __ } from '@wordpress/i18n';
import {
	Bar,
	BarChart,
	CartesianGrid,
	ResponsiveContainer,
	Tooltip,
	XAxis,
	YAxis,
} from 'recharts';
import type { DashboardData } from '../types/api';

type Score = DashboardData['score'];

/**
 * Bar chart of check results. A text summary is rendered alongside for screen readers.
 */
export function ChecksChart({ score }: { score: Score }) {
	const data = [
		{
			name: __('Passed', 'secqrt'),
			count: score.passed,
			fill: 'var(--secqrt-success)',
		},
		{
			name: __('Failed', 'secqrt'),
			count: score.failed,
			fill: 'var(--secqrt-danger)',
		},
		{
			name: __('Excluded', 'secqrt'),
			count: score.unknown,
			fill: 'var(--secqrt-text-muted)',
		},
	];

	const summary = data
		.map((item) => `${item.name}: ${item.count}`)
		.join(', ');

	return (
		<figure className="secqrt-chart">
			<figcaption className="secqrt-card__title">
				{__('Check results', 'secqrt')}
			</figcaption>
			<p className="secqrt-visually-hidden">{summary}</p>
			<div className="secqrt-chart__canvas" aria-hidden="true">
				<ResponsiveContainer width="100%" height={180}>
					<BarChart
						accessibilityLayer={false}
						data={data}
						margin={{ top: 8, right: 8, bottom: 0, left: 0 }}
					>
						<CartesianGrid
							vertical={false}
							stroke="var(--secqrt-border)"
						/>
						<XAxis
							dataKey="name"
							tickLine={false}
							axisLine={false}
							stroke="var(--secqrt-text-muted)"
						/>
						<YAxis
							allowDecimals={false}
							tickLine={false}
							axisLine={false}
							stroke="var(--secqrt-text-muted)"
							width={28}
						/>
						<Tooltip
							cursor={{ fill: 'var(--secqrt-surface-muted)' }}
						/>
						<Bar
							dataKey="count"
							name={__('Checks', 'secqrt')}
							radius={[6, 6, 0, 0]}
						/>
					</BarChart>
				</ResponsiveContainer>
			</div>
		</figure>
	);
}
