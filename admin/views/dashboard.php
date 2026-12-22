<?php
/**
 * Site Checkup dashboard view.
 *
 * Sidebar navigation plus content panels. Panels are switched client-side by admin.js; every
 * count rendered here comes from the task registry, so the page is correct before JS runs.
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

$genisich_registry       = GENISICH_Task_Registry::get_instance();
$genisich_sections       = GENISICH_Task_Registry::get_sections();
$genisich_section_counts = $genisich_registry->get_section_counts();
$genisich_server_type    = GENISICH_Htaccess_Manager::get_server_type();
$genisich_has_htaccess   = GENISICH_Htaccess_Manager::supports_htaccess();
$genisich_backup_status  = GENISICH_Backup_Guard::get_backup_status();
$genisich_login_slug     = GENISICH_Login_Renamer::get_login_slug();
$genisich_env_type       = class_exists( 'GENISICH_Environment_Badge' ) ? GENISICH_Environment_Badge::get_environment_type() : 'production';
$genisich_env_labels     = array(
	'production'  => __( 'Production', 'genioussonu-site-checkup' ),
	'staging'     => __( 'Staging', 'genioussonu-site-checkup' ),
	'development' => __( 'Development', 'genioussonu-site-checkup' ),
);
$genisich_server_label   = strtoupper( $genisich_server_type ) . ' · PHP ' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;

// Sidebar badge element IDs (kept stable for admin.js).
$genisich_nav_badges = array(
	'security_update'     => 'genisich-badge-sec-update',
	'general_check'       => 'genisich-badge-gen-check',
	'hardening'           => 'genisich-badge-hardening',
	'advanced_protection' => 'genisich-badge-adv-prot',
	'regular_checks'      => 'genisich-badge-reg-checks',
	'seo_sop'             => 'genisich-badge-seo',
);
?>

<div class="wrap genisich-wrap" id="genisich-app">

	<!-- WordPress places admin notices after the first heading; this keeps them above the app. -->
	<h1 class="screen-reader-text"><?php esc_html_e( 'Site Checkup', 'genioussonu-site-checkup' ); ?></h1>

	<header class="genisich-page-header">
		<div class="genisich-header-title-area">
			<img src="<?php echo esc_url( GENISICH_PLUGIN_URL . 'media/genioussonu-site-checkup-icon.svg' ); ?>" alt="" width="40" height="40" class="genisich-brand-icon-img" />
			<div class="genisich-header-titles">
				<div class="genisich-header-headline-row">
					<p class="genisich-header-name"><?php esc_html_e( 'Site Checkup', 'genioussonu-site-checkup' ); ?> <span class="genisich-version-tag">v<?php echo esc_html( GENISICH_VERSION ); ?></span></p>
					<span class="genisich-header-env-badge genisich-env-<?php echo esc_attr( $genisich_env_type ); ?>" id="genisich-header-env-badge" title="<?php esc_attr_e( 'Environment tag (change it in Developer Toolkit)', 'genioussonu-site-checkup' ); ?>">
						<span class="genisich-status-dot" aria-hidden="true"></span>
						<span id="genisich-header-env-label"><?php echo esc_html( isset( $genisich_env_labels[ $genisich_env_type ] ) ? $genisich_env_labels[ $genisich_env_type ] : ucfirst( $genisich_env_type ) ); ?></span>
					</span>
					<span class="genisich-header-score-pill" id="genisich-header-score-pill" role="status">
						<span class="dashicons dashicons-shield-alt" aria-hidden="true"></span>
						<span class="genisich-header-score-pct" id="genisich-header-score-pct">0%</span>
						<span class="genisich-header-score-grade" id="genisich-header-score-grade"><?php esc_html_e( 'coverage', 'genioussonu-site-checkup' ); ?></span>
					</span>
				</div>
				<p class="genisich-header-tagline"><?php esc_html_e( 'Security hardening checklist and site audit', 'genioussonu-site-checkup' ); ?></p>
			</div>
		</div>

		<div class="genisich-header-actions">
			<button type="button" class="genisich-btn genisich-btn-secondary" id="genisich-btn-confirm-backup" title="<?php esc_attr_e( 'Record that a host or cPanel backup was taken in the last 48 hours', 'genioussonu-site-checkup' ); ?>">
				<span class="dashicons dashicons-cloud-saved" aria-hidden="true"></span> <span class="genisich-btn-label"><?php esc_html_e( 'Confirm Backup', 'genioussonu-site-checkup' ); ?></span>
			</button>
			<button type="button" class="genisich-btn genisich-btn-secondary" id="genisich-btn-update-baseline" title="<?php esc_attr_e( 'Trust the current administrators, options and mu-plugins as the known-good baseline', 'genioussonu-site-checkup' ); ?>">
				<span class="dashicons dashicons-saved" aria-hidden="true"></span> <span class="genisich-btn-label"><?php esc_html_e( 'Trust Baseline', 'genioussonu-site-checkup' ); ?></span>
			</button>
			<button type="button" class="genisich-btn genisich-btn-secondary" id="genisich-btn-open-settings" title="<?php esc_attr_e( 'Settings', 'genioussonu-site-checkup' ); ?>">
				<span class="dashicons dashicons-admin-generic" aria-hidden="true"></span> <span class="genisich-btn-label"><?php esc_html_e( 'Settings', 'genioussonu-site-checkup' ); ?></span>
			</button>
		</div>
	</header>

	<!-- Batch progress strip (shown while read-only checks run) -->
	<div class="genisich-batch-banner" id="genisich-batch-banner" style="display: none;" role="status">
		<div class="genisich-batch-info">
			<span class="genisich-spinner" aria-hidden="true"></span>
			<span id="genisich-batch-text"><?php esc_html_e( 'Running read-only checks…', 'genioussonu-site-checkup' ); ?></span>
			<span class="genisich-batch-count" id="genisich-batch-count">0 / 0</span>
		</div>
		<div class="genisich-batch-progress-bar" aria-hidden="true">
			<div class="genisich-batch-progress-fill" id="genisich-batch-progress"></div>
		</div>
		<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-subtle" id="genisich-batch-cancel"><?php esc_html_e( 'Stop', 'genioussonu-site-checkup' ); ?></button>
	</div>

	<?php
	$genisich_review_dismissed = get_option( 'genisich_review_prompt_dismissed', false );
	$genisich_tasks_done       = (int) get_option( 'genisich_completed_tasks_count', 0 );
	if ( ! $genisich_review_dismissed && $genisich_tasks_done >= 3 ) :
		?>
		<div class="genisich-review-prompt" id="genisich-review-prompt">
			<span class="dashicons dashicons-star-filled genisich-review-star" aria-hidden="true"></span>
			<div class="genisich-review-text">
				<h3><?php esc_html_e( 'Is Site Checkup helping?', 'genioussonu-site-checkup' ); ?></h3>
				<p>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: number of checks run */
							_n( 'Site Checkup has run %d check for you. A short review on WordPress.org helps other site owners find the plugin.', 'Site Checkup has run %d checks for you. A short review on WordPress.org helps other site owners find the plugin.', $genisich_tasks_done, 'genioussonu-site-checkup' ),
							$genisich_tasks_done
						)
					);
					?>
				</p>
			</div>
			<div class="genisich-review-actions">
				<a href="https://wordpress.org/support/plugin/genioussonu-site-checkup/reviews/#new-post" target="_blank" rel="noopener noreferrer" class="genisich-btn genisich-btn-primary" id="genisich-btn-review-now">
					<?php esc_html_e( 'Write a review', 'genioussonu-site-checkup' ); ?> <span class="screen-reader-text"><?php esc_html_e( '(opens in a new tab)', 'genioussonu-site-checkup' ); ?></span>
				</a>
				<button type="button" class="genisich-btn genisich-btn-secondary" id="genisich-btn-review-already"><?php esc_html_e( 'I already did', 'genioussonu-site-checkup' ); ?></button>
				<button type="button" class="genisich-btn genisich-btn-subtle" id="genisich-btn-review-dismiss"><?php esc_html_e( "Don't ask again", 'genioussonu-site-checkup' ); ?></button>
			</div>
		</div>
	<?php endif; ?>

	<div class="genisich-app-layout">

		<nav class="genisich-sidebar" aria-label="<?php esc_attr_e( 'Site Checkup sections', 'genioussonu-site-checkup' ); ?>">
			<div class="genisich-sidebar-group">
				<button type="button" class="genisich-sidebar-item genisich-tab active" data-tab="overview" aria-current="page">
					<span class="dashicons dashicons-dashboard" aria-hidden="true"></span>
					<span class="genisich-sidebar-label"><?php esc_html_e( 'Overview', 'genioussonu-site-checkup' ); ?></span>
					<span class="genisich-sidebar-badge" id="genisich-badge-overview-pct">0%</span>
				</button>
			</div>

			<div class="genisich-sidebar-group">
				<div class="genisich-sidebar-heading"><?php esc_html_e( 'Checks', 'genioussonu-site-checkup' ); ?></div>
				<?php foreach ( $genisich_nav_badges as $genisich_key => $genisich_badge_id ) : ?>
					<button type="button" class="genisich-sidebar-item genisich-tab" data-tab="<?php echo esc_attr( $genisich_key ); ?>">
						<span class="dashicons <?php echo esc_attr( $genisich_sections[ $genisich_key ]['icon'] ); ?>" aria-hidden="true"></span>
						<span class="genisich-sidebar-label"><?php echo esc_html( 'advanced_protection' === $genisich_key ? __( 'Advanced', 'genioussonu-site-checkup' ) : $genisich_sections[ $genisich_key ]['label'] ); ?></span>
						<span class="genisich-sidebar-badge" id="<?php echo esc_attr( $genisich_badge_id ); ?>">0/<?php echo esc_html( isset( $genisich_section_counts[ $genisich_key ] ) ? $genisich_section_counts[ $genisich_key ] : 0 ); ?></span>
					</button>
				<?php endforeach; ?>
				<button type="button" class="genisich-sidebar-item genisich-tab" data-tab="all">
					<span class="dashicons dashicons-list-view" aria-hidden="true"></span>
					<span class="genisich-sidebar-label"><?php esc_html_e( 'All Checks', 'genioussonu-site-checkup' ); ?></span>
					<span class="genisich-sidebar-badge" id="genisich-badge-all">0/<?php echo esc_html( $genisich_section_counts['all'] ); ?></span>
				</button>
			</div>

			<div class="genisich-sidebar-group">
				<div class="genisich-sidebar-heading"><?php esc_html_e( 'Tools', 'genioussonu-site-checkup' ); ?></div>
				<button type="button" class="genisich-sidebar-item genisich-tab" data-tab="features">
					<span class="dashicons dashicons-admin-tools" aria-hidden="true"></span>
					<span class="genisich-sidebar-label"><?php esc_html_e( 'Security Tools', 'genioussonu-site-checkup' ); ?></span>
				</button>
				<button type="button" class="genisich-sidebar-item genisich-tab" data-tab="audit_trail">
					<span class="dashicons dashicons-backup" aria-hidden="true"></span>
					<span class="genisich-sidebar-label"><?php esc_html_e( 'Audit Log', 'genioussonu-site-checkup' ); ?></span>
				</button>
				<button type="button" class="genisich-sidebar-item genisich-tab" data-tab="rest_api">
					<span class="dashicons dashicons-rest-api" aria-hidden="true"></span>
					<span class="genisich-sidebar-label"><?php esc_html_e( 'REST API Audit', 'genioussonu-site-checkup' ); ?></span>
				</button>
				<button type="button" class="genisich-sidebar-item genisich-tab" data-tab="dev_toolkit">
					<span class="dashicons dashicons-code-standards" aria-hidden="true"></span>
					<span class="genisich-sidebar-label"><?php esc_html_e( 'Developer Toolkit', 'genioussonu-site-checkup' ); ?></span>
				</button>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=genioussonu-site-checkup-report' ) ); ?>" class="genisich-sidebar-item genisich-sidebar-link">
					<span class="dashicons dashicons-media-document" aria-hidden="true"></span>
					<span class="genisich-sidebar-label"><?php esc_html_e( 'Client Report', 'genioussonu-site-checkup' ); ?></span>
				</a>
				<button type="button" class="genisich-sidebar-item genisich-tab" data-tab="settings">
					<span class="dashicons dashicons-admin-generic" aria-hidden="true"></span>
					<span class="genisich-sidebar-label"><?php esc_html_e( 'Settings', 'genioussonu-site-checkup' ); ?></span>
				</button>
			</div>

			<div class="genisich-sidebar-info">
				<span class="genisich-status-dot genisich-status-dot-ok" aria-hidden="true"></span>
				<span><?php echo esc_html( $genisich_server_label ); ?></span>
			</div>
		</nav>

		<div class="genisich-main-content">

			<!-- PANEL: Overview -->
			<section class="genisich-panel" id="genisich-panel-overview" aria-labelledby="genisich-overview-heading">

				<div class="genisich-posture-hero genisich-card">
					<div class="genisich-posture-gauge-col">
						<div class="genisich-gauge-wrapper">
							<svg class="genisich-gauge-svg" viewBox="0 0 120 120" aria-hidden="true" focusable="false">
								<circle class="genisich-gauge-bg" cx="60" cy="60" r="50" />
								<circle class="genisich-gauge-progress" id="genisich-gauge-circle" cx="60" cy="60" r="50" stroke-dasharray="314.159" stroke-dashoffset="314.159" />
							</svg>
							<div class="genisich-gauge-center">
								<span class="genisich-gauge-score" id="genisich-posture-pct">0%</span>
								<span class="genisich-gauge-grade" id="genisich-posture-grade">&nbsp;</span>
							</div>
						</div>
					</div>
					<div class="genisich-posture-info-col">
						<span class="genisich-posture-env-pill"><?php echo esc_html( $genisich_server_label ); ?></span>
						<h2 class="genisich-posture-title" id="genisich-overview-heading"><?php esc_html_e( 'Security checklist coverage', 'genioussonu-site-checkup' ); ?></h2>
						<p class="genisich-posture-desc" id="genisich-posture-stats-text"><?php esc_html_e( 'Loading your checklist…', 'genioussonu-site-checkup' ); ?></p>
						<div class="genisich-posture-actions">
							<button type="button" class="genisich-btn genisich-btn-primary" id="genisich-btn-hero-run-safe">
								<span class="dashicons dashicons-controls-play" aria-hidden="true"></span> <?php esc_html_e( 'Run read-only checks', 'genioussonu-site-checkup' ); ?>
							</button>
							<button type="button" class="genisich-btn genisich-btn-secondary" id="genisich-btn-hero-view-all">
								<span class="dashicons dashicons-list-view" aria-hidden="true"></span> <?php esc_html_e( 'View all checks', 'genioussonu-site-checkup' ); ?>
							</button>
						</div>
						<p class="genisich-posture-note"><?php esc_html_e( 'Read-only checks never change your site. Fixes that edit settings or server files are applied one at a time, with a preview and an undo.', 'genioussonu-site-checkup' ); ?></p>
					</div>
				</div>

				<div class="genisich-attention-block" id="genisich-overview-attention" style="display: none;">
					<div class="genisich-attention-header">
						<div class="genisich-attention-title-area">
							<span class="dashicons dashicons-warning genisich-attention-icon" aria-hidden="true"></span>
							<div>
								<h3><?php esc_html_e( 'Needs your attention', 'genioussonu-site-checkup' ); ?></h3>
								<p><?php esc_html_e( 'Checks that failed or found something to fix.', 'genioussonu-site-checkup' ); ?></p>
							</div>
						</div>
						<span class="genisich-attention-badge" id="genisich-attention-count">0</span>
					</div>
					<div class="genisich-attention-list" id="genisich-attention-items"></div>
				</div>

				<div class="genisich-kpi-grid">
					<div class="genisich-kpi-card" role="button" tabindex="0" data-kpi-target="all">
						<div class="genisich-kpi-card-header">
							<span class="genisich-kpi-card-title"><?php esc_html_e( 'Checklist coverage', 'genioussonu-site-checkup' ); ?></span>
							<span class="genisich-kpi-icon-wrap genisich-icon-brand"><span class="dashicons dashicons-chart-pie" aria-hidden="true"></span></span>
						</div>
						<div class="genisich-kpi-card-body">
							<div class="genisich-kpi-card-metric" id="genisich-kpi-coverage">0%</div>
							<p class="genisich-kpi-card-meta" id="genisich-kpi-fraction">
								<?php
								/* translators: %d: total number of checks */
								echo esc_html( sprintf( __( '0 of %d checks done', 'genioussonu-site-checkup' ), $genisich_section_counts['all'] ) );
								?>
							</p>
							<div class="genisich-kpi-progress-track" aria-hidden="true"><div class="genisich-kpi-progress-fill" id="genisich-coverage-bar"></div></div>
						</div>
						<div class="genisich-kpi-card-footer"><span class="genisich-kpi-footnote"><?php esc_html_e( 'View all checks', 'genioussonu-site-checkup' ); ?></span><span class="dashicons dashicons-arrow-right-alt2 genisich-kpi-arrow" aria-hidden="true"></span></div>
					</div>

					<div class="genisich-kpi-card" role="button" tabindex="0" data-kpi-target="hardening">
						<div class="genisich-kpi-card-header">
							<span class="genisich-kpi-card-title"><?php esc_html_e( 'Web server', 'genioussonu-site-checkup' ); ?></span>
							<span class="genisich-kpi-icon-wrap genisich-icon-server"><span class="dashicons dashicons-networking" aria-hidden="true"></span></span>
						</div>
						<div class="genisich-kpi-card-body">
							<div class="genisich-kpi-card-metric" id="genisich-kpi-server"><?php echo esc_html( strtoupper( $genisich_server_type ) ); ?></div>
							<p class="genisich-kpi-card-meta">
								<?php if ( $genisich_has_htaccess ) : ?>
									<span class="genisich-status-indicator genisich-status-done"><span class="genisich-status-dot" aria-hidden="true"></span> <?php esc_html_e( '.htaccess fixes can be applied', 'genioussonu-site-checkup' ); ?></span>
								<?php else : ?>
									<span class="genisich-status-indicator genisich-status-attention"><span class="genisich-status-dot" aria-hidden="true"></span> <?php esc_html_e( 'Server rules are copy-and-paste', 'genioussonu-site-checkup' ); ?></span>
								<?php endif; ?>
							</p>
						</div>
						<div class="genisich-kpi-card-footer">
							<span class="genisich-kpi-footnote">
								<?php
								/* translators: %s: PHP version */
								echo esc_html( sprintf( __( 'PHP %s', 'genioussonu-site-checkup' ), PHP_VERSION ) );
								?>
							</span>
							<span class="dashicons dashicons-arrow-right-alt2 genisich-kpi-arrow" aria-hidden="true"></span>
						</div>
					</div>

					<div class="genisich-kpi-card" role="button" tabindex="0" data-kpi-target="modal-backup">
						<div class="genisich-kpi-card-header">
							<span class="genisich-kpi-card-title"><?php esc_html_e( 'Backup', 'genioussonu-site-checkup' ); ?></span>
							<span class="genisich-kpi-icon-wrap genisich-icon-backup"><span class="dashicons dashicons-backup" aria-hidden="true"></span></span>
						</div>
						<div class="genisich-kpi-card-body">
							<div class="genisich-kpi-card-metric genisich-kpi-card-metric-text" id="genisich-kpi-backup-name">
								<?php echo ! empty( $genisich_backup_status['is_recent'] ) ? esc_html__( 'Recent', 'genioussonu-site-checkup' ) : esc_html__( 'Not confirmed', 'genioussonu-site-checkup' ); ?>
							</div>
							<p class="genisich-kpi-card-meta">
								<?php if ( ! empty( $genisich_backup_status['is_recent'] ) ) : ?>
									<span class="genisich-status-indicator genisich-status-done"><span class="genisich-status-dot" aria-hidden="true"></span>
										<?php
										/* translators: 1: backup source, 2: human-readable age such as "20 mins" */
										echo esc_html( sprintf( __( '%1$s, %2$s ago', 'genioussonu-site-checkup' ), empty( $genisich_backup_status['has_backup_plugin'] ) ? __( 'Confirmed manually', 'genioussonu-site-checkup' ) : $genisich_backup_status['plugin_name'], human_time_diff( (int) $genisich_backup_status['last_backup_time'] ) ) );
										?>
									</span>
								<?php else : ?>
									<span class="genisich-status-indicator genisich-status-attention"><span class="genisich-status-dot" aria-hidden="true"></span> <?php esc_html_e( 'None in the last 48 hours', 'genioussonu-site-checkup' ); ?></span>
								<?php endif; ?>
							</p>
						</div>
						<div class="genisich-kpi-card-footer"><span class="genisich-kpi-footnote"><?php esc_html_e( 'Required before fixes that edit files', 'genioussonu-site-checkup' ); ?></span><span class="dashicons dashicons-arrow-right-alt2 genisich-kpi-arrow" aria-hidden="true"></span></div>
					</div>

					<div class="genisich-kpi-card" role="button" tabindex="0" data-kpi-target="regular_checks">
						<div class="genisich-kpi-card-header">
							<span class="genisich-kpi-card-title"><?php esc_html_e( 'Reminders due', 'genioussonu-site-checkup' ); ?></span>
							<span class="genisich-kpi-icon-wrap genisich-icon-clock"><span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span></span>
						</div>
						<div class="genisich-kpi-card-body">
							<div class="genisich-kpi-card-metric" id="genisich-kpi-reminders">0</div>
							<p class="genisich-kpi-card-meta"><?php esc_html_e( 'Reviews past their due date', 'genioussonu-site-checkup' ); ?></p>
						</div>
						<div class="genisich-kpi-card-footer"><span class="genisich-kpi-footnote"><?php esc_html_e( 'Password rotations, restore tests', 'genioussonu-site-checkup' ); ?></span><span class="dashicons dashicons-arrow-right-alt2 genisich-kpi-arrow" aria-hidden="true"></span></div>
					</div>
				</div>

				<div class="genisich-section-header-block">
					<h2 class="genisich-section-heading"><?php esc_html_e( 'Checklist sections', 'genioussonu-site-checkup' ); ?></h2>
				</div>

				<div class="genisich-category-grid">
					<?php
					foreach ( $genisich_nav_badges as $genisich_key => $genisich_unused ) :
						$genisich_count = isset( $genisich_section_counts[ $genisich_key ] ) ? $genisich_section_counts[ $genisich_key ] : 0;
						?>
						<div class="genisich-category-card" data-section-target="<?php echo esc_attr( $genisich_key ); ?>">
							<div class="genisich-cat-card-header">
								<span class="genisich-cat-icon genisich-cat-icon-<?php echo esc_attr( str_replace( '_', '-', $genisich_key ) ); ?>"><span class="dashicons <?php echo esc_attr( $genisich_sections[ $genisich_key ]['icon'] ); ?>" aria-hidden="true"></span></span>
								<div class="genisich-cat-titles">
									<h3><?php echo esc_html( $genisich_sections[ $genisich_key ]['label'] ); ?></h3>
									<span class="genisich-cat-badge" id="genisich-cat-stat-<?php echo esc_attr( $genisich_key ); ?>">
										<?php
										/* translators: %d: number of checks */
										echo esc_html( sprintf( _n( '%d check', '%d checks', $genisich_count, 'genioussonu-site-checkup' ), $genisich_count ) );
										?>
									</span>
								</div>
							</div>
							<p class="genisich-cat-desc"><?php echo esc_html( $genisich_sections[ $genisich_key ]['desc'] ); ?></p>
							<div class="genisich-cat-progress" aria-hidden="true"><div class="genisich-cat-progress-fill" id="genisich-cat-bar-<?php echo esc_attr( $genisich_key ); ?>"></div></div>
							<div class="genisich-cat-footer">
								<span class="genisich-cat-status-text" id="genisich-cat-txt-<?php echo esc_attr( $genisich_key ); ?>">0 / <?php echo esc_html( $genisich_count ); ?></span>
								<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary genisich-cat-open-btn" data-open-tab="<?php echo esc_attr( $genisich_key ); ?>">
									<?php esc_html_e( 'Open', 'genioussonu-site-checkup' ); ?> <span class="screen-reader-text"><?php echo esc_html( $genisich_sections[ $genisich_key ]['label'] ); ?></span>
								</button>
							</div>
						</div>
					<?php endforeach; ?>
				</div>

				<div class="genisich-section-header-block">
					<h2 class="genisich-section-heading"><?php esc_html_e( 'Quick tools', 'genioussonu-site-checkup' ); ?></h2>
				</div>

				<div class="genisich-tools-preview-grid">
					<div class="genisich-tool-preview-card">
						<span class="genisich-tool-preview-icon"><span class="dashicons dashicons-admin-network" aria-hidden="true"></span></span>
						<div class="genisich-tool-preview-body">
							<h4><?php esc_html_e( 'Custom login URL', 'genioussonu-site-checkup' ); ?></h4>
							<p>
								<?php if ( ! empty( $genisich_login_slug ) ) : ?>
									<span class="genisich-status-indicator genisich-status-done"><span class="genisich-status-dot" aria-hidden="true"></span> <?php echo esc_html( '/' . $genisich_login_slug . '/' ); ?></span>
								<?php else : ?>
									<span class="genisich-status-indicator genisich-status-attention"><span class="genisich-status-dot" aria-hidden="true"></span> /wp-login.php</span>
								<?php endif; ?>
							</p>
						</div>
						<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary" id="genisich-btn-quick-login-url"><?php esc_html_e( 'Configure', 'genioussonu-site-checkup' ); ?></button>
					</div>

					<div class="genisich-tool-preview-card">
						<span class="genisich-tool-preview-icon"><span class="dashicons dashicons-groups" aria-hidden="true"></span></span>
						<div class="genisich-tool-preview-body">
							<h4><?php esc_html_e( 'Logged-in sessions', 'genioussonu-site-checkup' ); ?></h4>
							<p><?php esc_html_e( 'See where users are signed in and sign out devices.', 'genioussonu-site-checkup' ); ?></p>
						</div>
						<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary" id="genisich-btn-quick-sessions"><?php esc_html_e( 'Manage', 'genioussonu-site-checkup' ); ?></button>
					</div>

					<div class="genisich-tool-preview-card">
						<span class="genisich-tool-preview-icon"><span class="dashicons dashicons-media-document" aria-hidden="true"></span></span>
						<div class="genisich-tool-preview-body">
							<h4><?php esc_html_e( 'Client report', 'genioussonu-site-checkup' ); ?></h4>
							<p><?php esc_html_e( 'A printable summary for clients and stakeholders.', 'genioussonu-site-checkup' ); ?></p>
						</div>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=genioussonu-site-checkup-report' ) ); ?>" class="genisich-btn genisich-btn-sm genisich-btn-secondary"><?php esc_html_e( 'Open', 'genioussonu-site-checkup' ); ?></a>
					</div>
				</div>

			</section>
			<!-- PANEL 2: TASK CHECKS (Shared by security_update, general_check, hardening, advanced_protection, regular_checks, seo_sop, and all) -->
			<section class="genisich-panel" id="genisich-panel-tasks" style="display: none;">
				
				<!-- Section Hero Banner -->
				<div class="genisich-section-banner" id="genisich-section-banner">
					<div class="genisich-section-banner-content">
						<div class="genisich-section-banner-icon-wrap">
							<span class="dashicons dashicons-shield" id="genisich-current-sec-icon"></span>
						</div>
						<div>
							<div class="genisich-section-banner-title-row">
								<h2 id="genisich-current-sec-title"><?php esc_html_e( 'Security Checks', 'genioussonu-site-checkup' ); ?></h2>
								<span class="genisich-section-banner-badge" id="genisich-current-sec-badge">0 checks</span>
							</div>
							<p id="genisich-current-sec-desc"><?php esc_html_e( 'Standard operating procedures for site hardening.', 'genioussonu-site-checkup' ); ?></p>
						</div>
					</div>
					<div class="genisich-section-banner-actions">
						<button type="button" class="genisich-btn genisich-btn-primary" id="genisich-btn-run-section">
							<span class="dashicons dashicons-controls-play"></span> <?php esc_html_e( 'Run read-only checks', 'genioussonu-site-checkup' ); ?>
						</button>
					</div>
				</div>

				<!-- Toolbar & Filters -->
				<div class="genisich-toolbar" role="search" aria-label="<?php esc_attr_e( 'Filter and search checklist procedures', 'genioussonu-site-checkup' ); ?>">
					<div class="genisich-search-box">
						<span class="dashicons dashicons-search" aria-hidden="true"></span>
						<input type="text" id="genisich-search-tasks" class="genisich-search-input" placeholder="<?php esc_attr_e( 'Search checks (title, ID, description)...', 'genioussonu-site-checkup' ); ?>" aria-label="<?php esc_attr_e( 'Search procedures', 'genioussonu-site-checkup' ); ?>" />
						<button type="button" class="genisich-search-clear" id="genisich-search-clear" aria-label="<?php esc_attr_e( 'Clear search query', 'genioussonu-site-checkup' ); ?>" style="display: none;">
							<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
						</button>
					</div>

					<div class="genisich-filter-group">
						<select id="genisich-filter-section" class="genisich-select" aria-label="<?php esc_attr_e( 'Filter by category section', 'genioussonu-site-checkup' ); ?>">
							<option value=""><?php esc_html_e( 'All Sections', 'genioussonu-site-checkup' ); ?></option>
							<option value="security_update"><?php esc_html_e( 'Security Update', 'genioussonu-site-checkup' ); ?></option>
							<option value="general_check"><?php esc_html_e( 'Site Audit', 'genioussonu-site-checkup' ); ?></option>
							<option value="hardening"><?php esc_html_e( 'Hardening', 'genioussonu-site-checkup' ); ?></option>
							<option value="advanced_protection"><?php esc_html_e( 'Advanced Protection', 'genioussonu-site-checkup' ); ?></option>
							<option value="regular_checks"><?php esc_html_e( 'Maintenance', 'genioussonu-site-checkup' ); ?></option>
							<option value="seo_sop"><?php esc_html_e( 'SEO SOP', 'genioussonu-site-checkup' ); ?></option>
						</select>

						<select id="genisich-filter-level" class="genisich-select" aria-label="<?php esc_attr_e( 'Filter by automation level', 'genioussonu-site-checkup' ); ?>">
							<option value=""><?php esc_html_e( 'All Levels', 'genioussonu-site-checkup' ); ?></option>
							<option value="A_instant"><?php esc_html_e( 'Level A: Safe / Instant', 'genioussonu-site-checkup' ); ?></option>
							<option value="A_files"><?php esc_html_e( 'Level A: Config / File Writers', 'genioussonu-site-checkup' ); ?></option>
							<option value="B"><?php esc_html_e( 'Level B: Guided Actions', 'genioussonu-site-checkup' ); ?></option>
							<option value="C"><?php esc_html_e( 'Level C: Manual / Reminders', 'genioussonu-site-checkup' ); ?></option>
						</select>

						<select id="genisich-filter-status" class="genisich-select" aria-label="<?php esc_attr_e( 'Filter by status', 'genioussonu-site-checkup' ); ?>">
							<option value=""><?php esc_html_e( 'All Statuses', 'genioussonu-site-checkup' ); ?></option>
							<option value="pending"><?php esc_html_e( 'To do', 'genioussonu-site-checkup' ); ?></option>
							<option value="done"><?php esc_html_e( 'Completed', 'genioussonu-site-checkup' ); ?></option>
							<option value="applied_unverified"><?php esc_html_e( 'Applied (Unverified)', 'genioussonu-site-checkup' ); ?></option>
							<option value="attention"><?php esc_html_e( 'Found a problem', 'genioussonu-site-checkup' ); ?></option>
							<option value="failed"><?php esc_html_e( 'Critical / Failed', 'genioussonu-site-checkup' ); ?></option>
							<option value="not_applicable"><?php esc_html_e( 'Not Applicable', 'genioussonu-site-checkup' ); ?></option>
						</select>

						<select id="genisich-filter-sort" class="genisich-select" aria-label="<?php esc_attr_e( 'Sort procedures', 'genioussonu-site-checkup' ); ?>">
							<option value="default"><?php esc_html_e( 'Sort: Recommended', 'genioussonu-site-checkup' ); ?></option>
							<option value="status"><?php esc_html_e( 'Sort: Status Priority', 'genioussonu-site-checkup' ); ?></option>
							<option value="level"><?php esc_html_e( 'Sort: Automation Level', 'genioussonu-site-checkup' ); ?></option>
							<option value="title"><?php esc_html_e( 'Sort: Title (A-Z)', 'genioussonu-site-checkup' ); ?></option>
							<option value="last_checked"><?php esc_html_e( 'Sort: Last Verified', 'genioussonu-site-checkup' ); ?></option>
						</select>
					</div>
				</div>

				<!-- Main Tasks Table Container (Horizontal scroll on narrow screens) -->
				<main class="genisich-table-container" id="genisich-tasks-table-wrapper" tabindex="0" aria-label="<?php esc_attr_e( 'Security Procedures Table', 'genioussonu-site-checkup' ); ?>">
					<table class="genisich-table" id="genisich-tasks-table">
						<thead>
							<tr>
								<th class="genisich-col-status"><?php esc_html_e( 'Status', 'genioussonu-site-checkup' ); ?></th>
								<th class="genisich-col-level"><?php esc_html_e( 'Level', 'genioussonu-site-checkup' ); ?></th>
								<th class="genisich-col-task"><?php esc_html_e( 'Check / Procedure', 'genioussonu-site-checkup' ); ?></th>
								<th class="genisich-col-checked"><?php esc_html_e( 'Last Verified', 'genioussonu-site-checkup' ); ?></th>
								<th class="genisich-col-actions"><?php esc_html_e( 'Action', 'genioussonu-site-checkup' ); ?></th>
							</tr>
						</thead>
						<tbody id="genisich-tasks-tbody">
							<!-- Skeleton Placeholders (Zero layout shift while loading) -->
							<tr class="genisich-skeleton-row" aria-hidden="true">
								<td class="genisich-col-status"><div class="genisich-skeleton genisich-skeleton-pill"></div></td>
								<td class="genisich-col-level"><div class="genisich-skeleton genisich-skeleton-pill"></div></td>
								<td class="genisich-col-task">
									<div class="genisich-skeleton genisich-skeleton-title"></div>
									<div class="genisich-skeleton genisich-skeleton-desc"></div>
								</td>
								<td class="genisich-col-checked"><div class="genisich-skeleton genisich-skeleton-text"></div></td>
								<td class="genisich-col-actions"><div class="genisich-skeleton genisich-skeleton-btn"></div></td>
							</tr>
							<tr class="genisich-skeleton-row" aria-hidden="true">
								<td class="genisich-col-status"><div class="genisich-skeleton genisich-skeleton-pill"></div></td>
								<td class="genisich-col-level"><div class="genisich-skeleton genisich-skeleton-pill"></div></td>
								<td class="genisich-col-task">
									<div class="genisich-skeleton genisich-skeleton-title"></div>
									<div class="genisich-skeleton genisich-skeleton-desc"></div>
								</td>
								<td class="genisich-col-checked"><div class="genisich-skeleton genisich-skeleton-text"></div></td>
								<td class="genisich-col-actions"><div class="genisich-skeleton genisich-skeleton-btn"></div></td>
							</tr>
							<tr class="genisich-skeleton-row" aria-hidden="true">
								<td class="genisich-col-status"><div class="genisich-skeleton genisich-skeleton-pill"></div></td>
								<td class="genisich-col-level"><div class="genisich-skeleton genisich-skeleton-pill"></div></td>
								<td class="genisich-col-task">
									<div class="genisich-skeleton genisich-skeleton-title"></div>
									<div class="genisich-skeleton genisich-skeleton-desc"></div>
								</td>
								<td class="genisich-col-checked"><div class="genisich-skeleton genisich-skeleton-text"></div></td>
								<td class="genisich-col-actions"><div class="genisich-skeleton genisich-skeleton-btn"></div></td>
							</tr>
						</tbody>
					</table>
				</main>

			</section>

			<!-- PANEL 3: FEATURES & TOOLS -->
			<section class="genisich-panel" id="genisich-panel-features" style="display: none;">
				
				<div class="genisich-section-banner">
					<div class="genisich-section-banner-content">
						<div class="genisich-section-banner-icon-wrap">
							<span class="dashicons dashicons-admin-tools"></span>
						</div>
						<div>
							<div class="genisich-section-banner-title-row">
								<h2><?php esc_html_e( 'Security Features & Controls', 'genioussonu-site-checkup' ); ?></h2>
								<span class="genisich-section-banner-badge"><?php esc_html_e( 'Active Modules', 'genioussonu-site-checkup' ); ?></span>
							</div>
							<p><?php esc_html_e( 'Login URL, sessions, application passwords, CSP reports and the trusted baseline.', 'genioussonu-site-checkup' ); ?></p>
						</div>
					</div>
				</div>

				<div class="genisich-features-cards-container">
					
					<!-- Feature 1: Rename Login URL -->
					<div class="genisich-feature-card">
						<div class="genisich-feature-card-header">
							<div class="genisich-feature-card-icon"><span class="dashicons dashicons-admin-network"></span></div>
							<div class="genisich-feature-card-titles">
								<h3><?php esc_html_e( 'Custom Login URL (Hide /wp-admin & /wp-login.php)', 'genioussonu-site-checkup' ); ?></h3>
								<p><?php esc_html_e( 'Protects against brute force attacks by hiding the default login endpoint and blocking /wp-admin probes with an unguessable 404.', 'genioussonu-site-checkup' ); ?></p>
							</div>
							<div class="genisich-feature-card-status">
								<?php if ( ! empty( $genisich_login_slug ) ) : ?>
									<span class="genisich-status-indicator genisich-status-done"><span class="genisich-status-dot"></span> <?php esc_html_e( 'Active', 'genioussonu-site-checkup' ); ?></span>
								<?php else : ?>
									<span class="genisich-status-indicator genisich-status-attention"><span class="genisich-status-dot"></span> <?php esc_html_e( 'Default', 'genioussonu-site-checkup' ); ?></span>
								<?php endif; ?>
							</div>
						</div>
						<div class="genisich-feature-card-body">
							<div class="genisich-feature-form-row">
								<label for="genisich-feat-login-slug"><?php esc_html_e( 'Login URL Path:', 'genioussonu-site-checkup' ); ?></label>
								<div class="genisich-input-prefix-wrap">
									<span class="genisich-input-prefix"><?php echo esc_html( home_url( '/' ) ); ?></span>
									<input type="text" id="genisich-feat-login-slug" class="genisich-input" value="<?php echo esc_attr( $genisich_login_slug ); ?>" placeholder="secret-login" />
									<span class="genisich-input-suffix">/</span>
								</div>
								<button type="button" class="genisich-btn genisich-btn-primary" id="genisich-btn-save-feature-login"><?php esc_html_e( 'Save URL', 'genioussonu-site-checkup' ); ?></button>
								<?php if ( ! empty( $genisich_login_slug ) ) : ?>
									<button type="button" class="genisich-btn genisich-btn-subtle" id="genisich-btn-reset-feature-login"><?php esc_html_e( 'Revert to Default', 'genioussonu-site-checkup' ); ?></button>
									<a href="<?php echo esc_url( home_url( '/' . $genisich_login_slug . '/' ) ); ?>" target="_blank" class="genisich-btn genisich-btn-secondary">
										<span class="dashicons dashicons-external"></span> <?php esc_html_e( 'Test Login URL', 'genioussonu-site-checkup' ); ?>
									</a>
								<?php endif; ?>
							</div>
							<div class="genisich-feature-notice">
								<span class="dashicons dashicons-info"></span>
								<span>
									<strong><?php esc_html_e( 'Lockout Recovery Guard:', 'genioussonu-site-checkup' ); ?></strong>
									<?php esc_html_e( 'If you ever forget your custom slug, add ', 'genioussonu-site-checkup' ); ?>
									<code>define( 'GENISICH_DISABLE_LOGIN_RENAME', true );</code>
									<?php esc_html_e( ' to your wp-config.php to immediately restore the standard /wp-login.php.', 'genioussonu-site-checkup' ); ?>
								</span>
							</div>
						</div>
					</div>

					<!-- Feature 2: Active User Sessions -->
					<div class="genisich-feature-card">
						<div class="genisich-feature-card-header">
							<div class="genisich-feature-card-icon"><span class="dashicons dashicons-groups"></span></div>
							<div class="genisich-feature-card-titles">
								<h3><?php esc_html_e( 'Active User Sessions Management', 'genioussonu-site-checkup' ); ?></h3>
								<p><?php esc_html_e( 'See where your account is signed in, with the IP address and browser of each session.', 'genioussonu-site-checkup' ); ?></p>
							</div>
						</div>
						<div class="genisich-feature-card-body">
							<p class="genisich-feature-text">
								<?php esc_html_e( 'If you see a session you do not recognise, sign it out and change your password.', 'genioussonu-site-checkup' ); ?>
							</p>
							<div class="genisich-inline-actions">
								<button type="button" class="genisich-btn genisich-btn-secondary" id="genisich-btn-feat-view-sessions">
									<span class="dashicons dashicons-visibility"></span> <?php esc_html_e( 'Inspect Active Sessions', 'genioussonu-site-checkup' ); ?>
								</button>
								<button type="button" class="genisich-btn genisich-btn-subtle" id="genisich-btn-feat-destroy-sessions">
									<span class="dashicons dashicons-no-alt"></span> <?php esc_html_e( 'Log Out All Other Sessions', 'genioussonu-site-checkup' ); ?>
								</button>
							</div>
						</div>
					</div>

					<!-- Feature 3: Application Passwords Lockdown -->
					<div class="genisich-feature-card">
						<div class="genisich-feature-card-header">
							<div class="genisich-feature-card-icon"><span class="dashicons dashicons-admin-network" aria-hidden="true"></span></div>
							<div class="genisich-feature-card-titles">
								<h3><?php esc_html_e( 'Application Passwords', 'genioussonu-site-checkup' ); ?></h3>
								<p><?php esc_html_e( 'Application passwords let apps sign in without your password. List every one on this site and revoke any you do not recognise.', 'genioussonu-site-checkup' ); ?></p>
							</div>
						</div>
						<div class="genisich-feature-card-body">
							<div class="genisich-inline-actions">
								<button type="button" class="genisich-btn genisich-btn-secondary" id="genisich-btn-feat-app-passwords">
									<span class="dashicons dashicons-admin-generic"></span> <?php esc_html_e( 'Manage Application Passwords', 'genioussonu-site-checkup' ); ?>
								</button>
							</div>
						</div>
					</div>

					<!-- Feature 4: CSP Violation Reports Stream -->
					<div class="genisich-feature-card">
						<div class="genisich-feature-card-header">
							<div class="genisich-feature-card-icon"><span class="dashicons dashicons-bell"></span></div>
							<div class="genisich-feature-card-titles">
								<h3><?php esc_html_e( 'Content Security Policy (CSP) Violations', 'genioussonu-site-checkup' ); ?></h3>
								<p><?php esc_html_e( 'With the report-only Content-Security-Policy on, browsers report scripts and resources from unexpected sources here, which can reveal injected code.', 'genioussonu-site-checkup' ); ?></p>
							</div>
						</div>
						<div class="genisich-feature-card-body">
							<button type="button" class="genisich-btn genisich-btn-secondary" id="genisich-btn-feat-csp-reports">
								<span class="dashicons dashicons-analytics"></span> <?php esc_html_e( 'View CSP Reports Feed', 'genioussonu-site-checkup' ); ?>
							</button>
						</div>
					</div>

					<!-- Feature 5: System & Admin Baseline -->
					<div class="genisich-feature-card">
						<div class="genisich-feature-card-header">
							<div class="genisich-feature-card-icon"><span class="dashicons dashicons-saved"></span></div>
							<div class="genisich-feature-card-titles">
								<h3><?php esc_html_e( 'Administrator & Database Baseline', 'genioussonu-site-checkup' ); ?></h3>
								<p><?php esc_html_e( 'Records the current administrators, site address and must-use plugins as known-good, so a new administrator or a changed site address is flagged.', 'genioussonu-site-checkup' ); ?></p>
							</div>
						</div>
						<div class="genisich-feature-card-body">
							<button type="button" class="genisich-btn genisich-btn-secondary" id="genisich-btn-feat-update-baseline">
								<span class="dashicons dashicons-update"></span> <?php esc_html_e( 'Update & Trust Baseline Now', 'genioussonu-site-checkup' ); ?>
							</button>
						</div>
					</div>

				</div>

			</section>

			<!-- PANEL 4: AUDIT TRAIL -->
			<section class="genisich-panel" id="genisich-panel-audit" style="display: none;">
				
				<div class="genisich-section-banner">
					<div class="genisich-section-banner-content">
						<div class="genisich-section-banner-icon-wrap">
							<span class="dashicons dashicons-format-aside"></span>
						</div>
						<div>
							<div class="genisich-section-banner-title-row">
								<h2><?php esc_html_e( 'Security Audit Trail', 'genioussonu-site-checkup' ); ?></h2>
								<span class="genisich-section-banner-badge"><?php esc_html_e( 'Kept for 12 months', 'genioussonu-site-checkup' ); ?></span>
							</div>
							<p><?php esc_html_e( 'Chronological record of automated hardening procedures, configuration changes, and check executions.', 'genioussonu-site-checkup' ); ?></p>
						</div>
					</div>
				</div>

				<div class="genisich-table-container" tabindex="0" role="region" aria-label="<?php esc_attr_e( 'Audit log', 'genioussonu-site-checkup' ); ?>">
					<table class="genisich-table" id="genisich-audit-table">
						<thead>
							<tr>
								<th class="genisich-audit-col-time"><?php esc_html_e( 'Timestamp', 'genioussonu-site-checkup' ); ?></th>
								<th class="genisich-audit-col-task"><?php esc_html_e( 'Task ID', 'genioussonu-site-checkup' ); ?></th>
								<th class="genisich-audit-col-action"><?php esc_html_e( 'Action', 'genioussonu-site-checkup' ); ?></th>
								<th class="genisich-audit-col-user"><?php esc_html_e( 'User', 'genioussonu-site-checkup' ); ?></th>
								<th class="genisich-audit-col-result"><?php esc_html_e( 'Result', 'genioussonu-site-checkup' ); ?></th>
								<th><?php esc_html_e( 'Technical Log Message (Redacted)', 'genioussonu-site-checkup' ); ?></th>
							</tr>
						</thead>
						<tbody id="genisich-audit-tbody">
							<!-- Populated dynamically via admin.js -->
						</tbody>
					</table>
				</div>

			</section>

			<!-- PANEL: REST API SECURITY AUDITOR -->
			<section class="genisich-panel" id="genisich-panel-rest-api" style="display: none;">
				<div class="genisich-section-banner">
					<div class="genisich-section-banner-content">
						<div class="genisich-section-banner-icon-wrap">
							<span class="dashicons dashicons-rest-api"></span>
						</div>
						<div>
							<div class="genisich-section-banner-title-row">
								<h2><?php esc_html_e( 'REST API Security Auditor', 'genioussonu-site-checkup' ); ?></h2>
								<span class="genisich-section-banner-badge"><?php esc_html_e( 'Endpoint Inspector', 'genioussonu-site-checkup' ); ?></span>
							</div>
							<p><?php esc_html_e( 'Complete discovery and authorization inspection of all registered REST endpoints across core, active plugins, and themes.', 'genioussonu-site-checkup' ); ?></p>
						</div>
					</div>
					<div class="genisich-section-banner-actions">
						<button type="button" class="genisich-btn genisich-btn-primary" id="genisich-btn-refresh-rest-audit">
							<span class="dashicons dashicons-update"></span>
							<?php esc_html_e( 'Re-scan REST Routes', 'genioussonu-site-checkup' ); ?>
						</button>
					</div>
				</div>

				<!-- REST Stats Summary -->
				<div class="genisich-overview-grid">
					<div class="genisich-category-card">
						<div class="genisich-category-header">
							<div>
								<div class="genisich-category-title"><?php esc_html_e( 'Total Endpoints', 'genioussonu-site-checkup' ); ?></div>
								<div class="genisich-category-subtitle"><?php esc_html_e( 'Across all routes', 'genioussonu-site-checkup' ); ?></div>
							</div>
							<div class="genisich-category-stat" id="genisich-rest-stat-total">0</div>
						</div>
					</div>
					<div class="genisich-category-card">
						<div class="genisich-category-header">
							<div>
								<div class="genisich-category-title"><?php esc_html_e( 'Protected Endpoints', 'genioussonu-site-checkup' ); ?></div>
								<div class="genisich-category-subtitle"><?php esc_html_e( 'Capability gated', 'genioussonu-site-checkup' ); ?></div>
							</div>
							<div class="genisich-category-stat" id="genisich-rest-stat-protected">0</div>
						</div>
					</div>
					<div class="genisich-category-card">
						<div class="genisich-category-header">
							<div>
								<div class="genisich-category-title"><?php esc_html_e( 'Publicly Accessible', 'genioussonu-site-checkup' ); ?></div>
								<div class="genisich-category-subtitle"><?php esc_html_e( 'Open to unauthenticated visitors', 'genioussonu-site-checkup' ); ?></div>
							</div>
							<div class="genisich-category-stat" id="genisich-rest-stat-public">0</div>
						</div>
					</div>
					<div class="genisich-category-card">
						<div class="genisich-category-header">
							<div>
								<div class="genisich-category-title"><?php esc_html_e( 'High Risk Write Endpoints', 'genioussonu-site-checkup' ); ?></div>
								<div class="genisich-category-subtitle"><?php esc_html_e( 'Public POST/PUT/DELETE', 'genioussonu-site-checkup' ); ?></div>
							</div>
							<div class="genisich-category-stat" id="genisich-rest-stat-high">0</div>
						</div>
					</div>
				</div>

				<!-- REST Filter Controls -->
				<div class="genisich-filter-bar">
					<div class="genisich-filter-group">
						<button type="button" class="genisich-filter-btn active" data-rest-filter="all" aria-pressed="true"><?php esc_html_e( 'All', 'genioussonu-site-checkup' ); ?></button>
						<button type="button" class="genisich-filter-btn" data-rest-filter="public" aria-pressed="false"><?php esc_html_e( 'Public', 'genioussonu-site-checkup' ); ?></button>
						<button type="button" class="genisich-filter-btn" data-rest-filter="protected" aria-pressed="false"><?php esc_html_e( 'Protected', 'genioussonu-site-checkup' ); ?></button>
						<button type="button" class="genisich-filter-btn" data-rest-filter="needs_review" aria-pressed="false"><?php esc_html_e( 'Needs Review', 'genioussonu-site-checkup' ); ?></button>
						<button type="button" class="genisich-filter-btn" data-rest-filter="critical" aria-pressed="false"><?php esc_html_e( 'High Risk', 'genioussonu-site-checkup' ); ?></button>
					</div>
					<div class="genisich-search-box">
						<input type="search" id="genisich-rest-search" class="genisich-input" placeholder="<?php esc_attr_e( 'Search routes or plugins...', 'genioussonu-site-checkup' ); ?>">
					</div>
				</div>

				<div class="genisich-table-container" tabindex="0" role="region" aria-label="<?php esc_attr_e( 'REST API routes', 'genioussonu-site-checkup' ); ?>">
					<table class="genisich-table" id="genisich-rest-table">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Route Pattern', 'genioussonu-site-checkup' ); ?></th>
								<th><?php esc_html_e( 'Method(s)', 'genioussonu-site-checkup' ); ?></th>
								<th><?php esc_html_e( 'Origin / Namespace', 'genioussonu-site-checkup' ); ?></th>
								<th><?php esc_html_e( 'Permission Callback', 'genioussonu-site-checkup' ); ?></th>
								<th><?php esc_html_e( 'Risk Level', 'genioussonu-site-checkup' ); ?></th>
							</tr>
						</thead>
						<tbody id="genisich-rest-tbody">
							<!-- Populated via admin.js -->
						</tbody>
					</table>
				</div>
			</section>

			<!-- PANEL: DEVELOPER TOOLKIT -->
			<section class="genisich-panel" id="genisich-panel-dev-toolkit" style="display: none;">
				<div class="genisich-section-banner">
					<div class="genisich-section-banner-content">
						<div class="genisich-section-banner-icon-wrap">
							<span class="dashicons dashicons-code-standards"></span>
						</div>
						<div>
							<div class="genisich-section-banner-title-row">
								<h2><?php esc_html_e( 'Developer Toolkit & Diagnostics', 'genioussonu-site-checkup' ); ?></h2>
							</div>
							<p><?php esc_html_e( 'Professional tools for WordPress engineers: environment tagging, sanitized system diagnostic snapshots, WP-Cron inspection, database bloat cleanup, and migration verification.', 'genioussonu-site-checkup' ); ?></p>
						</div>
					</div>
				</div>

				<div class="genisich-overview-grid">
					
					<!-- Toolkit 1: Environment Tag & Admin Bar -->
					<div class="genisich-settings-card">
						<div class="genisich-settings-card-header">
							<div class="genisich-settings-card-icon" data-tone="green">
								<span class="dashicons dashicons-tag"></span>
							</div>
							<div>
								<h3 class="genisich-settings-card-title"><?php esc_html_e( 'Environment Badge Tagging', 'genioussonu-site-checkup' ); ?></h3>
								<p class="genisich-settings-card-desc"><?php esc_html_e( 'Active top admin bar safety badge indicating server environment.', 'genioussonu-site-checkup' ); ?></p>
							</div>
						</div>
						<div class="genisich-settings-card-body">
							<div class="genisich-inline-actions">
								<select id="genisich-dev-env-select" class="genisich-select" aria-label="<?php esc_attr_e( 'Environment', 'genioussonu-site-checkup' ); ?>">
									<option value="production"><?php esc_html_e( 'Production (Red)', 'genioussonu-site-checkup' ); ?></option>
									<option value="staging"><?php esc_html_e( 'Staging (Amber)', 'genioussonu-site-checkup' ); ?></option>
									<option value="development"><?php esc_html_e( 'Development (Gray)', 'genioussonu-site-checkup' ); ?></option>
								</select>
								<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-primary" id="genisich-btn-save-env"><?php esc_html_e( 'Update Badge', 'genioussonu-site-checkup' ); ?></button>
							</div>
							<p class="genisich-help-text" id="genisich-dev-env-help"><?php esc_html_e( 'Smart heuristics inspect your hostname and constants to protect production sites.', 'genioussonu-site-checkup' ); ?></p>
						</div>
					</div>

					<!-- Toolkit 2: Diagnostic Snapshot -->
					<div class="genisich-settings-card">
						<div class="genisich-settings-card-header">
							<div class="genisich-settings-card-icon" data-tone="blue">
								<span class="dashicons dashicons-clipboard"></span>
							</div>
							<div>
								<h3 class="genisich-settings-card-title"><?php esc_html_e( 'Diagnostic Snapshot Export', 'genioussonu-site-checkup' ); ?></h3>
								<p class="genisich-settings-card-desc"><?php esc_html_e( 'Sanitized Markdown report ready for GitHub issues and tickets.', 'genioussonu-site-checkup' ); ?></p>
							</div>
						</div>
						<div class="genisich-settings-card-body">
							<div class="genisich-inline-actions">
								<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-primary" id="genisich-btn-copy-diagnostic">
									<span class="dashicons dashicons-admin-page"></span>
									<?php esc_html_e( 'Copy Markdown to Clipboard', 'genioussonu-site-checkup' ); ?>
								</button>
								<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary" id="genisich-btn-view-diagnostic"><?php esc_html_e( 'View Snapshot', 'genioussonu-site-checkup' ); ?></button>
							</div>
							<p class="genisich-help-text"><?php esc_html_e( 'All database passwords, salts, and secret credentials are strictly redacted.', 'genioussonu-site-checkup' ); ?></p>
						</div>
					</div>

					<!-- Toolkit 3: WP-Cron Scheduled Events -->
					<div class="genisich-settings-card">
						<div class="genisich-settings-card-header">
							<div class="genisich-settings-card-icon" data-tone="amber">
								<span class="dashicons dashicons-calendar-alt"></span>
							</div>
							<div>
								<h3 class="genisich-settings-card-title"><?php esc_html_e( 'WP-Cron Health Auditor', 'genioussonu-site-checkup' ); ?></h3>
								<p class="genisich-settings-card-desc"><?php esc_html_e( 'Detects overdue background tasks and duplicate hooks.', 'genioussonu-site-checkup' ); ?></p>
							</div>
						</div>
						<div class="genisich-settings-card-body">
							<div id="genisich-dev-cron-summary" class="genisich-toolkit-summary">
								<?php esc_html_e( 'Loading scheduled cron events...', 'genioussonu-site-checkup' ); ?>
							</div>
							<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary" id="genisich-btn-refresh-cron"><?php esc_html_e( 'Audit Cron Jobs', 'genioussonu-site-checkup' ); ?></button>
						</div>
					</div>

					<!-- Toolkit 4: Database Health & Bloat -->
					<div class="genisich-settings-card">
						<div class="genisich-settings-card-header">
							<div class="genisich-settings-card-icon" data-tone="red">
								<span class="dashicons dashicons-database"></span>
							</div>
							<div>
								<h3 class="genisich-settings-card-title"><?php esc_html_e( 'Database Bloat & Cleanup', 'genioussonu-site-checkup' ); ?></h3>
								<p class="genisich-settings-card-desc"><?php esc_html_e( 'Orphaned meta, expired transients, and excess revisions.', 'genioussonu-site-checkup' ); ?></p>
							</div>
						</div>
						<div class="genisich-settings-card-body">
							<div id="genisich-dev-db-summary" class="genisich-toolkit-summary">
								<?php esc_html_e( 'Loading database health metrics...', 'genioussonu-site-checkup' ); ?>
							</div>
							<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-danger" id="genisich-btn-clean-db"><?php esc_html_e( 'Clean Up Bloat (Level B)', 'genioussonu-site-checkup' ); ?></button>
						</div>
					</div>

					<!-- Toolkit 5: Migration Readiness -->
					<div class="genisich-settings-card">
						<div class="genisich-settings-card-header">
							<div class="genisich-settings-card-icon" data-tone="violet">
								<span class="dashicons dashicons-migrate"></span>
							</div>
							<div>
								<h3 class="genisich-settings-card-title"><?php esc_html_e( 'Migration Serialization Readiness', 'genioussonu-site-checkup' ); ?></h3>
								<p class="genisich-settings-card-desc"><?php esc_html_e( 'Detects absolute URLs inside serialized PHP objects.', 'genioussonu-site-checkup' ); ?></p>
							</div>
						</div>
						<div class="genisich-settings-card-body">
							<div id="genisich-dev-migration-summary" class="genisich-toolkit-summary">
								<?php esc_html_e( 'Scanning for serialized URL hazards...', 'genioussonu-site-checkup' ); ?>
							</div>
							<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary" id="genisich-btn-check-migration"><?php esc_html_e( 'Re-scan Migration Risk', 'genioussonu-site-checkup' ); ?></button>
						</div>
					</div>

					<!-- Toolkit 6: Weekly Changelog Digest -->
					<div class="genisich-settings-card">
						<div class="genisich-settings-card-header">
							<div class="genisich-settings-card-icon" data-tone="sky">
								<span class="dashicons dashicons-rss"></span>
							</div>
							<div>
								<h3 class="genisich-settings-card-title"><?php esc_html_e( 'Weekly Changelog Digest', 'genioussonu-site-checkup' ); ?></h3>
								<p class="genisich-settings-card-desc"><?php esc_html_e( 'Intelligence summaries for available updates.', 'genioussonu-site-checkup' ); ?></p>
							</div>
						</div>
						<div class="genisich-settings-card-body">
							<div id="genisich-dev-changelog-summary" class="genisich-toolkit-summary">
								<?php esc_html_e( 'Aggregating update transients...', 'genioussonu-site-checkup' ); ?>
							</div>
							<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary" id="genisich-btn-refresh-digest"><?php esc_html_e( 'Refresh Digest', 'genioussonu-site-checkup' ); ?></button>
						</div>
					</div>

				</div>
			</section>

			<!-- PANEL 5: SETTINGS -->
			<section class="genisich-panel" id="genisich-panel-settings" style="display: none;" aria-labelledby="genisich-settings-heading">

				<div class="genisich-section-banner">
					<div class="genisich-section-banner-content">
						<div class="genisich-section-banner-icon-wrap">
							<span class="dashicons dashicons-admin-generic" aria-hidden="true"></span>
						</div>
						<div>
							<div class="genisich-section-banner-title-row">
								<h2 id="genisich-settings-heading"><?php esc_html_e( 'Settings', 'genioussonu-site-checkup' ); ?></h2>
							</div>
							<p><?php esc_html_e( 'Choose which outside services Site Checkup may contact, where alerts go, and what appears on client reports.', 'genioussonu-site-checkup' ); ?></p>
						</div>
					</div>
				</div>

				<form class="genisich-settings-form" id="genisich-settings-form" novalidate>

					<div class="genisich-card genisich-settings-section">
						<div class="genisich-settings-section-head">
							<h3><?php esc_html_e( 'Outside services', 'genioussonu-site-checkup' ); ?></h3>
							<p><?php esc_html_e( 'Everything is off until you switch it on. Only plugin and theme slugs, version numbers and your own API key (if any) are sent. Keys are stored encrypted and never shown again.', 'genioussonu-site-checkup' ); ?></p>
						</div>

						<?php
						$genisich_services = array(
							array(
								'optin' => 'wporg_api_optin',
								'name'  => __( 'WordPress.org', 'genioussonu-site-checkup' ),
								'desc'  => __( 'Core file checksums, closed-plugin detection and security notes in plugin changelogs (api.wordpress.org).', 'genioussonu-site-checkup' ),
							),
							array(
								'optin'  => 'patchstack_optin',
								'name'   => __( 'Patchstack', 'genioussonu-site-checkup' ),
								'desc'   => __( 'Known vulnerabilities in installed plugins and themes (patchstack.com). Requires an API key.', 'genioussonu-site-checkup' ),
								'secret' => 'patchstack_api_key',
								'has'    => 'has_patchstack_key',
								'label'  => __( 'Patchstack API key', 'genioussonu-site-checkup' ),
							),
							array(
								'optin'  => 'wpscan_optin',
								'name'   => __( 'WPScan', 'genioussonu-site-checkup' ),
								'desc'   => __( 'WordPress vulnerability database (wpscan.com). Requires an API token. Results are never cached, per WPScan terms.', 'genioussonu-site-checkup' ),
								'secret' => 'wpscan_token',
								'has'    => 'has_wpscan_key',
								'label'  => __( 'WPScan API token', 'genioussonu-site-checkup' ),
							),
							array(
								'optin'  => 'ghsa_optin',
								'name'   => __( 'GitHub Advisory Database', 'genioussonu-site-checkup' ),
								'desc'   => __( 'Security advisories on GitHub (api.github.com). Covers the few plugins also published as Composer packages, such as WooCommerce. A token is optional and raises rate limits.', 'genioussonu-site-checkup' ),
								'secret' => 'ghsa_api_key',
								'has'    => 'has_ghsa_key',
								'label'  => __( 'GitHub token (optional)', 'genioussonu-site-checkup' ),
							),
							array(
								'optin'  => 'nvd_optin',
								'name'   => __( 'NIST National Vulnerability Database', 'genioussonu-site-checkup' ),
								'desc'   => __( 'Published CVEs for WordPress plugins and themes, with the exact affected versions (services.nvd.nist.gov). A free API key is optional and allows more lookups per minute.', 'genioussonu-site-checkup' ),
								'secret' => 'nvd_api_key',
								'has'    => 'has_nvd_key',
								'label'  => __( 'NVD API key (optional)', 'genioussonu-site-checkup' ),
							),
							array(
								'optin' => 'osv_optin',
								'name'  => __( 'OSV.dev', 'genioussonu-site-checkup' ),
								'desc'  => __( 'Open-source vulnerability ranges (api.osv.dev) for plugins also published as Composer packages. No key needed.', 'genioussonu-site-checkup' ),
							),
							array(
								'optin' => 'cisa_kev_optin',
								'name'  => __( 'CISA Known Exploited Vulnerabilities', 'genioussonu-site-checkup' ),
								'desc'  => __( 'Flags CVEs that are being exploited in the wild (cisa.gov public catalog). No key needed, no site data sent.', 'genioussonu-site-checkup' ),
							),
						);
						foreach ( $genisich_services as $genisich_service ) :
							$genisich_field_id = 'genisich-setting-' . str_replace( '_', '-', $genisich_service['optin'] );
							?>
							<div class="genisich-service-row">
								<label class="genisich-switch" for="<?php echo esc_attr( $genisich_field_id ); ?>">
									<input type="checkbox" id="<?php echo esc_attr( $genisich_field_id ); ?>" data-setting="<?php echo esc_attr( $genisich_service['optin'] ); ?>" />
									<span class="genisich-switch-track" aria-hidden="true"></span>
									<span class="genisich-service-text">
										<strong><?php echo esc_html( $genisich_service['name'] ); ?></strong>
										<span><?php echo esc_html( $genisich_service['desc'] ); ?></span>
									</span>
								</label>
								<?php if ( ! empty( $genisich_service['secret'] ) ) : ?>
									<div class="genisich-service-secret">
										<label for="<?php echo esc_attr( $genisich_field_id . '-key' ); ?>"><?php echo esc_html( $genisich_service['label'] ); ?></label>
										<input type="password" class="genisich-input" id="<?php echo esc_attr( $genisich_field_id . '-key' ); ?>" data-secret="<?php echo esc_attr( $genisich_service['secret'] ); ?>" data-has="<?php echo esc_attr( $genisich_service['has'] ); ?>" autocomplete="off" spellcheck="false" />
										<p class="genisich-input-hint" data-secret-status="<?php echo esc_attr( $genisich_service['secret'] ); ?>"></p>
									</div>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>

					<div class="genisich-card genisich-settings-section">
						<div class="genisich-settings-section-head">
							<h3><?php esc_html_e( 'Security alerts', 'genioussonu-site-checkup' ); ?></h3>
							<p><?php esc_html_e( 'Off by default: Site Checkup sends nothing until you enter an address or switch on a webhook here. Alerts cover repeated login attacks, changed WordPress core files, PHP files in uploads and sessions ended by another administrator.', 'genioussonu-site-checkup' ); ?></p>
						</div>
						<div class="genisich-field">
							<label for="genisich-setting-alert-email"><?php esc_html_e( 'Alert email', 'genioussonu-site-checkup' ); ?></label>
							<input type="email" class="genisich-input" id="genisich-setting-alert-email" data-setting="alert_email" autocomplete="email" placeholder="<?php esc_attr_e( 'No alert emails', 'genioussonu-site-checkup' ); ?>" />
							<p class="genisich-input-hint">
								<?php esc_html_e( 'Leave empty for no alert emails. The site administration email is never used.', 'genioussonu-site-checkup' ); ?>
							</p>
						</div>
						<div class="genisich-field">
							<label for="genisich-setting-webhook-url"><?php esc_html_e( 'Webhook URL', 'genioussonu-site-checkup' ); ?></label>
							<input type="url" class="genisich-input" id="genisich-setting-webhook-url" data-setting="webhook_url" placeholder="https://hooks.slack.com/services/…" inputmode="url" />
						</div>
						<label class="genisich-switch" for="genisich-setting-webhook-optin">
							<input type="checkbox" id="genisich-setting-webhook-optin" data-setting="webhook_optin" />
							<span class="genisich-switch-track" aria-hidden="true"></span>
							<span class="genisich-service-text">
								<strong><?php esc_html_e( 'Send alerts to this webhook', 'genioussonu-site-checkup' ); ?></strong>
								<span><?php esc_html_e( 'Requests are checked against private and internal addresses before sending.', 'genioussonu-site-checkup' ); ?></span>
							</span>
						</label>
					</div>

					<div class="genisich-card genisich-settings-section">
						<div class="genisich-settings-section-head">
							<h3><?php esc_html_e( 'Visibility', 'genioussonu-site-checkup' ); ?></h3>
						</div>
						<label class="genisich-switch" for="genisich-setting-show-wp-dashboard">
							<input type="checkbox" id="genisich-setting-show-wp-dashboard" data-setting="show_wp_dashboard" />
							<span class="genisich-switch-track" aria-hidden="true"></span>
							<span class="genisich-service-text">
								<strong><?php esc_html_e( 'Show results on the WordPress Dashboard and in Site Health', 'genioussonu-site-checkup' ); ?></strong>
								<span><?php esc_html_e( 'Off by default. When on, every administrator, including clients, sees which checks found a problem.', 'genioussonu-site-checkup' ); ?></span>
							</span>
						</label>
					</div>

					<div class="genisich-card genisich-settings-section">
						<div class="genisich-settings-section-head">
							<h3><?php esc_html_e( 'Safety', 'genioussonu-site-checkup' ); ?></h3>
						</div>
						<label class="genisich-switch" for="genisich-setting-require-password-confirmation">
							<input type="checkbox" id="genisich-setting-require-password-confirmation" data-setting="require_password_confirmation" />
							<span class="genisich-switch-track" aria-hidden="true"></span>
							<span class="genisich-service-text">
								<strong><?php esc_html_e( 'Ask for my password before destructive actions', 'genioussonu-site-checkup' ); ?></strong>
								<span><?php esc_html_e( 'Deleting plugins, rotating salts, changing the login URL and editing server files will ask for your password (remembered for 30 minutes).', 'genioussonu-site-checkup' ); ?></span>
							</span>
						</label>
					</div>

					<div class="genisich-card genisich-settings-section">
						<div class="genisich-settings-section-head">
							<h3><?php esc_html_e( 'Incident contact & client reports', 'genioussonu-site-checkup' ); ?></h3>
							<p><?php esc_html_e( 'Shown on the client report so the right people are called when something goes wrong.', 'genioussonu-site-checkup' ); ?></p>
						</div>
						<div class="genisich-field-grid">
							<div class="genisich-field">
								<label for="genisich-setting-incident-name"><?php esc_html_e( 'Emergency contact', 'genioussonu-site-checkup' ); ?></label>
								<input type="text" class="genisich-input" id="genisich-setting-incident-name" data-setting="incident_contact_name" autocomplete="name" />
							</div>
							<div class="genisich-field">
								<label for="genisich-setting-incident-email"><?php esc_html_e( 'Emergency email', 'genioussonu-site-checkup' ); ?></label>
								<input type="email" class="genisich-input" id="genisich-setting-incident-email" data-setting="incident_contact_email" autocomplete="email" />
							</div>
							<div class="genisich-field">
								<label for="genisich-setting-incident-phone"><?php esc_html_e( 'Emergency phone', 'genioussonu-site-checkup' ); ?></label>
								<input type="tel" class="genisich-input" id="genisich-setting-incident-phone" data-setting="incident_contact_phone" autocomplete="tel" />
							</div>
							<div class="genisich-field">
								<label for="genisich-setting-agency-name"><?php esc_html_e( 'Prepared by (agency or team)', 'genioussonu-site-checkup' ); ?></label>
								<input type="text" class="genisich-input" id="genisich-setting-agency-name" data-setting="agency_name" autocomplete="organization" />
							</div>
						</div>
						<div class="genisich-field">
							<label for="genisich-setting-incident-notes"><?php esc_html_e( 'Incident procedure', 'genioussonu-site-checkup' ); ?></label>
							<textarea class="genisich-input" id="genisich-setting-incident-notes" data-setting="incident_contact_notes" rows="3"></textarea>
							<p class="genisich-input-hint"><?php esc_html_e( 'For example: who to call first and where credentials are kept. Do not paste passwords here.', 'genioussonu-site-checkup' ); ?></p>
						</div>
					</div>

					<div class="genisich-settings-actions">
						<span id="genisich-page-settings-save-status" class="genisich-save-status" role="status" aria-live="polite"></span>
						<button type="submit" class="genisich-btn genisich-btn-primary" id="genisich-btn-page-save-settings">
							<span class="dashicons dashicons-saved" aria-hidden="true"></span> <?php esc_html_e( 'Save settings', 'genioussonu-site-checkup' ); ?>
						</button>
					</div>
				</form>
			</section>

		</div><!-- /.genisich-main-content -->

	</div><!-- /.genisich-app-layout -->

	<!-- Modal Dialogs (Preserved exactly for full backward compatibility) -->
	<?php require GENISICH_PLUGIN_DIR . 'admin/views/modal-diff.php'; ?>
	<?php require GENISICH_PLUGIN_DIR . 'admin/views/modal-nginx.php'; ?>
	<?php require GENISICH_PLUGIN_DIR . 'admin/views/modal-backup.php'; ?>
	<?php require GENISICH_PLUGIN_DIR . 'admin/views/modal-note.php'; ?>
	<?php require GENISICH_PLUGIN_DIR . 'admin/views/modal-login-rename.php'; ?>
	<?php require GENISICH_PLUGIN_DIR . 'admin/views/modal-delete-plugin.php'; ?>
	<?php require GENISICH_PLUGIN_DIR . 'admin/views/modal-reauth.php'; ?>
	<?php require GENISICH_PLUGIN_DIR . 'admin/views/modal-sessions.php'; ?>
	<?php require GENISICH_PLUGIN_DIR . 'admin/views/modal-app-passwords.php'; ?>
	<?php require GENISICH_PLUGIN_DIR . 'admin/views/modal-csp-reports.php'; ?>
	<?php require GENISICH_PLUGIN_DIR . 'admin/views/modal-confirm.php'; ?>
	<?php require GENISICH_PLUGIN_DIR . 'admin/views/modal-diagnostic.php'; ?>
	<!-- Side Drawer for Findings, SOP Rationale, and Evidence Trail -->
	<div class="genisich-drawer-backdrop" id="genisich-drawer-backdrop" aria-hidden="true" style="display: none;"></div>
	<aside class="genisich-drawer" id="genisich-drawer" role="dialog" aria-modal="true" aria-labelledby="genisich-drawer-title" aria-hidden="true" style="display: none;">
		<div class="genisich-drawer-header">
			<div class="genisich-drawer-title-wrap">
				<span class="genisich-chip genisich-chip-instant" id="genisich-drawer-level-chip">Level A</span>
				<h3 id="genisich-drawer-title" class="genisich-drawer-title"><?php esc_html_e( 'Procedure Details', 'genioussonu-site-checkup' ); ?></h3>
			</div>
			<button type="button" class="genisich-drawer-close" id="genisich-drawer-close" aria-label="<?php esc_attr_e( 'Close details drawer', 'genioussonu-site-checkup' ); ?>">
				<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
			</button>
		</div>
		<div class="genisich-drawer-body" id="genisich-drawer-body">
			<!-- Populated via admin.js -->
		</div>
		<div class="genisich-drawer-footer" id="genisich-drawer-footer">
			<!-- Populated via admin.js -->
		</div>
	</aside>

	<!-- Sticky Bulk Action Bar -->
	<div class="genisich-sticky-bulk-bar" id="genisich-sticky-bulk-bar" role="region" aria-label="<?php esc_attr_e( 'Bulk actions and progress', 'genioussonu-site-checkup' ); ?>" style="display: none;">
		<div class="genisich-sticky-bulk-content">
			<div class="genisich-sticky-bulk-status">
				<div class="genisich-sticky-bulk-indicator">
					<span class="dashicons dashicons-shield-alt" aria-hidden="true"></span>
				</div>
				<div>
					<strong id="genisich-sticky-bulk-title"><?php esc_html_e( 'Run read-only checks', 'genioussonu-site-checkup' ); ?></strong>
					<span id="genisich-sticky-bulk-desc" class="genisich-sticky-bulk-meta"><?php esc_html_e( 'These checks only read your site and change nothing.', 'genioussonu-site-checkup' ); ?></span>
				</div>
			</div>
			<div class="genisich-sticky-bulk-progress-wrap" id="genisich-sticky-progress-wrap" style="display: none;">
				<div class="genisich-sticky-progress-meta">
					<span id="genisich-sticky-progress-text"><?php esc_html_e( 'Running checks...', 'genioussonu-site-checkup' ); ?></span>
					<span id="genisich-sticky-progress-count">0 / 0</span>
				</div>
				<div class="genisich-sticky-progress-track" aria-hidden="true">
					<div class="genisich-sticky-progress-fill" id="genisich-sticky-progress-fill"></div>
				</div>
			</div>
			<div class="genisich-sticky-bulk-actions">
				<button type="button" class="genisich-btn genisich-btn-primary" id="genisich-btn-sticky-batch-run">
					<span class="dashicons dashicons-controls-play" aria-hidden="true"></span>
					<span id="genisich-sticky-run-text"><?php esc_html_e( 'Run read-only checks', 'genioussonu-site-checkup' ); ?></span>
				</button>
				<button type="button" class="genisich-btn genisich-btn-subtle" id="genisich-btn-sticky-batch-cancel" style="display: none;">
					<span class="dashicons dashicons-controls-pause" aria-hidden="true"></span>
					<?php esc_html_e( 'Stop', 'genioussonu-site-checkup' ); ?>
				</button>
			</div>
		</div>
	</div>

	<!-- Toast Notifications Container -->
	<div class="genisich-toast-container" id="genisich-toast-container" aria-live="polite" aria-atomic="true"></div>

	<footer class="genisich-dashboard-footer">
		<div class="genisich-footer-attribution">
			<span><?php esc_html_e( 'Site Checkup', 'genioussonu-site-checkup' ); ?> v<?php echo esc_html( GENISICH_VERSION ); ?></span>
			<span aria-hidden="true">&middot;</span>
			<span><?php esc_html_e( 'by', 'genioussonu-site-checkup' ); ?> <a href="https://sitecheckup.wefik.world/" target="_blank" rel="noopener noreferrer">WEFIK</a></span>
		</div>
		<nav class="genisich-footer-links" aria-label="<?php esc_attr_e( 'Help and documentation', 'genioussonu-site-checkup' ); ?>">
			<a href="https://www.genioussonu.me/plugin/genioussonu-site-checkup/docs/" target="_blank" rel="noopener noreferrer"><span class="dashicons dashicons-book" aria-hidden="true"></span> <?php esc_html_e( 'Docs', 'genioussonu-site-checkup' ); ?></a>
			<a href="https://wordpress.org/support/plugin/genioussonu-site-checkup/" target="_blank" rel="noopener noreferrer"><span class="dashicons dashicons-sos" aria-hidden="true"></span> <?php esc_html_e( 'Support', 'genioussonu-site-checkup' ); ?></a>
			<a href="https://wordpress.org/plugins/genioussonu-site-checkup/#developers" target="_blank" rel="noopener noreferrer"><span class="dashicons dashicons-backup" aria-hidden="true"></span> <?php esc_html_e( 'Changelog', 'genioussonu-site-checkup' ); ?></a>
			<a href="https://www.genioussonu.me/plugin/genioussonu-site-checkup/privacy-policy/" target="_blank" rel="noopener noreferrer"><span class="dashicons dashicons-shield" aria-hidden="true"></span> <?php esc_html_e( 'Privacy', 'genioussonu-site-checkup' ); ?></a>
		</nav>
	</footer>

</div>
