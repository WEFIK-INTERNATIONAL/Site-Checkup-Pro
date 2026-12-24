import { checks, sections, faq, releases, plugin, esc, inline, plain } from './data.mjs';
import { ring, install, SITE, WPORG, ZIP } from './layout.mjs';

const pic = (name, sizes, widths, w, h, alt, extra = 'loading="lazy"') =>
	`<img src="/img/${name}-${widths[1]}.webp" srcset="${widths.map((x) => `/img/${name}-${x}.webp ${x}w`).join(', ')}" sizes="${sizes}" width="${w}" height="${h}" alt="${esc(alt)}" decoding="async" ${extra}>`;

// Sample findings. Check titles and file contents are the plugin's own; the build fails if a title disappears.
const sample = [
	{ t: 'Recent Backup', ok: 'Last backup: 6 hours ago.' },
	{ t: 'Exposed Backup and Configuration Files', ok: 'No exposed files detected.' },
	{ t: 'Administrator Accounts', ok: '2 administrator accounts. No changes since the last approval.' },
	{ t: 'Disable XML-RPC', bad: 'XML-RPC is enabled.', ok: 'XML-RPC is disabled.', file: 'No server files are modified', code: 'Applies the xmlrpc_enabled filter while Site Checkup is active.' },
	{ t: 'Disable Directory Listing', bad: 'Directory contents are publicly accessible.', ok: 'Directory listing is disabled.', file: '.htaccess', code: '# BEGIN SiteCheckup-DisableIndexes\nOptions -Indexes\n# END SiteCheckup-DisableIndexes' },
	{ t: 'X-Frame-Options Header', bad: 'The X-Frame-Options header is not set.', ok: 'X-Frame-Options: SAMEORIGIN verified.', file: '.htaccess', code: '# BEGIN SiteCheckup-Clickjacking\n<IfModule mod_headers.c>\n  Header always set X-Frame-Options "SAMEORIGIN"\n</IfModule>\n# END SiteCheckup-Clickjacking' },
];
const known = new Set(checks.map((c) => c.title));
for (const s of sample) if (!known.has(s.t)) throw new Error(`Sample check "${s.t}" is no longer in the plugin`);

const demo = sample.map((s, i) => `<li class="find ${s.bad ? 'is-bad' : 'is-ok'}" data-i="${i}">
<span class="find-dot" aria-hidden="true"></span>
<div class="find-text"><h3>${esc(s.t)}</h3><p data-msg data-ok="${esc(s.ok)}"${s.bad ? ` data-bad="${esc(s.bad)}"` : ''}>${esc(s.bad || s.ok)}</p></div>
${s.bad ? `<button class="btn btn-line btn-small" type="button" data-preview aria-expanded="false" aria-controls="fix-${i}"><span>Preview changes</span></button>
<div class="find-fix" id="fix-${i}" hidden><p>${s.file === '.htaccess' ? 'The following block will be added to <b>.htaccess</b>.' : `<b>${s.file}.</b>`}</p><pre tabindex="0">${esc(s.code)}</pre><button class="btn btn-blue btn-small" type="button" data-apply><span>Apply</span></button></div>` : ''}
</li>`).join('\n');

const kind = (c) => c.id === 'rotate_salts' ? 'Fix, no undo' : c.undo ? 'Fix with undo' : { A: 'Check', B: 'Guided', C: 'Reminder' }[c.level];
const list = checks.map((c, i) => `<li data-section="${c.section}"${i >= 12 ? ' class="more"' : ''}><details><summary><span class="c-title">${esc(c.title)}</span><span class="c-kind">${kind(c)}</span></summary><p>${esc(c.text)}</p></details></li>`).join('\n');
const filters = [`<button type="button" aria-pressed="true" data-filter="all">All <b>${checks.length}</b></button>`, ...sections.map((s) => `<button type="button" aria-pressed="false" data-filter="${s.id}">${esc(s.label)} <b>${s.count}</b></button>`)].join('');

const steps = [
	['Preview', 'Displays the exact changes and the target file before anything is written.'],
	['Apply', 'Writes the rules to a marked block. Existing content is not modified.'],
	['Verify', 'Tests the live site after each change and rolls back automatically on failure.'],
	['Undo', 'Removes the applied block and restores the previous state.'],
];

