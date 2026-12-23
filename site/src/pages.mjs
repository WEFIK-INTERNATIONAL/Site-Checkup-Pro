import { releases, plugin, checks, esc, inline } from './data.mjs';
import { ring, install, SITE, WPORG, ZIP, FORUM } from './layout.mjs';

const head = (h1, lead) => `<section class="phead"><div class="wrap"><h1>${h1}</h1><p>${lead}</p></div></section>`;
const toc = (items) => `<nav class="toc" aria-label="On this page"><ul>${items.map(([id, t]) => `<li><a href="#${id}">${t}</a></li>`).join('')}</ul></nav>`;
const doc = (parts) => `<div class="wrap doc">${toc(parts.map(([id, t]) => [id, t]))}<article class="prose">${parts.map(([id, t, html]) => `<section id="${id}"><h2>${t}</h2>${html}</section>`).join('')}</article></div>`;
const code = (s) => `<pre tabindex="0">${esc(s)}</pre>`;

const docs = [
	['install', 'Install', `<ol><li>In your dashboard go to <b>Plugins</b>, then <b>Add New</b>, and search for “Site Checkup”.</li><li>Install and activate it.</li><li>Open <b>Site Checkup</b> in the admin menu.</li></ol><p>You can also <a href="${ZIP}">download the zip</a> and upload it under <b>Plugins</b>, <b>Add New</b>, <b>Upload Plugin</b>. It needs WordPress ${plugin.wp} or later and PHP ${plugin.php} or later.</p>`],
	['first-check', 'Run a scan', `<p>Select <b>Run scan</b> on the overview. Scans are read-only and do not modify the site.</p><p>Results are grouped as issues, recommended fixes, manual review and passed checks. Open a check under <b>Security Checks</b> for details and available actions.</p>`],
	['apply', 'Apply a fix', `<p>Select <b>Apply recommended fixes</b> on the overview to review and apply them in one operation. Fixes are applied sequentially and verified individually. If verification fails, the change is rolled back and the process stops.</p><p>To apply a single fix, open <b>Security Checks</b> and select <b>Preview changes</b> or <b>Enable</b>. Compatibility notes are displayed where applicable. A recent backup is required before server files are modified.</p><p>Server rules go into a marked block in <code>.htaccess</code>. A few settings go into <code>wp-config.php</code>. WordPress core files are never edited. If verification fails, the previous file is restored automatically.</p>`],
	['undo', 'Undo a fix', `<p>Open the fix under <b>Security Checks</b> and select <b>Undo</b> or <b>Disable</b>. Site Checkup removes the block it wrote and leaves everything else in the file as it was.</p><p>Security key rotation cannot be undone and signs out all users.</p>`],
	['nginx', 'Use it on Nginx', `<p>Nginx does not read <code>.htaccess</code>. Site Checkup shows a snippet for your server block instead. Add it, reload Nginx, then select <b>Verify</b> to test the rule with a live request.</p>`],
	['login', 'Change the login address', `<p>Set a new URL under <b>Tools</b>, <b>Custom Login URL</b>. After that, the standard login page answers “not found” for visitors. Save the new address somewhere safe.</p><p>Locked out? Add this line to <code>wp-config.php</code> using FTP, SSH or your host’s file manager:</p>${code("define( 'GENISICH_DISABLE_LOGIN_RENAME', true );")}<p>The normal <code>wp-login.php</code> page works again at once.</p>`],
	['proxy', 'Behind Cloudflare or a load balancer', `<p>Behind a proxy, every visitor can seem to share one IP address, so one attacker could lock out everyone. List the proxies you trust in <code>wp-config.php</code>, using their real addresses:</p>${code("define( 'GENISICH_TRUSTED_PROXIES', '203.0.113.10, 203.0.113.11' );")}`],
	['sources', 'Turn on vulnerability sources', `<p>All outside services start switched off. In <b>Settings</b>, turn on the ones you want. Patchstack and WPScan need your own key and cover the most WordPress plugins. NIST NVD, OSV.dev, the GitHub Advisory Database and the CISA list work without one.</p><p>The <a href="/privacy#services">privacy page</a> lists what each service receives.</p>`],
	['daily', 'Scheduled scans and activity logging', `<p>Enable <b>Scheduled scan</b> in <b>Settings</b> to run all read-only checks daily. New and resolved issues are listed on the overview. No fixes are applied and no notifications are sent.</p><p>Enable <b>Site activity logging</b> to record plugin, theme, user and configuration changes. Entries are available under <b>Activity Log</b> and can be exported as CSV.</p>`],
	['cli', 'WP-CLI', `<p>Results can be retrieved with WP-CLI. The command is read-only.</p>${code('wp site-checkup status\nwp site-checkup status --problems --format=json')}<p>With <code>--problems</code>, the command returns exit code 1 when issues are detected.</p>`],
	['alerts', 'Turn on alerts', `<p>Site Checkup sends no emails unless you enter an alert address in <b>Settings</b>. You can also send alerts to a webhook, such as Slack or Discord.</p>`],
	['remove', 'Remove the plugin', `<p>Deleting it removes its database tables, settings, scheduled events and backup folder. Rules you applied to <code>.htaccess</code> or <code>wp-config.php</code> stay, so your site is not weakened without you knowing.</p><p>To remove those too, undo each fix before you delete the plugin. Afterwards you can delete the marked blocks by hand. They start with <code># BEGIN SiteCheckup-</code> or <code>/* BEGIN SiteCheckup-Config */</code>. Versions before 1.6.3 used a longer name that also contains <code>SiteCheckup</code>.</p>`],
];

