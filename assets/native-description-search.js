(() => {
	'use strict';
	function init() {
		const article = window.npcinkArticleSearch;
		const labels = article || window.npcinkMediaSearch;
		const field = article ? document.querySelector('#posts-filter .search-box input[name=s]') : document.getElementById('media-search-input');
		const frame = window.wp?.media?.frames?.browse;
		const props = frame?.state()?.get('library')?.props;
		const list = field?.form?.id === 'posts-filter';
		if (!labels || document.getElementById(labels.action)) return;
		const url = new URL(location.href);
		const header = document.querySelector('.wrap .wp-header-end');
		const status = document.createElement('span');
		status.setAttribute('role', 'status');
		status.className = 'description';
		header?.after(status);
		// WordPress omits the Posts search box on an empty filtered list.
		if ((article || list) && url.searchParams.has('npcink_matches')) {
			if (article && url.searchParams.get('npcink_degraded') === '1') status.textContent = labels.degraded + ' ';
			if (!article) {
				const reset = document.createElement('a');
				reset.href = location.pathname + '?mode=list';
				reset.textContent = '← ' + labels.reset;
				status.after(reset);
			}
			field?.form?.querySelector('input[name=orderby][value=post__in]')?.remove();
			// Keep the current IDs only for native filtering, never a new keyword search.
			field?.form?.addEventListener('submit', event => {
				if (field.value.trim() || event.submitter?.id !== 'post-query-submit') return;
				field.form.addEventListener('formdata', e => {
					e.formData.set('npcink_matches', url.searchParams.get('npcink_matches'));
					if (article) {
						e.formData.set('orderby', 'post__in');
						if (url.searchParams.get('npcink_degraded') === '1') e.formData.set('npcink_degraded', '1');
					}
				}, {once: true});
			});
		}
		if (!field || (!list && !props)) return;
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
		// Only published posts are indexed. Keep keyword search available in all views.
		if (article && !['', 'all', 'publish'].includes(field.form.elements?.namedItem('post_status')?.value || url.searchParams.get('post_status') || '')) {
			button.disabled = true;
			status.textContent = labels.hint;
			return;
		}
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
				const data = article ? result?.items : result;
				if (article && typeof result?.degraded !== 'boolean') throw new Error();
				if (success !== true || !Array.isArray(data) || data.length > (article ? 5 : 10) || data.some(id => !Number.isSafeInteger(id) || id < 1)) throw new Error();
				if (article && !data.length) { status.textContent = labels.empty; return; }
				// An empty post__in means unrestricted in WordPress. Zero matches nothing.
				const ids = data.length ? data : [0];
				status.textContent = '';
				if (list) {
					const params = new URLSearchParams({npcink_matches: ids.join(','), orderby: 'post__in'});
					params.set(article ? 'post_type' : 'mode', article ? 'post' : 'list');
					if (article && result.degraded) params.set('npcink_degraded', '1');
					const filters = new FormData(field.form);
					const keys = article ? ['m', 'author', 'cat', 'post_status', 'tag'] : ['m', 'author', 'attachment-filter', 'post_mime_type', 'detached', 'mine'];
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
	if (document.readyState === 'complete') init();
	else window.addEventListener('load', init, {once: true});
})();
