/**
 * Runtime configuration injected by AdminAssets::config_json().
 */
export interface SecqrtConfig {
	/** REST base URL, ending in a slash, e.g. https://site.test/wp-json/secqrt/v1/. */
	restUrl: string;
	/** wp_rest nonce for the current session. Sent as X-WP-Nonce. */
	nonce: string;
	/** Plugin version string. */
	version: string;
	/** Map of SecQRT capability name to whether the current user holds it. */
	capabilities: Record<string, boolean>;
}
