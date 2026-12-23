<?php
/**
* Plugin Integrity Checker & Safe Plugin Deleter
 *
 * Scans installed plugins against WordPress.org API with transient caching.
 * Safely backs up plugin directory to ZIP before deactivating and deleting.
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
 * Class GENISICH_Plugin_Integrity
 */
class GENISICH_Plugin_Integrity {

	/**
	 * Transient key for caching WP.org API responses.
	 */
	const CACHE_KEY = 'genisich_plugin_integrity_cache';

	/**
	 * Cache TTL: 24 hours.
	 */
	const CACHE_TTL = 86400;

	/**
	 * Denylist of risky/unwanted plugins typically left behind after dev/migration.
	 */
	public static $unwanted_slugs = array(
		'better-search-replace' => 'Better Search Replace',
		'duplicate-page'        => 'Duplicate Page',
		'wp-file-manager'       => 'WP File Manager',
		'file-manager-advanced' => 'File Manager Advanced',
		'string-locator'        => 'String Locator',
		'database-browser'      => 'Database Browser',
		'adminer'               => 'Adminer for WordPress',
	);

	/**
	 * Detect installed plugins matching the unwanted/migration denylist.
	 *
	 * @return array
	 */
	public static function detect_unwanted_plugins() {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$all_plugins = function_exists( 'get_plugins' ) ? get_plugins() : array();
		$found       = array();

		foreach ( $all_plugins as $plugin_path => $plugin_meta ) {
			$slug = dirname( $plugin_path );
			if ( '.' === $slug || empty( $slug ) ) {
				$slug = basename( $plugin_path, '.php' );
			}

			if ( array_key_exists( $slug, self::$unwanted_slugs ) ) {
				$is_active = is_plugin_active( $plugin_path );
				$found[]   = array(
					'slug'        => $slug,
					'name'        => $plugin_meta['Name'],
					'version'     => $plugin_meta['Version'],
					'is_active'   => $is_active,
					'plugin_path' => $plugin_path,
				);
			}
		}

		if ( ! empty( $found ) ) {
			$names = array_column( $found, 'name' );
			return array(
				'status'  => 'attention',
				'plugins' => $found,
				'message' => sprintf(
					/* translators: 1: count of plugins, 2: list of names */
					__( 'Found %1$d unwanted migration/management plugin(s) installed: %2$s. It is recommended to remove these after use.', 'genioussonu-site-checkup' ),
					count( $found ),
					implode( ', ', $names )
				),
			);
		}

		return array(
			'status'  => 'done',
			'plugins' => array(),
			'message' => __( 'No leftover tools were found.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * Get directory path for storing plugin zip backups.
	 *
	 * @return string
	 */
	public static function get_plugin_backup_dir() {
		$upload_dir = wp_upload_dir();
		$base       = trailingslashit( $upload_dir['basedir'] ) . 'genioussonu-site-checkup/';
		$dir        = $base . 'plugins/';

		if ( ! file_exists( $dir ) ) {
			wp_mkdir_p( $dir );
		}

		if ( ! file_exists( $base . 'index.php' ) ) {
			file_put_contents( $base . 'index.php', "<?php\nhttp_response_code( 403 );\nexit;\n" );
		}

		// Ensure access-denial guards always exist across Apache, LiteSpeed, Nginx, and IIS.
		$htaccess_content = "<IfModule !mod_authz_core.c>\nOrder deny,allow\nDeny from all\n</IfModule>\n<IfModule mod_authz_core.c>\nRequire all denied\n</IfModule>\n";
		if ( ! file_exists( $dir . '.htaccess' ) ) {
			file_put_contents( $dir . '.htaccess', $htaccess_content );
		}

		if ( ! file_exists( $dir . 'index.php' ) ) {
			file_put_contents( $dir . 'index.php', "<?php\nhttp_response_code( 403 );\nexit;\n" );
		}

		if ( ! file_exists( $dir . 'web.config' ) ) {
			file_put_contents( $dir . 'web.config', '<configuration><system.webServer><authorization><clear /><deny users="*" /></authorization></system.webServer></configuration>' );
		}

		return $dir;
	}

	/**
	 * Zip an entire plugin directory before deletion.
	 *
	 * @param string $plugin_slug Plugin slug/directory name.
	 * @return string|false Path to created zip file or false on failure.
	 */
	public static function zip_plugin_directory( $plugin_slug ) {
		$plugin_slug  = sanitize_file_name( basename( $plugin_slug ) );
		$plugins_root = self::get_plugins_dir();
		$plugin_dir   = $plugins_root . '/' . $plugin_slug;
		if ( ! is_dir( $plugin_dir ) ) {
			return false;
		}

		// Verify plugin dir is strictly within plugins root directory.
		$real_plugin_dir = realpath( $plugin_dir );
		$real_wp_plugins = realpath( $plugins_root );
		if ( ! $real_plugin_dir || ! $real_wp_plugins || 0 !== strpos( $real_plugin_dir . '/', $real_wp_plugins . '/' ) ) {
			return false;
		}

		if ( ! class_exists( 'ZipArchive' ) ) {
			return false;
		}

		$backup_dir = self::get_plugin_backup_dir();
		$token      = wp_generate_password( 32, false, false );
		$zip_file   = $backup_dir . $plugin_slug . '-' . gmdate( 'Ymd-His' ) . '-' . $token . '.zip';

		$zip = new ZipArchive();
		if ( true !== $zip->open( $zip_file, ZipArchive::CREATE | ZipArchive::OVERWRITE ) ) {
			return false;
		}

		$files = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $real_plugin_dir, RecursiveDirectoryIterator::SKIP_DOTS ),
			RecursiveIteratorIterator::LEAVES_ONLY
		);

		$expected = 0;
		foreach ( $files as $file ) {
			if ( ! $file->isDir() ) {
				$file_path     = $file->getRealPath();
				$relative_path = substr( $file_path, strlen( $real_plugin_dir ) + 1 );
				if ( ! $zip->addFile( $file_path, $relative_path ) ) {
					$zip->close();
					wp_delete_file( $zip_file );
					return false;
				}
				++$expected;
			}
		}

		// The archive is only trusted as a restore point if every file was written.
		$archived = $zip->numFiles; // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- ZipArchive API property.
		if ( true !== $zip->close() || $archived !== $expected || ! file_exists( $zip_file ) ) {
			wp_delete_file( $zip_file );
			return false;
		}

		return $zip_file;
	}

	/**
	 * Safely delete an unwanted plugin:
	 * 1. Creates full zip backup
	 * 2. Deactivates plugin
	 * 3. Deletes directory
	 *
	 */
	public static function safe_delete_plugin( $plugin_path ) {
		if ( ! function_exists( 'delete_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$clean_path = ltrim( sanitize_text_field( $plugin_path ), '/\\' );
		$slug       = dirname( $clean_path );
		if ( '.' === $slug || empty( $slug ) ) {
			$slug = basename( $clean_path, '.php' );
		}
		$slug = sanitize_file_name( basename( $slug ) );

		// Only plugins on the known risky-plugin list may be removed through this tool.
		if ( ! array_key_exists( $slug, self::$unwanted_slugs ) ) {
			return array(
				'success' => false,
				'message' => __( 'Only plugins flagged by the Unwanted Plugins check can be removed here. Use the Plugins screen for anything else.', 'genioussonu-site-checkup' ),
			);
		}

		// Validate that the target plugin file is strictly within plugins root.
		$plugins_root       = self::get_plugins_dir();
		$full_plugin_file   = $plugins_root . '/' . $clean_path;
		$real_plugin_parent = realpath( dirname( $full_plugin_file ) );
		$real_wp_plugins    = realpath( $plugins_root );

		if ( ! $real_plugin_parent || ! $real_wp_plugins || 0 !== strpos( $real_plugin_parent . '/', $real_wp_plugins . '/' ) ) {
			return array(
				'success' => false,
				'message' => __( 'Security error: Invalid plugin file path.', 'genioussonu-site-checkup' ),
			);
		}

		// 1. Create zip backup.
		$zip_path = self::zip_plugin_directory( $slug );
		if ( ! $zip_path ) {
			return array(
				'success' => false,
				'message' => __( 'Could not create a safety zip backup of the plugin directory. Deletion aborted.', 'genioussonu-site-checkup' ),
			);
		}

		// 2. Deactivate plugin first.
		if ( is_plugin_active( $clean_path ) ) {
			deactivate_plugins( $clean_path, true );
		}

		// 3. Delete plugin directory.
		$result = delete_plugins( array( $clean_path ) );

		if ( true !== $result ) {
			return array(
				'success' => false,
				'message' => is_wp_error( $result ) ? $result->get_error_message() : __( 'WordPress could not delete the plugin files (filesystem credentials may be required). The plugin was deactivated and a zip backup was kept.', 'genioussonu-site-checkup' ),
			);
		}

		// Store last backup path in option for undo.
		update_option( 'genisich_latest_deleted_plugin_slug', $slug );
		update_option(
			'genisich_last_deleted_plugin_' . $slug,
			array(
				'zip_path'    => $zip_path,
				'plugin_path' => $clean_path,
				'deleted_at'  => current_time( 'mysql' ),
			)
		);

		return array(
			'success'  => true,
			'message'  => sprintf(
				/* translators: %s: slug */
				__( 'Plugin %s was backed up to zip and safely deleted.', 'genioussonu-site-checkup' ),
				$slug
			),
			'zip_path' => $zip_path,
		);
	}

	/**
	 * Restore a previously deleted plugin from its zip backup.
	 *
	 * @param string $slug Plugin slug.
	 * @return array
	 */
	public static function restore_plugin( $slug ) {
		$slug = sanitize_file_name( basename( $slug ) );
		$data = get_option( 'genisich_last_deleted_plugin_' . $slug );
		if ( empty( $data ) || empty( $data['zip_path'] ) || ! file_exists( $data['zip_path'] ) ) {
			return array(
				'success' => false,
				'message' => __( 'No valid zip backup found to restore this plugin.', 'genioussonu-site-checkup' ),
			);
		}

		if ( ! class_exists( 'ZipArchive' ) ) {
			return array(
				'success' => false,
				'message' => __( 'ZipArchive extension is required for restoration.', 'genioussonu-site-checkup' ),
			);
		}

		$plugins_root    = self::get_plugins_dir();
		$target_dir      = $plugins_root . '/' . $slug;
		$real_wp_plugins = realpath( $plugins_root );

		// Security: verify target cannot escape plugins root.
		if ( ! $real_wp_plugins ) {
			return array(
				'success' => false,
				'message' => __( 'Cannot resolve plugins directory.', 'genioussonu-site-checkup' ),
			);
		}

		$zip = new ZipArchive();
		if ( true === $zip->open( $data['zip_path'] ) ) {
			// Zip Slip Protection: Inspect all entry paths before extraction.
			for ( $i = 0; $i < $zip->numFiles; $i++ ) { // phpcs:ignore WordPress.NamingConventions.ValidVariableName.UsedPropertyNotSnakeCase -- ZipArchive API property.
				$entry_name = $zip->getNameIndex( $i );
				if ( false !== strpos( $entry_name, '../' ) || false !== strpos( $entry_name, '..\\' ) || 0 === strpos( $entry_name, '/' ) || 0 === strpos( $entry_name, '\\' ) ) {
					$zip->close();
					return array(
						'success' => false,
						'message' => __( 'Security error: Malicious path traversal entries detected in zip archive.', 'genioussonu-site-checkup' ),
					);
				}
			}

			// Never extract over a plugin folder that exists again (e.g. reinstalled since the delete).
			if ( file_exists( $target_dir ) ) {
				$zip->close();
				return array(
					'success' => false,
					'message' => __( 'The plugin folder already exists, so the backup was not restored over it. Remove that folder first if you want to restore this backup.', 'genioussonu-site-checkup' ),
				);
			}

			wp_mkdir_p( $target_dir );
			$extracted = $zip->extractTo( $target_dir );
			$zip->close();

			if ( true !== $extracted ) {
				return array(
					'success' => false,
					'message' => __( 'The backup zip could not be extracted. The backup file was kept.', 'genioussonu-site-checkup' ),
				);
			}

			delete_option( 'genisich_last_deleted_plugin_' . $slug );

			return array(
				'success' => true,
				'message' => sprintf(
					/* translators: %s: slug */
					__( 'Plugin %s has been restored from zip backup.', 'genioussonu-site-checkup' ),
					$slug
				),
			);
		}

		return array(
			'success' => false,
			'message' => __( 'Failed to extract plugin zip archive.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * Restore the most recently deleted plugin from zip backup.
	 *
	 * @return array
	 */
	public static function undo_last_deletion() {
		global $wpdb;

		$recent_slug = get_option( 'genisich_latest_deleted_plugin_slug', '' );

		$options_table = genisich_get_table_name( 'options' );
		if ( empty( $recent_slug ) && false !== $options_table ) {
			$options_table = esc_sql( $options_table );
			$like          = $wpdb->esc_like( 'genisich_last_deleted_plugin_' ) . '%';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; LIKE pattern is prepared.
			$row = $wpdb->get_row(
				$wpdb->prepare(
					// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; LIKE pattern uses a placeholder.
					"SELECT option_name FROM {$options_table} WHERE option_name LIKE %s ORDER BY option_id DESC LIMIT 1",
					$like
				)
			);
			if ( is_object( $row ) && isset( $row->option_name ) ) {
				$recent_slug = str_replace( 'genisich_last_deleted_plugin_', '', (string) $row->option_name );
			}
		}

		if ( empty( $recent_slug ) ) {
			foreach ( array_keys( self::$unwanted_slugs ) as $slug ) {
				if ( get_option( 'genisich_last_deleted_plugin_' . $slug ) ) {
					$recent_slug = $slug;
					break;
				}
			}
		}

		if ( empty( $recent_slug ) ) {
			return array(
				'success' => false,
				'message' => __( 'No recent plugin deletion archive found to restore.', 'genioussonu-site-checkup' ),
			);
		}

		$res = self::restore_plugin( $recent_slug );
		if ( ! empty( $res['success'] ) ) {
			delete_option( 'genisich_latest_deleted_plugin_slug' );
			delete_option( 'genisich_last_deleted_plugin_' . $recent_slug );
		}

		return $res;
	}

	/**
	 * Scan installed plugins against WordPress.org API to detect closed/abandoned plugins.
	 * Uses 24-hour transient cache to prevent performance slowdowns and rate-limiting.
	 *
	 * @param bool $force_refresh Whether to bypass transient cache.
	 * @return array
	 */
	public static function check_plugin_integrity( $force_refresh = false ) {
		if ( ! $force_refresh ) {
			$cached = get_transient( self::CACHE_KEY );
			if ( false !== $cached && is_array( $cached ) ) {
				return $cached;
			}
		}

		$settings = get_option( 'genisich_settings', array() );
		if ( empty( $settings['wporg_api_optin'] ) ) {
			return array(
				'status'  => 'pending',
				'message' => __( 'Not checked yet: this needs WordPress.org switched on in Settings.', 'genioussonu-site-checkup' ),
				'details' => array(),
			);
		}

		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		if ( ! function_exists( 'plugins_api' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
		}

		if ( ! function_exists( 'plugins_api' ) ) {
			return array(
				'status'  => 'pending',
				'message' => __( 'WordPress Plugin Information API is unavailable in this environment.', 'genioussonu-site-checkup' ),
			);
		}

		$all_plugins = function_exists( 'get_plugins' ) ? get_plugins() : array();
		$closed      = array();
		$total       = 0;
		$failed      = 0;
		$started     = microtime( true );
		$progress    = get_transient( self::CACHE_KEY . '_progress' );
		$progress    = is_array( $progress ) ? $progress : array(); // Plugins an earlier, unfinished run found open.
		$remaining   = 0;

		foreach ( $all_plugins as $plugin_file => $data ) {
			$slug = dirname( $plugin_file );
			if ( '.' === $slug || empty( $slug ) || 'genioussonu-site-checkup' === $slug ) {
				continue;
			}

			++$total;
			if ( isset( $progress[ $slug ] ) ) {
				continue;
			}
			// One request per plugin: stop well before PHP's time limit and carry on in the next run.
			if ( microtime( true ) - $started > 15 ) {
				++$remaining;
				continue;
			}
			$api = plugins_api(
				'plugin_information',
				array(
					'slug'   => $slug,
					'fields' => array( 'sections' => false ),
				)
			);

			if ( ! is_wp_error( $api ) ) {
				$progress[ $slug ] = 1;
				continue;
			}
			$error = $api->get_error_message();
			// WordPress.org answers "closed" for closed plugins and "Plugin not found." for slugs it never hosted
			// (premium or custom plugins), so "not found" only counts when the plugin says it came from WordPress.org.
			$is_closed  = 'closed' === $error;
			$is_removed = 0 === strpos( $error, 'Plugin not found' ) && ! empty( $data['PluginURI'] ) && false !== strpos( $data['PluginURI'], 'wordpress.org' );
			if ( $is_closed || $is_removed ) {
				$closed[] = array(
					'slug'    => $slug,
					'name'    => $data['Name'],
					'version' => $data['Version'],
					'reason'  => __( 'Removed or closed on WordPress.org', 'genioussonu-site-checkup' ),
				);
			} elseif ( 0 !== strpos( $error, 'Plugin not found' ) ) {
				++$failed; // Network or API error: this plugin was not checked.
			} else {
				$progress[ $slug ] = 1;
			}
		}
		if ( $remaining > 0 ) {
			set_transient( self::CACHE_KEY . '_progress', $progress, HOUR_IN_SECONDS );
		} else {
			delete_transient( self::CACHE_KEY . '_progress' );
		}

		if ( ! empty( $closed ) ) {
			$status  = 'attention';
			$message = sprintf(
				/* translators: %d: count */
				_n( '%d plugin has been closed on WordPress.org and will get no more updates. Look for a replacement.', '%d plugins have been closed on WordPress.org and will get no more updates. Look for replacements.', count( $closed ), 'genioussonu-site-checkup' ),
				count( $closed )
			);
		} elseif ( $remaining > 0 ) {
			$status  = 'pending';
			$message = sprintf(
				/* translators: 1: plugins checked so far, 2: total plugins */
				__( 'Checked %1$d of %2$d plugins so far. Run it again to finish.', 'genioussonu-site-checkup' ),
				$total - $remaining,
				$total
			);
		} elseif ( $failed > 0 ) {
			$status  = 'attention';
			$message = sprintf(
				/* translators: 1: plugins that could not be checked, 2: plugins scanned */
				__( 'Could not reach WordPress.org for %1$d of %2$d plugins. Run the check again later.', 'genioussonu-site-checkup' ),
				$failed,
				$total
			);
		} else {
			$status  = 'done';
			$message = sprintf(
				/* translators: %d: count */
				__( 'All %d installed public plugins are active and verified on WordPress.org.', 'genioussonu-site-checkup' ),
				$total
			);
		}
		$result = array(
			'status'        => $status,
			'total_scanned' => $total,
			'failed_count'  => $failed,
			'closed_count'  => count( $closed ),
			'closed_list'   => $closed,
			'last_checked'  => current_time( 'mysql' ),
			'message'       => $message,
		);

		// Cache a complete answer for 24 hours; retry an incomplete one after 15 minutes.
		set_transient( self::CACHE_KEY, $result, $failed > 0 || $remaining > 0 ? 900 : self::CACHE_TTL );

		return $result;
	}

	/**
	 * Resolve the plugins directory using WP_Filesystem or core fallback.
	 *
	 * @return string
	 */
	public static function get_plugins_dir() {
		global $wp_filesystem;
		if ( empty( $wp_filesystem ) ) {
			if ( file_exists( ABSPATH . 'wp-admin/includes/file.php' ) ) {
				require_once ABSPATH . 'wp-admin/includes/file.php';
			}
			if ( function_exists( 'WP_Filesystem' ) ) {
				WP_Filesystem();
			}
		}
		if ( $wp_filesystem && method_exists( $wp_filesystem, 'wp_plugins_dir' ) ) {
			$dir = $wp_filesystem->wp_plugins_dir();
			if ( ! empty( $dir ) ) {
				return function_exists( 'untrailingslashit' ) ? untrailingslashit( $dir ) : rtrim( $dir, '/\\' );
			}
		}
		// No WordPress function returns the plugins directory path directly; needed as fallback when filesystem is uninitialized.
		return function_exists( 'untrailingslashit' ) ? untrailingslashit( WP_PLUGIN_DIR ) : rtrim( WP_PLUGIN_DIR, '/\\' );
	}
}
