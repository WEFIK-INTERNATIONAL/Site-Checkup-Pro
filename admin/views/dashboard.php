<?php
/**
 * Site Checkup screen.
 *
 * Holds the frame, the settings form and empty containers. admin.js fills in results after the page has been
 * drawn, so opening it never waits for the checks.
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

$genisich_saved = get_option( 'genisich_settings', array() );
$genisich_saved = is_array( $genisich_saved ) ? $genisich_saved : array();

$genisich_tabs = array(
	'overview' => __( 'Overview', 'genioussonu-site-checkup' ),
	'checks'   => __( 'Security Checks', 'genioussonu-site-checkup' ),
	'tools'    => __( 'Tools', 'genioussonu-site-checkup' ),
	'activity' => __( 'Activity Log', 'genioussonu-site-checkup' ),
	'settings' => __( 'Settings', 'genioussonu-site-checkup' ),
);

$genisich_services = array(
	array(
		'optin' => 'wporg_api_optin',
		'name'  => __( 'WordPress.org', 'genioussonu-site-checkup' ),
		'desc'  => __( 'Core file checksums, closed plugin detection and changelogs. No API key required.', 'genioussonu-site-checkup' ),
	),
	array(
		'optin'  => 'patchstack_optin',
		'name'   => __( 'Patchstack', 'genioussonu-site-checkup' ),
		'desc'   => __( 'Plugin and theme vulnerability database. API key required.', 'genioussonu-site-checkup' ),
		'secret' => 'patchstack_api_key',
		'stored' => ! empty( $genisich_saved['patchstack_api_key_enc'] ) || ! empty( $genisich_saved['patchstack_api_key'] ),
	),
	array(
		'optin'  => 'wpscan_optin',
		'name'   => __( 'WPScan', 'genioussonu-site-checkup' ),
		'desc'   => __( 'WordPress vulnerability database. API token required. Results are not cached.', 'genioussonu-site-checkup' ),
		'secret' => 'wpscan_token',
		'stored' => ! empty( $genisich_saved['wpscan_api_key_enc'] ),
	),
	array(
		'optin'  => 'nvd_optin',
		'name'   => __( 'NIST National Vulnerability Database', 'genioussonu-site-checkup' ),
		'desc'   => __( 'Published CVEs with affected version ranges. API key optional; increases the request limit.', 'genioussonu-site-checkup' ),
		'secret' => 'nvd_api_key',
		'stored' => ! empty( $genisich_saved['nvd_api_key_enc'] ),
	),
	array(
		'optin'  => 'ghsa_optin',
		'name'   => __( 'GitHub Advisory Database', 'genioussonu-site-checkup' ),
		'desc'   => __( 'Advisories for plugins distributed through Composer. Token optional.', 'genioussonu-site-checkup' ),
		'secret' => 'ghsa_api_key',
		'stored' => ! empty( $genisich_saved['ghsa_api_key_enc'] ),
	),
	array(
		'optin' => 'osv_optin',
		'name'  => __( 'OSV.dev', 'genioussonu-site-checkup' ),
		'desc'  => __( 'Open source advisories for plugins distributed through Composer. No API key required.', 'genioussonu-site-checkup' ),
	),
	array(
		'optin' => 'cisa_kev_optin',
		'name'  => __( 'CISA Known Exploited Vulnerabilities', 'genioussonu-site-checkup' ),
		'desc'  => __( 'Flags actively exploited CVEs. No API key required. No site data is transmitted.', 'genioussonu-site-checkup' ),
	),
);

$genisich_switches = array(
	'quiet' => array(
		'auto_check'      => array( __( 'Scheduled scan', 'genioussonu-site-checkup' ), __( 'Runs all read-only checks daily and lists changes on the Overview. No fixes are applied and no notifications are sent.', 'genioussonu-site-checkup' ) ),
		'record_activity' => array( __( 'Site activity logging', 'genioussonu-site-checkup' ), __( 'Logs plugin, theme, user and configuration changes, and administrator logins. Customer and subscriber activity is excluded. Retention: 12 months.', 'genioussonu-site-checkup' ) ),
	),
	'cache' => array(
		'cache_auto' => array( __( 'Clear caches automatically', 'genioussonu-site-checkup' ), __( 'Runs after WordPress, plugin and theme updates, and after a plugin or theme is activated or deactivated.', 'genioussonu-site-checkup' ) ),
	),
	'safe'  => array(
		'require_password_confirmation' => array( __( 'Require password confirmation', 'genioussonu-site-checkup' ), __( 'Applies to server file changes, key rotation, login URL changes and plugin removal.', 'genioussonu-site-checkup' ) ),
		'show_wp_dashboard'             => array( __( 'Display results in the WordPress Dashboard and Site Health', 'genioussonu-site-checkup' ), __( 'Results become visible to all administrators, including clients.', 'genioussonu-site-checkup' ) ),
	),
);

/**
 * Print one switch.
 *
 * @param string $key   Setting name.
 * @param string $title Title.
 * @param string $desc  Explanation.
 * @param bool   $on    Saved value.
 */
