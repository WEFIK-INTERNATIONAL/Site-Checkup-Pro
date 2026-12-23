<?php
/**
 * Task Registry
 *
 * Registers all checklist tasks from the agency Security Check-up SOP.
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
 * Class GENISICH_Task_Registry
 */
class GENISICH_Task_Registry {

	/**
	 * Singleton instance.
	 *
	 * @var GENISICH_Task_Registry|null
	 */
	private static $instance = null;

	/**
	 * Registered tasks catalog.
	 *
	 * @var array<string, GENISICH_Task>
	 */
	private $tasks = array();

	/**
	 * Checklist sections (labels match the dashboard navigation).
	 *
	 * @return array<string,array{label:string,icon:string,desc:string}>
	 */
	public static function get_sections() {
		return array(
			'security_update'     => array(
				'label' => __( 'Updates and backups', 'genioussonu-site-checkup' ),
				'icon'  => 'dashicons-shield',
				'desc'  => __( 'Backups, update policy and known vulnerabilities in your plugins and themes.', 'genioussonu-site-checkup' ),
			),
			'general_check'       => array(
				'label' => __( 'Site condition', 'genioussonu-site-checkup' ),
				'icon'  => 'dashicons-visibility',
				'desc'  => __( 'Environment, administrator accounts, file permissions, exposed files and database health.', 'genioussonu-site-checkup' ),
			),
			'hardening'           => array(
				'label' => __( 'Server protection', 'genioussonu-site-checkup' ),
				'icon'  => 'dashicons-lock',
				'desc'  => __( 'Security headers, .htaccess and wp-config.php protections, and the login URL.', 'genioussonu-site-checkup' ),
			),
			'advanced_protection' => array(
				'label' => __( 'Login and access', 'genioussonu-site-checkup' ),
				'icon'  => 'dashicons-shield-alt',
				'desc'  => __( 'Login limits, usernames, sessions, original files and simple firewall rules.', 'genioussonu-site-checkup' ),
			),
			'regular_checks'      => array(
				'label' => __( 'Maintenance', 'genioussonu-site-checkup' ),
				'icon'  => 'dashicons-calendar-alt',
				'desc'  => __( 'Things only a person can check: passwords, restore tests and renewals.', 'genioussonu-site-checkup' ),
			),
			'seo_sop'             => array(
				'label' => __( 'Search engines', 'genioussonu-site-checkup' ),
				'icon'  => 'dashicons-search',
				'desc'  => __( 'Search engine visibility, robots.txt and Search Console reviews.', 'genioussonu-site-checkup' ),
			),
			'report'              => array(
				'label' => __( 'Client Report', 'genioussonu-site-checkup' ),
				'icon'  => 'dashicons-clipboard',
				'desc'  => __( 'Client-ready coverage report.', 'genioussonu-site-checkup' ),
			),
		);
	}

	/**
	 * Number of checks per section (excluding the report pseudo-section).
	 *
	 * @return array<string,int>
	 */
	public function get_section_counts() {
		$counts = array( 'all' => 0 );
		foreach ( $this->tasks as $task ) {
			if ( 'report' === $task->section ) {
				continue;
			}
			$counts[ $task->section ] = isset( $counts[ $task->section ] ) ? $counts[ $task->section ] + 1 : 1;
			++$counts['all'];
		}
		return $counts;
	}

