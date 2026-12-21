import { useState, type FormEvent } from 'react';
import { __, sprintf } from '@wordpress/i18n';
import { Activity } from 'lucide-react';
import { EmptyState } from '../components/EmptyState';
import { ErrorState } from '../components/ErrorState';
import { LoadingSkeleton } from '../components/LoadingSkeleton';
import { useConfig } from '../context/ConfigContext';
import {
	activityQuery,
	useActivityQuery,
	type ActivityFilters,
} from '../hooks/queries';
import { downloadReport } from '../services/api';

type DraftFilters = Omit<ActivityFilters, 'page'>;

const EMPTY_DRAFT: DraftFilters = { severity: '', type: '', search: '' };

const SEVERITY_LABELS: Record<string, string> = {
	'': __('All severities', 'secqrt'),
	critical: __('Critical', 'secqrt'),
	high: __('High', 'secqrt'),
	medium: __('Medium', 'secqrt'),
	low: __('Low', 'secqrt'),
	info: __('Info', 'secqrt'),
};

/**
 * Activity log: a timeline of recorded events with filters, search, paging and CSV export.
 * Filters are sent to the server, which validates them. Results are never filtered in the browser.
 */
export function ActivityPage() {
	const config = useConfig();
	const [draft, setDraft] = useState<DraftFilters>(EMPTY_DRAFT);
	const [filters, setFilters] = useState<ActivityFilters>({
		...EMPTY_DRAFT,
		page: 1,
	});
	const [exporting, setExporting] = useState(false);
	const [exportError, setExportError] = useState<string | null>(null);
	const query = useActivityQuery(filters);

	function applyFilters(event: FormEvent<HTMLFormElement>) {
		event.preventDefault();
		setFilters({ ...draft, page: 1 });
	}

	function clearFilters() {
		setDraft(EMPTY_DRAFT);
		setFilters({ ...EMPTY_DRAFT, page: 1 });
	}

	async function exportCsv() {
		setExporting(true);
		setExportError(null);

		const params = activityQuery(filters).toString();
		const path =
			params === ''
				? 'reports/activity.csv'
				: `reports/activity.csv?${params}`;

		try {
			await downloadReport(config, path, 'secqrt-activity.csv');
		} catch (error) {
			setExportError(
				error instanceof Error
					? error.message
					: __('The file could not be downloaded.', 'secqrt')
			);
		} finally {
			setExporting(false);
		}
	}

	const data = query.data;
	const pageCount = data
		? Math.max(1, Math.ceil(data.total / data.per_page))
		: 1;

	return (
		<div className="secqrt-stack">
			<section className="secqrt-card">
				<form
					className="secqrt-form"
					onSubmit={applyFilters}
					aria-label={__('Filter activity', 'secqrt')}
				>
					<div className="secqrt-grid secqrt-grid--filters">
						<div className="secqrt-field">
							<label htmlFor="secqrt-activity-severity">
								{__('Severity', 'secqrt')}
							</label>
							<select
								id="secqrt-activity-severity"
								value={draft.severity}
								onChange={(event) =>
									setDraft({
										...draft,
										severity: event.target.value,
									})
								}
							>
								{Object.entries(SEVERITY_LABELS).map(
									([value, label]) => (
										<option key={value} value={value}>
											{label}
										</option>
									)
								)}
							</select>
						</div>

						<div className="secqrt-field">
							<label htmlFor="secqrt-activity-type">
								{__('Event type', 'secqrt')}
							</label>
							<input
								id="secqrt-activity-type"
								type="text"
								spellCheck={false}
								placeholder="plugin_enabled"
								value={draft.type}
								onChange={(event) =>
									setDraft({
										...draft,
										type: event.target.value,
									})
								}
							/>
						</div>

						<div className="secqrt-field">
							<label htmlFor="secqrt-activity-search">
								{__('Search messages', 'secqrt')}
							</label>
							<input
								id="secqrt-activity-search"
								type="search"
								maxLength={100}
								value={draft.search}
								onChange={(event) =>
									setDraft({
										...draft,
										search: event.target.value,
									})
								}
							/>
						</div>
					</div>

					<div className="secqrt-form__actions">
						<button
							type="submit"
							className="secqrt-button secqrt-button--primary"
						>
							{__('Apply filters', 'secqrt')}
						</button>
						<button
							type="button"
							className="secqrt-button secqrt-button--secondary"
							onClick={clearFilters}
						>
							{__('Clear filters', 'secqrt')}
						</button>
						<button
							type="button"
							className="secqrt-button secqrt-button--secondary"
							onClick={() => void exportCsv()}
							disabled={exporting}
						>
							{exporting
								? __('Preparing file…', 'secqrt')
								: __('Download CSV', 'secqrt')}
						</button>
					</div>
					{exportError ? (
						<p className="secqrt-field__error" role="alert">
							{exportError}
						</p>
					) : null}
				</form>
			</section>

			<section
				className="secqrt-card secqrt-card--flush"
				aria-labelledby="secqrt-activity-title"
			>
				<h2
					id="secqrt-activity-title"
					className="secqrt-card__title secqrt-card__title--padded"
				>
					{__('Events', 'secqrt')}
				</h2>

				{query.isPending ? (
					<div className="secqrt-card__body">
						<LoadingSkeleton rows={5} />
					</div>
				) : null}

				{query.isError ? (
					<div className="secqrt-card__body">
						<ErrorState
							message={query.error.message}
							onRetry={() => void query.refetch()}
						/>
					</div>
				) : null}

				{data && data.total === 0 ? (
					<div className="secqrt-card__body">
						<EmptyState
							icon={<Activity size={32} />}
							title={__('No events match', 'secqrt')}
							description={__(
								'Change or clear the filters to see more events. Events are kept for the number of days set on the Settings screen.',
								'secqrt'
							)}
						/>
					</div>
				) : null}

				{data && data.total > 0 ? (
					<>
						<div className="secqrt-card__body">
							<p className="secqrt-muted" role="status">
								{sprintf(
									/* translators: 1: number of events shown on this page, 2: total number of matching events. */
									__(
										'Showing %1$d of %2$d events, newest first.',
										'secqrt'
									),
									data.items.length,
									data.total
								)}
							</p>
						</div>

						<div className="secqrt-table-wrap">
							<table className="secqrt-table">
								<thead>
									<tr>
										<th scope="col">
											{__('Time (UTC)', 'secqrt')}
										</th>
										<th scope="col">
											{__('Severity', 'secqrt')}
										</th>
										<th scope="col">
											{__('Event', 'secqrt')}
										</th>
										<th scope="col">
											{__('Message', 'secqrt')}
										</th>
									</tr>
								</thead>
								<tbody>
									{data.items.map((item) => (
										<tr key={item.id}>
											<td>{item.created_at}</td>
											<td>
												<span className="secqrt-tag">
													{SEVERITY_LABELS[
														item.severity
													] ?? item.severity}
												</span>
											</td>
											<td>
												<code>{item.event_type}</code>
											</td>
											<td>{item.message}</td>
										</tr>
									))}
								</tbody>
							</table>
						</div>

						<nav
							className="secqrt-pager"
							aria-label={__('Activity pages', 'secqrt')}
						>
							<button
								type="button"
								className="secqrt-button secqrt-button--secondary"
								disabled={filters.page <= 1 || query.isFetching}
								onClick={() =>
									setFilters({
										...filters,
										page: filters.page - 1,
									})
								}
							>
								{__('Previous', 'secqrt')}
							</button>
							<span className="secqrt-muted">
								{sprintf(
									/* translators: 1: current page number, 2: total number of pages. */
									__('Page %1$d of %2$d', 'secqrt'),
									filters.page,
									pageCount
								)}
							</span>
							<button
								type="button"
								className="secqrt-button secqrt-button--secondary"
								disabled={
									filters.page >= pageCount ||
									query.isFetching
								}
								onClick={() =>
									setFilters({
										...filters,
										page: filters.page + 1,
									})
								}
							>
								{__('Next', 'secqrt')}
							</button>
						</nav>
					</>
				) : null}
			</section>
		</div>
	);
}
