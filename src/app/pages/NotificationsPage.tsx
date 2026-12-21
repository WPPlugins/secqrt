import { useEffect, useState, type FormEvent } from 'react';
import { __ } from '@wordpress/i18n';
import { Bell } from 'lucide-react';
import { EmptyState } from '../components/EmptyState';
import { ErrorState } from '../components/ErrorState';
import { LoadingSkeleton } from '../components/LoadingSkeleton';
import {
	useNotificationQueueQuery,
	useNotificationSettingsQuery,
	useSaveNotificationSettingsMutation,
} from '../hooks/queries';
import { ApiError } from '../services/api';
import type { NotificationSettingsData } from '../types/api';

type Toggle =
	'critical_alerts' | 'admin_alerts' | 'scan_alerts' | 'weekly_summary';

const TOGGLES: Array<{ key: Toggle; label: string; help: string }> = [
	{
		key: 'critical_alerts',
		label: __('Critical alerts', 'secqrt'),
		help: __(
			'High and critical events, such as an address being locked out.',
			'secqrt'
		),
	},
	{
		key: 'admin_alerts',
		label: __('Administrator changes', 'secqrt'),
		help: __(
			'An administrator account is created, granted or removed.',
			'secqrt'
		),
	},
	{
		key: 'scan_alerts',
		label: __('Scan results', 'secqrt'),
		help: __(
			'A scan fails, or finds something of medium risk or higher.',
			'secqrt'
		),
	},
	{
		key: 'weekly_summary',
		label: __('Weekly summary', 'secqrt'),
		help: __('Counts of events and open findings, once a week.', 'secqrt'),
	},
];

const STATUS_LABELS: Record<string, string> = {
	queued: __('Waiting to send', 'secqrt'),
	sent: __('Sent', 'secqrt'),
	failed: __('Failed', 'secqrt'),
};

/**
 * Notification recipient, preferences, and the delivery queue. Messages contain the event message and time only.
 */
export function NotificationsPage() {
	const settings = useNotificationSettingsQuery();
	const queue = useNotificationQueueQuery();

	return (
		<div className="secqrt-stack">
			<section className="secqrt-card">
				<h2 className="secqrt-card__title">
					{__('Email notifications', 'secqrt')}
				</h2>
				{settings.isPending ? <LoadingSkeleton rows={3} /> : null}
				{settings.isError ? (
					<ErrorState
						message={settings.error.message}
						onRetry={() => void settings.refetch()}
					/>
				) : null}
				{settings.data ? (
					<NotificationForm initial={settings.data} />
				) : null}
			</section>

			<section
				className="secqrt-card secqrt-card--flush"
				aria-labelledby="secqrt-queue-title"
			>
				<h2
					id="secqrt-queue-title"
					className="secqrt-card__title secqrt-card__title--padded"
				>
					{__('Recent notifications', 'secqrt')}
				</h2>
				{queue.isPending ? (
					<div className="secqrt-card__body">
						<LoadingSkeleton rows={3} />
					</div>
				) : null}
				{queue.isError ? (
					<div className="secqrt-card__body">
						<ErrorState
							message={queue.error.message}
							onRetry={() => void queue.refetch()}
						/>
					</div>
				) : null}
				{queue.data && queue.data.length === 0 ? (
					<div className="secqrt-card__body">
						<EmptyState
							icon={<Bell size={32} />}
							title={__('No notifications yet', 'secqrt')}
							description={__(
								'Notifications appear here once a recipient is set and an enabled event happens.',
								'secqrt'
							)}
						/>
					</div>
				) : null}
				{queue.data && queue.data.length > 0 ? (
					<div className="secqrt-table-wrap">
						<table className="secqrt-table">
							<thead>
								<tr>
									<th scope="col">
										{__('Created (UTC)', 'secqrt')}
									</th>
									<th scope="col">
										{__('Subject', 'secqrt')}
									</th>
									<th scope="col">
										{__('Status', 'secqrt')}
									</th>
									<th scope="col">
										{__('Attempts', 'secqrt')}
									</th>
									<th scope="col">{__('Error', 'secqrt')}</th>
								</tr>
							</thead>
							<tbody>
								{queue.data.map((item) => (
									<tr key={item.id}>
										<td>{item.created_at}</td>
										<td>{item.subject}</td>
										<td>
											{STATUS_LABELS[item.status] ??
												item.status}
										</td>
										<td>{item.attempts}</td>
										<td>
											{item.last_error_code ? (
												<code>
													{item.last_error_code}
												</code>
											) : (
												'—'
											)}
										</td>
									</tr>
								))}
							</tbody>
						</table>
					</div>
				) : null}
			</section>
		</div>
	);
}

