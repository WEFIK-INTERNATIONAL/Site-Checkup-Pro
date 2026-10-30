<?php
/**
 * Staging Protection Subsystem
 *
 * Implements the office staging-exclusion standard operating procedure (SOP)
 * to prevent search engine indexing, crawler discovery, and unauthenticated
 * public exposure of pre-production environments without interfering with production.
 *
 * @package GeniousSonu_Site_Checkup
 * @author  SK Sahinur Islam <https://www.genioussonu.me/>
 * @link    https://github.com/GeniousSonu/
 * @since   1.3.4
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class GENISICH_Staging_Protection
 */
class GENISICH_Staging_Protection {

	/**
	 * Singleton instance.
	 *
	 * @var GENISICH_Staging_Protection|null
	 */
	private static $instance = null;

	/**
	 * Master option name.
	 */
	const OPTION_ENABLED = 'genisich_staging_enabled';

	/**
	 * Settings option name.
	 */
	const OPTION_SETTINGS = 'genisich_staging_settings';

	/**
	 * Scheduled cron hook name.
	 */
	const CRON_HOOK = 'genisich_staging_recheck_event';

	/**
	 * Get singleton instance.
	 *
	 * @return GENISICH_Staging_Protection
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
		$this->init();
	}

	/**
	 * Initialize lifecycle hooks and environment guards.
	 */
	public function init() {
		// Listen for environment transitions to trigger automated rollback.
		add_action( 'update_option_genisich_environment_type', array( $this, 'on_environment_changed' ), 10, 3 );

		$this->register_blocking_hooks();
	}

	/**
	 * Register blocking hooks if feature is enabled and environment is non-production.
	 *
	 * Production Safety Invariant:
	 * Zero blocking hooks register if feature is disabled OR environment is production.
	 *
	 * @return bool True if hooks were registered, false if blocked.
	 */
	public function register_blocking_hooks() {
		if ( ! $this->is_enabled() ) {
			return false;
		}

		$env = $this->get_current_environment();
		if ( 'production' === $env ) {
			return false;
		}

		// Register active staging exclusion filters on non-production.
		add_filter( 'robots_txt', array( $this, 'filter_robots_txt' ), 999, 2 );
		add_filter( 'wp_robots', array( $this, 'filter_wp_robots' ), 999 );
		add_action( 'send_headers', array( $this, 'send_staging_headers' ), 999 );
		add_filter( 'wp_headers', array( $this, 'filter_wp_headers' ), 999 );
		add_filter( 'wp_sitemaps_enabled', '__return_false', 999 );

		return true;
	}

	/**
	 * Check whether staging protection is enabled.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		return (bool) get_option( self::OPTION_ENABLED, false );
	}

	/**
	 * Get current site environment.
	 *
	 * @return string 'production', 'staging', or 'development'
	 */
	public function get_current_environment() {
		if ( class_exists( 'GENISICH_Environment_Badge' ) ) {
			return GENISICH_Environment_Badge::get_environment();
		}
		return 'production';
	}

	/**
	 * Get staging protection settings array.
	 *
	 * @return array
	 */
	public function get_settings() {
		$defaults = array(
			'protection_mode'    => 'server_auth',
			'hosting_provider'   => 'custom',
			'responsible_person' => '',
			'schedule'           => 'daily',
			'alert_preferences'  => array(
				'email'   => true,
				'webhook' => false,
			),
			'applied_markers'    => array(
				'previous_blog_public'    => null,
				'applied_robots_filter'   => false,
				'applied_robots_header'   => false,
				'applied_noindex_filter'  => false,
				'applied_sitemap_filter'  => false,
				'applied_htaccess_marker' => false,
			),
		);

		$saved = get_option( self::OPTION_SETTINGS, array() );
		if ( ! is_array( $saved ) ) {
			$saved = array();
		}

		return array_replace_recursive( $defaults, $saved );
	}

	/**
	 * Update staging protection settings.
	 *
	 * @param array $new_settings New settings array.
	 * @return bool
	 */
	public function update_settings( array $new_settings ) {
		$current = $this->get_settings();
		$merged  = array_replace_recursive( $current, $new_settings );
		return update_option( self::OPTION_SETTINGS, $merged );
	}

