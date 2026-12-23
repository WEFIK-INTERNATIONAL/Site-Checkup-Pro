<?php
/**
 * Real HTTP-Level Loopback Verification Engine
 *
 * Provides independent, runtime verification of server-configuration directives
 * and hardening rules through SSRF-guarded loopback requests to home_url().
 * Features URL+method response caching, internal self-verification tagging,
 * synthetic non-executable probes, and dedicated probe directories.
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
 * Class GENISICH_HTTP_Verifier
 */
class GENISICH_HTTP_Verifier {

	/**
	 * In-memory response cache for the current request.
	 *
	 * @var array<string, array>
	 */
	private static $memory_cache = array();

	/**
	 * Error message once a loopback request failed at the network level (timeout, refused) in this request.
	 *
	 * @var string
	 */
	private static $loopback_down = '';

	/**
	 * Reset in-memory cache.
	 */
	public static function clear_memory_cache() {
		self::$memory_cache = array();
		// Loopback answers are also kept for 30 seconds in transients. Starting a new cache generation makes those
		// unreachable, so a check right after a fix or an undo sees the site as it is now.
		set_transient( 'genisich_verify_gen', wp_generate_password( 8, false, false ), 3600 );
	}

	/**
	 * Header name used to tag internal self-verification probes.
	 */
	const VERIFY_HEADER = 'X-GENISICH-Self-Verification';

	/**
	 * Generate an authenticated self-verification token.
	 *
	 * @return string Format "{timestamp}:{hmac}".
	 */
	public static function generate_verify_token() {
		$time  = time();
		$nonce = wp_generate_password( 20, false, false );
		$salt  = function_exists( 'wp_salt' ) ? wp_salt( 'nonce' ) : 'genisich_salt';
		$hmac  = hash_hmac( 'sha256', "genisich_self_verify:{$time}:{$nonce}", $salt );

		return "{$time}:{$nonce}:{$hmac}";
	}

	/**
	 * Check if the current incoming request is an internal self-verification probe.
	 *
	 * @return bool True if valid internal probe.
	 */
	public static function is_self_verification_request() {
		$header = '';
		if ( ! empty( $_SERVER['HTTP_X_GENISICH_SELF_VERIFICATION'] ) ) {
			$header = sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_GENISICH_SELF_VERIFICATION'] ) );
		} elseif ( function_exists( 'getallheaders' ) ) {
			$headers   = array_change_key_case( (array) getallheaders(), CASE_LOWER );
			$lower_key = strtolower( self::VERIFY_HEADER );
			if ( ! empty( $headers[ $lower_key ] ) ) {
				$header = sanitize_text_field( $headers[ $lower_key ] );
			}
		}

		if ( empty( $header ) ) {
			return false;
		}

		// Several checks in the same request ask this question; answer once per request.
		static $verdicts = array();
		if ( isset( $verdicts[ $header ] ) ) {
			return $verdicts[ $header ];
		}
		$verdicts[ $header ] = false;

		$parts = explode( ':', $header, 3 );
		if ( 3 !== count( $parts ) || ! preg_match( '/^[A-Za-z0-9]{20}$/', $parts[1] ) ) {
			return false;
		}

		list( $time, $nonce, $hmac ) = $parts;
		$time = (int) $time;

		// Probe must have been generated within the last 120 seconds.
		if ( abs( time() - $time ) > 120 ) {
			return false;
		}

		$salt          = function_exists( 'wp_salt' ) ? wp_salt( 'nonce' ) : 'genisich_salt';
		$expected_hmac = hash_hmac( 'sha256', "genisich_self_verify:{$time}:{$nonce}", $salt );
		if ( ! hash_equals( $expected_hmac, $hmac ) ) {
			return false;
		}

		// Single use: a captured token cannot be replayed (for example to skip login lockouts).
		$used_key = 'genisich_sv_' . $nonce;
		if ( get_transient( $used_key ) ) {
			return false;
		}
		set_transient( $used_key, 1, 300 ); // Outlives the 120-second validity window.

		$verdicts[ $header ] = true;
		return true;
	}

