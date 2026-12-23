<?php
/**
* Safe Task Execution Engine
 *
 * Enforces capabilities (genisich_capability()), mutex locking to prevent concurrent runs (TOCTOU),
 * re-authentication verification for file modifications, atomic backup gating (24-48h recency),
 * state snapshot HMAC integrity verification, redacted audit logging, and undo operations.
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
 * Class GENISICH_Task_Runner
 */
class GENISICH_Task_Runner {

	/**
	 * Transients in which scanners cache their result; cleared whenever the task runs or is undone.
	 */
	const SCANNER_CACHES = array(
		'file_permissions_audit'       => 'genisich_file_perms_cache',
		'php_server_restrictions'      => 'genisich_php_restrictions_cache',
		'db_prefix_check'              => 'genisich_db_prefix_cache',
		'tls_cert_depth_check'         => 'genisich_tls_depth_cache',
		'email_domain_auth_check'      => 'genisich_email_auth_cache',
		'wp_debug_display_check'       => 'genisich_debug_display_cache',
		'core_checksum_integrity'      => 'genisich_core_checksums',
		'plugin_integrity_check'       => 'genisich_plugin_integrity_cache',
		'vulnerability_database_check' => 'genisich_vulnerability_cache',
	);

	/**
	 * Every answer a read-only check may give. All of them mean the check itself ran.
	 */
	const CHECK_RESULTS = array( 'done', 'attention', 'failed', 'informational', 'not_applicable', 'pending' );

