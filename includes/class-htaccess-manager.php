<?php
/**
* Safe .htaccess Rule Manager with Central Rule Registry, flock() File Locking,
 * Server Detection & Staging-Safe Health Checks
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
 * Class GENISICH_Htaccess_Manager
 */
class GENISICH_Htaccess_Manager {

	/**
	 * Prefix for all marker blocks inserted into .htaccess.
	 */
	const MARKER_PREFIX = 'SiteCheckup-';

	/**
	 * Central registry of all named .htaccess rules.
	 * Guarantees a single source of truth and prevents overlapping/clobbering blocks.
	 *
	 * @return array
	 */
	public static function get_rule_registry() {
		$upload_dir = wp_upload_dir();
		$upload_rel = trim( (string) wp_parse_url( $upload_dir['baseurl'], PHP_URL_PATH ), '/' );
		$upload_rel = ! empty( $upload_rel ) ? $upload_rel : 'wp-content/uploads';
		// .htaccess rewrite patterns are relative to the directory holding .htaccess (the home path).
		$home_rel = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
		if ( '' !== $home_rel && 0 === strpos( $upload_rel . '/', $home_rel . '/' ) ) {
			$upload_rel = ltrim( substr( $upload_rel, strlen( $home_rel ) ), '/' );
		}
		$csp_report_path = function_exists( 'rest_url' ) ? (string) wp_parse_url( rest_url( 'genioussonu-site-checkup/v1/csp-report' ), PHP_URL_PATH ) : '/wp-json/genioussonu-site-checkup/v1/csp-report';
		$csp_report_path = ! empty( $csp_report_path ) ? $csp_report_path : '/wp-json/genioussonu-site-checkup/v1/csp-report';

		return array(
			// 1. Hide PHP Version Header
			'HidePHPVersion'           => array(
				'title'  => __( 'Hide PHP Version (X-Powered-By)', 'genioussonu-site-checkup' ),
				'marker' => 'HidePHPVersion',
				'rules'  => array(
					'<IfModule mod_headers.c>',
					'  Header unset X-Powered-By',
					'  Header always unset X-Powered-By',
					'</IfModule>',
				),
				'nginx'  => "proxy_hide_header X-Powered-By;\nfastcgi_hide_header X-Powered-By;",
				'opt_in' => false,
			),

			// 2. Clickjacking (X-Frame-Options)
			'Clickjacking'             => array(
				'title'  => __( 'Clickjacking Protection (X-Frame-Options: SAMEORIGIN)', 'genioussonu-site-checkup' ),
				'marker' => 'Clickjacking',
				'rules'  => array(
					'<IfModule mod_headers.c>',
					'  Header always set X-Frame-Options "SAMEORIGIN"',
					'</IfModule>',
				),
				'nginx'  => 'add_header X-Frame-Options "SAMEORIGIN" always;',
				'opt_in' => false,
			),

			// 3. MIME Sniffing (X-Content-Type-Options)
			'MimeSniffing'             => array(
				'title'  => __( 'MIME-Type Sniffing Protection (nosniff)', 'genioussonu-site-checkup' ),
				'marker' => 'MimeSniffing',
				'rules'  => array(
					'<IfModule mod_headers.c>',
					'  Header always set X-Content-Type-Options "nosniff"',
					'</IfModule>',
				),
				'nginx'  => 'add_header X-Content-Type-Options "nosniff" always;',
				'opt_in' => false,
			),

			// 4. HSTS (Strict-Transport-Security) — Staged Rollout Pre-Flight (300s)
			'HSTS'                     => array(
				'title'  => __( 'HSTS Header Enforcement (Staged Pre-Flight: 300s)', 'genioussonu-site-checkup' ),
				'marker' => 'HSTS',
				'rules'  => array(
					'<IfModule mod_headers.c>',
					'  Header always set Strict-Transport-Security "max-age=300; includeSubDomains"',
					'</IfModule>',
				),
				'nginx'  => 'add_header Strict-Transport-Security "max-age=300; includeSubDomains" always;',
				'opt_in' => false,
			),
			'HSTS_Production'          => array(
				'title'  => __( 'HSTS Header Enforcement (Production: 1-Year Preload)', 'genioussonu-site-checkup' ),
				'marker' => 'HSTS',
				'rules'  => array(
					'<IfModule mod_headers.c>',
					'  Header always set Strict-Transport-Security "max-age=31536000; includeSubDomains; preload"',
					'</IfModule>',
				),
				'nginx'  => 'add_header Strict-Transport-Security "max-age=31536000; includeSubDomains; preload" always;',
				'opt_in' => false,
			),

			// 5. Disable Directory Browsing
			'DisableIndexes'           => array(
				'title'  => __( 'Disable Directory Browsing (Options -Indexes)', 'genioussonu-site-checkup' ),
				'marker' => 'DisableIndexes',
				'rules'  => array(
					'Options -Indexes',
				),
				'nginx'  => 'autoindex off;',
				'opt_in' => false,
			),

			// 6. Protect System & Sensitive Files (readme, license, sample, htaccess, wp-config)
			'ProtectSensitiveFiles'    => array(
				'title'  => __( 'Protect Sensitive & System Files', 'genioussonu-site-checkup' ),
				'marker' => 'ProtectSensitiveFiles',
				'rules'  => array(
					'<FilesMatch "^(readme\.html|license\.txt|wp-config-sample\.php|wp-config\.php|\.htaccess|\.env)">',
					'  <IfModule mod_authz_core.c>',
					'    Require all denied',
					'  </IfModule>',
					'  <IfModule !mod_authz_core.c>',
					'    Order Allow,Deny',
					'    Deny from all',
					'  </IfModule>',
					'</FilesMatch>',
				),
				'nginx'  => 'location ~* ^/(readme\.html|license\.txt|wp-config-sample\.php|wp-config\.php|\.htaccess|\.env) { deny all; }',
				'opt_in' => false,
			),

			// 7. Block Direct XML-RPC via .htaccess
			'BlockXMLRPC'              => array(
				'title'  => __( 'Block XML-RPC Access via Web Server', 'genioussonu-site-checkup' ),
				'marker' => 'BlockXMLRPC',
				'rules'  => array(
					'<Files xmlrpc.php>',
					'  <IfModule mod_authz_core.c>',
					'    Require all denied',
					'  </IfModule>',
					'  <IfModule !mod_authz_core.c>',
					'    Order Allow,Deny',
					'    Deny from all',
					'  </IfModule>',
					'</Files>',
				),
				'nginx'  => 'location = /xmlrpc.php { deny all; }',
				'opt_in' => false,
			),

			// 8. Block PHP Execution in Uploads Directory
			'deny_uploads_php'         => array(
				'title'              => __( 'Block PHP Execution in Uploads Directory', 'genioussonu-site-checkup' ),
				'marker'             => 'DenyUploadsPHP',
				'rules'              => array(
					'<IfModule mod_rewrite.c>',
					'  RewriteEngine On',
					'  RewriteRule ^' . preg_quote( $upload_rel, '#' ) . '/.*\.php$ - [F,L]',
					'</IfModule>',
				),
				'nginx'              => 'location ~* ^/' . $upload_rel . '/.*\.php$ { deny all; }',
				'opt_in'             => true,
				'requires_preflight' => true,
			),

			// 9. Basic Firewall: SQL Injection Pattern
			'basic_firewall_sqli'      => array(
				'title'  => __( 'Lightweight Firewall: Block SQL Injection Signatures', 'genioussonu-site-checkup' ),
				'marker' => 'FirewallSQLi',
				'rules'  => array(
					'<IfModule mod_rewrite.c>',
					'  RewriteEngine On',
					'  RewriteCond %{REQUEST_URI} !/wp-admin/',
					'  RewriteCond %{QUERY_STRING} (union(\\s|%20|\\+)+(all(\\s|%20|\\+)+)?select|insert(\\s|%20|\\+)+into|drop(\\s|%20|\\+)+table) [NC]',
					'  RewriteRule ^ - [F,L]',
					'</IfModule>',
				),
				'nginx'  => 'if ($query_string ~* "(union.*select|insert.*into|drop.*table)") { return 403; }',
				'opt_in' => true,
			),

			// 10. Basic Firewall: XSS Pattern
			'basic_firewall_xss'       => array(
				'title'  => __( 'Lightweight Firewall: Block Script Injection Signatures', 'genioussonu-site-checkup' ),
				'marker' => 'FirewallXSS',
				'rules'  => array(
					'<IfModule mod_rewrite.c>',
					'  RewriteEngine On',
					'  RewriteCond %{REQUEST_URI} !/wp-admin/',
					'  RewriteCond %{QUERY_STRING} (<script|%3Cscript|javascript:) [NC]',
					'  RewriteRule ^ - [F,L]',
					'</IfModule>',
				),
				'nginx'  => 'if ($query_string ~* "(<script|%3Cscript|javascript:)") { return 403; }',
				'opt_in' => true,
			),

			// 11. Basic Firewall: Path Traversal
			'basic_firewall_traversal' => array(
				'title'  => __( 'Lightweight Firewall: Block Path Traversal (../)', 'genioussonu-site-checkup' ),
				'marker' => 'FirewallTraversal',
				'rules'  => array(
					'<IfModule mod_rewrite.c>',
					'  RewriteEngine On',
					'  RewriteCond %{REQUEST_URI} !/wp-admin/',
					'  RewriteCond %{QUERY_STRING} (\.\./|\.\.\\) [NC]',
					'  RewriteRule ^ - [F,L]',
					'</IfModule>',
				),
				'nginx'  => 'if ($query_string ~* "(\\.\\./|\\.\\.\\\\)") { return 403; }',
				'opt_in' => true,
			),

			// 12. Basic Firewall: Remote Code Execution / Eval Signatures
			'basic_firewall_rce'       => array(
				'title'  => __( 'Lightweight Firewall: Block RCE Signatures', 'genioussonu-site-checkup' ),
				'marker' => 'FirewallRCE',
				'rules'  => array(
					'<IfModule mod_rewrite.c>',
					'  RewriteEngine On',
					'  RewriteCond %{REQUEST_URI} !/wp-admin/',
					'  RewriteCond %{QUERY_STRING} (base64_decode|eval\(|system\() [NC]',
					'  RewriteRule ^ - [F,L]',
					'</IfModule>',
				),
				'nginx'  => 'if ($query_string ~* "(base64_decode|eval\\(|system\\()") { return 403; }',
				'opt_in' => true,
			),

			// 13. Bad Bot Scanners (Explicitly labeled as Noise Reduction)
			'bad_bots'                 => array(
				'title'  => __( 'Noise Reduction: Block Known Automated Scanners User-Agents', 'genioussonu-site-checkup' ),
				'marker' => 'BadBotsNoiseReduction',
				'rules'  => array(
					'<IfModule mod_rewrite.c>',
					'  RewriteEngine On',
					'  RewriteCond %{HTTP_USER_AGENT} (sqlmap|nikto|wpscan|dirbuster|havij|acunetix) [NC]',
					'  RewriteRule ^ - [F,L]',
					'</IfModule>',
				),
				'nginx'  => 'if ($http_user_agent ~* "(sqlmap|nikto|wpscan|dirbuster|havij|acunetix)") { return 403; }',
				'opt_in' => true,
			),

			// 14. Content-Security-Policy (Report-Only Mode First)
			'csp_report_only'          => array(
				'title'  => __( 'Content-Security-Policy (Report-Only Mode)', 'genioussonu-site-checkup' ),
				'marker' => 'CSPReportOnly',
				'rules'  => array(
					'<IfModule mod_headers.c>',
					'  Header always set Content-Security-Policy-Report-Only "default-src \'self\'; script-src \'self\' \'unsafe-inline\' \'unsafe-eval\'; style-src \'self\' \'unsafe-inline\'; img-src \'self\' data: https:; font-src \'self\' data:; connect-src \'self\'; report-uri ' . $csp_report_path . '"',
					'</IfModule>',
				),
				'nginx'  => 'add_header Content-Security-Policy-Report-Only "default-src \'self\'; script-src \'self\' \'unsafe-inline\' \'unsafe-eval\'; style-src \'self\' \'unsafe-inline\'; img-src \'self\' data: https:; font-src \'self\' data:; connect-src \'self\'; report-uri ' . $csp_report_path . '" always;',
				'opt_in' => true,
			),

			// 15. Referrer-Policy
			'referrer_policy'          => array(
				'title'  => __( 'Referrer-Policy: strict-origin-when-cross-origin', 'genioussonu-site-checkup' ),
				'marker' => 'ReferrerPolicy',
				'rules'  => array(
					'<IfModule mod_headers.c>',
					'  Header always set Referrer-Policy "strict-origin-when-cross-origin"',
					'</IfModule>',
				),
				'nginx'  => 'add_header Referrer-Policy "strict-origin-when-cross-origin" always;',
				'opt_in' => false,
			),

			// 16. Permissions-Policy
			'permissions_policy'       => array(
				'title'  => __( 'Permissions-Policy Header', 'genioussonu-site-checkup' ),
				'marker' => 'PermissionsPolicy',
				'rules'  => array(
					'<IfModule mod_headers.c>',
					'  Header always set Permissions-Policy "geolocation=(), camera=(), microphone=()"',
					'</IfModule>',
				),
				'nginx'  => 'add_header Permissions-Policy "geolocation=(), camera=(), microphone=()" always;',
				'opt_in' => false,
			),
		);
	}

