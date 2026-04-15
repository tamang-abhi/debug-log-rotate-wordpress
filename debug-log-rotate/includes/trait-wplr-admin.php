<?php

if (!defined('ABSPATH')) {
	exit;
}

trait WPLR_Admin_Trait {
	public static function register_admin_page() {
		add_options_page(
			__('WP Log Rotate', 'debug-log-rotate'),
			__('WP Log Rotate', 'debug-log-rotate'),
			'manage_options',
			'wplr-settings',
			array(__CLASS__, 'render_admin_page')
		);

		add_management_page(
			__('WP Log Rotate', 'debug-log-rotate'),
			__('WP Log Rotate', 'debug-log-rotate'),
			'manage_options',
			'wplr-settings-tools',
			array(__CLASS__, 'render_admin_page')
		);
	}

	public static function register_settings() {
		register_setting(
			'wplr_settings_group',
			self::OPTION_KEY,
			array(__CLASS__, 'sanitize_settings')
		);

		add_settings_section(
			'wplr_main_section',
			__('Rotation Settings', 'debug-log-rotate'),
			array(__CLASS__, 'render_section_intro'),
			'wplr-settings'
		);

		add_settings_field('log_dir', __('Log Directory', 'debug-log-rotate'), array(__CLASS__, 'render_log_dir_field'), 'wplr-settings', 'wplr_main_section');
		add_settings_field('log_file', __('Log File Name', 'debug-log-rotate'), array(__CLASS__, 'render_log_file_field'), 'wplr-settings', 'wplr_main_section');
		add_settings_field('max_size_bytes', __('Rotate At Size (MB)', 'debug-log-rotate'), array(__CLASS__, 'render_max_size_field'), 'wplr-settings', 'wplr_main_section');
		add_settings_field('retention_days', __('Retention (days)', 'debug-log-rotate'), array(__CLASS__, 'render_retention_days_field'), 'wplr-settings', 'wplr_main_section');
		add_settings_field('max_archives', __('Max Archives', 'debug-log-rotate'), array(__CLASS__, 'render_max_archives_field'), 'wplr-settings', 'wplr_main_section');
		add_settings_field('gzip_archives', __('Gzip Archives', 'debug-log-rotate'), array(__CLASS__, 'render_gzip_field'), 'wplr-settings', 'wplr_main_section');
		add_settings_field('separate_logs_enabled', __('Separate Logs', 'debug-log-rotate'), array(__CLASS__, 'render_separate_logs_enabled_field'), 'wplr-settings', 'wplr_main_section');
		add_settings_field('php_errors_log_file', __('PHP Errors Log File', 'debug-log-rotate'), array(__CLASS__, 'render_php_errors_log_file_field'), 'wplr-settings', 'wplr_main_section');
		add_settings_field('plugin_errors_log_file', __('Plugin Errors Log File', 'debug-log-rotate'), array(__CLASS__, 'render_plugin_errors_log_file_field'), 'wplr-settings', 'wplr_main_section');
		add_settings_field('api_errors_log_file', __('API Errors Log File', 'debug-log-rotate'), array(__CLASS__, 'render_api_errors_log_file_field'), 'wplr-settings', 'wplr_main_section');
		add_settings_field('growth_alerts_enabled', __('Growth Alerts', 'debug-log-rotate'), array(__CLASS__, 'render_growth_alerts_enabled_field'), 'wplr-settings', 'wplr_main_section');
		add_settings_field('growth_alert_threshold_mb_per_hour', __('Growth Alert Threshold (MB/hour)', 'debug-log-rotate'), array(__CLASS__, 'render_growth_alert_threshold_field'), 'wplr-settings', 'wplr_main_section');
		add_settings_field('growth_alert_email_enabled', __('Growth Alert Email', 'debug-log-rotate'), array(__CLASS__, 'render_growth_alert_email_enabled_field'), 'wplr-settings', 'wplr_main_section');
	}

