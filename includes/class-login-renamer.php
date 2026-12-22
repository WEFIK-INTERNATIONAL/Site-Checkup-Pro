<?php
/**
* Login URL Renamer & WPS Hide Login Bridge
 *
 * Provides safe detection of existing login-protection plugins (WPS Hide Login, iThemes, etc.).
 * Emergency recovery strictly requires filesystem access via the GENISICH_DISABLE_LOGIN_RENAME constant in wp-config.php.
 * Zero query-string backdoor bypasses.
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
 * Class GENISICH_Login_Renamer
 */
class GENISICH_Login_Renamer {

	/**
	 * Singleton instance.
	 *
	 * @var GENISICH_Login_Renamer|null
	 */
	private static $instance = null;

	/**
	 * Option name for custom slug.
	 */
	const SLUG_OPTION = 'genisich_login_slug';

	/**
	 * Get singleton instance.
	 *
	 * @return GENISICH_Login_Renamer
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
		// Emergency lockout recovery: if GENISICH_DISABLE_LOGIN_RENAME is defined in wp-config.php, disable immediately!
		if ( defined( 'GENISICH_DISABLE_LOGIN_RENAME' ) && GENISICH_DISABLE_LOGIN_RENAME ) {
			return;
		}

		$slug = self::get_login_slug();
		if ( empty( $slug ) ) {
			return; // Feature is disabled by default.
		}

		// If a dedicated plugin like WPS Hide Login is active, defer to it.
		if ( self::is_wps_hide_login_active() ) {
			return;
		}

		// Register rewrites and interceptors. This constructor runs on init (priority 5), so request
		// handlers hook wp_loaded: init callbacks at a lower priority would never fire on this request.
		// Both still run before wp-admin/admin.php calls auth_redirect() and before front-end routing.
		add_action( 'wp_loaded', array( $this, 'block_wp_admin_redirect' ), 0 );
		add_action( 'auth_redirect', array( $this, 'handle_auth_redirect' ), 0 );
		add_action( 'wp_loaded', array( $this, 'intercept_custom_login' ), 1 );
		add_action( 'login_init', array( $this, 'block_default_wp_login' ), 1 );
		add_filter( 'site_url', array( $this, 'filter_login_url' ), 10, 3 );
		add_filter( 'network_site_url', array( $this, 'filter_login_url' ), 10, 3 );
		add_filter( 'wp_redirect', array( $this, 'filter_redirect' ), 10, 2 );
	}

	/**
	 * Block /wp-admin path for unauthenticated visitors when login URL is renamed.
	 *
	 * WordPress natively redirects /wp-admin -> wp-login.php?redirect_to=/wp-admin/
	 * for unauthenticated users. This fires BEFORE the login_init hook so the
	 * existing block_default_wp_login() can't catch it.
	 *
	 * This method runs at init priority 0 and hard-404s any /wp-admin request that:
	 * - Is NOT an authenticated user session, AND
	 * - Is NOT wp-admin/admin-ajax.php or admin-post.php, AND
	 * - Is NOT a WP-Cron request, AND
	 * - Is NOT a REST API request (/wp-json/)
	 *
	 * This means bots and scanners that probe /wp-admin get a 404 instead of being
	 * redirected to a login form (even a renamed one). The custom login URL is the
	 * ONLY way to reach the login page.
	 */
	public function block_wp_admin_redirect() {
		// Only act when custom slug is set.
		$slug = self::get_login_slug();
		if ( empty( $slug ) ) {
			return;
		}

		// Logged-in users can access /wp-admin normally.
		if ( is_user_logged_in() ) {
			return;
		}

		$path = self::request_path();

		// Strip subdirectory prefix if WordPress is installed in a subfolder.
		$site_path = trim( (string) wp_parse_url( site_url(), PHP_URL_PATH ), '/' );
		if ( ! empty( $site_path ) && 0 === strpos( $path . '/', $site_path . '/' ) ) {
			$path = trim( (string) substr( $path, strlen( $site_path ) ), '/' );
		}

		// Only block paths starting with wp-admin.
		if ( 0 !== strpos( $path, 'wp-admin' ) ) {
			return;
		}

		// Whitelist: admin-ajax.php and admin-post.php must remain accessible for front-end AJAX and form submissions.
		if ( false !== strpos( $path, 'admin-ajax.php' ) || false !== strpos( $path, 'admin-post.php' ) ) {
			return;
		}

		// Whitelist: WP-Cron requests (CLI or scheduled, checked by DOING_CRON).
		if ( defined( 'DOING_CRON' ) && DOING_CRON ) {
			return;
		}

		// Whitelist: REST API — /wp-json/ is not under wp-admin but guard anyway.
		if ( 0 === strpos( $path, 'wp-json' ) ) {
			return;
		}

		$this->send_404();
	}