	/**
	 * Detect if web server is Apache or LiteSpeed (supports .htaccess).
	 *
	 * @return string 'apache', 'litespeed', 'nginx', 'iis', or 'unknown'.
	 */
	public static function get_server_type() {
		$software = isset( $_SERVER['SERVER_SOFTWARE'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) ) : '';

		if ( '' === $software ) {
			// WP-CLI and server cron have no web server; use the one seen on the last dashboard visit.
			$software = (string) get_option( 'genisich_server_software', '' );
		}

		if ( false !== strpos( $software, 'litespeed' ) ) {
			return 'litespeed';
		}
		if ( false !== strpos( $software, 'apache' ) ) {
			return 'apache';
		}
		if ( false !== strpos( $software, 'nginx' ) ) {
			return 'nginx';
		}
		if ( false !== strpos( $software, 'microsoft-iis' ) ) {
			return 'iis';
		}

		// Fallback: check if .htaccess exists and is writable in the site root.
		$htaccess_file = self::get_htaccess_path();
		if ( file_exists( $htaccess_file ) && wp_is_writable( $htaccess_file ) ) {
			return 'apache';
		}

		return 'unknown';
	}

	/**
	 * Check if the current server supports .htaccess rules.
	 *
	 * @return bool
	 */
	public static function supports_htaccess() {
		$server = self::get_server_type();
		return ( 'apache' === $server || 'litespeed' === $server );
	}

