import Lenis from 'lenis';
import { gsap } from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';

const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
const still = matchMedia('(prefers-reduced-motion: reduce)').matches;

for (const a of $$('#menu a')) a.addEventListener('click', () => $('#menu').hidePopover());

/* ---------- Things that work with or without motion ---------- */

// Sample check
const demo = $('#demo');
if (demo) {
	const rows = $$('.find', demo);
	const ring = $('.ring-score', demo);
	const live = $('[data-live]', demo);
	const run = $('[data-run]', demo);
	const msg = (r) => $('[data-msg]', r);
	const paint = () => {
		const done = rows.filter((r) => r.classList.contains('is-ok')).length;
		const pct = Math.round((done / rows.length) * 100);
		$('[data-score]', demo).textContent = `${pct}%`;
		$('[data-count]', demo).textContent = `${done} of ${rows.length} done`;
		ring.style.setProperty('--done', Math.max(pct, 0.01));
		ring.classList.toggle('full', pct === 100);
		return `${done} of ${rows.length} checks done.`;
	};
	const set = (row, ok) => {
		row.classList.remove('is-wait');
		row.classList.toggle('is-ok', ok);
		row.classList.toggle('is-bad', !ok);
		msg(row).textContent = ok ? msg(row).dataset.ok : msg(row).dataset.bad;
		const b = $('[data-preview] span', row);
		if (b) b.textContent = ok ? 'Undo' : 'Preview changes';
	};
	for (const row of rows) {
		const open = $('[data-preview]', row);
		if (!open) continue;
		const fix = $('.find-fix', row);
		const show = (v) => { fix.hidden = !v; open.setAttribute('aria-expanded', v); ScrollTrigger.refresh(); };
		open.addEventListener('click', () => {
			if (row.classList.contains('is-ok')) { set(row, false); live.textContent = `Undone. ${paint()}`; }
			else show(fix.hidden);
		});
		$('[data-apply]', row).addEventListener('click', () => {
			show(false); set(row, true); open.focus(); live.textContent = `Fix applied. ${paint()}`;
		});
	}
	let busy = false;
	const scan = async () => {
		if (busy) return;
		busy = true; run.setAttribute('aria-disabled', 'true');
		for (const r of rows) {
			const fix = $('.find-fix', r);
			if (fix) { fix.hidden = true; $('[data-preview]', r).setAttribute('aria-expanded', 'false'); }
			r.classList.remove('is-ok', 'is-bad'); r.classList.add('is-wait'); msg(r).textContent = 'Checking…';
		}
		paint();
		for (const r of rows) {
			if (!still) await new Promise((ok) => setTimeout(ok, 330));
			set(r, !msg(r).dataset.bad); paint();
		}
		live.textContent = `Sample check finished. ${paint()}`;
		busy = false; run.removeAttribute('aria-disabled');
	};
	run.hidden = false;
	run.addEventListener('click', scan);
	paint();
}

// All checks: search and filter
const list = $('[data-list]');
if (list) {
	const items = $$('li', list).map((el) => ({ el, text: el.textContent.toLowerCase() }));
	const search = $('[data-search]');
	const more = $('[data-more]');
	const buttons = $$('[data-filter]');
	let section = 'all', all = false;
	const draw = (say) => {
		const words = search.value.toLowerCase().split(/\s+/).filter(Boolean);
		const free = section === 'all' && !words.length;
		let n = 0;
		for (const { el, text } of items) {
			const hit = (section === 'all' || el.dataset.section === section) && words.every((w) => text.includes(w));
			el.hidden = !hit;
			n += hit;
		}
		list.classList.toggle('short', !all && free);
		more.hidden = all || !free;
		$('[data-empty]').hidden = n > 0;
		if (say) $('[data-list-live]').textContent = `${n} ${n === 1 ? 'check' : 'checks'} shown.`;
		ScrollTrigger.refresh();
	};
	$('[data-tools]').hidden = false;
	let t; search.addEventListener('input', () => { clearTimeout(t); t = setTimeout(draw, 120, true); });
	for (const b of buttons) b.addEventListener('click', () => {
		section = b.dataset.filter;
		for (const x of buttons) x.setAttribute('aria-pressed', x === b);
		draw(true);
	});
	more.addEventListener('click', () => { all = true; draw(true); $('.more summary', list).focus({ preventScroll: true }); });
	$('[data-clear]').addEventListener('click', () => { search.value = ''; draw(true); search.focus(); });
	draw();
	for (const d of $$('details')) d.addEventListener('toggle', () => ScrollTrigger.refresh());
}

