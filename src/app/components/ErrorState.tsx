import { __ } from '@wordpress/i18n';

interface ErrorStateProps {
	message: string;
	onRetry?: () => void;
}

/**
 * Error panel with an optional retry action.
 */
export function ErrorState({ message, onRetry }: ErrorStateProps) {
	return (
		<div className="secqrt-error" role="alert">
			<p>{message}</p>
			{onRetry && (
				<button
					type="button"
					className="secqrt-button secqrt-button--secondary"
					onClick={onRetry}
				>
					{__('Try again', 'secqrt')}
				</button>
			)}
		</div>
	);
}
