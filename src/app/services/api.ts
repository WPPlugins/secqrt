import type { z } from 'zod';
import type { SecqrtConfig } from '../types/config';

/**
 * Error raised for any failed SecQRT API call. The message is safe to show to users;
 * raw server responses are never exposed. Field errors come from validation responses only.
 */
export class ApiError extends Error {
	public readonly status: number;
	public readonly fieldErrors: Record<string, string>;

	constructor(
		message: string,
		status: number,
		fieldErrors: Record<string, string> = {}
	) {
		super(message);
		this.name = 'ApiError';
		this.status = status;
		this.fieldErrors = fieldErrors;
	}
}

/**
 * Maps an HTTP status to a user-facing message.
 *
 * @param status        HTTP status code.
 * @param serverMessage Message from the server body, used only for validation, conflict and not-found responses.
 * @return Safe, generic message.
 */
export function messageForStatus(
	status: number,
	serverMessage?: string | null
): string {
	if (status === 401 || status === 403) {
		return 'Your session may have expired, or you do not have permission. Reload the page and try again.';
	}

	// Validation, conflict and not-found messages are written by SecQRT in translated, user-facing copy.
	if ([400, 404, 409].includes(status) && serverMessage) {
		return serverMessage;
	}

	if (status >= 500) {
		return 'SecQRT could not complete the request. Try again in a moment.';
	}

	return 'The request could not be completed.';
}

/**
 * Reads the message field of a REST error body, if it is a string.
 *
 * @param body Parsed response body.
 * @return The message, or null.
 */
function serverMessageFrom(body: unknown): string | null {
	if (typeof body !== 'object' || body === null || !('message' in body)) {
		return null;
	}

	const message = (body as { message: unknown }).message;

	return typeof message === 'string' && message !== '' ? message : null;
}

/**
 * Extracts per-field validation messages from a WordPress REST error body, if present.
 *
 * @param body Parsed response body.
 * @return Map of field name to message. Empty when the body has no field errors.
 */
function fieldErrorsFrom(body: unknown): Record<string, string> {
	if (typeof body !== 'object' || body === null || !('data' in body)) {
		return {};
	}

	const data = (body as { data: unknown }).data;

	if (typeof data !== 'object' || data === null || !('fields' in data)) {
		return {};
	}

	const fields = (data as { fields: unknown }).fields;

	if (typeof fields !== 'object' || fields === null) {
		return {};
	}

	return Object.fromEntries(
		Object.entries(fields).filter(
			(entry): entry is [string, string] => typeof entry[1] === 'string'
		)
	);
}

interface RequestOptions<T> {
	method?: 'GET' | 'POST';
	body?: unknown;
	schema: z.ZodType<T>;
}

/**
 * Performs an authenticated request against the SecQRT REST API and validates the response.
 *
 * @param config  Runtime configuration (base URL and nonce).
 * @param path    Path relative to the REST base, e.g. "dashboard".
 * @param options Request method, optional JSON body, and the schema the response must satisfy.
 * @return Parsed and validated response.
 * @throws ApiError on network failure, non-2xx status, or a response that fails validation.
 */
export async function request<T>(
	config: SecqrtConfig,
	path: string,
	options: RequestOptions<T>
): Promise<T> {
	const { method = 'GET', body, schema } = options;
	const headers: Record<string, string> = {
		Accept: 'application/json',
		'X-WP-Nonce': config.nonce,
	};

	if (body !== undefined) {
		headers['Content-Type'] = 'application/json';
	}

	let response: Response;

	try {
		response = await fetch(new URL(path, config.restUrl).toString(), {
			method,
			credentials: 'same-origin',
			headers,
			body: body === undefined ? undefined : JSON.stringify(body),
		});
	} catch {
		throw new ApiError(
			'SecQRT could not reach the site. Check your connection and try again.',
			0
		);
	}

	const payload: unknown = await response.json().catch(() => null);

	if (!response.ok) {
		throw new ApiError(
			messageForStatus(response.status, serverMessageFrom(payload)),
			response.status,
			fieldErrorsFrom(payload)
		);
	}

	const parsed = schema.safeParse(payload);

	if (!parsed.success) {
		throw new ApiError(
			'SecQRT received a response it does not understand. Reload the page to retry.',
			response.status
		);
	}

	return parsed.data;
}

/**
 * Downloads a report. The request carries the nonce, so the file is never exposed through a plain link.
 *
 * @param config   Runtime configuration.
 * @param path     Report path relative to the REST base, including any query string.
 * @param fallback File name to save as.
 * @throws ApiError when the request fails. The file is saved only when the response is successful.
 */
export async function downloadReport(
	config: SecqrtConfig,
	path: string,
	fallback: string
): Promise<void> {
	let response: Response;

	try {
		response = await fetch(new URL(path, config.restUrl).toString(), {
			credentials: 'same-origin',
			headers: { 'X-WP-Nonce': config.nonce },
		});
	} catch {
		throw new ApiError(
			'SecQRT could not reach the site. Check your connection and try again.',
			0
		);
	}

	if (!response.ok) {
		throw new ApiError(messageForStatus(response.status), response.status);
	}

	const url = URL.createObjectURL(await response.blob());
	const link = document.createElement('a');

	link.href = url;
	link.download = fallback;
	document.body.appendChild(link);
	link.click();
	link.remove();
	URL.revokeObjectURL(url);
}

/**
 * Convenience wrapper for GET requests.
 *
 * @param config Runtime configuration.
 * @param path   Path relative to the REST base.
 * @param schema Response schema.
 * @return Validated response.
 */
export function getResource<T>(
	config: SecqrtConfig,
	path: string,
	schema: z.ZodType<T>
): Promise<T> {
	return request(config, path, { schema });
}