// Vulnerability sources
const switches = $$('[data-src]');
if (switches.length) {
	const sum = $('[data-src-sum]');
	const draw = () => {
		const on = switches.filter((s) => s.getAttribute('aria-checked') === 'true').length;
		sum.textContent = on ? `${on} of ${switches.length} enabled. Only the data listed below is transmitted.` : `0 of ${switches.length} enabled. No data is transmitted.`;
		for (const s of switches) {
			const v = s.getAttribute('aria-checked') === 'true';
			const li = s.closest('li');
			$('[data-on]', li).hidden = !v; $('[data-off]', li).hidden = v;
		}
	};
	for (const s of switches) {
		s.hidden = false;
		const on = $('[data-on]', s.closest('li'));
		on.textContent = on.textContent.replace('When on, it sends', 'Sends');
		s.addEventListener('click', () => { s.setAttribute('aria-checked', s.getAttribute('aria-checked') !== 'true'); draw(); });
	}
	sum.hidden = false; sum.setAttribute('role', 'status'); draw();
}

// Login address
const slug = $('[data-slug]');
if (slug) slug.addEventListener('input', () => {
	$('[data-slug-out]').textContent = slug.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'front-desk';
});

// Contents list on inner pages
const toc = $$('.toc a');
if (toc.length) {
	const seen = new IntersectionObserver((es) => es.forEach((e) => {
		if (e.isIntersecting) toc.forEach((a) => a.classList.toggle('here', a.hash === `#${e.target.id}`));
	}), { rootMargin: '-20% 0px -70%' });
	toc.forEach((a) => { const s = document.getElementById(a.hash.slice(1)); if (s) seen.observe(s); });
}

/* ---------- Motion ---------- */

