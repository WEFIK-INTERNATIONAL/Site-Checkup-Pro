<?php
/**
* Modal: Pre-Execution Diff Preview
 *
 * Transparent 4-part safety breakdown with syntax-highlighted diff.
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
?>
<div class="genisich-modal-overlay" id="genisich-modal-diff" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="genisich-modal-diff-title">
	<div class="genisich-modal genisich-modal-lg">
		<div class="genisich-modal-header">
			<h3 class="genisich-modal-title" id="genisich-modal-diff-title">
				<img src="<?php echo esc_url( GENISICH_PLUGIN_URL . 'media/icon-diff.svg' ); ?>" width="20" height="20" alt="" />
				<?php esc_html_e( 'Review this change', 'genioussonu-site-checkup' ); ?>
			</h3>
			<button type="button" class="genisich-modal-close" data-close-modal aria-label="<?php esc_attr_e( 'Close', 'genioussonu-site-checkup' ); ?>">&times;</button>
		</div>

		<div class="genisich-modal-body">
			<!-- 4-Part Safety Transparency Grid -->
			<div class="genisich-safety-grid">
				<div class="genisich-safety-card">
					<span class="genisich-safety-card-title"><?php esc_html_e( 'File', 'genioussonu-site-checkup' ); ?></span>
					<p class="genisich-safety-card-desc" id="genisich-diff-file-target"></p>
				</div>
				<div class="genisich-safety-card">
					<span class="genisich-safety-card-title"><?php esc_html_e( 'What changes', 'genioussonu-site-checkup' ); ?></span>
					<p class="genisich-safety-card-desc"><?php esc_html_e( 'Only what is shown below. The rest of the file stays as it is.', 'genioussonu-site-checkup' ); ?></p>
				</div>
				<div class="genisich-safety-card">
					<span class="genisich-safety-card-title"><?php esc_html_e( 'Safety check', 'genioussonu-site-checkup' ); ?></span>
					<p class="genisich-safety-card-desc"><?php esc_html_e( 'Your site is tested right after the change.', 'genioussonu-site-checkup' ); ?></p>
				</div>
				<div class="genisich-safety-card">
					<span class="genisich-safety-card-title"><?php esc_html_e( 'Can it be undone?', 'genioussonu-site-checkup' ); ?></span>
					<p class="genisich-safety-card-desc" id="genisich-diff-undo-note"></p>
				</div>
			</div>

			<label class="genisich-label"><?php esc_html_e( 'The change:', 'genioussonu-site-checkup' ); ?></label>
			<div class="genisich-diff-container">
				<pre><code id="genisich-diff-content"></code></pre>
			</div>

			<div class="genisich-notice genisich-notice-info">
				<span class="dashicons dashicons-shield" aria-hidden="true"></span>
				<div>
					<strong><?php esc_html_e( 'Automatic rollback:', 'genioussonu-site-checkup' ); ?></strong>
					<?php esc_html_e( 'If your site stops responding after the change, the file is put back as it was.', 'genioussonu-site-checkup' ); ?>
				</div>
			</div>
		</div>

		<div class="genisich-modal-footer">
			<button type="button" class="genisich-btn genisich-btn-secondary" data-close-modal><?php esc_html_e( 'Cancel', 'genioussonu-site-checkup' ); ?></button>
			<button type="button" class="genisich-btn genisich-btn-primary" id="genisich-btn-diff-confirm-run">
				<span class="dashicons dashicons-saved" aria-hidden="true"></span> <?php esc_html_e( 'Apply this change', 'genioussonu-site-checkup' ); ?>
			</button>
		</div>
	</div>
</div>
