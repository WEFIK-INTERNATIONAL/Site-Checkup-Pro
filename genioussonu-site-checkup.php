<?php
/**
 * Plugin Name:       GeniousSonu Site Checkup
 * Plugin URI:        https://www.genioussonu.me/plugin/genioussonu-site-checkup/
 * Description:       Complete security audit, site hardening checklist, and vulnerability scanner for WordPress. One-click safe hardening, login protection, and client reports.
 * Version:           1.3.5
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            SK Sahinur Islam
 * Author URI:        https://www.genioussonu.me/
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       genioussonu-site-checkup
 * Domain Path:       /languages
 *
 * @package GeniousSonu_Site_Checkup
 * @author  SK Sahinur Islam <https://www.genioussonu.me/>
 * @link    https://github.com/GeniousSonu/Site-Checkup-Pro
 * @since   1.0.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Plugin Constants.
define( 'GENISICH_VERSION', '1.3.5' );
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
spl_autoload_register( function ( $class ) {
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
} );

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

	// Set activation flag for initial welcome notice.
	set_transient( 'genisich_activation_notice', true, 60 );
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
	add_action( 'admin_notices', function () {
		printf(
			'<div class="notice notice-error"><p>%s</p></div>',
			esc_html__( 'GeniousSonu Site Checkup requires PHP 7.4 or higher. Please upgrade your PHP version.', 'genioussonu-site-checkup' )
		);
	} );
	return;
}

/**
 * Multisite notice & compatibility handling.
 * Note: v1 is single-site focused. On multisite installations, only Super Admins may manage settings.
 */
if ( is_multisite() ) {
	add_action( 'admin_notices', function () {
		if ( ! current_user_can( 'manage_network' ) && ! current_user_can( 'manage_options' ) ) {
			return;
		}
		printf(
			'<div class="notice notice-warning is-dismissible"><p><strong>%s:</strong> %s</p></div>',
			esc_html__( 'GeniousSonu Site Checkup (Multisite Notice)', 'genioussonu-site-checkup' ),
			esc_html__( 'Version 1.0 of GeniousSonu Site Checkup is configured for single-site audits. Network-wide operations are restricted to Super Administrators.', 'genioussonu-site-checkup' )
		);
	} );
}

/**
 * Load plugin textdomain for translations.
 */
add_action( 'init', function () {
	load_plugin_textdomain( 'genioussonu-site-checkup', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
}, 1 );

/**
 * Initialize main plugin singleton.
 */
add_action( 'init', function () {
	if ( class_exists( 'GENISICH_Plugin' ) ) {
		GENISICH_Plugin::get_instance();
	}
}, 5 );

