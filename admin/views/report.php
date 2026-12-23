<?php
/**
 * Client report (printable).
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

$genisich_data    = GENISICH_Report_Generator::get_report_data();
$genisich_contact = $genisich_data['incident_contact'];
$genisich_in      = array_merge( $genisich_data['completed'], $genisich_data['manual_done'] );
// Advice and things that do not apply here are not open work.
$genisich_open = array_values(
	array_filter(
		$genisich_data['pending'],
		function ( $task ) {
			return ! in_array( $task['status'], array( 'informational', 'not_applicable' ), true ) && ( ! empty( $task['recommended'] ) || 'applied_unverified' === $task['status'] );
		}
	)
);
$genisich_groups = array(
	array( 'problem', count( $genisich_data['attention'] ), __( 'issues', 'genioussonu-site-checkup' ) ),
	array( 'fix', count( $genisich_open ), __( 'recommended fixes', 'genioussonu-site-checkup' ) ),
	array( 'done', count( $genisich_in ), __( 'passed', 'genioussonu-site-checkup' ) ),
);

/**
 * Print a table of checks.
 *
 * @param array  $tasks Tasks.
 * @param string $field Which text to show beside the title.
 * @param string $class Row class.
 */
$genisich_table = function ( array $tasks, $field, $class = '' ) {
	?>
	<table>
		<tbody>
			<?php
			foreach ( $tasks as $task ) :
				// What a check found says more than what it looks for; a fix is explained by what it does.
				$shown = 'check' === $task['kind'] || 'confirm' === $task['kind'] ? 'live_message' : $field;
				$text  = ! empty( $task[ $shown ] ) ? $task[ $shown ] : $task['description'];
				?>
				<tr class="<?php echo esc_attr( $class ); ?>">
					<th scope="row"><?php echo esc_html( $task['title'] ); ?></th>
					<td>
						<?php
						echo esc_html( html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' ) );
						if ( 'manual' === $task['kind'] && ! empty( $task['note'] ) ) {
							echo '<br />' . esc_html( $task['note'] );
						}
						?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	<?php
};
?>
<div class="wrap sc-report" id="genisich-report-app">
	<h1 class="screen-reader-text"><?php esc_html_e( 'Client Report', 'genioussonu-site-checkup' ); ?></h1>
	<hr class="wp-header-end" />

	<div class="sc-report-bar no-print">
		<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=genioussonu-site-checkup' ) ); ?>"><?php esc_html_e( 'Back to Overview', 'genioussonu-site-checkup' ); ?></a>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=genioussonu-site-checkup#settings' ) ); ?>"><?php esc_html_e( 'Edit report details', 'genioussonu-site-checkup' ); ?></a>
		<button type="button" class="button button-primary" id="genisich-btn-print-report"><?php esc_html_e( 'Print or save as PDF', 'genioussonu-site-checkup' ); ?></button>
	</div>

	<article class="sc-paper">
		<header class="sc-paper-top">
			<h2><?php esc_html_e( 'Website Security Report', 'genioussonu-site-checkup' ); ?></h2>
			<p>
				<?php echo esc_html( $genisich_data['site_name'] . ', ' . preg_replace( '#^https?://#', '', $genisich_data['site_url'] ) ); ?><br />
				<?php
				/* translators: 1: agency or person, 2: date and time */
				echo esc_html( sprintf( __( 'Prepared by %1$s on %2$s', 'genioussonu-site-checkup' ), $genisich_data['agency_name'], $genisich_data['generated_at'] ) );
				?>
			</p>
			<svg class="sc-bar" width="100%" height="14" aria-hidden="true">
				<?php
				$genisich_total = max( 1, array_sum( array_column( $genisich_groups, 1 ) ) );
				$genisich_x     = 0;
				foreach ( $genisich_groups as $genisich_group ) :
					$genisich_w = 100 * $genisich_group[1] / $genisich_total;
					if ( $genisich_w > 0 ) :
						?>
						<rect x="<?php echo esc_attr( round( $genisich_x, 2 ) ); ?>%" width="<?php echo esc_attr( round( max( 0.5, $genisich_w - 0.4 ), 2 ) ); ?>%" height="14" rx="3" fill="<?php echo esc_attr( array( 'problem' => '#f59e0b', 'fix' => '#6d9bff', 'done' => '#14b8a6' )[ $genisich_group[0] ] ); ?>" />
						<?php
						$genisich_x += $genisich_w;
					endif;
				endforeach;
				?>
			</svg>
			<p>
				<?php
				foreach ( array_reverse( $genisich_groups ) as $genisich_group ) :
					if ( ! $genisich_group[1] ) {
						continue;
					}
					?>
					<span><strong><?php echo esc_html( number_format_i18n( $genisich_group[1] ) ); ?></strong> <?php echo esc_html( $genisich_group[2] ); ?></span>
				<?php endforeach; ?>
			</p>
		</header>

		<div class="sc-paper-body">
			<?php if ( $genisich_data['attention'] ) : ?>
				<section>
					<h3><?php esc_html_e( 'Open Issues', 'genioussonu-site-checkup' ); ?></h3>
					<?php $genisich_table( $genisich_data['attention'], 'live_message', 'sc-open-item' ); ?>
				</section>
			<?php endif; ?>

			<?php if ( $genisich_open ) : ?>
				<section>
					<h3><?php esc_html_e( 'Recommended Fixes', 'genioussonu-site-checkup' ); ?></h3>
					<?php $genisich_table( $genisich_open, 'description' ); ?>
				</section>
			<?php endif; ?>

			<section>
				<h3><?php esc_html_e( 'Passed Checks', 'genioussonu-site-checkup' ); ?></h3>
				<?php
				if ( $genisich_in ) {
					$genisich_table( $genisich_in, 'description' );
				} else {
					echo '<p>' . esc_html__( 'No checks passed.', 'genioussonu-site-checkup' ) . '</p>';
				}
				?>
			</section>

			<?php if ( $genisich_contact['name'] || $genisich_contact['email'] || $genisich_contact['phone'] ) : ?>
				<section>
					<h3><?php esc_html_e( 'Incident Contact', 'genioussonu-site-checkup' ); ?></h3>
					<dl>
						<?php
						foreach ( array(
							'name'  => __( 'Contact', 'genioussonu-site-checkup' ),
							'email' => __( 'Email', 'genioussonu-site-checkup' ),
							'phone' => __( 'Phone', 'genioussonu-site-checkup' ),
						) as $genisich_key => $genisich_label ) :
							if ( $genisich_contact[ $genisich_key ] ) :
								?>
								<div><dt><?php echo esc_html( $genisich_label ); ?></dt><dd><?php echo esc_html( $genisich_contact[ $genisich_key ] ); ?></dd></div>
								<?php
							endif;
						endforeach;
						?>
					</dl>
					<?php if ( $genisich_contact['notes'] ) : ?>
						<p><?php echo nl2br( esc_html( $genisich_contact['notes'] ) ); ?></p>
					<?php endif; ?>
				</section>
			<?php endif; ?>

			<?php if ( $genisich_data['audit_logs'] ) : ?>
				<section>
					<h3><?php esc_html_e( 'Recent Activity', 'genioussonu-site-checkup' ); ?></h3>
					<table>
						<tbody>
							<?php
							foreach ( array_slice( $genisich_data['audit_logs'], 0, 15 ) as $genisich_log ) :
								// Never print login names on a document that leaves the site; they are half of a credential.
								if ( 'login_guard' === $genisich_log->task_id || ( 'site_activity' === $genisich_log->task_id && preg_match( '/^(user_|role_|signed_in)/', $genisich_log->action ) ) ) {
									continue;
								}
								$genisich_by = ( ! empty( $genisich_log->display_name ) && $genisich_log->display_name !== $genisich_log->user_login ) ? $genisich_log->display_name : '';
								?>
								<tr>
									<th scope="row"><?php echo esc_html( mysql2date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $genisich_log->created_at ) ); ?></th>
									<td>
										<?php
										echo esc_html( 'site_activity' === $genisich_log->task_id ? $genisich_log->message : GENISICH_Audit_Log::item_label( $genisich_log->task_id ) . ': ' . GENISICH_Audit_Log::action_label( $genisich_log->action ) );
										if ( $genisich_by ) {
											echo esc_html( ' (' . $genisich_by . ')' );
										}
										?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</section>
			<?php endif; ?>

			<footer><?php esc_html_e( 'This report reflects the configuration at the time of generation and does not guarantee protection against all threats. Generated by Site Checkup.', 'genioussonu-site-checkup' ); ?></footer>
		</div>
	</article>
</div>
