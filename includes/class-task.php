<?php
/**
* Task Value Object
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
 * Class GENISICH_Task
 */
class GENISICH_Task {

	/**
	 * Task ID.
	 *
	 * @var string
	 */
	public $id;

	/**
	 * SOP Section key.
	 *
	 * @var string
	 */
	public $section;

	/**
	 * Human-readable title.
	 *
	 * @var string
	 */
	public $title;

	/**
	 * Detailed description.
	 *
	 * @var string
	 */
	public $description;

	/**
	 * Automation level: 'A' (Automated), 'B' (Guided), 'C' (Manual), 'D' (Report).
	 *
	 * @var string
	 */
	public $automation_level;

	/**
	 * Sub-type for batch runner gating:
	 * 'instant' (safe, non-file writing) vs 'writes_files' (edits config/.htaccess) vs 'guided' vs 'manual'.
	 *
	 * @var string
	 */
	public $sub_type;

	/**
	 * Does this task require a recent (24-48h) backup before running?
	 *
	 * @var bool
	 */
	public $requires_backup = false;

	/**
	 * Does this task require password re-authentication before executing?
	 *
	 * @var bool
	 */
	public $requires_reauth = false;

	/**
	 * Can this task be undone?
	 *
	 * @var bool
	 */
	public $has_undo = false;

	/**
	 * Does this task support a pre-execution diff preview?
	 *
	 * @var bool
	 */
	public $has_diff = false;

	/**
	 * Run callback.
	 *
	 * @var callable
	 */
	protected $run_callback;

	/**
	 * Undo callback.
	 *
	 * @var callable
	 */
	protected $undo_callback;

	/**
	 * Status callback.
	 *
	 * @var callable
	 */
	protected $status_callback;

	/**
	 * Diff preview callback.
	 *
	 * @var callable
	 */
	protected $diff_callback;

	/**
	 * Deep link / guide URL or action for Level B tasks.
	 *
	 * @var string|array
	 */
	public $guide_data = array();

	/**
	 * Equivalent Nginx configuration snippet (for .htaccess tasks).
	 *
	 * @var string
	 */
	public $nginx_snippet = '';

	/**
	 * Seconds to reuse a computed status for, for checks too slow to run on every page load (0 = never cache).
	 *
	 * @var int
	 */
	public $status_cache_ttl = 0;

	/**
	 * Constructor.
	 *
	 * @param array $args Task arguments.
	 */
	public function __construct( array $args ) {
		$this->id               = isset( $args['id'] ) ? sanitize_key( $args['id'] ) : '';
		$this->section          = isset( $args['section'] ) ? sanitize_key( $args['section'] ) : 'general_check';
		$this->title            = isset( $args['title'] ) ? $args['title'] : '';
		$this->description      = isset( $args['description'] ) ? $args['description'] : '';
		$this->automation_level = isset( $args['automation_level'] ) ? strtoupper( $args['automation_level'] ) : 'A';
		$this->sub_type         = isset( $args['sub_type'] ) ? $args['sub_type'] : 'instant';
		$this->requires_backup  = ! empty( $args['requires_backup'] );
		$this->requires_reauth  = ! empty( $args['requires_reauth'] );
		$this->has_undo         = ! empty( $args['has_undo'] );
		$this->has_diff         = ! empty( $args['has_diff'] );
		$this->run_callback     = isset( $args['run_callback'] ) ? $args['run_callback'] : null;
		$this->undo_callback    = isset( $args['undo_callback'] ) ? $args['undo_callback'] : null;
		$this->status_callback  = isset( $args['status_callback'] ) ? $args['status_callback'] : null;
		$this->diff_callback    = isset( $args['diff_callback'] ) ? $args['diff_callback'] : null;
		$this->guide_data       = isset( $args['guide_data'] ) ? $args['guide_data'] : array();
		$this->nginx_snippet    = isset( $args['nginx_snippet'] ) ? $args['nginx_snippet'] : '';
		$this->status_cache_ttl = isset( $args['status_cache_ttl'] ) ? absint( $args['status_cache_ttl'] ) : 0;
	}

