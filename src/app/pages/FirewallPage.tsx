import { useEffect, useState } from 'react';
import { __, sprintf } from '@wordpress/i18n';
import { zodResolver } from '@hookform/resolvers/zod';
import { ShieldAlert } from 'lucide-react';
import { useForm } from 'react-hook-form';
import { z } from 'zod';
import { EmptyState } from '../components/EmptyState';
import { ErrorState } from '../components/ErrorState';
import { LoadingSkeleton } from '../components/LoadingSkeleton';
import {
	useBlocksQuery,
	useCreateBlockMutation,
	useFirewallEventsQuery,
	useFirewallSettingsQuery,
	useRemoveBlockMutation,
	useSaveFirewallSettingsMutation,
} from '../hooks/queries';
import { ApiError } from '../services/api';
import type { FirewallSettingsData } from '../types/api';

const INTEGER = __('Enter a whole number.', 'secqrt');

/**
 * Message for a number outside its allowed range.
 *
 * @param min Smallest allowed value.
 * @param max Largest allowed value.
 * @return Localized range message.
 */
function rangeMessage(min: number, max: number): string {
	return sprintf(
		/* translators: 1: smallest allowed value, 2: largest allowed value. */
		__('Enter a whole number from %1$d to %2$d.', 'secqrt'),
		min,
		max
	);
}

const FormSchema = z.object({
	failure_threshold: z.coerce
		.number({ invalid_type_error: INTEGER })
		.int(INTEGER)
		.min(3, rangeMessage(3, 20))
		.max(20, rangeMessage(3, 20)),
	failure_window_minutes: z.coerce
		.number({ invalid_type_error: INTEGER })
		.int(INTEGER)
		.min(5, rangeMessage(5, 60))
		.max(60, rangeMessage(5, 60)),
	lockout_minutes: z.coerce
		.number({ invalid_type_error: INTEGER })
		.int(INTEGER)
		.min(5, rangeMessage(5, 1440))
		.max(1440, rangeMessage(5, 1440)),
	xmlrpc_mode: z.enum(['allow', 'block']),
	suspicious_mode: z.enum(['off', 'monitor', 'block']),
	trusted_proxies: z.string(),
	allowlist: z.string(),
});

type FormValues = z.infer<typeof FormSchema>;

/**
 * Splits a textarea into addresses, one per line.
 *
 * @param text Textarea contents.
 * @return Trimmed, non-empty entries.
 */
function linesToList(text: string): string[] {
	return text
		.split('\n')
		.map((line) => line.trim())
		.filter((line) => line !== '');
}

/**
 * Firewall screen: emergency state, settings, blocks and firewall events.
 */
export function FirewallPage() {
	const settings = useFirewallSettingsQuery();

	if (settings.isPending) {
		return <LoadingSkeleton rows={4} />;
	}

	if (settings.isError) {
		return (
			<ErrorState
				message={settings.error.message}
				onRetry={() => void settings.refetch()}
			/>
		);
	}

	return (
		<div className="secqrt-stack">
			{settings.data.status.emergency_disabled ? (
				<EmergencyBanner />
			) : null}
			<SettingsForm data={settings.data} />
			<BlocksCard currentAddress={settings.data.status.current_address} />
			<EventsCard />
		</div>
	);
}

function EmergencyBanner() {
	return (
		<div className="secqrt-banner secqrt-banner--warning" role="alert">
			<ShieldAlert aria-hidden="true" size={18} />
			<p>
				<strong>{__('Protection is paused.', 'secqrt')}</strong>{' '}
				{__(
					'SECQRT_EMERGENCY_DISABLE is set in wp-config.php, so blocks, lockouts and URL checks are not enforced. Remove that line to turn protection back on.',
					'secqrt'
				)}
			</p>
		</div>
	);
}

