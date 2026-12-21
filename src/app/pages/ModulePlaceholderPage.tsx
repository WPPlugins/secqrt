import { __, sprintf } from '@wordpress/i18n';
import { Hourglass } from 'lucide-react';
import { EmptyState } from '../components/EmptyState';

interface ModulePlaceholderPageProps {
	milestone: string;
}

/**
 * Shown for sections whose engines are not built yet. It states that the module is
 * planned and shows no figures, so nothing here can be mistaken for a real result.
 */
export function ModulePlaceholderPage({
	milestone,
}: ModulePlaceholderPageProps) {
	return (
		<section className="secqrt-card">
			<EmptyState
				icon={<Hourglass size={32} />}
				title={__('Not available in this release', 'secqrt')}
				description={sprintf(
					/* translators: %s: SecQRT release number in which the module ships, e.g. 0.3. */
					__(
						'This module is planned for SecQRT %s. It will show real results once it can run its checks.',
						'secqrt'
					),
					milestone
				)}
			/>
		</section>
	);
}
