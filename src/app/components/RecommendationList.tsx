import { __ } from '@wordpress/i18n';
import { CircleCheck } from 'lucide-react';
import { EmptyState } from './EmptyState';
import { SeverityBadge } from './SeverityBadge';
import type { Recommendation } from '../types/api';

/**
 * Failing checks with their explanation, steps and verification. SecQRT never applies these steps itself.
 */
export function RecommendationList({ items }: { items: Recommendation[] }) {
	if (items.length === 0) {
		return (
			<EmptyState
				icon={<CircleCheck size={32} />}
				title={__('No failing checks', 'secqrt')}
				description={__(
					'Every check SecQRT can run today passes. This is not a full security audit. Checks for scanning, firewall and login protection arrive in later releases.',
					'secqrt'
				)}
			/>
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
						</summary>
						<div className="secqrt-recommendation__body">
							<p>{item.description}</p>
							<h3 className="secqrt-recommendation__heading">
								{__('Why it matters', 'secqrt')}
							</h3>
							<p>{item.why_it_matters}</p>
							<h3 className="secqrt-recommendation__heading">
								{__('Recommended solution', 'secqrt')}
							</h3>
							<p>{item.solution}</p>
							<h3 className="secqrt-recommendation__heading">
								{__('Safe steps', 'secqrt')}
							</h3>
							<ol className="secqrt-recommendation__steps">
								{item.remediation_steps.map((step) => (
									<li key={step}>{step}</li>
								))}
							</ol>
							<h3 className="secqrt-recommendation__heading">
								{__('Verify', 'secqrt')}
							</h3>
							<p>{item.verification}</p>
						</div>
					</details>
				</li>
			))}
		</ol>
	);
}
