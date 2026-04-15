<?php

if (!defined('ABSPATH')) {
	exit;
}

trait WPLR_Rotation_Trait {
	public static function activate() {
		self::ensure_log_dir();
		self::align_runtime_log_destination();

		if (!wp_next_scheduled(self::CRON_HOOK)) {
			wp_schedule_event(time() + MINUTE_IN_SECONDS, 'hourly', self::CRON_HOOK);
		}
	}

	public static function deactivate() {
		$timestamp = wp_next_scheduled(self::CRON_HOOK);
		if ($timestamp) {
			wp_unschedule_event($timestamp, self::CRON_HOOK);
		}
	}

	private static function maybe_migrate_legacy_wp_content_log() {
		$legacy = self::get_wp_content_debug_log_path();
		$target = self::get_log_path();

		if ($legacy === $target || !is_file($legacy)) {
			return array('moved' => false, 'cleaned' => false, 'reason' => '');
		}

		self::ensure_log_dir();

		$legacy_data = file_get_contents($legacy);
		if ($legacy_data === false) {
			return array('moved' => false, 'cleaned' => false, 'reason' => __('Could not read legacy wp-content/debug.log.', 'debug-log-rotate'));
		}

		$append_mode = is_file($target);
		$write_flags = $append_mode ? FILE_APPEND : 0;
		if (file_put_contents($target, $legacy_data, $write_flags) === false) {
			return array('moved' => false, 'cleaned' => false, 'reason' => __('Could not write legacy log into configured log path.', 'debug-log-rotate'));
		}

		if (!wp_delete_file($legacy)) {
			return array('moved' => false, 'cleaned' => false, 'reason' => __('Copied legacy log but failed to remove wp-content/debug.log.', 'debug-log-rotate'));
		}

		self::update_status(array(
			'last_migrated' => time(),
			'last_migrated_from' => $legacy,
		));

		$message = $append_mode
			? __('Merged legacy wp-content/debug.log into configured log and removed legacy file.', 'debug-log-rotate')
			: __('Moved wp-content/debug.log to configured log path and removed legacy file.', 'debug-log-rotate');

		return array('moved' => true, 'cleaned' => true, 'reason' => $message);
	}

	public static function maybe_rotate($force = false) {
		self::ensure_log_dir();
		self::align_runtime_log_destination();

		$dir = self::get_log_dir();
		$log = self::get_log_path();
		$result = array(
			'rotated' => false,
			'reason' => '',
			'deleted_archives' => 0,
			'migration_note' => '',
		);

		if (get_transient('wplr_rotation_lock')) {
			$result['reason'] = __('Another rotation process is running.', 'debug-log-rotate');
			return $result;
		}
		set_transient('wplr_rotation_lock', 1, MINUTE_IN_SECONDS);

		if (!is_dir($dir)) {
			delete_transient('wplr_rotation_lock');
			$result['reason'] = __('Log directory is not available.', 'debug-log-rotate');
			self::update_status(array(
				'last_run' => time(),
				'last_result' => 'dir_missing',
			));
			return $result;
		}

		$migration = self::maybe_migrate_legacy_wp_content_log();
		if (!empty($migration['reason'])) {
			$result['migration_note'] = $migration['reason'];
		}

		clearstatcache(true, $log);
		$size = is_file($log) ? filesize($log) : 0;
		self::maybe_trigger_growth_alert((int) $size);

		if ($size === false) {
			$result['reason'] = __('Could not read log file size.', 'debug-log-rotate');
			$result['deleted_archives'] = self::cleanup_archives($dir);
			self::update_status(array(
				'last_run' => time(),
				'last_cleanup' => time(),
				'last_result' => 'size_read_failed',
				'last_cleanup_deleted' => $result['deleted_archives'],
			));
			delete_transient('wplr_rotation_lock');
			return $result;
		}

		if (!is_file($log)) {
			$result['reason'] = __('Log file not found.', 'debug-log-rotate');
			if (!empty($result['migration_note'])) {
				$result['reason'] .= ' ' . $result['migration_note'];
			}
			$result['deleted_archives'] = self::cleanup_archives($dir);
			self::update_status(array(
				'last_run' => time(),
				'last_cleanup' => time(),
				'last_result' => 'log_missing',
				'last_cleanup_deleted' => $result['deleted_archives'],
			));
			delete_transient('wplr_rotation_lock');
			return $result;
		}

		$threshold = self::get_max_size_bytes();
		if (!$force && $size < $threshold) {
			$result['reason'] = __('Log size is below rotate threshold.', 'debug-log-rotate');
			$result['deleted_archives'] = self::cleanup_archives($dir);
			self::update_status(array(
				'last_run' => time(),
				'last_cleanup' => time(),
				'last_result' => 'below_threshold',
				'last_cleanup_deleted' => $result['deleted_archives'],
			));
			delete_transient('wplr_rotation_lock');
			return $result;
		}

		if ($force && $size <= 0) {
			$result['reason'] = __('Log file is empty, nothing to rotate.', 'debug-log-rotate');
			if (!empty($result['migration_note'])) {
				$result['reason'] .= ' ' . $result['migration_note'];
			}
			$result['deleted_archives'] = self::cleanup_archives($dir);
			self::update_status(array(
				'last_run' => time(),
				'last_cleanup' => time(),
				'last_result' => 'empty_log',
				'last_cleanup_deleted' => $result['deleted_archives'],
			));
			delete_transient('wplr_rotation_lock');
			return $result;
		}

		$archive = $dir . '/' . self::get_archive_prefix() . '-' . gmdate('Ymd-His') . '.log';
		if (copy($log, $archive) && wp_delete_file($log)) {
			self::write_to_separate_logs_from_file($archive);
			if (!is_file($log)) {
				file_put_contents($log, '');
			}

			if (self::use_gzip() && function_exists('gzopen') && is_file($archive)) {
				self::gzip_file($archive);
			}

			$result['rotated'] = true;
			$result['reason'] = __('Rotation complete.', 'debug-log-rotate');
			if (!empty($result['migration_note'])) {
				$result['reason'] .= ' ' . $result['migration_note'];
			}
			self::update_status(array(
				'last_rotated' => time(),
				'last_rotated_size' => (int) $size,
			));
		} else {
			$result['reason'] = __('Could not rename log file during rotation.', 'debug-log-rotate');
		}

		$result['deleted_archives'] = self::cleanup_archives($dir);
		self::update_status(array(
			'last_run' => time(),
			'last_cleanup' => time(),
			'last_result' => $result['rotated'] ? 'rotated' : 'rotate_failed',
			'last_cleanup_deleted' => $result['deleted_archives'],
		));

		delete_transient('wplr_rotation_lock');
		return $result;
	}

