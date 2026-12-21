import { useState } from 'react';
import { __, sprintf } from '@wordpress/i18n';
import { ScanSearch } from 'lucide-react';
import { EmptyState } from '../components/EmptyState';
import { ErrorState } from '../components/ErrorState';
import { FindingsList } from '../components/FindingsList';
import { LoadingSkeleton } from '../components/LoadingSkeleton';
import { scanErrorMessage, scanStatusLabel } from '../config/scanMessages';
import {
	useCancelScanMutation,
	useFindingActionMutation,
	useFindingsQuery,
	useScansQuery,
	useStartScanMutation,
} from '../hooks/queries';
import { ApiError } from '../services/api';
import type { Scan } from '../types/api';

type StatusFilter = 'open' | 'ignored' | 'resolved' | 'all';

const PAGE_SIZE = 20;

/**
 * Starts and watches malware and file integrity scans, then triages what they find.
 */
export function ScannerPage() {
	const scans = useScansQuery();
	const start = useStartScanMutation();
	const cancel = useCancelScanMutation();
	const [status, setStatus] = useState<StatusFilter>('open');
	const [page, setPage] = useState(1);
	const findings = useFindingsQuery(status, [], page);
	const action = useFindingActionMutation();

	if (scans.isPending) {
		return <LoadingSkeleton rows={3} />;
	}

	if (scans.isError) {
		return (
			<ErrorState
				message={scans.error.message}
				onRetry={() => void scans.refetch()}
			/>
		);
	}

	const active =
		scans.data.items.find((scan) => scan.id === scans.data.active) ?? null;
	const startError =
		start.error instanceof ApiError ? start.error.message : null;

	return (
		<div className="secqrt-stack">
			<section className="secqrt-card" aria-labelledby="secqrt-run-title">
				<h2 id="secqrt-run-title" className="secqrt-card__title">
					{__('Run a scan', 'secqrt')}
				</h2>
				<p className="secqrt-muted">
					{__(
						'A scan reads WordPress core, plugins, themes and uploads, and checks them against known web shell signatures and suspicious code patterns. It never runs or changes your files. Large sites take several minutes.',
						'secqrt'
					)}
				</p>

				{active ? (
					<ActiveScan
						scan={active}
						onCancel={() => cancel.mutate(active.id)}
						busy={cancel.isPending}
					/>
				) : null}

				<div className="secqrt-actions">
					<button
						type="button"
						className="secqrt-button secqrt-button--primary"
						disabled={active !== null || start.isPending}
						onClick={() => start.mutate()}
					>
						{start.isPending
							? __('Starting…', 'secqrt')
							: __('Start scan', 'secqrt')}
					</button>
				</div>

				{startError ? (
					<p className="secqrt-field__error" role="alert">
						{startError}
					</p>
				) : null}
			</section>

			<section
				className="secqrt-card secqrt-card--flush"
				aria-labelledby="secqrt-history-title"
			>
				<h2
					id="secqrt-history-title"
					className="secqrt-card__title secqrt-card__title--padded"
				>
					{__('Scan history', 'secqrt')}
				</h2>
				<ScanHistory scans={scans.data.items} />
			</section>

			<section
				className="secqrt-card"
				aria-labelledby="secqrt-findings-title"
			>
				<div className="secqrt-card__header">
					<h2
						id="secqrt-findings-title"
						className="secqrt-card__title"
					>
						{__('Findings', 'secqrt')}
					</h2>
					<label
						className="secqrt-inline-field"
						htmlFor="secqrt-status-filter"
					>
						<span>{__('Show', 'secqrt')}</span>
						<select
							id="secqrt-status-filter"
							value={status}
							onChange={(event) => {
								setStatus(event.target.value as StatusFilter);
								setPage(1);
							}}
						>
							<option value="open">{__('Open', 'secqrt')}</option>
							<option value="ignored">
								{__('Ignored', 'secqrt')}
							</option>
							<option value="resolved">
								{__('Resolved', 'secqrt')}
							</option>
							<option value="all">{__('All', 'secqrt')}</option>
						</select>
					</label>
				</div>

				{findings.isPending ? <LoadingSkeleton rows={2} /> : null}
				{findings.isError ? (
					<ErrorState
						message={findings.error.message}
						onRetry={() => void findings.refetch()}
					/>
				) : null}
				{findings.data ? (
					<>
						{findings.data.total === 0 && status === 'open' ? (
							<EmptyState
								icon={<ScanSearch size={32} />}
								title={__('No open findings', 'secqrt')}
								description={__(
									'Run a scan to check your site. A clean scan means nothing matched the checks SecQRT runs, not that the site is free of all risk.',
									'secqrt'
								)}
							/>
						) : (
							<FindingsList
								items={findings.data.items}
								busy={action.isPending}
								onAction={(id, next) =>
									action.mutate({ id, action: next })
								}
							/>
						)}
						<Pager
							page={page}
							total={findings.data.total}
							onChange={setPage}
						/>
					</>
				) : null}
			</section>
		</div>
	);
}

