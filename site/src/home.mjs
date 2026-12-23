import { checks, sections, faq, releases, plugin, esc, inline, plain } from './data.mjs';
import { ring, install, SITE, WPORG, ZIP } from './layout.mjs';

const pic = (name, sizes, widths, w, h, alt, extra = 'loading="lazy"') =>
	`<img src="/img/${name}-${widths[1]}.webp" srcset="${widths.map((x) => `/img/${name}-${x}.webp ${x}w`).join(', ')}" sizes="${sizes}" width="${w}" height="${h}" alt="${esc(alt)}" decoding="async" ${extra}>`;

// Sample findings. Check titles and file contents are the plugin's own; the build fails if a title disappears.
const sample = [
	{ t: 'Verify Recent Site Backup', ok: 'Manual backup confirmed for the next 48 hours.' },
	{ t: 'Scan Exposed Backups & Dumps in Webroot', ok: 'No public database dumps or .env files found.' },
	{ t: 'Detect Rogue / Unrecognized Admins', ok: 'Administrators match the trusted baseline.' },
	{ t: 'Disable XML-RPC (Runtime Filter)', bad: 'XML-RPC is currently enabled.', ok: 'XML-RPC is disabled via core filters.', file: 'No file is changed', code: 'Turns on a WordPress filter while Site Checkup is active.' },
	{ t: 'Disable Directory Browsing (Indexes)', bad: 'Visitors can list the files in folders without an index file.', ok: 'Folder listings are blocked.', file: '.htaccess', code: '# BEGIN SiteCheckup-DisableIndexes\nOptions -Indexes\n# END SiteCheckup-DisableIndexes' },
	{ t: 'Clickjacking Protection (X-Frame-Options)', bad: 'Other sites can load this site inside a frame.', ok: 'X-Frame-Options: SAMEORIGIN header confirmed.', file: '.htaccess', code: '# BEGIN SiteCheckup-Clickjacking\n<IfModule mod_headers.c>\n  Header always set X-Frame-Options "SAMEORIGIN"\n</IfModule>\n# END SiteCheckup-Clickjacking' },
];
const known = new Set(checks.map((c) => c.title));
for (const s of sample) if (!known.has(s.t)) throw new Error(`Sample check "${s.t}" is no longer in the plugin`);

const demo = sample.map((s, i) => `<li class="find ${s.bad ? 'is-bad' : 'is-ok'}" data-i="${i}">
<span class="find-dot" aria-hidden="true"></span>
<div class="find-text"><h3>${esc(s.t)}</h3><p data-msg data-ok="${esc(s.ok)}"${s.bad ? ` data-bad="${esc(s.bad)}"` : ''}>${esc(s.bad || s.ok)}</p></div>
${s.bad ? `<button class="btn btn-line btn-small" type="button" data-preview aria-expanded="false" aria-controls="fix-${i}"><span>Preview fix</span></button>
<div class="find-fix" id="fix-${i}" hidden><p>${s.file === '.htaccess' ? 'This block will be added to <b>.htaccess</b>. Nothing else in the file changes.' : `<b>${s.file}.</b>`}</p><pre tabindex="0">${esc(s.code)}</pre><button class="btn btn-blue btn-small" type="button" data-apply><span>Apply this fix</span></button></div>` : ''}
</li>`).join('\n');

const kind = (c) => c.id === 'rotate_salts' ? 'Fix, no undo' : c.undo ? 'Fix with undo' : { A: 'Check', B: 'Guided', C: 'Reminder' }[c.level];
const list = checks.map((c, i) => `<li data-section="${c.section}"${i >= 12 ? ' class="more"' : ''}><details><summary><span class="c-title">${esc(c.title)}</span><span class="c-kind">${kind(c)}</span></summary><p>${esc(c.text)}</p></details></li>`).join('\n');
const filters = [`<button type="button" aria-pressed="true" data-filter="all">All <b>${checks.length}</b></button>`, ...sections.map((s) => `<button type="button" aria-pressed="false" data-filter="${s.id}">${esc(s.label)} <b>${s.count}</b></button>`)].join('');

const steps = [
	['Preview', 'See the exact lines, and the file they go into, before anything is written.'],
	['Apply', 'The lines go into a marked block. The rest of the file stays as it is.'],
	['Verify', 'Site Checkup requests your live site. If it stops responding, the file is put back automatically.'],
	['Undo', 'One click removes that block and nothing else.'],
];