	/**
	 * Get singleton instance.
	 *
	 * @return GENISICH_Task_Registry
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
		$this->register_all_tasks();
	}

	/**
	 * Register all SOP checklist items as Task objects.
	 */
	private function register_all_tasks() {
		// ==========================================
		// SECTION 1: SECURITY UPDATE
		// ==========================================

		// 1.1 Force/Verify Fresh Backup
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'trigger_backup',
					'section'          => 'security_update',
					'title'            => __( 'Recent backup', 'genioussonu-site-checkup' ),
					'description'      => __( 'Looks for a full backup from the last 48 hours (UpdraftPlus, WPvivid or one you confirm yourself). Fixes that edit server files wait until there is one.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_callback'  => function () {
						$b = GENISICH_Backup_Guard::get_backup_status();
						return array(
							'status'  => $b['is_recent'] ? 'done' : 'attention',
							'message' => $b['is_recent']
								/* translators: 1: backup plugin name, 2: hours ago */
								? sprintf( __( 'Verified recent backup (%1$s, %2$s hours ago).', 'genioussonu-site-checkup' ), $b['plugin_name'], $b['age_hours'] )
								: ( isset( $b['message'] ) ? $b['message'] : __( 'No recent backup found within the last 48 hours.', 'genioussonu-site-checkup' ) ),
						);
					},
					'run_callback'     => function () {
						$b = GENISICH_Backup_Guard::get_backup_status();
						if ( $b['is_recent'] ) {
							return array(
								'success' => true,
								/* translators: %s: backup plugin name */
								'message' => sprintf( __( 'Recent backup verified (%s).', 'genioussonu-site-checkup' ), $b['plugin_name'] ),
							);
						}
						// If manual confirmation was just recorded
						GENISICH_Backup_Guard::confirm_manual_backup();
						return array(
							'success' => true,
							'message' => __( 'Manual host/cPanel backup confirmed for the next 48 hours.', 'genioussonu-site-checkup' ),
						);
					},
				)
			)
		);

		// 1.2 Disable Auto-Updates for Plugins, Themes, Core
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'toggle_auto_updates',
					'section'          => 'security_update',
					'title'            => __( 'Pause automatic updates (optional)', 'genioussonu-site-checkup' ),
					'description'      => __( 'For sites where someone tests and applies updates by hand: pauses automatic plugin, theme and major WordPress updates. WordPress security releases and translations still install automatically.', 'genioussonu-site-checkup' ),
					'caution'          => __( 'Only do this if someone updates the site by hand at least once a week. Outdated plugins are the most common way sites get hacked.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'has_undo'         => true,
					'status_callback'  => function () {
						$active = GENISICH_Plugin::get_instance()->is_task_active( 'toggle_auto_updates' );
						// Leaving automatic updates on is the safe default, so it is not an open to-do.
						return array(
							'status'  => $active ? 'done' : 'informational',
							'message' => $active ? __( 'Automatic plugin, theme and major WordPress updates are paused. Security releases still install automatically.', 'genioussonu-site-checkup' ) : __( 'Automatic updates are allowed. Keep it that way unless someone updates this site by hand at least weekly.', 'genioussonu-site-checkup' ),
						);
					},
					'run_callback'     => function () {
						return array(
							'success' => true,
							'message' => __( 'Automatic plugin, theme and major WordPress updates paused. Security releases still install automatically.', 'genioussonu-site-checkup' ),
						);
					},
					'undo_callback'    => function () {
						return array(
							'success' => true,
							'message' => __( 'Automatic updates enabled.', 'genioussonu-site-checkup' ),
						);
					},
				)
			)
		);

		// 1.3 Wordfence Setup & Recommended Settings
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'wordfence_config',
					'section'          => 'security_update',
					'title'            => __( 'Firewall and malware scanner', 'genioussonu-site-checkup' ),
					'description'      => __( 'Checks whether the Wordfence firewall is installed and switched on. Site Checkup is not a firewall, so it works well next to one.', 'genioussonu-site-checkup' ),
					'automation_level' => 'B',
					'sub_type'         => 'guided',
					'status_callback'  => array( 'GENISICH_Wordfence_Bridge', 'get_status' ),
					'guide_data'       => array(
						'button_label' => __( 'Configure Wordfence', 'genioussonu-site-checkup' ),
						'link'         => admin_url( 'admin.php?page=Wordfence' ),
					),
				)
			)
		);

		// 1.4 Two-Factor Authentication (2FA)
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'two_factor_auth',
					'section'          => 'security_update',
					'title'            => __( 'Two-step login for administrators', 'genioussonu-site-checkup' ),
					'description'      => __( 'Checks for a plugin that asks administrators for a code as well as a password. This stops most stolen passwords from being useful.', 'genioussonu-site-checkup' ),
					'automation_level' => 'B',
					'sub_type'         => 'guided',
					'status_callback'  => array( 'GENISICH_2fa_Bridge', 'get_status' ),
					'guide_data'       => array(
						'button_label' => __( 'Configure 2FA', 'genioussonu-site-checkup' ),
						'link'         => admin_url( 'plugins.php' ),
					),
				)
			)
		);

		// 1.5 Vulnerability Intelligence (all enabled sources)
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'vulnerability_database_check',
					'section'          => 'security_update',
					'title'            => __( 'Known vulnerabilities in plugins and themes', 'genioussonu-site-checkup' ),
					'description'      => __( 'Compares your installed plugins and themes with the vulnerability sources you switch on in Settings. Results are kept for 24 hours.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_callback'  => array( 'GENISICH_Vulnerability_Checker', 'get_vulnerability_status' ),
					'run_callback'     => function () {
						return GENISICH_Vulnerability_Checker::get_vulnerability_status( true );
					},
				)
			)
		);

		// ==========================================
		// SECTION 2: GENERAL CHECK
		// ==========================================

		// 2.1 System Environment Check (PHP, WP, SSL)
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'system_environment_check',
					'section'          => 'general_check',
					'title'            => __( 'PHP, WordPress and HTTPS', 'genioussonu-site-checkup' ),
					'description'      => __( 'Checks that PHP and WordPress still get security updates and that your SSL certificate is valid and not about to run out.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_cache_ttl' => 6 * HOUR_IN_SECONDS, // Slow check: refreshed when you click Run.
					'status_callback'  => array( 'GENISICH_Scanner', 'check_system_environment' ),
					'run_callback'     => array( 'GENISICH_Scanner', 'check_system_environment' ),
				)
			)
		);

		// 2.2 Detect Rogue Administrators (Baseline Drift)
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'scan_rogue_admins',
					'section'          => 'general_check',
					'title'            => __( 'Administrator accounts', 'genioussonu-site-checkup' ),
					'description'      => __( 'Compares today\'s administrators with the list you approved, so an account added by an attacker stands out.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_callback'  => array( 'GENISICH_Scanner', 'scan_rogue_admins' ),
					'run_callback'     => array( 'GENISICH_Scanner', 'scan_rogue_admins' ),
				)
			)
		);

		// 2.2b Guessable administrator accounts
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'admin_account_names',
					'section'          => 'general_check',
					'title'            => __( 'Easy-to-guess administrator names', 'genioussonu-site-checkup' ),
					'description'      => __( 'Finds administrators called "admin" and administrators whose public name is also their username, which gives attackers half of the login.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_callback'  => array( 'GENISICH_Scanner', 'check_admin_names' ),
					'run_callback'     => array( 'GENISICH_Scanner', 'check_admin_names' ),
				)
			)
		);

		// 2.3 wp_options Integrity & Autoload Bloat
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'scan_options_integrity',
					'section'          => 'general_check',
					'title'            => __( 'Site address and slow settings', 'genioussonu-site-checkup' ),
					'description'      => __( 'Notices if your site address was changed, and finds very large settings that WordPress loads on every page.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_callback'  => array( 'GENISICH_Scanner', 'scan_options_integrity' ),
					'run_callback'     => array( 'GENISICH_Scanner', 'scan_options_integrity' ),
				)
			)
		);

		// 2.4 Audit mu-plugins Directory
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'scan_mu_plugins',
					'section'          => 'general_check',
					'title'            => __( 'Must-use plugins', 'genioussonu-site-checkup' ),
					'description'      => __( 'Lists files in the mu-plugins folder. They run on every page but do not appear on the normal Plugins screen, which makes the folder a good hiding place.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_callback'  => array( 'GENISICH_Scanner', 'scan_mu_plugins' ),
					'run_callback'     => array( 'GENISICH_Scanner', 'scan_mu_plugins' ),
				)
			)
		);

		// 2.5 Scan Exposed Backup / Sensitive Files
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'scan_exposed_files',
					'section'          => 'general_check',
					'title'            => __( 'Backups and passwords left in public', 'genioussonu-site-checkup' ),
					'description'      => __( 'Looks for database dumps, .env files and copies of wp-config.php that anyone could download.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_callback'  => array( 'GENISICH_Scanner', 'scan_exposed_files' ),
					'run_callback'     => array( 'GENISICH_Scanner', 'scan_exposed_files' ),
				)
			)
		);

		// 2.6 Detect Unwanted / Leftover Plugins
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'detect_unwanted_plugins',
					'section'          => 'general_check',
					'title'            => __( 'Leftover tools', 'genioussonu-site-checkup' ),
					'description'      => __( 'Finds file managers, database editors and migration tools that are useful for an hour and risky to keep. A copy is saved before anything is removed.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'has_undo'         => false,
					'status_callback'  => array( 'GENISICH_Plugin_Integrity', 'detect_unwanted_plugins' ),
					'run_callback'     => array( 'GENISICH_Plugin_Integrity', 'detect_unwanted_plugins' ),
					'undo_callback'    => array( 'GENISICH_Plugin_Integrity', 'undo_last_deletion' ),
				)
			)
		);

		// 2.7 Plugin Integrity (WP.org Closed/Removed Scan)
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'plugin_integrity_check',
					'section'          => 'general_check',
					'title'            => __( 'Closed plugins', 'genioussonu-site-checkup' ),
					'description'      => __( 'Finds plugins that WordPress.org has closed, often because of an unfixed security problem.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_callback'  => array( 'GENISICH_Plugin_Integrity', 'check_plugin_integrity' ),
					'run_callback'     => function () {
						return GENISICH_Plugin_Integrity::check_plugin_integrity( true );
					},
				)
			)
		);

		// 2.8 Custom Child Theme Setup (Guided)
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'scaffold_child_theme',
					'section'          => 'general_check',
					'title'            => __( 'Child theme', 'genioussonu-site-checkup' ),
					'description'      => __( 'Tells you whether your theme is a child theme. It only matters if someone edits theme files directly: those edits are lost when the theme updates.', 'genioussonu-site-checkup' ),
					'automation_level' => 'B',
					'sub_type'         => 'guided',
					'has_undo'         => false,
					'status_callback'  => array( 'GENISICH_Child_Theme', 'get_status' ),
					'guide_data'       => array(
						'button_label' => __( 'Child Theme Guide', 'genioussonu-site-checkup' ),
						'link'         => 'https://developer.wordpress.org/themes/advanced-topics/child-themes/',
					),
				)
			)
		);

		// 2.9 File Permissions Audit (wp-config <= 0640, 0644/0755)
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'file_permissions_audit',
					'section'          => 'general_check',
					'title'            => __( 'File permissions', 'genioussonu-site-checkup' ),
					'description'      => __( 'Checks that important files and folders cannot be read or changed by other accounts on the same server.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_callback'  => array( 'GENISICH_Scanner', 'audit_file_permissions' ),
					'run_callback'     => function () {
						return GENISICH_Scanner::audit_file_permissions( true );
					},
				)
			)
		);

		// 2.10 PHP Security Restrictions (disable_functions & open_basedir)
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'php_server_restrictions',
					'section'          => 'general_check',
					'title'            => __( 'PHP safety limits', 'genioussonu-site-checkup' ),
					'description'      => __( 'Checks whether your host has switched off the PHP functions attackers use to run commands. Only your host can change this.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_callback'  => array( 'GENISICH_Scanner', 'check_php_server_restrictions' ),
					'run_callback'     => function () {
						return GENISICH_Scanner::check_php_server_restrictions( true );
					},
				)
			)
		);

		// 2.11 Database Table Prefix Detection
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'db_prefix_check',
					'section'          => 'general_check',
					'title'            => __( 'Database table prefix', 'genioussonu-site-checkup' ),
					'description'      => __( 'Tells you whether the database uses the standard "wp_" prefix. Changing it adds very little protection, so there is no need to.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_callback'  => array( 'GENISICH_Scanner', 'check_db_prefix' ),
					'run_callback'     => function () {
						return GENISICH_Scanner::check_db_prefix( true );
					},
				)
			)
		);

		// 2.12 TLS Protocol & Certificate Chain Depth Probe
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'tls_cert_depth_check',
					'section'          => 'general_check',
					'title'            => __( 'HTTPS quality', 'genioussonu-site-checkup' ),
					'description'      => __( 'Checks that the server refuses old, breakable encryption (TLS 1.0 and 1.1) and sends its complete certificate chain.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_callback'  => array( 'GENISICH_Scanner', 'check_tls_and_cert_depth' ),
					'run_callback'     => function () {
						return GENISICH_Scanner::check_tls_and_cert_depth( true );
					},
				)
			)
		);

		// 2.13 Domain Email Authentication (SPF & DMARC)
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'email_domain_auth_check',
					'section'          => 'general_check',
					'title'            => __( 'Email sender records', 'genioussonu-site-checkup' ),
					'description'      => __( 'Looks up the SPF and DMARC records that stop others from sending email in your name and keep yours out of spam folders.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_callback'  => array( 'GENISICH_Scanner', 'check_domain_email_auth' ),
					'run_callback'     => function () {
						return GENISICH_Scanner::check_domain_email_auth( true );
					},
				)
			)
		);

		// 2.14 REST API Security Auditor
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'rest_api_security_audit',
					'section'          => 'general_check',
					'title'            => __( 'REST API access', 'genioussonu-site-checkup' ),
					'description'      => __( 'Goes through every REST API address your plugins add and points out any that let strangers change something.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_cache_ttl' => 6 * HOUR_IN_SECONDS, // Slow check: refreshed when you click Run.
					'status_callback'  => function () {
						if ( ! class_exists( 'GENISICH_Rest_Auditor' ) ) {
							return array(
								'status'  => 'pending',
								'message' => __( 'REST API Auditor not loaded.', 'genioussonu-site-checkup' ),
							);
						}
						$audit = GENISICH_Rest_Auditor::audit_routes();
						$high  = isset( $audit['summary']['high_risk'] ) ? $audit['summary']['high_risk'] : 0;
						$total = isset( $audit['summary']['total_endpoints'] ) ? $audit['summary']['total_endpoints'] : 0;
						if ( $high > 0 ) {
							return array(
								'status'  => 'attention',
								/* translators: 1: count of high-risk endpoints, 2: total endpoints */
								'message' => sprintf( __( '%1$d of %2$d REST API addresses may let strangers change something. See the list under Tools.', 'genioussonu-site-checkup' ), $high, $total ),
								'data'    => $audit['summary'],
							);
						}
						return array(
							'status'  => 'done',
							/* translators: %d: total endpoints */
							'message' => sprintf( __( 'None of the %d REST API addresses let strangers change something they should not.', 'genioussonu-site-checkup' ), $total ),
							'data'    => $audit['summary'],
						);
					},
					'run_callback'     => function () {
						if ( ! class_exists( 'GENISICH_Rest_Auditor' ) ) {
							return array(
								'success' => false,
								'message' => __( 'REST API Auditor not loaded.', 'genioussonu-site-checkup' ),
							);
						}
						$audit = GENISICH_Rest_Auditor::audit_routes();
						$high  = isset( $audit['summary']['high_risk'] ) ? $audit['summary']['high_risk'] : 0;
						$total = isset( $audit['summary']['total_endpoints'] ) ? $audit['summary']['total_endpoints'] : 0;
						/* translators: 1: count of high-risk endpoints, 2: total endpoints */
						$high_msg = sprintf( __( '%1$d of %2$d REST API addresses may let strangers change something. See the list under Tools.', 'genioussonu-site-checkup' ), $high, $total );
						/* translators: %d: total endpoints */
						$clean_msg = sprintf( __( 'None of the %d REST API addresses let strangers change something they should not.', 'genioussonu-site-checkup' ), $total );
						return array(
							'success' => true,
							'status'  => $high > 0 ? 'attention' : 'done',
							'message' => $high > 0 ? $high_msg : $clean_msg,
							'summary' => $audit['summary'],
						);
					},
				)
			)
		);

		// 2.15 Environment Tagging & Admin Bar Badge
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'environment_badge_check',
					'section'          => 'general_check',
					'title'            => __( 'Environment label', 'genioussonu-site-checkup' ),
					'description'      => __( 'Shows whether this is the live, staging or development site, so nobody edits the wrong one.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_callback'  => function () {
						if ( ! class_exists( 'GENISICH_Environment_Badge' ) ) {
							return array(
								'status'  => 'pending',
								'message' => __( 'Environment Badge component not loaded.', 'genioussonu-site-checkup' ),
							);
						}
						$confirmed = GENISICH_Environment_Badge::is_confirmed();
						$env       = GENISICH_Environment_Badge::get_environment();
						if ( $confirmed ) {
							return array(
								'status'  => 'done',
								/* translators: %s: environment name */
								'message' => sprintf( __( 'Environment set to %s. It is shown in the admin bar.', 'genioussonu-site-checkup' ), ucfirst( $env ) ),
								'data'    => array(
									'environment' => $env,
									'confirmed'   => true,
								),
							);
						}
						return array(
							'status'  => 'pending',
							/* translators: %s: environment name */
							'message' => sprintf( __( 'This looks like: %s. Confirm it, or choose another label under Tools.', 'genioussonu-site-checkup' ), ucfirst( $env ) ),
							'data'    => array(
								'environment' => $env,
								'confirmed'   => false,
							),
						);
					},
					'run_callback'     => function () {
						if ( ! class_exists( 'GENISICH_Environment_Badge' ) ) {
							return array(
								'success' => false,
								'message' => __( 'Environment Badge component not loaded.', 'genioussonu-site-checkup' ),
							);
						}
						$suggested = GENISICH_Environment_Badge::suggest_environment();
						update_option( GENISICH_Environment_Badge::OPTION_KEY, $suggested );
						return array(
							'success' => true,
							'status'  => 'done',
							/* translators: %s: environment name */
							'message' => sprintf( __( 'Environment confirmed as %s. Admin bar badge updated.', 'genioussonu-site-checkup' ), ucfirst( $suggested ) ),
							'data'    => array(
								'environment' => $suggested,
								'confirmed'   => true,
							),
						);
					},
				)
			)
		);

		// 2.16 Developer Diagnostic Snapshot
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'diagnostic_snapshot_check',
					'section'          => 'general_check',
					'title'            => __( 'Support information', 'genioussonu-site-checkup' ),
					'description'      => __( 'Collects versions, plugins and settings for a support request, without passwords or keys.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_callback'  => function () {
						if ( ! class_exists( 'GENISICH_Diagnostic_Snapshot' ) ) {
							return array(
								'status'  => 'pending',
								'message' => __( 'Diagnostic Snapshot component not loaded.', 'genioussonu-site-checkup' ),
							);
						}
						return array(
							'status'  => 'done',
							'message' => __( 'Ready. You can copy it under Tools.', 'genioussonu-site-checkup' ),
						);
					},
					'run_callback'     => function () {
						if ( ! class_exists( 'GENISICH_Diagnostic_Snapshot' ) ) {
							return array(
								'success' => false,
								'message' => __( 'Diagnostic Snapshot component not loaded.', 'genioussonu-site-checkup' ),
							);
						}
						$snapshot = GENISICH_Diagnostic_Snapshot::compile();
						return array(
							'success'  => true,
							'status'   => 'done',
							'message'  => __( 'Developer diagnostic snapshot generated successfully.', 'genioussonu-site-checkup' ),
							'markdown' => $snapshot['markdown'],
							'data'     => $snapshot,
						);
					},
				)
			)
		);

		// 2.17 WP-Cron Scheduled Events Audit
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'cron_job_audit',
					'section'          => 'general_check',
					'title'            => __( 'Scheduled tasks', 'genioussonu-site-checkup' ),
					'description'      => __( 'Checks that WordPress runs its scheduled tasks (backups, updates, planned posts) on time.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_callback'  => function () {
						if ( ! class_exists( 'GENISICH_Cron_Auditor' ) ) {
							return array(
								'status'  => 'pending',
								'message' => __( 'Cron Auditor component not loaded.', 'genioussonu-site-checkup' ),
							);
						}
						$audit = GENISICH_Cron_Auditor::audit_cron_jobs();
						$overdue = $audit['summary']['overdue_count'];
						$dupes   = $audit['summary']['duplicate_count'];
						$total   = $audit['summary']['total_jobs'];
						if ( $overdue > 0 || $dupes > 0 ) {
							return array(
								'status'  => 'attention',
								/* translators: 1: overdue count, 2: duplicate count, 3: total jobs */
								'message' => sprintf( __( '%1$d scheduled task(s) are more than an hour late and %2$d are scheduled twice, out of %3$d.', 'genioussonu-site-checkup' ), $overdue, $dupes, $total ),
								'data'    => $audit['summary'],
							);
						}
						return array(
							'status'  => 'done',
							/* translators: %d: total scheduled jobs */
							'message' => sprintf( __( 'All %d scheduled tasks are on time.', 'genioussonu-site-checkup' ), $total ),
							'data'    => $audit['summary'],
						);
					},
					'run_callback'     => function () {
						if ( ! class_exists( 'GENISICH_Cron_Auditor' ) ) {
							return array(
								'success' => false,
								'message' => __( 'Cron Auditor component not loaded.', 'genioussonu-site-checkup' ),
							);
						}
						$audit   = GENISICH_Cron_Auditor::audit_cron_jobs();
						$overdue = $audit['summary']['overdue_count'];
						$dupes   = $audit['summary']['duplicate_count'];
						$total   = $audit['summary']['total_jobs'];
						/* translators: 1: overdue count, 2: duplicate count */
						$overdue_msg = sprintf( __( '%1$d scheduled task(s) are more than an hour late and %2$d are scheduled twice.', 'genioussonu-site-checkup' ), $overdue, $dupes );
						/* translators: %d: total scheduled jobs */
						$clean_msg   = sprintf( __( 'All %d scheduled tasks are on time.', 'genioussonu-site-checkup' ), $total );
						return array(
							'success' => true,
							'status'  => ( $overdue > 0 || $dupes > 0 ) ? 'attention' : 'done',
							'message' => ( $overdue > 0 || $dupes > 0 ) ? $overdue_msg : $clean_msg,
							'summary' => $audit['summary'],
						);
					},
				)
			)
		);

		// 2.18 Database Health Scanner
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'db_health_scanner',
					'section'          => 'general_check',
					'title'            => __( 'Database leftovers', 'genioussonu-site-checkup' ),
					'description'      => __( 'Counts old revisions, expired temporary data and details of deleted posts and users that can be cleaned up.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_cache_ttl' => 6 * HOUR_IN_SECONDS, // Slow check: refreshed when you click Run.
					'status_callback'  => function () {
						if ( ! class_exists( 'GENISICH_Db_Health_Scanner' ) ) {
							return array(
								'status'  => 'pending',
								'message' => __( 'Database Health Scanner component not loaded.', 'genioussonu-site-checkup' ),
							);
						}
						$scan = GENISICH_Db_Health_Scanner::scan();
						$bloat = $scan['summary']['total_bloat_items'];
						$mb    = $scan['summary']['estimated_savings_mb'];
						if ( $bloat > 0 ) {
							return array(
								'status'  => 'informational',
								/* translators: 1: bloat items count, 2: estimated megabytes */
								'message' => sprintf( __( '%1$d leftover item(s) could be cleaned up, about %2$s MB. You can do that under Tools.', 'genioussonu-site-checkup' ), $bloat, $mb ),
								'data'    => $scan['summary'],
							);
						}
						return array(
							'status'  => 'done',
							'message' => __( 'Nothing to clean up.', 'genioussonu-site-checkup' ),
							'data'    => $scan['summary'],
						);
					},
					'run_callback'     => function () {
						if ( ! class_exists( 'GENISICH_Db_Health_Scanner' ) ) {
							return array(
								'success' => false,
								'message' => __( 'Database Health Scanner component not loaded.', 'genioussonu-site-checkup' ),
							);
						}
						$scan  = GENISICH_Db_Health_Scanner::scan();
						$bloat = $scan['summary']['total_bloat_items'];
						$mb    = $scan['summary']['estimated_savings_mb'];
						/* translators: 1: bloat items count, 2: estimated megabytes */
						$bloat_msg = sprintf( __( '%1$d leftover item(s) could be cleaned up, about %2$s MB. You can do that under Tools.', 'genioussonu-site-checkup' ), $bloat, $mb );
						return array(
							'success' => true,
							'status'  => $bloat > 0 ? 'informational' : 'done',
							'message' => $bloat > 0 ? $bloat_msg : __( 'Nothing to clean up.', 'genioussonu-site-checkup' ),
							'summary' => $scan['summary'],
							'details' => $scan['details'],
						);
					},
				)
			)
		);

		// 2.19 Migration Readiness Check
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'migration_readiness_check',
					'section'          => 'general_check',
					'title'            => __( 'Ready to move to a new address', 'genioussonu-site-checkup' ),
					'description'      => __( 'Finds stored web addresses that would break if the domain changed. It only matters when you plan to move the site.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_cache_ttl' => 6 * HOUR_IN_SECONDS, // Slow check: refreshed when you click Run.
					'status_callback'  => function () {
						if ( ! class_exists( 'GENISICH_Migration_Readiness' ) ) {
							return array(
								'status'  => 'pending',
								'message' => __( 'Migration Readiness component not loaded.', 'genioussonu-site-checkup' ),
							);
						}
						$scan  = GENISICH_Migration_Readiness::scan();
						$count = $scan['summary']['total_findings'];
						if ( $count > 0 ) {
							// Normal for WordPress (widgets, theme and plugin settings): nothing to fix, only a way to migrate.
							return array(
								'status'  => 'done',
								/* translators: %d: number of serialized database rows */
								'message' => sprintf( _n( '%d serialized database row contains your site address, which is normal. When you move the site, change the address with WP-CLI search-replace or a migration plugin, never a plain SQL find-and-replace.', '%d serialized database rows contain your site address, which is normal. When you move the site, change the address with WP-CLI search-replace or a migration plugin, never a plain SQL find-and-replace.', $count, 'genioussonu-site-checkup' ), $count ),
								'data'    => $scan['summary'],
							);
						}
						return array(
							'status'  => 'done',
							'message' => __( 'Zero serialized URL risks detected. Database is ready for safe migration.', 'genioussonu-site-checkup' ),
							'data'    => $scan['summary'],
						);
					},
					'run_callback'     => function () {
						if ( ! class_exists( 'GENISICH_Migration_Readiness' ) ) {
							return array(
								'success' => false,
								'message' => __( 'Migration Readiness component not loaded.', 'genioussonu-site-checkup' ),
							);
						}
						$scan  = GENISICH_Migration_Readiness::scan();
						$count = $scan['summary']['total_findings'];
						/* translators: %d: number of serialized database rows */
						$risk_msg = sprintf( __( '%d stored item(s) contain your web address in a form a simple search-and-replace would break. Use "wp search-replace" or a migration plugin if you ever move the site.', 'genioussonu-site-checkup' ), $count );
						return array(
							'success'  => true,
							'status'   => $count > 0 ? 'informational' : 'done',
							'message'  => $count > 0 ? $risk_msg : __( 'Nothing stored in the database would break when the address changes.', 'genioussonu-site-checkup' ),
							'summary'  => $scan['summary'],
							'guidance' => $scan['guidance'],
						);
					},
				)
			)
		);

		// 2.20 Update Changelog Intelligence Digest
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'changelog_digest_check',
					'section'          => 'general_check',
					'title'            => __( 'What is in the pending updates', 'genioussonu-site-checkup' ),
					'description'      => __( 'Lists the updates that are waiting and highlights the ones that mention a security fix.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_callback'  => function () {
						if ( ! class_exists( 'GENISICH_Changelog_Digest' ) ) {
							return array(
								'status'  => 'pending',
								'message' => __( 'Changelog Digest component not loaded.', 'genioussonu-site-checkup' ),
							);
						}
						$digest = GENISICH_Changelog_Digest::compile_digest();
						$total  = $digest['summary']['total_updates'];
						if ( $total > 0 ) {
							return array(
								'status'  => empty( $digest['summary']['security_updates'] ) ? 'informational' : 'attention',
								/* translators: %d: number of updates */
								'message' => sprintf( __( '%d update(s) are waiting. The notes are under Tools.', 'genioussonu-site-checkup' ), $total ),
								'data'    => $digest['summary'],
							);
						}
						return array(
							'status'  => 'done',
							'message' => __( 'All plugins and themes are up to date.', 'genioussonu-site-checkup' ),
							'data'    => $digest['summary'],
						);
					},
					'run_callback'     => function () {
						if ( ! class_exists( 'GENISICH_Changelog_Digest' ) ) {
							return array(
								'success' => false,
								'message' => __( 'Changelog Digest component not loaded.', 'genioussonu-site-checkup' ),
							);
						}
						$digest = GENISICH_Changelog_Digest::compile_digest();
						$total  = $digest['summary']['total_updates'];
						/* translators: %d: number of updates */
						$up_msg = sprintf( __( '%d update(s) are waiting. The notes are under Tools.', 'genioussonu-site-checkup' ), $total );
						return array(
							'success' => true,
							'status'  => $total > 0 ? ( empty( $digest['summary']['security_updates'] ) ? 'informational' : 'attention' ) : 'done',
							'message' => $total > 0 ? $up_msg : __( 'All plugins and themes are up to date.', 'genioussonu-site-checkup' ),
							'summary' => $digest['summary'],
							'items'   => $digest['items'],
						);
					},
				)
			)
		);

		// 2.21 External Fingerprint & Information Disclosure Audit
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'external_fingerprint_check',
					'section'          => 'general_check',
					'title'            => __( 'What strangers can see', 'genioussonu-site-checkup' ),
					'description'      => __( 'Opens your site the way a visitor would and looks for files, version numbers and error logs that should not be public.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_callback'  => function () {
						if ( ! class_exists( 'GENISICH_External_Fingerprint' ) ) {
							return array(
								'status'  => 'pending',
								'message' => __( 'External Fingerprint scanner not loaded.', 'genioussonu-site-checkup' ),
							);
						}
						$res         = GENISICH_External_Fingerprint::scan();
						$exposed_cnt = isset( $res['exposed_count'] ) ? (int) $res['exposed_count'] : 0;
						return array(
							'status'        => $exposed_cnt > 0 ? 'attention' : ( empty( $res['total_probed'] ) ? 'pending' : 'done' ), // Nothing checked is not a clean result.
							'message'       => isset( $res['message'] ) ? $res['message'] : '',
							'exposed_count' => $exposed_cnt,
							'exposed_items' => isset( $res['exposed_items'] ) ? $res['exposed_items'] : array(),
						);
					},
					'run_callback'     => function () {
						if ( ! class_exists( 'GENISICH_External_Fingerprint' ) ) {
							return array(
								'success' => false,
								'message' => __( 'External Fingerprint scanner not loaded.', 'genioussonu-site-checkup' ),
							);
						}
						$res         = GENISICH_External_Fingerprint::scan( true );
						$exposed_cnt = isset( $res['exposed_count'] ) ? (int) $res['exposed_count'] : 0;
						return array(
							'success'       => true,
							'status'        => $exposed_cnt > 0 ? 'attention' : ( empty( $res['total_probed'] ) ? 'pending' : 'done' ), // Nothing checked is not a clean result.
							'message'       => isset( $res['message'] ) ? $res['message'] : '',
							'exposed_count' => $exposed_cnt,
							'exposed_items' => isset( $res['exposed_items'] ) ? $res['exposed_items'] : array(),
						);
					},
				)
			)
		);

		// ==========================================
		// SECTION 3: HARDENING (.htaccess & wp-config)
		// ==========================================

		// 3.1 Disable XML-RPC (PHP Runtime Filter)
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'disable_xmlrpc',
					'section'          => 'hardening',
					'title'            => __( 'Turn off XML-RPC', 'genioussonu-site-checkup' ),
					'description'      => __( 'XML-RPC is an old way for apps to connect. Attackers use it to try many passwords in one request.', 'genioussonu-site-checkup' ),
					'caution'          => __( 'Jetpack, the WordPress mobile app and some publishing tools need XML-RPC. Leave it on if you use one of them.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'has_undo'         => true,
					'status_callback'  => function () {
						$active = GENISICH_Plugin::get_instance()->is_task_active( 'disable_xmlrpc' );
						return array(
							'status'  => $active ? 'done' : 'pending',
							'message' => $active ? __( 'XML-RPC is disabled via core filters.', 'genioussonu-site-checkup' ) : __( 'XML-RPC is on.', 'genioussonu-site-checkup' ),
						);
					},
					'run_callback'     => function () {
						return array(
							'success' => true,
							'message' => __( 'XML-RPC runtime filter activated.', 'genioussonu-site-checkup' ),
						);
					},
					'undo_callback'    => function () {
						return array(
							'success' => true,
							'message' => __( 'XML-RPC filter deactivated.', 'genioussonu-site-checkup' ),
						);
					},
				)
			)
		);

		// 3.2 Restrict REST API User Enumeration
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'restrict_rest_api',
					'section'          => 'hardening',
					'title'            => __( 'Hide usernames in the REST API', 'genioussonu-site-checkup' ),
					'description'      => __( 'Stops visitors from listing your authors\' usernames through the REST API. People who are signed in are not affected.', 'genioussonu-site-checkup' ),
					'caution'          => __( 'A separate front end or app that shows author details without signing in would stop getting them.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'has_undo'         => true,
					'status_callback'  => function () {
						$active = GENISICH_Plugin::get_instance()->is_task_active( 'restrict_rest_api' );
						return array(
							'status'  => $active ? 'done' : 'pending',
							'message' => $active ? __( 'REST user enumeration restricted for visitors.', 'genioussonu-site-checkup' ) : __( 'Anyone can list your authors through the REST API.', 'genioussonu-site-checkup' ),
						);
					},
					'run_callback'     => function () {
						return array(
							'success' => true,
							'message' => __( 'REST user route restriction activated.', 'genioussonu-site-checkup' ),
						);
					},
					'undo_callback'    => function () {
						return array(
							'success' => true,
							'message' => __( 'REST user route restriction deactivated.', 'genioussonu-site-checkup' ),
						);
					},
				)
			)
		);

		// 3.3 Hide PHP Version Header (PHP-FPM header unset first + Apache mod_php fallback)
		$php_version_rules = "<IfModule mod_headers.c>\nHeader unset X-Powered-By\n</IfModule>\n<IfModule mod_php7.c>\nphp_flag expose_php off\n</IfModule>\n<IfModule mod_php8.c>\nphp_flag expose_php off\n</IfModule>";
		$php_version_nginx = 'fastcgi_hide_header X-Powered-By;';

		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'hide_php_version',
					'section'          => 'hardening',
					'title'            => __( 'Hide the PHP version', 'genioussonu-site-checkup' ),
					'description'      => __( 'Removes the header that tells every visitor which PHP version you run.', 'genioussonu-site-checkup' ),
					'recommended'      => true,
					'automation_level' => 'A',
					'sub_type'         => 'writes_files',
					'requires_backup'  => true,
					'requires_reauth'  => true,
					'has_undo'         => true,
					'has_diff'         => true,
					'nginx_snippet'    => $php_version_nginx,
					'status_callback'  => function () {
						$http = class_exists( 'GENISICH_HTTP_Verifier' ) ? GENISICH_HTTP_Verifier::verify_task( 'hide_php_version' ) : array( 'verified' => false );
						if ( ! empty( $http['verified'] ) ) {
							return array(
								'status'  => 'done',
								'message' => $http['message'],
							);
						}
						$has = GENISICH_Htaccess_Manager::has_named_rule( 'HidePHPVersion' );
						if ( $has ) {
							return array(
								'status'  => 'applied_unverified',
								'message' => __( 'The rule is saved, but a test of your live site could not confirm it yet.', 'genioussonu-site-checkup' ),
							);
						}
						if ( ! GENISICH_Htaccess_Manager::supports_htaccess() && ! GENISICH_Htaccess_Manager::has_nginx_tier2() ) {
							return array(
								'status'  => 'pending',
								'is_na'   => false,
								'message' => __( 'Your server does not read .htaccess, so this rule has to be added to the server settings by hand.', 'genioussonu-site-checkup' ),
							);
						}
						return array(
							'status'  => 'pending',
							'message' => '',
						);
					},
					'diff_callback'    => function () {
						return GENISICH_Htaccess_Manager::get_named_rule_diff( 'HidePHPVersion' );
					},
					'run_callback'     => function () {
						return GENISICH_Htaccess_Manager::enable_named_rule( 'HidePHPVersion' );
					},
					'undo_callback'    => function () {
						return GENISICH_Htaccess_Manager::disable_named_rule( 'HidePHPVersion' );
					},
				)
			)
		);

		// 3.4 Clickjacking Protection (X-Frame-Options)
		$clickjack_rules = "<IfModule mod_headers.c>\nHeader always append X-Frame-Options SAMEORIGIN\n</IfModule>";
		$clickjack_nginx = 'add_header X-Frame-Options "SAMEORIGIN" always;';

		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'clickjacking_protection',
					'section'          => 'hardening',
					'title'            => __( 'Stop other sites from framing yours', 'genioussonu-site-checkup' ),
					'description'      => __( 'Prevents other websites from loading yours inside an invisible frame to trick people into clicking.', 'genioussonu-site-checkup' ),
					'caution'          => __( 'Pages you show inside a frame on another domain will stop loading there.', 'genioussonu-site-checkup' ),
					'recommended'      => true,
					'automation_level' => 'A',
					'sub_type'         => 'writes_files',
					'requires_backup'  => true,
					'requires_reauth'  => true,
					'has_undo'         => true,
					'has_diff'         => true,
					'nginx_snippet'    => $clickjack_nginx,
					'status_callback'  => function () {
						$http = class_exists( 'GENISICH_HTTP_Verifier' ) ? GENISICH_HTTP_Verifier::verify_task( 'clickjacking_protection' ) : array( 'verified' => false );
						if ( ! empty( $http['verified'] ) ) {
							return array(
								'status'  => 'done',
								'message' => $http['message'],
							);
						}
						$has = GENISICH_Htaccess_Manager::has_named_rule( 'Clickjacking' );
						if ( $has ) {
							return array(
								'status'  => 'applied_unverified',
								'message' => __( 'The rule is saved, but a test of your live site could not confirm it yet.', 'genioussonu-site-checkup' ),
							);
						}
						if ( ! GENISICH_Htaccess_Manager::supports_htaccess() && ! GENISICH_Htaccess_Manager::has_nginx_tier2() ) {
							return array(
								'status'  => 'pending',
								'is_na'   => false,
								'message' => __( 'Your server does not read .htaccess, so this rule has to be added to the server settings by hand.', 'genioussonu-site-checkup' ),
							);
						}
						return array(
							'status'  => 'pending',
							'message' => '',
						);
					},
					'diff_callback'    => function () {
						return GENISICH_Htaccess_Manager::get_named_rule_diff( 'Clickjacking' );
					},
					'run_callback'     => function () {
						return GENISICH_Htaccess_Manager::enable_named_rule( 'Clickjacking' );
					},
					'undo_callback'    => function () {
						return GENISICH_Htaccess_Manager::disable_named_rule( 'Clickjacking' );
					},
				)
			)
		);

		// 3.5 MIME Sniffing Protection (X-Content-Type-Options)
		$nosniff_rules = "<IfModule mod_headers.c>\nHeader set X-Content-Type-Options nosniff\n</IfModule>";
		$nosniff_nginx = 'add_header X-Content-Type-Options "nosniff" always;';

		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'nosniff_header',
					'section'          => 'hardening',
					'title'            => __( 'Stop browsers guessing file types', 'genioussonu-site-checkup' ),
					'description'      => __( 'Tells browsers to trust the declared file type, so an uploaded file cannot be run as a script.', 'genioussonu-site-checkup' ),
					'recommended'      => true,
					'automation_level' => 'A',
					'sub_type'         => 'writes_files',
					'requires_backup'  => true,
					'requires_reauth'  => true,
					'has_undo'         => true,
					'has_diff'         => true,
					'nginx_snippet'    => $nosniff_nginx,
					'status_callback'  => function () {
						$http = class_exists( 'GENISICH_HTTP_Verifier' ) ? GENISICH_HTTP_Verifier::verify_task( 'nosniff_header' ) : array( 'verified' => false );
						if ( ! empty( $http['verified'] ) ) {
							return array(
								'status'  => 'done',
								'message' => $http['message'],
							);
						}
						$has = GENISICH_Htaccess_Manager::has_named_rule( 'MimeSniffing' );
						if ( $has ) {
							return array(
								'status'  => 'applied_unverified',
								'message' => __( 'The rule is saved, but a test of your live site could not confirm it yet.', 'genioussonu-site-checkup' ),
							);
						}
						if ( ! GENISICH_Htaccess_Manager::supports_htaccess() && ! GENISICH_Htaccess_Manager::has_nginx_tier2() ) {
							return array(
								'status'  => 'pending',
								'is_na'   => false,
								'message' => __( 'Your server does not read .htaccess, so this rule has to be added to the server settings by hand.', 'genioussonu-site-checkup' ),
							);
						}
						return array(
							'status'  => 'pending',
							'message' => '',
						);
					},
					'diff_callback'    => function () {
						return GENISICH_Htaccess_Manager::get_named_rule_diff( 'MimeSniffing' );
					},
					'run_callback'     => function () {
						return GENISICH_Htaccess_Manager::enable_named_rule( 'MimeSniffing' );
					},
					'undo_callback'    => function () {
						return GENISICH_Htaccess_Manager::disable_named_rule( 'MimeSniffing' );
					},
				)
			)
		);

		// 3.5b Referrer-Policy
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'referrer_policy',
					'section'          => 'hardening',
					'title'            => __( 'Share less about where visitors came from', 'genioussonu-site-checkup' ),
					'description'      => __( 'When someone follows a link to another website, only your domain is passed on and not the full page address.', 'genioussonu-site-checkup' ),
					'recommended'      => true,
					'automation_level' => 'A',
					'sub_type'         => 'writes_files',
					'requires_backup'  => true,
					'requires_reauth'  => true,
					'has_undo'         => true,
					'has_diff'         => true,
					'nginx_snippet'    => 'add_header Referrer-Policy "strict-origin-when-cross-origin" always;',
					'status_callback'  => function () {
						$http = class_exists( 'GENISICH_HTTP_Verifier' ) ? GENISICH_HTTP_Verifier::verify_task( 'referrer_policy' ) : array( 'verified' => false );
						if ( ! empty( $http['verified'] ) ) {
							return array(
								'status'  => 'done',
								'message' => $http['message'],
							);
						}
						$has = GENISICH_Htaccess_Manager::has_named_rule( 'referrer_policy' );
						if ( $has ) {
							return array(
								'status'  => 'applied_unverified',
								'message' => __( 'The rule is saved, but a test of your live site could not confirm it yet.', 'genioussonu-site-checkup' ),
							);
						}
						if ( ! GENISICH_Htaccess_Manager::supports_htaccess() && ! GENISICH_Htaccess_Manager::has_nginx_tier2() ) {
							return array(
								'status'  => 'pending',
								'is_na'   => false,
								'message' => __( 'Your server does not read .htaccess, so this rule has to be added to the server settings by hand.', 'genioussonu-site-checkup' ),
							);
						}
						return array(
							'status'  => 'pending',
							'message' => '',
						);
					},
					'diff_callback'    => function () {
						return GENISICH_Htaccess_Manager::get_named_rule_diff( 'referrer_policy' );
					},
					'run_callback'     => function () {
						return GENISICH_Htaccess_Manager::enable_named_rule( 'referrer_policy' );
					},
					'undo_callback'    => function () {
						return GENISICH_Htaccess_Manager::disable_named_rule( 'referrer_policy' );
					},
				)
			)
		);

		// 3.6 Strict Transport Security (HSTS)
		$hsts_rules = "<IfModule mod_headers.c>\nHeader always set Strict-Transport-Security \"max-age=300; includeSubDomains\"\n</IfModule>";
		$hsts_nginx = 'add_header Strict-Transport-Security "max-age=300; includeSubDomains" always;';

		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'hsts_header',
					'section'          => 'hardening',
					'title'            => __( 'Always use HTTPS', 'genioussonu-site-checkup' ),
					'description'      => __( 'Tells browsers to open your site only over HTTPS, even when someone types http://.', 'genioussonu-site-checkup' ),
					'caution'          => __( 'Browsers remember this. Only switch it on if HTTPS will keep working on this domain.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'writes_files',
					'requires_backup'  => true,
					'requires_reauth'  => true,
					'has_undo'         => true,
					'has_diff'         => true,
					'nginx_snippet'    => $hsts_nginx,
					'status_callback'  => function () {
						if ( ! is_ssl() ) {
							return array(
								'status'  => 'not_applicable',
								'message' => __( 'This needs HTTPS. Set up a certificate first.', 'genioussonu-site-checkup' ),
							);
						}
						$http = class_exists( 'GENISICH_HTTP_Verifier' ) ? GENISICH_HTTP_Verifier::verify_task( 'hsts_header' ) : array( 'verified' => false );
						if ( ! empty( $http['verified'] ) ) {
							return array(
								'status'  => 'done',
								'message' => $http['message'],
							);
						}
						$has = GENISICH_Htaccess_Manager::has_named_rule( 'HSTS' );
						if ( $has ) {
							return array(
								'status'  => 'applied_unverified',
								'message' => __( 'The rule is saved, but a test of your live site could not confirm it yet.', 'genioussonu-site-checkup' ),
							);
						}
						if ( ! GENISICH_Htaccess_Manager::supports_htaccess() && ! GENISICH_Htaccess_Manager::has_nginx_tier2() ) {
							return array(
								'status'  => 'pending',
								'is_na'   => false,
								'message' => __( 'Your server does not read .htaccess, so this rule has to be added to the server settings by hand.', 'genioussonu-site-checkup' ),
							);
						}
						return array(
							'status'  => 'pending',
							'message' => '',
						);
					},
					'diff_callback'    => function () {
						return GENISICH_Htaccess_Manager::get_named_rule_diff( 'HSTS' );
					},
					'run_callback'     => function () {
						return GENISICH_Htaccess_Manager::enable_named_rule( 'HSTS' );
					},
					'undo_callback'    => function () {
						return GENISICH_Htaccess_Manager::disable_named_rule( 'HSTS' );
					},
				)
			)
		);

		// 3.7 Disable Directory Browsing
		$indexes_rules = 'Options -Indexes';
		$indexes_nginx = 'autoindex off;';

		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'disable_directory_listing',
					'section'          => 'hardening',
					'title'            => __( 'Hide folder contents', 'genioussonu-site-checkup' ),
					'description'      => __( 'Stops visitors from browsing the list of files in folders without an index page.', 'genioussonu-site-checkup' ),
					'recommended'      => true,
					'automation_level' => 'A',
					'sub_type'         => 'writes_files',
					'requires_backup'  => true,
					'requires_reauth'  => true,
					'has_undo'         => true,
					'has_diff'         => true,
					'nginx_snippet'    => $indexes_nginx,
					'status_callback'  => function () {
						$http = class_exists( 'GENISICH_HTTP_Verifier' ) ? GENISICH_HTTP_Verifier::verify_task( 'disable_directory_listing' ) : array( 'verified' => false );
						if ( ! empty( $http['verified'] ) ) {
							return array(
								'status'  => 'done',
								'message' => $http['message'],
							);
						}
						$has = GENISICH_Htaccess_Manager::has_named_rule( 'DisableIndexes' );
						if ( $has ) {
							return array(
								'status'  => 'applied_unverified',
								'message' => __( 'The rule is saved, but a test of your live site could not confirm it yet.', 'genioussonu-site-checkup' ),
							);
						}
						if ( ! GENISICH_Htaccess_Manager::supports_htaccess() && ! GENISICH_Htaccess_Manager::has_nginx_tier2() ) {
							return array(
								'status'  => 'pending',
								'is_na'   => false,
								'message' => __( 'Your server does not read .htaccess, so this rule has to be added to the server settings by hand.', 'genioussonu-site-checkup' ),
							);
						}
						return array(
							'status'  => 'pending',
							'message' => '',
						);
					},
					'diff_callback'    => function () {
						return GENISICH_Htaccess_Manager::get_named_rule_diff( 'DisableIndexes' );
					},
					'run_callback'     => function () {
						return GENISICH_Htaccess_Manager::enable_named_rule( 'DisableIndexes' );
					},
					'undo_callback'    => function () {
						return GENISICH_Htaccess_Manager::disable_named_rule( 'DisableIndexes' );
					},
				)
			)
		);

		// 3.8 Block Access to Sensitive Files via .htaccess
		$sensitive_rules = "<FilesMatch \"^(\\.git|\\.env|\\.bak|wp-config\\.php|readme\\.html|license\\.txt|composer\\.(json|lock))\">\nOrder allow,deny\nDeny from all\n</FilesMatch>";
		$sensitive_nginx = "location ~* /\\.(git|env|bak) {\n    deny all;\n}\nlocation = /wp-config.php {\n    deny all;\n}";

		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'protect_sensitive_files',
					'section'          => 'hardening',
					'title'            => __( 'Block private files', 'genioussonu-site-checkup' ),
					'description'      => __( 'Blocks public access to files such as .env, .git, backups, readme.html and wp-config.php.', 'genioussonu-site-checkup' ),
					'recommended'      => true,
					'automation_level' => 'A',
					'sub_type'         => 'writes_files',
					'requires_backup'  => true,
					'requires_reauth'  => true,
					'has_undo'         => true,
					'has_diff'         => true,
					'nginx_snippet'    => $sensitive_nginx,
					'status_callback'  => function () {
						$http = class_exists( 'GENISICH_HTTP_Verifier' ) ? GENISICH_HTTP_Verifier::verify_task( 'protect_sensitive_files' ) : array( 'verified' => false );
						if ( ! empty( $http['verified'] ) ) {
							return array(
								'status'  => 'done',
								'message' => $http['message'],
							);
						}
						$has = GENISICH_Htaccess_Manager::has_named_rule( 'ProtectSensitiveFiles' );
						if ( $has ) {
							return array(
								'status'  => 'applied_unverified',
								'message' => __( 'The rule is saved, but a test of your live site could not confirm it yet.', 'genioussonu-site-checkup' ),
							);
						}
						if ( ! GENISICH_Htaccess_Manager::supports_htaccess() && ! GENISICH_Htaccess_Manager::has_nginx_tier2() ) {
							return array(
								'status'  => 'pending',
								'is_na'   => false,
								'message' => __( 'Your server does not read .htaccess, so this rule has to be added to the server settings by hand.', 'genioussonu-site-checkup' ),
							);
						}
						return array(
							'status'  => 'pending',
							'message' => '',
						);
					},
					'diff_callback'    => function () {
						return GENISICH_Htaccess_Manager::get_named_rule_diff( 'ProtectSensitiveFiles' );
					},
					'run_callback'     => function () {
						return GENISICH_Htaccess_Manager::enable_named_rule( 'ProtectSensitiveFiles' );
					},
					'undo_callback'    => function () {
						return GENISICH_Htaccess_Manager::disable_named_rule( 'ProtectSensitiveFiles' );
					},
				)
			)
		);

		// 3.9 Block xmlrpc.php via Web Server
		$xmlrpc_htaccess = "<Files xmlrpc.php>\nOrder Deny,Allow\nDeny from all\n</Files>";
		$xmlrpc_nginx    = "location = /xmlrpc.php {\n    deny all;\n}";

		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'block_xmlrpc_htaccess',
					'section'          => 'hardening',
					'title'            => __( 'Block XML-RPC on the server', 'genioussonu-site-checkup' ),
					'description'      => __( 'Refuses requests to xmlrpc.php before WordPress starts, which also saves server work during an attack.', 'genioussonu-site-checkup' ),
					'caution'          => __( 'Jetpack, the WordPress mobile app and some publishing tools need XML-RPC. Leave it on if you use one of them.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'writes_files',
					'requires_backup'  => true,
					'requires_reauth'  => true,
					'has_undo'         => true,
					'has_diff'         => true,
					'nginx_snippet'    => $xmlrpc_nginx,
					'status_callback'  => function () {
						$http = class_exists( 'GENISICH_HTTP_Verifier' ) ? GENISICH_HTTP_Verifier::verify_task( 'block_xmlrpc_htaccess' ) : array( 'verified' => false );
						if ( ! empty( $http['verified'] ) ) {
							return array(
								'status'  => 'done',
								'message' => $http['message'],
							);
						}
						$has = GENISICH_Htaccess_Manager::has_named_rule( 'BlockXMLRPC' );
						if ( $has ) {
							return array(
								'status'  => 'applied_unverified',
								'message' => __( 'The rule is saved, but a test of your live site could not confirm it yet.', 'genioussonu-site-checkup' ),
							);
						}
						if ( ! GENISICH_Htaccess_Manager::supports_htaccess() && ! GENISICH_Htaccess_Manager::has_nginx_tier2() ) {
							return array(
								'status'  => 'pending',
								'is_na'   => false,
								'message' => __( 'Your server does not read .htaccess, so this rule has to be added to the server settings by hand.', 'genioussonu-site-checkup' ),
							);
						}
						return array(
							'status'  => 'pending',
							'message' => '',
						);
					},
					'diff_callback'    => function () {
						return GENISICH_Htaccess_Manager::get_named_rule_diff( 'BlockXMLRPC' );
					},
					'run_callback'     => function () {
						return GENISICH_Htaccess_Manager::enable_named_rule( 'BlockXMLRPC' );
					},
					'undo_callback'    => function () {
						return GENISICH_Htaccess_Manager::disable_named_rule( 'BlockXMLRPC' );
					},
				)
			)
		);

		// 3.10 Disable wp-admin File Editing (DISALLOW_FILE_EDIT)
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'disable_file_edit',
					'section'          => 'hardening',
					'title'            => __( 'Remove the file editors from wp-admin', 'genioussonu-site-checkup' ),
					'description'      => __( 'Turns off the built-in theme and plugin file editors, so a stolen administrator login cannot be used to add code there.', 'genioussonu-site-checkup' ),
					'caution'          => __( 'Anyone who edits theme files inside wp-admin will need FTP or their host\'s file manager instead.', 'genioussonu-site-checkup' ),
					'recommended'      => true,
					'automation_level' => 'A',
					'sub_type'         => 'writes_files',
					'requires_backup'  => true,
					'requires_reauth'  => true,
					'has_undo'         => true,
					'has_diff'         => true,
					'status_callback'  => function () {
						$http = class_exists( 'GENISICH_HTTP_Verifier' ) ? GENISICH_HTTP_Verifier::verify_task( 'disable_file_edit' ) : array( 'verified' => false );
						if ( ! empty( $http['verified'] ) ) {
							return array(
								'status'  => 'done',
								'message' => $http['message'],
							);
						}
						$disallow = defined( 'DISALLOW_FILE_EDIT' ) && DISALLOW_FILE_EDIT;
						if ( $disallow ) {
							return array(
								'status'  => 'applied_unverified',
								'message' => __( 'Constant defined, awaiting fresh process verification.', 'genioussonu-site-checkup' ),
							);
						}
						if ( class_exists( 'GENISICH_Wp_Config_Manager' ) && GENISICH_Wp_Config_Manager::has_constant_in_file( 'DISALLOW_FILE_EDIT' ) ) {
							return array(
								'status'  => 'applied_unverified',
								'message' => __( 'Constant configured in wp-config.php, awaiting fresh process verification.', 'genioussonu-site-checkup' ),
							);
						}
						return array(
							'status'  => 'pending',
							'message' => __( 'The file editors are switched on.', 'genioussonu-site-checkup' ),
						);
					},
					'diff_callback'    => function () {
						return GENISICH_Wp_Config_Manager::get_diff_preview( array( 'DISALLOW_FILE_EDIT' => true ) );
					},
					'run_callback'     => function () {
						return GENISICH_Wp_Config_Manager::update_constants( array( 'DISALLOW_FILE_EDIT' => true ) );
					},
					'undo_callback'    => function () {
						return GENISICH_Wp_Config_Manager::update_constants( array( 'DISALLOW_FILE_EDIT' => false ) );
					},
				)
			)
		);

		// 3.11 Rotate WordPress Security Salts (wp-config.php)
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'rotate_salts',
					'section'          => 'hardening',
					'title'            => __( 'Replace the security keys', 'genioussonu-site-checkup' ),
					'description'      => __( 'Creates eight new secret keys in wp-config.php. Do this after a break-in or when someone with server access leaves.', 'genioussonu-site-checkup' ),
					'caution'          => __( 'Everyone is signed out, including you, and this cannot be undone.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'writes_files',
					'requires_backup'  => true,
					'requires_reauth'  => true,
					'status_callback'  => function () {
						$last_rotated = get_option( 'genisich_salts_last_rotated' );
						if ( ! empty( $last_rotated ) ) {
							$days = round( ( time() - $last_rotated ) / 86400, 1 );
							if ( $days > 180 ) {
								return array(
									'status'  => 'attention',
									/* translators: %s: number of days */
									'message' => sprintf( __( 'Salts were last rotated %s days ago. Rotate them about every six months, and right away after any suspected break-in.', 'genioussonu-site-checkup' ), number_format_i18n( $days ) ),
								);
							}
							return array(
								'status'  => 'done',
								/* translators: %s: number of days */
								'message' => sprintf( __( 'Salts rotated successfully (%s day(s) ago).', 'genioussonu-site-checkup' ), $days ),
							);
						}
						return array(
							'status'  => 'pending',
							'message' => __( 'Only needed after a break-in or when someone with server access leaves.', 'genioussonu-site-checkup' ),
						);
					},
					'has_diff'         => true,
					'diff_callback'    => function () {
						return array(
							'file'         => 'wp-config.php',
							'insert_block' => __( "The 8 security keys in wp-config.php are replaced with new random ones.\n\nEveryone is logged out right away, including you, and has to log in again.", 'genioussonu-site-checkup' ),
						);
					},
					'run_callback'     => function () {
						return GENISICH_Wp_Config_Manager::rotate_salts();
					},
				)
			)
		);

		// 3.12 Change wp-admin Login URL (Guided + Conflict Checks + Emergency wp-config Recovery)
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'login_url_rename',
					'section'          => 'hardening',
					'title'            => __( 'Move the login page', 'genioussonu-site-checkup' ),
					'description'      => __( 'Gives the login page an address of your choice, so automated attacks on wp-login.php find nothing.', 'genioussonu-site-checkup' ),
					'caution'          => __( 'Tell everyone who signs in about the new address, and save it somewhere safe.', 'genioussonu-site-checkup' ),
					'automation_level' => 'B',
					'sub_type'         => 'guided',
					'status_callback'  => function () {
						if ( GENISICH_Login_Renamer::is_wps_hide_login_active() ) {
							return array(
								'status'  => 'done',
								'message' => __( 'Managed via WPS Hide Login.', 'genioussonu-site-checkup' ),
							);
						}
						$slug = GENISICH_Login_Renamer::get_login_slug();
						if ( ! empty( $slug ) ) {
							$http = class_exists( 'GENISICH_HTTP_Verifier' ) ? GENISICH_HTTP_Verifier::verify_task( 'login_url_rename' ) : array( 'verified' => false );
							if ( ! empty( $http['verified'] ) ) {
								return array(
									'status'  => 'done',
									'message' => $http['message'],
								);
							}
							return array(
								'status'  => 'applied_unverified',
								/* translators: %s: custom login slug */
								'message' => sprintf( __( 'Custom login URL set (/%s/), but live probe could not verify redirection yet.', 'genioussonu-site-checkup' ), $slug ),
							);
						}
						$conflict = GENISICH_Login_Renamer::get_conflicting_plugin();
						if ( false !== $conflict ) {
							return array(
								'status'  => 'done',
								/* translators: %s: conflicting plugin name */
								'message' => sprintf( __( 'Managed via %s.', 'genioussonu-site-checkup' ), $conflict ),
							);
						}
						return array(
							'status'  => 'pending',
							'message' => __( 'The login page is at the standard address, /wp-login.php.', 'genioussonu-site-checkup' ),
						);
					},
					'guide_data'       => array(
						'button_label' => __( 'Change Login URL', 'genioussonu-site-checkup' ),
						'action'       => 'modal_login_rename',
					),
				)
			)
		);

		// 3.13 Disable Front-End Debug Output (WP_DEBUG_DISPLAY)
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'wp_debug_display_check',
					'section'          => 'hardening',
					'title'            => __( 'Hide PHP errors from visitors', 'genioussonu-site-checkup' ),
					'description'      => __( 'Keeps error messages off your pages. They can reveal file paths and look alarming to visitors.', 'genioussonu-site-checkup' ),
					'recommended'      => true,
					'automation_level' => 'A',
					'sub_type'         => 'writes_files',
					'requires_backup'  => true,
					'requires_reauth'  => true,
					'has_undo'         => true,
					'has_diff'         => true,
					'status_callback'  => function () {
						$http = class_exists( 'GENISICH_HTTP_Verifier' ) ? GENISICH_HTTP_Verifier::verify_task( 'wp_debug_display_check' ) : array( 'verified' => false );
						if ( ! empty( $http['verified'] ) ) {
							return array(
								'status'  => 'done',
								'message' => $http['message'],
							);
						}
						$raw = GENISICH_Scanner::check_wp_debug_display();
						if ( ! empty( $raw['config_written_false'] ) ) {
							return array(
								'status'  => 'applied_unverified',
								'message' => __( 'WP_DEBUG_DISPLAY set to false in wp-config.php, awaiting fresh process verification.', 'genioussonu-site-checkup' ),
							);
						}
						return $raw;
					},
					'diff_callback'    => function () {
						return GENISICH_Wp_Config_Manager::get_diff_preview( array( 'WP_DEBUG_DISPLAY' => false ) );
					},
					'run_callback'     => function () {
						$result = GENISICH_Wp_Config_Manager::update_constants( array( 'WP_DEBUG_DISPLAY' => false ) );
						// Flush the cached result so the next status check reads wp-config.php directly.
						delete_transient( 'genisich_debug_display_cache' );
						return $result;
					},
					'undo_callback'    => function () {
						return GENISICH_Wp_Config_Manager::update_constants( array( 'WP_DEBUG_DISPLAY' => true ) );
					},
				)
			)
		);

		// 3.14 Security Disclosure Policy (security.txt)
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'security_txt_check',
					'section'          => 'hardening',
					'title'            => __( 'Security contact file', 'genioussonu-site-checkup' ),
					'description'      => __( 'Publishes a small standard file (security.txt) that tells researchers how to report a problem to you.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'has_undo'         => true,
					'status_callback'  => function () {
						$raw = GENISICH_Security_Txt::check_status();
						if ( isset( $raw['status'] ) && 'done' === $raw['status'] ) {
							$http = class_exists( 'GENISICH_HTTP_Verifier' ) ? GENISICH_HTTP_Verifier::verify_task( 'security_txt_check' ) : array( 'verified' => false );
							if ( ! empty( $http['verified'] ) ) {
								return array(
									'status'  => 'done',
									'message' => $http['message'],
								);
							}
							return array(
								'status'  => 'applied_unverified',
								'message' => __( 'security.txt exists on disk, but live HTTP request did not confirm 200 OK at /.well-known/security.txt.', 'genioussonu-site-checkup' ),
							);
						}
						return $raw;
					},
					// Wrapped so the runner's $force_refresh flag is never passed in as the Contact value.
					'run_callback'     => function () {
						return GENISICH_Security_Txt::generate();
					},
					'undo_callback'    => array( 'GENISICH_Security_Txt', 'undo' ),
				)
			)
		);

		// ==========================================
		// SECTION 4: SEO SOP
		// ==========================================

		// 4.1 Robots.txt Review
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'robots_txt_review',
					'section'          => 'seo_sop',
					'title'            => __( 'Search engines are allowed in', 'genioussonu-site-checkup' ),
					'description'      => __( 'Makes sure neither the Reading settings nor robots.txt tell search engines to ignore your site.', 'genioussonu-site-checkup' ),
					'automation_level' => 'C',
					'sub_type'         => 'manual',
					'status_callback'  => function () {
						$blog_public = (int) get_option( 'blog_public', 1 );
						if ( 0 === $blog_public ) {
							return array(
								'status'  => 'attention',
								'message' => __( 'Search engines are asked to stay away. Change this under Settings > Reading when the site goes live.', 'genioussonu-site-checkup' ),
							);
						}
						// Locates physical robots.txt if present in webroot; no dedicated core function exists for physical robots.txt inspection.
						$file = get_home_path() . 'robots.txt';
						if ( file_exists( $file ) ) {
							$content = file_get_contents( $file );
							if ( self::robots_blocks_everyone( (string) $content ) ) {
								return array(
									'status'  => 'attention',
									'message' => __( 'Your robots.txt file tells every search engine to stay away ("Disallow: /").', 'genioussonu-site-checkup' ),
								);
							}
						}
						return array(
							'status'  => 'done',
							'message' => __( 'Search engines may visit the whole site.', 'genioussonu-site-checkup' ),
						);
					},
					'guide_data'       => array(
						'link' => home_url( '/robots.txt' ),
					),
				)
			)
		);

		// 4.2 GSC & Bing Webmaster Review
		$domain = wp_parse_url( home_url(), PHP_URL_HOST );
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'gsc_bing_audit',
					'section'          => 'seo_sop',
					'title'            => __( 'Search Console and Bing', 'genioussonu-site-checkup' ),
					'description'      => __( 'Opens Google Search Console and Bing Webmaster Tools, where hacked pages and indexing problems show up first.', 'genioussonu-site-checkup' ),
					'automation_level' => 'B',
					'sub_type'         => 'guided',
					'guide_data'       => array(
						'gsc_url'  => 'https://search.google.com/search-console?resource_id=' . rawurlencode( home_url() ),
						'bing_url' => 'https://www.bing.com/webmasters/',
					),
				)
			)
		);

		// 4.3 GSC 6-Month URL Removal Recheck
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'gsc_removal_reminder',
					'section'          => 'seo_sop',
					'title'            => __( 'Google removal requests', 'genioussonu-site-checkup' ),
					'description'      => __( 'Google hides a removed page for only about six months. Note your requests here and set a reminder.', 'genioussonu-site-checkup' ),
					'automation_level' => 'C',
					'sub_type'         => 'manual',
				)
			)
		);

		// ==========================================
		// SECTION 5: REGULAR CHECKS (15-Day Cadence)
		// ==========================================

		// 5.1 cPanel Password Rotation
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'cpanel_password_rotation',
					'section'          => 'regular_checks',
					'title'            => __( 'Hosting account passwords', 'genioussonu-site-checkup' ),
					'description'      => __( 'Review who can sign in to hosting, FTP and the database. Change a password when someone leaves, when it was shared, or when it may have leaked.', 'genioussonu-site-checkup' ),
					'automation_level' => 'C',
					'sub_type'         => 'manual',
				)
			)
		);

		// 5.2 WordPress Admin Credential Rotation
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'admin_password_rotation',
					'section'          => 'regular_checks',
					'title'            => __( 'Administrator passwords', 'genioussonu-site-checkup' ),
					'description'      => __( 'Make sure every administrator uses a long password that is not used anywhere else. Change it when someone leaves or it may have leaked.', 'genioussonu-site-checkup' ),
					'automation_level' => 'C',
					'sub_type'         => 'manual',
				)
			)
		);

		// 5.3 Staging Site HTTP Password Protection
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'staging_site_protection',
					'section'          => 'regular_checks',
					'title'            => __( 'Staging site is private', 'genioussonu-site-checkup' ),
					'description'      => __( 'A public copy of your site can be found by search engines and is often less protected. Put a password in front of it.', 'genioussonu-site-checkup' ),
					'automation_level' => 'C',
					'sub_type'         => 'manual',
					'status_callback'  => function () {
						// The environment tag, not a word in the address: "contest.com" and "devon.org" are not staging sites.
						$is_staging = class_exists( 'GENISICH_Environment_Badge' ) && 'staging' === GENISICH_Environment_Badge::get_environment();
						$has_auth   = isset( $_SERVER['PHP_AUTH_USER'] ) || isset( $_SERVER['REMOTE_USER'] );
						if ( $is_staging && ! $has_auth ) {
							return array(
								'status'  => 'attention',
								'message' => __( 'This looks like a staging site that anyone can open. Ask your host to put a password in front of it.', 'genioussonu-site-checkup' ),
							);
						} elseif ( $has_auth ) {
							return array(
								'status'  => 'done',
								'message' => __( 'HTTP Basic Auth protection is active.', 'genioussonu-site-checkup' ),
							);
						}
						return array(
							'status'  => 'pending',
							'message' => __( 'If you keep a staging copy of this site, check that it asks for a password.', 'genioussonu-site-checkup' ),
						);
					},
				)
			)
		);

		// 5.4 Wordfence Alert Monitoring Inbox
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'wordfence_email_alert',
					'section'          => 'regular_checks',
					'title'            => __( 'Security emails reach someone', 'genioussonu-site-checkup' ),
					'description'      => __( 'If your security plugin sends alerts, check that they go to an inbox a person reads.', 'genioussonu-site-checkup' ),
					'automation_level' => 'C',
					'sub_type'         => 'manual',
				)
			)
		);

		// 5.5 Quarterly Backup Restore Test
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'backup_restore_test',
					'section'          => 'regular_checks',
					'title'            => __( 'Try restoring a backup', 'genioussonu-site-checkup' ),
					'description'      => __( 'A backup is only useful if it works. Every few months, restore one to a test site and check it.', 'genioussonu-site-checkup' ),
					'automation_level' => 'C',
					'sub_type'         => 'manual',
				)
			)
		);

		// 5.6 Domain, SSL & Hosting Expiry Audit
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'domain_ssl_hosting_expiry',
					'section'          => 'regular_checks',
					'title'            => __( 'Domain and hosting renewals', 'genioussonu-site-checkup' ),
					'description'      => __( 'Check that the domain, SSL certificate and hosting renew automatically and that the payment card is still valid.', 'genioussonu-site-checkup' ),
					'automation_level' => 'C',
					'sub_type'         => 'manual',
				)
			)
		);

		// 5.7 Incident Response Contact Sheet
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'incident_response_contact',
					'section'          => 'regular_checks',
					'title'            => __( 'Who to call in an emergency', 'genioussonu-site-checkup' ),
					'description'      => __( 'Saves the person to contact if the site is hacked or down. It appears on the client report.', 'genioussonu-site-checkup' ),
					'automation_level' => 'C',
					'sub_type'         => 'manual',
					'status_callback'  => function () {
						$s           = get_option( 'genisich_settings', array() );
						$has_contact = ! empty( $s['incident_contact_email'] ) || ! empty( $s['incident_contact_phone'] );
						$contact_val = ! empty( $s['incident_contact_name'] ) ? $s['incident_contact_name'] : ( ! empty( $s['incident_contact_email'] ) ? $s['incident_contact_email'] : '' );
						/* translators: %s: contact details */
						$msg_contact = sprintf( __( 'Incident contact configured: %s', 'genioussonu-site-checkup' ), esc_html( $contact_val ) );
						return array(
							'status'  => $has_contact ? 'done' : 'pending',
							'message' => $has_contact ? $msg_contact : __( 'No contact saved yet. Add one in Settings and it appears on the client report.', 'genioussonu-site-checkup' ),
						);
					},
				)
			)
		);

		// ==========================================
		// SECTION 6: ADVANCED PROTECTION
		// ==========================================

		// 6.1 Block User & Author Enumeration
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'block_user_enumeration',
					'section'          => 'advanced_protection',
					'title'            => __( 'Hide usernames from scanners', 'genioussonu-site-checkup' ),
					'description'      => __( 'Stops bots from finding usernames through author links and the REST API.', 'genioussonu-site-checkup' ),
					'caution'          => __( 'A separate front end or app that shows author details without signing in would stop getting them.', 'genioussonu-site-checkup' ),
					'recommended'      => true,
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'has_undo'         => true,
					'status_callback'  => function () {
						$active = get_option( 'genisich_block_user_enumeration', false );
						if ( $active ) {
							$http = class_exists( 'GENISICH_HTTP_Verifier' ) ? GENISICH_HTTP_Verifier::verify_task( 'block_user_enumeration' ) : array( 'verified' => false );
							if ( ! empty( $http['verified'] ) ) {
								return array(
									'status'  => 'done',
									'message' => $http['message'],
								);
							}
							return array(
								'status'  => 'applied_unverified',
								'message' => __( 'User enumeration protection enabled in settings, but live probe was not blocked.', 'genioussonu-site-checkup' ),
							);
						}
						return array(
							'status'  => 'pending',
							'message' => __( 'Usernames can be found through author links.', 'genioussonu-site-checkup' ),
						);
					},
					'run_callback'     => function () {
						update_option( 'genisich_block_user_enumeration', true );
						return array(
							'success' => true,
							'message' => __( 'User & author enumeration blocked.', 'genioussonu-site-checkup' ),
						);
					},
					'undo_callback'    => function () {
						delete_option( 'genisich_block_user_enumeration' );
						return array(
							'success' => true,
							'message' => __( 'User enumeration protection disabled.', 'genioussonu-site-checkup' ),
						);
					},
				)
			)
		);

		// 6.2 Progressive Login Throttling & Honeypot
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'login_hardening',
					'section'          => 'advanced_protection',
					'title'            => __( 'Limit login attempts', 'genioussonu-site-checkup' ),
					'description'      => __( 'Makes someone wait after 3 wrong passwords, and longer after 5 and 10. Also catches simple bots and does not reveal which usernames exist.', 'genioussonu-site-checkup' ),
					'caution'          => __( 'People who mistype their password three times wait one minute. If your site is behind a proxy such as Cloudflare, set the trusted proxy address first (see the FAQ).', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'has_undo'         => true,
					'status_callback'  => function () {
						$active = get_option( 'genisich_login_hardening', false );
						return array(
							'status'  => $active ? 'done' : 'pending',
							'message' => $active ? __( 'Repeated wrong passwords are slowed down.', 'genioussonu-site-checkup' ) : __( 'There is no limit on wrong passwords.', 'genioussonu-site-checkup' ),
						);
					},
					'run_callback'     => function () {
						update_option( 'genisich_login_hardening', true );
						return array(
							'success' => true,
							'message' => __( 'Login throttling & honeypot enabled.', 'genioussonu-site-checkup' ),
						);
					},
					'undo_callback'    => function () {
						update_option( 'genisich_login_hardening', 0 );
						return array(
							'success' => true,
							'message' => __( 'Login throttling disabled.', 'genioussonu-site-checkup' ),
						);
					},
				)
			)
		);

		// 6.3 Active Session Governance
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'session_governance',
					'section'          => 'advanced_protection',
					'title'            => __( 'Where you are signed in', 'genioussonu-site-checkup' ),
					'description'      => __( 'Shows every device signed in to your account and lets you sign the others out.', 'genioussonu-site-checkup' ),
					'automation_level' => 'B',
					'sub_type'         => 'guided',
					'guide_data'       => array( 'action' => 'open_sessions_modal' ),
					'status_callback'  => function () {
						$sessions = class_exists( 'GENISICH_Session_Manager' ) ? GENISICH_Session_Manager::get_user_sessions( get_current_user_id() ) : array();
						$count    = count( $sessions );
						return array(
							'status'  => ( $count <= 2 ) ? 'done' : 'informational',
							/* translators: %d: number of devices */
							'message' => sprintf( _n( 'You are signed in on %d device or browser.', 'You are signed in on %d devices or browsers. Check that you know them all.', $count, 'genioussonu-site-checkup' ), $count ),
						);
					},
				)
			)
		);

		// 6.4 Hide WordPress Version & Generator
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'hide_wordpress_fingerprint',
					'section'          => 'advanced_protection',
					'title'            => __( 'Hide the WordPress version', 'genioussonu-site-checkup' ),
					'description'      => __( 'Removes the WordPress version number from your pages and feeds.', 'genioussonu-site-checkup' ),
					'recommended'      => true,
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'has_undo'         => true,
					'status_callback'  => function () {
						$active = get_option( 'genisich_hide_generator', false );
						if ( $active ) {
							$http = class_exists( 'GENISICH_HTTP_Verifier' ) ? GENISICH_HTTP_Verifier::verify_task( 'hide_wordpress_fingerprint' ) : array( 'verified' => false );
							if ( ! empty( $http['verified'] ) ) {
								return array(
									'status'  => 'done',
									'message' => $http['message'],
								);
							}
							return array(
								'status'  => 'applied_unverified',
								'message' => __( 'Generator tag suppression enabled, but live HTML probe still detected WordPress version string.', 'genioussonu-site-checkup' ),
							);
						}
						return array(
							'status'  => 'pending',
							'message' => __( 'The WordPress version is shown in the page source.', 'genioussonu-site-checkup' ),
						);
					},
					'run_callback'     => function () {
						update_option( 'genisich_hide_generator', true );
						return array(
							'success' => true,
							'message' => __( 'WordPress generator version hidden.', 'genioussonu-site-checkup' ),
						);
					},
					'undo_callback'    => function () {
						delete_option( 'genisich_hide_generator' );
						return array(
							'success' => true,
							'message' => __( 'WordPress generator tag restored.', 'genioussonu-site-checkup' ),
						);
					},
				)
			)
		);

		// 6.5 Strip Script/Style Version Queries (Opt-In)
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'strip_script_versions',
					'section'          => 'advanced_protection',
					'title'            => __( 'Remove version numbers from file addresses', 'genioussonu-site-checkup' ),
					'description'      => __( 'Removes "?ver=" from script and style addresses.', 'genioussonu-site-checkup' ),
					'caution'          => __( 'Visitors may keep seeing old styles after an update, because the address of the file no longer changes. Most sites should leave this off.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'has_undo'         => true,
					'status_callback'  => function () {
						$active = get_option( 'genisich_strip_ver', false );
						return array(
							'status'  => $active ? 'done' : 'pending',
							'message' => $active ? __( 'Version strings stripped from enqueued assets.', 'genioussonu-site-checkup' ) : __( 'Version numbers are shown. That is fine for most sites.', 'genioussonu-site-checkup' ),
						);
					},
					'run_callback'     => function () {
						update_option( 'genisich_strip_ver', true );
						return array(
							'success' => true,
							'message' => __( '?ver= parameters removed from scripts and styles.', 'genioussonu-site-checkup' ),
						);
					},
					'undo_callback'    => function () {
						delete_option( 'genisich_strip_ver' );
						return array(
							'success' => true,
							'message' => __( 'Asset version parameters restored.', 'genioussonu-site-checkup' ),
						);
					},
				)
			)
		);

		// 6.6 Block PHP Execution in Uploads Directory
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'deny_uploads_php',
					'section'          => 'advanced_protection',
					'title'            => __( 'Block scripts in the uploads folder', 'genioussonu-site-checkup' ),
					'description'      => __( 'The uploads folder should hold pictures and documents. This stops PHP files there from running, which defeats many break-ins.', 'genioussonu-site-checkup' ),
					'recommended'      => true,
					'automation_level' => 'A',
					'sub_type'         => 'writes_files',
					'requires_backup'  => true,
					'requires_reauth'  => true,
					'has_undo'         => true,
					'has_diff'         => true,
					'nginx_snippet'    => 'location ~* ^/wp-content/uploads/.*\\.php$ { deny all; }',
					'status_callback'  => function () {
						$http = class_exists( 'GENISICH_HTTP_Verifier' ) ? GENISICH_HTTP_Verifier::verify_task( 'deny_uploads_php' ) : array( 'verified' => false );
						if ( ! empty( $http['verified'] ) ) {
							return array(
								'status'  => 'done',
								'message' => $http['message'],
							);
						}
						$has = GENISICH_Htaccess_Manager::has_named_rule( 'deny_uploads_php' );
						if ( $has ) {
							return array(
								'status'  => 'applied_unverified',
								'message' => __( 'The rule is saved, but a test of your live site could not confirm it yet.', 'genioussonu-site-checkup' ),
							);
						}
						if ( ! GENISICH_Htaccess_Manager::supports_htaccess() && ! GENISICH_Htaccess_Manager::has_nginx_tier2() ) {
							return array(
								'status'  => 'pending',
								'is_na'   => false,
								'message' => __( 'Your server does not read .htaccess, so this rule has to be added to the server settings by hand.', 'genioussonu-site-checkup' ),
							);
						}
						return array(
							'status'  => 'pending',
							'message' => __( 'PHP files in the uploads folder would run.', 'genioussonu-site-checkup' ),
						);
					},
					'diff_callback'    => function () {
						return GENISICH_Htaccess_Manager::get_named_rule_diff( 'deny_uploads_php' );
					},
					'run_callback'     => function () {
						return GENISICH_Htaccess_Manager::enable_named_rule( 'deny_uploads_php' );
					},
					'undo_callback'    => function () {
						return GENISICH_Htaccess_Manager::disable_named_rule( 'deny_uploads_php' );
					},
				)
			)
		);

		// 6.7 Core Checksums Integrity Scan
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'core_checksum_integrity',
					'section'          => 'advanced_protection',
					'title'            => __( 'WordPress files are original', 'genioussonu-site-checkup' ),
					'description'      => __( 'Compares every WordPress core file with the official version. Plugins and themes are not included.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_callback'  => function () {
						return class_exists( 'GENISICH_Integrity_Monitor' ) ? GENISICH_Integrity_Monitor::check_core_checksums() : array( 'status' => 'pending' );
					},
					'run_callback'     => function () {
						return class_exists( 'GENISICH_Integrity_Monitor' ) ? GENISICH_Integrity_Monitor::check_core_checksums( true ) : array( 'success' => false );
					},
				)
			)
		);

		// 6.8 Scan Uploads for Executable PHP Files
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'scan_uploads_executables',
					'section'          => 'advanced_protection',
					'title'            => __( 'No scripts in the uploads folder', 'genioussonu-site-checkup' ),
					'description'      => __( 'Looks for PHP files among your uploads. There is almost never a good reason for one to be there.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'status_callback'  => function () {
						return class_exists( 'GENISICH_Integrity_Monitor' ) ? GENISICH_Integrity_Monitor::scan_uploads_for_executables() : array( 'status' => 'pending' );
					},
					'run_callback'     => function () {
						return class_exists( 'GENISICH_Integrity_Monitor' ) ? GENISICH_Integrity_Monitor::scan_uploads_for_executables() : array( 'success' => false );
					},
				)
			)
		);

		// 6.9 Lightweight Basic Firewall Rules (Opt-In, Individually Toggleable)
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'basic_firewall_rules',
					'section'          => 'advanced_protection',
					'title'            => __( 'Block obvious attack addresses', 'genioussonu-site-checkup' ),
					'description'      => __( 'Refuses web addresses that contain typical attack text. It is a simple filter and does not replace a firewall.', 'genioussonu-site-checkup' ),
					'caution'          => __( 'A real search for text such as "union select" would be refused. Try your search, filters and payment pages afterwards.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'writes_files',
					'requires_backup'  => true,
					'requires_reauth'  => true,
					'has_undo'         => true,
					'has_diff'         => true,
					'nginx_snippet'    => 'if ($query_string ~* "(union.*select|<script|\\.\\./|base64_decode)") { return 403; }',
					'status_callback'  => function () {
						$http = class_exists( 'GENISICH_HTTP_Verifier' ) ? GENISICH_HTTP_Verifier::verify_task( 'basic_firewall_rules' ) : array( 'verified' => false );
						if ( ! empty( $http['verified'] ) ) {
							return array(
								'status'  => 'done',
								'message' => $http['message'],
							);
						}
						$present = 0;
						foreach ( array( 'sqli', 'xss', 'traversal', 'rce' ) as $rule ) {
							$present += GENISICH_Htaccess_Manager::has_named_rule( 'basic_firewall_' . $rule ) ? 1 : 0;
						}
						if ( 4 === $present ) {
							return array(
								'status'  => 'applied_unverified',
								'message' => __( 'The rule is saved, but a test of your live site could not confirm it yet.', 'genioussonu-site-checkup' ),
							);
						}
						if ( $present > 0 ) {
							return array(
								'status'  => 'attention',
								/* translators: %d: number of firewall rule groups in place, out of 4 */
								'message' => sprintf( __( 'Only %d of the 4 firewall rule groups are in place. Click Run to apply the rest.', 'genioussonu-site-checkup' ), $present ),
							);
						}
						if ( ! GENISICH_Htaccess_Manager::supports_htaccess() && ! GENISICH_Htaccess_Manager::has_nginx_tier2() ) {
							return array(
								'status'  => 'pending',
								'is_na'   => false,
								'message' => __( 'Your server does not read .htaccess, so this rule has to be added to the server settings by hand.', 'genioussonu-site-checkup' ),
							);
						}
						return array(
							'status'  => 'pending',
							'message' => __( 'Not switched on.', 'genioussonu-site-checkup' ),
						);
					},
					'diff_callback'    => function () {
						return GENISICH_Htaccess_Manager::get_named_rules_diff( array( 'basic_firewall_sqli', 'basic_firewall_xss', 'basic_firewall_traversal', 'basic_firewall_rce' ) );
					},
					'run_callback'     => function () {
						// Each rule group is written and self-tested on its own: report any that failed.
						$failed = array();
						$result = array();
						foreach ( array( 'sqli', 'xss', 'traversal', 'rce' ) as $rule ) {
							$result = GENISICH_Htaccess_Manager::enable_named_rule( 'basic_firewall_' . $rule );
							if ( empty( $result['success'] ) ) {
								$failed[] = $rule . ( ! empty( $result['message'] ) ? ' (' . $result['message'] . ')' : '' );
							}
						}
						if ( $failed ) {
							return array(
								'success' => false,
								/* translators: %s: list of firewall rule groups that could not be applied */
								'message' => sprintf( __( 'Some firewall rules could not be applied: %s', 'genioussonu-site-checkup' ), implode( '; ', $failed ) ),
							);
						}
						return $result;
					},
					'undo_callback'    => function () {
						$result = array();
						foreach ( array( 'sqli', 'xss', 'traversal', 'rce' ) as $rule ) {
							$result = GENISICH_Htaccess_Manager::disable_named_rule( 'basic_firewall_' . $rule );
							if ( empty( $result['success'] ) ) {
								break; // Report the one that failed, not the last one.
							}
						}
						return $result;
					},
				)
			)
		);

		// 6.10 Bad Bots Noise Reduction
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'bad_bots_noise_reduction',
					'section'          => 'advanced_protection',
					'title'            => __( 'Block known scanning tools', 'genioussonu-site-checkup' ),
					'description'      => __( 'Refuses requests from tools that announce themselves, such as sqlmap and nikto. It mainly keeps your logs shorter.', 'genioussonu-site-checkup' ),
					'caution'          => __( 'If a security company scans your site with WPScan, let them know.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'writes_files',
					'requires_backup'  => true,
					'requires_reauth'  => true,
					'has_undo'         => true,
					'has_diff'         => true,
					'nginx_snippet'    => 'if ($http_user_agent ~* "(sqlmap|nikto|wpscan|dirbuster)") { return 403; }',
					'status_callback'  => function () {
						$http = class_exists( 'GENISICH_HTTP_Verifier' ) ? GENISICH_HTTP_Verifier::verify_task( 'bad_bots_noise_reduction' ) : array( 'verified' => false );
						if ( ! empty( $http['verified'] ) ) {
							return array(
								'status'  => 'done',
								'message' => $http['message'],
							);
						}
						$has = GENISICH_Htaccess_Manager::has_named_rule( 'bad_bots' );
						if ( $has ) {
							return array(
								'status'  => 'applied_unverified',
								'message' => __( 'The rule is saved, but a test of your live site could not confirm it yet.', 'genioussonu-site-checkup' ),
							);
						}
						if ( ! GENISICH_Htaccess_Manager::supports_htaccess() && ! GENISICH_Htaccess_Manager::has_nginx_tier2() ) {
							return array(
								'status'  => 'pending',
								'is_na'   => false,
								'message' => __( 'Your server does not read .htaccess, so this rule has to be added to the server settings by hand.', 'genioussonu-site-checkup' ),
							);
						}
						return array(
							'status'  => 'pending',
							'message' => __( 'Not switched on.', 'genioussonu-site-checkup' ),
						);
					},
					'diff_callback'    => function () {
						return GENISICH_Htaccess_Manager::get_named_rule_diff( 'bad_bots' );
					},
					'run_callback'     => function () {
						return GENISICH_Htaccess_Manager::enable_named_rule( 'bad_bots' );
					},
					'undo_callback'    => function () {
						return GENISICH_Htaccess_Manager::disable_named_rule( 'bad_bots' );
					},
				)
			)
		);

		// 6.11 Content-Security-Policy (Report-Only Mode)
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'security_headers_csp',
					'section'          => 'advanced_protection',
					'title'            => __( 'Watch for unexpected scripts', 'genioussonu-site-checkup' ),
					'description'      => __( 'Asks browsers to report scripts and files from unexpected places. It only reports; nothing is blocked.', 'genioussonu-site-checkup' ),
					'caution'          => __( 'Each visitor\'s browser may send small reports to your site, which adds some requests on busy sites.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'has_undo'         => true,
					'status_callback'  => function () {
						$mode = get_option( 'genisich_csp_mode', '' );
						if ( 'report_only' === $mode || 'enforce' === $mode ) {
							$http = class_exists( 'GENISICH_HTTP_Verifier' ) ? GENISICH_HTTP_Verifier::verify_task( 'security_headers_csp' ) : array( 'verified' => false );
							if ( ! empty( $http['verified'] ) ) {
								return array(
									'status'  => 'done',
									'message' => $http['message'],
								);
							}
							return array(
								'status'  => 'applied_unverified',
								'message' => __( 'CSP enabled in settings, but live HTTP header could not be verified on front-end.', 'genioussonu-site-checkup' ),
							);
						}
						return array(
							'status'  => 'pending',
							'message' => __( 'Not switched on.', 'genioussonu-site-checkup' ),
						);
					},
					'run_callback'     => function () {
						update_option( 'genisich_csp_mode', 'report_only' );
						return array(
							'success' => true,
							'message' => __( 'CSP enabled in Report-Only mode.', 'genioussonu-site-checkup' ),
						);
					},
					'undo_callback'    => function () {
						delete_option( 'genisich_csp_mode' );
						return array(
							'success' => true,
							'message' => __( 'Content-Security-Policy disabled.', 'genioussonu-site-checkup' ),
						);
					},
				)
			)
		);

		// 6.12 Admin Notice Focus Mode & Dashboard Declutter
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'admin_notice_focus_mode',
					'section'          => 'advanced_protection',
					'title'            => __( 'Quieter wp-admin', 'genioussonu-site-checkup' ),
					'description'      => __( 'Moves advertising notices from plugins into one place. WordPress updates and security warnings always stay visible.', 'genioussonu-site-checkup' ),
					'automation_level' => 'A',
					'sub_type'         => 'instant',
					'has_undo'         => true,
					'status_callback'  => function () {
						$active = get_option( 'genisich_focus_mode', false );
						return array(
							'status'  => $active ? 'done' : 'pending',
							'message' => $active ? __( 'Notice Focus Mode and dashboard declutter active.', 'genioussonu-site-checkup' ) : __( 'Plugins can show their notices everywhere in wp-admin.', 'genioussonu-site-checkup' ),
						);
					},
					'run_callback'     => function () {
						update_option( 'genisich_focus_mode', true );
						update_option( 'genisich_declutter_dashboard', true );
						return array(
							'success' => true,
							'message' => __( 'Focus Mode enabled.', 'genioussonu-site-checkup' ),
						);
					},
					'undo_callback'    => function () {
						delete_option( 'genisich_focus_mode' );
						delete_option( 'genisich_declutter_dashboard' );
						return array(
							'success' => true,
							'message' => __( 'Standard admin notices restored.', 'genioussonu-site-checkup' ),
						);
					},
				)
			)
		);

		// 6.13 Application Password Audit & Governance
		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'audit_app_passwords',
					'section'          => 'advanced_protection',
					'title'            => __( 'Application passwords', 'genioussonu-site-checkup' ),
					'description'      => __( 'Lists the passwords that let apps sign in to this site, so you can revoke the ones you do not know.', 'genioussonu-site-checkup' ),
					'automation_level' => 'B',
					'sub_type'         => 'guided',
					'guide_data'       => array( 'action' => 'open_app_passwords_modal' ),
					'status_callback'  => function () {
						$passwords = class_exists( 'GENISICH_App_Password_Manager' ) ? GENISICH_App_Password_Manager::get_all_application_passwords() : array();
						$count     = count( $passwords );
						return array(
							'status'  => ( 0 === $count ) ? 'done' : 'informational',
							'message' => 0 === $count
								? __( 'No application passwords exist on this site.', 'genioussonu-site-checkup' )
								/* translators: %d: number of application passwords */
								: sprintf( _n( '%d application password exists. Check that you recognise it.', '%d application passwords exist. Check that you recognise them all.', $count, 'genioussonu-site-checkup' ), $count ),
						);
					},
				)
			)
		);

		// ==========================================
		// SECTION 7: CLIENT REPORT
		// ==========================================

		$this->register(
			new GENISICH_Task(
				array(
					'id'               => 'client_security_report',
					'section'          => 'report',
					'title'            => __( 'Client report', 'genioussonu-site-checkup' ),
					'description'      => __( 'Creates a printable report of the protections in place and what is still open.', 'genioussonu-site-checkup' ),
					'automation_level' => 'D',
					'sub_type'         => 'report',
				)
			)
		);

		/**
		 * Fires after all built-in tasks are registered.
		 * Allows a future Pro add-on plugin (or custom agency integration)
		 * to register additional tasks dynamically via $registry->register().
		 *
		 * @param GENISICH_Task_Registry $this Task registry instance.
		 */
		do_action( 'genisich_register_tasks', $this );
	}

	/**
	 * Whether a robots.txt file tells all search engines to stay away from the whole site. A block aimed at
	 * one named robot ("User-agent: BadBot") is normal and is not a problem.
	 *
	 * @param string $content robots.txt content.
	 * @return bool
	 */
	public static function robots_blocks_everyone( $content ) {
		$applies    = false; // The current group includes "User-agent: *".
		$in_agents  = false; // Consecutive User-agent lines share one group.
		$disallowed = false;
		foreach ( preg_split( '/\R/', $content ) as $line ) {
			$line = trim( preg_replace( '/#.*/', '', $line ) );
			if ( ! preg_match( '/^(user-agent|allow|disallow)\s*:\s*(.*)$/i', $line, $m ) ) {
				continue;
			}
			$field = strtolower( $m[1] );
			if ( 'user-agent' === $field ) {
				$applies   = ( $in_agents && $applies ) || '*' === $m[2];
				$in_agents = true;
				continue;
			}
			$in_agents = false;
			if ( $applies && '/' === $m[2] ) {
				if ( 'allow' === $field ) {
					return false; // Allow wins over an equally long Disallow.
				}
				$disallowed = true;
			}
		}
		return $disallowed;
	}

	/**
	 * Register a single task.
	 *
	 * @param GENISICH_Task $task Task instance.
	 */
	public function register( GENISICH_Task $task ) {
		$this->tasks[ $task->id ] = $task;
	}

	/**
	 * Get all registered tasks.
	 *
	 * @return array<string, GENISICH_Task>
	 */
	public function get_all() {
		return $this->tasks;
	}

	/**
	 * Get task by ID.
	 *
	 * @param string $task_id Task identifier.
	 * @return GENISICH_Task|null
	 */
	public function get( $task_id ) {
		return isset( $this->tasks[ $task_id ] ) ? $this->tasks[ $task_id ] : null;
	}

	/**
	 * Get tasks by SOP section.
	 *
	 * @param string $section Section key.
	 * @return array<string, GENISICH_Task>
	 */
	public function get_by_section( $section ) {
		$filtered = array();
		foreach ( $this->tasks as $id => $task ) {
			if ( $task->section === $section ) {
				$filtered[ $id ] = $task;
			}
		}
		return $filtered;
	}
}
