=== Site Checkup ===
Contributors: genioussonu
Tags: security, hardening, clear cache, vulnerability scanner, login security
Requires at least: 5.8
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.8.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Security hardening checklist, vulnerability scanner, and site audit for WordPress, with safe one-click fixes and client-ready reports.

== Description ==

Site Checkup is a security hardening and audit plugin for WordPress. It scans the site against 65 checks, applies verified and reversible fixes, and generates client-ready reports.

It is designed to sit next to your firewall and backup plugin, not to replace them. No changes are made until a fix is applied. Every server file change is displayed before it is written, verified on the live site and rolled back automatically on failure. All fixes can be undone except security key rotation. Known compatibility effects are listed for each fix.

= What it checks =

* **Site condition:** PHP, WordPress and server versions, new or changed administrator accounts, predictable administrator usernames, autoloaded options, must-use plugins, file permissions (including a strict baseline for wp-config.php), dangerous PHP functions, the database prefix, exposed backups and .env files, REST API routes without permission checks, WP-Cron health, database bloat and serialized URLs before a migration.
* **Known vulnerabilities (opt-in):** installed plugins and themes are matched against the sources you enable. Patchstack and WPScan (with your own key) have the widest WordPress coverage. Without a key, NIST NVD matches published CVEs by their exact affected versions, the GitHub Advisory Database and OSV.dev cover plugins that are also published as Composer packages, WordPress.org flags closed plugins, and the CISA catalog marks CVEs that are being actively exploited.
* **Integrity:** WordPress core file checksums, plugins closed on WordPress.org, and executable PHP files in the uploads folder.

= What it can fix =

* Disable XML-RPC, block user enumeration, hide version strings, and stop file editing in wp-admin (DISALLOW_FILE_EDIT).
* Apply all recommended fixes in a single operation, with individual selection, verification and undo.
* Add security headers (X-Frame-Options, X-Content-Type-Options, Referrer-Policy, HSTS, an optional Content-Security-Policy in report-only mode), turn off directory listing, protect sensitive files and block PHP in uploads.
* Rotate the security salts in wp-config.php (saved API keys stay usable), and publish an RFC 9116 security.txt file.
* Login protection (disabled by default): progressive lockouts, a honeypot field, generic error messages and an optional custom login URL.

On Apache and LiteSpeed, fixes are written to clearly marked blocks in .htaccess and checked with a live request; if the site stops responding the change is rolled back automatically. On Nginx, Site Checkup shows copy-ready server snippets instead.

= Cache clearing =

* **Clear Cache in the admin bar**, on every wp-admin screen and on the front end, with the result of each layer. Clear everything, or only the page being viewed or edited.
* **WordPress and PHP:** expired transients, theme and pattern caches, the persistent object cache (Redis, Memcached) and OPcache. OPcache is cleared for this site only, not for other sites on the same server.
* **Cache plugins:** WP Rocket, LiteSpeed Cache, W3 Total Cache, WP Super Cache, WP Fastest Cache, WP-Optimize, Cache Enabler, Hummingbird, Breeze, SiteGround Speed Optimizer, NitroPack, Swift Performance, Powered Cache, Perfmatters, Super Page Cache, Autoptimize and Elementor files.
* **Hosts and servers:** Kinsta, WP Engine, Pantheon, Pagely, Savvii, WordPress VIP, SpinupWP, Nginx Helper, and Varnish or Nginx caches that accept purge requests.
* **Cloudflare:** optional, with your own API token.
* **Browsers:** clears the current browser without signing you out, and gives this site's CSS and JavaScript new addresses so visitors load the current files.
* Optional automatic clearing after updates and after plugin or theme changes.

Site Checkup clears caches. It does not add a page cache, and can be used with or without a caching plugin.

= Maintenance and reports =

* Optional daily scheduled scan with a list of new and resolved issues.
* Optional site activity logging for plugin, theme, user and configuration changes, with CSV export.
* Notes and review reminders for manual tasks such as restore tests, renewals and access reviews.
* WP-CLI support: `wp site-checkup status` and `wp site-checkup clear-cache`.
* Session and application password reviews, an environment badge (production, staging, development) and a sanitized diagnostic snapshot for support tickets.
* A printable client report with the checks in place, open items and your incident contacts.
* Quiet by default: no emails, no wp-admin banners. Alert emails, a WordPress Dashboard widget and a Tools > Site Health result are available if you switch them on in Settings.
* A Site Checkup section in Site Health > Info for support requests.

