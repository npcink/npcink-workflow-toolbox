(() => {
	'use strict';
	const labels = window.npcinkArticleSearch;
	const posts = document.getElementById('posts-filter');
	const box = posts?.querySelector('.search-box');
	if (!labels || !box || document.getElementById('npcink-description')) return;

	const make = (tag, text, className) => {
		const node = document.createElement(tag);
		if (text) node.textContent = text;
		if (className) node.className = className;
		return node;
	};
	const toggle = make('button', labels.label, 'button');
	toggle.type = 'button';
	toggle.setAttribute('aria-controls', 'npcink-description');
	toggle.setAttribute('aria-expanded', 'false');
	box.append(' ', toggle);
	// Never nest another form in the WordPress list form or submit a description as ?s=.
	const panel = make('form', '', 'card');
	panel.id = 'npcink-description';
	panel.hidden = true;
	panel.style.maxWidth = 'none';
	panel.style.clear = 'both';
	const hint = make('p', labels.hint, 'description');
	hint.id = 'npcink-description-hint';
	const field = make('input', '', 'regular-text');
	field.type = 'search';
	field.required = true;
	field.maxLength = 200;
	field.autocomplete = 'off';
	field.setAttribute('aria-label', labels.label);
	field.setAttribute('aria-describedby', hint.id);
	const submit = make('button', labels.submit, 'button button-primary');
	const status = make('div');
	status.setAttribute('role', 'status');
	const results = make('ul');
	panel.append(field, ' ', submit, hint, status, results);
	posts.before(panel);
	let active;
	function clear() {
		active?.abort();
		active = null;
		submit.disabled = false;
		status.textContent = '';
		results.replaceChildren();
	}
	toggle.addEventListener('click', () => {
		clear();
		panel.hidden = !panel.hidden;
		toggle.setAttribute('aria-expanded', String(!panel.hidden));
		if (!panel.hidden) field.focus();
	});
	field.addEventListener('input', clear);
	panel.addEventListener('keydown', (event) => {
		if (event.key === 'Escape') {
			event.preventDefault();
			toggle.click();
			toggle.focus();
		}
	});
	panel.addEventListener('submit', async (event) => {
		event.preventDefault();
		const query = field.value.trim();
		if (!query || active) return;
		clear();
		const request = new AbortController();
		active = request;
		const timer = setTimeout(() => request.abort(), (labels.timeout + 5) * 1000);
		field.focus();
		submit.disabled = true;
		status.textContent = labels.busy;
		try {
			const response = await fetch(window.ajaxurl, {
				method: 'POST', signal: request.signal,
				body: new URLSearchParams({action: labels.action, nonce: labels.nonce, query}),
			});
			const data = await response.json();
			if (active !== request) return;
			if (!response.ok || !data.success || !Array.isArray(data.data?.items) || typeof data.data.degraded !== 'boolean') {
				status.textContent = response.status === 422 ? labels.blocked : labels.error;
				return;
			}
			status.textContent = data.data.items.length ? (data.data.degraded ? labels.degraded : '') : labels.empty;
			for (const item of data.data.items) {
				const row = make('li');
				const edit = make('a', item.title || item.date);
				edit.href = item.edit;
				const view = make('a', labels.view);
				view.href = item.view;
				row.append(edit, ' · ', item.date, ' · ', view);
				results.append(row);
			}
		} catch {
			if (active === request) status.textContent = labels.error;
		} finally {
			clearTimeout(timer);
			if (active === request) {
				active = null;
				submit.disabled = false;
			}
		}
	});
})();
