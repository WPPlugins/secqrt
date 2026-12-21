import { __ } from '@wordpress/i18n';
import { History } from 'lucide-react';
import { EmptyState } from './EmptyState';
import type { ActivityItem } from '../types/api';

/**
 * Most recent SecQRT events, newest first. Timestamps are UTC, as stored.
 */
export function ActivityFeed({ items }: { items: ActivityItem[] }) {
	if (items.length === 0) {
		return (
			<EmptyState
				icon={<History size={32} />}
				title={__('No activity yet', 'secqrt')}
				description={__(
					'Events such as activation and settings changes appear here.',
					'secqrt'
				)}
			/>
		);
	}

	return (
		<ul className="secqrt-activity">
			{items.map((item) => (
				<li key={item.id} className="secqrt-activity__item">
					<time className="secqrt-muted" dateTime={item.created_at}>
						{item.created_at} UTC
					</time>
					<span>{item.message}</span>
				</li>
			))}
		</ul>
	);
}
