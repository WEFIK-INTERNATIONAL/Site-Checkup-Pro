<?php
/**
 * Modal: System Diagnostic Snapshot
 *
 * Sanitized Markdown report viewer and exporter for developer troubleshooting.
 *
 * @package GeniousSonu_Site_Checkup
 * @since   1.2.0
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="genisich-modal-overlay" id="genisich-modal-diagnostic" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="genisich-diagnostic-modal-title">
	<div class="genisich-modal genisich-modal-lg" style="max-width: 800px;">
		<div class="genisich-modal-header">
			<h3 class="genisich-modal-title" id="genisich-diagnostic-modal-title" style="display: flex; align-items: center; gap: 8px;">
				<span class="dashicons dashicons-clipboard"></span>
				<?php esc_html_e( 'System Diagnostic Snapshot', 'genioussonu-site-checkup' ); ?>
			</h3>
			<button type="button" class="genisich-modal-close" data-close-modal aria-label="<?php esc_attr_e( 'Close', 'genioussonu-site-checkup' ); ?>">&times;</button>
		</div>

		<div class="genisich-modal-body">
			<div class="genisich-notice genisich-notice-info" style="margin-bottom: 14px;">
				<span class="dashicons dashicons-shield" aria-hidden="true"></span>
				<div>
					<strong><?php esc_html_e( 'Security Sanitized:', 'genioussonu-site-checkup' ); ?></strong>
					<?php esc_html_e( 'Database passwords, salts, and secret credentials are automatically redacted. This snapshot is safe for GitHub issues and support tickets.', 'genioussonu-site-checkup' ); ?>
				</div>
			</div>

			<div class="genisich-diff-container" style="max-height: 420px; overflow-y: auto;">
				<pre style="margin: 0; padding: 12px; font-size: 12px; line-height: 1.5; font-family: monospace; white-space: pre-wrap; background: var(--genisich-surface-subtle); color: var(--genisich-text-primary); border-radius: 4px;"><code id="genisich-diagnostic-content"><?php esc_html_e( 'Loading diagnostic snapshot...', 'genioussonu-site-checkup' ); ?></code></pre>
			</div>
		</div>

		<div class="genisich-modal-footer" style="display: flex; justify-content: space-between; align-items: center;">
			<button type="button" class="genisich-btn genisich-btn-primary" id="genisich-btn-diagnostic-modal-copy">
				<span class="dashicons dashicons-admin-page" style="margin-right: 4px;"></span>
				<?php esc_html_e( 'Copy Markdown to Clipboard', 'genioussonu-site-checkup' ); ?>
			</button>
			<button type="button" class="genisich-btn genisich-btn-secondary" data-close-modal>
				<?php esc_html_e( 'Close', 'genioussonu-site-checkup' ); ?>
			</button>
		</div>
	</div>
</div>
