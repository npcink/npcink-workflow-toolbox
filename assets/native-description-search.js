(() => {
	'use strict';
	function initPosts(field, labels, url, status) {
		const token = url.searchParams.get('npcink_results');
		const legacy = url.searchParams.get('npcink_matches');
		const current = token || legacy;
		if (current) {
			if (labels.stale) status.textContent = labels.expired + ' ';
			else if (url.searchParams.get('npcink_fallback') === '1') status.textContent = labels.fallback + ' ';
			else if (url.searchParams.get('npcink_degraded') === '1') status.textContent = labels.degraded + ' ';
			if (url.searchParams.has('npcink_limited')) status.textContent += labels.limited + ' ';
			const reset = document.createElement('a');
			reset.href = location.pathname + '?post_type=post';
			reset.textContent = '← ' + labels.reset;
			status.after(reset);
		}
		const form = field?.form || document.getElementById('posts-filter');
		if (!form) return;
		// Page numbers are not a search intent, even with unsent text in the search box.
		form.addEventListener('keydown', event => {
			if (event.target.id !== 'current-page-selector' || event.key !== 'Enter') return;
			event.preventDefault();
			event.stopPropagation();
			const page = Number(event.target.value);
			if (!Number.isSafeInteger(page) || page < 1 || event.isComposing) return;
			const next = new URL(url);
			next.searchParams.set('paged', String(page));
			location.assign(next.href);
		}, true);
		// WordPress omits the search box on empty filtered lists.
		if (current) form.addEventListener('submit', event => {
			if (event.submitter?.id !== 'post-query-submit') return;
			form.addEventListener('formdata', e => {
				e.formData.delete('s');
				for (const key of ['npcink_matches', 'npcink_results', 'npcink_degraded', 'npcink_fallback', 'npcink_limited']) {
					if (url.searchParams.has(key)) e.formData.set(key, url.searchParams.get(key));
				}
				if (!e.formData.get('orderby')) e.formData.set('orderby', url.searchParams.get('orderby') || 'post__in');
			}, {once: true});
		});
		if (!field || url.searchParams.get('show_sticky') === '1' || form.elements.namedItem('show_sticky')?.value === '1') return;
		const button = form?.querySelector('#search-submit');
		if (!button || !['', 'all', 'publish'].includes(form.elements.namedItem('post_status')?.value || url.searchParams.get('post_status') || '')) return;
		if (current) form.querySelector('input[name=orderby][value=post__in]')?.remove();
		if (token) {
			// Keep native navigation: delegated AJAX pagination can drop the result scope.
			form.addEventListener('click', event => {
				const link = event.target.closest('.tablenav-pages a[href], th.sortable a[href], th.sorted a[href]');
				if (!link) return;
				const target = new URL(link.href, url);
				if (target.origin === url.origin && target.pathname === url.pathname && target.searchParams.get('npcink_results') === token) {
					event.stopPropagation();
				}
			}, true);
		}
		const idle = button.value;
		const placeholder = field.placeholder;
		const box = document.createElement('label');
		const local = document.createElement('input');
		local.type = 'checkbox';
		local.checked = Boolean(url.searchParams.get('s'));
		box.append(local, ' ' + labels.local);
		box.style.marginInlineStart = '8px';
		const note = document.createElement('small');
		note.style.display = 'block';
		note.style.textAlign = 'end';
		note.title = labels.hint;
		const spinner = document.createElement('span');
		spinner.className = 'spinner is-active';
		spinner.style.cssText = 'float:none;margin:0 4px;display:none';
		const cancel = document.createElement('button');
		cancel.type = 'button';
		cancel.className = 'button-link';
		cancel.textContent = labels.cancel;
		cancel.hidden = true;
		const progress = document.createElement('span');
		progress.setAttribute('role', 'status');
		box.id = labels.action;
		button.after(box, note);
		note.append(spinner, progress, ' ', cancel);
		let active;
		function reset(message) {
			active?.abort();
			active = null;
			button.disabled = false;
			button.value = idle;
			spinner.style.display = 'none';
			cancel.hidden = true;
			field.placeholder = local.checked ? placeholder : labels.placeholder;
			progress.textContent = message || (local.checked ? '' : labels.notice);
		}
		reset();
		for (const [node, event] of [[cancel, 'click'], [field, 'input'], [local, 'change']]) node.addEventListener(event, () => reset());
		window.addEventListener('pageshow', event => { if (event.persisted) reset(); });
		field.addEventListener('keydown', event => {
			if (event.key !== 'Enter' || event.isComposing) return;
			event.preventDefault();
			if (!active) button.click();
		});
		form.addEventListener('submit', async event => {
			if (event.submitter !== button) return;
			const query = field.value.trim();
			if (local.checked || !query) return;
			event.preventDefault();
			if (active) return;
			const request = new AbortController();
			active = request;
			button.disabled = true;
			button.value = labels.busy;
			progress.textContent = labels.busy;
			spinner.style.display = 'inline-block';
			const slow = setTimeout(() => {
				if (active !== request) return;
				progress.textContent = labels.waiting;
				cancel.hidden = false;
			}, 5000);
			const timer = setTimeout(() => request.abort(), 25000);
			try {
				const response = await fetch(window.ajaxurl, {
					method: 'POST', signal: request.signal, credentials: 'same-origin',
					body: new URLSearchParams({action: labels.action, nonce: labels.nonce, query, hybrid: '1'})
				});
				if (active !== request) return;
				if (response.status === 422) { reset(labels.blocked); return; }
				if (!response.ok) throw new Error();
				const {success, data} = await response.json();
				if (active !== request) return;
				if (success !== true || typeof data?.fallback !== 'boolean' || typeof data.degraded !== 'boolean' || typeof data.token !== 'string') throw new Error();
				if (!data.token) { reset(data.fallback ? labels.error : labels.empty); return; }
				if (!/^[a-zA-Z0-9]{32}$/.test(data.token)) throw new Error();
				const params = new URLSearchParams({post_type:'post', npcink_results:data.token, orderby:'post__in'});
				if (data.degraded) params.set('npcink_degraded', '1');
				if (data.fallback) params.set('npcink_fallback', '1');
				if (data.limited) params.set('npcink_limited', '1');
				const filters = new FormData(form);
				for (const key of ['m', 'author', 'cat', 'post_status', 'tag', 'post_format']) {
					const value = filters.get(key) || url.searchParams.get(key);
					if (value) params.set(key, value);
				}
				progress.textContent = labels.loading;
				cancel.hidden = true;
				location.assign(location.pathname + '?' + params);
			} catch {
				if (active === request) reset(labels.error);
			} finally {
				clearTimeout(timer);
				clearTimeout(slow);
			}
		});
	}

	function init() {
		const article = window.npcinkArticleSearch;
		const labels = article || window.npcinkMediaSearch;
		const field = article ? document.querySelector('#posts-filter .search-box input[name=s]') : document.getElementById('media-search-input');
		const frame = window.wp?.media?.frames?.browse;
		const props = frame?.state()?.get('library')?.props;
		const list = field?.form?.id === 'posts-filter';
		if (!labels || document.getElementById(labels.action)) return true;
		if (!article && (!field || (!list && !props))) return false;
		const url = new URL(location.href);
		const header = document.querySelector('.wrap .wp-header-end');
		const status = document.createElement('span');
		status.setAttribute('role', 'status');
		status.className = 'description';
		header?.after(status);
		if (article) return initPosts(field, labels, url, status);
		if (list && url.searchParams.has('npcink_matches')) {
			const reset = document.createElement('a');
			reset.href = location.pathname + '?mode=list';
			reset.textContent = '← ' + labels.reset;
			status.after(reset);
			field?.form?.querySelector('input[name=orderby][value=post__in]')?.remove();
			// Keep the current IDs only for native filtering, never a new keyword search.
			field?.form?.addEventListener('submit', event => {
				if (field.value.trim() || event.submitter?.id !== 'post-query-submit') return;
				field.form.addEventListener('formdata', e => {
					e.formData.set('npcink_matches', url.searchParams.get('npcink_matches'));
				}, {once: true});
			});
		}
		const button = document.createElement('button');
		button.type = 'button';
		button.id = labels.action;
		button.className = 'button button-compact';
		button.textContent = labels.label;
		button.title = labels.hint;
		button.style.marginInlineStart = '4px';
		const anchor = list ? field.form.querySelector('#search-submit') : field;
		if (!anchor) return;
		anchor.after(button);
		if (!header) anchor.after(status);
		let active, originalOrder;
		field.addEventListener('input', () => {
			active?.abort();
			active = null;
			button.disabled = false;
			status.textContent = '';
			if (originalOrder) {
				props.unset('include', {silent: true});
				props.set('orderby', originalOrder);
				originalOrder = null;
			}
		});
		button.addEventListener('click', async () => {
			const query = field.value.trim();
			if (!query || active) { field.focus(); return; }
			const request = new AbortController();
			active = request;
			const timer = setTimeout(() => request.abort(), 25000);
			button.disabled = true;
			status.textContent = labels.busy;
			try {
				const response = await fetch(window.ajaxurl, {
					method: 'POST', signal: request.signal, credentials: 'same-origin',
					body: new URLSearchParams({action: labels.action, nonce: labels.nonce, query})
				});
				if (active !== request) return;
				if (response.status === 422) { status.textContent = labels.blocked; return; }
				if (!response.ok) throw new Error();
				const {success, data: result} = await response.json();
				if (active !== request) return;
				const data = result;
				if (success !== true || !Array.isArray(data) || data.length > 10 || data.some(id => !Number.isSafeInteger(id) || id < 1)) throw new Error();
				// An empty post__in means unrestricted in WordPress. Zero matches nothing.
				const ids = data.length ? data : [0];
				status.textContent = '';
				if (list) {
					const params = new URLSearchParams({npcink_matches: ids.join(','), orderby: 'post__in'});
					params.set('mode', 'list');
					const filters = new FormData(field.form);
					const keys = ['m', 'author', 'attachment-filter', 'post_mime_type', 'detached', 'mine'];
					for (const key of keys) {
						const value = filters.get(key) || url.searchParams.get(key);
						if (value) params.set(key, value);
					}
					location.assign(location.pathname + '?' + params);
				} else {
					frame.browserView.toolbar.get('search').search.cancel?.();
					originalOrder ||= props.get('orderby') || 'date';
					props.unset('search', {silent: true});
					props.set({include: ids, orderby: 'post__in'});
				}
			} catch {
				if (active === request) status.textContent = labels.error;
			} finally {
				clearTimeout(timer);
				if (active === request) { active = null; button.disabled = false; }
			}
		});
	}
	function start() {
		// The media grid can mount after window.load. Observe only until its toolbar exists.
		if (init() !== false) return;
		const observer = new MutationObserver(() => {
			if (init() !== false) {
				observer.disconnect();
				clearTimeout(timeout);
			}
		});
		const timeout = setTimeout(() => observer.disconnect(), 15000);
		observer.observe(document.body, {childList: true, subtree: true});
	}
	if (document.readyState === 'complete') start();
	else window.addEventListener('load', start, {once: true});
})();
