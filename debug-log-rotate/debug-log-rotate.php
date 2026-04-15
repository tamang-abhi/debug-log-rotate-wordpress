<?php
/**
 * Plugin Name: Debug Log Rotate
 * Plugin URI: https://abhimanue.tamang.com/debug-log-rotate
 * Description: Rotate and manage WordPress debug logs with retention, health checks, log viewer, alerts, and WP-CLI support.
 * Version: 1.5.0
 * Author: Abhimanue Tamang
 * Author URI: https://abhimanue.tamang.com/about
 * Domain Path: /languages
 * License: GPL2
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: debug-log-rotate
 */

if (!defined('ABSPATH')) {
	exit;
}

define('WPLR_PLUGIN_FILE', __FILE__);

require_once plugin_dir_path(__FILE__) . 'includes/trait-wplr-settings.php';
require_once plugin_dir_path(__FILE__) . 'includes/trait-wplr-rotation.php';
require_once plugin_dir_path(__FILE__) . 'includes/trait-wplr-admin.php';
require_once plugin_dir_path(__FILE__) . 'includes/class-wplr-plugin.php';

WP_Log_Rotate::init();
