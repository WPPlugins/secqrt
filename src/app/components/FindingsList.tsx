import { __ } from '@wordpress/i18n';
import { SeverityBadge } from './SeverityBadge';
import type { Finding } from '../types/api';

interface FindingsListProps {
	items: Finding[];
	/** Called with the finding ID and the action. Omit to show findings read-only. */
	onAction?: (id: number, action: 'ignore' | 'resolve') => void;
	/** Disables the action buttons while a request is in flight. */
	busy?: boolean;
}

/**
 * Findings with their explanation and the two actions SecQRT allows: ignore or resolve.
 */
export function FindingsList({
	items,
	onAction,
	busy = false,
}: FindingsListProps) {
	if (items.length === 0) {
		return (
			<p className="secqrt-muted">
				{__('No findings match these filters.', 'secqrt')}
			</p>
		);
	}

	return (
		<ol className="secqrt-recommendations">
			{items.map((item) => (
				<li key={item.id} className="secqrt-recommendation">
					<details>
						<summary className="secqrt-recommendation__summary">
							<SeverityBadge severity={item.severity} />
							<span className="secqrt-recommendation__title">
								{item.title}
							</span>
							<code className="secqrt-path">{item.path}</code>
						</summary>
						<div className="secqrt-recommendation__body">
							<p>
								<strong>{__('Confidence', 'secqrt')}:</strong>{' '}
								{item.confidence} ·{' '}
								<strong>{__('Status', 'secqrt')}:</strong>{' '}
								{item.status}
							</p>
							<h3 className="secqrt-recommendation__heading">
								{__('What SecQRT found', 'secqrt')}
							</h3>
							<p>{item.evidence}</p>
							<h3 className="secqrt-recommendation__heading">
								{__('What to do', 'secqrt')}
							</h3>
							<p>{item.remediation}</p>
							{onAction && item.status === 'open' && (
								<div className="secqrt-actions">
									<button
										type="button"
										className="secqrt-button secqrt-button--secondary"
										disabled={busy}
										onClick={() =>
											onAction(item.id, 'ignore')
										}
									>
										{__('Ignore', 'secqrt')}
									</button>
									<button
										type="button"
										className="secqrt-button secqrt-button--secondary"
										disabled={busy}
										onClick={() =>
											onAction(item.id, 'resolve')
										}
									>
										{__('Mark resolved', 'secqrt')}
									</button>
								</div>
							)}
						</div>
					</details>
				</li>
			))}
		</ol>
	);
}
