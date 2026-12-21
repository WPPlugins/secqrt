import { useEffect, useState } from 'react';
import { __, sprintf } from '@wordpress/i18n';
import { zodResolver } from '@hookform/resolvers/zod';
import { useForm } from 'react-hook-form';
import { z } from 'zod';
import { ErrorState } from '../components/ErrorState';
import { LoadingSkeleton } from '../components/LoadingSkeleton';
import { useSaveSettingsMutation, useSettingsQuery } from '../hooks/queries';
import { ApiError } from '../services/api';
import type { SettingsData } from '../types/api';

const RETENTION = { min: 7, max: 365 };
const FEED = { min: 5, max: 20 };

/**
 * Message for a value outside an allowed range.
 *
 * @param min Smallest allowed value.
 * @param max Largest allowed value.
 * @return Localized range message.
 */
function rangeMessage(min: number, max: number): string {
	return sprintf(
		/* translators: 1: smallest allowed value, 2: largest allowed value. */
		__('Enter a value from %1$d to %2$d.', 'secqrt'),
		min,
		max
	);
}

/**
 * Form rules mirror the server rules. The server is still authoritative and its errors are shown too.
 */
const WHOLE_NUMBER = __('Enter a whole number.', 'secqrt');

const SettingsFormSchema = z.object({
	activity_retention_days: z.coerce
		.number({ invalid_type_error: WHOLE_NUMBER })
		.int(WHOLE_NUMBER)
		.min(RETENTION.min, rangeMessage(RETENTION.min, RETENTION.max))
		.max(RETENTION.max, rangeMessage(RETENTION.min, RETENTION.max)),
	activity_feed_limit: z.coerce
		.number({ invalid_type_error: WHOLE_NUMBER })
		.int(WHOLE_NUMBER)
		.min(FEED.min, rangeMessage(FEED.min, FEED.max))
		.max(FEED.max, rangeMessage(FEED.min, FEED.max)),
	scan_exclusions: z.string(),
});

type SettingsFormValues = z.infer<typeof SettingsFormSchema>;

/**
 * Exclusions are edited as one path per line and sent as a list.
 *
 * @param paths Exclusion paths from the API.
 * @return Text for the textarea.
 */
function linesFrom(paths: string[]): string {
	return paths.join('\n');
}

/**
 * Parses the textarea back into a list, ignoring blank lines. The server validates each path.
 *
 * @param text Textarea contents.
 * @return Trimmed, non-empty paths.
 */
function pathsFrom(text: string): string[] {
	return text
		.split('\n')
		.map((line) => line.trim())
		.filter((line) => line !== '');
}

/**
 * Editable SecQRT settings. Changes are validated before sending and saved through the REST API.
 */
export function SettingsPage() {
	const query = useSettingsQuery();

	if (query.isPending) {
		return <LoadingSkeleton rows={3} />;
	}

	if (query.isError) {
		return (
			<ErrorState
				message={query.error.message}
				onRetry={() => void query.refetch()}
			/>
		);
	}

	return <SettingsForm initial={query.data} />;
}

