import { createContext, useContext, type ReactNode } from 'react';
import type { SecqrtConfig } from '../types/config';

const ConfigContext = createContext<SecqrtConfig | null>(null);

/**
 * Provides the runtime configuration to the React tree.
 */
export function ConfigProvider({
	value,
	children,
}: {
	value: SecqrtConfig;
	children: ReactNode;
}) {
	return (
		<ConfigContext.Provider value={value}>
			{children}
		</ConfigContext.Provider>
	);
}

/**
 * Returns the runtime configuration.
 *
 * @throws Error when used outside ConfigProvider. This is a programming error, not a user error.
 */
export function useConfig(): SecqrtConfig {
	const config = useContext(ConfigContext);

	if (null === config) {
		throw new Error('useConfig must be used inside ConfigProvider.');
	}

	return config;
}
