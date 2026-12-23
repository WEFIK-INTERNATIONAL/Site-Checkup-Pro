// Builds the static website into site/dist. "npm run dev" also serves it on localhost:4173.
import { cpSync, mkdirSync, rmSync, writeFileSync, existsSync, readFileSync } from 'node:fs';
import { createServer } from 'node:http';
import { extname, join } from 'node:path';
import { build } from 'esbuild';
import { page, SITE } from './src/layout.mjs';
import home from './src/home.mjs';
import pages from './src/pages.mjs';
import { plugin, checks } from './src/data.mjs';

process.chdir(import.meta.dirname);
rmSync('dist', { recursive: true, force: true });
mkdirSync('dist');
cpSync('static', 'dist', { recursive: true });

const out = await build({
	entryPoints: ['src/main.js', 'src/style.css'], bundle: true, minify: true, format: 'esm', target: 'es2022',
	outdir: 'dist/assets', entryNames: '[name]-[hash]', assetNames: '[name]-[hash]', publicPath: '/assets',
	loader: { '.woff2': 'file' }, metafile: true, logLevel: 'warning',
});
const files = Object.keys(out.metafile.outputs);
const asset = (re) => '/' + files.find((f) => re.test(f)).replace(/^dist\//, '');
const assets = { css: asset(/style-.*\.css$/), js: asset(/main-.*\.js$/), font: asset(/mona-sans.*\.woff2$/) };

for (const p of [home, ...pages]) {
	const html = page({ ...p, assets });
	// The old project name may only appear inside addresses.
	const text = html.replace(/(?:href|content)="[^"]*"/g, '').replace(/"(?:downloadUrl|sameAs)":"[^"]*"/g, '');
	if (/genious/i.test(text)) throw new Error(`Old project name is visible in ${p.file}: ${text.match(/.{40}genious.{40}/i)}`);
	writeFileSync(`dist/${p.file}`, html);
}

const urls = [home, ...pages].filter((p) => !p.noindex).map((p) => SITE + p.path);
writeFileSync('dist/sitemap.xml', `<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n${urls.map((u) => `<url><loc>${u}</loc></url>`).join('\n')}\n</urlset>\n`);
writeFileSync('dist/robots.txt', `User-agent: *\nAllow: /\n\nSitemap: ${SITE}/sitemap.xml\n`);
writeFileSync('dist/llms.txt', `# Site Checkup\n\n> ${home.description}\n\nVersion ${plugin.version}. ${checks.length} checks. Free, GPLv2 or later. Made by WEFIK.\n\n${pages.filter((p) => !p.noindex).map((p) => `- [${p.title.split(' | ')[0]}](${SITE}${p.path}): ${p.description}`).join('\n')}\n`);
writeFileSync('dist/site.webmanifest', JSON.stringify({ name: 'Site Checkup', short_name: 'Site Checkup', start_url: '/', display: 'browser', background_color: '#ffffff', theme_color: '#2563eb', icons: [{ src: '/icon-512.png', sizes: '512x512', type: 'image/png' }] }));
console.log(`Built ${urls.length + 1} pages for Site Checkup ${plugin.version} into site/dist`);

if (process.argv.includes('--serve')) {
	const { headers } = JSON.parse(readFileSync('../vercel.json', 'utf8'));
	const types = { '.html': 'text/html; charset=utf-8', '.css': 'text/css', '.js': 'text/javascript', '.svg': 'image/svg+xml', '.png': 'image/png', '.webp': 'image/webp', '.woff2': 'font/woff2', '.xml': 'application/xml', '.txt': 'text/plain; charset=utf-8', '.webmanifest': 'application/manifest+json' };
	createServer((req, res) => {
		const path = decodeURIComponent(new URL(req.url, 'http://x').pathname);
		if (path.includes('..')) return res.writeHead(400).end();
		let file = join('dist', path === '/' ? 'index.html' : extname(path) ? path : `${path}.html`);
		const found = existsSync(file);
		if (!found) file = 'dist/404.html';
		for (const h of headers[0].headers) if (h.key !== 'Strict-Transport-Security') res.setHeader(h.key, h.value.replace('; upgrade-insecure-requests', ''));
		res.writeHead(found ? 200 : 404, { 'content-type': types[extname(file)] || 'application/octet-stream' }).end(readFileSync(file));
	}).listen(4173, '127.0.0.1', () => console.log('http://localhost:4173'));
}
