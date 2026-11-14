<?php
/**
 * Main Check-up Dashboard View — v2.0
 *
 * Professional sidebar + content panel layout modeled after top WordPress plugins
 * (WooCommerce, Yoast SEO, WP Rocket, Solid Security).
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

$genisich_registry      = GENISICH_Task_Registry::get_instance();
$genisich_sections      = GENISICH_Task_Registry::$sections;
$genisich_server_type   = GENISICH_Htaccess_Manager::get_server_type();
$genisich_has_htaccess  = GENISICH_Htaccess_Manager::supports_htaccess();
$genisich_backup_status = GENISICH_Backup_Guard::get_backup_status();
$genisich_login_slug            = GENISICH_Login_Renamer::get_login_slug();
$genisich_login_status          = GENISICH_Login_Renamer::get_status();
$genisich_login_block_behavior  = GENISICH_Login_Renamer::get_block_behavior();
$genisich_login_custom_redirect = GENISICH_Login_Renamer::get_custom_redirect();
$genisich_login_cache_warning   = GENISICH_Login_Renamer::get_page_cache_warning();
$genisich_login_url             = ! empty( $genisich_login_slug ) ? GENISICH_Login_Renamer::get_custom_login_url() : GENISICH_Login_Renamer::get_unfiltered_login_url();
?>

<div class="wrap genisich-wrap" id="genisich-app">

	<!-- Top Product Header -->
	<header class="genisich-page-header">
		<div class="genisich-header-title-area">
			<img src="<?php echo esc_url( GENISICH_PLUGIN_URL . 'media/genioussonu-site-checkup-icon.svg' ); ?>" alt="GeniousSonu Site Checkup" width="38" height="38" class="genisich-brand-icon-img" />
			<div class="genisich-header-titles">
				<div class="genisich-header-headline-row">
					<h1>
						<?php esc_html_e( 'GeniousSonu Site Checkup', 'genioussonu-site-checkup' ); ?>
						<span class="genisich-version-tag">v<?php echo esc_html( GENISICH_VERSION ); ?></span>
					</h1>
					<?php
					$genisich_env_type = class_exists( 'GENISICH_Environment_Badge' ) ? GENISICH_Environment_Badge::get_environment_type() : 'production';
					?>
					<span class="genisich-header-env-badge genisich-env-<?php echo esc_attr( $genisich_env_type ); ?>" id="genisich-header-env-badge" title="<?php esc_attr_e( 'Current Server Environment Tag', 'genioussonu-site-checkup' ); ?>">
						<span class="genisich-status-dot" aria-hidden="true"></span>
						<span id="genisich-header-env-label"><?php echo esc_html( ucfirst( $genisich_env_type ) ); ?></span>
					</span>
					<div class="genisich-header-score-pill" id="genisich-header-score-pill" title="<?php esc_attr_e( 'Current SOP Security Hardening Coverage', 'genioussonu-site-checkup' ); ?>" role="status">
						<span class="dashicons dashicons-shield-alt" aria-hidden="true"></span>
						<span class="genisich-header-score-pct" id="genisich-header-score-pct">0%</span>
						<span class="genisich-header-score-grade" id="genisich-header-score-grade"><?php esc_html_e( 'Coverage', 'genioussonu-site-checkup' ); ?></span>
					</div>
				</div>
				<p><?php esc_html_e( 'SOP Security Hardening & Audit Orchestrator', 'genioussonu-site-checkup' ); ?></p>
			</div>
		</div>

		<div class="genisich-header-actions">
			<button type="button" class="genisich-btn genisich-btn-secondary" id="genisich-btn-confirm-backup" title="<?php esc_attr_e( 'Confirm that a host/cPanel backup was verified within 48h', 'genioussonu-site-checkup' ); ?>">
				<span class="dashicons dashicons-cloud" aria-hidden="true"></span> <?php esc_html_e( 'Confirm Backup', 'genioussonu-site-checkup' ); ?>
			</button>
			<button type="button" class="genisich-btn genisich-btn-secondary" id="genisich-btn-update-baseline" title="<?php esc_attr_e( 'Update trusted administrator and database baseline', 'genioussonu-site-checkup' ); ?>">
				<span class="dashicons dashicons-saved" aria-hidden="true"></span> <?php esc_html_e( 'Trust Baseline', 'genioussonu-site-checkup' ); ?>
			</button>
			<button type="button" class="genisich-btn genisich-btn-secondary" id="genisich-btn-open-settings" title="<?php esc_attr_e( 'Configure API keys and incident response contacts', 'genioussonu-site-checkup' ); ?>">
				<span class="dashicons dashicons-admin-generic" aria-hidden="true"></span> <?php esc_html_e( 'Settings', 'genioussonu-site-checkup' ); ?>
			</button>
		</div>
	</header>

	<!-- Live Batch Execution Progress Strip (Hidden by default) -->
	<div class="genisich-batch-banner" id="genisich-batch-banner" style="display: none;">
		<div class="genisich-batch-info">
			<span class="genisich-spinner" aria-hidden="true"></span>
			<span id="genisich-batch-text"><?php esc_html_e( 'Processing safe verification tasks...', 'genioussonu-site-checkup' ); ?></span>
			<span class="genisich-batch-count" id="genisich-batch-count">0 / 0</span>
		</div>
		<div class="genisich-batch-progress-bar">
			<div class="genisich-batch-progress-fill" id="genisich-batch-progress" style="width: 0%;"></div>
		</div>
		<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-subtle" id="genisich-batch-cancel"><?php esc_html_e( 'Stop', 'genioussonu-site-checkup' ); ?></button>
	</div>

	<!-- In-Plugin Milestone Review Prompt -->
	<?php
	$genisich_review_dismissed = get_option( 'genisich_review_prompt_dismissed', false );
	$genisich_tasks_done       = (int) get_option( 'genisich_completed_tasks_count', 0 );
	if ( ! $genisich_review_dismissed && $genisich_tasks_done >= 3 ) :
	?>
	<div class="genisich-review-prompt" id="genisich-review-prompt" style="margin: 0 0 20px 0; padding: 16px 20px; background: var(--genisich-surface); border: 1px solid var(--genisich-brand); border-left: 4px solid var(--genisich-brand); border-radius: var(--genisich-radius-md); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px;">
		<div style="display: flex; align-items: center; gap: 14px;">
			<span class="dashicons dashicons-star-filled" style="font-size: 26px; width: 26px; height: 26px; color: #f59e0b;" aria-hidden="true"></span>
			<div>
				<h3 style="margin: 0 0 4px; font-size: 14px; font-weight: 600; color: var(--genisich-text-primary);">
					<?php esc_html_e( 'Loving GeniousSonu Site Checkup? Help us grow with a 5-star review!', 'genioussonu-site-checkup' ); ?>
				</h3>
				<p style="margin: 0; font-size: 13px; color: var(--genisich-text-secondary);">
					<?php
					echo esc_html(
						sprintf(
							/* translators: %d: number of completed security tasks */
							__( 'You have successfully run %d security hardening and audit checks. Leaving a quick review helps us immensely!', 'genioussonu-site-checkup' ),
							$genisich_tasks_done
						)
					);
					?>
				</p>
			</div>
		</div>
		<div style="display: flex; align-items: center; gap: 10px; flex-shrink: 0;">
			<a href="https://wordpress.org/support/plugin/genioussonu-site-checkup/reviews/#new-post" target="_blank" rel="noopener noreferrer" class="genisich-btn genisich-btn-primary" id="genisich-btn-review-now">
				<span class="dashicons dashicons-external"></span> <?php esc_html_e( 'Leave a 5-Star Review', 'genioussonu-site-checkup' ); ?>
			</a>
			<button type="button" class="genisich-btn genisich-btn-secondary" id="genisich-btn-review-already">
				<?php esc_html_e( 'I Already Did', 'genioussonu-site-checkup' ); ?>
			</button>
			<button type="button" class="genisich-btn genisich-btn-subtle" id="genisich-btn-review-dismiss" title="<?php esc_attr_e( 'Dismiss permanently', 'genioussonu-site-checkup' ); ?>">
				<?php esc_html_e( 'Maybe Later', 'genioussonu-site-checkup' ); ?>
			</button>
		</div>
	</div>
	<?php endif; ?>

	<!-- Main App Layout: Sidebar Navigation + Content Area -->
	<div class="genisich-app-layout">

		<!-- Left Sidebar Navigation -->
		<aside class="genisich-sidebar" aria-label="<?php esc_attr_e( 'GeniousSonu Site Checkup Navigation', 'genioussonu-site-checkup' ); ?>">
			
			<div class="genisich-sidebar-group">
				<div class="genisich-sidebar-heading"><?php esc_html_e( 'Dashboard', 'genioussonu-site-checkup' ); ?></div>
				<button type="button" class="genisich-sidebar-item genisich-tab active" data-tab="overview">
					<span class="dashicons dashicons-dashboard" aria-hidden="true"></span>
					<span class="genisich-sidebar-label"><?php esc_html_e( 'Overview', 'genioussonu-site-checkup' ); ?></span>
					<span class="genisich-sidebar-badge" id="genisich-badge-overview-pct">0%</span>
				</button>
			</div>

			<div class="genisich-sidebar-group">
				<div class="genisich-sidebar-heading"><?php esc_html_e( 'Checkup Tasks', 'genioussonu-site-checkup' ); ?></div>
				
				<button type="button" class="genisich-sidebar-item genisich-tab" data-tab="security_update">
					<span class="dashicons dashicons-shield" aria-hidden="true"></span>
					<span class="genisich-sidebar-label"><?php esc_html_e( 'Security Update', 'genioussonu-site-checkup' ); ?></span>
					<span class="genisich-sidebar-badge" id="genisich-badge-sec-update">5</span>
				</button>

				<button type="button" class="genisich-sidebar-item genisich-tab" data-tab="general_check">
					<span class="dashicons dashicons-visibility" aria-hidden="true"></span>
					<span class="genisich-sidebar-label"><?php esc_html_e( 'Site Audit', 'genioussonu-site-checkup' ); ?></span>
					<span class="genisich-sidebar-badge" id="genisich-badge-gen-check">13</span>
				</button>

				<button type="button" class="genisich-sidebar-item genisich-tab" data-tab="hardening">
					<span class="dashicons dashicons-lock" aria-hidden="true"></span>
					<span class="genisich-sidebar-label"><?php esc_html_e( 'Hardening', 'genioussonu-site-checkup' ); ?></span>
					<span class="genisich-sidebar-badge" id="genisich-badge-hardening">14</span>
				</button>

				<button type="button" class="genisich-sidebar-item genisich-tab" data-tab="advanced_protection">
					<span class="dashicons dashicons-shield-alt" aria-hidden="true"></span>
					<span class="genisich-sidebar-label"><?php esc_html_e( 'Advanced', 'genioussonu-site-checkup' ); ?></span>
					<span class="genisich-sidebar-badge" id="genisich-badge-adv-prot">13</span>
				</button>

				<button type="button" class="genisich-sidebar-item genisich-tab" data-tab="regular_checks">
					<span class="dashicons dashicons-calendar-alt" aria-hidden="true"></span>
					<span class="genisich-sidebar-label"><?php esc_html_e( 'Maintenance', 'genioussonu-site-checkup' ); ?></span>
					<span class="genisich-sidebar-badge" id="genisich-badge-reg-checks">7</span>
				</button>

				<button type="button" class="genisich-sidebar-item genisich-tab" data-tab="seo_sop">
					<span class="dashicons dashicons-search" aria-hidden="true"></span>
					<span class="genisich-sidebar-label"><?php esc_html_e( 'SEO SOP', 'genioussonu-site-checkup' ); ?></span>
					<span class="genisich-sidebar-badge" id="genisich-badge-seo">3</span>
				</button>

				<button type="button" class="genisich-sidebar-item genisich-tab" data-tab="all">
					<span class="dashicons dashicons-list-view" aria-hidden="true"></span>
					<span class="genisich-sidebar-label"><?php esc_html_e( 'All Checks', 'genioussonu-site-checkup' ); ?></span>
					<span class="genisich-sidebar-badge" id="genisich-badge-all">55</span>
				</button>
			</div>

			<div class="genisich-sidebar-group">
				<div class="genisich-sidebar-heading"><?php esc_html_e( 'Tools & Records', 'genioussonu-site-checkup' ); ?></div>
				
				<button type="button" class="genisich-sidebar-item genisich-tab" data-tab="features">
					<span class="dashicons dashicons-admin-tools" aria-hidden="true"></span>
					<span class="genisich-sidebar-label"><?php esc_html_e( 'Security Features', 'genioussonu-site-checkup' ); ?></span>
				</button>

				<button type="button" class="genisich-sidebar-item genisich-tab" data-tab="audit_trail">
					<span class="dashicons dashicons-format-aside" aria-hidden="true"></span>
					<span class="genisich-sidebar-label"><?php esc_html_e( 'Audit Trail', 'genioussonu-site-checkup' ); ?></span>
				</button>

				<button type="button" class="genisich-sidebar-item genisich-tab" data-tab="rest_api">
					<span class="dashicons dashicons-rest-api" aria-hidden="true"></span>
					<span class="genisich-sidebar-label"><?php esc_html_e( 'REST API', 'genioussonu-site-checkup' ); ?></span>
				</button>

				<button type="button" class="genisich-sidebar-item genisich-tab" data-tab="dev_toolkit">
					<span class="dashicons dashicons-code-standards" aria-hidden="true"></span>
					<span class="genisich-sidebar-label"><?php esc_html_e( 'Developer Toolkit', 'genioussonu-site-checkup' ); ?></span>
				</button>

				<a href="<?php echo esc_url( admin_url( 'admin.php?page=genioussonu-site-checkup-report' ) ); ?>" class="genisich-sidebar-item genisich-sidebar-link">
					<span class="dashicons dashicons-media-document" aria-hidden="true"></span>
					<span class="genisich-sidebar-label"><?php esc_html_e( 'Client Report', 'genioussonu-site-checkup' ); ?></span>
					<span class="dashicons dashicons-external" style="font-size: 13px; margin-left: auto;"></span>
				</a>

				<button type="button" class="genisich-sidebar-item genisich-tab" data-tab="settings">
					<span class="dashicons dashicons-admin-generic" aria-hidden="true"></span>
					<span class="genisich-sidebar-label"><?php esc_html_e( 'Settings', 'genioussonu-site-checkup' ); ?></span>
				</button>
			</div>

			<!-- Sidebar Footer Info -->
			<div class="genisich-sidebar-info">
				<div class="genisich-sidebar-env-badge">
					<span class="genisich-status-dot" style="background: var(--genisich-success);"></span>
					<span><?php echo esc_html( strtoupper( $genisich_server_type ) ); ?> &bull; PHP <?php echo esc_html( PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION ); ?></span>
				</div>
			</div>

		</aside>

		<!-- Right Content Panels Area -->
		<div class="genisich-main-content">

			<!-- PANEL 1: OVERVIEW (Executive Command Center) -->
			<section class="genisich-panel" id="genisich-panel-overview">

				<!-- Executive Security Posture Hero Banner -->
				<div class="genisich-posture-hero">
					<div class="genisich-posture-gauge-col">
						<div class="genisich-gauge-wrapper">
							<svg class="genisich-gauge-svg" viewBox="0 0 120 120">
								<circle class="genisich-gauge-bg" cx="60" cy="60" r="50" />
								<circle class="genisich-gauge-progress" id="genisich-gauge-circle" cx="60" cy="60" r="50" stroke-dasharray="314.159" stroke-dashoffset="314.159" />
							</svg>
							<div class="genisich-gauge-center">
								<span class="genisich-gauge-score" id="genisich-posture-pct">0%</span>
								<span class="genisich-gauge-grade" id="genisich-posture-grade">Grade --</span>
							</div>
						</div>
					</div>
					<div class="genisich-posture-info-col">
						<div class="genisich-posture-badge-row">
							<span class="genisich-pulse-badge">
								<span class="genisich-pulse-dot"></span>
								<?php esc_html_e( 'Real-Time Protection Active', 'genioussonu-site-checkup' ); ?>
							</span>
							<span class="genisich-posture-env-pill">
								<?php echo esc_html( strtoupper( $genisich_server_type ) ); ?> &bull; PHP <?php echo esc_html( PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION ); ?>
							</span>
						</div>
						<h2 class="genisich-posture-title"><?php esc_html_e( 'Site Security Hardening & Posture', 'genioussonu-site-checkup' ); ?></h2>
						<p class="genisich-posture-desc" id="genisich-posture-stats-text">
							<?php esc_html_e( 'Calculating verified standard operating procedures across all 6 hardening domains...', 'genioussonu-site-checkup' ); ?>
						</p>
						<div class="genisich-posture-actions">
							<button type="button" class="genisich-btn genisich-btn-primary genisich-btn-hero" id="genisich-btn-hero-run-safe">
								<span class="dashicons dashicons-controls-play"></span> <?php esc_html_e( 'Run Safe Verification Tasks', 'genioussonu-site-checkup' ); ?>
							</button>
							<button type="button" class="genisich-btn genisich-btn-secondary" id="genisich-btn-hero-view-all">
								<span class="dashicons dashicons-list-view"></span> <?php esc_html_e( 'Inspect All Checks', 'genioussonu-site-checkup' ); ?>
							</button>
						</div>
					</div>
				</div>

				<!-- Priority Action Needed Queue (Rendered conditionally via JS) -->
				<div class="genisich-attention-block" id="genisich-overview-attention" style="display: none;">
					<div class="genisich-attention-header">
						<div class="genisich-attention-title-area">
							<span class="dashicons dashicons-warning genisich-attention-icon"></span>
							<div>
								<h3><?php esc_html_e( 'Priority Action Required', 'genioussonu-site-checkup' ); ?></h3>
								<p><?php esc_html_e( 'These items have failed verification or require immediate administrator attention.', 'genioussonu-site-checkup' ); ?></p>
							</div>
						</div>
						<span class="genisich-attention-badge" id="genisich-attention-count">0 items</span>
					</div>
					<div class="genisich-attention-list" id="genisich-attention-items">
						<!-- Populated via admin.js -->
					</div>
				</div>

				<!-- 4 High-Impact KPI Metric Cards -->
				<!-- 4 High-Impact KPI Metric Cards -->
				<div class="genisich-kpi-grid" aria-label="<?php esc_attr_e( 'System Status Overview', 'genioussonu-site-checkup' ); ?>">
					
					<!-- KPI 1: SOP Coverage -->
					<div class="genisich-kpi-card" role="button" tabindex="0" data-kpi-target="all" aria-label="<?php esc_attr_e( 'View all SOP Checklist checks', 'genioussonu-site-checkup' ); ?>">
						<div class="genisich-kpi-card-header">
							<span class="genisich-kpi-card-title"><?php esc_html_e( 'SOP Checklist Coverage', 'genioussonu-site-checkup' ); ?></span>
							<div class="genisich-kpi-icon-wrap genisich-icon-brand">
								<span class="dashicons dashicons-chart-pie" aria-hidden="true"></span>
							</div>
						</div>
						<div class="genisich-kpi-card-body">
							<div class="genisich-kpi-card-metric" id="genisich-kpi-coverage">0%</div>
							<p class="genisich-kpi-card-meta" id="genisich-kpi-fraction"><?php esc_html_e( '0 of 0 tasks active', 'genioussonu-site-checkup' ); ?></p>
							<div class="genisich-kpi-progress-track" aria-hidden="true">
								<div class="genisich-kpi-progress-fill" id="genisich-coverage-bar" style="width: 0%;"></div>
							</div>
						</div>
						<div class="genisich-kpi-card-footer">
							<span class="genisich-kpi-footnote"><?php esc_html_e( 'Factual SOP verification', 'genioussonu-site-checkup' ); ?></span>
							<span class="dashicons dashicons-arrow-right-alt2 genisich-kpi-arrow" aria-hidden="true"></span>
						</div>
					</div>

					<!-- KPI 2: Server Environment & Directives -->
					<div class="genisich-kpi-card" role="button" tabindex="0" data-kpi-target="hardening" aria-label="<?php esc_attr_e( 'View Server Hardening checks', 'genioussonu-site-checkup' ); ?>">
						<div class="genisich-kpi-card-header">
							<span class="genisich-kpi-card-title"><?php esc_html_e( 'Web Server Architecture', 'genioussonu-site-checkup' ); ?></span>
							<div class="genisich-kpi-icon-wrap genisich-icon-server">
								<span class="dashicons dashicons-networking" aria-hidden="true"></span>
							</div>
						</div>
						<div class="genisich-kpi-card-body">
							<div class="genisich-kpi-card-metric" id="genisich-kpi-server"><?php echo esc_html( strtoupper( $genisich_server_type ) ); ?></div>
							<p class="genisich-kpi-card-meta">
								<?php if ( $genisich_has_htaccess ) : ?>
									<span class="genisich-status-indicator genisich-status-done">
										<span class="genisich-status-dot" aria-hidden="true"></span> <?php esc_html_e( '.htaccess rules supported', 'genioussonu-site-checkup' ); ?>
									</span>
								<?php else : ?>
									<span class="genisich-status-indicator genisich-status-attention" id="genisich-kpi-nginx-tier-indicator">
										<span class="genisich-status-dot" aria-hidden="true"></span> <?php esc_html_e( 'Nginx Directives Mode', 'genioussonu-site-checkup' ); ?>
									</span>
								<?php endif; ?>
							</p>
						</div>
						<div class="genisich-kpi-card-footer">
							<span class="genisich-kpi-footnote">
								<?php
								/* translators: %s: PHP version */
								printf( esc_html__( 'PHP %s engine', 'genioussonu-site-checkup' ), esc_html( PHP_VERSION ) );
								?>
							</span>
							<span class="dashicons dashicons-arrow-right-alt2 genisich-kpi-arrow" aria-hidden="true"></span>
						</div>
					</div>

					<!-- KPI 3: Backup Safety Gate -->
					<div class="genisich-kpi-card" role="button" tabindex="0" data-kpi-target="modal-backup" aria-label="<?php esc_attr_e( 'Inspect Backup Safety Gate status', 'genioussonu-site-checkup' ); ?>">
						<div class="genisich-kpi-card-header">
							<span class="genisich-kpi-card-title"><?php esc_html_e( 'Backup Safety Gate', 'genioussonu-site-checkup' ); ?></span>
							<div class="genisich-kpi-icon-wrap genisich-icon-backup">
								<span class="dashicons dashicons-backup" aria-hidden="true"></span>
							</div>
						</div>
						<div class="genisich-kpi-card-body">
							<div class="genisich-kpi-card-metric" id="genisich-kpi-backup-name">
								<?php echo ! empty( $genisich_backup_status['plugin_name'] ) ? esc_html( $genisich_backup_status['plugin_name'] ) : esc_html__( 'Unverified', 'genioussonu-site-checkup' ); ?>
							</div>
							<p class="genisich-kpi-card-meta">
								<?php if ( ! empty( $genisich_backup_status['is_recent'] ) ) : ?>
									<span class="genisich-status-indicator genisich-status-done">
										<span class="genisich-status-dot" aria-hidden="true"></span>
										<?php
										/* translators: %s: backup age in hours */
										printf( esc_html__( 'Verified (%s hrs ago)', 'genioussonu-site-checkup' ), esc_html( $genisich_backup_status['age_hours'] ) );
										?>
									</span>
								<?php else : ?>
									<span class="genisich-status-indicator genisich-status-attention">
										<span class="genisich-status-dot" aria-hidden="true"></span> <?php esc_html_e( 'Backup > 48h required', 'genioussonu-site-checkup' ); ?>
									</span>
								<?php endif; ?>
							</p>
						</div>
						<div class="genisich-kpi-card-footer">
							<span class="genisich-kpi-footnote"><?php esc_html_e( 'Protects all file-writing tasks', 'genioussonu-site-checkup' ); ?></span>
							<span class="dashicons dashicons-arrow-right-alt2 genisich-kpi-arrow" aria-hidden="true"></span>
						</div>
					</div>

					<!-- KPI 4: Active Defenses & Reminders -->
					<div class="genisich-kpi-card" role="button" tabindex="0" data-kpi-target="features" aria-label="<?php esc_attr_e( 'View Active Defensive Features', 'genioussonu-site-checkup' ); ?>">
						<div class="genisich-kpi-card-header">
							<span class="genisich-kpi-card-title"><?php esc_html_e( 'Cadence & Defense', 'genioussonu-site-checkup' ); ?></span>
							<div class="genisich-kpi-icon-wrap genisich-icon-clock">
								<span class="dashicons dashicons-shield" aria-hidden="true"></span>
							</div>
						</div>
						<div class="genisich-kpi-card-body">
							<div class="genisich-kpi-card-metric" id="genisich-kpi-reminders">0</div>
							<p class="genisich-kpi-card-meta">
								<?php if ( ! empty( $genisich_login_slug ) ) : ?>
									<span class="genisich-status-indicator genisich-status-done">
										<span class="genisich-status-dot" aria-hidden="true"></span>
										<?php
										/* translators: %s: custom login slug */
										printf( esc_html__( 'Custom Login (/%s/)', 'genioussonu-site-checkup' ), esc_html( $genisich_login_slug ) );
										?>
									</span>
								<?php else : ?>
									<span class="genisich-status-indicator genisich-status-attention">
										<span class="genisich-status-dot" aria-hidden="true"></span> <?php esc_html_e( 'Default Login Active', 'genioussonu-site-checkup' ); ?>
									</span>
								<?php endif; ?>
							</p>
						</div>
						<div class="genisich-kpi-card-footer">
							<span class="genisich-kpi-footnote"><?php esc_html_e( '15-day reviews & lockouts active', 'genioussonu-site-checkup' ); ?></span>
							<span class="dashicons dashicons-arrow-right-alt2 genisich-kpi-arrow" aria-hidden="true"></span>
						</div>
					</div>

				</div>

				<!-- Section Cards Grid: Clear, organized category navigation -->
				<div class="genisich-section-header-block">
					<div>
						<h2 class="genisich-section-heading"><?php esc_html_e( 'Checkup Categories', 'genioussonu-site-checkup' ); ?></h2>
						<p class="genisich-section-subheading"><?php esc_html_e( 'Standard Operating Procedures structured by domain for complete site hardening.', 'genioussonu-site-checkup' ); ?></p>
					</div>
				</div>

				<div class="genisich-category-grid">
					
					<!-- Card 1: Security Update -->
					<div class="genisich-category-card" data-section-target="security_update">
						<div class="genisich-cat-card-header">
							<div class="genisich-cat-icon genisich-cat-icon-shield">
								<span class="dashicons dashicons-shield"></span>
							</div>
							<div class="genisich-cat-titles">
								<h3><?php esc_html_e( 'Security Update', 'genioussonu-site-checkup' ); ?></h3>
								<span class="genisich-cat-badge" id="genisich-cat-stat-security_update">5 checks</span>
							</div>
						</div>
						<p class="genisich-cat-desc"><?php esc_html_e( 'Core security patches, automatic update policies, and foundational protection.', 'genioussonu-site-checkup' ); ?></p>
						<div class="genisich-cat-progress">
							<div class="genisich-cat-progress-fill" id="genisich-cat-bar-security_update" style="width: 0%;"></div>
						</div>
						<div class="genisich-cat-footer">
							<span class="genisich-cat-status-text" id="genisich-cat-txt-security_update">0 / 5 Completed</span>
							<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary genisich-cat-open-btn" data-open-tab="security_update">
								<?php esc_html_e( 'View Checks &rarr;', 'genioussonu-site-checkup' ); ?>
							</button>
						</div>
					</div>

					<!-- Card 2: General Check / Site Audit -->
					<div class="genisich-category-card" data-section-target="general_check">
						<div class="genisich-cat-card-header">
							<div class="genisich-cat-icon genisich-cat-icon-audit">
								<span class="dashicons dashicons-visibility"></span>
							</div>
							<div class="genisich-cat-titles">
								<h3><?php esc_html_e( 'Site Audit', 'genioussonu-site-checkup' ); ?></h3>
								<span class="genisich-cat-badge" id="genisich-cat-stat-general_check">13 checks</span>
							</div>
						</div>
						<p class="genisich-cat-desc"><?php esc_html_e( 'Environment audit, rogue admin detection, database integrity, and file scans.', 'genioussonu-site-checkup' ); ?></p>
						<div class="genisich-cat-progress">
							<div class="genisich-cat-progress-fill" id="genisich-cat-bar-general_check" style="width: 0%;"></div>
						</div>
						<div class="genisich-cat-footer">
							<span class="genisich-cat-status-text" id="genisich-cat-txt-general_check">0 / 13 Completed</span>
							<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary genisich-cat-open-btn" data-open-tab="general_check">
								<?php esc_html_e( 'View Checks &rarr;', 'genioussonu-site-checkup' ); ?>
							</button>
						</div>
					</div>

					<!-- Card 3: Hardening -->
					<div class="genisich-category-card" data-section-target="hardening">
						<div class="genisich-cat-card-header">
							<div class="genisich-cat-icon genisich-cat-icon-lock">
								<span class="dashicons dashicons-lock"></span>
							</div>
							<div class="genisich-cat-titles">
								<h3><?php esc_html_e( 'Hardening', 'genioussonu-site-checkup' ); ?></h3>
								<span class="genisich-cat-badge" id="genisich-cat-stat-hardening">14 checks</span>
							</div>
						</div>
						<p class="genisich-cat-desc"><?php esc_html_e( 'Server security headers, .htaccess protection, wp-config restrictions, and login security.', 'genioussonu-site-checkup' ); ?></p>
						<div class="genisich-cat-progress">
							<div class="genisich-cat-progress-fill" id="genisich-cat-bar-hardening" style="width: 0%;"></div>
						</div>
						<div class="genisich-cat-footer">
							<span class="genisich-cat-status-text" id="genisich-cat-txt-hardening">0 / 14 Completed</span>
							<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary genisich-cat-open-btn" data-open-tab="hardening">
								<?php esc_html_e( 'View Checks &rarr;', 'genioussonu-site-checkup' ); ?>
							</button>
						</div>
					</div>

					<!-- Card 4: Advanced Protection -->
					<div class="genisich-category-card" data-section-target="advanced_protection">
						<div class="genisich-cat-card-header">
							<div class="genisich-cat-icon genisich-cat-icon-adv">
								<span class="dashicons dashicons-shield-alt"></span>
							</div>
							<div class="genisich-cat-titles">
								<h3><?php esc_html_e( 'Advanced Protection', 'genioussonu-site-checkup' ); ?></h3>
								<span class="genisich-cat-badge" id="genisich-cat-stat-advanced_protection">13 checks</span>
							</div>
						</div>
						<p class="genisich-cat-desc"><?php esc_html_e( 'Login throttling, user enumeration defense, session security, and runtime hardening.', 'genioussonu-site-checkup' ); ?></p>
						<div class="genisich-cat-progress">
							<div class="genisich-cat-progress-fill" id="genisich-cat-bar-advanced_protection" style="width: 0%;"></div>
						</div>
						<div class="genisich-cat-footer">
							<span class="genisich-cat-status-text" id="genisich-cat-txt-advanced_protection">0 / 13 Completed</span>
							<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary genisich-cat-open-btn" data-open-tab="advanced_protection">
								<?php esc_html_e( 'View Checks &rarr;', 'genioussonu-site-checkup' ); ?>
							</button>
						</div>
					</div>

					<!-- Card 5: Maintenance / Regular Checks -->
					<div class="genisich-category-card" data-section-target="regular_checks">
						<div class="genisich-cat-card-header">
							<div class="genisich-cat-icon genisich-cat-icon-cal">
								<span class="dashicons dashicons-calendar-alt"></span>
							</div>
							<div class="genisich-cat-titles">
								<h3><?php esc_html_e( 'Maintenance', 'genioussonu-site-checkup' ); ?></h3>
								<span class="genisich-cat-badge" id="genisich-cat-stat-regular_checks">7 checks</span>
							</div>
						</div>
						<p class="genisich-cat-desc"><?php esc_html_e( 'Recurring 15-day credential rotations, vault tracking, and staging site protection.', 'genioussonu-site-checkup' ); ?></p>
						<div class="genisich-cat-progress">
							<div class="genisich-cat-progress-fill" id="genisich-cat-bar-regular_checks" style="width: 0%;"></div>
						</div>
						<div class="genisich-cat-footer">
							<span class="genisich-cat-status-text" id="genisich-cat-txt-regular_checks">0 / 7 Completed</span>
							<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary genisich-cat-open-btn" data-open-tab="regular_checks">
								<?php esc_html_e( 'View Checks &rarr;', 'genioussonu-site-checkup' ); ?>
							</button>
						</div>
					</div>

					<!-- Card 6: SEO SOP -->
					<div class="genisich-category-card" data-section-target="seo_sop">
						<div class="genisich-cat-card-header">
							<div class="genisich-cat-icon genisich-cat-icon-seo">
								<span class="dashicons dashicons-search"></span>
							</div>
							<div class="genisich-cat-titles">
								<h3><?php esc_html_e( 'SEO SOP', 'genioussonu-site-checkup' ); ?></h3>
								<span class="genisich-cat-badge" id="genisich-cat-stat-seo_sop">3 checks</span>
							</div>
						</div>
						<p class="genisich-cat-desc"><?php esc_html_e( 'Search console indexing integrity, robots.txt audit, and URL removal tracking.', 'genioussonu-site-checkup' ); ?></p>
						<div class="genisich-cat-progress">
							<div class="genisich-cat-progress-fill" id="genisich-cat-bar-seo_sop" style="width: 0%;"></div>
						</div>
						<div class="genisich-cat-footer">
							<span class="genisich-cat-status-text" id="genisich-cat-txt-seo_sop">0 / 3 Completed</span>
							<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary genisich-cat-open-btn" data-open-tab="seo_sop">
								<?php esc_html_e( 'View Checks &rarr;', 'genioussonu-site-checkup' ); ?>
							</button>
						</div>
					</div>

				</div>

				<!-- Quick Security Tools Strip -->
				<div class="genisich-section-header-block" style="margin-top: 32px;">
					<div>
						<h2 class="genisich-section-heading"><?php esc_html_e( 'Integrated Security Tools', 'genioussonu-site-checkup' ); ?></h2>
						<p class="genisich-section-subheading"><?php esc_html_e( 'Key defensive mechanisms built directly into GeniousSonu Site Checkup.', 'genioussonu-site-checkup' ); ?></p>
					</div>
				</div>

				<div class="genisich-tools-preview-grid">
					
					<div class="genisich-tool-preview-card">
						<div class="genisich-tool-preview-icon"><span class="dashicons dashicons-admin-network"></span></div>
						<div class="genisich-tool-preview-body">
							<h4><?php esc_html_e( 'Custom Login URL', 'genioussonu-site-checkup' ); ?></h4>
							<p>
								<?php if ( ! empty( $genisich_login_slug ) ) : ?>
									<span class="genisich-status-indicator genisich-status-done"><span class="genisich-status-dot"></span> <?php /* translators: %s: custom login slug */ printf( esc_html__( 'Active (/%s/)', 'genioussonu-site-checkup' ), esc_html( $genisich_login_slug ) ); ?></span>
								<?php else : ?>
									<span class="genisich-status-indicator genisich-status-attention"><span class="genisich-status-dot"></span> <?php esc_html_e( 'Default /wp-login.php', 'genioussonu-site-checkup' ); ?></span>
								<?php endif; ?>
							</p>
						</div>
						<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary" id="genisich-btn-quick-login-url"><?php esc_html_e( 'Configure', 'genioussonu-site-checkup' ); ?></button>
					</div>

					<div class="genisich-tool-preview-card">
						<div class="genisich-tool-preview-icon"><span class="dashicons dashicons-groups"></span></div>
						<div class="genisich-tool-preview-body">
							<h4><?php esc_html_e( 'User Sessions', 'genioussonu-site-checkup' ); ?></h4>
							<p><?php esc_html_e( 'Audit and destroy compromised user sessions across devices.', 'genioussonu-site-checkup' ); ?></p>
						</div>
						<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary" id="genisich-btn-quick-sessions"><?php esc_html_e( 'Manage', 'genioussonu-site-checkup' ); ?></button>
					</div>

					<div class="genisich-tool-preview-card">
						<div class="genisich-tool-preview-icon"><span class="dashicons dashicons-media-document"></span></div>
						<div class="genisich-tool-preview-body">
							<h4><?php esc_html_e( 'Client Security Report', 'genioussonu-site-checkup' ); ?></h4>
							<p><?php esc_html_e( 'Generate white-labeled executive PDF reports for clients.', 'genioussonu-site-checkup' ); ?></p>
						</div>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=genioussonu-site-checkup-report' ) ); ?>" class="genisich-btn genisich-btn-sm genisich-btn-secondary"><?php esc_html_e( 'View Report', 'genioussonu-site-checkup' ); ?></a>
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
							<span class="dashicons dashicons-controls-play"></span> <?php esc_html_e( 'Run Safe Checks in Section', 'genioussonu-site-checkup' ); ?>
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
							<option value="pending"><?php esc_html_e( 'Pending', 'genioussonu-site-checkup' ); ?></option>
							<option value="done"><?php esc_html_e( 'Completed', 'genioussonu-site-checkup' ); ?></option>
							<option value="applied_unverified"><?php esc_html_e( 'Applied (Unverified)', 'genioussonu-site-checkup' ); ?></option>
							<option value="attention"><?php esc_html_e( 'Action Needed', 'genioussonu-site-checkup' ); ?></option>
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
							<p><?php esc_html_e( 'Manage advanced built-in security features, custom endpoints, sessions, and protections.', 'genioussonu-site-checkup' ); ?></p>
						</div>
					</div>
				</div>

				<div class="genisich-features-cards-container">
					
					<!-- Feature 1: Rename Login URL -->
					<div class="genisich-feature-card" id="genisich-feature-login-rename-card">
						<div class="genisich-feature-card-header">
							<div class="genisich-feature-card-icon"><span class="dashicons dashicons-admin-network"></span></div>
							<div class="genisich-feature-card-titles">
								<h3><?php esc_html_e( 'Custom Login URL (Hide /wp-admin & /wp-login.php)', 'genioussonu-site-checkup' ); ?></h3>
								<p><?php esc_html_e( 'Protects against automated credential-stuffing and brute force bots by moving the WordPress login screen behind a custom secret path.', 'genioussonu-site-checkup' ); ?></p>
							</div>
							<div class="genisich-feature-card-status">
								<?php
								$genisich_override_active = defined( 'GENISICH_DISABLE_LOGIN_RENAME' ) && GENISICH_DISABLE_LOGIN_RENAME;
								$genisich_conflicting_mod = GENISICH_Login_Renamer::get_conflicting_plugin();
								if ( $genisich_override_active ) : ?>
									<span class="genisich-status-indicator genisich-status-attention"><span class="dashicons dashicons-warning" style="font-size: 14px; width: 14px; height: 14px;"></span> <?php esc_html_e( 'Disabled (wp-config override)', 'genioussonu-site-checkup' ); ?></span>
								<?php elseif ( is_multisite() ) : ?>
									<span class="genisich-status-indicator genisich-status-attention"><span class="dashicons dashicons-warning" style="font-size: 14px; width: 14px; height: 14px;"></span> <?php esc_html_e( 'Disabled (Multisite)', 'genioussonu-site-checkup' ); ?></span>
								<?php elseif ( false !== $genisich_conflicting_mod ) : ?>
									<span class="genisich-status-indicator genisich-status-attention"><span class="dashicons dashicons-info" style="font-size: 14px; width: 14px; height: 14px;"></span> <?php /* translators: %s: conflicting plugin name */ printf( esc_html__( 'Managed via %s', 'genioussonu-site-checkup' ), esc_html( $genisich_conflicting_mod ) ); ?></span>
								<?php elseif ( GENISICH_Login_Renamer::STATUS_ACTIVE === $genisich_login_status ) : ?>
									<span class="genisich-status-indicator genisich-status-done"><span class="dashicons dashicons-yes-alt" style="font-size: 14px; width: 14px; height: 14px;"></span> <?php esc_html_e( 'Active (Enforced)', 'genioussonu-site-checkup' ); ?></span>
								<?php elseif ( GENISICH_Login_Renamer::STATUS_PENDING === $genisich_login_status ) : ?>
									<span class="genisich-status-indicator genisich-status-attention"><span class="dashicons dashicons-clock" style="font-size: 14px; width: 14px; height: 14px;"></span> <?php esc_html_e( 'Pending Verification', 'genioussonu-site-checkup' ); ?></span>
								<?php else : ?>
									<span class="genisich-status-indicator genisich-status-default"><span class="dashicons dashicons-dismiss" style="font-size: 14px; width: 14px; height: 14px;"></span> <?php esc_html_e( 'Disabled (Default wp-login.php)', 'genioussonu-site-checkup' ); ?></span>
								<?php endif; ?>
							</div>
						</div>
						<div class="genisich-feature-card-body">
							<?php if ( GENISICH_Login_Renamer::STATUS_PENDING === $genisich_login_status ) : ?>
								<div class="genisich-notice genisich-notice-info" style="margin-bottom: 16px;">
									<span class="dashicons dashicons-info"></span>
									<div>
										<strong><?php esc_html_e( 'Two-Phase Activation — Verification Pending:', 'genioussonu-site-checkup' ); ?></strong>
										<p style="margin: 3px 0 0;"><?php esc_html_e( 'Your new login URL is active and ready for testing! Direct access to /wp-login.php will remain accessible until an administrator logs in via the new URL. Once verified, full protection will automatically enforce.', 'genioussonu-site-checkup' ); ?></p>
									</div>
								</div>
							<?php endif; ?>

							<?php if ( ! empty( $genisich_login_cache_warning ) ) : ?>
								<div class="genisich-notice genisich-notice-warning" style="margin-bottom: 16px;">
									<span class="dashicons dashicons-warning"></span>
									<div>
										<strong><?php esc_html_e( 'Page Cache Notice:', 'genioussonu-site-checkup' ); ?></strong>
										<p style="margin: 3px 0 0;"><?php echo esc_html( $genisich_login_cache_warning ); ?></p>
									</div>
								</div>
							<?php endif; ?>

							<div class="genisich-feature-form-row">
								<label for="genisich-feat-login-slug"><?php esc_html_e( 'Custom Login Slug:', 'genioussonu-site-checkup' ); ?></label>
								<div class="genisich-input-prefix-wrap">
									<span class="genisich-input-prefix"><?php echo esc_html( home_url( '/' ) ); ?></span>
									<input type="text" id="genisich-feat-login-slug" class="genisich-input" value="<?php echo esc_attr( $genisich_login_slug ); ?>" placeholder="secret-login" autocomplete="off" />
									<span class="genisich-input-suffix">/</span>
								</div>
								<button type="button" class="genisich-btn genisich-btn-primary" id="genisich-btn-save-feature-login"><?php esc_html_e( 'Save URL', 'genioussonu-site-checkup' ); ?></button>
								<?php if ( ! empty( $genisich_login_slug ) ) : ?>
									<button type="button" class="genisich-btn genisich-btn-subtle" id="genisich-btn-reset-feature-login"><?php esc_html_e( 'Revert to Default', 'genioussonu-site-checkup' ); ?></button>
								<?php endif; ?>
							</div>

							<!-- Live Full-URL Preview -->
							<div class="genisich-login-preview-box" style="margin: 10px 0 16px; padding: 10px 14px; background: var(--genisich-bg-surface, #f8f9fa); border: 1px solid var(--genisich-border-subtle, #e5e7eb); border-radius: 6px; display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap;">
								<div>
									<span style="font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; color: var(--genisich-text-secondary);"><?php esc_html_e( 'Full Login URL:', 'genioussonu-site-checkup' ); ?></span>
									<div id="genisich-login-url-preview-text" style="font-family: monospace; font-size: 13px; font-weight: 600; color: var(--genisich-text-primary); margin-top: 2px;">
										<?php echo esc_html( $genisich_login_url ); ?>
									</div>
								</div>
								<?php if ( ! empty( $genisich_login_slug ) ) : ?>
									<div style="display: flex; gap: 8px; flex-wrap: wrap;">
										<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary" id="genisich-btn-copy-login-url" data-url="<?php echo esc_attr( $genisich_login_url ); ?>">
											<span class="dashicons dashicons-admin-page"></span> <?php esc_html_e( 'Copy URL', 'genioussonu-site-checkup' ); ?>
										</button>
										<a href="<?php echo esc_url( $genisich_login_url ); ?>" target="_blank" class="genisich-btn genisich-btn-sm genisich-btn-secondary" id="genisich-btn-open-login-url">
											<span class="dashicons dashicons-external"></span> <?php esc_html_e( 'Open in new tab', 'genioussonu-site-checkup' ); ?>
										</a>
										<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary" id="genisich-btn-test-login-probes">
											<span class="dashicons dashicons-shield-alt"></span> <?php esc_html_e( 'Test now', 'genioussonu-site-checkup' ); ?>
										</button>
										<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary" id="genisich-btn-email-login-url">
											<span class="dashicons dashicons-email-alt"></span> <?php esc_html_e( 'Email me the URL', 'genioussonu-site-checkup' ); ?>
										</button>
									</div>
								<?php endif; ?>
							</div>

							<!-- Blocked Request Configuration -->
							<div class="genisich-form-group" style="margin-bottom: 16px;">
								<label for="genisich-feat-login-block-behavior" style="font-weight: 600; font-size: 13px; display: block; margin-bottom: 6px;">
									<?php esc_html_e( 'Blocked Request Handling (when /wp-login.php or anonymous /wp-admin/ is probed):', 'genioussonu-site-checkup' ); ?>
								</label>
								<select id="genisich-feat-login-block-behavior" class="genisich-select" style="max-width: 380px;">
									<option value="404" <?php selected( $genisich_login_block_behavior, '404' ); ?>><?php esc_html_e( 'Real 404 Not Found (Default — Recommended)', 'genioussonu-site-checkup' ); ?></option>
									<option value="home" <?php selected( $genisich_login_block_behavior, 'home' ); ?>><?php esc_html_e( 'Redirect to Home Page', 'genioussonu-site-checkup' ); ?></option>
									<option value="custom" <?php selected( $genisich_login_block_behavior, 'custom' ); ?>><?php esc_html_e( 'Redirect to Custom Internal URL', 'genioussonu-site-checkup' ); ?></option>
								</select>
								<div id="genisich-custom-redirect-wrap" style="margin-top: 8px; <?php echo ( 'custom' === $genisich_login_block_behavior ) ? '' : 'display: none;'; ?>">
									<input type="url" id="genisich-feat-login-custom-redirect" class="genisich-input" style="max-width: 480px;" placeholder="<?php echo esc_attr( home_url( '/contact/' ) ); ?>" value="<?php echo esc_attr( $genisich_login_custom_redirect ); ?>" />
									<p class="genisich-text-secondary" style="font-size: 12px; margin: 4px 0 0;"><?php esc_html_e( 'Must be a relative or same-site URL. External/open redirects are rejected for security.', 'genioussonu-site-checkup' ); ?></p>
								</div>
							</div>

							<!-- Probe Results Container (injected dynamically via JS upon Test Now) -->
							<div id="genisich-login-probe-results" style="display: none; margin-bottom: 16px;"></div>

							<!-- Lockout Recovery Guard -->
							<div class="genisich-feature-notice">
								<span class="dashicons dashicons-shield"></span>
								<div>
									<strong><?php esc_html_e( 'Emergency Recovery Safeguard & Transparency:', 'genioussonu-site-checkup' ); ?></strong>
									<p style="margin: 3px 0 4px;"><?php esc_html_e( 'A custom login URL provides security through obscurity to deflect automated scanners — it is not authentication. If you ever lose access to your custom slug, add this constant to wp-config.php via SSH or FTP to immediately restore standard /wp-login.php:', 'genioussonu-site-checkup' ); ?></p>
									<code>define( 'GENISICH_DISABLE_LOGIN_RENAME', true );</code>
								</div>
							</div>
						</div>
					</div>

					<!-- Feature 2: Active User Sessions -->
					<div class="genisich-feature-card">
						<div class="genisich-feature-card-header">
							<div class="genisich-feature-card-icon"><span class="dashicons dashicons-groups"></span></div>
							<div class="genisich-feature-card-titles">
								<h3><?php esc_html_e( 'Active User Sessions Management', 'genioussonu-site-checkup' ); ?></h3>
								<p><?php esc_html_e( 'Track all currently logged-in administrator and user sessions with client IP and browser device fingerprint.', 'genioussonu-site-checkup' ); ?></p>
							</div>
						</div>
						<div class="genisich-feature-card-body">
							<p style="margin: 0 0 14px; font-size: 13px; color: var(--genisich-text-secondary);">
								<?php esc_html_e( 'Review active sessions across multiple devices and instantly terminate unauthorized sessions if suspicious activity is detected.', 'genioussonu-site-checkup' ); ?>
							</p>
							<div style="display: flex; gap: 10px; flex-wrap: wrap;">
								<button type="button" class="genisich-btn genisich-btn-secondary" id="genisich-btn-feat-view-sessions">
									<span class="dashicons dashicons-visibility"></span> <?php esc_html_e( 'Inspect Active Sessions', 'genioussonu-site-checkup' ); ?>
								</button>
								<button type="button" class="genisich-btn genisich-btn-subtle" id="genisich-btn-feat-destroy-sessions" style="color: var(--genisich-critical);">
									<span class="dashicons dashicons-no-alt"></span> <?php esc_html_e( 'Log Out All Other Sessions', 'genioussonu-site-checkup' ); ?>
								</button>
							</div>
						</div>
					</div>

					<!-- Feature 3: Application Passwords Lockdown -->
					<div class="genisich-feature-card">
						<div class="genisich-feature-card-header">
							<div class="genisich-feature-card-icon"><span class="dashicons dashicons-key"></span></div>
							<div class="genisich-feature-card-titles">
								<h3><?php esc_html_e( 'Application Passwords Lockdown', 'genioussonu-site-checkup' ); ?></h3>
								<p><?php esc_html_e( 'Restrict REST API application passwords to administrators only, preventing lower-privileged accounts from creating bypass keys.', 'genioussonu-site-checkup' ); ?></p>
							</div>
						</div>
						<div class="genisich-feature-card-body">
							<div style="display: flex; gap: 10px; align-items: center;">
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
								<p><?php esc_html_e( 'Real-time telemetry listening endpoint for browser CSP violation reports to detect XSS and injected scripts.', 'genioussonu-site-checkup' ); ?></p>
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
								<p><?php esc_html_e( 'Cryptographic anchor storing authorized administrator user IDs and database configuration to alert on rogue account creation.', 'genioussonu-site-checkup' ); ?></p>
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
								<span class="genisich-section-banner-badge"><?php esc_html_e( 'Immutable Log', 'genioussonu-site-checkup' ); ?></span>
							</div>
							<p><?php esc_html_e( 'Chronological record of automated hardening procedures, configuration changes, and check executions.', 'genioussonu-site-checkup' ); ?></p>
						</div>
					</div>
				</div>

				<div class="genisich-table-container">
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
							<span class="dashicons dashicons-update" style="font-size: 14px; width: 14px; height: 14px; margin-right: 4px;"></span>
							<?php esc_html_e( 'Re-scan REST Routes', 'genioussonu-site-checkup' ); ?>
						</button>
					</div>
				</div>

				<!-- REST Stats Summary -->
				<div class="genisich-overview-grid" style="margin-bottom: 20px;">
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
							<div class="genisich-category-stat" style="color: var(--genisich-success);" id="genisich-rest-stat-protected">0</div>
						</div>
					</div>
					<div class="genisich-category-card">
						<div class="genisich-category-header">
							<div>
								<div class="genisich-category-title"><?php esc_html_e( 'Publicly Accessible', 'genioussonu-site-checkup' ); ?></div>
								<div class="genisich-category-subtitle"><?php esc_html_e( 'Open to unauthenticated visitors', 'genioussonu-site-checkup' ); ?></div>
							</div>
							<div class="genisich-category-stat" style="color: var(--genisich-warning);" id="genisich-rest-stat-public">0</div>
						</div>
					</div>
					<div class="genisich-category-card">
						<div class="genisich-category-header">
							<div>
								<div class="genisich-category-title"><?php esc_html_e( 'High Risk Write Endpoints', 'genioussonu-site-checkup' ); ?></div>
								<div class="genisich-category-subtitle"><?php esc_html_e( 'Public POST/PUT/DELETE', 'genioussonu-site-checkup' ); ?></div>
							</div>
							<div class="genisich-category-stat" style="color: var(--genisich-danger);" id="genisich-rest-stat-high">0</div>
						</div>
					</div>
				</div>

				<!-- REST Filter Controls -->
				<div class="genisich-filter-bar" style="margin-bottom: 16px; display: flex; gap: 12px; align-items: center; justify-content: space-between;">
					<div class="genisich-filter-group" style="display: flex; gap: 6px;">
						<button type="button" class="genisich-filter-btn active" data-rest-filter="all"><?php esc_html_e( 'All', 'genioussonu-site-checkup' ); ?></button>
						<button type="button" class="genisich-filter-btn" data-rest-filter="public"><?php esc_html_e( 'Public', 'genioussonu-site-checkup' ); ?></button>
						<button type="button" class="genisich-filter-btn" data-rest-filter="protected"><?php esc_html_e( 'Protected', 'genioussonu-site-checkup' ); ?></button>
						<button type="button" class="genisich-filter-btn" data-rest-filter="needs_review"><?php esc_html_e( 'Needs Review', 'genioussonu-site-checkup' ); ?></button>
						<button type="button" class="genisich-filter-btn" data-rest-filter="critical"><?php esc_html_e( 'High Risk', 'genioussonu-site-checkup' ); ?></button>
					</div>
					<div class="genisich-search-box" style="max-width: 280px; width: 100%;">
						<input type="search" id="genisich-rest-search" class="genisich-input" placeholder="<?php esc_attr_e( 'Search routes or plugins...', 'genioussonu-site-checkup' ); ?>">
					</div>
				</div>

				<div class="genisich-table-container">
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
								<span class="genisich-section-banner-badge"><?php esc_html_e( 'v1.2 Tools', 'genioussonu-site-checkup' ); ?></span>
							</div>
							<p><?php esc_html_e( 'Professional tools for WordPress engineers: environment tagging, sanitized system diagnostic snapshots, WP-Cron inspection, database bloat cleanup, and migration verification.', 'genioussonu-site-checkup' ); ?></p>
						</div>
					</div>
				</div>

				<div class="genisich-overview-grid" style="margin-bottom: 24px;">
					
					<!-- Toolkit 1: Environment Tag & Admin Bar -->
					<div class="genisich-settings-card">
						<div class="genisich-settings-card-header">
							<div class="genisich-settings-card-icon" style="background: rgba(16, 185, 129, 0.1); color: var(--genisich-success);">
								<span class="dashicons dashicons-tag"></span>
							</div>
							<div>
								<h3 class="genisich-settings-card-title"><?php esc_html_e( 'Environment Badge Tagging', 'genioussonu-site-checkup' ); ?></h3>
								<p class="genisich-settings-card-desc"><?php esc_html_e( 'Active top admin bar safety badge indicating server environment.', 'genioussonu-site-checkup' ); ?></p>
							</div>
						</div>
						<div class="genisich-settings-card-body" style="padding-top: 14px;">
							<div style="display: flex; gap: 10px; align-items: center; margin-bottom: 12px;">
								<select id="genisich-dev-env-select" class="genisich-select" style="max-width: 200px;">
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
							<div class="genisich-settings-card-icon" style="background: rgba(59, 130, 246, 0.1); color: var(--genisich-primary);">
								<span class="dashicons dashicons-clipboard"></span>
							</div>
							<div>
								<h3 class="genisich-settings-card-title"><?php esc_html_e( 'Diagnostic Snapshot Export', 'genioussonu-site-checkup' ); ?></h3>
								<p class="genisich-settings-card-desc"><?php esc_html_e( 'Sanitized Markdown report ready for GitHub issues and tickets.', 'genioussonu-site-checkup' ); ?></p>
							</div>
						</div>
						<div class="genisich-settings-card-body" style="padding-top: 14px;">
							<div style="display: flex; gap: 8px; margin-bottom: 10px;">
								<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-primary" id="genisich-btn-copy-diagnostic">
									<span class="dashicons dashicons-admin-page" style="font-size: 14px; width: 14px; height: 14px; margin-right: 4px;"></span>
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
							<div class="genisich-settings-card-icon" style="background: rgba(245, 158, 11, 0.1); color: var(--genisich-warning);">
								<span class="dashicons dashicons-calendar-alt"></span>
							</div>
							<div>
								<h3 class="genisich-settings-card-title"><?php esc_html_e( 'WP-Cron Health Auditor', 'genioussonu-site-checkup' ); ?></h3>
								<p class="genisich-settings-card-desc"><?php esc_html_e( 'Detects overdue background tasks and duplicate hooks.', 'genioussonu-site-checkup' ); ?></p>
							</div>
						</div>
						<div class="genisich-settings-card-body" style="padding-top: 14px;">
							<div id="genisich-dev-cron-summary" style="font-size: 13px; color: var(--genisich-text-secondary); margin-bottom: 10px;">
								<?php esc_html_e( 'Loading scheduled cron events...', 'genioussonu-site-checkup' ); ?>
							</div>
							<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary" id="genisich-btn-refresh-cron"><?php esc_html_e( 'Audit Cron Jobs', 'genioussonu-site-checkup' ); ?></button>
						</div>
					</div>

					<!-- Toolkit 4: Database Health & Bloat -->
					<div class="genisich-settings-card">
						<div class="genisich-settings-card-header">
							<div class="genisich-settings-card-icon" style="background: rgba(239, 68, 68, 0.1); color: var(--genisich-danger);">
								<span class="dashicons dashicons-database"></span>
							</div>
							<div>
								<h3 class="genisich-settings-card-title"><?php esc_html_e( 'Database Bloat & Cleanup', 'genioussonu-site-checkup' ); ?></h3>
								<p class="genisich-settings-card-desc"><?php esc_html_e( 'Orphaned meta, expired transients, and excess revisions.', 'genioussonu-site-checkup' ); ?></p>
							</div>
						</div>
						<div class="genisich-settings-card-body" style="padding-top: 14px;">
							<div id="genisich-dev-db-summary" style="font-size: 13px; color: var(--genisich-text-secondary); margin-bottom: 10px;">
								<?php esc_html_e( 'Loading database health metrics...', 'genioussonu-site-checkup' ); ?>
							</div>
							<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-danger" id="genisich-btn-clean-db"><?php esc_html_e( 'Clean Up Bloat (Level B)', 'genioussonu-site-checkup' ); ?></button>
						</div>
					</div>

					<!-- Toolkit 5: Migration Readiness -->
					<div class="genisich-settings-card">
						<div class="genisich-settings-card-header">
							<div class="genisich-settings-card-icon" style="background: rgba(139, 92, 246, 0.1); color: #8b5cf6;">
								<span class="dashicons dashicons-migrate"></span>
							</div>
							<div>
								<h3 class="genisich-settings-card-title"><?php esc_html_e( 'Migration Serialization Readiness', 'genioussonu-site-checkup' ); ?></h3>
								<p class="genisich-settings-card-desc"><?php esc_html_e( 'Detects absolute URLs inside serialized PHP objects.', 'genioussonu-site-checkup' ); ?></p>
							</div>
						</div>
						<div class="genisich-settings-card-body" style="padding-top: 14px;">
							<div id="genisich-dev-migration-summary" style="font-size: 13px; color: var(--genisich-text-secondary); margin-bottom: 10px;">
								<?php esc_html_e( 'Scanning for serialized URL hazards...', 'genioussonu-site-checkup' ); ?>
							</div>
							<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary" id="genisich-btn-check-migration"><?php esc_html_e( 'Re-scan Migration Risk', 'genioussonu-site-checkup' ); ?></button>
						</div>
					</div>

					<!-- Toolkit 6: Weekly Changelog Digest -->
					<div class="genisich-settings-card">
						<div class="genisich-settings-card-header">
							<div class="genisich-settings-card-icon" style="background: rgba(14, 165, 233, 0.1); color: #0ea5e9;">
								<span class="dashicons dashicons-rss"></span>
							</div>
							<div>
								<h3 class="genisich-settings-card-title"><?php esc_html_e( 'Weekly Changelog Digest', 'genioussonu-site-checkup' ); ?></h3>
								<p class="genisich-settings-card-desc"><?php esc_html_e( 'Intelligence summaries for available updates.', 'genioussonu-site-checkup' ); ?></p>
							</div>
						</div>
						<div class="genisich-settings-card-body" style="padding-top: 14px;">
							<div id="genisich-dev-changelog-summary" style="font-size: 13px; color: var(--genisich-text-secondary); margin-bottom: 10px;">
								<?php esc_html_e( 'Aggregating update transients...', 'genioussonu-site-checkup' ); ?>
							</div>
							<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary" id="genisich-btn-refresh-digest"><?php esc_html_e( 'Refresh Digest', 'genioussonu-site-checkup' ); ?></button>
						</div>
					</div>

				</div>
			</section>

			<!-- PANEL 5: SETTINGS -->
			<section class="genisich-panel" id="genisich-panel-settings" style="display: none;">
				
				<div class="genisich-section-banner">
					<div class="genisich-section-banner-content">
						<div class="genisich-section-banner-icon-wrap">
							<span class="dashicons dashicons-admin-generic"></span>
						</div>
						<div>
							<div class="genisich-section-banner-title-row">
								<h2><?php esc_html_e( 'Plugin Settings & Alert Channels', 'genioussonu-site-checkup' ); ?></h2>
							</div>
							<p><?php esc_html_e( 'Configure security incident notifications, third-party intelligence API keys, and audit retention.', 'genioussonu-site-checkup' ); ?></p>
						</div>
					</div>
				</div>

				<div class="genisich-settings-inpage-container">
					<form id="genisich-inpage-settings-form" onsubmit="return false;">
						
						<!-- Section 1: Patchstack API -->
						<!-- Section 1: Vulnerability Intelligence Sources -->
						<div class="genisich-settings-card">
							<div class="genisich-settings-card-header">
								<div class="genisich-settings-icon genisich-icon-brand"><span class="dashicons dashicons-shield"></span></div>
								<div>
									<h3><?php esc_html_e( 'Multi-Source Vulnerability Intelligence', 'genioussonu-site-checkup' ); ?></h3>
									<p><?php esc_html_e( 'Continuous cross-referencing against public security advisories with multi-source evidence chains.', 'genioussonu-site-checkup' ); ?></p>
								</div>
							</div>
							<div class="genisich-settings-card-body">
								<!-- GitHub Security Advisories -->
								<div style="margin-bottom: 16px; padding: 12px; background: var(--genisich-bg); border: 1px solid var(--genisich-border); border-radius: 6px;">
									<label class="genisich-checkbox-label" style="margin-bottom: 8px;">
										<input type="checkbox" id="genisich-page-setting-ghsa-optin" />
										<span>
											<strong><?php esc_html_e( 'GitHub Security Advisories (GHSA)', 'genioussonu-site-checkup' ); ?></strong><br />
											<span class="genisich-consent-desc">
												<?php esc_html_e( 'Per WordPress.org Guideline 7, outbound queries require explicit consent. Checks api.github.com for WordPress advisory records.', 'genioussonu-site-checkup' ); ?>
											</span>
										</span>
									</label>
									<div class="genisich-input-group" style="padding-left: 24px;">
										<label for="genisich-page-setting-ghsa-key"><?php esc_html_e( 'GitHub Personal Access Token (Optional)', 'genioussonu-site-checkup' ); ?></label>
										<input type="password" id="genisich-page-setting-ghsa-key" class="genisich-input" placeholder="<?php esc_attr_e( 'Paste token (stored encrypted with HKDF)', 'genioussonu-site-checkup' ); ?>" autocomplete="off" />
										<p id="genisich-page-ghsa-masked-status" class="genisich-input-hint"></p>
									</div>
								</div>

								<!-- OSV -->
								<div style="margin-bottom: 16px; padding: 12px; background: var(--genisich-bg); border: 1px solid var(--genisich-border); border-radius: 6px;">
									<label class="genisich-checkbox-label" style="margin-bottom: 8px;">
										<input type="checkbox" id="genisich-page-setting-osv-optin" />
										<span>
											<strong><?php esc_html_e( 'OSV.dev (Open Source Vulnerabilities)', 'genioussonu-site-checkup' ); ?></strong><br />
											<span class="genisich-consent-desc">
												<?php esc_html_e( 'Queries Google OSV database (api.osv.dev) for precise semantic version range correlation.', 'genioussonu-site-checkup' ); ?>
											</span>
										</span>
									</label>
									<div class="genisich-input-group" style="padding-left: 24px;">
										<label for="genisich-page-setting-osv-key"><?php esc_html_e( 'OSV API Key / Token (Optional)', 'genioussonu-site-checkup' ); ?></label>
										<input type="password" id="genisich-page-setting-osv-key" class="genisich-input" placeholder="<?php esc_attr_e( 'Paste key or leave blank for default query', 'genioussonu-site-checkup' ); ?>" autocomplete="off" />
										<p id="genisich-page-osv-masked-status" class="genisich-input-hint"></p>
									</div>
								</div>

								<!-- NVD -->
								<div style="margin-bottom: 16px; padding: 12px; background: var(--genisich-bg); border: 1px solid var(--genisich-border); border-radius: 6px;">
									<label class="genisich-checkbox-label" style="margin-bottom: 8px;">
										<input type="checkbox" id="genisich-page-setting-nvd-optin" />
										<span>
											<strong><?php esc_html_e( 'NVD (National Vulnerability Database - NIST)', 'genioussonu-site-checkup' ); ?></strong><br />
											<span class="genisich-consent-desc">
												<?php esc_html_e( 'Queries NIST NVD 2.0 API (services.nvd.nist.gov) for authoritative CVE records.', 'genioussonu-site-checkup' ); ?>
											</span>
										</span>
									</label>
									<div class="genisich-input-group" style="padding-left: 24px;">
										<label for="genisich-page-setting-nvd-key"><?php esc_html_e( 'NVD 2.0 API Key (Optional)', 'genioussonu-site-checkup' ); ?></label>
										<input type="password" id="genisich-page-setting-nvd-key" class="genisich-input" placeholder="<?php esc_attr_e( 'Paste NIST NVD API key (stored encrypted with HKDF)', 'genioussonu-site-checkup' ); ?>" autocomplete="off" />
										<p id="genisich-page-nvd-masked-status" class="genisich-input-hint"></p>
									</div>
								</div>

								<!-- CISA KEV -->
								<div style="margin-bottom: 16px; padding: 12px; background: var(--genisich-bg); border: 1px solid var(--genisich-border); border-radius: 6px;">
									<label class="genisich-checkbox-label" style="margin-bottom: 8px;">
										<input type="checkbox" id="genisich-page-setting-cisa-kev-optin" />
										<span>
											<strong><?php esc_html_e( 'CISA KEV Catalog (Actively Exploited)', 'genioussonu-site-checkup' ); ?></strong><br />
											<span class="genisich-consent-desc">
												<?php esc_html_e( 'Cross-references detected CVEs against the CISA Known Exploited Vulnerabilities catalog (cisa.gov).', 'genioussonu-site-checkup' ); ?>
											</span>
										</span>
									</label>
									<div class="genisich-input-group" style="padding-left: 24px;">
										<label for="genisich-page-setting-cisa-kev-key"><?php esc_html_e( 'CISA Access / Proxy Token (Optional)', 'genioussonu-site-checkup' ); ?></label>
										<input type="password" id="genisich-page-setting-cisa-kev-key" class="genisich-input" placeholder="<?php esc_attr_e( 'Paste token or leave blank for default feed', 'genioussonu-site-checkup' ); ?>" autocomplete="off" />
										<p id="genisich-page-cisa-kev-masked-status" class="genisich-input-hint"></p>
									</div>
								</div>

								<!-- WPScan -->
								<div style="margin-bottom: 16px; padding: 12px; background: var(--genisich-bg); border: 1px solid var(--genisich-border); border-radius: 6px;">
									<label class="genisich-checkbox-label" style="margin-bottom: 8px;">
										<input type="checkbox" id="genisich-page-setting-wpscan-optin" />
										<span>
											<strong><?php esc_html_e( 'WPScan Vulnerability Database API', 'genioussonu-site-checkup' ); ?></strong><br />
											<span class="genisich-consent-desc">
												<?php esc_html_e( 'Queries Automattic WPScan database (wpscan.com/api/v3). Note: Per WPScan terms, vulnerability data from this source is strictly non-cached and never permanently stored.', 'genioussonu-site-checkup' ); ?>
											</span>
										</span>
									</label>
									<div class="genisich-input-group" style="padding-left: 24px;">
										<label for="genisich-page-setting-wpscan-token"><?php esc_html_e( 'WPScan API Token', 'genioussonu-site-checkup' ); ?></label>
										<input type="password" id="genisich-page-setting-wpscan-token" class="genisich-input" placeholder="<?php esc_attr_e( 'Paste WPScan token (stored encrypted with HKDF)', 'genioussonu-site-checkup' ); ?>" autocomplete="off" />
										<p id="genisich-page-wpscan-masked-status" class="genisich-input-hint"></p>
									</div>
								</div>

								<!-- Patchstack -->
								<div style="padding: 12px; background: var(--genisich-bg); border: 1px solid var(--genisich-border); border-radius: 6px;">
									<label class="genisich-checkbox-label" style="margin-bottom: 8px;">
										<input type="checkbox" id="genisich-page-setting-patchstack-optin" />
										<span>
											<strong><?php esc_html_e( 'Patchstack Vulnerability Intelligence API', 'genioussonu-site-checkup' ); ?></strong><br />
											<span class="genisich-consent-desc">
												<?php esc_html_e( 'Cross-reference plugins and themes against Patchstack database (patchstack.com/database/api/v2).', 'genioussonu-site-checkup' ); ?>
											</span>
										</span>
									</label>
									<div class="genisich-input-group" style="padding-left: 24px;">
										<label for="genisich-page-setting-patchstack-key"><?php esc_html_e( 'Patchstack API Token', 'genioussonu-site-checkup' ); ?></label>
										<input type="password" id="genisich-page-setting-patchstack-key" class="genisich-input" placeholder="<?php esc_attr_e( 'Paste API key or leave blank for default local advisories', 'genioussonu-site-checkup' ); ?>" autocomplete="off" />
										<p id="genisich-page-patchstack-masked-status" class="genisich-input-hint"></p>
									</div>
								</div>
							</div>
						</div>

						<!-- Section 2: Hosting Control Panel Bridge (Nginx Tier 1) -->
						<div class="genisich-settings-card">
							<div class="genisich-settings-card-header">
								<div class="genisich-settings-icon genisich-icon-server"><span class="dashicons dashicons-networking"></span></div>
								<div>
									<h3><?php esc_html_e( 'Hosting Control Panel Bridge (Nginx Tier 1 Directives)', 'genioussonu-site-checkup' ); ?></h3>
									<p><?php esc_html_e( 'For sites running on Nginx, route directive applications through your hosting panel official API.', 'genioussonu-site-checkup' ); ?></p>
								</div>
							</div>
							<div class="genisich-settings-card-body">
								<div id="genisich-page-panel-detection-info" class="genisich-detection-pill" style="display: none;"></div>
								<div class="genisich-form-grid-2">
									<div class="genisich-input-group">
										<label for="genisich-page-setting-panel-type"><?php esc_html_e( 'Control Panel Type', 'genioussonu-site-checkup' ); ?></label>
										<select id="genisich-page-setting-panel-type" class="genisich-select">
											<option value=""><?php esc_html_e( 'None / Not Applicable', 'genioussonu-site-checkup' ); ?></option>
											<option value="cpanel"><?php esc_html_e( 'cPanel (UAPI)', 'genioussonu-site-checkup' ); ?></option>
											<option value="plesk"><?php esc_html_e( 'Plesk (REST API)', 'genioussonu-site-checkup' ); ?></option>
											<option value="cloudpanel"><?php esc_html_e( 'CloudPanel (v2 API)', 'genioussonu-site-checkup' ); ?></option>
											<option value="runcloud"><?php esc_html_e( 'RunCloud (API)', 'genioussonu-site-checkup' ); ?></option>
											<option value="cyberpanel"><?php esc_html_e( 'CyberPanel (REST API)', 'genioussonu-site-checkup' ); ?></option>
										</select>
									</div>
									<div class="genisich-input-group">
										<label for="genisich-page-setting-panel-url"><?php esc_html_e( 'Panel URL / Port', 'genioussonu-site-checkup' ); ?></label>
										<input type="url" id="genisich-page-setting-panel-url" class="genisich-input" placeholder="https://cp.server.com:8443" />
									</div>
								</div>
								<div class="genisich-input-group">
									<label for="genisich-page-setting-panel-token"><?php esc_html_e( 'API Token / Secret Key (Stored Encrypted)', 'genioussonu-site-checkup' ); ?></label>
									<input type="password" id="genisich-page-setting-panel-token" class="genisich-input" placeholder="<?php esc_attr_e( 'Paste panel API token (stored encrypted with HKDF + AES-256-GCM)', 'genioussonu-site-checkup' ); ?>" autocomplete="off" />
									<p id="genisich-page-panel-masked-status" class="genisich-input-hint"></p>
								</div>
								<div class="genisich-consent-box">
									<label class="genisich-checkbox-label">
										<input type="checkbox" id="genisich-page-setting-panel-optin" />
										<span>
											<strong><?php esc_html_e( 'Authorize API Directive Application (Explicit Consent)', 'genioussonu-site-checkup' ); ?></strong><br />
											<span class="genisich-consent-desc">
												<?php esc_html_e( 'Authorizes GeniousSonu Site Checkup to transmit authenticated Nginx directive configurations to the specified control panel API endpoint. Token is never logged or exported.', 'genioussonu-site-checkup' ); ?>
											</span>
										</span>
									</label>
								</div>
							</div>
						</div>

						<!-- Section 3: Security Alert Webhooks -->
						<div class="genisich-settings-card">
							<div class="genisich-settings-card-header">
								<div class="genisich-settings-icon genisich-icon-clock"><span class="dashicons dashicons-bell"></span></div>
								<div>
									<h3><?php esc_html_e( 'Security Alert Webhooks', 'genioussonu-site-checkup' ); ?></h3>
									<p><?php esc_html_e( 'Forward real-time security alerts (rogue admin creation, login spikes, PHP uploads execution) to Slack or Discord.', 'genioussonu-site-checkup' ); ?></p>
								</div>
							</div>
							<div class="genisich-settings-card-body">
								<div class="genisich-input-group">
									<label for="genisich-page-setting-webhook-url"><?php esc_html_e( 'Webhook Endpoint URL', 'genioussonu-site-checkup' ); ?></label>
									<input type="url" id="genisich-page-setting-webhook-url" class="genisich-input" placeholder="https://hooks.slack.com/services/..." />
								</div>
								<div class="genisich-consent-box">
									<label class="genisich-checkbox-label">
										<input type="checkbox" id="genisich-page-setting-webhook-optin" />
										<span>
											<strong><?php esc_html_e( 'Allow outbound alert dispatch to this webhook (Explicit Consent)', 'genioussonu-site-checkup' ); ?></strong><br />
											<span class="genisich-consent-desc">
												<?php esc_html_e( 'Transmits event summaries, timestamp, and site URL to the specified endpoint. Outbound requests are strictly verified through SSRF guards.', 'genioussonu-site-checkup' ); ?>
											</span>
										</span>
									</label>
								</div>
							</div>
						</div>

						<!-- Section 4: Emergency Incident Contacts & Agency -->
						<div class="genisich-settings-card">
							<div class="genisich-settings-card-header">
								<div class="genisich-settings-icon genisich-icon-backup"><span class="dashicons dashicons-groups"></span></div>
								<div>
									<h3><?php esc_html_e( 'Incident Escalation & Agency Information', 'genioussonu-site-checkup' ); ?></h3>
									<p><?php esc_html_e( 'Designate emergency contacts for after-hours breaches and configure agency white-labeling.', 'genioussonu-site-checkup' ); ?></p>
								</div>
							</div>
							<div class="genisich-settings-card-body">
								<div class="genisich-form-grid-2">
									<div class="genisich-input-group">
										<label for="genisich-page-setting-incident-name"><?php esc_html_e( 'Emergency Contact Person / Role', 'genioussonu-site-checkup' ); ?></label>
										<input type="text" id="genisich-page-setting-incident-name" class="genisich-input" placeholder="e.g. Lead SecOps Engineer" />
									</div>
									<div class="genisich-input-group">
										<label for="genisich-page-setting-incident-email"><?php esc_html_e( 'Emergency Email', 'genioussonu-site-checkup' ); ?></label>
										<input type="email" id="genisich-page-setting-incident-email" class="genisich-input" placeholder="e.g. security@clientsite.com" />
									</div>
								</div>
								<div class="genisich-form-grid-2">
									<div class="genisich-input-group">
										<label for="genisich-page-setting-incident-phone"><?php esc_html_e( 'Emergency Phone / Pager', 'genioussonu-site-checkup' ); ?></label>
										<input type="text" id="genisich-page-setting-incident-phone" class="genisich-input" placeholder="e.g. +1 (555) 019-2831" />
									</div>
									<div class="genisich-input-group">
										<label for="genisich-page-setting-agency-name"><?php esc_html_e( 'Agency / Preparer Name (Client Reports)', 'genioussonu-site-checkup' ); ?></label>
										<input type="text" id="genisich-page-setting-agency-name" class="genisich-input" placeholder="e.g. Acme Security Services" />
									</div>
								</div>
								<div class="genisich-input-group">
									<label for="genisich-page-setting-incident-notes"><?php esc_html_e( 'Incident Protocol & Vault Reference', 'genioussonu-site-checkup' ); ?></label>
									<textarea id="genisich-page-setting-incident-notes" class="genisich-textarea" rows="2" placeholder="<?php esc_attr_e( 'e.g. Contact 24/7 hosting desk, access 1Password Emergency Vault for root credentials.', 'genioussonu-site-checkup' ); ?>"></textarea>
								</div>
							</div>
						</div>

						<!-- Settings Actions Bar -->
						<div class="genisich-settings-footer-bar">
							<span id="genisich-page-settings-save-status" class="genisich-save-status"></span>
							<button type="button" class="genisich-btn genisich-btn-primary genisich-btn-lg" id="genisich-btn-page-save-settings">
								<span class="dashicons dashicons-saved"></span> <?php esc_html_e( 'Save All Settings', 'genioussonu-site-checkup' ); ?>
							</button>
						</div>

					</form>
				</div>

			</section>

		</div><!-- /.genisich-main-content -->

	</div><!-- /.genisich-app-layout -->

	<!-- Modal Dialogs (Preserved exactly for full backward compatibility) -->
	<?php include GENISICH_PLUGIN_DIR . 'admin/views/modal-diff.php'; ?>
	<?php include GENISICH_PLUGIN_DIR . 'admin/views/modal-nginx.php'; ?>
	<?php include GENISICH_PLUGIN_DIR . 'admin/views/modal-backup.php'; ?>
	<?php include GENISICH_PLUGIN_DIR . 'admin/views/modal-note.php'; ?>
	<?php include GENISICH_PLUGIN_DIR . 'admin/views/modal-login-rename.php'; ?>
	<?php include GENISICH_PLUGIN_DIR . 'admin/views/modal-delete-plugin.php'; ?>
	<?php include GENISICH_PLUGIN_DIR . 'admin/views/modal-reauth.php'; ?>
	<?php include GENISICH_PLUGIN_DIR . 'admin/views/modal-sessions.php'; ?>
	<?php include GENISICH_PLUGIN_DIR . 'admin/views/modal-app-passwords.php'; ?>
	<?php include GENISICH_PLUGIN_DIR . 'admin/views/modal-csp-reports.php'; ?>
	<?php include GENISICH_PLUGIN_DIR . 'admin/views/modal-settings.php'; ?>
	<?php include GENISICH_PLUGIN_DIR . 'admin/views/modal-confirm.php'; ?>
	<?php include GENISICH_PLUGIN_DIR . 'admin/views/modal-diagnostic.php'; ?>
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
					<strong id="genisich-sticky-bulk-title"><?php esc_html_e( 'Run All Safe Tasks', 'genioussonu-site-checkup' ); ?></strong>
					<span id="genisich-sticky-bulk-desc" class="genisich-sticky-bulk-meta"><?php esc_html_e( 'Execute non-destructive verification procedures in sequence.', 'genioussonu-site-checkup' ); ?></span>
				</div>
			</div>
			<div class="genisich-sticky-bulk-progress-wrap" id="genisich-sticky-progress-wrap" style="display: none;">
				<div class="genisich-sticky-progress-meta">
					<span id="genisich-sticky-progress-text"><?php esc_html_e( 'Running checks...', 'genioussonu-site-checkup' ); ?></span>
					<span id="genisich-sticky-progress-count">0 / 0</span>
				</div>
				<div class="genisich-sticky-progress-track" aria-hidden="true">
					<div class="genisich-sticky-progress-fill" id="genisich-sticky-progress-fill" style="width: 0%;"></div>
				</div>
			</div>
			<div class="genisich-sticky-bulk-actions">
				<button type="button" class="genisich-btn genisich-btn-primary" id="genisich-btn-sticky-batch-run">
					<span class="dashicons dashicons-controls-play" aria-hidden="true"></span>
					<span id="genisich-sticky-run-text"><?php esc_html_e( 'Run All Safe Tasks', 'genioussonu-site-checkup' ); ?></span>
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

	<!-- Settings Screen Footer / Resource Block -->
	<footer class="genisich-dashboard-footer" style="margin-top: 32px; padding: 18px 24px; background: var(--genisich-surface); border: 1px solid var(--genisich-border); border-radius: var(--genisich-radius-md); display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 16px; font-size: 13px;">
		<div class="genisich-footer-attribution" style="color: var(--genisich-text-secondary);">
			<span><?php esc_html_e( 'Developed by', 'genioussonu-site-checkup' ); ?> <strong><a href="https://www.genioussonu.me/" target="_blank" rel="noopener noreferrer" style="color: var(--genisich-brand); text-decoration: none;">SK Sahinur Islam</a></strong></span>
			<span style="margin: 0 8px; color: var(--genisich-border);">&bull;</span>
			<span class="genisich-footer-version">GeniousSonu Site Checkup v<?php echo esc_html( GENISICH_VERSION ); ?></span>
		</div>
		<nav class="genisich-footer-links" style="display: flex; gap: 16px;" aria-label="<?php esc_attr_e( 'Help and documentation links', 'genioussonu-site-checkup' ); ?>">
			<a href="https://www.genioussonu.me/plugin/genioussonu-site-checkup/docs/" target="_blank" rel="noopener noreferrer" style="color: var(--genisich-text-secondary); text-decoration: none;">
				<span class="dashicons dashicons-book" style="font-size: 16px; vertical-align: text-bottom;"></span> <?php esc_html_e( 'Docs', 'genioussonu-site-checkup' ); ?>
			</a>
			<a href="https://www.genioussonu.me/plugin/genioussonu-site-checkup/support/" target="_blank" rel="noopener noreferrer" style="color: var(--genisich-text-secondary); text-decoration: none;">
				<span class="dashicons dashicons-sos" style="font-size: 16px; vertical-align: text-bottom;"></span> <?php esc_html_e( 'Support', 'genioussonu-site-checkup' ); ?>
			</a>
			<a href="https://www.genioussonu.me/plugin/genioussonu-site-checkup/changelog/" target="_blank" rel="noopener noreferrer" style="color: var(--genisich-text-secondary); text-decoration: none;">
				<span class="dashicons dashicons-backup" style="font-size: 16px; vertical-align: text-bottom;"></span> <?php esc_html_e( 'Changelog', 'genioussonu-site-checkup' ); ?>
			</a>
			<a href="https://www.genioussonu.me/plugin/genioussonu-site-checkup/privacy-policy/" target="_blank" rel="noopener noreferrer" style="color: var(--genisich-text-secondary); text-decoration: none;">
				<span class="dashicons dashicons-shield" style="font-size: 16px; vertical-align: text-bottom;"></span> <?php esc_html_e( 'Privacy Policy', 'genioussonu-site-checkup' ); ?>
			</a>
		</nav>
	</footer>

</div>
