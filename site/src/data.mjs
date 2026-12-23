// Everything factual on the site is read from the plugin itself, so a release updates the site too.
import { readFileSync } from 'node:fs';

const root = new URL('../../', import.meta.url);
const read = (p) => readFileSync(new URL(p, root), 'utf8');
const readme = read('readme.txt').replace(/\r/g, '');
const registry = read('includes/class-task-registry.php');

export const esc = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');

// The old project name appears only in addresses that cannot change; never show it as text.
const clean = (s) => s.replace(/`?genioussonu-site-checkup`?/gi, 'the WordPress.org slug');

/** Escape, then allow the few inline marks readme.txt uses. */
export const inline = (s) =>
	esc(clean(s))
		.replace(/`([^`]+)`/g, '<code>$1</code>')
		.replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
		.replace(/\[([^\]]+)\]\((https?:[^)\s]+)\)/g, '<a href="$2">$1</a>');
export const plain = (s) => clean(s).replace(/[`*]/g, '').replace(/\[([^\]]+)\]\([^)]+\)/g, '$1');

const header = (k) => readme.match(new RegExp(`^${k}:\\s*(.+)$`, 'm'))[1].trim();
export const plugin = {
	version: header('Stable tag'),
	wp: header('Requires at least'),
	tested: header('Tested up to'),
	php: header('Requires PHP'),
};

const section = (name) => {
	const start = readme.indexOf(`== ${name} ==`);
	if (start < 0) throw new Error(`readme.txt has no "${name}" section`);
	const body = readme.slice(start + name.length + 6);
	const end = body.search(/^== .+ ==$/m);
	return end < 0 ? body : body.slice(0, end);
};
const entries = (name) =>
	section(name).split(/^= (.+?) =$/m).slice(1)
		.reduce((out, v, i, a) => (i % 2 ? out : [...out, [v.trim(), a[i + 1].trim()]]), []);

export const faq = entries('Frequently Asked Questions').map(([q, a]) => ({ q, a: a.split('\n').filter(Boolean) }));

const notices = Object.fromEntries(entries('Upgrade Notice'));
const kinds = { fix: 'Fixed', fixed: 'Fixed', new: 'New', feature: 'New', added: 'New', security: 'Security', hardening: 'Security', changed: 'Changed', improved: 'Improved', performance: 'Improved', docs: 'Docs' };
export const releases = entries('Changelog').map(([version, body]) => ({
	version,
	id: 'v' + version.replace(/\./g, '-'),
	notice: notices[version] || '',
	items: body.split('\n').filter((l) => /^\*/.test(l)).map((l) => {
		const text = l.replace(/^\*\s*/, '');
		const m = text.match(/^([A-Za-z]+):\s+(.*)$/);
		const kind = m && kinds[m[1].toLowerCase()];
		const rest = kind ? m[2] : text;
		return { kind: kind || 'Changed', text: /^[a-z]+[ ,]/.test(rest) ? rest[0].toUpperCase() + rest.slice(1) : rest };
	}),
}));

const php = (s) => s.replace(/\\'/g, "'");
export const sections = [...registry.slice(registry.indexOf('function get_sections'), registry.indexOf('function get_section_counts'))
	.matchAll(/'(\w+)'\s*=> array\(\s*'label' => __\( '((?:\\'|[^'])+)'/g)]
	.map(([, id, label]) => ({ id, label: php(label) })).filter((s) => s.id !== 'report');

export const checks = registry.split('new GENISICH_Task(').slice(1).map((src) => {
	const get = (k) => (src.match(new RegExp(`'${k}'\\s*=>\\s*(?:__\\(\\s*)?'((?:\\\\'|[^'])*)'`)) || [])[1];
	const on = (k) => new RegExp(`'${k}'\\s*=>\\s*true`).test(src);
	const c = { id: get('id'), section: get('section'), title: php(get('title') || ''), text: php(get('description') || ''), level: get('automation_level'), sub: get('sub_type'), undo: on('has_undo'), diff: on('has_diff') };
	if (!c.id || !c.title || !c.text || !c.section) throw new Error(`Could not read check "${c.id}" from the plugin`);
	return c;
}).filter((c) => c.section !== 'report');

for (const s of sections) s.count = checks.filter((c) => c.section === s.id).length;
if (sections.reduce((n, s) => n + s.count, 0) !== checks.length) throw new Error('A check belongs to an unknown section');
if (releases[0].version !== plugin.version) throw new Error(`Changelog starts at ${releases[0].version}, stable tag is ${plugin.version}`);
