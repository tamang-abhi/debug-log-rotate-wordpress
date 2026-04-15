<?php

if (!defined('ABSPATH')) {
	exit;
}

/**
 * WP-CLI commands for WP Log Rotate.
 */
class WPLR_CLI_Command {
	public static function register() {
		WP_CLI::add_command('wplr', array(__CLASS__, 'dispatch'));
	}

	/**
	 * Dispatch subcommands.
	 *
	 * ## OPTIONS
	 *
	 * <subcommand>
	 * : rotate|stats|cleanup
	 *
	 * [--force]
	 * : For rotate only. Rotate even if size threshold is not reached.
	 */
	public static function dispatch($args, $assoc_args) {
		$subcommand = isset($args[0]) ? strtolower((string) $args[0]) : '';

		if ($subcommand === 'rotate') {
			$force = !isset($assoc_args['force']) || (string) $assoc_args['force'] !== '0';
			$result = WP_Log_Rotate::maybe_rotate($force);
			if (!empty($result['rotated'])) {
				WP_CLI::success(__('Rotation completed.', 'debug-log-rotate'));
			} else {
				WP_CLI::warning(__('Rotation skipped:', 'debug-log-rotate') . ' ' . (string) $result['reason']);
			}
			WP_CLI::log(__('Cleanup deleted archives:', 'debug-log-rotate') . ' ' . (int) $result['deleted_archives']);
			return;
		}

		if ($subcommand === 'cleanup') {
			$deleted = WP_Log_Rotate::run_cleanup_now();
			WP_CLI::success(__('Cleanup completed. Deleted archives:', 'debug-log-rotate') . ' ' . (int) $deleted);
			return;
		}

		if ($subcommand === 'stats') {
			$stats = WP_Log_Rotate::get_stats_snapshot();
			foreach ($stats as $key => $value) {
				WP_CLI::log($key . ': ' . (string) $value);
			}
			return;
		}

		WP_CLI::error(__('Unknown subcommand. Use: wp wplr rotate|stats|cleanup', 'debug-log-rotate'));
	}
}
