<?php

if (!defined('ABSPATH')) {
	exit;
}

trait WPLR_Settings_Trait {
	private static function get_settings_defaults() {
		return array(
			'log_dir' => untrailingslashit(WP_CONTENT_DIR) . '/wp-logs',
			'log_file' => 'debug.log',
			'max_size_bytes' => 5 * MB_IN_BYTES,
			'retention_days' => 14,
			'max_archives' => 30,
			'gzip_archives' => 1,
			'separate_logs_enabled' => 0,
			'php_errors_log_file' => 'php-errors.log',
			'plugin_errors_log_file' => 'plugin-errors.log',
			'api_errors_log_file' => 'api-errors.log',
			'growth_alerts_enabled' => 0,
			'growth_alert_threshold_mb_per_hour' => 50,
			'growth_alert_email_enabled' => 0,
		);
	}

	private static function get_settings() {
		$settings = get_option(self::OPTION_KEY, array());
		if (!is_array($settings)) {
			$settings = array();
		}

		return wp_parse_args($settings, self::get_settings_defaults());
	}

	private static function get_status() {
		$status = get_option(self::STATUS_KEY, array());
		if (!is_array($status)) {
			$status = array();
		}
		return $status;
	}

	private static function update_status($data) {
		$status = self::get_status();
		$status = array_merge($status, $data);
		update_option(self::STATUS_KEY, $status, false);
	}

	private static function get_log_dir() {
		if (defined('WPLR_LOG_DIR') && WPLR_LOG_DIR) {
			return untrailingslashit(WPLR_LOG_DIR);
		}

		$settings = self::get_settings();
		return untrailingslashit($settings['log_dir']);
	}

	private static function get_log_file() {
		if (defined('WPLR_LOG_FILE') && WPLR_LOG_FILE) {
			return basename(trim((string) WPLR_LOG_FILE));
		}

		$settings = self::get_settings();
		return basename($settings['log_file']);
	}

	private static function get_log_path() {
		return self::get_log_dir() . '/' . self::get_log_file();
	}

	private static function get_wp_content_debug_log_path() {
		return untrailingslashit(WP_CONTENT_DIR) . '/debug.log';
	}

	private static function get_archive_prefix() {
		$file = self::get_log_file();
		$name = pathinfo($file, PATHINFO_FILENAME);
		return $name ? sanitize_file_name($name) : 'debug';
	}

	private static function get_max_size_bytes() {
		if (defined('WPLR_MAX_SIZE_BYTES') && is_numeric(WPLR_MAX_SIZE_BYTES)) {
			return (int) WPLR_MAX_SIZE_BYTES;
		}

		$settings = self::get_settings();
		return max(1, (int) $settings['max_size_bytes']);
	}

	private static function get_retention_days() {
		if (defined('WPLR_RETENTION_DAYS') && is_numeric(WPLR_RETENTION_DAYS)) {
			return max(1, (int) WPLR_RETENTION_DAYS);
		}

		$settings = self::get_settings();
		return max(1, (int) $settings['retention_days']);
	}

	private static function get_max_archives() {
		if (defined('WPLR_MAX_ARCHIVES') && is_numeric(WPLR_MAX_ARCHIVES)) {
			return max(1, (int) WPLR_MAX_ARCHIVES);
		}

		$settings = self::get_settings();
		return max(1, (int) $settings['max_archives']);
	}

	private static function use_gzip() {
		if (defined('WPLR_GZIP_ARCHIVES')) {
			return (bool) WPLR_GZIP_ARCHIVES;
		}

		$settings = self::get_settings();
		return !empty($settings['gzip_archives']);
	}

	private static function ensure_log_dir() {
		$dir = self::get_log_dir();
		if (!is_dir($dir)) {
			wp_mkdir_p($dir);
		}
	}

	private static function align_runtime_log_destination() {
		// Runtime error_log override via ini_set() is intentionally avoided for WordPress.org compliance.
		// The supported path is controlled by WP_DEBUG_LOG in wp-config.php.
	}

	private static function format_ts($ts) {
		$ts = (int) $ts;
		if ($ts <= 0) {
			return 'Never';
		}
		return gmdate('Y-m-d H:i:s', $ts) . ' UTC';
	}

	private static function separate_logs_enabled() {
		if (defined('WPLR_SEPARATE_LOGS_ENABLED')) {
			return (bool) WPLR_SEPARATE_LOGS_ENABLED;
		}
		$settings = self::get_settings();
		return !empty($settings['separate_logs_enabled']);
	}

	private static function get_separate_log_file($type) {
		$settings = self::get_settings();
		$key_map = array(
			'php' => 'php_errors_log_file',
			'plugin' => 'plugin_errors_log_file',
			'api' => 'api_errors_log_file',
		);
		$const_map = array(
			'php' => 'WPLR_PHP_ERRORS_LOG_FILE',
			'plugin' => 'WPLR_PLUGIN_ERRORS_LOG_FILE',
			'api' => 'WPLR_API_ERRORS_LOG_FILE',
		);

		if (isset($const_map[$type]) && defined($const_map[$type])) {
			return basename((string) constant($const_map[$type]));
		}
		if (!isset($key_map[$type])) {
			return '';
		}
		return basename((string) $settings[$key_map[$type]]);
	}

	private static function get_separate_log_paths() {
		$dir = self::get_log_dir();
		return array(
			'php' => $dir . '/' . self::get_separate_log_file('php'),
			'plugin' => $dir . '/' . self::get_separate_log_file('plugin'),
			'api' => $dir . '/' . self::get_separate_log_file('api'),
		);
	}

	private static function growth_alerts_enabled() {
		if (defined('WPLR_GROWTH_ALERTS_ENABLED')) {
			return (bool) WPLR_GROWTH_ALERTS_ENABLED;
		}
		$settings = self::get_settings();
		return !empty($settings['growth_alerts_enabled']);
	}

	private static function growth_alert_email_enabled() {
		if (defined('WPLR_GROWTH_ALERT_EMAIL_ENABLED')) {
			return (bool) WPLR_GROWTH_ALERT_EMAIL_ENABLED;
		}
		$settings = self::get_settings();
		return !empty($settings['growth_alert_email_enabled']);
	}

	private static function get_growth_alert_threshold_mb_per_hour() {
		if (defined('WPLR_GROWTH_ALERT_THRESHOLD_MB_PER_HOUR') && is_numeric(WPLR_GROWTH_ALERT_THRESHOLD_MB_PER_HOUR)) {
			return max(1, (float) WPLR_GROWTH_ALERT_THRESHOLD_MB_PER_HOUR);
		}
		$settings = self::get_settings();
		return max(1, (float) $settings['growth_alert_threshold_mb_per_hour']);
	}

	private static function config_editor_enabled() {
		return defined('WPLR_ENABLE_CONFIG_EDITOR') && (bool) WPLR_ENABLE_CONFIG_EDITOR;
	}
}