	/**
	 * Serve a hard 404 and stop. Never redirect to the custom login URL: that would reveal it to bots.
	 */
	private function send_404() {
		status_header( 404 );
		nocache_headers();
		header( 'X-Robots-Tag: noindex, nofollow' );

		// Under /wp-admin/ WordPress runs in its admin context, where theme templates print warnings: use a plain page.
		$template = is_admin() ? '' : get_404_template();
		if ( $template && file_exists( $template ) ) {
			// Load WordPress environment properly for the template.
			global $wp_query;
			if ( is_object( $wp_query ) ) {
				$wp_query->set_404();
			}
			include $template;
		} else {
			echo '<!DOCTYPE html><html><head><title>404 Not Found</title><meta name="robots" content="noindex,nofollow"></head>';
			echo '<body><h1>Not Found</h1><p>The requested URL was not found on this server.</p></body></html>';
		}
		exit;
	}

	/**
	 * Intercept auth_redirect to prevent redirecting unauthenticated users to login URL.
	 */
	public function handle_auth_redirect() {
		$slug = self::get_login_slug();
		if ( ! empty( $slug ) && ! is_user_logged_in() ) {
			$this->block_wp_admin_redirect();
		}
	}

	/**
	 * Set while wp-login.php is being served through the custom slug.
	 *
	 * @var bool
	 */
	private static $serving_custom_login = false;

	/**
	 * Request path, percent-decoded the way the web server decodes it, without slashes at either end.
	 *
	 * Matching the raw REQUEST_URI let /wp-login%2ephp or /%77p-admin/ slip past the checks,
	 * because the server decodes them to the real files.
	 *
	 * @return string
	 */
	private static function request_path() {
		$uri = isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		return trim( rawurldecode( (string) wp_parse_url( $uri, PHP_URL_PATH ) ), '/' );
	}

	/**
	 * Get active custom login slug (empty string if disabled).
	 *
	 * @return string
	 */
	public static function get_login_slug() {
		// Recovery check.
		if ( defined( 'GENISICH_DISABLE_LOGIN_RENAME' ) && GENISICH_DISABLE_LOGIN_RENAME ) {
			return '';
		}
		return sanitize_title( get_option( self::SLUG_OPTION, '' ) );
	}

	/**
	 * Check if WPS Hide Login is active.
	 *
	 * @return bool
	 */
	public static function is_wps_hide_login_active() {
		return is_plugin_active( 'wps-hide-login/wps-hide-login.php' ) || class_exists( 'WPS_Hide_Login' );
	}

	/**
	 * Detect any conflicting login-protection or login-renaming plugins.
	 *
	 * @return string|false Name of conflicting plugin or false.
	 */
	public static function get_conflicting_plugin() {
		if ( self::is_wps_hide_login_active() ) {
			return 'WPS Hide Login';
		}

		if ( is_plugin_active( 'better-wp-security/better-wp-security.php' ) || defined( 'ITSEC_CORE_DIR' ) ) {
			return 'Solid Security (iThemes)';
		}

		if ( is_plugin_active( 'all-in-one-wp-security-and-firewall/wp-security.php' ) || defined( 'AIO_WP_SECURITY_VERSION' ) ) {
			return 'All-In-One Security (AIOS)';
		}

		if ( is_plugin_active( 'wp-cerber/wp-cerber.php' ) || defined( 'CERBER_VER' ) ) {
			return 'WP Cerber Security';
		}

		return false;
	}

	/**
	 * Set or update custom login slug.
	 * Requires explicit 'CONFIRM' verification token.
	 *
	 * @param string $new_slug   Desired slug.
	 * @param string $confirm    Must equal 'CHANGE' to prevent accidental lockout.
	 * @return array
	 */
	public static function set_login_slug( $new_slug, $confirm ) {
		if ( 'CHANGE' !== trim( $confirm ) ) {
			return array(
				'success' => false,
				'message' => __( 'Confirmation token mismatch. You must type "CHANGE" to confirm altering the login URL.', 'genioussonu-site-checkup' ),
			);
		}

		// An empty slug is how the dashboard turns the custom login URL off again.
		if ( '' === trim( (string) $new_slug ) ) {
			return self::disable_login_rename();
		}

		$conflict = self::get_conflicting_plugin();
		if ( false !== $conflict ) {
			return array(
				'success' => false,
				'message' => sprintf(
					/* translators: %s: plugin name */
					__( 'Cannot activate built-in login renamer: conflicting security plugin detected (%s). Please use that plugin to manage login URLs.', 'genioussonu-site-checkup' ),
					$conflict
				),
			);
		}

		$clean_slug = sanitize_title( $new_slug );
		if ( empty( $clean_slug ) || in_array( $clean_slug, array( 'admin', 'wp-admin', 'login', 'wp-login', 'dashboard' ), true ) ) {
			return array(
				'success' => false,
				'message' => __( 'Please specify a valid, unique custom slug (cannot use default WordPress reserved paths).', 'genioussonu-site-checkup' ),
			);
		}

		update_option( self::SLUG_OPTION, $clean_slug );

		return array(
			'success'   => true,
			'slug'      => $clean_slug,
			'login_url' => home_url( '/' . $clean_slug . '/' ),
			'message'   => sprintf(
				/* translators: %s: new login URL */
				__( 'Login URL successfully changed to: %s. In case of emergency, define("GENISICH_DISABLE_LOGIN_RENAME", true); in wp-config.php to restore default login.', 'genioussonu-site-checkup' ),
				home_url( '/' . $clean_slug . '/' )
			),
		);
	}

