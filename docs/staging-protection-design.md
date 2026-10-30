# Staging Protection Architecture & Design Specification

This document details the architectural design for the **Staging Protection** subsystem within `genioussonu-site-checkup`. It implements the office staging-exclusion standard operating procedure (SOP) to prevent search engine indexing, crawler discovery, and unauthenticated public exposure of pre-production environments without interfering with production or existing features.

---

## 1. Core Principles & Safety Invariants

1. **Production Safety Invariant**: Zero blocking hooks, header filters, or redirect gates register when the environment is `'production'` or when `genisich_staging_enabled` is false.
2. **Dynamic Task Registration**: The `staging_protection` section and its tasks are registered in `GENISICH_Task_Registry` **only when `genisich_staging_enabled` is true**. When disabled, the task registry output is byte-for-byte and task-for-task identical to the 64-task baseline.
3. **Exclusion from Core SOP Coverage & Client Report**: Staging tasks are strictly excluded from the standard 64-task SOP coverage calculation, KPI health scores, "Fix these first" queue, and the standard client report. Staging compliance is displayed as its own distinct status (`genisich_staging_compliance_status`).
4. **Always-Visible UI Card**: The dashboard features an always-visible "Staging Protection" overview card and navigation item. It explains the feature, indicates current environment readiness, displays the staging compliance status, and houses the master enable toggle with a confirmation modal.
5. **Exact Rollback & Option Integrity**: Any setting modified by the plugin (such as `blog_public`) preserves its original value in `applied_markers`. Switching the environment away from staging or disabling the feature restores prior settings and cleans up injected markers.
6. **Phase 6 Deferred**: Application-level HTTP Basic gate (`GENISICH_Staging_Gate`) is strictly deferred to Phase 6. Phase 1 through 5 focus on detection, headers, robots, sitemaps, server-auth detection, and verification.

---

## 2. Option Schema & State Management

All persistent state uses the plugin-owned `genisich_` prefix:

* **`genisich_staging_enabled`** (`bool`, default `false`):
  Master feature toggle for staging protection. Defaults strictly to OFF.
* **`genisich_staging_settings`** (`array`):
  * `protection_mode` (`string`): `'server_auth'` (server-level HTTP auth), `'plugin_gate'` (deferred Phase 6), or `'public_preview'` (open preview with headers/noindex; flagged as weaker). Default `'server_auth'`.
  * `hosting_provider` (`string`): Selected host (e.g. `'hostinger'`, `'cloudways'`, `'kinsta'`, `'wp_engine'`, `'cpanel'`, `'custom'`).
  * `responsible_person` (`string`): Name or contact of staging site owner / agency engineer.
  * `schedule` (`string`): `'daily'` or `'weekly'` automated re-verification schedule. Default `'daily'`.
  * `alert_preferences` (`array`): Notification toggles (e.g. `['email' => true, 'webhook' => false]`).
  * `applied_markers` (`array`): Tracks plugin modifications to enable 100% genuine rollback:
    * `previous_blog_public` (`int|null`): Stored integer value of WordPress `blog_public` prior to plugin intervention.
    * `applied_robots_filter` (`bool`): Whether virtual `robots_txt` filter was engaged.
    * `applied_robots_header` (`bool`): Whether `X-Robots-Tag` header injection was engaged.
    * `applied_noindex_filter` (`bool`): Whether `wp_robots` filter was engaged.
    * `applied_sitemap_filter` (`bool`): Whether core sitemaps were disabled by the plugin.
    * `applied_htaccess_marker` (`bool`): Whether `.htaccess` marker rules were written.
* **`genisich_environment_type`** (`string`, existing):
  Single source of truth for site environment (`'production'`, `'staging'`, `'development'`), managed via `GENISICH_Environment_Badge`.
* **`genisich_staging_verification_creds`** (`string`):
  Encrypted basic auth credentials (HKDF ciphertext via `GENISICH_Encryption`) used strictly by loopback probes. Masked and write-only.
* **`genisich_staging_last_verification`** (`array`):
  Timestamp and payload of last full automated verification run.
* **`genisich_staging_gate_hash`** & **`genisich_staging_gate_allowlist`**:
  Deferred to Phase 6.

---

## 3. WordPress Hooks, Lifecycle & Safe Cleanup

* **Condition for Blocking Hook Registration**:
  `if ( get_option( 'genisich_staging_enabled', false ) && in_array( GENISICH_Environment_Badge::get_environment(), array( 'staging', 'development' ), true ) )`

* **Active Staging Hooks**:
  * `add_filter( 'robots_txt', array( $this, 'filter_robots_txt' ), 999, 2 );`
    Dynamically injects `Disallow: /` into virtual robots.txt responses.
  * `add_filter( 'wp_robots', array( $this, 'filter_wp_robots' ), 999 );`
    Enforces `['noindex' => true, 'nofollow' => true]` without duplicating meta tags.
  * `add_action( 'send_headers', array( $this, 'send_staging_headers' ), 999 );`
  * `add_filter( 'wp_headers', array( $this, 'filter_wp_headers' ), 999 );`
    Emits `X-Robots-Tag: noindex, nofollow` on all WordPress PHP responses.
  * `add_filter( 'wp_sitemaps_enabled', '__return_false', 999 );`
    Disables core WordPress XML sitemaps on staging.
  * `add_action( 'update_option_genisich_environment_type', array( $this, 'on_environment_changed' ), 10, 3 );`
    Restores settings when transitioning away from staging.
  * `add_action( 'genisich_staging_recheck_event', array( $this, 'run_scheduled_recheck' ) );`
    Background re-verification cron.