const service = (rows) => `<div class="tablewrap" tabindex="0" role="region" aria-label="Outside services"><table><thead><tr><th scope="col">Service</th><th scope="col">What it receives</th></tr></thead><tbody>${rows.map(([a, b]) => `<tr><th scope="row">${a}</th><td>${b}</td></tr>`).join('')}</tbody></table></div>`;
const privacy = [
	['website', 'This website', `<p>This website sets no cookies and has no analytics, ads or tracking scripts. Fonts and images come from this site itself.</p><p>It is hosted by Vercel, which processes standard request data such as IP addresses to deliver pages and keep the service secure. See the <a href="https://vercel.com/legal/privacy-policy">Vercel privacy policy</a>.</p>`],
	['plugin', 'The plugin', `<p>Site Checkup runs on your own WordPress site. It has no telemetry, and WEFIK receives nothing from it. No request includes visitor data or user passwords.</p>`],
	['services', 'Services you can switch on', `<p>Each of these is off until you turn it on in Settings.</p>${service([
		['<a href="https://wordpress.org/about/privacy/">WordPress.org</a>', 'WordPress version and locale, plugin names and versions, and your site address in the standard request headers'],
		['<a href="https://patchstack.com/privacy-policy/">Patchstack</a>', 'Plugin and theme names and versions, and your API key'],
		['<a href="https://automattic.com/privacy/">WPScan</a>', 'Plugin and theme names and versions, and your API token'],
		['<a href="https://docs.github.com/en/site-policy/privacy-policies/github-general-privacy-statement">GitHub Advisory Database</a>', 'Composer package names of installed plugins, and your token if you set one'],
		['<a href="https://www.nist.gov/privacy-policy">NIST NVD</a>', 'Plugin and theme names, and your API key if you set one'],
		['<a href="https://policies.google.com/privacy">OSV.dev</a>', 'Composer package names and versions of installed plugins'],
		['<a href="https://www.cisa.gov/privacy-policy">CISA</a>', 'Nothing about your site; the public list is downloaded'],
		['Your own webhook', 'Your site’s name and address, the event type, the time and a message without passwords, salts or tokens'],
	])}`],
	['storage', 'What stays on your site', `<p>Results, notes, settings and an activity log are stored in your WordPress database. API keys are stored encrypted. The log never records passwords or keys, and failed logins only record usernames that belong to real accounts.</p><p>If site activity logging is enabled, plugin, theme, user and configuration changes and administrator logins are also stored. Customer and subscriber activity is excluded. Entries are deleted after 12 months.</p><p>Deleting the plugin removes this data.</p>`],
	['questions', 'Questions', `<p>Ask in the <a href="${FORUM}">support forum on WordPress.org</a>, or reach WEFIK at <a href="https://www.wefik.world/">wefik.world</a>. The forum is public, so leave out private details.</p>`],
];

