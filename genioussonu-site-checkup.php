<?php
/**
 * Plugin Name:       Site Checkup
 * Plugin URI:        https://wordpress.org/plugins/genioussonu-site-checkup/
 * Description:       Security hardening checklist, vulnerability scanner, and site audit for WordPress, with safe one-click fixes and client-ready reports.
 * Version:           1.6.3
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            WEFIK
 * Author URI:        https://www.wefik.world/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       genioussonu-site-checkup
 * Domain Path:       /languages
 *
 * @package Site_Checkup
 * @author  SK Sahinur Islam
 * @link    https://wordpress.org/plugins/genioussonu-site-checkup/
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin Constants.
define( 'GENISICH_VERSION', '1.6.3' );
define( 'GENISICH_PLUGIN_FILE', __FILE__ );
define( 'GENISICH_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'GENISICH_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'GENISICH_BASENAME', plugin_basename( __FILE__ ) );
define( 'GENISICH_PLUGIN_BASENAME', GENISICH_BASENAME );

/**
 * Autoload plugin classes.
 *
 * @param string $class Class name.
 * @return void
 */
spl_autoload_register(
	function ( $class ) {
		// Only autoload classes with GENISICH_ prefix.
		if ( 0 !== strpos( $class, 'GENISICH_' ) ) {
				return;
		}

		$class_name = strtolower( str_replace( '_', '-', substr( $class, 9 ) ) );
		$file_name  = 'class-' . $class_name . '.php';

		// Check includes directory.
		$paths = array(
			GENISICH_PLUGIN_DIR . 'includes/' . $file_name,
			GENISICH_PLUGIN_DIR . 'includes/integrations/' . $file_name,
			GENISICH_PLUGIN_DIR . 'admin/' . $file_name,
			GENISICH_PLUGIN_DIR . 'rest-api/' . $file_name,
		);

		foreach ( $paths as $path ) {
			if ( file_exists( $path ) ) {
				require_once $path;
				return;
			}
		}
	}
);

// Plugin-state helpers (is_plugin_active, get_plugins) are used by checks that also run
// on the front end, in cron and in REST requests, where core does not load them.
if ( ! function_exists( 'is_plugin_active' ) ) {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
}

// Include database identifier validation and schema functions.
require_once GENISICH_PLUGIN_DIR . 'includes/class-database.php';
require_once GENISICH_PLUGIN_DIR . 'db/schema.php';

/**
 * Activation hook callback.
 */
function genisich_activate() {
	// Must read the stored version before the tables (and that version) are updated.
	GENISICH_Plugin::keep_login_limits_on_upgrade( get_option( 'genisich_db_version', '0.0.0' ) );

	// 1. Create/update custom DB tables.
	genisich_create_database_tables();

	// 2. Take initial baseline snapshot for rogue-admin and wp_options drift tracking.
	if ( class_exists( 'GENISICH_Scanner' ) ) {
		GENISICH_Scanner::take_initial_baseline();
	}

	// 3. Register WP-Cron scheduled events.
	if ( class_exists( 'GENISICH_Scheduler' ) ) {
		GENISICH_Scheduler::register_schedules();
	}
}
register_activation_hook( __FILE__, 'genisich_activate' );

/**
 * Deactivation hook callback.
 */
function genisich_deactivate() {
	// Clear scheduled cron events.
	if ( class_exists( 'GENISICH_Scheduler' ) ) {
		GENISICH_Scheduler::clear_schedules();
	}
}
register_deactivation_hook( __FILE__, 'genisich_deactivate' );

/**
 * Check PHP version compatibility.
 */
if ( version_compare( PHP_VERSION, '7.4', '<' ) ) {
	add_action(
		'admin_notices',
		function () {
			printf(
				'<div class="notice notice-error"><p>%s</p></div>',
				esc_html__( 'Site Checkup requires PHP 7.4 or higher. Please upgrade your PHP version.', 'genioussonu-site-checkup' )
			);
		}
	);
	return;
}

/**
 * Initialize main plugin singleton.
 */
add_action(
	'init',
	function () {
		if ( class_exists( 'GENISICH_Plugin' ) ) {
			GENISICH_Plugin::get_instance();
		}
	},
	5
);
