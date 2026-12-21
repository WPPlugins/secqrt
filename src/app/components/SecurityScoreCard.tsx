import { __, sprintf } from '@wordpress/i18n';
import type { DashboardData } from '../types/api';

type Score = DashboardData['score'];

/**
 * Health score card. Shows "Not calculated" rather than a number when no check could be evaluated,
 * and states how many checks the score is based on.
 */
export function SecurityScoreCard({ score }: { score: Score }) {
	const hasValue = null !== score.value;

	return (
		<section
			className="secqrt-card secqrt-score"
			aria-labelledby="secqrt-score-title"
		>
			<h2 id="secqrt-score-title" className="secqrt-card__title">
				{__('Security health score', 'secqrt')}
			</h2>

			{hasValue ? (
				<p className="secqrt-score__value">
					<span>{score.value}</span>
					<span className="secqrt-muted">/ 100</span>
				</p>
			) : (
				<p className="secqrt-score__value secqrt-score__value--empty">
					{__('Not calculated', 'secqrt')}
				</p>
			)}

			<p className="secqrt-muted">
				{sprintf(
					/* translators: 1: number of checks that passed, 2: number of checks evaluated. */
					__('%1$d of %2$d evaluated checks passed.', 'secqrt'),
					score.passed,
					score.evaluated
				)}{' '}
				{sprintf(
					/* translators: %d: number of checks excluded because their data is unavailable. */
					__('%d excluded (no data yet).', 'secqrt'),
					score.unknown
				)}
			</p>

			<details className="secqrt-details">
				<summary>
					{__('How this score is calculated', 'secqrt')}
				</summary>
				<p>{score.explanation}</p>
			</details>
		</section>
	);
}
