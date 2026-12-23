<?php
/**
 * Nginx Tier 2 Companion Module (Self-Hosted / Advanced Server Deployments Only).
 *
 * Excluded from WordPress.org distribution packages.
 *
 * @package Site_Checkup
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class GENISICH_Nginx_Tier2 {

	/**
	 * Marker filename.
	 */
	const MARKER_NAME = '.genisich-tier2-active';

	/**
	 * Check if Tier 2 (Companion include directory + sudoers reload) is active.
	 *
	 * Requires that the companion script was run, the marker file exists and is owned by root,
	 * and the include directory is writable.
	 *
	 * @return bool
	 */
	public static function is_active() {
		if ( defined( 'GENISICH_NGINX_TIER2_ACTIVE' ) && GENISICH_NGINX_TIER2_ACTIVE ) {
			return true;
		}

		$conf_dir = self::get_conf_dir();
		$marker   = defined( 'GENISICH_NGINX_TIER2_MARKER' ) ? GENISICH_NGINX_TIER2_MARKER : $conf_dir . self::MARKER_NAME;

		if ( ! file_exists( $marker ) ) {
			return false;
		}

		// Security constraint: Marker file must be owned by UID 0 (root).
		$bypass_owner = defined( 'GENISICH_TEST_SUITE' ) && GENISICH_TEST_SUITE;
		if ( ! $bypass_owner ) {
			$owner = @fileowner( $marker );
			if ( 0 !== $owner ) {
				return false;
			}
		}

		return is_dir( $conf_dir ) && is_writable( $conf_dir );
	}

	/**
	 * Get absolute path to the Nginx include directory.
	 *
	 * @return string
	 */
	public static function get_conf_dir() {
		if ( defined( 'GENISICH_NGINX_CONF_DIR' ) && GENISICH_NGINX_CONF_DIR ) {
			return trailingslashit( GENISICH_NGINX_CONF_DIR );
		}
		return '/etc/nginx/genioussonu-site-checkup/';
	}

	/**
	 * Get absolute path to the Nginx staging directory.
	 *
	 * @return string
	 */
	public static function get_staging_dir() {
		$dir = self::get_conf_dir() . '.staging/';
		if ( ! is_dir( $dir ) && is_writable( self::get_conf_dir() ) ) {
			@mkdir( $dir, 0770, true );
		}
		return $dir;
	}

	/**
	 * Execute a strictly hardcoded system command via proc_open without shell invocation.
	 *
	 * Architectural Exception: Allows exactly two literal fixed command arrays for
	 * syntax-checking and reloading Nginx without invoking /bin/sh.
	 * Zero variables, zero interpolation, zero concatenation.
	 *
	 * @param array $cmd Literal command array.
	 * @return array Array with 'success' (bool), 'exit_code' (int), 'output' (string).
	 */
	public static function execute_fixed_system_command( array $cmd ) {
		// Strictly hardcoded command allowlist.
		$allowed_commands = array(
			array( 'sudo', '/usr/sbin/nginx', '-t' ),
			array( 'sudo', '/bin/systemctl', 'reload', 'nginx' ),
			array( 'sudo', '/usr/sbin/service', 'nginx', 'reload' ),
		);

		$matched = false;
		foreach ( $allowed_commands as $allowed ) {
			if ( $cmd === $allowed ) {
				$matched = true;
				break;
			}
		}

		if ( ! $matched ) {
			return array(
				'success'   => false,
				'exit_code' => -1,
				'output'    => 'Command not in strictly allowed fixed argv list.',
			);
		}

		// Allow test suites to mock execution via filter.
		$mock = apply_filters( 'genisich_pre_execute_system_command', null, $cmd );
		if ( null !== $mock ) {
			return $mock;
		}

		if ( ! function_exists( 'proc_open' ) ) {
			return array(
				'success'   => false,
				'exit_code' => -1,
				'output'    => 'proc_open function is disabled on this server.',
			);
		}

		$descriptors = array(
			0 => array( 'pipe', 'r' ),
			1 => array( 'pipe', 'w' ),
			2 => array( 'pipe', 'w' ),
		);

		$process = @proc_open( $cmd, $descriptors, $pipes );
		if ( ! is_resource( $process ) ) {
			return array(
				'success'   => false,
				'exit_code' => -1,
				'output'    => 'Failed to spawn process.',
			);
		}

		fclose( $pipes[0] );
		$stdout = stream_get_contents( $pipes[1] );
		fclose( $pipes[1] );
		$stderr = stream_get_contents( $pipes[2] );
		fclose( $pipes[2] );

		$exit_code = proc_close( $process );
		$output    = trim( $stdout . "\n" . $stderr );

		return array(
			'success'   => 0 === $exit_code,
			'exit_code' => $exit_code,
			'output'    => $output,
		);
	}

	/**
	 * Apply an Nginx directive using the companion directory.
	 *
	 * @param string $rule_key  Rule key.
	 * @param string $directive Directive content.
	 * @return array Array with 'success' (bool), 'message' (string).
	 */
	public static function apply_rule( $rule_key, $directive ) {
		$conf_dir    = self::get_conf_dir();
		$staging_dir = self::get_staging_dir();
		$safe_key    = sanitize_key( $rule_key );

		$staging_file = $staging_dir . $safe_key . '.conf';
		$live_file    = $conf_dir . $safe_key . '.conf';

		// 1. Write rule to staging file.
		$header  = "# Site Checkup Rule: {$safe_key}\n# Generated: " . gmdate( 'Y-m-d H:i:s' ) . " UTC\n";
		$content = $header . trim( $directive ) . "\n";

		if ( false === @file_put_contents( $staging_file, $content ) ) {
			return array(
				'success' => false,
				'message' => __( 'Could not write directive to Nginx staging path. Verify directory permissions.', 'genioussonu-site-checkup' ),
			);
		}

		// 2. Move it into the live include directory: "nginx -t" only reads that one, so testing the staged file
		// would test nothing. Nginx keeps running its old configuration until the reload below.
		$previous = file_exists( $live_file ) ? (string) file_get_contents( $live_file ) : null; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		$before   = GENISICH_Htaccess_Manager::run_health_check();
		if ( ! @rename( $staging_file, $live_file ) ) {
			@unlink( $staging_file );
			return array(
				'success' => false,
				'message' => __( 'The rule could not be written to the Nginx configuration directory.', 'genioussonu-site-checkup' ),
			);
		}

		// 3. Syntax-check config using fixed command.
		$test_res = self::execute_fixed_system_command( array( 'sudo', '/usr/sbin/nginx', '-t' ) );
		if ( ! $test_res['success'] ) {
			self::put_back( $live_file, $previous );
			return array(
				'success' => false,
				'message' => sprintf(
					/* translators: %s: syntax test error message */
					__( 'Nginx configuration test failed (%s). Rule was safely discarded before going live.', 'genioussonu-site-checkup' ),
					$test_res['output']
				),
			);
		}

		// 4. Reload Nginx.
		$reload_res = self::reload();
		if ( ! $reload_res['success'] ) {
			self::put_back( $live_file, $previous );
			return array(
				'success' => false,
				/* translators: %s: reload error output */
				'message' => sprintf( __( 'Nginx reload failed: %s. Rule was rolled back.', 'genioussonu-site-checkup' ), $reload_res['output'] ),
			);
		}

		// 5. Check the site, exactly as for .htaccess rules.
		$health = GENISICH_Htaccess_Manager::compare_health( $before, GENISICH_Htaccess_Manager::run_health_check() );
		if ( ! $health['healthy'] && $before['healthy'] ) {
			self::put_back( $live_file, $previous );
			self::reload();
			return array(
				'success' => false,
				/* translators: %s: health check error message */
				'message' => sprintf( __( 'Verification failed: %s. The change was rolled back.', 'genioussonu-site-checkup' ), $health['message'] ),
			);
		}

		return array(
			'success' => true,
			'message' => $health['healthy'] ? __( 'Rule applied and verified.', 'genioussonu-site-checkup' ) : __( 'Rule applied. The site could not be verified because loopback requests are blocked.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * Reload Nginx with whichever of the two fixed commands works.
	 *
	 * @return array Result of the last command tried.
	 */
	private static function reload() {
		$result = self::execute_fixed_system_command( array( 'sudo', '/bin/systemctl', 'reload', 'nginx' ) );
		if ( ! $result['success'] ) {
			$result = self::execute_fixed_system_command( array( 'sudo', '/usr/sbin/service', 'nginx', 'reload' ) );
		}
		return $result;
	}

	/**
	 * Restore a rule file to its earlier content, or remove it if it did not exist.
	 *
	 * @param string      $live_file Rule file.
	 * @param string|null $previous  Earlier content, null when there was no file.
	 */
	private static function put_back( $live_file, $previous ) {
		if ( null === $previous ) {
			@unlink( $live_file );
		} else {
			file_put_contents( $live_file, $previous ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents
		}
	}

	/**
	 * Remove an Nginx named rule with atomic rollback on test failure.
	 *
	 * @param string $rule_key Rule key.
	 * @return array
	 */
	public static function remove_rule( $rule_key ) {
		$conf_dir  = self::get_conf_dir();
		$safe_key  = sanitize_key( $rule_key );
		$live_file = $conf_dir . $safe_key . '.conf';

		if ( file_exists( $live_file ) ) {
			$staging_dir  = self::get_staging_dir();
			$staging_file = $staging_dir . $safe_key . '.conf.bak';
			@copy( $live_file, $staging_file );
			@unlink( $live_file );

			$test_res = self::execute_fixed_system_command( array( 'sudo', '/usr/sbin/nginx', '-t' ) );
			if ( ! $test_res['success'] ) {
				@rename( $staging_file, $live_file );
				return array(
					'success' => false,
					'message' => __( 'Nginx configuration test failed after removal attempt. Rolled back.', 'genioussonu-site-checkup' ),
				);
			}

			$reload_res = self::reload();
			if ( ! $reload_res['success'] ) {
				@rename( $staging_file, $live_file );
				return array(
					'success' => false,
					/* translators: %s: reload error output */
					'message' => sprintf( __( 'Nginx reload failed. The rule remains active: %s', 'genioussonu-site-checkup' ), $reload_res['output'] ),
				);
			}
			@unlink( $staging_file );
		}

		return array(
			'success' => true,
			'message' => __( 'Nginx directive removed successfully (Tier 2).', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * Check if an Nginx named rule exists in conf dir.
	 *
	 * @param string $rule_key Rule key.
	 * @return bool
	 */
	public static function has_rule( $rule_key ) {
		$safe_key  = sanitize_key( $rule_key );
		$live_file = self::get_conf_dir() . $safe_key . '.conf';
		return file_exists( $live_file );
	}
}
