<?php
/**
* Core & Uploads Integrity Monitor
 *
 * Scans WordPress core files against official WordPress.org checksums (strictly excluding wp-content)
 * and detects dangerous executable PHP files inside /wp-content/uploads/.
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
 * Class GENISICH_Integrity_Monitor
 */
class GENISICH_Integrity_Monitor {

	/**
	 * Transient key for core checksum results.
	 */
	const CHECKSUM_CACHE = 'genisich_core_checksums';

	/**
	 * Check core files against WordPress.org checksums API.
	 * Explicitly excludes wp-content/ to prevent false positives.
	 *
	 * @param bool $force_refresh Bypass cache.
	 * @return array Checksum results.
	 */
	public static function check_core_checksums( $force_refresh = false ) {
		global $wp_version, $wp_local_package;

		if ( ! $force_refresh ) {
			$cached = get_transient( self::CHECKSUM_CACHE );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$settings = get_option( 'genisich_settings', array() );
		if ( empty( $settings['wporg_api_optin'] ) ) {
			return array(
				'status'  => 'pending',
				'message' => __( 'WordPress.org API integration is disabled in settings. Enable it under Settings to perform remote core checksum verification.', 'genioussonu-site-checkup' ),
				'details' => array(),
			);
		}

		$locale  = ! empty( $wp_local_package ) ? $wp_local_package : get_locale();
		$api_url = sprintf( 'https://api.wordpress.org/core/checksums/1.0/?version=%s&locale=%s', $wp_version, $locale );

		$response = wp_remote_get( $api_url, array( 'timeout' => 15 ) );
		if ( is_wp_error( $response ) || 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
			// Fallback without locale if localized checksums not found
			$api_url  = sprintf( 'https://api.wordpress.org/core/checksums/1.0/?version=%s', $wp_version );
			$response = wp_remote_get( $api_url, array( 'timeout' => 15 ) );
		}

		$body = is_wp_error( $response ) ? null : json_decode( wp_remote_retrieve_body( $response ), true );
		if ( empty( $body['checksums'] ) || ! is_array( $body['checksums'] ) ) {
			$failure = array(
				'status'  => 'attention',
				'message' => is_wp_error( $response )
					? __( 'Could not connect to WordPress.org checksums API.', 'genioussonu-site-checkup' )
					: __( 'Invalid checksum data received from WordPress.org.', 'genioussonu-site-checkup' ),
				'details' => array(),
			);
			// Remember the failure briefly so an unreachable API does not slow every dashboard load.
			set_transient( self::CHECKSUM_CACHE, $failure, 900 );
			return $failure;
		}

		$checksums = $body['checksums'];
		$modified  = array();
		$missing   = array();
		$total     = 0;

		foreach ( $checksums as $file => $expected_hash ) {
			// STRICT REQUIREMENT: Explicitly exclude wp-content/ entirely!
			if ( 0 === strpos( $file, 'wp-content/' ) ) {
				continue;
			}

			++$total;
			// No WordPress function returns the core installation directory for checksum verification; needed for verifying WordPress core file integrity.
			$local_path = ABSPATH . $file;

			if ( ! file_exists( $local_path ) ) {
				// Documentation files that hardening guides (including our own fingerprint check) say to delete.
				if ( ! in_array( $file, array( 'readme.html', 'license.txt', 'wp-config-sample.php' ), true ) ) {
					$missing[] = $file;
				}
				continue;
			}

			$local_hash = md5_file( $local_path );
			if ( $local_hash !== $expected_hash ) {
				$modified[] = $file;
			}
		}

		$is_clean = empty( $modified ) && empty( $missing );
		$result   = array(
			'status'         => $is_clean ? 'done' : 'failed',
			'total_scanned'  => $total,
			'modified_count' => count( $modified ),
			'missing_count'  => count( $missing ),
			'modified_files' => $modified,
			'missing_files'  => $missing,
			'last_checked'   => current_time( 'mysql' ),
			/* translators: %d: total core files scanned */
			'message'        => $is_clean
				/* translators: %d: total core files scanned */
				? sprintf( __( 'All %d WordPress core files verified and matched official WordPress.org checksums.', 'genioussonu-site-checkup' ), $total )
				/* translators: 1: modified file count, 2: missing file count */
				: sprintf( __( '%1$d WordPress core file(s) differ from the official release and %2$d are missing.', 'genioussonu-site-checkup' ), count( $modified ), count( $missing ) ),
		);

		// Cache for 24 hours
		set_transient( self::CHECKSUM_CACHE, $result, 86400 );

		if ( ! $is_clean && class_exists( 'GENISICH_Alert_Dispatcher' ) ) {
			GENISICH_Alert_Dispatcher::dispatch(
				'core_file_tampering',
				$result['message'],
				array(
					'modified' => $modified,
					'missing'  => $missing,
				)
			);
		}

		return $result;
	}

	/**
	 * Whether an index.php is only a directory-listing guard: empty, comments only, or it just stops.
	 *
	 * Plugins such as Imagify put one in every folder they create. Comments are stripped by PHP's
	 * own tokenizer and the rest must match exactly, so code hidden next to a comment is still found.
	 *
	 * @param string $path Absolute file path.
	 * @return bool
	 */
	public static function is_inert_index( $path ) {
		if ( ! is_readable( $path ) ) {
			return false;
		}
		clearstatcache( true, $path );
		$size = filesize( $path );
		if ( 0 === $size ) {
			return true;
		}
		if ( $size > 4096 || ! function_exists( 'php_strip_whitespace' ) ) {
			return false;
		}
		$code   = strtolower( preg_replace( '/\s+/', '', php_strip_whitespace( $path ) ) );
		$guards = array( '<?php', '<?php?>', '<?phpexit;', '<?phpexit();', '<?phpdie;', '<?phpdie();', '<?phphttp_response_code(403);', '<?phphttp_response_code(403);exit;', "<?phpdefined('abspath')||exit;", "<?phpif(!defined('abspath')){exit;}" );
		return in_array( $code, $guards, true );
	}

	/**
	 * Scan /wp-content/uploads/ for unexpected executable PHP scripts.
	 *
	 * @return array
	 */
	public static function scan_uploads_for_executables() {
		$uploads     = wp_upload_dir();
		$uploads_dir = $uploads['basedir'];
		if ( ! is_dir( $uploads_dir ) ) {
			return array(
				'status'  => 'done',
				'files'   => array(),
				'message' => __( 'Uploads directory does not exist.', 'genioussonu-site-checkup' ),
			);
		}

		$found = array();
		try {
			// CATCH_GET_CHILD: an unreadable sub-folder is skipped instead of silently ending the scan.
			$iterator = new RecursiveIteratorIterator(
				new RecursiveDirectoryIterator( $uploads_dir, RecursiveDirectoryIterator::SKIP_DOTS ),
				RecursiveIteratorIterator::LEAVES_ONLY,
				RecursiveIteratorIterator::CATCH_GET_CHILD
			);

			$executable_ext = array( 'php', 'phtml', 'pht', 'phtm', 'php3', 'php4', 'php5', 'php7', 'php8', 'phps', 'phar', 'shtml' );
			foreach ( $iterator as $file ) {
				if ( $file->isDir() ) {
					continue;
				}
				$ext = strtolower( pathinfo( $file->getFilename(), PATHINFO_EXTENSION ) );
				if ( ! in_array( $ext, $executable_ext, true ) ) {
					continue;
				}
				$rel_path = substr( $file->getPathname(), strlen( $uploads_dir ) + 1 );
				if ( 'index.php' === $file->getFilename() && self::is_inert_index( $file->getPathname() ) ) {
					continue;
				}
				$found[] = $rel_path;
				if ( count( $found ) >= 200 ) {
					break; // Enough to raise the alarm; listing thousands helps nobody.
				}
			}
		} catch ( Exception $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch -- Unreadable children are skipped via CATCH_GET_CHILD; this only guards the root.
			// Directory traversal catch
		}

		$is_clean = empty( $found );
		if ( ! $is_clean && class_exists( 'GENISICH_Alert_Dispatcher' ) ) {
			/* translators: %d: executable scripts count */
			$disp_msg = sprintf( __( '%d PHP file(s) found in /wp-content/uploads/. Review whether they belong there.', 'genioussonu-site-checkup' ), count( $found ) );
			GENISICH_Alert_Dispatcher::dispatch(
				'uploads_php_detected',
				$disp_msg,
				array( 'files' => $found )
			);
		}

		/* translators: 1: count of scripts, 2: file list */
		$crit_msg = sprintf( __( '%1$d PHP file(s) found in /wp-content/uploads/. Review whether they belong there: %2$s', 'genioussonu-site-checkup' ), count( $found ), implode( ', ', $found ) );

		return array(
			'status'  => $is_clean ? 'done' : 'failed',
			'files'   => $found,
			'message' => $is_clean
				? __( 'Zero executable PHP/phar scripts discovered in /wp-content/uploads/.', 'genioussonu-site-checkup' )
				: $crit_msg,
		);
	}
}
