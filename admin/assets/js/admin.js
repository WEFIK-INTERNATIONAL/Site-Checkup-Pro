/**
 * Site Checkup screen.
 *
 * Plain JavaScript, no build step. All HTML goes through html``, which escapes every value unless it was made
 * by html`` itself, so results, plugin names and log lines can never inject markup.
 */
( function () {
	'use strict';

	const { __, _n, sprintf } = window.wp.i18n;
	const boot = window.genisichData || {};
	const app = document.getElementById( 'genisich-app' );
	if ( ! app ) {
		return;
	}

	const state = { tasks: [], sections: {}, backup: {}, auto: {}, server: '', loaded: false, tab: '', open: new Set(), filter: 'all', query: '', busy: new Set(), run: null, log: null, logFilter: 'all' };
	const $ = ( sel, root = app ) => root.querySelector( sel );
	const $$ = ( sel, root = app ) => Array.from( root.querySelectorAll( sel ) );

	/* ---------------------------------------------------------------- HTML */

	class Safe {
		constructor( s ) {
			this.s = s;
		}
		toString() {
			return this.s;
		}
	}
	const esc = ( v ) => String( v ).replace( /[&<>"']/g, ( c ) => ( { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ c ] ) );
	const put = ( v ) => ( v instanceof Safe ? v.s : Array.isArray( v ) ? v.map( put ).join( '' ) : null === v || undefined === v || false === v ? '' : esc( v ) );
	const html = ( parts, ...values ) => new Safe( parts.reduce( ( out, p, i ) => out + put( values[ i - 1 ] ) + p ) );
	/** Text from PHP may hold entities such as &rarr; from older messages; show the character. */
	const plain = ( s ) => new DOMParser().parseFromString( String( s || '' ), 'text/html' ).documentElement.textContent;

	const icons = {
		done: 'M5 12.5l4.5 4.5L19 7.5',
		problem: 'M12 6v7.5M12 17.5v.5',
		open: 'M9 6l6 6-6 6',
	};
	const icon = ( name ) => html`<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="${ icons[ name ] }"/></svg>`;
	const btn = ( act, label, { id = '', kind = '', data = '', key = act + ':' + id, disabled = false, context = '' } = {} ) =>
		html`<button type="button" class="sc-btn ${ kind }" data-act="${ act }" data-id="${ id }" data-value="${ data }" data-key="${ key }" ${ disabled ? new Safe( 'disabled' ) : '' }>${ label }${ context ? html`<span class="screen-reader-text"> ${ context }</span>` : '' }</button>`;

	/** Replace a panel's HTML without losing keyboard focus. */
	function paint( el, content ) {
		const key = el.contains( document.activeElement ) ? document.activeElement.dataset.key : '';
		el.innerHTML = put( content );
		if ( key ) {
			const again = el.querySelector( `[data-key="${ CSS.escape( key ) }"]` );
			if ( again && ! again.disabled ) {
				again.focus( { preventScroll: true } );
			}
		}
	}

	/* ------------------------------------------------------- Dates and words */

	const parts = ( s ) => String( s || '' ).match( /(\d+)-(\d+)-(\d+)[ T](\d+):(\d+)/ );
	const show = ( d ) => ( d && ! isNaN( d ) ? d.toLocaleString( undefined, { dateStyle: 'medium', timeStyle: 'short' } ) : '' );
	/** A date stored in the site's own time zone: shown as written. */
	const siteDate = ( s ) => {
		const m = parts( s );
		return m ? new Date( m[ 1 ], m[ 2 ] - 1, m[ 3 ], m[ 4 ], m[ 5 ] ) : null;
	};
	const utcDate = ( s ) => {
		const m = parts( s );
		return m ? new Date( Date.UTC( m[ 1 ], m[ 2 ] - 1, m[ 3 ], m[ 4 ], m[ 5 ] ) ) : null;
	};
	const ago = ( seconds ) => {
		const past = Math.max( 0, Date.now() / 1000 - seconds );
		const f = new Intl.RelativeTimeFormat( document.documentElement.lang || undefined, { numeric: 'auto' } );
		return past < 3600 ? f.format( -Math.round( past / 60 ), 'minute' ) : past < 86400 ? f.format( -Math.round( past / 3600 ), 'hour' ) : f.format( -Math.round( past / 86400 ), 'day' );
	};

	/* ------------------------------------------------------------- Requests */

	const api = ( path, method = 'GET', data, headers = {} ) => window.wp.apiFetch( Object.assign( { path: '/genioussonu-site-checkup/v1' + path, method, headers }, data ? { data } : {} ) );

	class Cancelled extends Error {}
	let password = ''; // Short-lived token from /reauth, kept in memory only.

	/** Send a change. Asks for the password or a backup confirmation when the server wants one, then carries on. */
	async function change( path, nonce, data = {}, askFirst = false ) {
		if ( askFirst && ! password ) {
			password = await askPassword();
		}
		for ( ;; ) {
			const headers = {};
			if ( nonce ) {
				headers[ 'X-GENISICH-Nonce' ] = boot.nonces[ nonce ];
			}
			if ( password ) {
				headers[ 'X-GENISICH-Reauth' ] = password;
			}
			const res = ( await api( path, 'POST', password ? Object.assign( { reauth_token: password }, data ) : data, headers ) ) || {};
			if ( res.reauth_required || res.needs_reauth ) {
				password = '';
				password = await askPassword();
			} else if ( res.backup_required || res.needs_backup ) {
				await askBackup( res.backup_info || {} );
			} else {
				return res;
			}
		}
	}

	async function load() {
		try {
			const res = await api( '/tasks' );
			state.tasks = Object.values( res.tasks || {} );
			state.sections = res.sections || {};
			state.backup = res.backup_status || {};
			state.auto = res.auto_check || {};
			state.server = res.server_type || '';
			state.loaded = true;
			state.error = '';
		} catch ( e ) {
			state.error = e.message || __( 'Results could not be loaded.', 'genioussonu-site-checkup' );
			if ( state.loaded ) {
				toast( state.error, true );
			}
		}
		render();
	}

	const task = ( id ) => state.tasks.find( ( t ) => t.id === id );
	function replace( fresh ) {
		if ( fresh ) {
			state.tasks = state.tasks.map( ( t ) => ( t.id === fresh.id ? fresh : t ) );
		}
	}

	/* --------------------------------------------------- Toasts and dialogs */

	function toast( message, bad = false ) {
		const el = document.createElement( 'div' );
		el.className = 'sc-toast' + ( bad ? ' sc-bad' : '' );
		el.textContent = plain( message );
		// Inside the open dialog, if there is one: anything outside it is covered.
		const box = document.getElementById( 'sc-toasts' );
		( $$( 'dialog[open]' ).pop() || app ).append( box );
		box.replaceChildren( ...Array.from( box.children ).slice( -1 ), el );
		setTimeout( () => el.remove(), bad ? 9000 : 5000 );
	}

	/**
	 * A native modal dialog. Resolves with the pressed button's value, or null when it was closed.
	 * `onAct( value, el )` may return false to keep it open (for example after a wrong password).
	 */
	function dialog( { title, body, buttons = [], wide = false, onOpen, onAct } ) {
		return new Promise( ( resolve ) => {
			const el = document.createElement( 'dialog' );
			const back = document.activeElement;
			el.className = 'sc-dialog' + ( wide ? ' sc-wide' : '' );
			el.setAttribute( 'aria-labelledby', 'sc-dialog-title' );
			el.innerHTML = put( html`<form method="dialog">
				<header><h2 id="sc-dialog-title">${ title }</h2><button type="button" class="sc-x" data-dismiss aria-label="${ __( 'Close', 'genioussonu-site-checkup' ) }"><span aria-hidden="true">×</span></button></header>
				<div class="sc-dialog-body">${ body }</div>
				<footer>${ buttons.map( ( b ) => html`<button type="${ b.value ? 'submit' : 'button' }" class="sc-btn ${ b.kind || '' }" ${ b.value ? new Safe( `value="${ esc( b.value ) }"` ) : new Safe( 'data-dismiss' ) }>${ b.label }</button>` ) }</footer>
			</form>` );
			let result = null;
			/** A running request cannot be recalled: ask the work to stop after it, and keep the result visible. */
			const dismiss = () => ( el.dataset.working ? ( el.dataset.stop = 1 ) : el.close() );
			el.addEventListener( 'cancel', ( e ) => {
				if ( e.target === el ) {
					e.preventDefault();
					dismiss();
				}
			} );
			el.addEventListener( 'click', ( e ) => {
				if ( e.target === el || e.target.closest( '[data-dismiss]' ) ) {
					dismiss();
				}
			} );
			el.addEventListener( 'submit', async ( e ) => {
				e.preventDefault();
				const pressed = e.submitter || el.querySelector( 'footer [type=submit]' );
				if ( ! pressed || el.dataset.working ) {
					return;
				}
				el.dataset.working = 1;
				pressed.setAttribute( 'aria-busy', 'true' );
				let answer = pressed.value;
				try {
					answer = onAct ? await onAct( pressed.value, el ) : answer;
				} catch ( err ) {
					answer = false;
					if ( ! ( err instanceof Cancelled ) ) {
						toast( err.message, true );
					}
				}
				delete el.dataset.working;
				pressed.removeAttribute( 'aria-busy' );
				if ( false !== answer ) {
					result = answer;
					el.close();
				}
			} );
			el.addEventListener( 'input', () => {
				$$( '.sc-error', el ).forEach( ( x ) => ( x.textContent = '' ) );
			} );
			el.addEventListener( 'close', () => {
				app.append( document.getElementById( 'sc-toasts' ) );
				el.remove();
				if ( back && document.contains( back ) ) {
					back.focus( { preventScroll: true } );
				}
				resolve( result );
			} );
			app.append( el );
			el.showModal();
			if ( onOpen ) {
				onOpen( el );
			}
		} );
	}
	const cancel = () => ( { label: __( 'Cancel', 'genioussonu-site-checkup' ) } );
	const close = () => ( { label: __( 'Close', 'genioussonu-site-checkup' ) } );
	const confirm = ( title, text, label, danger = false ) => dialog( { title, body: html`<p>${ text }</p>`, buttons: [ cancel(), { label, value: 'yes', kind: danger ? 'sc-btn-danger' : 'sc-btn-main' } ] } );

	async function askPassword() {
		const token = await dialog( {
			title: __( 'Password Confirmation', 'genioussonu-site-checkup' ),
			body: html`<p>${ __( 'Enter your WordPress password to authorize this action.', 'genioussonu-site-checkup' ) }</p>
				<p class="sc-field"><label for="sc-pass">${ __( 'Password', 'genioussonu-site-checkup' ) }</label><input type="password" id="sc-pass" autocomplete="current-password" autofocus /></p><p class="sc-error" role="alert"></p>`,
			buttons: [ cancel(), { label: __( 'Continue', 'genioussonu-site-checkup' ), value: 'yes', kind: 'sc-btn-main' } ],
			onAct: async ( v, el ) => {
				try {
					const res = await api( '/reauth', 'POST', { password: $( '#sc-pass', el ).value }, { 'X-GENISICH-Nonce': boot.nonces.reauth } );
					if ( res.reauth_token ) {
						return res.reauth_token;
					}
					throw new Error( res.message );
				} catch ( e ) {
					$( '.sc-error', el ).textContent = e.message || __( 'The request failed. Please try again.', 'genioussonu-site-checkup' );
					$( '#sc-pass', el ).select();
					return false;
				}
			},
		} );
		if ( ! token ) {
			throw new Cancelled();
		}
		return token;
	}

	async function askBackup( info ) {
		const ok = await dialog( {
			title: __( 'Backup Required', 'genioussonu-site-checkup' ),
			body: html`<p>${ __( 'This action modifies server files or deletes data. A backup created within the last 48 hours is required.', 'genioussonu-site-checkup' ) }</p>
				${ info.trigger_url ? html`<p><a class="sc-btn" href="${ info.trigger_url }" target="_blank" rel="noopener">${ /* translators: %s: backup plugin */ sprintf( __( 'Open %s', 'genioussonu-site-checkup' ), info.plugin_name || '' ) }</a></p>` : '' }
				<p>${ __( 'If a backup was created by the hosting provider or manually, confirm it below.', 'genioussonu-site-checkup' ) }</p>`,
			buttons: [ cancel(), { label: __( 'Confirm backup', 'genioussonu-site-checkup' ), value: 'yes', kind: 'sc-btn-main' } ],
		} );
		if ( ! ok ) {
			throw new Cancelled();
		}
		await change( '/tasks/confirm-backup', 'confirm_backup' );
	}

	/* ------------------------------------------------- What a result means */

	const GROUPS = {
		problem: { label: __( 'Issues', 'genioussonu-site-checkup' ), one: __( 'Issue', 'genioussonu-site-checkup' ) },
		fix: { label: __( 'Recommended fixes', 'genioussonu-site-checkup' ), one: __( 'Fix available', 'genioussonu-site-checkup' ) },
		you: { label: __( 'Manual review', 'genioussonu-site-checkup' ), one: __( 'Manual review', 'genioussonu-site-checkup' ) },
		optional: { label: __( 'Optional', 'genioussonu-site-checkup' ), one: __( 'Optional', 'genioussonu-site-checkup' ) },
		done: { label: __( 'Passed', 'genioussonu-site-checkup' ), one: __( 'Passed', 'genioussonu-site-checkup' ) },
		info: { label: __( 'Informational', 'genioussonu-site-checkup' ), one: __( 'Informational', 'genioussonu-site-checkup' ) },
	};

	function group( t ) {
		if ( t.problem ) {
			return 'problem';
		}
		if ( 'done' === t.status ) {
			return 'done';
		}
		if ( 'informational' === t.status || 'not_applicable' === t.status ) {
			return 'info';
		}
		if ( 'needs_host_or_manual' === t.status || 'manual' === t.kind || 'guide' === t.kind || 'check' === t.kind || 'confirm' === t.kind ) {
			return 'you';
		}
		return t.recommended ? 'fix' : 'optional';
	}
	function stateLabel( t ) {
		if ( 'applied_unverified' === t.status ) {
			return __( 'Unverified', 'genioussonu-site-checkup' );
		}
		if ( 'not_applicable' === t.status ) {
			return __( 'Not applicable', 'genioussonu-site-checkup' );
		}
		return 'check' === t.kind && 'needs_action' === t.status && ! t.problem ? __( 'Not scanned', 'genioussonu-site-checkup' ) : GROUPS[ group( t ) ].one;
	}
	const inGroup = ( g ) => state.tasks.filter( ( t ) => group( t ) === g );
	const applied = ( t ) => 'done' === t.status || 'applied_unverified' === t.status;
	const byHand = ( t ) => ! t.supports_htaccess && t.nginx_snippet && ! t.has_nginx_tier2;

	/** The one thing to press for this item, or nothing. */
	function mainAction( t ) {
		const o = { id: t.id, context: t.title, disabled: state.busy.has( t.id ) || !! state.run };
		const hot = Object.assign( { kind: 'sc-btn-main' }, o );
		if ( byHand( t ) && ! applied( t ) && 'not_applicable' !== t.status ) {
			return btn( 'rule', __( 'View snippet', 'genioussonu-site-checkup' ), o );
		}
		switch ( t.id ) {
			case 'trigger_backup':
				return applied( t ) ? '' : btn( 'backup', __( 'Confirm backup', 'genioussonu-site-checkup' ), hot );
			case 'session_governance':
				return btn( 'devices', __( 'View sessions', 'genioussonu-site-checkup' ), o );
			case 'audit_app_passwords':
				return btn( 'app-passwords', __( 'View', 'genioussonu-site-checkup' ), o );
			case 'login_url_rename':
				return btn( 'login', __( 'Configure', 'genioussonu-site-checkup' ), o );
			case 'environment_badge_check':
				return applied( t ) ? '' : btn( 'run', __( 'Confirm', 'genioussonu-site-checkup' ), o );
			case 'diagnostic_snapshot_check':
				return btn( 'support', __( 'View', 'genioussonu-site-checkup' ), o );
			case 'incident_response_contact':
				return html`<a class="sc-btn" href="#settings">${ __( 'Open Settings', 'genioussonu-site-checkup' ) }</a>`;
			case 'rotate_salts':
				return btn( 'preview', __( 'Rotate keys', 'genioussonu-site-checkup' ), o );
			case 'gsc_bing_audit':
				return html`<a class="sc-btn" href="${ t.guide_data.gsc_url }" target="_blank" rel="noopener noreferrer">${ __( 'Open Search Console', 'genioussonu-site-checkup' ) }</a>`;
		}
		if ( 'vulnerability_database_check' === t.id || 'plugin_integrity_check' === t.id || 'core_checksum_integrity' === t.id ) {
			if ( 'needs_action' === t.status && 'pending' === t.live_status && ! t.last_run_at ) {
				return html`<a class="sc-btn" href="#settings">${ __( 'Configure', 'genioussonu-site-checkup' ) }</a>`;
			}
		}
		const style = t.recommended || t.problem ? hot : o;
		if ( 'file' === t.kind ) {
			return 'not_applicable' === t.status ? '' : applied( t ) ? ( 'applied_unverified' === t.status ? btn( 'verify', __( 'Verify', 'genioussonu-site-checkup' ), o ) : '' ) : btn( 'preview', __( 'Preview changes', 'genioussonu-site-checkup' ), style );
		}
		if ( 'switch' === t.kind ) {
			return applied( t ) ? '' : btn( 'run', 'security_txt_check' === t.id ? __( 'Generate', 'genioussonu-site-checkup' ) : __( 'Enable', 'genioussonu-site-checkup' ), style );
		}
		if ( 'check' === t.kind ) {
			return btn( 'run', __( 'Re-scan', 'genioussonu-site-checkup' ), o );
		}
		if ( 'guide' === t.kind && t.guide_data && t.guide_data.link ) {
			return html`<a class="sc-btn" href="${ t.guide_data.link }" target="_blank" rel="noopener">${ __( 'Open', 'genioussonu-site-checkup' ) }<span class="screen-reader-text"> ${ t.title }</span></a>`;
		}
		return '';
	}

	/* -------------------------------------------------------------- Overview */

	const skeleton = ( n ) => html`<div class="sc-loading" role="status"><span class="screen-reader-text">${ __( 'Loading…', 'genioussonu-site-checkup' ) }</span>${ Array.from( { length: n }, () => html`<i></i>` ) }</div>`;
	const failed = () => html`<div><h2>${ __( 'Results could not be loaded', 'genioussonu-site-checkup' ) }</h2><p class="sc-lead">${ state.error }</p>${ btn( 'reload', __( 'Try again', 'genioussonu-site-checkup' ), { kind: 'sc-btn-main' } ) }</div>`;

	function overview() {
		const panel = $( '#sc-overview' );
		if ( ! state.loaded ) {
			paint( panel, state.error ? failed() : html`<div class="sc-title"><h2 id="sc-overview-title" tabindex="-1" data-key="title">${ __( 'Security Overview', 'genioussonu-site-checkup' ) }</h2></div>${ skeleton( 6 ) }` );
			return;
		}
		const fixes = inGroup( 'fix' );
		const due = state.tasks.filter( ( t ) => t.next_reminder_at && utcDate( t.next_reminder_at ) <= new Date() );
		const issues = inGroup( 'problem' ).concat( due.filter( ( t ) => ! t.problem ) );
		const figures = [ 'problem', 'fix', 'you', 'done' ];

		paint( panel, html`<div class="sc-title"><h2 id="sc-overview-title" tabindex="-1" data-key="title">${ __( 'Security Overview', 'genioussonu-site-checkup' ) }</h2>
				<div class="sc-acts">${ state.run ? html`<span class="sc-running" role="status"><progress max="${ state.run.total }" value="${ state.run.at }"></progress> <span class="sc-count">${ counting() }</span></span>${ btn( 'stop', __( 'Stop', 'genioussonu-site-checkup' ) ) }` : btn( 'run-all', __( 'Run scan', 'genioussonu-site-checkup' ) ) }
				${ fixes.length ? btn( 'fix-all', __( 'Apply recommended fixes', 'genioussonu-site-checkup' ), { kind: 'sc-btn-main', disabled: !! state.run } ) : '' }</div></div>
			<ul class="sc-figures">${ figures.map( ( g ) => html`<li class="sc-f-${ g }"><a href="#checks/${ g }"><b>${ inGroup( g ).length }</b><span>${ GROUPS[ g ].label }</span></a></li>` ) }</ul>
			<div class="sc-cols"><div>
				<h3>${ __( 'Open Issues', 'genioussonu-site-checkup' ) }</h3>
				${ issues.length ? html`<ul class="sc-list">${ issues.slice( 0, 6 ).map( ( t ) => row( t ) ) }</ul>${ issues.length > 6 ? html`<p class="sc-more"><a href="#checks/problem">${ /* translators: %d: number of issues */ sprintf( __( 'View all issues (%d)', 'genioussonu-site-checkup' ), issues.length ) }</a></p>` : '' }` : html`<p class="sc-calm">${ __( 'No issues detected', 'genioussonu-site-checkup' ) }</p>` }
				${ changes() }
				<h3>${ __( 'Status by Category', 'genioussonu-site-checkup' ) }</h3>
				${ categories() }
			</div>${ facts( due.length ) }</div>` );
	}

	function categories() {
		return html`<table class="sc-cats"><thead><tr><th scope="col">${ __( 'Category', 'genioussonu-site-checkup' ) }</th><th scope="col">${ GROUPS.done.label }</th><th scope="col">${ GROUPS.problem.label }</th><th scope="col">${ GROUPS.fix.label }</th></tr></thead><tbody>
			${ Object.entries( state.sections ).map( ( [ id, s ] ) => [ s, state.tasks.filter( ( t ) => t.section === id ) ] ).filter( ( x ) => x[ 1 ].length ).map( ( [ s, list ] ) => {
				const n = ( g ) => list.filter( ( t ) => group( t ) === g ).length;
				return html`<tr><th scope="row">${ s.label }</th><td><meter min="0" max="${ list.length }" value="${ n( 'done' ) }" aria-hidden="true"></meter> ${ /* translators: 1: passed checks, 2: all checks */ sprintf( __( '%1$d of %2$d', 'genioussonu-site-checkup' ), n( 'done' ), list.length ) }</td><td class="${ n( 'problem' ) ? 'sc-late' : '' }">${ n( 'problem' ) }</td><td>${ n( 'fix' ) }</td></tr>`;
			} ) }</tbody></table>`;
	}

	function facts( due ) {
		const b = state.backup;
		return html`<aside class="sc-facts" aria-label="${ __( 'System information', 'genioussonu-site-checkup' ) }"><dl>
			<div><dt>${ __( 'Backup', 'genioussonu-site-checkup' ) }</dt><dd>${ b.is_recent ? html`${ b.has_backup_plugin ? b.plugin_name : __( 'Confirmed manually', 'genioussonu-site-checkup' ) }<span class="sc-soft">${ ago( b.last_backup_time ) }</span>` : html`${ __( 'Not detected', 'genioussonu-site-checkup' ) }${ btn( 'backup', __( 'Confirm backup', 'genioussonu-site-checkup' ), { kind: 'sc-link', key: 'facts-backup' } ) }` }</dd></div>
			<div><dt>${ __( 'Scheduled scan', 'genioussonu-site-checkup' ) }</dt><dd>${ state.auto.on ? html`${ __( 'Enabled', 'genioussonu-site-checkup' ) }<span class="sc-soft">${ state.auto.ran_at ? /* translators: %s: time, such as "2 hours ago" */ sprintf( __( 'Last scan: %s', 'genioussonu-site-checkup' ), ago( state.auto.ran_at ) ) : __( 'First scan pending', 'genioussonu-site-checkup' ) }</span>` : html`${ __( 'Disabled', 'genioussonu-site-checkup' ) }${ btn( 'auto-on', __( 'Enable', 'genioussonu-site-checkup' ), { kind: 'sc-link' } ) }` }</dd></div>
			<div><dt>${ __( 'Scheduled reviews', 'genioussonu-site-checkup' ) }</dt><dd>${ due ? /* translators: %d: number of reminders */ sprintf( _n( '%d overdue', '%d overdue', due, 'genioussonu-site-checkup' ), due ) : __( 'None overdue', 'genioussonu-site-checkup' ) }</dd></div>
			<div><dt>${ __( 'Web server', 'genioussonu-site-checkup' ) }</dt><dd>${ { apache: 'Apache', litespeed: 'LiteSpeed', nginx: 'Nginx', iis: 'IIS' }[ state.server ] || __( 'Unknown', 'genioussonu-site-checkup' ) }<span class="sc-soft">${ [ 'apache', 'litespeed' ].includes( state.server ) ? __( 'Automated fixes supported', 'genioussonu-site-checkup' ) : __( 'Manual configuration required', 'genioussonu-site-checkup' ) }</span></dd></div>
		</dl></aside>`;
	}

	function changes() {
		const list = ( state.auto.changes || [] ).filter( ( c ) => task( c.id ) ).slice( 0, 6 );
		if ( ! state.auto.on || ! state.auto.ran_at ) {
			return '';
		}
		return html`<h3>${ __( 'Recent Changes', 'genioussonu-site-checkup' ) }</h3>
			${ list.length ? html`<ul class="sc-changes">${ list.map( ( c ) => html`<li><i class="sc-m-${ 'new' === c.type ? 'problem' : 'done' }" aria-hidden="true"></i><span>${ 'new' === c.type ? __( 'New issue:', 'genioussonu-site-checkup' ) : __( 'Resolved:', 'genioussonu-site-checkup' ) } <a href="#checks" data-act="show" data-id="${ c.id }">${ task( c.id ).title }</a></span><time>${ ago( c.at ) }</time></li>` ) }</ul>` : html`<p class="sc-calm">${ __( 'No changes detected.', 'genioussonu-site-checkup' ) }</p>` }`;
	}

	/* ---------------------------------------------------------------- Checks */

	function checks() {
		const panel = $( '#sc-checks' );
		if ( ! state.loaded ) {
			paint( panel, state.error ? failed() : skeleton( 8 ) );
			return;
		}
		if ( ! $( '.sc-tools-bar', panel ) ) {
			paint( panel, html`<div class="sc-title"><h2 id="sc-checks-title" tabindex="-1" data-key="title">${ __( 'Security Checks', 'genioussonu-site-checkup' ) }</h2><span id="sc-run"></span></div>
				<div class="sc-tools-bar"><input type="search" id="sc-search" placeholder="${ __( 'Search checks', 'genioussonu-site-checkup' ) }" aria-label="${ __( 'Search checks', 'genioussonu-site-checkup' ) }" value="${ state.query }" />
				<div class="sc-filters" role="group" aria-label="${ __( 'View', 'genioussonu-site-checkup' ) }"></div></div>
				<div id="sc-sections"></div>` );
		}
		paint( $( '#sc-run', panel ), state.run ? html`<span class="sc-count sc-soft" role="status">${ counting() }</span> ${ btn( 'stop', __( 'Stop', 'genioussonu-site-checkup' ) ) }` : btn( 'run-all', __( 'Run scan', 'genioussonu-site-checkup' ) ) );
		paint( $( '.sc-filters', panel ), [ [ 'all', __( 'All', 'genioussonu-site-checkup' ), state.tasks.length ] ].concat( Object.keys( GROUPS ).map( ( g ) => [ g, GROUPS[ g ].label, inGroup( g ).length ] ) ).filter( ( f ) => f[ 2 ] || f[ 0 ] === state.filter ).map( ( [ id, label, n ] ) => html`<button type="button" data-act="filter" data-id="${ id }" data-key="filter:${ id }" aria-pressed="${ String( id === state.filter ) }">${ label } <span>${ n }</span></button>` ) );

		const q = state.query.toLowerCase();
		const match = ( t ) => ( 'all' === state.filter || group( t ) === state.filter || state.keep === t.id ) && ( ! q || [ t.id, t.title, t.description, t.live_message ].some( ( s ) => String( s ).toLowerCase().includes( q ) ) );
		const blocks = Object.entries( state.sections ).map( ( [ id, s ] ) => [ s, state.tasks.filter( ( t ) => t.section === id && match( t ) ) ] ).filter( ( b ) => b[ 1 ].length );
		paint( $( '#sc-sections', panel ), blocks.length ? blocks.map( ( [ s, list ] ) => html`<div class="sc-section"><div class="sc-section-head"><h3>${ s.label }</h3><p class="sc-soft">${ s.desc }</p></div><ul class="sc-list">${ list.map( ( t ) => row( t ) ) }</ul></div>` ) : html`<p class="sc-calm">${ __( 'No matching results.', 'genioussonu-site-checkup' ) } ${ btn( 'clear', __( 'Clear filters', 'genioussonu-site-checkup' ), { kind: 'sc-link' } ) }</p>` );
	}

	function row( t ) {
		const g = group( t );
		const open = state.open.has( t.id );
		const uid = state.tab + '-' + t.id;
		return html`<li class="sc-row sc-g-${ g }${ open ? ' sc-open' : '' }" data-row="${ t.id }">
			<div class="sc-row-head">
				<button type="button" class="sc-row-open" data-act="toggle" data-id="${ t.id }" data-key="toggle:${ t.id }" aria-expanded="${ String( open ) }" aria-controls="sc-b-${ uid }">
					<span class="sc-mark">${ 'done' === g ? icon( 'done' ) : 'problem' === g ? icon( 'problem' ) : '' }</span>
					<span class="sc-row-text"><strong>${ t.title }</strong><span class="sc-soft">${ plain( t.live_message ) }</span></span>
					<span class="sc-state">${ stateLabel( t ) }</span>
				</button>
				<span class="sc-row-act">${ mainAction( t ) }</span>
			</div>
			<div class="sc-row-body" id="sc-b-${ uid }" ${ open ? '' : new Safe( 'hidden' ) }>${ open ? details( t ) : '' }</div>
		</li>`;
	}

	function details( t ) {
		const o = { id: t.id, context: t.title, disabled: state.busy.has( t.id ) || !! state.run };
		const more = [];
		if ( 'file' === t.kind && 'done' === t.status ) {
			more.push( btn( 'verify', __( 'Verify', 'genioussonu-site-checkup' ), o ) );
		}
		if ( t.has_diff && applied( t ) && 'rotate_salts' !== t.id ) {
			more.push( btn( 'preview', __( 'View applied rule', 'genioussonu-site-checkup' ), o ) );
		}
		if ( t.has_undo && applied( t ) ) {
			more.push( btn( 'undo', 'file' === t.kind || 'security_txt_check' === t.id ? __( 'Undo', 'genioussonu-site-checkup' ) : __( 'Disable', 'genioussonu-site-checkup' ), Object.assign( { kind: 'sc-btn-danger' }, o ) ) );
		}
		if ( 'gsc_bing_audit' === t.id ) {
			more.push( html`<a class="sc-btn" href="${ t.guide_data.bing_url }" target="_blank" rel="noopener noreferrer">${ __( 'Open Bing Webmaster Tools', 'genioussonu-site-checkup' ) }</a>` );
		}
		if ( 'security_headers_csp' === t.id && applied( t ) ) {
			more.push( btn( 'csp', __( 'View reports', 'genioussonu-site-checkup' ), o ) );
		}
		if ( [ 'scan_rogue_admins', 'scan_mu_plugins', 'scan_options_integrity' ].includes( t.id ) && t.problem ) {
			more.push( btn( 'approve', __( 'Approve', 'genioussonu-site-checkup' ), o ) );
		}
		return html`<p>${ t.description }</p>
			${ t.caution && ! applied( t ) ? html`<p class="sc-note"><strong>${ __( 'Compatibility', 'genioussonu-site-checkup' ) }</strong> ${ t.caution }</p>` : '' }
			${ findings( t ) }
			${ 'manual' === t.kind ? noteForm( t ) : '' }
			${ t.last_run_at ? html`<p class="sc-soft">${ /* translators: %s: date and time */ sprintf( 'manual' === t.kind ? __( 'Last updated: %s', 'genioussonu-site-checkup' ) : __( 'Last run: %s', 'genioussonu-site-checkup' ), show( siteDate( t.last_run_at ) ) ) }</p>` : '' }
			${ more.length ? html`<div class="sc-acts">${ more }</div>` : '' }`;
	}

	function findings( t ) {
		const d = t.live_data || {};
		if ( d.vulnerable && d.vulnerable.length ) {
			return html`<ul class="sc-finds">${ d.vulnerable.map( ( v ) => html`<li><strong>${ v.component_name || v.name || v.slug } ${ v.installed_version || v.version || '' }</strong>
				<span>${ v.advisory_title || v.title || '' }${ v.advisory_id || v.cve ? ' (' + ( v.advisory_id || v.cve ) + ')' : '' }</span>
				<span>${ v.fixed_version ? /* translators: %s: version */ sprintf( __( 'Update to version %s or later.', 'genioussonu-site-checkup' ), v.fixed_version ) : v.remediation || __( 'No patched version is available. Replacement recommended.', 'genioussonu-site-checkup' ) }</span>
				<span class="sc-soft">${ /* translators: %s: names of the sources */ sprintf( __( 'Source: %s', 'genioussonu-site-checkup' ), [].concat( v.sources_matched || v.source || [] ).join( ', ' ) ) }</span></li>` ) }</ul><p><a href="${ boot.adminUrl }update-core.php">${ __( 'Open Updates', 'genioussonu-site-checkup' ) }</a></p>`;
		}
		if ( 'detect_unwanted_plugins' === t.id && d.plugins && d.plugins.length ) {
			return html`<ul class="sc-finds">${ d.plugins.map( ( p ) => html`<li><strong>${ p.name }</strong>${ btn( 'remove-plugin', __( 'Remove', 'genioussonu-site-checkup' ), { id: p.slug, data: JSON.stringify( [ p.name, p.file || p.path || '' ] ), kind: 'sc-btn-danger', context: p.name } ) }</li>` ) }</ul>`;
		}
		const list = d.rogue_admins ? d.rogue_admins.map( ( a ) => [ a.login, a.email + ' · ' + a.reason ] )
			: d.exposed_items ? d.exposed_items.map( ( x ) => [ x.title, x.path + ( x.remediation ? ' · ' + x.remediation : '' ) ] )
				: d.closed_list ? d.closed_list.map( ( p ) => [ p.name, p.version ] ) : [];
		return list.length ? html`<ul class="sc-finds">${ list.map( ( [ a, b ] ) => html`<li><strong>${ a }</strong><span>${ plain( b ) }</span></li>` ) }</ul>` : '';
	}

	function noteForm( t ) {
		const due = utcDate( t.next_reminder_at );
		return html`<form class="sc-noteform" data-note="${ t.id }">
			<p class="sc-field"><label for="sc-n-${ t.id }">${ __( 'Note', 'genioussonu-site-checkup' ) }</label><textarea id="sc-n-${ t.id }" name="note" rows="2" data-key="note:${ t.id }">${ t.note || '' }</textarea></p>
			<p class="sc-field"><label for="sc-r-${ t.id }">${ __( 'Review reminder', 'genioussonu-site-checkup' ) }</label><select id="sc-r-${ t.id }" name="remind">
				${ due ? html`<option value="keep">${ due.toLocaleDateString() }</option>` : '' }
				<option value="">${ __( 'None', 'genioussonu-site-checkup' ) }</option><option value="1">${ __( '1 month', 'genioussonu-site-checkup' ) }</option><option value="3">${ __( '3 months', 'genioussonu-site-checkup' ) }</option><option value="6">${ __( '6 months', 'genioussonu-site-checkup' ) }</option><option value="12">${ __( '12 months', 'genioussonu-site-checkup' ) }</option></select></p>
			<label class="sc-tick"><input type="checkbox" name="done" ${ 'done' === t.status ? new Safe( 'checked' ) : '' } /> ${ __( 'Completed', 'genioussonu-site-checkup' ) }</label>
			<button type="submit" class="sc-btn sc-btn-main">${ __( 'Save', 'genioussonu-site-checkup' ) }</button>
		</form>`;
	}

	async function saveNote( form ) {
		const id = form.dataset.note;
		const f = new FormData( form );
		const remind = f.get( 'remind' );
		let when = null; // null keeps the saved reminder.
		if ( 'keep' !== remind ) {
			const d = new Date();
			d.setMonth( d.getMonth() + Number( remind || 0 ) );
			when = remind ? d.toISOString().slice( 0, 19 ).replace( 'T', ' ' ) : '';
		}
		const res = await change( `/tasks/${ id }/status`, 'update_status', { status: f.get( 'done' ) ? 'done' : 'pending', note: String( f.get( 'note' ) ).trim(), next_reminder_at: when } );
		state.keep = id;
		replace( res.task );
		toast( __( 'Saved.', 'genioussonu-site-checkup' ) );
	}

	/* ------------------------------------------------------ Running things */

	async function run( id, action = 'run' ) {
		state.busy.add( id );
		render();
		try {
			const res = await change( `/tasks/${ id }/${ action }`, 'verify' === action ? '' : action + '_task', 'verify' === action ? { force_fresh: true } : { force: true } );
			state.keep = id;
			if ( 'verify' === action ) {
				const all = await api( '/tasks' );
				state.tasks = Object.values( all.tasks );
			} else {
				replace( res.task );
			}
			if ( false === res.success || 'failed' === res.status ) {
				throw new Error( res.live_message || res.message );
			}
			return res;
		} finally {
			state.busy.delete( id );
			render();
		}
	}

	const counting = () => /* translators: 1: current, 2: total */ sprintf( __( 'Scanning %1$d of %2$d', 'genioussonu-site-checkup' ), state.run.at + 1, state.run.total );

	/** Show progress without redrawing the page, so the Stop button stays the same button under the pointer. */
	function tick( id ) {
		$$( '.sc-count' ).forEach( ( el ) => ( el.textContent = counting() ) );
		$$( 'progress' ).forEach( ( el ) => ( el.value = state.run.at ) );
		$$( `[data-row="${ id }"]` ).forEach( ( el ) => {
			if ( ! el.contains( document.activeElement ) && ! el.closest( '[hidden]' ) ) {
				el.outerHTML = put( row( task( id ) ) );
			}
		} );
	}

	async function runAll() {
		const list = state.tasks.filter( ( t ) => 'check' === t.kind ).map( ( t ) => t.id );
		const mine = ( state.run = { at: 0, total: list.length } );
		let bad = 0;
		render();
		for ( const id of list ) {
			if ( state.run !== mine ) {
				return;
			}
			try {
				replace( ( await change( `/tasks/${ id }/run`, 'run_task', { force: true } ) ).task );
			} catch ( e ) {
				bad++;
			}
			mine.at++;
			if ( state.run === mine && mine.at < mine.total ) {
				tick( id );
			}
		}
		state.run = null;
		await load();
		/* translators: %d: number of checks */
		toast( bad ? sprintf( _n( '%d check could not be completed.', '%d checks could not be completed.', bad, 'genioussonu-site-checkup' ), bad ) : __( 'Scan completed.', 'genioussonu-site-checkup' ), !! bad );
	}

	/** Show exactly what will be written, then write it. */
	async function preview( id ) {
		const t = task( id );
		const { diff } = await api( `/tasks/${ id }/diff` );
		const view = applied( t ) && 'rotate_salts' !== id;
		const salts = 'rotate_salts' === id;
		const ok = await dialog( {
			title: t.title,
			wide: true,
			body: html`<p>${ view ? /* translators: %s: file name */ sprintf( __( 'Applied block in %s:', 'genioussonu-site-checkup' ), diff.file ) : salts ? __( 'All eight authentication keys and salts in wp-config.php will be replaced. Key values are never displayed or logged.', 'genioussonu-site-checkup' ) : /* translators: %s: file name */ sprintf( __( 'The following block will be added to %s. Existing content is not modified.', 'genioussonu-site-checkup' ), diff.file ) }</p>
				${ salts ? '' : html`<pre tabindex="0"><code>${ diff.insert_block || '' }</code></pre>` }
				${ view ? '' : html`${ t.caution ? html`<p class="sc-note"><strong>${ __( 'Compatibility', 'genioussonu-site-checkup' ) }</strong> ${ t.caution }</p>` : '' }
				<p>${ salts ? __( 'The site is verified after the change and the previous file is restored automatically on failure. All users will be signed out.', 'genioussonu-site-checkup' ) : __( 'The site is verified before and after the change. The previous file is restored automatically on failure. This change can be undone.', 'genioussonu-site-checkup' ) }</p>` }`,
			buttons: view ? [ close() ] : [ cancel(), { label: salts ? __( 'Rotate keys', 'genioussonu-site-checkup' ) : __( 'Apply', 'genioussonu-site-checkup' ), value: 'yes', kind: salts ? 'sc-btn-danger' : 'sc-btn-main' } ],
		} );
		if ( ! ok ) {
			return;
		}
		const res = await run( id );
		toast( 'applied_unverified' === res.status ? __( 'Fix applied. Verification on the live site was inconclusive.', 'genioussonu-site-checkup' ) : __( 'Fix applied and verified.', 'genioussonu-site-checkup' ) );
		if ( salts ) {
			window.location.reload();
		}
	}

	/** Review several safe fixes together. Each one is still written, tested and rolled back on its own. */
	async function fixAll() {
		const list = inGroup( 'fix' ).filter( ( t ) => 'needs_action' === t.status );
		const blocks = await Promise.all( list.map( ( t ) => ( t.has_diff ? api( `/tasks/${ t.id }/diff` ).then( ( r ) => r.diff, () => null ) : null ) ) );
		let finished = false;
		await dialog( {
			title: __( 'Recommended fixes', 'genioussonu-site-checkup' ),
			wide: true,
			body: html`<p>${ __( 'Fixes are applied sequentially and verified individually. If verification fails, the change is rolled back and the process stops.', 'genioussonu-site-checkup' ) }</p>
				<ul class="sc-picks">${ list.map( ( t, i ) => html`<li data-pick="${ t.id }"><label><input type="checkbox" value="${ t.id }" checked /><span><strong>${ t.title }</strong><span class="sc-soft">${ t.description }</span>${ t.caution ? html`<span class="sc-pick-note">${ t.caution }</span>` : '' }</span></label><span class="sc-pick-state" role="status"></span>
				${ blocks[ i ] ? html`<details><summary>${ /* translators: %s: file name */ sprintf( __( 'Changes to %s', 'genioussonu-site-checkup' ), blocks[ i ].file ) }</summary><pre tabindex="0"><code>${ blocks[ i ].insert_block }</code></pre></details>` : '' }</li>` ) }</ul>`,
			buttons: [ cancel(), { label: __( 'Apply selected fixes', 'genioussonu-site-checkup' ), value: 'yes', kind: 'sc-btn-main' } ],
			onAct: async ( v, el ) => {
				if ( finished ) {
					return 'done';
				}
				const boxes = $$( 'input[type=checkbox]', el );
				const chosen = boxes.filter( ( b ) => b.checked ).map( ( b ) => b.value );
				if ( ! chosen.length ) {
					return false;
				}
				boxes.forEach( ( b ) => ( b.disabled = true ) );
				let bad = false;
				for ( const id of chosen ) {
					const li = el.querySelector( `[data-pick="${ id }"]` );
					const cell = $( '.sc-pick-state', li );
					if ( bad || el.dataset.stop ) {
						break;
					}
					cell.textContent = __( 'Applying…', 'genioussonu-site-checkup' );
					try {
						const res = await change( `/tasks/${ id }/run`, 'run_task', { force: true } );
						replace( res.task );
						if ( false === res.success || 'failed' === res.status ) {
							throw new Error( res.live_message || res.message );
						}
						cell.textContent = 'applied_unverified' === res.status ? __( 'Applied, unverified', 'genioussonu-site-checkup' ) : __( 'Applied', 'genioussonu-site-checkup' );
						li.classList.add( 'sc-picked' );
					} catch ( e ) {
						if ( e instanceof Cancelled ) {
							cell.textContent = '';
							boxes.forEach( ( b ) => ( b.disabled = false ) );
							return false;
						}
						bad = true;
						cell.textContent = plain( e.message );
						li.classList.add( 'sc-bad' );
					}
				}
				finished = true;
				const main = el.querySelector( 'footer [type=submit]' );
				main.textContent = __( 'Close', 'genioussonu-site-checkup' );
				el.querySelector( 'footer [data-dismiss]' ).hidden = true;
				render();
				return false;
			},
		} );
		render();
	}

	/* ----------------------------------------------------------------- Tools */

	const TOOLS = () => [
		[ __( 'Access', 'genioussonu-site-checkup' ), [
			[ 'login', __( 'Custom Login URL', 'genioussonu-site-checkup' ), boot.loginSlug ? /* translators: %s: address */ sprintf( __( 'Current login URL: %s', 'genioussonu-site-checkup' ), boot.homeUrl + boot.loginSlug + '/' ) : __( 'Replaces wp-login.php with a custom URL.', 'genioussonu-site-checkup' ), __( 'Configure', 'genioussonu-site-checkup' ) ],
			[ 'devices', __( 'Active Sessions', 'genioussonu-site-checkup' ), __( 'Review and terminate login sessions for the current account.', 'genioussonu-site-checkup' ), __( 'View', 'genioussonu-site-checkup' ) ],
			[ 'app-passwords', __( 'Application Passwords', 'genioussonu-site-checkup' ), __( 'Review and revoke application passwords.', 'genioussonu-site-checkup' ), __( 'View', 'genioussonu-site-checkup' ) ],
			[ 'approve', __( 'Administrator Baseline', 'genioussonu-site-checkup' ), __( 'Saves the current administrators, site URL and must-use plugins as the approved state.', 'genioussonu-site-checkup' ), __( 'Approve', 'genioussonu-site-checkup' ) ],
		] ],
		[ __( 'Diagnostics', 'genioussonu-site-checkup' ), [
			[ 'rest', __( 'REST API Endpoints', 'genioussonu-site-checkup' ), __( 'Lists registered endpoints and their access restrictions.', 'genioussonu-site-checkup' ), __( 'View', 'genioussonu-site-checkup' ) ],
			[ 'cron', __( 'Scheduled Events', 'genioussonu-site-checkup' ), __( 'Lists WP-Cron events and their status.', 'genioussonu-site-checkup' ), __( 'View', 'genioussonu-site-checkup' ) ],
			[ 'csp', __( 'CSP Violations', 'genioussonu-site-checkup' ), __( 'Displays Content Security Policy violations.', 'genioussonu-site-checkup' ), __( 'View', 'genioussonu-site-checkup' ) ],
		] ],
		[ __( 'Maintenance', 'genioussonu-site-checkup' ), [
			[ 'cache', __( 'Clear Cache', 'genioussonu-site-checkup' ), __( 'Clears WordPress, PHP, plugin, server, CDN and browser caches.', 'genioussonu-site-checkup' ), __( 'Review', 'genioussonu-site-checkup' ) ],
			[ 'database', __( 'Database Optimization', 'genioussonu-site-checkup' ), __( 'Removes excess revisions, expired transients and orphaned metadata.', 'genioussonu-site-checkup' ), __( 'Review', 'genioussonu-site-checkup' ) ],
			[ 'updates', __( 'Pending Updates', 'genioussonu-site-checkup' ), __( 'Lists available updates and upgrade notices.', 'genioussonu-site-checkup' ), __( 'View', 'genioussonu-site-checkup' ) ],
			[ 'support', __( 'System Report', 'genioussonu-site-checkup' ), __( 'Sanitized environment and configuration data for support requests.', 'genioussonu-site-checkup' ), __( 'View', 'genioussonu-site-checkup' ) ],
			[ 'environment', __( 'Environment Type', 'genioussonu-site-checkup' ), __( 'Sets the environment type displayed in the admin bar.', 'genioussonu-site-checkup' ), __( 'Configure', 'genioussonu-site-checkup' ) ],
		] ],
	];

	function tools() {
		paint( $( '#sc-tools' ), html`<h2 id="sc-tools-title" tabindex="-1">${ __( 'Tools', 'genioussonu-site-checkup' ) }</h2>
			${ TOOLS().map( ( [ title, list ] ) => html`<div class="sc-section"><div class="sc-section-head"><h3>${ title }</h3></div><ul class="sc-list">${ list.map( ( [ act, name, text, label ] ) => html`<li class="sc-row"><div class="sc-row-head"><span class="sc-row-text"><strong>${ name }</strong><span class="sc-soft">${ text }</span></span><span class="sc-row-act">${ btn( act, label, { context: name } ) }</span></div></li>` ) }</ul></div>` ) }` );
	}

	const table = ( heads, rows, empty ) => ( rows.length ? html`<div class="sc-table" tabindex="0" role="region" aria-labelledby="sc-dialog-title"><table><thead><tr>${ heads.map( ( h ) => html`<th scope="col">${ h }</th>` ) }</tr></thead><tbody>${ rows.map( ( r ) => html`<tr>${ r.map( ( c ) => html`<td>${ c }</td>` ) }</tr>` ) }</tbody></table></div>` : html`<p class="sc-calm">${ empty }</p>` );

	/** A dialog that opens at once and fills in when its data arrives. */
	function sheet( title, path, draw, extra = {} ) {
		return dialog( Object.assign( { title, wide: true, body: skeleton( 4 ), buttons: [ close() ] }, extra, {
			onOpen: async ( el ) => {
				const body = $( '.sc-dialog-body', el );
				try {
					body.innerHTML = put( draw( await api( path ), el ) );
				} catch ( e ) {
					body.innerHTML = put( html`<p class="sc-error">${ e.message }</p>` );
				}
				if ( extra.onReady ) {
					extra.onReady( el );
				}
			},
		} ) );
	}

	/** Short, readable browser name; the full string stays available on hover. */
	const browser = ( ua ) => {
		const b = ( ua.match( /(Edg|OPR|Firefox|Chrome|Safari)\// ) || [] )[ 1 ];
		const os = ( ua.match( /(Windows|Android|iPhone|iPad|Mac OS X|Linux)/ ) || [] )[ 1 ];
		return b ? ( { Edg: 'Edge', OPR: 'Opera' }[ b ] || b ) + ( os ? ', ' + os.replace( ' OS X', '' ) : '' ) : ua;
	};

	const acts = {
		reload: () => load(),
		toggle: ( id ) => {
			state.open[ state.open.has( id ) ? 'delete' : 'add' ]( id );
			render();
		},
		show: ( id ) => {
			state.filter = 'all';
			state.query = '';
			state.open.add( id );
			window.history.pushState( null, '', '#checks' );
			go( 'checks' );
			const el = $( `#sc-checks [data-row="${ id }"]` );
			if ( el ) {
				el.scrollIntoView( { block: 'center' } );
				$( '.sc-row-open', el ).focus( { preventScroll: true } );
			}
		},
		filter: ( id ) => {
			state.keep = '';
			window.location.hash = 'all' === id ? 'checks' : 'checks/' + id;
		},
		clear: () => {
			state.query = '';
			$( '#sc-search' ).value = '';
			state.filter = 'all';
			window.location.hash = 'checks';
			render();
		},
		'run-all': runAll,
		stop: () => {
			state.run = null;
			render();
		},
		'fix-all': fixAll,
		preview,
		run: async ( id ) => {
			const t = task( id );
			if ( 'switch' === t.kind && t.caution && ! ( await confirm( t.title, t.caution, 'security_txt_check' === id ? __( 'Generate', 'genioussonu-site-checkup' ) : __( 'Enable', 'genioussonu-site-checkup' ) ) ) ) {
				return;
			}
			await run( id );
			if ( 'check' !== t.kind ) {
				toast( __( 'Setting updated.', 'genioussonu-site-checkup' ) );
			}
		},
		verify: ( id ) => run( id, 'verify' ),
		undo: async ( id ) => {
			await run( id, 'undo' );
			toast( __( 'Change reverted.', 'genioussonu-site-checkup' ) );
		},
		backup: async () => {
			if ( await confirm( __( 'Confirm Backup', 'genioussonu-site-checkup' ), __( 'Confirm that a complete, restorable backup was created within the last 48 hours.', 'genioussonu-site-checkup' ), __( 'Confirm backup', 'genioussonu-site-checkup' ) ) ) {
				await change( '/tasks/confirm-backup', 'confirm_backup' );
				await load();
				toast( __( 'Backup confirmed. Valid for 48 hours.', 'genioussonu-site-checkup' ) );
			}
		},
		'auto-on': async () => {
			await change( '/settings', '', { auto_check: 1 } );
			$( '[data-setting=auto_check]' ).checked = true;
			await load();
			toast( __( 'Scheduled scan enabled.', 'genioussonu-site-checkup' ) );
		},
		approve: async () => {
			if ( await confirm( __( 'Administrator Baseline', 'genioussonu-site-checkup' ), __( 'Saves the current administrator accounts, site URL and must-use plugins as the approved state. Review the accounts under Users before continuing.', 'genioussonu-site-checkup' ), __( 'Approve', 'genioussonu-site-checkup' ) ) ) {
				await change( '/tasks/update-baseline', 'update_baseline' );
				await load();
				toast( __( 'Administrator accounts approved.', 'genioussonu-site-checkup' ) );
			}
		},
		rule: async ( id ) => {
			const t = task( id );
			await dialog( { title: t.title, wide: true, body: html`<p>${ __( 'Add this directive to the server block and reload Nginx, then verify.', 'genioussonu-site-checkup' ) }</p><pre tabindex="0"><code>${ t.nginx_snippet }</code></pre>${ t.caution ? html`<p class="sc-note"><strong>${ __( 'Compatibility', 'genioussonu-site-checkup' ) }</strong> ${ t.caution }</p>` : '' }`, buttons: [ close(), { label: __( 'Copy', 'genioussonu-site-checkup' ), value: 'copy' }, { label: __( 'Verify', 'genioussonu-site-checkup' ), value: 'test', kind: 'sc-btn-main' } ], onAct: async ( v ) => ( 'copy' === v ? ( await copy( t.nginx_snippet ), false ) : v ) } ) && ( await run( id, 'verify' ) );
		},
		'remove-plugin': async ( slug, el ) => {
			const [ name, path ] = JSON.parse( el.dataset.value );
			/* translators: %s: plugin name */
			if ( await confirm( sprintf( __( 'Remove %s?', 'genioussonu-site-checkup' ), name ), __( 'A ZIP archive is created in the uploads directory before removal. The plugin may delete its own database settings when uninstalled.', 'genioussonu-site-checkup' ), __( 'Archive and remove', 'genioussonu-site-checkup' ), true ) ) {
				const res = await change( '/tasks/delete-plugin', 'delete_plugin', { slug, plugin_path: path } );
				if ( ! res.success ) {
					throw new Error( res.message );
				}
				toast( res.message );
				await run( 'detect_unwanted_plugins' );
			}
		},
		login: async () => {
			const active = boot.loginSlug;
			await dialog( {
				title: __( 'Custom Login URL', 'genioussonu-site-checkup' ),
				body: html`<p>${ __( 'wp-login.php will be disabled and the login page will be available at the following URL.', 'genioussonu-site-checkup' ) }</p>
					<p class="sc-field"><label for="sc-slug">${ __( 'Login URL', 'genioussonu-site-checkup' ) }</label><span class="sc-prefix"><span>${ boot.homeUrl }</span><input id="sc-slug" type="text" value="${ active || '' }" autocomplete="off" spellcheck="false" autofocus /></span></p>
					<p class="sc-note"><strong>${ __( 'Recovery', 'genioussonu-site-checkup' ) }</strong> ${ __( 'To restore wp-login.php, add this constant to wp-config.php:', 'genioussonu-site-checkup' ) }<br /><code>define( 'GENISICH_DISABLE_LOGIN_RENAME', true );</code></p>
					<label class="sc-tick"><input type="checkbox" id="sc-noted" /> ${ __( 'I have recorded the new login URL and the recovery constant', 'genioussonu-site-checkup' ) }</label><p class="sc-error" role="alert"></p>`,
				buttons: [ cancel() ].concat( active ? [ { label: __( 'Restore default', 'genioussonu-site-checkup' ), value: 'reset' } ] : [], [ { label: __( 'Save login URL', 'genioussonu-site-checkup' ), value: 'save', kind: 'sc-btn-main' } ] ),
				onAct: async ( v, el ) => {
					const slug = 'reset' === v ? '' : $( '#sc-slug', el ).value.trim();
					const fail = ( m ) => ( ( $( '.sc-error', el ).textContent = plain( m ) ), false );
					if ( 'save' === v && ! slug ) {
						return fail( __( 'Enter a login URL.', 'genioussonu-site-checkup' ) );
					}
					if ( 'save' === v && ! $( '#sc-noted', el ).checked ) {
						return fail( __( 'Confirm that the new login URL and recovery constant have been recorded.', 'genioussonu-site-checkup' ) );
					}
					try {
						const res = await change( '/tasks/set-login-slug', 'set_login_slug', { slug, confirm: 'CHANGE' } );
						if ( ! res.success ) {
							return fail( res.message );
						}
						boot.loginSlug = res.slug || '';
						toast( res.message );
						await load();
						return 'done';
					} catch ( e ) {
						return e instanceof Cancelled ? false : fail( e.message );
					}
				},
			} );
		},
		cache: async () => {
			const words = { present: __( 'Detected', 'genioussonu-site-checkup' ), cleared: __( 'Cleared', 'genioussonu-site-checkup' ), requested: __( 'Requested', 'genioussonu-site-checkup' ), failed: __( 'Failed', 'genioussonu-site-checkup' ), setup: __( 'Setup required', 'genioussonu-site-checkup' ), unavailable: __( 'Not available', 'genioussonu-site-checkup' ) };
			const draw = ( r ) => table( [ __( 'Cache', 'genioussonu-site-checkup' ), __( 'Status', 'genioussonu-site-checkup' ), __( 'Details', 'genioussonu-site-checkup' ) ], r.layers.map( ( l ) => [ l.label, words[ l.state ] || l.state, l.message ] ), '' );
			await sheet( __( 'Clear Cache', 'genioussonu-site-checkup' ), '/cache', draw, {
				buttons: [ close(), { label: __( 'Clear all caches', 'genioussonu-site-checkup' ), value: 'yes', kind: 'sc-btn-main' } ],
				onAct: async ( v, el ) => {
					const res = await change( '/cache/clear', 'clear_cache' );
					if ( window.genisichClearBrowserCache ) {
						res.layers.push( await window.genisichClearBrowserCache() );
					}
					$( '.sc-dialog-body', el ).innerHTML = put( draw( res ) );
					toast( res.message, res.failed > 0 );
					return false;
				},
			} );
		},
		devices: async () => {
			await sheet( __( 'Active Sessions', 'genioussonu-site-checkup' ), '/sessions', ( r ) => table( [ __( 'Browser', 'genioussonu-site-checkup' ), __( 'IP address', 'genioussonu-site-checkup' ), __( 'Login time', 'genioussonu-site-checkup' ), '' ], ( r.sessions || [] ).map( ( s ) => [ html`<span title="${ s.ua }">${ browser( s.ua ) }</span>`, s.ip, show( utcDate( s.login_time ) ), s.is_current ? __( 'Current session', 'genioussonu-site-checkup' ) : btn( 'sign-out', __( 'Terminate', 'genioussonu-site-checkup' ), { data: s.verifier, context: browser( s.ua ) } ) ] ), __( 'No active sessions.', 'genioussonu-site-checkup' ) ), {
				buttons: [ close(), { label: __( 'Terminate all other sessions', 'genioussonu-site-checkup' ), value: 'others', kind: 'sc-btn-danger' } ],
				onAct: async () => {
					await change( '/sessions/destroy-others', 'destroy_session' );
					toast( __( 'All other sessions have been terminated.', 'genioussonu-site-checkup' ) );
					load();
					return 'done';
				},
			} );
		},
		'sign-out': async ( id, el ) => {
			await change( '/sessions/destroy', 'destroy_session', { verifier: el.dataset.value } );
			el.closest( 'tr' ).remove();
			toast( __( 'Session terminated.', 'genioussonu-site-checkup' ) );
			load();
		},
		'app-passwords': async () => {
			await sheet( __( 'Application Passwords', 'genioussonu-site-checkup' ), '/app-passwords', ( r ) => table( [ __( 'Name', 'genioussonu-site-checkup' ), __( 'User', 'genioussonu-site-checkup' ), __( 'Created', 'genioussonu-site-checkup' ), __( 'Last used', 'genioussonu-site-checkup' ), '' ], ( r.passwords || [] ).map( ( p ) => [ p.name, p.user_login, show( utcDate( p.created ) ), show( utcDate( p.last_used ) ) || p.last_used, btn( 'revoke', __( 'Revoke', 'genioussonu-site-checkup' ), { id: p.uuid, data: p.user_id, kind: 'sc-btn-danger', context: p.name } ) ] ), __( 'No application passwords in use.', 'genioussonu-site-checkup' ) ) );
		},
		revoke: async ( uuid, el ) => {
			if ( ! ( await confirm( __( 'Revoke Application Password', 'genioussonu-site-checkup' ), __( 'Applications using this password will lose access immediately.', 'genioussonu-site-checkup' ), __( 'Revoke', 'genioussonu-site-checkup' ), true ) ) ) {
				return;
			}
			const res = await change( '/app-passwords/revoke', 'revoke_app_pass', { uuid, user_id: el.dataset.value }, true );
			if ( ! res.success ) {
				throw new Error( res.message );
			}
			el.closest( 'tr' ).remove();
			toast( __( 'Application password revoked.', 'genioussonu-site-checkup' ) );
			load();
		},
		csp: () => sheet( __( 'CSP Violations', 'genioussonu-site-checkup' ), '/csp-reports', ( r ) => table( [ __( 'Time', 'genioussonu-site-checkup' ), __( 'Type', 'genioussonu-site-checkup' ), __( 'Blocked URI', 'genioussonu-site-checkup' ), __( 'Document URI', 'genioussonu-site-checkup' ) ], ( r.reports || [] ).map( ( x ) => [ show( siteDate( x.timestamp ) ) + ( x.count > 1 ? ` (${ x.count }×)` : '' ), x.violated_directive || '', x.blocked_uri || '', x.document_uri || '' ] ), __( 'No violation reports. Requires Content Security Policy (Report-Only) to be enabled.', 'genioussonu-site-checkup' ) ) ),
		cron: () => sheet( __( 'Scheduled Events', 'genioussonu-site-checkup' ), '/developer/cron-audit', ( r ) => {
			const jobs = ( r.data || r ).jobs || [];
			return table( [ __( 'Hook', 'genioussonu-site-checkup' ), __( 'Source', 'genioussonu-site-checkup' ), __( 'Next run', 'genioussonu-site-checkup' ), __( 'Recurrence', 'genioussonu-site-checkup' ) ], jobs.map( ( j ) => [ html`<code>${ j.hook }</code>`, j.source, html`${ show( new Date( j.next_run_ts * 1000 ) ) }${ j.is_overdue ? html` <b class="sc-late">${ __( 'Overdue', 'genioussonu-site-checkup' ) }</b>` : '' }${ j.is_duplicate ? html` <b class="sc-late">${ __( 'Duplicate', 'genioussonu-site-checkup' ) }</b>` : '' }`, j.schedule_display ] ), __( 'No scheduled events.', 'genioussonu-site-checkup' ) );
		} ),
		updates: () => sheet( __( 'Pending Updates', 'genioussonu-site-checkup' ), '/developer/changelog-digest', ( r ) => html`${ table( [ __( 'Name', 'genioussonu-site-checkup' ), __( 'Installed', 'genioussonu-site-checkup' ), __( 'Available', 'genioussonu-site-checkup' ), __( 'Upgrade notice', 'genioussonu-site-checkup' ) ], ( ( r.data || r ).items || [] ).map( ( u ) => [ u.name, u.current_version, u.new_version, u.upgrade_notice || '' ] ), __( 'No updates available.', 'genioussonu-site-checkup' ) ) }<p><a href="${ boot.adminUrl }update-core.php">${ __( 'Open Updates', 'genioussonu-site-checkup' ) }</a></p>` ),
		rest: () => {
			let all = [];
			const words = { public: __( 'Public', 'genioussonu-site-checkup' ), protected: __( 'Restricted', 'genioussonu-site-checkup' ), needs_review: __( 'Custom permission callback', 'genioussonu-site-checkup' ) };
			const risky = ( e ) => [ 'high', 'critical' ].includes( e.risk_level );
			const rows = ( list ) => table( [ __( 'Endpoint', 'genioussonu-site-checkup' ), __( 'Method', 'genioussonu-site-checkup' ), __( 'Source', 'genioussonu-site-checkup' ), __( 'Access', 'genioussonu-site-checkup' ) ], list.map( ( e ) => [ html`<code>${ e.route }</code>`, [].concat( e.methods || '' ).join( ', ' ), e.source || e.source_name || '', html`${ risky( e ) ? html`<b class="sc-late">${ __( 'Public write access', 'genioussonu-site-checkup' ) }</b>` : words[ e.status || e.permission_status ] || '' }<span class="sc-soft">${ e.detail || e.permission_detail || '' }</span>` ] ), __( 'No matching results.', 'genioussonu-site-checkup' ) );
			return sheet( __( 'REST API Endpoints', 'genioussonu-site-checkup' ), '/developer/rest-audit', ( r ) => {
				all = ( r.data || r ).endpoints || [];
				const order = ( e ) => ( risky( e ) ? 0 : 'needs_review' === ( e.status || e.permission_status ) ? 1 : 'public' === ( e.status || e.permission_status ) ? 2 : 3 );
				all.sort( ( a, b ) => order( a ) - order( b ) );
				return html`<input type="search" id="sc-rest-q" placeholder="${ __( 'Search endpoints or plugins', 'genioussonu-site-checkup' ) }" aria-label="${ __( 'Search endpoints or plugins', 'genioussonu-site-checkup' ) }" /><div id="sc-rest-list">${ rows( all ) }</div>`;
			}, {
				onReady: ( el ) => {
					const q = $( '#sc-rest-q', el );
					if ( q ) {
						q.addEventListener( 'input', () => {
							$( '#sc-rest-list', el ).innerHTML = put( rows( all.filter( ( e ) => ( e.route + ' ' + ( e.source || e.source_name || '' ) ).toLowerCase().includes( q.value.toLowerCase() ) ) ) );
						} );
					}
				},
			} );
		},
		database: async () => {
			let total = 0;
			const scan = ( r ) => {
				const d = ( r.data || r ).details || {};
				total = Object.values( d ).reduce( ( n, x ) => n + Number( x.count ), 0 );
				return html`${ table( [ __( 'Item', 'genioussonu-site-checkup' ), __( 'Count', 'genioussonu-site-checkup' ), __( 'Size', 'genioussonu-site-checkup' ) ], Object.values( d ).map( ( x ) => [ html`${ x.label }<span class="sc-soft">${ x.description }</span>`, x.count, x.estimated_kb + ' KB' ] ), '' ) }
					<p>${ total ? __( 'This permanently deletes the items listed above. The five most recent revisions of each post are retained. Password confirmation is required.', 'genioussonu-site-checkup' ) : __( 'No removable data detected.', 'genioussonu-site-checkup' ) }</p>`;
			};
			await sheet( __( 'Database Optimization', 'genioussonu-site-checkup' ), '/developer/db-health', scan, {
				buttons: [ close(), { label: __( 'Delete permanently', 'genioussonu-site-checkup' ), value: 'clean', kind: 'sc-btn-danger' } ],
				onReady: ( el ) => ( $( 'footer .sc-btn-danger', el ).hidden = ! total ),
				onAct: async ( v, el ) => {
					try {
						const res = await change( '/developer/db-health/clean', '', { type: 'all' }, true );
						if ( ! res.success ) {
							throw new Error( res.message );
						}
						/* translators: %d: number of items */
						toast( sprintf( _n( '%d item deleted.', '%d items deleted.', res.total_deleted, 'genioussonu-site-checkup' ), res.total_deleted ) );
						load();
						return 'done';
					} catch ( e ) {
						if ( ! ( e instanceof Cancelled ) ) {
							toast( e.message, true );
						}
						return false;
					}
				},
			} );
		},
		support: () => {
			let text = '';
			return sheet( __( 'System Report', 'genioussonu-site-checkup' ), '/developer/diagnostic-snapshot', ( r ) => {
				text = ( r.data || r ).markdown || '';
				return html`<pre tabindex="0"><code>${ text }</code></pre>`;
			}, { buttons: [ close(), { label: __( 'Copy', 'genioussonu-site-checkup' ), value: 'copy', kind: 'sc-btn-main' } ], onAct: async () => ( await copy( text ), false ) } );
		},
		environment: async () => {
			const names = { production: __( 'Production', 'genioussonu-site-checkup' ), staging: __( 'Staging', 'genioussonu-site-checkup' ), development: __( 'Development', 'genioussonu-site-checkup' ) };
			let picked = '';
			const ok = await dialog( {
				title: __( 'Environment Type', 'genioussonu-site-checkup' ),
				body: html`<fieldset class="sc-radios"><legend class="screen-reader-text">${ __( 'Environment type', 'genioussonu-site-checkup' ) }</legend>${ Object.keys( names ).map( ( k ) => html`<label class="sc-tick"><input type="radio" name="env" value="${ k }" ${ k === boot.environmentType ? new Safe( 'checked' ) : '' } /> ${ names[ k ] }</label>` ) }</fieldset><p class="sc-soft">${ __( 'Displayed in the admin bar for Site Checkup users only.', 'genioussonu-site-checkup' ) }</p>`,
				buttons: [ cancel(), { label: __( 'Save', 'genioussonu-site-checkup' ), value: 'yes', kind: 'sc-btn-main' } ],
				onAct: ( v, el ) => ( picked = el.querySelector( '[name=env]:checked' ).value ),
			} );
			if ( ok ) {
				await change( '/settings', '', { environment_type: picked } );
				boot.environmentType = picked;
				await load();
				toast( __( 'Environment type updated.', 'genioussonu-site-checkup' ) );
			}
		},
		'record-on': async () => {
			await change( '/settings', '', { record_activity: 1 } );
			$( '[data-setting=record_activity]' ).checked = true;
			boot.recordActivity = 1;
			activity();
			toast( __( 'Activity logging enabled.', 'genioussonu-site-checkup' ) );
		},
		'log-filter': ( id ) => {
			state.logFilter = id;
			activity();
		},
		'log-more': () => loadLog( true ),
		'log-csv': exportLog,
	};

	async function copy( text ) {
		try {
			await navigator.clipboard.writeText( text );
		} catch ( e ) {
			// navigator.clipboard needs HTTPS.
			const area = document.createElement( 'textarea' );
			area.value = text;
			( $$( 'dialog' ).pop() || app ).append( area );
			area.select();
			const ok = document.execCommand( 'copy' );
			area.remove();
			if ( ! ok ) {
				toast( __( 'Clipboard access was denied by the browser. Copy the text manually.', 'genioussonu-site-checkup' ), true );
				return;
			}
		}
		toast( __( 'Copied to clipboard.', 'genioussonu-site-checkup' ) );
	}

	/* -------------------------------------------------------------- Activity */

	const LOG_PAGE = 100;
	const logKind = ( l ) => ( 'login_guard' === l.task_id ? 'login' : 'site_activity' === l.task_id ? 'site' : 'checkup' );

	async function loadLog( more = false ) {
		const offset = more && state.log ? state.log.length : 0;
		const res = await api( `/audit-log?limit=${ LOG_PAGE }&offset=${ offset }` );
		const logs = res.logs || [];
		state.log = ( offset ? state.log : [] ).concat( logs );
		state.logMore = logs.length === LOG_PAGE;
		activity();
	}

	function activity() {
		const names = { all: __( 'All', 'genioussonu-site-checkup' ), checkup: __( 'Site Checkup', 'genioussonu-site-checkup' ), site: __( 'Site changes', 'genioussonu-site-checkup' ), login: __( 'Failed logins', 'genioussonu-site-checkup' ) };
		const logs = ( state.log || [] ).filter( ( l ) => 'all' === state.logFilter || logKind( l ) === state.logFilter );
		let day = '';
		paint( $( '#sc-activity' ), html`<div class="sc-title"><h2 id="sc-activity-title" tabindex="-1" data-key="title">${ __( 'Activity Log', 'genioussonu-site-checkup' ) }</h2>${ state.log && state.log.length ? btn( 'log-csv', __( 'Export CSV', 'genioussonu-site-checkup' ) ) : '' }</div>
			${ boot.recordActivity ? '' : html`<div class="sc-invite"><p><strong>${ __( 'Site activity logging is disabled.', 'genioussonu-site-checkup' ) }</strong> ${ __( 'Records plugin, theme, user and configuration changes, and administrator logins.', 'genioussonu-site-checkup' ) }</p>${ btn( 'record-on', __( 'Enable logging', 'genioussonu-site-checkup' ) ) }</div>` }
			<div class="sc-filters" role="group" aria-label="${ __( 'View', 'genioussonu-site-checkup' ) }">${ Object.keys( names ).map( ( k ) => html`<button type="button" data-act="log-filter" data-id="${ k }" data-key="log:${ k }" aria-pressed="${ String( k === state.logFilter ) }">${ names[ k ] }</button>` ) }</div>
			${ ! state.log ? skeleton( 6 ) : logs.length ? html`<ol class="sc-log">${ logs.map( ( l ) => {
				const d = siteDate( l.created_at );
				const label = d ? d.toLocaleDateString( undefined, { dateStyle: 'full' } ) : '';
				const head = label !== day ? html`<li class="sc-day"><h3>${ label }</h3></li>` : '';
				day = label;
				const site = 'site' === logKind( l );
				return html`${ head }<li class="${ 'success' === l.result ? '' : 'sc-bad' }"><time>${ d ? d.toLocaleTimeString( undefined, { timeStyle: 'short' } ) : '' }</time><span><strong>${ site ? l.message : l.title }</strong>${ site ? '' : html`<span class="sc-soft">${ l.action_label }${ 'success' === l.result ? '' : ' · ' + __( 'Failed', 'genioussonu-site-checkup' ) }${ l.message ? ' · ' + plain( l.message ) : '' }</span>` }</span><span class="sc-soft">${ 'signed_in' === l.action ? '' : l.display_name || l.user_login || ( 'login' === logKind( l ) ? __( 'Guest', 'genioussonu-site-checkup' ) : __( 'System', 'genioussonu-site-checkup' ) ) }</span></li>`;
			} ) }</ol>` : html`<p class="sc-calm">${ __( 'No activity recorded.', 'genioussonu-site-checkup' ) }</p>` }
			${ state.logMore ? html`<p>${ btn( 'log-more', __( 'Load more', 'genioussonu-site-checkup' ) ) }</p>` : '' }` );
	}

	async function exportLog() {
		const rows = [];
		for ( let offset = 0; ; offset += 500 ) {
			const { logs } = await api( `/audit-log?limit=500&offset=${ offset }` );
			rows.push( ...logs );
			if ( logs.length < 500 ) {
				break;
			}
		}
		// A leading quote stops spreadsheets from running a cell that starts like a formula.
		const cell = ( v ) => '"' + String( v || '' ).replace( /^(?=[=+\-@\t\r])/, "'" ).replace( /"/g, '""' ) + '"';
		const csv = [ [ 'Date', 'Subject', 'Action', 'Person', 'Result', 'Details' ] ].concat( rows.map( ( l ) => [ l.created_at, l.title, l.action_label, l.user_login, l.result, plain( l.message ) ] ) ).map( ( r ) => r.map( cell ).join( ',' ) ).join( '\r\n' );
		const a = document.createElement( 'a' );
		a.href = URL.createObjectURL( new Blob( [ '\ufeff' + csv ], { type: 'text/csv' } ) );
		a.download = 'site-checkup-activity.csv';
		a.click();
		setTimeout( () => URL.revokeObjectURL( a.href ), 1000 );
	}

	/* -------------------------------------------------------------- Settings */

	async function saveSettings( form ) {
		const data = {};
		$$( '[data-setting]', form ).forEach( ( el ) => {
			data[ el.dataset.setting ] = 'checkbox' === el.type ? Number( el.checked ) : el.value.trim();
		} );
		$$( '[data-secret]', form ).forEach( ( el ) => {
			if ( el.value.trim() ) {
				data[ el.dataset.secret ] = el.value.trim();
			}
		} );
		$$( '[data-remove]:checked', form ).forEach( ( el ) => {
			data[ el.dataset.remove ] = '';
		} );
		const status = $( '#sc-save-status' );
		status.textContent = __( 'Saving…', 'genioussonu-site-checkup' );
		status.className = '';
		try {
			const res = await change( '/settings', '', data );
			if ( ! res.success ) {
				throw new Error( res.message );
			}
			$$( '[data-secret]', form ).forEach( ( el ) => {
				const removed = '' === data[ el.dataset.secret ];
				if ( el.dataset.secret in data ) {
					el.value = '';
					el.placeholder = removed ? __( 'API key', 'genioussonu-site-checkup' ) : __( 'Key saved. Enter a new key to replace it.', 'genioussonu-site-checkup' );
				}
			} );
			$$( '[data-remove]', form ).forEach( ( el ) => ( el.checked = false ) );
			boot.recordActivity = data.record_activity;
			status.textContent = __( 'Saved.', 'genioussonu-site-checkup' );
			load();
		} catch ( e ) {
			status.textContent = e instanceof Cancelled ? __( 'Changes not saved.', 'genioussonu-site-checkup' ) : e.message;
			status.className = 'sc-error';
		}
	}

	/* ---------------------------------------------------- Pages and events */

	const pages = { overview, checks, tools, activity, settings: () => {} };
	/** Addresses used by earlier versions, bookmarks and the admin bar label. */
	const old = { all: 'checks', security_update: 'checks', general_check: 'checks', hardening: 'checks', advanced_protection: 'checks', regular_checks: 'checks', seo_sop: 'checks', features: 'tools', rest_api: 'tools', dev_toolkit: 'tools', audit_trail: 'activity' };

	function render() {
		pages[ state.tab ]();
	}

	function go( tab, focus = false ) {
		const changed = tab !== state.tab;
		state.tab = tab;
		$$( '[data-panel]' ).forEach( ( p ) => ( p.hidden = p.dataset.panel !== tab ) );
		$$( '[data-tab]' ).forEach( ( a ) => ( a.dataset.tab === tab ? a.setAttribute( 'aria-current', 'page' ) : a.removeAttribute( 'aria-current' ) ) );
		const current = $( '.sc-tabs [aria-current]' );
		current.parentNode.scrollLeft = current.offsetLeft - 40; // On a phone the tabs scroll sideways.
		render();
		if ( changed && 'activity' === tab ) {
			loadLog().catch( ( e ) => {
				state.log = [];
				activity();
				toast( e.message, true );
			} );
		}
		if ( changed && focus ) {
			window.scrollTo( 0, 0 );
			const h = $( `[data-panel="${ tab }"] h2` );
			if ( h ) {
				h.focus( { preventScroll: true } );
			}
		}
	}

	function route( focus = true ) {
		const [ name, part ] = window.location.hash.replace( '#', '' ).split( '/' );
		const tab = pages[ name ] ? name : old[ name ] || 'overview';
		if ( 'checks' === tab ) {
			state.filter = GROUPS[ part ] ? part : 'all';
			state.keep = '';
		}
		go( tab, focus );
	}

	app.addEventListener( 'click', async ( e ) => {
		const el = e.target.closest( '[data-act]' );
		if ( ! el || el.disabled || el.getAttribute( 'aria-busy' ) ) {
			return;
		}
		e.preventDefault();
		el.setAttribute( 'aria-busy', 'true' );
		try {
			await acts[ el.dataset.act ]( el.dataset.id, el );
		} catch ( err ) {
			if ( ! ( err instanceof Cancelled ) ) {
				toast( err.message || __( 'The request failed. Please try again.', 'genioussonu-site-checkup' ), true );
			}
		}
		el.removeAttribute( 'aria-busy' );
	} );

	app.addEventListener( 'submit', async ( e ) => {
		if ( e.target.id === 'sc-settings-form' ) {
			e.preventDefault();
			const b = e.target.querySelector( '[type=submit]' );
			b.disabled = true;
			await saveSettings( e.target );
			b.disabled = false;
		} else if ( e.target.dataset.note ) {
			e.preventDefault();
			try {
				await saveNote( e.target );
				render();
			} catch ( err ) {
				toast( err.message, true );
			}
		}
	} );

	app.addEventListener( 'input', ( e ) => {
		if ( 'sc-search' === e.target.id ) {
			state.query = e.target.value.trim();
			checks();
		}
	} );

	window.addEventListener( 'hashchange', () => route() );

	const params = new URLSearchParams( window.location.search );
	if ( 'genioussonu-site-checkup-audit' === params.get( 'page' ) && ! window.location.hash ) {
		go( 'activity' );
	} else {
		route( false );
	}
	load().then( () => {
		const id = params.get( 'task' ); // Links from Site Health and the Dashboard widget.
		if ( id && task( id ) ) {
			acts.show( id );
		}
	} );
}() );