	private static function gzip_file($file) {
		$gz_file = $file . '.gz';
		$data = file_get_contents($file);
		if ($data === false) {
			return;
		}

		$gz_data = gzencode($data, 9);
		if ($gz_data === false) {
			return;
		}

		if (file_put_contents($gz_file, $gz_data) === false) {
			return;
		}

		wp_delete_file($file);
	}

	private static function cleanup_archives($dir) {
		$pattern = $dir . '/' . self::get_archive_prefix() . '-*.log*';
		$files = glob($pattern);
		if (!$files) {
			return 0;
		}

		$cutoff = time() - (self::get_retention_days() * DAY_IN_SECONDS);
		$archives = array();
		$deleted = 0;

		foreach ($files as $file) {
			if (!is_file($file)) {
				continue;
			}
			$mtime = filemtime($file);
			if ($mtime !== false && $mtime < $cutoff) {
				if (wp_delete_file($file)) {
					$deleted++;
				}
				continue;
			}
			$archives[] = $file;
		}

		usort($archives, function ($a, $b) {
			$ta = filemtime($a);
			$tb = filemtime($b);
			return (int) $tb - (int) $ta;
		});

		$max = self::get_max_archives();
		if (count($archives) > $max) {
			for ($i = $max; $i < count($archives); $i++) {
				if (wp_delete_file($archives[$i])) {
					$deleted++;
				}
			}
		}

		return $deleted;
	}

	public static function run_cleanup_now() {
		self::ensure_log_dir();
		return self::cleanup_archives(self::get_log_dir());
	}

	public static function get_stats_snapshot() {
		$status = self::get_status();
		$health = self::get_health_report();
		$archives = glob(self::get_log_dir() . '/' . self::get_archive_prefix() . '-*.log*');
		if (!$archives) {
			$archives = array();
		}

		return array(
			'log_file' => $health['log_file'],
			'log_exists' => $health['log_exists'],
			'log_size' => $health['log_size_human'],
			'next_rotation' => $health['next_cron'],
			'archive_count' => count($archives),
			'last_run' => self::format_ts(isset($status['last_run']) ? $status['last_run'] : 0),
			'last_rotation' => self::format_ts(isset($status['last_rotated']) ? $status['last_rotated'] : 0),
			'last_cleanup' => self::format_ts(isset($status['last_cleanup']) ? $status['last_cleanup'] : 0),
			'last_result' => isset($status['last_result']) ? (string) $status['last_result'] : __('Never run', 'debug-log-rotate'),
		);
	}

