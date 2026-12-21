import { z } from 'zod';

/**
 * Response schemas for the SecQRT REST API. Every response is validated at the
 * boundary so the UI never renders an unexpected shape.
 */

export const SEVERITIES = ['critical', 'high', 'medium', 'low'] as const;
export type Severity = (typeof SEVERITIES)[number];

export const CHECK_STATUSES = ['ok', 'warning', 'info'] as const;
export type CheckStatus = (typeof CHECK_STATUSES)[number];

export const RecommendationSchema = z.object({
	id: z.string(),
	title: z.string(),
	outcome: z.literal('fail'),
	severity: z.enum(SEVERITIES),
	description: z.string(),
	why_it_matters: z.string(),
	solution: z.string(),
	remediation_steps: z.array(z.string()),
	verification: z.string(),
});

export type Recommendation = z.infer<typeof RecommendationSchema>;

export const ActivityItemSchema = z.object({
	id: z.number().int(),
	event_type: z.string(),
	severity: z.string(),
	message: z.string(),
	user_id: z.number().int().nonnegative(),
	created_at: z.string(),
});

export type ActivityItem = z.infer<typeof ActivityItemSchema>;

export const DashboardSchema = z.object({
	generated_at: z.string(),
	score: z.object({
		value: z.number().int().min(0).max(100).nullable(),
		status: z.enum(['calculated', 'not_calculated']),
		explanation: z.string(),
		evaluated: z.number().int().nonnegative(),
		passed: z.number().int().nonnegative(),
		failed: z.number().int().nonnegative(),
		unknown: z.number().int().nonnegative(),
	}),
	issues: z.object({
		critical: z.number().int().nonnegative(),
		high: z.number().int().nonnegative(),
		medium: z.number().int().nonnegative(),
		low: z.number().int().nonnegative(),
	}),
	recommendations: z.array(RecommendationSchema),
	recent_activity: z.array(ActivityItemSchema),
	last_scan: z
		.object({
			id: z.number().int(),
			status: z.string(),
			files_scanned: z.number().int().nonnegative(),
			findings_count: z.number().int().nonnegative(),
			finished_at: z.string().nullable(),
		})
		.nullable(),
	modules: z.array(
		z.object({
			key: z.string(),
			label: z.string(),
			status: z.enum(['planned', 'partial']),
			milestone: z.string(),
		})
	),
});

export type DashboardData = z.infer<typeof DashboardSchema>;

export const HealthSchema = z.object({
	generated_at: z.string(),
	plugin: z.object({ version: z.string() }),
	checks: z.array(
		z.object({
			id: z.string(),
			label: z.string(),
			status: z.enum(CHECK_STATUSES),
			value: z.string(),
			detail: z.string(),
		})
	),
});

export type HealthData = z.infer<typeof HealthSchema>;

export const ScanSchema = z.object({
	id: z.number().int(),
	status: z.enum(['queued', 'running', 'completed', 'failed', 'cancelled']),
	trigger_source: z.string(),
	files_scanned: z.number().int().nonnegative(),
	findings_count: z.number().int().nonnegative(),
	error_code: z.string().nullable(),
	created_at: z.string(),
	started_at: z.string().nullable(),
	finished_at: z.string().nullable(),
});

export type Scan = z.infer<typeof ScanSchema>;

export const ScanListSchema = z.object({
	items: z.array(ScanSchema),
	active: z.number().int().nullable(),
});

export const StartScanSchema = z.object({ scan: ScanSchema });

export const FINDING_CATEGORIES = [
	'core_integrity',
	'malware',
	'location',
	'baseline',
	'recent_change',
] as const;
export type FindingCategory = (typeof FINDING_CATEGORIES)[number];

export const FindingSchema = z.object({
	id: z.number().int(),
	scan_id: z.number().int().nullable(),
	rule_key: z.string(),
	category: z.enum(FINDING_CATEGORIES),
	severity: z.enum(SEVERITIES),
	confidence: z.enum(['confirmed', 'high', 'medium', 'low']),
	path: z.string(),
	title: z.string(),
	evidence: z.string(),
	remediation: z.string(),
	status: z.enum(['open', 'ignored', 'resolved']),
	created_at: z.string(),
	updated_at: z.string(),
	resolved_at: z.string().nullable(),
});

export type Finding = z.infer<typeof FindingSchema>;

export const FindingListSchema = z.object({
	items: z.array(FindingSchema),
	total: z.number().int().nonnegative(),
	page: z.number().int().positive(),
	per_page: z.number().int().positive(),
});

export const FindingActionSchema = z.object({ finding: FindingSchema });

export const SettingsSchema = z.object({
	settings: z.object({
		activity_retention_days: z.number().int(),
		activity_feed_limit: z.number().int(),
		scan_exclusions: z.array(z.string()),
	}),
});

export type SettingsData = z.infer<typeof SettingsSchema>['settings'];

export const FirewallSettingsSchema = z.object({
	settings: z.object({
		failure_threshold: z.number().int(),
		failure_window_minutes: z.number().int(),
		lockout_minutes: z.number().int(),
		xmlrpc_mode: z.enum(['allow', 'block']),
		suspicious_mode: z.enum(['off', 'monitor', 'block']),
		trusted_proxies: z.array(z.string()),
		allowlist: z.array(z.string()),
	}),
	status: z.object({
		emergency_disabled: z.boolean(),
		current_address: z.string().nullable(),
	}),
});

