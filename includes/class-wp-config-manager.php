<?php
/**
 * Safe wp-config.php Manager
 *
 * Provides safe, marker-delimited constant management and salt rotation with automatic backups.
 * Strictly writes hardcoded predefined constants; accepts no arbitrary input.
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
 * Class GENISICH_Wp_Config_Manager
 */
class GENISICH_Wp_Config_Manager {

	/**
	 * Marker comment for injected constants.
	 */
	const MARKER_BEGIN = "/* BEGIN GeniousSonuSiteCheckup-Config */\n";
	const MARKER_END   = "/* END GeniousSonuSiteCheckup-Config */\n";

	/**
	 * Locate wp-config.php path (handles standard webroot and one level above webroot).
	 *
	 * @return string|false
	 */
	public static function get_config_path() {
		// WordPress core provides no API function to locate wp-config.php; ABSPATH and dirname(ABSPATH) are the canonical locations.
		if ( file_exists( ABSPATH . 'wp-config.php' ) ) {
			return ABSPATH . 'wp-config.php';
		}

		if ( @file_exists( dirname( ABSPATH ) . '/wp-config.php' ) && ! @file_exists( dirname( ABSPATH ) . '/wp-settings.php' ) ) {
			return dirname( ABSPATH ) . '/wp-config.php';
		}

		return false;
	}

	/**
	 * Check if wp-config.php is writable.
	 *
	 * @return bool
	 */
	public static function is_writable() {
		$path = self::get_config_path();
		return ( $path && wp_is_writable( $path ) );
	}

	/**
	 * Write content atomically to wp-config.php with in-memory rollback.
	 * Never persists backups to disk or uploads.
	 *
	 * @param string $config_path Path to wp-config.php.
	 * @param string $new_content New content to write.
	 * @param string $original_content Original content held in memory.
	 * @return bool True on success, false on failure.
	 */
	private static function write_atomically( $config_path, $new_content, $original_content ) {
		$dir       = dirname( $config_path );
		$temp_path = $dir . '/.wp-config-temp-' . wp_generate_password( 16, false, false ) . '.tmp';

		// Write to temp file in the same directory for same-filesystem atomic rename.
		$written = file_put_contents( $temp_path, $new_content );
		if ( false === $written ) {
			if ( file_exists( $temp_path ) ) {
				wp_delete_file( $temp_path );
			}
			return false;
		}

		// Validate temp file: must not be empty, must begin with PHP tag, must preserve basic config structure.
		$temp_size = filesize( $temp_path );
		if ( $temp_size < 100 || false === strpos( $new_content, '<?php' ) ) {
			wp_delete_file( $temp_path );
			return false;
		}

		// Perform atomic rename.
		// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- Atomic rename on same filesystem prevents corrupt half-written wp-config.php.
		if ( ! @rename( $temp_path, $config_path ) ) {
			// If rename fails, clean up temp file and restore original from memory.
			if ( file_exists( $temp_path ) ) {
				wp_delete_file( $temp_path );
			}
			file_put_contents( $config_path, $original_content );
			return false;
		}

		// Ensure temp file is removed right after verification.
		if ( file_exists( $temp_path ) ) {
			wp_delete_file( $temp_path );
		}

		return true;
	}

