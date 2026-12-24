# Cache Purge Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Clear every cache layer from one admin bar control and report each result.

**Architecture:** One class, `GENISICH_Cache`, holds a table of layers (detect, clear all, clear one URL) and runs them in order, each isolated. The REST API, WP-CLI, cron and the admin bar all call `GENISICH_Cache::clear()`.

**Tech Stack:** PHP 7.4+, WordPress 5.8+, plain JavaScript.

**Spec:** docs/superpowers/specs/2026-12-24-cache-purge-design.md

## Global Constraints

- PHP 7.4 to 8.5, WordPress 5.8 to 7.2, no new dependencies.
- Standard professional terms only. The product is called "Site Checkup".
- Off by default: automatic clearing, Cloudflare.
- Four-point version sync; `bin/precheck` passes on the exact zip.

## Review Focus

- A third-party purge throws or prints: the other layers still run and the response stays valid JSON.
- An address on another host, or a look-alike host, is sent to "Clear this page": rejected.
- Cloudflare returns an error or invalid JSON: Failed, with the reason and never the token.
- External or non-CSS/JS asset addresses: left unchanged.
- Double click, expired session, very slow layer: one request, and a clear message.

### Task 1: Purge engine

**Files:** Create `includes/class-cache.php`; modify `includes/class-encryption.php`, `includes/class-plugin.php`, `includes/class-audit-log.php`, `includes/class-scheduler.php`, `uninstall.php`; test `tests/test-suite.php`.

**Interfaces, produces:**
- `GENISICH_Cache::clear( string $url = '', string $source = 'manual' ): array|WP_Error` returning `array( 'layers' => array( array( 'id', 'label', 'state', 'message' ) ), 'cleared' => int, 'failed' => int, 'message' => string )`
- `GENISICH_Cache::detected(): array` (same rows, state `present`)
- `GENISICH_Cache::version_asset( string $src ): string`
- States: `cleared`, `requested`, `failed`, `setup`, `unavailable`, `present`

- [ ] Tests first: isolation of a throwing and a printing layer; foreign URL rejected; Cloudflare success, error and token never in the message; asset versioning rules; order of layers; automatic clearing off by default.
- [ ] Run `php tests/test-suite.php`; expect the new tests to fail.
- [ ] Implement; run again; expect 0 failed. Commit.

### Task 2: REST, WP-CLI and settings

**Files:** Modify `rest-api/class-rest-controller.php`, `includes/class-cli.php`, `admin/views/dashboard.php`; test `tests/test-suite.php`.

**Produces:** `GET /cache`, `POST /cache/clear {url}`, `POST /cache/browser` (sends `Clear-Site-Data: "cache"` on HTTPS), nonce action `clear_cache`; settings `cache_auto`, `cloudflare_optin`, `cloudflare_zone_id`, secret `cloudflare_api_token`.

- [ ] Tests first: a request without the nonce is refused; Zone ID accepts 32 hex characters only; the token is stored encrypted.
- [ ] Implement, run the suite, commit.

### Task 3: Admin bar and Tools

**Files:** Create `admin/assets/js/cache-bar.js`, `admin/assets/css/cache-bar.css`; modify `includes/class-cache.php`, `admin/assets/js/admin.js`.

- [ ] Admin bar nodes, assets loaded only for permitted users with the bar shown, Tools entry.
- [ ] Browser test on desktop and phone sizes, keyboard only, axe clean. Commit.

### Task 4: Verify, document, release

- [ ] Real sites on WP 6.1/PHP 7.4 and WP 7.2/PHP 8.5: persistent object cache, OPcache, stub cache plugins, a real reverse-proxy cache, upgrade from 1.7.0, uninstall.
- [ ] Independent review of the branch; fix confirmed findings with tests.
- [ ] readme (features, Cloudflare disclosure, FAQ, changelog), screenshots, `.pot`, website, zips.
- [ ] Merge to `main`, `bin/release 1.8.0`, push `main` and the tag, confirm live.
