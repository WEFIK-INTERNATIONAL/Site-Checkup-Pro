<?php
/**
* Modal: Note & Schedule Reminder (Level C)
 *
 * Captures manual checklist notes, configures 15-day / 6-month reminders,
 * and includes a cryptographic password generator.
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
<div class="genisich-modal-overlay" id="genisich-modal-note" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="genisich-modal-note-title">
	<div class="genisich-modal">
		<div class="genisich-modal-header">
			<h3 class="genisich-modal-title" id="genisich-modal-note-title">
				<span class="dashicons dashicons-edit" aria-hidden="true"></span>
				<span id="genisich-note-modal-title"><?php esc_html_e( 'Manual Audit & Notes', 'genioussonu-site-checkup' ); ?></span>
			</h3>
			<button type="button" class="genisich-modal-close" data-close-modal aria-label="<?php esc_attr_e( 'Close dialog', 'genioussonu-site-checkup' ); ?>">&times;</button>
		</div>

		<div class="genisich-modal-body">
			<p id="genisich-note-task-desc" style="font-size: 13px; color: var(--genisich-text-secondary); margin: 0 0 var(--genisich-space-4) 0;"></p>

			<!-- Integrated 24-Char Password Generator (Shown for credential rotation tasks) -->
			<div class="genisich-notice genisich-notice-info" id="genisich-passgen-box" style="display: none; flex-direction: column;">
				<div>
					<strong><?php esc_html_e( 'Credential Generator:', 'genioussonu-site-checkup' ); ?></strong>
					<p style="margin: 2px 0 var(--genisich-space-2) 0; font-size: 12px;">
						<?php esc_html_e( 'Generate a secure 24-character password to update in cPanel and store in your vault:', 'genioussonu-site-checkup' ); ?>
					</p>
				</div>
				<div class="genisich-input-prefix-group">
					<input type="text" id="genisich-generated-pass" class="genisich-input" readonly style="font-family: var(--genisich-font-mono); font-weight: 600;" placeholder="<?php esc_attr_e( 'Click Generate below...', 'genioussonu-site-checkup' ); ?>" />
					<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-primary" id="genisich-btn-gen-pass" style="border-radius: 0;">
						<span class="dashicons dashicons-update" aria-hidden="true"></span> <?php esc_html_e( 'Generate', 'genioussonu-site-checkup' ); ?>
					</button>
					<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary" id="genisich-btn-copy-pass" style="border-radius: 0;">
						<span class="dashicons dashicons-clipboard" aria-hidden="true"></span> <?php esc_html_e( 'Copy', 'genioussonu-site-checkup' ); ?>
					</button>
				</div>
			</div>

			<div class="genisich-form-row">
				<label class="genisich-label" for="genisich-task-note"><?php esc_html_e( 'Audit Notes / Vault Reference:', 'genioussonu-site-checkup' ); ?></label>
				<textarea id="genisich-task-note" class="genisich-textarea" rows="3" placeholder="<?php esc_attr_e( 'E.g., "Updated in 1Password vault by Alex on Sep 16".', 'genioussonu-site-checkup' ); ?>"></textarea>
			</div>

			<div class="genisich-form-row" style="margin-bottom: 0;">
				<label class="genisich-label" for="genisich-task-reminder"><?php esc_html_e( 'Schedule Next Review / Rotation:', 'genioussonu-site-checkup' ); ?></label>
				<select id="genisich-task-reminder" class="genisich-select" style="width: 100%;">
					<option value="none"><?php esc_html_e( 'No reminder', 'genioussonu-site-checkup' ); ?></option>
					<option value="15_days"><?php esc_html_e( 'Remind in 15 days (SOP standard for credentials)', 'genioussonu-site-checkup' ); ?></option>
					<option value="30_days"><?php esc_html_e( 'Remind in 30 days', 'genioussonu-site-checkup' ); ?></option>
					<option value="6_months"><?php esc_html_e( 'Remind in 6 months (GSC URL removal review)', 'genioussonu-site-checkup' ); ?></option>
				</select>
			</div>
		</div>

		<div class="genisich-modal-footer">
			<button type="button" class="genisich-btn genisich-btn-secondary" data-close-modal><?php esc_html_e( 'Cancel', 'genioussonu-site-checkup' ); ?></button>
			<button type="button" class="genisich-btn genisich-btn-primary" id="genisich-btn-save-note">
				<span class="dashicons dashicons-saved" aria-hidden="true"></span> <?php esc_html_e( 'Mark Done & Save', 'genioussonu-site-checkup' ); ?>
			</button>
		</div>
	</div>
</div>
