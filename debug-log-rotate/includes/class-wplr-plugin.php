<?php

if (!defined('ABSPATH')) {
	exit;
}

final class WP_Log_Rotate {
	use WPLR_Settings_Trait;
	use WPLR_Rotation_Trait;
	use WPLR_Admin_Trait;

	const CRON_HOOK = 'wplr_rotate_debug_log_event';
	const OPTION_KEY = 'wplr_settings';
	const STATUS_KEY = 'wplr_status';

	public static function init() {
		register_activation_hook(WPLR_PLUGIN_FILE, array(__CLASS__, 'activate'));
		register_deactivation_hook(WPLR_PLUGIN_FILE, array(__CLASS__, 'deactivate'));
		add_action(self::CRON_HOOK, array(__CLASS__, 'maybe_rotate'));
		add_action('admin_menu', array(__CLASS__, 'register_admin_page'));
		add_action('admin_init', array(__CLASS__, 'register_settings'));
		add_action('admin_post_wplr_rotate_now', array(__CLASS__, 'handle_rotate_now'));
		add_action('admin_post_wplr_download_log', array(__CLASS__, 'handle_download_log'));
		add_action('admin_post_wplr_toggle_safe_debug', array(__CLASS__, 'handle_toggle_safe_debug'));
		if (defined('WP_CLI') && WP_CLI) {
			require_once plugin_dir_path(WPLR_PLUGIN_FILE) . 'includes/class-wplr-cli.php';
			WPLR_CLI_Command::register();
		}
		self::align_runtime_log_destination();
	}
}
