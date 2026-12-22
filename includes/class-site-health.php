<?php
/**
 * WordPress Dashboard widget and Site Health integration.
 *
 * Shows Site Checkup's results where administrators already look: a widget on the main
 * Dashboard, a test in Tools > Site Health, and a section in Site Health > Info. The widget and
 * the test are off unless switched on in Settings.
 *
 * The Dashboard widget only reads a stored summary of the last checkup, so it never slows
 * down the Dashboard. The summary is saved whenever the checklist is evaluated in full
 * (opening Site Checkup) and by the Site Health test when it is more than a day old.
 *
 * @package GeniousSonu_Site_Checkup
 * @since   1.6.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class GENISICH_Site_Health
 */
class GENISICH_Site_Health {

	/**
	 * Option holding the summary of the last full checkup.
	 */
	const SNAPSHOT_OPTION = 'genisich_status_summary';

	/**
	 * Checks whose findings make the Site Health result critical rather than recommended.
	 */
	const CRITICAL_CHECKS = array(
		'vulnerability_database_check',
		'scan_rogue_admins',
		'scan_exposed_files',
		'plugin_integrity_check',
		'core_checksum_integrity',
		'scan_uploads_executables',
	);

	/**
	 * How many problems the Dashboard widget lists by name.
	 */
	const WIDGET_LIST_MAX = 5;

