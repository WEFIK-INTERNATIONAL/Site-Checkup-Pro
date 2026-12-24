<?php
/**
 * WP-CLI commands.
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
 * Read Site Checkup results and clear caches from the command line.
 */
class GENISICH_Cli {

	/**
	 * Show the result of every check.
	 *
	 * ## OPTIONS
	 *
	 * [--problems]
	 * : Only list checks that found a problem, and exit with status 1 if there are any.
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 *   - csv
	 *   - yaml
	 *   - count
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp site-checkup status
	 *     wp site-checkup status --problems --format=json
	 *
	 * @param array $args       Positional arguments (none).
	 * @param array $assoc_args Options.
	 */
	public function status( $args, $assoc_args ) {
		$only_problems = ! empty( $assoc_args['problems'] );
		$rows          = array();
		$catalog       = GENISICH_Rest_Controller::get_instance()->get_tasks_catalog();
		foreach ( $catalog['tasks'] as $task ) {
			$problem = GENISICH_Task::found_problem( $task );
			if ( $only_problems && ! $problem ) {
				continue;
			}
			$rows[] = array(
				'check'  => $task['id'],
				'title'  => $task['title'],
				'result' => $problem ? 'problem' : $task['status'],
				'detail' => wp_strip_all_tags( (string) $task['live_message'] ),
			);
		}
		$format = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table';
		WP_CLI\Utils\format_items( $format, $rows, array( 'check', 'title', 'result', 'detail' ) );
		if ( $only_problems && $rows ) {
			WP_CLI::halt( 1 );
		}
	}

	/**
	 * Clear every cache Site Checkup finds, or one page.
	 *
	 * PHP's OPcache cannot be reached from the command line. Clear it from wp-admin.
	 *
	 * ## OPTIONS
	 *
	 * [--url-path=<path>]
	 * : Clear one page only, for example /shop/.
	 *
	 * [--format=<format>]
	 * : Output format.
	 * ---
	 * default: table
	 * options:
	 *   - table
	 *   - json
	 *   - csv
	 *   - yaml
	 * ---
	 *
	 * ## EXAMPLES
	 *
	 *     wp site-checkup clear-cache
	 *     wp site-checkup clear-cache --url-path=/shop/
	 *
	 * @subcommand clear-cache
	 *
	 * @param array $args       Positional arguments (none).
	 * @param array $assoc_args Options.
	 */
	public function clear_cache( $args, $assoc_args ) {
		$path   = isset( $assoc_args['url-path'] ) ? (string) $assoc_args['url-path'] : '';
		$result = GENISICH_Cache::clear( '' === $path ? '' : home_url( '/' . ltrim( $path, '/' ) ) );
		if ( is_wp_error( $result ) ) {
			WP_CLI::error( $result->get_error_message() );
		}
		$format = isset( $assoc_args['format'] ) ? $assoc_args['format'] : 'table';
		WP_CLI\Utils\format_items( $format, $result['layers'], array( 'label', 'state', 'message' ) );
		if ( $result['failed'] ) {
			WP_CLI::halt( 1 );
		}
	}
}