	public static function handle_rotate_now() {
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('Unauthorized', 'debug-log-rotate'));
		}

		check_admin_referer('wplr_rotate_now');

		$result = self::maybe_rotate(true);
		$notice = $result['rotated'] ? 'rotated' : 'not_rotated';
		$reason = rawurlencode($result['reason']);
		$deleted = (int) $result['deleted_archives'];

		$redirect = wp_get_referer();
		if (!$redirect) {
			$redirect = admin_url('options-general.php?page=wplr-settings');
		}

		$redirect = add_query_arg(
			array(
				'wplr_notice' => $notice,
				'wplr_reason' => $reason,
				'wplr_deleted' => $deleted,
			),
			$redirect
		);

		wp_safe_redirect($redirect);
		exit;
	}

	private static function write_to_separate_logs_from_file($source_file) {
		if (!self::separate_logs_enabled() || !is_file($source_file) || !is_readable($source_file)) {
			return;
		}

		$paths = self::get_separate_log_paths();
		$lines = file($source_file);
		if (!is_array($lines) || empty($lines)) {
			return;
		}

		$buckets = array(
			'php' => '',
			'plugin' => '',
			'api' => '',
		);
		foreach ($lines as $line) {
			$type = self::classify_log_line($line);
			if (isset($buckets[$type])) {
				$buckets[$type] .= $line;
			}
		}

		foreach ($buckets as $type => $content) {
			if ($content !== '' && !empty($paths[$type])) {
				file_put_contents($paths[$type], $content, FILE_APPEND);
			}
		}
	}

	private static function classify_log_line($line) {
		$l = strtolower((string) $line);

		if (
			strpos($l, '/wp-content/plugins/') !== false ||
			strpos($l, '\\wp-content\\plugins\\') !== false ||
			strpos($l, 'plugin') !== false
		) {
			return 'plugin';
		}

		if (
			strpos($l, 'wp-json') !== false ||
			strpos($l, 'rest api') !== false ||
			strpos($l, 'rest_') !== false ||
			strpos($l, 'curl') !== false ||
			strpos($l, 'api') !== false
		) {
			return 'api';
		}

		return 'php';
	}

	private static function maybe_trigger_growth_alert($current_size_bytes) {
		if (!self::growth_alerts_enabled()) {
			return;
		}

		$status = self::get_status();
		$now = time();
		$prev_size = isset($status['growth_last_size_bytes']) ? (int) $status['growth_last_size_bytes'] : -1;
		$prev_ts = isset($status['growth_last_sample_ts']) ? (int) $status['growth_last_sample_ts'] : 0;

		self::update_status(array(
			'growth_last_size_bytes' => (int) $current_size_bytes,
			'growth_last_sample_ts' => $now,
		));

		if ($prev_size < 0 || $prev_ts <= 0 || $now <= $prev_ts || $current_size_bytes <= $prev_size) {
			return;
		}

		$delta_bytes = $current_size_bytes - $prev_size;
		$delta_seconds = $now - $prev_ts;
		if ($delta_seconds <= 0) {
			return;
		}

		$growth_bytes_per_hour = ($delta_bytes / $delta_seconds) * HOUR_IN_SECONDS;
		$threshold_bytes_per_hour = self::get_growth_alert_threshold_mb_per_hour() * MB_IN_BYTES;

		if ($growth_bytes_per_hour < $threshold_bytes_per_hour) {
			return;
		}

		$growth_mb_per_hour = round($growth_bytes_per_hour / MB_IN_BYTES, 2);
		$threshold_mb = self::get_growth_alert_threshold_mb_per_hour();
		self::update_status(array(
			'growth_alert_last_ts' => $now,
			'growth_alert_last_rate_mb_per_hour' => $growth_mb_per_hour,
			'growth_alert_last_threshold_mb_per_hour' => $threshold_mb,
		));

		if (!self::growth_alert_email_enabled()) {
			return;
		}

		$last_mail_ts = isset($status['growth_alert_last_mail_ts']) ? (int) $status['growth_alert_last_mail_ts'] : 0;
		if ($last_mail_ts > 0 && ($now - $last_mail_ts) < (6 * HOUR_IN_SECONDS)) {
			return;
		}

		$to = get_option('admin_email');
		if (!$to) {
			return;
		}

		$subject = __('[WP Log Rotate] debug.log growth alert', 'debug-log-rotate');
		$message = __('Log:', 'debug-log-rotate') . ' ' . self::get_log_path() . "\n";
		$message .= __('Current size:', 'debug-log-rotate') . ' ' . size_format($current_size_bytes) . "\n";
		$message .= __('Growth rate:', 'debug-log-rotate') . ' ' . $growth_mb_per_hour . " MB/hour\n";
		$message .= __('Threshold:', 'debug-log-rotate') . ' ' . $threshold_mb . " MB/hour\n";
		$message .= __('Time:', 'debug-log-rotate') . ' ' . self::format_ts($now) . "\n";

		if (wp_mail($to, $subject, $message)) {
			self::update_status(array('growth_alert_last_mail_ts' => $now));
		}
	}

	private static function get_health_report() {
		$log_dir = self::get_log_dir();
		$log_file = self::get_log_path();
		$legacy_log = self::get_wp_content_debug_log_path();
		$next = wp_next_scheduled(self::CRON_HOOK);
		$size = is_file($log_file) ? filesize($log_file) : 0;

		return array(
			'log_dir' => $log_dir,
			'dir_exists' => is_dir($log_dir) ? __('Yes', 'debug-log-rotate') : __('No', 'debug-log-rotate'),
			'dir_writable' => is_dir($log_dir) ? (wp_is_writable($log_dir) ? __('Yes', 'debug-log-rotate') : __('No', 'debug-log-rotate')) : __('No', 'debug-log-rotate'),
			'log_file' => $log_file,
			'log_exists' => is_file($log_file) ? __('Yes', 'debug-log-rotate') : __('No', 'debug-log-rotate'),
			'log_size_human' => size_format($size),
			'rotate_threshold_human' => size_format(self::get_max_size_bytes()),
			'legacy_log_file' => $legacy_log,
			'legacy_log_exists' => is_file($legacy_log) ? __('Yes', 'debug-log-rotate') : __('No', 'debug-log-rotate'),
			'next_cron' => $next ? self::format_ts($next) : __('Not scheduled', 'debug-log-rotate'),
		);
	}

	private static function get_top_recurring_errors($max_items = 10) {
		$path = self::get_log_path();
		if (!is_file($path) || !is_readable($path)) {
			return array(
				'lines_analyzed' => 0,
				'items' => array(),
				'message' => __('Log file is not available or readable.', 'debug-log-rotate'),
			);
		}

		$lines = self::read_recent_lines($path, 1200, 2 * MB_IN_BYTES);
		if (empty($lines)) {
			return array(
				'lines_analyzed' => 0,
				'items' => array(),
				'message' => __('No recent lines found in the log.', 'debug-log-rotate'),
			);
		}

		$counts = array();
		foreach ($lines as $line) {
			$key = self::normalize_error_signature($line);
			if ($key === '') {
				continue;
			}
			if (!isset($counts[$key])) {
				$counts[$key] = 0;
			}
			$counts[$key]++;
		}

		if (empty($counts)) {
			return array(
				'lines_analyzed' => count($lines),
				'items' => array(),
				'message' => __('No parseable error patterns found in recent log lines.', 'debug-log-rotate'),
			);
		}

		arsort($counts);
		$items = array();
		foreach ($counts as $sig => $count) {
			$items[] = array(
				'signature' => $sig,
				'count' => $count,
			);
			if (count($items) >= $max_items) {
				break;
			}
		}

		return array(
			'lines_analyzed' => count($lines),
			'items' => $items,
			'message' => '',
		);
	}

	private static function read_recent_lines($path, $max_lines, $max_bytes) {
		$size = filesize($path);
		if ($size === false || $size <= 0) {
			return array();
		}

		$offset = max(0, $size - $max_bytes);
		$length = min($size, $max_bytes);
		$chunk = file_get_contents($path, false, null, $offset, $length);
		if (!is_string($chunk) || $chunk === '') {
			return array();
		}

		if ($offset > 0) {
			$chunk = preg_replace('/^[^\n]*\n/', '', $chunk, 1);
			if (!is_string($chunk)) {
				return array();
			}
		}

		$lines = preg_split('/\r\n|\r|\n/', $chunk);
		if (!is_array($lines)) {
			return array();
		}
		$lines = array_values(array_filter(array_map('trim', $lines), 'strlen'));
		if (count($lines) > $max_lines) {
			$lines = array_slice($lines, -1 * $max_lines);
		}
		return $lines;
	}

	private static function normalize_error_signature($line) {
		$line = preg_replace('/^\[[^\]]+\]\s*/', '', $line);
		$line = trim((string) $line);
		if ($line === '') {
			return '';
		}

		if (!preg_match('/(PHP\s+(Fatal error|Warning|Notice|Parse error|Deprecated|Strict Standards))/i', $line) && stripos($line, 'error') === false && stripos($line, 'exception') === false) {
			return '';
		}

		$line = preg_replace('/\s+in\s+[^\s]+\s+on\s+line\s+\d+/i', '', $line);
		$line = preg_replace('/\b0x[0-9a-f]+\b/i', '0x#', $line);
		$line = preg_replace('/\b\d+\b/', '#', $line);
		$line = preg_replace('/\s+/', ' ', $line);
		$line = trim($line);

		if (strlen($line) > 180) {
			$line = substr($line, 0, 180) . '...';
		}

		return $line;
	}
}
