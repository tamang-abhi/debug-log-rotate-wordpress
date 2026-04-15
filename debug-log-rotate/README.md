# WP Log Rotate

This plugin rotates `debug.log` in `wp-content/wp-logs`.

## 1) Install

Place this folder in `wp-content/plugins/debug-log-rotate` and activate **WP Log Rotate**.

Then open: `Settings -> WP Log Rotate`.

## 2) Point WordPress debug log to wp-content/wp-logs

In `wp-config.php`, set:

```php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', __DIR__ . '/wp-content/wp-logs/debug.log');
define('WP_DEBUG_DISPLAY', false);
```

## 3) Rotation defaults

- Rotate when `wp-content/wp-logs/debug.log` exceeds `5 MB`
- Run check hourly via WP-Cron
- Keep archives for `14` days
- Keep at most `30` archive files
- Compress archives as `.gz`

## 4) Admin features

- `Rotate Now` button for manual rotation tests
- On each rotate cycle (manual or cron), if `wp-content/debug.log` exists and configured log path is different, plugin moves/merges it into configured log path and removes the legacy file.
- `Overview` tab:
  - `Health Check` panel:
  - Log directory path
  - Directory exists/writable
  - Active log file exists/size
  - Legacy `wp-content/debug.log` existence
  - Next cron run
  - Last run/rotation/cleanup status
  - Last growth alert and growth rate
  - One-click Safe Debug Mode toggle (updates `wp-config.php`)
- `Logs` tab:
  - Log viewer (tail of last 200 lines)
  - Download current active log
  - Error-level summary counts (Fatal, Warning, Deprecated, Notice, Parse, Strict, Exception, Other)
  - `Top Recurring Errors` report from recent lines
- `About` tab:
  - Full plugin feature and functionality summary
  - Recommended `wp-config.php` debug block
  - Developer details
- Optional separate logs from rotated archives:
  - `php-errors.log`
  - `plugin-errors.log`
  - `api-errors.log`
- Optional threshold growth alerts for `debug.log` (MB/hour), with optional admin email notifications

## 5) Optional constants

Set these in `wp-config.php` to override defaults:

```php
define('WPLR_LOG_DIR', WP_CONTENT_DIR . '/wp-logs');
define('WPLR_LOG_FILE', 'debug.log');
define('WPLR_MAX_SIZE_BYTES', 5 * 1024 * 1024);
define('WPLR_RETENTION_DAYS', 14);
define('WPLR_MAX_ARCHIVES', 30);
define('WPLR_GZIP_ARCHIVES', true);
define('WPLR_SEPARATE_LOGS_ENABLED', true);
define('WPLR_PHP_ERRORS_LOG_FILE', 'php-errors.log');
define('WPLR_PLUGIN_ERRORS_LOG_FILE', 'plugin-errors.log');
define('WPLR_API_ERRORS_LOG_FILE', 'api-errors.log');
define('WPLR_GROWTH_ALERTS_ENABLED', true);
define('WPLR_GROWTH_ALERT_THRESHOLD_MB_PER_HOUR', 50);
define('WPLR_GROWTH_ALERT_EMAIL_ENABLED', true);
```

If any of these constants are defined, they override values saved in the admin page.

## 6) Important note about where WordPress writes logs

For best reliability, keep `WP_DEBUG_LOG` pointed to the same file shown in plugin settings (default: `__DIR__ . '/wp-content/wp-logs/debug.log'`).
The plugin also aligns runtime `error_log` to the configured path when active, but `wp-config.php` is still the primary source of truth.

## 7) WP-CLI

```bash
wp wplr rotate
wp wplr rotate --force=0
wp wplr stats
wp wplr cleanup
```

## 8) Developer

- Name: Abhimanue Tamang
- Email: tamang.abhimanue@gmail.com

## 9) Safe Debug Mode (Important)

For WordPress.org-friendly safety defaults, editing `wp-config.php` from plugin UI is disabled by default.

If you explicitly want to enable the one-click Safe Debug Mode editor, add this to `wp-config.php`:

```php
define('WPLR_ENABLE_CONFIG_EDITOR', true);
```
