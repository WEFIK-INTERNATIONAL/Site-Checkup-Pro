/**
 * Clear Cache in the admin bar. Loaded for administrators only.
 *
 * Clears the server first, then this browser, and lists the result of every layer.
 */
( function () {
	'use strict';

	const boot = window.genisichCacheBar;
	if ( ! boot ) {
		return;
	}
	const text = boot.text;
	const bar = document.getElementById( 'wp-admin-bar-genisich-cache' );
	let busy = false;

	const el = ( tag, className, content ) => {
		const node = document.createElement( tag );
		node.className = className || '';
		if ( content ) {
			node.textContent = content;
		}
		return node;
	};

	/* The live region has to exist before its content changes, or screen readers stay silent. */
	const live = el( 'div', 'genisich-cache-live' );
	live.setAttribute( 'role', 'status' );
	document.body.appendChild( live );

	async function post( path, data ) {
		let res;
		try {
			res = await fetch( boot.rest + path, {
				method: 'POST',
				credentials: 'same-origin',
				cache: 'no-store',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': boot.nonce, 'X-GENISICH-Nonce': boot.key },
				body: JSON.stringify( data || {} ),
			} );
		} catch ( e ) {
			throw new Error( text.network );
		}
		const body = await res.json().catch( () => null );
		if ( ! res.ok || ! body ) {
			const expired = 401 === res.status || ( 403 === res.status && body && [ 'rest_cookie_invalid_nonce', 'invalid_action_nonce', 'rest_forbidden' ].includes( body.code ) );
			throw new Error( expired ? text.expired : ( body && body.message ) || text.http.replace( '%d', res.status ) );
		}
		return body;
	}

	const wait = ( ms ) => new Promise( ( done ) => setTimeout( done, ms ) );

	/**
	 * Drop what this browser stored for the site. Cookies, logins, local data and service workers are kept.
	 * Never waits longer than eight seconds: some browsers are slow to act on Clear-Site-Data.
	 */
	async function clearBrowser() {
		const work = async () => {
			if ( window.caches ) {
				const names = await window.caches.keys().catch( () => [] );
				await Promise.all( names.map( ( n ) => window.caches.delete( n ).catch( () => false ) ) );
			}
			if ( window.isSecureContext ) {
				await Promise.race( [ post( 'browser' ).catch( () => null ), wait( 4000 ) ] );
			}
			// Browsers without Clear-Site-Data, and sites on HTTP: fetch this page's own CSS and JavaScript again.
			const files = new Set( window.performance.getEntriesByType( 'resource' ).map( ( r ) => r.name ).filter( ( u ) => u.startsWith( window.location.origin + '/' ) && /\.(css|m?js)(\?|$)/.test( u ) ) );
			await Promise.all( Array.from( files, ( u ) => fetch( u, { cache: 'reload', credentials: 'same-origin' } ).catch( () => null ) ) );
		};
		await Promise.race( [ work().catch( () => null ), wait( 8000 ) ] );
		return { id: 'browser', label: text.browser, state: 'cleared', message: '' };
	}

	function close() {
		const had = live.contains( document.activeElement );
		live.textContent = '';
		if ( had && bar ) {
			bar.querySelector( 'a' ).focus();
		}
	}

	function show( title, state, rows, note ) {
		const panel = el( 'div', 'genisich-cache-panel is-' + state );
		const head = el( 'div', 'genisich-cache-head' );
		head.appendChild( el( 'strong', '', title ) );
		if ( 'working' !== state ) {
			const x = el( 'button', 'genisich-cache-close' );
			x.type = 'button';
			x.setAttribute( 'aria-label', text.close );
			x.addEventListener( 'click', close );
			head.appendChild( x );
		}
		panel.appendChild( head );
		if ( note ) {
			panel.appendChild( el( 'p', '', note ) );
		}
		if ( rows.length ) {
			const list = el( 'ul' );
			rows.forEach( ( r ) => {
				const li = el( 'li', 'is-' + r.state );
				li.appendChild( el( 'span', 'genisich-cache-name', r.label ) );
				li.appendChild( el( 'span', 'genisich-cache-state', text[ r.state ] || r.state ) );
				if ( r.message ) {
					li.appendChild( el( 'span', 'genisich-cache-note', r.message ) );
				}
				list.appendChild( li );
			} );
			panel.appendChild( list );
		}
		if ( boot.front && 'working' !== state && 'error' !== state ) {
			const again = el( 'button', 'genisich-cache-reload', text.reload );
			again.type = 'button';
			again.addEventListener( 'click', async () => {
				await fetch( window.location.href, { cache: 'reload', credentials: 'same-origin' } ).catch( () => null );
				window.location.reload();
			} );
			panel.appendChild( again );
		}
		live.textContent = '';
		live.appendChild( panel );
	}

	async function run( url ) {
		if ( busy ) {
			return;
		}
		busy = true;
		if ( bar ) {
			bar.classList.add( 'is-busy' );
		}
		show( text.working, 'working', [] );
		try {
			const res = await post( 'clear', url ? { url } : {} );
			const rows = res.layers.concat( await clearBrowser() );
			show( res.failed ? text.errors : text.done, res.failed ? 'errors' : 'done', rows );
		} catch ( e ) {
			show( text.error, 'error', [], e.message );
		}
		busy = false;
		if ( bar ) {
			bar.classList.remove( 'is-busy' );
		}
	}

	if ( bar ) {
		bar.addEventListener( 'click', ( e ) => {
			const link = e.target.closest( 'a' );
			if ( ! link || e.ctrlKey || e.metaKey || e.shiftKey || link.closest( '#wp-admin-bar-genisich-cache-settings' ) ) {
				return;
			}
			e.preventDefault();
			// Without a mouse, a tap opens the menu (WordPress does that), as everywhere else in the admin bar.
			if ( link.parentNode === bar && window.matchMedia( '(hover: none)' ).matches ) {
				if ( ! busy ) {
					close();
				}
				return;
			}
			bar.classList.remove( 'hover' );
			run( link.closest( '#wp-admin-bar-genisich-cache-page' ) ? boot.page || window.location.href : '' );
		} );
	}
	document.addEventListener( 'keydown', ( e ) => {
		if ( 'Escape' === e.key && ! busy && live.firstChild ) {
			close();
		}
	} );

	window.genisichClearBrowserCache = clearBrowser; // Used by the Tools tab.
}() );