const sources = [
	['WordPress.org', 'No key needed', 'your WordPress version and locale, the names and versions of your plugins, and your site address in the standard request headers', 'Core file checksums and plugins closed on WordPress.org'],
	['Patchstack', 'Your own key', 'plugin and theme names and versions, and your key', 'Known vulnerabilities in plugins and themes'],
	['WPScan', 'Your own key', 'plugin and theme names and versions, and your key', 'The WPScan WordPress vulnerability database'],
	['NIST NVD', 'Key optional', 'plugin and theme names, and your key if you set one', 'Published CVEs with their exact affected versions'],
	['GitHub Advisories', 'Token optional', 'the Composer package names of your plugins, and your token if you set one', 'Plugins also published as Composer packages'],
	['OSV.dev', 'No key needed', 'the Composer package names and versions of your plugins', 'Vulnerable version ranges for Composer packages'],
	['CISA KEV', 'No key needed', 'nothing about your site', 'Actively exploited CVEs'],
];

const limits = [
	['Firewall', 'Site Checkup hardens configuration and does not inspect traffic. Use it alongside a web application firewall.'],
	['Backup plugin', 'Site Checkup verifies that a recent backup exists. It does not create backups.'],
	['Malware removal', 'Site Checkup detects modified core files and PHP files in uploads. It does not remove malware.'],
	['Guarantee', 'No security tool can guarantee protection against all threats.'],
];

const latest = releases[0];
const title = 'Site Checkup: Free WordPress Security Checklist & Audit Plugin';
const description = `Check WordPress security with ${checks.length} checks. Preview, verify and undo hardening fixes, scan for vulnerabilities and generate client reports. Free on WordPress.org.`;

