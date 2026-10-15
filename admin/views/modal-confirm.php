<?php
/**
 * Modal: Generic Destructive / Confirmation Prompt
 *
 * Provides a standardized, accessible confirmation modal dialog across all
 * destructive operations (session termination, login renaming, baseline updates, app password revocations)
 * replacing native browser confirm() dialogs with a unified design-system component.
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
<div class="genisich-modal-overlay" id="genisich-modal-confirm" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="genisich-confirm-title">
	<div class="genisich-modal genisich-modal-sm">
		<div class="genisich-modal-header">
			<h3 class="genisich-modal-title" id="genisich-confirm-title" style="display: flex; align-items: center; gap: 8px;">
				<span class="dashicons dashicons-warning" id="genisich-confirm-icon" aria-hidden="true" style="color: var(--genisich-warning);"></span>
				<span id="genisich-confirm-title-text"><?php esc_html_e( 'Confirm Action', 'genioussonu-site-checkup' ); ?></span>
			</h3>
			<button type="button" class="genisich-modal-close" data-close-modal aria-label="<?php esc_attr_e( 'Close dialog', 'genioussonu-site-checkup' ); ?>">&times;</button>
		</div>

		<div class="genisich-modal-body">
			<p id="genisich-confirm-message" style="margin-top: 0; color: var(--genisich-text-secondary); font-size: 13px; line-height: 1.5; white-space: pre-line;">
				<?php esc_html_e( 'Are you sure you want to proceed with this action?', 'genioussonu-site-checkup' ); ?>
			</p>
			<div id="genisich-confirm-notice" class="genisich-notice genisich-notice-warning" style="display: none; margin-top: 12px;">
				<span class="dashicons dashicons-info" aria-hidden="true"></span>
				<div id="genisich-confirm-notice-text"></div>
			</div>
		</div>

		<div class="genisich-modal-footer" style="display: flex; justify-content: flex-end; gap: 8px;">
			<button type="button" class="genisich-btn genisich-btn-secondary" id="genisich-btn-confirm-cancel" data-close-modal>
				<?php esc_html_e( 'Cancel', 'genioussonu-site-checkup' ); ?>
			</button>
			<button type="button" class="genisich-btn genisich-btn-danger" id="genisich-btn-confirm-submit">
				<?php esc_html_e( 'Confirm', 'genioussonu-site-checkup' ); ?>
			</button>
		</div>
	</div>
</div>
