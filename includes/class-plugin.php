<?php
/**
* Main Plugin Orchestrator Class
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
 * Class GENISICH_Plugin
 */
class GENISICH_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var GENISICH_Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return GENISICH_Plugin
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
		$this->init_components();
		$this->init_runtime_hardening();
	}

	/**
	 * Whitelist of options this plugin is permitted to touch.
	 * Blocks arbitrary option update tampering.
	 *
	 * @var array
	 */
	public static $allowed_options = array(
		'genisich_trusted_baseline',
		'genisich_settings',
		'genisich_login_slug',
		'genisich_last_scan_time',
		'genisich_db_version',
		'genisich_manual_backup_confirmed_until',
		'genisich_block_user_enumeration',
		'genisich_login_hardening',
		'genisich_trusted_proxies',
		'genisich_dismissed_notices',
		'genisich_declutter_dashboard',
		'genisich_hide_generator',
		'genisich_strip_ver',
		'genisich_csp_mode',
		'genisich_alert_settings',
		'genisich_focus_mode',
		'genisich_focus_mode_sitewide',
		'genisich_environment_type',
		'genisich_auto_check_result',
		'genisich_server_software',
		'genisich_asset_version',
	);

	/**
	 * Initialize core components.
	 */
	private function init_components() {
		// Schema upgrade check on version bump: ensures dbDelta runs on update, not just first install.
		$installed_db_ver = get_option( 'genisich_db_version', '0.0.0' );
		if ( version_compare( $installed_db_ver, GENISICH_VERSION, '<' ) ) {
			if ( function_exists( 'genisich_create_database_tables' ) ) {
				genisich_create_database_tables();
			}
			self::keep_login_limits_on_upgrade( $installed_db_ver );
			self::migrate_plaintext_secrets();
			// Cron events added in newer versions must also be scheduled on sites that upgraded in place.
			if ( class_exists( 'GENISICH_Scheduler' ) ) {
				GENISICH_Scheduler::register_schedules();
			}
		}

		// Initialize Task Registry.
		if ( class_exists( 'GENISICH_Task_Registry' ) ) {
			GENISICH_Task_Registry::get_instance();
		}

		// Initialize Admin Interface.
		if ( is_admin() && class_exists( 'GENISICH_Admin_Menu' ) ) {
			GENISICH_Admin_Menu::get_instance();
		}

		// Initialize REST API on rest_api_init and during components load if REST controller is available.
		add_action(
			'rest_api_init',
			function () {
				if ( class_exists( 'GENISICH_Rest_Controller' ) ) {
					GENISICH_Rest_Controller::get_instance();
				}
			}
		);

		if ( class_exists( 'WP_REST_Controller' ) && class_exists( 'GENISICH_Rest_Controller' ) ) {
			GENISICH_Rest_Controller::get_instance();
		}

		// Initialize Scheduler.
		if ( class_exists( 'GENISICH_Scheduler' ) ) {
			GENISICH_Scheduler::get_instance();
		}

		// Initialize Login Renamer (if enabled and safe).
		if ( class_exists( 'GENISICH_Login_Renamer' ) ) {
			GENISICH_Login_Renamer::get_instance();
		}

		// Login limits run only after an administrator switches them on.
		if ( class_exists( 'GENISICH_Login_Guard' ) && get_option( 'genisich_login_hardening', false ) ) {
			GENISICH_Login_Guard::get_instance();
		}

		// Optional record of who changed what (off by default).
		if ( class_exists( 'GENISICH_Site_Activity' ) ) {
			GENISICH_Site_Activity::init();
		}

		// Cache clearing and its admin bar control.
		if ( class_exists( 'GENISICH_Cache' ) ) {
			GENISICH_Cache::init();
		}

		// WP-CLI commands.
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			WP_CLI::add_command( 'site-checkup', 'GENISICH_Cli' );
		}

		// Initialize Session Manager.
		if ( class_exists( 'GENISICH_Session_Manager' ) ) {
			GENISICH_Session_Manager::get_instance();
		}

		// Initialize User Enumeration Guard.
		if ( class_exists( 'GENISICH_Enumeration_Guard' ) ) {
			GENISICH_Enumeration_Guard::get_instance();
		}

		// Initialize Fingerprint Guard.
		if ( class_exists( 'GENISICH_Fingerprint_Guard' ) ) {
			GENISICH_Fingerprint_Guard::get_instance();
		}

		// Initialize Notice Inbox & Focus Mode.
		if ( class_exists( 'GENISICH_Notice_Inbox' ) ) {
			GENISICH_Notice_Inbox::get_instance();
		}

		// Initialize Environment Badge.
		if ( class_exists( 'GENISICH_Environment_Badge' ) ) {
			GENISICH_Environment_Badge::get_instance();
		}

		// Dashboard widget, Site Health test and Site Health info section.
		if ( class_exists( 'GENISICH_Site_Health' ) ) {
			GENISICH_Site_Health::init();
		}

		// Initialize Self-Hosted Update Checker (Excluded from WordPress.org directory releases per Guideline 8).
		if ( file_exists( GENISICH_PLUGIN_DIR . 'includes/class-update-checker.php' ) && defined( 'GENISICH_PLUGIN_FILE' ) ) {
			require_once GENISICH_PLUGIN_DIR . 'includes/class-update-checker.php';
			if ( class_exists( 'GENISICH_Update_Checker' ) ) {
				new GENISICH_Update_Checker( GENISICH_PLUGIN_FILE, GENISICH_VERSION );
			}
		}
	}

	/**
	 * Before 1.7.0 login limits were active without being switched on. Installing the plugin must change
	 * nothing, so they are now off by default; sites that were already protected by them stay protected.
	 *
	 * @param string $installed_version Version whose tables are installed, '0.0.0' on a first install.
	 */
	public static function keep_login_limits_on_upgrade( $installed_version ) {
		if ( '0.0.0' !== $installed_version && version_compare( $installed_version, '1.7.0', '<' ) ) {
			add_option( 'genisich_login_hardening', 1 ); // Does nothing when the choice is already stored.
		}
	}

	/**
	 * Move a Patchstack API key saved in plaintext (before 1.3.5) into encrypted storage.
	 */
	private static function migrate_plaintext_secrets() {
		$settings = get_option( 'genisich_settings', array() );
		if ( ! is_array( $settings ) ) {
			return;
		}

		// The hosting-panel bridge was removed in 1.4.0 (no panel exposes the endpoint it called).
		$removed = array( 'hosting_panel_type', 'hosting_panel_url', 'hosting_panel_optin', 'hosting_panel_key_enc' );
		if ( array_intersect( $removed, array_keys( $settings ) ) ) {
			$settings = array_diff_key( $settings, array_flip( $removed ) );
			update_option( 'genisich_settings', $settings );
		}

		if ( empty( $settings['patchstack_api_key'] ) || ! class_exists( 'GENISICH_Encryption' ) ) {
			return;
		}
		$encrypted = GENISICH_Encryption::encrypt( trim( (string) $settings['patchstack_api_key'] ), GENISICH_Encryption::HKDF_INFO_PATCHSTACK );
		if ( '' === $encrypted ) {
			return; // Keep the working key rather than lose it.
		}
		$settings['patchstack_api_key_enc'] = $encrypted;
		unset( $settings['patchstack_api_key'] );
		update_option( 'genisich_settings', $settings );
	}

	/**
	 * Apply active PHP runtime hardening rules configured via the plugin.
	 */
	private function init_runtime_hardening() {
		// 1. Runtime XML-RPC Disabling.
		if ( $this->is_task_active( 'disable_xmlrpc' ) ) {
			add_filter( 'xmlrpc_enabled', '__return_false' );
			add_filter( 'wp_headers', array( $this, 'filter_xmlrpc_headers' ) );
			remove_action( 'wp_head', 'rsd_link' );
			remove_action( 'wp_head', 'wlwmanifest_link' );
		}

		// 2. Runtime REST API User Enumeration Restriction.
		if ( $this->is_task_active( 'restrict_rest_api' ) ) {
			add_filter( 'rest_authentication_errors', array( $this, 'restrict_rest_user_enumeration' ) );
		}

		// 3. Pause automatic updates, but never WordPress security (minor) releases or translations.
		if ( $this->is_task_active( 'toggle_auto_updates' ) ) {
			add_filter( 'auto_update_plugin', '__return_false' );
			add_filter( 'auto_update_theme', '__return_false' );
			add_filter( 'allow_major_auto_core_updates', '__return_false' );
		}
	}

	/**
	 * Remove pingback/XML-RPC headers.
	 *
	 * @param array $headers HTTP headers.
	 * @return array
	 */
	public function filter_xmlrpc_headers( $headers ) {
		if ( isset( $headers['X-Pingback'] ) ) {
			unset( $headers['X-Pingback'] );
		}
		return $headers;
	}

	/**
	 * Restrict unauthenticated REST API user enumeration requests.
	 *
	 * @param WP_Error|null|bool $result Error from previous filter.
	 * @return WP_Error|null|bool
	 */
	public function restrict_rest_user_enumeration( $result ) {
		if ( true === $result || is_wp_error( $result ) ) {
			return $result;
		}

		// If user is already authenticated, allow request.
		if ( is_user_logged_in() ) {
			return $result;
		}

		// Check if accessing user routes.
		$rest_route = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		if ( false !== strpos( $rest_route, '/wp/v2/users' ) ) {
			return new WP_Error(
				'rest_forbidden_user_enumeration',
				__( 'User enumeration via REST API is disabled for unauthenticated visitors.', 'genioussonu-site-checkup' ),
				array( 'status' => rest_authorization_required_code() )
			);
		}

		return $result;
	}

	/**
	 * Per-request cache of task statuses.
	 *
	 * @var array|null
	 */
	private static $task_statuses = null;

	/**
	 * Forget cached task statuses (called whenever a status is written).
	 */
	public static function flush_task_status_cache() {
		self::$task_statuses = null;
	}

	/**
	 * Check if a task status is currently 'done'.
	 *
	 * Statuses of the runtime-hardening tasks are read with one query per request.
	 *
	 * @param string $task_id Task identifier.
	 * @return bool
	 */
	public function is_task_active( $task_id ) {
		if ( null === self::$task_statuses ) {
			$statuses = array();
			global $wpdb;
			$table_name = genisich_get_table_name( 'task_status' );
			if ( false !== $table_name ) {
				$table_name = esc_sql( $table_name );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; values are prepared.
				$rows = $wpdb->get_results(
					$wpdb->prepare(
						// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped.
						"SELECT task_id, status FROM {$table_name} WHERE task_id IN (%s, %s, %s)",
						'disable_xmlrpc',
						'restrict_rest_api',
						'toggle_auto_updates'
					)
				);
				foreach ( (array) $rows as $row ) {
					$statuses[ $row->task_id ] = $row->status;
				}
			}
			self::$task_statuses = $statuses;
		}
		$statuses = &self::$task_statuses;

		if ( ! array_key_exists( $task_id, $statuses ) && ! in_array( $task_id, array( 'disable_xmlrpc', 'restrict_rest_api', 'toggle_auto_updates' ), true ) ) {
			// Other tasks are looked up individually (rare: only admin screens).
			global $wpdb;
			$table_name = genisich_get_table_name( 'task_status' );
			if ( false === $table_name ) {
				return false;
			}
			$table_name = esc_sql( $table_name );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; task ID is prepared.
			$statuses[ $task_id ] = $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$table_name} WHERE task_id = %s LIMIT 1", $task_id ) );
		}

		return isset( $statuses[ $task_id ] ) && 'done' === $statuses[ $task_id ];
	}
}