	public static function sanitize_settings($input) {
		$defaults = self::get_settings_defaults();
		$output = $defaults;

		if (!is_array($input)) {
			return $output;
		}

		if (isset($input['log_dir'])) {
			$log_dir = trim(wp_unslash((string) $input['log_dir']));
			if ($log_dir !== '') {
				$output['log_dir'] = untrailingslashit($log_dir);
			}
		}

		if (isset($input['log_file'])) {
			$log_file = sanitize_file_name(wp_unslash((string) $input['log_file']));
			if ($log_file !== '') {
				$output['log_file'] = $log_file;
			}
		}

		if (isset($input['max_size_bytes'])) {
			$mb = (float) $input['max_size_bytes'];
			$output['max_size_bytes'] = max(1, (int) round($mb * MB_IN_BYTES));
		}

		if (isset($input['retention_days'])) {
			$output['retention_days'] = max(1, (int) $input['retention_days']);
		}

		if (isset($input['max_archives'])) {
			$output['max_archives'] = max(1, (int) $input['max_archives']);
		}

		$output['gzip_archives'] = !empty($input['gzip_archives']) ? 1 : 0;
		$output['separate_logs_enabled'] = !empty($input['separate_logs_enabled']) ? 1 : 0;

		if (isset($input['php_errors_log_file'])) {
			$file = sanitize_file_name(wp_unslash((string) $input['php_errors_log_file']));
			if ($file !== '') {
				$output['php_errors_log_file'] = $file;
			}
		}
		if (isset($input['plugin_errors_log_file'])) {
			$file = sanitize_file_name(wp_unslash((string) $input['plugin_errors_log_file']));
			if ($file !== '') {
				$output['plugin_errors_log_file'] = $file;
			}
		}
		if (isset($input['api_errors_log_file'])) {
			$file = sanitize_file_name(wp_unslash((string) $input['api_errors_log_file']));
			if ($file !== '') {
				$output['api_errors_log_file'] = $file;
			}
		}
		$output['growth_alerts_enabled'] = !empty($input['growth_alerts_enabled']) ? 1 : 0;
		$output['growth_alert_email_enabled'] = !empty($input['growth_alert_email_enabled']) ? 1 : 0;
		if (isset($input['growth_alert_threshold_mb_per_hour'])) {
			$output['growth_alert_threshold_mb_per_hour'] = max(1, (float) $input['growth_alert_threshold_mb_per_hour']);
		}
		return $output;
	}

	public static function render_admin_page() {
		if (!current_user_can('manage_options')) {
			return;
		}

		$status = self::get_status();
		$health = self::get_health_report();
		$active_tab = self::get_active_tab();
		?>
		<div class="wrap">
			<h1><?php echo esc_html__('WP Log Rotate', 'debug-log-rotate'); ?></h1>
			<?php self::render_admin_notice(); ?>
			<?php self::render_admin_tabs($active_tab); ?>

			<?php if ($active_tab === 'logs') : ?>
				<?php self::render_logs_tab($health); ?>
			<?php elseif ($active_tab === 'about') : ?>
				<?php self::render_about_tab(); ?>
			<?php else : ?>
				<?php self::render_overview_tab($status, $health); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	private static function get_active_tab() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin navigation parameter.
		$tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'overview';
		if (!in_array($tab, array('overview', 'logs', 'about'), true)) {
			$tab = 'overview';
		}
		return $tab;
	}

	private static function render_admin_tabs($active_tab) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only admin navigation parameter.
		$page = isset($_GET['page']) ? sanitize_key(wp_unslash($_GET['page'])) : 'wplr-settings';
		$base = admin_url('options-general.php');
		if ($page === 'wplr-settings-tools') {
			$base = admin_url('tools.php');
		}

		$overview_url = add_query_arg(array('page' => $page, 'tab' => 'overview'), $base);
		$logs_url = add_query_arg(array('page' => $page, 'tab' => 'logs'), $base);
		$about_url = add_query_arg(array('page' => $page, 'tab' => 'about'), $base);

