<?php
/**
* Modal: Session Re-Authentication Prompt
 *
 * Prompts administrator for their account password before executing
 * sensitive operations (file modifications, credential revocations).
 * Bound to current user session token and strictly single-use.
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
<div class="genisich-modal-overlay" id="genisich-modal-reauth" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="genisich-reauth-modal-title">
	<div class="genisich-modal genisich-modal-sm">
		<div class="genisich-modal-header">
			<h3 class="genisich-modal-title" id="genisich-reauth-modal-title">
				<span class="dashicons dashicons-lock" aria-hidden="true" style="color: var(--genisich-accent-blue);"></span>
				<?php esc_html_e( 'Confirm Administrator Password', 'genioussonu-site-checkup' ); ?>
			</h3>
			<button type="button" class="genisich-modal-close" data-close-modal aria-label="<?php esc_attr_e( 'Close', 'genioussonu-site-checkup' ); ?>">&times;</button>
		</div>

		<div class="genisich-modal-body">
			<p style="margin-top: 0; color: var(--genisich-text-secondary); font-size: 13px;">
				<?php esc_html_e( 'This operation modifies core server configurations or active credentials. Please confirm your administrator password to proceed.', 'genioussonu-site-checkup' ); ?>
			</p>

			<div class="genisich-notice genisich-notice-critical" id="genisich-reauth-error-box" style="display: none; margin-bottom: 14px;">
				<span class="dashicons dashicons-warning" aria-hidden="true"></span>
				<div id="genisich-reauth-error-message"></div>
			</div>

			<div class="genisich-form-row">
				<label for="genisich-reauth-password" class="genisich-form-label">
					<?php esc_html_e( 'Current Password', 'genioussonu-site-checkup' ); ?>
				</label>
				<input
					type="password"
					id="genisich-reauth-password"
					class="genisich-input"
					autocomplete="current-password"
					placeholder="<?php esc_attr_e( 'Enter your password...', 'genioussonu-site-checkup' ); ?>"
				/>
			</div>
		</div>

		<div class="genisich-modal-footer">
			<button type="button" class="genisich-btn genisich-btn-secondary" data-close-modal>
				<?php esc_html_e( 'Cancel', 'genioussonu-site-checkup' ); ?>
			</button>
			<button type="button" class="genisich-btn genisich-btn-primary" id="genisich-btn-reauth-submit">
				<span class="dashicons dashicons-unlock" aria-hidden="true"></span>
				<?php esc_html_e( 'Verify & Proceed', 'genioussonu-site-checkup' ); ?>
			</button>
		</div>
	</div>
</div>
