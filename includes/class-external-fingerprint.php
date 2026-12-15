<?php
/**
 * External Fingerprint & Information Disclosure Scanner
 *
 * Conducts safe, non-destructive loopback HTTP probes against the site's origin
 * to detect exposed sensitive files, version disclosures, backup artifacts, and debug logs.
 *
 * @package GeniousSonu_Site_Checkup
 * @author  SK Sahinur Islam <https://www.genioussonu.me/>
 * @link    https://github.com/GeniousSonu/
 * @since   1.2.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class GENISICH_External_Fingerprint
 */
class GENISICH_External_Fingerprint {

	/**
	 * Cache key for probe results.
	 */
	const CACHE_KEY = 'genisich_external_fingerprint_results';

	/**
	 * Cache TTL: 1 hour.
	 */
	const CACHE_TTL = 3600;

	/**
	 * Run non-destructive external loopback scan.
	 *
	 * @param bool $force_refresh Whether to bypass transient cache.
	 * @return array Scan results.
	 */
	public static function scan( $force_refresh = false ) {
		if ( ! $force_refresh ) {
			$cached = get_transient( self::CACHE_KEY );
			if ( false !== $cached && is_array( $cached ) ) {
				return $cached;
			}
		}

		$base_url = function_exists( 'home_url' ) ? home_url( '/' ) : 'https://example.com/';
		$exposed  = array();
		$probes   = self::get_probe_definitions();
		$scanned  = 0;

		$req_args = array(
			'timeout'     => 10,
			'redirection' => 0, // Do not follow redirects to login/homepage
			'sslverify'   => true,
			'headers'     => array(
				'User-Agent' => 'GeniousSonuSiteCheckup-FingerprintScanner/' . ( defined( 'GENISICH_VERSION' ) ? GENISICH_VERSION : '1.3.1' ),
				'Accept'     => '*/*',
			),
		);

		$answered = 0;
		foreach ( $probes as $id => $probe ) {
			++$scanned;
			$target_url = ! empty( $probe['url'] ) ? $probe['url'] : rtrim( $base_url, '/' ) . '/' . ltrim( $probe['path'], '/' );

			// SSRF protection: strictly confine to home_url() host
			$home_p   = wp_parse_url( $base_url );
			$target_p = wp_parse_url( $target_url );
			if ( ! $home_p || ! $target_p || empty( $target_p['host'] ) || strtolower( $home_p['host'] ) !== strtolower( $target_p['host'] ) ) {
				continue;
			}

			$response = wp_remote_get( $target_url, $req_args );
			if ( is_wp_error( $response ) ) {
				if ( 0 === $answered ) {
					break; // The site cannot reach itself: don't wait for the timeout once per probe.
				}
				continue;
			}
			++$answered;

			$code = wp_remote_retrieve_response_code( $response );
			$body = wp_remote_retrieve_body( $response );

			if ( 200 === (int) $code ) {
				$matched = false;
				if ( ! empty( $probe['pattern'] ) ) {
					if ( preg_match( $probe['pattern'], $body ) ) {
						$matched = true;
					}
				} else {
					// Empty pattern means any 200 OK exposes the file
					$matched = true;
				}

				if ( $matched ) {
					$exposed[] = array(
						'id'          => $id,
						'path'        => $probe['path'],
						'url'         => $target_url,
						'title'       => $probe['title'],
						'severity'    => $probe['severity'],
						'description' => $probe['description'],
						'remediation' => $probe['remediation'],
					);
				}
			}
		}

		// If the site could not be reached at all, nothing was checked: report that, and only remember it for
		// two minutes so dashboard loads don't each wait for another timeout.
		if ( 0 === $answered ) {
			$unreachable = array(
				'success'       => false,
				'status'        => 'pending',
				'total_probed'  => 0,
				'exposed_count' => 0,
				'exposed_items' => array(),
				'message'       => __( 'The site could not reach its own public URL (loopback request failed), so no paths were checked. Try again later or check that loopback requests are allowed on this server.', 'genioussonu-site-checkup' ),
				'scanned_at'    => current_time( 'mysql' ),
			);
			set_transient( self::CACHE_KEY, $unreachable, 2 * MINUTE_IN_SECONDS );
			return $unreachable;
		}

		$status  = empty( $exposed ) ? 'clean' : 'attention';
		$message = empty( $exposed )
			? sprintf(
				/* translators: %d: count */
				__( 'External fingerprint probe clean: %d sensitive paths checked with zero exposures.', 'genioussonu-site-checkup' ),
				$scanned
			)
			: sprintf(
				/* translators: 1: exposed count, 2: total count */
				__( 'Alert: %1$d external exposure(s) detected out of %2$d paths probed.', 'genioussonu-site-checkup' ),
				count( $exposed ),
				$scanned
			);

		$result = array(
			'success'       => true,
			'status'        => $status,
			'total_probed'  => $scanned,
			'exposed_count' => count( $exposed ),
			'exposed_items' => $exposed,
			'message'       => $message,
			'scanned_at'    => current_time( 'mysql' ),
		);

		set_transient( self::CACHE_KEY, $result, self::CACHE_TTL );
		return $result;
	}