export type FirewallSettingsData = z.infer<typeof FirewallSettingsSchema>;

export const FirewallEventListSchema = z.object({
	items: z.array(ActivityItemSchema),
});

export const BlockListSchema = z.object({
	items: z.array(
		z.object({
			ip: z.string(),
			reason: z.string(),
			hits: z.number().int().nonnegative(),
			blocked_until: z.string().nullable(),
			created_at: z.string(),
		})
	),
});

export type Block = z.infer<typeof BlockListSchema>['items'][number];

export const LoginHistoryListSchema = z.object({
	items: z.array(
		z.object({
			ip: z.string(),
			username: z.string(),
			outcome: z.enum(['failed', 'success']),
			created_at: z.string(),
		})
	),
});

export type LoginAttempt = z.infer<
	typeof LoginHistoryListSchema
>['items'][number];

export const ActivityListSchema = z.object({
	items: z.array(ActivityItemSchema),
	total: z.number().int().nonnegative(),
	page: z.number().int().positive(),
	per_page: z.number().int().positive(),
	severities: z.array(z.string()),
});

export type ActivityList = z.infer<typeof ActivityListSchema>;

export const HardeningCheckSchema = z.object({
	id: z.string(),
	title: z.string(),
	outcome: z.enum(['pass', 'fail', 'unknown']),
	severity: z.string(),
	description: z.string(),
	why_it_matters: z.string(),
	solution: z.string(),
	remediation_steps: z.array(z.string()),
	verification: z.string(),
	weight: z.number().int().nonnegative(),
});

export type HardeningCheck = z.infer<typeof HardeningCheckSchema>;

export const HardeningSchema = z.object({
	score: z.object({
		value: z.number().int().min(0).max(100).nullable(),
		evaluated: z.number().int().nonnegative(),
		unknown: z.number().int().nonnegative(),
		method: z.string(),
	}),
	checks: z.array(HardeningCheckSchema),
});

export type HardeningData = z.infer<typeof HardeningSchema>;

const InventoryComponentSchema = z.object({
	slug: z.string(),
	name: z.string(),
	version: z.string(),
	active: z.boolean(),
	update_version: z.string().nullable(),
});

export type InventoryComponent = z.infer<typeof InventoryComponentSchema>;

export const InventorySchema = z.object({
	wordpress: z.object({
		version: z.string(),
		update: z.string().nullable(),
	}),
	php: z.string(),
	plugins: z.array(InventoryComponentSchema),
	themes: z.array(InventoryComponentSchema),
	summary: z.object({
		plugins: z.number().int().nonnegative(),
		plugins_active: z.number().int().nonnegative(),
		plugins_outdated: z.number().int().nonnegative(),
		themes: z.number().int().nonnegative(),
		themes_outdated: z.number().int().nonnegative(),
	}),
	vulnerability_source: z.string(),
});

export type InventoryData = z.infer<typeof InventorySchema>;

export const NotificationSettingsSchema = z.object({
	settings: z.object({
		recipient: z.string(),
		critical_alerts: z.boolean(),
		admin_alerts: z.boolean(),
		scan_alerts: z.boolean(),
		weekly_summary: z.boolean(),
	}),
});

export type NotificationSettingsData = z.infer<
	typeof NotificationSettingsSchema
>['settings'];

export const NotificationQueueSchema = z.object({
	items: z.array(
		z.object({
			id: z.number().int(),
			notification_type: z.string(),
			subject: z.string(),
			status: z.string(),
			attempts: z.number().int().nonnegative(),
			last_error_code: z.string().nullable(),
			created_at: z.string(),
			sent_at: z.string().nullable(),
		})
	),
});

export type NotificationQueueItem = z.infer<
	typeof NotificationQueueSchema
>['items'][number];

export const VULNERABILITY_STATUSES = ['affected', 'possible'] as const;
export type VulnerabilityStatus = (typeof VULNERABILITY_STATUSES)[number];

export const VulnerabilityMatchSchema = z.object({
	component_type: z.string(),
	component_slug: z.string(),
	installed_version: z.string().nullable(),
	cve_id: z.string(),
	title: z.string(),
	severity: z.string(),
	status: z.enum(VULNERABILITY_STATUSES),
	affected_versions: z.string().nullable(),
	fixed_in: z.string().nullable(),
	advisory_url: z.string(),
	published_at: z.string().nullable(),
	fetched_at: z.string(),
});

export type VulnerabilityMatch = z.infer<typeof VulnerabilityMatchSchema>;

export const VulnerabilitiesSchema = z.object({
	enabled: z.boolean(),
	source: z.string(),
	last_run: z.string().nullable(),
	last_error: z.string().nullable(),
	checked: z.number().int().nonnegative(),
	components: z.number().int().nonnegative(),
	items: z.array(VulnerabilityMatchSchema),
});

export type VulnerabilitiesData = z.infer<typeof VulnerabilitiesSchema>;

export const VulnerabilitySettingsSchema = z.object({
	settings: z.object({ enabled: z.boolean() }),
});