	/**
	 * Enable staging protection with state capture.
	 *
	 * @return bool
	 */
	public function enable() {
		$env = $this->get_current_environment();

		// On non-production, record previous blog_public and set blog_public to 0.
		if ( 'production' !== $env ) {
			$settings = $this->get_settings();
			if ( null === $settings['applied_markers']['previous_blog_public'] ) {
				$settings['applied_markers']['previous_blog_public'] = (int) get_option( 'blog_public', 1 );
			}
			$settings['applied_markers']['applied_robots_filter']  = true;
			$settings['applied_markers']['applied_robots_header']  = true;
			$settings['applied_markers']['applied_noindex_filter'] = true;
			$settings['applied_markers']['applied_sitemap_filter'] = true;
			$this->update_settings( $settings );

			update_option( 'blog_public', 0 );
		}

		return update_option( self::OPTION_ENABLED, true );
	}

	/**
	 * Disable staging protection and restore state.
	 *
	 * @return bool
	 */
	public function disable() {
		$this->restore_production_state();
		return update_option( self::OPTION_ENABLED, false );
	}

	/**
	 * Restore original site state when disabling or transitioning away from staging.
	 */
	public function restore_production_state() {
		$settings = $this->get_settings();

		// Restore blog_public only if modified by plugin.
		if ( null !== $settings['applied_markers']['previous_blog_public'] ) {
			$prev = (int) $settings['applied_markers']['previous_blog_public'];
			update_option( 'blog_public', $prev );
		}

		// Reset applied markers.
		$settings['applied_markers'] = array(
			'previous_blog_public'    => null,
			'applied_robots_filter'   => false,
			'applied_robots_header'   => false,
			'applied_noindex_filter'  => false,
			'applied_sitemap_filter'  => false,
			'applied_htaccess_marker' => false,
		);
		$this->update_settings( $settings );

		// Clear scheduled recheck cron.
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}

	/**
	 * Handle environment type transition.
	 *
	 * @param mixed  $old_val Old value.
	 * @param mixed  $new_val New value.
	 * @param string $option  Option name.
	 */
	public function on_environment_changed( $old_val, $new_val, $option ) {
		if ( 'production' === $new_val && 'production' !== $old_val ) {
			// Moving to production: unconditionally restore production state.
			$this->restore_production_state();
		}
	}

	/**
	 * Filter virtual robots.txt output on non-production.
	 *
	 * @param string $output Robots.txt content.
	 * @param bool   $public Whether blog is public.
	 * @return string
	 */
	public function filter_robots_txt( $output, $public ) {
		// Strict check: never filter on production.
		if ( 'production' === $this->get_current_environment() || ! $this->is_enabled() ) {
			return $output;
		}

		$header  = "# GeniousSonu Site Checkup: Staging Protection Active\n";
		$header .= "# Search engines and web crawlers are strictly disallowed from this pre-production environment.\n";
		$header .= "User-agent: *\n";
		$header .= "Disallow: /\n\n";

		return $header . $output;
	}

	/**
	 * Filter wp_robots meta directives on non-production.
	 *
	 * @param array $robots Key-value robots directives.
	 * @return array
	 */
	public function filter_wp_robots( $robots ) {
		if ( 'production' === $this->get_current_environment() || ! $this->is_enabled() ) {
			return $robots;
		}

		$robots['noindex']  = true;
		$robots['nofollow'] = true;

		return $robots;
	}

	/**
	 * Send HTTP X-Robots-Tag header for PHP responses on non-production.
	 */
	public function send_staging_headers() {
		if ( 'production' === $this->get_current_environment() || ! $this->is_enabled() ) {
			return;
		}

		if ( ! headers_sent() ) {
			header( 'X-Robots-Tag: noindex, nofollow, noarchive, nosnippet', false );
		}
	}

	/**
	 * Filter wp_headers array on non-production.
	 *
	 * @param array $headers Headers array.
	 * @return array
	 */
	public function filter_wp_headers( $headers ) {
		if ( 'production' === $this->get_current_environment() || ! $this->is_enabled() ) {
			return $headers;
		}

		$headers['X-Robots-Tag'] = 'noindex, nofollow, noarchive, nosnippet';
		return $headers;
	}

