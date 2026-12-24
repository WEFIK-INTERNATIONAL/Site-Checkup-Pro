<?php
/**
 * Site Checkup uninstall handler.
 *
 * Runs when the plugin is deleted from Plugins > Installed Plugins. Removes the plugin's tables,
 * options, transients, cron events and its backup folder in uploads, on every site of a network.
 *
 * Hardening that the administrator applied to .htaccess or wp-config.php is intentionally left in
 * place, so deleting the plugin never silently weakens the site. Those blocks are clearly marked
 * ("SiteCheckup-") and can be removed by hand.
 *
 * @package Site_Checkup
 * @author  SK Sahinur Islam
 * @link    https://wordpress.org/plugins/genioussonu-site-checkup/
 * @since   1.0.0
 */

// Exit if accessed directly or not uninstalling.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__ . '/includes/class-database.php';

/**
 * Remove everything the plugin stored for the current site.
 */
function genisich_uninstall_current_site() {
	global $wpdb;

	// Custom tables (current names, plus wpsg_ tables from early builds if they still exist).
	$tables = array();
	foreach ( array( 'task_status', 'audit_log', 'rate_limits' ) as $key ) {
		$name = genisich_get_table_name( $key );
		if ( false !== $name ) {
			$tables[] = esc_sql( $name );
		}
	}
	foreach ( array( 'wpsg_task_status', 'wpsg_audit_log', 'wpsg_rate_limits' ) as $suffix ) {
		$legacy = $wpdb->prefix . $suffix;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $legacy ) ) === $legacy ) {
			$tables[] = esc_sql( $legacy );
		}
	}
	if ( ! empty( $tables ) ) {
		$tables_sql = implode( ', ', array_unique( $tables ) );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Names are allowlisted and escaped.
		$wpdb->query( "DROP TABLE IF EXISTS {$tables_sql};" );
	}

	// Options and transients (genisich_ prefix, plus wpsg_ from early builds).
	foreach ( array( 'genisich_', 'wpsg_', '_transient_genisich_', '_transient_wpsg_', '_transient_timeout_genisich_', '_transient_timeout_wpsg_' ) as $prefix ) {
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.DirectQuery
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( $prefix ) . '%' ) );
	}
	wp_cache_flush();

	// Scheduled events.
	$hooks = array( 'scheduled_reminders', 'prune_audit_logs', 'prune_rate_limits', 'daily_integrity_scan', 'auto_check', 'auto_clear_cache', 'weekly_changelog_digest' );
	foreach ( $hooks as $hook ) {
		wp_clear_scheduled_hook( 'genisich_' . $hook );
		wp_clear_scheduled_hook( 'wpsg_' . $hook );
	}

	// Backup folder in uploads (zip backups of removed plugins, .htaccess backups).
	$upload_dir = wp_upload_dir( null, false );
	if ( ! empty( $upload_dir['basedir'] ) ) {
		$backup_dir = trailingslashit( $upload_dir['basedir'] ) . 'genioussonu-site-checkup';
		if ( is_dir( $backup_dir ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
			if ( WP_Filesystem() ) {
				global $wp_filesystem;
				$wp_filesystem->delete( $backup_dir, true );
			}
		}
	}
}

if ( is_multisite() ) {
	foreach ( get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	) as $genisich_site_id ) {
		switch_to_blog( $genisich_site_id );
		genisich_uninstall_current_site();
		restore_current_blog();
	}
} else {
	genisich_uninstall_current_site();
}