const sources = [
	['WordPress.org', 'No key needed', 'your WordPress version and locale, the names and versions of your plugins, and your site address in the standard request headers', 'Core file checksums and plugins closed on WordPress.org'],
	['Patchstack', 'Your own key', 'plugin and theme names and versions, and your key', 'Known vulnerabilities in plugins and themes'],
	['WPScan', 'Your own key', 'plugin and theme names and versions, and your key', 'The WPScan WordPress vulnerability database'],
	['NIST NVD', 'Key optional', 'plugin and theme names, and your key if you set one', 'Published CVEs with their exact affected versions'],
	['GitHub Advisories', 'Token optional', 'the Composer package names of your plugins, and your token if you set one', 'Plugins also published as Composer packages'],
	['OSV.dev', 'No key needed', 'the Composer package names and versions of your plugins', 'Vulnerable version ranges for Composer packages'],
	['CISA KEV', 'No key needed', 'nothing about your site', 'CVEs that attackers are using right now'],
];

const limits = [
	['Firewall', 'It hardens settings. It does not inspect live traffic, so keep your firewall.'],
	['Backup plugin', 'It checks that a recent backup exists. It does not make one for you.'],
	['Malware cleaner', 'It finds changed core files and PHP in uploads. It does not clean an infected site.'],
	['Guarantee', 'No checklist can protect against every attack. The client report says so too.'],
];

const latest = releases[0];
const title = 'Site Checkup: Free WordPress Security Checklist & Audit Plugin';
const description = `Check WordPress security with ${checks.length} clear checks. Preview every server-file change, undo fixes, and give clients a readable report. Free on WordPress.org.`;

const body = `
<section class="hero" data-hero>
<div class="stage">
<div class="wrap hero-text">
<h1><span class="ln"><span>Know what’s weak.</span></span> <span class="ln"><span>Fix it safely.</span></span></h1>
<p>Site Checkup is a free security checklist for WordPress. It shows every server-file change before it is made, and almost every fix has an undo.</p>
<div class="acts">${install('Install free', 'btn-white')}<a class="btn btn-ghost" href="#demo"><span>Try a sample check</span></a></div>
</div>
<div class="portal" aria-hidden="true"></div>
${ring('ring-hero')}
</div>
</section>

<section class="screen ink">
<div class="wrap">
<h2>One screen shows where you stand.</h2>
<figure class="screen-fig">${pic('dashboard', '(min-width: 1300px) 1200px, 94vw', [800, 1360, 2200], 1360, 880, 'The Site Checkup dashboard inside WordPress: 63 checks grouped into sections, with overall coverage and a list of items that need attention.')}
<figcaption>Version ${plugin.version} on a test site.</figcaption></figure>
</div>
</section>

<section class="demo" id="demo">
<div class="wrap demo-in">
<div class="demo-side">
<h2>Try a check.</h2>
<p>This is a sample site with six of the ${checks.length} checks. Open a fix, apply it, then undo it. Nothing here touches your own site.</p>
<div class="score">${ring('ring-score')}<p><strong data-score>50%</strong><span data-count>3 of 6 done</span></p></div>
<button class="btn btn-blue" type="button" data-run hidden><span>Run the sample check</span></button>
<p class="sr" role="status" data-live></p>
</div>
<ul class="finds">${demo}</ul>
</div>
</section>

<section class="checks mist" id="checks">
<div class="wrap">
<div class="checks-head"><h2><span class="big-n" data-n="${checks.length}">${checks.length}</span> checks. Nothing hidden.</h2>
<p>The full list from the plugin, in its own words. Read-only checks never change your site.</p></div>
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
<h2>You see the change before your server does.</h2>
<ol>${steps.map(([h, t], i) => `<li data-step="${i}"${i ? '' : ' class="on"'}><h3>${h}</h3><p>${t}</p></li>`).join('')}</ol>
<p class="small">On Apache and LiteSpeed, rules go into .htaccess. On Nginx you get a snippet to paste into your server settings, and Site Checkup checks that it works. Replacing the security salts is the one fix without an undo, and it warns you first.</p>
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
<div class="split-head"><h2>Known vulnerabilities, from sources you choose.</h2>
<p>Every outside service starts switched off. Flip one to see what it would send. These switches are only a demonstration.</p></div>
<p class="src-sum" data-src-sum hidden>0 of ${sources.length} on. Nothing leaves your site.</p>
<ul class="src">${sources.map(([n, k, sends, use], i) => `<li><button type="button" role="switch" aria-checked="false" aria-labelledby="src-${i}" aria-describedby="srcd-${i}" data-src hidden><i></i></button><h3 id="src-${i}">${n}</h3><p class="src-use">${use}</p><p class="src-key">${k}</p><p class="src-sends" id="srcd-${i}"><span data-off hidden>Off. Sends nothing.</span><span data-on>When on, it sends ${sends}.</span></p></li>`).join('')}</ul>
</div>
</section>

<section class="login blue" id="login">
<div class="wrap login-in">
<div><h2>Move the login page. Slow down guessing.</h2>
<p>Choose your own login address and the usual one answers “not found”. If you ever lock yourself out, one line in wp-config.php brings it back.</p>
<label class="slug"><span>Your login address</span><span class="slug-in"><b>example.com/</b><input type="text" value="front-desk" maxlength="24" spellcheck="false" autocapitalize="off" autocomplete="off" data-slug></span></label>
<dl class="doors"><div><dt>/<span data-slug-out>front-desk</span></dt><dd>Login page</dd></div><div class="shut"><dt>/wp-login.php</dt><dd>Not found</dd></div><div class="shut"><dt>/wp-admin/</dt><dd>Not found for visitors</dd></div></dl>
</div>
<div class="ladder"><h3>Lockouts grow with each failed guess</h3>
<ol><li class="l1"><b>3 failed logins</b><span>1 minute</span></li><li class="l2"><b>5 failed logins</b><span>15 minutes</span></li><li class="l3"><b>10 failed logins</b><span>60 minutes</span></li></ol></div>
</div>
</section>

<section class="quiet" id="quiet">
<div class="wrap">
<h2 class="quiet-type">Quiet by default</h2>
<div class="quiet-in"><p>No emails to your client. No banners across wp-admin. No tracking. Results wait inside Site Checkup until you open it.</p>
<p>Want alerts? Add your own email address or a Slack or Discord webhook in Settings. Until then it stays silent.</p></div>
</div>
</section>

<section class="report mist" id="report">
<div class="wrap report-in">
<div class="report-text"><h2>A report your client can read.</h2>
<p>It lists the protections in place, what is still open, and who to call in an emergency. Print it or save it as a PDF.</p>
<p>Add your agency name in Settings and it appears as the author.</p></div>
<figure class="sheet">${pic('report', '(min-width: 900px) 50vw, 92vw', [640, 1000, 1600], 1000, 1367, 'A printable website security report from a test site, listing checklist coverage, emergency contacts and each protection in place.')}<figcaption>From a test site with made-up contact details.</figcaption></figure>
</div>
</section>

<section class="limits" id="limits">
<div class="wrap">
<h2>What it isn’t.</h2>
<ul>${limits.map(([a, b]) => `<li><h3><s>${a}</s></h3><p>${b}</p></li>`).join('')}</ul>
</div>
</section>

<section class="start mist" id="install">
<div class="wrap start-in">
<div><h2>Your first check takes three steps.</h2>
<ol class="how"><li>In WordPress, open <b>Plugins</b>, then <b>Add New</b>, and search for “Site Checkup”.</li><li>Install and activate it, then open <b>Site Checkup</b> in the menu.</li><li>Choose <b>Run read-only checks</b>. They only read your site.</li></ol>
<div class="acts">${install('Get it on WordPress.org', 'btn-blue')}<a class="btn btn-line" href="${ZIP}"><span>Download the zip</span></a></div>
<p class="small">Needs WordPress ${plugin.wp} or later and PHP ${plugin.php} or later. Tested up to WordPress ${plugin.tested}.</p></div>
<div class="latest"><h3>New in ${latest.version}</h3><ul>${latest.items.slice(0, 3).map((i) => `<li>${inline(i.text)}</li>`).join('')}</ul><a href="/changelog">Read the full changelog</a></div>
</div>
</section>

<section class="faq" id="questions">
<div class="wrap faq-in"><h2>Questions people ask first</h2>
<div>${faq.map((f) => `<details><summary>${esc(f.q)}</summary>${f.a.map((p) => /^`[^`]+`$/.test(p) ? `<pre tabindex="0">${esc(p.slice(1, -1))}</pre>` : `<p>${inline(p)}</p>`).join('')}</details>`).join('')}</div></div>
</section>

