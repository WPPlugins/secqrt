import { __, sprintf } from '@wordpress/i18n';
import { Lock } from 'lucide-react';
import { ErrorState } from '../components/ErrorState';
import { LoadingSkeleton } from '../components/LoadingSkeleton';
import { useHardeningQuery } from '../hooks/queries';
import type { HardeningCheck, HardeningData } from '../types/api';

const OUTCOME_LABELS: Record<HardeningCheck['outcome'], string> = {
	pass: __('Passed', 'secqrt'),
	fail: __('Needs attention', 'secqrt'),
	unknown: __('Not evaluated', 'secqrt'),
};

const SEVERITY_LABELS: Record<string, string> = {
	critical: __('Critical', 'secqrt'),
	high: __('High', 'secqrt'),
	medium: __('Medium', 'secqrt'),
	low: __('Low', 'secqrt'),
};

/**
 * Hardening checks: read-only configuration checks. Each result is measured from the site, and SecQRT never changes a setting.
 */
export function HardeningPage() {
	const query = useHardeningQuery();

	if (query.isPending) {
		return <LoadingSkeleton rows={4} />;
	}

	if (query.isError) {
		return (
			<ErrorState
				message={query.error.message}
				onRetry={() => void query.refetch()}
			/>
		);
	}

	return <HardeningContent data={query.data} />;
}

function HardeningContent({ data }: { data: HardeningData }) {
	const failing = data.checks.filter((check) => check.outcome === 'fail');

	return (
		<div className="secqrt-stack">
			<section
				className="secqrt-card"
				aria-labelledby="secqrt-hardening-score-title"
			>
				<h2
					id="secqrt-hardening-score-title"
					className="secqrt-card__title"
				>
					{__('Hardening score', 'secqrt')}
				</h2>
				<p>
					<strong>
						{data.score.value === null
							? __('Not calculated', 'secqrt')
							: sprintf(
									/* translators: %d: score from 0 to 100. */
									__('%d / 100', 'secqrt'),
									data.score.value
								)}
					</strong>
				</p>
				<p className="secqrt-muted">
					{sprintf(
						/* translators: 1: number of checks evaluated, 2: number of checks that could not be evaluated. */
						__(
							'%1$d checks evaluated, %2$d not evaluated and left out of the score.',
							'secqrt'
						),
						data.score.evaluated,
						data.score.unknown
					)}
				</p>
				<p className="secqrt-muted">{data.score.method}</p>
			</section>

			<section
				className="secqrt-card secqrt-card--flush"
				aria-labelledby="secqrt-hardening-checks-title"
			>
				<h2
					id="secqrt-hardening-checks-title"
					className="secqrt-card__title secqrt-card__title--padded"
				>
					{__('Checks', 'secqrt')}
				</h2>
				<div className="secqrt-table-wrap">
					<table className="secqrt-table">
						<thead>
							<tr>
								<th scope="col">{__('Check', 'secqrt')}</th>
								<th scope="col">{__('Result', 'secqrt')}</th>
								<th scope="col">{__('Severity', 'secqrt')}</th>
								<th scope="col">{__('Weight', 'secqrt')}</th>
							</tr>
						</thead>
						<tbody>
							{data.checks.map((check) => (
								<tr key={check.id}>
									<td>{check.title}</td>
									<td>{OUTCOME_LABELS[check.outcome]}</td>
									<td>
										{SEVERITY_LABELS[check.severity] ??
											check.severity}
									</td>
									<td>{check.weight}</td>
								</tr>
							))}
						</tbody>
					</table>
				</div>
			</section>

			{failing.length > 0 ? (
				<section
					className="secqrt-card"
					aria-labelledby="secqrt-hardening-steps-title"
				>
					<h2
						id="secqrt-hardening-steps-title"
						className="secqrt-card__title"
					>
						{__('How to fix each failing check', 'secqrt')}
					</h2>
					{failing.map((check) => (
						<details key={check.id} className="secqrt-details">
							<summary>{check.title}</summary>
							<p>{check.why_it_matters}</p>
							<p>{check.solution}</p>
							<ol>
								{check.remediation_steps.map((step) => (
									<li key={step}>{step}</li>
								))}
							</ol>
							<p className="secqrt-muted">{check.verification}</p>
						</details>
					))}
				</section>
			) : (
				<section className="secqrt-card">
					<p className="secqrt-muted">
						<Lock size={16} aria-hidden="true" />{' '}
						{__(
							'No check is failing. The checks cover only the settings SecQRT can read, so this does not mean the site is fully secure.',
							'secqrt'
						)}
					</p>
				</section>
			)}
		</div>
	);
}