	/**
	 * Check if Tier 2 (Companion include directory) is active.
	 *
	 * Requires that the companion module is present and configured.
	 *
	 * @return bool
	 */
	public static function has_nginx_tier2() {
		if ( class_exists( 'GENISICH_Nginx_Tier2' ) ) {
			return GENISICH_Nginx_Tier2::is_active();
		}
		return false;
	}

	/**
	 * Get absolute path to the Nginx include directory.
	 *
	 * @return string
	 */
	public static function get_nginx_conf_dir() {
		if ( class_exists( 'GENISICH_Nginx_Tier2' ) ) {
			return GENISICH_Nginx_Tier2::get_conf_dir();
		}
		return '';
	}

	/**
	 * Get absolute path to the Nginx staging directory.
	 *
	 * @return string
	 */
	public static function get_nginx_staging_dir() {
		if ( class_exists( 'GENISICH_Nginx_Tier2' ) ) {
			return GENISICH_Nginx_Tier2::get_staging_dir();
		}
		return '';
	}

	/**
	 * Execute a strictly hardcoded system command via Tier 2 companion.
	 *
	 * @param array $cmd Literal command array.
	 * @return array Array with 'success' (bool), 'exit_code' (int), 'output' (string).
	 */
	public static function execute_fixed_system_command( array $cmd ) {
		if ( class_exists( 'GENISICH_Nginx_Tier2' ) ) {
			return GENISICH_Nginx_Tier2::execute_fixed_system_command( $cmd );
		}
		return array(
			'success'   => false,
			'exit_code' => -1,
			'output'    => 'Tier 2 execution unavailable.',
		);
	}