== Third Party Services ==

Site Checkup only contacts outside services that you switch on in **Site Checkup > Settings**. Each one is off by default.

1. **WordPress.org (api.wordpress.org)**
   - Used for: core file checksums, plugin directory status (closed plugins) and plugin changelogs.
   - Data sent: your WordPress version and locale, and the slugs and versions of installed plugins. These requests use WordPress's standard request headers, which include your site address (as WordPress's own update checks do).
   - Privacy policy: https://wordpress.org/about/privacy/

2. **Patchstack (patchstack.com)**
   - Used for: known vulnerabilities in installed plugins and themes. Requires your own API key.
   - Data sent: plugin and theme slugs and versions, and your API key.
   - Privacy policy: https://patchstack.com/privacy-policy/ - Terms: https://patchstack.com/terms-and-conditions/

3. **WPScan (wpscan.com)**
   - Used for: the WPScan WordPress vulnerability database. Requires your own API token. Results are never stored, as required by the WPScan terms.
   - Data sent: plugin and theme slugs and versions, and your API token.
   - Privacy policy: https://automattic.com/privacy/ - Terms: https://wpscan.com/terms/

4. **GitHub Advisory Database (api.github.com)**
   - Used for: security advisories for plugins that are also published as Composer packages. A token is optional.
   - Data sent: the Composer package names of installed plugins, and your token if you set one.
   - Privacy statement: https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement - Terms: https://docs.github.com/en/site-policy/github-terms/github-terms-of-service

5. **NIST National Vulnerability Database (services.nvd.nist.gov)**
   - Used for: published CVEs for WordPress plugins and themes, with their affected versions and CVSS scores. An API key is optional.
   - Data sent: plugin and theme slugs, and your API key if you set one. Your installed versions are compared on your own site.
   - Privacy policy: https://www.nist.gov/privacy-policy

6. **OSV.dev (api.osv.dev)**
   - Used for: vulnerability ranges for plugins that are also published as Composer packages.
   - Data sent: the Composer package names of installed plugins and their versions.
   - Privacy policy: https://policies.google.com/privacy - Terms: https://osv.dev/faq

7. **CISA Known Exploited Vulnerabilities catalog (www.cisa.gov)**
   - Used for: flagging CVEs that are actively exploited.
   - Data sent: nothing about your site; the public catalog is downloaded.
   - Privacy policy: https://www.cisa.gov/privacy-policy

8. **Cloudflare (api.cloudflare.com)**
   - Used for: clearing the Cloudflare cache when you select Clear Cache, or automatically if you enable that. Requires your own API token.
   - Data sent: your Zone ID and API token and, when a single page is cleared, the address of that page.
   - Privacy policy: https://www.cloudflare.com/privacypolicy/ - Terms: https://www.cloudflare.com/terms/

9. **Your own alert webhook (optional)**
   - Used for: sending security alerts (repeated login attacks, changed core files, PHP files in uploads) to an address you choose, such as Slack or Discord.
   - Data sent: your site's name and address, the event type, time and a sanitized message. Passwords, salts and tokens are never included.

Requests to services 2 to 7 never include your site's address, and no request includes visitor data or user credentials.

== Source Code ==

All JavaScript and CSS in this plugin is shipped as readable, unminified source. Nothing is compiled or bundled, so the code in the plugin is the source code.

