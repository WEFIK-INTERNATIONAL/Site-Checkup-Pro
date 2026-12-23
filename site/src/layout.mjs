import { esc, plugin } from './data.mjs';

export const SITE = 'https://sitecheckup.wefik.world';
export const WPORG = 'https://wordpress.org/plugins/genioussonu-site-checkup/';
export const ZIP = 'https://downloads.wordpress.org/plugin/genioussonu-site-checkup.latest-stable.zip';
export const FORUM = 'https://wordpress.org/support/plugin/genioussonu-site-checkup/';
const WEFIK = 'https://www.wefik.world/';

export const ring = (cls = '') => `<svg class="ring ${cls}" viewBox="0 0 256 256" fill="none" aria-hidden="true">${cls === 'ring-nav' ? '<path class="ring-bed" d="M128 24A104 104 0 1 0 232 128"/><path class="ring-bed" d="M76 137L113 174L181 95"/>' : ''}<g class="ring-turn"><path class="ring-arc" pathLength="100" d="M128 24A104 104 0 1 0 232 128"/><path class="ring-close" pathLength="100" d="M232 128A104 104 0 0 0 128 24"/></g><path class="ring-tick" pathLength="100" d="M76 137L113 174L181 95"/></svg>`;

const links = [['/#checks', 'All checks'], ['/#fixes', 'How fixes work'], ['/docs', 'Docs'], ['/changelog', 'Changelog'], ['/support', 'Support']];
const nav = (path) => links.map(([h, t]) => `<a href="${h}"${h === path ? ' aria-current="page"' : ''}>${t}</a>`).join('');

export const install = (label = 'Install free', cls = '') => `<a class="btn ${cls}" href="${WPORG}"><span>${label}</span></a>`;

const org = { '@type': 'Organization', '@id': `${SITE}/#org`, name: 'WEFIK', url: WEFIK };

export function page({ path, title, description, body, ld = [], cls = '', assets, noindex = false }) {
	const url = SITE + (path === '/' ? '/' : path);
	const graph = [org, { '@type': 'WebSite', '@id': `${SITE}/#site`, name: 'Site Checkup', url: `${SITE}/`, publisher: { '@id': `${SITE}/#org` }, inLanguage: 'en' }, ...ld];
	if (path !== '/' && !noindex) graph.push({ '@type': 'BreadcrumbList', itemListElement: [{ '@type': 'ListItem', position: 1, name: 'Home', item: `${SITE}/` }, { '@type': 'ListItem', position: 2, name: title.split(' | ')[0], item: url }] });
	return `<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>${esc(title)}</title>
<meta name="description" content="${esc(description)}">
${noindex ? '<meta name="robots" content="noindex">' : `<link rel="canonical" href="${url}">
<meta name="robots" content="index, follow, max-image-preview:large">`}
<meta name="theme-color" content="#2563eb">
<meta property="og:type" content="website">
<meta property="og:site_name" content="Site Checkup">
<meta property="og:title" content="${esc(title)}">
<meta property="og:description" content="${esc(description)}">
<meta property="og:url" content="${url}">
<meta property="og:image" content="${SITE}/og.png">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="Site Checkup: know what's weak, fix it safely. A free WordPress security checklist.">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="/favicon.svg" type="image/svg+xml">
<link rel="icon" href="/favicon.png" sizes="48x48" type="image/png">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
<link rel="preload" href="${assets.font}" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="${assets.css}">
<script type="module" src="${assets.js}"></script>
<script type="application/ld+json">${JSON.stringify({ '@context': 'https://schema.org', '@graph': graph }).replace(/</g, '\\u003c')}</script>
</head>
<body class="${cls}">
<a class="skip" href="#main">Skip to content</a>
<header class="top">
<a class="brand" href="/" aria-label="Site Checkup home">${ring('ring-nav')}<span>Site Checkup</span></a>
<nav class="top-links" aria-label="Main">${nav(path)}</nav>
${install('Install free', 'btn-blue btn-small')}
<button class="menu-btn" type="button" popovertarget="menu" aria-label="Menu"><i></i><i></i></button>
</header>
<div id="menu" class="menu" popover><nav aria-label="Menu">${nav(path)}</nav>${install('Install free', 'btn-blue')}</div>
<main id="main" tabindex="-1">
${body}
</main>
<footer class="foot">
<div class="wrap foot-in">
<a class="brand" href="/">${ring('ring-full')}<span>Site Checkup</span></a>
<nav aria-label="Footer">
<a href="/docs">Docs</a><a href="/changelog">Changelog</a><a href="/support">Support</a><a href="/privacy">Privacy</a><a href="${WPORG}">WordPress.org page</a><a href="${ZIP}">Download the zip</a>
</nav>
<p>Made by <a href="${WEFIK}">WEFIK</a>. Free and open source under GPLv2 or later. Version ${plugin.version}. Not affiliated with the WordPress Foundation.</p>
</div>
</footer>
</body>
</html>
`;
}