	/**
	 * Hardened loopback request fetcher with 30s URL+method caching.
	 *
	 * Batches multiple header-checking tasks (clickjacking, nosniff, hsts, csp, fingerprint)
	 * into a single HTTP roundtrip to home_url('/').
	 *
	 * @param string $url         Target URL (must belong to home_url()).
	 * @param string $method      'GET' or 'POST'.
	 * @param array  $custom_args Optional wp_remote_get/post arguments.
	 * @param bool   $force_fresh Bypass cache if true.
	 * @return array|WP_Error Response array or WP_Error.
	 */
	public static function fetch_loopback( $url, $method = 'GET', array $custom_args = array(), $force_fresh = false ) {
		// Strict SSRF guard: target URL must match the configured home_url() host and scheme
		$home     = home_url();
		$home_p   = wp_parse_url( $home );
		$target_p = wp_parse_url( $url );

		if ( ! $home_p || ! $target_p || empty( $target_p['host'] ) ) {
			return new WP_Error( 'invalid_loopback_url', __( 'Invalid loopback URL specified.', 'genioussonu-site-checkup' ) );
		}

		if ( strtolower( $home_p['host'] ) !== strtolower( $target_p['host'] ) ) {
			return new WP_Error( 'forbidden_loopback_host', __( 'Loopback verification is strictly confined to home_url() host.', 'genioussonu-site-checkup' ) );
		}

		// Cache key by method, URL, and user-agent / query customizer
		$ua_key    = ! empty( $custom_args['user-agent'] ) ? $custom_args['user-agent'] : 'default';
		$cache_key = 'genisich_v_' . hash( 'sha256', "{$method}:{$url}:{$ua_key}:" . get_transient( 'genisich_verify_gen' ) );

		// A host that drops requests to itself would make every live check wait for the full timeout, enough
		// to stall the dashboard. After one network failure, skip loopbacks for this request and for two minutes
		// (an explicit Run, which asks for fresh results, still tries once).
		$down = '' !== self::$loopback_down ? self::$loopback_down : ( $force_fresh ? '' : (string) get_transient( 'genisich_loopback_down' ) );
		if ( '' !== $down ) {
			return new WP_Error( 'loopback_unavailable', $down );
		}

		if ( ! $force_fresh ) {
			if ( isset( self::$memory_cache[ $cache_key ] ) ) {
				return self::$memory_cache[ $cache_key ];
			}
			$transient_val = get_transient( $cache_key );
			if ( false !== $transient_val && is_array( $transient_val ) ) {
				self::$memory_cache[ $cache_key ] = $transient_val;
				return $transient_val;
			}
		}

		$headers = array(
			self::VERIFY_HEADER => self::generate_verify_token(),
			'User-Agent'        => ! empty( $custom_args['user-agent'] ) ? $custom_args['user-agent'] : 'SiteCheckup-SelfVerifier/1.0',
		);

		if ( ! empty( $custom_args['headers'] ) && is_array( $custom_args['headers'] ) ) {
			$headers = array_merge( $headers, $custom_args['headers'] );
		}

		$args = array(
			'method'      => $method,
			'timeout'     => 10,
			'redirection' => 0, // Never follow redirects
			'sslverify'   => false, // Loopbacks on staging/local may use self-signed certs
			'headers'     => $headers,
		);

		if ( isset( $custom_args['body'] ) ) {
			$args['body'] = $custom_args['body'];
		}

		// Support staging basic auth
		if ( isset( $_SERVER['PHP_AUTH_USER'] ) && isset( $_SERVER['PHP_AUTH_PW'] ) && empty( $args['headers']['Authorization'] ) ) {
			$args['headers']['Authorization'] = 'Basic ' . base64_encode( sanitize_text_field( wp_unslash( $_SERVER['PHP_AUTH_USER'] ) ) . ':' . sanitize_text_field( wp_unslash( $_SERVER['PHP_AUTH_PW'] ) ) );
		}

		$response = wp_remote_request( $url, $args );

		if ( is_wp_error( $response ) ) {
			self::$loopback_down = $response->get_error_message();
			set_transient( 'genisich_loopback_down', self::$loopback_down, 2 * MINUTE_IN_SECONDS );
			return $response;
		}
		if ( $force_fresh ) {
			delete_transient( 'genisich_loopback_down' );
		}

		$code             = (int) wp_remote_retrieve_response_code( $response );
		$response_headers = wp_remote_retrieve_headers( $response );
		$body             = wp_remote_retrieve_body( $response );

		$normalized_headers = array();
		if ( is_array( $response_headers ) || is_object( $response_headers ) ) {
			foreach ( $response_headers as $k => $v ) {
				$normalized_headers[ strtolower( $k ) ] = $v;
			}
		}

		$result = array(
			'code'    => $code,
			'headers' => $normalized_headers,
			'body'    => $body,
		);

		self::$memory_cache[ $cache_key ] = $result;
		set_transient( $cache_key, $result, 30 ); // 30-second TTL

		return $result;
	}