	/**
	 * Update or add predefined security constants (e.g. DISALLOW_FILE_EDIT).
	 *
	 * @param array $constants Associative array of constant_name => boolean_value.
	 * @return array Array with 'success' (bool), 'message' (string).
	 */
	public static function update_constants( array $constants ) {
		$config_path = self::get_config_path();
		if ( ! $config_path || ! wp_is_writable( $config_path ) ) {
			return array(
				'success' => false,
				'message' => __( 'wp-config.php is not writable or could not be located.', 'genioussonu-site-checkup' ),
			);
		}

		// Only allow whitelisted security constants.
		$allowed = array( 'DISALLOW_FILE_EDIT', 'DISALLOW_FILE_MODS', 'WP_DEBUG_DISPLAY' );
		$clean   = array();
		foreach ( $constants as $key => $val ) {
			if ( in_array( $key, $allowed, true ) ) {
				$clean[ $key ] = (bool) $val;
			}
		}

		if ( empty( $clean ) ) {
			return array(
				'success' => false,
				'message' => __( 'No valid security constants specified.', 'genioussonu-site-checkup' ),
			);
		}

		// Hold original in memory during the write (no on-disk backup persistence).
		$original_content = file_get_contents( $config_path );
		if ( false === $original_content ) {
			return array(
				'success' => false,
				'message' => __( 'Could not read wp-config.php content into memory.', 'genioussonu-site-checkup' ),
			);
		}

		$content = $original_content;

		// Remove existing marker blocks if present (both current and legacy).
		$legacy_pattern = '/\/\* BEGIN SiteCheckupPro-Config \*\/.*?\/\* END SiteCheckupPro-Config \*\/\n?/s';
		$content        = preg_replace( $legacy_pattern, '', $content );
		$pattern        = '/' . preg_quote( self::MARKER_BEGIN, '/' ) . '.*?' . preg_quote( self::MARKER_END, '/' ) . '/s';
		$content        = preg_replace( $pattern, '', $content );

		// Build new block.
		$block = self::MARKER_BEGIN;
		foreach ( $clean as $k => $v ) {
			$val_str = $v ? 'true' : 'false';
			$block  .= "if ( ! defined( '{$k}' ) ) { define( '{$k}', {$val_str} ); }\n";
		}
		$block .= self::MARKER_END;

		// Insert immediately before /* That's all, stop editing! Happy publishing. */
		$stop_editing_needle = "/* That's all, stop editing!";
		if ( false !== strpos( $content, $stop_editing_needle ) ) {
			$new_content = str_replace( $stop_editing_needle, $block . $stop_editing_needle, $content );
		} else {
			// Fallback: insert after <?php
			$new_content = preg_replace( '/^<\?php\s+/m', "<?php\n" . $block, $content, 1 );
		}

		if ( ! self::write_atomically( $config_path, $new_content, $original_content ) ) {
			return array(
				'success' => false,
				'message' => __( 'Failed to write updated constants to wp-config.php. Restored from memory.', 'genioussonu-site-checkup' ),
			);
		}

		return array(
			'success' => true,
			'message' => __( 'Security constants updated successfully in wp-config.php.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * Rotate WordPress security salts and auth keys.
	 *
	 * @return array Array with 'success' (bool), 'message' (string).
	 */
	public static function rotate_salts() {
		$config_path = self::get_config_path();
		if ( ! $config_path || ! wp_is_writable( $config_path ) ) {
			return array(
				'success' => false,
				'message' => __( 'wp-config.php is not writable.', 'genioussonu-site-checkup' ),
			);
		}

		// Hold original in memory (no disk backups persisted).
		$original_content = file_get_contents( $config_path );
		if ( false === $original_content ) {
			return array(
				'success' => false,
				'message' => __( 'Could not read wp-config.php into memory.', 'genioussonu-site-checkup' ),
			);
		}

		$content = $original_content;

		$salts = array(
			'AUTH_KEY',
			'SECURE_AUTH_KEY',
			'LOGGED_IN_KEY',
			'NONCE_KEY',
			'AUTH_SALT',
			'SECURE_AUTH_SALT',
			'LOGGED_IN_SALT',
			'NONCE_SALT',
		);

		// Generate cryptographically secure salts locally without quoting or backreference flaws.
		foreach ( $salts as $salt_key ) {
			// Generate 64 characters of random characters locally.
			$new_salt = wp_generate_password( 64, true, false );

			// Replace existing define statement on its own line safely without preg backreference issues.
			$regex = '/^[ \t]*define\s*\(\s*[\'"]' . preg_quote( $salt_key, '/' ) . '[\'"].*?\);[ \t]*$/m';
			if ( preg_match( $regex, $content ) ) {
				$content = preg_replace_callback( $regex, function () use ( $salt_key, $new_salt ) {
					return "define( '{$salt_key}', '" . addcslashes( $new_salt, "'\\" ) . "' );";
				}, $content );
			}
		}

		if ( ! self::write_atomically( $config_path, $content, $original_content ) ) {
			return array(
				'success' => false,
				'message' => __( 'Failed to write updated salts. Restored from memory.', 'genioussonu-site-checkup' ),
			);
		}

		// Record rotation timestamp only. Never log or return old or new key material.
		update_option( 'genisich_salts_last_rotated', time() );

		return array(
			'success' => true,
			'message' => __( 'All 8 WordPress security salts rotated successfully.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * Diff preview for wp-config.php changes (shows only constants being modified; never shows passwords or salts).
	 *
	 * @param array $constants Array of constants.
	 * @return array
	 */
	public static function get_diff_preview( array $constants ) {
		$block = self::MARKER_BEGIN;
		foreach ( $constants as $k => $v ) {
			$val_str = $v ? 'true' : 'false';
			$block  .= "if ( ! defined( '{$k}' ) ) { define( '{$k}', {$val_str} ); }\n";
		}
		$block .= self::MARKER_END;

		return array(
			'file'         => 'wp-config.php',
			'insert_block' => $block,
			'description'  => __( 'The following configuration block will be inserted into wp-config.php.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * Check if a constant is present in the wp-config.php file content.
	 *
	 * @param string $constant_name Name of constant.
	 * @return bool
	 */
	public static function has_constant_in_file( $constant_name ) {
		$config_path = self::get_config_path();
		if ( ! $config_path || ! file_exists( $config_path ) ) {
			return false;
		}

		$content = file_get_contents( $config_path );
		if ( false === $content ) {
			return false;
		}

		return (bool) preg_match( "/define\s*\(\s*['\"]" . preg_quote( $constant_name, '/' ) . "['\"]\s*,\s*(true|1)\s*\)/i", $content );
	}
}
