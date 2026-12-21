import { useState } from 'react';
import { __, sprintf } from '@wordpress/i18n';
import { ErrorState } from '../components/ErrorState';
import { FindingsList } from '../components/FindingsList';
import { LoadingSkeleton } from '../components/LoadingSkeleton';
import { useFindingActionMutation, useFindingsQuery } from '../hooks/queries';
import type { FindingCategory } from '../types/api';

const INTEGRITY_CATEGORIES: FindingCategory[] = [
	'core_integrity',
	'baseline',
	'recent_change',
];

/**
 * Integrity findings only: core files that differ from the official release, unexpected or missing core files,
 * and changes since a file's first recorded version.
 */
export function FileIntegrityPage() {
	const [page, setPage] = useState(1);
	const findings = useFindingsQuery('open', INTEGRITY_CATEGORIES, page);
	const action = useFindingActionMutation();

	return (
		<div className="secqrt-stack">
			<section className="secqrt-card">
				<p className="secqrt-muted">
					{__(
						'These findings compare files with the official WordPress release and with their first recorded version. A changed file is not always a problem: updates change files, so review each one before acting.',
						'secqrt'
					)}
				</p>
			</section>

			<section
				className="secqrt-card"
				aria-labelledby="secqrt-integrity-title"
			>
				<h2 id="secqrt-integrity-title" className="secqrt-card__title">
					{__('Open integrity findings', 'secqrt')}
				</h2>

				{findings.isPending ? <LoadingSkeleton rows={2} /> : null}
				{findings.isError ? (
					<ErrorState
						message={findings.error.message}
						onRetry={() => void findings.refetch()}
					/>
				) : null}
				{findings.data ? (
					<>
						<FindingsList
							items={findings.data.items}
							busy={action.isPending}
							onAction={(id, next) =>
								action.mutate({ id, action: next })
							}
						/>
						{findings.data.total > findings.data.per_page ? (
							<nav
								className="secqrt-pager"
								aria-label={__('Findings pages', 'secqrt')}
							>
								<button
									type="button"
									className="secqrt-button secqrt-button--secondary"
									disabled={page <= 1}
									onClick={() => setPage(page - 1)}
								>
									{__('Previous', 'secqrt')}
								</button>
								<span className="secqrt-muted">
									{sprintf(
										/* translators: %d: current page number. */
										__('Page %d', 'secqrt'),
										page
									)}
								</span>
								<button
									type="button"
									className="secqrt-button secqrt-button--secondary"
									disabled={
										page * findings.data.per_page >=
										findings.data.total
									}
									onClick={() => setPage(page + 1)}
								>
									{__('Next', 'secqrt')}
								</button>
							</nav>
						) : null}
					</>
				) : null}
			</section>
		</div>
	);
}
