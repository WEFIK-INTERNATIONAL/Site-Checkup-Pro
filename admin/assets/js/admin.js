/**
 * Site Checkup admin application
 *
 * Handles client-driven sequential batch execution, optimistic task updates,
 * accessible status badges, diff preview modals, and Nginx snippet exports.
 *
 * @package Site_Checkup
 * @version 1.0.0
 */

(function () {
	'use strict';

	const { __, _n, sprintf } = window.wp.i18n;

	// Boot Guard
	let initialized = false;

	// Main App State
	const state = {
		tasks: [],
		sections: {},
		safeInstantIds: [],
		totalCount: 0,
		doneCount: 0,
		sopCoveragePct: 0,
		serverType: 'apache',
		supportsHtaccess: true,
		backupStatus: {},
		activeTab: 'overview',
		filterSection: '',
		filterLevel: '',
		filterStatus: '',
		filterSort: 'default',
		searchQuery: '',
		loading: true,
		loadError: null,
		batchRunning: false,
		batchQueue: [],
		batchTotal: 0,
		batchIndex: 0,
		pendingActionTask: null,
		pendingDeletePlugin: null,
		reauthToken: null,
		reauthExpiresAt: 0,
		justUpdatedTaskId: null,
		restData: null,
		restLoading: false,
		restFilter: 'all',
		restSearch: '',
		diagnosticMarkdown: '',
		diagnosticLoading: false,
		previouslyFocusedElement: null,
		modalReturnFocus: null,
		sectionRunVisible: false,
	};

	// DOM Elements Cache
	const dom = {};

	/**
	 * Non-blocking, accessible toast notifications system
	 */
	function showToast(type, title, message, duration = 4500) {
		const container = document.getElementById('genisich-toast-container');
		if (!container) return;
		const toast = document.createElement('div');
		toast.className = `genisich-toast genisich-toast-${type || 'info'}`;
		toast.setAttribute('role', 'alert');
		let icon = 'dashicons-info';
		if (type === 'success') icon = 'dashicons-yes-alt';
		if (type === 'error' || type === 'critical') icon = 'dashicons-warning';
		if (type === 'attention' || type === 'warning') icon = 'dashicons-flag';

		toast.innerHTML = `
			<span class="dashicons ${icon} genisich-toast-icon" aria-hidden="true"></span>
			<div class="genisich-toast-body">
				${title ? `<strong class="genisich-toast-title">${escapeHtml(title)}</strong>` : ''}
				<span class="genisich-toast-message">${escapeHtml(message || '')}</span>
			</div>
			<button type="button" class="genisich-toast-dismiss" aria-label="${ __( 'Dismiss notification', 'genioussonu-site-checkup' ) }">
				<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
			</button>
		`;
		const dismissBtn = toast.querySelector('.genisich-toast-dismiss');
		const removeToast = () => {
			toast.classList.add('genisich-toast-hiding');
			setTimeout(() => toast.remove(), 220);
		};
		if (dismissBtn) dismissBtn.addEventListener('click', removeToast);
		container.appendChild(toast);
		if (duration > 0) {
			setTimeout(removeToast, duration);
		}
	}

	// Safe non-blocking fallback for any legacy alert calls
	const alert = (msg) => showToast('info', __( 'Notice', 'genioussonu-site-checkup' ), msg);

	/**
	 * Retrieve active session-bound re-auth token if still within trusted window
	 */
	function getActiveReauthToken() {
		if (state.reauthToken && state.reauthExpiresAt > Date.now()) {
			return state.reauthToken;
		}
		try {
			const stored = sessionStorage.getItem('genisich_reauth_token');
			const expires = parseInt(sessionStorage.getItem('genisich_reauth_expires') || '0', 10);
			if (stored && expires > Date.now()) {
				state.reauthToken = stored;
				state.reauthExpiresAt = expires;
				return stored;
			}
		} catch (_) {}
		return null;
	}

	/**
	 * Set re-auth token with 20-30 minute trusted window
	 */
	function setReauthToken(token, expiresInSeconds = 1800) {
		const expiresAt = Date.now() + (expiresInSeconds * 1000);
		state.reauthToken = token;
		state.reauthExpiresAt = expiresAt;
		try {
			sessionStorage.setItem('genisich_reauth_token', token);
			sessionStorage.setItem('genisich_reauth_expires', expiresAt.toString());
		} catch (_) {}
	}

	/**
	 * Clear re-auth token on expiration or explicit rejection
	 */
	function clearReauthToken() {
		state.reauthToken = null;
		state.reauthExpiresAt = 0;
		try {
			sessionStorage.removeItem('genisich_reauth_token');
			sessionStorage.removeItem('genisich_reauth_expires');
		} catch (_) {}
	}

	/**
	 * Helper: Identify read-only instant scanner/audit tasks
	 */
	function isScannerTask(task) {
		if (!task || task.automation_level !== 'A' || task.sub_type !== 'instant') {
			return false;
		}
		const runtimeActionIds = [
			'trigger_backup',
			'toggle_auto_updates',
			'disable_xmlrpc',
			'restrict_rest_api',
			'block_user_enumeration',
			'login_hardening',
			'hide_wordpress_fingerprint',
			'strip_script_versions',
			'security_headers_csp',
			'admin_notice_focus_mode'
		];
		return runtimeActionIds.indexOf(task.id) === -1;
	}

	/**
	 * Resilient REST API caller with automatic nonce injection & native fetch fallback
	 */
	/** Routes that answer HTTP 200 with { success: false } report a failure that must not read as success. */
	function ensureOk(res) {
		if (res && res.success === false) {
			throw new Error(res.message || __( 'The action did not complete.', 'genioussonu-site-checkup' ));
		}
		return res;
	}

	async function apiCall(options) {
		const path = options.path;
		const method = options.method || 'GET';
		const data = options.data || null;
		const headers = Object.assign({}, options.headers || {});

		// Ensure standard WP REST nonce is present for cookie authentication
		if (window.genisichData && window.genisichData.nonce && !headers['X-WP-Nonce']) {
			headers['X-WP-Nonce'] = window.genisichData.nonce;
		}

		// Every state-changing route also needs its action nonce; attach it here so no caller can forget it.
		if (!headers['X-GENISICH-Nonce'] && window.genisichData && window.genisichData.nonces) {
			const routePath = path.split('?')[0];
			const actionNonces = [
				[/\/tasks\/[^/]+\/run$/, 'run_task'],
				[/\/tasks\/[^/]+\/undo$/, 'undo_task'],
				[/\/tasks\/[^/]+\/status$/, 'update_status'],
				[/\/tasks\/set-login-slug$/, 'set_login_slug'],
				[/\/tasks\/delete-plugin$/, 'delete_plugin'],
				[/\/tasks\/confirm-backup$/, 'confirm_backup'],
				[/\/tasks\/update-baseline$/, 'update_baseline'],
				[/\/tasks\/restore-plugin$/, 'restore_plugin'],
				[/\/notices\/(dismiss|reset)$/, 'dismiss_notice'],
				[/\/integrity\/scan$/, 'integrity_scan'],
				[/\/reauth$/, 'reauth'],
				[/\/sessions\/destroy(-others)?$/, 'destroy_session'],
				[/\/app-passwords\/revoke$/, 'revoke_app_pass'],
			];
			const match = actionNonces.find(([pattern]) => pattern.test(routePath));
			if (match && window.genisichData.nonces[match[1]]) {
				headers['X-GENISICH-Nonce'] = window.genisichData.nonces[match[1]];
			}
		}

		// Automatically attach active trusted reauth token if present
		const activeReauth = getActiveReauthToken();
		if (activeReauth && !headers['X-GENISICH-Reauth']) {
			headers['X-GENISICH-Reauth'] = activeReauth;
		}

		// Try window.wp.apiFetch first if available
		if (window.wp && typeof window.wp.apiFetch === 'function') {
			try {
				const apiFetchOpts = {
					path: path,
					method: method,
					headers: headers,
				};
				if (data && method !== 'GET') {
					apiFetchOpts.data = data;
				}
				return await window.wp.apiFetch(apiFetchOpts);
			} catch (fetchErr) {
				// If server returned structured WP_Error with code and message, re-throw it
				if (fetchErr && fetchErr.code && fetchErr.message) {
					throw fetchErr;
				}
				// Otherwise fall through to native fetch fallback
				console.warn('wp.apiFetch encountered an error, attempting native fetch fallback:', fetchErr);
			}
		}

		// Native fetch fallback
		const baseUrl = (window.genisichData && window.genisichData.restUrl)
			? window.genisichData.restUrl.replace(/\/$/, '')
			: '/wp-json/genioussonu-site-checkup/v1';
		const relativePath = path.replace(/^\/genioussonu-site-checkup\/v1/, '');
		const fullUrl = baseUrl + relativePath;

		const fetchOptions = {
			method: method,
			headers: Object.assign({
				'Accept': 'application/json',
				'Content-Type': 'application/json',
			}, headers),
			credentials: 'same-origin',
		};

		if (data && method !== 'GET') {
			fetchOptions.body = JSON.stringify(data);
		}

		const response = await fetch(fullUrl, fetchOptions);
		let responseData = {};
		try {
			responseData = await response.json();
		} catch (_) {
			responseData = {};
		}

		if (!response.ok) {
			const msg = responseData.message || ('Server error (' + response.status + ')');
			const err = new Error(msg);
			err.status = response.status;
			err.code = responseData.code;
			throw err;
		}

		return responseData;
	}

	/**
	 * Apply tasks catalog payload into local state and refresh views
	 */
	function applyTasksPayload(res) {
		if (!res) return;
		state.tasks = Array.isArray(res.tasks) ? res.tasks : Object.values(res.tasks || {});
		state.sections = res.sections || {};
		state.safeInstantIds = res.safe_instant_ids || [];
		state.totalCount = res.total_count || state.tasks.length || 0;
		state.doneCount = res.done_count || 0;
		state.sopCoveragePct = res.sop_coverage_pct || 0;
		if (res.server_type) state.serverType = res.server_type;
		if (typeof res.supports_htaccess !== 'undefined') state.supportsHtaccess = res.supports_htaccess;
		state.backupStatus = res.backup_status || {};
		state.loading = false;
		state.loadError = null;

		updateKpis();
		renderViews();
	}

	/**
	 * Initialize Application
	 */
	function init() {
		if (initialized) return;

		cacheDom();
		if (!dom.app) return;
		initialized = true;

		// Setup nonce middleware on wp.apiFetch if available
		if (window.wp && window.wp.apiFetch && window.wp.apiFetch.createNonceMiddleware && window.genisichData && window.genisichData.nonce) {
			try {
				window.wp.apiFetch.use(window.wp.apiFetch.createNonceMiddleware(window.genisichData.nonce));
			} catch (_) {}
		}

		bindEvents();

		// Hydrate immediately from server-rendered initial data (Zero-latency UI render)
		if (window.genisichData && window.genisichData.initialData && window.genisichData.initialData.tasks) {
			applyTasksPayload(window.genisichData.initialData);
		} else {
			state.loading = true;
			loadTasks();
		}

		// Same-page #tab links (e.g. the admin bar badge while already on the dashboard).
		window.addEventListener('hashchange', () => {
			const tab = (window.location.hash || '').replace('#', '');
			if (tab && tab !== state.activeTab && document.querySelector(`.genisich-tab[data-tab="${CSS.escape(tab)}"]`)) {
				switchTab(tab);
			}
		});

		// Deep links: the "Audit Log" submenu and #tab URLs (e.g. #settings from the admin bar badge).
		const params = new URLSearchParams(window.location.search);
		const hashTab = (window.location.hash || '').replace('#', '');
		const deepTask = params.get('task');
		if (deepTask) {
			// A link to one check (from the Dashboard widget or Site Health): show the full list filtered to it.
			switchTab('all');
			if (dom.searchTasks) dom.searchTasks.value = deepTask;
			state.searchQuery = deepTask;
			renderTasksTable();
		} else if (params.get('page') === 'genioussonu-site-checkup-audit') {
			switchTab('audit_trail');
		} else if (hashTab && document.querySelector(`.genisich-tab[data-tab="${CSS.escape(hashTab)}"]`)) {
			switchTab(hashTab);
		}
		initReviewPrompt();
	}

	/**
	 * Cache DOM elements
	 */
	function cacheDom() {
		dom.app = document.getElementById('genisich-app');
		if (!dom.app) return;

		// Panels
		dom.panelOverview = document.getElementById('genisich-panel-overview');
		dom.panelTasks = document.getElementById('genisich-panel-tasks');
		dom.panelFeatures = document.getElementById('genisich-panel-features');
		dom.panelAudit = document.getElementById('genisich-panel-audit');
		dom.panelSettings = document.getElementById('genisich-panel-settings');
		dom.panelRestApi = document.getElementById('genisich-panel-rest-api');
		dom.panelDevToolkit = document.getElementById('genisich-panel-dev-toolkit');

		// Section Banner
		dom.currentSecIcon = document.getElementById('genisich-current-sec-icon');
		dom.currentSecTitle = document.getElementById('genisich-current-sec-title');
		dom.currentSecDesc = document.getElementById('genisich-current-sec-desc');
		dom.currentSecBadge = document.getElementById('genisich-current-sec-badge');
		dom.btnRunSection = document.getElementById('genisich-btn-run-section');
		dom.searchTasks = document.getElementById('genisich-search-tasks');

		// Task Table & Audit
		dom.tbody = document.getElementById('genisich-tasks-tbody');
		dom.tableWrapper = document.getElementById('genisich-tasks-table-wrapper');
		dom.auditView = document.getElementById('genisich-audit-view');
		dom.auditTbody = document.getElementById('genisich-audit-tbody');

		// KPIs
		dom.kpiCoverage = document.getElementById('genisich-kpi-coverage');
		dom.kpiFraction = document.getElementById('genisich-kpi-fraction');
		dom.coverageBar = document.getElementById('genisich-coverage-bar');
		dom.kpiServer = document.getElementById('genisich-kpi-server');
		dom.kpiBackupName = document.getElementById('genisich-kpi-backup-name');
		dom.kpiReminders = document.getElementById('genisich-kpi-reminders');

		// Batch Banner
		dom.batchBanner = document.getElementById('genisich-batch-banner');
		dom.batchText = document.getElementById('genisich-batch-text');
		dom.batchCount = document.getElementById('genisich-batch-count');
		dom.batchProgress = document.getElementById('genisich-batch-progress');
		dom.batchCancel = document.getElementById('genisich-batch-cancel');

		// Actions & Filters
		dom.btnBatchRun = document.getElementById('genisich-btn-batch-run');
		dom.btnConfirmBackup = document.getElementById('genisich-btn-confirm-backup');
		dom.btnUpdateBaseline = document.getElementById('genisich-btn-update-baseline');
		dom.searchClear = document.getElementById('genisich-search-clear');
		dom.filterSection = document.getElementById('genisich-filter-section');
		dom.filterLevel = document.getElementById('genisich-filter-level');
		dom.filterStatus = document.getElementById('genisich-filter-status');
		dom.filterSort = document.getElementById('genisich-filter-sort');
		dom.tabs = document.querySelectorAll('.genisich-tab');

		// Header Badges & Score Pill
		dom.headerScorePct = document.getElementById('genisich-header-score-pct');

		// Side Drawer (Findings & Evidence Trail)
		dom.drawer = document.getElementById('genisich-drawer');
		dom.drawerBackdrop = document.getElementById('genisich-drawer-backdrop');
		dom.drawerClose = document.getElementById('genisich-drawer-close');
		dom.drawerTitle = document.getElementById('genisich-drawer-title');
		dom.drawerLevelChip = document.getElementById('genisich-drawer-level-chip');
		dom.drawerBody = document.getElementById('genisich-drawer-body');
		dom.drawerFooter = document.getElementById('genisich-drawer-footer');

		// Sticky Bulk Action Bar
		dom.stickyBulkBar = document.getElementById('genisich-sticky-bulk-bar');
		dom.stickyBulkTitle = document.getElementById('genisich-sticky-bulk-title');
		dom.stickyBulkDesc = document.getElementById('genisich-sticky-bulk-desc');
		dom.stickyProgressWrap = document.getElementById('genisich-sticky-progress-wrap');
		dom.stickyProgressText = document.getElementById('genisich-sticky-progress-text');
		dom.stickyProgressCount = document.getElementById('genisich-sticky-progress-count');
		dom.stickyProgressFill = document.getElementById('genisich-sticky-progress-fill');
		dom.btnStickyBatchRun = document.getElementById('genisich-btn-sticky-batch-run');
		dom.btnStickyBatchCancel = document.getElementById('genisich-btn-sticky-batch-cancel');

		// Toast Container
		dom.toastContainer = document.getElementById('genisich-toast-container');

		// Quick Action buttons on Overview
		dom.btnQuickLoginUrl = document.getElementById('genisich-btn-quick-login-url');
		dom.btnQuickSessions = document.getElementById('genisich-btn-quick-sessions');

		// Features Panel Controls
		dom.featLoginSlug = document.getElementById('genisich-feat-login-slug');
		dom.btnSaveFeatLogin = document.getElementById('genisich-btn-save-feature-login');
		dom.btnResetFeatLogin = document.getElementById('genisich-btn-reset-feature-login');
		dom.btnFeatViewSessions = document.getElementById('genisich-btn-feat-view-sessions');
		dom.btnFeatDestroySessions = document.getElementById('genisich-btn-feat-destroy-sessions');
		dom.btnFeatAppPasswords = document.getElementById('genisich-btn-feat-app-passwords');
		dom.btnFeatCspReports = document.getElementById('genisich-btn-feat-csp-reports');
		dom.btnFeatUpdateBaseline = document.getElementById('genisich-btn-feat-update-baseline');

		// Modals
		dom.modalDiff = document.getElementById('genisich-modal-diff');
		dom.diffFileTarget = document.getElementById('genisich-diff-file-target');
		dom.diffContent = document.getElementById('genisich-diff-content');
		dom.diffUndoNote = document.getElementById('genisich-diff-undo-note');
		dom.btnDiffConfirm = document.getElementById('genisich-btn-diff-confirm-run');

		dom.modalNginx = document.getElementById('genisich-modal-nginx');
		dom.nginxCode = document.getElementById('genisich-nginx-code');
		dom.btnCopyNginx = document.getElementById('genisich-btn-copy-nginx');

		dom.modalBackup = document.getElementById('genisich-modal-backup');
		dom.backupTriggerLink = document.getElementById('genisich-backup-trigger-link');
		dom.backupTriggerText = document.getElementById('genisich-backup-trigger-text');
		dom.btnConfirmManualBackupModal = document.getElementById('genisich-btn-confirm-manual-backup-modal');

		dom.modalNote = document.getElementById('genisich-modal-note');
		dom.noteModalTitle = document.getElementById('genisich-note-modal-title');
		dom.noteTaskDesc = document.getElementById('genisich-note-task-desc');
		dom.taskNote = document.getElementById('genisich-task-note');
		dom.taskReminder = document.getElementById('genisich-task-reminder');
		dom.btnSaveNote = document.getElementById('genisich-btn-save-note');

		// Passgen in Note Modal
		dom.passgenBox = document.getElementById('genisich-passgen-box');
		dom.generatedPass = document.getElementById('genisich-generated-pass');
		dom.btnGenPass = document.getElementById('genisich-btn-gen-pass');
		dom.btnCopyPass = document.getElementById('genisich-btn-copy-pass');

		dom.modalLoginRename = document.getElementById('genisich-modal-login-rename');
		dom.inputLoginSlug = document.getElementById('genisich-input-login-slug');
		dom.inputLoginConfirm = document.getElementById('genisich-input-login-confirm');
		dom.btnConfirmLoginRename = document.getElementById('genisich-btn-confirm-login-rename');

		dom.modalDeletePlugin = document.getElementById('genisich-modal-delete-plugin');
		dom.deletePluginName = document.getElementById('genisich-delete-plugin-name');
		dom.deletePluginSlug = document.getElementById('genisich-delete-plugin-slug');
		dom.btnConfirmDeletePlugin = document.getElementById('genisich-btn-confirm-delete-plugin');

		// Advanced Protection & Re-auth Modals
		dom.modalReauth = document.getElementById('genisich-modal-reauth');
		dom.reauthPassword = document.getElementById('genisich-reauth-password');
		dom.reauthErrorBox = document.getElementById('genisich-reauth-error-box');
		dom.reauthErrorMessage = document.getElementById('genisich-reauth-error-message');
		dom.btnReauthSubmit = document.getElementById('genisich-btn-reauth-submit');

		dom.modalSessions = document.getElementById('genisich-modal-sessions');
		dom.sessionsTbody = document.getElementById('genisich-sessions-tbody');
		dom.btnDestroyOtherSessions = document.getElementById('genisich-btn-destroy-other-sessions');

		// Standardized Confirmation Modal
		dom.modalConfirm = document.getElementById('genisich-modal-confirm');
		dom.confirmTitleText = document.getElementById('genisich-confirm-title-text');
		dom.confirmIcon = document.getElementById('genisich-confirm-icon');
		dom.confirmMessage = document.getElementById('genisich-confirm-message');
		dom.confirmNotice = document.getElementById('genisich-confirm-notice');
		dom.confirmNoticeText = document.getElementById('genisich-confirm-notice-text');
		dom.btnConfirmCancel = document.getElementById('genisich-btn-confirm-cancel');
		dom.btnConfirmSubmit = document.getElementById('genisich-btn-confirm-submit');

		dom.modalAppPasswords = document.getElementById('genisich-modal-app-passwords');
		dom.appPasswordsTbody = document.getElementById('genisich-app-passwords-tbody');

		dom.modalCspReports = document.getElementById('genisich-modal-csp-reports');
		dom.cspTbody = document.getElementById('genisich-csp-tbody');

		// Settings Modal
		dom.btnOpenSettings = document.getElementById('genisich-btn-open-settings');
		dom.btnCloseSettings = document.getElementById('genisich-btn-close-settings');
		dom.btnCancelSettings = document.getElementById('genisich-btn-cancel-settings');







		// Posture Hero & Gauge
		dom.posturePct = document.getElementById('genisich-posture-pct');
		dom.postureGrade = document.getElementById('genisich-posture-grade');
		dom.postureStatsText = document.getElementById('genisich-posture-stats-text');
		dom.gaugeCircle = document.getElementById('genisich-gauge-circle');
		dom.btnHeroRunSafe = document.getElementById('genisich-btn-hero-run-safe');
		dom.btnHeroViewAll = document.getElementById('genisich-btn-hero-view-all');

		// Attention queue on Overview
		dom.overviewAttention = document.getElementById('genisich-overview-attention');
		dom.attentionCount = document.getElementById('genisich-attention-count');
		dom.attentionItems = document.getElementById('genisich-attention-items');

		// In-page Settings






		dom.pageSettingsSaveStatus = document.getElementById('genisich-page-settings-save-status');
		dom.btnPageSaveSettings = document.getElementById('genisich-btn-page-save-settings');

		// REST API Security Auditor Controls
		dom.btnRefreshRestAudit = document.getElementById('genisich-btn-refresh-rest-audit');
		dom.restStatTotal = document.getElementById('genisich-rest-stat-total');
		dom.restStatProtected = document.getElementById('genisich-rest-stat-protected');
		dom.restStatPublic = document.getElementById('genisich-rest-stat-public');
		dom.restStatHigh = document.getElementById('genisich-rest-stat-high');
		dom.restSearch = document.getElementById('genisich-rest-search');
		dom.restTbody = document.getElementById('genisich-rest-tbody');
		dom.restFilterBtns = document.querySelectorAll('[data-rest-filter]');

		// Developer Toolkit Controls
		dom.devEnvSelect = document.getElementById('genisich-dev-env-select');
		dom.btnSaveEnv = document.getElementById('genisich-btn-save-env');
		dom.devEnvHelp = document.getElementById('genisich-dev-env-help');
		dom.btnCopyDiagnostic = document.getElementById('genisich-btn-copy-diagnostic');
		dom.btnViewDiagnostic = document.getElementById('genisich-btn-view-diagnostic');
		dom.modalDiagnostic = document.getElementById('genisich-modal-diagnostic');
		dom.diagnosticContent = document.getElementById('genisich-diagnostic-content');
		dom.btnDiagnosticModalCopy = document.getElementById('genisich-btn-diagnostic-modal-copy');
		dom.devCronSummary = document.getElementById('genisich-dev-cron-summary');
		dom.btnRefreshCron = document.getElementById('genisich-btn-refresh-cron');
		dom.devDbSummary = document.getElementById('genisich-dev-db-summary');
		dom.btnCleanDb = document.getElementById('genisich-btn-clean-db');
		dom.devMigrationSummary = document.getElementById('genisich-dev-migration-summary');
		dom.btnCheckMigration = document.getElementById('genisich-btn-check-migration');
		dom.devChangelogSummary = document.getElementById('genisich-dev-changelog-summary');
		dom.btnRefreshDigest = document.getElementById('genisich-btn-refresh-digest');
	}

	/**
	 * Bind UI event listeners
	 */
	function bindEvents() {
		if (!dom.app) return;

		// 1. Delegated Click Listener on dom.app for 100% reliable interaction across re-renders
		dom.app.addEventListener('click', (e) => {
			// A chosen menu item may open a dialog or the drawer; the menu must not stay open behind it.
			if (e.target.closest('.genisich-overflow-dropdown [role="menuitem"]')) {
				closeAllOverflowMenus();
			}

			// Tab buttons (.genisich-tab)
			const tabBtn = e.target.closest('.genisich-tab');
			if (tabBtn) {
				e.preventDefault();
				const targetTab = tabBtn.getAttribute('data-tab');
				if (targetTab) switchTab(targetTab);
				return;
			}

			// Overview category card buttons [data-open-tab]
			const openTabBtn = e.target.closest('[data-open-tab]');
			if (openTabBtn) {
				e.preventDefault();
				e.stopPropagation();
				const targetTab = openTabBtn.getAttribute('data-open-tab');
				if (targetTab) switchTab(targetTab);
				return;
			}

			// Overview category cards (.genisich-category-card)
			const catCard = e.target.closest('.genisich-category-card');
			if (catCard && !e.target.closest('button, a')) {
				const targetSec = catCard.getAttribute('data-section-target');
				if (targetSec) switchTab(targetSec);
				return;
			}

			// Attention item Go / Inspect button (.genisich-attention-go-btn)
			const attGoBtn = e.target.closest('.genisich-attention-go-btn');
			if (attGoBtn) {
				e.preventDefault();
				const targetSec = attGoBtn.getAttribute('data-go-section') || 'all';
				const targetTaskId = attGoBtn.getAttribute('data-go-task') || '';
				switchTab(targetSec, true);
				if (targetTaskId && dom.searchTasks) {
					dom.searchTasks.value = targetTaskId;
					state.searchQuery = targetTaskId;
					renderTasksTable();
				}
				return;
			}

			// Modal close buttons [data-close-modal]
			const closeBtn = e.target.closest('[data-close-modal]');
			if (closeBtn) {
				e.preventDefault();
				closeTopModal();
				return;
			}

			// Table Row Actions: Verify Button ("Check Now")
			const verifyBtn = e.target.closest('.genisich-btn-verify');
			if (verifyBtn) {
				e.preventDefault();
				const id = verifyBtn.getAttribute('data-id');
				if (id) verifyTask(id, verifyBtn);
				return;
			}

			// Table Row Actions: Run Button
			const runBtn = e.target.closest('.genisich-btn-run');
			if (runBtn) {
				e.preventDefault();
				const id = runBtn.getAttribute('data-id');
				const runTarget = state.tasks.find(t => t.id === id);
				// Changes to server files are always shown first; the preview's own button applies them.
				if (runTarget && runTarget.sub_type === 'writes_files' && runTarget.has_diff) {
					openDiffModal(id);
				} else if (id) {
					runTask(id, runBtn);
				}
				return;
			}

			// Table Row Actions: Undo Button
			const undoBtn = e.target.closest('.genisich-btn-undo');
			if (undoBtn) {
				e.preventDefault();
				const id = undoBtn.getAttribute('data-id');
				if (id) undoTask(id, undoBtn);
				return;
			}

			// Table Row Actions: Diff Button
			const diffBtn = e.target.closest('.genisich-btn-diff');
			if (diffBtn) {
				e.preventDefault();
				const id = diffBtn.getAttribute('data-id');
				if (id) openDiffModal(id);
				return;
			}

			// Table Row Actions: Nginx Snippet Button
			const nginxBtn = e.target.closest('.genisich-btn-view-nginx');
			if (nginxBtn) {
				e.preventDefault();
				const id = nginxBtn.getAttribute('data-id');
				if (id) openNginxModal(id);
				return;
			}

			// Table Row Actions: Note / Mark Done Button
			const noteBtn = e.target.closest('.genisich-btn-open-note');
			if (noteBtn) {
				e.preventDefault();
				const id = noteBtn.getAttribute('data-id');
				if (id) openNoteModal(id);
				return;
			}

			// Table Row Actions: Login Rename Button
			const openLoginRenameBtn = e.target.closest('.genisich-btn-open-login-rename');
			if (openLoginRenameBtn) {
				e.preventDefault();
				openModal(dom.modalLoginRename);
				return;
			}

			// Table Row Actions: Sessions Modal Button
			const openSessionsBtn = e.target.closest('.genisich-btn-open-sessions');
			if (openSessionsBtn) {
				e.preventDefault();
				loadSessions();
				return;
			}

			// Table Row Actions: App Passwords Modal Button
			const openAppPassBtn = e.target.closest('.genisich-btn-open-app-passwords');
			if (openAppPassBtn) {
				e.preventDefault();
				loadAppPasswords();
				return;
			}

			// Table Row Actions: CSP Reports Modal Button
			const openCspBtn = e.target.closest('.genisich-btn-open-csp-reports');
			if (openCspBtn) {
				e.preventDefault();
				loadCspReports();
				return;
			}

			// Table Row Actions: Open Delete Plugin Modal
			const openDelPluginBtn = e.target.closest('.genisich-btn-open-delete-plugin');
			if (openDelPluginBtn) {
				e.preventDefault();
				const slug = openDelPluginBtn.getAttribute('data-slug');
				const name = openDelPluginBtn.getAttribute('data-name');
				const path = openDelPluginBtn.getAttribute('data-path');
				openDeletePluginModal(slug, name, path);
				return;
			}

			// Table Row Actions: Verify Fix on Vulnerability Finding
			// Table Row Actions: Verify Fix on Vulnerability Finding
			const verifyVulnBtn = e.target.closest('.genisich-btn-verify-vuln-fix');
			if (verifyVulnBtn) {
				e.preventDefault();
				const slug = verifyVulnBtn.getAttribute('data-slug');
				const type = verifyVulnBtn.getAttribute('data-type') || 'plugin';
				if (slug) verifyVulnerabilityFix(slug, type, verifyVulnBtn);
				return;
			}

			// Open Drawer Action ([data-action="open-drawer"])
			const drawerBtn = e.target.closest('[data-action="open-drawer"]');
			if (drawerBtn) {
				e.preventDefault();
				const taskId = drawerBtn.getAttribute('data-task-id');
				const task = state.tasks.find(t => t.id === taskId);
				if (task) openTaskDrawer(task);
				return;
			}

			// Action Overflow Menu Toggle
			const overflowBtn = e.target.closest('.genisich-btn-overflow');
			if (overflowBtn) {
				e.preventDefault();
				e.stopPropagation();
				const menu = overflowBtn.closest('.genisich-overflow-menu');
				const wasOpen = menu.classList.contains('open');
				closeAllOverflowMenus();
				if (!wasOpen) {
					menu.classList.add('open');
					overflowBtn.setAttribute('aria-expanded', 'true');
					const firstItem = menu.querySelector('[role="menuitem"]');
					if (firstItem) firstItem.focus();
				}
				return;
			}

			// KPI Card Click Navigation (keyboard activation is handled in the keydown listener below)
			const kpiCard = e.target.closest('.genisich-kpi-card');
			if (kpiCard && !e.target.closest('button, a')) {
				const target = kpiCard.getAttribute('data-kpi-target');
				if (target === 'modal-backup') {
					openModal(dom.modalBackup);
				} else if (target) {
					switchTab(target);
				}
				return;
			}
		});

		// Close open overflow menus when clicking outside
		document.addEventListener('click', (e) => {
			if (!e.target.closest('.genisich-overflow-menu')) {
				closeAllOverflowMenus();
			}
		});

		// Close modals on overlay backdrop click
		document.querySelectorAll('.genisich-modal-overlay').forEach(overlay => {
			overlay.addEventListener('click', (e) => {
				if (e.target === overlay) {
					closeTopModal();
				}
			});
		});

		// Drawer close button and backdrop click
		if (dom.drawerClose) {
			dom.drawerClose.addEventListener('click', closeTaskDrawer);
		}
		if (dom.drawerBackdrop) {
			dom.drawerBackdrop.addEventListener('click', closeTaskDrawer);
		}

		// Sticky Bulk Action Bar buttons
		if (dom.btnStickyBatchRun) {
			dom.btnStickyBatchRun.addEventListener('click', runBatchSafeTasks);
		}
		if (dom.btnStickyBatchCancel) {
			dom.btnStickyBatchCancel.addEventListener('click', stopBatchRunner);
		}

		// Accessible Modal & Drawer Keyboard Trap (Escape & Tab cycling)
		// KPI cards are role="button": activate with Enter or Space like real buttons.
		document.addEventListener('keydown', (e) => {
			const card = e.target && e.target.closest ? e.target.closest('.genisich-kpi-card') : null;
			if (card && (e.key === 'Enter' || e.key === ' ')) {
				e.preventDefault();
				card.click();
			}
			const menuItem = e.target && e.target.closest ? e.target.closest('.genisich-overflow-menu.open [role="menuitem"]') : null;
			if (menuItem && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
				e.preventDefault();
				const items = Array.from(menuItem.parentElement.querySelectorAll('[role="menuitem"]'));
				const step = e.key === 'ArrowDown' ? 1 : items.length - 1;
				items[(items.indexOf(menuItem) + step) % items.length].focus();
			}
		});

		window.addEventListener('keydown', (e) => {
			if (e.key === 'Escape') {
				const openMenu = document.activeElement && document.activeElement.closest ? document.activeElement.closest('.genisich-overflow-menu.open') : null;
				if (openMenu) {
					closeAllOverflowMenus();
					openMenu.querySelector('.genisich-btn-overflow').focus();
					return;
				}
				if (getOpenModals().length) {
					closeTopModal();
					return;
				}
				closeTaskDrawer();
				closeAllOverflowMenus();
			} else if (e.key === 'Tab') {
				const activeOverlay = getTopModal() || document.querySelector('.genisich-drawer.active');
				if (activeOverlay) {
					const focusables = Array.from(activeOverlay.querySelectorAll('a[href], button:not([disabled]), textarea:not([disabled]), input:not([disabled]), select:not([disabled]), [tabindex]:not([tabindex="-1"])'));
					if (focusables.length > 0) {
						const first = focusables[0];
						const last = focusables[focusables.length - 1];
						if (e.shiftKey && document.activeElement === first) {
							e.preventDefault();
							last.focus();
						} else if (!e.shiftKey && document.activeElement === last) {
							e.preventDefault();
							first.focus();
						}
					}
				}
			}
		});

		// Task Search Input & Clear Button
		if (dom.searchTasks) {
			dom.searchTasks.addEventListener('input', (e) => {
				state.searchQuery = e.target.value.trim();
				renderTasksTable();
			});
		}
		if (dom.searchClear) {
			dom.searchClear.addEventListener('click', () => {
				if (dom.searchTasks) dom.searchTasks.value = '';
				state.searchQuery = '';
				dom.searchClear.style.display = 'none';
				renderTasksTable();
				if (dom.searchTasks) dom.searchTasks.focus();
			});
		}

		// Filter Controls
		if (dom.filterSection) {
			dom.filterSection.addEventListener('change', (e) => {
				state.filterSection = e.target.value;
				renderTasksTable();
			});
		}
		if (dom.filterSort) {
			dom.filterSort.addEventListener('change', (e) => {
				state.filterSort = e.target.value;
				renderTasksTable();
			});
		}

		// Run Section Batch Button
		if (dom.btnRunSection) {
			dom.btnRunSection.addEventListener('click', runCurrentSectionBatch);
			// The floating bar repeats this button, so it only appears once this one has scrolled away.
			if ('IntersectionObserver' in window) {
				new IntersectionObserver((entries) => {
					state.sectionRunVisible = entries[0].isIntersecting;
					updateStickyBulkBar();
				}).observe(dom.btnRunSection);
			}
		}

		// Hero Posture Banner Buttons
		if (dom.btnHeroRunSafe) {
			dom.btnHeroRunSafe.addEventListener('click', runBatchSafeTasks);
		}
		if (dom.btnHeroViewAll) {
			dom.btnHeroViewAll.addEventListener('click', () => switchTab('all'));
		}

		// In-page Settings Save Button
		const settingsForm = document.getElementById('genisich-settings-form');
		if (settingsForm) {
			settingsForm.addEventListener('submit', (e) => {
				e.preventDefault();
				saveSettings();
			});
		}

		// Quick Buttons in Overview
		if (dom.btnQuickLoginUrl) {
			dom.btnQuickLoginUrl.addEventListener('click', () => {
				switchTab('features');
				if (dom.featLoginSlug) dom.featLoginSlug.focus();
			});
		}
		if (dom.btnQuickSessions) {
			dom.btnQuickSessions.addEventListener('click', loadSessions);
		}

		// Features Panel Event Listeners
		if (dom.btnSaveFeatLogin) {
			dom.btnSaveFeatLogin.addEventListener('click', saveFeatureLoginSlug);
		}
		if (dom.btnResetFeatLogin) {
			dom.btnResetFeatLogin.addEventListener('click', resetFeatureLoginSlug);
		}
		if (dom.btnFeatViewSessions) {
			dom.btnFeatViewSessions.addEventListener('click', loadSessions);
		}
		if (dom.btnFeatDestroySessions) {
			dom.btnFeatDestroySessions.addEventListener('click', destroyOtherSessions);
		}
		if (dom.btnFeatAppPasswords) {
			dom.btnFeatAppPasswords.addEventListener('click', loadAppPasswords);
		}
		if (dom.btnFeatCspReports) {
			dom.btnFeatCspReports.addEventListener('click', loadCspReports);
		}
		if (dom.btnFeatUpdateBaseline) {
			dom.btnFeatUpdateBaseline.addEventListener('click', updateBaseline);
		}

		// Filters
		if (dom.filterLevel) {
			dom.filterLevel.addEventListener('change', e => {
				state.filterLevel = e.target.value;
				renderTasksTable();
			});
		}

		if (dom.filterStatus) {
			dom.filterStatus.addEventListener('change', e => {
				state.filterStatus = e.target.value;
				renderTasksTable();
			});
		}

		// Header Buttons
		if (dom.btnBatchRun) {
			dom.btnBatchRun.addEventListener('click', startBatchRunner);
		}
		if (dom.batchCancel) {
			dom.batchCancel.addEventListener('click', stopBatchRunner);
		}
		if (dom.btnConfirmBackup) {
			dom.btnConfirmBackup.addEventListener('click', confirmManualBackup);
		}
		if (dom.btnUpdateBaseline) {
			dom.btnUpdateBaseline.addEventListener('click', updateBaseline);
		}

		// Diff Modal Confirm Run
		if (dom.btnDiffConfirm) {
			dom.btnDiffConfirm.addEventListener('click', () => {
				if (state.pendingActionTask) {
					const taskId = state.pendingActionTask;
					closeAllModals();
					runTask(taskId);
				}
			});
		}

		// Nginx Snippet Copy
		if (dom.btnCopyNginx) {
			dom.btnCopyNginx.addEventListener('click', () => {
				copyWithFeedback(dom.btnCopyNginx, dom.nginxCode ? dom.nginxCode.textContent : '');
			});
		}

		// Modal Backup Manual Confirm
		if (dom.btnConfirmManualBackupModal) {
			dom.btnConfirmManualBackupModal.addEventListener('click', () => {
				const pendingTask = state.pendingActionTask;
				confirmManualBackup(() => {
					closeAllModals();
					if (pendingTask) {
						runTask(pendingTask);
					}
				});
			});
		}

		// Save Note (Level C)
		if (dom.btnSaveNote) {
			dom.btnSaveNote.addEventListener('click', saveManualNote);
		}

		// Password Generator Events
		if (dom.btnGenPass) {
			dom.btnGenPass.addEventListener('click', () => {
				const chars = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789!@#$%^&*()-_=+';
				let pass = '';
				const array = new Uint32Array(24);
				if (window.crypto && window.crypto.getRandomValues) {
					window.crypto.getRandomValues(array);
					for (let i = 0; i < 24; i++) {
						pass += chars[array[i] % chars.length];
					}
				} else {
					for (let i = 0; i < 24; i++) {
						pass += chars.charAt(Math.floor(Math.random() * chars.length));
					}
				}
				if (dom.generatedPass) dom.generatedPass.value = pass;
			});
		}
		if (dom.btnCopyPass) {
			dom.btnCopyPass.addEventListener('click', () => {
				if (!dom.generatedPass || !dom.generatedPass.value) return;
				copyWithFeedback(dom.btnCopyPass, dom.generatedPass.value);
			});
		}

		// Login Renamer Input Validation (Typing 'CHANGE' required)
		function updateLoginRenameButton() {
			if (!dom.btnConfirmLoginRename) return;
			const isConfirmed = dom.inputLoginConfirm ? dom.inputLoginConfirm.value.trim() === 'CHANGE' : false;
			const hasSlug = dom.inputLoginSlug ? dom.inputLoginSlug.value.trim().length > 0 : false;
			dom.btnConfirmLoginRename.disabled = !(isConfirmed && hasSlug);
		}
		if (dom.inputLoginConfirm) {
			dom.inputLoginConfirm.addEventListener('input', updateLoginRenameButton);
		}
		if (dom.inputLoginSlug) {
			dom.inputLoginSlug.addEventListener('input', updateLoginRenameButton);
		}
		if (dom.btnConfirmLoginRename) {
			dom.btnConfirmLoginRename.addEventListener('click', submitLoginRename);
		}

		// Confirm Delete Plugin
		if (dom.btnConfirmDeletePlugin) {
			dom.btnConfirmDeletePlugin.addEventListener('click', submitDeletePlugin);
		}

		// Re-Auth Modal Submit
		if (dom.btnReauthSubmit) {
			dom.btnReauthSubmit.addEventListener('click', handleReauthSubmit);
			if (dom.reauthPassword) {
				dom.reauthPassword.addEventListener('keydown', (e) => {
					if (e.key === 'Enter') {
						e.preventDefault();
						handleReauthSubmit();
					}
				});
			}
		}

		// Destroy Other Sessions Button
		if (dom.btnDestroyOtherSessions) {
			dom.btnDestroyOtherSessions.addEventListener('click', destroyOtherSessions);
		}

		// Settings Modal Events
		if (dom.btnOpenSettings) {
			dom.btnOpenSettings.addEventListener('click', () => switchTab('settings'));
		}
		if (dom.btnCloseSettings) {
			dom.btnCloseSettings.addEventListener('click', closeAllModals);
		}
		if (dom.btnCancelSettings) {
			dom.btnCancelSettings.addEventListener('click', closeAllModals);
		}


		// REST API Security Auditor Events
		if (dom.btnRefreshRestAudit) {
			dom.btnRefreshRestAudit.addEventListener('click', () => loadRestAudit(true));
		}
		if (dom.restSearch) {
			dom.restSearch.addEventListener('input', (e) => {
				state.restSearch = e.target.value.trim().toLowerCase();
				renderRestTable();
			});
		}
		if (dom.restFilterBtns) {
			dom.restFilterBtns.forEach(btn => {
				btn.addEventListener('click', (e) => {
					e.preventDefault();
					dom.restFilterBtns.forEach(b => { b.classList.remove('active'); b.setAttribute('aria-pressed', 'false'); });
					btn.classList.add('active');
					btn.setAttribute('aria-pressed', 'true');
					state.restFilter = btn.getAttribute('data-rest-filter') || 'all';
					renderRestTable();
				});
			});
		}

		// Developer Toolkit Events
		if (dom.btnSaveEnv) {
			dom.btnSaveEnv.addEventListener('click', saveEnvironmentType);
		}
		if (dom.btnCopyDiagnostic) {
			dom.btnCopyDiagnostic.addEventListener('click', copyDiagnosticSnapshot);
		}
		if (dom.btnViewDiagnostic) {
			dom.btnViewDiagnostic.addEventListener('click', viewDiagnosticSnapshot);
		}
		if (dom.btnDiagnosticModalCopy) {
			dom.btnDiagnosticModalCopy.addEventListener('click', copyDiagnosticSnapshot);
		}
		if (dom.btnRefreshCron) {
			dom.btnRefreshCron.addEventListener('click', () => loadCronAudit(true));
		}
		if (dom.btnCleanDb) {
			dom.btnCleanDb.addEventListener('click', cleanDbBloat);
		}
		if (dom.btnCheckMigration) {
			dom.btnCheckMigration.addEventListener('click', () => loadMigrationReadiness(true));
		}
		if (dom.btnRefreshDigest) {
			dom.btnRefreshDigest.addEventListener('click', () => loadChangelogDigest(true));
		}
	}

	/**
	 * Fetch tasks catalog and summary from REST API
	 */
	async function loadTasks() {
		try {
			state.loading = true;
			state.loadError = null;
			const res = await apiCall({
				path: '/genioussonu-site-checkup/v1/tasks',
			});
			applyTasksPayload(res);
		} catch (err) {
			console.error('Site Checkup: failed to load checks:', err);
			state.loading = false;
			state.loadError = err.message || __( 'Error communicating with the REST API.', 'genioussonu-site-checkup' );
			if (state.tasks && state.tasks.length) {
				// The table still shows the previous results; say they could not be refreshed.
				showToast( 'error', __( 'Could not refresh the checks', 'genioussonu-site-checkup' ), state.loadError );
			}
			if (dom.tbody && (!state.tasks || state.tasks.length === 0)) {
				dom.tbody.innerHTML = `
					<tr>
						<td colspan="5" class="genisich-error-state" style="text-align: center; padding: 40px;">
							<span class="dashicons dashicons-warning" style="font-size: 32px; color: var(--genisich-danger);"></span>
							<h4 style="margin: 8px 0 4px;">${ __( 'Unable to load checklist tasks', 'genioussonu-site-checkup' ) }</h4>
							<p style="color: var(--genisich-text-secondary); margin-bottom: 12px;">${escapeHtml(state.loadError)}</p>
							<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary" id="genisich-btn-retry-tasks">${ __( 'Retry Loading Tasks', 'genioussonu-site-checkup' ) }</button>
						</td>
					</tr>
				`;
				const retryBtn = document.getElementById('genisich-btn-retry-tasks');
				if (retryBtn) retryBtn.addEventListener('click', () => loadTasks());
			}
		}
	}

	/**
	 * Switch active tab and render appropriate panel
	 *
	 * @param {string} tabId Target tab slug
	 * @param {boolean} preserveSearch Whether to retain active search query
	 */
	function switchTab(tabId, preserveSearch = false) {
		state.activeTab = tabId;
		state.filterSection = '';
		if (dom.filterSection) dom.filterSection.value = '';
		if (window.history && window.history.replaceState) {
			window.history.replaceState(null, '', tabId === 'overview' ? window.location.pathname + window.location.search : `#${tabId}`);
		}

		if (!preserveSearch) {
			state.searchQuery = '';
			if (dom.searchTasks) {
				dom.searchTasks.value = '';
			}
		}

		// Update active class on all tab buttons
		document.querySelectorAll('.genisich-tab').forEach(t => {
			const isActive = t.getAttribute('data-tab') === tabId;
			t.classList.toggle('active', isActive);
			if (isActive) {
				t.setAttribute('aria-current', 'page');
			} else {
				t.removeAttribute('aria-current');
			}
		});
		const main = document.querySelector('.genisich-main-content');
		if (main && window.innerWidth <= 782) {
			main.scrollIntoView({ block: 'start' });
		}

		renderViews();
	}

	/**
	 * Update overview category card stats & sidebar counts
	 */
	function updateOverviewStats() {
		// Update sidebar Overview badge
		const overviewBadge = document.getElementById('genisich-badge-overview-pct');
		if (overviewBadge) {
			overviewBadge.textContent = `${state.sopCoveragePct}%`;
		}

		// Update each section card and sidebar badge
		const sectionKeys = ['security_update', 'general_check', 'hardening', 'advanced_protection', 'regular_checks', 'seo_sop'];
		sectionKeys.forEach(key => {
			const tasks = state.tasks.filter(t => t.section === key);
			const total = tasks.length;
			const done = tasks.filter(t => t.status === 'done').length;
			const pct = total > 0 ? Math.round((done / total) * 100) : 0;

			// Card elements
			const bar = document.getElementById(`genisich-cat-bar-${key}`);
			if (bar) bar.style.width = `${pct}%`;

			const txt = document.getElementById(`genisich-cat-txt-${key}`);
			/* translators: 1: number of done checks, 2: total checks */
			if (txt) txt.textContent = sprintf( __( '%1$d / %2$d done', 'genioussonu-site-checkup' ), done, total );

			const stat = document.getElementById(`genisich-cat-stat-${key}`);
			/* translators: %d: number of checks */
			if (stat) stat.textContent = sprintf( _n( '%d check', '%d checks', total, 'genioussonu-site-checkup' ), total );

			// Sidebar badge
			const sidebarBadgeMap = {
				'security_update': 'genisich-badge-sec-update',
				'general_check': 'genisich-badge-gen-check',
				'hardening': 'genisich-badge-hardening',
				'advanced_protection': 'genisich-badge-adv-prot',
				'regular_checks': 'genisich-badge-reg-checks',
				'seo_sop': 'genisich-badge-seo',
			};
			const sbBadge = document.getElementById(sidebarBadgeMap[key]);
			if (sbBadge) {
				sbBadge.textContent = `${done}/${total}`;
			}
		});

		const allBadge = document.getElementById('genisich-badge-all');
		if (allBadge) {
			allBadge.textContent = `${state.doneCount}/${state.totalCount}`;
		}
	}

	/**
	 * Update task section hero banner
	 */
	function updateSectionBanner() {
		const sec = state.sections[state.activeTab];
		let title = __( 'All Checks', 'genioussonu-site-checkup' );
		let iconClass = 'dashicons-list-view';
		let desc = __( 'Complete system standard operating procedures and hardening checks.', 'genioussonu-site-checkup' );

		if (sec) {
			title = sec.label;
			iconClass = sec.icon || 'dashicons-shield';
			desc = sec.desc || '';
		}

		if (dom.currentSecTitle) dom.currentSecTitle.textContent = title;
		if (dom.currentSecDesc) dom.currentSecDesc.textContent = desc;
		if (dom.currentSecIcon) {
			dom.currentSecIcon.className = `dashicons ${iconClass}`;
		}

		const secTasks = state.activeTab === 'all' ? state.tasks : state.tasks.filter(t => t.section === state.activeTab);
		const secTotal = secTasks.length;
		const secDone = secTasks.filter(t => t.status === 'done').length;
		const secPct = secTotal > 0 ? Math.round((secDone / secTotal) * 100) : 0;

		if (dom.currentSecBadge) {
			/* translators: 1: passed checks count, 2: total checks count, 3: percentage */
			dom.currentSecBadge.textContent = sprintf( __( '%1$d / %2$d Passed (%3$d%%)', 'genioussonu-site-checkup' ), secDone, secTotal, secPct );
		}

		if (dom.btnRunSection) {
			dom.btnRunSection.innerHTML = `<span class="dashicons dashicons-controls-play" aria-hidden="true"></span> ${ __( 'Run read-only checks', 'genioussonu-site-checkup' ) }`;
		}
	}

	/**
	 * Run batch on safe tasks within the active section
	 */
	function runCurrentSectionBatch() {
		if (state.batchRunning) return;

		let targetTasks = [];
		if (state.activeTab === 'all') {
			targetTasks = state.tasks.filter(t => isScannerTask(t) && t.status !== 'done');
		} else {
			targetTasks = state.tasks.filter(t => t.section === state.activeTab && isScannerTask(t) && t.status !== 'done');
		}

		if (targetTasks.length === 0) {
			alert( __( 'Every read-only check in this section is already up to date. Changes that write configuration are applied one by one with their own Run button.', 'genioussonu-site-checkup' ) );
			return;
		}

		state.batchQueue = targetTasks.map(t => t.id);
		state.batchTotal = state.batchQueue.length;
		state.batchIndex = 0;
		state.batchRunning = true;
		state.batchRunId = (state.batchRunId || 0) + 1;

		if (dom.batchBanner) dom.batchBanner.style.display = 'flex';
		if (dom.batchProgress) dom.batchProgress.style.backgroundColor = 'var(--genisich-brand)';
		if (dom.btnBatchRun) dom.btnBatchRun.disabled = true;
		if (dom.btnHeroRunSafe) dom.btnHeroRunSafe.disabled = true;
		if (dom.btnRunSection) dom.btnRunSection.disabled = true;

		processNextBatchTask();
	}

	/**
	 * Save custom login URL from Features panel
	 */
	async function saveFeatureLoginSlug() {
		if (!dom.featLoginSlug) return;
		const slug = dom.featLoginSlug.value.trim();
		if (!slug) {
			alert( __( 'Please enter a login URL slug.', 'genioussonu-site-checkup' ) );
			return;
		}

		const confirmed = await showConfirmModal({
			title: __( 'Confirm Login URL Change', 'genioussonu-site-checkup' ),
			/* translators: 1: home URL, 2: login slug */
			message: sprintf( __( 'Are you sure you want to change your WordPress login URL to:\n%1$s/%2$s/\n\nMake sure to remember this URL before proceeding!', 'genioussonu-site-checkup' ), window.genisichData?.homeUrl || '', slug ),
			notice: __( 'Losing this URL may require manual reset via database or WP-CLI if forgotten.', 'genioussonu-site-checkup' ),
			confirmText: __( 'Change Login URL', 'genioussonu-site-checkup' ),
			confirmClass: 'genisich-btn-danger',
			iconClass: 'dashicons-admin-network'
		});
		if (!confirmed) {
			return;
		}

		try {
			dom.btnSaveFeatLogin.disabled = true;
			const res = await apiCall({
				path: '/genioussonu-site-checkup/v1/tasks/set-login-slug',
				method: 'POST',
				headers: (window.genisichData && window.genisichData.nonces && window.genisichData.nonces.set_login_slug) ? { 'X-GENISICH-Nonce': window.genisichData.nonces.set_login_slug } : {},
				data: { slug, confirm: 'CHANGE' },
			});

			if (res && res.reauth_required) {
				clearReauthToken();
				dom.btnSaveFeatLogin.disabled = false;
				requireReauth(() => {
					saveFeatureLoginSlug();
				});
				return;
			}

			if (res.success) {
				alert(res.message);
				setTimeout(() => window.location.reload(), 2500);
			} else {
				/* translators: %s: error message */
				alert( sprintf( __( 'Failed: %s', 'genioussonu-site-checkup' ), res.message ) );
				dom.btnSaveFeatLogin.disabled = false;
			}
		} catch (err) {
			/* translators: %s: error message */
			alert( sprintf( __( 'Error: %s', 'genioussonu-site-checkup' ), err.message || __( 'Could not change login URL', 'genioussonu-site-checkup' ) ) );
			dom.btnSaveFeatLogin.disabled = false;
		}
	}

	/**
	 * Reset custom login URL back to default
	 */
	async function resetFeatureLoginSlug() {
		const confirmed = await showConfirmModal({
			title: __( 'Revert Login URL', 'genioussonu-site-checkup' ),
			message: __( 'Revert back to standard WordPress /wp-login.php?', 'genioussonu-site-checkup' ),
			notice: __( 'This will re-enable the standard WordPress login URL.', 'genioussonu-site-checkup' ),
			confirmText: __( 'Revert to Default', 'genioussonu-site-checkup' ),
			confirmClass: 'genisich-btn-primary',
			iconClass: 'dashicons-undo'
		});
		if (!confirmed) {
			return;
		}

		try {
			const res = await apiCall({
				path: '/genioussonu-site-checkup/v1/tasks/set-login-slug',
				method: 'POST',
				headers: (window.genisichData && window.genisichData.nonces && window.genisichData.nonces.set_login_slug) ? { 'X-GENISICH-Nonce': window.genisichData.nonces.set_login_slug } : {},
				data: { slug: '', confirm: 'CHANGE' },
			});

			if (res && res.reauth_required) {
				clearReauthToken();
				requireReauth(() => {
					resetFeatureLoginSlug();
				});
				return;
			}

			if (res.success) {
				alert(res.message);
				setTimeout(() => window.location.reload(), 2500);
			} else {
				/* translators: %s: error message */
				alert( sprintf( __( 'Failed: %s', 'genioussonu-site-checkup' ), res.message ) );
			}
		} catch (err) {
			/* translators: %s: error message */
			alert( sprintf( __( 'Error: %s', 'genioussonu-site-checkup' ), err.message || __( 'Could not reset login URL', 'genioussonu-site-checkup' ) ) );
		}
	}

	/**
	 * Update KPI summary cards & Executive Posture Gauge
	 */
	function updateKpis() {
		if (dom.kpiCoverage) dom.kpiCoverage.textContent = `${state.sopCoveragePct}%`;
		if (dom.headerScorePct) dom.headerScorePct.textContent = `${state.sopCoveragePct}%`;
		/* translators: 1: number of done checks, 2: total number of checks */
		if (dom.kpiFraction) dom.kpiFraction.textContent = sprintf( __( '%1$d of %2$d checks done', 'genioussonu-site-checkup' ), state.doneCount, state.totalCount );
		if (dom.coverageBar) dom.coverageBar.style.width = `${state.sopCoveragePct}%`;
		if (dom.kpiServer) dom.kpiServer.textContent = state.serverType.toUpperCase();

		// Count scheduled reminders
		const reminderCount = state.tasks.filter(t => t.next_reminder_at).length;
		if (dom.kpiReminders) dom.kpiReminders.textContent = reminderCount;

		renderPostureGauge();
		renderAttentionQueue();
		updateOverviewStats();
		updateStickyBulkBar();
	}

	/**
	 * Render Executive Security Posture SVG Gauge & Grade
	 */
	function renderPostureGauge() {
		const total = state.totalCount || state.tasks.length || 1;
		const done = state.doneCount || state.tasks.filter(t => t.status === 'done' || t.status === 'applied_unverified').length;
		const pct = Math.min(100, Math.round((done / total) * 100));

		if (dom.posturePct) dom.posturePct.textContent = `${pct}%`;

		// Grade calculation
		let grade = __( 'Grade D', 'genioussonu-site-checkup' );
		let strokeColor = 'var(--genisich-critical)';
		if (pct >= 90) {
			grade = __( 'Grade A+', 'genioussonu-site-checkup' );
			strokeColor = 'var(--genisich-success)';
		} else if (pct >= 75) {
			grade = __( 'Grade A', 'genioussonu-site-checkup' );
			strokeColor = 'var(--genisich-success)';
		} else if (pct >= 60) {
			grade = __( 'Grade B', 'genioussonu-site-checkup' );
			strokeColor = 'var(--genisich-brand)';
		} else if (pct >= 40) {
			grade = __( 'Grade C', 'genioussonu-site-checkup' );
			strokeColor = 'var(--genisich-attention)';
		}

		if (dom.postureGrade) {
			dom.postureGrade.textContent = grade;
			dom.postureGrade.style.color = strokeColor;
		}

		// Animate circular progress SVG
		if (dom.gaugeCircle) {
			const circumference = 2 * Math.PI * 50; // ~314.159
			const offset = circumference - (pct / 100) * circumference;
			dom.gaugeCircle.style.strokeDasharray = `${circumference}`;
			dom.gaugeCircle.style.strokeDashoffset = `${offset}`;
			dom.gaugeCircle.style.stroke = strokeColor;
		}

		if (dom.postureStatsText) {
			/* translators: 1: number of done checks, 2: total number of checks */
			dom.postureStatsText.textContent = sprintf( __( '%1$d of %2$d checks are done and verified. Open a section to see what is left.', 'genioussonu-site-checkup' ), done, total );
		}
	}

	/**
	 * Render Priority Action Needed Queue on Overview
	 */
	function renderAttentionQueue() {
		if (!dom.overviewAttention || !dom.attentionItems) return;

		// Checks that found something (live result), not fixes that simply have not been applied yet.
		const attentionTasks = state.tasks
			.filter(t => t.status === 'failed' || ((t.live_status === 'attention' || t.live_status === 'failed') && t.status !== 'not_applicable' && t.status !== 'done'))
			.sort((a, b) => (a.status === 'failed' ? 0 : 1) - (b.status === 'failed' ? 0 : 1));

		if (attentionTasks.length === 0) {
			dom.overviewAttention.style.display = 'none';
			return;
		}

		dom.overviewAttention.style.display = 'block';
		if (dom.attentionCount) {
			/* translators: %d: number of items requiring attention */
			dom.attentionCount.textContent = sprintf( _n( '%d item requires attention', '%d items require attention', attentionTasks.length, 'genioussonu-site-checkup' ), attentionTasks.length );
		}

		dom.attentionItems.innerHTML = attentionTasks.slice(0, 5).map(task => {
			const isFailed = task.status === 'failed';
			const badgeClass = isFailed ? 'genisich-status-critical' : 'genisich-status-attention';
			const badgeLabel = isFailed ? __( 'Failed', 'genioussonu-site-checkup' ) : __( 'Action Needed', 'genioussonu-site-checkup' );
			const reason = task.live_message || task.description || __( 'Verification requires administrator review.', 'genioussonu-site-checkup' );

			return `
				<div class="genisich-attention-item">
					<div class="genisich-attention-item-info">
						<span class="genisich-status-indicator ${badgeClass}"><span class="genisich-status-dot"></span> ${badgeLabel}</span>
						<div>
							<div class="genisich-attention-item-title">${escapeHtml(task.title)}</div>
							<div class="genisich-attention-item-reason">${escapeHtml(reason)}</div>
						</div>
					</div>
					<div class="genisich-action-group">
						<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-primary genisich-attention-go-btn" data-go-task="${escapeHtml(task.id)}" data-go-section="${escapeHtml(task.section)}">
							<span class="dashicons dashicons-arrow-right-alt"></span> ${ __( 'Inspect & Resolve', 'genioussonu-site-checkup' ) }
						</button>
					</div>
				</div>
			`;
		}).join('');

		if (attentionTasks.length > 5) {
			const more = document.createElement('button');
			more.type = 'button';
			more.className = 'genisich-btn genisich-btn-sm genisich-btn-secondary genisich-attention-more';
			/* translators: %d: number of checks that found a problem */
			more.textContent = sprintf( __( 'Show all %d', 'genioussonu-site-checkup' ), attentionTasks.length );
			more.addEventListener('click', () => {
				state.filterStatus = 'attention';
				if (dom.filterStatus) dom.filterStatus.value = 'attention';
				switchTab('all', true);
			});
			dom.attentionItems.appendChild(more);
		}
	}

	/**
	 * Render views depending on active tab
	 */
	function renderViews() {
		// Hide all panels first
		if (dom.panelOverview) dom.panelOverview.style.display = 'none';
		if (dom.panelTasks) dom.panelTasks.style.display = 'none';
		if (dom.panelFeatures) dom.panelFeatures.style.display = 'none';
		if (dom.panelAudit) dom.panelAudit.style.display = 'none';
		if (dom.panelSettings) dom.panelSettings.style.display = 'none';
		if (dom.panelRestApi) dom.panelRestApi.style.display = 'none';
		if (dom.panelDevToolkit) dom.panelDevToolkit.style.display = 'none';

		if (state.activeTab === 'overview') {
			if (dom.panelOverview) dom.panelOverview.style.display = 'block';
			if (dom.panelTasks) dom.panelTasks.style.display = 'none'; // Clean separation: overview dashboard only!
			updateOverviewStats();
			renderPostureGauge();
			renderAttentionQueue();
		} else if (state.activeTab === 'features') {
			if (dom.panelFeatures) dom.panelFeatures.style.display = 'block';
		} else if (state.activeTab === 'audit_trail') {
			if (dom.panelAudit) dom.panelAudit.style.display = 'block';
			loadAuditLogs();
		} else if (state.activeTab === 'rest_api') {
			if (dom.panelRestApi) dom.panelRestApi.style.display = 'block';
			loadRestAudit(false);
		} else if (state.activeTab === 'dev_toolkit') {
			if (dom.panelDevToolkit) dom.panelDevToolkit.style.display = 'block';
			loadDevToolkit();
		} else if (state.activeTab === 'settings') {
			if (dom.panelSettings) dom.panelSettings.style.display = 'block';
			loadSettings();
		} else {
			// Specific task section or 'all'
			if (dom.panelTasks) dom.panelTasks.style.display = 'block';
			updateSectionBanner();
			renderTasksTable();
		}
	}

	/**
	 * Render checklist table rows with filters
	 */
	function renderTasksTable() {
		if (!dom.tbody) return;

		// 0. If tasks are currently loading and local tasks list is empty, show skeleton loaders for zero layout shift
		if (state.loading && (!state.tasks || state.tasks.length === 0)) {
			dom.tbody.innerHTML = `
				<tr class="genisich-skeleton-row" aria-hidden="true">
					<td><span class="genisich-skeleton genisich-skeleton-chip"></span></td>
					<td><span class="genisich-skeleton genisich-skeleton-chip"></span></td>
					<td>
						<span class="genisich-skeleton genisich-skeleton-title"></span>
						<span class="genisich-skeleton genisich-skeleton-desc"></span>
					</td>
					<td><span class="genisich-skeleton genisich-skeleton-meta"></span></td>
					<td><span class="genisich-skeleton genisich-skeleton-btn"></span></td>
				</tr>
				<tr class="genisich-skeleton-row" aria-hidden="true">
					<td><span class="genisich-skeleton genisich-skeleton-chip"></span></td>
					<td><span class="genisich-skeleton genisich-skeleton-chip"></span></td>
					<td>
						<span class="genisich-skeleton genisich-skeleton-title"></span>
						<span class="genisich-skeleton genisich-skeleton-desc"></span>
					</td>
					<td><span class="genisich-skeleton genisich-skeleton-meta"></span></td>
					<td><span class="genisich-skeleton genisich-skeleton-btn"></span></td>
				</tr>
				<tr class="genisich-skeleton-row" aria-hidden="true">
					<td><span class="genisich-skeleton genisich-skeleton-chip"></span></td>
					<td><span class="genisich-skeleton genisich-skeleton-chip"></span></td>
					<td>
						<span class="genisich-skeleton genisich-skeleton-title"></span>
						<span class="genisich-skeleton genisich-skeleton-desc"></span>
					</td>
					<td><span class="genisich-skeleton genisich-skeleton-meta"></span></td>
					<td><span class="genisich-skeleton genisich-skeleton-btn"></span></td>
				</tr>
			`;
			return;
		}

		// 0b. If load failed and tasks list is empty, show explicit REST error with retry
		if (state.loadError && (!state.tasks || state.tasks.length === 0)) {
			dom.tbody.innerHTML = `
				<tr>
					<td colspan="5" class="genisich-error-state" style="text-align: center; padding: 40px;">
						<span class="dashicons dashicons-warning" style="font-size: 32px; color: var(--genisich-critical);"></span>
						<h4 style="margin: 8px 0 4px;">${ __( 'Unable to load checklist tasks', 'genioussonu-site-checkup' ) }</h4>
						<p style="color: var(--genisich-text-secondary); margin-bottom: 12px;">${escapeHtml(state.loadError)}</p>
						<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary" id="genisich-btn-retry-tasks-view">${ __( 'Retry Loading Tasks', 'genioussonu-site-checkup' ) }</button>
					</td>
				</tr>
			`;
			const retryBtn = document.getElementById('genisich-btn-retry-tasks-view');
			if (retryBtn) retryBtn.addEventListener('click', () => loadTasks());
			return;
		}

		// Sync search clear button
		if (dom.searchClear) {
			dom.searchClear.style.display = state.searchQuery ? 'flex' : 'none';
		}

		let filtered = state.tasks;

		// 1. Filter by Search Query
		if (state.searchQuery) {
			const q = state.searchQuery.toLowerCase();
			filtered = filtered.filter(t =>
				(t.title && t.title.toLowerCase().includes(q)) ||
				(t.description && t.description.toLowerCase().includes(q)) ||
				(t.id && t.id.toLowerCase().includes(q))
			);
		}

		// 2. Filter by Section tab or select dropdown
		const activeSection = state.filterSection || (state.activeTab !== 'all' && state.activeTab !== 'audit_trail' && state.activeTab !== 'overview' && state.activeTab !== 'features' ? state.activeTab : '');
		if (activeSection) {
			filtered = filtered.filter(t => t.section === activeSection);
		}

		// 3. Filter by Level
		if (state.filterLevel) {
			if (state.filterLevel === 'A_instant') {
				filtered = filtered.filter(t => t.automation_level === 'A' && t.sub_type === 'instant');
			} else if (state.filterLevel === 'A_files') {
				filtered = filtered.filter(t => t.automation_level === 'A' && t.sub_type === 'writes_files');
			} else {
				filtered = filtered.filter(t => t.automation_level === state.filterLevel);
			}
		}

		// 4. Filter by Status
		if (state.filterStatus) {
			// The API reports display states (needs_action, needs_host_or_manual, ...); map the filter onto them.
			const matchesStatus = (t) => {
				if (state.filterStatus === 'pending') {
					return ['needs_action', 'needs_host_or_manual', 'pending', 'applied_unverified'].indexOf(t.status) !== -1;
				}
				if (state.filterStatus === 'attention') {
					return t.status === 'failed' || ((t.live_status === 'attention' || t.live_status === 'failed') && t.status !== 'done' && t.status !== 'not_applicable');
				}
				return t.status === state.filterStatus;
			};
			filtered = filtered.filter(t => matchesStatus(t) || t.id === state.justUpdatedTaskId);
		}

		// 5. Sort
		if (state.filterSort === 'status') {
			const statusWeight = { failed: 1, needs_action: 2, attention: 2, needs_host_or_manual: 3, applied_unverified: 4, pending: 5, informational: 6, done: 7, not_applicable: 8 };
			filtered = filtered.slice().sort((a, b) => (statusWeight[a.status] || 99) - (statusWeight[b.status] || 99));
		} else if (state.filterSort === 'level') {
			filtered = filtered.slice().sort((a, b) => (a.automation_level || '').localeCompare(b.automation_level || ''));
		} else if (state.filterSort === 'title') {
			filtered = filtered.slice().sort((a, b) => (a.title || '').localeCompare(b.title || ''));
		} else if (state.filterSort === 'last_checked') {
			filtered = filtered.slice().sort((a, b) => (b.last_run_at ? new Date(b.last_run_at).getTime() : 0) - (a.last_run_at ? new Date(a.last_run_at).getTime() : 0));
		}

		if (filtered.length === 0) {
			dom.tbody.innerHTML = `
				<tr>
					<td colspan="5">
						<div class="genisich-empty-state">
							<div class="genisich-empty-state-icon"><span class="dashicons dashicons-search" aria-hidden="true"></span></div>
							<h4>${ __( 'No checklist procedures found', 'genioussonu-site-checkup' ) }</h4>
							<p>${ __( 'No tasks match the active filters or search query. Try clearing filters or searching for another keyword.', 'genioussonu-site-checkup' ) }</p>
							<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary" id="genisich-btn-clear-task-filters" style="margin-top: 14px;">
								<span class="dashicons dashicons-dismiss" aria-hidden="true"></span> ${ __( 'Clear Filters &amp; Search', 'genioussonu-site-checkup' ) }
							</button>
						</div>
					</td>
				</tr>
			`;
			const clearBtn = document.getElementById('genisich-btn-clear-task-filters');
			if (clearBtn) {
				clearBtn.addEventListener('click', () => {
					state.searchQuery = '';
					state.filterSection = '';
					state.filterLevel = '';
					state.filterStatus = '';
					state.filterSort = 'default';
					if (dom.searchTasks) dom.searchTasks.value = '';
					if (dom.filterSection) dom.filterSection.value = '';
					if (dom.filterLevel) dom.filterLevel.value = '';
					if (dom.filterStatus) dom.filterStatus.value = '';
					if (dom.filterSort) dom.filterSort.value = 'default';
					if (dom.searchClear) dom.searchClear.style.display = 'none';
					renderTasksTable();
				});
			}
			updateStickyBulkBar();
			return;
		}

		dom.tbody.innerHTML = filtered.map(t => renderTaskRow(t)).join('');
		bindRowEvents();
		updateStickyBulkBar();
	}

	/**
	 * Render Vulnerability Intelligence findings with version-range correlation,
	 * distinct source badges (GitHub Advisories vs Patchstack/OSV/NVD), remediation guidance,
	 * and inline "Verify Fix" actions.
	 */
	function renderVulnerabilityFindingsHtml(task) {
		if (task.id !== 'vulnerability_database_check' || !task.live_data) {
			return '';
		}

		const vulnerable = Array.isArray(task.live_data.vulnerable) ? task.live_data.vulnerable : [];
		if (vulnerable.length === 0) {
			return '';
		}

		return `
			<div class="genisich-vuln-findings-container">
				${vulnerable.map(v => {
					const slug = v.component || v.slug || '';
					const name = v.component_name || v.name || slug;
					const ver = v.installed_version || v.version || '';
					const type = v.component_type || v.type || 'plugin';
					const advId = v.advisory_id || v.cve || __( 'Advisory', 'genioussonu-site-checkup' );
					const advTitle = v.advisory_title || v.title || __( 'Known security vulnerability', 'genioussonu-site-checkup' );
					const range = v.affected_range || '';
					const fixed = v.fixed_version || '';
					/* translators: %s: fixed version number */
					const remediation = v.remediation || (fixed ? sprintf( __( 'Update immediately to version %s or higher.', 'genioussonu-site-checkup' ), fixed ) : __( 'Deactivate and replace component.', 'genioussonu-site-checkup' ));
					const sources = Array.isArray(v.sources_matched) ? v.sources_matched : (v.source ? [v.source] : [ __( 'Vulnerability Database', 'genioussonu-site-checkup' ) ]);
					const isCorroborated = v.is_corroborated || sources.length >= 2;
					const status = v.verification_status || 'not_applied';

					let statusBadge = `<span class="genisich-vuln-badge genisich-vuln-badge-danger"><span class="genisich-status-dot"></span> ${ __( 'Not Applied', 'genioussonu-site-checkup' ) }</span>`;
					if (status === 'done') {
						statusBadge = `<span class="genisich-vuln-badge genisich-vuln-badge-success"><span class="genisich-status-dot"></span> ${ __( 'Applied &amp; Verified', 'genioussonu-site-checkup' ) }</span>`;
					} else if (status === 'applied_unverified') {
						statusBadge = `<span class="genisich-vuln-badge genisich-vuln-badge-warning"><span class="genisich-status-dot"></span> ${ __( 'Applied (Unverified)', 'genioussonu-site-checkup' ) }</span>`;
					}

					const sourceBadges = sources.map(src => {
						let cls = 'genisich-source-tag';
						if (src === 'GitHub Security Advisories') cls += ' genisich-source-ghsa';
						else if (src === 'Patchstack') cls += ' genisich-source-patchstack';
						else if (src === 'OSV') cls += ' genisich-source-osv';
						else if (src === 'NVD') cls += ' genisich-source-nvd';
						else if (src === 'WPScan') cls += ' genisich-source-wpscan';
						return `<span class="${cls}">${escapeHtml(src)}</span>`;
					}).join('');

					return `
						<div class="genisich-vuln-card" data-slug="${escapeHtml(slug)}">
							<div class="genisich-vuln-card-header">
								<div class="genisich-vuln-comp-meta">
									<strong class="genisich-vuln-name">${escapeHtml(name)}</strong>
									<span class="genisich-vuln-ver">v${escapeHtml(ver)}</span>
									<span class="genisich-chip genisich-chip-sm">${escapeHtml(type)}</span>
									${isCorroborated ? `<span class="genisich-badge-corroborated" title="${ __( 'Corroborated across multiple independent advisory sources', 'genioussonu-site-checkup' ) }">${ __( '2+ sources agree', 'genioussonu-site-checkup' ) }</span>` : ''}
								</div>
								<div class="genisich-vuln-status-group">
									${sourceBadges}
									${statusBadge}
								</div>
							</div>
							<div class="genisich-vuln-advisory-block">
								<div class="genisich-vuln-adv-line">
									<span class="genisich-adv-id">${escapeHtml(advId)}</span>
									<span class="genisich-adv-title">${escapeHtml(advTitle)}</span>
								</div>
								${range ? `<div class="genisich-vuln-range-line"><span class="genisich-label-muted">${ __( 'Affected Version Range:', 'genioussonu-site-checkup' ) }</span> <code class="genisich-range-code">${escapeHtml(range)}</code></div>` : ''}
								<div class="genisich-vuln-remediation-line"><span class="genisich-label-muted">${ __( 'Remediation:', 'genioussonu-site-checkup' ) }</span> <span class="genisich-remediation-text">${escapeHtml(remediation)}</span></div>
							</div>
							<div class="genisich-vuln-actions">
								<button type="button" class="genisich-btn genisich-btn-xs genisich-btn-secondary genisich-btn-verify-vuln-fix" data-slug="${escapeHtml(slug)}" data-type="${escapeHtml(type)}">
									<span class="dashicons dashicons-yes-alt"></span> ${ __( 'Verify Fix', 'genioussonu-site-checkup' ) }
								</button>
							</div>
						</div>
					`;
				}).join('')}
			</div>
		`;
	}

	/**
	 * Render a single task row with accessible badges (Dot + Label + Accessible text)
	 */
	function renderTaskRow(task) {
		const statusBadge = getStatusBadgeHtml(task.status);
		const levelBadge = getLevelBadgeHtml(task.automation_level, task.sub_type);
		const actionsHtml = getActionButtonsHtml(task);
		const lastRunText = task.last_run_at ? formatDate(task.last_run_at) : `<span class="genisich-text-muted">${ __( 'Live check', 'genioussonu-site-checkup' ) }</span>`;
		const isJustUpdated = state.justUpdatedTaskId === task.id;
		const rowClass = `genisich-task-row ${task.status === 'done' ? 'genisich-row-completed' : ''} ${isJustUpdated ? 'genisich-row-highlight' : ''}`;
		const isManualNginx = !state.supportsHtaccess && task.nginx_snippet && !task.has_nginx_tier1 && !task.has_nginx_tier2 && task.status !== 'done';

		let evidenceClass = 'genisich-evidence-notice';
		let evidenceIcon = 'dashicons-info';
		if (task.status === 'needs_action' || task.status === 'attention') {
			evidenceClass = 'genisich-evidence-attention';
			evidenceIcon = 'dashicons-warning';
		} else if (task.status === 'needs_host_or_manual') {
			evidenceClass = 'genisich-evidence-notice';
			evidenceIcon = 'dashicons-admin-tools';
		} else if (task.status === 'failed') {
			evidenceClass = 'genisich-evidence-critical';
			evidenceIcon = 'dashicons-dismiss';
		} else if (task.status === 'applied_unverified') {
			evidenceClass = 'genisich-evidence-unverified';
			evidenceIcon = 'dashicons-warning';
		} else if (task.status === 'done') {
			evidenceClass = 'genisich-evidence-success';
			evidenceIcon = 'dashicons-yes-alt';
		} else if (task.status === 'informational') {
			evidenceClass = 'genisich-evidence-notice';
			evidenceIcon = 'dashicons-info';
		} else if (task.status === 'not_applicable') {
			evidenceClass = 'genisich-evidence-na';
			evidenceIcon = 'dashicons-minus';
		}

		return `
			<tr data-task-id="${escapeHtml(task.id)}" class="${rowClass}">
				<td class="genisich-col-status">${statusBadge}</td>
				<td class="genisich-col-level">${levelBadge}</td>
				<td class="genisich-col-task">
					<div class="genisich-task-cell">
						<button type="button" class="genisich-task-title-btn" data-action="open-drawer" data-task-id="${escapeHtml(task.id)}" title="${ __( 'Click to view full findings and evidence trail', 'genioussonu-site-checkup' ) }">
							${escapeHtml(task.title)}
						</button>
						<span class="genisich-task-desc">${escapeHtml(task.description)}</span>
						${isManualNginx ? `<div class="genisich-task-evidence genisich-evidence-notice"><span class="dashicons dashicons-warning" style="font-size:12px;width:12px;height:12px;margin-top:1px;"></span> <span>${ __( 'Cannot be applied automatically on this hosting setup — manual step required.', 'genioussonu-site-checkup' ) }</span></div>` : ''}
						${task.live_message ? `<div class="genisich-task-evidence ${evidenceClass}"><span class="dashicons ${evidenceIcon}" style="font-size:12px;width:12px;height:12px;margin-top:1px;"></span> <span>${escapeHtml(task.live_message)}</span></div>` : ''}
						${task.note ? `<div class="genisich-task-evidence"><span class="dashicons dashicons-edit" style="font-size:12px;width:12px;height:12px;margin-top:1px;"></span> <span>${ __( 'Note:', 'genioussonu-site-checkup' ) } ${escapeHtml(task.note)}</span></div>` : ''}
						${renderVulnerabilityFindingsHtml(task)}
					</div>
				</td>
				<td class="genisich-col-checked">${lastRunText}</td>
				<td class="genisich-col-actions">${actionsHtml}</td>
			</tr>
		`;
	}

	/**
	 * Status Chips (Icon + Text + Color, Never Color Alone)
	 */
	function getStatusBadgeHtml(status) {
		switch (status) {
			case 'done':
				return `<span class="genisich-status-chip genisich-status-done"><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span> <span>${ __( 'Done &amp; Verified', 'genioussonu-site-checkup' ) }</span></span>`;
			case 'applied_unverified':
				return `<span class="genisich-status-chip genisich-status-unverified" title="${ __( 'Directive applied to server/config, but independent HTTP check has not verified live response', 'genioussonu-site-checkup' ) }"><span class="dashicons dashicons-warning" aria-hidden="true"></span> <span>${ __( 'Applied, Not Verified', 'genioussonu-site-checkup' ) }</span></span>`;
			case 'needs_action':
			case 'attention':
				// The row's own button says whether a fix can be applied; the chip only states the result.
				return `<span class="genisich-status-chip genisich-status-attention"><span class="dashicons dashicons-warning" aria-hidden="true"></span> <span>${ __( 'Needs action', 'genioussonu-site-checkup' ) }</span></span>`;
			case 'needs_host_or_manual':
				return `<span class="genisich-status-chip genisich-status-host-manual"><span class="dashicons dashicons-admin-tools" aria-hidden="true"></span> <span>${ __( 'Needs Host or Manual', 'genioussonu-site-checkup' ) }</span></span>`;
			case 'informational':
				return `<span class="genisich-status-chip genisich-status-info"><span class="dashicons dashicons-info" aria-hidden="true"></span> <span>${ __( 'Informational', 'genioussonu-site-checkup' ) }</span></span>`;
			case 'failed':
				return `<span class="genisich-status-chip genisich-status-critical"><span class="dashicons dashicons-dismiss" aria-hidden="true"></span> <span>${ __( 'Failed', 'genioussonu-site-checkup' ) }</span></span>`;
			case 'not_applicable':
				return `<span class="genisich-status-chip genisich-status-na"><span class="dashicons dashicons-minus" aria-hidden="true"></span> <span>${ __( 'Not Applicable in this environment', 'genioussonu-site-checkup' ) }</span></span>`;
			case 'pending':
			default:
				return `<span class="genisich-status-chip genisich-status-pending"><span class="dashicons dashicons-clock" aria-hidden="true"></span> <span>${ __( 'Pending', 'genioussonu-site-checkup' ) }</span></span>`;
		}
	}

	/**
	 * Level Badge HTML (Crisp Chips)
	 */
	function getLevelBadgeHtml(level, subType) {
		if (level === 'A') {
			if (subType === 'writes_files') {
				return `<span class="genisich-chip" title="${ __( 'Automated: File/Config Write', 'genioussonu-site-checkup' ) }">${ __( 'Level A (Config)', 'genioussonu-site-checkup' ) }</span>`;
			}
			return `<span class="genisich-chip genisich-chip-instant" title="${ __( 'Automated: Instant Safe Runtime', 'genioussonu-site-checkup' ) }">${ __( 'Level A (Instant)', 'genioussonu-site-checkup' ) }</span>`;
		}
		if (level === 'B') {
			return `<span class="genisich-chip" title="${ __( 'Guided Procedure', 'genioussonu-site-checkup' ) }">${ __( 'Level B (Guided)', 'genioussonu-site-checkup' ) }</span>`;
		}
		if (level === 'C') {
			return `<span class="genisich-chip" title="${ __( 'Manual SOP Verification', 'genioussonu-site-checkup' ) }">${ __( 'Level C (Manual)', 'genioussonu-site-checkup' ) }</span>`;
		}
		return `<span class="genisich-chip">${ __( 'Level', 'genioussonu-site-checkup' ) } ${escapeHtml(level)}</span>`;
	}

	/**
	 * Action Buttons HTML based on Task Classification:
	 * Exactly ONE primary action button + an overflow menu for secondary actions.
	 */
	function getActionButtonsHtml(task) {
		const verifiableTasks = [
			'clickjacking_protection', 'nosniff_header', 'hsts_header', 'hide_php_version',
			'disable_directory_listing', 'protect_sensitive_files', 'block_xmlrpc_htaccess',
			'deny_uploads_php', 'basic_firewall_rules', 'bad_bots_noise_reduction',
			'hide_wordpress_fingerprint', 'security_headers_csp', 'security_txt_check',
			'login_url_rename', 'disable_file_edit', 'wp_debug_display_check',
			'block_user_enumeration'
		];
		const canVerify = task.can_verify || verifiableTasks.indexOf(task.id) !== -1;
		const isScanner = isScannerTask(task);

		let primaryBtn = '';
		const secondaryActions = [];

		// Default secondary action: Inspect Details & Evidence in Drawer
		secondaryActions.push(`
			<button type="button" class="genisich-overflow-item" data-action="open-drawer" data-task-id="${escapeHtml(task.id)}">
				<span class="dashicons dashicons-visibility" aria-hidden="true"></span> ${ __( 'View Findings &amp; Evidence', 'genioussonu-site-checkup' ) }
			</button>
		`);

		// Check if manual Nginx snippet
		if (!state.supportsHtaccess && task.nginx_snippet && !task.has_nginx_tier1 && !task.has_nginx_tier2) {
			primaryBtn = `<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary genisich-btn-view-nginx" data-id="${escapeHtml(task.id)}"><span class="dashicons dashicons-networking"></span> ${ __( 'Nginx Snippet', 'genioussonu-site-checkup' ) }</button>`;
			if (canVerify) {
				secondaryActions.push(`
					<button type="button" class="genisich-overflow-item genisich-btn-verify" data-id="${escapeHtml(task.id)}">
						<span class="dashicons dashicons-update" aria-hidden="true"></span> ${ __( 'Verify HTTP Response', 'genioussonu-site-checkup' ) }
					</button>
				`);
			}
		}
		// Level A: Automated
		else if (task.automation_level === 'A') {
			if (task.id === 'detect_unwanted_plugins' && task.status === 'attention') {
				const flagged = (task.live_data && Array.isArray(task.live_data.plugins)) ? task.live_data.plugins : [];
				if (flagged.length > 0) {
					/* translators: %s: plugin name */
					primaryBtn = flagged.map(pl => `<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-danger genisich-btn-open-delete-plugin" data-slug="${escapeHtml(pl.slug)}" data-name="${escapeHtml(pl.name)}" data-path="${escapeHtml(pl.plugin_path)}"><span class="dashicons dashicons-trash" aria-hidden="true"></span> ${ sprintf( __( 'Remove %s', 'genioussonu-site-checkup' ), escapeHtml(pl.name) ) }</button>`).join(' ');
				} else {
					primaryBtn = `<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary genisich-btn-run" data-id="${escapeHtml(task.id)}"><span class="dashicons dashicons-update" aria-hidden="true"></span> ${ __( 'Re-scan', 'genioussonu-site-checkup' ) }</button>`;
				}
			} else if (task.status === 'done') {
				const label = isScanner ? __( 'Re-scan', 'genioussonu-site-checkup' ) : __( 'Re-run', 'genioussonu-site-checkup' );
				primaryBtn = `<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary genisich-btn-run" data-id="${escapeHtml(task.id)}" title="${ __( 'Task verified. Click to re-run.', 'genioussonu-site-checkup' ) }"><span class="dashicons dashicons-update"></span> ${label}</button>`;
			} else if (task.status === 'applied_unverified') {
				primaryBtn = `<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-warning genisich-btn-verify" data-id="${escapeHtml(task.id)}" title="${ __( 'Run live HTTP verification check', 'genioussonu-site-checkup' ) }"><span class="dashicons dashicons-update"></span> ${ __( 'Check Now', 'genioussonu-site-checkup' ) }</button>`;
				secondaryActions.push(`
					<button type="button" class="genisich-overflow-item genisich-btn-run" data-id="${escapeHtml(task.id)}">
						<span class="dashicons dashicons-controls-play" aria-hidden="true"></span> ${ __( 'Re-apply Directive', 'genioussonu-site-checkup' ) }
					</button>
				`);
			} else if (task.status === 'attention') {
				const label = isScanner ? __( 'Re-scan', 'genioussonu-site-checkup' ) : __( 'Fix / Re-run', 'genioussonu-site-checkup' );
				primaryBtn = `<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-warning genisich-btn-run" data-id="${escapeHtml(task.id)}" title="${ __( 'Action needed. Click to execute.', 'genioussonu-site-checkup' ) }"><span class="dashicons dashicons-controls-play"></span> ${label}</button>`;
			} else if (task.status === 'failed') {
				const retryLabel = isScanner ? __( 'Retry Scan', 'genioussonu-site-checkup' ) : __( 'Retry', 'genioussonu-site-checkup' );
				primaryBtn = `<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-danger genisich-btn-run" data-id="${escapeHtml(task.id)}" title="${ __( 'Task execution failed. Click to retry.', 'genioussonu-site-checkup' ) }"><span class="dashicons dashicons-warning"></span> ${retryLabel}</button>`;
			} else {
				const runLabel = isScanner ? __( 'Run Scan', 'genioussonu-site-checkup' ) : __( 'Run', 'genioussonu-site-checkup' );
				primaryBtn = `<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-primary genisich-btn-run" data-id="${escapeHtml(task.id)}"><span class="dashicons dashicons-controls-play"></span> ${runLabel}</button>`;
			}

			if (task.has_diff) {
				secondaryActions.push(`
					<button type="button" class="genisich-overflow-item genisich-btn-diff" data-id="${escapeHtml(task.id)}">
						<span class="dashicons dashicons-media-code" aria-hidden="true"></span> ${ __( 'View File Diff', 'genioussonu-site-checkup' ) }
					</button>
				`);
			}

			if (canVerify && task.status !== 'applied_unverified') {
				secondaryActions.push(`
					<button type="button" class="genisich-overflow-item genisich-btn-verify" data-id="${escapeHtml(task.id)}">
						<span class="dashicons dashicons-update" aria-hidden="true"></span> ${ __( 'Verify HTTP Response', 'genioussonu-site-checkup' ) }
					</button>
				`);
			}

			if (task.has_undo && (task.status === 'done' || task.status === 'applied_unverified')) {
				secondaryActions.push(`
					<button type="button" class="genisich-overflow-item genisich-overflow-danger genisich-btn-undo" data-id="${escapeHtml(task.id)}">
						<span class="dashicons dashicons-undo" aria-hidden="true"></span> ${ __( 'Revert Directive (Undo)', 'genioussonu-site-checkup' ) }
					</button>
				`);
			}
		}
		// Level B: Guided
		else if (task.automation_level === 'B') {
			if (task.id === 'inspect_sessions') {
				primaryBtn = `<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-primary genisich-btn-open-sessions"><span class="dashicons dashicons-desktop"></span> ${ __( 'Sessions', 'genioussonu-site-checkup' ) }</button>`;
			} else if (task.id === 'app_passwords') {
				primaryBtn = `<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-primary genisich-btn-open-app-passwords"><span class="dashicons dashicons-admin-network"></span> ${ __( 'Passwords', 'genioussonu-site-checkup' ) }</button>`;
			} else if (task.id === 'csp_report_collector') {
				primaryBtn = `<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-primary genisich-btn-run" data-id="${escapeHtml(task.id)}"><span class="dashicons dashicons-controls-play"></span> ${ __( 'Check Header', 'genioussonu-site-checkup' ) }</button>`;
				secondaryActions.push(`
					<button type="button" class="genisich-overflow-item genisich-btn-open-csp-reports">
						<span class="dashicons dashicons-shield-alt" aria-hidden="true"></span> ${ __( 'View Reports', 'genioussonu-site-checkup' ) }
					</button>
				`);
			} else if (task.guide_data && task.guide_data.action === 'modal_login_rename') {
				primaryBtn = `<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-primary genisich-btn-open-login-rename"><span class="dashicons dashicons-admin-network"></span> ${ __( 'Login URL', 'genioussonu-site-checkup' ) }</button>`;
				if (canVerify) {
					secondaryActions.push(`
						<button type="button" class="genisich-overflow-item genisich-btn-verify" data-id="${escapeHtml(task.id)}">
							<span class="dashicons dashicons-update" aria-hidden="true"></span> ${ __( 'Verify Live URL', 'genioussonu-site-checkup' ) }
						</button>
					`);
				}
			} else if (task.guide_data && task.guide_data.link) {
				primaryBtn = `<a href="${escapeHtml(task.guide_data.link)}" class="genisich-btn genisich-btn-sm genisich-btn-secondary" target="_blank" rel="noopener noreferrer"><span class="dashicons dashicons-external"></span> ${escapeHtml(task.guide_data.button_label || __( 'Configure', 'genioussonu-site-checkup' ))}</a>`;
			} else {
				primaryBtn = `<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary" data-action="open-drawer" data-task-id="${escapeHtml(task.id)}"><span class="dashicons dashicons-visibility"></span> ${ __( 'View Steps', 'genioussonu-site-checkup' ) }</button>`;
			}
		}
		// Level C: Manual SOP Tracking
		else if (task.automation_level === 'C') {
			primaryBtn = `<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary genisich-btn-open-note" data-id="${escapeHtml(task.id)}"><span class="dashicons dashicons-edit"></span> ${ task.status === 'done' ? __( 'Edit Notes', 'genioussonu-site-checkup' ) : __( 'Mark Done', 'genioussonu-site-checkup' ) }</button>`;
		}

		// Notes and reminders are stored for manual (Level C) checklist items only.
		if (task.automation_level === 'C') {
			secondaryActions.push(`
				<button type="button" class="genisich-overflow-item genisich-btn-open-note" data-id="${escapeHtml(task.id)}">
					<span class="dashicons dashicons-edit" aria-hidden="true"></span> ${ task.note ? __( 'Edit Notes &amp; Reminders', 'genioussonu-site-checkup' ) : __( 'Add Note / Reminder', 'genioussonu-site-checkup' ) }
				</button>
			`);
		}

		// If task has Nginx snippet, offer it
		if (task.nginx_snippet && state.serverType !== 'apache') {
			secondaryActions.push(`
				<button type="button" class="genisich-overflow-item genisich-btn-view-nginx" data-id="${escapeHtml(task.id)}">
					<span class="dashicons dashicons-networking" aria-hidden="true"></span> ${ __( 'Nginx Snippet', 'genioussonu-site-checkup' ) }
				</button>
			`);
		}

		let overflowMenuHtml = '';
		if (secondaryActions.length > 0) {
			/* translators: %s: task title */
			const moreActionsLabel = sprintf( __( 'More actions for %s', 'genioussonu-site-checkup' ), task.title );
			overflowMenuHtml = `
				<div class="genisich-overflow-menu">
				<button type="button" class="genisich-btn-overflow" aria-haspopup="menu" aria-expanded="false" aria-label="${ escapeHtml(moreActionsLabel) }" title="${ __( 'More actions', 'genioussonu-site-checkup' ) }">
						<span class="dashicons dashicons-ellipsis" aria-hidden="true"></span>
					</button>
					<div class="genisich-overflow-dropdown" role="menu">
						${secondaryActions.join('').replace(/<button type="button" class="genisich-overflow-item/g, '<button type="button" role="menuitem" class="genisich-overflow-item')}
					</div>
				</div>
			`;
		}

		return `<div class="genisich-action-group">${primaryBtn}${overflowMenuHtml}</div>`;
	}

	/**
	 * Open the Side Drawer with comprehensive findings and live evidence trail
	 */
	function openTaskDrawer(task) {
		if (!dom.drawer || !task) return;
		state.previouslyFocusedElement = focusReturnTarget();
		state.drawerTaskId = task.id;

		if (dom.drawerTitle) dom.drawerTitle.textContent = task.title || __( 'Procedure Details', 'genioussonu-site-checkup' );
		if (dom.drawerLevelChip) {
			const chip = document.createElement('span');
			chip.innerHTML = getLevelBadgeHtml(task.automation_level || 'A', task.sub_type);
			dom.drawerLevelChip.textContent = chip.textContent;
		}
		if (dom.drawerBody) {
			const statusBadge = getStatusBadgeHtml(task.status);
			let evidenceHtml = '';
			if (task.live_message) {
				evidenceHtml += `<div class="genisich-drawer-evidence-box"><strong>${ __( 'Latest result:', 'genioussonu-site-checkup' ) }</strong><br>${escapeHtml(task.live_message)}</div>`;
			}
			if (task.plugin_capability && task.plugin_capability !== task.live_message) {
				evidenceHtml += `<div class="genisich-drawer-evidence-box" style="margin-top:8px;"><strong>${ __( 'What Site Checkup can do:', 'genioussonu-site-checkup' ) }</strong><br>${escapeHtml(task.plugin_capability)}</div>`;
			}
			if (task.live_data) {
				const dataStr = typeof task.live_data === 'object' ? JSON.stringify(task.live_data, null, 2) : String(task.live_data);
				evidenceHtml += `<div class="genisich-drawer-evidence-box" style="margin-top:8px;"><strong>${ __( 'Evidence Payload:', 'genioussonu-site-checkup' ) }</strong><pre style="margin:6px 0 0;font-size:11px;overflow-x:auto;"><code>${escapeHtml(dataStr)}</code></pre></div>`;
			}
			if (task.vulnerabilities && task.vulnerabilities.length > 0) {
				evidenceHtml += `<div style="margin-top:8px;"><strong>${ __( 'Known Vulnerabilities:', 'genioussonu-site-checkup' ) }</strong>${renderVulnerabilityFindingsHtml(task)}</div>`;
			}
			if (!evidenceHtml) {
				evidenceHtml = `<p class="genisich-text-muted" style="margin:0;">${ __( 'No live telemetry recorded yet. Run verification to generate evidence.', 'genioussonu-site-checkup' ) }</p>`;
			}

			dom.drawerBody.innerHTML = `
				<div class="genisich-drawer-section">
					<h4>${ __( 'Status &amp; Verification', 'genioussonu-site-checkup' ) }</h4>
					<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
						${statusBadge}
						<span class="genisich-chip">${escapeHtml((state.sections[task.section] && state.sections[task.section].label) || task.section || '')}</span>
						${ task.last_run_at ? `<span class="genisich-text-muted" style="font-size:12px;">${ __( 'Last Run:', 'genioussonu-site-checkup' ) } ${formatDate(task.last_run_at)}</span>` : '' }
					</div>
				</div>
				<div class="genisich-drawer-section">
					<h4>${ __( 'Why it matters', 'genioussonu-site-checkup' ) }</h4>
					<div class="genisich-drawer-evidence-box">
						<p style="margin:0;">${escapeHtml(task.description || __( 'No description available.', 'genioussonu-site-checkup' ) )}</p>
					</div>
				</div>
				<div class="genisich-drawer-section">
					<h4>${ __( 'Live Findings &amp; Evidence Trail', 'genioussonu-site-checkup' ) }</h4>
					${evidenceHtml}
				</div>
				${task.note ? `
				<div class="genisich-drawer-section">
					<h4>${ __( 'Administrator Note', 'genioussonu-site-checkup' ) }</h4>
					<div class="genisich-drawer-evidence-box"><p style="margin:0;">${escapeHtml(task.note)}</p></div>
				</div>
				` : ''}
			`;
		}
		if (dom.drawerFooter) {
			dom.drawerFooter.innerHTML = `
				<button type="button" class="genisich-btn genisich-btn-secondary" id="genisich-btn-drawer-close">${ __( 'Close', 'genioussonu-site-checkup' ) }</button>
				<button type="button" class="genisich-btn genisich-btn-primary genisich-btn-run" data-id="${escapeHtml(task.id)}">
					<span class="dashicons dashicons-controls-play"></span> ${ __( 'Run Verification', 'genioussonu-site-checkup' ) }
				</button>
			`;
			const closeBtn = document.getElementById('genisich-btn-drawer-close');
			if (closeBtn) closeBtn.addEventListener('click', closeTaskDrawer);
		}

		if (dom.drawerBackdrop) {
			dom.drawerBackdrop.style.display = 'block';
			setTimeout(() => dom.drawerBackdrop.classList.add('active'), 10);
		}
		dom.drawer.style.display = 'flex';
		dom.drawer.setAttribute('aria-hidden', 'false');
		setTimeout(() => dom.drawer.classList.add('active'), 10);
		if (dom.drawerClose) dom.drawerClose.focus();
	}

	/**
	 * Close the Side Drawer
	 */
	function closeTaskDrawer() {
		if (!dom.drawer) return;
		state.drawerTaskId = null;
		dom.drawer.classList.remove('active');
		dom.drawer.setAttribute('aria-hidden', 'true');
		if (dom.drawerBackdrop) {
			dom.drawerBackdrop.classList.remove('active');
			setTimeout(() => {
				if (dom.drawerBackdrop) dom.drawerBackdrop.style.display = 'none';
				if (dom.drawer) dom.drawer.style.display = 'none';
			}, 250);
		} else {
			dom.drawer.style.display = 'none';
		}
		if (state.previouslyFocusedElement && typeof state.previouslyFocusedElement.focus === 'function') {
			state.previouslyFocusedElement.focus();
			state.previouslyFocusedElement = null;
		}
	}

	/**
	 * Close all open overflow menus
	 */
	function closeAllOverflowMenus() {
		document.querySelectorAll('.genisich-overflow-menu.open').forEach(m => {
			m.classList.remove('open');
			const btn = m.querySelector('.genisich-btn-overflow');
			if (btn) btn.setAttribute('aria-expanded', 'false');
		});
	}

	/**
	 * Synchronize Sticky Bulk Action Bar with ready tasks count and execution state
	 */
	function updateStickyBulkBar() {
		if (!dom.stickyBulkBar) return;
		// Only checklist screens get the bar; Overview has its own button and tool screens have none.
		const isTaskTab = ['overview', 'features', 'audit_trail', 'dev_toolkit', 'settings', 'rest_api'].indexOf(state.activeTab) === -1;
		const pendingSafeTasks = state.tasks.filter(t => isScannerTask(t) && t.status !== 'done');

		if (state.batchRunning || (isTaskTab && pendingSafeTasks.length > 0 && !state.sectionRunVisible)) {
			dom.stickyBulkBar.style.display = 'block';
			if (state.batchRunning) {
				if (dom.stickyProgressWrap) dom.stickyProgressWrap.style.display = 'flex';
				if (dom.btnStickyBatchCancel) dom.btnStickyBatchCancel.style.display = 'inline-flex';
				if (dom.btnStickyBatchRun) dom.btnStickyBatchRun.style.display = 'none';
				if (dom.stickyBulkTitle) dom.stickyBulkTitle.textContent = __( 'Running Safe Verification...', 'genioussonu-site-checkup' );
				/* translators: 1: completed procedures count, 2: total procedures count */
				if (dom.stickyBulkDesc) dom.stickyBulkDesc.textContent = sprintf( __( '%1$d of %2$d procedures completed', 'genioussonu-site-checkup' ), state.batchIndex, state.batchTotal );
				const pct = state.batchTotal > 0 ? Math.round((state.batchIndex / state.batchTotal) * 100) : 0;
				if (dom.stickyProgressFill) dom.stickyProgressFill.style.width = `${pct}%`;
				if (dom.stickyProgressCount) dom.stickyProgressCount.textContent = `${state.batchIndex} / ${state.batchTotal}`;
			} else {
				if (dom.stickyProgressWrap) dom.stickyProgressWrap.style.display = 'none';
				if (dom.btnStickyBatchCancel) dom.btnStickyBatchCancel.style.display = 'none';
				if (dom.btnStickyBatchRun) {
					dom.btnStickyBatchRun.style.display = 'inline-flex';
					dom.btnStickyBatchRun.disabled = false;
				}
				/* translators: %d: number of read-only checks ready to run */
				if (dom.stickyBulkTitle) dom.stickyBulkTitle.textContent = sprintf( _n( '%d check ready', '%d checks ready', pendingSafeTasks.length, 'genioussonu-site-checkup' ), pendingSafeTasks.length );
				if (dom.stickyBulkDesc) dom.stickyBulkDesc.textContent = __( 'These checks only read your site and change nothing.', 'genioussonu-site-checkup' );
			}
		} else {
			dom.stickyBulkBar.style.display = 'none';
		}
	}


	/**
	 * Bind click listeners to table row action buttons
	 */
	function bindRowEvents() {
		// Event delegation on dom.app handles all row buttons reliably
	}

	/**
	 * Run a single task via REST API
	 */
	async function runTask(taskId, btnElement = null, reauthToken = null) {
		const task = state.tasks.find(t => t.id === taskId);
		if (!task) return;

		const isScanner = isScannerTask(task);
		const token = reauthToken || getActiveReauthToken();
		const originalBtnHtml = btnElement ? btnElement.innerHTML : '';

		// Set button loading state
		if (btnElement) {
			btnElement.disabled = true;
			btnElement.innerHTML = `<span class="genisich-spinner"></span> ${ isScanner ? __( 'Scanning...', 'genioussonu-site-checkup' ) : __( 'Running...', 'genioussonu-site-checkup' ) }`;
		}

		try {
			const headers = {};
			if (window.genisichData && window.genisichData.nonces && window.genisichData.nonces.run_task) {
				headers['X-GENISICH-Nonce'] = window.genisichData.nonces.run_task;
			}
			if (token) {
				headers['X-GENISICH-Reauth'] = token;
			}

			const res = await apiCall({
				path: `/genioussonu-site-checkup/v1/tasks/${taskId}/run`,
				method: 'POST',
				headers: headers,
				data: Object.assign(
					{ force: true, force_refresh: true },
					token ? { reauth_token: token } : {}
				),
			});

			// Re-authentication check
			if (res && res.reauth_required) {
				clearReauthToken();
				if (btnElement) {
					btnElement.disabled = false;
					btnElement.innerHTML = `<span class="dashicons dashicons-lock"></span> ${ __( 'Password Required', 'genioussonu-site-checkup' ) }`;
				}
				requireReauth((freshToken) => {
					runTask(taskId, btnElement, freshToken);
				});
				return;
			}

			if (res.backup_required) {
				// Backup gate triggered! Show modal
				state.pendingActionTask = taskId;
				if (dom.backupTriggerLink && res.backup_info && res.backup_info.trigger_url) {
					dom.backupTriggerLink.href = res.backup_info.trigger_url;
					/* translators: %s: backup plugin name */
				dom.backupTriggerText.textContent = sprintf( __( 'Open %s', 'genioussonu-site-checkup' ), res.backup_info.plugin_name || __( 'Backup Plugin', 'genioussonu-site-checkup' ) );
				}
				openModal(dom.modalBackup);
				if (btnElement) {
					btnElement.disabled = false;
					btnElement.innerHTML = originalBtnHtml;
				}
				return;
			}

			// Update task state
			task.status = res.status || (res.success ? 'done' : 'failed');
			task.live_message = res.live_message || res.message;
			task.last_run_at = res.last_run_at || new Date().toISOString();
			if (res.live_data) {
				task.live_data = res.live_data;
			}

			// Keep track of the task just updated so it highlights and doesn't get filtered out
			state.justUpdatedTaskId = taskId;

			// Recalculate summary metrics
			state.doneCount = state.tasks.filter(t => t.status === 'done').length;
			state.sopCoveragePct = Math.round((state.doneCount / state.totalCount) * 100);

			updateKpis();
			renderTasksTable();

		} catch (err) {
			console.error(`Task ${taskId} failed:`, err);
			task.status = 'failed';
			task.live_message = err.message || __( 'The check could not run.', 'genioussonu-site-checkup' );
			state.justUpdatedTaskId = taskId;
			renderTasksTable();
		} finally {
			// Row buttons are replaced when the table re-renders; a button that survives (the drawer's) is reset here.
			if (btnElement && document.contains(btnElement) && btnElement.querySelector('.genisich-spinner')) {
				btnElement.disabled = false;
				btnElement.innerHTML = originalBtnHtml;
			}
			// Show the new result in the drawer if it is open on this task.
			if (dom.drawer && dom.drawer.classList.contains('active') && state.drawerTaskId === taskId) {
				const returnTo = state.previouslyFocusedElement;
				openTaskDrawer(task);
				state.previouslyFocusedElement = returnTo;
				const again = dom.drawerFooter ? dom.drawerFooter.querySelector('.genisich-btn-run') : null;
				if (again) again.focus();
			}
		}
	}

	/**
	 * Undo a task via REST API
	 */
	async function undoTask(taskId, btnElement = null, reauthToken = null) {
		const task = state.tasks.find(t => t.id === taskId);
		if (!task) return;

		const token = reauthToken || getActiveReauthToken();

		if (btnElement) {
			btnElement.disabled = true;
			btnElement.innerHTML = `<span class="genisich-spinner"></span> ${ __( 'Undoing...', 'genioussonu-site-checkup' ) }`;
		}

		try {
			const headers = {};
			if (window.genisichData && window.genisichData.nonces && window.genisichData.nonces.undo_task) {
				headers['X-GENISICH-Nonce'] = window.genisichData.nonces.undo_task;
			}
			if (token) {
				headers['X-GENISICH-Reauth'] = token;
			}

			const res = await apiCall({
				path: `/genioussonu-site-checkup/v1/tasks/${taskId}/undo`,
				method: 'POST',
				headers: headers,
				data: token ? { reauth_token: token } : {},
			});

			if (res && res.reauth_required) {
				clearReauthToken();
				if (btnElement) {
					btnElement.disabled = false;
					btnElement.innerHTML = `<span class="dashicons dashicons-lock"></span> ${ __( 'Password Required', 'genioussonu-site-checkup' ) }`;
				}
				requireReauth((freshToken) => {
					undoTask(taskId, btnElement, freshToken);
				});
				return;
			}

			task.status = res.status || 'pending';
			task.live_message = res.live_message || res.message;
			state.justUpdatedTaskId = taskId;

			state.doneCount = state.tasks.filter(t => t.status === 'done').length;
			state.sopCoveragePct = Math.round((state.doneCount / state.totalCount) * 100);

			updateKpis();
			renderTasksTable();
		} catch (err) {
			console.error(`Undo failed for ${taskId}:`, err);
			/* translators: %s: error details */
			alert( sprintf( __( 'Undo failed: %s', 'genioussonu-site-checkup' ), err.message || __( 'Unknown error', 'genioussonu-site-checkup' ) ) );
			if (btnElement) btnElement.disabled = false;
		}
	}

	/**
	 * Verify a task via independent live HTTP verification REST API
	 */
	async function verifyTask(taskId, btnElement = null) {
		const task = state.tasks.find(t => t.id === taskId);
		if (!task) return;

		let origHtml = '';
		if (btnElement) {
			origHtml = btnElement.innerHTML;
			btnElement.disabled = true;
			btnElement.innerHTML = `<span class="genisich-spinner"></span> ${ __( 'Checking...', 'genioussonu-site-checkup' ) }`;
		}

		try {
			const res = await apiCall({
				path: `/genioussonu-site-checkup/v1/tasks/${taskId}/verify`,
				method: 'POST',
				data: { force_fresh: true },
			});

			task.status = res.status || (res.verified ? 'done' : 'applied_unverified');
			task.live_message = res.message || (res.verified ? __( 'Enforcement verified live.', 'genioussonu-site-checkup' ) : __( 'Verification check could not confirm enforcement.', 'genioussonu-site-checkup' ));
			task.last_run_at = new Date().toISOString();
			state.justUpdatedTaskId = taskId;

			state.doneCount = state.tasks.filter(t => t.status === 'done').length;
			state.sopCoveragePct = Math.round((state.doneCount / state.totalCount) * 100);

			updateKpis();
			renderTasksTable();
		} catch (err) {
			console.error(`Verification check failed for ${taskId}:`, err);
			/* translators: %s: error message */
			task.live_message = sprintf( __( 'Verification error: %s', 'genioussonu-site-checkup' ), err.message || __( 'Check failed', 'genioussonu-site-checkup' ) );
			state.justUpdatedTaskId = taskId;
			renderTasksTable();
		} finally {
			if (btnElement) {
				btnElement.disabled = false;
				btnElement.innerHTML = origHtml;
			}
		}
	}

	/**
	 * Verify fix for a specific vulnerability finding via REST API
	 */
	async function verifyVulnerabilityFix(slug, type, btnElement = null) {
		let origHtml = '';
		if (btnElement) {
			origHtml = btnElement.innerHTML;
			btnElement.disabled = true;
			btnElement.innerHTML = `<span class="genisich-spinner" style="width:12px;height:12px;display:inline-block;vertical-align:middle;margin-right:4px;"></span> ${ __( 'Checking Fix...', 'genioussonu-site-checkup' ) }`;
		}

		try {
			const res = await apiCall({
				path: '/genioussonu-site-checkup/v1/vulnerabilities/verify-fix',
				method: 'POST',
				data: { slug: slug, type: type },
			});

			if (res && res.verification_status) {
				if (res.verification_status === 'done') {
					/* translators: %s: vulnerable plugin/theme slug */
					alert( res.message || sprintf( __( 'Verified: Vulnerability in “%s” is resolved.', 'genioussonu-site-checkup' ), slug ) );
				} else if (res.verification_status === 'applied_unverified') {
					/* translators: %s: vulnerable plugin/theme slug */
					alert( res.message || sprintf( __( 'Applied, Not Verified: “%s” version was updated, but live external check was unreachable.', 'genioussonu-site-checkup' ), slug ) );
				} else {
					/* translators: %s: vulnerable plugin/theme slug */
					alert( res.message || sprintf( __( 'Verification Failed: “%s” remains vulnerable within the affected range.', 'genioussonu-site-checkup' ), slug ) );
				}

				// Re-fetch tasks to update live findings state and metrics
				await loadTasks();
				if (state.activeTab === 'audit_trail') {
					await loadAuditLogs();
				}
			} else {
				alert( (res && res.message) ? res.message : __( 'Fix verification failed: Unexpected response.', 'genioussonu-site-checkup' ) );
			}
		} catch (err) {
			console.error(`Fix verification error for ${slug}:`, err);
			/* translators: %s: error details */
			alert( sprintf( __( 'Fix verification error: %s', 'genioussonu-site-checkup' ), err.message || __( 'Unknown error', 'genioussonu-site-checkup' ) ) );
		} finally {
			if (btnElement) {
				btnElement.disabled = false;
				btnElement.innerHTML = origHtml;
			}
		}
	}

	/**
	 * Run All Safe Tasks (Hero button & Quick Action entry point)
	 */
	function runBatchSafeTasks() {
		return startBatchRunner();
	}

	/**
	 * Client-Driven Sequential Batch Runner ("Run All Safe Tasks")
	 * Executes one task per REST call, advances on success, pauses on error.
	 */
	async function startBatchRunner() {
		// Only select non-file-writing, instant, uncompleted Level A tasks
		const queue = state.tasks
			.filter(t => isScannerTask(t) && t.status !== 'done')
			.map(t => t.id);

		if (queue.length === 0) {
			showToast( 'info', __( 'Read-only checks', 'genioussonu-site-checkup' ), __( 'Every read-only check is already up to date.', 'genioussonu-site-checkup' ) );
			return;
		}

		state.batchRunning = true;
		state.batchRunId = (state.batchRunId || 0) + 1;
		state.batchQueue = queue;
		state.batchTotal = queue.length;
		state.batchIndex = 0;

		if (dom.batchBanner) dom.batchBanner.style.display = 'flex';
		if (dom.batchProgress) dom.batchProgress.style.backgroundColor = 'var(--genisich-brand)';
		if (dom.btnBatchRun) dom.btnBatchRun.disabled = true;
		if (dom.btnHeroRunSafe) dom.btnHeroRunSafe.disabled = true;
		if (dom.btnRunSection) dom.btnRunSection.disabled = true;
		updateStickyBulkBar();

		processNextBatchTask();
	}

	/**
	 * Process next item in sequential batch queue
	 */
	async function processNextBatchTask(runId = state.batchRunId) {
		// A cancelled run whose request is still in flight must not keep going next to a new run.
		if (!state.batchRunning || runId !== state.batchRunId) return;

		if (state.batchIndex >= state.batchTotal) {
			// Finished all tasks!
			finishBatchRunner();
			return;
		}

		const taskId = state.batchQueue[state.batchIndex];
		const task = state.tasks.find(t => t.id === taskId);

		dom.batchCount.textContent = `${state.batchIndex + 1} / ${state.batchTotal}`;
		/* translators: %s: task title or ID */
		dom.batchText.textContent = sprintf( __( 'Running: %s…', 'genioussonu-site-checkup' ), task ? task.title : taskId );
		const progressPct = Math.round((state.batchIndex / state.batchTotal) * 100);
		dom.batchProgress.style.width = `${progressPct}%`;
		updateStickyBulkBar();

		try {
			const res = await apiCall({
				path: `/genioussonu-site-checkup/v1/tasks/${taskId}/run`,
				method: 'POST',
			});
			if (runId !== state.batchRunId) return;

			if (task) {
				task.status = res.status || (res.success ? 'done' : 'failed');
				task.live_message = res.live_message || res.message;
				task.last_run_at = new Date().toISOString();
			}

			// If task failed, pause sequence and let user inspect
			if (!res.success && res.status !== 'done') {
				/* translators: %s: task title or ID */
				dom.batchText.textContent = sprintf( __( 'Paused: Task “%s” reported an issue.', 'genioussonu-site-checkup' ), task ? task.title : taskId );
				dom.batchProgress.style.backgroundColor = 'var(--genisich-critical)';
				state.batchRunning = false;
				if (dom.btnBatchRun) dom.btnBatchRun.disabled = false;
				if (dom.btnHeroRunSafe) dom.btnHeroRunSafe.disabled = false;
				if (dom.btnRunSection) dom.btnRunSection.disabled = false;
				showToast( 'error', __( 'Batch Execution Paused', 'genioussonu-site-checkup' ), /* translators: %s: task title or ID */ sprintf( __( 'Task “%s” reported an issue.', 'genioussonu-site-checkup' ), task ? task.title : taskId ) );
				updateStickyBulkBar();
				renderTasksTable();
				return;
			}

			state.batchIndex++;
			state.doneCount = state.tasks.filter(t => t.status === 'done').length;
			state.sopCoveragePct = state.totalCount > 0 ? Math.round((state.doneCount / state.totalCount) * 100) : 0;
			updateKpis();
			renderTasksTable();

			// Short pause before next request to keep browser responsive
			setTimeout(() => processNextBatchTask(runId), 350);

		} catch (err) {
			if (runId !== state.batchRunId) return;
			/* translators: %s: error message */
			dom.batchText.textContent = sprintf( __( 'Paused on error: %s', 'genioussonu-site-checkup' ), err.message || __( 'Execution failed', 'genioussonu-site-checkup' ) );
			dom.batchProgress.style.backgroundColor = 'var(--genisich-critical)';
			state.batchRunning = false;
			if (dom.btnBatchRun) dom.btnBatchRun.disabled = false;
			if (dom.btnHeroRunSafe) dom.btnHeroRunSafe.disabled = false;
			if (dom.btnRunSection) dom.btnRunSection.disabled = false;
			showToast( 'error', __( 'Execution Error', 'genioussonu-site-checkup' ), err.message || __( 'Execution failed', 'genioussonu-site-checkup' ) );
			updateStickyBulkBar();
			renderTasksTable();
		}
	}

	function finishBatchRunner() {
		state.batchRunning = false;
		if (dom.batchProgress) dom.batchProgress.style.width = '100%';
		if (dom.batchText) dom.batchText.textContent = __( 'All safe tasks executed successfully!', 'genioussonu-site-checkup' );
		if (dom.btnBatchRun) dom.btnBatchRun.disabled = false;
		if (dom.btnHeroRunSafe) dom.btnHeroRunSafe.disabled = false;
		if (dom.btnRunSection) dom.btnRunSection.disabled = false;

		state.doneCount = state.tasks.filter(t => t.status === 'done').length;
		state.sopCoveragePct = state.totalCount > 0 ? Math.round((state.doneCount / state.totalCount) * 100) : 0;
		updateKpis();
		updateStickyBulkBar();
		showToast( 'success', __( 'Batch Verification Complete', 'genioussonu-site-checkup' ), __( 'All automated safe tasks verified successfully.', 'genioussonu-site-checkup' ) );

		setTimeout(() => {
			if (dom.batchBanner) dom.batchBanner.style.display = 'none';
			if (dom.batchProgress) {
				dom.batchProgress.style.width = '0%';
				dom.batchProgress.style.backgroundColor = '';
			}
		}, 3500);
	}

	function stopBatchRunner() {
		state.batchRunning = false;
		state.batchRunId = (state.batchRunId || 0) + 1;
		if (dom.batchBanner) dom.batchBanner.style.display = 'none';
		if (dom.btnBatchRun) dom.btnBatchRun.disabled = false;
		if (dom.btnHeroRunSafe) dom.btnHeroRunSafe.disabled = false;
		if (dom.btnRunSection) dom.btnRunSection.disabled = false;
		updateStickyBulkBar();
	}

	/**
	 * Open Diff Preview Modal
	 */
	async function openDiffModal(taskId) {
		const task = state.tasks.find(t => t.id === taskId);
		if (!task) return;

		state.pendingActionTask = taskId;
		/* translators: %s: target filename (wp-config.php or .htaccess) */
		dom.diffFileTarget.textContent = sprintf( __( 'Target: %s', 'genioussonu-site-checkup' ), '…' );
		if (dom.diffUndoNote) {
			dom.diffUndoNote.textContent = task.has_undo ? __( 'Yes. Use Undo in this item\'s menu at any time.', 'genioussonu-site-checkup' ) : __( 'No. This change cannot be undone.', 'genioussonu-site-checkup' );
		}
		dom.diffContent.textContent = __( 'Loading diff preview...', 'genioussonu-site-checkup' );
		openModal(dom.modalDiff);

		try {
			const res = await apiCall({
				path: `/genioussonu-site-checkup/v1/tasks/${taskId}/diff`,
			});

			if (res.diff && res.diff.file) {
				/* translators: %s: target filename (wp-config.php or .htaccess) */
				dom.diffFileTarget.textContent = sprintf( __( 'Target: %s', 'genioussonu-site-checkup' ), res.diff.file );
			}
			if (res.diff && res.diff.insert_block) {
				dom.diffContent.textContent = res.diff.insert_block;
			} else {
				dom.diffContent.textContent = JSON.stringify(res.diff, null, 2);
			}
		} catch (err) {
			/* translators: %s: error details */
			dom.diffContent.textContent = sprintf( __( 'Error loading diff: %s', 'genioussonu-site-checkup' ), err.message || __( 'Failed', 'genioussonu-site-checkup' ) );
		}
	}

	/**
	 * Open Nginx Snippet Modal
	 */
	function openNginxModal(taskId) {
		const task = state.tasks.find(t => t.id === taskId);
		if (!task || !task.nginx_snippet) return;

		dom.nginxCode.textContent = task.nginx_snippet;
		openModal(dom.modalNginx);
	}

	/**
	 * Open Manual Note Modal (Level C)
	 */
	function openNoteModal(taskId) {
		const task = state.tasks.find(t => t.id === taskId);
		if (!task) return;

		state.pendingActionTask = taskId;
		/* translators: %s: task title */
		dom.noteModalTitle.textContent = sprintf( __( 'Audit: %s', 'genioussonu-site-checkup' ), task.title );
		dom.noteTaskDesc.textContent = task.description;
		dom.taskNote.value = task.note || '';
		const keepOpt = dom.taskReminder.querySelector('option[value="keep"]');
		if (keepOpt) keepOpt.remove();
		if (task.next_reminder_at) {
			const due = new Date(String(task.next_reminder_at).replace(' ', 'T') + 'Z');
			/* translators: %s: date the current reminder is due */
			const opt = new Option(sprintf( __( 'Keep current reminder (due %s)', 'genioussonu-site-checkup' ), isNaN(due) ? task.next_reminder_at : due.toLocaleDateString() ), 'keep');
			dom.taskReminder.insertBefore(opt, dom.taskReminder.firstChild);
			dom.taskReminder.value = 'keep';
		} else {
			dom.taskReminder.value = 'none';
		}

		// Toggle password generator visibility for credential rotation tasks
		if (dom.passgenBox) {
			if (taskId.includes('password') || taskId.includes('credential')) {
				dom.passgenBox.style.display = 'flex';
				if (dom.generatedPass) dom.generatedPass.value = '';
			} else {
				dom.passgenBox.style.display = 'none';
			}
		}

		openModal(dom.modalNote);
	}

	/**
	 * Save Manual Note & Reminder via REST API
	 */
	async function saveManualNote() {
		const taskId = state.pendingActionTask;
		const task = state.tasks.find(t => t.id === taskId);
		if (!task) return;

		const note = dom.taskNote.value.trim();
		const reminderChoice = dom.taskReminder.value;

		// null keeps the saved reminder; an empty string clears it.
		let nextReminderAt = reminderChoice === 'keep' ? null : '';
		const now = new Date();
		if (reminderChoice === '15_days') {
			now.setDate(now.getDate() + 15);
			nextReminderAt = now.toISOString().slice(0, 19).replace('T', ' ');
		} else if (reminderChoice === '30_days') {
			now.setDate(now.getDate() + 30);
			nextReminderAt = now.toISOString().slice(0, 19).replace('T', ' ');
		} else if (reminderChoice === '6_months') {
			now.setMonth(now.getMonth() + 6);
			nextReminderAt = now.toISOString().slice(0, 19).replace('T', ' ');
		}

		dom.btnSaveNote.disabled = true;

		try {
			await apiCall({
				path: `/genioussonu-site-checkup/v1/tasks/${taskId}/status`,
				method: 'POST',
				headers: (window.genisichData && window.genisichData.nonces && window.genisichData.nonces.update_status) ? { 'X-GENISICH-Nonce': window.genisichData.nonces.update_status } : {},
				data: {
					status: 'done',
					note: note,
					next_reminder_at: nextReminderAt,
				},
			});

			task.status = 'done';
			task.note = note;
			if (nextReminderAt !== null) task.next_reminder_at = nextReminderAt || null;

			state.doneCount = state.tasks.filter(t => t.status === 'done').length;
			state.sopCoveragePct = Math.round((state.doneCount / state.totalCount) * 100);

			closeAllModals();
			updateKpis();
			renderTasksTable();
		} catch (err) {
			/* translators: %s: error details */
			alert( sprintf( __( 'Failed to save: %s', 'genioussonu-site-checkup' ), err.message || __( 'Error', 'genioussonu-site-checkup' ) ) );
		} finally {
			dom.btnSaveNote.disabled = false;
		}
	}

	/**
	 * Submit Custom Login Rename
	 */
	async function submitLoginRename(saved) {
		// After a password prompt the dialog has been closed and its CHANGE field cleared: retry with the saved values.
		const retry = saved && typeof saved.slug === 'string';
		const slug = retry ? saved.slug : dom.inputLoginSlug.value.trim();
		const confirm = retry ? saved.confirm : dom.inputLoginConfirm.value.trim();

		dom.btnConfirmLoginRename.disabled = true;

		try {
			const res = await apiCall({
				path: '/genioussonu-site-checkup/v1/tasks/set-login-slug',
				method: 'POST',
				headers: (window.genisichData && window.genisichData.nonces && window.genisichData.nonces.set_login_slug) ? { 'X-GENISICH-Nonce': window.genisichData.nonces.set_login_slug } : {},
				data: { slug, confirm },
			});

			if (res && res.reauth_required) {
				clearReauthToken();
				dom.btnConfirmLoginRename.disabled = false;
				requireReauth(() => {
					submitLoginRename({ slug, confirm });
				});
				return;
			}

			if (res.success) {
				alert(res.message);
				closeAllModals();
				loadTasks();
			} else {
				/* translators: %s: error message */
			alert( sprintf( __( 'Failed: %s', 'genioussonu-site-checkup' ), res.message ) );
				dom.btnConfirmLoginRename.disabled = false;
			}
		} catch (err) {
			/* translators: %s: error message */
			alert( sprintf( __( 'Error: %s', 'genioussonu-site-checkup' ), err.message || __( 'Could not change login URL', 'genioussonu-site-checkup' ) ) );
			dom.btnConfirmLoginRename.disabled = false;
		}
	}

	/**
	 * Open Delete Plugin Modal
	 */
	function openDeletePluginModal(slug, name, path) {
		if (!slug) {
			showToast( 'error', __( 'Remove Plugin', 'genioussonu-site-checkup' ), __( 'Re-scan the Unwanted Plugins check first, then choose the plugin to remove.', 'genioussonu-site-checkup' ) );
			return;
		}
		state.pendingDeletePlugin = { slug: slug || '', name: name || slug || __( 'Unknown plugin', 'genioussonu-site-checkup' ), path: path || '' };
		if (dom.deletePluginName) dom.deletePluginName.textContent = state.pendingDeletePlugin.name;
		if (dom.deletePluginSlug) dom.deletePluginSlug.textContent = state.pendingDeletePlugin.slug;
		openModal(dom.modalDeletePlugin);
	}

	/**
	 * Submit Plugin Deletion with ZIP Backup
	 */
	async function submitDeletePlugin() {
		if (!state.pendingDeletePlugin || !state.pendingDeletePlugin.slug) return;

		if (dom.btnConfirmDeletePlugin) {
			dom.btnConfirmDeletePlugin.disabled = true;
			dom.btnConfirmDeletePlugin.innerHTML = `<span class="genisich-spinner"></span> ${ __( 'Archiving & Deleting...', 'genioussonu-site-checkup' ) }`;
		}

		try {
			const headers = {};
			if (window.genisichData && window.genisichData.nonces && window.genisichData.nonces.delete_plugin) {
				headers['X-GENISICH-Nonce'] = window.genisichData.nonces.delete_plugin;
			}

			const res = await apiCall({
				path: '/genioussonu-site-checkup/v1/tasks/delete-plugin',
				method: 'POST',
				headers: headers,
				data: {
					slug: state.pendingDeletePlugin.slug,
					plugin_path: state.pendingDeletePlugin.path,
				},
			});

			if (res && res.reauth_required) {
				clearReauthToken();
				if (dom.btnConfirmDeletePlugin) {
					dom.btnConfirmDeletePlugin.disabled = false;
					dom.btnConfirmDeletePlugin.innerHTML = `<span class="dashicons dashicons-trash"></span> ${ __( 'Archive to ZIP & Delete Plugin', 'genioussonu-site-checkup' ) }`;
				}
				requireReauth(() => {
					submitDeletePlugin();
				});
				return;
			}

			if (res.success) {
				closeAllModals();
				/* translators: %s: plugin name */
				alert( res.message || sprintf( __( 'Plugin “%s” successfully archived and removed.', 'genioussonu-site-checkup' ), state.pendingDeletePlugin.name ) );
				await runTask('detect_unwanted_plugins');
			} else {
				/* translators: %s: error message */
				alert( sprintf( __( 'Error: %s', 'genioussonu-site-checkup' ), res.message || __( 'Could not delete plugin.', 'genioussonu-site-checkup' ) ) );
			}
		} catch (err) {
			/* translators: %s: error message */
			alert( sprintf( __( 'Error: %s', 'genioussonu-site-checkup' ), err.message || __( 'Could not delete plugin.', 'genioussonu-site-checkup' ) ) );
		} finally {
			if (dom.btnConfirmDeletePlugin) {
				dom.btnConfirmDeletePlugin.disabled = false;
				dom.btnConfirmDeletePlugin.innerHTML = `<span class="dashicons dashicons-trash"></span> ${ __( 'Archive to ZIP & Delete Plugin', 'genioussonu-site-checkup' ) }`;
			}
		}
	}

	/**
	 * Confirm manual backup
	 */
	async function confirmManualBackup(callback = null) {
		try {
			ensureOk(await apiCall({
				path: '/genioussonu-site-checkup/v1/tasks/confirm-backup',
				method: 'POST',
				headers: (window.genisichData && window.genisichData.nonces && window.genisichData.nonces.confirm_backup) ? { 'X-GENISICH-Nonce': window.genisichData.nonces.confirm_backup } : {},
			}));

			alert( __( 'Manual backup confirmation recorded. Safe file operations are now unblocked for the next 48 hours.', 'genioussonu-site-checkup' ) );
			loadTasks();
			if (typeof callback === 'function') callback();
		} catch (err) {
			/* translators: %s: error message */
			alert( sprintf( __( 'Failed: %s', 'genioussonu-site-checkup' ), err.message || __( 'Error', 'genioussonu-site-checkup' ) ) );
		}
	}

	/**
	 * Update trusted baseline
	 */
	async function updateBaseline() {
		const confirmed = await showConfirmModal({
			title: __( 'Update Baseline Snapshot', 'genioussonu-site-checkup' ),
			message: __( 'Update the baseline snapshot to accept all current administrators and configuration settings as trusted?', 'genioussonu-site-checkup' ),
			notice: __( 'Future integrity audits will use this current state as the trusted baseline.', 'genioussonu-site-checkup' ),
			confirmText: __( 'Update Baseline', 'genioussonu-site-checkup' ),
			confirmClass: 'genisich-btn-primary',
			iconClass: 'dashicons-yes-alt'
		});
		if (!confirmed) {
			return;
		}

		try {
			const res = ensureOk(await apiCall({
				path: '/genioussonu-site-checkup/v1/tasks/update-baseline',
				method: 'POST',
				headers: (window.genisichData && window.genisichData.nonces && window.genisichData.nonces.update_baseline) ? { 'X-GENISICH-Nonce': window.genisichData.nonces.update_baseline } : {},
			}));

			alert( res.message || __( 'Baseline updated.', 'genioussonu-site-checkup' ) );
			loadTasks();
		} catch (err) {
			/* translators: %s: error details */
			alert( sprintf( __( 'Failed to update baseline: %s', 'genioussonu-site-checkup' ), err.message || __( 'Error', 'genioussonu-site-checkup' ) ) );
		}
	}

	/**
	 * Re-authentication Modal Prompt
	 */
	function requireReauthAlways(callback) {
		requireReauth(callback, true);
	}

	function requireReauth(callback, always = false) {
		// If password confirmation is disabled in settings (default OFF), proceed immediately without password modal.
		// Some actions (database cleanup, revoking credentials) always need the password: the server insists on it.
		const reauthOn = always || ((state.settings && typeof state.settings.require_password_confirmation !== 'undefined')
			? !!state.settings.require_password_confirmation
			: !!(window.genisichData && window.genisichData.requireReauth));
		if (!reauthOn) {
			if (typeof callback === 'function') {
				callback('');
			}
			return;
		}

		const activeToken = getActiveReauthToken();
		if (activeToken) {
			if (typeof callback === 'function') {
				callback(activeToken);
			}
			return;
		}
		state.pendingReauthCallback = callback;
		if (dom.reauthPassword) dom.reauthPassword.value = '';
		if (dom.reauthErrorBox) dom.reauthErrorBox.style.display = 'none';
		openModal(dom.modalReauth);
		if (dom.reauthPassword) dom.reauthPassword.focus();
	}

	/**
	 * Handle Re-authentication Submit
	 */
	async function handleReauthSubmit() {
		const password = dom.reauthPassword ? dom.reauthPassword.value : '';
		if (!password) {
			if (dom.reauthErrorBox && dom.reauthErrorMessage) {
				dom.reauthErrorMessage.textContent = __( 'Please enter your administrator password.', 'genioussonu-site-checkup' );
				dom.reauthErrorBox.style.display = 'flex';
			}
			return;
		}

		dom.btnReauthSubmit.disabled = true;
		dom.btnReauthSubmit.innerHTML = `<span class="genisich-spinner"></span> ${ __( 'Verifying...', 'genioussonu-site-checkup' ) }`;
		if (dom.reauthErrorBox) dom.reauthErrorBox.style.display = 'none';

		try {
			const res = await apiCall({
				path: '/genioussonu-site-checkup/v1/reauth',
				method: 'POST',
				headers: (window.genisichData && window.genisichData.nonces && window.genisichData.nonces.reauth) ? { 'X-GENISICH-Nonce': window.genisichData.nonces.reauth } : {},
				data: { password },
			});

			if (res && res.reauth_token) {
				setReauthToken(res.reauth_token, res.expires_in || 1800);
				closeAllModals();
				const cb = state.pendingReauthCallback;
				state.pendingReauthCallback = null;
				if (typeof cb === 'function') {
					cb(res.reauth_token);
				}
			} else {
				throw new Error(res.message || __( 'Verification failed.', 'genioussonu-site-checkup' ));
			}
		} catch (err) {
			if (dom.reauthErrorBox && dom.reauthErrorMessage) {
				dom.reauthErrorMessage.textContent = err.message || __( 'Incorrect password.', 'genioussonu-site-checkup' );
				dom.reauthErrorBox.style.display = 'flex';
			}
		} finally {
			dom.btnReauthSubmit.disabled = false;
			dom.btnReauthSubmit.innerHTML = `<span class="dashicons dashicons-unlock"></span> ${ __( 'Verify & Proceed', 'genioussonu-site-checkup' ) }`;
		}
	}

	/**
	 * Active User Sessions Management
	 */
	async function loadSessions() {
		if (!dom.sessionsTbody) return;
		openModal(dom.modalSessions);
		dom.sessionsTbody.innerHTML = `<tr><td colspan="5" style="text-align: center; padding: 20px;"><span class="genisich-spinner"></span> ${ __( 'Loading active sessions...', 'genioussonu-site-checkup' ) }</td></tr>`;

		try {
			const res = await apiCall({
				path: '/genioussonu-site-checkup/v1/sessions',
			});

			const sessions = (res && Array.isArray(res.sessions)) ? res.sessions : [];
			if (sessions.length === 0) {
				dom.sessionsTbody.innerHTML = `<tr><td colspan="5" style="text-align: center; padding: 20px;">${ __( 'No active sessions found.', 'genioussonu-site-checkup' ) }</td></tr>`;
				return;
			}

			dom.sessionsTbody.innerHTML = sessions.map(s => `
				<tr>
					<td><code>${escapeHtml(s.ip || __( 'Unknown', 'genioussonu-site-checkup' ) )}</code></td>
					<td style="max-width: 250px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;" title="${escapeHtml(s.ua || '')}">${escapeHtml(s.ua || __( 'Unknown', 'genioussonu-site-checkup' ) )}</td>
					<td>${escapeHtml(s.login_time || '')}</td>
					<td>
						${ s.is_current ? `<span class="genisich-chip genisich-chip-instant">${ __( 'Current Device', 'genioussonu-site-checkup' ) }</span>` : `<span class="genisich-chip">${ __( 'Remote Device', 'genioussonu-site-checkup' ) }</span>` }
					</td>
					<td>
						${ s.is_current ? `<span class="genisich-text-muted">${ __( 'Active', 'genioussonu-site-checkup' ) }</span>` : `<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-danger genisich-btn-destroy-session" data-verifier="${escapeHtml(s.verifier)}"><span class="dashicons dashicons-no"></span> ${ __( 'Terminate', 'genioussonu-site-checkup' ) }</button>` }
					</td>
				</tr>
			`).join('');

			// Bind row terminate buttons
			dom.sessionsTbody.querySelectorAll('.genisich-btn-destroy-session').forEach(btn => {
				btn.addEventListener('click', async () => {
					const verifier = btn.getAttribute('data-verifier');
					const confirmed = await showConfirmModal({
						title: __( 'Terminate Remote Session', 'genioussonu-site-checkup' ),
						message: __( 'Are you sure you want to terminate this remote session?', 'genioussonu-site-checkup' ),
						notice: __( 'The user on that device will be immediately logged out.', 'genioussonu-site-checkup' ),
						confirmText: __( 'Terminate Session', 'genioussonu-site-checkup' ),
						confirmClass: 'genisich-btn-danger',
						iconClass: 'dashicons-dismiss'
					});
					if (!confirmed) return;
					btn.disabled = true;
					try {
						ensureOk(await apiCall({
							path: '/genioussonu-site-checkup/v1/sessions/destroy',
							method: 'POST',
							headers: (window.genisichData && window.genisichData.nonces && window.genisichData.nonces.destroy_session) ? { 'X-GENISICH-Nonce': window.genisichData.nonces.destroy_session } : {},
							data: { verifier },
						}));
						loadSessions();
					} catch (err) {
						/* translators: %s: error details */
						alert( sprintf( __( 'Failed to terminate session: %s', 'genioussonu-site-checkup' ), err.message || __( 'Error', 'genioussonu-site-checkup' ) ) );
						btn.disabled = false;
					}
				});
			});
		} catch (err) {
			dom.sessionsTbody.innerHTML = `<tr><td colspan="5" class="genisich-error-state">${ __( 'Failed to load sessions:', 'genioussonu-site-checkup' ) } ${escapeHtml(err.message)}</td></tr>`;
		}
	}

	async function destroyOtherSessions() {
		const confirmed = await showConfirmModal({
			title: __( 'Terminate All Other Sessions', 'genioussonu-site-checkup' ),
			message: __( 'Log out all other browser sessions across all devices?', 'genioussonu-site-checkup' ),
			notice: __( 'Your current session will remain active, but all other active logins will be invalidated.', 'genioussonu-site-checkup' ),
			confirmText: __( 'Log Out All Others', 'genioussonu-site-checkup' ),
			confirmClass: 'genisich-btn-danger',
			iconClass: 'dashicons-shield-alt'
		});
		if (!confirmed) return;
		if (dom.btnDestroyOtherSessions) dom.btnDestroyOtherSessions.disabled = true;

		try {
			ensureOk(await apiCall({
				path: '/genioussonu-site-checkup/v1/sessions/destroy-others',
				method: 'POST',
				headers: (window.genisichData && window.genisichData.nonces && window.genisichData.nonces.destroy_session) ? { 'X-GENISICH-Nonce': window.genisichData.nonces.destroy_session } : {},
			}));
			alert( __( 'All other sessions have been logged out.', 'genioussonu-site-checkup' ) );
			loadSessions();
		} catch (err) {
			/* translators: %s: error message */
			alert( sprintf( __( 'Failed: %s', 'genioussonu-site-checkup' ), err.message || __( 'Error', 'genioussonu-site-checkup' ) ) );
		} finally {
			if (dom.btnDestroyOtherSessions) dom.btnDestroyOtherSessions.disabled = false;
		}
	}

	/**
	 * Application Passwords Governance
	 */
	async function loadAppPasswords() {
		if (!dom.appPasswordsTbody) return;
		openModal(dom.modalAppPasswords);
		dom.appPasswordsTbody.innerHTML = `<tr><td colspan="5" style="text-align: center; padding: 20px;"><span class="genisich-spinner"></span> ${ __( 'Loading application passwords...', 'genioussonu-site-checkup' ) }</td></tr>`;

		try {
			const res = await apiCall({
				path: '/genioussonu-site-checkup/v1/app-passwords',
			});

			const passwords = (res && Array.isArray(res.passwords)) ? res.passwords : [];
			if (passwords.length === 0) {
				dom.appPasswordsTbody.innerHTML = `<tr><td colspan="5" style="text-align: center; padding: 20px;">${ __( 'No application passwords currently registered.', 'genioussonu-site-checkup' ) }</td></tr>`;
				return;
			}

			dom.appPasswordsTbody.innerHTML = passwords.map(p => `
				<tr>
					<td><strong>${escapeHtml(p.name)}</strong></td>
					<td><code>${escapeHtml(p.user_login)}</code></td>
					<td>${escapeHtml(p.created || '')}</td>
					<td>${escapeHtml(p.last_used || __( 'Never', 'genioussonu-site-checkup' ) )} ${p.last_ip !== 'N/A' ? `(${escapeHtml(p.last_ip)})` : ''}</td>
					<td>
						<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-danger genisich-btn-revoke-app-pass" data-uuid="${escapeHtml(p.uuid)}" data-user-id="${escapeHtml(p.user_id)}">
							<span class="dashicons dashicons-trash"></span> ${ __( 'Revoke', 'genioussonu-site-checkup' ) }
						</button>
					</td>
				</tr>
			`).join('');

			// Bind revoke buttons with confirmation and reauth
			dom.appPasswordsTbody.querySelectorAll('.genisich-btn-revoke-app-pass').forEach(btn => {
				btn.addEventListener('click', async () => {
					const uuid = btn.getAttribute('data-uuid');
					const userId = btn.getAttribute('data-user-id');
					const confirmed = await showConfirmModal({
						title: __( 'Revoke Application Password', 'genioussonu-site-checkup' ),
						message: __( 'Are you sure you want to revoke this application password?', 'genioussonu-site-checkup' ),
						notice: __( 'WARNING: Revoking this application password will permanently break external REST API clients, third-party integrations, or mobile apps using it.', 'genioussonu-site-checkup' ),
						confirmText: __( 'Revoke Password', 'genioussonu-site-checkup' ),
						confirmClass: 'genisich-btn-danger',
						iconClass: 'dashicons-warning'
					});
					if (!confirmed) return;

					requireReauthAlways(async (token) => {
						btn.disabled = true;
						try {
							const revRes = await apiCall({
								path: '/genioussonu-site-checkup/v1/app-passwords/revoke',
								method: 'POST',
								headers: {
									'X-GENISICH-Nonce': (window.genisichData && window.genisichData.nonces && window.genisichData.nonces.revoke_app_pass) || '',
									'X-GENISICH-Reauth': token,
								},
								data: {
									uuid: uuid,
									user_id: userId,
									reauth_token: token,
								},
							});

							if (revRes && revRes.success) {
								alert( __( 'Application password revoked successfully.', 'genioussonu-site-checkup' ) );
								loadAppPasswords();
							} else {
								/* translators: %s: error message */
								alert( sprintf( __( 'Failed: %s', 'genioussonu-site-checkup' ), revRes.message || __( 'Error', 'genioussonu-site-checkup' ) ) );
								btn.disabled = false;
							}
						} catch (err) {
							/* translators: %s: error details */
							alert( sprintf( __( 'Failed to revoke: %s', 'genioussonu-site-checkup' ), err.message || __( 'Error', 'genioussonu-site-checkup' ) ) );
							btn.disabled = false;
						}
					});
				});
			});
		} catch (err) {
			dom.appPasswordsTbody.innerHTML = `<tr><td colspan="5" class="genisich-error-state">${ __( 'Failed to load application passwords:', 'genioussonu-site-checkup' ) } ${escapeHtml(err.message)}</td></tr>`;
		}
	}

	/**
	 * CSP Reports Viewer
	 */
	async function loadCspReports() {
		if (!dom.cspTbody) return;
		openModal(dom.modalCspReports);
		dom.cspTbody.innerHTML = `<tr><td colspan="4" style="text-align: center; padding: 20px;"><span class="genisich-spinner"></span> ${ __( 'Loading CSP violation records...', 'genioussonu-site-checkup' ) }</td></tr>`;

		try {
			const res = await apiCall({
				path: '/genioussonu-site-checkup/v1/csp-reports',
			});

			const reports = (res && Array.isArray(res.reports)) ? res.reports : [];
			if (reports.length === 0) {
				dom.cspTbody.innerHTML = `<tr><td colspan="4" style="text-align: center; padding: 20px;">${ __( 'No CSP violation reports recorded yet. (Policy running clean).', 'genioussonu-site-checkup' ) }</td></tr>`;
				return;
			}

			dom.cspTbody.innerHTML = reports.map(r => `
				<tr>
					<td style="font-variant-numeric: tabular-nums;">${escapeHtml(r.timestamp)}${ r.count > 1 ? `<br><span class="genisich-text-muted">${ /* translators: %d: how many times the same violation was reported */ escapeHtml(sprintf( _n( 'Seen %d time', 'Seen %d times', r.count, 'genioussonu-site-checkup' ), r.count )) }</span>` : '' }</td>
					<td><code>${escapeHtml(r.violated_directive || 'N/A')}</code></td>
					<td style="word-break: break-all;"><code>${escapeHtml(r.blocked_uri || 'self')}</code></td>
					<td style="word-break: break-all;">${escapeHtml(r.document_uri || '')}</td>
				</tr>
			`).join('');
		} catch (err) {
			dom.cspTbody.innerHTML = `<tr><td colspan="4" class="genisich-error-state">${ __( 'Failed to load CSP reports:', 'genioussonu-site-checkup' ) } ${escapeHtml(err.message)}</td></tr>`;
		}
	}

	/**
	 * Load audit logs into Audit View
	 */
	async function loadAuditLogs() {
		if (!dom.auditTbody) return;

		dom.auditTbody.innerHTML = `<tr><td colspan="6"><span class="genisich-spinner"></span> ${ __( 'Loading audit trail...', 'genioussonu-site-checkup' ) }</td></tr>`;

		try {
			const res = await apiCall({
				path: '/genioussonu-site-checkup/v1/audit-log',
			});

			const logs = (res && Array.isArray(res.logs)) ? res.logs : [];

			if (logs.length === 0) {
				const emptyImg = (window.genisichData && window.genisichData.mediaUrl) ? `${window.genisichData.mediaUrl}empty-state.svg` : '';
				dom.auditTbody.innerHTML = `
					<tr>
						<td colspan="6">
							<div class="genisich-empty-state">
								${emptyImg ? `<img src="${emptyImg}" width="120" height="85" alt="" />` : '<span class="dashicons dashicons-portfolio"></span>'}
								<h4>${ __( 'No audit log records found', 'genioussonu-site-checkup' ) }</h4>
								<p>${ __( 'Security actions, file modifications, and baseline checks will appear here once executed.', 'genioussonu-site-checkup' ) }</p>
							</div>
						</td>
					</tr>
				`;
				return;
			}

			dom.auditTbody.innerHTML = logs.map(l => `
				<tr>
					<td class="genisich-audit-col-time">${escapeHtml(l.created_at)}</td>
					<td class="genisich-audit-col-task"><code>${escapeHtml(l.task_id)}</code></td>
					<td class="genisich-audit-col-action">${escapeHtml(l.action)}</td>
					<td class="genisich-audit-col-user">${escapeHtml(l.display_name || l.user_login || __( 'System', 'genioussonu-site-checkup' ) )}</td>
					<td class="genisich-audit-col-result">
						<span class="genisich-status-indicator genisich-status-${l.result === 'success' ? 'done' : 'critical'}">
							<span class="genisich-status-dot"></span> ${ l.result === 'success' ? __( 'Success', 'genioussonu-site-checkup' ) : __( 'Failed', 'genioussonu-site-checkup' ) }
						</span>
					</td>
					<td>${escapeHtml(l.message || '')}</td>
				</tr>
			`).join('');
		} catch (err) {
			dom.auditTbody.innerHTML = `<tr><td colspan="6" class="genisich-error-state">${ __( 'Error loading audit log:', 'genioussonu-site-checkup' ) } ${escapeHtml(err.message)}</td></tr>`;
		}
	}

	/**
	 * Standardized, accessible confirmation modal replacing browser confirm()
	 */
	function showConfirmModal({
		title = __( 'Confirm Action', 'genioussonu-site-checkup' ),
		message = '',
		notice = '',
		confirmText = __( 'Confirm', 'genioussonu-site-checkup' ),
		confirmClass = 'genisich-btn-danger',
		iconClass = 'dashicons-warning'
	} = {}) {
		if (typeof state.confirmCleanup === 'function') {
			state.confirmCleanup(false);
		}
		return new Promise((resolve) => {
			if (!dom.modalConfirm) {
				resolve(window.confirm(message));
				return;
			}
			if (dom.confirmTitleText) dom.confirmTitleText.textContent = title;
			if (dom.confirmMessage) dom.confirmMessage.textContent = message;
			if (dom.confirmNotice && dom.confirmNoticeText) {
				if (notice) {
					dom.confirmNoticeText.textContent = notice;
					dom.confirmNotice.style.display = 'flex';
				} else {
					dom.confirmNotice.style.display = 'none';
				}
			}
			if (dom.btnConfirmSubmit) {
				dom.btnConfirmSubmit.textContent = confirmText;
				dom.btnConfirmSubmit.className = `genisich-btn ${confirmClass}`;
			}
			if (dom.confirmIcon) {
				dom.confirmIcon.className = `dashicons ${iconClass}`;
			}

			let resolved = false;

			const cleanup = (val) => {
				if (!resolved) {
					resolved = true;
					state.confirmCleanup = null;
					dom.btnConfirmSubmit?.removeEventListener('click', onConfirm);
					dom.btnConfirmCancel?.removeEventListener('click', onCancel);
					if (dom.modalConfirm && dom.modalConfirm.style.display === 'flex') {
						dom.modalConfirm.style.display = 'none';
						afterModalHidden(dom.modalConfirm);
					}
					resolve(val);
				}
			};

			const onConfirm = (e) => {
				e?.preventDefault();
				cleanup(true);
			};

			const onCancel = (e) => {
				e?.preventDefault();
				cleanup(false);
			};

			dom.btnConfirmSubmit?.addEventListener('click', onConfirm, { once: true });
			dom.btnConfirmCancel?.addEventListener('click', onCancel, { once: true });
			state.confirmCleanup = cleanup;

			openModal(dom.modalConfirm);
		});
	}

	/**
	 * REST API Security Auditor Methods
	 */
	async function loadRestAudit(force = false) {
		if (!dom.restTbody) return;
		if (state.restData && !force) {
			renderRestTable();
			return;
		}

		dom.restTbody.innerHTML = `
			<tr>
				<td colspan="5" style="text-align: center; padding: 36px;">
					<span class="genisich-spinner" aria-hidden="true"></span>
					<p style="margin: 8px 0 0; color: var(--genisich-text-secondary); font-size: 13px;">${ __( 'Analyzing all registered REST routes across active plugins and themes...', 'genioussonu-site-checkup' ) }</p>
				</td>
			</tr>
		`;

		try {
			state.restLoading = true;
			const res = await apiCall({ path: '/genioussonu-site-checkup/v1/developer/rest-audit' });
			const data = (res && res.data) ? res.data : res;
			if (data && Array.isArray(data.endpoints)) {
				state.restData = data;
				const sum = data.summary || {};
				if (dom.restStatTotal) dom.restStatTotal.textContent = sum.total_endpoints || data.endpoints.length || 0;
				if (dom.restStatProtected) dom.restStatProtected.textContent = sum.protected || 0;
				if (dom.restStatPublic) dom.restStatPublic.textContent = sum.public || 0;
				if (dom.restStatHigh) dom.restStatHigh.textContent = sum.high_risk || 0;
				renderRestTable();
			} else {
				throw new Error((res && res.message) || 'Failed to inspect REST routes.');
			}
		} catch (err) {
			dom.restTbody.innerHTML = `
				<tr>
					<td colspan="5" class="genisich-error-state" style="text-align: center; padding: 30px;">
						<span class="dashicons dashicons-warning" style="font-size: 28px; color: var(--genisich-danger);"></span>
						<p style="color: var(--genisich-text-secondary); margin: 6px 0 10px;">${escapeHtml(err.message || __( 'Error running REST API security audit.', 'genioussonu-site-checkup' ) )}</p>
						<button type="button" class="genisich-btn genisich-btn-sm genisich-btn-secondary" id="genisich-btn-retry-rest-audit">${ __( 'Retry Audit', 'genioussonu-site-checkup' ) }</button>
					</td>
				</tr>
			`;
			const retryBtn = document.getElementById('genisich-btn-retry-rest-audit');
			if (retryBtn) retryBtn.addEventListener('click', () => loadRestAudit(true));
		} finally {
			state.restLoading = false;
		}
	}

	function renderRestTable() {
		if (!dom.restTbody || !state.restData || !Array.isArray(state.restData.endpoints)) return;

		const query = (state.restSearch || '').toLowerCase();
		const filter = state.restFilter || 'all';

		const filtered = state.restData.endpoints.filter(ep => {
			const status = ep.status || ep.permission_status || 'public';
			const risk = ep.risk_level || 'low';

			// Status / Risk filter
			if (filter === 'public' && status !== 'public') return false;
			if (filter === 'protected' && status !== 'protected') return false;
			if (filter === 'needs_review' && status !== 'needs_review') return false;
			if (filter === 'critical' && risk !== 'critical' && risk !== 'high') return false;

			// Search query
			if (query) {
				const matchRoute = (ep.route || '').toLowerCase().includes(query);
				const matchNamespace = (ep.namespace || '').toLowerCase().includes(query);
				const matchSource = (ep.source || ep.source_name || '').toLowerCase().includes(query);
				const methodsStr = Array.isArray(ep.methods) ? ep.methods.join(' ') : (ep.methods || '');
				const matchMethod = methodsStr.toLowerCase().includes(query);
				if (!matchRoute && !matchNamespace && !matchSource && !matchMethod) return false;
			}
			return true;
		});

		if (filtered.length === 0) {
			dom.restTbody.innerHTML = `
				<tr>
					<td colspan="5" style="text-align: center; padding: 32px; color: var(--genisich-text-secondary); font-size: 13px;">
						${ __( 'No REST endpoints matched your filter or search criteria.', 'genioussonu-site-checkup' ) }
					</td>
				</tr>
			`;
			return;
		}

		let html = '';
		filtered.forEach(ep => {
			const status = ep.status || ep.permission_status || 'public';
			const risk = ep.risk_level || 'low';
			const sourceName = ep.source || ep.source_name || 'WordPress';
			const detail = ep.detail || ep.permission_detail || '';

			let riskBadge = '';
			if (risk === 'critical' || risk === 'high') {
				riskBadge = '<span class="genisich-badge genisich-badge-danger" style="text-transform: uppercase;">' + escapeHtml(risk) + '</span>';
			} else if (risk === 'medium') {
				riskBadge = `<span class="genisich-badge genisich-badge-warning" style="text-transform: uppercase;">${ __( 'Medium', 'genioussonu-site-checkup' ) }</span>`;
			} else {
				riskBadge = `<span class="genisich-badge genisich-badge-success" style="text-transform: uppercase;">${ __( 'Low', 'genioussonu-site-checkup' ) }</span>`;
			}

			let permBadge = '';
			if (status === 'protected') {
				permBadge = `<span class="genisich-badge genisich-badge-success" style="margin-right: 6px;">${ __( 'Protected', 'genioussonu-site-checkup' ) }</span>`;
			} else if (status === 'public') {
				permBadge = `<span class="genisich-badge genisich-badge-warning" style="margin-right: 6px;">${ __( 'Public', 'genioussonu-site-checkup' ) }</span>`;
			} else {
				permBadge = `<span class="genisich-badge genisich-badge-neutral" style="margin-right: 6px;">${ __( 'Review', 'genioussonu-site-checkup' ) }</span>`;
			}

			const methodsStr = Array.isArray(ep.methods) ? ep.methods.join(', ') : (ep.methods || 'GET');

			html += `
				<tr>
					<td>
						<code style="font-size: 12px; font-weight: 600; color: var(--genisich-text-primary);">${escapeHtml(ep.route)}</code>
					</td>
					<td>
						<span style="font-size: 11px; font-weight: 700; color: var(--genisich-text-secondary);">${escapeHtml(methodsStr)}</span>
					</td>
					<td>
						<div style="font-size: 13px; font-weight: 500; color: var(--genisich-text-primary);">${escapeHtml(sourceName)}</div>
					</td>
					<td>
						<div style="display: flex; align-items: center; flex-wrap: wrap; gap: 4px;">
							${permBadge}
							<span style="font-size: 11px; color: var(--genisich-text-secondary); font-family: monospace;">${escapeHtml(detail)}</span>
						</div>
					</td>
					<td>
						${riskBadge}
					</td>
				</tr>
			`;
		});

		dom.restTbody.innerHTML = html;
	}

	/**
	 * Developer Toolkit Methods
	 */
	function loadDevToolkit() {
		// Populate environment select
		if (dom.devEnvSelect) {
			const currentEnv = (window.genisichData && window.genisichData.environmentType) || 'production';
			dom.devEnvSelect.value = currentEnv;
		}

		loadCronAudit(false);
		loadDbHealth(false);
		loadMigrationReadiness(false);
		loadChangelogDigest(false);
	}

	async function saveEnvironmentType() {
		if (!dom.devEnvSelect || !dom.btnSaveEnv) return;
		const env = dom.devEnvSelect.value;
		const originalText = dom.btnSaveEnv.innerHTML;
		dom.btnSaveEnv.disabled = true;
		dom.btnSaveEnv.innerHTML = `<span class="genisich-spinner" aria-hidden="true"></span> ${ __( 'Saving...', 'genioussonu-site-checkup' ) }`;

		try {
			const res = await apiCall({
				path: '/genioussonu-site-checkup/v1/settings',
				method: 'POST',
				data: { environment_type: env },
			});
			if (res && res.success) {
				if (window.genisichData) window.genisichData.environmentType = env;
				dom.btnSaveEnv.innerHTML = `<span class="dashicons dashicons-yes"></span> ${ __( 'Saved!', 'genioussonu-site-checkup' ) }`;
				if (dom.devEnvHelp) {
					/* translators: %s: environment type in uppercase */
					dom.devEnvHelp.textContent = sprintf( __( 'Environment badge updated to %s. Refresh page to view admin bar badge change.', 'genioussonu-site-checkup' ), env.toUpperCase() );
				}
				setTimeout(() => {
					dom.btnSaveEnv.disabled = false;
					dom.btnSaveEnv.innerHTML = originalText;
				}, 2000);
			} else {
				throw new Error(res.message || 'Failed to update environment setting.');
			}
		} catch (err) {
			/* translators: %s: error details */
			alert( sprintf( __( 'Error updating environment badge: %s', 'genioussonu-site-checkup' ), err.message || __( 'Unknown error', 'genioussonu-site-checkup' ) ) );
			dom.btnSaveEnv.disabled = false;
			dom.btnSaveEnv.innerHTML = originalText;
		}
	}

	async function getDiagnosticSnapshot() {
		if (state.diagnosticMarkdown) return state.diagnosticMarkdown;
		const res = await apiCall({ path: '/genioussonu-site-checkup/v1/developer/diagnostic-snapshot' });
		if (res && res.markdown) {
			state.diagnosticMarkdown = res.markdown;
			return res.markdown;
		}
		throw new Error(res.message || __( 'Failed to generate diagnostic snapshot.', 'genioussonu-site-checkup' ));
	}

	/** Copy text; navigator.clipboard only exists on HTTPS, so fall back to execCommand. */
	async function copyText(text) {
		if (navigator.clipboard && navigator.clipboard.writeText && window.isSecureContext) {
			await navigator.clipboard.writeText(text);
			return;
		}
		const textarea = document.createElement('textarea');
		textarea.value = text;
		textarea.setAttribute('readonly', '');
		textarea.style.position = 'fixed';
		textarea.style.opacity = '0';
		document.body.appendChild(textarea);
		textarea.select();
		const ok = document.execCommand('copy');
		document.body.removeChild(textarea);
		if (!ok) throw new Error(__( 'Your browser blocked copying. Select the text and copy it by hand.', 'genioussonu-site-checkup' ));
	}

	/** Copy text and show "Copied!" on the button for two seconds. */
	function copyWithFeedback(btn, text) {
		const orig = btn.innerHTML;
		copyText(text).then(() => {
			btn.innerHTML = `<span class="dashicons dashicons-yes"></span> ${ __( 'Copied!', 'genioussonu-site-checkup' ) }`;
			setTimeout(() => { btn.innerHTML = orig; }, 2000);
		}).catch((err) => alert(err.message));
	}

	async function copyDiagnosticSnapshot() {
		const btn = dom.btnCopyDiagnostic;
		const original = btn ? btn.innerHTML : '';
		if (btn) {
			btn.disabled = true;
			btn.innerHTML = `<span class="genisich-spinner" aria-hidden="true"></span> ${ __( 'Generating...', 'genioussonu-site-checkup' ) }`;
		}

		try {
			const markdown = await getDiagnosticSnapshot();
			await copyText(markdown);
			if (btn) {
				btn.innerHTML = `<span class="dashicons dashicons-yes"></span> ${ __( 'Markdown Copied!', 'genioussonu-site-checkup' ) }`;
				setTimeout(() => {
					btn.disabled = false;
					btn.innerHTML = original;
				}, 2000);
			}
		} catch (err) {
			/* translators: %s: error details */
			alert( sprintf( __( 'Could not copy diagnostic snapshot: %s', 'genioussonu-site-checkup' ), err.message ) );
			if (btn) {
				btn.disabled = false;
				btn.innerHTML = original;
			}
		}
	}

	async function viewDiagnosticSnapshot() {
		if (dom.modalDiagnostic) {
			openModal(dom.modalDiagnostic);
		}
		if (dom.diagnosticContent) {
			dom.diagnosticContent.textContent = __( 'Generating sanitized diagnostic report...', 'genioussonu-site-checkup' );
		}
		try {
			const md = await getDiagnosticSnapshot();
			if (dom.diagnosticContent) {
				dom.diagnosticContent.textContent = md;
			}
		} catch (err) {
			if (dom.diagnosticContent) {
				/* translators: %s: error message */
				dom.diagnosticContent.textContent = sprintf( __( 'Error: %s', 'genioussonu-site-checkup' ), err.message );
			}
		}
	}

	async function loadCronAudit(force = false) {
		if (!dom.devCronSummary) return;
		if (force) dom.devCronSummary.textContent = __( 'Scanning WP-Cron schedules and hooks...', 'genioussonu-site-checkup' );

		try {
			const res = await apiCall({ path: '/genioussonu-site-checkup/v1/developer/cron-audit' });
			const data = (res && res.data) ? res.data : res;
			const sum = (data && data.summary) ? data.summary : data;
			if (sum) {
				const overdue = sum.overdue_count || 0;
				const dupes = sum.duplicate_count || 0;
				const total = sum.total_jobs || sum.total_events || (Array.isArray(data.jobs) ? data.jobs.length : 0);

				if (overdue === 0 && dupes === 0) {
				dom.devCronSummary.innerHTML = `<span style="color: var(--genisich-success-text); font-weight: 600;">&bull; ${ __( 'Healthy:', 'genioussonu-site-checkup' ) }</span> ${ /* translators: %d: number of scheduled cron events */ sprintf( _n( '%d scheduled event, none overdue or duplicated.', '%d scheduled events, none overdue or duplicated.', total, 'genioussonu-site-checkup' ), total ) }`;
				} else {
					const warn = `<span style="color: var(--genisich-attention-text); font-weight: 600;">&bull; ${ __( 'Warning:', 'genioussonu-site-checkup' ) }</span> `;
					const parts = [];
					/* translators: %d: number of scheduled events running more than 10 minutes late */
					if (overdue > 0) parts.push(sprintf( _n( '%d event is more than 10 minutes overdue.', '%d events are more than 10 minutes overdue.', overdue, 'genioussonu-site-checkup' ), overdue ));
					/* translators: %d: number of hooks scheduled more than once */
					if (dupes > 0) parts.push(sprintf( _n( '%d hook is scheduled more than once.', '%d hooks are scheduled more than once.', dupes, 'genioussonu-site-checkup' ), dupes ));
					/* translators: %d: total number of scheduled events */
					parts.push(sprintf( _n( '%d scheduled event in total.', '%d scheduled events in total.', total, 'genioussonu-site-checkup' ), total ));
					dom.devCronSummary.innerHTML = warn + escapeHtml(parts.join(' '));
				}
			}
		} catch (err) {
			/* translators: %s: error details */
			dom.devCronSummary.textContent = sprintf( __( 'Unable to check cron jobs: %s', 'genioussonu-site-checkup' ), err.message );
		}
	}

	async function loadDbHealth(force = false) {
		if (!dom.devDbSummary) return;
		if (force) dom.devDbSummary.textContent = __( 'Scanning database for bloat and orphaned records...', 'genioussonu-site-checkup' );

		try {
			const res = await apiCall({ path: '/genioussonu-site-checkup/v1/developer/db-health' });
			const data = (res && res.data) ? res.data : res;
			const sum = (data && data.summary) ? data.summary : data;
			const details = (data && data.details) ? data.details : {};

			const bloat = sum.total_bloat_items !== undefined ? sum.total_bloat_items : (sum.total_bloat || 0);
			const postmeta = (details.orphaned_postmeta && details.orphaned_postmeta.count !== undefined) ? details.orphaned_postmeta.count : (sum.orphaned_postmeta || 0);
			const usermeta = (details.orphaned_usermeta && details.orphaned_usermeta.count !== undefined) ? details.orphaned_usermeta.count : (sum.orphaned_usermeta || 0);
			const transients = (details.expired_transients && details.expired_transients.count !== undefined) ? details.expired_transients.count : (sum.expired_transients || 0);
			const revisions = (details.excess_revisions && details.excess_revisions.count !== undefined) ? details.excess_revisions.count : (sum.excess_revisions || 0);

			if (bloat === 0) {
				dom.devDbSummary.innerHTML = `<span style="color: var(--genisich-success-text); font-weight: 600;">&bull; ${ __( 'Clean:', 'genioussonu-site-checkup' ) }</span> ${ __( '0 bloat records found. Database tables are lean and optimized.', 'genioussonu-site-checkup' ) }`;
				if (dom.btnCleanDb) dom.btnCleanDb.disabled = true;
			} else {
				dom.devDbSummary.innerHTML = `<span style="color: var(--genisich-critical-text); font-weight: 600;">&bull; ${ /* translators: %d: total number of database bloat items */ sprintf( __( '%d bloat items detected:', 'genioussonu-site-checkup' ), bloat ) }</span> ${ /* translators: 1: orphaned postmeta count, 2: orphaned usermeta count, 3: expired transients count, 4: excess revisions count */ sprintf( __( '%1$d orphaned postmeta, %2$d orphaned usermeta, %3$d expired transients, %4$d excess revisions.', 'genioussonu-site-checkup' ), postmeta, usermeta, transients, revisions ) }`;
				if (dom.btnCleanDb) dom.btnCleanDb.disabled = false;
			}
		} catch (err) {
			/* translators: %s: error details */
			dom.devDbSummary.textContent = sprintf( __( 'Unable to check database health: %s', 'genioussonu-site-checkup' ), err.message );
		}
	}

	async function cleanDbBloat() {
		const confirmed = await showConfirmModal({
			title: __( 'Clean Database Bloat?', 'genioussonu-site-checkup' ),
			message: __( 'This operation will permanently delete orphaned metadata, expired transients, and excess revisions.', 'genioussonu-site-checkup' ),
			notice: __( 'Ensure you have a recent database backup before proceeding.', 'genioussonu-site-checkup' ),
			confirmText: __( 'Verify & Clean', 'genioussonu-site-checkup' ),
			confirmClass: 'genisich-btn-danger',
			iconClass: 'dashicons-database'
		});

		if (!confirmed) return;

		requireReauthAlways(async (reauthToken) => {
			if (!dom.btnCleanDb) return;
			const orig = dom.btnCleanDb.innerHTML;
			dom.btnCleanDb.disabled = true;
			dom.btnCleanDb.innerHTML = `<span class="genisich-spinner" aria-hidden="true"></span> ${ __( 'Cleaning...', 'genioussonu-site-checkup' ) }`;

			try {
				const res = await apiCall({
					path: '/genioussonu-site-checkup/v1/developer/db-health/clean',
					method: 'POST',
					data: {
						type: 'all',
						reauth_token: reauthToken,
					},
					headers: {
						'X-GENISICH-Reauth': reauthToken,
					}
				});

				if (res && res.success) {
					const deleted = res.total_deleted !== undefined ? res.total_deleted : (res.deleted_total || 0);
					/* translators: %d: number of deleted bloat records */
					alert( sprintf( __( 'Cleanup complete! Deleted %d bloat records.', 'genioussonu-site-checkup' ), deleted ) );
					loadDbHealth(true);
					loadTasks();
				} else {
					throw new Error(res.message || 'Cleanup operation failed.');
				}
			} catch (err) {
				/* translators: %s: error details */
				alert( sprintf( __( 'Database cleanup failed: %s', 'genioussonu-site-checkup' ), err.message || __( 'Unknown error', 'genioussonu-site-checkup' ) ) );
			} finally {
				dom.btnCleanDb.disabled = false;
				dom.btnCleanDb.innerHTML = orig;
			}
		});
	}

	async function loadMigrationReadiness(force = false) {
		if (!dom.devMigrationSummary) return;
		if (force) dom.devMigrationSummary.textContent = __( 'Scanning options and postmeta for serialized URL hazards...', 'genioussonu-site-checkup' );

		try {
			const res = await apiCall({ path: '/genioussonu-site-checkup/v1/developer/migration-readiness' });
			const data = (res && res.data) ? res.data : res;
			if (data) {
				const sum = data.summary || {};
				const count = sum.total_findings !== undefined ? sum.total_findings : (data.serialized_url_count || 0);
				if (count === 0) {
					dom.devMigrationSummary.innerHTML = `<span style="color: var(--genisich-success-text); font-weight: 600;">&bull; ${ __( 'Migration Ready:', 'genioussonu-site-checkup' ) }</span> ${ __( '0 serialized URL hazards detected. Plain SQL replacement safe.', 'genioussonu-site-checkup' ) }`;
				} else {
					dom.devMigrationSummary.innerHTML = `<span style="color: var(--genisich-attention-text); font-weight: 600;">&bull; ${ __( 'Serialization Risk:', 'genioussonu-site-checkup' ) }</span> ${ /* translators: %d: number of serialized absolute URL hazards found; HTML tags are part of the formatting, do not translate them */ sprintf( __( 'Found <strong>%d serialized absolute URLs</strong>. Use <code style="font-size: 11px;">wp search-replace</code> instead of raw SQL dumps.', 'genioussonu-site-checkup' ), count ) }`;
				}
			}
		} catch (err) {
			/* translators: %s: error details */
			dom.devMigrationSummary.textContent = sprintf( __( 'Unable to verify migration readiness: %s', 'genioussonu-site-checkup' ), err.message );
		}
	}

	async function loadChangelogDigest(force = false) {
		if (!dom.devChangelogSummary) return;
		if (force) dom.devChangelogSummary.textContent = __( 'Compiling changelog notices from active updates...', 'genioussonu-site-checkup' );

		try {
			const res = await apiCall({ path: '/genioussonu-site-checkup/v1/developer/changelog-digest' });
			const d = (res && res.data) ? res.data : res;
			if (d) {
				const items = Array.isArray(d.items) ? d.items : [];
				const sum = d.summary || {};
				const total = sum.total_updates !== undefined ? sum.total_updates : items.length;

				if (total === 0) {
					dom.devChangelogSummary.innerHTML = `<span style="color: var(--genisich-success-text); font-weight: 600;">&bull; ${ __( 'Up to Date:', 'genioussonu-site-checkup' ) }</span> ${ __( 'All active plugins and themes are running the latest versions.', 'genioussonu-site-checkup' ) }`;
				} else {
					const firstPlugin = items[0] ? `${escapeHtml(items[0].name)} (${escapeHtml(items[0].current_version)} &rarr; ${escapeHtml(items[0].new_version)})` : '';
				dom.devChangelogSummary.innerHTML = `<span style="color: var(--genisich-primary); font-weight: 600;">&bull; ${ /* translators: %d: number of available plugin and theme updates */ sprintf( _n( '%d Update Available:', '%d Updates Available:', total, 'genioussonu-site-checkup' ), total ) }</span> ${ firstPlugin ? firstPlugin : /* translators: %d: number of pending plugin/theme updates */ sprintf( __( '%d items pending update.', 'genioussonu-site-checkup' ), total ) }`;
				}
			}
		} catch (err) {
			/* translators: %s: error details */
			dom.devChangelogSummary.textContent = sprintf( __( 'Unable to check changelog digest: %s', 'genioussonu-site-checkup' ), err.message );
		}
	}

	/**
	 * Modal Helpers
	 */
	/**
	 * Element focus should go back to when a dialog or drawer closes. A menu item is hidden by then,
	 * so its menu's toggle button is used instead.
	 */
	function focusReturnTarget() {
		const el = document.activeElement;
		const menu = el && el.closest ? el.closest('.genisich-overflow-menu') : null;
		return menu ? (menu.querySelector('.genisich-btn-overflow') || el) : el;
	}

	function getOpenModals() {
		return Array.from(document.querySelectorAll('.genisich-modal-overlay, .genisich-modal-backdrop')).filter(m => m.style.display === 'flex');
	}

	/** The dialog on top: highest z-index, later in the page on a tie. */
	function getTopModal() {
		return getOpenModals().reduce((top, m) => (!top || (parseInt(m.style.zIndex, 10) || 0) >= (parseInt(top.style.zIndex, 10) || 0) ? m : top), null);
	}

	/** Restore focus after one dialog was hidden. */
	function afterModalHidden(modal) {
		modal.style.zIndex = '';
		let back = modal.genisichReturnFocus;
		modal.genisichReturnFocus = null;
		if (getOpenModals().length === 0) {
			back = state.modalReturnFocus || back;
			state.modalReturnFocus = null;
		}
		if (back && document.contains(back) && back.offsetParent !== null) back.focus();
	}

	/** Close only the dialog on top, so Cancel in a confirmation does not also close the list beneath it. */
	function closeTopModal() {
		const open = getOpenModals();
		if (open.length <= 1) {
			closeAllModals();
			return;
		}
		const top = getTopModal();
		if (top === dom.modalConfirm && typeof state.confirmCleanup === 'function') {
			state.confirmCleanup(false);
			return;
		}
		top.style.display = 'none';
		afterModalHidden(top);
	}

	function openModal(modal) {
		if (!modal) return;
		// Remember where focus was before the first dialog; a dialog opened on top of another keeps that target.
		const openModals = Array.from(document.querySelectorAll('.genisich-modal-overlay, .genisich-modal-backdrop')).filter(m => m.style.display === 'flex' && m !== modal);
		modal.genisichReturnFocus = focusReturnTarget();
		if (openModals.length === 0) state.modalReturnFocus = modal.genisichReturnFocus;
		// All dialogs share one z-index, so page order decided which was on top: a password prompt opened from
		// the application-passwords list ended up underneath it. A newly opened dialog always goes on top.
		const topZ = openModals.reduce((z, m) => Math.max(z, parseInt(getComputedStyle(m).zIndex, 10) || 0), 0);
		modal.style.zIndex = openModals.length ? String(topZ + 1) : '';
		modal.style.display = 'flex';
		const focusable = modal.querySelector('button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex="0"]');
		if (focusable) {
			setTimeout(() => focusable.focus(), 30);
		}
	}

	function closeAllModals() {
		if (typeof state.confirmCleanup === 'function') {
			state.confirmCleanup(false);
		}
		document.querySelectorAll('.genisich-modal-overlay, .genisich-modal-backdrop').forEach(m => {
			m.style.display = 'none';
		});
		state.pendingActionTask = null;
		if (dom.inputLoginConfirm) dom.inputLoginConfirm.value = '';
		if (dom.btnConfirmLoginRename) dom.btnConfirmLoginRename.disabled = true;
		const returnTo = state.modalReturnFocus;
		state.modalReturnFocus = null;
		if (returnTo && document.contains(returnTo) && returnTo.offsetParent !== null) {
			returnTo.focus();
		}
	}

	/**
	 * Settings (one form; fields are described by data-setting / data-secret attributes)
	 */
	async function loadSettings() {
		const form = document.getElementById('genisich-settings-form');
		const statusEl = dom.pageSettingsSaveStatus;
		if (!form) return;
		try {
			const res = await apiCall({ path: '/genioussonu-site-checkup/v1/settings' });
			const s = (res && res.settings) ? res.settings : {};
			form.querySelectorAll('[data-setting]').forEach(el => {
				const key = el.getAttribute('data-setting');
				if (el.type === 'checkbox') {
					el.checked = !!s[key];
				} else {
					el.value = (s[key] !== undefined && s[key] !== null) ? s[key] : '';
				}
			});
			form.querySelectorAll('[data-secret]').forEach(el => {
				const has = !!s[el.getAttribute('data-has')];
				el.value = '';
				el.placeholder = has ? __( 'Saved — leave blank to keep, type a new key to replace', 'genioussonu-site-checkup' ) : __( 'Not set', 'genioussonu-site-checkup' );
				const hint = form.querySelector(`[data-secret-status="${el.getAttribute('data-secret')}"]`);
				if (hint) hint.textContent = has ? __( 'A key is saved (encrypted). To remove it, clear the field and type a single space.', 'genioussonu-site-checkup' ) : '';
			});
			state.settings = s;
		} catch (e) {
			/* translators: %s: error details */
		if (statusEl) statusEl.textContent = sprintf( __( 'Could not load settings: %s', 'genioussonu-site-checkup' ), e.message || __( 'request failed', 'genioussonu-site-checkup' ) );
		}
	}

	async function saveSettings(reauthToken = null) {
		const form = document.getElementById('genisich-settings-form');
		const btn = dom.btnPageSaveSettings;
		const statusEl = dom.pageSettingsSaveStatus;
		if (!form || !btn) return;

		const payload = {};
		form.querySelectorAll('[data-setting]').forEach(el => {
			payload[el.getAttribute('data-setting')] = el.type === 'checkbox' ? (el.checked ? 1 : 0) : el.value.trim();
		});
		form.querySelectorAll('[data-secret]').forEach(el => {
			// Blank = keep the saved key; a single space = remove it; anything else = replace it.
			if (el.value === ' ') {
				payload[el.getAttribute('data-secret')] = '';
			} else if (el.value.trim()) {
				payload[el.getAttribute('data-secret')] = el.value.trim();
			}
		});

		const orig = btn.innerHTML;
		btn.disabled = true;
		btn.innerHTML = `<span class="genisich-spinner" aria-hidden="true"></span> ${ __( 'Saving…', 'genioussonu-site-checkup' ) }`;
		if (statusEl) {
			statusEl.className = 'genisich-save-status';
			statusEl.textContent = '';
		}

		try {
			const res = await apiCall({
				path: '/genioussonu-site-checkup/v1/settings',
				method: 'POST',
				data: payload,
				headers: reauthToken ? { 'X-GENISICH-Reauth': reauthToken } : {},
			});
			if (res && res.reauth_required) {
				btn.disabled = false;
				btn.innerHTML = orig;
				state.settings = Object.assign({}, state.settings || {}, { require_password_confirmation: true });
				clearReauthToken();
				requireReauth((token) => saveSettings(token));
				return;
			}
			if (res && res.success) {
				if (statusEl) {
					statusEl.className = 'genisich-save-status is-success';
					statusEl.textContent = __( 'Settings saved.', 'genioussonu-site-checkup' );
					setTimeout(() => { statusEl.textContent = ''; }, 4000);
				}
				await loadSettings();
				loadTasks();
			}
		} catch (e) {
			if (statusEl) {
				statusEl.className = 'genisich-save-status is-error';
				statusEl.textContent = e.message || __( 'Settings could not be saved.', 'genioussonu-site-checkup' );
			}
		} finally {
			btn.disabled = false;
			btn.innerHTML = orig;
		}
	}

	/**
	 * Utilities
	 */
	function escapeHtml(str) {
		if (!str) return '';
		return String(str)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#039;');
	}

	function formatDate(dateStr) {
		try {
			const d = new Date(dateStr);
			return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
		} catch (e) {
			return dateStr;
		}
	}

	function initReviewPrompt() {
		const promptEl = document.getElementById('genisich-review-prompt');
		if (!promptEl) return;

		const dismissHandler = async () => {
			promptEl.style.display = 'none';
			try {
				await apiCall({
					path: '/genioussonu-site-checkup/v1/review-prompt/dismiss',
					method: 'POST',
				});
			} catch (e) {
				console.error('Failed to dismiss review prompt:', e);
			}
		};

		const btnNow = document.getElementById('genisich-btn-review-now');
		const btnAlready = document.getElementById('genisich-btn-review-already');
		const btnDismiss = document.getElementById('genisich-btn-review-dismiss');

		if (btnNow) {
			btnNow.addEventListener('click', () => {
				setTimeout(dismissHandler, 500);
			});
		}
		if (btnAlready) {
			btnAlready.addEventListener('click', dismissHandler);
		}
		if (btnDismiss) {
			btnDismiss.addEventListener('click', dismissHandler);
		}
	}

	// Boot immediately if document is already parsed, or wait for DOMContentLoaded
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
	window.addEventListener('load', init);

})();
