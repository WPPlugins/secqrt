import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { getResource, request } from '../services/api';
import { useConfig } from '../context/ConfigContext';
import {
	BlockListSchema,
	FirewallEventListSchema,
	FirewallSettingsSchema,
	LoginHistoryListSchema,
	ActivityListSchema,
	HardeningSchema,
	InventorySchema,
	NotificationQueueSchema,
	NotificationSettingsSchema,
	type NotificationSettingsData,
	VulnerabilitiesSchema,
	VulnerabilitySettingsSchema,
	type FirewallSettingsData,
	DashboardSchema,
	FindingActionSchema,
	FindingListSchema,
	HealthSchema,
	ScanListSchema,
	SettingsSchema,
	StartScanSchema,
	type FindingCategory,
	type SettingsData,
} from '../types/api';

const ONE_MINUTE = 60_000;

/**
 * Loads the security dashboard: score, issues, recommendations and recent activity.
 */
export function useDashboardQuery() {
	const config = useConfig();

	return useQuery({
		queryKey: ['secqrt', 'dashboard'],
		queryFn: () => getResource(config, 'dashboard', DashboardSchema),
		staleTime: ONE_MINUTE,
	});
}

/**
 * Loads live system diagnostics for the System Status screen.
 */
export function useHealthQuery() {
	const config = useConfig();

	return useQuery({
		queryKey: ['secqrt', 'health'],
		queryFn: () => getResource(config, 'health', HealthSchema),
		staleTime: ONE_MINUTE,
	});
}

/**
 * Loads the stored SecQRT settings.
 */
export function useSettingsQuery() {
	const config = useConfig();

	return useQuery({
		queryKey: ['secqrt', 'settings'],
		queryFn: async () =>
			(await getResource(config, 'settings', SettingsSchema)).settings,
	});
}

/**
 * Saves a partial settings update. On success, the cached settings are replaced with the server's copy.
 */
export function useSaveSettingsMutation() {
	const config = useConfig();
	const client = useQueryClient();

	return useMutation({
		mutationFn: async (values: Partial<SettingsData>) =>
			(
				await request(config, 'settings', {
					method: 'POST',
					body: values,
					schema: SettingsSchema,
				})
			).settings,
		onSuccess: (settings) => {
			client.setQueryData(['secqrt', 'settings'], settings);
		},
	});
}

/**
 * Loads recent scans and the id of the scan currently running, if any. Refreshes every few seconds while a scan runs.
 */
export function useScansQuery() {
	const config = useConfig();

	return useQuery({
		queryKey: ['secqrt', 'scans'],
		queryFn: () => getResource(config, 'scans', ScanListSchema),
		refetchInterval: (query) => (query.state.data?.active ? 3000 : false),
	});
}

/**
 * Queues a scan. The worker runs it in the background.
 */
export function useStartScanMutation() {
	const config = useConfig();
	const client = useQueryClient();

	return useMutation({
		mutationFn: async () =>
			(
				await request(config, 'scans', {
					method: 'POST',
					schema: StartScanSchema,
				})
			).scan,
		onSuccess: () =>
			void client.invalidateQueries({ queryKey: ['secqrt', 'scans'] }),
	});
}

/**
 * Cancels a queued or running scan.
 */
export function useCancelScanMutation() {
	const config = useConfig();
	const client = useQueryClient();

	return useMutation({
		mutationFn: async (id: number) =>
			(
				await request(config, `scans/${id}/cancel`, {
					method: 'POST',
					schema: StartScanSchema,
				})
			).scan,
		onSuccess: () =>
			void client.invalidateQueries({ queryKey: ['secqrt', 'scans'] }),
	});
}

/**
 * One page of findings, filtered by status and category.
 *
 * @param status     Status filter, or 'all'.
 * @param categories Categories to include. Empty means all.
 * @param page       Page number, from 1.
 */
