import {
	Activity,
	Bell,
	Bug,
	FileCheck2,
	Flame,
	KeyRound,
	LayoutDashboard,
	Lock,
	ScanSearch,
	Server,
	Settings,
	type LucideIcon,
} from 'lucide-react';

export interface NavigationItem {
	key: string;
	label: string;
	icon: LucideIcon;
	/** Release in which the module ships. Null when the screen is built in this release. */
	milestone: string | null;
}

/**
 * Sidebar sections, in the order defined by the product specification.
 * Sections without a milestone are implemented in the current release.
 */
export const NAVIGATION: readonly NavigationItem[] = [
	{
		key: 'overview',
		label: 'Overview',
		icon: LayoutDashboard,
		milestone: null,
	},
	{ key: 'scanner', label: 'Scanner', icon: ScanSearch, milestone: null },
	{ key: 'firewall', label: 'Firewall', icon: Flame, milestone: null },
	{ key: 'login', label: 'Login Security', icon: KeyRound, milestone: null },
	{
		key: 'file-integrity',
		label: 'File Integrity',
		icon: FileCheck2,
		milestone: null,
	},
	{
		key: 'vulnerabilities',
		label: 'Vulnerabilities',
		icon: Bug,
		milestone: null,
	},
	{
		key: 'activity',
		label: 'Activity Logs',
		icon: Activity,
		milestone: null,
	},
	{ key: 'hardening', label: 'Hardening', icon: Lock, milestone: null },
	{
		key: 'notifications',
		label: 'Notifications',
		icon: Bell,
		milestone: null,
	},
	{ key: 'settings', label: 'Settings', icon: Settings, milestone: null },
	{
		key: 'system-status',
		label: 'System Status',
		icon: Server,
		milestone: null,
	},
];

export type RouteKey = (typeof NAVIGATION)[number]['key'];

/**
 * Finds the navigation entry for a route key.
 *
 * @param key Route key from the URL hash.
 * @return Matching item, or the Overview item when the key is unknown.
 */
export function findNavigationItem(key: string): NavigationItem {
	return (
		NAVIGATION.find((item) => item.key === key) ??
		(NAVIGATION[0] as NavigationItem)
	);
}
