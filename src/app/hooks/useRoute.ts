import { useEffect, useState } from 'react';
import { NAVIGATION, type RouteKey } from '../config/navigation';

const DEFAULT_ROUTE: RouteKey = 'overview';

/**
 * Maps a location hash such as "#/scanner" to a known route key.
 *
 * @param hash Location hash, including the leading "#".
 * @return A known route key. Unknown or empty hashes resolve to the Overview.
 */
export function resolveRoute(hash: string): RouteKey {
	const key = hash.replace(/^#\/?/, '');
	const match = NAVIGATION.find((item) => item.key === key);

	return match ? match.key : DEFAULT_ROUTE;
}

/**
 * Tracks the current SecQRT section using the URL hash, so no router dependency is needed.
 *
 * @return Current route key.
 */
export function useRoute(): RouteKey {
	const [hash, setHash] = useState(() => window.location.hash);

	useEffect(() => {
		const onChange = (): void => setHash(window.location.hash);

		window.addEventListener('hashchange', onChange);

		return () => window.removeEventListener('hashchange', onChange);
	}, []);

	return resolveRoute(hash);
}