interface NotificationFormProps {
	initial: NotificationSettingsData;
}

/**
 * Editable notification settings. The server validates the address and each switch. Its field messages are shown next to the field.
 */
function NotificationForm({ initial }: NotificationFormProps) {
	const save = useSaveNotificationSettingsMutation();
	const [values, setValues] = useState<NotificationSettingsData>(initial);

	// The form stays mounted after a save, so the status message survives. It follows the server's copy when that changes.
	useEffect(() => {
		setValues(initial);
	}, [initial]);
	const [fieldErrors, setFieldErrors] = useState<Record<string, string>>({});
	const [status, setStatus] = useState<string | null>(null);
	const changed = JSON.stringify(values) !== JSON.stringify(initial);

	async function onSubmit(event: FormEvent<HTMLFormElement>) {
		event.preventDefault();
		setStatus(null);
		setFieldErrors({});

		try {
			await save.mutateAsync(values);
			setStatus(__('Notification settings saved.', 'secqrt'));
		} catch (error) {
			if (
				error instanceof ApiError &&
				Object.keys(error.fieldErrors).length > 0
			) {
				setFieldErrors(error.fieldErrors);
				return;
			}

			setStatus(
				error instanceof Error
					? error.message
					: __('Settings could not be saved.', 'secqrt')
			);
		}
	}

	return (
		<form
			className="secqrt-form"
			onSubmit={(event) => void onSubmit(event)}
			noValidate
		>
			<div className="secqrt-field">
				<label htmlFor="secqrt-notify-recipient">
					{__('Send notifications to', 'secqrt')}
				</label>
				<input
					id="secqrt-notify-recipient"
					className="secqrt-input--wide"
					type="email"
					autoComplete="email"
					spellCheck={false}
					value={values.recipient}
					aria-invalid={fieldErrors.recipient ? true : undefined}
					aria-describedby="secqrt-notify-recipient-help secqrt-notify-recipient-error"
					onChange={(event) =>
						setValues({ ...values, recipient: event.target.value })
					}
				/>
				<p id="secqrt-notify-recipient-help" className="secqrt-muted">
					{__(
						'Leave empty to turn notifications off. Messages contain the event message and time only. The details recorded with each event are not sent.',
						'secqrt'
					)}
				</p>
				{fieldErrors.recipient ? (
					<p
						id="secqrt-notify-recipient-error"
						className="secqrt-field__error"
						role="alert"
					>
						{fieldErrors.recipient}
					</p>
				) : null}
			</div>

			<fieldset className="secqrt-field">
				<legend>{__('Notify me about', 'secqrt')}</legend>
				{TOGGLES.map((toggle) => (
					<div key={toggle.key} className="secqrt-inline-field">
						<input
							id={`secqrt-notify-${toggle.key}`}
							type="checkbox"
							checked={values[toggle.key]}
							aria-describedby={`secqrt-notify-${toggle.key}-help`}
							onChange={(event) =>
								setValues({
									...values,
									[toggle.key]: event.target.checked,
								})
							}
						/>
						<div>
							<label htmlFor={`secqrt-notify-${toggle.key}`}>
								<strong>{toggle.label}</strong>
							</label>
							<p
								id={`secqrt-notify-${toggle.key}-help`}
								className="secqrt-muted"
							>
								{toggle.help}
							</p>
						</div>
					</div>
				))}
				{Object.entries(fieldErrors)
					.filter(([field]) =>
						TOGGLES.some((toggle) => toggle.key === field)
					)
					.map(([field, message]) => (
						<p
							key={field}
							className="secqrt-field__error"
							role="alert"
						>
							{message}
						</p>
					))}
			</fieldset>

			<div className="secqrt-form__actions">
				<button
					type="submit"
					className="secqrt-button secqrt-button--primary"
					disabled={save.isPending || !changed}
				>
					{save.isPending
						? __('Saving…', 'secqrt')
						: __('Save notifications', 'secqrt')}
				</button>
				<p role="status" className="secqrt-muted">
					{status}
				</p>
			</div>
		</form>
	);
}