$genisich_switch = function ( $key, $title, $desc, $on ) {
	?>
	<label class="sc-switch">
		<input type="checkbox" role="switch" data-setting="<?php echo esc_attr( $key ); ?>" <?php checked( $on ); ?> />
		<span class="sc-track" aria-hidden="true"></span>
		<span><strong><?php echo esc_html( $title ); ?></strong><span class="sc-soft"><?php echo esc_html( $desc ); ?></span></span>
	</label>
	<?php
};

/**
 * Print one text field.
 *
 * @param string $key   Setting name.
 * @param string $label Label.
 * @param string $type  Input type.
 * @param string $value Saved value.
 * @param string $hint  Optional hint.
 */
$genisich_field = function ( $key, $label, $type, $value, $hint = '' ) {
	?>
	<p class="sc-field">
		<label for="<?php echo esc_attr( 'sc-' . $key ); ?>"><?php echo esc_html( $label ); ?></label>
		<?php if ( 'textarea' === $type ) : ?>
			<textarea rows="3" id="<?php echo esc_attr( 'sc-' . $key ); ?>" data-setting="<?php echo esc_attr( $key ); ?>"><?php echo esc_textarea( $value ); ?></textarea>
		<?php else : ?>
			<input type="<?php echo esc_attr( $type ); ?>" id="<?php echo esc_attr( 'sc-' . $key ); ?>" data-setting="<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>" />
		<?php endif; ?>
		<?php if ( '' !== $hint ) : ?>
			<span class="sc-soft"><?php echo esc_html( $hint ); ?></span>
		<?php endif; ?>
	</p>
	<?php
};
$genisich_value = function ( $key ) use ( $genisich_saved ) {
	return isset( $genisich_saved[ $key ] ) ? (string) $genisich_saved[ $key ] : '';
};
?>
<div class="wrap sc-wrap">
	<h1 class="screen-reader-text"><?php esc_html_e( 'Site Checkup', 'genioussonu-site-checkup' ); ?></h1>
	<!-- WordPress moves notices from other plugins to this line, above the app. -->
	<hr class="wp-header-end" />

	<div id="genisich-app" class="sc-app">
		<header class="sc-top">
			<p class="sc-brand">
				<img src="<?php echo esc_url( GENISICH_PLUGIN_URL . 'media/genioussonu-site-checkup-icon.svg' ); ?>" alt="" width="30" height="30" />
				<?php esc_html_e( 'Site Checkup', 'genioussonu-site-checkup' ); ?>
			</p>
			<nav class="sc-tabs" aria-label="<?php esc_attr_e( 'Site Checkup', 'genioussonu-site-checkup' ); ?>">
				<?php foreach ( $genisich_tabs as $genisich_id => $genisich_label ) : ?>
					<a href="#<?php echo esc_attr( $genisich_id ); ?>" data-tab="<?php echo esc_attr( $genisich_id ); ?>"><?php echo esc_html( $genisich_label ); ?></a>
				<?php endforeach; ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=genioussonu-site-checkup-report' ) ); ?>"><?php esc_html_e( 'Client Report', 'genioussonu-site-checkup' ); ?></a>
			</nav>
		</header>

		<noscript><p class="sc-page"><?php esc_html_e( 'Site Checkup requires JavaScript.', 'genioussonu-site-checkup' ); ?></p></noscript>

		<section id="sc-overview" class="sc-page" data-panel="overview" aria-labelledby="sc-overview-title"></section>
		<section id="sc-checks" class="sc-page" data-panel="checks" aria-labelledby="sc-checks-title" hidden></section>
		<section id="sc-tools" class="sc-page" data-panel="tools" aria-labelledby="sc-tools-title" hidden></section>
		<section id="sc-activity" class="sc-page" data-panel="activity" aria-labelledby="sc-activity-title" hidden></section>

		<section id="sc-settings" class="sc-page" data-panel="settings" aria-labelledby="sc-settings-title" hidden>
			<h2 id="sc-settings-title" tabindex="-1"><?php esc_html_e( 'Settings', 'genioussonu-site-checkup' ); ?></h2>
			<p class="sc-lead"><?php esc_html_e( 'All integrations, notifications and logging are disabled by default.', 'genioussonu-site-checkup' ); ?></p>

			<form id="sc-settings-form" novalidate>
				<fieldset class="sc-set">
					<legend><?php esc_html_e( 'Monitoring', 'genioussonu-site-checkup' ); ?></legend>
					<div>
						<?php
						foreach ( $genisich_switches['quiet'] as $genisich_key => $genisich_text ) {
							$genisich_switch( $genisich_key, $genisich_text[0], $genisich_text[1], ! empty( $genisich_saved[ $genisich_key ] ) );
						}
						?>
					</div>
				</fieldset>

				<fieldset class="sc-set">
					<legend>
						<?php esc_html_e( 'Integrations', 'genioussonu-site-checkup' ); ?>
						<span class="sc-soft"><?php esc_html_e( 'Only plugin and theme identifiers, versions and your API key are transmitted. API keys are stored encrypted.', 'genioussonu-site-checkup' ); ?></span>
					</legend>
					<div>
						<?php foreach ( $genisich_services as $genisich_service ) : ?>
							<div class="sc-service">
								<?php $genisich_switch( $genisich_service['optin'], $genisich_service['name'], $genisich_service['desc'], ! empty( $genisich_saved[ $genisich_service['optin'] ] ) ); ?>
								<?php if ( ! empty( $genisich_service['secret'] ) ) : ?>
									<div class="sc-secret">
										<input type="password" autocomplete="new-password" data-secret="<?php echo esc_attr( $genisich_service['secret'] ); ?>"
											<?php /* translators: %s: service name */ ?>
											aria-label="<?php echo esc_attr( sprintf( __( '%s API key', 'genioussonu-site-checkup' ), $genisich_service['name'] ) ); ?>"
											placeholder="<?php echo $genisich_service['stored'] ? esc_attr__( 'Key saved. Enter a new key to replace it.', 'genioussonu-site-checkup' ) : esc_attr__( 'API key', 'genioussonu-site-checkup' ); ?>" />
										<?php if ( $genisich_service['stored'] ) : ?>
											<label><input type="checkbox" data-remove="<?php echo esc_attr( $genisich_service['secret'] ); ?>" /> <?php esc_html_e( 'Remove saved key', 'genioussonu-site-checkup' ); ?></label>
										<?php endif; ?>
									</div>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				</fieldset>

				<fieldset class="sc-set">
					<legend>
						<?php esc_html_e( 'Cache', 'genioussonu-site-checkup' ); ?>
						<span class="sc-soft"><?php esc_html_e( 'Clear Cache is available in the admin bar. Supported cache plugins and hosts are detected automatically.', 'genioussonu-site-checkup' ); ?></span>
					</legend>
					<div>
						<?php
						foreach ( $genisich_switches['cache'] as $genisich_key => $genisich_text ) {
							$genisich_switch( $genisich_key, $genisich_text[0], $genisich_text[1], ! empty( $genisich_saved[ $genisich_key ] ) );
						}
						?>
						<div class="sc-service">
							<?php
							$genisich_switch( 'cloudflare_optin', __( 'Cloudflare', 'genioussonu-site-checkup' ), __( 'Clears the Cloudflare cache. Requires an API token with the Cache Purge permission. Page addresses are transmitted when a single page is cleared.', 'genioussonu-site-checkup' ), ! empty( $genisich_saved['cloudflare_optin'] ) );
							$genisich_field( 'cloudflare_zone_id', __( 'Zone ID', 'genioussonu-site-checkup' ), 'text', $genisich_value( 'cloudflare_zone_id' ), __( 'Listed on the zone overview page in the Cloudflare dashboard.', 'genioussonu-site-checkup' ) );
							$genisich_token = ! empty( $genisich_saved['cloudflare_api_token_enc'] );
							?>
							<div class="sc-secret">
								<input type="password" autocomplete="new-password" data-secret="cloudflare_api_token"
									aria-label="<?php esc_attr_e( 'Cloudflare API token', 'genioussonu-site-checkup' ); ?>"
									placeholder="<?php echo $genisich_token ? esc_attr__( 'Key saved. Enter a new key to replace it.', 'genioussonu-site-checkup' ) : esc_attr__( 'API token', 'genioussonu-site-checkup' ); ?>" />
								<?php if ( $genisich_token ) : ?>
									<label><input type="checkbox" data-remove="cloudflare_api_token" /> <?php esc_html_e( 'Remove saved key', 'genioussonu-site-checkup' ); ?></label>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</fieldset>

				<fieldset class="sc-set">
					<legend>
						<?php esc_html_e( 'Notifications', 'genioussonu-site-checkup' ); ?>
						<span class="sc-soft"><?php esc_html_e( 'Sent for brute-force attacks, modified core files and PHP files in uploads. The site administration address is never used automatically.', 'genioussonu-site-checkup' ); ?></span>
					</legend>
					<div>
						<?php
						$genisich_field( 'alert_email', __( 'Email address', 'genioussonu-site-checkup' ), 'email', $genisich_value( 'alert_email' ), __( 'Leave empty to disable email notifications.', 'genioussonu-site-checkup' ) );
						$genisich_field( 'webhook_url', __( 'Webhook URL', 'genioussonu-site-checkup' ), 'url', $genisich_value( 'webhook_url' ) );
						$genisich_switch( 'webhook_optin', __( 'Enable webhook notifications', 'genioussonu-site-checkup' ), '', ! empty( $genisich_saved['webhook_optin'] ) );
						?>
					</div>
				</fieldset>

				<fieldset class="sc-set">
					<legend><?php esc_html_e( 'Access and Visibility', 'genioussonu-site-checkup' ); ?></legend>
					<div>
						<?php
						foreach ( $genisich_switches['safe'] as $genisich_key => $genisich_text ) {
							$genisich_switch( $genisich_key, $genisich_text[0], $genisich_text[1], ! empty( $genisich_saved[ $genisich_key ] ) );
						}
						?>
					</div>
				</fieldset>

				<fieldset class="sc-set">
					<legend>
						<?php esc_html_e( 'Client Report', 'genioussonu-site-checkup' ); ?>
						<span class="sc-soft"><?php esc_html_e( 'Displayed on the client report.', 'genioussonu-site-checkup' ); ?></span>
					</legend>
					<div class="sc-two">
						<?php
						$genisich_field( 'agency_name', __( 'Prepared by', 'genioussonu-site-checkup' ), 'text', $genisich_value( 'agency_name' ) );
						$genisich_field( 'incident_contact_name', __( 'Incident contact', 'genioussonu-site-checkup' ), 'text', $genisich_value( 'incident_contact_name' ) );
						$genisich_field( 'incident_contact_email', __( 'Contact email', 'genioussonu-site-checkup' ), 'email', $genisich_value( 'incident_contact_email' ) );
						$genisich_field( 'incident_contact_phone', __( 'Contact phone', 'genioussonu-site-checkup' ), 'tel', $genisich_value( 'incident_contact_phone' ) );
						$genisich_field( 'incident_contact_notes', __( 'Incident response procedure', 'genioussonu-site-checkup' ), 'textarea', $genisich_value( 'incident_contact_notes' ), __( 'Do not include credentials.', 'genioussonu-site-checkup' ) );
						?>
					</div>
				</fieldset>

				<div class="sc-savebar">
					<button type="submit" class="sc-btn sc-btn-main"><?php esc_html_e( 'Save settings', 'genioussonu-site-checkup' ); ?></button>
					<span role="status" id="sc-save-status"></span>
				</div>
			</form>
		</section>

		<footer class="sc-foot">
			<span>
				<?php
				/* translators: %s: version number */
				echo esc_html( sprintf( __( 'Site Checkup %s', 'genioussonu-site-checkup' ), GENISICH_VERSION ) );
				?>
			</span>
			<a href="https://wordpress.org/plugins/genioussonu-site-checkup/#faq" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Documentation', 'genioussonu-site-checkup' ); ?></a>
			<a href="https://wordpress.org/support/plugin/genioussonu-site-checkup/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Support', 'genioussonu-site-checkup' ); ?></a>
			<a href="https://wordpress.org/plugins/genioussonu-site-checkup/#developers" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Changelog', 'genioussonu-site-checkup' ); ?></a>
			<a href="https://wordpress.org/support/plugin/genioussonu-site-checkup/reviews/#new-post" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Reviews', 'genioussonu-site-checkup' ); ?></a>
			<span class="sc-by"><?php esc_html_e( 'by', 'genioussonu-site-checkup' ); ?> <a href="https://www.wefik.world/" target="_blank" rel="noopener noreferrer">WEFIK</a></span>
		</footer>

		<div id="sc-toasts" class="sc-toasts" role="status" aria-live="polite"></div>
	</div>
</div>
