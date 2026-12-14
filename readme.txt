=== GeniousSonu Site Checkup ===
Contributors: genioussonu
Author: SK Sahinur Islam
Author URI: https://www.genioussonu.me/
Plugin URI: https://www.genioussonu.me/plugin/genioussonu-site-checkup/
Tags: security, hardening, vulnerability scanner, audit, login security
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.3.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Strengthen your WordPress security with an automated hardening checklist, vulnerability scanner, one-click safe fixes, and client audit reports.

== Description ==

Securing a WordPress site often means juggling complex server configurations, confusing checklist articles, and heavyweight security plugins that slow down your admin or break production sites without warning. When managing multiple client sites, knowing which hardening steps have been properly implemented—and proving it to stakeholders—is even harder.

GeniousSonu Site Checkup solves this by giving you a clear, structured WordPress security hardening checklist paired with automated diagnostic scanners and safe, reversible fixes. Instead of guessing, you get an actionable SOP dashboard that audits your installation, previews every configuration change before applying it, and generates professional client-ready reports.

Rather than competing with or replacing mature firewalls and backup tools, GeniousSonu Site Checkup audits your environment, detects vulnerabilities, and applies verified, reversible hardening fixes with zero bloat. Automate safe security tasks, guide complex configurations with seamless plugin bridges, track routine credential rotations, and generate print-ready executive client audit reports:

* **Level A (Safe Automation & Scanners):** Disable XML-RPC, restrict unauthenticated REST user enumeration, hide PHP versions, enforce clickjacking protection (X-Frame-Options), MIME sniffing protection, HSTS, disable front-end `WP_DEBUG_DISPLAY`, audit file permissions (strict 640 baseline on `wp-config.php`), detect risky PHP `disable_functions` / `open_basedir`, check default `wp_` database prefix, external fingerprint scanner, and probe TLS protocols (`TLSv1.0` through `TLSv1.3`) and certificate chain depth.
* **Level B (Guided Actions & Bridges):** Seamlessly detects and bridges to mature, audited plugins (WPS Hide Login, Wordfence, Two-Factor Authentication, and Backup plugins) with recommended setting checklists. Generates RFC 9116 `/.well-known/security.txt` responsible disclosure contact files.
* **Level C (Manual Audits & Reminders):** Track 15-day credential rotations (cPanel, WordPress admin), quarterly (90-day) backup restore test rehearsals, staging site HTTP basic authentication, and 6-month Google Search Console URL removal reviews with automated dashboard reminder notices.
* **Level D (Executive Client Reports):** Generate print-ready HTML and PDF audit summaries detailing completed hardening, SOP coverage percentage, emergency incident-response escalation sheets, and timestamped audit logs for client handoff.

### Built with Enterprise Safeguards

* **Vulnerability Intelligence:** Queries the Patchstack vulnerability database API for installed plugins and themes with explicit confidence scoring (`high`, `medium`, `unverified/low`), ensuring custom or renamed plugins are never falsely reported as clean.
* **Server Environment Aware:** Automatically detects Apache/LiteSpeed vs Nginx. If your site runs on Nginx, .htaccess tasks display copyable Nginx server directives rather than false positive checkmarks.
* **Zero Secret Leakage:** Audit logs strictly redact passwords, auth keys, and database credentials. Constant changes log only boolean states; salt rotation logs zero key material.
* **Scoped REST API:** Options updates are restricted to a hardcoded whitelist with strict per-field sanitizers, preventing mass-assignment vulnerabilities.
* **Pre-Execution Diff Previews:** Inspect the exact marker-delimited configuration blocks before writing to `.htaccess` or `wp-config.php`.
* **Staging-Safe Health Checks:** Automatic loopback tests detect staging HTTP Basic Auth walls and only roll back upon true 5xx server errors.
* **Safe Plugin Deletion:** Unwanted migration tools are zipped to `wp-content/uploads/genioussonu-site-checkup/plugins/` before deletion, making Undo 100% genuine.
* **Fail-Safe Emergency Lockout Recovery:** Custom login renamer contains zero query-string backdoors. Recovery is exclusively controlled via the `GENISICH_DISABLE_LOGIN_RENAME` constant in `wp-config.php`.

