<?php
/**
 * Settings & Incident Contact Modal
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

<div class="genisich-modal-overlay" id="genisich-modal-settings" style="display: none;" role="dialog" aria-modal="true" aria-labelledby="genisich-settings-modal-title">
	<div class="genisich-modal" style="max-width: 580px;">
		<div class="genisich-modal-header">
			<div class="genisich-modal-title" style="display: flex; align-items: center; gap: 8px;">
				<span class="dashicons dashicons-admin-generic" style="color: var(--genisich-brand); font-size: 20px;"></span>
				<h3 id="genisich-settings-modal-title" style="margin: 0; font-size: 15px;"><?php esc_html_e( 'GeniousSonu Site Checkup Settings', 'genioussonu-site-checkup' ); ?></h3>
			</div>
			<button type="button" class="genisich-modal-close" data-close-modal id="genisich-btn-close-settings" aria-label="<?php esc_attr_e( 'Close settings dialog', 'genioussonu-site-checkup' ); ?>">&times;</button>
		</div>

		<div class="genisich-modal-body">
			<!-- Multi-Source Vulnerability Intelligence Settings -->
			<div class="genisich-form-section" style="margin-bottom: 20px;">
				<h4 style="margin: 0 0 8px 0; font-size: 14px; font-weight: 600; color: var(--genisich-text-primary);">
					<?php esc_html_e( 'Vulnerability Intelligence Sources', 'genioussonu-site-checkup' ); ?>
				</h4>
				<p style="margin: 0 0 14px 0; font-size: 12px; color: var(--genisich-text-secondary);">
					<?php esc_html_e( 'Configure opt-in external intelligence sources to cross-reference installed plugins and themes against active CVE advisories. All API keys and tokens are encrypted at rest using HKDF-derived keys and never logged. Outbound queries require explicit opt-in per WordPress.org Guideline 7.', 'genioussonu-site-checkup' ); ?>
				</p>

				<!-- GitHub Security Advisories -->
				<div style="margin-bottom: 14px; padding: 12px; background: var(--genisich-bg); border: 1px solid var(--genisich-border); border-radius: 6px;">
					<label style="display: flex; align-items: flex-start; gap: 8px; font-size: 12px; font-weight: 500; cursor: pointer; margin-bottom: 8px;">
						<input type="checkbox" id="genisich-setting-ghsa-optin" style="margin-top: 2px;" />
						<span>
							<strong><?php esc_html_e( 'GitHub Security Advisories (GHSA)', 'genioussonu-site-checkup' ); ?></strong><br />
							<span style="font-weight: 400; color: var(--genisich-text-secondary); font-size: 11px;">
								<?php esc_html_e( 'Query GitHub GraphQL/REST Advisories API (api.github.com) for WordPress package advisories and version ranges.', 'genioussonu-site-checkup' ); ?>
							</span>
						</span>
					</label>
					<div class="genisich-input-group" style="margin-top: 8px; padding-left: 24px;">
						<label for="genisich-setting-ghsa-key" style="display: block; font-size: 11px; font-weight: 500; margin-bottom: 4px; color: var(--genisich-text-secondary);">
							<?php esc_html_e( 'GitHub Personal Access Token (Optional, for higher rate limits)', 'genioussonu-site-checkup' ); ?>
						</label>
						<input type="password" id="genisich-setting-ghsa-key" class="genisich-input" placeholder="<?php esc_attr_e( 'Paste GitHub token (stored encrypted with HKDF)', 'genioussonu-site-checkup' ); ?>" style="width: 100%; font-size: 12px;" autocomplete="off" />
						<p id="genisich-ghsa-masked-status" style="margin: 4px 0 0 0; font-size: 11px; color: var(--genisich-text-muted);"></p>
					</div>
				</div>

				<!-- OSV (Open Source Vulnerabilities) -->
				<div style="margin-bottom: 14px; padding: 12px; background: var(--genisich-bg); border: 1px solid var(--genisich-border); border-radius: 6px;">
					<label style="display: flex; align-items: flex-start; gap: 8px; font-size: 12px; font-weight: 500; cursor: pointer; margin-bottom: 8px;">
						<input type="checkbox" id="genisich-setting-osv-optin" style="margin-top: 2px;" />
						<span>
							<strong><?php esc_html_e( 'OSV.dev (Open Source Vulnerabilities)', 'genioussonu-site-checkup' ); ?></strong><br />
							<span style="font-weight: 400; color: var(--genisich-text-secondary); font-size: 11px;">
								<?php esc_html_e( 'Query Google OSV database (api.osv.dev) for precise semantic version range correlation.', 'genioussonu-site-checkup' ); ?>
							</span>
						</span>
					</label>
					<div class="genisich-input-group" style="margin-top: 8px; padding-left: 24px;">
						<label for="genisich-setting-osv-key" style="display: block; font-size: 11px; font-weight: 500; margin-bottom: 4px; color: var(--genisich-text-secondary);">
							<?php esc_html_e( 'OSV API Key / Token (Optional, stored encrypted)', 'genioussonu-site-checkup' ); ?>
						</label>
						<input type="password" id="genisich-setting-osv-key" class="genisich-input" placeholder="<?php esc_attr_e( 'Paste OSV API key or leave blank for public queries', 'genioussonu-site-checkup' ); ?>" style="width: 100%; font-size: 12px;" autocomplete="off" />
						<p id="genisich-osv-masked-status" style="margin: 4px 0 0 0; font-size: 11px; color: var(--genisich-text-muted);"></p>
					</div>
				</div>

				<!-- NVD (National Vulnerability Database) -->
				<div style="margin-bottom: 14px; padding: 12px; background: var(--genisich-bg); border: 1px solid var(--genisich-border); border-radius: 6px;">
					<label style="display: flex; align-items: flex-start; gap: 8px; font-size: 12px; font-weight: 500; cursor: pointer; margin-bottom: 8px;">
						<input type="checkbox" id="genisich-setting-nvd-optin" style="margin-top: 2px;" />
						<span>
							<strong><?php esc_html_e( 'NVD (National Vulnerability Database - NIST)', 'genioussonu-site-checkup' ); ?></strong><br />
							<span style="font-weight: 400; color: var(--genisich-text-secondary); font-size: 11px;">
								<?php esc_html_e( 'Query NIST NVD 2.0 API (services.nvd.nist.gov) for authoritative CVE records and CVSS severity metrics.', 'genioussonu-site-checkup' ); ?>
							</span>
						</span>
					</label>
					<div class="genisich-input-group" style="margin-top: 8px; padding-left: 24px;">
						<label for="genisich-setting-nvd-key" style="display: block; font-size: 11px; font-weight: 500; margin-bottom: 4px; color: var(--genisich-text-secondary);">
							<?php esc_html_e( 'NVD API Key (Recommended for higher rate limits)', 'genioussonu-site-checkup' ); ?>
						</label>
						<input type="password" id="genisich-setting-nvd-key" class="genisich-input" placeholder="<?php esc_attr_e( 'Paste NIST NVD 2.0 API key (stored encrypted with HKDF)', 'genioussonu-site-checkup' ); ?>" style="width: 100%; font-size: 12px;" autocomplete="off" />
						<p id="genisich-nvd-masked-status" style="margin: 4px 0 0 0; font-size: 11px; color: var(--genisich-text-muted);"></p>
					</div>
				</div>

				<!-- CISA KEV (Known Exploited Vulnerabilities) -->
				<div style="margin-bottom: 14px; padding: 12px; background: var(--genisich-bg); border: 1px solid var(--genisich-border); border-radius: 6px;">
					<label style="display: flex; align-items: flex-start; gap: 8px; font-size: 12px; font-weight: 500; cursor: pointer; margin-bottom: 8px;">
						<input type="checkbox" id="genisich-setting-cisa-kev-optin" style="margin-top: 2px;" />
						<span>
							<strong><?php esc_html_e( 'CISA KEV Catalog (Actively Exploited in the Wild)', 'genioussonu-site-checkup' ); ?></strong><br />
							<span style="font-weight: 400; color: var(--genisich-text-secondary); font-size: 11px;">
								<?php esc_html_e( 'Cross-reference detected CVEs against the CISA Known Exploited Vulnerabilities catalog (cisa.gov) to highlight critical weaponized threats.', 'genioussonu-site-checkup' ); ?>
							</span>
						</span>
					</label>
					<div class="genisich-input-group" style="margin-top: 8px; padding-left: 24px;">
						<label for="genisich-setting-cisa-kev-key" style="display: block; font-size: 11px; font-weight: 500; margin-bottom: 4px; color: var(--genisich-text-secondary);">
							<?php esc_html_e( 'CISA Access / Proxy Token (Optional, stored encrypted)', 'genioussonu-site-checkup' ); ?>
						</label>
						<input type="password" id="genisich-setting-cisa-kev-key" class="genisich-input" placeholder="<?php esc_attr_e( 'Paste token or leave blank for default feed', 'genioussonu-site-checkup' ); ?>" style="width: 100%; font-size: 12px;" autocomplete="off" />
						<p id="genisich-cisa-kev-masked-status" style="margin: 4px 0 0 0; font-size: 11px; color: var(--genisich-text-muted);"></p>
					</div>
				</div>

				<!-- WPScan Vulnerability Database -->
				<div style="margin-bottom: 14px; padding: 12px; background: var(--genisich-bg); border: 1px solid var(--genisich-border); border-radius: 6px;">
					<label style="display: flex; align-items: flex-start; gap: 8px; font-size: 12px; font-weight: 500; cursor: pointer; margin-bottom: 8px;">
						<input type="checkbox" id="genisich-setting-wpscan-optin" style="margin-top: 2px;" />
						<span>
							<strong><?php esc_html_e( 'WPScan Vulnerability Database API', 'genioussonu-site-checkup' ); ?></strong><br />
							<span style="font-weight: 400; color: var(--genisich-text-secondary); font-size: 11px;">
								<?php esc_html_e( 'Query Automattic WPScan database (wpscan.com/api/v3). Note: Per WPScan terms, vulnerability data from this source is strictly non-cached and never permanently stored.', 'genioussonu-site-checkup' ); ?>
							</span>
						</span>
					</label>
					<div class="genisich-input-group" style="margin-top: 8px; padding-left: 24px;">
						<label for="genisich-setting-wpscan-token" style="display: block; font-size: 11px; font-weight: 500; margin-bottom: 4px; color: var(--genisich-text-secondary);">
							<?php esc_html_e( 'WPScan API Token', 'genioussonu-site-checkup' ); ?>
						</label>
						<input type="password" id="genisich-setting-wpscan-token" class="genisich-input" placeholder="<?php esc_attr_e( 'Paste WPScan user API token (stored encrypted with HKDF)', 'genioussonu-site-checkup' ); ?>" style="width: 100%; font-size: 12px;" autocomplete="off" />
						<p id="genisich-wpscan-masked-status" style="margin: 4px 0 0 0; font-size: 11px; color: var(--genisich-text-muted);"></p>
					</div>
				</div>

				<!-- Patchstack API -->
				<div style="margin-bottom: 0; padding: 12px; background: var(--genisich-bg); border: 1px solid var(--genisich-border); border-radius: 6px;">
					<label style="display: flex; align-items: flex-start; gap: 8px; font-size: 12px; font-weight: 500; cursor: pointer; margin-bottom: 8px;">
						<input type="checkbox" id="genisich-setting-patchstack-optin" style="margin-top: 2px;" />
						<span>
							<strong><?php esc_html_e( 'Patchstack Vulnerability Intelligence API', 'genioussonu-site-checkup' ); ?></strong><br />
							<span style="font-weight: 400; color: var(--genisich-text-secondary); font-size: 11px;">
								<?php esc_html_e( 'Cross-reference plugins and themes against Patchstack database (patchstack.com/database/api/v2).', 'genioussonu-site-checkup' ); ?>
							</span>
						</span>
					</label>
					<div class="genisich-input-group" style="margin-top: 8px; padding-left: 24px;">
						<label for="genisich-setting-patchstack-key" style="display: block; font-size: 11px; font-weight: 500; margin-bottom: 4px; color: var(--genisich-text-secondary);">
							<?php esc_html_e( 'Patchstack API Token', 'genioussonu-site-checkup' ); ?>
						</label>
						<input type="password" id="genisich-setting-patchstack-key" class="genisich-input" placeholder="<?php esc_attr_e( 'Paste API key or leave blank for default check', 'genioussonu-site-checkup' ); ?>" style="width: 100%; font-size: 12px;" autocomplete="off" />
						<p id="genisich-patchstack-masked-status" style="margin: 4px 0 0 0; font-size: 11px; color: var(--genisich-text-muted);"></p>
					</div>
				</div>
			</div>

			<!-- Hosting Control Panel Bridge (Tier 1 Directives) -->
			<div class="genisich-form-section" style="margin-bottom: 20px; padding-top: 16px; border-top: 1px solid var(--genisich-border);">
				<h4 style="margin: 0 0 8px 0; font-size: 14px; font-weight: 600; color: var(--genisich-text-primary);">
					<?php esc_html_e( 'Hosting Control Panel Bridge (Nginx Tier 1)', 'genioussonu-site-checkup' ); ?>
				</h4>
				<p style="margin: 0 0 10px 0; font-size: 12px; color: var(--genisich-text-secondary);">
					<?php esc_html_e( 'For sites hosted on Nginx, connect your control panel API to apply security directives automatically. Credentials are encrypted at rest with HKDF + AES-256-GCM / libsodium.', 'genioussonu-site-checkup' ); ?>
				</p>
				<div id="genisich-panel-detection-info" style="margin-bottom: 10px; font-size: 12px; color: var(--genisich-text-secondary); padding: 8px 12px; background: var(--genisich-bg); border-radius: 6px; border: 1px solid var(--genisich-border); display: none;"></div>
				<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 10px;">
					<div>
						<label for="genisich-setting-panel-type" style="display: block; font-size: 12px; font-weight: 500; margin-bottom: 4px;">
							<?php esc_html_e( 'Control Panel Type', 'genioussonu-site-checkup' ); ?>
						</label>
						<select id="genisich-setting-panel-type" class="genisich-select" style="width: 100%;">
							<option value=""><?php esc_html_e( 'None / Not Applicable', 'genioussonu-site-checkup' ); ?></option>
							<option value="cpanel"><?php esc_html_e( 'cPanel (UAPI)', 'genioussonu-site-checkup' ); ?></option>
							<option value="plesk"><?php esc_html_e( 'Plesk (REST API)', 'genioussonu-site-checkup' ); ?></option>
							<option value="cloudpanel"><?php esc_html_e( 'CloudPanel (v2 API)', 'genioussonu-site-checkup' ); ?></option>
							<option value="runcloud"><?php esc_html_e( 'RunCloud (API)', 'genioussonu-site-checkup' ); ?></option>
							<option value="cyberpanel"><?php esc_html_e( 'CyberPanel (REST API)', 'genioussonu-site-checkup' ); ?></option>
						</select>
					</div>
					<div>
						<label for="genisich-setting-panel-url" style="display: block; font-size: 12px; font-weight: 500; margin-bottom: 4px;">
							<?php esc_html_e( 'Panel URL / Port', 'genioussonu-site-checkup' ); ?>
						</label>
						<input type="url" id="genisich-setting-panel-url" class="genisich-input" placeholder="https://cp.server.com:8443" style="width: 100%;" />
					</div>
				</div>
				<div class="genisich-input-group" style="margin-bottom: 10px;">
					<label for="genisich-setting-panel-token" style="display: block; font-size: 12px; font-weight: 500; margin-bottom: 4px;">
						<?php esc_html_e( 'API Token / Secret Key', 'genioussonu-site-checkup' ); ?>
					</label>
					<input type="password" id="genisich-setting-panel-token" class="genisich-input" placeholder="<?php esc_attr_e( 'Paste panel API token (stored encrypted)', 'genioussonu-site-checkup' ); ?>" style="width: 100%;" autocomplete="off" />
					<p id="genisich-panel-masked-status" style="margin: 4px 0 0 0; font-size: 11px; color: var(--genisich-text-muted);"></p>
				</div>
				<div style="padding: 10px; background: var(--genisich-bg); border: 1px solid var(--genisich-border); border-radius: 6px;">
					<label style="display: flex; align-items: flex-start; gap: 8px; font-size: 12px; font-weight: 500; cursor: pointer;">
						<input type="checkbox" id="genisich-setting-panel-optin" style="margin-top: 2px;" />
						<span>
							<strong><?php esc_html_e( 'Authorize API Directive Application (Explicit Consent)', 'genioussonu-site-checkup' ); ?></strong><br />
							<span style="font-weight: 400; color: var(--genisich-text-secondary); font-size: 11px;">
								<?php esc_html_e( 'Per WordPress.org Guideline 7, authorizing this panel bridge allows GeniousSonu Site Checkup to transmit authenticated Nginx directive configurations to the specified control panel API endpoint. Token is never logged or exported.', 'genioussonu-site-checkup' ); ?>
							</span>
						</span>
					</label>
				</div>
			</div>

			<!-- Webhook Notification Settings -->
			<div class="genisich-form-section" style="margin-bottom: 20px; padding-top: 16px; border-top: 1px solid var(--genisich-border);">
				<h4 style="margin: 0 0 8px 0; font-size: 14px; font-weight: 600; color: var(--genisich-text-primary);">
					<?php esc_html_e( 'Security Alert Webhooks (Optional)', 'genioussonu-site-checkup' ); ?>
				</h4>
				<p style="margin: 0 0 10px 0; font-size: 12px; color: var(--genisich-text-secondary);">
					<?php esc_html_e( 'Forward real-time security alerts (rogue admin creation, login spikes, PHP uploads execution) to an external webhook endpoint (e.g. Slack, Discord, OpsGenie).', 'genioussonu-site-checkup' ); ?>
				</p>
				<div class="genisich-input-group" style="margin-bottom: 8px;">
					<label for="genisich-setting-webhook-url" style="display: block; font-size: 12px; font-weight: 500; margin-bottom: 4px;">
						<?php esc_html_e( 'Webhook Endpoint URL', 'genioussonu-site-checkup' ); ?>
					</label>
					<input type="url" id="genisich-setting-webhook-url" class="genisich-input" placeholder="https://hooks.slack.com/services/..." style="width: 100%;" />
				</div>
				<div style="padding: 10px; background: var(--genisich-bg); border: 1px solid var(--genisich-border); border-radius: 6px;">
					<label style="display: flex; align-items: flex-start; gap: 8px; font-size: 12px; font-weight: 500; cursor: pointer;">
						<input type="checkbox" id="genisich-setting-webhook-optin" style="margin-top: 2px;" />
						<span>
							<strong><?php esc_html_e( 'Allow outbound alert dispatch to this webhook (Explicit Consent)', 'genioussonu-site-checkup' ); ?></strong><br />
							<span style="font-weight: 400; color: var(--genisich-text-secondary); font-size: 11px;">
								<?php esc_html_e( 'Per WordPress.org Guideline 7, outbound notifications require explicit consent. When enabled, alerts send event summaries, timestamp, and site URL to the specified endpoint. Outbound requests are strictly filtered through SSRF guards to block internal/loopback addresses.', 'genioussonu-site-checkup' ); ?>
							</span>
						</span>
					</label>
				</div>
			</div>

			<!-- Emergency Incident Response Contact -->
			<div class="genisich-form-section" style="margin-bottom: 20px; padding-top: 16px; border-top: 1px solid var(--genisich-border);">
				<h4 style="margin: 0 0 8px 0; font-size: 14px; font-weight: 600; color: var(--genisich-text-primary);">
					<?php esc_html_e( 'Incident Response Emergency Contacts', 'genioussonu-site-checkup' ); ?>
				</h4>
				<p style="margin: 0 0 12px 0; font-size: 12px; color: var(--genisich-text-secondary);">
					<?php esc_html_e( 'Designate escalation contacts and protocols in the event of an after-hours breach or emergency lockout. Surfaced on client audit reports.', 'genioussonu-site-checkup' ); ?>
				</p>

				<div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px;">
					<div>
						<label for="genisich-setting-incident-name" style="display: block; font-size: 12px; font-weight: 500; margin-bottom: 4px;">
							<?php esc_html_e( 'Contact Person / Role', 'genioussonu-site-checkup' ); ?>
						</label>
						<input type="text" id="genisich-setting-incident-name" class="genisich-input" placeholder="e.g. Lead SecOps Engineer" style="width: 100%;" />
					</div>
					<div>
						<label for="genisich-setting-incident-email" style="display: block; font-size: 12px; font-weight: 500; margin-bottom: 4px;">
							<?php esc_html_e( 'Emergency Email', 'genioussonu-site-checkup' ); ?>
						</label>
						<input type="email" id="genisich-setting-incident-email" class="genisich-input" placeholder="e.g. security@clientsite.com" style="width: 100%;" />
					</div>
				</div>

				<div style="margin-bottom: 12px;">
					<label for="genisich-setting-incident-phone" style="display: block; font-size: 12px; font-weight: 500; margin-bottom: 4px;">
						<?php esc_html_e( 'Emergency Phone / Pager', 'genioussonu-site-checkup' ); ?>
					</label>
					<input type="text" id="genisich-setting-incident-phone" class="genisich-input" placeholder="e.g. +1 (555) 019-2831" style="width: 100%;" />
				</div>

				<div>
					<label for="genisich-setting-incident-notes" style="display: block; font-size: 12px; font-weight: 500; margin-bottom: 4px;">
						<?php esc_html_e( 'Incident Protocol & Vault Reference', 'genioussonu-site-checkup' ); ?>
					</label>
					<textarea id="genisich-setting-incident-notes" class="genisich-textarea" rows="2" placeholder="<?php esc_attr_e( 'e.g. Contact 24/7 hosting desk, access 1Password Emergency Vault for root credentials.', 'genioussonu-site-checkup' ); ?>" style="width: 100%;"></textarea>
				</div>
			</div>

			<!-- Destructive Action Safeguards -->
			<div class="genisich-form-section" style="margin-bottom: 20px; padding-top: 16px; border-top: 1px solid var(--genisich-border);">
				<h4 style="margin: 0 0 8px 0; font-size: 14px; font-weight: 600; color: var(--genisich-text-primary);">
					<?php esc_html_e( 'Destructive Action Safeguards', 'genioussonu-site-checkup' ); ?>
				</h4>
				<div style="padding: 12px; background: var(--genisich-bg); border: 1px solid var(--genisich-border); border-radius: 6px;">
					<label style="display: flex; align-items: flex-start; gap: 8px; font-size: 12px; font-weight: 500; cursor: pointer;">
						<input type="checkbox" id="genisich-setting-require-password-confirmation" style="margin-top: 2px;" />
						<span>
							<strong><?php esc_html_e( 'Require password confirmation for destructive actions', 'genioussonu-site-checkup' ); ?></strong><br />
							<span style="font-weight: 400; color: var(--genisich-text-secondary); font-size: 11px;">
								<?php esc_html_e( 'When enabled, prompts for your administrative password and single-use re-authentication token before applying or rolling back high-impact tasks (e.g. database cleanup, credential revocation, URL renames). Default is OFF.', 'genioussonu-site-checkup' ); ?>
							</span>
						</span>
					</label>
				</div>
			</div>

			<!-- Agency Customization -->
			<div class="genisich-form-section" style="padding-top: 16px; border-top: 1px solid var(--genisich-border);">
				<div style="margin-bottom: 8px;">
					<label for="genisich-setting-agency-name" style="display: block; font-size: 12px; font-weight: 500; margin-bottom: 4px;">
						<?php esc_html_e( 'Agency / Preparer Name (Client Reports)', 'genioussonu-site-checkup' ); ?>
					</label>
					<input type="text" id="genisich-setting-agency-name" class="genisich-input" placeholder="e.g. Acme Security Services" style="width: 100%;" />
				</div>
			</div>
		</div>

		<div class="genisich-modal-footer" style="display: flex; justify-content: space-between; align-items: center;">
			<span id="genisich-settings-save-status" style="font-size: 12px; color: var(--genisich-text-secondary);"></span>
			<div style="display: flex; gap: 8px;">
				<button type="button" class="genisich-btn genisich-btn-secondary" id="genisich-btn-cancel-settings">
					<?php esc_html_e( 'Cancel', 'genioussonu-site-checkup' ); ?>
				</button>
				<button type="button" class="genisich-btn genisich-btn-primary" id="genisich-btn-save-settings">
					<span class="dashicons dashicons-saved"></span> <?php esc_html_e( 'Save Settings', 'genioussonu-site-checkup' ); ?>
				</button>
			</div>
		</div>
	</div>
</div>
