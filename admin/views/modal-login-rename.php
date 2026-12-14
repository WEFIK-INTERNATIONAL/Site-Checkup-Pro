<?php
/**
* Modal: Rename Login URL
 *
 * Configures custom login URL with conflict checks, emergency recovery instructions,
 * and mandatory typed 'CHANGE' confirmation.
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
<div class="genisich-modal-overlay" id="genisich-modal-login-rename" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="genisich-modal-login-rename-title">
	<div class="genisich-modal genisich-modal-lg">
		<div class="genisich-modal-header">
			<h3 class="genisich-modal-title" id="genisich-modal-login-rename-title">
				<img src="<?php echo esc_url( GENISICH_PLUGIN_URL . 'media/icon-safe.svg' ); ?>" width="20" height="20" alt="" />
				<?php esc_html_e( 'Change WordPress Login URL', 'genioussonu-site-checkup' ); ?>
			</h3>
			<button type="button" class="genisich-modal-close" data-close-modal aria-label="<?php esc_attr_e( 'Close', 'genioussonu-site-checkup' ); ?>">&times;</button>
		</div>

		<div class="genisich-modal-body">
			<!-- WPS Hide Login Recommendation Box -->
			<div class="genisich-notice genisich-notice-info">
				<span class="dashicons dashicons-info"></span>
				<div>
					<strong><?php esc_html_e( 'Recommended Industry Standard:', 'genioussonu-site-checkup' ); ?></strong>
					<p style="margin: 2px 0 8px 0;"><?php esc_html_e( 'For maximum compatibility with third-party SSO, WooCommerce, and membership plugins, we recommend using the audited WPS Hide Login plugin.', 'genioussonu-site-checkup' ); ?></p>
					<a href="<?php echo esc_url( admin_url( 'plugin-install.php?s=wps-hide-login&tab=search&type=term' ) ); ?>" class="genisich-btn genisich-btn-secondary genisich-btn-sm" target="_blank">
						<span class="dashicons dashicons-download"></span> <?php esc_html_e( 'Install WPS Hide Login', 'genioussonu-site-checkup' ); ?>
					</a>
				</div>
			</div>

			<!-- Emergency Lockout Recovery Notice -->
			<div class="genisich-notice genisich-notice-critical">
				<span class="dashicons dashicons-shield"></span>
				<div>
					<strong><?php esc_html_e( 'Emergency Lockout Recovery Safeguard:', 'genioussonu-site-checkup' ); ?></strong>
					<p style="margin: 2px 0 6px 0;"><?php esc_html_e( 'Zero query-string backdoors are permitted. If you ever lose access to your custom slug, add this recovery constant to wp-config.php via SSH or FTP:', 'genioussonu-site-checkup' ); ?></p>
					<code>define( 'GENISICH_DISABLE_LOGIN_RENAME', true );</code>
				</div>
			</div>

			<!-- 4-Part Safety Transparency Grid -->
			<div class="genisich-safety-grid">
				<div class="genisich-safety-card">
					<div class="genisich-safety-card-title"><?php esc_html_e( 'What Will Change', 'genioussonu-site-checkup' ); ?></div>
					<p class="genisich-safety-card-desc"><?php esc_html_e( 'Default /wp-login.php and /wp-admin requests will be intercepted and redirected away.', 'genioussonu-site-checkup' ); ?></p>
				</div>
				<div class="genisich-safety-card">
					<div class="genisich-safety-card-title"><?php esc_html_e( 'Why It Matters', 'genioussonu-site-checkup' ); ?></div>
					<p class="genisich-safety-card-desc"><?php esc_html_e( 'Stops 99% of automated credential stuffing bots targeting the standard WordPress endpoint.', 'genioussonu-site-checkup' ); ?></p>
				</div>
				<div class="genisich-safety-card">
					<div class="genisich-safety-card-title"><?php esc_html_e( 'Backup Requirement', 'genioussonu-site-checkup' ); ?></div>
					<p class="genisich-safety-card-desc"><?php esc_html_e( 'Ensure FTP/SSH credentials are noted in your password vault prior to updating.', 'genioussonu-site-checkup' ); ?></p>
				</div>
				<div class="genisich-safety-card">
					<div class="genisich-safety-card-title"><?php esc_html_e( 'Reversibility', 'genioussonu-site-checkup' ); ?></div>
					<p class="genisich-safety-card-desc"><?php esc_html_e( 'Instant reversal in settings or via wp-config.php emergency constant override.', 'genioussonu-site-checkup' ); ?></p>
				</div>
			</div>

			<div class="genisich-form-row">
				<label class="genisich-label" for="genisich-input-login-slug"><?php esc_html_e( 'New Secret Login Slug:', 'genioussonu-site-checkup' ); ?></label>
				<div class="genisich-input-prefix-group">
					<span class="genisich-input-prefix"><?php echo esc_html( home_url( '/' ) ); ?></span>
					<input type="text" id="genisich-input-login-slug" class="genisich-input" placeholder="my-agency-login" autocomplete="off" />
				</div>
				<p class="genisich-text-secondary" style="font-size: 12px; margin: 4px 0 0 0;"><?php esc_html_e( 'Do not use predictable names such as admin, wp-admin, login, or dashboard.', 'genioussonu-site-checkup' ); ?></p>
			</div>

			<div class="genisich-form-row" style="margin-bottom: 0;">
				<label class="genisich-label" for="genisich-input-login-confirm">
					<?php esc_html_e( 'Type "CHANGE" to confirm you have noted the recovery constant:', 'genioussonu-site-checkup' ); ?>
				</label>
				<input type="text" id="genisich-input-login-confirm" class="genisich-input" placeholder="CHANGE" autocomplete="off" />
			</div>
		</div>

		<div class="genisich-modal-footer">
			<button type="button" class="genisich-btn genisich-btn-secondary" data-close-modal><?php esc_html_e( 'Cancel', 'genioussonu-site-checkup' ); ?></button>
			<button type="button" class="genisich-btn genisich-btn-primary" id="genisich-btn-confirm-login-rename" disabled>
				<span class="dashicons dashicons-lock"></span> <?php esc_html_e( 'Activate Custom Login URL', 'genioussonu-site-checkup' ); ?>
			</button>
		</div>
	</div>
</div>