The interface uses the Mona Sans font by GitHub (https://github.com/github/mona-sans), included under the SIL Open Font License 1.1. It is loaded from your own site, never from an outside server.

== Installation ==

1. In your dashboard go to **Plugins > Add New**, search for "Site Checkup", then install and activate it. You can also upload the zip under **Plugins > Add New > Upload Plugin**.
2. Open **Site Checkup** in the admin menu.
3. Review open issues on the Overview. Scans are read-only.
4. Select **Apply recommended fixes**, or open **Security Checks** to manage individual fixes.
5. Optional: configure integrations, scheduled scans, notifications and report details under **Settings**.

== Frequently Asked Questions ==

= Does it replace a firewall? =
No. A firewall inspects live traffic. Site Checkup hardens your configuration, finds known weaknesses and keeps a record. Use both.

= What does it change on my server? =
Nothing until you apply a fix. Fixes write clearly marked blocks to .htaccess (Apache and LiteSpeed) or wp-config.php, and never touch WordPress core files. You can preview a change before it is written and undo it afterwards.

= How do I undo a change? =
Open the fix under **Security Checks** and select Undo or Disable. Security key rotation cannot be undone. Site Checkup only removes the block it wrote (marked "SiteCheckup-"), so the rest of your .htaccess and wp-config.php is left as it is.

= My server runs Nginx. What happens? =
Rules that need .htaccess are shown as copy-ready Nginx snippets for your server block, and Site Checkup verifies them with a live request once you have added them.

= I changed the login URL and can't log in. =
Add this line to wp-config.php using FTP, SSH or your host's file manager:
`define( 'GENISICH_DISABLE_LOGIN_RENAME', true );`
The default wp-login.php works again immediately.

= My site is behind Cloudflare or a load balancer. Will one attacker lock everyone out? =
Lockouts are counted per visitor IP address and username. Behind a reverse proxy every visitor can appear to come from the proxy's address, so tell Site Checkup which proxies to trust by adding this to wp-config.php (use your proxy's real addresses):
`define( 'GENISICH_TRUSTED_PROXIES', '203.0.113.10, 203.0.113.11' );`
Developers can also supply the list with the `genisich_trusted_proxies` filter.

= What does Clear Cache clear? =
Every cache found on the site, from the server to the browser: WordPress and PHP caches, the installed cache plugin, the host or server cache, Cloudflare if configured, and the current browser. The result lists each layer as Cleared, Requested, Failed, Setup required or Not available. Requested means that the provider accepted the request and applies it separately.

= Do I still need a caching plugin? =
Not for clearing caches. Site Checkup does not store pages, so keep your caching plugin or host cache if you use one for speed. Clear Cache works with both.

= Can it clear the browser cache of my visitors? =
No website can clear another person's browser remotely. After a clear, this site's CSS and JavaScript files get new addresses, so visitors load the current files on their next page view. Files referenced inside a stylesheet, such as fonts and background images, keep their address.

= Does clearing the cache sign out users or empty carts? =
Site Checkup keeps logins, cookies, saved data and transients that have not expired. With a persistent object cache such as Redis, clearing also removes transients stored there, as with any object cache flush. If several sites share one Redis database, set a key prefix and enable selective flush in your Redis plugin.

= How do I connect Cloudflare? =
In the Cloudflare dashboard, create an API token with the permission Zone > Cache Purge for your domain. Enter the token and the Zone ID under **Site Checkup > Settings > Cache**. The token is stored encrypted.

= Are my API keys and passwords stored safely? =
API keys are stored encrypted and are never shown again after saving. The audit log never records passwords, salts or keys, and failed logins only record usernames that belong to real accounts.

= What happens when I delete the plugin? =
Its database tables, settings, scheduled events and backup folder are removed. Hardening rules you applied to .htaccess or wp-config.php are left in place so your site is not silently weakened; remove those marked blocks by hand if you want them gone.

= Does it work on multisite? =
Settings and actions require an administrator who can manage options. Each site keeps its own checklist, and uninstalling cleans up every site in the network.

== Screenshots ==

1. Security overview with open issues, status by category and system information.
2. Recommended fixes with a preview of every change.
3. Security checks with results, details and actions.
4. The printable client report.
5. Clear Cache in the admin bar with the result of each cache layer.

== Upgrade Notice ==

= 1.8.0 =
Adds Clear Cache to the admin bar for WordPress, PHP, cache plugin, server, Cloudflare and browser caches. No caches are cleared and no settings change until you use it.

= 1.7.0 =
Redesigned interface, single-step application of recommended fixes, optional scheduled scans and activity logging, and fewer false positives. Settings, applied fixes and logs are retained.

= 1.6.3 =
Fixes PHP warnings that could appear at the top of every page after using a wp-config.php fix. If you see them, update and click Undo on that fix.

= 1.6.2 =
Site Checkup is now quiet by default: it no longer emails the site administration address or shows banners in wp-admin, and harmless empty index.php files are no longer reported.

= 1.6.1 =
Security release: hardens the webhook address check against IPv6 forms of private addresses and stops floods of CSP reports from hiding real ones. Update as soon as possible.

= 1.6.0 =
Adds a Site Checkup widget to the WordPress Dashboard and shows Site Checkup's results in Tools > Site Health.