	/**
	 * Disable the custom login URL and revert to default wp-login.php.
	 *
	 * @return array
	 */
	public static function disable_login_rename() {
		delete_option( self::SLUG_OPTION );

		return array(
			'success' => true,
			'message' => __( 'Custom login URL disabled. Default wp-login.php restored.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * Intercept requests to the custom login slug and load wp-login.php.
	 */
	public function intercept_custom_login() {
		$slug = self::get_login_slug();
		if ( empty( $slug ) ) {
			return;
		}

		$request_uri = self::request_path();

		// Strip the home path so the slug also matches on sites installed in a subdirectory.
		$home_path = trim( (string) wp_parse_url( home_url(), PHP_URL_PATH ), '/' );
		if ( '' !== $home_path && 0 === strpos( $request_uri . '/', $home_path . '/' ) ) {
			$request_uri = trim( (string) substr( $request_uri, strlen( $home_path ) ), '/' );
		}

		if ( $request_uri === $slug ) {
			// wp-login.php expects these as globals (it normally runs in the global scope).
			global $error, $interim_login, $action, $user_login;
			self::$serving_custom_login = true;
			status_header( 200 );
			require_once ABSPATH . 'wp-login.php';
			exit;
		}
	}

	/**
	 * Block direct requests to wp-login.php when custom slug is active.
	 */
	public function block_default_wp_login() {
		$slug = self::get_login_slug();
		if ( empty( $slug ) ) {
			return;
		}

		// Core handles nonce/capability validation for these login actions after this routing exception.
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only permits core's logout/postpass handlers to run; they validate their own requests.
		$action = isset( $_REQUEST['action'] ) ? sanitize_key( wp_unslash( $_REQUEST['action'] ) ) : '';
		if ( in_array( $action, array( 'postpass', 'logout' ), true ) ) {
			return;
		}

		// login_init only fires inside wp-login.php, so anything not served through the slug is a direct request,
		// however its URL was encoded.
		if ( ! self::$serving_custom_login ) {
			global $wp_query;
			if ( is_object( $wp_query ) ) {
				$wp_query->set_404();
			}
			status_header( 404 );
			nocache_headers();
			$template = get_404_template();
			if ( $template && file_exists( $template ) ) {
				include $template;
			} else {
				wp_die( esc_html__( 'Page not found.', 'genioussonu-site-checkup' ), '', array( 'response' => 404 ) );
			}
			exit;
		}
	}

	/**
	 * Rewrite login_url calls to use custom slug.
	 *
	 * @param string $url    URL.
	 * @param string $path   Path.
	 * @param string $scheme Scheme.
	 * @return string
	 */
	public function filter_login_url( $url, $path, $scheme ) {
		if ( 'login' === $scheme || 'login_post' === $scheme || false !== strpos( $url, 'wp-login.php' ) ) {
			$slug = self::get_login_slug();
			if ( ! empty( $slug ) ) {
				$query = wp_parse_url( $url, PHP_URL_QUERY );
				$url   = home_url( '/' . $slug . '/' );
				if ( ! empty( $query ) ) {
					$url .= '?' . $query;
				}
			}
		}
		return $url;
	}

	/**
	 * Filter redirects to ensure wp-login.php redirects point to custom slug.
	 *
	 * @param string $location Location.
	 * @param int    $status   HTTP Status.
	 * @return string
	 */
	public function filter_redirect( $location, $status ) {
		$slug = self::get_login_slug();
		if ( empty( $slug ) ) {
			return $location;
		}
		$to_core_login = false !== strpos( $location, 'wp-login.php' );
		$to_slug       = 0 === strpos( $location, home_url( '/' . $slug . '/' ) );
		// A logged-out visitor sent from wp-admin to the login page would read the secret slug in the
		// Location header. is_admin() holds however the wp-admin URL was written (/x/../wp-admin/, %77p-admin).
		if ( ( $to_core_login || $to_slug ) && ! is_user_logged_in() && is_admin() && ! wp_doing_ajax() ) {
			$this->send_404();
		}
		if ( $to_core_login ) {
			$location = str_replace( 'wp-login.php', $slug . '/', $location );
		}
		return $location;
	}
}
