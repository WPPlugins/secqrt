import { __ } from '@wordpress/i18n';
import { KeyRound } from 'lucide-react';
import { EmptyState } from '../components/EmptyState';
import { ErrorState } from '../components/ErrorState';
import { LoadingSkeleton } from '../components/LoadingSkeleton';
import { useLoginHistoryQuery } from '../hooks/queries';

/**
 * Recent sign-in attempts. Passwords are never received or stored, so they never appear here.
 */
export function LoginSecurityPage() {
	const history = useLoginHistoryQuery();

	return (
		<div className="secqrt-stack">
			<section className="secqrt-card">
				<p className="secqrt-muted">
					{__(
						'Failed and successful sign-ins, newest first. SecQRT records the address and username only. Passwords are never received or stored. Addresses that fail repeatedly are blocked on the Firewall screen.',
						'secqrt'
					)}
				</p>
			</section>

			<section
				className="secqrt-card secqrt-card--flush"
				aria-labelledby="secqrt-login-history-title"
			>
				<h2
					id="secqrt-login-history-title"
					className="secqrt-card__title secqrt-card__title--padded"
				>
					{__('Sign-in history', 'secqrt')}
				</h2>

				{history.isPending ? (
					<div className="secqrt-card__body">
						<LoadingSkeleton rows={3} />
					</div>
				) : null}
				{history.isError ? (
					<div className="secqrt-card__body">
						<ErrorState
							message={history.error.message}
							onRetry={() => void history.refetch()}
						/>
					</div>
				) : null}
				{history.data && history.data.items.length === 0 ? (
					<div className="secqrt-card__body">
						<EmptyState
							icon={<KeyRound size={32} />}
							title={__('No sign-in attempts yet', 'secqrt')}
							description={__(
								'Attempts appear here as people sign in to this site.',
								'secqrt'
							)}
						/>
					</div>
				) : null}
				{history.data && history.data.items.length > 0 ? (
					<div className="secqrt-table-wrap">
						<table className="secqrt-table">
							<thead>
								<tr>
									<th scope="col">
										{__('Time (UTC)', 'secqrt')}
									</th>
									<th scope="col">
										{__('Result', 'secqrt')}
									</th>
									<th scope="col">
										{__('Username', 'secqrt')}
									</th>
									<th scope="col">
										{__('Address', 'secqrt')}
									</th>
								</tr>
							</thead>
							<tbody>
								{history.data.items.map((attempt, index) => (
									<tr
										key={`${attempt.created_at}-${attempt.ip}-${index}`}
									>
										<td>{attempt.created_at}</td>
										<td>
											{attempt.outcome === 'success'
												? __('Signed in', 'secqrt')
												: __('Failed', 'secqrt')}
										</td>
										<td>{attempt.username}</td>
										<td>
											<code>{attempt.ip}</code>
										</td>
									</tr>
								))}
							</tbody>
						</table>
					</div>
				) : null}
			</section>
		</div>
	);
}
