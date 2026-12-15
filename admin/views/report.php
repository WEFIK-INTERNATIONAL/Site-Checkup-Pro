<?php
/**
 * Client report view (printable).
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

try {
	$genisich_data = GENISICH_Report_Generator::get_report_data();
} catch ( \Throwable $e ) {
	$genisich_data = array(
		'site_name'        => get_bloginfo( 'name' ),
		'site_url'         => home_url(),
		'generated_at'     => current_time( 'F j, Y, g:i a' ),
		'agency_name'      => get_bloginfo( 'name' ),
		'coverage_pct'     => 0,
		'total_tasks'      => 0,
		'done_tasks'       => 0,
		'completed'        => array(),
		'manual_done'      => array(),
		'attention'        => array(),
		'pending'          => array(),
		'audit_logs'       => array(),
		'incident_contact' => array(
			'name'  => '',
			'email' => '',
			'phone' => '',
			'notes' => '',
		),
	);
}

$genisich_contact     = $genisich_data['incident_contact'];
$genisich_has_contact = ! empty( $genisich_contact['name'] ) || ! empty( $genisich_contact['email'] ) || ! empty( $genisich_contact['phone'] );
$genisich_not_set     = __( 'Not set', 'genioussonu-site-checkup' );
$genisich_status_map  = array(
	'failed'               => array( 'critical', __( 'Failed', 'genioussonu-site-checkup' ) ),
	'attention'            => array( 'attention', __( 'Needs attention', 'genioussonu-site-checkup' ) ),
	'not_applicable'       => array( 'na', __( 'Not applicable', 'genioussonu-site-checkup' ) ),
	'needs_action'         => array( 'attention', __( 'Fix available', 'genioussonu-site-checkup' ) ),
	'needs_host_or_manual' => array( 'attention', __( 'Manual step', 'genioussonu-site-checkup' ) ),
	'applied_unverified'   => array( 'attention', __( 'Not verified', 'genioussonu-site-checkup' ) ),
	'informational'        => array( 'na', __( 'Information', 'genioussonu-site-checkup' ) ),
);
?>

<div class="wrap genisich-wrap genisich-report-container" id="genisich-report-app">
	<h1 class="screen-reader-text"><?php esc_html_e( 'Client Report', 'genioussonu-site-checkup' ); ?></h1>

	<div class="genisich-report-toolbar no-print">
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=genioussonu-site-checkup' ) ); ?>" class="genisich-btn genisich-btn-secondary">
			&larr; <?php esc_html_e( 'Back to dashboard', 'genioussonu-site-checkup' ); ?>
		</a>
		<div class="genisich-report-actions">
			<button type="button" class="genisich-btn genisich-btn-primary" id="genisich-btn-print-report">
				<span class="dashicons dashicons-printer" aria-hidden="true"></span> <?php esc_html_e( 'Print or save as PDF', 'genioussonu-site-checkup' ); ?>
			</button>
		</div>
	</div>

	<?php if ( ! $genisich_has_contact ) : ?>
		<div class="genisich-report-hint no-print">
			<span class="dashicons dashicons-info" aria-hidden="true"></span>
			<span>
				<?php esc_html_e( 'No incident contact is set, so the escalation section shows "Not set".', 'genioussonu-site-checkup' ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=genioussonu-site-checkup#settings' ) ); ?>"><?php esc_html_e( 'Add one in Settings', 'genioussonu-site-checkup' ); ?></a>
			</span>
		</div>
	<?php endif; ?>

	<article class="genisich-report-doc" id="genisich-printable-area">
		<header class="genisich-report-header">
			<div class="genisich-report-header-left">
				<img src="<?php echo esc_url( GENISICH_PLUGIN_URL . 'media/logo.svg' ); ?>" alt="<?php esc_attr_e( 'Site Checkup', 'genioussonu-site-checkup' ); ?>" class="genisich-report-logo-img" width="280" height="42" />
				<h2 class="genisich-report-title"><?php esc_html_e( 'Website Security Report', 'genioussonu-site-checkup' ); ?></h2>
				<dl class="genisich-report-meta-grid">
					<div><dt><?php esc_html_e( 'Website', 'genioussonu-site-checkup' ); ?></dt><dd><?php echo esc_html( $genisich_data['site_name'] ); ?> (<?php echo esc_html( $genisich_data['site_url'] ); ?>)</dd></div>
					<div><dt><?php esc_html_e( 'Generated', 'genioussonu-site-checkup' ); ?></dt><dd><?php echo esc_html( $genisich_data['generated_at'] ); ?></dd></div>
					<div><dt><?php esc_html_e( 'Prepared by', 'genioussonu-site-checkup' ); ?></dt><dd><?php echo esc_html( $genisich_data['agency_name'] ); ?></dd></div>
				</dl>
			</div>

			<div class="genisich-report-score-panel">
				<?php if ( $genisich_data['coverage_pct'] >= 80 ) : ?>
					<img src="<?php echo esc_url( GENISICH_PLUGIN_URL . 'media/badge-sop-verified.svg' ); ?>" alt="<?php esc_attr_e( 'Checklist verified', 'genioussonu-site-checkup' ); ?>" class="genisich-report-badge-img" width="68" height="68" />
				<?php endif; ?>
				<div>
					<div class="genisich-report-score-number"><?php echo esc_html( $genisich_data['coverage_pct'] ); ?>%</div>
					<div class="genisich-report-score-label"><?php esc_html_e( 'Checklist coverage', 'genioussonu-site-checkup' ); ?></div>
					<div class="genisich-report-score-sub">
						<?php
						/* translators: 1: number of done checks, 2: total number of checks */
						printf( esc_html__( '%1$d of %2$d checks done', 'genioussonu-site-checkup' ), (int) $genisich_data['done_tasks'], (int) $genisich_data['total_tasks'] );
						?>
					</div>
				</div>
			</div>
		</header>

		<p class="genisich-report-disclaimer-card">
			<strong><?php esc_html_e( 'About this report:', 'genioussonu-site-checkup' ); ?></strong>
			<?php esc_html_e( 'It lists the security checks, server rules and maintenance tasks that were in place when it was generated. No checklist can guarantee protection against every attack.', 'genioussonu-site-checkup' ); ?>
		</p>

		<section class="genisich-report-block genisich-incident-contact-block">
			<h3 class="genisich-report-block-heading"><span class="dashicons dashicons-phone" aria-hidden="true"></span> <?php esc_html_e( 'Incident escalation', 'genioussonu-site-checkup' ); ?></h3>
			<dl class="genisich-report-contact-grid">
				<div><dt><?php esc_html_e( 'Primary contact', 'genioussonu-site-checkup' ); ?></dt><dd><?php echo esc_html( ! empty( $genisich_contact['name'] ) ? $genisich_contact['name'] : $genisich_not_set ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Email', 'genioussonu-site-checkup' ); ?></dt><dd><?php echo esc_html( ! empty( $genisich_contact['email'] ) ? $genisich_contact['email'] : $genisich_not_set ); ?></dd></div>
				<div><dt><?php esc_html_e( 'Phone', 'genioussonu-site-checkup' ); ?></dt><dd><?php echo esc_html( ! empty( $genisich_contact['phone'] ) ? $genisich_contact['phone'] : $genisich_not_set ); ?></dd></div>
			</dl>
			<?php if ( ! empty( $genisich_contact['notes'] ) ) : ?>
				<p class="genisich-report-contact-notes"><strong><?php esc_html_e( 'Procedure:', 'genioussonu-site-checkup' ); ?></strong> <?php echo esc_html( $genisich_contact['notes'] ); ?></p>
			<?php endif; ?>
		</section>

		<section class="genisich-report-block">
			<h3 class="genisich-report-block-heading">
				<?php
				/* translators: %d: number of items */
				printf( esc_html__( 'Protections in place (%d)', 'genioussonu-site-checkup' ), count( $genisich_data['completed'] ) );
				?>
			</h3>
			<div class="genisich-report-table-wrap" tabindex="0">
				<table class="genisich-table genisich-report-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Check', 'genioussonu-site-checkup' ); ?></th>
							<th scope="col"><?php esc_html_e( 'What it does', 'genioussonu-site-checkup' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Status', 'genioussonu-site-checkup' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $genisich_data['completed'] ) ) : ?>
							<tr><td colspan="3" class="genisich-report-empty"><?php esc_html_e( 'No checks are complete yet.', 'genioussonu-site-checkup' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $genisich_data['completed'] as $genisich_task ) : ?>
								<tr>
									<td><strong><?php echo esc_html( $genisich_task['title'] ); ?></strong></td>
									<td><?php echo esc_html( $genisich_task['description'] ); ?></td>
									<td><span class="genisich-status-indicator genisich-status-done"><span class="genisich-status-dot" aria-hidden="true"></span> <?php esc_html_e( 'Verified', 'genioussonu-site-checkup' ); ?></span></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</section>

		<?php if ( ! empty( $genisich_data['manual_done'] ) ) : ?>
			<section class="genisich-report-block">
				<h3 class="genisich-report-block-heading">
					<?php
					/* translators: %d: number of items */
					printf( esc_html__( 'Maintenance completed (%d)', 'genioussonu-site-checkup' ), count( $genisich_data['manual_done'] ) );
					?>
				</h3>
				<div class="genisich-report-table-wrap" tabindex="0">
					<table class="genisich-table genisich-report-table">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Task', 'genioussonu-site-checkup' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Notes', 'genioussonu-site-checkup' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Status', 'genioussonu-site-checkup' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $genisich_data['manual_done'] as $genisich_task ) : ?>
								<tr>
									<td><strong><?php echo esc_html( $genisich_task['title'] ); ?></strong></td>
									<td><?php echo ! empty( $genisich_task['note'] ) ? esc_html( $genisich_task['note'] ) : '&mdash;'; ?></td>
									<td><span class="genisich-status-indicator genisich-status-done"><span class="genisich-status-dot" aria-hidden="true"></span> <?php esc_html_e( 'Done', 'genioussonu-site-checkup' ); ?></span></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( ! empty( $genisich_data['attention'] ) || ! empty( $genisich_data['pending'] ) ) : ?>
			<section class="genisich-report-block">
				<h3 class="genisich-report-block-heading"><?php esc_html_e( 'Open items and recommendations', 'genioussonu-site-checkup' ); ?></h3>
				<div class="genisich-report-table-wrap" tabindex="0">
					<table class="genisich-table genisich-report-table">
						<thead>
							<tr>
								<th scope="col"><?php esc_html_e( 'Check', 'genioussonu-site-checkup' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Status', 'genioussonu-site-checkup' ); ?></th>
								<th scope="col"><?php esc_html_e( 'Details', 'genioussonu-site-checkup' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php
							foreach ( array_merge( $genisich_data['attention'], $genisich_data['pending'] ) as $genisich_task ) :
								$genisich_state = isset( $genisich_status_map[ $genisich_task['status'] ] ) ? $genisich_status_map[ $genisich_task['status'] ] : array( 'pending', __( 'Open', 'genioussonu-site-checkup' ) );
								?>
								<tr>
									<td><strong><?php echo esc_html( $genisich_task['title'] ); ?></strong></td>
									<td><span class="genisich-status-indicator genisich-status-<?php echo esc_attr( $genisich_state[0] ); ?>"><span class="genisich-status-dot" aria-hidden="true"></span> <?php echo esc_html( $genisich_state[1] ); ?></span></td>
									<td><?php echo esc_html( wp_strip_all_tags( ! empty( $genisich_task['live_message'] ) ? $genisich_task['live_message'] : $genisich_task['description'] ) ); ?></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			</section>
		<?php endif; ?>

		<section class="genisich-report-block">
			<h3 class="genisich-report-block-heading"><?php esc_html_e( 'Recent activity', 'genioussonu-site-checkup' ); ?></h3>
			<div class="genisich-report-table-wrap" tabindex="0">
				<table class="genisich-table genisich-report-table">
					<thead>
						<tr>
							<th scope="col"><?php esc_html_e( 'Date', 'genioussonu-site-checkup' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Action', 'genioussonu-site-checkup' ); ?></th>
							<th scope="col"><?php esc_html_e( 'By', 'genioussonu-site-checkup' ); ?></th>
							<th scope="col"><?php esc_html_e( 'Result', 'genioussonu-site-checkup' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $genisich_data['audit_logs'] ) ) : ?>
							<tr><td colspan="4" class="genisich-report-empty"><?php esc_html_e( 'No activity recorded yet.', 'genioussonu-site-checkup' ); ?></td></tr>
						<?php else : ?>
							<?php
							foreach ( array_slice( $genisich_data['audit_logs'], 0, 15 ) as $genisich_log ) :
								// Never print login names on a document that leaves the site; they are half of a credential.
								$genisich_by = ( ! empty( $genisich_log->display_name ) && $genisich_log->display_name !== $genisich_log->user_login ) ? $genisich_log->display_name : ( empty( $genisich_log->user_login ) ? __( 'System', 'genioussonu-site-checkup' ) : __( 'Site administrator', 'genioussonu-site-checkup' ) );
								?>
								<tr>
									<td class="genisich-report-date"><?php echo esc_html( $genisich_log->created_at ); ?></td>
									<td><?php echo esc_html( $genisich_log->task_id . ' · ' . $genisich_log->action ); ?></td>
									<td><?php echo esc_html( $genisich_by ); ?></td>
									<td><span class="genisich-status-indicator genisich-status-<?php echo 'success' === $genisich_log->result ? 'done' : 'critical'; ?>"><span class="genisich-status-dot" aria-hidden="true"></span> <?php echo esc_html( ucfirst( $genisich_log->result ) ); ?></span></td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</section>

		<footer class="genisich-report-footer">
			<?php
			/* translators: 1: generation date/time, 2: site URL */
			printf( esc_html__( 'Generated by Site Checkup on %1$s for %2$s.', 'genioussonu-site-checkup' ), esc_html( $genisich_data['generated_at'] ), esc_html( $genisich_data['site_url'] ) );
			?>
		</footer>
	</article>
</div>