function SettingsForm({ data }: { data: FirewallSettingsData }) {
	const save = useSaveFirewallSettingsMutation();
	const [status, setStatus] = useState<string | null>(null);
	const initial = data.settings;
	const {
		register,
		handleSubmit,
		reset,
		setError,
		formState: { errors, isDirty },
	} = useForm<FormValues>({
		resolver: zodResolver(FormSchema),
		defaultValues: {
			failure_threshold: initial.failure_threshold,
			failure_window_minutes: initial.failure_window_minutes,
			lockout_minutes: initial.lockout_minutes,
			xmlrpc_mode: initial.xmlrpc_mode,
			suspicious_mode: initial.suspicious_mode,
			trusted_proxies: initial.trusted_proxies.join('\n'),
			allowlist: initial.allowlist.join('\n'),
		},
	});

	useEffect(() => {
		reset({
			failure_threshold: initial.failure_threshold,
			failure_window_minutes: initial.failure_window_minutes,
			lockout_minutes: initial.lockout_minutes,
			xmlrpc_mode: initial.xmlrpc_mode,
			suspicious_mode: initial.suspicious_mode,
			trusted_proxies: initial.trusted_proxies.join('\n'),
			allowlist: initial.allowlist.join('\n'),
		});
	}, [initial, reset]);

	const onSubmit = handleSubmit(async (values) => {
		setStatus(null);

		try {
			await save.mutateAsync({
				failure_threshold: values.failure_threshold,
				failure_window_minutes: values.failure_window_minutes,
				lockout_minutes: values.lockout_minutes,
				xmlrpc_mode: values.xmlrpc_mode,
				suspicious_mode: values.suspicious_mode,
				trusted_proxies: linesToList(values.trusted_proxies),
				allowlist: linesToList(values.allowlist),
			});
			reset(values);
			setStatus(__('Firewall settings saved.', 'secqrt'));
		} catch (error) {
			if (
				error instanceof ApiError &&
				Object.keys(error.fieldErrors).length > 0
			) {
				for (const [field, message] of Object.entries(
					error.fieldErrors
				)) {
					if (field in FormSchema.shape) {
						setError(field as keyof FormValues, {
							type: 'server',
							message,
						});
					}
				}
				return;
			}

			setStatus(
				error instanceof Error
					? error.message
					: __('Settings could not be saved.', 'secqrt')
			);
		}
	});

	return (
		<section
			className="secqrt-card secqrt-form-card"
			aria-labelledby="secqrt-firewall-settings-title"
		>
			<h2
				id="secqrt-firewall-settings-title"
				className="secqrt-card__title"
			>
				{__('Login protection and firewall', 'secqrt')}
			</h2>
			<p className="secqrt-muted">
				{__(
					'SecQRT is an application-level firewall. It is not a network or edge web application firewall, and it cannot stop traffic before it reaches WordPress.',
					'secqrt'
				)}
			</p>

			<form className="secqrt-form" onSubmit={onSubmit} noValidate>
				<NumberField
					id="failure_threshold"
					label={__('Failed sign-ins before a lockout', 'secqrt')}
					help={__(
						'From 3 to 20 failures within the window below.',
						'secqrt'
					)}
					register={register('failure_threshold')}
					error={errors.failure_threshold?.message}
				/>
				<NumberField
					id="failure_window_minutes"
					label={__('Counting window (minutes)', 'secqrt')}
					help={__('From 5 to 60 minutes.', 'secqrt')}
					register={register('failure_window_minutes')}
					error={errors.failure_window_minutes?.message}
				/>
				<NumberField
					id="lockout_minutes"
					label={__('Lockout length (minutes)', 'secqrt')}
					help={__(
						'From 5 to 1440 minutes. You can unblock an address at any time below.',
						'secqrt'
					)}
					register={register('lockout_minutes')}
					error={errors.lockout_minutes?.message}
				/>

				<div className="secqrt-field">
					<label htmlFor="secqrt-xmlrpc">
						{__('XML-RPC sign-in', 'secqrt')}
					</label>
					<select id="secqrt-xmlrpc" {...register('xmlrpc_mode')}>
						<option value="allow">{__('Allowed', 'secqrt')}</option>
						<option value="block">
							{__(
								'Refused (blocks password sign-in over XML-RPC)',
								'secqrt'
							)}
						</option>
					</select>
					<p className="secqrt-muted">
						{__(
							'Refusing sign-in stops password guessing through XML-RPC. Public XML-RPC methods can still answer.',
							'secqrt'
						)}
					</p>
				</div>

				<div className="secqrt-field">
					<label htmlFor="secqrt-suspicious">
						{__('Suspicious URL checks', 'secqrt')}
					</label>
					<select
						id="secqrt-suspicious"
						{...register('suspicious_mode')}
					>
						<option value="off">{__('Off', 'secqrt')}</option>
						<option value="monitor">
							{__('Log only', 'secqrt')}
						</option>
						<option value="block">
							{__('Log and refuse', 'secqrt')}
						</option>
					</select>
					<p className="secqrt-muted">
						{__(
							'Checks the address and query string only, never form content. Start with "Log only" and review the events below.',
							'secqrt'
						)}
					</p>
				</div>

				<TextAreaField
					id="trusted_proxies"
					label={__('Trusted proxies', 'secqrt')}
					help={__(
						'Only if your site sits behind a reverse proxy or load balancer: list the proxy addresses, one per line. Forwarded addresses are read only from these.',
						'secqrt'
					)}
					register={register('trusted_proxies')}
					error={errors.trusted_proxies?.message}
				/>
				<TextAreaField
					id="allowlist"
					label={__('Allowlisted addresses', 'secqrt')}
					help={__(
						'These addresses are never blocked or locked out. One per line.',
						'secqrt'
					)}
					register={register('allowlist')}
					error={errors.allowlist?.message}
				/>

				{data.status.current_address ? (
					<p className="secqrt-muted">
						{sprintf(
							/* translators: %s: the administrator's current IP address. */
							__(
								'Your current address, as SecQRT sees it: %s',
								'secqrt'
							),
							data.status.current_address
						)}
					</p>
				) : null}

				<div className="secqrt-form__actions">
					<button
						type="submit"
						className="secqrt-button secqrt-button--primary"
						disabled={save.isPending || !isDirty}
					>
						{save.isPending
							? __('Saving…', 'secqrt')
							: __('Save firewall settings', 'secqrt')}
					</button>
					<p role="status" className="secqrt-muted">
						{status}
					</p>
				</div>
			</form>
		</section>
	);
}

