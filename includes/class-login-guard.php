<?php
/**
* Login Guard, Progressive Throttling & Honeypot Protection
 *
 * Implements atomic DB-level lockout counting, trusted-proxy header validation,
 * case-normalized SHA-256 rate keys, generic login error masking, honeypots,
 * and secondary global per-username brute-force defense.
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
 * Class GENISICH_Login_Guard
 */
class GENISICH_Login_Guard {

	/**
	 * Singleton instance.
	 *
	 * @var GENISICH_Login_Guard|null
	 */
	private static $instance = null;

	/**
	 * Get singleton instance.
	 *
	 * @return GENISICH_Login_Guard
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
		// 1. Lockout enforcement. Must run after core's username/password check (priority 20):
		// core ignores an incoming WP_Error and would authenticate a locked-out login anyway.
		add_filter( 'authenticate', array( $this, 'preflight_lockout_check' ), 100, 3 );

		// 2. Failure counter: strictly on wp_login_failed hook.
		add_action( 'wp_login_failed', array( $this, 'on_login_failed' ), 10, 2 );

		// 3. Generic login error override (keeps lockout messages visible).
		add_filter( 'wp_login_errors', array( $this, 'mask_login_errors' ) );

		// 3b. Clear the per-IP failure counter after a successful login.
		add_action( 'wp_login', array( $this, 'on_login_success' ), 10, 1 );

		// 4. Honeypot injection.
		add_action( 'login_form', array( $this, 'inject_honeypot' ) );
		add_action( 'comment_form', array( $this, 'inject_honeypot' ) );

		// 5. Honeypot silent validation.
		add_filter( 'authenticate', array( $this, 'validate_login_honeypot' ), 1, 3 );
		add_filter( 'preprocess_comment', array( $this, 'validate_comment_honeypot' ) );
	}

	/**
	 * Get the client IP address safely, respecting trusted proxy configurations.
	 *
	 * @return string
	 */
	public static function get_client_ip() {
		$remote_addr     = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '127.0.0.1';
		$trusted_proxies = self::get_trusted_proxies();

		// If no trusted proxies configured, strictly use REMOTE_ADDR.
		if ( empty( $trusted_proxies ) || ! is_array( $trusted_proxies ) || ! in_array( $remote_addr, $trusted_proxies, true ) ) {
			return $remote_addr;
		}

		// Inspect X-Forwarded-For if REMOTE_ADDR is a verified trusted proxy.
		if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$forwarded = explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) );
			// Traverse right-to-left for the first untrusted IP.
			for ( $i = count( $forwarded ) - 1; $i >= 0; $i-- ) {
				$ip = trim( $forwarded[ $i ] );
				if ( filter_var( $ip, FILTER_VALIDATE_IP ) && ! in_array( $ip, $trusted_proxies, true ) ) {
					return $ip;
				}
			}
		}

		return $remote_addr;
	}

	/**
	 * Trusted reverse-proxy IPs whose X-Forwarded-For header may be honoured.
	 *
	 * Configure with define( 'GENISICH_TRUSTED_PROXIES', '203.0.113.10, 203.0.113.11' );
	 * in wp-config.php, or with the 'genisich_trusted_proxies' filter.
	 *
	 * @return string[]
	 */
	public static function get_trusted_proxies() {
		$proxies = get_option( 'genisich_trusted_proxies', array() );
		$proxies = is_array( $proxies ) ? $proxies : array();
		if ( defined( 'GENISICH_TRUSTED_PROXIES' ) ) {
			$constant = GENISICH_TRUSTED_PROXIES;
			$proxies  = array_merge( $proxies, is_array( $constant ) ? $constant : explode( ',', (string) $constant ) );
		}
		$proxies = (array) apply_filters( 'genisich_trusted_proxies', $proxies );
		return array_values(
			array_filter(
				array_map( 'trim', array_map( 'strval', $proxies ) ),
				static function ( $ip ) {
					return false !== filter_var( $ip, FILTER_VALIDATE_IP );
				}
			)
		);
	}

	/**
	 * Generate case-normalized SHA-256 rate limit key.
	 *
	 * @param string $ip       Client IP.
	 * @param string $username Submitted username.
	 * @return string 64-character SHA-256 hex string.
	 */
	public static function get_rate_key( $ip, $username ) {
		$clean_user = strtolower( sanitize_user( $username ) );
		return hash( 'sha256', $ip . '|' . $clean_user );
	}

	/**
	 * Lockout enforcement on the authenticate filter (priority 100, after core authentication),
	 * so a locked-out IP/username pair is refused even when the password is correct.
	 *
	 * @param WP_User|WP_Error|null $user     User object.
	 * @param string                $username Username.
	 * @param string                $password Password.
	 * @return WP_User|WP_Error
	 */
	public function preflight_lockout_check( $user, $username, $password ) {
		// Exclude internal self-verification probes
		if ( class_exists( 'GENISICH_HTTP_Verifier' ) && GENISICH_HTTP_Verifier::is_self_verification_request() ) {
			return $user;
		}

		if ( empty( $username ) ) {
			return $user;
		}

		$client_ip = self::get_client_ip();
		$rate_key  = self::get_rate_key( $client_ip, $username );

		$lockout = self::check_lockout( $rate_key );
		if ( $lockout['is_locked'] ) {
			$remaining_minutes = max( 1, (int) ceil( $lockout['remaining_seconds'] / 60 ) );
			return new WP_Error(
				'genisich_locked_out',
				sprintf(
					/* translators: %d: remaining minutes */
					__( 'Too many failed login attempts. Please wait %d minute(s) before trying again.', 'genioussonu-site-checkup' ),
					$remaining_minutes
				)
			);
		}

		return $user;
	}

	/**
	 * Record failed login attempt atomically in the database.
	 *
	 * @param string   $username Username.
	 * @param WP_Error $error    Failure error object.
	 */
	public function on_login_failed( $username, $error = null ) {
		// Exclude internal self-verification probes from recording failures
		if ( class_exists( 'GENISICH_HTTP_Verifier' ) && GENISICH_HTTP_Verifier::is_self_verification_request() ) {
			return;
		}

		if ( is_wp_error( $error ) && in_array( 'genisich_locked_out', $error->get_error_codes(), true ) ) {
			return;
		}

		if ( empty( $username ) ) {
			$username = 'unknown';
		}

		$client_ip = self::get_client_ip();
		self::record_failure( $client_ip, $username );
	}

	/**
	 * Reset the per-IP failure counter once the user signs in successfully.
	 *
	 * @param string $user_login Username.
	 */
	public function on_login_success( $user_login ) {
		global $wpdb;
		$table_name = genisich_get_table_name( 'rate_limits' );
		if ( false === $table_name || empty( $user_login ) ) {
			return;
		}
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->delete( $table_name, array( 'rate_key' => self::get_rate_key( self::get_client_ip(), $user_login ) ), array( '%s' ) );
	}

	/**
	 * Atomic database record of failure with explicit lockout threshold setting.
	 *
	 * @param string $client_ip Client IP.
	 * @param string $username  Target username.
	 * @return array Lockout status.
	 */
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- SQL identifiers cannot be placeholders; table is allowlisted and escaped, all data values are prepared.
	public static function record_failure( $client_ip, $username ) {
		global $wpdb;

		$table_name = genisich_get_table_name( 'rate_limits' );
		if ( false === $table_name ) {
			return array(
				'attempts'     => 0,
				'locked'       => false,
				'lock_seconds' => 0,
			);
		}
		$table_name = esc_sql( $table_name );
		$clean_user = strtolower( sanitize_user( $username ) );
		$rate_key   = self::get_rate_key( $client_ip, $clean_user );
		$now        = gmdate( 'Y-m-d H:i:s' );
		// Failures older than the 15-minute window no longer count toward a lockout.
		$cutoff = gmdate( 'Y-m-d H:i:s', time() - 900 );

		// 1. Atomic insertion or increment
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; row values use prepare().
		$wpdb->query(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; row values use placeholders.
				"INSERT INTO {$table_name} (rate_key, attempts, first_attempt, last_attempt) 
				VALUES (%s, 1, %s, %s) 
				ON DUPLICATE KEY UPDATE attempts = IF(last_attempt < %s, 1, attempts + 1), last_attempt = %s",
				$rate_key,
				$now,
				$now,
				$cutoff,
				$now
			)
		);

		// 2. Fetch updated attempts
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; rate key uses prepare().
		$attempts = (int) $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; rate key uses a placeholder.
				"SELECT attempts FROM {$table_name} WHERE rate_key = %s LIMIT 1",
				$rate_key
			)
		);

		// 3. Evaluate threshold and set locked_until explicitly
		$lock_seconds = 0;
		if ( $attempts >= 10 ) {
			$lock_seconds = 3600; // 60 minutes
		} elseif ( $attempts >= 5 ) {
			$lock_seconds = 900;  // 15 minutes
		} elseif ( $attempts >= 3 ) {
			$lock_seconds = 60;   // 1 minute
		}

		if ( $lock_seconds > 0 ) {
			$locked_until = gmdate( 'Y-m-d H:i:s', time() + $lock_seconds );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; row values use prepare().
			$wpdb->query(
				$wpdb->prepare(
					// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; row values use placeholders.
					"UPDATE {$table_name} SET locked_until = %s WHERE rate_key = %s",
					$locked_until,
					$rate_key
				)
			);
		}

		// 4. Secondary global per-username failure counter (distributed brute force guard)
		$user_key = hash( 'sha256', 'global_user|' . $clean_user );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; row values use prepare().
		$wpdb->query(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; row values use placeholders.
				"INSERT INTO {$table_name} (rate_key, attempts, first_attempt, last_attempt) 
				VALUES (%s, 1, %s, %s) 
				ON DUPLICATE KEY UPDATE attempts = IF(last_attempt < %s, 1, attempts + 1), last_attempt = %s",
				$user_key,
				$now,
				$now,
				$cutoff,
				$now
			)
		);

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; user key uses prepare().
		$user_attempts = (int) $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; user key uses a placeholder.
				"SELECT attempts FROM {$table_name} WHERE rate_key = %s LIMIT 1",
				$user_key
			)
		);

		if ( 50 === $user_attempts && username_exists( $clean_user ) ) {
			// Trigger security alert for distributed credential-stuffing attack
			if ( class_exists( 'GENISICH_Alert_Dispatcher' ) ) {
				GENISICH_Alert_Dispatcher::dispatch(
					'distributed_attack',
					sprintf(
						/* translators: %s: username */
						__( 'Distributed brute-force attack detected on username "%s" (50 failed attempts from multiple addresses within 15 minutes).', 'genioussonu-site-checkup' ),
						$clean_user
					),
					array(
						'target_user'    => $clean_user,
						'total_attempts' => $user_attempts,
					)
				);
			}
		}

		// 5. Redacted audit log entry (STRICTLY NEVER LOG PASSWORDS).
		// Unknown usernames are never stored verbatim, and only lockouts or real accounts are logged,
		// so unauthenticated traffic cannot flood the audit table.
		$is_known_user = username_exists( $clean_user ) || ( is_email( $username ) && email_exists( $username ) );
		$logged_user   = $is_known_user ? $clean_user : __( '(unknown user)', 'genioussonu-site-checkup' );
		if ( class_exists( 'GENISICH_Audit_Log' ) && ( $lock_seconds > 0 || $is_known_user ) ) {
			/* translators: 1: client IP address, 2: lockout seconds, 3: attempt count */
			$locked_msg = sprintf( __( 'IP %1$s locked out for %2$d seconds after %3$d failed login attempts.', 'genioussonu-site-checkup' ), $client_ip, $lock_seconds, $attempts );
			/* translators: 1: username, 2: client IP address */
			$failed_msg = sprintf( __( 'Failed login recorded for user "%1$s" from %2$s.', 'genioussonu-site-checkup' ), $logged_user, $client_ip );

			GENISICH_Audit_Log::log(
				'login_guard',
				'failed_attempt',
				null,
				array(
					'ip'       => $client_ip,
					'user'     => $logged_user,
					'attempts' => $attempts,
				),
				$lock_seconds > 0 ? 'failed' : 'attention',
				$lock_seconds > 0 ? $locked_msg : $failed_msg
			);
		}

		return array(
			'attempts'     => $attempts,
			'locked'       => $lock_seconds > 0,
			'lock_seconds' => $lock_seconds,
		);
	}
	// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	/**
	 * Check if a rate key is currently locked out.
	 *
	 * @param string $rate_key 64-char SHA-256 hash.
	 * @return array
	 */
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- SQL identifiers cannot be placeholders; table is allowlisted and escaped, rate key is prepared.
	public static function check_lockout( $rate_key ) {
		global $wpdb;
		if ( empty( $wpdb ) || ! is_object( $wpdb ) ) {
			return array(
				'is_locked'         => false,
				'remaining_seconds' => 0,
			);
		}

		$table_name = genisich_get_table_name( 'rate_limits' );
		if ( false === $table_name ) {
			return array(
				'is_locked'         => false,
				'remaining_seconds' => 0,
			);
		}
		$table_name = esc_sql( $table_name );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; rate key uses prepare().
		$row = $wpdb->get_row(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; rate key uses a placeholder.
				"SELECT attempts, locked_until FROM {$table_name} WHERE rate_key = %s LIMIT 1",
				$rate_key
			)
		);

		if ( ! $row || empty( $row->locked_until ) ) {
			return array(
				'is_locked'         => false,
				'remaining_seconds' => 0,
			);
		}

		$locked_until_ts = strtotime( $row->locked_until . ' UTC' );
		$now_ts          = time();

		if ( $locked_until_ts > $now_ts ) {
			return array(
				'is_locked'         => true,
				'remaining_seconds' => ( $locked_until_ts - $now_ts ),
				'attempts'          => (int) $row->attempts,
			);
		}

		return array(
			'is_locked'         => false,
			'remaining_seconds' => 0,
		);
	}
	// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	/**
	 * Generic rate limiter helper (used for REST /reauth and /csp-report).
	 *
	 * @param string $action_key Unique key.
	 * @param int    $max_limit  Max attempts allowed.
	 * @param int    $window_sec Time window in seconds.
	 * @return bool True if permitted, false if rate limited.
	 */
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- SQL identifiers cannot be placeholders; table is allowlisted and escaped, row values are prepared.
	public static function check_rate_limit( $action_key, $max_limit = 10, $window_sec = 60 ) {
		global $wpdb;

		$table_name = genisich_get_table_name( 'rate_limits' );
		if ( false === $table_name ) {
			return false;
		}
		$table_name = esc_sql( $table_name );
		$rate_key   = hash( 'sha256', 'rl_' . $action_key );
		$now        = gmdate( 'Y-m-d H:i:s' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; rate key uses prepare().
		$row = $wpdb->get_row(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; rate key uses a placeholder.
				"SELECT attempts, first_attempt FROM {$table_name} WHERE rate_key = %s LIMIT 1",
				$rate_key
			)
		);

		if ( ! $row ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->insert(
				$table_name,
				array(
					'rate_key'      => $rate_key,
					'attempts'      => 1,
					'first_attempt' => $now,
					'last_attempt'  => $now,
				),
				array( '%s', '%d', '%s', '%s' )
			);
			return true;
		}

		$window_start = strtotime( $row->first_attempt . ' UTC' );
		if ( ( time() - $window_start ) > $window_sec ) {
			// Window elapsed: reset counter
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update(
				$table_name,
				array(
					'attempts'      => 1,
					'first_attempt' => $now,
					'last_attempt'  => $now,
					'locked_until'  => null,
				),
				array( 'rate_key' => $rate_key )
			);
			return true;
		}

		if ( (int) $row->attempts >= $max_limit ) {
			return false; // Exceeded
		}

		// Increment
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; timestamp and key use prepare().
		$wpdb->query(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; row values use placeholders.
				"UPDATE {$table_name} SET attempts = attempts + 1, last_attempt = %s WHERE rate_key = %s",
				$now,
				$rate_key
			)
		);

		return true;
	}
	// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	/**
	 * Prune old expired rate limits. Scheduled daily via WP-Cron.
	 *
	 * @return int Number of pruned rows.
	 */
	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- SQL identifiers cannot be placeholders; table is allowlisted and escaped.
	public static function prune_old_rate_limits() {
		global $wpdb;

		$table_name = genisich_get_table_name( 'rate_limits' );
		if ( false === $table_name ) {
			return 0;
		}
		$table_name = esc_sql( $table_name );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; query has no runtime values.
		$deleted = $wpdb->query(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; cutoffs use placeholders.
				"DELETE FROM {$table_name} WHERE last_attempt < %s AND (locked_until IS NULL OR locked_until < %s)",
				gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ),
				gmdate( 'Y-m-d H:i:s' )
			)
		);

		return (int) $deleted;
	}
	// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	/**
	 * Replace username/password-specific login errors with one generic message
	 * (prevents username probing) while keeping lockout notices visible.
	 *
	 * @param WP_Error $errors Login errors.
	 * @return WP_Error
	 */
	public function mask_login_errors( $errors ) {
		if ( ! is_wp_error( $errors ) ) {
			return $errors;
		}
		$codes = $errors->get_error_codes();
		if ( in_array( 'genisich_locked_out', $codes, true ) ) {
			return $errors;
		}
		if ( array_intersect( $codes, array( 'invalid_username', 'invalid_email', 'incorrect_password' ) ) ) {
			return new WP_Error(
				'genisich_invalid_login',
				sprintf(
					'<strong>%1$s</strong> %2$s <a href="%3$s">%4$s</a>',
					esc_html__( 'Error:', 'genioussonu-site-checkup' ),
					esc_html__( 'Invalid username or password.', 'genioussonu-site-checkup' ),
					esc_url( wp_lostpassword_url() ),
					esc_html__( 'Lost your password?', 'genioussonu-site-checkup' )
				)
			);
		}
		return $errors;
	}

	/**
	 * Inject hidden honeypot field into login and comment forms.
	 */
	public function inject_honeypot() {
		echo '<input type="text" name="genisich_hp_field" value="" style="display:none !important; position:absolute !important; left:-9999px !important;" tabindex="-1" autocomplete="off" aria-hidden="true" />';
	}

	/**
	 * Stop a submission that filled the hidden field. A browser extension can do that for a real person,
	 * so say what happened instead of showing an empty page.
	 */
	private static function reject_honeypot() {
		wp_die(
			esc_html__( 'This form was filled in by an automatic tool, so it was not sent. Go back, clear the form and type your details by hand.', 'genioussonu-site-checkup' ),
			esc_html__( 'Form not sent', 'genioussonu-site-checkup' ),
			array(
				'response'  => 403,
				'back_link' => true,
			)
		);
	}

	/**
	 * Validate login honeypot field.
	 *
	 * @param WP_User|WP_Error|null $user User.
	 * @return WP_User|WP_Error
	 */
	public function validate_login_honeypot( $user ) {
		if ( class_exists( 'GENISICH_HTTP_Verifier' ) && GENISICH_HTTP_Verifier::is_self_verification_request() ) {
			return $user;
		}

		if ( ! empty( $_POST['genisich_hp_field'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			self::reject_honeypot();
		}
		return $user;
	}

	/**
	 * Validate comment honeypot field silently.
	 *
	 * @param array $commentdata Comment data.
	 * @return array
	 */
	public function validate_comment_honeypot( $commentdata ) {
		if ( ! empty( $_POST['genisich_hp_field'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing
			self::reject_honeypot();
		}
		return $commentdata;
	}
}