	/**
	 * Verify an individual task via independent HTTP loopback check.
	 *
	 * @param string $task_id     Task identifier.
	 * @param bool   $force_fresh Force fresh network request.
	 * @return array Array with 'verified' (bool), 'status' ('done'|'applied_unverified'|'pending'), 'message' (string).
	 */
	public static function verify_task( $task_id, $force_fresh = false ) {
		switch ( $task_id ) {
			case 'clickjacking_protection':
				return self::verify_clickjacking( $force_fresh );

			case 'nosniff_header':
				return self::verify_nosniff( $force_fresh );

			case 'referrer_policy':
				return self::verify_referrer_policy( $force_fresh );

			case 'hsts_header':
				return self::verify_hsts( $force_fresh );

			case 'hide_php_version':
				return self::verify_hide_php_version( $force_fresh );

			case 'disable_directory_listing':
				return self::verify_directory_listing( $force_fresh );

			case 'protect_sensitive_files':
				return self::verify_sensitive_files( $force_fresh );

			case 'block_xmlrpc_htaccess':
				return self::verify_xmlrpc_blocked( $force_fresh );

			case 'deny_uploads_php':
				return self::verify_uploads_php_denied( $force_fresh );

			case 'basic_firewall_rules':
				return self::verify_basic_firewall( $force_fresh );

			case 'bad_bots_noise_reduction':
				return self::verify_bad_bots( $force_fresh );

			case 'hide_wordpress_fingerprint':
				return self::verify_fingerprint_hidden( $force_fresh );

			case 'security_headers_csp':
				return self::verify_csp( $force_fresh );

			case 'security_txt_check':
				return self::verify_security_txt( $force_fresh );

			case 'login_url_rename':
				return self::verify_login_url_rename( $force_fresh );

			case 'disable_file_edit':
				return self::verify_diagnostic_constant( 'DISALLOW_FILE_EDIT', $force_fresh );

			case 'wp_debug_display_check':
				return self::verify_diagnostic_constant( 'WP_DEBUG_DISPLAY', $force_fresh, false );

			case 'block_user_enumeration':
				return self::verify_user_enumeration( $force_fresh );

			default:
				return array(
					'verified' => false,
					'status'   => 'pending',
					'message'  => __( 'No HTTP verification procedure defined for this task.', 'genioussonu-site-checkup' ),
				);
		}
	}

