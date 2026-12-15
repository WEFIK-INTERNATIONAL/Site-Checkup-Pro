<?php
/**
 * RFC 9116 Security.txt Generator & Validator
 *
 * Checks for and safely generates /.well-known/security.txt inside the canonical document root
 * with pre-flight write permission verification and timestamped backups.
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
 * Class GENISICH_Security_Txt
 */
class GENISICH_Security_Txt {

	/**
	 * Locate the canonical document root for placing /.well-known/ files.
	 *
	 * @return string|false
	 */
	public static function get_document_root() {
		$candidates = array();

		if ( ! empty( $_SERVER['DOCUMENT_ROOT'] ) ) {
			$candidates[] = realpath( sanitize_text_field( wp_unslash( $_SERVER['DOCUMENT_ROOT'] ) ) );
		}

		if ( ! function_exists( 'get_home_path' ) ) {
			if ( file_exists( ABSPATH . 'wp-admin/includes/file.php' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}
		}
		if ( function_exists( 'get_home_path' ) ) {
			$home_path = get_home_path();
			if ( ! empty( $home_path ) ) {
				$candidates[] = realpath( $home_path );
			}
		}

		// No WordPress function returns the core installation webroot; needed as fallback for security.txt webroot placement.
		$candidates[] = realpath( ABSPATH );

		foreach ( $candidates as $path ) {
			if ( $path && is_dir( $path ) && is_readable( $path ) ) {
				return trailingslashit( $path );
			}
		}

		return false;
	}

	/**
	 * Get the canonical destination path for /.well-known/security.txt.
	 *
	 * @return string|false
	 */
	public static function get_target_file_path() {
		$doc_root = self::get_document_root();
		if ( ! $doc_root ) {
			return false;
		}

		return $doc_root . '.well-known/security.txt';
	}

	/**
	 * Check if /.well-known/security.txt exists and is non-empty.
	 * Per RFC 9116, only /.well-known/security.txt is evaluated.
	 *
	 * @return array
	 */
	public static function check_status() {
		$file = self::get_target_file_path();
		if ( ! $file || ! file_exists( $file ) ) {
			return array(
				'status'  => 'attention',
				'exists'  => false,
				'path'    => $file ? $file : '/.well-known/security.txt',
				'message' => __( 'Missing /.well-known/security.txt. Generating one provides a standardized contact channel for responsible vulnerability disclosure.', 'genioussonu-site-checkup' ),
			);
		}

		$content = file_get_contents( $file );
		if ( empty( trim( $content ) ) || false === strpos( $content, 'Contact:' ) ) {
			return array(
				'status'  => 'attention',
				'exists'  => true,
				'path'    => $file,
				'message' => __( 'A /.well-known/security.txt file exists but does not contain a valid Contact: directive.', 'genioussonu-site-checkup' ),
			);
		}

		// RFC 9116 requires an Expires field; clients ignore a file that has expired.
		$expires = preg_match( '/^Expires:\s*(\S+)/mi', $content, $m ) ? strtotime( $m[1] ) : false;
		if ( ! $expires || $expires < time() + 30 * DAY_IN_SECONDS ) {
			return array(
				'status'  => 'attention',
				'exists'  => true,
				'path'    => $file,
				'message' => $expires
					/* translators: %s: expiry date of security.txt */
					? sprintf( __( 'security.txt expires on %s. Click Run to renew it for another year.', 'genioussonu-site-checkup' ), wp_date( get_option( 'date_format' ), $expires ) )
					: __( 'security.txt has no valid Expires: date, so clients may ignore it. Click Run to regenerate it.', 'genioussonu-site-checkup' ),
			);
		}

		return array(
			'status'  => 'done',
			'exists'  => true,
			'path'    => $file,
			'message' => __( 'RFC 9116 security disclosure file is present at /.well-known/security.txt and correctly formatted.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * Generate or update /.well-known/security.txt safely.
	 *
	 * @param string|null $custom_contact Optional custom contact email or URL.
	 * @return array
	 */
	public static function generate( $custom_contact = null ) {
		$doc_root = self::get_document_root();
		if ( ! $doc_root ) {
			return array(
				'success' => false,
				'message' => __( 'Could not determine the web server document root.', 'genioussonu-site-checkup' ),
			);
		}

		$well_known_dir = $doc_root . '.well-known';
		$target_file    = $well_known_dir . '/security.txt';

		// Pre-flight write permission checks
		if ( file_exists( $well_known_dir ) ) {
			if ( ! wp_is_writable( $well_known_dir ) ) {
				return array(
					'success' => false,
					/* translators: %s: directory path */
					'message' => sprintf( __( 'The directory %s is not writable by the web server.', 'genioussonu-site-checkup' ), esc_html( $well_known_dir ) ),
				);
			}
		} else {
			if ( ! wp_is_writable( $doc_root ) ) {
				return array(
					'success' => false,
					/* translators: %s: document root path */
					'message' => sprintf( __( 'Document root %s is not writable to create /.well-known/.', 'genioussonu-site-checkup' ), esc_html( $doc_root ) ),
				);
			}
			wp_mkdir_p( $well_known_dir );
		}

		// Security confinement: verify canonical path stays strictly inside document root
		$real_dir = realpath( $well_known_dir );
		if ( ! $real_dir || 0 !== strpos( $real_dir, $doc_root ) ) {
			return array(
				'success' => false,
				'message' => __( 'Security error: Destination directory resolves outside of the approved document root.', 'genioussonu-site-checkup' ),
			);
		}

		// Never overwrite a security.txt that someone else wrote: it is the site owner's policy.
		if ( file_exists( $target_file ) && ! self::is_generated_file( $target_file ) ) {
			return array(
				'success' => false,
				'message' => __( 'A security.txt already exists at /.well-known/security.txt and was not created by this plugin, so it was left unchanged.', 'genioussonu-site-checkup' ),
			);
		}

		// Resolve Contact detail
		$contact = '';
		if ( ! empty( $custom_contact ) ) {
			$contact = sanitize_text_field( $custom_contact );
		} else {
			$settings = get_option( 'genisich_settings', array() );
			if ( ! empty( $settings['incident_contact_email'] ) ) {
				$contact = 'mailto:' . sanitize_email( $settings['incident_contact_email'] );
			} else {
				$contact = 'mailto:' . sanitize_email( get_option( 'admin_email' ) );
			}
		}

		$canonical = home_url( '/.well-known/security.txt' );
		$expires   = gmdate( 'Y-m-d\TH:i:s\Z', time() + ( 365 * 86400 ) );

		$body  = "# Security Disclosure Policy\n";
		$body .= "# Generated by Site Checkup\n";
		$body .= 'Contact: ' . $contact . "\n";
		$body .= 'Expires: ' . $expires . "\n";
		$body .= "Preferred-Languages: en\n";
		$body .= 'Canonical: ' . esc_url_raw( $canonical ) . "\n";

		$written = @file_put_contents( $target_file, $body );
		if ( false === $written ) {
			return array(
				'success' => false,
				'message' => __( 'Failed to write security.txt to /.well-known/ directory.', 'genioussonu-site-checkup' ),
			);
		}

		// Set proper 0644 permissions on the newly created file
		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_chmod
		@chmod( $target_file, 0644 );

		return array(
			'success' => true,
			'message' => __( 'RFC 9116 security.txt successfully generated at /.well-known/security.txt.', 'genioussonu-site-checkup' ),
			'file'    => $target_file,
		);
	}

	/**
	 * Whether a security.txt file was written by this plugin.
	 *
	 * @param string $file Absolute path.
	 * @return bool
	 */
	private static function is_generated_file( $file ) {
		$head = (string) @file_get_contents( $file, false, null, 0, 512 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
		return (bool) preg_match( '/^# Generated by (GeniousSonu )?Site Checkup/m', $head );
	}

	/**
	 * Remove generated security.txt and restore previous backup if available.
	 *
	 * @return array
	 */
	public static function undo() {
		$target_file = self::get_target_file_path();
		if ( ! $target_file || ! file_exists( $target_file ) ) {
			return array(
				'success' => false,
				'message' => __( 'security.txt file does not exist.', 'genioussonu-site-checkup' ),
			);
		}

		// Backups were only taken by versions before 1.4.0; restore one if it is still recorded.
		$legacy_backup = get_option( 'genisich_last_security_txt_backup' );
		if ( empty( $legacy_backup ) && ! self::is_generated_file( $target_file ) ) {
			return array(
				'success' => false,
				'message' => __( 'This security.txt was not created by the plugin, so it was not removed.', 'genioussonu-site-checkup' ),
			);
		}

		$backup = get_option( 'genisich_last_security_txt_backup' );
		if ( ! empty( $backup ) && file_exists( $backup ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_copy
			copy( $backup, $target_file );
			delete_option( 'genisich_last_security_txt_backup' );
			return array(
				'success' => true,
				'message' => __( 'Previous security.txt restored from backup.', 'genioussonu-site-checkup' ),
			);
		}

		wp_delete_file( $target_file );
		return array(
			'success' => true,
			'message' => __( 'security.txt file was removed.', 'genioussonu-site-checkup' ),
		);
	}
}