function NumberField({
	id,
	label,
	help,
	register,
	error,
}: {
	id: string;
	label: string;
	help: string;
	register: ReturnType<ReturnType<typeof useForm<FormValues>>['register']>;
	error?: string;
}) {
	return (
		<div className="secqrt-field">
			<label htmlFor={`secqrt-${id}`}>{label}</label>
			<input
				id={`secqrt-${id}`}
				type="number"
				inputMode="numeric"
				aria-invalid={error ? true : undefined}
				{...register}
			/>
			<p className="secqrt-muted">{help}</p>
			{error ? (
				<p className="secqrt-field__error" role="alert">
					{error}
				</p>
			) : null}
		</div>
	);
}

function TextAreaField({
	id,
	label,
	help,
	register,
	error,
}: {
	id: string;
	label: string;
	help: string;
	register: ReturnType<ReturnType<typeof useForm<FormValues>>['register']>;
	error?: string;
}) {
	return (
		<div className="secqrt-field">
			<label htmlFor={`secqrt-${id}`}>{label}</label>
			<textarea
				id={`secqrt-${id}`}
				rows={3}
				spellCheck={false}
				aria-invalid={error ? true : undefined}
				{...register}
			/>
			<p className="secqrt-muted">{help}</p>
			{error ? (
				<p className="secqrt-field__error" role="alert">
					{error}
				</p>
			) : null}
		</div>
	);
}