	/**
	 * Transient key holding this task's cached status (see $status_cache_ttl).
	 *
	 * @return string
	 */
	public function status_cache_key() {
		return 'genisich_status_' . $this->id;
	}

	/**
	 * Whether this task does something when run (guides and manual items do not).
	 *
	 * @return bool
	 */
	public function is_runnable() {
		return is_callable( $this->run_callback );
	}

	/**
	 * Execute the task.
	 *
	 * @param bool $force_refresh Whether to bypass transient cache.
	 * @return array Array with 'success' (bool), 'message' (string), 'data' (array).
	 */
	public function run( $force_refresh = true ) {
		if ( is_callable( $this->run_callback ) ) {
			return call_user_func( $this->run_callback, $force_refresh );
		}

		return array(
			'success' => false,
			'message' => __( 'No run callback registered for this task.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * Undo the task action.
	 *
	 * @return array Array with 'success' (bool), 'message' (string).
	 */
	public function undo() {
		if ( is_callable( $this->undo_callback ) ) {
			return call_user_func( $this->undo_callback );
		}

		return array(
			'success' => false,
			'message' => __( 'No undo callback registered for this task.', 'genioussonu-site-checkup' ),
		);
	}

	/**
	 * Get current live status of this task.
	 *
	 * @param bool $force_refresh Whether to bypass transient cache.
	 * @return array Status payload.
	 */
	public function get_live_status( $force_refresh = false ) {
		if ( is_callable( $this->status_callback ) ) {
			if ( $this->status_cache_ttl && ! $force_refresh ) {
				$cached = get_transient( $this->status_cache_key() );
				if ( is_array( $cached ) ) {
					return $cached;
				}
			}
			try {
				$res = call_user_func( $this->status_callback, $force_refresh );
				if ( ! is_array( $res ) ) {
					return array(
						'status'  => 'pending',
						'message' => '',
					);
				}
				if ( $this->status_cache_ttl ) {
					set_transient( $this->status_cache_key(), $res, $this->status_cache_ttl );
				}
				return $res;
			} catch ( \Throwable $e ) {
				if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
					// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- This call is reachable only when WP_DEBUG is enabled.
					error_log( sprintf( '[Site Checkup] Error evaluating live status for task "%s": %s in %s:%d', $this->id, $e->getMessage(), $e->getFile(), $e->getLine() ) );
				}
				return array(
					'status'  => 'attention',
					/* translators: %s: environmental notice / error message */
					'message' => sprintf( __( 'Check encountered an environmental notice: %s', 'genioussonu-site-checkup' ), $e->getMessage() ),
				);
			}
		}

		return array(
			'status'  => 'pending',
			'message' => '',
		);
	}

	/**
	 * Get diff preview for file-modifying tasks.
	 *
	 * @return array Diff preview payload.
	 */
	public function get_diff() {
		if ( is_callable( $this->diff_callback ) ) {
			return call_user_func( $this->diff_callback );
		}

		return array(
			'file'    => '',
			'current' => '',
			'diff'    => '',
		);
	}

	/**
	 * Serialize task into array representation for UI/REST.
	 *
	 * @param object|array|null $db_status Current database status record if available.
	 * @param bool              $force_refresh Whether to bypass transient cache on live evaluation.
	 * @return array
	 */
	public function to_array( $db_status = null, $force_refresh = false ) {
		$db_obj = is_array( $db_status ) ? (object) $db_status : ( is_object( $db_status ) ? $db_status : null );
		$live   = $this->get_live_status( $force_refresh );

		$status           = isset( $live['status'] ) ? $live['status'] : ( $db_obj && isset( $db_obj->status ) ? $db_obj->status : 'pending' );
		$last_run_at      = $db_obj && isset( $db_obj->last_run_at ) ? $db_obj->last_run_at : null;
		$note             = $db_obj && isset( $db_obj->note ) ? $db_obj->note : '';
		$next_reminder_at = $db_obj && isset( $db_obj->next_reminder_at ) ? $db_obj->next_reminder_at : null;
		$live_message     = isset( $live['message'] ) ? $live['message'] : '';
		$is_na            = isset( $live['is_na'] ) ? (bool) $live['is_na'] : false;

		// A manual checklist item the admin marked done stays done, unless its own check found a problem.
		if ( 'C' === $this->automation_level && $db_obj && isset( $db_obj->status ) && 'done' === $db_obj->status && in_array( $status, array( 'pending', 'needs_action', '' ), true ) ) {
			$status = 'done';
		}

		$supports_htaccess = class_exists( 'GENISICH_Htaccess_Manager' ) ? GENISICH_Htaccess_Manager::supports_htaccess() : true;
		$has_nginx_tier2   = class_exists( 'GENISICH_Htaccess_Manager' ) ? GENISICH_Htaccess_Manager::has_nginx_tier2() : false;

		$is_level_a          = ( 'A' === $this->automation_level && is_callable( $this->run_callback ) );
		$can_apply_automated = $is_level_a;
		if ( ! $supports_htaccess && ! empty( $this->nginx_snippet ) ) {
			if ( $has_nginx_tier2 ) {
				$can_apply_automated = $is_level_a;
				$is_na               = false;
			} else {
				$can_apply_automated = false;
				$is_na               = false;
				if ( empty( $live_message ) || 'not_applicable' === $status ) {
					$live_message = __( 'Cannot be applied automatically on this hosting setup — manual step required.', 'genioussonu-site-checkup' );
				}
				if ( 'not_applicable' === $status || 'pending' === $status ) {
					$status = ( $db_obj && in_array( $db_obj->status, array( 'done', 'applied_unverified' ), true ) ) ? $db_obj->status : 'needs_host_or_manual';
				}
			}
		}

		// Keep a stored "applied, not verified", except where the live check reads the server file itself and knows better.
		$reads_file = 'writes_files' === $this->sub_type && $supports_htaccess;
		if ( $db_obj && 'applied_unverified' === $db_obj->status && 'done' !== $status && ! $reads_file ) {
			$status = 'applied_unverified';
		}

		// Overdue reminder check (e.g. 15-day credential rotation or 6-month GSC review)
		if ( $next_reminder_at && strtotime( $next_reminder_at ) <= time() ) {
			$status = 'needs_action';
			/* translators: %s: due date/time string */
			$live_message = sprintf( __( 'Overdue reminder: scheduled review was due on %s.', 'genioussonu-site-checkup' ), $next_reminder_at );
		}

		// Resolve into the 7 Honest Task Result States
		$honest_status     = $status;
		$status_label      = '';
		$plugin_capability = '';

		if ( $is_na || 'not_applicable' === $status ) {
			$honest_status     = 'not_applicable';
			$status_label      = __( 'Not Applicable in this environment', 'genioussonu-site-checkup' );
			$plugin_capability = __( 'Not applicable in this environment (.local, localhost, or non-HTTPS).', 'genioussonu-site-checkup' );
		} elseif ( 'failed' === $status || ( $db_obj && 'failed' === $db_obj->status && 'done' !== $status ) ) {
			$honest_status     = 'failed';
			$status_label      = __( 'Failed', 'genioussonu-site-checkup' );
			$plugin_capability = __( 'Review the error details, resolve system permissions or host restrictions, and retry.', 'genioussonu-site-checkup' );
		} elseif ( 'done' === $status ) {
			$honest_status     = 'done';
			$status_label      = __( 'Done & Verified', 'genioussonu-site-checkup' );
			$plugin_capability = __( 'Active and verified; plugin continuously verifies live status.', 'genioussonu-site-checkup' );
		} elseif ( 'applied_unverified' === $status ) {
			$honest_status     = 'applied_unverified';
			$status_label      = __( 'Applied, Not Verified', 'genioussonu-site-checkup' );
			$plugin_capability = __( 'Directive applied; click Check Now to verify live HTTP response.', 'genioussonu-site-checkup' );
		} elseif ( 'informational' === $status || 'D' === $this->automation_level || 'report' === $this->sub_type || ! empty( $live['is_info_only'] ) ) {
			$honest_status     = 'informational';
			$status_label      = __( 'Informational', 'genioussonu-site-checkup' );
			$plugin_capability = __( 'Informational audit report providing visibility without modifying site files.', 'genioussonu-site-checkup' );
		} elseif ( $can_apply_automated ) {
			$honest_status     = 'needs_action';
			$status_label      = __( 'Needs Action (auto-fix available)', 'genioussonu-site-checkup' );
			$plugin_capability = __( 'Can be fixed automatically: click Run to apply and verify.', 'genioussonu-site-checkup' );
		} else {
			$honest_status = 'needs_host_or_manual';
			$status_label  = __( 'Needs Host or Manual', 'genioussonu-site-checkup' );
			if ( ! $supports_htaccess && ! empty( $this->nginx_snippet ) && ! $has_nginx_tier2 ) {
				$plugin_capability = __( 'Provides copy-ready Nginx server block snippet and live HTTP verification.', 'genioussonu-site-checkup' );
			} elseif ( 'B' === $this->automation_level ) {
				$plugin_capability = __( 'Provides guided step-by-step procedure and deep-links; plugin validates configuration status.', 'genioussonu-site-checkup' );
			} else {
				$plugin_capability = __( 'Manual SOP checklist tracking with audit notes and reminder alerts.', 'genioussonu-site-checkup' );
			}
		}

		// The capability hint is returned separately (shown in the details drawer); it only stands in
		// for the live message when the check had nothing specific to say.
		if ( empty( $live_message ) ) {
			$live_message = $plugin_capability;
		}

		$can_verify = ( 'writes_files' === $this->sub_type || ! empty( $this->nginx_snippet ) || in_array( $this->id, array( 'block_user_enumeration', 'hide_wordpress_fingerprint', 'security_headers_csp', 'security_txt_check', 'login_url_rename', 'disable_file_edit', 'wp_debug_display_check', 'vulnerability_database_check' ), true ) );

		$live_data = isset( $live['data'] ) ? $live['data'] : ( isset( $live['plugins'] ) ? array( 'plugins' => $live['plugins'] ) : ( isset( $live['vulnerable'] ) ? array( 'vulnerable' => $live['vulnerable'] ) : null ) );

		return array(
			'id'                  => $this->id,
			// What the check itself reported ('attention' = it found something), before the display mapping
			// above folds "found a problem" and "fix not applied yet" into one 'needs_action' state.
			'live_status'         => isset( $live['status'] ) ? (string) $live['status'] : '',
			'plugin_capability'   => $plugin_capability,
			'section'             => $this->section,
			'title'               => $this->title,
			'description'         => $this->description,
			'automation_level'    => $this->automation_level,
			'sub_type'            => $this->sub_type,
			'requires_backup'     => $this->requires_backup,
			'requires_reauth'     => $this->requires_reauth,
			'has_undo'            => $this->has_undo,
			'has_diff'            => $this->has_diff,
			'guide_data'          => $this->guide_data,
			'nginx_snippet'       => $this->nginx_snippet,
			'status'              => $honest_status,
			'status_label'        => $status_label,
			'live_message'        => $live_message,
			'live_data'           => $live_data,
			'is_na'               => ( 'not_applicable' === $honest_status ),
			'last_run_at'         => $last_run_at,
			'note'                => $note,
			'next_reminder_at'    => $next_reminder_at,
			'can_verify'          => $can_verify,
			'can_apply_automated' => $can_apply_automated,
			'supports_htaccess'   => $supports_htaccess,
			'has_nginx_tier2'     => $has_nginx_tier2,
		);
	}
}
