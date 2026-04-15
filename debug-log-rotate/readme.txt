=== Debug Log Rotate ===
Contributors: abhimanue
Donate link: https://abhimanue.tamang.com
Tags: logs, debug, rotation, maintenance, monitoring
Requires at least: 5.8
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.5.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Rotate and manage WordPress debug logs with retention, health checks, log viewer, alerts, and WP-CLI support.

== Description ==

Debug Log Rotate helps prevent oversized debug logs and improves troubleshooting visibility.

Features include:

* Scheduled log rotation (WP-Cron) and manual Rotate Now action.
* Configurable rotate threshold, retention days, max archives, and gzip compression.
* Health Check dashboard with path, writable checks, schedule, and last run status.
* Logs tab with tail viewer (last 200 lines), download, and error-level summary.
* Top recurring error signatures from recent log lines.
* Optional separate logs from rotated archives:
  * php-errors.log
  * plugin-errors.log
  * api-errors.log
* Optional debug log growth alerts (MB/hour), with optional admin email.
* WP-CLI commands:
  * wp wplr rotate
  * wp wplr stats
  * wp wplr cleanup
* Translation-ready (`Text Domain: debug-log-rotate`).

Recommended in `wp-config.php`:

`define('WP_DEBUG_LOG', __DIR__ . '/wp-content/wp-logs/debug.log');`

Note:
By default, editing `wp-config.php` from plugin UI is disabled in this build.
You can explicitly enable it by defining:
`define('WPLR_ENABLE_CONFIG_EDITOR', true);`

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/`.
2. Activate **Debug Log Rotate** from the Plugins page.
3. Go to **Settings -> Debug Log Rotate**.
4. Configure your rotation preferences.

== Frequently Asked Questions ==

= Why does wp-content/debug.log still appear sometimes? =

WordPress writes to the path configured in `WP_DEBUG_LOG`. If that path is different from plugin settings, the legacy log can reappear.

= Does this plugin replace server logrotate? =

No. Server-level rotation is still recommended for high-traffic environments.

== Changelog ==

= 1.5.0 =
* Added WordPress.org-ready packaging files.
* Added About tab with feature summary and developer details.
* Improved i18n coverage for user-facing strings.
* Disabled wp-config editor by default unless explicitly enabled.

= 1.4.1 =
* Added i18n bootstrapping and text domain/domain path metadata.

== Upgrade Notice ==

= 1.5.0 =
Recommended update for WordPress.org packaging and safer defaults.