	/**
	 * Run a task safely following Validate -> Authorize -> Perform -> Verify -> Log -> Recover.
	 *
	 * @param string      $task_id       Task identifier.
	 * @param string|null $reauth_token  Optional single-use re-auth token.
	 * @param bool        $force_refresh Whether to bypass and bust transient cache.
	 * @return array Result payload.
	 */
	public static function run( $task_id, $reauth_token = null, $force_refresh = true ) {
		// 1. Strict capability enforcement: hard-require the Site Checkup capability.
		if ( ! current_user_can( genisich_capability() ) ) {
			return array(
				'success' => false,
				'message' => __( 'Permission denied. Administrator capabilities required.', 'genioussonu-site-checkup' ),
			);
		}

		$task = GENISICH_Task_Registry::get_instance()->get( $task_id );
		if ( ! $task ) {
			return array(
				'success' => false,
				'message' => __( 'Task not found in registry.', 'genioussonu-site-checkup' ),
			);
		}

		// Guides and manual items have nothing to run; do not record them as failed.
		if ( ! $task->is_runnable() ) {
			return array(
				'success' => false,
				'message' => __( 'This item is a guide. Open it and follow the steps.', 'genioussonu-site-checkup' ),
			);
		}

		// 2. Concurrency Mutex Lock: Prevent concurrent executions of the same task.
		$lock_key = 'genisich_task_lock_' . sanitize_key( $task_id );
		if ( get_transient( $lock_key ) ) {
			return array(
				'success' => false,
				'message' => __( 'This task is currently being executed by another process. Please wait.', 'genioussonu-site-checkup' ),
			);
		}
		set_transient( $lock_key, true, 30 ); // 30-second TTL

		try {
			// 3. Re-Authentication requirement for destructive tasks (when enabled in settings).
			$settings = get_option( 'genisich_settings', array() );
			if ( ! empty( $settings['require_password_confirmation'] ) && ! empty( $task->requires_reauth ) ) {
				if ( class_exists( 'GENISICH_Session_Manager' ) ) {
					$valid_reauth = GENISICH_Session_Manager::validate_and_consume_reauth_token( $reauth_token );
					if ( ! $valid_reauth ) {
						return array(
							'success'         => false,
							'reauth_required' => true,
							'message'         => __( 'Administrator password confirmation is required before executing this destructive action.', 'genioussonu-site-checkup' ),
						);
					}
				}
			}

			// 4. Atomic Backup guard enforcement for file-modifying tasks.
			if ( $task->requires_backup ) {
				if ( ! GENISICH_Backup_Guard::has_recent_backup() ) {
					$backup_info = GENISICH_Backup_Guard::get_backup_status();
					return array(
						'success'         => false,
						'backup_required' => true,
						'backup_info'     => $backup_info,
						'message'         => __( 'A verified backup taken within the last 48 hours is required before running this file-modifying task.', 'genioussonu-site-checkup' ),
					);
				}
			}

			// 5. Capture before snapshot and compute HMAC integrity hash.
			$before_status = $task->get_live_status( false );
			$auth_salt     = function_exists( 'wp_salt' ) ? wp_salt( 'auth' ) : 'genisich_salt';
			$snapshot_hash = hash_hmac( 'sha256', wp_json_encode( $before_status ), $auth_salt );

			// Cache-busting for scanners, done after the 'before' snapshot so a Run click scans once, not three times.
			if ( $force_refresh || 'instant' === $task->sub_type ) {
				if ( isset( self::SCANNER_CACHES[ $task_id ] ) ) {
					delete_transient( self::SCANNER_CACHES[ $task_id ] );
				}
				wp_cache_delete( 'genisich_task_status_' . $task_id, 'genioussonu-site-checkup' );
				delete_transient( $task->status_cache_key() );
			}

			// 6. Execute task callback (Perform).
			$result = $task->run( $force_refresh );
			if ( class_exists( 'GENISICH_HTTP_Verifier' ) ) {
				GENISICH_HTTP_Verifier::clear_memory_cache(); // Live checks must see the change just made.
			}

			// Determine if the run itself succeeded (not whether the site passed the check).
			// - Explicit 'success: true' from the callback (write/action tasks).
			// - 'status: done' — check passed.
			// - 'status: attention' or 'failed' for instant (scanner) tasks — scan ran fine and returned findings.
			//   'attention' and 'failed' are valid scan findings, not execution crashes.
			$result_status             = isset( $result['status'] ) ? $result['status'] : '';
			$run_returned_success_flag = ! empty( $result['success'] );
			$is_scanner                = ( 'instant' === $task->sub_type );
			$is_success                = $run_returned_success_flag
				|| 'done' === $result_status
				|| ( $is_scanner && in_array( $result_status, self::CHECK_RESULTS, true ) );
			$message                   = isset( $result['message'] ) ? $result['message'] : '';

			// 7. Post-action verification (Verify).
			$new_status    = 'pending';
			$verified_live = false;

			// If the task has an independent HTTP-level verifier available, execute it:
			$http_verification = class_exists( 'GENISICH_HTTP_Verifier' )
				? GENISICH_HTTP_Verifier::verify_task( $task_id, true )
				: array(
					'verified' => false,
					'status'   => 'pending',
					'message'  => '',
				);

			if ( ! empty( $http_verification['message'] ) && 'No HTTP verification procedure defined for this task.' !== $http_verification['message'] ) {
				// This is an HTTP-verifiable task!
				if ( ! empty( $http_verification['verified'] ) ) {
					$new_status    = 'done'; // Applied & Verified
					$verified_live = true;
					$message       = $http_verification['message'];
				} elseif ( $is_success ) {
					// Write / apply action succeeded, but live verification could NOT confirm enforcement!
					// Must be Applied, Not Verified (applied_unverified). NEVER falsely show 'done'!
					$new_status = 'applied_unverified';
					$message    = $http_verification['message'];
				} else {
					$new_status = 'failed';
				}
			} else {
				// Non-HTTP verifiable task (e.g. instant scanners, runtime filter tasks)
				if ( $is_success && $run_returned_success_flag && 'instant' === $task->sub_type ) {
					self::update_db_status( $task_id, 'done', $task->automation_level );
				}

				// The run above refreshed any cached result, so read it back instead of scanning again.
				$after_status = $task->get_live_status( false );

				if ( $is_success ) {
					$live_st = isset( $after_status['status'] ) ? $after_status['status'] : 'done';
					if ( 'done' === $live_st ) {
						$new_status    = 'done';
						$verified_live = true;
					} elseif ( 'instant' === $task->sub_type ) {
						$new_status    = in_array( $live_st, self::CHECK_RESULTS, true ) ? $live_st : 'attention';
						$verified_live = true;
					} elseif ( 'writes_files' === $task->sub_type ) {
						// File write succeeded but live check not confirmed
						$new_status = 'applied_unverified';
					} else {
						$new_status = $live_st;
					}
					if ( ! empty( $after_status['message'] ) ) {
						$message = $after_status['message'];
					}
				} else {
					$new_status = isset( $result['status'] ) ? $result['status'] : 'failed';
					if ( ! in_array( $new_status, array( 'attention', 'pending', 'failed', 'not_applicable' ), true ) ) {
						$new_status = 'failed';
					}
				}
			}

			if ( ! isset( $after_status ) ) {
				$after_status = array(
					'status'  => $new_status,
					'message' => $message,
				);
			}

			// 8. Record to redacted audit log (Log).
			GENISICH_Audit_Log::log(
				$task_id,
				'run',
				$before_status,
				$after_status,
				'failed' === $new_status && 'check' !== $task->get_kind() ? 'failed' : 'success', // A check that found something still ran.
				$message
			);

			// 9. Update task status in database with snapshot hash.
			$metadata = array(
				'snapshot_hash' => $snapshot_hash,
				'before_status' => $before_status,
				'after_status'  => $after_status,
			);
			self::update_db_status( $task_id, $new_status, $task->automation_level, null, null, $metadata );

			if ( 'done' === $new_status ) {
				$completed_count = (int) get_option( 'genisich_completed_tasks_count', 0 ) + 1;
				update_option( 'genisich_completed_tasks_count', $completed_count );
			}

			$now = current_time( 'mysql' );
			return array(
				'success'      => true,
				'task_id'      => $task_id,
				'status'       => $new_status,
				'message'      => $message,
				'live_message' => $message,
				'last_run_at'  => $now,
				'has_undo'     => $task->has_undo,
				'live_data'    => isset( $after_status['data'] ) ? $after_status['data'] : ( isset( $result['data'] ) ? $result['data'] : ( isset( $result['summary'] ) ? $result['summary'] : ( isset( $after_status['issues'] ) ? $after_status['issues'] : null ) ) ),
			);

		} catch ( \Throwable $e ) {
			GENISICH_Audit_Log::log(
				$task_id,
				'run',
				isset( $before_status ) ? $before_status : null,
				array( 'error' => $e->getMessage() ),
				'failed',
				$e->getMessage()
			);

			self::update_db_status( $task_id, 'failed', $task->automation_level );

			return array(
				'success' => false,
				'status'  => 'failed',
				'message' => $e->getMessage(),
			);
		} finally {
			// Always release mutex lock!
			delete_transient( $lock_key );
		}
	}

