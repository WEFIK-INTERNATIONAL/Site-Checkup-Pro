<?php
/**
* Modal: Nginx Directive View
 *
 * Displays equivalent Nginx configuration for hosts running Nginx web servers.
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
<div class="genisich-modal-overlay" id="genisich-modal-nginx" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="genisich-modal-nginx-title">
	<div class="genisich-modal">
		<div class="genisich-modal-header">
			<h3 class="genisich-modal-title" id="genisich-modal-nginx-title">
				<span class="dashicons dashicons-networking" aria-hidden="true"></span>
				<?php esc_html_e( 'Nginx Directive Equivalent', 'genioussonu-site-checkup' ); ?>
			</h3>
			<button type="button" class="genisich-modal-close" data-close-modal aria-label="<?php esc_attr_e( 'Close dialog', 'genioussonu-site-checkup' ); ?>">&times;</button>
		</div>

		<div class="genisich-modal-body">
			<div class="genisich-notice genisich-notice-info">
				<span class="dashicons dashicons-info" aria-hidden="true"></span>
				<div>
					<strong><?php esc_html_e( 'Web Server: Nginx', 'genioussonu-site-checkup' ); ?></strong>
					<p><?php esc_html_e( 'Nginx ignores .htaccess files. To apply this rule, paste the directive below into your server block or send it to your hosting provider.', 'genioussonu-site-checkup' ); ?></p>
				</div>
			</div>

			<div class="genisich-form-row">
				<label class="genisich-label" for="genisich-nginx-code"><?php esc_html_e( 'Server Block Directive:', 'genioussonu-site-checkup' ); ?></label>
				<div class="genisich-diff-container">
					<pre><code id="genisich-nginx-code"></code></pre>
				</div>
			</div>
		</div>

		<div class="genisich-modal-footer">
			<button type="button" class="genisich-btn genisich-btn-secondary" data-close-modal><?php esc_html_e( 'Close', 'genioussonu-site-checkup' ); ?></button>
			<button type="button" class="genisich-btn genisich-btn-primary" id="genisich-btn-copy-nginx">
				<span class="dashicons dashicons-clipboard" aria-hidden="true"></span> <?php esc_html_e( 'Copy Directive', 'genioussonu-site-checkup' ); ?>
			</button>
		</div>
	</div>
</div>