function BlocksCard({ currentAddress }: { currentAddress: string | null }) {
	const blocks = useBlocksQuery();
	const create = useCreateBlockMutation();
	const remove = useRemoveBlockMutation();
	const [ip, setIp] = useState('');
	const [hours, setHours] = useState(24);
	const createError =
		create.error instanceof ApiError ? create.error.message : null;

	return (
		<section className="secqrt-card" aria-labelledby="secqrt-blocks-title">
			<h2 id="secqrt-blocks-title" className="secqrt-card__title">
				{__('Blocked addresses', 'secqrt')}
			</h2>

			<form
				className="secqrt-inline-form"
				onSubmit={(event) => {
					event.preventDefault();
					create.mutate(
						{ ip: ip.trim(), hours },
						{ onSuccess: () => setIp('') }
					);
				}}
			>
				<label
					className="secqrt-inline-field"
					htmlFor="secqrt-block-ip"
				>
					<span>{__('Address', 'secqrt')}</span>
					<input
						id="secqrt-block-ip"
						type="text"
						value={ip}
						onChange={(event) => setIp(event.target.value)}
						placeholder="198.51.100.4"
					/>
				</label>
				<label
					className="secqrt-inline-field"
					htmlFor="secqrt-block-hours"
				>
					<span>{__('For', 'secqrt')}</span>
					<select
						id="secqrt-block-hours"
						value={hours}
						onChange={(event) =>
							setHours(Number(event.target.value))
						}
					>
						<option value={1}>{__('1 hour', 'secqrt')}</option>
						<option value={24}>{__('24 hours', 'secqrt')}</option>
						<option value={168}>{__('7 days', 'secqrt')}</option>
						<option value={720}>{__('30 days', 'secqrt')}</option>
						<option value={0}>{__('Permanently', 'secqrt')}</option>
					</select>
				</label>
				<button
					type="submit"
					className="secqrt-button secqrt-button--primary"
					disabled={create.isPending || ip.trim() === ''}
				>
					{__('Block address', 'secqrt')}
				</button>
			</form>
			{currentAddress ? (
				<p className="secqrt-muted">
					{__(
						"SecQRT will not block your own address or the server's loopback address.",
						'secqrt'
					)}
				</p>
			) : null}
			{createError ? (
				<p className="secqrt-field__error" role="alert">
					{createError}
				</p>
			) : null}

			{blocks.isPending ? <LoadingSkeleton rows={2} /> : null}
			{blocks.isError ? (
				<ErrorState
					message={blocks.error.message}
					onRetry={() => void blocks.refetch()}
				/>
			) : null}
			{blocks.data && blocks.data.items.length === 0 ? (
				<EmptyState
					icon={<ShieldAlert size={32} />}
					title={__('No blocked addresses', 'secqrt')}
					description={__(
						'Addresses are blocked automatically after repeated failed sign-ins, or manually above.',
						'secqrt'
					)}
				/>
			) : null}
			{blocks.data && blocks.data.items.length > 0 ? (
				<div className="secqrt-table-wrap">
					<table className="secqrt-table">
						<thead>
							<tr>
								<th scope="col">{__('Address', 'secqrt')}</th>
								<th scope="col">{__('Reason', 'secqrt')}</th>
								<th scope="col">
									{__('Refused requests', 'secqrt')}
								</th>
								<th scope="col">{__('Until', 'secqrt')}</th>
								<th scope="col">
									<span className="secqrt-visually-hidden">
										{__('Actions', 'secqrt')}
									</span>
								</th>
							</tr>
						</thead>
						<tbody>
							{blocks.data.items.map((block) => (
								<tr key={block.ip}>
									<th scope="row">
										<code>{block.ip}</code>
									</th>
									<td>
										{block.reason === 'failed_logins'
											? __('Failed sign-ins', 'secqrt')
											: __('Manual', 'secqrt')}
									</td>
									<td>{block.hits}</td>
									<td>
										{block.blocked_until
											? `${block.blocked_until} UTC`
											: __('Permanent', 'secqrt')}
									</td>
									<td>
										<button
											type="button"
											className="secqrt-button secqrt-button--secondary"
											disabled={remove.isPending}
											onClick={() =>
												remove.mutate(block.ip)
											}
										>
											{__('Unblock', 'secqrt')}
										</button>
									</td>
								</tr>
							))}
						</tbody>
					</table>
				</div>
			) : null}
		</section>
	);
}

function EventsCard() {
	const events = useFirewallEventsQuery();

	return (
		<section className="secqrt-card" aria-labelledby="secqrt-events-title">
			<h2 id="secqrt-events-title" className="secqrt-card__title">
				{__('Firewall events', 'secqrt')}
			</h2>
			{events.isPending ? <LoadingSkeleton rows={2} /> : null}
			{events.isError ? (
				<ErrorState
					message={events.error.message}
					onRetry={() => void events.refetch()}
				/>
			) : null}
			{events.data && events.data.items.length === 0 ? (
				<p className="secqrt-muted">
					{__('No firewall events yet.', 'secqrt')}
				</p>
			) : null}
			{events.data && events.data.items.length > 0 ? (
				<ul className="secqrt-activity">
					{events.data.items.map((event) => (
						<li key={event.id} className="secqrt-activity__item">
							<time
								className="secqrt-muted"
								dateTime={event.created_at}
							>
								{event.created_at} UTC
							</time>
							<span>{event.message}</span>
						</li>
					))}
				</ul>
			) : null}
		</section>
	);
}