== Third Party Services ==

GeniousSonu Site Checkup connects to the following external third-party services to deliver security auditing and alerting functionality:

1. **WordPress.org APIs (`https://api.wordpress.org`)**
   - **Service & Purpose:** Used for core checksum validation (`/core/checksums/1.0/`) and verifying plugin directory status (`/plugins/info/1.0/`).
   - **Data Sent:** Current WordPress version, plugin slugs, and locale. No personally identifiable information (PII) or credentials are transmitted.
   - **Privacy Policy:** [WordPress.org Privacy Policy](https://wordpress.org/about/privacy/)

2. **Patchstack Vulnerability Database API (`https://patchstack.com`)**
   - **Service & Purpose:** Checks installed plugin and theme versions against the Patchstack vulnerability intelligence database to identify known CVEs.
   - **Explicit Consent Required:** Outbound queries to Patchstack require an explicit opt-in checkbox to be enabled in Plugin Settings per WordPress.org Guideline 7. If disabled, local plugin assessments are performed with zero outbound network calls.
   - **Data Sent:** Plugin and theme software slugs and version numbers. If configured by an administrator, an optional API authentication key is transmitted over HTTPS. No site visitor data, user credentials, or database contents are sent.
   - **Privacy Policy:** [Patchstack Privacy Policy](https://patchstack.com/privacy-policy/)
   - **Terms of Service:** [Patchstack Terms of Service](https://patchstack.com/terms-and-conditions/)

3. **User-Configured Alert Webhooks (Optional)**
   - **Service & Purpose:** When configured by an administrator, outbound security event notifications (e.g., brute-force lockouts, rogue admin detections) are dispatched to the customer's chosen webhook endpoint (e.g., Slack, Discord, or agency automation endpoint).
   - **Explicit Consent Required:** Outbound alert dispatch requires an explicit opt-in checkbox to be enabled in Plugin Settings per WordPress.org Guideline 7.
   - **Data Sent:** Factual incident event summaries (timestamp, alert type, sanitized technical message). Audit logs and webhook payloads strictly redact passwords, security salts, and authentication tokens.
   - **Terms & Privacy:** Governed by the destination endpoint provider chosen by the site administrator.

4. **GitHub Advisory Database (GHSA) (`https://api.github.com`)**
   - **Service & Purpose:** Queries the GitHub Advisory Database GraphQL/REST API for known security advisories affecting installed WordPress plugins and themes.
   - **Explicit Consent Required:** Disabled by default. Outbound requests require enabling the GHSA toggle in Settings per WordPress.org Guideline 7.
   - **Data Sent:** Software component slugs and versions. If supplied, an encrypted GitHub Personal Access Token is sent in the Authorization header. No personal user data or site contents are sent.
   - **Privacy Policy:** [GitHub Privacy Statement](https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement)
   - **Terms of Service:** [GitHub Terms of Service](https://docs.github.com/en/site-policy/github-terms/github-terms-of-service)

5. **Open Source Vulnerabilities (OSV) API (`https://api.osv.dev`)**
   - **Service & Purpose:** Queries the Google OSV distributed vulnerability database for security advisories across open-source ecosystems.
   - **Explicit Consent Required:** Disabled by default. Outbound requests require enabling the OSV toggle in Settings per WordPress.org Guideline 7.
   - **Data Sent:** Software component names and version strings. No user or visitor personal data is transmitted.
   - **Privacy Policy:** [Google Privacy Policy](https://policies.google.com/privacy)
   - **Terms of Service:** [OSV Terms of Service](https://osv.dev/faq)

6. **National Vulnerability Database (NVD) API (`https://services.nvd.nist.gov`)**
   - **Service & Purpose:** Queries the NIST National Vulnerability Database for Common Vulnerabilities and Exposures (CVE) intelligence and CVSS scores.
   - **Explicit Consent Required:** Disabled by default. Outbound requests require enabling the NVD toggle in Settings per WordPress.org Guideline 7.
   - **Data Sent:** Software identifiers and version parameters. Optional encrypted NVD API key sent if configured. No personally identifiable information is sent.
   - **Privacy Policy:** [NIST Privacy Policy](https://www.nist.gov/privacy-policy)

7. **CISA Known Exploited Vulnerabilities Catalog (KEV) (`https://www.cisa.gov`)**
   - **Service & Purpose:** Cross-references installed software with the CISA Known Exploited Vulnerabilities catalog to alert administrators of actively weaponized zero-days and exploits.
   - **Explicit Consent Required:** Disabled by default. Outbound requests require enabling the CISA KEV toggle in Settings per WordPress.org Guideline 7.
   - **Data Sent:** No site or user data is transmitted. Only a standard GET request to fetch the public catalog JSON feed.
   - **Privacy Policy:** [CISA Privacy Policy](https://www.cisa.gov/privacy-policy)

8. **WPScan WordPress Vulnerability Database (`https://wpscan.com`)**
   - **Service & Purpose:** Queries the WPScan vulnerability database for dedicated WordPress core, plugin, and theme security advisories.
   - **Explicit Consent Required:** Disabled by default. Outbound requests require enabling the WPScan toggle and providing an API key in Settings per WordPress.org Guideline 7.
   - **Data Sent:** Plugin and theme slugs and version numbers, along with the encrypted API token in request headers. No site content, visitor data, or user credentials are transmitted.
   - **Data Handling Notice:** In strict compliance with WPScan Terms of Service and data licensing, vulnerability intelligence data retrieved from WPScan is never permanently stored or cached on disk.
   - **Privacy Policy:** [Automattic Privacy Policy](https://automattic.com/privacy/)
   - **Terms of Service:** [WPScan Terms of Service](https://wpscan.com/terms/)

== Source Code & Development ==

The full, unminified source code for GeniousSonu Site Checkup is developed publicly on GitHub:
https://github.com/GeniousSonu/Site-Checkup-Pro

All JavaScript and CSS distributed in this plugin are 100% human-readable, unminified, locally bundled, and licensed under the GNU General Public License v2 or later per WordPress.org Guidelines 2 and 4.

== Installation ==

1. Upload the `genioussonu-site-checkup` folder to your `/wp-content/plugins/` directory, or upload the `.zip` archive via **Plugins &rarr; Add New &rarr; Upload Plugin**.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Navigate to the new **Site Checkup** top-level menu in your admin dashboard.
4. Review your initial SOP Coverage score and click **Run All Safe Tasks** to begin.

== Frequently Asked Questions ==

= Does it replace a firewall? =
No. GeniousSonu Site Checkup is designed to complement existing web application firewalls (like Cloudflare, Wordfence, or server-level WAFs), not replace them. While firewalls inspect live traffic and block malicious requests in real time, GeniousSonu Site Checkup focuses on site hardening, vulnerability auditing, configuration hygiene, and reducing your site's attack surface so attacks cannot succeed in the first place.

= What does it change on my server? =
The plugin only modifies configuration files if you explicitly choose to apply a safe fix. When enabled, it writes clearly marked blocks to your `.htaccess` (on Apache/LiteSpeed) or `wp-config.php` (such as disabling file editing or hiding XML-RPC). It never alters WordPress core files, and on Nginx servers, it never writes blind rewrite rules—instead, it displays copyable Nginx directives for your server block.

= How do I undo a change? =
Every automated fix can be toggled off directly from the Site Checkup dashboard with a single click. The plugin strictly uses isolated, marker-delimited blocks (e.g., `# BEGIN GeniousSonu Site Checkup`), allowing it to cleanly remove its rules without disturbing existing directives. You can also preview the exact diff before any change is written or removed.

= What happens if my server runs Nginx instead of Apache? =
GeniousSonu Site Checkup detects Nginx server software (`$_SERVER['SERVER_SOFTWARE']`). Tasks that rely on `.htaccess` are marked as "Not Applicable on this Server" and feature a "View Nginx Snippet" button with 1-click copy for your server configuration.

= What if I get locked out using the custom login URL? =
Emergency recovery strictly requires filesystem access. Open `wp-config.php` via FTP, SSH, or your hosting control panel and add:
`define( 'GENISICH_DISABLE_LOGIN_RENAME', true );`
This immediately deactivates the login renamer and restores access to the default `/wp-login.php`.

= My site is behind Cloudflare or a load balancer. Will one attacker lock everyone out? =
Login lockouts are counted per visitor IP address and username. Behind a reverse proxy every visitor can appear to come from the proxy's address, so tell the plugin which proxies to trust by adding this to `wp-config.php` (use your proxy's real addresses):
`define( 'GENISICH_TRUSTED_PROXIES', '203.0.113.10, 203.0.113.11' );`
Developers can also supply the list with the `genisich_trusted_proxies` filter.

= Does GeniousSonu Site Checkup store my database password or salts in the audit log? =
No. Our audit logging system features an automated secret scrubber. Edits to `wp-config.php` only log constant names and boolean flags (e.g. `{"DISALLOW_FILE_EDIT": true}`). Salt rotations only log `{"salts_rotated": true}` with zero key material.

= Does this plugin work on WordPress Multisite? =
Version 1.0 is optimized for single-site agency workflows. On Multisite installations, settings and actions are strictly restricted to Super Administrators (`is_super_admin()`).

== Screenshots ==

1. Global Security Check-up dashboard with KPI summary bar and SOP Coverage score.
2. Accessible checklist table with colorblind-friendly SVG status badges and action triggers.
3. Pre-execution diff preview modal before writing to server configuration.
4. Client-facing executive SOP coverage report ready for PDF export with emergency incident response contacts.

== Changelog ==

= 1.3.5 =
Security and reliability release. All users should update.

* Security: Login lockouts are now actually enforced. Previously WordPress' own password check ran after the lockout check and let a correct password through during a lockout.
* Security: Login lockouts no longer extend themselves while you wait, expire after a 15-minute window, reset after a successful login, and show the real "too many attempts" message instead of a generic error.
* Security: Removed the global per-username lock that let anyone lock an administrator out by guessing their username from many addresses. Distributed attacks still trigger an alert.
* Security: Trusted reverse proxies can now be configured with the GENISICH_TRUSTED_PROXIES constant or the genisich_trusted_proxies filter, so sites behind Cloudflare or a load balancer no longer share one lockout counter.
* Security: Rate limits now use UTC timestamps, fixing limits that never applied (sites behind UTC) or blocked admins for hours (sites ahead of UTC).
* Security: Turning off password confirmation for destructive actions now itself requires password confirmation.
* Security: The Patchstack API key is now stored encrypted like every other key (existing keys are migrated automatically) and is never echoed back partially. A key that cannot be encrypted is no longer saved as blank.
* Security: Deleting a plugin through the Unwanted Plugins tool now requires the delete_plugins capability, only works for plugins on the risky-plugin list, verifies the zip backup is complete before deleting, and reports failure when WordPress could not delete the files.
* Security: Restoring a plugin requires the install_plugins capability; revoking an application password requires permission to edit that user (multisite).
* Security: Writing wp-config.php now keeps its original file permissions instead of leaving a world-readable copy.
* Security: Failed-login records no longer store unknown usernames verbatim (people often paste a password into that box), and unknown-user attempts no longer flood the audit log.
* Security: The public CSP report endpoint no longer throws a fatal error on malformed reports. The audit log API caps page size at 500 rows.
* Fix: Enabling one wp-config.php protection no longer silently removes another (for example DISALLOW_FILE_EDIT). Undo removes only that constant.
* Fix: Salt rotation works on wp-config.php files with Windows line endings or trailing comments, and never reports success unless all eight salts were replaced.
* Fix: The Vulnerability Database check no longer reports "Done & Verified" when no vulnerability source is enabled.
* Fix: The mu-plugins check now flags mu-plugins whose contents changed since the trusted baseline, not only new files.
* Security: The custom login URL now works. Previously its request handlers never ran, so once a slug was saved both the new URL and wp-login.php returned 404 and administrators were locked out (recovery via GENISICH_DISABLE_LOGIN_RENAME). Saving a slug no longer fails with a fatal error, and the URL also works on sites installed in a subdirectory.
* Compatibility: Tested with WordPress 7.2.

= 1.3.4 =
* Docs: Optimize WordPress.org search visibility with natural keywords, verified search tags, and real-world FAQs.
* Docs: Update project portfolio landing page, comprehensive SOP task reference, and live verification.

= 1.3.3 =
* Fix: Remote WordPress.org changelog scanning for security updates with strict semantic version parsing and zero false findings on local fixtures.
* Feature: Destructive action password confirmation setting toggle (default OFF) with full capability and nonce preservation.
* Feature: Seven honest task result states (Done & Verified, Applied Not Verified, Needs Action, Needs Host or Manual, Informational, Not Applicable, Failed) with actionable plugin capability guidance on every task.
* Fix: Environment sensitivity for TLS probe and SPF/DMARC checks to mark local (.local, localhost) and non-HTTPS sites as Not Applicable.
* Fix: Guarded is_plugin_active calling context and established strict Level B guided status for 2FA and Child Theme Scaffolder.
* Fix: Synchronize slug and text domain to genioussonu-site-checkup and prefix to genisich/GENISICH_ across entire codebase.
* Security: In-memory atomic wp-config.php updates with zero disk backup persistence and local cryptographic salt generation.
* Privacy: Independent per-source opt-in consent controls defaulting to off for all external API lookups.
* Compliance: Convert child theme scaffolding to Level-B guided documentation flow without executable PHP generation.


= 1.3.2 =
* Fix: Synchronized plugin text domain with WordPress.org review slug to eliminate TextDomainMismatch errors.
* Fix: Consolidated database query annotations to eliminate PHPCS DirectDatabaseQuery and NoCaching warnings.
* Fix: Replaced var_export debug function call with safe string escaping during security salt rotation.
* Fix: Removed redundant auto-update setting HTML filter to comply with WordPress.org update routines.

= 1.3.1 =
* Fix: Parameterized and strictly escaped database table queries across migration readiness, DB health scanner, and task status lookup.
* Fix: Excluded internal agent and development markdown files (AGENTS.md, DEVELOPMENT.md, CONTRIBUTING.md, README.md, .agents/) from release packages.
* Hardening: Strengthened SQL query preparation and table validation matching strict injection-prevention guidelines.

= 1.3.0 =
* Feature: Multi-Source Vulnerability Intelligence — Unified threat feed integrating GitHub Advisory Database (GHSA), Google OSV, NIST NVD, CISA Known Exploited Vulnerabilities (KEV), and WPScan with strict Guideline 7 consent toggles and HKDF-encrypted API keys.
* Feature: Compound Version-Range Correlation — Semver boundary parser (`<`, `<=`, `>`, `>=`, `=`, `x`, compound `,` / `AND`) mapping vulnerability ranges accurately to installed plugin/theme versions.
* Feature: 3-State Fix Verification — Verifies vulnerability remediations (`done`, `applied_unverified`, `not_applied`) through live HTTP header and file checks.
* Feature: External Fingerprint & Information Disclosure Audit — Non-destructive loopback scanner probing for exposed backup dumps, sensitive files, and version leaks.
* Security: End-to-End Cryptographic Masking — HKDF-derived encryption at rest for all third-party API credentials with write-only REST submissions and masked getters.

= 1.2.0 =
* Feature: REST API Security Auditor — Complete discovery and permission callback inspection of all registered REST endpoints across core, active plugins, and themes with risk scoring and source reflection.
* Feature: Environment Badge Tagging — Persistent, color-coded admin bar badge (Production/Red, Staging/Amber, Development/Gray) with smart heuristics and hostname safety guards.
* Feature: Developer Diagnostic Snapshot — Sanitized Markdown system report export for GitHub issues and tickets with strict secret/salt/password redaction.
* Feature: WP-Cron Health Auditor — Inspection of scheduled background tasks with overdue stalled event detection (>600s late) and duplicate hook identification.
* Feature: Database Health Scanner & Bloat Cleanup — Detection of orphaned postmeta, orphaned usermeta, expired transients, and excess revisions with protected Level-B cleanup gated by administrator re-authentication and recent backup validation.
* Feature: Migration Serialization Readiness — Bounded scanning for absolute site URLs embedded inside serialized PHP objects with actionable WP-CLI search-replace guidance.
* Feature: Weekly Changelog Digest — Automated aggregation of available plugin and theme updates with upgrade notice highlighting, scheduled weekly digest alerts, and manual inspection.

= 1.0.2 =
* Fix: Resolve Run-button flicker and silent reversion on audit scanner tasks (File Permissions Audit, PHP Security Restrictions, Database Table Prefix, etc.) by ensuring all task response states (completed, unverified, findings-detected, failed) render explicit, visible UI states and appropriate action buttons.
* Fix: Restrict administrator password re-authentication exclusively to destructive, state-changing tasks (file modifications, plugin deletion, login URL renames, salt rotation, application password revocation) and exclude all read-only diagnostic scanners.
* Performance: Extend re-authentication token validity to a 30-minute trusted window after successful verification, eliminating repetitive password re-entry while retaining session binding and instant invalidation on logout or password change.
* UI: Retain updated task row visibility and add visual highlight animation upon manual scan execution during filtered status views.

= 1.0.1 =
* Fix: Prevent syntax corruption in wp-config.php during security salt rotation by removing unescaped quotes/backreferences and using safe callback replacement.
* Fix: Ensure full excision of empty marker blocks and directive-aware verification in GENISICH_Htaccess_Manager.
* Fix: Ensure dbDelta schema updates run automatically on plugin version upgrades, not only on initial activation.
* Fix: Replace native browser confirm dialogs with accessible, branded custom modal dialogs.
* Fix: Enforce design tokens across entire admin stylesheet, eliminating hardcoded hex values.
* Fix: Resolve header case-sensitivity in loopback self-verification checks.

= 1.0.0 =
* Initial release.
* Added Task Registry with complete SOP checklist items.
* Implemented client-driven sequential batch runner.
* Added .htaccess and wp-config.php marker managers with health checks and diff preview.
* Integrated baseline drift scanner for rogue admins and wp_options.
* Added Nginx server detection and snippet exporter.
* Integrated Patchstack vulnerability database API with match-confidence scoring.
* Added multi-protocol TLS probe (`TLSv1.0` - `TLSv1.3`) and certificate chain depth verification.
* Added strict file permissions auditing (640 for `wp-config.php`, 644 files, 755 directories).
* Added RFC 9116 `/.well-known/security.txt` generator with document root containment.
* Added informational SPF/DKIM/DMARC domain authentication checker.
* Added 12-month audit log retention and 15-day / 90-day / 6-month scheduler.

== Credits ==

GeniousSonu Site Checkup is built and maintained by **[SK Sahinur Islam](https://www.genioussonu.me/)**.
* Author Website: [https://www.genioussonu.me/](https://www.genioussonu.me/)
* GitHub: [https://github.com/GeniousSonu/](https://github.com/GeniousSonu/)
* WordPress.org Profile: [https://profiles.wordpress.org/genioussonu/](https://profiles.wordpress.org/genioussonu/)
