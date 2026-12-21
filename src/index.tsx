import { createRoot } from 'react-dom/client';
import { App } from './app/App';
import { __ } from '@wordpress/i18n';
import { EmptyState } from './app/components/EmptyState';
import './app/styles/tokens.css';
import './app/styles/index.css';

const container = document.getElementById('secqrt-root');

if (container) {
	const config = window.secqrtConfig;

	if (config) {
		createRoot(container).render(<App config={config} />);
	} else {
		createRoot(container).render(
			<EmptyState
				title={__('SecQRT could not start', 'secqrt')}
				description={__(
					'The dashboard configuration is missing. Reload the page or reinstall the plugin.',
					'secqrt'
				)}
			/>
		);
	}
}
