<?php
/**
 * Safe wp-config.php Manager
 *
 * Provides safe, marker-delimited constant management and salt rotation with automatic backups.
 * Strictly writes hardcoded predefined constants; accepts no arbitrary input.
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
 * Class GENISICH_Wp_Config_Manager
 */
class GENISICH_Wp_Config_Manager {

	/**
	 * Marker comment for injected constants.
	 */
	const MARKER_BEGIN = "/* BEGIN SiteCheckup-Config */\n";
	const MARKER_END   = "/* END SiteCheckup-Config */\n";

	/**
	 * Locate wp-config.php path (handles standard webroot and one level above webroot).
	 *
	 * @return string|false
	 */
	public static function get_config_path() {
		// No WordPress function returns the wp-config.php file path; needed for locating and securing wp-config.php.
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
		// Never write a file PHP cannot parse: that would take the whole site down.
		if ( function_exists( 'token_get_all' ) ) {
			try {
				token_get_all( $new_content, TOKEN_PARSE );
			} catch ( \ParseError $e ) {
				return false;
			}
		}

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

		// Keep the original permissions: a fresh temp file is usually 0644, which would expose DB credentials.
		$original_perms = @fileperms( $config_path ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		if ( false !== $original_perms ) {
			@chmod( $temp_path, $original_perms & 0777 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_chmod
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

		// Make the next request (and the live verification probe) read the new file, not an opcache copy.
		if ( function_exists( 'opcache_invalidate' ) ) {
			opcache_invalidate( $config_path, true );
		}

		// Put the file back if the site now answers with a server error. A blocked loopback is not treated as one.
		$health = GENISICH_Htaccess_Manager::run_health_check();
		if ( ! $health['healthy'] && $health['status_code'] >= 500 ) {
			if ( strlen( $original_content ) !== file_put_contents( $config_path, $original_content ) ) {
				file_put_contents( $config_path, $original_content, LOCK_EX ); // One more try before giving up.
			}
			if ( function_exists( 'opcache_invalidate' ) ) {
				opcache_invalidate( $config_path, true );
			}
			return false;
		}

		return true;
	}

	/**
	 * Constants the site defines itself, ignoring anything inside comments.
	 *
	 * @param string $content wp-config.php content without this plugin's block.
	 * @param array  $names   Constant names to look for.
	 * @return array Constant name => true, false, or null when the value is not a plain boolean.
	 */
	private static function get_own_constants( $content, array $names ) {
		if ( function_exists( 'token_get_all' ) ) {
			$code = '';
			foreach ( token_get_all( $content ) as $token ) {
				if ( ! is_array( $token ) ) {
					$code .= $token;
				} elseif ( T_COMMENT !== $token[0] && T_DOC_COMMENT !== $token[0] ) {
					$code .= $token[1];
				}
			}
			$content = $code;
		}

		$found = array();
		foreach ( $names as $name ) {
			$pattern = "/\\bdefine\\s*\\(\\s*['\"]{$name}['\"]\\s*,\\s*([^),]+)|\\bconst\\s+{$name}\\s*=\\s*([^;]+)/i";
			if ( preg_match( $pattern, $content, $m ) ) {
				$value          = strtolower( trim( end( $m ) ) );
				$found[ $name ] = in_array( $value, array( 'true', '1' ), true ) ? true : ( in_array( $value, array( 'false', '0' ), true ) ? false : null );
			}
		}
		return $found;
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

		// Merge with constants already managed in our block(s), so changing one never drops another.
		// Earlier releases used other marker names ending in "SiteCheckup" or "SiteCheckupPro".
		$block_pattern = '/\/\* BEGIN ([A-Za-z]*SiteCheckup(?:Pro)?)-Config \*\/.*?\/\* END \1-Config \*\/\r?\n?/s';
		$managed       = array();
		if ( preg_match_all( $block_pattern, $content, $blocks ) ) {
			foreach ( $blocks[0] as $existing_block ) {
				if ( preg_match_all( "/define\(\s*'([A-Z_]+)'\s*,\s*(true|false)\s*\)/", $existing_block, $defs, PREG_SET_ORDER ) ) {
					foreach ( $defs as $def ) {
						if ( in_array( $def[1], $allowed, true ) ) {
							$managed[ $def[1] ] = ( 'true' === $def[2] );
						}
					}
				}
			}
		}
		$content = preg_replace( $block_pattern, '', $content );

		$wp_defaults = array(
			'DISALLOW_FILE_EDIT' => false,
			'DISALLOW_FILE_MODS' => false,
			'WP_DEBUG_DISPLAY'   => true,
		);

		// A constant the site sets itself must never be defined a second time: PHP would print
		// "Constant already defined" at the top of every page. This also cleans up older blocks.
		$own_values = self::get_own_constants( $content, $allowed );
		$conflicts  = array();
		foreach ( $clean as $k => $v ) {
			// Asking for the WordPress default is an Undo: it only removes our own line, so it never conflicts.
			if ( $wp_defaults[ $k ] !== $v && array_key_exists( $k, $own_values ) && $own_values[ $k ] !== $v ) {
				$conflicts[] = $k;
			}
		}
		if ( ! empty( $conflicts ) ) {
			return array(
				'success' => false,
				'message' => sprintf(
					/* translators: %s: constant names */
					__( 'wp-config.php already sets %s on its own line, and that line takes priority. Change or remove that line in wp-config.php, then run this task again.', 'genioussonu-site-checkup' ),
					implode( ', ', $conflicts )
				),
			);
		}

		// A value equal to the WordPress default means "no longer managed": drop it from the block.
		foreach ( $clean as $k => $v ) {
			if ( $wp_defaults[ $k ] === $v ) {
				unset( $managed[ $k ] );
			} else {
				$managed[ $k ] = $v;
			}
		}
		$managed = array_diff_key( $managed, $own_values );

		// Build new block (omitted entirely when nothing is managed).
		$block = '';
		if ( ! empty( $managed ) ) {
			$block = self::MARKER_BEGIN;
			foreach ( $managed as $k => $v ) {
				$val_str = $v ? 'true' : 'false';
				$block  .= "if ( ! defined( '{$k}' ) ) { define( '{$k}', {$val_str} ); }\n";
			}
			$block .= self::MARKER_END;
		}

		// Insert right before WordPress loads, so every define() of the site's own has already run and the
		// "if not defined" guard works. Files without a recognisable place are left alone.
		if ( '' === $block ) {
			$new_content = $content;
		} elseif ( preg_match( '/^[ \t]*(?:require|include)(?:_once)?\b[^;\r\n]*wp-settings\.php/m', $content, $place, PREG_OFFSET_CAPTURE ) ) {
			$new_content = substr_replace( $content, $block, $place[0][1], 0 );
		} elseif ( false !== strpos( $content, "/* That's all, stop editing!" ) ) {
			$new_content = substr_replace( $content, $block, strpos( $content, "/* That's all, stop editing!" ), 0 );
		} else {
			return array(
				'success' => false,
				'message' => __( 'wp-config.php has an unusual layout, so it was not changed. Add the setting by hand, or ask your host.', 'genioussonu-site-checkup' ),
			);
		}

		if ( $new_content === $original_content ) {
			return array(
				'success' => true,
				'message' => __( 'No change was needed in wp-config.php.', 'genioussonu-site-checkup' ),
			);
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
		$rotated   = 0;
		$new_salts = array();
		foreach ( $salts as $salt_key ) {
			// Generate 64 characters of random characters locally.
			$new_salt               = wp_generate_password( 64, true, false );
			$new_salts[ $salt_key ] = $new_salt;

			// Replace the define statement on its own line. Tolerates CRLF line endings and a trailing // comment.
			$regex    = '/^[ \t]*define\s*\(\s*[\'"]' . preg_quote( $salt_key, '/' ) . '[\'"].*?\);[ \t]*(?:\/\/[^\r\n]*)?(\r?)$/m';
			$count    = 0;
			$content  = preg_replace_callback(
				$regex,
				function ( $m ) use ( $salt_key, $new_salt ) {
					return "define( '{$salt_key}', '" . addcslashes( $new_salt, "'\\" ) . "' );" . $m[1];
				},
				$content,
				1,
				$count
			);
			$rotated += $count;
		}

		if ( count( $salts ) !== $rotated ) {
			return array(
				'success' => false,
				'message' => sprintf(
					/* translators: 1: number of salts found, 2: number expected */
					__( 'Salts were not rotated: only %1$d of %2$d salt definitions could be located in wp-config.php. No changes were written. Generate new salts at https://api.wordpress.org/secret-key/1.1/salt/ and replace them manually.', 'genioussonu-site-checkup' ),
					$rotated,
					count( $salts )
				),
			);
		}

		// Stored API keys are encrypted with a key derived from AUTH_KEY + AUTH_SALT (wp_salt( 'auth' )).
		// Re-encrypt them for the new salts now, or every saved key would stop decrypting.
		$settings         = get_option( 'genisich_settings', array() );
		$updated_settings = is_array( $settings ) ? $settings : array();
		if ( class_exists( 'GENISICH_Encryption' ) ) {
			$new_master = $new_salts['AUTH_KEY'] . $new_salts['AUTH_SALT'];
			foreach ( GENISICH_Encryption::stored_secret_contexts() as $setting_key => $info ) {
				if ( empty( $updated_settings[ $setting_key ] ) ) {
					continue;
				}
				$plain = GENISICH_Encryption::decrypt( $updated_settings[ $setting_key ], $info );
				$re    = '' !== $plain ? GENISICH_Encryption::encrypt( $plain, $info, $new_master ) : '';
				if ( '' !== $re ) {
					$updated_settings[ $setting_key ] = $re;
				}
			}
		}

		if ( ! self::write_atomically( $config_path, $content, $original_content ) ) {
			return array(
				'success' => false,
				'message' => __( 'Failed to write updated salts. Restored from memory.', 'genioussonu-site-checkup' ),
			);
		}

		if ( $updated_settings !== $settings ) {
			update_option( 'genisich_settings', $updated_settings );
		}
		if ( class_exists( 'GENISICH_Task_Runner' ) ) {
			GENISICH_Task_Runner::resign_snapshots( $new_salts['AUTH_KEY'] . $new_salts['AUTH_SALT'] );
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