const body = `
<section class="hero" data-hero>
<div class="stage">
<div class="wrap hero-text">
<h1><span class="ln"><span>WordPress security</span></span> <span class="ln"><span>audit and hardening</span></span></h1>
<p>Scan a WordPress site against ${checks.length} security checks, apply verified and reversible fixes, and generate client-ready reports.</p>
<div class="acts">${install('Install free', 'btn-white')}<a class="btn btn-ghost" href="#demo"><span>View example</span></a></div>
</div>
<div class="portal" aria-hidden="true"></div>
${ring('ring-hero')}
</div>
</section>

<section class="screen ink">
<div class="wrap">
<h2>Security overview</h2>
<figure class="screen-fig">${pic('dashboard', '(min-width: 1300px) 1200px, 94vw', [800, 1360, 2200], 1360, 880, 'The Site Checkup security overview in WordPress, with open issues, recommended fixes, status by category and system information.')}
<figcaption>Version ${plugin.version} on a test site.</figcaption></figure>
</div>
</section>

<section class="demo" id="demo">
<div class="wrap demo-in">
<div class="demo-side">
<h2>Interactive example</h2>
<p>A sample site with six of the ${checks.length} checks. Preview, apply and undo fixes. This demonstration does not affect your site.</p>
<div class="score">${ring('ring-score')}<p><strong data-score>50%</strong><span data-count>3 of 6 done</span></p></div>
<button class="btn btn-blue" type="button" data-run hidden><span>Run scan</span></button>
<p class="sr" role="status" data-live></p>
</div>
<ul class="finds">${demo}</ul>
</div>
</section>

<section class="checks mist" id="checks">
<div class="wrap">
<div class="checks-head"><h2><span class="big-n" data-n="${checks.length}">${checks.length}</span> security checks</h2>
<p>Complete list of checks included in the plugin. Scans are read-only.</p></div>
<div class="tools" data-tools hidden><label class="find-box"><span class="sr">Search the checks</span><input type="search" placeholder="Search, for example login or headers" autocomplete="off" data-search></label>
<div class="filters" role="group" aria-label="Filter by section">${filters}</div></div>
<ul class="list" data-list>${list}</ul>
<p class="empty" data-empty hidden>No check matches that search. <button type="button" class="textbtn" data-clear>Clear the search</button></p>
<button class="btn btn-line" type="button" data-more hidden><span>Show all ${checks.length} checks</span></button>
<p class="sr" role="status" data-list-live></p>
</div>
</section>

<section class="fixes ink" id="fixes">
<div class="wrap fixes-in">
<div class="fix-steps">
<h2>Preview, apply, verify, undo</h2>
<ol>${steps.map(([h, t], i) => `<li data-step="${i}"${i ? '' : ' class="on"'}><h3>${h}</h3><p>${t}</p></li>`).join('')}</ol>
<p class="small">On Apache and LiteSpeed, rules are written to .htaccess. On Nginx, a configuration snippet is provided and verified after installation. Security key rotation is the only fix that cannot be undone.</p>
</div>
<div class="fix-panel"><div class="file" data-file="0" role="img" aria-label="A .htaccess file. Site Checkup adds a marked block with the line Options -Indexes above the WordPress rules, checks the site, and can remove the block again.">
<div class="file-top"><span>.htaccess</span><span class="file-state"><i>Preview, not saved</i><i>Saved</i><i>Site responds, rule confirmed</i><i>Back to the original</i></span></div>
<div class="file-code"><div class="block"><div><code># BEGIN SiteCheckup-DisableIndexes</code><code>Options -Indexes</code><code># END SiteCheckup-DisableIndexes</code></div></div>
<code># BEGIN WordPress</code><code>RewriteEngine On</code><code>RewriteBase /</code><code>RewriteRule ^index\\.php$ - [L]</code><code>RewriteCond %{REQUEST_FILENAME} !-f</code><code>RewriteCond %{REQUEST_FILENAME} !-d</code><code>RewriteRule . /index.php [L]</code><code># END WordPress</code></div>
</div></div>
</div>
</section>

<section class="sources" id="vulnerabilities">
<div class="wrap">
<div class="split-head"><h2>Vulnerability scanning</h2>
<p>All integrations are disabled by default. Toggle a service to view the data it receives. For demonstration only.</p></div>
<p class="src-sum" data-src-sum hidden>0 of ${sources.length} enabled. No data is transmitted.</p>
<ul class="src">${sources.map(([n, k, sends, use], i) => `<li><button type="button" role="switch" aria-checked="false" aria-labelledby="src-${i}" aria-describedby="srcd-${i}" data-src hidden><i></i></button><h3 id="src-${i}">${n}</h3><p class="src-use">${use}</p><p class="src-key">${k}</p><p class="src-sends" id="srcd-${i}"><span data-off hidden>Off. Sends nothing.</span><span data-on>When on, it sends ${sends}.</span></p></li>`).join('')}</ul>
</div>
</section>

<section class="login blue" id="login">
<div class="wrap login-in">
<div><h2>Login protection</h2>
<p>Replace wp-login.php with a custom URL and limit failed login attempts. Access can be restored with a wp-config.php constant.</p>
<label class="slug"><span>Custom login URL</span><span class="slug-in"><b>example.com/</b><input type="text" value="front-desk" maxlength="24" spellcheck="false" autocapitalize="off" autocomplete="off" data-slug></span></label>
<dl class="doors"><div><dt>/<span data-slug-out>front-desk</span></dt><dd>Login page</dd></div><div class="shut"><dt>/wp-login.php</dt><dd>Not found</dd></div><div class="shut"><dt>/wp-admin/</dt><dd>Not found for visitors</dd></div></dl>
</div>
<div class="ladder"><h3>Progressive lockouts</h3>
<ol><li class="l1"><b>3 failed logins</b><span>1 minute</span></li><li class="l2"><b>5 failed logins</b><span>15 minutes</span></li><li class="l3"><b>10 failed logins</b><span>60 minutes</span></li></ol></div>
</div>
</section>

<section class="quiet" id="quiet">
<div class="wrap">
<h2 class="quiet-type">No unsolicited notifications</h2>
<div class="quiet-in"><p>Site Checkup does not send emails, display admin banners or collect telemetry. Results are available in the plugin dashboard only.</p>
<p>Email and webhook notifications (Slack, Discord) can be enabled in Settings.</p></div>
</div>
</section>

<section class="report" id="cache">
<div class="wrap report-in">
<div class="report-text"><h2>Cache clearing</h2>
<p>Clear Cache is available in the admin bar on every screen. It clears WordPress and PHP caches, the installed cache plugin, the server or host cache, Cloudflare and the current browser, and lists the result of each layer.</p>
<p>Clear the entire site or a single page. Automatic clearing after updates is optional. Site Checkup does not add a page cache.</p>
<p><a href="/docs#cache">Supported plugins and hosts</a></p></div>
<figure class="sheet">${pic('cache', '(min-width: 900px) 50vw, 92vw', [640, 1000, 1600], 1000, 700, 'Clear Cache in the WordPress admin bar, with a panel listing the result of each cache layer.')}<figcaption>Version ${plugin.version} on a test site.</figcaption></figure>
</div>
</section>

<section class="report mist" id="report">
<div class="wrap report-in">
<div class="report-text"><h2>Client reports</h2>
<p>Lists open issues, recommended fixes, passed checks and incident contacts. Printable and exportable as PDF.</p>
<p>The agency name can be configured in Settings.</p></div>
<figure class="sheet">${pic('report', '(min-width: 900px) 50vw, 92vw', [640, 1000, 1600], 1000, 1367, 'A printable website security report from a test site, listing checklist coverage, emergency contacts and each protection in place.')}<figcaption>From a test site with made-up contact details.</figcaption></figure>
</div>
</section>

<section class="limits" id="limits">
<div class="wrap">
<h2>Scope</h2>
<ul>${limits.map(([a, b]) => `<li><h3><s>${a}</s></h3><p>${b}</p></li>`).join('')}</ul>
</div>
</section>

<section class="start mist" id="install">
<div class="wrap start-in">
<div><h2>Installation</h2>
<ol class="how"><li>In WordPress, open <b>Plugins</b>, then <b>Add New</b>, and search for “Site Checkup”.</li><li>Install and activate it, then open <b>Site Checkup</b> in the menu.</li><li>Select <b>Run scan</b>. Scans are read-only.</li></ol>
<div class="acts">${install('Get it on WordPress.org', 'btn-blue')}<a class="btn btn-line" href="${ZIP}"><span>Download the zip</span></a></div>
<p class="small">Needs WordPress ${plugin.wp} or later and PHP ${plugin.php} or later. Tested up to WordPress ${plugin.tested}.</p></div>
<div class="latest"><h3>New in ${latest.version}</h3><ul>${latest.items.slice(0, 3).map((i) => `<li>${inline(i.text)}</li>`).join('')}</ul><a href="/changelog">Read the full changelog</a></div>
</div>
</section>

<section class="faq" id="questions">
<div class="wrap faq-in"><h2>Frequently asked questions</h2>
<div>${faq.map((f) => `<details><summary>${esc(f.q)}</summary>${f.a.map((p) => /^`[^`]+`$/.test(p) ? `<pre tabindex="0">${esc(p.slice(1, -1))}</pre>` : `<p>${inline(p)}</p>`).join('')}</details>`).join('')}</div></div>
</section>