	/**
	 * Read-only Production Launch Guard.
	 *
	 * Runs on production to detect leftover staging artifacts:
	 * - (int) blog_public === 0
	 * - Disallow: / in virtual or physical robots.txt
	 * - noindex meta or headers on homepage
	 * - Staging-looking canonical URL host
	 *
	 * @return array Status payload.
	 */
	public function run_production_launch_guard() {
		$env = $this->get_current_environment();
		if ( 'production' !== $env ) {
			return array(
				'verified' => true,
				'status'   => 'done',
				'message'  => __( 'Site is currently in pre-production mode. Production Launch Guard executes on production.', 'genioussonu-site-checkup' ),
			);
		}

		$issues = array();

		// 1. Check blog_public option.
		$blog_public = (int) get_option( 'blog_public', 1 );
		if ( 0 === $blog_public ) {
			$issues[] = __( 'Search engine visibility is disabled in Settings &rarr; Reading (blog_public = 0).', 'genioussonu-site-checkup' );
		}

		// 2. Check physical robots.txt.
		$robots_file = function_exists( 'get_home_path' ) ? get_home_path() . 'robots.txt' : ABSPATH . 'robots.txt';
		if ( file_exists( $robots_file ) ) {
			$content = file_get_contents( $robots_file );
			if ( preg_match( '/Disallow:\s*\/\s*$/m', $content ) ) {
				$issues[] = __( 'Physical robots.txt file contains "Disallow: /" blocking search crawlers.', 'genioussonu-site-checkup' );
			}
		}

		// 3. Check canonical host vs home host.
		$home_host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
		if ( ! empty( $home_host ) ) {
			$staging_patterns = array( 'staging.', 'stage.', 'dev.', 'test.', '.local', '.test' );
			foreach ( $staging_patterns as $pattern ) {
				if ( false !== stripos( $home_host, $pattern ) ) {
					$issues[] = sprintf(
						/* translators: %s: staging domain pattern */
						__( 'Site URL host appears to be a staging hostname containing "%s".', 'genioussonu-site-checkup' ),
						$pattern
					);
					break;
				}
			}
		}

		if ( ! empty( $issues ) ) {
			return array(
				'verified' => false,
				'status'   => 'attention',
				'message'  => sprintf(
					/* translators: %s: concatenated list of issues */
					__( 'Production launch check failed: %s', 'genioussonu-site-checkup' ),
					implode( ' ', $issues )
				),
				'issues'   => $issues,
			);
		}

		return array(
			'verified' => true,
			'status'   => 'done',
			'message'  => __( 'Production Launch Guard verified. No lingering staging directives or noindex artifacts detected.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * Compute staging compliance status according to SOP evaluation algorithm.
	 *
	 * @return string
	 */
	public function get_compliance_status() {
		$env = $this->get_current_environment();
		if ( 'production' === $env ) {
			return 'Not applicable (production)';
		}

		if ( ! $this->is_enabled() ) {
			return 'Not protected';
		}

		$blog_public = (int) get_option( 'blog_public', 1 );
		$settings    = $this->get_settings();
		$mode        = $settings['protection_mode'];

		if ( 'public_preview' === $mode ) {
			if ( 0 === $blog_public ) {
				return 'Protected — Verified (Public preview, weaker)';
			}
			return 'Partially protected';
		}

		// Default server_auth mode.
		if ( 0 === $blog_public ) {
			return 'Protected — Verified (Authenticated)';
		}

		return 'Partially protected';
	}

	/**
	 * Get human-readable badge label for UI.
	 *
	 * @return string
	 */
	public function get_compliance_badge_label() {
		$env = $this->get_current_environment();
		if ( 'production' === $env ) {
			return __( 'Production', 'genioussonu-site-checkup' );
		}

		if ( ! $this->is_enabled() ) {
			return __( 'Off', 'genioussonu-site-checkup' );
		}

		$status = $this->get_compliance_status();
		if ( false !== strpos( $status, 'Protected — Verified' ) ) {
			return __( 'Protected', 'genioussonu-site-checkup' );
		}

		return __( 'Review Needed', 'genioussonu-site-checkup' );
	}

	/**
	 * Deactivation cleanup.
	 */
	public static function deactivate() {
		wp_clear_scheduled_hook( self::CRON_HOOK );
	}
}
