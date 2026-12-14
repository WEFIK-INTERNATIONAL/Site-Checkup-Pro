<?php
/**
* Modal: Quarantine & Delete Plugin
 *
 * Confirms plugin deletion after creating a full zip archive in genisich-backups/plugins/.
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
<div class="genisich-modal-overlay" id="genisich-modal-delete-plugin" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="genisich-modal-delete-plugin-title">
	<div class="genisich-modal">
		<div class="genisich-modal-header">
			<h3 class="genisich-modal-title" id="genisich-modal-delete-plugin-title">
				<img src="<?php echo esc_url( GENISICH_PLUGIN_URL . 'media/icon-backup.svg' ); ?>" width="20" height="20" alt="" />
				<?php esc_html_e( 'Confirm Safe Plugin Removal', 'genioussonu-site-checkup' ); ?>
			</h3>
			<button type="button" class="genisich-modal-close" data-close-modal aria-label="<?php esc_attr_e( 'Close', 'genioussonu-site-checkup' ); ?>">&times;</button>
		</div>

		<div class="genisich-modal-body">
			<p style="margin: 0 0 16px 0; color: var(--genisich-text-secondary); font-size: 13px;">
				<?php esc_html_e( 'You are about to remove an obsolete development, migration, or unused plugin from this installation.', 'genioussonu-site-checkup' ); ?>
			</p>

			<div style="background: var(--genisich-surface-subtle); border: 1px solid var(--genisich-border); border-radius: var(--genisich-radius-sm); padding: 12px 16px; margin-bottom: 16px; display: flex; justify-content: space-between; align-items: center;">
				<strong id="genisich-delete-plugin-name" style="font-size: 13px; font-weight: 600; color: var(--genisich-text-primary);">Plugin Name</strong>
				<code id="genisich-delete-plugin-slug" style="font-size: 12px; color: var(--genisich-text-secondary); background: var(--genisich-surface); border: 1px solid var(--genisich-border); padding: 2px 6px; border-radius: 4px;">plugin-slug</code>
			</div>

			<!-- 4-Part Safety Transparency Grid -->
			<div class="genisich-safety-grid">
				<div class="genisich-safety-card">
					<div class="genisich-safety-card-title"><?php esc_html_e( 'What Will Change', 'genioussonu-site-checkup' ); ?></div>
					<p class="genisich-safety-card-desc"><?php esc_html_e( 'Plugin directory removed from wp-content/plugins/.', 'genioussonu-site-checkup' ); ?></p>
				</div>
				<div class="genisich-safety-card">
					<div class="genisich-safety-card-title"><?php esc_html_e( 'Why It Matters', 'genioussonu-site-checkup' ); ?></div>
					<p class="genisich-safety-card-desc"><?php esc_html_e( 'Eliminates attack surface from unmaintained code.', 'genioussonu-site-checkup' ); ?></p>
				</div>
				<div class="genisich-safety-card">
					<div class="genisich-safety-card-title"><?php esc_html_e( 'Backup Protection', 'genioussonu-site-checkup' ); ?></div>
					<p class="genisich-safety-card-desc"><?php esc_html_e( 'Full ZIP archive automatically saved before deletion.', 'genioussonu-site-checkup' ); ?></p>
				</div>
				<div class="genisich-safety-card">
					<div class="genisich-safety-card-title"><?php esc_html_e( 'Reversibility', 'genioussonu-site-checkup' ); ?></div>
					<p class="genisich-safety-card-desc"><?php esc_html_e( 'Full 1-click restoration from archive available anytime.', 'genioussonu-site-checkup' ); ?></p>
				</div>
			</div>

			<div class="genisich-notice genisich-notice-info">
				<span class="dashicons dashicons-archive"></span>
				<div>
					<strong><?php esc_html_e( 'Automated ZIP Protection Active:', 'genioussonu-site-checkup' ); ?></strong>
					<p style="margin: 2px 0 0 0;"><?php esc_html_e( 'Before deletion, the entire plugin directory will be archived into a compressed ZIP file under wp-content/uploads/genisich-backups/plugins/. You can undo and restore the plugin anytime.', 'genioussonu-site-checkup' ); ?></p>
				</div>
			</div>
		</div>

		<div class="genisich-modal-footer">
			<button type="button" class="genisich-btn genisich-btn-secondary" data-close-modal><?php esc_html_e( 'Cancel', 'genioussonu-site-checkup' ); ?></button>
			<button type="button" class="genisich-btn genisich-btn-danger" id="genisich-btn-confirm-delete-plugin">
				<span class="dashicons dashicons-trash"></span> <?php esc_html_e( 'Archive to ZIP & Delete Plugin', 'genioussonu-site-checkup' ); ?>
			</button>
		</div>
	</div>
</div>
