<?php
/**
* Modal: CSP Violation Reports
 *
 * Displays recorded Content-Security-Policy Report-Only violation events.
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
<div class="genisich-modal-overlay" id="genisich-modal-csp-reports" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="genisich-csp-modal-title">
	<div class="genisich-modal genisich-modal-lg">
		<div class="genisich-modal-header">
			<h3 class="genisich-modal-title" id="genisich-csp-modal-title">
				<span class="dashicons dashicons-shield-alt" aria-hidden="true"></span>
				<?php esc_html_e( 'Content-Security-Policy Reports (Report-Only Mode)', 'genioussonu-site-checkup' ); ?>
			</h3>
			<button type="button" class="genisich-modal-close" data-close-modal aria-label="<?php esc_attr_e( 'Close', 'genioussonu-site-checkup' ); ?>">&times;</button>
		</div>

		<div class="genisich-modal-body">
			<p style="margin-top: 0; color: var(--genisich-text-secondary); font-size: 13px;">
				<?php esc_html_e( 'The policy is currently running in Report-Only mode. No resources are blocked. Violations triggered by scripts, styles, or plugins are captured below for review before enforcement.', 'genioussonu-site-checkup' ); ?>
			</p>

			<div class="genisich-table-container" style="max-height: 350px; overflow-y: auto;">
				<table class="genisich-table" id="genisich-csp-table">
					<thead>
						<tr>
							<th style="width: 140px;"><?php esc_html_e( 'Time', 'genioussonu-site-checkup' ); ?></th>
							<th><?php esc_html_e( 'Directive', 'genioussonu-site-checkup' ); ?></th>
							<th><?php esc_html_e( 'Blocked URI', 'genioussonu-site-checkup' ); ?></th>
							<th><?php esc_html_e( 'Document URI', 'genioussonu-site-checkup' ); ?></th>
						</tr>
					</thead>
					<tbody id="genisich-csp-tbody">
						<tr>
							<td colspan="4" style="text-align: center; padding: 20px;">
								<span class="genisich-spinner"></span> <?php esc_html_e( 'Loading CSP violation records...', 'genioussonu-site-checkup' ); ?>
							</td>
						</tr>
					</tbody>
				</table>
			</div>
		</div>

		<div class="genisich-modal-footer">
			<button type="button" class="genisich-btn genisich-btn-secondary" data-close-modal>
				<?php esc_html_e( 'Close', 'genioussonu-site-checkup' ); ?>
			</button>
		</div>
	</div>
</div>
