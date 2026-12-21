import { __, sprintf } from '@wordpress/i18n';
import { ErrorState } from '../components/ErrorState';
import { LoadingSkeleton } from '../components/LoadingSkeleton';
import { StatusBadge } from '../components/StatusBadge';
import { useHealthQuery } from '../hooks/queries';
import type { HealthData } from '../types/api';

/**
 * Live environment diagnostics. Every value here is measured on the current site.
 */
export function SystemStatusPage() {
	const query = useHealthQuery();

	if (query.isPending) {
		return <LoadingSkeleton rows={6} />;
	}

	if (query.isError) {
		return (
			<ErrorState
				message={query.error.message}
				onRetry={() => void query.refetch()}
			/>
		);
	}

	return <HealthContent data={query.data} />;
}

function HealthContent({ data }: { data: HealthData }) {
	const attention = data.checks.filter(
		(check) => 'warning' === check.status
	).length;

	return (
		<div className="secqrt-stack">
			<section
				className="secqrt-card"
				aria-labelledby="secqrt-health-summary"
			>
				<h2 id="secqrt-health-summary" className="secqrt-card__title">
					{__('Summary', 'secqrt')}
				</h2>
				<p>
					{0 === attention
						? __('No issues need attention.', 'secqrt')
						: sprintf(
								/* translators: %d: number of diagnostic items that need attention. */
								__('%d item(s) need attention.', 'secqrt'),
								attention
							)}
				</p>
				<p className="secqrt-muted">
					{__('SecQRT', 'secqrt')} {data.plugin.version} ·{' '}
					{__('Measured at', 'secqrt')}{' '}
					<time dateTime={data.generated_at}>
						{data.generated_at}
					</time>
				</p>
			</section>

			<section
				className="secqrt-card secqrt-card--flush"
				aria-labelledby="secqrt-checks-title"
			>
				<h2 id="secqrt-checks-title" className="secqrt-visually-hidden">
					{__('Diagnostic checks', 'secqrt')}
				</h2>
				<div className="secqrt-table-wrap">
					<table className="secqrt-table">
						<thead>
							<tr>
								<th scope="col">{__('Check', 'secqrt')}</th>
								<th scope="col">{__('Value', 'secqrt')}</th>
								<th scope="col">{__('Status', 'secqrt')}</th>
								<th scope="col">{__('Details', 'secqrt')}</th>
							</tr>
						</thead>
						<tbody>
							{data.checks.map((check) => (
								<tr key={check.id}>
									<th scope="row">{check.label}</th>
									<td>{check.value}</td>
									<td>
										<StatusBadge status={check.status} />
									</td>
									<td className="secqrt-muted">
										{check.detail}
									</td>
								</tr>
							))}
						</tbody>
					</table>
				</div>
			</section>
		</div>
	);
}