const support = [
	['ask', 'Ask a question', `<p>Support happens in the public forum on WordPress.org, so that answers are available to all users.</p><div class="acts">${`<a class="btn btn-blue" href="${FORUM}"><span>Open the forum</span></a>`}<a class="btn btn-line" href="/docs"><span>Read the docs</span></a></div>`],
	['include', 'What to include', `<ul><li>Your Site Checkup, WordPress and PHP versions.</li><li>Your web server: Apache, LiteSpeed or Nginx.</li><li>The exact error text, or a screenshot.</li><li>What you clicked just before it happened.</li></ul><p><b>Tools</b>, <b>System Report</b> generates a sanitized summary. Read it before you post it.</p>`],
	['locked-out', 'You can’t log in', `<p>If you changed the login address, add this line to <code>wp-config.php</code>:</p>${code("define( 'GENISICH_DISABLE_LOGIN_RENAME', true );")}<p>If you typed the wrong password several times, wait. If login limits are switched on, the wait is between 1 and 60 minutes.</p>`],
	['warnings', 'You see “Constant already defined”', `<p>Versions before 1.6.3 could cause this warning after a wp-config.php fix, if your site already had the same setting. Update, then choose <b>Undo</b> on that fix.</p><p>If you have already removed the plugin, make a copy of <code>wp-config.php</code>. Then delete the block that starts with <code>/* BEGIN</code> and contains <code>SiteCheckup-Config</code>, down to its <code>END</code> line.</p>`],
	['security', 'Report a security problem', `<p>Please don’t post security problems in the public forum. Contact WEFIK through <a href="https://www.wefik.world/">wefik.world</a> first.</p>`],
];

const kindOrder = ['Security', 'New', 'Improved', 'Changed', 'Fixed', 'Docs'];
const changelog = `${head('Changelog', `Every release of Site Checkup, newest first. The current version is ${plugin.version}.`)}
<div class="wrap doc">${toc(releases.map((r) => [r.id, r.version]))}<div class="rels">${releases.map((r) => {
	const groups = kindOrder.map((k) => [k, r.items.filter((i) => i.kind === k)]).filter(([, l]) => l.length);
	return `<section class="rel" id="${r.id}"><h2><a href="#${r.id}">${r.version}</a></h2><div>${r.notice ? `<p class="rel-note">${inline(r.notice)}</p>` : ''}${groups.map(([k, l]) => `<h3 class="k-${k.toLowerCase()}">${k}</h3><ul>${l.map((i) => `<li>${inline(i.text)}</li>`).join('')}</ul>`).join('')}</div></section>`;
}).join('')}</div></div>`;

const wp = (path, name, headline, description) => [{ '@type': 'TechArticle', headline, description, url: SITE + path, about: { '@type': 'SoftwareApplication', name: 'Site Checkup', applicationCategory: 'SecurityApplication', operatingSystem: 'WordPress' }, author: { '@id': `${SITE}/#org` }, publisher: { '@id': `${SITE}/#org` } }];
const D = 'Install Site Checkup, run your first WordPress security check, apply and undo fixes, use it on Nginx, and recover a changed login address.';

export default [
	{ path: '/docs', file: 'docs.html', title: 'Docs: Set Up and Use the Plugin | Site Checkup', description: D, body: head('Docs', 'Installation, configuration and usage.') + doc(docs), ld: wp('/docs', 'Docs', 'Set up and use Site Checkup', D) },
	{ path: '/changelog', file: 'changelog.html', title: 'Changelog: Every Release | Site Checkup', description: `What changed in each version of the Site Checkup WordPress security plugin. Latest release: ${plugin.version}.`, body: changelog },
	{ path: '/support', file: 'support.html', title: 'Support: Get Help and Fix Common Problems | Site Checkup', description: 'Get help with the Site Checkup WordPress plugin: ask in the forum, recover a lost login address, or clear a “Constant already defined” warning.', body: head('Support', 'Common issues and how to get help.') + doc(support) },
	{ path: '/privacy', file: 'privacy.html', title: 'Privacy: What Is Sent and Stored | Site Checkup', description: 'Site Checkup has no telemetry. See what each optional service receives, what stays on your WordPress site, and how this website handles data.', body: head('Privacy', 'No data is transmitted until an integration is enabled.') + doc(privacy) },
	{ path: '/404', file: '404.html', noindex: true, title: 'Page not found | Site Checkup', description: 'This page does not exist.', cls: 'lost', body: `<section class="blue nf"><div class="wrap">${ring('ring-full')}<h1>Page not found</h1><p>The requested page does not exist.</p><div class="acts"><a class="btn btn-white" href="/"><span>Go to the home page</span></a></div></div></section>` },
];
