import type { SecqrtConfig } from './config';

declare global {
	interface Window {
		secqrtConfig?: SecqrtConfig;
	}
}

export {};