<section class="end blue" data-end>
<div class="wrap">${ring('ring-end')}<h2>Give your site a checkup.</h2><div class="acts">${install('Install free', 'btn-white')}<a class="btn btn-ghost" href="/docs"><span>Read the docs</span></a></div></div>
</section>`;

export default {
	path: '/', file: 'index.html', cls: 'home', title, description, body,
	ld: [
		{ '@type': 'SoftwareApplication', '@id': `${SITE}/#app`, name: 'Site Checkup', url: `${SITE}/`, description, applicationCategory: 'SecurityApplication', operatingSystem: `WordPress ${plugin.wp} or later`, softwareVersion: plugin.version, softwareRequirements: `PHP ${plugin.php} or later`, license: 'https://www.gnu.org/licenses/gpl-2.0.html', downloadUrl: ZIP, releaseNotes: `${SITE}/changelog`, screenshot: `${SITE}/img/dashboard-1360.webp`, sameAs: WPORG, offers: { '@type': 'Offer', price: '0', priceCurrency: 'USD' }, author: { '@id': `${SITE}/#org` }, featureList: sections.map((s) => s.label) },
		{ '@type': 'FAQPage', '@id': `${SITE}/#faq`, mainEntity: faq.map((f) => ({ '@type': 'Question', name: f.q, acceptedAnswer: { '@type': 'Answer', text: plain(f.a.join(' ')) } })) },
	],
};
