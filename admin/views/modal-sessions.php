<?php
/**
* Modal: Active Session Management
 *
 * Lists all active WordPress sessions with IP, User-Agent, login time,
 * and allows terminating individual sessions or logging out other devices.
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
<div class="genisich-modal-overlay" id="genisich-modal-sessions" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="genisich-sessions-modal-title">
	<div class="genisich-modal genisich-modal-lg">
		<div class="genisich-modal-header">
			<h3 class="genisich-modal-title" id="genisich-sessions-modal-title">
				<span class="dashicons dashicons-desktop" aria-hidden="true"></span>
				<?php esc_html_e( 'Active User Sessions', 'genioussonu-site-checkup' ); ?>
			</h3>
			<button type="button" class="genisich-modal-close" data-close-modal aria-label="<?php esc_attr_e( 'Close', 'genioussonu-site-checkup' ); ?>">&times;</button>
		</div>

		<div class="genisich-modal-body">
			<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
				<p style="margin: 0; color: var(--genisich-text-secondary); font-size: 13px;">
					<?php esc_html_e( 'All devices and browser sessions currently authenticated to your WordPress account.', 'genioussonu-site-checkup' ); ?>
				</p>
				<button type="button" class="genisich-btn genisich-btn-danger genisich-btn-sm" id="genisich-btn-destroy-other-sessions">
					<span class="dashicons dashicons-dismiss"></span> <?php esc_html_e( 'Log Out All Other Sessions', 'genioussonu-site-checkup' ); ?>
				</button>
			</div>

			<div class="genisich-table-container" style="max-height: 350px; overflow-y: auto;">
				<table class="genisich-table" id="genisich-sessions-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Device / IP', 'genioussonu-site-checkup' ); ?></th>
							<th><?php esc_html_e( 'Browser / Client', 'genioussonu-site-checkup' ); ?></th>
							<th><?php esc_html_e( 'Login Time', 'genioussonu-site-checkup' ); ?></th>
							<th><?php esc_html_e( 'Status', 'genioussonu-site-checkup' ); ?></th>
							<th><?php esc_html_e( 'Action', 'genioussonu-site-checkup' ); ?></th>
						</tr>
					</thead>
					<tbody id="genisich-sessions-tbody">
						<tr>
							<td colspan="5" style="text-align: center; padding: 20px;">
								<span class="genisich-spinner"></span> <?php esc_html_e( 'Loading active sessions...', 'genioussonu-site-checkup' ); ?>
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