	/**
	 * Register hooks.
	 */
	public static function init() {
		add_filter( 'site_status_tests', array( __CLASS__, 'register_test' ) );
		add_filter( 'debug_information', array( __CLASS__, 'debug_information' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'register_widget' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_widget_style' ) );
	}

	/**
	 * Whether results may appear outside Site Checkup's own screen. Off by default, because clients
	 * who share wp-admin would see security findings without context.
	 *
	 * @return bool
	 */
	public static function show_in_wp_admin() {
		$settings = get_option( 'genisich_settings', array() );
		return is_array( $settings ) && ! empty( $settings['show_wp_dashboard'] );
	}

	/**
	 * Remember a summary of the checklist each time it is evaluated in full.
	 *
	 * Uses the same rules as the dashboard: "done" counts toward coverage, and a check "found a
	 * problem" when it failed or its live result needs attention.
	 *
	 * @param array $tasks Tasks as returned by GENISICH_Task::to_array().
	 */
	public static function save_snapshot( array $tasks ) {
		$failed   = array();
		$problems = array();
		$done     = 0;
		$todo     = 0;
		foreach ( $tasks as $task ) {
			$id     = isset( $task['id'] ) ? (string) $task['id'] : '';
			$status = isset( $task['status'] ) ? $task['status'] : '';
			$live   = isset( $task['live_status'] ) ? $task['live_status'] : '';
			if ( 'done' === $status ) {
				++$done;
			}
			if ( 'failed' === $status ) {
				$failed[] = $id;
			} elseif ( in_array( $live, array( 'attention', 'failed' ), true ) && ! in_array( $status, array( 'done', 'not_applicable' ), true ) ) {
				$problems[] = $id;
			} elseif ( in_array( $status, array( 'needs_action', 'needs_host_or_manual', 'pending', 'applied_unverified' ), true ) ) {
				++$todo;
			}
		}

		update_option(
			self::SNAPSHOT_OPTION,
			array(
				'checked_at' => time(),
				'done'       => $done,
				'total'      => count( $tasks ),
				'problems'   => array_merge( $failed, $problems ),
				'todo'       => $todo,
			),
			false
		);
	}

	/**
	 * Summary of the last checkup, or null if Site Checkup has not run yet.
	 *
	 * @param bool $refresh_if_stale Re-run the checklist first when the summary is over a day old
	 *                               (only for a user who may use Site Checkup, so results match theirs).
	 * @return array|null
	 */
	public static function get_snapshot( $refresh_if_stale = false ) {
		$snap  = get_option( self::SNAPSHOT_OPTION );
		$stale = ! is_array( $snap ) || empty( $snap['checked_at'] ) || (int) $snap['checked_at'] < time() - DAY_IN_SECONDS;
		if ( $stale && $refresh_if_stale && current_user_can( genisich_capability() ) && class_exists( 'GENISICH_Rest_Controller' ) ) {
			GENISICH_Rest_Controller::get_instance()->get_tasks_catalog(); // Saves a fresh summary.
			$snap = get_option( self::SNAPSHOT_OPTION );
		}
		if ( ! is_array( $snap ) || ! isset( $snap['total'], $snap['done'], $snap['checked_at'] ) ) {
			return null;
		}
		$snap['problems'] = isset( $snap['problems'] ) && is_array( $snap['problems'] ) ? $snap['problems'] : array();
		$snap['todo']     = isset( $snap['todo'] ) ? (int) $snap['todo'] : 0;
		$snap['pct']      = $snap['total'] > 0 ? (int) round( $snap['done'] / $snap['total'] * 100 ) : 0;
		return $snap;
	}

	/**
	 * Link to the Site Checkup dashboard, optionally showing one check.
	 *
	 * @param string $task_id Check to show (the dashboard filters its list to it).
	 * @return string
	 */
	public static function dashboard_url( $task_id = '' ) {
		$args = array( 'page' => 'genioussonu-site-checkup' );
		if ( '' !== $task_id ) {
			$args['task'] = $task_id;
		}
		return add_query_arg( $args, admin_url( 'admin.php' ) );
	}

	/**
	 * Title of a check, in the current user's language.
	 *
	 * @param string $task_id Check ID.
	 * @return string
	 */
	private static function task_title( $task_id ) {
		$task = class_exists( 'GENISICH_Task_Registry' ) ? GENISICH_Task_Registry::get_instance()->get( $task_id ) : null;
		return $task ? $task->title : $task_id;
	}

	/**
	 * "Last checked 3 hours ago."
	 *
	 * @param array $snap Summary.
	 * @return string
	 */
	private static function checked_ago( array $snap ) {
		/* translators: %s: time since the last checkup, e.g. "3 hours" */
		return sprintf( __( 'Last checked %s ago.', 'genioussonu-site-checkup' ), human_time_diff( (int) $snap['checked_at'] ) );
	}

	/**
	 * Add the test to Tools > Site Health > Status.
	 *
	 * @param array $tests Site Health tests.
	 * @return array
	 */
	public static function register_test( $tests ) {
		if ( ! self::show_in_wp_admin() ) {
			return $tests;
		}
		$tests['direct']['genisich_security_checks'] = array(
			'label' => __( 'Site Checkup security checks', 'genioussonu-site-checkup' ),
			'test'  => array( __CLASS__, 'run_test' ),
		);
		return $tests;
	}

	/**
	 * Site Health result: critical for a finding such as a known vulnerability or an unknown
	 * administrator, recommended for other findings, good when no check found a problem.
	 *
	 * @return array
	 */
	public static function run_test() {
		$snap   = self::get_snapshot( true );
		$result = array(
			'label'       => '',
			'status'      => 'good',
			'badge'       => array(
				'label' => __( 'Security', 'genioussonu-site-checkup' ),
				'color' => 'blue',
			),
			'description' => '',
			'actions'     => sprintf( '<p><a href="%s">%s</a></p>', esc_url( self::dashboard_url() ), esc_html__( 'Open Site Checkup', 'genioussonu-site-checkup' ) ),
			'test'        => 'genisich_security_checks',
		);

		if ( ! $snap ) {
			$result['status']      = 'recommended';
			$result['label']       = __( 'Site Checkup has not checked this site yet', 'genioussonu-site-checkup' );
			$result['description'] = '<p>' . esc_html__( 'Open Site Checkup once to run its security checks. The results then appear here.', 'genioussonu-site-checkup' ) . '</p>';
			return $result;
		}

		$problems = $snap['problems'];
		$progress = sprintf(
			/* translators: 1: number of checks done, 2: total number of checks */
			_n( '%1$d of %2$d security check is done.', '%1$d of %2$d security checks are done.', (int) $snap['total'], 'genioussonu-site-checkup' ),
			(int) $snap['done'],
			(int) $snap['total']
		);

		if ( empty( $problems ) ) {
			$result['label']       = __( 'Site Checkup found no security problems', 'genioussonu-site-checkup' );
			$result['description'] = '<p>' . esc_html( $progress . ' ' . self::checked_ago( $snap ) ) . '</p>';
			if ( $snap['todo'] > 0 ) {
				$result['description'] .= '<p>' . esc_html(
					sprintf(
						/* translators: %d: number of hardening steps not applied yet */
						_n( '%d more hardening step is available in Site Checkup.', '%d more hardening steps are available in Site Checkup.', $snap['todo'], 'genioussonu-site-checkup' ),
						$snap['todo']
					)
				) . '</p>';
			}
			return $result;
		}

		$result['status'] = array_intersect( $problems, self::CRITICAL_CHECKS ) ? 'critical' : 'recommended';
		$result['label']  = sprintf(
			/* translators: %d: number of checks that found a problem */
			_n( 'Site Checkup found %d security problem', 'Site Checkup found %d security problems', count( $problems ), 'genioussonu-site-checkup' ),
			count( $problems )
		);
		$items = '';
		foreach ( $problems as $id ) {
			$items .= sprintf( '<li><a href="%s">%s</a></li>', esc_url( self::dashboard_url( $id ) ), esc_html( self::task_title( $id ) ) );
		}
		$result['description'] = '<p>' . esc_html__( 'These checks found something that needs your attention:', 'genioussonu-site-checkup' ) . '</p>'
			. '<ul class="ul-disc">' . $items . '</ul>'
			. '<p>' . esc_html( $progress . ' ' . self::checked_ago( $snap ) ) . '</p>';
		return $result;
	}

	/**
	 * Add a "Site Checkup" section to Tools > Site Health > Info (included in "Copy site info").
	 *
	 * The custom login address is never shown, only whether one is set.
	 *
	 * @param array $info Debug information sections.
	 * @return array
	 */
	public static function debug_information( $info ) {
		$snap = self::get_snapshot();
		$slug = class_exists( 'GENISICH_Login_Renamer' ) ? GENISICH_Login_Renamer::get_login_slug() : '';

		$info['genioussonu-site-checkup'] = array(
			'label'  => __( 'Site Checkup', 'genioussonu-site-checkup' ),
			'fields' => array(
				'version'      => array(
					'label' => __( 'Version', 'genioussonu-site-checkup' ),
					'value' => defined( 'GENISICH_VERSION' ) ? GENISICH_VERSION : '',
				),
				'checks_done'  => array(
					'label' => __( 'Checks done', 'genioussonu-site-checkup' ),
					'value' => $snap ? sprintf( '%1$d / %2$d (%3$d%%)', $snap['done'], $snap['total'], $snap['pct'] ) : __( 'Not checked yet', 'genioussonu-site-checkup' ),
				),
				'problems'     => array(
					'label' => __( 'Checks that found a problem', 'genioussonu-site-checkup' ),
					'value' => $snap ? ( $snap['problems'] ? implode( ', ', $snap['problems'] ) : __( 'None', 'genioussonu-site-checkup' ) ) : '-',
				),
				'last_checked' => array(
					'label' => __( 'Last checkup', 'genioussonu-site-checkup' ),
					'value' => $snap ? wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), (int) $snap['checked_at'] ) : __( 'Never', 'genioussonu-site-checkup' ),
				),
				'login_url'    => array(
					'label' => __( 'Custom login URL', 'genioussonu-site-checkup' ),
					'value' => '' !== $slug ? __( 'Enabled', 'genioussonu-site-checkup' ) : __( 'Disabled', 'genioussonu-site-checkup' ),
				),
				'web_server'   => array(
					'label' => __( 'Server rules', 'genioussonu-site-checkup' ),
					'value' => class_exists( 'GENISICH_Htaccess_Manager' ) ? GENISICH_Htaccess_Manager::get_server_type() : '',
				),
			),
		);
		return $info;
	}