export function useFindingsQuery(
	status: 'open' | 'ignored' | 'resolved' | 'all',
	categories: FindingCategory[],
	page: number
) {
	const config = useConfig();
	const category = encodeURIComponent(categories.join(','));

	return useQuery({
		queryKey: ['secqrt', 'findings', status, categories.join(','), page],
		queryFn: () =>
			getResource(
				config,
				`findings?status=${status}&category=${category}&page=${page}&per_page=20`,
				FindingListSchema
			),
	});
}

/**
 * Ignores or resolves a finding. SecQRT never changes the file itself.
 */
export function useFindingActionMutation() {
	const config = useConfig();
	const client = useQueryClient();

	return useMutation({
		mutationFn: async ({
			id,
			action,
		}: {
			id: number;
			action: 'ignore' | 'resolve';
		}) =>
			(
				await request(config, `findings/${id}/${action}`, {
					method: 'POST',
					schema: FindingActionSchema,
				})
			).finding,
		onSuccess: () =>
			void client.invalidateQueries({ queryKey: ['secqrt', 'findings'] }),
	});
}

/**
 * Firewall settings, the emergency state, and the administrator's current address.
 */
export function useFirewallSettingsQuery() {
	const config = useConfig();

	return useQuery({
		queryKey: ['secqrt', 'firewall', 'settings'],
		queryFn: () =>
			getResource(config, 'firewall/settings', FirewallSettingsSchema),
	});
}

/**
 * Saves firewall settings. The cached settings are replaced with the server's copy.
 */
export function useSaveFirewallSettingsMutation() {
	const config = useConfig();
	const client = useQueryClient();

	return useMutation({
		mutationFn: async (values: Partial<FirewallSettingsData['settings']>) =>
			await request(config, 'firewall/settings', {
				method: 'POST',
				body: values,
				schema: FirewallSettingsSchema,
			}),
		onSuccess: (data) => {
			client.setQueryData(['secqrt', 'firewall', 'settings'], data);
		},
	});
}

/**
 * Recent firewall events.
 */
export function useFirewallEventsQuery() {
	const config = useConfig();

	return useQuery({
		queryKey: ['secqrt', 'firewall', 'events'],
		queryFn: () =>
			getResource(config, 'firewall/events', FirewallEventListSchema),
		refetchInterval: 30000,
	});
}

/**
 * Active IP blocks.
 */
export function useBlocksQuery() {
	const config = useConfig();

	return useQuery({
		queryKey: ['secqrt', 'firewall', 'blocks'],
		queryFn: () => getResource(config, 'firewall/blocks', BlockListSchema),
	});
}

/**
 * Blocks an address. Zero hours means permanent.
 */
export function useCreateBlockMutation() {
	const config = useConfig();
	const client = useQueryClient();

	return useMutation({
		mutationFn: async (values: { ip: string; hours: number }) =>
			request(config, 'firewall/blocks', {
				method: 'POST',
				body: values,
				schema: BlockListSchema,
			}),
		onSuccess: () =>
			void client.invalidateQueries({ queryKey: ['secqrt', 'firewall'] }),
	});
}

/**
 * Removes a block.
 */
export function useRemoveBlockMutation() {
	const config = useConfig();
	const client = useQueryClient();

	return useMutation({
		mutationFn: async (ip: string) =>
			request(config, 'firewall/blocks/remove', {
				method: 'POST',
				body: { ip },
				schema: BlockListSchema,
			}),
		onSuccess: () =>
			void client.invalidateQueries({ queryKey: ['secqrt', 'firewall'] }),
	});
}

/**
 * Recent sign-in attempts. Passwords are never recorded.
 */
export function useLoginHistoryQuery() {
	const config = useConfig();

	return useQuery({
		queryKey: ['secqrt', 'login', 'history'],
		queryFn: () =>
			getResource(config, 'login/history', LoginHistoryListSchema),
		refetchInterval: 30000,
	});
}

export interface ActivityFilters {
	severity: string;
	type: string;
	search: string;
	page: number;
}

/**
 * Query string for the activity list and its CSV export. The export ignores paging, so it is built without it.
 *
 * @param filters Filters from the form. Only non-empty values are sent.
 * @return Query string without a leading question mark.
 */
