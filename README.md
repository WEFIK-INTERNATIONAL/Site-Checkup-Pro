# Site Checkup

[![License: GPL v2](https://img.shields.io/badge/License-GPL%20v2-blue.svg)](https://www.gnu.org/licenses/gpl-2.0.html)
[![WordPress](https://img.shields.io/badge/WordPress-5.8%2B-blue)](https://wordpress.org)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-purple)](https://php.net)
[![WordPress.org](https://img.shields.io/wordpress/plugin/v/genioussonu-site-checkup?label=WordPress.org&logo=wordpress&color=21759b)](https://wordpress.org/plugins/genioussonu-site-checkup/)

**Site Checkup** is a security hardening checklist and site audit for WordPress. It checks your site against a practical checklist, applies safe fixes with a preview and an undo, tracks recurring maintenance, and produces a client-ready report. It is built for agencies, maintainers and site owners, and is designed to work alongside your firewall and backup plugins rather than replace them.

- WordPress.org: <https://wordpress.org/plugins/genioussonu-site-checkup/>
- Homepage and docs: <https://www.genioussonu.me/plugin/genioussonu-site-checkup/>

## What it does

- **Read-only checks** – environment, administrator accounts, file permissions, exposed files, database health, cron, REST API exposure, core file checksums and executable files in uploads.
- **One-click fixes with undo** – XML-RPC, user enumeration, security headers, directory listing, sensitive files, `DISALLOW_FILE_EDIT`, `WP_DEBUG_DISPLAY`, salt rotation, `security.txt`. Every server-file change is previewed, health-checked and rolled back automatically if the site stops responding.
- **Login protection** – progressive lockouts per IP and username, a honeypot, generic error messages and an optional custom login URL with a `wp-config.php` recovery switch.
- **Vulnerability lookups (opt-in)** – WordPress.org, Patchstack, WPScan, GitHub Advisory Database, NVD, OSV.dev and CISA KEV. Every outside service is off until you enable it.
- **Maintenance reminders** – password rotations, backup restore tests and Search Console reviews.
- **Client report** – a printable summary with your incident contacts.
- **Dashboard and Site Health** – a widget on the WordPress Dashboard, a result in Tools > Site Health, and a section in Site Health > Info.

Nginx sites get copy-ready server snippets instead of `.htaccess` writes.

## Installation

Install from **Plugins → Add New** by searching for “Site Checkup”, or upload the zip from the [latest release](https://wordpress.org/plugins/genioussonu-site-checkup/) and activate it. Then open **Site Checkup** in the admin menu.

### Locked out after changing the login URL?

Add this line to `wp-config.php` to switch the custom login URL off:

```php
define( 'GENISICH_DISABLE_LOGIN_RENAME', true );
```

### Behind Cloudflare or a load balancer?

Tell the plugin which proxy addresses may set `X-Forwarded-For`, so lockouts are counted per visitor:

```php
define( 'GENISICH_TRUSTED_PROXIES', '203.0.113.10, 203.0.113.11' );
```

## Development

See [DEVELOPMENT.md](DEVELOPMENT.md) for the local workflow and [RELEASING.md](RELEASING.md) for the release process. Before every release:

```bash
php tests/test-suite.php
python3 tests/validate_codebase.py
bin/precheck
```

The plugin's slug, text domain (`genioussonu-site-checkup`), PHP prefix (`GENISICH_` / `genisich_`) and REST namespace keep their original names so existing installs upgrade without losing data.

## Security

Please report vulnerabilities privately to `security@genioussonu.me` rather than opening a public issue.

## License

GPL v2 or later. See [LICENSE](LICENSE). Developed by [WEFIK](https://sitecheckup.wefik.world/).