function SettingsForm({ initial }: { initial: SettingsData }) {
	const save = useSaveSettingsMutation();
	const [status, setStatus] = useState<string | null>(null);
	const {
		register,
		handleSubmit,
		reset,
		setError,
		formState: { errors, isDirty },
	} = useForm<SettingsFormValues>({
		resolver: zodResolver(SettingsFormSchema),
		defaultValues: {
			activity_retention_days: initial.activity_retention_days,
			activity_feed_limit: initial.activity_feed_limit,
		},
	});

	useEffect(() => {
		reset({
			activity_retention_days: initial.activity_retention_days,
			activity_feed_limit: initial.activity_feed_limit,
			scan_exclusions: linesFrom(initial.scan_exclusions),
		});
	}, [initial, reset]);

	const onSubmit = handleSubmit(async (values) => {
		setStatus(null);

		try {
			await save.mutateAsync({
				activity_retention_days: values.activity_retention_days,
				activity_feed_limit: values.activity_feed_limit,
				scan_exclusions: pathsFrom(values.scan_exclusions),
			});
			reset(values);
			setStatus(__('Settings saved.', 'secqrt'));
		} catch (error) {
			if (
				error instanceof ApiError &&
				Object.keys(error.fieldErrors).length > 0
			) {
				for (const [field, message] of Object.entries(
					error.fieldErrors
				)) {
					if (
						field === 'activity_retention_days' ||
						field === 'activity_feed_limit' ||
						field === 'scan_exclusions'
					) {
						setError(field, { type: 'server', message });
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
			aria-labelledby="secqrt-settings-title"
		>
			<h2 id="secqrt-settings-title" className="secqrt-card__title">
				{__('Activity and retention', 'secqrt')}
			</h2>

			<form className="secqrt-form" onSubmit={onSubmit} noValidate>
				<div className="secqrt-field">
					<label htmlFor="secqrt-retention">
						{__('Keep activity for (days)', 'secqrt')}
					</label>
					<input
						id="secqrt-retention"
						type="number"
						inputMode="numeric"
						min={RETENTION.min}
						max={RETENTION.max}
						aria-invalid={
							errors.activity_retention_days ? true : undefined
						}
						aria-describedby="secqrt-retention-help secqrt-retention-error"
						{...register('activity_retention_days')}
					/>
					<p id="secqrt-retention-help" className="secqrt-muted">
						{sprintf(
							/* translators: 1: smallest allowed value, 2: largest allowed value. */
							__(
								'From %1$d to %2$d days. Older events are deleted once a day.',
								'secqrt'
							),
							RETENTION.min,
							RETENTION.max
						)}
					</p>
					{errors.activity_retention_days && (
						<p
							id="secqrt-retention-error"
							className="secqrt-field__error"
							role="alert"
						>
							{errors.activity_retention_days.message}
						</p>
					)}
				</div>

				<div className="secqrt-field">
					<label htmlFor="secqrt-feed">
						{__('Events shown on the overview', 'secqrt')}
					</label>
					<input
						id="secqrt-feed"
						type="number"
						inputMode="numeric"
						min={FEED.min}
						max={FEED.max}
						aria-invalid={
							errors.activity_feed_limit ? true : undefined
						}
						aria-describedby="secqrt-feed-help secqrt-feed-error"
						{...register('activity_feed_limit')}
					/>
					<p id="secqrt-feed-help" className="secqrt-muted">
						{sprintf(
							/* translators: 1: smallest allowed value, 2: largest allowed value. */
							__('From %1$d to %2$d events.', 'secqrt'),
							FEED.min,
							FEED.max
						)}
					</p>
					{errors.activity_feed_limit && (
						<p
							id="secqrt-feed-error"
							className="secqrt-field__error"
							role="alert"
						>
							{errors.activity_feed_limit.message}
						</p>
					)}
				</div>

				<div className="secqrt-field">
					<label htmlFor="secqrt-exclusions">
						{__('Folders to skip in scans', 'secqrt')}
					</label>
					<textarea
						id="secqrt-exclusions"
						rows={4}
						spellCheck={false}
						aria-invalid={errors.scan_exclusions ? true : undefined}
						aria-describedby="secqrt-exclusions-help secqrt-exclusions-error"
						{...register('scan_exclusions')}
					/>
					<p id="secqrt-exclusions-help" className="secqrt-muted">
						{__(
							'One path per line, relative to the WordPress folder, such as wp-content/cache. SecQRT always skips its own folder.',
							'secqrt'
						)}
					</p>
					{errors.scan_exclusions && (
						<p
							id="secqrt-exclusions-error"
							className="secqrt-field__error"
							role="alert"
						>
							{errors.scan_exclusions.message}
						</p>
					)}
				</div>

				<div className="secqrt-form__actions">
					<button
						type="submit"
						className="secqrt-button secqrt-button--primary"
						disabled={save.isPending || !isDirty}
					>
						{save.isPending
							? __('Saving…', 'secqrt')
							: __('Save settings', 'secqrt')}
					</button>
					<p role="status" className="secqrt-muted">
						{status}
					</p>
				</div>
			</form>
		</section>
	);
}