if (!still) {
	document.documentElement.classList.add('js');
	gsap.registerPlugin(ScrollTrigger);
	const lenis = new Lenis({ lerp: 0.11, anchors: true, prevent: (n) => n.closest?.('.toc ul') });
	lenis.on('scroll', ScrollTrigger.update);
	gsap.ticker.add((t) => lenis.raf(t * 1000));
	gsap.ticker.lagSmoothing(0);

	// The header ring fills as you read, and gets its tick at the end.
	const nav = $('.ring-nav');
	gsap.set($('.ring-arc', nav), { strokeDasharray: '6 200' });
	gsap.set($('.ring-tick', nav), { strokeDasharray: '0 200', opacity: 0 });
	gsap.timeline({ scrollTrigger: { start: 0, end: 'max', scrub: 0.3 }, defaults: { ease: 'none' } })
		.to($('.ring-arc', nav), { strokeDasharray: '100 200', duration: 0.93 })
		.set($('.ring-tick', nav), { opacity: 1 })
		.to($('.ring-tick', nav), { strokeDasharray: '100 200', duration: 0.07 });

	const hero = $('[data-hero]');
	if (hero) {
		const stage = $('.stage', hero), ring = $('.ring-hero', hero), portal = $('.portal', hero);
		const m = { p: 0 };
		let from = 0, to = 0;
		const measure = () => {
			const r = ring.getBoundingClientRect(), s = stage.getBoundingClientRect(), k = gsap.getProperty(ring, 'scale') || 1;
			const cx = r.left + r.width / 2 - s.left, cy = r.top + r.height / 2 - s.top;
			from = (ring.clientWidth || r.width / k) / 2.46 * 0.74;
			to = Math.hypot(Math.max(cx, s.width - cx), Math.max(cy, s.height - cy)) + 40;
		};
		const draw = () => {
			const pr = from + (to - from) * m.p;
			portal.style.setProperty('--pr', `${pr}px`);
			gsap.set(ring, { scale: pr / from });
		};
		gsap.timeline({ scrollTrigger: { trigger: hero, start: 'top top', end: () => `+=${innerHeight * 0.54}`, scrub: 0.4, invalidateOnRefresh: true, onRefreshInit: measure, onRefresh: draw } })
			.to(m, { p: 1, ease: 'power2.in', duration: 1, onUpdate: draw })
			.to('.hero-text', { yPercent: -14, autoAlpha: 0, ease: 'none', duration: 0.5 }, 0.1)
			.to($('.ring-tick', ring), { opacity: 0, duration: 0.3 }, 0.35);
		measure(); draw();
		// The open end of the ring looks at the pointer.
		if (matchMedia('(hover: hover) and (pointer: fine)').matches) {
			const turn = gsap.quickTo($('.ring-turn', ring), 'rotation', { duration: 1.1, ease: 'power3' });
			let last = 0;
			stage.addEventListener('pointermove', (e) => {
				const r = ring.getBoundingClientRect();
				const a = Math.atan2(e.clientY - r.top - r.height / 2, e.clientX - r.left - r.width / 2) * 180 / Math.PI + 45;
				last += ((((a - last) % 360) + 540) % 360) - 180;
				turn(last);
			});
		}
		gsap.from('.screen-fig img', { rotationX: 24, scale: 0.86, y: 70, ease: 'none', scrollTrigger: { trigger: '.screen-fig', start: 'top bottom', end: 'top 25%', scrub: 0.6 } });

		ScrollTrigger.create({ trigger: '.finds', start: 'top 70%', once: true, onEnter: () => $('[data-run]').click() });

		const n = $('.big-n'), c = { v: 0 };
		gsap.to(c, { v: +n.dataset.n, duration: 1.4, ease: 'power3.out', snap: { v: 1 }, onUpdate: () => { n.textContent = c.v; }, scrollTrigger: { trigger: n, start: 'top 85%', once: true } });

		const file = $('.file'), stepEls = $$('.fix-steps li');
		ScrollTrigger.create({
			trigger: '.fix-steps ol', start: 'top 68%', end: 'bottom 68%',
			onUpdate: ({ progress }) => {
				const i = Math.min(stepEls.length - 1, Math.floor(progress * stepEls.length));
				file.dataset.file = i;
				stepEls.forEach((x, n) => x.classList.toggle('on', n === i));
			},
		});

		gsap.from('.ladder li', { scaleX: 0.2, scaleY: 0.4, opacity: 0, duration: 0.9, ease: 'power3.out', stagger: 0.14, scrollTrigger: { trigger: '.ladder', start: 'top 78%', once: true } });

		// Loud type settles down.
		const q = $('.quiet-type'), w = { w: 900, s: 124 };
		const say = () => { q.style.setProperty('--w', Math.round(w.w)); q.style.setProperty('--s', `${w.s}%`); };
		say();
		gsap.to(w, { w: 220, s: 80, ease: 'none', onUpdate: say, scrollTrigger: { trigger: q, start: 'top 88%', end: 'top 22%', scrub: 0.5 } });

		gsap.from('.sheet img', { rotation: 5, y: 160, ease: 'none', scrollTrigger: { trigger: '.sheet', start: 'top bottom', end: 'top 20%', scrub: 0.6 } });
		for (const s of $$('.limits s')) gsap.fromTo(s, { '--cut': 0 }, { '--cut': 1, ease: 'power2.inOut', duration: 0.8, scrollTrigger: { trigger: s, start: 'top 72%', toggleActions: 'play none none reverse' } });

		const end = $('.ring-end');
		gsap.set($('.ring-arc', end), { strokeDasharray: '0 200' });
		gsap.set($('.ring-tick', end), { strokeDasharray: '0 200', opacity: 0 });
		gsap.timeline({ scrollTrigger: { trigger: '[data-end]', start: 'top 75%', end: 'bottom 98%', scrub: 0.5 }, defaults: { ease: 'none' } })
			.to($('.ring-arc', end), { strokeDasharray: '100 200', duration: 3 })
			.set($('.ring-close', end), { opacity: 1 })
			.to($('.ring-close', end), { strokeDasharray: '100 200', duration: 1 })
			.set($('.ring-tick', end), { opacity: 1 })
			.to($('.ring-tick', end), { strokeDasharray: '100 200', duration: 1 });
	}
	document.fonts.ready.then(() => ScrollTrigger.refresh());
	addEventListener('load', () => ScrollTrigger.refresh());
}
