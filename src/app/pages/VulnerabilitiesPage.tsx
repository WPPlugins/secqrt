import { useState, type FormEvent } from 'react';
import { __, sprintf } from '@wordpress/i18n';
import { Bug } from 'lucide-react';
import { EmptyState } from '../components/EmptyState';
import { ErrorState } from '../components/ErrorState';
import { LoadingSkeleton } from '../components/LoadingSkeleton';
import { SeverityBadge } from '../components/SeverityBadge';
import {
	useInventoryQuery,
	useSaveVulnerabilitySettingsMutation,
	useVulnerabilitiesQuery,
} from '../hooks/queries';
import type {
	InventoryComponent,
	InventoryData,
	VulnerabilitiesData,
	VulnerabilityMatch,
	Severity,
} from '../types/api';
import { SEVERITIES } from '../types/api';

/**
 * Vulnerability matches from NVD, the lookup switch, and the installed components. Matches are shown only when NVD
 * lists the component. Nothing is reported as confirmed unless NVD's version data includes the installed version.
 */
export function VulnerabilitiesPage() {
	const inventory = useInventoryQuery();
	const vulnerabilities = useVulnerabilitiesQuery();

	if (inventory.isPending || vulnerabilities.isPending) {
		return <LoadingSkeleton rows={4} />;
	}

	if (inventory.isError) {
		return (
			<ErrorState
				message={inventory.error.message}
				onRetry={() => void inventory.refetch()}
			/>
		);
	}

	if (vulnerabilities.isError) {
		return (
			<ErrorState
				message={vulnerabilities.error.message}
				onRetry={() => void vulnerabilities.refetch()}
			/>
		);
	}

	return (
		<PageContent
			inventory={inventory.data}
			vulnerabilities={vulnerabilities.data}
		/>
	);
}

function PageContent({
	inventory,
	vulnerabilities,
}: {
	inventory: InventoryData;
	vulnerabilities: VulnerabilitiesData;
}) {
	return (
		<div className="secqrt-stack">
			<LookupSettings enabled={vulnerabilities.enabled} />

			<MatchesSection data={vulnerabilities} />

			<section className="secqrt-grid secqrt-grid--overview">
				<div className="secqrt-card">
					<p className="secqrt-muted">{__('WordPress', 'secqrt')}</p>
					<p>
						<strong>{inventory.wordpress.version}</strong>
					</p>
					<p className="secqrt-muted">
						{inventory.wordpress.update
							? sprintf(
									/* translators: %s: WordPress version offered as an update. */
									__('Update available: %s', 'secqrt'),
									inventory.wordpress.update
								)
							: __(
									'No newer WordPress release reported.',
									'secqrt'
								)}
					</p>
				</div>
				<div className="secqrt-card">
					<p className="secqrt-muted">
						{__('Plugins outdated', 'secqrt')}
					</p>
					<p>
						<strong>
							{inventory.summary.plugins_outdated} /{' '}
							{inventory.summary.plugins}
						</strong>
					</p>
					<p className="secqrt-muted">
						{sprintf(
							/* translators: %d: number of active plugins. */
							__('%d active', 'secqrt'),
							inventory.summary.plugins_active
						)}
					</p>
				</div>
				<div className="secqrt-card">
					<p className="secqrt-muted">
						{__('Themes outdated', 'secqrt')}
					</p>
					<p>
						<strong>
							{inventory.summary.themes_outdated} /{' '}
							{inventory.summary.themes}
						</strong>
					</p>
					<p className="secqrt-muted">
						{__('PHP', 'secqrt')} {inventory.php}
					</p>
				</div>
			</section>

			<InventoryTable
				title={__('Plugins', 'secqrt')}
				items={inventory.plugins}
				empty={__('No plugins are installed.', 'secqrt')}
			/>
			<InventoryTable
				title={__('Themes', 'secqrt')}
				items={inventory.themes}
				empty={__('No themes are installed.', 'secqrt')}
			/>

			<section className="secqrt-card">
				<p className="secqrt-muted">
					<Bug size={16} aria-hidden="true" />{' '}
					{__(
						'Update information comes from WordPress’s cached update checks. Press Check for updates in WordPress to refresh it.',
						'secqrt'
					)}
				</p>
			</section>
		</div>
	);
}

