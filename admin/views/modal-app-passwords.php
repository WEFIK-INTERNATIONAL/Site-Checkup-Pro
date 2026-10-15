<?php
/**
* Modal: Application Passwords Governance
 *
 * Surfaces all active application passwords and safely gates revocations
 * behind explicit confirmation and re-authentication.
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
<div class="genisich-modal-overlay" id="genisich-modal-app-passwords" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="genisich-app-passwords-modal-title">
	<div class="genisich-modal genisich-modal-lg">
		<div class="genisich-modal-header">
			<h3 class="genisich-modal-title" id="genisich-app-passwords-modal-title">
				<span class="dashicons dashicons-admin-network" aria-hidden="true"></span>
				<?php esc_html_e( 'Application Passwords Governance', 'genioussonu-site-checkup' ); ?>
			</h3>
			<button type="button" class="genisich-modal-close" data-close-modal aria-label="<?php esc_attr_e( 'Close', 'genioussonu-site-checkup' ); ?>">&times;</button>
		</div>

		<div class="genisich-modal-body">
			<div class="genisich-notice genisich-notice-info" style="margin-bottom: 14px;">
				<span class="dashicons dashicons-info"></span>
				<div>
					<strong><?php esc_html_e( 'Application Credentials Review:', 'genioussonu-site-checkup' ); ?></strong>
					<p style="margin: 2px 0 0 0;"><?php esc_html_e( 'Application passwords allow external systems, scripts, and mobile apps to authenticate via the WordPress REST API without exposing your master account password. Stale or unused credentials should be revoked immediately.', 'genioussonu-site-checkup' ); ?></p>
				</div>
			</div>

			<div class="genisich-table-container" style="max-height: 350px; overflow-y: auto;">
				<table class="genisich-table" id="genisich-app-passwords-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Application / Label', 'genioussonu-site-checkup' ); ?></th>
							<th><?php esc_html_e( 'Owner User', 'genioussonu-site-checkup' ); ?></th>
							<th><?php esc_html_e( 'Created', 'genioussonu-site-checkup' ); ?></th>
							<th><?php esc_html_e( 'Last Used', 'genioussonu-site-checkup' ); ?></th>
							<th><?php esc_html_e( 'Action', 'genioussonu-site-checkup' ); ?></th>
						</tr>
					</thead>
					<tbody id="genisich-app-passwords-tbody">
						<tr>
							<td colspan="5" style="text-align: center; padding: 20px;">
								<span class="genisich-spinner"></span> <?php esc_html_e( 'Loading application passwords...', 'genioussonu-site-checkup' ); ?>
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
