<?php
/**
* WP-Cron Scheduler
 *
 * Handles audit log pruning, rate limit pruning and the daily integrity scan.
 *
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

/**
 * Class GENISICH_Scheduler
 */
class GENISICH_Scheduler {

	/**
	 * Singleton instance.
	 *
	 * @var GENISICH_Scheduler|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return GENISICH_Scheduler
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'genisich_prune_audit_logs', array( $this, 'run_audit_log_pruning' ) );
		add_action( 'genisich_prune_rate_limits', array( $this, 'run_rate_limits_pruning' ) );
		add_action( 'genisich_daily_integrity_scan', array( $this, 'run_daily_integrity_scan' ) );
		GENISICH_Auto_Check::init();
	}

	/**
	 * Register recurring cron events.
	 */
	public static function register_schedules() {
		// Removed in 1.6.2: the wp-admin reminder banner and the weekly digest email.
		wp_clear_scheduled_hook( 'genisich_scheduled_reminders' );
		wp_clear_scheduled_hook( 'genisich_weekly_changelog_digest' );

		if ( ! wp_next_scheduled( 'genisich_prune_audit_logs' ) ) {
			wp_schedule_event( time() + 7200, 'daily', 'genisich_prune_audit_logs' );
		}

		if ( ! wp_next_scheduled( 'genisich_prune_rate_limits' ) ) {
			wp_schedule_event( time() + 8400, 'daily', 'genisich_prune_rate_limits' );
		}

		if ( ! wp_next_scheduled( 'genisich_daily_integrity_scan' ) ) {
			wp_schedule_event( time() + 10800, 'daily', 'genisich_daily_integrity_scan' );
		}

		GENISICH_Auto_Check::sync_schedule();
	}

	/**
	 * Clear scheduled cron events.
	 */
	public static function clear_schedules() {
		wp_clear_scheduled_hook( 'genisich_scheduled_reminders' );
		wp_clear_scheduled_hook( 'genisich_prune_audit_logs' );
		wp_clear_scheduled_hook( 'genisich_prune_rate_limits' );
		wp_clear_scheduled_hook( 'genisich_daily_integrity_scan' );
		wp_clear_scheduled_hook( GENISICH_Auto_Check::HOOK );
		wp_clear_scheduled_hook( GENISICH_Cache::AUTO_HOOK );
		wp_clear_scheduled_hook( 'genisich_weekly_changelog_digest' );
	}

	/**
	 * Daily pruning of audit logs older than 12 months (365 days).
	 */
	public function run_audit_log_pruning() {
		if ( class_exists( 'GENISICH_Audit_Log' ) ) {
			GENISICH_Audit_Log::prune_old_logs( 365 );
		}
	}

	/**
	 * Daily pruning of expired rate limit and lockout rows.
	 */
	public function run_rate_limits_pruning() {
		if ( class_exists( 'GENISICH_Login_Guard' ) ) {
			GENISICH_Login_Guard::prune_old_rate_limits();
		}
	}

	/**
	 * Daily automated integrity check.
	 */
	public function run_daily_integrity_scan() {
		// Each check honours its own opt-in setting and dispatches its own alerts.
		if ( class_exists( 'GENISICH_Plugin_Integrity' ) ) {
			GENISICH_Plugin_Integrity::check_plugin_integrity( true );
		}
		if ( class_exists( 'GENISICH_Integrity_Monitor' ) ) {
			GENISICH_Integrity_Monitor::check_core_checksums( true );
			GENISICH_Integrity_Monitor::scan_uploads_for_executables();
		}
	}
}