/**
 * The opt-in switch. Turning it on sends each installed plugin and theme name to NVD, so it is off by default.
 */
function LookupSettings({ enabled }: { enabled: boolean }) {
	const save = useSaveVulnerabilitySettingsMutation();
	const [value, setValue] = useState(enabled);
	const [status, setStatus] = useState<string | null>(null);

	async function onSubmit(event: FormEvent<HTMLFormElement>) {
		event.preventDefault();
		setStatus(null);

		try {
			await save.mutateAsync(value);
			setStatus(
				value
					? __(
							'Lookup turned on. The first check runs within an hour.',
							'secqrt'
						)
					: __('Lookup turned off.', 'secqrt')
			);
		} catch (error) {
			setStatus(
				error instanceof Error
					? error.message
					: __('The setting could not be saved.', 'secqrt')
			);
		}
	}

	return (
		<section className="secqrt-card" aria-labelledby="secqrt-lookup-title">
			<h2 id="secqrt-lookup-title" className="secqrt-card__title">
				{__('Vulnerability lookup', 'secqrt')}
			</h2>
			<p className="secqrt-muted">
				{__(
					'When on, SecQRT asks the NVD vulnerability database about each installed plugin and theme, one name at a time. Each request sends only that name. No site address, user or file content is sent. NVD is a service of the US National Institute of Standards and Technology.',
					'secqrt'
				)}
			</p>
			<form
				className="secqrt-form"
				onSubmit={(event) => void onSubmit(event)}
			>
				<div className="secqrt-inline-field">
					<input
						id="secqrt-lookup-enabled"
						type="checkbox"
						checked={value}
						onChange={(event) => setValue(event.target.checked)}
					/>
					<label htmlFor="secqrt-lookup-enabled">
						{__(
							'Check installed plugins and themes against NVD',
							'secqrt'
						)}
					</label>
				</div>
				<div className="secqrt-form__actions">
					<button
						type="submit"
						className="secqrt-button secqrt-button--primary"
						disabled={save.isPending || value === enabled}
					>
						{save.isPending
							? __('Saving…', 'secqrt')
							: __('Save lookup setting', 'secqrt')}
					</button>
					<p role="status" className="secqrt-muted">
						{status}
					</p>
				</div>
			</form>
		</section>
	);
}

/**
 * The stored matches, with the state of the last check.
 */
function MatchesSection({ data }: { data: VulnerabilitiesData }) {
	return (
		<section
			className="secqrt-card secqrt-card--flush"
			aria-labelledby="secqrt-matches-title"
		>
			<h2
				id="secqrt-matches-title"
				className="secqrt-card__title secqrt-card__title--padded"
			>
				{__('Matches', 'secqrt')}
			</h2>
			<div className="secqrt-card__body">
				{!data.enabled ? (
					<p className="secqrt-muted">
						{__(
							'Lookup is off. Turn it on above to see matches.',
							'secqrt'
						)}
					</p>
				) : (
					<>
						<p className="secqrt-muted">
							{sprintf(
								/* translators: 1: components checked so far, 2: installed components in total. */
								__(
									'Checked %1$d of %2$d components.',
									'secqrt'
								),
								data.checked,
								data.components
							)}
						</p>
						{data.last_error ? (
							<p className="secqrt-field__error" role="alert">
								{__(
									'The last check could not reach NVD. SecQRT will try again on the next run.',
									'secqrt'
								)}
							</p>
						) : null}
					</>
				)}
				<p className="secqrt-muted">
					{__(
						'“Affected” means NVD lists this component and its version range includes the installed version. “Name match only” means the CVE names the component, but NVD gives no version data for it. Check the advisory before acting.',
						'secqrt'
					)}
				</p>
			</div>

			{data.enabled && data.items.length === 0 ? (
				<div className="secqrt-card__body">
					<EmptyState
						icon={<Bug size={32} />}
						title={__('No matches yet', 'secqrt')}
						description={__(
							'Matches appear here after a check finds one. An empty list does not mean the site is free of vulnerabilities.',
							'secqrt'
						)}
					/>
				</div>
			) : null}

			{data.enabled && data.items.length > 0 ? (
				<div className="secqrt-table-wrap">
					<table className="secqrt-table">
						<thead>
							<tr>
								<th scope="col">{__('Component', 'secqrt')}</th>
								<th scope="col">{__('Advisory', 'secqrt')}</th>
								<th scope="col">{__('Severity', 'secqrt')}</th>
								<th scope="col">{__('Match', 'secqrt')}</th>
								<th scope="col">{__('Installed', 'secqrt')}</th>
								<th scope="col">{__('Fixed in', 'secqrt')}</th>
							</tr>
						</thead>
						<tbody>
							{data.items.map((item) => (
								<MatchRow
									key={`${item.component_type}:${item.component_slug}:${item.cve_id}`}
									item={item}
								/>
							))}
						</tbody>
					</table>
				</div>
			) : null}
		</section>
	);
}

