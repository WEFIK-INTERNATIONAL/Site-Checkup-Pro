<?php
/**
* Modal: Backup Gating
 *
 * Enforces a verified backup within the last 48 hours before file writes occur.
 *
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
?>
<div class="genisich-modal-overlay" id="genisich-modal-backup" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="genisich-modal-backup-title">
	<div class="genisich-modal">
		<div class="genisich-modal-header">
			<h3 class="genisich-modal-title" id="genisich-modal-backup-title">
				<img src="<?php echo esc_url( GENISICH_PLUGIN_URL . 'media/icon-backup.svg' ); ?>" width="20" height="20" alt="" />
				<?php esc_html_e( 'Recent Backup Verification Required', 'genioussonu-site-checkup' ); ?>
			</h3>
			<button type="button" class="genisich-modal-close" data-close-modal aria-label="<?php esc_attr_e( 'Close dialog', 'genioussonu-site-checkup' ); ?>">&times;</button>
		</div>

		<div class="genisich-modal-body">
			<div class="genisich-notice genisich-notice-attention">
				<span class="dashicons dashicons-warning" aria-hidden="true"></span>
				<div>
					<strong><?php esc_html_e( 'Safety Enforcement Gate:', 'genioussonu-site-checkup' ); ?></strong>
					<p><?php esc_html_e( 'The task you selected modifies critical files (.htaccess or wp-config.php). To protect against unexpected server errors, a verified backup within the last 48 hours is required.', 'genioussonu-site-checkup' ); ?></p>
				</div>
			</div>

			<p id="genisich-backup-modal-msg" style="font-size: 13px; color: var(--genisich-text-secondary); margin: var(--genisich-space-3) 0;">
				<?php esc_html_e( 'No verified backup found within the 48-hour recency window.', 'genioussonu-site-checkup' ); ?>
			</p>

			<div class="genisich-safety-grid">
				<div class="genisich-safety-card">
					<span class="genisich-safety-card-title"><?php esc_html_e( 'Backup Plugin', 'genioussonu-site-checkup' ); ?></span>
					<p class="genisich-safety-card-desc" style="margin-bottom: var(--genisich-space-3);">
						<?php esc_html_e( 'Open your installed backup plugin and take a snapshot now.', 'genioussonu-site-checkup' ); ?>
					</p>
					<a href="#" id="genisich-backup-trigger-link" class="genisich-btn genisich-btn-sm genisich-btn-secondary" target="_blank">
						<span class="dashicons dashicons-external" aria-hidden="true"></span>
						<span id="genisich-backup-trigger-text"><?php esc_html_e( 'Open Backup Plugin', 'genioussonu-site-checkup' ); ?></span>
					</a>
				</div>

				<div class="genisich-safety-card">
					<span class="genisich-safety-card-title"><?php esc_html_e( 'Host Snapshot', 'genioussonu-site-checkup' ); ?></span>
					<p class="genisich-safety-card-desc" style="margin-bottom: var(--genisich-space-3);">
						<?php esc_html_e( 'If you have taken a host/cPanel backup in the last 48h, confirm it.', 'genioussonu-site-checkup' ); ?>
					</p>
					<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary" id="genisich-btn-confirm-manual-backup-modal">
						<span class="dashicons dashicons-saved" aria-hidden="true"></span>
						<?php esc_html_e( 'Confirm Host Backup', 'genioussonu-site-checkup' ); ?>
					</button>
				</div>
			</div>
		</div>

		<div class="genisich-modal-footer">
			<button type="button" class="genisich-btn genisich-btn-secondary" data-close-modal><?php esc_html_e( 'Cancel', 'genioussonu-site-checkup' ); ?></button>
		</div>
	</div>
</div>
