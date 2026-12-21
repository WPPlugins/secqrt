import type { ReactNode } from 'react';
import { __ } from '@wordpress/i18n';
import { ShieldCheck } from 'lucide-react';
import {
	NAVIGATION,
	findNavigationItem,
	type RouteKey,
} from '../config/navigation';
import { useConfig } from '../context/ConfigContext';

interface AppShellProps {
	route: RouteKey;
	children: ReactNode;
}

/**
 * Page chrome: sidebar navigation, top bar, and the main content region.
 */
export function AppShell({ route, children }: AppShellProps) {
	const { version } = useConfig();
	const active = findNavigationItem(route);

	return (
		<div className="secqrt-app">
			<a className="secqrt-skip-link" href="#secqrt-main">
				{__('Skip to content', 'secqrt')}
			</a>

			<aside
				className="secqrt-sidebar"
				aria-label={__('SecQRT', 'secqrt')}
			>
				<div className="secqrt-brand">
					<ShieldCheck aria-hidden="true" size={28} />
					<div>
						<p className="secqrt-brand__name">SecQRT</p>
						<p className="secqrt-brand__tagline">
							{__('Protect. Detect. Secure.', 'secqrt')}
						</p>
					</div>
				</div>

				<nav aria-label={__('SecQRT sections', 'secqrt')}>
					<ul className="secqrt-nav">
						{NAVIGATION.map((item) => {
							const isActive = item.key === active.key;
							const Icon = item.icon;

							return (
								<li key={item.key}>
									<a
										className="secqrt-nav__link"
										href={`#/${item.key}`}
										aria-current={
											isActive ? 'page' : undefined
										}
									>
										<Icon aria-hidden="true" size={18} />
										<span>{item.label}</span>
									</a>
								</li>
							);
						})}
					</ul>
				</nav>

				<p className="secqrt-sidebar__footer">
					{__('Free edition', 'secqrt')} · v{version}
					<br />
					Aidweb Solutions LLP
				</p>
			</aside>

			<div className="secqrt-content">
				<header className="secqrt-topbar">
					<h1 className="secqrt-topbar__title">{active.label}</h1>
				</header>
				<main id="secqrt-main" className="secqrt-main" tabIndex={-1}>
					{children}
				</main>
			</div>
		</div>
	);
}
