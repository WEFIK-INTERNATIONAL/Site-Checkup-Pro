# Cache purge design

Approved by the owner on 2026-12-24 as "Purge only". Target release: 1.8.0.

## Intent

After changing a site, an administrator clears every cache with one click and sees which layers were cleared. No separate purge plugin is needed.

## Approaches

1. **Complete purge (chosen).** Clears each cache through its owner's published API. Adds no page cache.
2. **Purge plus a page cache engine.** Rejected: it needs an `advanced-cache.php` drop-in, conflicts with installed cache plugins, and can serve the wrong cart or a logged-in page.

## Behaviour

- **Admin bar:** "Clear Cache" on every wp-admin screen, and on the front end when the bar is shown, for `genisich_capability()` users. Items: Clear all caches; Clear this page (front end, and the edit screen of a published post); Cache settings. Works on phones. Links to the Tools tab when JavaScript is unavailable.
- **Result:** a small panel lists each layer found as Cleared, Requested (the provider applies the purge later or gives no result), Failed, or Action required. Layers that are not present are not listed.
- **Order, origin to edge:** object cache, OPcache, visitor asset versions, generated CSS/JS, page cache, server and host cache, Cloudflare, then the administrator's browser. A page rebuilt midway cannot store older content in a later layer.
- **Tools tab:** "Clear Cache" shows detected layers before clearing.
- **Settings, all off by default:** automatic clearing after updates, theme switches and plugin activation; Cloudflare (Zone ID and an API token limited to Cache Purge, stored encrypted).
- **WP-CLI:** `wp site-checkup clear-cache [--url-path=<path>]` (WP-CLI reserves `--url` for choosing a site). OPcache is reported as not reachable from the command line.
- **Log:** every clear is recorded in the Activity Log.

## Safety rules

- Nothing changes on installation. Asset versions change only after a clear.
- A failure in one layer never stops the others. Output printed by another plugin never corrupts the response.
- Only documented or source-verified APIs are called. No cache folder is deleted by path and no `.htaccess` is touched.
- OPcache is invalidated for this site's files only, so other sites in the same PHP pool are unaffected.
- Only expired transients are removed from the database. Login lockouts are in their own table and are kept.
- Service workers are never unregistered: that would drop push subscriptions.
- "Clear this page" accepts addresses on this site only.
- Automatic clearing runs in a separate scheduled request, because a plugin updated in the same request has old code in memory.

## Limits to state publicly

A server cannot clear a visitor's browser remotely. New asset addresses reach visitors on their next page load. Files referenced inside a stylesheet keep their address.

## Not included

RunCloud Hub, FlyingPress and Comet Cache: no verifiable public API.
