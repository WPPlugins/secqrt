=== SecQRT ===
Contributors: aidwebsolutionsllp, jomonthomaslobo1
Tags: security, firewall, malware, login, hardening
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.5.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Protect. Detect. Secure. A lightweight, local-first WordPress security plugin.

== Description ==

SecQRT is a WordPress security plugin from Aidweb Solutions LLP, built for site owners, freelancers, WordPress developers and agencies.

SecQRT checks your site in these ways:

* A security health score built from read-only checks on your configuration, with a recommendation for each failing check that explains the risk, the fix, and how to verify it.
* Hardening checks for inactive plugins and themes, the public REST users list, wp-config.php permissions and application passwords.
* A malware and file integrity scanner that compares WordPress core with the official release, checks known web shell signatures, and flags suspicious code and PHP files in the uploads folder.
* A findings list where you can ignore or resolve each result. Findings close automatically when a complete scan no longer detects them.
* Login protection: failed sign-ins are recorded, and an address is locked out after repeated failures. Blocks can be lifted at any time.
* An application-level firewall: optional XML-RPC sign-in refusal, suspicious URL checks (monitor or block), and an allowlist. It is not a network or edge web application firewall.
* An activity log with severity and event-type filters, search and paging.
* An inventory of installed plugins and themes with their offered updates, and an optional lookup of known vulnerabilities in the NVD database.
* Optional email notifications for critical events, administrator account changes and scan results, and an optional weekly summary.
* Downloadable reports in CSV and HTML.

SecQRT never deletes, moves or edits a file, and never changes your configuration. Scan findings are signals to review, not proof of compromise. SecQRT does not block attacks at the network level, and it is not a full security audit.

Nothing is sent to SecQRT or to any other service operated by the plugin author. The external services used are listed in the External services section.

== Installation ==

1. Upload the `secqrt` folder to `/wp-content/plugins/`, or install the ZIP from the Plugins screen.
2. Activate SecQRT.
3. Open **SecQRT** in the admin menu.

Only administrators can see SecQRT by default.

== Frequently Asked Questions ==

= Does SecQRT block attacks? =

Partly. The firewall runs inside WordPress, after the web server has accepted a request. It refuses requests from addresses that are locked out or blocked, and it can refuse suspicious URLs. It does not stop floods or traffic that never reaches PHP, so it is not a substitute for a network or edge firewall.

= Does SecQRT change my files or settings? =

No. Checks are read-only. Scan findings tell you what to review, and each recommendation explains the manual steps. SecQRT never deletes, moves or edits a file, and never changes wp-config.php.

= Does SecQRT send my data anywhere? =

Only in the cases listed in the External services section. The vulnerability lookup is off until you turn it on, and then it sends the name of each installed plugin and theme. The scanner requests the official WordPress checksum list. Email notifications go to the address you enter, through your own server.

= Why was a finding marked "possible" instead of "affected"? =

A possible match means the vulnerability database names the component but gives no version data for it. Check the advisory before acting. An affected match means the database lists the component and its version range includes the version you have installed.

= Will SecQRT's own files be flagged by the scanner? =

No. The scanner always skips the SecQRT folder, which contains the signature strings it searches for.

= Is uninstalling SecQRT safe? =

Deactivating keeps all data. Deleting the plugin removes its database tables, settings and capabilities.

== External services ==

SecQRT connects to the following external services. Each connection is described below, and the plugin sends only the data listed.

= WordPress.org checksums (api.wordpress.org) =

When a scan runs, SecQRT downloads the official checksum list for your WordPress version and locale, to compare core files. The request contains only those two values. The list is cached for 12 hours.

This service is provided by the WordPress Foundation. Terms: https://wordpress.org/about/policy/ Privacy: https://wordpress.org/about/privacy/

= NVD CVE API (services.nvd.nist.gov) =

This service is used only when you turn on the vulnerability lookup on the Vulnerabilities screen, which is off by default. SecQRT sends the name of each installed plugin and theme, one at a time, to look up matching entries. No site address, user data, version numbers or file content is sent.

This service is provided by the National Institute of Standards and Technology. Terms: https://nvd.nist.gov/developers/terms-of-use Privacy: https://www.nist.gov/privacy-policy

== Privacy ==

SecQRT stores its tables and settings in your WordPress database. It keeps an activity log that is deleted after the retention period you choose, and it records sign-in attempts with the address, username and outcome. Passwords are never received or stored. Deleting the plugin removes its tables and settings.

== Source Code ==

All human-readable source code and build configuration files for SecQRT are included directly inside this plugin package:

* PHP source code: `secqrt.php`, `uninstall.php`, `includes/`, and `composer.json`
* Dashboard TypeScript, React, and CSS source code: `src/`, `package.json`, and `tsconfig.json`
* Compiled dashboard assets: `build/index.js`, `build/index.css`, `build/index-rtl.css`, and `build/index.asset.php`

= Build tools and instructions =

The compiled dashboard assets in `build/` are generated from `src/` using `@wordpress/scripts` (webpack 5) and TypeScript. To regenerate them from the included source:

1. Install Node.js 20 or newer and npm.
2. Run `npm install` in the plugin directory to install the build dependencies listed in `package.json`.
3. Run `npm run build` to compile `src/index.tsx` and `src/app/styles/` into `build/`.

The PSR-4 PHP autoloader in `vendor/` is generated by Composer (`composer install --no-dev --optimize-autoloader`). No third-party runtime PHP packages are bundled.

= Third-party libraries =

WordPress provides `react`, `react-dom`, `react-jsx-runtime`, and `wp-i18n` at runtime (declared in `build/index.asset.php`). The following open-source JavaScript libraries are bundled into `build/index.js`:

* @hookform/resolvers (v3.10.0, MIT) — https://github.com/react-hook-form/resolvers
* @tanstack/react-query (v5.108.7, MIT) — https://github.com/TanStack/query
* lucide-react (v1.91.0, ISC) — https://github.com/lucide-icons/lucide
* react-hook-form (v7.93.0, MIT) — https://github.com/react-hook-form/react-hook-form
* recharts (v3.11.3, MIT) — https://github.com/recharts/recharts (bundles decimal.js-light v2.5.1, MIT — https://github.com/MikeMcl/decimal.js-light)
* zod (v3.25.76, MIT) — https://github.com/colinhacks/zod

== Changelog ==

= 0.5.2 =
* Database schema: bounded composite indexes on the vulnerabilities table so activation succeeds on MySQL installations with a 767-byte InnoDB index limit under utf8mb4.
* Scanner & hardening: discover `WP_CONTENT_DIR`, `WP_PLUGIN_DIR`, and `wp_upload_dir()` outside `ABSPATH` and normalize paths with `wp_normalize_path()`.
* Admin UI: scoped CSS design tokens to `.secqrt-root` and `.secqrt-app` so WordPress admin styles are unaffected.
* Packaging & metadata: bundled human-readable dashboard source (`src/`), build instructions, and third-party library details; updated contributors and plugin URIs.

= 0.5.1 =
* Plugin Check fixes: the activity and findings queries are single prepared statements, so no SQL is assembled at runtime.
* Uninstall removes every option, the checksum cache and every scheduled event.
* Documentation for the WordPress.org submission.

= 0.5.0 =
* Hardening screen with five new read-only checks: inactive plugins and themes, the public REST users list, wp-config.php permissions, and application passwords.
* Activity log screen with severity and event-type filters, search, paging and CSV download. Plugin, theme and role changes are recorded.
* Vulnerabilities screen: installed components, offered updates, and an opt-in NVD lookup. Matches are labelled "affected" only when NVD's version data includes the installed version; name-only matches are labelled as such.
* Email notifications for critical events, administrator changes and scan results, with an optional weekly summary. Off until a recipient is set.
* Reports: findings CSV, activity CSV and an HTML summary, with spreadsheet formula protection and escaped output.
* Accessibility fixes: text colours meet WCAG AA contrast in light and dark schemes.

= 0.4.0 =
* Login protection: sign-in history (no passwords), automatic lockouts after repeated failures, manual blocks and unblocks, and administrator account change events.
* Application-level firewall with XML-RPC sign-in refusal, suspicious URL checks (monitor or block), trusted proxies, and an allowlist.
* Emergency switch: define SECQRT_EMERGENCY_DISABLE as true in wp-config.php to pause all enforcement.

= 0.3.0 =
* Malware and file integrity scanner: WordPress core checksum comparison, unexpected and missing core files, web shell signatures, suspicious code heuristics, and PHP files in uploads.
* Background scanning in batches, resumable after interruption, with cancellation and scan history.
* Findings list with ignore and resolve actions, and automatic resolution when a complete scan no longer finds them.
* Scan exclusions, configured on the Settings screen. SecQRT always skips its own folder.

= 0.2.0 =
* Security health score from nine read-only checks, with recommendations for each failing check.
* Activity log with configurable retention, and a settings screen.

= 0.1.0 =
* Initial engineering foundation: database migrations, capabilities, REST API, admin dashboard shell, and system diagnostics.
