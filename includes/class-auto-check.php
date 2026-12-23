<?php
/**
 * Automatic daily check.
 *
 * Optional and off by default. Repeats the read-only checks once a day and remembers what changed, so the
 * Overview can say "this is new since yesterday". It never fixes anything, emails anyone or shows a notice.
 *
 * @package Site_Checkup
 * @author  SK Sahinur Islam
 * @link    https://wordpress.org/plugins/genioussonu-site-checkup/
 * @since   1.7.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class GENISICH_Auto_Check
 */
class GENISICH_Auto_Check {

	const HOOK        = 'genisich_auto_check';
	const OPTION      = 'genisich_auto_check_result';
	const MAX_CHANGES = 20;

	/**
	 * Checks about the person looking at the page. Nobody is signed in while WP-Cron runs.
	 */
	const PERSONAL_CHECKS = array( 'session_governance' );

	/**
	 * Register the cron callback.
	 */
	public static function init() {
		add_action( self::HOOK, array( __CLASS__, 'run' ) );
	}

	/**
	 * Whether the owner switched the daily check on.
	 *
	 * @return bool
	 */
	public static function is_enabled() {
		$settings = get_option( 'genisich_settings', array() );
		return is_array( $settings ) && ! empty( $settings['auto_check'] );
	}

	/**
	 * Make the cron event match the setting.
	 */
	public static function sync_schedule() {
		$next = wp_next_scheduled( self::HOOK );
		if ( self::is_enabled() ) {
			if ( ! $next ) {
				wp_schedule_event( time() + 60, 'daily', self::HOOK );
			}
		} elseif ( $next ) {
			wp_clear_scheduled_hook( self::HOOK );
		}
	}

	/**
	 * Run the checks and record what changed since the last automatic run.
	 */
	public static function run() {
		if ( ! self::is_enabled() || ! class_exists( 'GENISICH_Rest_Controller' ) ) {
			return;
		}
		$catalog = GENISICH_Rest_Controller::get_instance()->get_tasks_catalog();
		$saved   = get_option( self::OPTION, array() );
		update_option( self::OPTION, self::compare( is_array( $saved ) ? $saved : array(), $catalog['tasks'], time() ), false );
	}

	/**
	 * Work out what is newly wrong and what has been put right.
	 *
	 * @param array $saved Result of the previous run, or an empty array.
	 * @param array $tasks Tasks as returned by GENISICH_Task::to_array().
	 * @param int   $now   Current time.
	 * @return array 'ran_at', 'problems' (check IDs) and 'changes' (newest first).
	 */
	public static function compare( array $saved, array $tasks, $now ) {
		$problems = array();
		$done     = array();
		foreach ( $tasks as $task ) {
			if ( in_array( $task['id'], self::PERSONAL_CHECKS, true ) ) {
				continue;
			}
			if ( in_array( $task['status'], array( 'done', 'informational' ), true ) ) {
				$done[] = $task['id'];
			} elseif ( GENISICH_Task::found_problem( $task ) ) {
				$problems[] = $task['id'];
			}
		}

		$changes = array();
		if ( isset( $saved['problems'] ) && is_array( $saved['problems'] ) ) { // The first run has nothing to compare with.
			foreach ( array_diff( $problems, $saved['problems'] ) as $id ) {
				$changes[] = array(
					'id'   => $id,
					'type' => 'new',
					'at'   => $now,
				);
			}
			// A check that merely could not run this time has not been solved.
			foreach ( array_intersect( $saved['problems'], $done ) as $id ) {
				$changes[] = array(
					'id'   => $id,
					'type' => 'solved',
					'at'   => $now,
				);
			}
		}
		$earlier = isset( $saved['changes'] ) && is_array( $saved['changes'] ) ? $saved['changes'] : array();

		return array(
			'ran_at'   => $now,
			'problems' => $problems,
			'changes'  => array_slice( array_merge( $changes, $earlier ), 0, self::MAX_CHANGES ),
		);
	}

	/**
	 * What the Overview needs to show.
	 *
	 * @return array
	 */
	public static function summary() {
		$saved = get_option( self::OPTION, array() );
		return array(
			'on'      => self::is_enabled(),
			'ran_at'  => isset( $saved['ran_at'] ) ? (int) $saved['ran_at'] : 0,
			'changes' => isset( $saved['changes'] ) && is_array( $saved['changes'] ) ? array_values( $saved['changes'] ) : array(),
		);
	}
}