function ActiveScan({
	scan,
	onCancel,
	busy,
}: {
	scan: Scan;
	onCancel: () => void;
	busy: boolean;
}) {
	const detail =
		'queued' === scan.status
			? __(
					'Queued. The worker starts on the next WordPress cron run, usually within a minute.',
					'secqrt'
				)
			: sprintf(
					/* translators: %d: number of files checked so far. */
					__('%d files checked so far.', 'secqrt'),
					scan.files_scanned
				);

	return (
		<div className="secqrt-banner" role="status">
			<p>
				<strong>{scanStatusLabel(scan.status)}.</strong> {detail}
			</p>
			<button
				type="button"
				className="secqrt-button secqrt-button--secondary"
				disabled={busy}
				onClick={onCancel}
			>
				{__('Cancel scan', 'secqrt')}
			</button>
		</div>
	);
}

function ScanHistory({ scans }: { scans: Scan[] }) {
	if (scans.length === 0) {
		return (
			<div className="secqrt-card__body">
				<EmptyState
					icon={<ScanSearch size={32} />}
					title={__('No scans yet', 'secqrt')}
					description={__(
						'Your scan history appears here after the first scan.',
						'secqrt'
					)}
				/>
			</div>
		);
	}

	return (
		<div className="secqrt-table-wrap">
			<table className="secqrt-table">
				<thead>
					<tr>
						<th scope="col">{__('Started', 'secqrt')}</th>
						<th scope="col">{__('Status', 'secqrt')}</th>
						<th scope="col">{__('Files checked', 'secqrt')}</th>
						<th scope="col">{__('Findings', 'secqrt')}</th>
						<th scope="col">{__('Note', 'secqrt')}</th>
					</tr>
				</thead>
				<tbody>
					{scans.map((scan) => (
						<tr key={scan.id}>
							<td>
								<time
									dateTime={
										scan.started_at ?? scan.created_at
									}
								>
									{scan.started_at ?? scan.created_at} UTC
								</time>
							</td>
							<td>{scanStatusLabel(scan.status)}</td>
							<td>{scan.files_scanned}</td>
							<td>{scan.findings_count}</td>
							<td className="secqrt-muted">
								{scanErrorMessage(scan.error_code) ?? ''}
							</td>
						</tr>
					))}
				</tbody>
			</table>
		</div>
	);
}

function Pager({
	page,
	total,
	onChange,
}: {
	page: number;
	total: number;
	onChange: (page: number) => void;
}) {
	const pages = Math.max(1, Math.ceil(total / PAGE_SIZE));

	if (pages <= 1) {
		return null;
	}

	return (
		<nav
			className="secqrt-pager"
			aria-label={__('Findings pages', 'secqrt')}
		>
			<button
				type="button"
				className="secqrt-button secqrt-button--secondary"
				disabled={page <= 1}
				onClick={() => onChange(page - 1)}
			>
				{__('Previous', 'secqrt')}
			</button>
			<span className="secqrt-muted">
				{sprintf(
					/* translators: 1: current page number, 2: total number of pages. */
					__('Page %1$d of %2$d', 'secqrt'),
					page,
					pages
				)}
			</span>
			<button
				type="button"
				className="secqrt-button secqrt-button--secondary"
				disabled={page >= pages}
				onClick={() => onChange(page + 1)}
			>
				{__('Next', 'secqrt')}
			</button>
		</nav>
	);
}