	/**
	 * Apply an Nginx directive using the hardcoded registry with atomic staging and test-before-live.
	 *
	 * Selects strictly by rule key from get_rule_registry(). Never accepts freeform directive strings.
	 *
	 * @param string $rule_key Key from get_rule_registry().
	 * @return array Array with 'success' (bool), 'message' (string).
	 */
	public static function apply_nginx_named_rule( $rule_key ) {
		$registry = self::get_rule_registry();
		if ( ! isset( $registry[ $rule_key ] ) || empty( $registry[ $rule_key ]['nginx'] ) ) {
			return array(
				'success' => false,
				/* translators: %s: rule key */
				'message' => sprintf( __( 'Unknown or unsupported Nginx rule: %s', 'genioussonu-site-checkup' ), esc_html( $rule_key ) ),
			);
		}

		$directive = $registry[ $rule_key ]['nginx'];

		// Tier 2: Companion Directory with atomic staging + test-before-live
		if ( self::has_nginx_tier2() && class_exists( 'GENISICH_Nginx_Tier2' ) ) {
			return GENISICH_Nginx_Tier2::apply_rule( $rule_key, $directive );
		}

		return array(
			'success' => false,
			'message' => __( 'This server does not support .htaccess. Manual configuration required.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * Remove an Nginx named rule with atomic rollback on test failure.
	 *
	 * @param string $rule_key Rule key.
	 * @return array
	 */
	public static function remove_nginx_named_rule( $rule_key ) {
		if ( self::has_nginx_tier2() && class_exists( 'GENISICH_Nginx_Tier2' ) ) {
			return GENISICH_Nginx_Tier2::remove_rule( $rule_key );
		}

		return array(
			'success' => true,
			'message' => __( 'Manual removal required on this hosting setup.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * Check if an Nginx named rule is active.
	 *
	 * @param string $rule_key Rule key.
	 * @return bool
	 */
	public static function has_nginx_named_rule( $rule_key ) {
		if ( self::has_nginx_tier2() && class_exists( 'GENISICH_Nginx_Tier2' ) ) {
			return GENISICH_Nginx_Tier2::has_rule( $rule_key );
		}
		return false;
	}


	/**
	 * Get absolute path to the webroot .htaccess file.
	 *
	 * @return string
	 */
	public static function get_htaccess_path() {
		if ( ! function_exists( 'get_home_path' ) ) {
			if ( file_exists( ABSPATH . 'wp-admin/includes/file.php' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php'; // get_home_path() is defined here.
			}
		}
		$home = function_exists( 'get_home_path' ) ? get_home_path() : ABSPATH;
		return $home . '.htaccess';
	}

	/**
	 * Get the backup storage directory for .htaccess copies.
	 *
	 * @return string
	 */
	public static function get_backup_dir() {
		$upload_dir = wp_upload_dir();
		$base       = trailingslashit( $upload_dir['basedir'] ) . 'genioussonu-site-checkup/';
		$dir        = $base . 'backups/';

		if ( ! file_exists( $dir ) ) {
			wp_mkdir_p( $dir );
		}

		if ( ! file_exists( $base . 'index.php' ) ) {
			file_put_contents( $base . 'index.php', "<?php\nhttp_response_code( 403 );\nexit;\n" );
		}

		$htaccess_content = "<IfModule !mod_authz_core.c>\nOrder deny,allow\nDeny from all\n</IfModule>\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n";
		if ( ! file_exists( $dir . '.htaccess' ) ) {
			file_put_contents( $dir . '.htaccess', $htaccess_content );
		}

		if ( ! file_exists( $dir . 'index.php' ) ) {
			file_put_contents( $dir . 'index.php', "<?php\nhttp_response_code( 403 );\nexit;\n" );
		}

		if ( ! file_exists( $dir . 'web.config' ) ) {
			file_put_contents( $dir . 'web.config', '<configuration><system.webServer><authorization><clear /><deny users="*" /></authorization></system.webServer></configuration>' );
		}

		return $dir;
	}

	/**
	 * Create a timestamped backup of the current .htaccess file with an unguessable token.
	 *
	 * @return string|false Path to backup file or false on failure.
	 */
	public static function backup_htaccess() {
		$htaccess = self::get_htaccess_path();
		if ( ! file_exists( $htaccess ) ) {
			return false;
		}

		$backup_dir  = self::get_backup_dir();
		$token       = wp_generate_password( 32, false, false );
		$backup_file = $backup_dir . 'htaccess-' . gmdate( 'Ymd-His' ) . '-' . $token . '.bak';

		if ( copy( $htaccess, $backup_file ) ) {
			// Every rule change makes a backup; keep the newest 20 (names sort by time).
			$backups = glob( $backup_dir . 'htaccess-*.bak' );
			if ( is_array( $backups ) && count( $backups ) > 20 ) {
				sort( $backups );
				foreach ( array_slice( $backups, 0, -20 ) as $old ) {
					wp_delete_file( $old );
				}
			}
			return $backup_file;
		}

		return false;
	}

	/**
	 * Enable a named rule from the centralized registry.
	 *
	 * @param string $rule_key Key from get_rule_registry().
	 * @return array Array with 'success' (bool), 'message' (string).
	 */
	public static function enable_named_rule( $rule_key ) {
		$registry = self::get_rule_registry();
		if ( ! isset( $registry[ $rule_key ] ) ) {
			return array(
				'success' => false,
				/* translators: %s: rule key */
				'message' => sprintf( __( 'Unknown named rule: %s', 'genioussonu-site-checkup' ), esc_html( $rule_key ) ),
			);
		}

		$rule = $registry[ $rule_key ];

		// Pre-flight check for upload PHP execution block
		if ( ! empty( $rule['requires_preflight'] ) && 'deny_uploads_php' === $rule_key ) {
			$preflight = self::check_uploads_php_preflight();
			if ( ! $preflight['safe'] ) {
				return array(
					'success'          => false,
					'requires_warning' => true,
					'warning_message'  => $preflight['message'],
					'message'          => $preflight['message'],
				);
			}
		}

		if ( ! self::supports_htaccess() ) {
			if ( self::has_nginx_tier2() ) {
				return self::apply_nginx_named_rule( $rule_key );
			}
			return array(
				'success' => false,
				'is_na'   => true,
				'message' => __( 'This server does not support .htaccess. Manual configuration required.', 'genioussonu-site-checkup' ),
			);
		}

		return self::insert_rule( $rule['marker'], $rule['rules'] );
	}

	/**
	 * Disable a named rule from the centralized registry.
	 *
	 * @param string $rule_key Key from get_rule_registry().
	 * @return array Array with 'success' (bool), 'message' (string).
	 */
	public static function disable_named_rule( $rule_key ) {
		$registry = self::get_rule_registry();
		if ( ! isset( $registry[ $rule_key ] ) ) {
			return array(
				'success' => false,
				/* translators: %s: rule key */
				'message' => sprintf( __( 'Unknown named rule: %s', 'genioussonu-site-checkup' ), esc_html( $rule_key ) ),
			);
		}

		if ( ! self::supports_htaccess() ) {
			if ( self::has_nginx_tier2() ) {
				return self::remove_nginx_named_rule( $rule_key );
			}
			return array(
				'success' => true,
				'message' => __( 'Manual removal required on this hosting setup.', 'genioussonu-site-checkup' ),
			);
		}

		return self::remove_rule( $registry[ $rule_key ]['marker'] );
	}

	/**
	 * Check if a named rule is currently active.
	 *
	 * @param string $rule_key Key from get_rule_registry().
	 * @return bool
	 */
	public static function has_named_rule( $rule_key ) {
		$registry = self::get_rule_registry();
		if ( ! isset( $registry[ $rule_key ] ) ) {
			return false;
		}

		if ( ! self::supports_htaccess() ) {
			return self::has_nginx_named_rule( $rule_key );
		}

		return self::has_rule( $registry[ $rule_key ]['marker'] );
	}

	/**
	 * Get diff preview for a named rule.
	 *
	 * @param string $rule_key Key from get_rule_registry().
	 * @return array
	 */
	public static function get_named_rule_diff( $rule_key ) {
		$registry = self::get_rule_registry();
		if ( ! isset( $registry[ $rule_key ] ) ) {
			return array(
				'file'         => '.htaccess',
				'current'      => '',
				'insert_block' => '',
			);
		}

		return self::get_diff( $registry[ $rule_key ]['marker'], $registry[ $rule_key ]['rules'] );
	}

	/**
	 * One preview for a fix that writes several rules, so everything it writes is shown.
	 *
	 * @param string[] $rule_keys Keys from get_rule_registry().
	 * @return array
	 */
	public static function get_named_rules_diff( array $rule_keys ) {
		$diff   = array();
		$blocks = array();
		foreach ( $rule_keys as $rule_key ) {
			$diff     = self::get_named_rule_diff( $rule_key );
			$blocks[] = $diff['insert_block'];
		}
		$diff['insert_block'] = implode( "\n", $blocks );
		return $diff;
	}

	/**
	 * Pre-flight compatibility check for blocking PHP execution in uploads.
	 *
	 * @return array
	 */
	public static function check_uploads_php_preflight() {
		$uploads     = wp_upload_dir();
		$uploads_dir = $uploads['basedir'];
		if ( ! is_dir( $uploads_dir ) ) {
			return array(
				'safe'    => true,
				'found'   => array(),
				'message' => '',
			);
		}

		$found = array();
		try {
			$iterator = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator( $uploads_dir, RecursiveDirectoryIterator::SKIP_DOTS ),
				RecursiveIteratorIterator::LEAVES_ONLY
			);

			$count = 0;
			foreach ( $iterator as $file ) {
				if ( ++$count > 500 ) {
					break; // Bounded inspection.
				}
				if ( ! $file->isDir() ) {
					$ext = strtolower( pathinfo( $file->getFilename(), PATHINFO_EXTENSION ) );
					if ( in_array( $ext, array( 'php', 'phtml', 'php5', 'phar' ), true ) ) {
						$rel = substr( $file->getPathname(), strlen( $uploads_dir ) + 1 );
						// Our own folder, and empty "Silence is golden" guards, do not rely on PHP running here.
						if ( 0 === strpos( $rel, 'genioussonu-site-checkup' . DIRECTORY_SEPARATOR ) || ( 'index.php' === $file->getFilename() && GENISICH_Integrity_Monitor::is_inert_index( $file->getPathname() ) ) ) {
							continue;
						}
						$found[] = $rel;
					}
				}
			}
		} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- An unreadable folder only shortens the preflight; it never blocks writes.
			// Ignore directory read errors gracefully.
		}

		return array(
			'safe'    => empty( $found ),
			'found'   => $found,
			'message' => ! empty( $found )
				? sprintf(
					/* translators: 1: count, 2: sample files */
					__( 'Compatibility Warning: %1$d existing PHP file(s) found in /uploads/ (%2$s). Blocking execution may break plugins relying on these scripts.', 'genioussonu-site-checkup' ),
					count( $found ),
					implode( ', ', array_slice( $found, 0, 3 ) )
				)
				: __( 'No PHP files detected in /wp-content/uploads/. Safe to apply rule.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * Insert or update a marker block in .htaccess with automatic backup, flock() file lock, and health check.
	 *
	 * @param string       $marker Rule name without prefix.
	 * @param string|array $rules  Lines to insert.
	 * @return array Array with 'success' (bool), 'message' (string).
	 */
	public static function insert_rule( $marker, $rules ) {
		// 1. Server software compatibility check.
		if ( ! self::supports_htaccess() ) {
			return array(
				'success' => false,
				'is_na'   => true,
				'message' => sprintf(
					/* translators: %s: server software name */
					__( 'Not applicable on this server (%s). Your web server does not process .htaccess rules.', 'genioussonu-site-checkup' ),
					strtoupper( self::get_server_type() )
				),
			);
		}

		$htaccess_file = self::get_htaccess_path();

		// 2. Backup existing .htaccess.
		$backup_path = self::backup_htaccess();
		if ( ! $backup_path && file_exists( $htaccess_file ) ) {
			return array(
				'success' => false,
				'message' => __( 'Could not create safety backup of .htaccess before writing.', 'genioussonu-site-checkup' ),
			);
		}

		if ( is_string( $rules ) ) {
			$rules = explode( "\n", trim( $rules ) );
		}

		$full_marker = self::MARKER_PREFIX . $marker;
		$before      = self::run_health_check();

		// 3. Write under a flock() file lock.
		$lock_file = $htaccess_file . '.lock';
		$lock_fp   = @fopen( $lock_file, 'w+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- File locking via flock requires direct stream resource.
		if ( $lock_fp ) {
			flock( $lock_fp, LOCK_EX );
		}

		$existed_before = file_exists( $htaccess_file );
		try {
			$written = self::strip_blocks( $htaccess_file, $marker ) && self::add_block( $htaccess_file, $full_marker, $rules );
		} finally {
			if ( $lock_fp ) {
				flock( $lock_fp, LOCK_UN );
				fclose( $lock_fp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
				wp_delete_file( $lock_file );
			}
		}

		if ( ! $written ) {
			return array(
				'success' => false,
				'message' => __( 'Failed to write to .htaccess. Please verify file permissions.', 'genioussonu-site-checkup' ),
			);
		}

		// 4. Perform loopback health check.
		$health = self::compare_health( $before, self::run_health_check() );
		if ( ! $health['healthy'] ) {
			// Rollback immediately!
			$restored = true;
			if ( $backup_path && file_exists( $backup_path ) ) {
				$restored = self::restore_htaccess( $backup_path, $htaccess_file );
			} elseif ( ! $existed_before ) {
				wp_delete_file( $htaccess_file );
			}
			if ( ! $restored ) {
				return self::rollback_failed( $backup_path );
			}
			if ( ! $before['healthy'] ) {
				// Without a working test a bad rule could take the site down unnoticed, so nothing is applied.
				return array(
					'success' => false,
					/* translators: %s: error message */
					'message' => sprintf( __( 'Not applied: the site could not be verified before the change (%s). Verify that the server allows loopback requests.', 'genioussonu-site-checkup' ), $before['message'] ),
				);
			}
			return array(
				'success' => false,
				'message' => sprintf(
					/* translators: %s: health check error message */
					__( 'Verification failed: %s. The change was rolled back.', 'genioussonu-site-checkup' ),
					$health['message']
				),
			);
		}

		return array(
			'success' => true,
			'message' => __( 'Rule applied and verified.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * Judge a health check against the one made before the change: a homepage that answered normally and
	 * now answers 403 or 404 was broken by the change, while a staging site that always answers 401 was not.
	 *
	 * @param array $before Health check before the change.
	 * @param array $after  Health check after the change.
	 * @return array The result after the change, marked unhealthy when it got worse.
	 */
	public static function compare_health( array $before, array $after ) {
		if ( $after['healthy'] && $before['healthy'] && $before['status_code'] < 400 && $after['status_code'] >= 400 ) {
			$after['healthy'] = false;
			/* translators: 1: HTTP status after the change, 2: HTTP status before the change */
			$after['message'] = sprintf( __( 'homepage returned HTTP %1$d (previously HTTP %2$d)', 'genioussonu-site-checkup' ), $after['status_code'], $before['status_code'] );
		}
		return $after;
	}

	/**
	 * Put a backup back in place and make sure it really is there.
	 *
	 * @param string $backup_path   Backup file.
	 * @param string $htaccess_file Path to .htaccess.
	 * @return bool
	 */
	private static function restore_htaccess( $backup_path, $htaccess_file ) {
		$content = file_get_contents( $backup_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( false === $content ) {
			return false;
		}
		return strlen( $content ) === file_put_contents( $htaccess_file, $content ) || copy( $backup_path, $htaccess_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}

	/**
	 * The one result that must never be worded as a success.
	 *
	 * @param string $backup_path Backup file.
	 * @return array
	 */
	private static function rollback_failed( $backup_path ) {
		return array(
			'success' => false,
			'status'  => 'failed',
			/* translators: %s: backup file name */
			'message' => sprintf( __( 'Verification failed and the automatic rollback of .htaccess was unsuccessful. Restore the file manually from the backup %s in wp-content/uploads/genioussonu-site-checkup/backups/.', 'genioussonu-site-checkup' ), basename( (string) $backup_path ) ),
		);
	}

	/**
	 * Add a marker block above "# BEGIN WordPress", or at the top when there is no such block.
	 *
	 * insert_with_markers() is not used: it appends after WordPress' catch-all rewrite to index.php, where
	 * rewrite-based rules never run, and adds blank lines that an undo cannot tell from the site's own.
	 *
	 * @param string $htaccess_file Path to .htaccess.
	 * @param string $full_marker   Marker name including prefix.
	 * @param array  $rules         Lines to insert.
	 * @return bool
	 */
	private static function add_block( $htaccess_file, $full_marker, array $rules ) {
		$content = file_exists( $htaccess_file ) ? file_get_contents( $htaccess_file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( false === $content ) {
			return false;
		}
		$block   = "# BEGIN {$full_marker}\n" . implode( "\n", $rules ) . "\n# END {$full_marker}\n";
		$at      = preg_match( '/^[ \t]*# BEGIN WordPress\b/m', $content, $m, PREG_OFFSET_CAPTURE ) ? $m[0][1] : 0;
		$updated = substr_replace( $content, $block, $at, 0 );
		return strlen( $updated ) === file_put_contents( $htaccess_file, $updated ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}

	/**
	 * Regex for a rule's marker name. Earlier releases wrote other prefixes ending in "SiteCheckup" or
	 * "SiteCheckupPro"; those blocks must stay recognisable, or they could not be undone.
	 *
	 * @param string $marker Rule name without prefix.
	 * @return string
	 */
	private static function marker_pattern( $marker ) {
		return '[A-Za-z]*SiteCheckup(?:Pro)?-' . preg_quote( $marker, '/' );
	}

	/**
	 * Delete this rule's blocks and nothing else: the rest of the file stays byte for byte as it was.
	 *
	 * @param string $htaccess_file Path to .htaccess.
	 * @param string $marker        Rule name without prefix.
	 * @return bool False when the file could not be read or written.
	 */
	private static function strip_blocks( $htaccess_file, $marker ) {
		if ( ! file_exists( $htaccess_file ) ) {
			return true;
		}
		$content = file_get_contents( $htaccess_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		if ( false === $content ) {
			return false;
		}
		$cleaned = preg_replace( '/^[ \t]*#[ \t]*BEGIN[ \t]+(' . self::marker_pattern( $marker ) . ')[ \t]*\R.*?^[ \t]*#[ \t]*END[ \t]+\1[ \t]*(?:\R|\z)/ms', '', $content );
		if ( null === $cleaned ) {
			return false;
		}
		return $cleaned === $content || false !== file_put_contents( $htaccess_file, $cleaned ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
	}

	/**
	 * Remove a marker block from .htaccess with flock() file lock.
	 *
	 * @param string $marker Rule name without prefix.
	 * @return array
	 */
	public static function remove_rule( $marker ) {
		if ( ! self::supports_htaccess() ) {
			return array(
				'success' => true,
				'message' => __( 'Not applicable on this server.', 'genioussonu-site-checkup' ),
			);
		}

		$htaccess_file = self::get_htaccess_path();
		if ( ! file_exists( $htaccess_file ) ) {
			return array(
				'success' => true,
				'message' => __( 'Rule removed successfully.', 'genioussonu-site-checkup' ),
			);
		}

		$backup_path = self::backup_htaccess();
		$before      = self::run_health_check();

		// Remove the block under a flock() file lock.
		$lock_file = $htaccess_file . '.lock';
		$lock_fp   = @fopen( $lock_file, 'w+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- File locking via flock requires direct stream resource.
		if ( $lock_fp ) {
			flock( $lock_fp, LOCK_EX );
		}

		try {
			$removed = self::strip_blocks( $htaccess_file, $marker );
		} finally {
			if ( $lock_fp ) {
				flock( $lock_fp, LOCK_UN );
				fclose( $lock_fp ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
				wp_delete_file( $lock_file );
			}
		}

		if ( ! $removed ) {
			return array(
				'success' => false,
				'message' => __( 'Failed to remove rule from .htaccess.', 'genioussonu-site-checkup' ),
			);
		}

		// Run health check after removal.
		$health = self::compare_health( $before, self::run_health_check() );
		// If the site could not be reached before the change either, the removal is not what broke it.
		if ( ! $health['healthy'] && $before['healthy'] && $backup_path && file_exists( $backup_path ) ) {
			if ( ! self::restore_htaccess( $backup_path, $htaccess_file ) ) {
				return self::rollback_failed( $backup_path );
			}
			return array(
				'success' => false,
				'message' => __( 'Self-test failed after rule removal. Rolled back.', 'genioussonu-site-checkup' ),
			);
		}

		return array(
			'success' => true,
			'message' => __( 'Rule removed successfully.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * Check if a marker block is currently present and contains active directives in .htaccess.
	 *
	 * @param string $marker Rule name without prefix.
	 * @return bool
	 */
	public static function has_rule( $marker ) {
		$htaccess_file = self::get_htaccess_path();
		if ( ! file_exists( $htaccess_file ) ) {
			return false;
		}

		$content = file_get_contents( $htaccess_file );
		$pattern = '/#\s*BEGIN\s+(' . self::marker_pattern( $marker ) . ')\s(.*?)#\s*END\s+\1\s/s';
		if ( ! preg_match( $pattern, $content . "\n", $matches ) ) {
			return false;
		}

		// Check if there is actual directive content between markers (ignoring WP auto-comments & whitespace)
		$lines = explode( "\n", $matches[2] );
		foreach ( $lines as $line ) {
			$trimmed = trim( $line );
			if ( '' !== $trimmed && '#' !== $trimmed[0] ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Generate a diff preview showing what will change in .htaccess.
	 *
	 * @param string       $marker Rule name without prefix.
	 * @param string|array $rules  Lines to insert.
	 * @return array
	 */
	public static function get_diff( $marker, $rules ) {
		$htaccess_file = self::get_htaccess_path();
		$current       = file_exists( $htaccess_file ) ? file_get_contents( $htaccess_file ) : '';

		if ( is_array( $rules ) ) {
			$rules = implode( "\n", $rules );
		}

		$full_marker = self::MARKER_PREFIX . $marker;
		$block       = "# BEGIN {$full_marker}\n{$rules}\n# END {$full_marker}";

		return array(
			'file'         => '.htaccess',
			'current'      => $current,
			'insert_block' => $block,
		);
	}

	/**
	 * Perform a staging-safe loopback health check.
	 *
	 * Targets only the site's configured home_url( '/' ) and verifies against 5xx errors.
	 *
	 * @return array Array with 'healthy' (bool), 'status_code' (int), 'message' (string).
	 */
	public static function run_health_check() {
		$home_url = home_url( '/' );

		$args = array(
			'timeout'     => 10,
			'redirection' => 0,
			'sslverify'   => false,
			'user-agent'  => 'SiteCheckup-SelfTest/1.0',
		);

		if ( isset( $_SERVER['PHP_AUTH_USER'] ) && isset( $_SERVER['PHP_AUTH_PW'] ) ) {
			$args['headers'] = array(
				'Authorization' => 'Basic ' . base64_encode( sanitize_text_field( wp_unslash( $_SERVER['PHP_AUTH_USER'] ) ) . ':' . sanitize_text_field( wp_unslash( $_SERVER['PHP_AUTH_PW'] ) ) ),
			);
		}

		$response = wp_remote_head( $home_url, $args );

		if ( is_wp_error( $response ) ) {
			$response = wp_remote_get( $home_url, $args );
		}

		if ( is_wp_error( $response ) ) {
			return array(
				'healthy'     => false,
				'status_code' => 0,
				'message'     => $response->get_error_message(),
			);
		}

		$status_code = (int) wp_remote_retrieve_response_code( $response );

		if ( $status_code >= 500 ) {
			return array(
				'healthy'     => false,
				'status_code' => $status_code,
				'message'     => sprintf( 'HTTP %d Server Error returned by website.', $status_code ),
			);
		}

		return array(
			'healthy'     => true,
			'status_code' => $status_code,
			'message'     => 'Website responded successfully.',
		);
	}
}