<section class="end blue" data-end>
<div class="wrap">${ring('ring-end')}<h2>Get started with Site Checkup</h2><div class="acts">${install('Install free', 'btn-white')}<a class="btn btn-ghost" href="/docs"><span>Read the docs</span></a></div></div>
</section>`;

export default {
	path: '/', file: 'index.html', cls: 'home', title, description, body,
	ld: [
		{ '@type': 'SoftwareApplication', '@id': `${SITE}/#app`, name: 'Site Checkup', url: `${SITE}/`, description, applicationCategory: 'SecurityApplication', operatingSystem: `WordPress ${plugin.wp} or later`, softwareVersion: plugin.version, softwareRequirements: `PHP ${plugin.php} or later`, license: 'https://www.gnu.org/licenses/gpl-2.0.html', downloadUrl: ZIP, releaseNotes: `${SITE}/changelog`, screenshot: `${SITE}/img/dashboard-1360.webp`, sameAs: WPORG, offers: { '@type': 'Offer', price: '0', priceCurrency: 'USD' }, author: { '@id': `${SITE}/#org` }, featureList: sections.map((s) => s.label) },
		{ '@type': 'FAQPage', '@id': `${SITE}/#faq`, mainEntity: faq.map((f) => ({ '@type': 'Question', name: f.q, acceptedAnswer: { '@type': 'Answer', text: plain(f.a.join(' ')) } })) },
	],
};
