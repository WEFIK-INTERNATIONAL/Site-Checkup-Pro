<?php
/**
 * Login URL Renamer & Security Hardening
 *
 * Implements two-phase custom login URL routing, multi-tier blocking for /wp-login.php
 * and anonymous /wp-admin/, full lifecycle compatibility (cookie paths, password resets,
 * email notifications, postpass, registration), and zero-backdoor recovery via
 * the GENISICH_DISABLE_LOGIN_RENAME constant.
 *
 * @package GeniousSonu_Site_Checkup
 * @author  SK Sahinur Islam <https://www.genioussonu.me/>
 * @link    https://github.com/GeniousSonu/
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
	 * Option names.
	 */
	const SLUG_OPTION            = 'genisich_login_slug';
	const STATUS_OPTION          = 'genisich_login_rename_status';
	const BLOCK_BEHAVIOR_OPTION  = 'genisich_login_rename_block_behavior';
	const CUSTOM_REDIRECT_OPTION = 'genisich_login_rename_custom_redirect';

	/**
	 * State constants.
	 */
	const STATUS_PENDING  = 'pending';
	const STATUS_ACTIVE   = 'active';
	const STATUS_DISABLED = 'disabled';

	/**
	 * Flag to temporarily bypass login URL filtering (used by verifier probes).
	 *
	 * @var bool
	 */
	public static $unfiltered_login_url = false;

	/**
	 * Flag set when the custom login URL is serving wp-login.php.
	 *
	 * @var bool
	 */
	public static $is_serving_custom_login = false;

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
		// Ensure upgrade state is handled (existing slugs move to pending).
		self::check_upgrade_state();

		// Emergency lockout recovery constant.
		if ( defined( 'GENISICH_DISABLE_LOGIN_RENAME' ) && GENISICH_DISABLE_LOGIN_RENAME ) {
			return;
		}

		// Disable on multisite.
		if ( function_exists( 'is_multisite' ) && is_multisite() ) {
			return;
		}

		$slug = self::get_login_slug();
		if ( empty( $slug ) ) {
			return;
		}

		// If a dedicated plugin is active, defer to it.
		if ( false !== self::get_conflicting_plugin() ) {
			return;
		}

		// Priority 0: block anonymous /wp-admin/ before core redirect fires.
		add_action( 'init', array( $this, 'block_wp_admin_redirect' ), 0 );

		// Priority 1: detect and intercept custom login slug.
		add_action( 'init', array( $this, 'intercept_custom_login' ), 1 );

		// Priority 1 on login_init: block direct /wp-login.php access when active.
		add_action( 'login_init', array( $this, 'block_default_wp_login' ), 1 );

		// Intercept auth_redirect to prevent leaking slug.
		add_action( 'auth_redirect', array( $this, 'handle_auth_redirect' ), 0 );

		// Unhook core admin location redirects (/login, /admin, /dashboard) to prevent slug leaks.
		remove_action( 'template_redirect', 'wp_redirect_admin_locations', 1000 );
		add_action( 'template_redirect', array( $this, 'handle_admin_locations' ), 1000 );

		// Two-phase flip: detect verified login through new slug.
		add_action( 'wp_login', array( $this, 'on_wp_login' ), 10, 2 );

		// Filter all login-related URLs so they point to custom slug.
		add_filter( 'site_url', array( $this, 'filter_site_url' ), 10, 3 );
		add_filter( 'network_site_url', array( $this, 'filter_network_site_url' ), 10, 3 );
		add_filter( 'login_url', array( $this, 'filter_login_url' ), 10, 3 );
		add_filter( 'logout_url', array( $this, 'filter_logout_url' ), 10, 2 );
		add_filter( 'lostpassword_url', array( $this, 'filter_lostpassword_url' ), 10, 2 );
		add_filter( 'register_url', array( $this, 'filter_register_url' ), 10, 1 );
		add_filter( 'wp_redirect', array( $this, 'filter_redirect' ), 10, 2 );

		// Email notification filters.
		add_filter( 'retrieve_password_message', array( $this, 'filter_password_reset_email' ), 10, 4 );
		add_filter( 'wp_new_user_notification_email', array( $this, 'filter_new_user_email' ), 10, 3 );
		add_filter( 'user_request_action_email_content', array( $this, 'filter_privacy_request_email' ), 10, 2 );
	}

	/**
	 * On upgrade, move any existing unversioned slug to pending.
	 */
	public static function check_upgrade_state() {
		$slug   = get_option( self::SLUG_OPTION, '' );
		$status = get_option( self::STATUS_OPTION, null );
		if ( ! empty( $slug ) && null === $status ) {
			update_option( self::STATUS_OPTION, self::STATUS_PENDING );
		}
	}

	/**
	 * Get active login slug (empty string if disabled or overridden).
	 *
	 * @return string
	 */
	public static function get_login_slug() {
		if ( defined( 'GENISICH_DISABLE_LOGIN_RENAME' ) && GENISICH_DISABLE_LOGIN_RENAME ) {
			return '';
		}
		if ( function_exists( 'is_multisite' ) && is_multisite() ) {
			return '';
		}
		return sanitize_title( get_option( self::SLUG_OPTION, '' ) );
	}

	/**
	 * Get current two-phase status: 'pending', 'active', or 'disabled'.
	 *
	 * @return string
	 */
	public static function get_status() {
		if ( defined( 'GENISICH_DISABLE_LOGIN_RENAME' ) && GENISICH_DISABLE_LOGIN_RENAME ) {
			return self::STATUS_DISABLED;
		}
		if ( function_exists( 'is_multisite' ) && is_multisite() ) {
			return self::STATUS_DISABLED;
		}
		$slug = get_option( self::SLUG_OPTION, '' );
		if ( empty( $slug ) ) {
			return self::STATUS_DISABLED;
		}
		$status = get_option( self::STATUS_OPTION, self::STATUS_PENDING );
		return in_array( $status, array( self::STATUS_PENDING, self::STATUS_ACTIVE ), true ) ? $status : self::STATUS_PENDING;
	}

	/**
	 * Get configured blocked request behavior ('404', 'home', or 'custom').
	 *
	 * @return string
	 */
	public static function get_block_behavior() {
		$behavior = get_option( self::BLOCK_BEHAVIOR_OPTION, '404' );
		return in_array( $behavior, array( '404', 'home', 'custom' ), true ) ? $behavior : '404';
	}

	/**
	 * Get custom redirect destination URL.
	 *
	 * @return string
	 */
	public static function get_custom_redirect() {
		return (string) get_option( self::CUSTOM_REDIRECT_OPTION, '' );
	}

	/**
	 * Generate the full custom login URL.
	 *
	 * @param string|null $scheme Optional URL scheme.
	 * @return string
	 */
	public static function get_custom_login_url( $scheme = null ) {
		$slug = self::get_login_slug();
		if ( empty( $slug ) ) {
			return self::get_unfiltered_login_url();
		}

		if ( get_option( 'permalink_structure' ) ) {
			return home_url( '/' . user_trailingslashit( $slug ), $scheme );
		}

		return add_query_arg( $slug, '', home_url( '/', $scheme ) );
	}

	/**
	 * Get the raw, unfiltered default /wp-login.php URL.
	 *
	 * @return string
	 */
	public static function get_unfiltered_login_url() {
		self::$unfiltered_login_url = true;
		$url                        = site_url( 'wp-login.php', 'login' );
		self::$unfiltered_login_url = false;
		return $url;
	}

	/**
	 * Check if WPS Hide Login is active.
	 *
	 * @return bool
	 */
	public static function is_wps_hide_login_active() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		return is_plugin_active( 'wps-hide-login/wps-hide-login.php' ) || class_exists( 'WPS_Hide_Login' );
	}

	/**
	 * Detect any conflicting login-protection or login-renaming plugins.
	 *
	 * @return string|false Conflicting plugin name or false.
	 */
	public static function get_conflicting_plugin() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		if ( self::is_wps_hide_login_active() ) {
			return 'WPS Hide Login';
		}

		if ( is_plugin_active( 'rename-wp-login/rename-wp-login.php' ) ) {
			return 'Rename wp-login.php';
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

		if ( is_plugin_active( 'perfmatters/perfmatters.php' ) || defined( 'PERFMATTERS_VERSION' ) ) {
			return 'Perfmatters';
		}

		return false;
	}

	/**
	 * Detect active page caching plugins and return exclusion guidance if present.
	 *
	 * @return string|false Warning string or false.
	 */
	public static function get_page_cache_warning() {
		$active_cache = array();

		if ( defined( 'W3TC' ) ) {
			$active_cache[] = 'W3 Total Cache';
		}
		if ( defined( 'WPCACHEHOME' ) ) {
			$active_cache[] = 'WP Super Cache';
		}
		if ( defined( 'WP_ROCKET_VERSION' ) ) {
			$active_cache[] = 'WP Rocket';
		}
		if ( defined( 'LSCWP_V' ) ) {
			$active_cache[] = 'LiteSpeed Cache';
		}
		if ( defined( 'CACHE_ENABLER_VERSION' ) ) {
			$active_cache[] = 'Cache Enabler';
		}
		if ( class_exists( 'WpFastestCache' ) ) {
			$active_cache[] = 'WP Fastest Cache';
		}

		if ( empty( $active_cache ) ) {
			return false;
		}

		return sprintf(
			/* translators: %s: list of detected caching plugins */
			__( 'Detected active caching plugin (%s). Please ensure your custom login slug is added to your page-cache exclusion list to avoid stale cached login tokens.', 'genioussonu-site-checkup' ),
			implode( ', ', $active_cache )
		);
	}

	/**
	 * Check whether the current HTTP request matches the custom login slug.
	 *
	 * @return bool
	 */
	public function is_custom_login_request() {
		$slug = self::get_login_slug();
		if ( empty( $slug ) ) {
			return false;
		}

		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$parsed_path = (string) wp_parse_url( $request_uri, PHP_URL_PATH );

		// Normalize subdirectory path relative to home_url.
		$home_path = (string) wp_parse_url( home_url(), PHP_URL_PATH );
		$home_path = '/' . trim( $home_path, '/' );
		if ( '/' === $home_path ) {
			$home_path = '';
		}

		if ( '' !== $home_path && 0 === strpos( $parsed_path, $home_path ) ) {
			$parsed_path = substr( $parsed_path, strlen( $home_path ) );
		}

		$clean_path = trim( $parsed_path, '/' );

		// 1. Pretty permalinks match (with or without trailing slash).
		if ( $clean_path === $slug ) {
			return true;
		}

		// 2. Plain permalinks match (?slug or ?slug=1 or ?slug=secret or index.php?slug).
		if ( isset( $_GET[ $slug ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return true;
		}
		if ( isset( $_GET['slug'] ) && $_GET['slug'] === $slug ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return true;
		}

		$query_str = isset( $_SERVER['QUERY_STRING'] ) ? sanitize_text_field( wp_unslash( $_SERVER['QUERY_STRING'] ) ) : '';
		if ( ! empty( $query_str ) ) {
			parse_str( $query_str, $query_params );
			if ( isset( $query_params[ $slug ] ) || ( isset( $query_params['slug'] ) && $query_params['slug'] === $slug ) ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Intercept requests to the custom login slug and cleanly serve wp-login.php.
	 */
	public function intercept_custom_login() {
		$slug = self::get_login_slug();
		if ( empty( $slug ) ) {
			return;
		}

		if ( defined( 'GENISICH_DISABLE_LOGIN_RENAME' ) && GENISICH_DISABLE_LOGIN_RENAME ) {
			return;
		}

		if ( ( function_exists( 'is_multisite' ) && is_multisite() ) || false !== self::get_conflicting_plugin() ) {
			return;
		}

		if ( $this->is_custom_login_request() ) {
			// Anti-caching headers for custom login response.
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			nocache_headers();
			header( 'Cache-Control: no-cache, no-store, must-revalidate, max-age=0' );
			header( 'Pragma: no-cache' );
			header( 'Expires: Wed, 11 Jan 1984 05:00:00 GMT' );
			header( 'X-Robots-Tag: noindex, nofollow' );
			status_header( 200 );

			// Supply the canonical login globals expected by WordPress core.
			global $pagenow;
			$pagenow = 'wp-login.php';

			self::$is_serving_custom_login = true;

			// Serve the real WordPress login screen using WordPress core wp-login.php.
			// This is the sole core file inclusion required by the custom login URL feature.
			require_once ABSPATH . 'wp-login.php';
			exit;
		}
	}

	/**
	 * Block direct requests to wp-login.php when custom slug is enforced.
	 */
	public function block_default_wp_login() {
		if ( defined( 'GENISICH_DISABLE_LOGIN_RENAME' ) && GENISICH_DISABLE_LOGIN_RENAME ) {
			return;
		}

		if ( self::$is_serving_custom_login ) {
			return;
		}

		$slug = self::get_login_slug();
		if ( empty( $slug ) ) {
			return;
		}

		// Two-phase activation: allow default wp-login.php while in PENDING state.
		if ( self::STATUS_PENDING === self::get_status() ) {
			return;
		}

		if ( false !== self::get_conflicting_plugin() ) {
			return;
		}

		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		if ( false !== strpos( $request_uri, 'wp-login.php' ) || false !== strpos( $request_uri, 'wp-register.php' ) ) {
			$this->handle_blocked_request();
		}
	}

	/**
	 * Block unauthenticated entry into /wp-admin/ without leaking custom slug.
	 */
	public function block_wp_admin_redirect() {
		if ( defined( 'GENISICH_DISABLE_LOGIN_RENAME' ) && GENISICH_DISABLE_LOGIN_RENAME ) {
			return;
		}

		$slug = self::get_login_slug();
		if ( empty( $slug ) ) {
			return;
		}

		// Only block wp-admin once slug is in ACTIVE (enforced) state.
		if ( self::STATUS_ACTIVE !== self::get_status() ) {
			return;
		}

		// Logged-in users retain full wp-admin access.
		if ( is_user_logged_in() ) {
			return;
		}

		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$path        = trim( (string) wp_parse_url( $request_uri, PHP_URL_PATH ), '/' );

		// Strip site directory prefix if WordPress is in a subdirectory.
		$site_path = trim( (string) wp_parse_url( site_url(), PHP_URL_PATH ), '/' );
		if ( ! empty( $site_path ) && 0 === strpos( $path, $site_path ) ) {
			$path = trim( (string) substr( $path, strlen( $site_path ) ), '/' );
		}

		if ( 0 !== strpos( $path, 'wp-admin' ) ) {
			return;
		}

		// ALLOWLIST 1: AJAX and form submission endpoints.
		if ( false !== strpos( $path, 'admin-ajax.php' ) || false !== strpos( $path, 'admin-post.php' ) ) {
			return;
		}

		// ALLOWLIST 2: Login screen asset concatenation endpoints.
		if ( false !== strpos( $path, 'load-styles.php' ) || false !== strpos( $path, 'load-scripts.php' ) ) {
			return;
		}

		// ALLOWLIST 3: Static visual assets (CSS, JS, SVG, images, fonts).
		$ext                = strtolower( (string) pathinfo( $path, PATHINFO_EXTENSION ) );
		$allowed_extensions = array( 'css', 'js', 'svg', 'png', 'jpg', 'jpeg', 'gif', 'ico', 'woff', 'woff2', 'ttf', 'eot', 'map' );
		if ( in_array( $ext, $allowed_extensions, true ) ) {
			return;
		}

		// ALLOWLIST 4: Cron jobs.
		if ( defined( 'DOING_CRON' ) && DOING_CRON ) {
			return;
		}

		// ALLOWLIST 5: REST API.
		if ( 0 === strpos( $path, 'wp-json' ) ) {
			return;
		}

		$this->handle_blocked_request();
	}

	/**
	 * Intercept auth_redirect to ensure anonymous visitors are never redirected to the secret slug.
	 */
	public function handle_auth_redirect() {
		$slug = self::get_login_slug();
		if ( ! empty( $slug ) && ! is_user_logged_in() && self::STATUS_ACTIVE === self::get_status() ) {
			$this->handle_blocked_request();
		}
	}

	/**
	 * Handle core admin location redirects (/login, /admin, /dashboard).
	 */
	public function handle_admin_locations() {
		global $wp_rewrite;
		if ( ! ( is_404() && $wp_rewrite && $wp_rewrite->using_permalinks() ) ) {
			return;
		}

		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		$clean_uri   = untrailingslashit( (string) wp_parse_url( $request_uri, PHP_URL_PATH ) );

		$admins = array(
			home_url( 'wp-admin', 'relative' ),
			home_url( 'dashboard', 'relative' ),
			home_url( 'admin', 'relative' ),
			site_url( 'dashboard', 'relative' ),
			site_url( 'admin', 'relative' ),
		);

		if ( in_array( $clean_uri, $admins, true ) ) {
			if ( is_user_logged_in() ) {
				wp_redirect( admin_url() );
				exit;
			}
			$this->handle_blocked_request();
		}

		$logins = array(
			home_url( 'wp-login.php', 'relative' ),
			home_url( 'login.php', 'relative' ),
			home_url( 'login', 'relative' ),
			site_url( 'login', 'relative' ),
		);

		if ( in_array( $clean_uri, $logins, true ) ) {
			if ( self::STATUS_ACTIVE === self::get_status() ) {
				$this->handle_blocked_request();
			} else {
				wp_redirect( wp_login_url() );
				exit;
			}
		}
	}

	/**
	 * Execute configured blocked request action (404, home redirect, or validated custom redirect).
	 */
	public function handle_blocked_request() {
		$behavior = self::get_block_behavior();

		if ( 'home' === $behavior ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}

		if ( 'custom' === $behavior ) {
			$custom    = self::get_custom_redirect();
			$validated = wp_validate_redirect( $custom, home_url( '/' ) );
			wp_safe_redirect( $validated );
			exit;
		}

		// Default behavior: Real 404 response with clean core template loading.
		status_header( 404 );
		nocache_headers();
		header( 'Cache-Control: no-cache, no-store, must-revalidate, max-age=0' );
		header( 'Pragma: no-cache' );
		header( 'Expires: Wed, 11 Jan 1984 05:00:00 GMT' );
		header( 'X-Robots-Tag: noindex, nofollow' );

		global $wp_query;
		if ( ! isset( $wp_query ) || ! is_object( $wp_query ) ) {
			$wp_query = new WP_Query();
		}
		$wp_query->set_404();

		$template = get_404_template();
		if ( ! $template ) {
			$template = get_index_template();
		}

		if ( $template && file_exists( $template ) ) {
			include $template;
		} else {
			wp_die(
				esc_html__( 'Page not found.', 'genioussonu-site-checkup' ),
				esc_html__( '404 Not Found', 'genioussonu-site-checkup' ),
				array( 'response' => 404 )
			);
		}
		exit;
	}

	/**
	 * Transition from PENDING to ACTIVE upon verified login via custom URL.
	 *
	 * @param string  $user_login Username.
	 * @param WP_User $user       User object.
	 */
	public function on_wp_login( $user_login, $user = null ) {
		$slug = self::get_login_slug();
		if ( empty( $slug ) ) {
			return;
		}

		if ( self::STATUS_PENDING === self::get_status() ) {
			if ( self::$is_serving_custom_login || $this->is_custom_login_request() ) {
				update_option( self::STATUS_OPTION, self::STATUS_ACTIVE );
				$this->send_admin_email_notification( 'activated', $slug );

				if ( class_exists( 'GENISICH_Audit_Log' ) ) {
					GENISICH_Audit_Log::log(
						'login_url_rename',
						'activate_enforced',
						null,
						array(
							'slug'   => $slug,
							'status' => self::STATUS_ACTIVE,
						),
						'success',
						sprintf(
							/* translators: %s: custom slug */
							__( 'Custom login URL verified and enforced: /%s/. Default /wp-login.php is now blocked.', 'genioussonu-site-checkup' ),
							$slug
						)
					);
				}
			}
		}
	}

	/**
	 * Rewrite site_url when calling wp-login.php.
	 *
	 * @param string      $url     URL.
	 * @param string      $path    Path.
	 * @param string|null $scheme  Scheme.
	 * @return string
	 */
	public function filter_site_url( $url, $path, $scheme ) {
		return $this->filter_login_path( $url, $path, $scheme );
	}

	/**
	 * Rewrite network_site_url when calling wp-login.php.
	 *
	 * @param string      $url     URL.
	 * @param string      $path    Path.
	 * @param string|null $scheme  Scheme.
	 * @return string
	 */
	public function filter_network_site_url( $url, $path, $scheme ) {
		return $this->filter_login_path( $url, $path, $scheme );
	}

	/**
	 * Core helper to replace wp-login.php with custom slug while preserving query string and scheme.
	 *
	 * @param string      $url    URL.
	 * @param string      $path   Path.
	 * @param string|null $scheme Scheme.
	 * @return string
	 */
	private function filter_login_path( $url, $path, $scheme ) {
		if ( self::$unfiltered_login_url ) {
			return $url;
		}

		$slug = self::get_login_slug();
		if ( empty( $slug ) ) {
			return $url;
		}

		$path_clean      = ltrim( (string) $path, '/' );
		$is_login_path   = ( 'wp-login.php' === $path_clean || 0 === strpos( $path_clean, 'wp-login.php?' ) || 0 === strpos( $path_clean, 'wp-login.php&' ) );
		$is_login_scheme = ( 'login' === $scheme || 'login_post' === $scheme );

		if ( ! $is_login_path && ! $is_login_scheme ) {
			return $url;
		}

		$query = wp_parse_url( $url, PHP_URL_QUERY );

		if ( get_option( 'permalink_structure' ) ) {
			$custom_url = home_url( '/' . user_trailingslashit( $slug ), $scheme );
		} else {
			$custom_url = add_query_arg( $slug, '', home_url( '/', $scheme ) );
		}

		if ( ! empty( $query ) ) {
			$custom_url = add_query_arg( wp_parse_args( $query ), $custom_url );
		}

		return $custom_url;
	}

	/**
	 * Filter login_url.
	 *
	 * @param string $login_url    URL.
	 * @param string $redirect     Redirect target.
	 * @param bool   $force_reauth Force reauth flag.
	 * @return string
	 */
	public function filter_login_url( $login_url, $redirect = '', $force_reauth = false ) {
		if ( self::$unfiltered_login_url ) {
			return $login_url;
		}

		$slug = self::get_login_slug();
		if ( empty( $slug ) ) {
			return $login_url;
		}

		$url = self::get_custom_login_url();
		if ( ! empty( $redirect ) ) {
			$url = add_query_arg( 'redirect_to', urlencode( $redirect ), $url );
		}
		if ( $force_reauth ) {
			$url = add_query_arg( 'reauth', '1', $url );
		}
		return $url;
	}

	/**
	 * Filter logout_url.
	 *
	 * @param string $logout_url URL.
	 * @param string $redirect   Redirect target.
	 * @return string
	 */
	public function filter_logout_url( $logout_url, $redirect = '' ) {
		if ( self::$unfiltered_login_url ) {
			return $logout_url;
		}

		$slug = self::get_login_slug();
		if ( empty( $slug ) ) {
			return $logout_url;
		}

		$url   = add_query_arg( 'action', 'logout', self::get_custom_login_url() );
		$query = wp_parse_url( $logout_url, PHP_URL_QUERY );
		if ( ! empty( $query ) ) {
			parse_str( $query, $args );
			if ( isset( $args['_wpnonce'] ) ) {
				$url = add_query_arg( '_wpnonce', $args['_wpnonce'], $url );
			}
		}
		if ( ! empty( $redirect ) ) {
			$url = add_query_arg( 'redirect_to', urlencode( $redirect ), $url );
		}
		return $url;
	}

	/**
	 * Filter lostpassword_url.
	 *
	 * @param string $lostpassword_url URL.
	 * @param string $redirect         Redirect target.
	 * @return string
	 */
	public function filter_lostpassword_url( $lostpassword_url, $redirect = '' ) {
		if ( self::$unfiltered_login_url ) {
			return $lostpassword_url;
		}

		$slug = self::get_login_slug();
		if ( empty( $slug ) ) {
			return $lostpassword_url;
		}

		$url = add_query_arg( 'action', 'lostpassword', self::get_custom_login_url() );
		if ( ! empty( $redirect ) ) {
			$url = add_query_arg( 'redirect_to', urlencode( $redirect ), $url );
		}
		return $url;
	}

	/**
	 * Filter register_url.
	 *
	 * @param string $register_url URL.
	 * @return string
	 */
	public function filter_register_url( $register_url ) {
		if ( self::$unfiltered_login_url ) {
			return $register_url;
		}

		$slug = self::get_login_slug();
		if ( empty( $slug ) ) {
			return $register_url;
		}

		return add_query_arg( 'action', 'register', self::get_custom_login_url() );
	}

	/**
	 * Filter wp_redirect to ensure login redirects use custom slug.
	 *
	 * @param string $location Destination URL.
	 * @param int    $status   HTTP status.
	 * @return string
	 */
	public function filter_redirect( $location, $status ) {
		if ( self::$unfiltered_login_url ) {
			return $location;
		}

		$slug = self::get_login_slug();
		if ( empty( $slug ) ) {
			return $location;
		}

		// Prevent leaking custom slug on anonymous wp-admin redirects.
		$req_uri = isset( $_SERVER['REQUEST_URI'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '';
		if ( ! is_user_logged_in() && false !== strpos( $req_uri, 'wp-admin' ) && false !== strpos( $location, $slug ) ) {
			$behavior = self::get_block_behavior();
			if ( 'home' === $behavior ) {
				return home_url( '/' );
			}
			if ( 'custom' === $behavior ) {
				$custom = self::get_custom_redirect();
				return wp_validate_redirect( $custom, home_url( '/' ) );
			}
			$this->handle_blocked_request();
		}

		if ( false !== strpos( $location, 'wp-login.php' ) ) {
			$location = preg_replace( '#/wp-login\.php(\?|$)#', '/' . user_trailingslashit( $slug ) . '$1', $location );
		}

		return $location;
	}

	/**
	 * Filter password reset email message to use custom slug.
	 *
	 * @param string $message    Email message.
	 * @param string $key        Reset key.
	 * @param string $user_login Username.
	 * @param array  $user_data  User data.
	 * @return string
	 */
	public function filter_password_reset_email( $message, $key, $user_login, $user_data ) {
		$slug = self::get_login_slug();
		if ( ! empty( $slug ) ) {
			$message = str_replace( 'wp-login.php', user_trailingslashit( $slug ), $message );
		}
		return $message;
	}

	/**
	 * Filter new user notification email.
	 *
	 * @param array   $wp_new_user_notification_email Email params.
	 * @param WP_User $user                           User object.
	 * @param string  $blogname                       Blog name.
	 * @return array
	 */
	public function filter_new_user_email( $wp_new_user_notification_email, $user, $blogname ) {
		$slug = self::get_login_slug();
		if ( ! empty( $slug ) && isset( $wp_new_user_notification_email['message'] ) ) {
			$wp_new_user_notification_email['message'] = str_replace( 'wp-login.php', user_trailingslashit( $slug ), $wp_new_user_notification_email['message'] );
		}
		return $wp_new_user_notification_email;
	}

	/**
	 * Filter user privacy request action email.
	 *
	 * @param string $content    Email content.
	 * @param array  $email_data Data.
	 * @return string
	 */
	public function filter_privacy_request_email( $content, $email_data ) {
		$slug = self::get_login_slug();
		if ( ! empty( $slug ) ) {
			$content = str_replace( 'wp-login.php', user_trailingslashit( $slug ), $content );
		}
		return $content;
	}

	/**
	 * Send administrative email notification when custom login URL is configured or activated.
	 *
	 * @param string $type Event type ('created', 'activated', 'reverted').
	 * @param string $slug Slug value.
	 */
	public function send_admin_email_notification( $type, $slug ) {
		$admin_email = get_option( 'admin_email' );
		if ( empty( $admin_email ) || ! is_email( $admin_email ) ) {
			return;
		}

		$site_name = get_bloginfo( 'name' );
		$login_url = self::get_custom_login_url();

		if ( 'created' === $type ) {
			$subject = sprintf( '[%s] New Custom Login URL Configured (Pending Verification)', $site_name );
			$body    = sprintf(
				"Hello,\n\nA new custom login URL has been configured for %s:\n%s\n\nSTATUS: PENDING VERIFICATION\nBoth your new and old login URLs will remain functional until an administrator successfully logs in via the new URL.\n\nEMERGENCY RECOVERY SAFEGUARD:\nIf you ever lose access to this URL, you can instantly restore standard /wp-login.php by adding this line to your wp-config.php file via SSH or FTP:\ndefine( 'GENISICH_DISABLE_LOGIN_RENAME', true );\n\nRegards,\nGeniousSonu Site Checkup",
				$site_name,
				$login_url
			);
		} elseif ( 'activated' === $type ) {
			$subject = sprintf( '[%s] Custom Login URL Protection is Now ACTIVE', $site_name );
			$body    = sprintf(
				"Hello,\n\nA successful login was verified through your new custom login URL for %s:\n%s\n\nSTATUS: ACTIVE & ENFORCED\nStandard /wp-login.php and anonymous /wp-admin/ access is now blocked according to your configured security policy.\n\nEMERGENCY RECOVERY:\ndefine( 'GENISICH_DISABLE_LOGIN_RENAME', true );\n\nRegards,\nGeniousSonu Site Checkup",
				$site_name,
				$login_url
			);
		} else {
			$subject = sprintf( '[%s] Login URL Reverted to Standard Default', $site_name );
			$body    = sprintf(
				"Hello,\n\nThe custom login URL for %s has been disabled. The standard WordPress login URL (/wp-login.php) has been restored.\n\nRegards,\nGeniousSonu Site Checkup",
				$site_name
			);
		}

		wp_mail( $admin_email, $subject, $body );
	}

	/**
	 * Sanitize and validate desired slug against reserved words, length, and collisions.
	 *
	 * @param string $slug Slug input.
	 * @return string|WP_Error Validated slug or error.
	 */
	public static function validate_slug( $slug ) {
		$raw_trimmed = trim( (string) $slug );
		if ( empty( $raw_trimmed ) ) {
			return new WP_Error( 'empty_slug', __( 'Login URL slug cannot be empty.', 'genioussonu-site-checkup' ) );
		}

		if ( ! preg_match( '/^[a-zA-Z0-9_-]+$/', $raw_trimmed ) ) {
			return new WP_Error( 'invalid_charset', __( 'Login URL slug may only contain alphanumeric characters, dashes, and underscores.', 'genioussonu-site-checkup' ) );
		}

		$clean_slug = sanitize_title( $raw_trimmed );

		if ( empty( $clean_slug ) ) {
			return new WP_Error( 'empty_slug', __( 'Login URL slug cannot be empty.', 'genioussonu-site-checkup' ) );
		}

		$length = strlen( $clean_slug );
		if ( $length < 3 || $length > 64 ) {
			return new WP_Error( 'invalid_length', __( 'Login URL slug must be between 3 and 64 characters long.', 'genioussonu-site-checkup' ) );
		}

		$reserved = array(
			'admin',
			'wp-admin',
			'login',
			'wp-login',
			'wp-login.php',
			'dashboard',
			'wp-json',
			'feed',
			'comments',
			'wp-content',
			'wp-includes',
			'robots',
			'robots.txt',
			'sitemap',
			'sitemap.xml',
			'xmlrpc',
			'xmlrpc.php',
			'index',
			'index.php',
			'readme.html',
			'license.txt',
		);
		if ( in_array( $clean_slug, $reserved, true ) ) {
			return new WP_Error( 'reserved_slug', __( 'This slug is reserved by WordPress core and cannot be used.', 'genioussonu-site-checkup' ) );
		}

		$page = get_page_by_path( $clean_slug );
		if ( $page ) {
			return new WP_Error( 'collision_page', __( 'This slug collides with an existing WordPress page or post.', 'genioussonu-site-checkup' ) );
		}

		if ( post_type_exists( $clean_slug ) || taxonomy_exists( $clean_slug ) ) {
			return new WP_Error( 'collision_post_type', __( 'This slug collides with a registered post type or taxonomy.', 'genioussonu-site-checkup' ) );
		}

		global $wp_rewrite;
		if ( $wp_rewrite && ! empty( $wp_rewrite->author_base ) && $clean_slug === $wp_rewrite->author_base ) {
			return new WP_Error( 'collision_author_base', __( 'This slug collides with the WordPress author archive base.', 'genioussonu-site-checkup' ) );
		}

		if ( file_exists( ABSPATH . $clean_slug ) || file_exists( ABSPATH . $clean_slug . '.php' ) || is_dir( ABSPATH . $clean_slug ) ) {
			return new WP_Error( 'collision_file', __( 'This slug collides with an existing file or directory on the server.', 'genioussonu-site-checkup' ) );
		}

		return $clean_slug;
	}

	/**
	 * Configure custom login URL with two-phase pending activation.
	 *
	 * @param string $new_slug        Desired slug.
	 * @param string $confirm         Confirmation string ('CHANGE').
	 * @param string $block_behavior  Blocked request behavior ('404', 'home', 'custom').
	 * @param string $custom_redirect Custom redirect destination URL.
	 * @return array
	 */
	public static function set_login_slug( $new_slug, $confirm, $block_behavior = '404', $custom_redirect = '' ) {
		if ( 'CHANGE' !== trim( $confirm ) ) {
			return array(
				'success' => false,
				'message' => __( 'Confirmation token mismatch. You must type "CHANGE" to confirm altering the login URL.', 'genioussonu-site-checkup' ),
			);
		}

		if ( function_exists( 'is_multisite' ) && is_multisite() ) {
			return array(
				'success' => false,
				'message' => __( 'The custom login URL feature is disabled on WordPress Multisite networks to prevent network-wide lockouts.', 'genioussonu-site-checkup' ),
			);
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

		if ( empty( $new_slug ) ) {
			return self::disable_login_rename();
		}

		$validated_slug = self::validate_slug( $new_slug );
		if ( is_wp_error( $validated_slug ) ) {
			return array(
				'success' => false,
				'message' => $validated_slug->get_error_message(),
			);
		}

		if ( ! in_array( $block_behavior, array( '404', 'home', 'custom' ), true ) ) {
			$block_behavior = '404';
		}

		if ( 'custom' === $block_behavior ) {
			$custom_redirect = esc_url_raw( $custom_redirect );
			$validated       = wp_validate_redirect( $custom_redirect, '' );
			if ( empty( $validated ) ) {
				return array(
					'success' => false,
					'message' => __( 'Custom blocked redirect URL must be a valid internal URL within the same domain (open redirects forbidden).', 'genioussonu-site-checkup' ),
				);
			}
		} else {
			$custom_redirect = '';
		}

		update_option( self::SLUG_OPTION, $validated_slug );
		update_option( self::STATUS_OPTION, self::STATUS_PENDING );
		update_option( self::BLOCK_BEHAVIOR_OPTION, $block_behavior );
		update_option( self::CUSTOM_REDIRECT_OPTION, $custom_redirect );

		$login_url = self::get_custom_login_url();
		$instance  = self::get_instance();
		$instance->send_admin_email_notification( 'created', $validated_slug );

		return array(
			'success'         => true,
			'slug'            => $validated_slug,
			'status'          => self::STATUS_PENDING,
			'login_url'       => $login_url,
			'block_behavior'  => $block_behavior,
			'custom_redirect' => $custom_redirect,
			'message'         => sprintf(
				/* translators: %s: new login URL */
				__( 'Login URL set to: %s. State is PENDING verification: both old and new URLs work until you test login via the new URL. Emergency recovery: define("GENISICH_DISABLE_LOGIN_RENAME", true); in wp-config.php.', 'genioussonu-site-checkup' ),
				$login_url
			),
		);
	}

	/**
	 * Disable the custom login URL and revert to default /wp-login.php.
	 *
	 * @return array
	 */
	public static function disable_login_rename() {
		$old_slug = get_option( self::SLUG_OPTION, '' );

		delete_option( self::SLUG_OPTION );
		delete_option( self::STATUS_OPTION );
		delete_option( self::BLOCK_BEHAVIOR_OPTION );
		delete_option( self::CUSTOM_REDIRECT_OPTION );

		if ( ! empty( $old_slug ) ) {
			$instance = self::get_instance();
			$instance->send_admin_email_notification( 'reverted', $old_slug );
		}

		return array(
			'success' => true,
			'message' => __( 'Custom login URL disabled. Default /wp-login.php restored immediately.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * Run full 6-point verification probe suite.
	 *
	 * @return array
	 */
	public static function run_probes() {
		$slug   = self::get_login_slug();
		$status = self::get_status();

		if ( empty( $slug ) || self::STATUS_DISABLED === $status ) {
			return array(
				'verified' => false,
				'status'   => 'disabled',
				'message'  => __( 'Login URL rename is not configured.', 'genioussonu-site-checkup' ),
				'probes'   => array(),
			);
		}

		$probes     = array();
		$all_passed = true;

		// Probe 1: Anonymous GET to custom URL returns 200 with login form.
		$custom_url      = self::get_custom_login_url();
		$res1            = wp_remote_get( $custom_url, array( 'timeout' => 8, 'sslverify' => false, 'redirection' => 0 ) );
		$code1           = is_wp_error( $res1 ) ? 0 : wp_remote_retrieve_response_code( $res1 );
		$body1           = is_wp_error( $res1 ) ? '' : wp_remote_retrieve_body( $res1 );
		$has_form        = ( false !== strpos( $body1, 'id="loginform"' ) || false !== strpos( $body1, 'name="log"' ) );
		$has_slug_action = ( false !== strpos( $body1, $slug ) );
		$probe1_ok       = ( 200 === $code1 && $has_form );
		$probes['custom_url'] = array(
			'label'   => __( 'Custom Login URL', 'genioussonu-site-checkup' ),
			'url'     => $custom_url,
			'status'  => $code1,
			'passed'  => $probe1_ok,
			'details' => $probe1_ok ? __( 'HTTP 200 with valid WordPress login form', 'genioussonu-site-checkup' ) : ( is_wp_error( $res1 ) ? $res1->get_error_message() : sprintf( __( 'HTTP %d (form: %s)', 'genioussonu-site-checkup' ), $code1, $has_form ? 'yes' : 'no' ) ),
		);
		if ( ! $probe1_ok ) {
			$all_passed = false;
		}

		// Probe 2: Assets return 200.
		$asset_url = admin_url( 'load-styles.php?c=0&dir=ltr&load%5Bchunk_0%5D=dashicons,buttons,forms,login&ver=7.1.4' );
		$res2      = wp_remote_get( $asset_url, array( 'timeout' => 8, 'sslverify' => false ) );
		$code2     = is_wp_error( $res2 ) ? 0 : wp_remote_retrieve_response_code( $res2 );
		$probe2_ok = ( 200 === $code2 );
		$probes['assets'] = array(
			'label'   => __( 'Login Styles & Scripts Assets', 'genioussonu-site-checkup' ),
			'url'     => $asset_url,
			'status'  => $code2,
			'passed'  => $probe2_ok,
			'details' => $probe2_ok ? __( 'Login assets load cleanly with HTTP 200', 'genioussonu-site-checkup' ) : sprintf( __( 'Asset load failed (HTTP %d)', 'genioussonu-site-checkup' ), $code2 ),
		);
		if ( ! $probe2_ok ) {
			$all_passed = false;
		}

		// Probe 3: Default /wp-login.php blocked as configured.
		$default_login_url = self::get_unfiltered_login_url();
		$res3              = wp_remote_get( $default_login_url, array( 'timeout' => 8, 'sslverify' => false, 'redirection' => 0 ) );
		$code3             = is_wp_error( $res3 ) ? 0 : wp_remote_retrieve_response_code( $res3 );
		if ( self::STATUS_PENDING === $status ) {
			$probe3_ok  = ( 200 === $code3 );
			$probe3_msg = __( 'Default URL functional during pending transition phase', 'genioussonu-site-checkup' );
		} else {
			$behavior = self::get_block_behavior();
			if ( 'home' === $behavior || 'custom' === $behavior ) {
				$probe3_ok = in_array( $code3, array( 301, 302, 404 ), true );
			} else {
				$probe3_ok = ( 404 === $code3 );
			}
			$probe3_msg = $probe3_ok ? sprintf( __( 'Direct /wp-login.php blocked (HTTP %d as configured)', 'genioussonu-site-checkup' ), $code3 ) : sprintf( __( 'Direct /wp-login.php not blocked (HTTP %d)', 'genioussonu-site-checkup' ), $code3 );
		}
		$probes['default_login'] = array(
			'label'   => __( 'Default /wp-login.php Access', 'genioussonu-site-checkup' ),
			'url'     => $default_login_url,
			'status'  => $code3,
			'passed'  => $probe3_ok,
			'details' => $probe3_msg,
		);
		if ( ! $probe3_ok ) {
			$all_passed = false;
		}

		// Probe 4: Anonymous /wp-admin/ access does not leak slug.
		$admin_url  = admin_url();
		$res4       = wp_remote_get( $admin_url, array( 'timeout' => 8, 'sslverify' => false, 'redirection' => 0 ) );
		$code4      = is_wp_error( $res4 ) ? 0 : wp_remote_retrieve_response_code( $res4 );
		$location4  = is_wp_error( $res4 ) ? '' : (string) wp_remote_retrieve_header( $res4, 'location' );
		$leaks_slug = ( ! empty( $location4 ) && false !== strpos( $location4, $slug ) );
		$probe4_ok  = ! $leaks_slug;
		$probes['admin_protection'] = array(
			'label'   => __( 'Anonymous /wp-admin/ Protection', 'genioussonu-site-checkup' ),
			'url'     => $admin_url,
			'status'  => $code4,
			'passed'  => $probe4_ok,
			'details' => $probe4_ok ? __( 'No custom slug leakage in headers', 'genioussonu-site-checkup' ) : __( 'Slug leaked in Location header!', 'genioussonu-site-checkup' ),
		);
		if ( ! $probe4_ok ) {
			$all_passed = false;
		}

		// Probe 5: Anonymous admin-ajax.php works.
		$ajax_url  = admin_url( 'admin-ajax.php' );
		$res5      = wp_remote_get( $ajax_url, array( 'timeout' => 8, 'sslverify' => false ) );
		$code5     = is_wp_error( $res5 ) ? 0 : wp_remote_retrieve_response_code( $res5 );
		$probe5_ok = in_array( $code5, array( 200, 400 ), true );
		$probes['admin_ajax'] = array(
			'label'   => __( 'Anonymous admin-ajax.php', 'genioussonu-site-checkup' ),
			'url'     => $ajax_url,
			'status'  => $code5,
			'passed'  => $probe5_ok,
			'details' => $probe5_ok ? __( 'admin-ajax.php accessible for frontend scripts', 'genioussonu-site-checkup' ) : sprintf( __( 'admin-ajax.php inaccessible (HTTP %d)', 'genioussonu-site-checkup' ), $code5 ),
		);
		if ( ! $probe5_ok ) {
			$all_passed = false;
		}

		// Probe 6: Lost password URL loads via new slug.
		$lostpw_url     = wp_lostpassword_url();
		$res6           = wp_remote_get( $lostpw_url, array( 'timeout' => 8, 'sslverify' => false ) );
		$code6          = is_wp_error( $res6 ) ? 0 : wp_remote_retrieve_response_code( $res6 );
		$body6          = is_wp_error( $res6 ) ? '' : wp_remote_retrieve_body( $res6 );
		$has_user_login = ( false !== strpos( $body6, 'user_login' ) );
		$probe6_ok      = ( 200 === $code6 && $has_user_login );
		$probes['lost_password'] = array(
			'label'   => __( 'Lost Password Screen', 'genioussonu-site-checkup' ),
			'url'     => $lostpw_url,
			'status'  => $code6,
			'passed'  => $probe6_ok,
			'details' => $probe6_ok ? __( 'Lost password screen rendered via custom URL', 'genioussonu-site-checkup' ) : sprintf( __( 'Lost password screen failed (HTTP %d)', 'genioussonu-site-checkup' ), $code6 ),
		);
		if ( ! $probe6_ok ) {
			$all_passed = false;
		}

		return array(
			'verified' => $all_passed,
			'status'   => $all_passed ? ( self::STATUS_ACTIVE === $status ? 'done' : 'pending' ) : 'applied_unverified',
			'message'  => $all_passed ? ( self::STATUS_ACTIVE === $status ? sprintf( __( 'Verified live: Custom login /%s/ is active and all security probes passed.', 'genioussonu-site-checkup' ), $slug ) : sprintf( __( 'Probes passed: Custom login /%s/ is pending user verification login.', 'genioussonu-site-checkup' ), $slug ) ) : __( 'One or more live verification probes failed.', 'genioussonu-site-checkup' ),
			'probes'   => $probes,
		);
	}
}