= 1.5.3 =
Security release: fixes two ways around the custom login URL and limits Site Checkup to super admins on multisite. Also fixes manual checklist items, notes and reminders not being kept, and single-session logout. Update as soon as possible.

= 1.5.1 =
Fixes vulnerability detection without a Patchstack or WPScan key, Undo after salt rotation, turning the custom login URL off, and many dashboard issues on phones, tablets and with a keyboard.

= 1.5.0 =
The dashboard can now be translated, loads faster, and several checks are more accurate. Database cleanup now keeps the newest five revisions of every post.

= 1.4.1 =
Security release: protected dashboard actions now always require their security token, and the self-check signature can no longer be replayed. Update as soon as possible.

= 1.4.0 =
Site Checkup has a new name and a redesigned, mobile-friendly dashboard, plus many reliability fixes. Your settings and history are kept.

= 1.3.5 =
Security release: login lockouts are now enforced, the custom login URL works again, and API keys are always stored encrypted. Update as soon as possible.

== Changelog ==

= 1.8.0 =
* New: Clear Cache in the admin bar, on every wp-admin screen and on the front end, with the result of each cache layer.
* New: clears WordPress caches, persistent object caches, OPcache, 17 cache and optimization plugins, 8 hosting and server integrations, and Varnish or Nginx caches that accept purge requests.
* New: clear only the page being viewed or edited.
* New: clears the current browser without signing out, and gives this site's CSS and JavaScript new addresses so visitors load the current files.
* New: optional Cloudflare integration using an API token limited to cache purge.
* New: optional automatic clearing after updates and after plugin or theme changes.
* New: WP-CLI command "wp site-checkup clear-cache" with --url-path and --format options.
* New: cache clears are recorded in the Activity Log.
* Fixed: the environment label in the admin bar was displayed without spacing.

= 1.7.0 =
* New: redesigned interface with a security overview, status by category, searchable checks and full keyboard and mobile support.
* New: apply recommended fixes in a single operation. Each change is displayed beforehand, applied sequentially, verified individually and rolled back automatically on failure.
* New: compatibility notes for fixes that may affect other functionality, including detection of Wordfence, Solid Security and All-In-One Security.
* New: optional daily scheduled scan with a list of new and resolved issues.
* New: optional site activity logging for plugin, theme, user and configuration changes and administrator logins, with CSV export.
* New: checks for predictable administrator usernames, and a Referrer-Policy header fix.
* New: WP-CLI command "wp site-checkup status" with --problems and --format options.
* Changed: login rate limiting is now disabled by default on new installations. It was previously active immediately after installation. Existing installations keep their current behavior.
* Changed: informational results, host-level settings and checks that do not apply to the site are no longer reported as issues.
* Changed: fixed-interval password rotation is no longer recommended, in line with current NIST guidance.
* Changed: redesigned client report with descriptive check names instead of internal identifiers.
* Fixed: the query string filtering preview displayed only one of the four rule blocks.
* Fixed: a .htaccess change that caused the homepage to return a 4xx error was not rolled back.
* Fixed: a failed rollback of .htaccess was reported as successful.
* Fixed: the public information disclosure check reported a passed result when the site could not be reached.
* Fixed: a failed undo operation was displayed as completed.
* Fixed: robots.txt rules for individual crawlers were reported as blocking all search engines.
* Fixed: domains containing words such as "test" or "dev" were identified as staging sites.
* Fixed: the debug output check reported an issue when WP_DEBUG was disabled.
* Fixed: a login form submission blocked by the honeypot field returned an empty page.
* Fixed: the closed plugins check could exceed the PHP time limit on sites with many plugins.
* Fixed: Nginx rules are now validated in place and verified after the reload, and reload failures are reported.
* Fixed: modified administrator usernames are detected, and log retention accounts for the site time zone.