	/**
	 * Add the widget to the main Dashboard for users who may use Site Checkup.
	 */
	public static function register_widget() {
		if ( self::show_in_wp_admin() && current_user_can( genisich_capability() ) ) {
			wp_add_dashboard_widget( 'genisich_dashboard_widget', __( 'Site Checkup', 'genioussonu-site-checkup' ), array( __CLASS__, 'render_widget' ) );
		}
	}

	/**
	 * Load the widget's stylesheet on the Dashboard only.
	 *
	 * @param string $hook Current admin page.
	 */
	public static function enqueue_widget_style( $hook ) {
		if ( 'index.php' === $hook && self::show_in_wp_admin() && current_user_can( genisich_capability() ) ) {
			wp_enqueue_style( 'genisich-dashboard-widget', GENISICH_PLUGIN_URL . 'admin/assets/css/dashboard-widget.css', array(), GENISICH_VERSION );
		}
	}

	/**
	 * Dashboard widget: coverage, the checks that found a problem, and a link in.
	 */
	public static function render_widget() {
		$snap = self::get_snapshot();
		echo '<div class="genisich-dw">';

		if ( ! $snap ) {
			echo '<p>' . esc_html__( 'Site Checkup has not checked this site yet. The first checkup takes a few seconds and changes nothing.', 'genioussonu-site-checkup' ) . '</p>';
			printf( '<p><a class="button button-primary" href="%s">%s</a></p>', esc_url( self::dashboard_url() ), esc_html__( 'Run your first checkup', 'genioussonu-site-checkup' ) );
			echo '</div>';
			return;
		}

		printf(
			'<p class="genisich-dw-score"><span class="genisich-dw-pct">%1$s</span> <span class="genisich-dw-label">%2$s</span></p>',
			esc_html( $snap['pct'] . '%' ),
			esc_html(
				sprintf(
					/* translators: 1: number of checks done, 2: total number of checks */
					_n( '%1$d of %2$d security check done', '%1$d of %2$d security checks done', (int) $snap['total'], 'genioussonu-site-checkup' ),
					(int) $snap['done'],
					(int) $snap['total']
				)
			)
		);
		printf(
			'<progress class="genisich-dw-bar" max="100" value="%1$d" aria-label="%2$s">%1$d%%</progress>',
			(int) $snap['pct'],
			esc_attr__( 'Security checks done', 'genioussonu-site-checkup' )
		);

		$problems = $snap['problems'];
		if ( $problems ) {
			printf(
				'<h3 class="genisich-dw-heading">%s</h3>',
				esc_html(
					sprintf(
						/* translators: %d: number of checks that found a problem */
						_n( '%d check found a problem', '%d checks found a problem', count( $problems ), 'genioussonu-site-checkup' ),
						count( $problems )
					)
				)
			);
			echo '<ul class="genisich-dw-list">';
			foreach ( array_slice( $problems, 0, self::WIDGET_LIST_MAX ) as $id ) {
				printf( '<li><a href="%s">%s</a></li>', esc_url( self::dashboard_url( $id ) ), esc_html( self::task_title( $id ) ) );
			}
			echo '</ul>';
			$more = count( $problems ) - self::WIDGET_LIST_MAX;
			if ( $more > 0 ) {
				printf(
					'<p class="genisich-dw-more"><a href="%s">%s</a></p>',
					esc_url( self::dashboard_url() ),
					/* translators: %d: number of further checks that found a problem */
					esc_html( sprintf( _n( 'and %d more', 'and %d more', $more, 'genioussonu-site-checkup' ), $more ) )
				);
			}
		} else {
			echo '<p class="genisich-dw-ok"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> ' . esc_html__( 'No check found a problem.', 'genioussonu-site-checkup' ) . '</p>';
		}

		if ( $snap['todo'] > 0 ) {
			printf(
				'<p class="genisich-dw-todo">%s</p>',
				esc_html(
					sprintf(
						/* translators: %d: number of hardening steps not applied yet */
						_n( '%d more hardening step is waiting.', '%d more hardening steps are waiting.', $snap['todo'], 'genioussonu-site-checkup' ),
						$snap['todo']
					)
				)
			);
		}

		printf(
			'<div class="genisich-dw-foot"><a class="button button-primary" href="%1$s">%2$s</a> <span class="genisich-dw-time">%3$s</span></div>',
			esc_url( self::dashboard_url() ),
			esc_html__( 'Open Site Checkup', 'genioussonu-site-checkup' ),
			esc_html( self::checked_ago( $snap ) )
		);
		echo '</div>';
	}
}