	/**
	 * Undo a previously executed task with snapshot integrity & stale check.
	 *
	 * @param string      $task_id      Task identifier.
	 * @param string|null $reauth_token Optional re-auth token.
	 * @return array
	 */
	public static function undo( $task_id, $reauth_token = null ) {
		if ( ! current_user_can( genisich_capability() ) ) {
			return array(
				'success' => false,
				'message' => __( 'Permission denied. Administrator capabilities required.', 'genioussonu-site-checkup' ),
			);
		}

		$task = GENISICH_Task_Registry::get_instance()->get( $task_id );
		if ( ! $task || ! $task->has_undo ) {
			return array(
				'success' => false,
				'message' => __( 'This task does not support undo operations.', 'genioussonu-site-checkup' ),
			);
		}

		$lock_key = 'genisich_task_lock_' . sanitize_key( $task_id );
		if ( get_transient( $lock_key ) ) {
			return array(
				'success' => false,
				'message' => __( 'This task is currently being modified. Please wait.', 'genioussonu-site-checkup' ),
			);
		}
		set_transient( $lock_key, true, 30 );

		try {
			// Re-Auth check for destructive undos (when enabled in settings).
			$settings = get_option( 'genisich_settings', array() );
			if ( ! empty( $settings['require_password_confirmation'] ) && ! empty( $task->requires_reauth ) ) {
				if ( class_exists( 'GENISICH_Session_Manager' ) ) {
					$valid_reauth = GENISICH_Session_Manager::validate_and_consume_reauth_token( $reauth_token );
					if ( ! $valid_reauth ) {
						return array(
							'success'         => false,
							'reauth_required' => true,
							'message'         => __( 'Administrator password confirmation is required before undoing destructive actions.', 'genioussonu-site-checkup' ),
						);
					}
				}
			}

			// Stale snapshot & tamper validation.
			$db_record = self::get_db_record( $task_id );
			$metadata  = ( $db_record && ! empty( $db_record->metadata ) ) ? json_decode( $db_record->metadata, true ) : null;

			if ( ! empty( $metadata['snapshot_hash'] ) && ! empty( $metadata['before_status'] ) ) {
				$auth_salt     = function_exists( 'wp_salt' ) ? (string) wp_salt( 'auth' ) : 'genisich_salt';
				$expected_hash = hash_hmac( 'sha256', (string) wp_json_encode( $metadata['before_status'] ), $auth_salt );
				if ( ! hash_equals( (string) $expected_hash, (string) $metadata['snapshot_hash'] ) ) {
					return array(
						'success' => false,
						'message' => __( 'Security error: Snapshot integrity check failed (tampered snapshot detected). Undo aborted.', 'genioussonu-site-checkup' ),
					);
				}
			}

			$before_status = $task->get_live_status();

			$result     = $task->undo();
			$is_success = ! empty( $result['success'] );
			$message    = isset( $result['message'] ) ? $result['message'] : '';

			// The undo changed the site: forget cached live checks and this task's cached status.
			if ( class_exists( 'GENISICH_HTTP_Verifier' ) ) {
				GENISICH_HTTP_Verifier::clear_memory_cache();
			}
			delete_transient( $task->status_cache_key() );
			if ( isset( self::SCANNER_CACHES[ $task_id ] ) ) {
				delete_transient( self::SCANNER_CACHES[ $task_id ] );
			}
			$after_status = $task->get_live_status();

			GENISICH_Audit_Log::log(
				$task_id,
				'undo',
				$before_status,
				$after_status,
				$is_success ? 'success' : 'failed',
				$message
			);

			if ( $is_success ) {
				self::update_db_status( $task_id, 'pending', $task->automation_level );
			}

			return array(
				'success'      => $is_success,
				'task_id'      => $task_id,
				'status'       => $is_success ? 'pending' : 'failed',
				'message'      => $message,
				'live_message' => isset( $after_status['message'] ) ? $after_status['message'] : $message,
			);

		} catch ( \Throwable $e ) {
			return array(
				'success' => false,
				'message' => $e->getMessage(),
			);
		} finally {
			delete_transient( $lock_key );
		}
	}

