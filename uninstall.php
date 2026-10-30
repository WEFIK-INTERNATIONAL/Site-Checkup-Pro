<?php
/**
 * GeniousSonu Site Checkup Uninstall Handler
 *
 * Triggered when the plugin is deleted via the WordPress admin plugins screen.
 * Thoroughly purges all custom database tables, options, transients, and cron hooks.
 *
 * @package GeniousSonu_Site_Checkup
 * @author  SK Sahinur Islam <https://www.genioussonu.me/>
 * @link    https://github.com/GeniousSonu/
 * @since   1.0.0
 */

// Exit if accessed directly or not uninstalling.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;
require_once __DIR__ . '/includes/class-database.php';

// Drop custom database tables.
$genisich_table_status      = genisich_get_table_name( 'task_status' );
$genisich_table_audit       = genisich_get_table_name( 'audit_log' );
$genisich_table_rate_limits = genisich_get_table_name( 'rate_limits' );

$genisich_tables_to_drop = array();
if ( false !== $genisich_table_status && false !== $genisich_table_audit && false !== $genisich_table_rate_limits ) {
	$genisich_tables_to_drop[] = esc_sql( $genisich_table_status );
	$genisich_tables_to_drop[] = esc_sql( $genisich_table_audit );
	$genisich_tables_to_drop[] = esc_sql( $genisich_table_rate_limits );
}

// Check and remove old wpsg_ tables only if they still exist from earlier builds.
$genisich_legacy_suffixes = array( 'wpsg_task_status', 'wpsg_audit_log', 'wpsg_rate_limits' );
foreach ( $genisich_legacy_suffixes as $genisich_legacy_suffix ) {
	$genisich_legacy_table = $wpdb->prefix . $genisich_legacy_suffix;
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $genisich_legacy_table ) ) === $genisich_legacy_table ) {
		$genisich_tables_to_drop[] = esc_sql( $genisich_legacy_table );
	}
}

if ( ! empty( $genisich_tables_to_drop ) ) {
	$genisich_tables_sql = implode( ', ', array_unique( $genisich_tables_to_drop ) );
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Names are allowlisted and escaped.
	$wpdb->query( "DROP TABLE IF EXISTS {$genisich_tables_sql};" );
}

// Delete plugin options.
delete_option( 'genisich_db_version' );
delete_option( 'genisich_trusted_baseline' );
delete_option( 'genisich_settings' );
delete_option( 'genisich_login_slug' );
delete_option( 'genisich_last_scan_time' );
delete_option( 'genisich_block_user_enumeration' );
delete_option( 'genisich_login_hardening' );
delete_option( 'genisich_trusted_proxies' );
delete_option( 'genisich_dismissed_notices' );
delete_option( 'genisich_declutter_dashboard' );
delete_option( 'genisich_hide_generator' );
delete_option( 'genisich_strip_ver' );
delete_option( 'genisich_csp_mode' );
delete_option( 'genisich_alert_settings' );
delete_option( 'genisich_last_security_txt_backup' );
delete_option( 'genisich_completed_tasks_count' );
delete_option( 'genisich_environment_type' );
delete_option( 'genisich_focus_mode' );
delete_option( 'genisich_focus_mode_sitewide' );
delete_option( 'genisich_manual_backup_confirmed_at' );
delete_option( 'genisich_salts_last_rotated' );
delete_option( 'genisich_scaffolded_child_theme' );
delete_option( 'genisich_review_prompt_dismissed' );
delete_option( 'genisich_staging_enabled' );
delete_option( 'genisich_staging_settings' );
delete_option( 'genisich_staging_verification_creds' );
delete_option( 'genisich_staging_last_verification' );

// Purge any remaining genisich_ or legacy wpsg_ prefixed options and transients from the database.
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( 'genisich_' ) . '%', $wpdb->esc_like( 'wpsg_' ) . '%' ) );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_genisich_' ) . '%', $wpdb->esc_like( '_transient_wpsg_' ) . '%' ) );
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $wpdb->esc_like( '_transient_timeout_genisich_' ) . '%', $wpdb->esc_like( '_transient_timeout_wpsg_' ) . '%' ) );

// Delete transients.
delete_transient( 'genisich_plugin_integrity_cache' );
delete_transient( 'genisich_activation_notice' );
delete_transient( 'genisich_core_checksums' );
delete_transient( 'genisich_csp_violations' );
delete_transient( 'genisich_vulnerability_cache' );
delete_transient( 'genisich_file_perms_cache' );
delete_transient( 'genisich_php_restrictions_cache' );
delete_transient( 'genisich_db_prefix_cache' );
delete_transient( 'genisich_debug_display_cache' );
delete_transient( 'genisich_tls_depth_cache' );
delete_transient( 'genisich_email_auth_cache' );
delete_transient( 'genisich_due_reminders_count' );

// Clear any remaining scheduled cron events.
wp_clear_scheduled_hook( 'genisich_scheduled_reminders' );
wp_clear_scheduled_hook( 'genisich_prune_audit_logs' );
wp_clear_scheduled_hook( 'genisich_prune_rate_limits' );
wp_clear_scheduled_hook( 'genisich_daily_integrity_scan' );
wp_clear_scheduled_hook( 'genisich_staging_recheck_event' );
wp_clear_scheduled_hook( 'wpsg_scheduled_reminders' );
wp_clear_scheduled_hook( 'wpsg_prune_audit_logs' );
wp_clear_scheduled_hook( 'wpsg_prune_rate_limits' );
wp_clear_scheduled_hook( 'wpsg_daily_integrity_scan' );