		echo '<h2 class="nav-tab-wrapper">';
		echo '<a class="nav-tab ' . ($active_tab === 'overview' ? 'nav-tab-active' : '') . '" href="' . esc_url($overview_url) . '">' . esc_html__('Overview', 'debug-log-rotate') . '</a>';
		echo '<a class="nav-tab ' . ($active_tab === 'logs' ? 'nav-tab-active' : '') . '" href="' . esc_url($logs_url) . '">' . esc_html__('Logs', 'debug-log-rotate') . '</a>';
		echo '<a class="nav-tab ' . ($active_tab === 'about' ? 'nav-tab-active' : '') . '" href="' . esc_url($about_url) . '">' . esc_html__('About', 'debug-log-rotate') . '</a>';
		echo '</h2>';
	}

	private static function render_about_tab() {
		?>
		<h2><?php echo esc_html__('WP Log Rotate', 'debug-log-rotate'); ?></h2>
		<p><?php echo esc_html__('WP Log Rotate is an advanced WordPress debug log management plugin built to prevent oversized log files and improve troubleshooting visibility.', 'debug-log-rotate'); ?></p>
		<p><?php echo esc_html__('It rotates debug logs into a dedicated directory (default: wp-content/wp-logs), applies retention policies, and includes diagnostics and operational tools in wp-admin.', 'debug-log-rotate'); ?></p>

		<h3><?php echo esc_html__('Core Features', 'debug-log-rotate'); ?></h3>
		<ul style="list-style:disc;padding-left:20px;">
			<li><?php echo esc_html__('Automatic scheduled rotation (WP-Cron) and manual Rotate Now action.', 'debug-log-rotate'); ?></li>
			<li><?php echo esc_html__('Configurable rotate threshold, retention days, max archives, and gzip compression.', 'debug-log-rotate'); ?></li>
			<li><?php echo esc_html__('Legacy migration from wp-content/debug.log to configured path.', 'debug-log-rotate'); ?></li>
			<li><?php echo esc_html__('Archive cleanup by age and archive count.', 'debug-log-rotate'); ?></li>
			<li><?php echo esc_html__('Health Check with log path, writable checks, run status, growth status, and schedule status.', 'debug-log-rotate'); ?></li>
			<li><?php echo esc_html__('Logs tab with tail viewer (last 200 lines), log download, error-level summary, and recurring error report.', 'debug-log-rotate'); ?></li>
			<li><?php echo esc_html__('Optional separate logs from rotated archives: php-errors.log, plugin-errors.log, api-errors.log.', 'debug-log-rotate'); ?></li>
			<li><?php echo esc_html__('Threshold growth alerts (MB/hour) with optional email alert to site admin.', 'debug-log-rotate'); ?></li>
			<?php if (self::config_editor_enabled()) : ?>
				<li><?php echo esc_html__('One-click Safe Debug Mode toggle for WP_DEBUG, WP_DEBUG_DISPLAY, and WP_DEBUG_LOG.', 'debug-log-rotate'); ?></li>
			<?php endif; ?>
			<li><?php echo esc_html__('WP-CLI support: wp wplr rotate, wp wplr stats, wp wplr cleanup.', 'debug-log-rotate'); ?></li>
			<li><?php echo esc_html__('Internationalization-ready with text domain debug-log-rotate.', 'debug-log-rotate'); ?></li>
		</ul>

		<h3><?php echo esc_html__('Recommended wp-config.php', 'debug-log-rotate'); ?></h3>
		<pre style="background:#fff;border:1px solid #ccd0d4;padding:10px;"><?php echo esc_html("define('WP_DEBUG', true);\ndefine('WP_DEBUG_DISPLAY', false);\ndefine('WP_DEBUG_LOG', __DIR__ . '/wp-content/wp-logs/debug.log');"); ?></pre>

		<h3><?php echo esc_html__('Developer', 'debug-log-rotate'); ?></h3>
		<p>
			<strong><?php echo esc_html__('Abhimanue Tamang', 'debug-log-rotate'); ?></strong><br />
			<a href="mailto:tamang.abhimanue@gmail.com">tamang.abhimanue@gmail.com</a>
		</p>
		<?php
	}

	private static function render_overview_tab($status, $health) {
		$safe_status = self::get_safe_debug_mode_status();
		?>
		<?php if (self::config_editor_enabled()) : ?>
			<h2><?php echo esc_html__('Safe Debug Mode', 'debug-log-rotate'); ?></h2>
			<p><?php echo esc_html__('Status:', 'debug-log-rotate'); ?> <strong><?php echo esc_html($safe_status['enabled'] ? __('Enabled', 'debug-log-rotate') : __('Disabled', 'debug-log-rotate')); ?></strong></p>
			<p><?php echo esc_html($safe_status['message']); ?></p>
			<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:10px 0 18px;">
				<input type="hidden" name="action" value="wplr_toggle_safe_debug" />
				<input type="hidden" name="safe_mode" value="<?php echo esc_attr($safe_status['enabled'] ? 'disable' : 'enable'); ?>" />
				<?php wp_nonce_field('wplr_toggle_safe_debug'); ?>
				<?php submit_button($safe_status['enabled'] ? __('Disable Safe Debug Mode', 'debug-log-rotate') : __('Enable Safe Debug Mode', 'debug-log-rotate'), 'secondary', 'submit', false); ?>
			</form>
		<?php endif; ?>

		<form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:12px 0 18px;">
			<input type="hidden" name="action" value="wplr_rotate_now" />
			<?php wp_nonce_field('wplr_rotate_now'); ?>
			<?php submit_button(__('Rotate Now', 'debug-log-rotate'), 'secondary', 'submit', false); ?>
			<p><?php echo esc_html__('Press Rotate Now to rotate log files.', 'debug-log-rotate'); ?></p>
		</form>

		<h2><?php echo esc_html__('Health Check', 'debug-log-rotate'); ?></h2>
		<table class="widefat striped" style="max-width:900px;">
			<tbody>
				<tr><td><strong><?php echo esc_html__('Log Directory', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html($health['log_dir']); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Directory Exists', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html($health['dir_exists']); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Directory Writable', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html($health['dir_writable']); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Log File', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html($health['log_file']); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Log File Exists', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html($health['log_exists']); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Current Log File Size', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html($health['log_size_human']); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Rotate Threshold', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html($health['rotate_threshold_human']); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Legacy wp-content/debug.log', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html($health['legacy_log_file']); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Legacy File Exists', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html($health['legacy_log_exists']); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Next Scheduled Rotation', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html($health['next_cron']); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Last Run', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html(self::format_ts(isset($status['last_run']) ? $status['last_run'] : 0)); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Last Rotation', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html(self::format_ts(isset($status['last_rotated']) ? $status['last_rotated'] : 0)); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Last Cleanup', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html(self::format_ts(isset($status['last_cleanup']) ? $status['last_cleanup'] : 0)); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Last Cleanup Deleted', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html((string) (isset($status['last_cleanup_deleted']) ? (int) $status['last_cleanup_deleted'] : 0)); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Last Result', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html(isset($status['last_result']) ? (string) $status['last_result'] : __('Never run', 'debug-log-rotate')); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Last Growth Alert', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html(self::format_ts(isset($status['growth_alert_last_ts']) ? $status['growth_alert_last_ts'] : 0)); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Last Growth Rate', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html(isset($status['growth_alert_last_rate_mb_per_hour']) ? ((string) $status['growth_alert_last_rate_mb_per_hour'] . ' MB/hour') : __('N/A', 'debug-log-rotate')); ?></td></tr>
			</tbody>
		</table>

		<form method="post" action="options.php" style="margin-top:24px;">
			<?php
			settings_fields('wplr_settings_group');
			do_settings_sections('wplr-settings');
			submit_button(__('Save Settings', 'debug-log-rotate'));
			?>
		</form>
		<?php
	}

	private static function render_logs_tab($health) {
		$path = self::get_log_path();
		$tail_lines = array();
		$level_counts = self::get_error_level_counts(array());
		$report = array(
			'items' => array(),
			'message' => __('Log file is not available or readable.', 'debug-log-rotate'),
			'lines_analyzed' => 0,
		);

		if (is_file($path) && is_readable($path)) {
			$tail_lines = self::read_recent_lines($path, 200, 2 * MB_IN_BYTES);
			$level_source = self::read_recent_lines($path, 1200, 2 * MB_IN_BYTES);
			$level_counts = self::get_error_level_counts($level_source);
			$report = self::get_top_recurring_errors();
		}

		$download_url = wp_nonce_url(
			admin_url('admin-post.php?action=wplr_download_log'),
			'wplr_download_log'
		);
		?>
		<h2><?php echo esc_html__('Log Viewer', 'debug-log-rotate'); ?></h2>
		<p><?php echo esc_html__('Showing last 200 lines from:', 'debug-log-rotate'); ?> <code><?php echo esc_html($health['log_file']); ?></code></p>
		<p>
			<a href="<?php echo esc_url($download_url); ?>" class="button button-secondary"><?php echo esc_html__('Download Log', 'debug-log-rotate'); ?></a>
		</p>
		<?php if (empty($tail_lines)) : ?>
			<p><?php echo esc_html__('Log file is empty or unavailable.', 'debug-log-rotate'); ?></p>
		<?php else : ?>
			<textarea readonly="readonly" style="width:100%;min-height:420px;font-family:Consolas,Monaco,monospace;"><?php echo esc_textarea(implode("\n", $tail_lines)); ?></textarea>
		<?php endif; ?>

		<h2 style="margin-top:24px;"><?php echo esc_html__('Error Level Summary', 'debug-log-rotate'); ?></h2>
		<table class="widefat striped" style="max-width:700px;">
			<tbody>
				<tr><td><strong><?php echo esc_html__('Fatal', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html((string) $level_counts['fatal']); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Warning', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html((string) $level_counts['warning']); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Deprecated', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html((string) $level_counts['deprecated']); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Notice', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html((string) $level_counts['notice']); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Parse Error', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html((string) $level_counts['parse']); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Strict Standards', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html((string) $level_counts['strict']); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Exception', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html((string) $level_counts['exception']); ?></td></tr>
				<tr><td><strong><?php echo esc_html__('Other Error', 'debug-log-rotate'); ?></strong></td><td><?php echo esc_html((string) $level_counts['other']); ?></td></tr>
			</tbody>
		</table>
		<p><?php echo esc_html__('Counts are calculated from the most recent ~1200 lines.', 'debug-log-rotate'); ?></p>

		<h2 style="margin-top:24px;"><?php echo esc_html__('Top Recurring Errors (Current Log)', 'debug-log-rotate'); ?></h2>
		<?php if (empty($report['items'])) : ?>
			<p><?php echo esc_html($report['message']); ?></p>
		<?php else : ?>
			<p><?php echo esc_html__('Analyzed', 'debug-log-rotate'); ?> <?php echo esc_html((string) $report['lines_analyzed']); ?> <?php echo esc_html__('recent lines.', 'debug-log-rotate'); ?></p>
			<table class="widefat striped" style="max-width:1100px;">
				<thead>
					<tr>
						<th style="width:110px;"><?php echo esc_html__('Count', 'debug-log-rotate'); ?></th>
						<th><?php echo esc_html__('Error Signature', 'debug-log-rotate'); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($report['items'] as $item) : ?>
						<tr>
							<td><?php echo esc_html((string) $item['count']); ?></td>
							<td><code><?php echo esc_html($item['signature']); ?></code></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
		<?php
	}

	private static function get_error_level_counts($lines) {
		$counts = array(
			'fatal' => 0,
			'warning' => 0,
			'deprecated' => 0,
			'notice' => 0,
			'parse' => 0,
			'strict' => 0,
			'exception' => 0,
			'other' => 0,
		);

		foreach ($lines as $line) {
			$l = strtolower((string) $line);
			if ($l === '') {
				continue;
			}

			if (strpos($l, 'fatal error') !== false) {
				$counts['fatal']++;
				continue;
			}
			if (strpos($l, 'warning') !== false) {
				$counts['warning']++;
				continue;
			}
			if (strpos($l, 'deprecated') !== false) {
				$counts['deprecated']++;
				continue;
			}
			if (strpos($l, 'notice') !== false) {
				$counts['notice']++;
				continue;
			}
			if (strpos($l, 'parse error') !== false) {
				$counts['parse']++;
				continue;
			}
			if (strpos($l, 'strict standards') !== false) {
				$counts['strict']++;
				continue;
			}
			if (strpos($l, 'exception') !== false) {
				$counts['exception']++;
				continue;
			}
			if (strpos($l, 'error') !== false) {
				$counts['other']++;
			}
		}

		return $counts;
	}

	public static function handle_download_log() {
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('Unauthorized', 'debug-log-rotate'));
		}

		check_admin_referer('wplr_download_log');

		$path = self::get_log_path();
		if (!is_file($path) || !is_readable($path)) {
			wp_die(esc_html__('Log file is not available.', 'debug-log-rotate'));
		}

		$content = file_get_contents($path);
		if (!is_string($content)) {
			wp_die(esc_html__('Could not read log file.', 'debug-log-rotate'));
		}

		nocache_headers();
		header('Content-Type: text/plain; charset=utf-8');
		header('Content-Disposition: attachment; filename="' . basename($path) . '"');
		echo $content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Raw log download response.
		exit;
	}

	private static function render_admin_notice() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice query parameter.
		$notice = isset($_GET['wplr_notice']) ? sanitize_text_field(wp_unslash($_GET['wplr_notice'])) : '';
		if ($notice === '') {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice query parameter.
		$reason = isset($_GET['wplr_reason']) ? sanitize_text_field(wp_unslash($_GET['wplr_reason'])) : '';
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only notice query parameter.
		$deleted = isset($_GET['wplr_deleted']) ? (int) $_GET['wplr_deleted'] : 0;

		if ($notice === 'rotated') {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Log rotated successfully.', 'debug-log-rotate');
			if ($deleted > 0) {
				echo ' ' . esc_html__('Cleanup removed', 'debug-log-rotate') . ' ' . esc_html((string) $deleted) . ' ' . esc_html__('archive(s).', 'debug-log-rotate');
			}
			echo '</p></div>';
			return;
		}
		if ($notice === 'safe_debug_updated') {
			echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Safe debug mode updated successfully.', 'debug-log-rotate') . '</p></div>';
			return;
		}
		if ($notice === 'safe_debug_failed') {
			echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__('Safe debug mode update failed:', 'debug-log-rotate') . ' ' . esc_html($reason) . '.</p></div>';
			return;
		}

		echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html__('Rotation skipped:', 'debug-log-rotate') . ' ' . esc_html($reason) . '.';
		if ($deleted > 0) {
			echo ' ' . esc_html__('Cleanup removed', 'debug-log-rotate') . ' ' . esc_html((string) $deleted) . ' ' . esc_html__('archive(s).', 'debug-log-rotate');
		}
		echo '</p></div>';
	}

	public static function render_section_intro() {
		echo '<p>' . esc_html__('Configure where logs are written and when archive rotation should run.', 'debug-log-rotate') . '</p>';
		echo '<p><strong>' . esc_html__('Recommended in wp-config.php:', 'debug-log-rotate') . '</strong><br><code>define(\'WP_DEBUG_LOG\', __DIR__ . \'/wp-content/wp-logs/debug.log\');</code></p>';
		echo '<p><strong>' . esc_html__('Why this is important:', 'debug-log-rotate') . '</strong> ' . esc_html__('WordPress decides the main debug log destination from WP_DEBUG_LOG.', 'debug-log-rotate') . ' ';
		echo esc_html__('If this is not set to the same path as this plugin, WordPress may keep writing to wp-content/debug.log and recreate it.', 'debug-log-rotate') . ' ';
		echo esc_html__('That can bypass your intended rotation path and leave large logs in wp-content.', 'debug-log-rotate') . '</p>';
		if (
			defined('WPLR_LOG_DIR') ||
			defined('WPLR_LOG_FILE') ||
			defined('WPLR_MAX_SIZE_BYTES') ||
			defined('WPLR_RETENTION_DAYS') ||
			defined('WPLR_MAX_ARCHIVES') ||
			defined('WPLR_GZIP_ARCHIVES') ||
			defined('WPLR_SEPARATE_LOGS_ENABLED') ||
			defined('WPLR_PHP_ERRORS_LOG_FILE') ||
			defined('WPLR_PLUGIN_ERRORS_LOG_FILE') ||
			defined('WPLR_API_ERRORS_LOG_FILE') ||
			defined('WPLR_GROWTH_ALERTS_ENABLED') ||
			defined('WPLR_GROWTH_ALERT_THRESHOLD_MB_PER_HOUR') ||
			defined('WPLR_GROWTH_ALERT_EMAIL_ENABLED') ||
			defined('WPLR_ENABLE_CONFIG_EDITOR')
		) {
			echo '<p><strong>' . esc_html__('Note:', 'debug-log-rotate') . '</strong> ' . esc_html__('matching constants in wp-config.php override these settings.', 'debug-log-rotate') . '</p>';
		}
	}

	public static function render_log_dir_field() {
		$settings = self::get_settings();
		printf(
			'<input type="text" class="regular-text" name="%1$s[log_dir]" value="%2$s" />',
			esc_attr(self::OPTION_KEY),
			esc_attr($settings['log_dir'])
		);
	}

	public static function render_log_file_field() {
		$settings = self::get_settings();
		printf(
			'<input type="text" class="regular-text" name="%1$s[log_file]" value="%2$s" />',
			esc_attr(self::OPTION_KEY),
			esc_attr($settings['log_file'])
		);
	}

	public static function render_max_size_field() {
		$settings = self::get_settings();
		$value_mb = (float) $settings['max_size_bytes'] / MB_IN_BYTES;
		printf(
			'<input type="number" min="1" step="1" name="%1$s[max_size_bytes]" value="%2$s" />',
			esc_attr(self::OPTION_KEY),
			esc_attr((string) round($value_mb))
		);
	}

	public static function render_retention_days_field() {
		$settings = self::get_settings();
		printf(
			'<input type="number" min="1" step="1" name="%1$s[retention_days]" value="%2$d" />',
			esc_attr(self::OPTION_KEY),
			(int) $settings['retention_days']
		);
	}

	public static function render_max_archives_field() {
		$settings = self::get_settings();
		printf(
			'<input type="number" min="1" step="1" name="%1$s[max_archives]" value="%2$d" />',
			esc_attr(self::OPTION_KEY),
			(int) $settings['max_archives']
		);
	}

	public static function render_gzip_field() {
		$settings = self::get_settings();
		printf(
			'<label><input type="checkbox" name="%1$s[gzip_archives]" value="1" %2$s /> %3$s</label>',
			esc_attr(self::OPTION_KEY),
			checked(!empty($settings['gzip_archives']), true, false),
			esc_html__('Compress rotated logs using gzip', 'debug-log-rotate')
		);
	}

	public static function render_growth_alerts_enabled_field() {
		$settings = self::get_settings();
		printf(
			'<label><input type="checkbox" name="%1$s[growth_alerts_enabled]" value="1" %2$s /> %3$s</label>',
			esc_attr(self::OPTION_KEY),
			checked(!empty($settings['growth_alerts_enabled']), true, false),
			esc_html__('Alert when debug.log grows too fast', 'debug-log-rotate')
		);
	}

	public static function render_growth_alert_threshold_field() {
		$settings = self::get_settings();
		printf(
			'<input type="number" min="1" step="1" name="%1$s[growth_alert_threshold_mb_per_hour]" value="%2$s" />',
			esc_attr(self::OPTION_KEY),
			esc_attr((string) $settings['growth_alert_threshold_mb_per_hour'])
		);
	}

	public static function render_growth_alert_email_enabled_field() {
		$settings = self::get_settings();
		printf(
			'<label><input type="checkbox" name="%1$s[growth_alert_email_enabled]" value="1" %2$s /> %3$s</label>',
			esc_attr(self::OPTION_KEY),
			checked(!empty($settings['growth_alert_email_enabled']), true, false),
			esc_html__('Send alert email to site admin', 'debug-log-rotate')
		);
	}

	public static function handle_toggle_safe_debug() {
		if (!current_user_can('manage_options')) {
			wp_die(esc_html__('Unauthorized', 'debug-log-rotate'));
		}
		if (!self::config_editor_enabled()) {
			self::redirect_with_notice('safe_debug_failed', __('Safe debug mode editor is disabled.', 'debug-log-rotate'));
		}

		check_admin_referer('wplr_toggle_safe_debug');
		$mode = isset($_POST['safe_mode']) ? sanitize_key(wp_unslash($_POST['safe_mode'])) : 'enable';
		$config_path = self::find_wp_config_path();
		if (!$config_path) {
			self::redirect_with_notice('safe_debug_failed', __('wp-config.php not found', 'debug-log-rotate'));
		}
		if (!wp_is_writable($config_path)) {
			self::redirect_with_notice('safe_debug_failed', __('wp-config.php is not writable', 'debug-log-rotate'));
		}

		$content = file_get_contents($config_path);
		if (!is_string($content) || $content === '') {
			self::redirect_with_notice('safe_debug_failed', __('Could not read wp-config.php', 'debug-log-rotate'));
		}

		$lines = array();
		if ($mode === 'disable') {
			$lines[] = "define('WP_DEBUG', false);";
			$lines[] = "define('WP_DEBUG_DISPLAY', false);";
			$lines[] = "define('WP_DEBUG_LOG', false);";
		} else {
			$lines[] = "define('WP_DEBUG', true);";
			$lines[] = "define('WP_DEBUG_DISPLAY', false);";
			$lines[] = "define('WP_DEBUG_LOG', __DIR__ . '/wp-content/wp-logs/debug.log');";
		}

		$updated = self::upsert_wp_debug_block($content, $lines);
		if (file_put_contents($config_path, $updated) === false) {
			self::redirect_with_notice('safe_debug_failed', __('Could not write wp-config.php', 'debug-log-rotate'));
		}

		self::redirect_with_notice('safe_debug_updated', '');
	}

	private static function get_safe_debug_mode_status() {
		$enabled = (defined('WP_DEBUG') && WP_DEBUG) &&
			(defined('WP_DEBUG_DISPLAY') && !WP_DEBUG_DISPLAY) &&
			(defined('WP_DEBUG_LOG') && is_string(WP_DEBUG_LOG) && strpos(WP_DEBUG_LOG, '/wp-content/wp-logs/') !== false);

		$msg = $enabled
			? __('Safe mode uses WP_DEBUG=true, WP_DEBUG_DISPLAY=false, and logs to wp-content/wp-logs.', 'debug-log-rotate')
			: __('Safe mode is currently not active.', 'debug-log-rotate');

		return array(
			'enabled' => $enabled,
			'message' => $msg,
		);
	}

	private static function find_wp_config_path() {
		$candidates = array(
			ABSPATH . 'wp-config.php',
			dirname(ABSPATH) . '/wp-config.php',
		);
		foreach ($candidates as $candidate) {
			if (is_file($candidate)) {
				return $candidate;
			}
		}
		return '';
	}

	private static function upsert_wp_debug_block($content, $lines) {
		$keys = array('WP_DEBUG', 'WP_DEBUG_DISPLAY', 'WP_DEBUG_LOG');
		foreach ($keys as $key) {
			$pattern = '/^[ \t]*define\s*\(\s*[\'"]' . preg_quote($key, '/') . '[\'"]\s*,.*?;\s*$/mi';
			$content = preg_replace($pattern, '', $content);
		}

		$block = implode("\n", $lines) . "\n";
		$marker = "/* That's all, stop editing! Happy publishing. */";
		$pos = strpos($content, $marker);
		if ($pos !== false) {
			return substr($content, 0, $pos) . $block . "\n" . substr($content, $pos);
		}

		return rtrim($content) . "\n\n" . $block;
	}

	private static function redirect_with_notice($notice, $reason) {
		$redirect = wp_get_referer();
		if (!$redirect) {
			$redirect = admin_url('options-general.php?page=wplr-settings');
		}
		$redirect = add_query_arg(
			array(
				'wplr_notice' => $notice,
				'wplr_reason' => $reason,
			),
			$redirect
		);
		wp_safe_redirect($redirect);
		exit;
	}

	public static function render_separate_logs_enabled_field() {
		$settings = self::get_settings();
		printf(
			'<label><input type="checkbox" name="%1$s[separate_logs_enabled]" value="1" %2$s /> %3$s</label>',
			esc_attr(self::OPTION_KEY),
			checked(!empty($settings['separate_logs_enabled']), true, false),
			esc_html__('Write rotated entries into separate files (PHP/Plugin/API)', 'debug-log-rotate')
		);
	}

	public static function render_php_errors_log_file_field() {
		$settings = self::get_settings();
		printf(
			'<input type="text" class="regular-text" name="%1$s[php_errors_log_file]" value="%2$s" />',
			esc_attr(self::OPTION_KEY),
			esc_attr($settings['php_errors_log_file'])
		);
	}

	public static function render_plugin_errors_log_file_field() {
		$settings = self::get_settings();
		printf(
			'<input type="text" class="regular-text" name="%1$s[plugin_errors_log_file]" value="%2$s" />',
			esc_attr(self::OPTION_KEY),
			esc_attr($settings['plugin_errors_log_file'])
		);
	}

	public static function render_api_errors_log_file_field() {
		$settings = self::get_settings();
		printf(
			'<input type="text" class="regular-text" name="%1$s[api_errors_log_file]" value="%2$s" />',
			esc_attr(self::OPTION_KEY),
			esc_attr($settings['api_errors_log_file'])
		);
	}
}