	/**
	 * Retrieve database status record.
	 *
	 * @param string $task_id Task ID.
	 * @return object|null
	 */
	public static function get_db_record( $task_id ) {
		global $wpdb;
		$table_name = genisich_get_table_name( 'task_status' );
		if ( false === $table_name ) {
			return null;
		}
		$table_name = esc_sql( $table_name );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table identifier is allowlisted and escaped; task ID is prepared.
		return $wpdb->get_row(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; task ID is prepared.
				"SELECT * FROM {$table_name} WHERE task_id = %s LIMIT 1",
				$task_id
			)
		);
	}

	/**
	 * Re-sign stored undo snapshots for new salts. Salt rotation calls this, because snapshots are signed with
	 * wp_salt( 'auth' ) and would otherwise all fail their tamper check, so no earlier fix could be undone.
	 *
	 * @param string $new_auth_salt The value wp_salt( 'auth' ) will have after rotation (new AUTH_KEY . AUTH_SALT).
	 * @return int Number of snapshots re-signed.
	 */
	public static function resign_snapshots( $new_auth_salt ) {
		global $wpdb;
		$table_name = genisich_get_table_name( 'task_status' );
		if ( false === $table_name || '' === (string) $new_auth_salt ) {
			return 0;
		}
		$table_name = esc_sql( $table_name );
		$old_salt   = function_exists( 'wp_salt' ) ? (string) wp_salt( 'auth' ) : 'genisich_salt';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; values are prepared.
		$rows = $wpdb->get_results( $wpdb->prepare( "SELECT task_id, metadata FROM {$table_name} WHERE metadata LIKE %s", '%snapshot_hash%' ) );
		$done = 0;
		foreach ( (array) $rows as $row ) {
			$meta = json_decode( (string) $row->metadata, true );
			if ( empty( $meta['snapshot_hash'] ) || ! isset( $meta['before_status'] ) ) {
				continue;
			}
			$payload = (string) wp_json_encode( $meta['before_status'] );
			// Only snapshots that are genuine under the current salts are carried over.
			if ( ! hash_equals( hash_hmac( 'sha256', $payload, $old_salt ), (string) $meta['snapshot_hash'] ) ) {
				continue;
			}
			$meta['snapshot_hash'] = hash_hmac( 'sha256', $payload, (string) $new_auth_salt );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->update( $table_name, array( 'metadata' => wp_json_encode( $meta ) ), array( 'task_id' => $row->task_id ) );
			++$done;
		}
		return $done;
	}

	/**
	 * Update status record in genisich_task_status table.
	 *
	 * @param string      $task_id          Task ID.
	 * @param string      $status           Status string.
	 * @param string      $automation_level Automation level.
	 * @param string|null $note             Optional note.
	 * @param string|null $next_reminder_at Optional reminder timestamp.
	 * @param array|null  $metadata         Optional metadata array.
	 * @return bool
	 */
	public static function update_db_status( $task_id, $status, $automation_level = 'A', $note = null, $next_reminder_at = null, $metadata = null ) {
		if ( class_exists( 'GENISICH_Plugin' ) ) {
			GENISICH_Plugin::flush_task_status_cache();
		}
		global $wpdb;

		$table_name = genisich_get_table_name( 'task_status' );
		if ( false === $table_name ) {
			return false;
		}
		$table_name = esc_sql( $table_name );
		$user_id    = get_current_user_id();
		$now        = current_time( 'mysql' );

		$data = array(
			'task_id'          => sanitize_key( $task_id ),
			'status'           => sanitize_key( $status ),
			'automation_level' => sanitize_text_field( $automation_level ),
			'last_run_at'      => $now,
			'last_run_by'      => absint( $user_id ),
		);

		if ( null !== $note ) {
			$data['note'] = wp_kses_post( $note );
		}

		if ( null !== $next_reminder_at ) {
			// Store reminders as UTC MySQL datetimes; anything unparseable clears the reminder.
			$reminder_ts              = $next_reminder_at ? strtotime( (string) $next_reminder_at ) : false;
			$data['next_reminder_at'] = $reminder_ts ? gmdate( 'Y-m-d H:i:s', $reminder_ts ) : null;
		}

		if ( null !== $metadata ) {
			$data['metadata'] = wp_json_encode( $metadata );
		}

		wp_cache_delete( 'genisich_task_status_' . $task_id, 'genioussonu-site-checkup' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, PluginCheck.Security.DirectDB.UnescapedDBParameter -- Table identifier is allowlisted and escaped; task ID is prepared.
		$exists = $wpdb->get_var(
			$wpdb->prepare(
				// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- Table identifier is allowlisted and escaped; task ID is prepared.
				"SELECT id FROM {$table_name} WHERE task_id = %s LIMIT 1",
				$task_id
			)
		);

		if ( $exists ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			return false !== $wpdb->update( $table_name, $data, array( 'task_id' => $task_id ) );
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
			return false !== $wpdb->insert( $table_name, $data );
		}
	}
}