= 1.6.3 =
* Fixed: "Disable Front-End Debug Output" and "Disable Theme & Plugin Editor" could make PHP print "Constant already defined" warnings at the top of every page when wp-config.php already contained the same setting. A setting the site already has is never added again.
* Fixed: Undo for these two fixes always removes the line Site Checkup added, also on sites affected by the problem above.
* Fixed: wp-config.php is left unchanged when its layout is not recognised or when the result would not be valid PHP.
* Fixed: every change to .htaccess or wp-config.php is now shown for review before it is applied, as this page always said. Before, "Run" applied it at once.
* Fixed: replacing the security salts, which logs out every user, now explains this and asks first.
* Fixed: Undo is also offered for fixes marked "Applied, Not Verified".
* Fixed: after a wp-config.php change the site is tested, and the file is put back if the site answers with a server error.
* Fixed: Undo restores .htaccess exactly; it used to leave or remove blank lines around the block.
* Fixed: "Block PHP execution in uploads" no longer refuses because of harmless empty index.php files.
* Fixed: with a custom login URL, visitors who opened /wp-admin/ could see a PHP deprecation message. They now get a plain "not found" page.
* Fixed: "Check Now" on a fix that is not applied no longer marks it as "Applied, Not Verified".
* Fixed: guides are no longer recorded as failed, and the changelog check no longer mentions the removed weekly digest.
* Changed: marker blocks in .htaccess and wp-config.php are now named "SiteCheckup-". Blocks written by earlier versions still work and can still be undone.
* Changed: plugin links point to WEFIK and WordPress.org; the previous author link no longer worked.

= 1.6.2 =
* Fixed: security alerts were emailed to the site administration address without anyone asking for them. No email is sent now unless you enter an address in Settings > Security alerts. An address you already entered there keeps working.
* Fixed: harmless index.php files that plugins such as Imagify place in uploads folders (empty, or only a comment) were reported as executable scripts. Files with real code are still found.
* Fixed: the "Site Checkup Alert" reminder banner no longer appears across wp-admin. Due reminders are shown inside Site Checkup only.
* Fixed: the weekly email about available plugin and theme updates is removed. The list is still in the dashboard.
* Fixed: the environment badge appears in the admin bar only after you choose an environment in Settings, instead of showing a red "Production ?" on every site.
* Changed: the WordPress Dashboard widget and the Site Health result are now off by default, so clients who share wp-admin do not see security findings without context. Switch them on in Settings > Visibility.
* Changed: calmer, factual wording for file check results.

