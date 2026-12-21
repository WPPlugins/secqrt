=== SecQRT ===
Contributors: aidwebsolutionsllp, jomonthomaslobo1
Tags: security, firewall, malware, login, hardening
Requires at least: 6.4
Tested up to: 7.2
Requires PHP: 8.1
Stable tag: 0.5.3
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

Nothing is sent to SecQRT or to any other service operated by the plugin author.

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

Only when you run a scan (to request the official WordPress checksum list) or when you enable the optional vulnerability lookup (which is off by default and checks installed plugin and theme names against the NVD database). Email notifications go to the address you enter, through your own server.

= Why was a finding marked "possible" instead of "affected"? =

A possible match means the vulnerability database names the component but gives no version data for it. Check the advisory before acting. An affected match means the database lists the component and its version range includes the version you have installed.

= Will SecQRT's own files be flagged by the scanner? =

No. The scanner always skips the SecQRT folder, which contains the signature strings it searches for.

= Is uninstalling SecQRT safe? =

Deactivating keeps all data. Deleting the plugin removes its database tables, settings and capabilities.

== Privacy ==

SecQRT stores its tables and settings in your WordPress database. It keeps an activity log that is deleted after the retention period you choose, and it records sign-in attempts with the address, username and outcome. Passwords are never received or stored. Deleting the plugin removes its tables and settings.

== Changelog ==

= 0.5.3 =
* Cleaned up readme documentation.

= 0.5.2 =
* Database compatibility: fixed index sizes on the vulnerabilities table for older MySQL installations.
* Scanner & hardening: improved detection of custom content, plugin, and uploads directories and Windows file paths.
* Admin UI: scoped dashboard styles so WordPress admin pages are unaffected.
* Updated plugin metadata and contributors.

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