function MatchRow({ item }: { item: VulnerabilityMatch }) {
	const severity = (SEVERITIES as readonly string[]).includes(item.severity)
		? (item.severity as Severity)
		: null;

	return (
		<tr>
			<td>
				<code>{item.component_slug}</code>{' '}
				<span className="secqrt-muted">({item.component_type})</span>
			</td>
			<td>
				<a
					href={item.advisory_url}
					target="_blank"
					rel="noopener noreferrer"
				>
					{item.cve_id}
				</a>
				<br />
				<span className="secqrt-muted">{item.title}</span>
			</td>
			<td>
				{severity ? (
					<SeverityBadge severity={severity} />
				) : (
					__('Unrated', 'secqrt')
				)}
			</td>
			<td>
				{item.status === 'affected'
					? sprintf(
							/* translators: %s: version range from NVD, e.g. ">= 1.0, < 2.4". */
							__('Affected: %s', 'secqrt'),
							item.affected_versions ?? ''
						)
					: __('Name match only. Check the advisory.', 'secqrt')}
			</td>
			<td>{item.installed_version ?? '—'}</td>
			<td>{item.fixed_in ?? '—'}</td>
		</tr>
	);
}

interface InventoryTableProps {
	title: string;
	items: InventoryComponent[];
	empty: string;
}

function InventoryTable({ title, items, empty }: InventoryTableProps) {
	return (
		<section className="secqrt-card secqrt-card--flush" aria-label={title}>
			<h2 className="secqrt-card__title secqrt-card__title--padded">
				{title}
			</h2>
			{items.length === 0 ? (
				<div className="secqrt-card__body">
					<p className="secqrt-muted">{empty}</p>
				</div>
			) : (
				<div className="secqrt-table-wrap">
					<table className="secqrt-table">
						<thead>
							<tr>
								<th scope="col">{__('Name', 'secqrt')}</th>
								<th scope="col">{__('Installed', 'secqrt')}</th>
								<th scope="col">{__('Status', 'secqrt')}</th>
								<th scope="col">{__('Update', 'secqrt')}</th>
							</tr>
						</thead>
						<tbody>
							{items.map((item) => (
								<tr key={item.slug}>
									<td>{item.name}</td>
									<td>{item.version}</td>
									<td>
										{item.active
											? __('Active', 'secqrt')
											: __('Inactive', 'secqrt')}
									</td>
									<td>
										{item.update_version
											? sprintf(
													/* translators: %s: version offered as an update. */
													__(
														'Version %s available',
														'secqrt'
													),
													item.update_version
												)
											: __('None reported', 'secqrt')}
									</td>
								</tr>
							))}
						</tbody>
					</table>
				</div>
			)}
		</section>
	);
}