* **Recheck Event Listeners (Debounced)**:
  * `activated_plugin`, `deactivated_plugin`, `upgrader_process_complete`, `switch_theme`, `_core_updated_successfully`.
  * `update_option_siteurl`, `update_option_home`, `update_option_permalink_structure`, `update_option_blog_public`.

* **Alert Deduplication Key**:
  `genisich_staging_alert_{$control_id}_{$hash}` to prevent deduplication collisions across different controls and eliminate alert fatigue.

* **Deactivation & Uninstall Cleanup**:
  * On `deactivate`: Clear scheduled hook `genisich_staging_recheck_event`.
  * On `uninstall.php`: Delete options `genisich_staging_enabled`, `genisich_staging_settings`, `genisich_staging_verification_creds`, `genisich_staging_last_verification`, `genisich_staging_gate_hash`, `genisich_staging_gate_allowlist`, delete all `genisich_staging_*` transients, and remove any plugin `.htaccess` markers.

---

## 4. Mapping Office SOP Layers to Code

| SOP Layer | Implementation Mechanism | Verification Strategy | Undo / Rollback Action |
| :--- | :--- | :--- | :--- |
| **Layer 1: `blog_public`** | Saves current `(int) get_option('blog_public')`; sets `blog_public = 0`. | Reads `(int) get_option('blog_public') === 0`. | Restores saved `previous_blog_public` (default 1). |
| **Layer 2: Virtual `robots.txt`** | Filter on `robots_txt`. Handles physical file, plain permalinks, SEO plugins. | Loopback GET to `/robots.txt` checking for `Disallow: /`. | Removes filter; leaves physical file intact. |
| **Layer 3: Meta Robots** | Filter on `wp_robots` adding `noindex, nofollow`. | Probes homepage + sample posts for `<meta name="robots" content="...noindex...">`. | Removes filter. |
| **Layer 4: Headers (`X-Robots-Tag`)** | `send_headers` filter; `.htaccess` marker rule for static assets; Nginx snippet. | Probes HTML and media attachment URL for `x-robots-tag: noindex, nofollow`. | Removes PHP filter; deletes `.htaccess` marker block. |
| **Layer 5: Sitemaps & Discovery** | Filter `wp_sitemaps_enabled => false`. Scans SEO sitemaps and canonical host. | GET `/wp-sitemap.xml` returns 404. Probes homepage `<link rel="canonical">`. | Removes filter. |
| **Layer 6: Authentication Status** | Probes anonymous request for 401/403. Detects server-auth and cache drop-ins. | Loopback without credentials expects 401/403. | N/A (server-managed). |
| **Layer 7: Sensitive Files** | Invokes `GENISICH_External_Fingerprint` methods; adds probes for `.sql`, `debug.log`, `.zip`. | Read-only GET loopbacks checking for 403 or 404 (not 200). | N/A (read-only audit). |
| **Launch Guard** | Read-only audit on `production` checking `(int) blog_public === 0`, `Disallow: /`, staging canonical host. | Internal inspection of options, headers, and siteurl. | Reports findings on dashboard. |

---

## 5. Compliance Status Evaluation Algorithm

```
IF environment === 'production':
    RETURN 'Not applicable (production)'

IF NOT genisich_staging_enabled:
    RETURN 'Not protected'

IF anonymous request returns 401 OR 403:
    IF (robots_txt verified) AND (meta_robots verified) AND (headers verified):
        RETURN 'Protected — Verified (Authenticated)'
    ELSE IF credentials_missing AND request is 401:
        RETURN 'Protected — Verified (Authenticated, content checks unverified behind auth)'
    ELSE:
        RETURN 'Partially protected'

IF protection_mode === 'public_preview':
    IF (robots_txt verified) AND (meta_robots verified) AND (headers verified) AND (sitemaps disabled):
        RETURN 'Protected — Verified (Public preview, weaker)'
    ELSE:
        RETURN 'Partially protected'

IF any of (robots_txt, meta_robots, headers, sitemaps) is failed OR missing:
    RETURN 'Partially protected'

RETURN 'Not protected'
```

---

## 6. Self-Verification Security & Token Authentication

* `X-GENISICH-Self-Verification` header presence alone **never** bypasses rate-limiting or security checks.
* When loopback probes execute, the plugin generates a cryptographically random, single-use token (`wp_generate_password(32, false)`), stores a hashed transient (`set_transient('genisich_vtoken_' . hash('sha256', $token), 1, 60)`), and sends it in the header.
* The verifier validates the token using transient lookup and `hash_equals()`, immediately invalidating the token after use. Any request with an unverified or spoofed token is treated as an ordinary unauthenticated request.
