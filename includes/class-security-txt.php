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
		$real_dir  = realpath( $well_known_dir );
		$norm_dir  = function_exists( 'wp_normalize_path' ) ? wp_normalize_path( $real_dir ) : str_replace( '\\', '/', (string) $real_dir );
		$norm_root = function_exists( 'wp_normalize_path' ) ? wp_normalize_path( $doc_root ) : str_replace( '\\', '/', (string) $doc_root );
		if ( ! $real_dir || 0 !== strpos( $norm_dir, rtrim( $norm_root, '/' ) ) ) {
			return array(
				'success' => false,
				'message' => __( 'Security error: Destination directory resolves outside of the approved document root.', 'genioussonu-site-checkup' ),
			);
		}

		// Backup existing file if present for safe undo
		if ( file_exists( $target_file ) ) {
			$backup_dir = GENISICH_Htaccess_Manager::get_backup_dir();
			$backup_dst = $backup_dir . 'security-txt-' . gmdate( 'Ymd-His' ) . '.bak';
			copy( $target_file, $backup_dst );
			update_option( 'genisich_last_security_txt_backup', $backup_dst );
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
		$body .= "# Generated by GeniousSonu Site Checkup\n";
		$body .= "Contact: " . $contact . "\n";
		$body .= "Expires: " . $expires . "\n";
		$body .= "Preferred-Languages: en\n";
		$body .= "Canonical: " . esc_url_raw( $canonical ) . "\n";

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
			'success'  => true,
			'message'  => __( 'RFC 9116 security.txt successfully generated at /.well-known/security.txt.', 'genioussonu-site-checkup' ),
			'file'     => $target_file,
		);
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
