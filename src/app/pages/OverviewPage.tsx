import { useState } from 'react';
import { __, sprintf } from '@wordpress/i18n';
import { ScanSearch } from 'lucide-react';
import { ActivityFeed } from '../components/ActivityFeed';
import { ChecksChart } from '../components/ChecksChart';
import { EmptyState } from '../components/EmptyState';
import { ErrorState } from '../components/ErrorState';
import { LoadingSkeleton } from '../components/LoadingSkeleton';
import { RecommendationList } from '../components/RecommendationList';
import { SecurityScoreCard } from '../components/SecurityScoreCard';
import { StatCard } from '../components/StatCard';
import { scanStatusLabel } from '../config/scanMessages';
import { useConfig } from '../context/ConfigContext';
import { useDashboardQuery } from '../hooks/queries';
import { downloadReport } from '../services/api';
import {
	SEVERITIES,
	type DashboardData,
	type Scan,
	type Severity,
} from '../types/api';

const ISSUE_LABELS: Record<Severity, string> = {
	critical: __('Critical issues', 'secqrt'),
	high: __('High-risk issues', 'secqrt'),
	medium: __('Medium-risk issues', 'secqrt'),
	low: __('Low-risk issues', 'secqrt'),
};

/**
 * Security overview. Every figure comes from a real check or from the activity log.
 */
export function OverviewPage() {
	const query = useDashboardQuery();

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

	return <OverviewContent data={query.data} />;
}

function OverviewContent({ data }: { data: DashboardData }) {
	return (
		<div className="secqrt-stack">
			<div className="secqrt-grid secqrt-grid--overview">
				<SecurityScoreCard score={data.score} />

				{SEVERITIES.map((severity) => (
					<StatCard
						key={severity}
						label={ISSUE_LABELS[severity]}
						value={data.issues[severity]}
						description={__('Failing checks', 'secqrt')}
						tone={severity}
					/>
				))}
			</div>

			<div className="secqrt-grid secqrt-grid--two">
				<section
					className="secqrt-card"
					aria-labelledby="secqrt-chart-title"
				>
					<ChecksChart score={data.score} />
				</section>

				<section
					className="secqrt-card"
					aria-labelledby="secqrt-activity-title"
				>
					<h2
						id="secqrt-activity-title"
						className="secqrt-card__title"
					>
						{__('Recent activity', 'secqrt')}
					</h2>
					<ActivityFeed items={data.recent_activity} />
				</section>
			</div>

			<section
				className="secqrt-card"
				aria-labelledby="secqrt-recommendations-title"
			>
				<h2
					id="secqrt-recommendations-title"
					className="secqrt-card__title"
				>
					{sprintf(
						/* translators: %d: number of recommendations. */
						__('Recommendations (%d)', 'secqrt'),
						data.recommendations.length
					)}
				</h2>
				<RecommendationList items={data.recommendations} />
			</section>

			<section
				className="secqrt-card"
				aria-labelledby="secqrt-last-scan-title"
			>
				<h2 id="secqrt-last-scan-title" className="secqrt-card__title">
					{__('Last scan', 'secqrt')}
				</h2>
				{data.last_scan ? (
					<p>
						{sprintf(
							/* translators: 1: scan status, 2: number of files checked, 3: number of findings. */
							__(
								'%1$s · %2$d files checked · %3$d findings',
								'secqrt'
							),
							scanStatusLabel(
								data.last_scan.status as Scan['status']
							),
							data.last_scan.files_scanned,
							data.last_scan.findings_count
						)}
					</p>
				) : (
					<EmptyState
						icon={<ScanSearch size={32} />}
						title={__('No scan has run yet', 'secqrt')}
						description={__(
							'Start a scan from the Scanner screen to check your files against WordPress.org checksums and known web shell patterns.',
							'secqrt'
						)}
					/>
				)}
			</section>

			{data.modules.length > 0 ? (
				<section
					className="secqrt-card"
					aria-labelledby="secqrt-modules-title"
				>
					<h2
						id="secqrt-modules-title"
						className="secqrt-card__title"
					>
						{__('Module readiness', 'secqrt')}
					</h2>
					<ul className="secqrt-module-list">
						{data.modules.map((module) => (
							<li
								key={module.key}
								className="secqrt-module-list__item"
							>
								<span>{module.label}</span>
								<span className="secqrt-muted">
									{'partial' === module.status
										? sprintf(
												/* translators: %s: SecQRT release number, e.g. 0.5. */
												__(
													'Core checks live. Full module planned for %s',
													'secqrt'
												),
												module.milestone
											)
										: sprintf(
												/* translators: %s: SecQRT release number, e.g. 0.3. */
												__('Planned for %s', 'secqrt'),
												module.milestone
											)}
								</span>
							</li>
						))}
					</ul>
				</section>
			) : null}

			<ReportActions />
		</div>
	);
}

interface ReportFile {
	path: string;
	fileName: string;
	label: string;
}

/**
 * Report downloads. Each file is built on the server from the same data as this screen.
 */
function ReportActions() {
	const config = useConfig();
	const [busyPath, setBusyPath] = useState<string | null>(null);
	const [error, setError] = useState<string | null>(null);

	const reports: ReportFile[] = [
		{
			path: 'reports/summary.html',
			fileName: 'secqrt-summary.html',
			label: __('Summary (HTML)', 'secqrt'),
		},
		{
			path: 'reports/findings.csv',
			fileName: 'secqrt-findings.csv',
			label: __('Findings (CSV)', 'secqrt'),
		},
		{
			path: 'reports/activity.csv',
			fileName: 'secqrt-activity.csv',
			label: __('Activity (CSV)', 'secqrt'),
		},
	];

	async function download(report: ReportFile) {
		setBusyPath(report.path);
		setError(null);

		try {
			await downloadReport(config, report.path, report.fileName);
		} catch (caught) {
			setError(
				caught instanceof Error
					? caught.message
					: __('The report could not be downloaded.', 'secqrt')
			);
		} finally {
			setBusyPath(null);
		}
	}

	return (
		<section className="secqrt-card" aria-labelledby="secqrt-reports-title">
			<h2 id="secqrt-reports-title" className="secqrt-card__title">
				{__('Reports', 'secqrt')}
			</h2>
			<p className="secqrt-muted">
				{__(
					'Reports are built from the same data as this screen. The summary is a snapshot at the time it is downloaded. It is not a full security audit.',
					'secqrt'
				)}
			</p>
			<div className="secqrt-form__actions">
				{reports.map((report) => (
					<button
						key={report.path}
						type="button"
						className="secqrt-button secqrt-button--secondary"
						disabled={busyPath !== null}
						onClick={() => void download(report)}
					>
						{report.label}
					</button>
				))}
			</div>
			{error ? (
				<p className="secqrt-field__error" role="alert">
					{error}
				</p>
			) : null}
		</section>
	);
}