= 1.6.1 =
* Security: the outbound request guard (alert webhooks) now also refuses IPv6 addresses that carry a private IPv4 address, such as NAT64 (64:ff9b::/96), 6to4 (2002::/16), IPv4-compatible and Teredo addresses, so a webhook cannot reach the server itself or the cloud metadata address through them.
* Security: Content-Security-Policy reports, which anyone can send, can no longer push real reports out of the list. Only reports about this site's own pages are kept, a repeated report raises a count ("Seen 5 times") instead of adding a row, and at most 30 new kinds of report are added per hour.
* Fixed: CSP reports showed the browser keywords "inline" and "eval" as web addresses (http://inline).

= 1.6.0 =
* New: a Site Checkup widget on the WordPress Dashboard shows how many checks are done, which checks found a problem (each links straight to that check) and how many hardening steps are left. It reads the results of the last checkup, so it never slows the Dashboard down.
* New: Tools > Site Health shows a Site Checkup result. It is critical for findings such as a known vulnerability or an unknown administrator account, and recommended for other findings. Results older than a day are refreshed when an administrator opens Site Health.
* New: Site Health > Info has a Site Checkup section (also included in "Copy site info") with the version, checks done, checks that found a problem and the time of the last checkup. The custom login address is never shown.
* New: a link with ?task= followed by a check's ID opens the dashboard filtered to that check.

= 1.5.3 =
* Security: with a custom login URL, the standard login page could still be opened with an encoded address (such as /wp-login%2ephp), and visiting /wp-admin with an encoded or dot-segment address revealed the custom login URL. Both now return "Not found".
* Security: on multisite networks, only super admins can use Site Checkup, because its fixes change wp-config.php and .htaccess, which every site shares.
* Fixed: manual checklist items, notes, reminders and "last checked" dates were not shown again after a page reload, and the client report never listed manual items as done.
* Fixed: terminating a single login session did nothing, and your own session was not marked as the current one.
* Fixed: a reminder could not be removed once set. Editing notes now offers to keep the current reminder.
* Fixed: changing the login URL failed after entering your password; confirming a backup now runs the fix you clicked; the Run button in the details panel no longer stays spinning.
* Fixed: Cancel or Escape in a confirmation closed the list underneath it, and keyboard focus could leave the dialog.
* Fixed: failed actions (sessions, backup confirmation, baseline update) were reported as successful.
* Fixed: deleting readme.html or license.txt, as the fingerprint check recommends, made the core integrity check fail and send an alert every day.
* Fixed: the query-string firewall could report success with some rule groups missing; it now reports which ones failed.
* Fixed: undoing "Disable Front-End Debug Output" kept showing it as applied for up to 12 hours.
* Fixed: security.txt now needs renewing before it expires, as RFC 9116 requires.
* Fixed: on a host that blocks requests to itself, the dashboard no longer waits for every live check to time out.
* Fixed: the autoload check now sees options stored with the WordPress 6.6+ autoload values; the table prefix check uses the network prefix on multisite.
* Fixed: old .htaccess backups are pruned (the newest 20 are kept), copy buttons work on sites without HTTPS, and more of the dashboard can be translated.
* Changed: serialized URLs in the database are normal and no longer shown as a problem; the check now explains how to migrate safely.

= 1.5.2 =
* Changed: Site Checkup is now published by WEFIK (https://www.wefik.world/). Nothing else changes: your settings, history and the plugin's behaviour stay the same.

= 1.5.1 =
* Fix: Known vulnerabilities are found without a Patchstack or WPScan key. NIST NVD lookups now use the plugin's CPE record and its exact affected versions (for example, Contact Form 7 5.3.1 is flagged for CVE-2020-35489, fixed in 5.3.2), instead of loose keyword matches. OSV.dev and the GitHub Advisory Database are queried by Composer package name, and the result message no longer refers to a setting that does not exist.
* Fix: Undo works for fixes applied before a salt rotation. Undo snapshots are signed with the site's salts and are now re-signed when Site Checkup rotates them.
* Fix: "Revert to Default" for the custom login URL works. It previously failed with a server error, so the custom URL could only be removed through wp-config.php.
* Fix: Right after a fix is undone (or applied), its status reflects the site immediately instead of a live check cached up to 30 seconds earlier.
* Fix: Revoking an application password and cleaning up the database ask for your password even when password confirmation is off, as the server requires. Both actions previously failed. A password prompt opened over another dialog now appears on top instead of hidden behind it.
* Fix: The REST API audit no longer reports WordPress core's /batch/v1 and /wp/v2/users/me routes or Site Checkup's CSP report endpoint as high risk: each checks access itself or is public by design. Core routes are labelled WordPress Core.
* Fix: The "To do" and "Found a problem" status filters return checks again, and the overview's "Needs your attention" list shows every check that found something (with a "Show all" link), not only failed ones. The client report groups these the same way.
* Fix: The diagnostic snapshot's WordPress section shows its values again instead of PHP warnings.
* Improved: The dashboard fits every screen without sideways scrolling: the audit log and REST tables scroll inside their own box, the checklist table fits tablets, and the login URL field, filters and row menus fit phones. The floating "Run read-only checks" bar appears only once the section's own button has scrolled away, and is a single compact row on phones.
* Improved: Accessibility: every control has a name, status text meets WCAG AA contrast, touch targets are at least 24 px, and scrollable tables can be reached with the keyboard.
* Changed: Security Tools descriptions now say exactly what each tool does (for example, the application passwords tool lists and revokes passwords; it does not restrict who can create them).

= 1.5.0 =
* New: The whole dashboard can be translated. Its JavaScript text now uses WordPress' translation system, so language packs from translate.wordpress.org cover every screen.
* New: An Alert email setting chooses where security alerts are emailed. Left empty, alerts go to the site administration email as before.
* Improved: The two-factor check counts administrators who have not set up two-factor login when Two-Factor or WP 2FA is used. For other two-factor plugins it says it cannot see who has enrolled instead of reporting the check as done.
* Improved: Slow checks (environment and SSL, REST API audit, database health, migration readiness) are kept for six hours and refreshed whenever you click Run, so the dashboard opens faster. Failed WordPress.org lookups are retried after 15 minutes instead of on every page load.
* Improved: Salt rotation is flagged again six months after the last rotation.
* Changed: "Disable Automatic Updates" is now "Pause Automatic Updates (Optional)". It no longer blocks WordPress security releases or translations, and leaving automatic updates on is no longer shown as an open task.
* Fix: Database cleanup keeps the newest five revisions of every post. It previously kept the newest 500 revisions across the whole site, so older posts could lose their entire history. Revisions are now deleted through WordPress so their metadata is removed too, and excess revisions are counted per post.
* Fix: Database cleanup refuses to run if its password or backup check is unavailable.
* Fix: Closed plugins are recognised from WordPress.org's own "closed" answer, and plugins whose lookup failed are reported as not checked instead of verified.
* Fix: A missing administrator baseline is reported for review instead of being re-created silently, which would have approved any administrator added in the meantime.
* Fix: Sensitive files in the webroot (.env, .git, SQL dumps, backups) are reported as exposed only when the web server actually serves them. Files the server refuses are listed as a lower-priority finding.
* Fix: When wp-config.php already sets a constant on its own line, the task now explains that this line takes priority instead of reporting a change that had no effect.
* Accessibility: Task action menus are announced as menus, open with Enter, move with the arrow keys and close with Escape back to their button. Closing dialogs that were opened on top of each other returns focus to where you were.

= 1.4.1 =
Security release. All users should update.

* Security: Every action that changes your site (running, undoing or skipping a task, deleting or restoring a plugin, ending sessions, revoking application passwords, changing the login URL) now requires its own security token. Previously a request without the token was accepted on the strength of the general REST check alone.
* Security: The signed header Site Checkup uses for its own verification requests can now be used only once. A captured header could previously be replayed for up to two minutes, for example to slip past login lockouts.
* Security: Alert webhooks are no longer sent when the server cannot pin the address that was checked (no cURL, or an HTTP proxy is configured), so a webhook address cannot be pointed at an internal service by changing its DNS between check and send.
* Fix: Verification now recognises the user list REST route as blocked when it has been removed for visitors (a 404 answer), instead of reporting user enumeration as still open.

= 1.4.0 =
The plugin is now called Site Checkup. Your settings, checklist history and audit log are kept.

* New: Redesigned dashboard that works on phones and tablets. Navigation becomes a scrollable tab strip, checklists become cards instead of sideways-scrolling tables, and overlays no longer hide under the admin bar.
* New: One Settings screen with clear on/off switches for every outside service, including the previously missing WordPress.org switch that core checksums, closed-plugin detection and changelog checks depend on.
* New: The "Ask for my password before destructive actions" setting can now be turned on from the Settings screen.
* Improved: "Run read-only checks" now only runs checks that read your site. Fixes that change settings or files are applied one at a time.
* Improved: Saved API keys keep working after salt rotation (they are re-encrypted for the new salts).
* Improved: The client report no longer shows placeholder contacts, never prints administrator login names, and labels every status correctly.
* Improved: Firewall, bad-bot and uploads rules are placed above the WordPress rewrite block so they actually run, use Apache 2.4 syntax, ignore wp-admin, and no longer block ordinary searches containing words like "insert into".
* Improved: Uninstalling cleans up every site in a network and removes the plugin's backup folder. Hardening rules you applied stay in place.
* Fix: Verification no longer reports user enumeration as blocked on an unprotected site, and the WP_DEBUG_DISPLAY check now reads the real value.
* Fix: Plugins that are not hosted on WordPress.org (premium or custom) are no longer flagged as closed, and keyword-only NVD and OSV matches are shown as leads instead of confirmed vulnerabilities.
* Fix: The security.txt task no longer writes "Contact: 1" and never overwrites or deletes a security.txt you created yourself.
* Fix: The Login Throttling task now really switches login protection on and off.
* Fix: A manual backup confirmation is accepted even when a backup plugin is installed, and backup ages are calculated in UTC.
* Fix: The weekly changelog digest is scheduled on upgrade and removed on deactivation; reminders and rate limits use UTC.
* Fix: The uploads scan no longer stops at 2,000 files, checks every executable extension, and only ignores genuine directory-guard files.
* Fix: Duplicate cron detection no longer flags normal per-post events, the Audit Log menu opens the audit log, and the environment badge saves and only shows to administrators.
* Fix: Restoring a deleted plugin never overwrites an existing plugin folder.
* Removed: The hosting control panel bridge, which called an endpoint no control panel provides, and the OSV and CISA key fields, which those services never used.
* Privacy: Vulnerability lookups no longer send the site address in their User-Agent.
* Performance: Each check runs once per click instead of three times, and front-end requests read hardening status with one query.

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

Site Checkup is built and maintained by **[WEFIK](https://www.wefik.world/)**.
* Author Website: [https://www.wefik.world/](https://www.wefik.world/)