	/**
	 * Probe definitions.
	 *
	 * @return array
	 */
	public static function get_probe_definitions() {
		return array(
			'git_head'         => array(
				'path'        => '.git/HEAD',
				'title'       => __( 'Exposed Git Repository Metadata', 'genioussonu-site-checkup' ),
				'severity'    => 'critical',
				'pattern'     => '/ref:\s*refs\//i',
				'description' => __( 'The .git repository directory is publicly accessible, allowing complete source code and history extraction.', 'genioussonu-site-checkup' ),
				'remediation' => __( 'Block access to .git directories via server rules or remove .git from public document root.', 'genioussonu-site-checkup' ),
			),
			'env_file'         => array(
				'path'        => '.env',
				'title'       => __( 'Exposed Environment File (.env)', 'genioussonu-site-checkup' ),
				'severity'    => 'critical',
				'pattern'     => '/(?:DB_|APP_|API_KEY|SECRET|PASSWORD)/i',
				'description' => __( 'Environment configuration file containing plain secrets is publicly readable.', 'genioussonu-site-checkup' ),
				'remediation' => __( 'Block web access to .env files or move outside the document root immediately.', 'genioussonu-site-checkup' ),
			),
			'wp_config_backup' => array(
				'path'        => 'wp-config.php~',
				'title'       => __( 'Exposed wp-config Backup File', 'genioussonu-site-checkup' ),
				'severity'    => 'critical',
				'pattern'     => '/DB_PASSWORD/i',
				'description' => __( 'A text editor backup of wp-config.php is publicly served without PHP interpretation.', 'genioussonu-site-checkup' ),
				'remediation' => __( 'Delete editor backup files (e.g. wp-config.php~, wp-config.old, wp-config.php.bak) from the server.', 'genioussonu-site-checkup' ),
			),
			'debug_log'        => array(
				'url'         => function_exists( 'content_url' ) ? content_url( 'debug.log' ) : '',
				'path'        => 'debug.log',
				'title'       => __( 'Publicly Accessible WordPress Debug Log', 'genioussonu-site-checkup' ),
				'severity'    => 'high',
				'pattern'     => '/(?:PHP Notice|PHP Fatal|Stack trace|\[\d{2}-[A-Za-z]{3}-\d{4})/i',
				'description' => __( 'The WordPress debug.log file is publicly readable, exposing internal paths, queries, or error states.', 'genioussonu-site-checkup' ),
				'remediation' => __( 'Disable WP_DEBUG_LOG or block direct web requests to *.log files.', 'genioussonu-site-checkup' ),
			),
			'readme_version'   => array(
				'path'        => 'readme.html',
				'title'       => __( 'WordPress Version Leak via readme.html', 'genioussonu-site-checkup' ),
				'severity'    => 'medium',
				'pattern'     => '/Version\s+[0-9]+/i',
				'description' => __( 'Default WordPress readme.html file reveals the exact core version installed.', 'genioussonu-site-checkup' ),
				'remediation' => __( 'Delete readme.html from the WordPress root directory.', 'genioussonu-site-checkup' ),
			),
			'license_txt'      => array(
				'path'        => 'license.txt',
				'title'       => __( 'Exposed license.txt File', 'genioussonu-site-checkup' ),
				'severity'    => 'low',
				'pattern'     => '/GNU GENERAL PUBLIC LICENSE/i',
				'description' => __( 'Default license.txt file helps automated bots fingerprint WordPress installation.', 'genioussonu-site-checkup' ),
				'remediation' => __( 'Remove or restrict access to license.txt.', 'genioussonu-site-checkup' ),
			),
		);
	}

	/**
	 * Clear cached scan results.
	 *
	 * @return bool
	 */
	public static function clear_cache() {
		return delete_transient( self::CACHE_KEY );
	}
}