	/**
	 * 1. Verify Clickjacking (X-Frame-Options or CSP frame-ancestors).
	 */
	private static function verify_clickjacking( $force_fresh ) {
		$res = self::fetch_loopback( home_url( '/' ), 'GET', array(), $force_fresh );
		if ( is_wp_error( $res ) ) {
			return array(
				'verified' => false,
				'status'   => 'applied_unverified',
				'message'  => $res->get_error_message(),
			);
		}

		$x_frame = isset( $res['headers']['x-frame-options'] ) ? (string) $res['headers']['x-frame-options'] : '';
		$csp     = isset( $res['headers']['content-security-policy'] ) ? (string) $res['headers']['content-security-policy'] : '';

		$has_x_frame = ( false !== stripos( $x_frame, 'SAMEORIGIN' ) || false !== stripos( $x_frame, 'DENY' ) );
		$has_csp_fa  = ( false !== stripos( $csp, 'frame-ancestors' ) );

		if ( $has_x_frame || $has_csp_fa ) {
			return array(
				'verified' => true,
				'status'   => 'done',
				/* translators: %s: header name */
				'message'  => sprintf( __( 'Verified live: %s header confirmed.', 'genioussonu-site-checkup' ), $has_x_frame ? "X-Frame-Options: {$x_frame}" : 'CSP frame-ancestors' ),
			);
		}

		return array(
			'verified' => false,
			'status'   => 'applied_unverified',
			'message'  => __( 'Directive applied, but live HTTP response lacks X-Frame-Options or CSP frame-ancestors header.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * 2. Verify MIME Sniffing (X-Content-Type-Options: nosniff).
	 */
	private static function verify_nosniff( $force_fresh ) {
		$res = self::fetch_loopback( home_url( '/' ), 'GET', array(), $force_fresh );
		if ( is_wp_error( $res ) ) {
			return array(
				'verified' => false,
				'status'   => 'applied_unverified',
				'message'  => $res->get_error_message(),
			);
		}

		$header = isset( $res['headers']['x-content-type-options'] ) ? strtolower( trim( (string) $res['headers']['x-content-type-options'] ) ) : '';
		if ( 'nosniff' === $header ) {
			return array(
				'verified' => true,
				'status'   => 'done',
				'message'  => __( 'Verified live: X-Content-Type-Options: nosniff header confirmed.', 'genioussonu-site-checkup' ),
			);
		}

		return array(
			'verified' => false,
			'status'   => 'applied_unverified',
			'message'  => __( 'Directive applied, but live HTTP response lacks X-Content-Type-Options: nosniff header.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * 2b. Verify Referrer-Policy. Any policy at least as private as the one Site Checkup sets counts.
	 */
	private static function verify_referrer_policy( $force_fresh ) {
		$res = self::fetch_loopback( home_url( '/' ), 'GET', array(), $force_fresh );
		if ( is_wp_error( $res ) ) {
			return array(
				'verified' => false,
				'status'   => 'applied_unverified',
				'message'  => $res->get_error_message(),
			);
		}

		$header = isset( $res['headers']['referrer-policy'] ) ? $res['headers']['referrer-policy'] : '';
		$parts  = array_filter( array_map( 'trim', explode( ',', strtolower( is_array( $header ) ? implode( ',', $header ) : (string) $header ) ) ) );
		$policy = $parts ? end( $parts ) : ''; // Browsers use the last one they understand.
		if ( in_array( $policy, array( 'no-referrer', 'same-origin', 'origin', 'strict-origin', 'origin-when-cross-origin', 'strict-origin-when-cross-origin' ), true ) ) {
			return array(
				'verified' => true,
				'status'   => 'done',
				/* translators: %s: header value */
				'message'  => sprintf( __( 'Verified live: Referrer-Policy: %s header confirmed.', 'genioussonu-site-checkup' ), $policy ),
			);
		}

		return array(
			'verified' => false,
			'status'   => 'applied_unverified',
			'message'  => __( 'The rule is applied, but the HTTP response does not contain a Referrer-Policy header.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * 3. Verify HSTS (Strict-Transport-Security) with staged-rollout checks.
	 */
	private static function verify_hsts( $force_fresh ) {
		if ( ! is_ssl() ) {
			return array(
				'verified' => false,
				'status'   => 'applied_unverified',
				'message'  => __( 'HSTS directive is configured, but SSL/HTTPS is not active on this site. HSTS requires HTTPS.', 'genioussonu-site-checkup' ),
			);
		}

		$res = self::fetch_loopback( home_url( '/' ), 'GET', array(), $force_fresh );
		if ( is_wp_error( $res ) ) {
			return array(
				'verified' => false,
				'status'   => 'applied_unverified',
				'message'  => $res->get_error_message(),
			);
		}

		$hsts = isset( $res['headers']['strict-transport-security'] ) ? (string) $res['headers']['strict-transport-security'] : '';
		if ( ! empty( $hsts ) ) {
			return array(
				'verified' => true,
				'status'   => 'done',
				/* translators: %s: header value */
				'message'  => sprintf( __( 'Verified live: Strict-Transport-Security confirmed (%s).', 'genioussonu-site-checkup' ), $hsts ),
			);
		}

		return array(
			'verified' => false,
			'status'   => 'applied_unverified',
			'message'  => __( 'HSTS rule applied, but live HTTP response lacks Strict-Transport-Security header.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * 4. Verify Hide PHP Version (X-Powered-By is absent).
	 */
	private static function verify_hide_php_version( $force_fresh ) {
		$res = self::fetch_loopback( home_url( '/' ), 'GET', array(), $force_fresh );
		if ( is_wp_error( $res ) ) {
			return array(
				'verified' => false,
				'status'   => 'applied_unverified',
				'message'  => $res->get_error_message(),
			);
		}

		if ( empty( $res['headers']['x-powered-by'] ) ) {
			return array(
				'verified' => true,
				'status'   => 'done',
				'message'  => __( 'Verified live: X-Powered-By header is successfully suppressed.', 'genioussonu-site-checkup' ),
			);
		}

		return array(
			'verified' => false,
			'status'   => 'applied_unverified',
			/* translators: %s: header value */
			'message'  => sprintf( __( 'X-Powered-By header is still visible in live response (%s).', 'genioussonu-site-checkup' ), $res['headers']['x-powered-by'] ),
		);
	}

	/**
	 * 5. Verify Directory Browsing (Options -Indexes / autoindex off).
	 *
	 * Uses a dedicated, plugin-owned test directory lacking index.php to prevent false 200s from core.
	 */
	private static function verify_directory_listing( $force_fresh ) {
		$uploads   = wp_upload_dir();
		$base_dir  = trailingslashit( $uploads['basedir'] ) . 'genioussonu-site-checkup';
		$probe_dir = $base_dir . '/probe';
		$probe_url = trailingslashit( $uploads['baseurl'] ) . 'genioussonu-site-checkup/probe/';

		if ( ! is_dir( $base_dir ) ) {
			wp_mkdir_p( $base_dir );
		}
		if ( ! file_exists( $base_dir . '/index.php' ) ) {
			file_put_contents( $base_dir . '/index.php', "<?php\nhttp_response_code( 403 );\nexit;\n" );
		}

		if ( ! is_dir( $probe_dir ) ) {
			wp_mkdir_p( $probe_dir );
		}

		// Ensure no index.php or index.html exists in probe directory!
		if ( file_exists( $probe_dir . '/index.php' ) ) {
			wp_delete_file( $probe_dir . '/index.php' );
		}
		if ( file_exists( $probe_dir . '/index.html' ) ) {
			wp_delete_file( $probe_dir . '/index.html' );
		}

		$res = self::fetch_loopback( $probe_url, 'GET', array(), $force_fresh );
		@rmdir( $probe_dir ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
		if ( is_wp_error( $res ) ) {
			return array(
				'verified' => false,
				'status'   => 'applied_unverified',
				'message'  => $res->get_error_message(),
			);
		}

		// If blocked, server returns 403 Forbidden or 404
		if ( 403 === $res['code'] ) {
			return array(
				'verified' => true,
				'status'   => 'done',
				'message'  => __( 'Verified live: Directory probe returned 403 Forbidden. Directory listing is blocked.', 'genioussonu-site-checkup' ),
			);
		}

		// Check if response body looks like directory index listing
		$body = strtolower( (string) $res['body'] );
		if ( false !== strpos( $body, '<title>index of' ) || false !== strpos( $body, 'directory listing' ) ) {
			return array(
				'verified' => false,
				'status'   => 'applied_unverified',
				'message'  => __( 'Directory listing is still active: server returned an index directory listing.', 'genioussonu-site-checkup' ),
			);
		}

		// If server returned non-200 or custom 404/redirect without listing
		if ( $res['code'] >= 400 ) {
			return array(
				'verified' => true,
				'status'   => 'done',
				/* translators: %d: HTTP status code */
				'message'  => sprintf( __( 'Verified live: Server denied directory listing (HTTP %d).', 'genioussonu-site-checkup' ), $res['code'] ),
			);
		}

		return array(
			'verified' => false,
			'status'   => 'applied_unverified',
			'message'  => __( 'Directory browsing directive could not be confirmed. Probe did not return 403 Forbidden.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * 6. Verify Protect Sensitive System Files (wp-config.php, .env, readme.html).
	 */
	private static function verify_sensitive_files( $force_fresh ) {
		$targets = array(
			'/wp-config.php',
			'/.env',
			'/readme.html',
		);

		$all_blocked = true;
		$evidence    = array();

		foreach ( $targets as $rel ) {
			$url = home_url( $rel );
			$res = self::fetch_loopback( $url, 'GET', array(), $force_fresh );

			if ( is_wp_error( $res ) ) {
				$all_blocked = false;
				$evidence[]  = "{$rel} (error)";
				continue;
			}

			// Must return non-200 (403, 404, etc.)
			if ( 200 === $res['code'] ) {
				$all_blocked = false;
				$evidence[]  = "{$rel} returned HTTP 200";
			}
		}

		if ( $all_blocked ) {
			return array(
				'verified' => true,
				'status'   => 'done',
				'message'  => __( 'Verified live: Direct web access to .env, wp-config.php, and readme.html is blocked.', 'genioussonu-site-checkup' ),
			);
		}

		return array(
			'verified' => false,
			'status'   => 'applied_unverified',
			/* translators: %s: evidence list of files */
			'message'  => sprintf( __( 'Protection could not be confirmed: %s.', 'genioussonu-site-checkup' ), implode( ', ', $evidence ) ),
		);
	}

	/**
	 * 7. Verify Block xmlrpc.php via Web Server.
	 */
	private static function verify_xmlrpc_blocked( $force_fresh ) {
		$url = home_url( '/xmlrpc.php' );
		$res = self::fetch_loopback( $url, 'POST', array( 'body' => '<methodCall><methodName>system.listMethods</methodName></methodCall>' ), $force_fresh );

		if ( is_wp_error( $res ) ) {
			return array(
				'verified' => false,
				'status'   => 'applied_unverified',
				'message'  => $res->get_error_message(),
			);
		}

		if ( 403 === $res['code'] ) {
			return array(
				'verified' => true,
				'status'   => 'done',
				'message'  => __( 'Verified live: Direct xmlrpc.php requests are blocked at server layer (HTTP 403 Forbidden).', 'genioussonu-site-checkup' ),
			);
		}

		return array(
			'verified' => false,
			'status'   => 'applied_unverified',
			/* translators: %d: HTTP status code */
			'message'  => sprintf( __( 'xmlrpc.php block could not be confirmed (server returned HTTP %d, expected 403).', 'genioussonu-site-checkup' ), $res['code'] ),
		);
	}

	/**
	 * 8. Verify Deny PHP Execution in Uploads.
	 *
	 * Uses a SYNTHETIC non-existent .php URL to verify web-server layer 403 blocking without disk writes.
	 */
	private static function verify_uploads_php_denied( $force_fresh ) {
		$uploads   = wp_upload_dir();
		$probe_url = trailingslashit( $uploads['baseurl'] ) . 'genisich-synthetic-probe-deny.php';

		$res = self::fetch_loopback( $probe_url, 'GET', array(), $force_fresh );
		if ( is_wp_error( $res ) ) {
			return array(
				'verified' => false,
				'status'   => 'applied_unverified',
				'message'  => $res->get_error_message(),
			);
		}

		// Server rule intercepts before file lookup: returns 403 Forbidden
		if ( 403 === $res['code'] ) {
			return array(
				'verified' => true,
				'status'   => 'done',
				'message'  => __( 'Verified live: PHP execution under /uploads/ blocked at server layer (synthetic probe returned 403).', 'genioussonu-site-checkup' ),
			);
		}

		return array(
			'verified' => false,
			'status'   => 'applied_unverified',
			/* translators: %d: HTTP status code */
			'message'  => sprintf( __( 'Uploads PHP execution block not confirmed: probe returned HTTP %d (expected 403 Forbidden).', 'genioussonu-site-checkup' ), $res['code'] ),
		);
	}

	/**
	 * 9. Verify Basic Query String Firewall.
	 */
	private static function verify_basic_firewall( $force_fresh ) {
		$probe_url = home_url( '/?genisich_test_sqli=union+select' );
		$res       = self::fetch_loopback( $probe_url, 'GET', array(), $force_fresh );

		if ( is_wp_error( $res ) ) {
			return array(
				'verified' => false,
				'status'   => 'applied_unverified',
				'message'  => $res->get_error_message(),
			);
		}

		if ( 403 === $res['code'] ) {
			return array(
				'verified' => true,
				'status'   => 'done',
				'message'  => __( 'Verified live: Malicious SQLi signature query string blocked (HTTP 403 Forbidden).', 'genioussonu-site-checkup' ),
			);
		}

		return array(
			'verified' => false,
			'status'   => 'applied_unverified',
			/* translators: %d: HTTP status code */
			'message'  => sprintf( __( 'Firewall rule not active: test probe returned HTTP %d (expected 403 Forbidden).', 'genioussonu-site-checkup' ), $res['code'] ),
		);
	}

	/**
	 * 10. Verify Bad Bots Noise Reduction.
	 */
	private static function verify_bad_bots( $force_fresh ) {
		$res = self::fetch_loopback( home_url( '/' ), 'GET', array( 'user-agent' => 'sqlmap/1.5#dev' ), $force_fresh );

		if ( is_wp_error( $res ) ) {
			return array(
				'verified' => false,
				'status'   => 'applied_unverified',
				'message'  => $res->get_error_message(),
			);
		}

		if ( 403 === $res['code'] ) {
			return array(
				'verified' => true,
				'status'   => 'done',
				'message'  => __( 'Verified live: Scanner User-Agent request blocked (HTTP 403 Forbidden).', 'genioussonu-site-checkup' ),
			);
		}

		return array(
			'verified' => false,
			'status'   => 'applied_unverified',
			/* translators: %d: HTTP status code */
			'message'  => sprintf( __( 'Bot filter not active: scanner User-Agent returned HTTP %d (expected 403 Forbidden).', 'genioussonu-site-checkup' ), $res['code'] ),
		);
	}

	/**
	 * 11. Verify WordPress Version Meta Tag is Hidden.
	 */
	private static function verify_fingerprint_hidden( $force_fresh ) {
		$res = self::fetch_loopback( home_url( '/' ), 'GET', array(), $force_fresh );
		if ( is_wp_error( $res ) ) {
			return array(
				'verified' => false,
				'status'   => 'applied_unverified',
				'message'  => $res->get_error_message(),
			);
		}

		$body = (string) $res['body'];
		if ( false !== stripos( $body, 'name="generator"' ) && false !== stripos( $body, 'content="WordPress' ) ) {
			return array(
				'verified' => false,
				'status'   => 'applied_unverified',
				'message'  => __( 'WordPress version meta tag is still visible in page HTML.', 'genioussonu-site-checkup' ),
			);
		}

		return array(
			'verified' => true,
			'status'   => 'done',
			'message'  => __( 'Verified live: WordPress generator meta tag suppressed from HTML output.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * 12. Verify Content-Security-Policy Header.
	 */
	private static function verify_csp( $force_fresh ) {
		$res = self::fetch_loopback( home_url( '/' ), 'GET', array(), $force_fresh );
		if ( is_wp_error( $res ) ) {
			return array(
				'verified' => false,
				'status'   => 'applied_unverified',
				'message'  => $res->get_error_message(),
			);
		}

		$has_ro = ! empty( $res['headers']['content-security-policy-report-only'] );
		$has_en = ! empty( $res['headers']['content-security-policy'] );

		if ( $has_ro || $has_en ) {
			return array(
				'verified' => true,
				'status'   => 'done',
				'message'  => sprintf(
					/* translators: %s: CSP mode */
					__( 'Verified live: CSP active in %s mode.', 'genioussonu-site-checkup' ),
					$has_ro ? 'Report-Only' : 'Enforce'
				),
			);
		}

		return array(
			'verified' => false,
			'status'   => 'applied_unverified',
			'message'  => __( 'Content-Security-Policy header not detected on live HTTP response.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * 13. Verify security.txt disclosure policy.
	 */
	private static function verify_security_txt( $force_fresh ) {
		$url = home_url( '/.well-known/security.txt' );
		$res = self::fetch_loopback( $url, 'GET', array(), $force_fresh );

		if ( is_wp_error( $res ) ) {
			return array(
				'verified' => false,
				'status'   => 'applied_unverified',
				'message'  => $res->get_error_message(),
			);
		}

		$body = (string) $res['body'];
		if ( 200 === $res['code'] && false !== stripos( $body, 'Contact:' ) ) {
			return array(
				'verified' => true,
				'status'   => 'done',
				'message'  => __( 'Verified live: /.well-known/security.txt responds with valid contact directives.', 'genioussonu-site-checkup' ),
			);
		}

		return array(
			'verified' => false,
			'status'   => 'applied_unverified',
			/* translators: %d: HTTP status code */
			'message'  => sprintf( __( 'security.txt probe returned HTTP %d (expected 200 with Contact directive).', 'genioussonu-site-checkup' ), $res['code'] ),
		);
	}

	/**
	 * 14. Verify Login URL Rename.
	 */
	private static function verify_login_url_rename( $force_fresh ) {
		$slug = get_option( 'genisich_login_slug', '' );
		if ( empty( $slug ) ) {
			return array(
				'verified' => false,
				'status'   => 'pending',
				'message'  => __( 'Login URL rename is not configured.', 'genioussonu-site-checkup' ),
			);
		}

		// Probe standard login URL.
		$res = self::fetch_loopback( wp_login_url(), 'GET', array(), $force_fresh );
		if ( is_wp_error( $res ) ) {
			return array(
				'verified' => false,
				'status'   => 'applied_unverified',
				'message'  => $res->get_error_message(),
			);
		}

		// Should not return 200 showing standard login form
		$body = strtolower( (string) $res['body'] );
		if ( 200 === $res['code'] && ( false !== strpos( $body, 'id="loginform"' ) || false !== strpos( $body, 'name="log"' ) ) ) {
			return array(
				'verified' => false,
				'status'   => 'applied_unverified',
				'message'  => __( 'Direct /wp-login.php access still displays WordPress login form.', 'genioussonu-site-checkup' ),
			);
		}

		return array(
			'verified' => true,
			'status'   => 'done',
			/* translators: %s: custom login slug */
			'message'  => sprintf( __( 'Verified live: Direct /wp-login.php access is protected. Custom slug /%s is active.', 'genioussonu-site-checkup' ), esc_html( $slug ) ),
		);
	}

	/**
	 * 15. Verify wp-config PHP Constants via fresh-process diagnostic probe.
	 */
	private static function verify_diagnostic_constant( $constant_name, $force_fresh, $expected_value = true ) {
		$probe_url = rest_url( 'genioussonu-site-checkup/v1/diagnostic-probe' );
		$res       = self::fetch_loopback( $probe_url, 'GET', array(), $force_fresh );

		if ( is_wp_error( $res ) ) {
			// Fallback: if REST loopback failed, inspect defined() or wp-config directly
			if ( defined( $constant_name ) ) {
				$val = constant( $constant_name );
				if ( (bool) $val === (bool) $expected_value ) {
					return array(
						'verified' => true,
						'status'   => 'done',
						/* translators: 1: constant name, 2: value */
						'message'  => sprintf( __( 'Constant %1$s is verified in current process (%2$s).', 'genioussonu-site-checkup' ), $constant_name, $val ? 'true' : 'false' ),
					);
				}
			}
			return array(
				'verified' => false,
				'status'   => 'applied_unverified',
				'message'  => $res->get_error_message(),
			);
		}

		$data = json_decode( (string) $res['body'], true );
		// isset() is false for a null value, so an undefined constant never verifies.
		if ( is_array( $data ) && isset( $data['constants'][ $constant_name ] ) ) {
			$actual = (bool) $data['constants'][ $constant_name ];
			if ( $actual === (bool) $expected_value ) {
				return array(
					'verified' => true,
					'status'   => 'done',
					/* translators: 1: constant name, 2: value */
					'message'  => sprintf( __( 'Verified live in fresh process: %1$s is set to %2$s.', 'genioussonu-site-checkup' ), $constant_name, $actual ? 'true' : 'false' ),
				);
			}
		}

		return array(
			'verified' => false,
			'status'   => 'applied_unverified',
			/* translators: %s: constant name */
			'message'  => sprintf( __( 'Constant %s could not be verified in fresh runtime process.', 'genioussonu-site-checkup' ), $constant_name ),
		);
	}

	/**
	 * 16. Verify User Enumeration Protection.
	 */
	private static function verify_user_enumeration( $force_fresh ) {
		$res_author = self::fetch_loopback( home_url( '/?author=1' ), 'GET', array(), $force_fresh );
		$res_rest   = self::fetch_loopback( rest_url( 'wp/v2/users' ), 'GET', array(), $force_fresh );

		// Stock WordPress answers /?author=1 with a redirect to /author/<login>/, which is the leak itself.
		$author_blocked = false;
		if ( ! is_wp_error( $res_author ) ) {
			$location       = isset( $res_author['headers']['location'] ) ? (string) ( is_array( $res_author['headers']['location'] ) ? reset( $res_author['headers']['location'] ) : $res_author['headers']['location'] ) : '';
			$is_redirect    = in_array( $res_author['code'], array( 301, 302, 307, 308 ), true );
			$author_blocked = in_array( $res_author['code'], array( 403, 404 ), true ) || ( $is_redirect && false === strpos( $location, '/author/' ) );
		}
		// 404 (rest_no_route) means the users route was removed for visitors, which is how the guard blocks it.
		$rest_blocked = ( ! is_wp_error( $res_rest ) && in_array( (int) $res_rest['code'], array( 401, 403, 404 ), true ) );

		if ( $author_blocked && $rest_blocked ) {
			return array(
				'verified' => true,
				'status'   => 'done',
				'message'  => __( 'Verified live: Author query and unauthenticated user REST endpoints are protected.', 'genioussonu-site-checkup' ),
			);
		}

		return array(
			'verified' => false,
			'status'   => 'applied_unverified',
			'message'  => __( 'User enumeration protection could not be verified in live checks.', 'genioussonu-site-checkup' ),
		);
	}
}
