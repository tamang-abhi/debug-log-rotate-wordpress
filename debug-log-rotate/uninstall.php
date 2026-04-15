<?php
/**
 * Uninstall cleanup for WP Log Rotate.
 *
 * @package debug-log-rotate
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
	exit;
}

delete_option('wplr_settings');
delete_option('wplr_status');
wp_clear_scheduled_hook('wplr_rotate_debug_log_event');

