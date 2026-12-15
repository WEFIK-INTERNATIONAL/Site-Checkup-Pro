<?php
/**
* Admin Notice Inbox & Focus Mode Declutter
 *
 * Buffers admin notices with strict wp_kses_post() sanitization, prevents stored XSS,
 * protects core update/security notices from dismissal, and declutters dashboard widgets.
 *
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
 * Class GENISICH_Notice_Inbox
 */
class GENISICH_Notice_Inbox {

	/**
	 * Singleton instance.
	 *
	 * @var GENISICH_Notice_Inbox|null
	 */
	private static $instance = null;

	/**
	 * Captured notices buffer.
	 *
	 * @var array
	 */
	private $captured_notices = array();

	/**
	 * Get singleton instance.
	 *
	 * @return GENISICH_Notice_Inbox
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
		// 1. Dashboard widget declutter at late priority 999 (default OFF).
		add_action( 'wp_dashboard_setup', array( $this, 'declutter_dashboard_widgets' ), 999 );

		// 2. Buffer notices if Focus Mode is active (default OFF; scoped to plugin screens unless sitewide explicitly enabled).
		add_action( 'current_screen', array( $this, 'maybe_hook_notice_buffer' ) );
	}

	/**
	 * Attach notice buffering only when scoped to plugin screens or explicitly enabled site-wide.
	 *
	 * @param WP_Screen|null $screen Current admin screen.
	 */
	public function maybe_hook_notice_buffer( $screen = null ) {
		if ( ! is_admin() || ! get_option( 'genisich_focus_mode', false ) ) {
			return;
		}

		$is_plugin_screen = false;
		if ( $screen && ! empty( $screen->id ) ) {
			$is_plugin_screen = ( false !== strpos( $screen->id, 'genioussonu-site-checkup' ) || false !== strpos( $screen->id, 'genisich' ) );
		}

		$is_sitewide = (bool) get_option( 'genisich_focus_mode_sitewide', false );

		if ( $is_plugin_screen || $is_sitewide ) {
			add_action( 'admin_notices', array( $this, 'start_notice_buffer' ), -9999 );
			add_action( 'all_admin_notices', array( $this, 'start_notice_buffer' ), -9999 );
			add_action( 'admin_notices', array( $this, 'end_notice_buffer' ), 9999 );
			add_action( 'all_admin_notices', array( $this, 'end_notice_buffer' ), 9999 );
		}
	}

	/**
	 * Declutter standard WordPress dashboard widgets at late priority.
	 */
	public function declutter_dashboard_widgets() {
		if ( ! get_option( 'genisich_declutter_dashboard', false ) ) {
			return;
		}

		// Cosmetic and promotional widgets
		remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );   // WordPress Events and News
		remove_meta_box( 'dashboard_quick_press', 'dashboard', 'side' ); // Quick Draft
		remove_action( 'welcome_panel', 'wp_welcome_panel' );            // Welcome Panel
	}

	/**
	 * Start output buffer for notices.
	 */
	public function start_notice_buffer() {
		ob_start();
	}

	/**
	 * End output buffer, sanitize HTML via wp_kses_post, and filter dismissed notices.
	 */
	public function end_notice_buffer() {
		$raw_html = ob_get_clean();
		if ( empty( trim( $raw_html ) ) ) {
			return;
		}

		// Remove embedded third-party styles to avoid raw CSS leaks and unqueued styles.
		$clean_html = preg_replace( '#<style\b[^>]*>.*?</style>#is', '', $raw_html );

		// Completely remove any <script>...</script> tags AND their inner JavaScript code
		// so that executable JS does not leak as raw plain text on the admin screen.
		$clean_html = preg_replace( '#<script\b[^>]*>(.*?)</script>#is', '', $clean_html );

		// Sanitize all captured notice HTML before storage or display.
		$safe_html = wp_kses_post( $clean_html );

		$dismissed = get_option( 'genisich_dismissed_notices', array() );
		if ( ! is_array( $dismissed ) ) {
			$dismissed = array();
		}

		// Hard allowlist: Core updates and security notices must NEVER be suppressed!
		$is_core_update = (
			false !== strpos( $safe_html, 'update-nag' ) ||
			false !== strpos( $safe_html, 'php-update-nag' ) ||
			false !== strpos( $safe_html, 'wp-core-' ) ||
			( false !== strpos( $safe_html, 'WordPress' ) && false !== strpos( $safe_html, 'update' ) )
		);

		$is_security_notice = (
			false !== stripos( $safe_html, 'security' ) ||
			false !== stripos( $safe_html, 'vulnerabilit' ) ||
			false !== stripos( $safe_html, 'malware' ) ||
			false !== stripos( $safe_html, 'critical' ) ||
			false !== stripos( $safe_html, 'exploit' ) ||
			false !== stripos( $safe_html, 'breach' ) ||
			false !== stripos( $safe_html, 'firewall' )
		);

		$is_site_checkup = (
			false !== strpos( $safe_html, 'genioussonu-site-checkup' ) ||
			false !== strpos( $safe_html, 'genisich' )
		);

		if ( $is_core_update || $is_security_notice || $is_site_checkup ) {
			// Always echo protected notices directly!
			echo $safe_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			return;
		}

		$notice_hash = hash( 'sha256', wp_strip_all_tags( $safe_html ) );

		if ( in_array( $notice_hash, $dismissed, true ) ) {
			// Suppress dismissed notice.
			return;
		}

		// Otherwise, display the sanitized notice.
		echo $safe_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	/**
	 * Dismiss a notice by its content hash.
	 *
	 * @param string $notice_hash Hash of the notice text.
	 * @return bool
	 */
	public static function dismiss_notice( $notice_hash ) {
		$dismissed = get_option( 'genisich_dismissed_notices', array() );
		if ( ! is_array( $dismissed ) ) {
			$dismissed = array();
		}

		if ( ! in_array( $notice_hash, $dismissed, true ) ) {
			$dismissed[] = sanitize_text_field( $notice_hash );
			return update_option( 'genisich_dismissed_notices', $dismissed );
		}

		return true;
	}

	/**
	 * Reset all dismissed notices.
	 *
	 * @return bool
	 */
	public static function reset_dismissed_notices() {
		delete_option( 'genisich_dismissed_notices' );
		return true; // Nothing dismissed is still a successful reset.
	}
}
