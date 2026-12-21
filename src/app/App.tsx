import { useState } from 'react';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { AppShell } from './layouts/AppShell';
import { ConfigProvider } from './context/ConfigContext';
import { findNavigationItem, type RouteKey } from './config/navigation';
import { useRoute } from './hooks/useRoute';
import { OverviewPage } from './pages/OverviewPage';
import { FileIntegrityPage } from './pages/FileIntegrityPage';
import { FirewallPage } from './pages/FirewallPage';
import { LoginSecurityPage } from './pages/LoginSecurityPage';
import { ActivityPage } from './pages/ActivityPage';
import { HardeningPage } from './pages/HardeningPage';
import { NotificationsPage } from './pages/NotificationsPage';
import { ScannerPage } from './pages/ScannerPage';
import { VulnerabilitiesPage } from './pages/VulnerabilitiesPage';
import { SettingsPage } from './pages/SettingsPage';
import { SystemStatusPage } from './pages/SystemStatusPage';
import { ModulePlaceholderPage } from './pages/ModulePlaceholderPage';
import type { SecqrtConfig } from './types/config';

interface AppProps {
	config: SecqrtConfig;
}

/**
 * Root component: configuration, data cache, and routing.
 */
export function App({ config }: AppProps) {
	const [queryClient] = useState(
		() =>
			new QueryClient({
				defaultOptions: {
					queries: {
						retry: 1,
						refetchOnWindowFocus: false,
					},
				},
			})
	);

	return (
		<ConfigProvider value={config}>
			<QueryClientProvider client={queryClient}>
				<Shell />
			</QueryClientProvider>
		</ConfigProvider>
	);
}

function Shell() {
	const route = useRoute();

	return (
		<AppShell route={route}>
			<RouteView route={route} />
		</AppShell>
	);
}

function RouteView({ route }: { route: RouteKey }) {
	switch (route) {
		case 'overview':
			return <OverviewPage />;
		case 'system-status':
			return <SystemStatusPage />;
		case 'settings':
			return <SettingsPage />;
		case 'scanner':
			return <ScannerPage />;
		case 'file-integrity':
			return <FileIntegrityPage />;
		case 'firewall':
			return <FirewallPage />;
		case 'login':
			return <LoginSecurityPage />;
		case 'activity':
			return <ActivityPage />;
		case 'hardening':
			return <HardeningPage />;
		case 'vulnerabilities':
			return <VulnerabilitiesPage />;
		case 'notifications':
			return <NotificationsPage />;
		default:
			return (
				<ModulePlaceholderPage
					milestone={findNavigationItem(route).milestone ?? ''}
				/>
			);
	}
}