export function activityQuery(
	filters: Omit<ActivityFilters, 'page'>
): URLSearchParams {
	const params = new URLSearchParams();

	if (filters.severity !== '') {
		params.set('severity', filters.severity);
	}

	if (filters.type !== '') {
		params.set('type', filters.type);
	}

	if (filters.search !== '') {
		params.set('q', filters.search);
	}

	return params;
}

/**
 * One page of the activity log, filtered by severity, event type and text.
 *
 * @param filters Current filters and page number.
 */
export function useActivityQuery(filters: ActivityFilters) {
	const config = useConfig();
	const params = activityQuery(filters);

	params.set('page', String(filters.page));
	params.set('per_page', '20');

	return useQuery({
		queryKey: ['secqrt', 'activity', filters],
		queryFn: () =>
			getResource(
				config,
				`activity?${params.toString()}`,
				ActivityListSchema
			),
	});
}

/**
 * Scores and checks from the hardening assessment. Read-only: nothing is changed on the site.
 */
export function useHardeningQuery() {
	const config = useConfig();

	return useQuery({
		queryKey: ['secqrt', 'hardening'],
		queryFn: () => getResource(config, 'hardening', HardeningSchema),
		staleTime: ONE_MINUTE,
	});
}

/**
 * Installed components, their versions, and available updates.
 */
export function useInventoryQuery() {
	const config = useConfig();

	return useQuery({
		queryKey: ['secqrt', 'inventory'],
		queryFn: () => getResource(config, 'inventory', InventorySchema),
		staleTime: ONE_MINUTE,
	});
}

/**
 * Notification recipient and preferences.
 */
export function useNotificationSettingsQuery() {
	const config = useConfig();

	return useQuery({
		queryKey: ['secqrt', 'notifications', 'settings'],
		queryFn: async () =>
			(
				await getResource(
					config,
					'notifications/settings',
					NotificationSettingsSchema
				)
			).settings,
	});
}

/**
 * Saves notification preferences. The cached settings are replaced with the server's copy.
 */
export function useSaveNotificationSettingsMutation() {
	const config = useConfig();
	const client = useQueryClient();

	return useMutation({
		mutationFn: async (values: Partial<NotificationSettingsData>) =>
			(
				await request(config, 'notifications/settings', {
					method: 'POST',
					body: values,
					schema: NotificationSettingsSchema,
				})
			).settings,
		onSuccess: (settings) => {
			client.setQueryData(
				['secqrt', 'notifications', 'settings'],
				settings
			);
		},
	});
}

/**
 * Recent notifications and their delivery state. Refreshes while the page is open.
 */
export function useNotificationQueueQuery() {
	const config = useConfig();

	return useQuery({
		queryKey: ['secqrt', 'notifications', 'queue'],
		queryFn: async () =>
			(
				await getResource(
					config,
					'notifications/queue',
					NotificationQueueSchema
				)
			).items,
		refetchInterval: 60000,
	});
}

/**
 * Vulnerability matches for installed plugins and themes, and the state of the last NVD check.
 */
export function useVulnerabilitiesQuery() {
	const config = useConfig();

	return useQuery({
		queryKey: ['secqrt', 'vulnerabilities'],
		queryFn: () =>
			getResource(config, 'vulnerabilities', VulnerabilitiesSchema),
		staleTime: ONE_MINUTE,
	});
}

/**
 * Turns the NVD lookup on or off. The cached matches are refreshed afterwards.
 */
export function useSaveVulnerabilitySettingsMutation() {
	const config = useConfig();
	const client = useQueryClient();

	return useMutation({
		mutationFn: async (enabled: boolean) =>
			(
				await request(config, 'vulnerabilities/settings', {
					method: 'POST',
					body: { enabled },
					schema: VulnerabilitySettingsSchema,
				})
			).settings,
		onSuccess: () =>
			void client.invalidateQueries({
				queryKey: ['secqrt', 'vulnerabilities'],
			}),
	});
}
