(function () {
	'use strict';

	const config = window.NpcinkToolbox || {};
	const i18n = window.wp && window.wp.i18n ? window.wp.i18n : {};
	const __ = typeof i18n.__ === 'function' ? i18n.__ : (text) => text;
	const NIGHTLY_CLOUD_RECENT_KEY = 'npcinkToolboxNightlyCloudRecentRun.v1';

	function t(text) {
		return __(String(text), 'npcink-workflow-toolbox');
	}

	function serialize(form) {
		const data = {};
		new FormData(form).forEach((value, key) => {
			data[key] = value;
		});
		return data;
	}

	function parseAttachmentIds(value) {
		return String(value || '')
			.split(/[\s,]+/)
			.map((item) => parseInt(item, 10) || 0)
			.filter(Boolean)
			.filter((item, index, list) => list.indexOf(item) === index);
	}

	function selectedAttachmentIdsFromUrl() {
		const params = new URL(window.location.href).searchParams;
		const ids = parseAttachmentIds(params.get('attachment_ids') || '');
		const singleId = parseInt(params.get('attachment_id') || '0', 10) || 0;
		if (singleId > 0 && !ids.includes(singleId)) {
			ids.unshift(singleId);
		}
		return ids.slice(0, 50);
	}

	function clearNode(node) {
		revokeMediaDerivativePreviewUrls(node);
		while (node.firstChild) {
			node.removeChild(node.firstChild);
		}
	}

	function el(tagName, className, text) {
		const node = document.createElement(tagName);
		if (className) {
			node.className = className;
		}
		if (text !== undefined && text !== null && text !== '') {
			node.textContent = t(text);
		}
		return node;
	}

	function appendMeta(container, label, value) {
		if (value === undefined || value === null || value === '') {
			return;
		}

		const item = el('span', 'npcink-toolbox__result-meta-item');
		item.appendChild(el('span', 'npcink-toolbox__result-meta-label', label));
		item.appendChild(el('span', 'npcink-toolbox__result-meta-value', value));
		container.appendChild(item);
	}


	// Run ids and error codes are support details: keep them out of the
	// visible text and fold them under one "Details for support" disclosure.
	function appendSupportMeta(container, label, value) {
		if (value === undefined || value === null || value === '' || !container) {
			return;
		}
		let details = container.querySelector(':scope > details.npcink-toolbox__support-meta');
		if (!details) {
			details = el('details', 'npcink-toolbox__support-meta');
			details.appendChild(el('summary', '', t('Details for support')));
			container.appendChild(details);
		}
		appendMeta(details, label, String(value));
	}

	let smartAskMarkdown;

	function createSmartAskMarkdown() {
		const md = new window.markdownit({ html: false, linkify: false, breaks: true, maxNesting: 32 });
		md.validateLink = (url) => /^https?:\/\//i.test(url);
		md.renderer.rules.link_open = (tokens, index, options, _env, renderer) => {
			tokens[index].attrSet('target', '_blank');
			tokens[index].attrSet('rel', 'noopener noreferrer');
			return renderer.renderToken(tokens, index, options);
		};
		md.renderer.rules.image = (tokens, index, options, env, renderer) =>
			md.utils.escapeHtml(renderer.renderInlineAsText(tokens[index].children, options, env));
		md.renderer.rules.table_open = () => '<div class="npcink-toolbox__md-table-scroll" tabindex="0"><table>\n';
		md.renderer.rules.table_close = () => '</table></div>\n';
		for (const rule of ['fence', 'code_block']) {
			const renderCode = md.renderer.rules[rule];
			md.renderer.rules[rule] = (...args) => renderCode(...args).replace(/^<pre>/, '<pre tabindex="0">');
		}
		md.renderer.rules.task_checkbox = (tokens, index) =>
			'<input type="checkbox" disabled' + (tokens[index].meta.checked ? ' checked' : '') +
			' aria-label="' + md.utils.escapeHtml(tokens[index].meta.label) + '"> ';
		md.core.ruler.after('inline', 'smart_ask_tasks', (state) => {
			const tokens = state.tokens;
			for (let i = 2; i < tokens.length; i += 1) {
				const token = tokens[i];
				const first = token.children?.[0];
				if (token.type !== 'inline' || tokens[i - 1].type !== 'paragraph_open' || tokens[i - 2].type !== 'list_item_open' || first?.type !== 'text') continue;
				const task = /^\[([ xX])\][ \t]+/.exec(first.content);
				if (!task || !token.content.startsWith(task[0]) || !token.content.slice(task[0].length).trim()) continue;
				const checkbox = new state.Token('task_checkbox', 'input', 0);
				checkbox.meta = { checked: task[1] !== ' ', label: token.content.slice(task[0].length).trim() };
				first.content = first.content.slice(task[0].length);
				tokens[i - 2].attrSet('class', 'npcink-toolbox__md-task');
				token.children.unshift(checkbox);
			}
		});
		return md;
	}

	function normalizeSmartAskSteps(source, tokens) {
		// Older answers put labeled step descriptions outside their numbered item.
		const lines = source.split('\n');
		let changed = false;
		let nextNumber;
		let indent;
		for (let i = 0; i < tokens.length; i += 1) {
			const token = tokens[i];
			if (token.level === 0 && token.type === 'ordered_list_open') nextNumber = Number(token.attrGet('start') || 1);
			if (token.level === 1 && token.type === 'list_item_open') {
				nextNumber += 1;
				indent = lines[token.map[0]].match(/^ {0,3}\d+[.)] {1,4}/)?.[0].length;
			}
			if (token.level !== 0 || token.type !== 'ordered_list_close' || !indent) continue;
			const first = tokens[i + 1];
			if (first?.type !== 'paragraph_open' || !/^(?:做什么|为什么|怎么做)\s*[:：]/.test(tokens[i + 2].content)) continue;
			let after = i + 4;
			if (tokens[after]?.type === 'bullet_list_open') {
				after += 1;
				while (after < tokens.length && tokens[after].level !== 0) after += 1;
				after += 1;
			}
			const next = tokens[after];
			if (next?.type !== 'ordered_list_open' || Number(next.attrGet('start') || 1) !== nextNumber) continue;
			for (let line = first.map[0]; line < next.map[0]; line += 1) {
				if (lines[line].trim()) lines[line] = ' '.repeat(indent) + lines[line];
			}
			changed = true;
		}
		return changed ? lines.join('\n') : source;
	}

	function renderSafeMarkdown(source) {
		if (typeof window.markdownit !== 'function') return null;
		const md = smartAskMarkdown ??= createSmartAskMarkdown();
		const raw = String(source ?? '').replace(/\r\n?/g, '\n');
		const env = {};
		const tokens = md.parse(raw, env);
		const normalized = normalizeSmartAskSteps(raw, tokens);
		return normalized === raw ? md.renderer.render(tokens, md.options, env) : md.render(normalized);
	}

	function setMarkdownContent(node, source) {
		if (!node) return;
		const html = renderSafeMarkdown(source);
		node.classList.toggle('npcink-toolbox__md-formatted', html !== null);
		node.style.whiteSpace = html === null ? 'pre-wrap' : '';
		if (html === null) node.textContent = source ?? '';
		else node.innerHTML = html;
	}


	function appendPositiveMeta(container, label, value) {
		const numeric = Number(value);
		if (!Number.isFinite(numeric) || numeric <= 0) {
			return;
		}
		appendMeta(container, label, numeric);
	}

	function formatDateTime(value) {
		const raw = String(value || '').trim();
		if (!raw) {
			return '';
		}

		const hasTimezone = /(?:Z|UTC|[+-]\d{2}:?\d{2})$/i.test(raw);
		const normalized = hasTimezone ? raw.replace(/\s+UTC$/i, 'Z') : raw.replace(' ', 'T') + 'Z';
		const date = new Date(normalized);
		if (Number.isNaN(date.getTime())) {
			return raw;
		}

		const config = window.NpcinkToolbox && window.NpcinkToolbox.dateTime ? window.NpcinkToolbox.dateTime : {};
		if (config.timeZone && !/^[+-]/.test(String(config.timeZone))) {
			try {
				const parts = new Intl.DateTimeFormat('en-US', {
					timeZone: config.timeZone,
					year: 'numeric',
					month: '2-digit',
					day: '2-digit',
					hour: '2-digit',
					minute: '2-digit',
					second: '2-digit',
					hour12: false
				}).formatToParts(date).reduce((carry, part) => {
					carry[part.type] = part.value;
					return carry;
				}, {});

				const hour = parts.hour === '24' ? '00' : parts.hour;
				return parts.year + '-' + parts.month + '-' + parts.day + ' ' + hour + ':' + parts.minute + ':' + parts.second;
			} catch (error) {
				// Fall through to the offset formatter below when Intl rejects a timezone.
			}
		}

		const offsetMinutes = Number.isFinite(Number(config.offsetMinutes)) ? Number(config.offsetMinutes) : 0;
		const shifted = new Date(date.getTime() + offsetMinutes * 60000);
		const pad = (number) => String(number).padStart(2, '0');
		return shifted.getUTCFullYear() + '-' + pad(shifted.getUTCMonth() + 1) + '-' + pad(shifted.getUTCDate()) + ' ' + pad(shifted.getUTCHours()) + ':' + pad(shifted.getUTCMinutes()) + ':' + pad(shifted.getUTCSeconds());
	}

	function formatLabel(value) {
		return String(value || '')
			.replace(/[_-]+/g, ' ')
			.replace(/\b\w/g, (letter) => letter.toUpperCase());
	}

	function localizedLabel(value) {
		const label = formatLabel(value);
		return label ? t(label) : '';
	}

	function formatSiteKnowledgeOwner(value) {
		const key = String(value || '');
		const labels = {
			local_wordpress_host: 'Local WordPress host',
			cloud_addon: 'Cloud Addon',
			cloud_addon_required: 'Cloud Addon required',
			cloud_service: 'Cloud service',
			toolbox_read_only_consumer: 'Toolbox read-only consumer',
		};
		return labels[key] ? t(labels[key]) : localizedLabel(key);
	}

	function truncate(value, limit) {
		const text = String(value || '').trim();
		if (!text || text.length <= limit) {
			return text;
		}

		return text.slice(0, limit - 1).trim() + '...';
	}

	function appendHighlightedText(container, text, query) {
		const source = String(text || '');
		const needle = String(query || '').trim();
		if (!source || !needle) {
			container.textContent = source;
			return;
		}

		const sourceLower = source.toLowerCase();
		const needleLower = needle.toLowerCase();
		let start = 0;
		let index = sourceLower.indexOf(needleLower, start);
		if (index < 0) {
			container.textContent = source;
			return;
		}

		while (index >= 0) {
			if (index > start) {
				container.appendChild(document.createTextNode(source.slice(start, index)));
			}
			container.appendChild(el('mark', '', source.slice(index, index + needle.length)));
			start = index + needle.length;
			index = sourceLower.indexOf(needleLower, start);
		}
		if (start < source.length) {
			container.appendChild(document.createTextNode(source.slice(start)));
		}
	}

	function stringifyDisplayValue(value) {
		if (value === undefined || value === null || value === '') {
			return '';
		}
		if (typeof value === 'string' || typeof value === 'number' || typeof value === 'boolean') {
			return String(value);
		}
		if (Array.isArray(value)) {
			return value.map(stringifyDisplayValue).filter(Boolean).join('\n');
		}

		try {
			return JSON.stringify(value, null, 2);
		} catch (error) {
			return String(value);
		}
	}

	function collectErrorText(value, messages, seen) {
		if (value === undefined || value === null || value === '') {
			return;
		}
		if (typeof value === 'string' || typeof value === 'number' || typeof value === 'boolean') {
			const text = normalizeRuntimeErrorText(String(value).trim());
			if (text && text !== 'Array') {
				messages.push(text);
			}
			return;
		}
		if (Array.isArray(value)) {
			value.forEach((item) => collectErrorText(item, messages, seen));
			return;
		}
		if (typeof value !== 'object') {
			return;
		}
		if (seen.has(value)) {
			return;
		}
		seen.add(value);

		['message', 'error', 'error_message', 'detail', 'description'].forEach((key) => {
			collectErrorText(value[key], messages, seen);
		});
		// Error codes and HTTP statuses are support details, not visible text.
		collectErrorText(value.errors, messages, seen);
		if (value.data && typeof value.data === 'object') {
			['message', 'error', 'error_message', 'detail'].forEach((key) => {
				collectErrorText(value.data[key], messages, seen);
			});
		}
	}

	function normalizeRuntimeErrorText(text) {
		if (text.toLowerCase().indexOf('runtime quota') >= 0 && text.toLowerCase().indexOf('exhausted') >= 0) {
			return t('Your AI credits have run out. Top up on Npcink Cloud, then try again.');
		}
		const profileTextInputMatch = text.match(/^profile '([^']+)' expects 'text', received ''$/);
		if (profileTextInputMatch) {
			return t('The AI request did not succeed. Try again later; if it keeps failing, share any run ID shown in Details for support.');
		}

		return text;
	}

	function plainCloudErrorMessage(error) {
		const data = error && typeof error === 'object' && error.data && typeof error.data === 'object' ? error.data : null;
		return data && data.plain_message ? String(data.plain_message) : '';
	}

	function formatErrorMessage(error, fallback) {
		const plain = plainCloudErrorMessage(error);
		if (plain) {
			return plain;
		}
		const messages = [];
		collectErrorText(error, messages, new WeakSet());
		const unique = messages.filter((message, index) => message && messages.indexOf(message) === index);
		const advice = watermarkErrorAdvice(error);
		if (advice && unique.indexOf(advice) === -1) {
			unique.push(advice);
		}
		if (unique.length) {
			return unique.join('\n');
		}

		const text = stringifyDisplayValue(error).trim();
		return text && text !== 'Array' ? text : t(fallback || 'Request failed.');
	}

	function beginToolboxInFlight(form, operation) {
		if (!form || form.__npcinkToolboxInFlight) {
			return false;
		}
		const buttons = Array.from(form.querySelectorAll('button')).map((button) => ({
			button,
			disabled: button.disabled,
		}));
		form.__npcinkToolboxInFlight = { operation: String(operation || 'request'), buttons };
		form.setAttribute('data-toolbox-in-flight', String(operation || 'request'));
		buttons.forEach((entry) => {
			if (entry.button instanceof HTMLButtonElement) {
				entry.button.disabled = true;
			}
		});
		return true;
	}

	function endToolboxInFlight(form) {
		const state = form && form.__npcinkToolboxInFlight;
		if (!state) {
			return;
		}
		(state.buttons || []).forEach((entry) => {
			if (entry.button instanceof HTMLButtonElement) {
				entry.button.disabled = Boolean(entry.disabled);
			}
		});
		delete form.__npcinkToolboxInFlight;
		form.removeAttribute('data-toolbox-in-flight');
		if (form.matches('[data-toolbox-media-alt-caption-review]')) {
			updateMediaAltCaptionScope(form);
		}
	}

	function errorContainsCode(value, code, seen) {
		if (!value || typeof value !== 'object') {
			return false;
		}
		if (seen.has(value)) {
			return false;
		}
		seen.add(value);
		if (String(value.code || value.error_code || '') === code) {
			return true;
		}
		return Object.keys(value).some((key) => errorContainsCode(value[key], code, seen));
	}

	function watermarkErrorAdvice(error) {
		if (errorContainsCode(error, 'cloud_media_derivative_watermark_source_missing', new WeakSet())) {
			return t('Image/logo watermarks need a configured Toolbox logo source. Switch this run to Text watermark, or configure the Toolbox media watermark logo before retrying.');
		}
		if (errorContainsCode(error, 'cloud_media_derivative_text_watermark_source_unexpected', new WeakSet())) {
			return t('Text watermarks should not include a logo artifact or upload. Retry with Text watermark fields only.');
		}
		return '';
	}

	function isHttpUrl(url) {
		return /^https?:\/\//i.test(String(url || '').trim());
	}

	function createLink(url, label) {
		if (!isHttpUrl(url)) {
			return el('span', '', label || String(url).replace(/^[a-z][a-z0-9+.-]*:/i, ''));
		}
		const link = el('a', '', label || url);
		link.href = url;
		link.target = '_blank';
		link.rel = 'noreferrer';
		return link;
	}

	function toolboxAdminUrl(params) {
		const url = new URL(window.location.href);
		url.searchParams.set('page', 'npcink-workflow-toolbox');
		Object.keys(params || {}).forEach((key) => {
			const value = params[key];
			if (value === null || value === undefined || value === '') {
				url.searchParams.delete(key);
			} else {
				url.searchParams.set(key, value);
			}
		});
		return url.toString();
	}

	function joinRestUrl(base, path) {
		return String(base || '').replace(/\/$/, '') + '/' + String(path || '').replace(/^\//, '');
	}

	async function postJson(base, path, payload, signal) {
		const response = await fetch(joinRestUrl(base, path), {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': config.nonce || '',
			},
			body: JSON.stringify(payload || {}),
			signal,
		});
		const body = await response.json().catch(() => ({}));
		if (!response.ok) {
			throw Object.assign({ status: response.status }, body || {});
		}
		return body;
	}

	async function getJson(base, path) {
		const response = await fetch(joinRestUrl(base, path), {
			method: 'GET',
			headers: {
				'X-WP-Nonce': config.nonce || '',
			},
		});
		const body = await response.json().catch(() => ({}));
		if (!response.ok) {
			throw Object.assign({ status: response.status }, body || {});
		}
		return body;
	}

	function sleep(ms) {
		return new Promise((resolve) => window.setTimeout(resolve, ms));
	}

	function createSection(title) {
		const section = el('section', 'npcink-toolbox__result-section');
		section.appendChild(el('h3', '', title));
		return section;
	}

	function createRawDetails(payload, title) {
		const details = el('details', 'npcink-toolbox__result-details');
		details.appendChild(el('summary', '', title || 'Complete payload'));
		const pre = el('pre', 'npcink-toolbox__result-raw');
		pre.textContent = JSON.stringify(payload, null, 2);
		details.appendChild(pre);
		return details;
	}

	function createTextDetails(text, title) {
		const details = el('details', 'npcink-toolbox__result-details');
		details.appendChild(el('summary', '', title || 'Advanced details'));
		const pre = el('pre', 'npcink-toolbox__result-raw');
		pre.textContent = String(text || '');
		details.appendChild(pre);
		return details;
	}

	function providerLabel(payload) {
		if (payload && payload.provider_label) {
			return formatLabel(payload.provider_label);
		}

		if (!payload || !payload.provider) {
			return 'Toolbox';
		}

		return formatLabel(payload.provider);
	}

	function renderShell(form, payload, title, summary) {
		const result = form.querySelector('.npcink-toolbox__result');
		if (!result) {
			return null;
		}

		result.hidden = false;
		result.classList.remove('is-empty');
		result.classList.remove('is-authorization');
		clearNode(result);

		const summaryNode = el('div', 'npcink-toolbox__result-summary');
		summaryNode.appendChild(el('div', 'npcink-toolbox__result-kicker', providerLabel(payload)));
		summaryNode.appendChild(el('h3', '', title));
		summaryNode.appendChild(el('p', '', summary));
		result.appendChild(summaryNode);

		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Provider'), providerLabel(payload));
		appendMeta(meta, t('Query'), payload && payload.query);
		appendMeta(meta, t('Topic'), payload && payload.topic);
		appendMeta(meta, t('Collection'), payload && payload.collection);
		appendMeta(meta, t('Input'), payload && payload.input_type ? formatLabel(payload.input_type) : '');
		appendMeta(meta, t('Embedding'), payload && payload.embedding_provider ? formatLabel(payload.embedding_provider) : '');
		appendMeta(meta, t('Model'), payload && payload.embedding_model);
		appendMeta(meta, t('Dimensions'), payload && payload.embedding_dimensions);
		if (meta.childNodes.length) {
			result.appendChild(meta);
		}

		maybeAttachReviewTally(form, result);

		return result;
	}

	const REVIEW_TALLY_FORM_SETS = [
		['data-toolbox-comment-moderation-review', 'comment_moderation'],
		['data-toolbox-taxonomy-tag-review', 'taxonomy_tag'],
		['data-toolbox-internal-link-review', 'internal_link'],
		['data-toolbox-flagged-media-review', 'flagged_media'],
		['data-toolbox-media-alt-caption-review', 'media_alt'],
	];
	let reviewTallySummaryPromise = null;

	function reviewTallySummary() {
		if (!reviewTallySummaryPromise) {
			reviewTallySummaryPromise = fetch(joinRestUrl(config.restUrl, 'review-tally/summary'), {
				headers: { 'X-WP-Nonce': config.nonce || '' },
			}).then((response) => (response.ok ? response.json() : null)).then((summary) => {
				// Neither a rejected fetch nor a non-ok response is cached:
				// the next attached bar retries instead of showing a stale
				// zero count that the decision gate could mistake for data.
				if (!summary) {
					reviewTallySummaryPromise = null;
				}
				return summary;
			}).catch(() => {
				reviewTallySummaryPromise = null;
				return null;
			});
		}
		return reviewTallySummaryPromise;
	}

	function paintReviewTallyBars(summary) {
		// Paint from live DOM state (no closure registry to leak when
		// result nodes are re-rendered).
		document.querySelectorAll('.npcink-toolbox__review-tally[data-review-set]').forEach((bar) => {
			const line = bar.querySelector('.npcink-toolbox__review-tally-summary');
			if (line) {
				line.textContent = summary ? reviewTallyLine(summary, bar.getAttribute('data-review-set')) : t('Counts unavailable. Try reloading.');
			}
		});
	}

	function reviewTallyLine(summary, setKey) {
		const set = summary && summary.sets && summary.sets[setKey] ? summary.sets[setKey] : { accepted: 0, ignored: 0 };
		const windowDays = summary && summary.window_days ? Number(summary.window_days) : 7;
		const label = 7 === windowDays ? t('Last 7 days') : t('Last %d days').replace('%d', String(windowDays));
		return label + ': ' + Number(set.accepted || 0) + ' ' + t('accepted') + ' / ' + Number(set.ignored || 0) + ' ' + t('ignored');
	}

	function maybeAttachReviewTally(form, result) {
		const match = REVIEW_TALLY_FORM_SETS.find(([attr]) => form.hasAttribute(attr));
		if (!match || !result) {
			return;
		}
		const setKey = match[1];
		if (result.querySelector('.npcink-toolbox__review-tally')) {
			return;
		}
		const bar = el('div', 'npcink-toolbox__review-tally');
		bar.setAttribute('data-review-set', setKey);
		const acceptButton = el('button', 'button button-small');
		acceptButton.type = 'button';
		acceptButton.textContent = t('Accept +1');
		const ignoreButton = el('button', 'button button-small');
		ignoreButton.type = 'button';
		ignoreButton.textContent = t('Ignore +1');
		const line = el('span', 'npcink-toolbox__review-tally-summary');
		const note = el('span', 'npcink-toolbox__review-tally-note');
		note.textContent = t('Local counts only. No content is written.');
		bar.appendChild(acceptButton);
		bar.appendChild(ignoreButton);
		bar.appendChild(line);
		bar.appendChild(note);
		result.appendChild(bar);

		line.textContent = t('Counts unavailable. Try reloading.');
		const initialSummaryPromise = reviewTallySummary();
		initialSummaryPromise.then((summary) => {
			// A mark may have completed while this fetch was pending and
			// already painted fresh counts; a stale read must not overwrite
			// them, so only paint if the shared cache still holds this
			// promise's result.
			if (reviewTallySummaryPromise === initialSummaryPromise) {
				line.textContent = summary ? reviewTallyLine(summary, setKey) : t('Counts unavailable. Try reloading.');
			}
		});

		function mark(decision) {
			// Both buttons lock for the whole flight: a concurrent click on
			// the sibling would append a second server-side mark.
			acceptButton.disabled = true;
			ignoreButton.disabled = true;
			line.textContent = '';
			fetch(joinRestUrl(config.restUrl, 'review-tally/mark'), {
				method: 'POST',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': config.nonce || '' },
				body: JSON.stringify({ review_set: setKey, decision }),
			}).then((response) => (response.ok ? response.json() : null)).then((summary) => {
				if (!summary) {
					line.textContent = t('Could not save the tally mark. Try again.');
					return;
				}
				reviewTallySummaryPromise = Promise.resolve(summary);
				paintReviewTallyBars(summary);
			}).catch(() => {
				line.textContent = t('Could not save the tally mark. Try again.');
			}).finally(() => {
				acceptButton.disabled = false;
				ignoreButton.disabled = false;
			});
		}
		acceptButton.addEventListener('click', () => mark('accepted'));
		ignoreButton.addEventListener('click', () => mark('ignored'));
	}

	function renderTextResult(form, value, kind) {
		const result = form.querySelector('.npcink-toolbox__result');
		if (!result) {
			return;
		}

		result.hidden = false;
		result.classList.remove('is-empty');
		clearNode(result);
		const notice = el('div', 'npcink-toolbox__result-notice ' + (kind ? 'is-' + kind : ''));
		notice.textContent = stringifyDisplayValue(value);
		result.appendChild(notice);
	}

	function renderMediaDerivativeProgress(form, stage, detail) {
		const stages = [
			{ id: 'upload', label: t('Upload source') },
			{ id: 'process', label: t('Cloud processing') },
			{ id: 'read', label: t('Read result') },
		];
		const activeIndex = Math.max(0, stages.findIndex((item) => item.id === stage));
		const result = renderShell(
			form,
			{ provider: 'cloud runtime' },
			'Generating media preview',
			detail || 'Toolbox is preparing short-lived review evidence. No WordPress media is changed during these steps.'
		);
		if (!result) {
			return;
		}

		const progress = el('ol', 'npcink-toolbox__media-progress');
		progress.setAttribute('aria-label', 'Media preview progress');
		stages.forEach((item, index) => {
			const state = index < activeIndex ? 'is-complete' : index === activeIndex ? 'is-current' : 'is-pending';
			const row = el('li', state);
			row.appendChild(el('span', 'npcink-toolbox__media-progress-marker', index < activeIndex ? '✓' : String(index + 1)));
			row.appendChild(el('span', '', item.label));
			if (state === 'is-current') {
				row.setAttribute('aria-current', 'step');
			}
			progress.appendChild(row);
		});
		result.appendChild(progress);
		result.appendChild(el(
			'div',
			'npcink-toolbox__result-notice is-pending',
			t('Current state:') + ' ' + String(detail || t(stages[activeIndex].label))
		));
	}

	function mediaDerivativeTimeoutContext(error) {
		return error && typeof error === 'object' && error.media_derivative_resume && typeof error.media_derivative_resume === 'object'
			? error.media_derivative_resume
			: null;
	}

	function isMediaDerivativePollTimeout(error) {
		return errorContainsCode(error, 'cloud_media_derivative_poll_timeout', new WeakSet());
	}

	function mediaDerivativeRetryAdvice(error, context) {
		const message = formatErrorMessage(error || {}, 'Media preview request failed.');
		if (isMediaDerivativePollTimeout(error)) {
			return 'Use Continue checking this run to poll the existing Cloud run. Toolbox will not upload the source or create a second run.';
		}
		if (
			errorContainsCode(error, 'cloud_quota_exhausted', new WeakSet())
			|| errorContainsCode(error, 'cloud_runtime_quota_exhausted', new WeakSet())
			|| errorContainsCode(error, 'cloud_entitlement_required', new WeakSet())
			|| /quota|billing|entitlement/i.test(message)
		) {
			return t('Check Cloud quota or entitlement, then use the same preview action again. Any successful preview evidence already shown is preserved.');
		}
		if (/timeout|did not finish|pending/i.test(message)) {
			return t('Wait briefly, then use the same preview action again. Toolbox will not retry automatically.');
		}
		if (/local review|verified preview|artifact.*expir/i.test(message)) {
			return t('Generate a new preview before artifact expiry; do not submit this item to Core until the verified image is visible.');
		}
		if (context === 'proposal') {
			return t('Keep the reviewed preview, resolve the Core handoff error, then submit again. Existing successful Core proposals are not resubmitted.');
		}
		if (context === 'media-batch') {
			return t('Check that Npcink Cloud is connected, then start the optimization again. Already completed images in this batch are kept.');
		}
		if (context === 'batch-retry') {
			return t('Review the failed rows, then choose Retry failed previews again or deselect those rows. Successful previews remain unchanged.');
		}
		return t('Keep the current selection, resolve the reported issue, then use the same preview action again. Toolbox will not retry automatically.');
	}

	function renderMediaDerivativeFailure(form, error, context) {
		const result = renderShell(
			form,
			{ provider: context === 'proposal' ? 'core governance' : 'cloud runtime' },
			context === 'proposal' ? 'Core handoff needs attention' : (context === 'media-batch' ? 'Optimization run needs attention' : 'Media preview needs attention'),
			formatErrorMessage(error || {}, 'The requested media step did not finish.')
		);
		if (!result) {
			return;
		}
		result.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'Next action: ' + mediaDerivativeRetryAdvice(error, context)));
		const resumeContext = mediaDerivativeTimeoutContext(error);
		if (resumeContext) {
			form.__npcinkMediaDerivativePendingRun = resumeContext;
			const actions = el('div', 'npcink-toolbox__result-actions');
			const continueButton = el('button', 'button button-primary', 'Continue checking this run');
			continueButton.type = 'button';
			continueButton.setAttribute('data-toolbox-continue-media-run', '');
			continueButton.__npcinkMediaDerivativeResume = resumeContext;
			actions.appendChild(continueButton);
			result.appendChild(actions);
		}
		result.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', 'No automatic retry, Core approval, or WordPress media write was performed.'));
	}

	function renderCoreHandoffError(form, error, fallback, options) {
		options = options || {};
		const result = renderShell(
			form,
			{ provider: 'core governance' },
			options.title || 'Core handoff failed',
			formatErrorMessage(error, fallback || 'Could not submit the Core handoff.')
		);
		if (!result) {
			return;
		}
		const receipt = coreHandoffReceipt(error, Object.assign({}, options.receiptContext || {}, {
			status: 'handoff_failed',
			operatorNextAction: 'review_adapter_core_error',
		}));
		const receiptNode = renderCoreHandoffReceipt(receipt);
		if (receiptNode) {
			result.appendChild(receiptNode);
		}
		const feedback = extractOperatorFeedback(error);
		if (feedback) {
			const meta = el('div', 'npcink-toolbox__result-meta');
			appendMeta(meta, t('Feedback status'), feedback.status ? formatLabel(feedback.status) : '');
			appendMeta(meta, t('Severity'), feedback.severity ? formatLabel(feedback.severity) : '');
			appendMeta(meta, t('Retry after revision'), feedback.can_retry_after_revision === true ? t('Yes') : t('No'));
			if (meta.childNodes.length) {
				result.appendChild(meta);
			}
			if (Array.isArray(feedback.next_steps) && feedback.next_steps.length) {
				const section = createSection('Next steps');
				const list = el('ol', 'npcink-toolbox__step-list');
				feedback.next_steps.forEach((step) => {
					list.appendChild(el('li', '', step));
				});
				section.appendChild(list);
				result.appendChild(section);
			}
		}
		if (error && typeof error === 'object') {
			result.appendChild(createRawDetails(error, options.rawTitle || 'Core handoff error payload'));
		}
	}

	function renderErrorResult(form, error, fallback, options) {
		if (options && options.receiptContext) {
			renderCoreHandoffError(form, error, fallback, options);
			return;
		}
		const result = form.querySelector('.npcink-toolbox__result');
		if (!result) {
			return;
		}

		result.hidden = false;
		result.classList.remove('is-empty');
		clearNode(result);
		result.appendChild(el('div', 'npcink-toolbox__result-notice is-error', formatErrorMessage(error, fallback)));
		if (error && typeof error === 'object') {
			result.appendChild(createRawDetails(error, 'Error payload'));
		}
		maybeAttachReviewTally(form, result);
	}

	function renderCoreHandoffStatusError(statusNode, error, fallback, receiptContext, rawTitle) {
		if (!statusNode) {
			return;
		}
		statusNode.className = 'npcink-toolbox__result-notice is-error';
		clearNode(statusNode);
		statusNode.appendChild(el('strong', '', 'Core handoff failed'));
		statusNode.appendChild(el('span', '', formatErrorMessage(error, fallback || 'Could not submit the Core handoff.')));
		const receiptNode = renderCoreHandoffReceipt(coreHandoffReceipt(error, Object.assign({}, receiptContext || {}, {
			status: 'handoff_failed',
			operatorNextAction: 'review_adapter_core_error',
		})));
		if (receiptNode) {
			statusNode.appendChild(receiptNode);
		}
		if (error && typeof error === 'object') {
			statusNode.appendChild(createRawDetails(error, rawTitle || 'Core handoff error payload'));
		}
	}

	function extractOperatorFeedback(payload) {
		if (!payload || typeof payload !== 'object') {
			return null;
		}

		if (payload.operator_feedback && typeof payload.operator_feedback === 'object') {
			return payload.operator_feedback;
		}

		if (payload.data && payload.data.operator_feedback && typeof payload.data.operator_feedback === 'object') {
			return payload.data.operator_feedback;
		}

		return null;
	}

	function renderOperatorFeedback(form, payload) {
		const feedback = extractOperatorFeedback(payload);
		if (!feedback) {
			return false;
		}

		const result = renderShell(
			form,
			{ provider: 'toolbox' },
			'Operator feedback',
			feedback.message || 'The governed handoff needs operator revision before it can continue.'
		);
		if (!result) {
			return true;
		}

		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Status'), feedback.status ? formatLabel(feedback.status) : '');
		appendMeta(meta, t('Severity'), feedback.severity ? formatLabel(feedback.severity) : '');
		appendMeta(meta, t('Retry after revision'), feedback.can_retry_after_revision === true ? t('Yes') : t('No'));
		if (feedback.core_evidence && feedback.core_evidence.core_error_code) {
			appendSupportMeta(meta, t('Core code'), feedback.core_evidence.core_error_code);
		}
		if (feedback.core_evidence && feedback.core_evidence.proposal_id) {
			appendMeta(meta, t('Proposal'), feedback.core_evidence.proposal_id);
		}
		if (meta.childNodes.length) {
			result.appendChild(meta);
		}

		if (Array.isArray(feedback.reasons) && feedback.reasons.length) {
			const section = createSection('Reasons');
			const list = el('ul', 'npcink-toolbox__step-list');
			feedback.reasons.forEach((reason) => {
				list.appendChild(el('li', '', reason));
			});
			section.appendChild(list);
			result.appendChild(section);
		}

		if (Array.isArray(feedback.revision_fields) && feedback.revision_fields.length) {
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', t('Revise fields: ') + feedback.revision_fields.join(', ')));
		}

		if (Array.isArray(feedback.next_steps) && feedback.next_steps.length) {
			const section = createSection('Next steps');
			const list = el('ol', 'npcink-toolbox__step-list');
			feedback.next_steps.forEach((step) => {
				list.appendChild(el('li', '', step));
			});
			section.appendChild(list);
			result.appendChild(section);
		}

		result.appendChild(createRawDetails(payload, 'Feedback payload'));
		return true;
	}

	function renderSourceList(container, results) {
		if (!Array.isArray(results) || !results.length) {
			return;
		}

		const section = createSection('Sources');
		const list = el('div', 'npcink-toolbox__result-list');
		results.forEach((item) => {
			const row = el('article', 'npcink-toolbox__result-item');
			const title = el('h4', '', item.title || item.url || 'Source');
			row.appendChild(title);
			if (item.url) {
				row.appendChild(createLink(item.url, item.url));
			}
			if (item.content) {
				row.appendChild(el('p', '', truncate(item.content, 260)));
			}
			const meta = el('div', 'npcink-toolbox__result-meta');
			appendMeta(meta, t('Score'), item.score);
			if (meta.childNodes.length) {
				row.appendChild(meta);
			}
			list.appendChild(row);
		});
		section.appendChild(list);
		container.appendChild(section);
	}

	function renderImageList(container, images) {
		if (!Array.isArray(images) || !images.length) {
			return;
		}

		const section = createSection('Image-source candidates');
		const list = el('div', 'npcink-toolbox__image-list');
		images.forEach((image) => {
			const row = el('article', 'npcink-toolbox__image-item');
			const previewUrl = image.thumbnail_url || image.thumb_url || image.small_url || image.download_url || image.regular_url;
			if (previewUrl) {
				const preview = el('img', 'npcink-toolbox__image-thumb');
				preview.src = previewUrl;
				preview.alt = image.alt_description || image.description || '';
				preview.loading = 'lazy';
				row.appendChild(preview);
			}

			const body = el('div', 'npcink-toolbox__image-body');
			body.appendChild(el('h4', '', image.title || image.alt_description || image.description || image.id || 'Image candidate'));
			if (image.attribution) {
				body.appendChild(el('p', '', image.attribution));
			}
			const links = el('div', 'npcink-toolbox__result-actions');
			if (image.html_url) {
				links.appendChild(createLink(image.html_url, t('Open on ') + formatLabel(image.provider || 'source')));
			}
			if (image.photographer_url) {
				links.appendChild(createLink(image.photographer_url, 'Photographer'));
			}
			if (links.childNodes.length) {
				body.appendChild(links);
			}
			const meta = el('div', 'npcink-toolbox__result-meta');
			appendMeta(meta, t('Provider'), image.provider ? formatLabel(image.provider) : '');
			appendMeta(meta, t('ID'), image.id);
			appendMeta(meta, t('Suggested filename'), image.suggested_filename);
			appendMeta(meta, t('License review'), image.license_review_status ? formatLabel(image.license_review_status) : '');
			appendMeta(meta, t('Source type'), image.source_type ? formatLabel(image.source_type) : '');
			appendMeta(meta, t('Download tracking'), image.download_location ? 'Preserved' : '');
			appendMeta(meta, t('Photographer'), image.photographer);
			if (meta.childNodes.length) {
				body.appendChild(meta);
			}
			if (image.requires_human_license_review) {
				body.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'License or source review is required before Core approval.'));
			}
			if (image.download_location || image.suggested_filename || image.filename_basis) {
				const details = el('details', 'npcink-toolbox__result-details');
				details.appendChild(el('summary', '', 'Attribution metadata'));
				const pre = el('pre', 'npcink-toolbox__result-raw');
				pre.textContent = JSON.stringify({
					attribution: image.attribution || '',
					download_location: image.download_location || '',
					regular_url: image.regular_url || '',
					suggested_filename: image.suggested_filename || '',
					filename_basis: image.filename_basis || {},
				}, null, 2);
				details.appendChild(pre);
				body.appendChild(details);
			}
			row.appendChild(body);
			list.appendChild(row);
		});
		section.appendChild(list);
		container.appendChild(section);
	}

	function aiGenerationHandoff(payload) {
		if (!payload || typeof payload !== 'object') {
			return null;
		}
		if (payload.ai_generation_handoff && typeof payload.ai_generation_handoff === 'object') {
			return payload.ai_generation_handoff;
		}
		if (payload.handoff && payload.handoff.ai_generation_handoff && typeof payload.handoff.ai_generation_handoff === 'object') {
			return payload.handoff.ai_generation_handoff;
		}
		return null;
	}

	function defaultAiImagePrompt(payload, handoff) {
		const brief = payload && payload.visual_brief && typeof payload.visual_brief === 'object' ? payload.visual_brief : {};
		const plan = handoff && handoff.prompt_prefill_plan && typeof handoff.prompt_prefill_plan === 'object' ? handoff.prompt_prefill_plan : {};
		const fields = Array.isArray(plan.local_prompt_fields) ? plan.local_prompt_fields : [];
		const subject = brief.visual_intent || payload.optimized_query || payload.query || '';
		const style = brief.style || (fields.indexOf('style') >= 0 ? 'editorial, natural light, high quality' : '');
		const composition = brief.preferred_orientation ? 'Composition: ' + formatLabel(brief.preferred_orientation) + ' image suitable for a WordPress article.' : 'Composition: image suitable for a WordPress article.';
		const constraints = 'Avoid visible text, brand logos, watermarks, distorted hands or faces, and copyrighted characters.';
		return [
			'Create an original image for: ' + subject,
			composition,
			style ? 'Style: ' + style : '',
			constraints
		].filter(Boolean).join('\n');
	}

	function aiGenerationAspectRatio(payload, handoff) {
		const defaults = handoff && handoff.input_defaults && typeof handoff.input_defaults === 'object' ? handoff.input_defaults : {};
		const ratio = String(defaults.aspect_ratio || '').trim();
		if (ratio) {
			return ratio;
		}
		const brief = payload && payload.visual_brief && typeof payload.visual_brief === 'object' ? payload.visual_brief : {};
		if (brief.preferred_orientation === 'portrait') {
			return '3:4';
		}
		if (brief.preferred_orientation === 'squarish') {
			return '1:1';
		}
		return '16:9';
	}

	function appendAiGenerationResult(container, payload) {
		const existing = container.querySelector('[data-toolbox-ai-generation-result]');
		if (existing) {
			existing.remove();
		}

		const section = createSection('Host-generated image candidates');
		section.setAttribute('data-toolbox-ai-generation-result', 'true');
		const count = Array.isArray(payload.images) ? payload.images.length : 0;
		section.appendChild(el('div', count ? 'npcink-toolbox__result-notice is-ok' : 'npcink-toolbox__result-notice is-warning', count ? 'Cloud returned host-generated image candidates. Review the image and source status before adoption.' : 'Cloud did not return a usable image URL.'));
		if (!count && payload.message) {
			section.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', payload.message));
		}
		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Model'), payload.model_id || (payload.usage_summary && payload.usage_summary.model_id));
		appendSupportMeta(meta, t('Run'), payload.run_id);
		appendMeta(meta, t('Candidates'), count);
		if (payload.ai_generation && payload.ai_generation.aspect_ratio) {
			appendMeta(meta, t('Aspect ratio'), payload.ai_generation.aspect_ratio);
		}
		if (meta.childNodes.length) {
			section.appendChild(meta);
		}
		renderImageList(section, payload.images);
		section.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', 'Generated images are candidates only. Use editor image adoption and Core review before importing or inserting media.'));
		section.appendChild(createRawDetails(payload, 'Hosted image candidate payload'));
		container.appendChild(section);
	}

	function appendAiImageGenerationHandoff(form, container, payload) {
		const handoff = aiGenerationHandoff(payload);
		if (!handoff || handoff.trigger !== 'manual_user_action') {
			return;
		}

		const section = createSection('Hosted image candidate');
		section.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', 'Request a host-generated image only after reviewing the prompt. Cloud returns candidates; WordPress media writes stay local.'));
		const promptLabel = el('label', '');
		promptLabel.appendChild(el('span', '', 'Reviewed prompt'));
		const prompt = el('textarea', '');
		prompt.name = 'ai_generation_prompt';
		prompt.rows = 5;
		prompt.value = defaultAiImagePrompt(payload, handoff);
		promptLabel.appendChild(prompt);
		section.appendChild(promptLabel);

		const controls = el('div', 'npcink-toolbox__split');
		const ratioLabel = el('label', '');
		ratioLabel.appendChild(el('span', '', 'Aspect ratio'));
		const ratio = el('select', '');
		ratio.name = 'ai_generation_aspect_ratio';
		['16:9', '1:1', '4:3', '3:4', '9:16'].forEach((value) => {
			const option = el('option', '', value);
			option.value = value;
			if (value === aiGenerationAspectRatio(payload, handoff)) {
				option.selected = true;
			}
			ratio.appendChild(option);
		});
		ratioLabel.appendChild(ratio);
		controls.appendChild(ratioLabel);

		const countLabel = el('label', '');
		countLabel.appendChild(el('span', '', 'Count'));
		const count = el('input', '');
		count.type = 'number';
		count.min = '1';
		count.max = '4';
		count.step = '1';
		count.value = '1';
		countLabel.appendChild(count);
		controls.appendChild(countLabel);
		section.appendChild(controls);

		const actions = el('div', 'npcink-toolbox__result-actions');
		const button = el('button', 'button button-primary', 'Request hosted image');
		button.type = 'button';
		button.addEventListener('click', async () => {
			const reviewedPrompt = String(prompt.value || '').trim();
			if (!reviewedPrompt) {
				appendAiGenerationResult(container, { images: [], message: 'Prompt is required.' });
				return;
			}
			button.disabled = true;
			const originalText = button.textContent;
			button.textContent = t('Generating...');
			try {
				const response = await postJson(config.restUrl, 'ai/image-generation', {
					prompt: reviewedPrompt,
					aspect_ratio: ratio.value,
					resolution: handoff.input_defaults && handoff.input_defaults.resolution ? handoff.input_defaults.resolution : 'high',
					response_format: 'url',
					n: count.value,
					prompt_reviewed_by_operator: true,
					media_title: payload.query || payload.primary_query || '',
					media_description: payload.message || '',
					// Cache-buster for the sixty-second server coalescing window; non-empty only on this explicit admin re-request.
					refresh_variant: 'admin_' + Date.now(),
					handoff
				});
				appendAiGenerationResult(container, response);
			} catch (error) {
				appendAiGenerationResult(container, { images: [], message: formatErrorMessage(error, 'Hosted image candidate request failed.'), error });
			} finally {
				button.disabled = false;
				button.textContent = originalText;
			}
		});
		actions.appendChild(button);
		section.appendChild(actions);
		section.appendChild(createRawDetails(handoff, 'Hosted image candidate handoff'));
		container.appendChild(section);
	}

	function renderPointList(container, points) {
		if (!Array.isArray(points) || !points.length) {
			return;
		}

		const section = createSection('Vector matches');
		const list = el('div', 'npcink-toolbox__result-list');
		points.forEach((point, index) => {
			const row = el('article', 'npcink-toolbox__result-item');
			row.appendChild(el('h4', '', point.id ? 'Point ' + point.id : 'Match ' + (index + 1)));
			const meta = el('div', 'npcink-toolbox__result-meta');
			appendMeta(meta, t('Score'), point.score);
			appendMeta(meta, t('Version'), point.version);
			if (meta.childNodes.length) {
				row.appendChild(meta);
			}
			if (point.payload) {
				row.appendChild(createRawDetails(point.payload, 'Payload'));
			}
			list.appendChild(row);
		});
		section.appendChild(list);
		container.appendChild(section);
	}

	function siteKnowledgeProposalCandidate(handoff) {
		const proposalInput = handoff && handoff.proposal_input && typeof handoff.proposal_input === 'object' ? handoff.proposal_input : {};
		const evidenceRefs = Array.isArray(proposalInput.evidence_refs) ? proposalInput.evidence_refs : [];
		const blockedOutputs = Array.isArray(proposalInput.blocked_outputs) ? proposalInput.blocked_outputs : [];

		return {
			artifact_type: 'site_knowledge_core_proposal_candidate',
			version: 1,
			status: 'candidate_ready_for_operator_review',
			core_submission: 'not_submitted',
			approval_state: 'operator_review_required',
			agent_id: handoff.agent_id || '',
			agent_version: handoff.agent_version || '',
			workflow: handoff.workflow || proposalInput.workflow || '',
			cloud_output: handoff.cloud_output || proposalInput.cloud_output || '',
			intent: proposalInput.intent || handoff.workflow || '',
			local_next_action: handoff.local_next_action || proposalInput.local_next_action || '',
			write_posture: handoff.write_posture || 'suggestion_only',
			final_writes: handoff.final_writes || 'core_proposal_required',
			direct_wordpress_write: false,
			evidence_gate_status: handoff.evidence_gate_status || '',
			evidence_count: handoff.evidence_count || evidenceRefs.length,
			evidence_refs: evidenceRefs,
			blocked_outputs: blockedOutputs,
			next_steps: [
				'Review evidence and decide whether a local write plan is warranted.',
				'Create a specific Core proposal only after a human chooses the target WordPress action.',
				'Keep Core approval, preflight, audit, and final WordPress writes local.'
			]
		};
	}

	function appendSiteKnowledgeProposalCandidate(container, handoff) {
		const existing = container.querySelector('[data-toolbox-site-knowledge-candidate]');
		if (existing) {
			existing.remove();
		}

		const candidate = siteKnowledgeProposalCandidate(handoff);
		const section = createSection('Local Core proposal candidate');
		section.setAttribute('data-toolbox-site-knowledge-candidate', 'true');

		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Status'), formatLabel(candidate.status));
		appendMeta(meta, t('Core submission'), formatLabel(candidate.core_submission));
		appendMeta(meta, t('Approval'), formatLabel(candidate.approval_state));
		appendMeta(meta, t('Evidence'), candidate.evidence_count);
		section.appendChild(meta);
		section.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', 'Candidate prepared locally only. It has not been submitted to Core, approved, preflighted, or executed.'));

		if (config.coreAdminUrl) {
			const actions = el('div', 'npcink-toolbox__result-actions');
			actions.appendChild(createLink(config.coreAdminUrl, 'Open Core review'));
			section.appendChild(actions);
		}

		section.appendChild(createRawDetails(candidate, 'Local proposal candidate packet'));
		container.appendChild(section);
	}

	async function submitSiteKnowledgeReviewProposal(container, handoff, button) {
		const form = container.closest('form');
		if (!form) {
			return;
		}

		const originalText = button ? button.textContent : '';
		if (button) {
			button.disabled = true;
			button.textContent = t('Submitting Core review...');
		}

		try {
			if (!config.adapterRestUrl) {
				throw { message: t('Npcink Adapter REST URL is unavailable.') };
			}
			renderTextResult(form, t('Building Site Knowledge review plan...'), 'pending');
			const plan = await postJson(config.restUrl, 'flows/site-knowledge-review-plan', {
				proposal_input: handoff && handoff.proposal_input ? handoff.proposal_input : {},
				handoff: handoff || {},
			});
			const bridge = await postJson(config.adapterRestUrl, 'proposals/from-plan', {
				plan_ability_id: 'npcink-toolbox/build-site-knowledge-review-plan',
				plan,
				plan_input: {
					source: 'site_knowledge_agent_handoff',
					proposal_input: handoff && handoff.proposal_input ? handoff.proposal_input : {},
				},
				caller: {
					external_thread_id: 'toolbox-site-knowledge-review',
					source: 'toolbox_site_knowledge_agent',
				},
			});
			renderProposalCreated(form, proposalFromPlanResponse(bridge), {
				title: t('Site Knowledge review proposal submitted'),
				summary: t('Core created a blocked review proposal from Site Knowledge evidence. Human title and content input are required before approval, preflight, or execution can proceed.'),
				rawTitle: t('Core Site Knowledge review response'),
				receiptContext: {
					handoffType: 'site_knowledge_review_plan',
					sourceItemId: 'site_knowledge_agent_handoff',
					sourceLabel: t('Site Knowledge review evidence'),
					targetAbilityId: 'npcink-abilities-toolkit/create-draft',
				},
			});
		} catch (error) {
			renderErrorResult(form, error, t('Could not submit the Site Knowledge review proposal.'), {
				title: t('Site Knowledge Core handoff failed'),
				rawTitle: t('Site Knowledge Core handoff error payload'),
				receiptContext: {
					handoffType: 'site_knowledge_review_plan',
					sourceItemId: 'site_knowledge_agent_handoff',
					sourceLabel: t('Site Knowledge review evidence'),
					targetAbilityId: 'npcink-abilities-toolkit/create-draft',
				},
			});
		} finally {
			if (button) {
				button.disabled = false;
				button.textContent = originalText;
			}
		}
	}

	function renderHandoff(container, handoff) {
		if (!handoff || typeof handoff !== 'object') {
			return;
		}

		const section = createSection('Governed handoff');
		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Write posture'), handoff.write_posture || 'suggestion_only');
		appendMeta(meta, t('Final write path'), handoff.final_write_path || 'Core proposal required');
		appendMeta(meta, t('Handoff type'), handoff.handoff_type ? formatLabel(handoff.handoff_type) : '');
		appendMeta(meta, t('Agent'), handoff.agent_id ? formatLabel(handoff.agent_id) : '');
		appendMeta(meta, t('Workflow'), handoff.workflow ? formatLabel(handoff.workflow) : '');
		appendMeta(meta, t('Cloud output'), handoff.cloud_output ? formatLabel(handoff.cloud_output) : '');
		appendMeta(meta, t('Evidence'), handoff.evidence_count);
		appendMeta(meta, t('Approval'), handoff.requires_local_approval === true ? 'Local Core required' : '');
		section.appendChild(meta);

		if (Array.isArray(handoff.next_steps) && handoff.next_steps.length) {
			const list = el('ol', 'npcink-toolbox__step-list');
			handoff.next_steps.forEach((step) => {
				list.appendChild(el('li', '', step));
			});
			section.appendChild(list);
		}
		if (handoff.local_next_action) {
			section.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', 'Next local action: ' + formatLabel(handoff.local_next_action)));
		}
		if (handoff.handoff_type === 'proposal_input') {
			section.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', 'Proposal candidate only. Review evidence, then use Core governance for approval, preflight, audit, and final WordPress writes.'));
			const actions = el('div', 'npcink-toolbox__result-actions');
			const button = el('button', 'button', 'Prepare local proposal candidate');
			button.type = 'button';
			button.setAttribute('data-toolbox-site-knowledge-proposal-candidate', 'true');
			button.addEventListener('click', () => appendSiteKnowledgeProposalCandidate(container, handoff));
			actions.appendChild(button);
			const submitButton = el('button', 'button button-primary', 'Submit Core review proposal');
			submitButton.type = 'button';
			submitButton.setAttribute('data-toolbox-site-knowledge-review-submit', 'true');
			submitButton.addEventListener('click', () => submitSiteKnowledgeReviewProposal(container, handoff, submitButton));
			actions.appendChild(submitButton);
			if (config.coreAdminUrl) {
				actions.appendChild(createLink(config.coreAdminUrl, 'Open Core review'));
			}
			section.appendChild(actions);
		}
		if (handoff.proposal_input && typeof handoff.proposal_input === 'object' && Object.keys(handoff.proposal_input).length) {
			const proposalInput = handoff.proposal_input;
			const evidenceRefs = Array.isArray(proposalInput.evidence_refs) ? proposalInput.evidence_refs : [];
			if (evidenceRefs.length) {
				const refs = el('div', 'npcink-toolbox__result-list');
				evidenceRefs.slice(0, 5).forEach((ref, index) => {
					const row = el('article', 'npcink-toolbox__result-item');
					row.appendChild(el('h4', '', ref.title || 'Evidence ' + (index + 1)));
					if (ref.url) {
						row.appendChild(createLink(ref.url, ref.url));
					}
					const refMeta = el('div', 'npcink-toolbox__result-meta');
					appendMeta(refMeta, t('Source'), ref.source_type ? formatLabel(ref.source_type) : '');
					appendMeta(refMeta, t('Post'), ref.post_id);
					appendMeta(refMeta, t('Score'), ref.score);
					appendMeta(refMeta, t('Use'), ref.suggested_use ? formatLabel(ref.suggested_use) : '');
					row.appendChild(refMeta);
					refs.appendChild(row);
				});
				section.appendChild(refs);
			}
			section.appendChild(createRawDetails(proposalInput, 'Agent proposal input'));
		}
		container.appendChild(section);
	}

	function renderArtifactSummary(container, title, artifact) {
		if (!artifact || typeof artifact !== 'object') {
			return;
		}

		const section = createSection(title);
		const meta = el('div', 'npcink-toolbox__result-meta');
		Object.keys(artifact).slice(0, 4).forEach((key) => {
			const value = artifact[key];
			if (Array.isArray(value)) {
				appendMeta(meta, formatLabel(key), value.length + ' item' + (value.length === 1 ? '' : 's'));
			} else if (value && typeof value === 'object') {
				appendMeta(meta, formatLabel(key), 'Included');
			} else {
				appendMeta(meta, formatLabel(key), truncate(value, 80));
			}
		});
		if (meta.childNodes.length) {
			section.appendChild(meta);
		}
		section.appendChild(createRawDetails(artifact, title + ' payload'));
		container.appendChild(section);
	}

	function renderImageSourceCandidates(form, payload, title) {
		const count = Array.isArray(payload.images) ? payload.images.length : 0;
		const result = renderShell(
			form,
			payload,
			title || 'Image-source candidates',
			count
				? String(count) + t(' candidates returned from Cloud-managed image-source runtime. Review license evidence before adoption.')
				: 'No image-source candidates were returned.'
		);
		if (!result) {
			return;
		}

		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Cloud runtime'), payload.cloud_runtime || 'npcink_cloud_addon');
		appendMeta(meta, t('Provider mode'), payload.provider_mode ? formatLabel(payload.provider_mode) : '');
		appendMeta(meta, t('Resolved provider'), payload.resolved_provider ? formatLabel(payload.resolved_provider) : '');
		appendMeta(meta, t('Candidate contract'), payload.candidate_contract_version);
		if (Array.isArray(payload.active_sources) && payload.active_sources.length) {
			appendMeta(
				meta,
				'Active sources',
				payload.active_sources.map((source) => {
					const provider = source && source.provider ? formatLabel(source.provider) : 'Cloud';
					const countValue = source && source.count !== undefined ? ' (' + source.count + ')' : '';
					return provider + countValue;
				}).join(', ')
			);
		}
		if (meta.childNodes.length) {
			result.appendChild(meta);
		}

		result.appendChild(el('div', 'npcink-toolbox__result-notice is-ok', 'Cloud returned image candidates only. Media import still requires editor image adoption and Core approval.'));
		renderImageList(result, payload.images);
		appendAiImageGenerationHandoff(form, result, payload);
		if (payload.raw) {
			result.appendChild(createRawDetails(payload.raw, 'Provider raw response'));
		}
		result.appendChild(createRawDetails(payload, 'Complete payload'));
	}

	function renderUnsplash(form, payload, title) {
		renderImageSourceCandidates(form, payload, title);
	}

	function renderQdrant(form, payload) {
		const count = Array.isArray(payload.points) ? payload.points.length : 0;
		const result = renderShell(
			form,
			payload,
			'Vector search',
			count
				? count + ' vector matches returned from the configured collection.'
				: 'No vector matches were returned.'
		);
		if (!result) {
			return;
		}

		renderPointList(result, payload.points);
		if (payload.raw) {
			result.appendChild(createRawDetails(payload.raw, 'Provider raw response'));
		}
		result.appendChild(createRawDetails(payload, 'Complete payload'));
	}

	function renderSiteKnowledgeStatusNode(container, payload) {
		const coverage = payload && payload.coverage && typeof payload.coverage === 'object' ? payload.coverage : {};
		const quota = coverage.quota && typeof coverage.quota === 'object' ? coverage.quota : {};
		const progress = payload && payload.progress && typeof payload.progress === 'object' ? payload.progress : {};
		const activeRun = payload && payload.active_run && typeof payload.active_run === 'object' ? payload.active_run : {};
		clearNode(container);

		const status = String(payload && payload.status ? payload.status : 'unknown');
		const noticeKind = status === 'ready' ? 'ok' : (status === 'failed' ? 'error' : 'pending');
		container.appendChild(el('div', 'npcink-toolbox__result-notice is-' + noticeKind, t('Status: ') + localizedLabel(status)));
		if (siteKnowledgeStatusStillActive(payload)) {
			container.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', siteKnowledgeActiveStatusMessage(payload)));
		}
		if (progress.message) {
			container.appendChild(el('div', 'npcink-toolbox__result-notice is-' + noticeKind, siteKnowledgeProgressMessage(progress.message)));
		}

		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Stage'), progress.stage ? localizedLabel(progress.stage) : '');
		appendMeta(meta, t('Progress'), typeof progress.percent === 'number' ? progress.percent + '%' : '');
		appendMeta(
			meta,
			'Processed',
			typeof progress.total_documents === 'number' && progress.total_documents > 0
				? String(progress.processed_documents || 0) + ' / ' + String(progress.total_documents)
				: ''
		);
		appendMeta(meta, t('Indexed posts'), coverage.indexed_posts);
		appendMeta(meta, t('Indexed chunks'), coverage.indexed_chunks);
		appendMeta(meta, t('Truncated documents'), coverage.truncated_documents);
		appendMeta(meta, t('Failures'), progress.failed_documents);
		appendMeta(meta, t('Skipped'), progress.skipped_documents);
		appendMeta(meta, t('Quota skipped'), progress.skipped_due_to_quota || quota.skipped_due_to_quota);
		appendMeta(meta, t('Last sync'), formatDateTime(coverage.last_sync_at));
		appendSupportMeta(meta, t('Active run'), activeRun.run_id);
		appendMeta(meta, t('Comments'), coverage.comments_enabled === true ? 'Enabled in Cloud' : 'Disabled in Cloud');
		appendMeta(meta, t('Cloud quota'), quota.status ? localizedLabel(quota.status) : '');
		appendMeta(
			meta,
			'Indexed documents quota',
			quota.max_indexed_documents_per_site
				? String(quota.indexed_documents || coverage.indexed_posts || 0) + ' / ' + String(quota.max_indexed_documents_per_site)
				: ''
		);
		appendMeta(
			meta,
			'Indexed chunks quota',
			quota.max_indexed_chunks_per_site
				? String(quota.indexed_chunks || coverage.indexed_chunks || 0) + ' / ' + String(quota.max_indexed_chunks_per_site)
				: ''
		);
		appendMeta(
			meta,
			'Run batch cap',
			quota.max_sync_documents_per_run
				? String(quota.max_sync_documents_per_run) + ' ' + t('documents') + ' / ' + String(quota.max_sync_chunks_per_run || 0) + ' ' + t('chunks')
				: ''
		);
		if (meta.childNodes.length) {
			container.appendChild(meta);
		}
		renderSiteKnowledgeArticleIndexStatuses(container, payload && Array.isArray(payload.article_index_statuses) ? payload.article_index_statuses : []);

		if (coverage.post_type_coverage || coverage.source_type_coverage) {
			const details = el('details', 'npcink-toolbox__result-details');
			details.appendChild(el('summary', '', 'Coverage detail'));
			const pre = el('pre', 'npcink-toolbox__result-raw');
			pre.textContent = JSON.stringify({
				post_type_coverage: coverage.post_type_coverage || {},
				source_type_coverage: coverage.source_type_coverage || {},
				has_stale_content: coverage.has_stale_content === true,
			}, null, 2);
			details.appendChild(pre);
			container.appendChild(details);
		}

		renderSiteKnowledgeChangeBridge(container, siteKnowledgeChangeBridgePayload(payload));
		renderSiteKnowledgeCloudBoundary(container, siteKnowledgeCloudBoundaryPayload(payload));
	}

	function renderSiteKnowledgeArticleIndexStatuses(container, statuses) {
		if (!Array.isArray(statuses) || !statuses.length) {
			return;
		}

		const notIndexed = statuses.filter((item) => item && item.status === 'not_indexed');
		const summary = el('div', 'npcink-toolbox__result-notice ' + (notIndexed.length ? 'is-warning' : 'is-ok'));
		summary.textContent = t('文章索引覆盖：已索引 %s 篇，未索引 %s 篇。')
			.replace('%s', String(statuses.length - notIndexed.length))
			.replace('%s', String(notIndexed.length));
		container.appendChild(summary);

		const details = el('details', 'npcink-toolbox__result-details');
		details.appendChild(el('summary', '', t('View article index status')));
		const list = el('div', 'npcink-toolbox__result-meta');
		const visible = [...notIndexed, ...statuses.filter((item) => item && item.status !== 'not_indexed')].slice(0, 50);
		visible.forEach((item) => {
			const title = item && item.title ? item.title : t('未命名文章');
			const state = item && item.status === 'indexed' ? t('已索引') : t('未索引');
			const value = item && item.url ? title + ' · ' + state : state;
			appendMeta(list, item && item.post_id ? '#' + String(item.post_id) : t('文章'), value);
		});
		if (statuses.length > visible.length) {
			list.appendChild(el('small', 'description', t('Only the first 50 entries are shown; unindexed articles come first.')));
		}
		details.appendChild(list);
		container.appendChild(details);
	}

	function siteKnowledgeProgressMessage(message) {
		const text = String(message || '').trim();
		if (!text) {
			return '';
		}
		if (text.toLowerCase().indexOf('no longer in the local delivery buffer') >= 0) {
			const countMatch = text.match(/^(\d+)\s+change notifications/i);
			const count = countMatch ? countMatch[1] : '';
			return count
				? t('%s 条变更记录已不在本地投递缓冲区，建议刷新公开内容以重新核对。').replace('%s', count)
				: t('部分变更记录已不在本地投递缓冲区，建议刷新公开内容以重新核对。');
		}
		return t(text);
	}

	function siteKnowledgeChangeBridgePayload(payload) {
		if (payload && payload.change_bridge && typeof payload.change_bridge === 'object') {
			return payload.change_bridge;
		}
		return payload && payload.auto_sync && typeof payload.auto_sync === 'object' ? payload.auto_sync : {};
	}

	function siteKnowledgeCloudBoundaryPayload(payload) {
		if (payload && payload.site_knowledge_cloud_boundary && typeof payload.site_knowledge_cloud_boundary === 'object') {
			return payload.site_knowledge_cloud_boundary;
		}

		const bridge = siteKnowledgeChangeBridgePayload(payload);
		if (bridge.site_knowledge_cloud_boundary && typeof bridge.site_knowledge_cloud_boundary === 'object') {
			return bridge.site_knowledge_cloud_boundary;
		}
		if (
			(bridge.ownership && typeof bridge.ownership === 'object') ||
			(bridge.truth_boundaries && typeof bridge.truth_boundaries === 'object')
		) {
			return {
				contract_version: bridge.contract_version || 'site_knowledge_status.v1',
				ownership: bridge.ownership || {},
				truth_boundaries: bridge.truth_boundaries || {},
			};
		}

		return {};
	}

	function renderSiteKnowledgeCloudBoundary(container, boundary) {
		const ownership = boundary && boundary.ownership && typeof boundary.ownership === 'object' ? boundary.ownership : {};
		const truth = boundary && boundary.truth_boundaries && typeof boundary.truth_boundaries === 'object' ? boundary.truth_boundaries : {};
		if (!Object.keys(ownership).length && !Object.keys(truth).length) {
			return;
		}

		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Cloud boundary truth'), boundary.contract_version || 'site_knowledge_status.v1');
		appendMeta(meta, t('Source content owner'), formatSiteKnowledgeOwner(ownership.source_content_owner));
		appendMeta(meta, t('Delivery bridge owner'), formatSiteKnowledgeOwner(ownership.delivery_bridge_owner));
		appendMeta(meta, t('Index execution owner'), formatSiteKnowledgeOwner(ownership.index_execution_owner));
		appendMeta(meta, t('Index lifecycle owner'), formatSiteKnowledgeOwner(ownership.index_lifecycle_owner));
		appendMeta(meta, t('Freshness policy owner'), formatSiteKnowledgeOwner(ownership.freshness_policy_owner));
		appendMeta(meta, t('Diagnostics detail owner'), formatSiteKnowledgeOwner(ownership.diagnostics_detail_owner));
		appendMeta(meta, t('Vector storage owner'), formatSiteKnowledgeOwner(ownership.vector_storage_owner));
		appendMeta(meta, t('Embedding execution owner'), formatSiteKnowledgeOwner(ownership.embedding_execution_owner));
		appendMeta(meta, t('Approval owner'), formatSiteKnowledgeOwner(ownership.approval_owner));
		appendMeta(meta, t('Final write owner'), formatSiteKnowledgeOwner(ownership.final_write_owner || ownership.wordpress_write_owner));
		appendMeta(meta, t('Cloud is index truth'), truth.cloud_is_index_truth === true ? t('Yes') : t('No'));
		appendMeta(meta, t('Cloud is freshness truth'), truth.cloud_is_freshness_truth === true ? t('Yes') : t('No'));
		appendMeta(meta, t('Cloud is diagnostics truth'), truth.cloud_is_diagnostics_truth === true ? t('Yes') : t('No'));
		appendMeta(meta, t('Cloud is WordPress control plane'), truth.cloud_is_wordpress_control_plane === true ? t('Yes') : t('No'));
		appendMeta(meta, t('Cloud creates WordPress writes'), truth.cloud_creates_wordpress_writes === true ? t('Yes') : t('No'));
		appendMeta(meta, t('Cloud owns ability registry'), truth.cloud_owns_ability_registry === true ? t('Yes') : t('No'));
		appendMeta(meta, t('Cloud owns workflow registry'), truth.cloud_owns_workflow_registry === true ? t('Yes') : t('No'));
		if (meta.childNodes.length) {
			container.appendChild(meta);
		}
	}

	function renderSiteKnowledgeChangeBridge(container, health) {
		const status = String(health.status || 'idle');
		const bufferCount = Number(health.buffer_count || health.queue_count || 0);
		const notice = siteKnowledgeChangeBridgeNotice(health, status, bufferCount);
		container.appendChild(el('div', notice.kind ? 'npcink-toolbox__result-notice is-' + notice.kind : 'npcink-toolbox__result-notice', notice.message));

		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Change bridge'), localizedLabel(status));
		appendMeta(meta, t('Bridge owner'), formatLabel(health.owner || 'cloud_addon'));
		appendMeta(meta, t('Bridge state'), siteKnowledgeChangeBridgeMeaning(health, status, bufferCount));
		appendMeta(meta, t('Buffered changes'), bufferCount);
		appendMeta(meta, t('Next flush'), formatDateTime(health.next_flush_at || health.next_queue_run_at));
		appendMeta(meta, t('Daily check'), formatDateTime(health.next_reconcile_at));
		appendMeta(meta, t('WP-Cron disabled'), health.wp_cron_disabled === true ? t('Yes') : t('No'));
		appendMeta(meta, t('Batch size'), health.batch_size);
		appendMeta(meta, t('Last delivery'), formatDateTime(health.last_delivery_at || health.last_delivered_at));
		appendMeta(meta, t('Last success'), formatDateTime(health.last_success_at));
		appendSupportMeta(meta, t('Last error'), health.last_error_code);
		if (meta.childNodes.length) {
			container.appendChild(meta);
		}

		if (health.cron_command || health.wp_cli_command) {
			const details = el('details', 'npcink-toolbox__result-details');
			details.appendChild(el('summary', '', siteKnowledgeChangeBridgeCronSummary(health, status, bufferCount)));
			if (health.cron_command) {
				details.appendChild(el('p', 'description', 'Use this when your host supports URL-based scheduled tasks.'));
				const curl = el('pre', 'npcink-toolbox__result-raw');
				curl.textContent = String(health.cron_command);
				details.appendChild(curl);
			}
			if (health.wp_cli_command) {
				details.appendChild(el('p', 'description', 'Use this when your server supports WP-CLI.'));
				const cli = el('pre', 'npcink-toolbox__result-raw');
				cli.textContent = String(health.wp_cli_command);
				details.appendChild(cli);
			}
			container.appendChild(details);
		}
	}

	function siteKnowledgeChangeBridgeNotice(health, status, bufferCount) {
		if (status === 'disabled') {
			return {
				kind: 'warning',
				message: siteKnowledgeBridgeMessage(health.message || 'Cloud Addon change bridge is disabled until Cloud settings are verified.'),
			};
		}
		if (status === 'delayed' || health.wp_cron_disabled === true || siteKnowledgeChangeBridgeDue(health, bufferCount)) {
			return {
				kind: 'warning',
				message: 'Cloud Addon has buffered Site Knowledge changes that are due for WP-Cron. If this stays buffered, run WP-Cron or configure the server cron command below.',
			};
		}
		if (bufferCount > 0) {
			return {
				kind: '',
				message: 'Cloud Addon is waiting for the debounce window. The current index remains usable; buffered changes will refresh on the next WP-Cron run.',
			};
		}
		return {
			kind: 'ok',
			message: 'Cloud Addon change bridge is idle. No public-content changes are waiting.',
		};
	}

	function siteKnowledgeBridgeMessage(message) {
		const text = String(message || '').trim();
		if (text.toLowerCase().indexOf('no longer in the local delivery buffer') >= 0) {
			const countMatch = text.match(/^(\d+)\s+change notifications/i);
			const count = countMatch ? countMatch[1] : '';
			return count
				? t('%s 条变更记录已不在本地投递缓冲区，建议刷新公开内容以重新核对。').replace('%s', count)
				: t('部分变更记录已不在本地投递缓冲区，建议刷新公开内容以重新核对。');
		}
		return t(text);
	}

	function siteKnowledgeChangeBridgeMeaning(health, status, bufferCount) {
		if (status === 'disabled') {
			return 'Disabled until Cloud Addon is installed and verified';
		}
		if (bufferCount <= 0) {
			return 'No buffered changes';
		}
		if (status === 'delayed' || health.wp_cron_disabled === true || siteKnowledgeChangeBridgeDue(health, bufferCount)) {
			return 'Buffered changes are due for WP-Cron';
		}
		return 'Buffered changes waiting for the next WP-Cron run';
	}

	function siteKnowledgeChangeBridgeCronSummary(health, status, bufferCount) {
		if (status === 'delayed' || health.wp_cron_disabled === true || siteKnowledgeChangeBridgeDue(health, bufferCount)) {
			return 'Server cron action';
		}
		return 'Server cron suggestion';
	}

	function siteKnowledgeChangeBridgeDue(health, bufferCount) {
		const nextValue = health.next_flush_at || health.next_queue_run_at;
		if (bufferCount <= 0 || !nextValue) {
			return false;
		}
		const nextRun = Date.parse(String(nextValue));
		return Number.isFinite(nextRun) && nextRun <= Date.now();
	}

	function renderSiteKnowledgeStatus(form, payload) {
		const result = renderShell(
			form,
			payload,
			'Site knowledge status',
			'Cloud-managed coverage summary for this WordPress site.'
		);
		if (!result) {
			return;
		}

		const panel = el('div', 'npcink-toolbox__knowledge-summary');
		renderSiteKnowledgeStatusNode(panel, payload);
		result.appendChild(panel);
		result.appendChild(createRawDetails(payload, 'Status payload'));
	}

	function renderSiteKnowledgeSync(form, payload) {
		const sync = payload && payload.sync && typeof payload.sync === 'object' ? payload.sync : {};
		const result = renderShell(
			form,
			payload,
			'Site knowledge sync',
			payload.status === 'queued'
				? 'Cloud accepted the index refresh. Toolbox is watching status; search results may remain stale until the index is ready.'
				: 'Cloud returned a site knowledge sync response.'
		);
		if (!result) {
			return;
		}

		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Status'), payload.status ? formatLabel(payload.status) : '');
		appendSupportMeta(meta, t('Run'), payload.run_id);
		appendMeta(meta, t('Action'), sync.sync_mode ? 'Index refresh' : '');
		appendMeta(meta, t('Accepted documents'), sync.accepted_documents);
		appendMeta(meta, t('Indexed documents'), sync.indexed_documents);
		appendMeta(meta, t('Indexed chunks'), sync.indexed_chunks);
		appendMeta(meta, t('Truncated documents'), sync.truncated_documents);
		appendMeta(meta, t('Failed documents'), sync.failed_documents);
		result.appendChild(meta);
		if (payload.message) {
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', payload.message));
		}
		renderHandoff(result, payload.handoff);
		result.appendChild(createRawDetails(payload, 'Sync payload'));
	}

	function renderSiteKnowledgeResults(form, payload) {
		const results = Array.isArray(payload.results) ? payload.results : [];
		const exactResults = results.filter((item) => item && item.exact_query_match === true);
		const visibleResults = exactResults.length ? exactResults : results;
		const hiddenSemanticCount = exactResults.length ? Math.max(0, results.length - exactResults.length) : 0;
		const queryInput = form ? form.querySelector('[name="query"]') : null;
		const query = queryInput ? queryInput.value : '';
		const result = renderShell(
			form,
			payload,
			'Site knowledge search',
			visibleResults.length
				? visibleResults.length + ' site knowledge results returned for review.'
				: 'No indexed site knowledge results were returned.'
		);
		if (!result) {
			return;
		}

		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Intent'), payload.intent ? formatLabel(payload.intent) : '');
		appendMeta(meta, t('Status'), payload.status ? formatLabel(payload.status) : '');
		if (payload.evidence_gate && typeof payload.evidence_gate === 'object') {
			appendMeta(meta, t('Evidence'), payload.evidence_gate.status ? formatLabel(payload.evidence_gate.status) : '');
		}
		if (payload.rerank && typeof payload.rerank === 'object') {
			appendMeta(meta, t('Rerank'), payload.rerank.status ? formatLabel(payload.rerank.status) : '');
			appendMeta(meta, t('Rerank provider'), payload.rerank.provider ? formatLabel(payload.rerank.provider) : '');
			appendMeta(meta, t('Rerank model'), payload.rerank.model);
			appendMeta(meta, t('Rerank candidates'), payload.rerank.candidate_count);
			appendMeta(meta, t('Reranked'), payload.rerank.reranked_count);
			appendMeta(meta, t('Rerank fallback'), payload.rerank.fallback ? formatLabel(payload.rerank.fallback) : '');
		}
		result.appendChild(meta);
		if (payload.rerank && typeof payload.rerank === 'object' && payload.rerank.status === 'failed') {
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', 'Cloud rerank failed; vector order was used as the fallback.'));
		}
		if (hiddenSemanticCount > 0) {
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', String(hiddenSemanticCount) + (hiddenSemanticCount === 1 ? t(' semantic-only result hidden because exact query matches were found. Expand Search payload to inspect them.') : t(' semantic-only results hidden because exact query matches were found. Expand Search payload to inspect them.'))));
		}
		renderHandoff(result, payload.handoff || payload.agent_handoff);

		if (visibleResults.length) {
			const section = createSection('Results');
			const list = el('div', 'npcink-toolbox__result-list');
			visibleResults.forEach((item) => {
				const row = el('article', 'npcink-toolbox__result-item');
				row.appendChild(el('h4', '', item.title || 'Indexed source'));
				if (item.url) {
					row.appendChild(createLink(item.url, item.url));
				}
				const context = item.match_context || item.chunk || '';
				const contextNode = el('p', '');
				appendHighlightedText(contextNode, truncate(context, 420), item.exact_query_match ? query : '');
				row.appendChild(contextNode);
				const rowMeta = el('div', 'npcink-toolbox__result-meta');
				appendMeta(rowMeta, t('Score'), item.score);
				appendMeta(rowMeta, t('Match'), item.match_type ? formatLabel(item.match_type) : '');
				appendMeta(rowMeta, t('Exact hits'), item.match_count);
				appendMeta(rowMeta, t('Source'), item.source_type ? formatLabel(item.source_type) : '');
				appendMeta(rowMeta, t('Use'), item.suggested_use ? formatLabel(item.suggested_use) : '');
				appendMeta(rowMeta, t('Post'), item.post_id);
				row.appendChild(rowMeta);
				list.appendChild(row);
			});
			section.appendChild(list);
			result.appendChild(section);
		}
		result.appendChild(createRawDetails(payload, 'Search payload'));
	}

	function renderWebSearchResults(form, payload) {
		const results = Array.isArray(payload.results) ? payload.results : [];
		const shellPayload = Object.assign({}, payload, { provider_label: 'cloud_web_search' });
		const result = renderShell(
			form,
			shellPayload,
			'Cloud web search',
			results.length
				? results.length + ' external search results returned from Cloud.'
				: 'Cloud search completed without usable external results.'
		);
		if (!result) {
			return;
		}

		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Status'), payload.status ? formatLabel(payload.status) : '');
		appendMeta(meta, t('Intent'), payload.intent ? formatLabel(payload.intent) : '');
		appendMeta(meta, t('Cloud provider mode'), payload.provider_mode ? formatLabel(payload.provider_mode) : 'Cloud Managed');
		appendMeta(meta, t('Actual channel'), payload.provider ? formatLabel(payload.provider) : '');
		appendMeta(meta, t('Provider calls'), payload.provider_call_count);
		appendSupportMeta(meta, t('Run'), payload.run_id);
		if (payload.usage_summary && typeof payload.usage_summary === 'object') {
			appendMeta(meta, t('Failure'), payload.usage_summary.failure_reason ? formatLabel(payload.usage_summary.failure_reason) : '');
		}
		if (payload.evidence_gate && typeof payload.evidence_gate === 'object') {
			appendMeta(meta, t('Evidence'), payload.evidence_gate.status ? formatLabel(payload.evidence_gate.status) : '');
			appendMeta(meta, t('Sources'), payload.evidence_gate.source_count);
		}
		if (payload.evidence_pack && typeof payload.evidence_pack === 'object') {
			appendMeta(meta, t('Pack'), payload.evidence_pack.pack_type ? formatLabel(payload.evidence_pack.pack_type) : '');
			appendMeta(meta, t('Pack contract'), payload.evidence_pack.contract_version || payload.output_contract || 'search_evidence_pack.v1');
			appendMeta(meta, t('Source priority'), payload.source_priority || payload.evidence_pack.source_priority ? formatLabel(payload.source_priority || payload.evidence_pack.source_priority) : '');
		}
		if (meta.childNodes.length) {
			result.appendChild(meta);
		}

		if (payload.evidence_pack && typeof payload.evidence_pack === 'object' && payload.evidence_pack.guidance) {
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', String(payload.evidence_pack.guidance)));
		}

		if (results.length) {
			const section = createSection('Results');
			const list = el('div', 'npcink-toolbox__result-list');
			results.forEach((item) => {
				const row = el('article', 'npcink-toolbox__result-item');
				row.appendChild(el('h4', '', item.title || item.url || 'Search result'));
				if (item.url) {
					row.appendChild(createLink(item.url, item.url));
				}
				row.appendChild(el('p', '', truncate(item.snippet || '', 360)));
				const rowMeta = el('div', 'npcink-toolbox__result-meta');
				appendMeta(rowMeta, t('Score'), item.score);
				appendMeta(rowMeta, t('Source'), item.source ? formatLabel(item.source) : '');
				appendMeta(rowMeta, t('Write posture'), item.write_posture ? formatLabel(item.write_posture) : '');
				row.appendChild(rowMeta);
				list.appendChild(row);
			});
			section.appendChild(list);
			result.appendChild(section);
		}

		renderHandoff(result, payload.handoff);
		result.appendChild(createRawDetails(payload, 'Search payload'));
	}

	function renderWebSearchDiagnostics(form, payload) {
		const search = payload.workflow_search && typeof payload.workflow_search === 'object' ? payload.workflow_search : {};
		const result = renderShell(
			form,
			payload,
			'Workflow search diagnostic',
			payload.search_triggered === true
				? 'The selected Toolbox workflow attached Cloud web search evidence.'
				: 'The selected Toolbox workflow did not attach usable Cloud web search evidence.'
		);
		if (!result) {
			return;
		}

		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Scenario'), payload.scenario ? formatLabel(payload.scenario) : '');
		appendMeta(meta, t('Triggered'), payload.search_triggered === true ? t('Yes') : t('No'));
		appendMeta(meta, t('Status'), payload.status ? formatLabel(payload.status) : '');
		appendMeta(meta, t('Workflow'), payload.workflow_artifact_type ? formatLabel(payload.workflow_artifact_type) : '');
		appendMeta(meta, t('Provider'), payload.cloud_provider ? formatLabel(payload.cloud_provider) : '');
		appendMeta(meta, t('Provider calls'), payload.provider_call_count);
		appendMeta(meta, t('Results'), payload.result_count);
		appendMeta(meta, t('Sources'), payload.source_count);
		appendSupportMeta(meta, t('Error code'), payload.error_code ? formatLabel(payload.error_code) : '');
		if (payload.usage_summary && typeof payload.usage_summary === 'object') {
			appendMeta(meta, t('Evidence'), payload.usage_summary.evidence_status ? formatLabel(payload.usage_summary.evidence_status) : '');
		}
		result.appendChild(meta);

		if (payload.search_triggered !== true) {
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'Npcink Cloud is temporarily unavailable. Try again in a few minutes.'));
		}

		if (Array.isArray(search.sources) && search.sources.length) {
			const section = createSection('Attached sources');
			const list = el('div', 'npcink-toolbox__result-list');
			search.sources.forEach((item) => {
				const row = el('article', 'npcink-toolbox__result-item');
				row.appendChild(el('h4', '', item.title || item.url || 'Attached source'));
				if (item.url) {
					row.appendChild(createLink(item.url, item.url));
				}
				row.appendChild(el('p', '', truncate(item.summary || item.snippet || '', 280)));
				const rowMeta = el('div', 'npcink-toolbox__result-meta');
				appendMeta(rowMeta, t('Source'), item.source_type ? formatLabel(item.source_type) : item.source ? formatLabel(item.source) : '');
				appendMeta(rowMeta, t('Status'), item.verification_status ? formatLabel(item.verification_status) : '');
				row.appendChild(rowMeta);
				list.appendChild(row);
			});
			section.appendChild(list);
			result.appendChild(section);
		}

		renderHandoff(result, payload.handoff);
		result.appendChild(createRawDetails(payload, 'Diagnostic payload'));
	}

	function renderArticleBrief(form, payload) {
		const result = renderShell(
			form,
			payload,
			'Article planning bundle',
			'Fallback planning bundle only. Review sources, candidates, and handoff notes before creating a Core proposal.'
		);
		if (!result) {
			return;
		}

		if (payload.research && payload.research.error) {
			const notice = el('div', 'npcink-toolbox__result-notice is-warning', payload.research.error);
			notice.appendChild(createLink(
				toolboxAdminUrl({
					page: 'npcink-cloud-addon',
					toolbox_tab: null,
					toolbox_tool: null,
				}),
				'Open Cloud Addon diagnostics'
			));
			result.appendChild(notice);
		} else if (payload.research) {
			const section = createSection('External search');
			section.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', 'Live Cloud web search diagnostics belong in Cloud Addon. Use this bundle for combined fallback planning and handoff context.'));
			section.appendChild(createLink(
				toolboxAdminUrl({
					page: 'npcink-cloud-addon',
					toolbox_tab: null,
					toolbox_tool: null,
				}),
				'Open Cloud Addon diagnostics'
			));
			result.appendChild(section);
		}

		if (payload.images && payload.images.error) {
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', payload.images.error));
		} else if (payload.images) {
			renderImageList(result, payload.images.images);
		}

		if (payload.knowledge && payload.knowledge.error) {
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', payload.knowledge.error));
		} else if (payload.knowledge) {
			renderPointList(result, payload.knowledge.points);
		}

		renderHandoff(result, payload.handoff);
		result.appendChild(createRawDetails(payload, 'Complete payload'));
	}

	function renderHostedAiQualityGuardrails(container, payload) {
		const checklist = Array.isArray(payload.review_checklist) ? payload.review_checklist : [];
		const rejectIf = Array.isArray(payload.reject_if) ? payload.reject_if : [];
		const outputShape = payload.output_shape && typeof payload.output_shape === 'object' ? payload.output_shape : {};
		if (!checklist.length && !rejectIf.length && !Object.keys(outputShape).length) {
			return;
		}

		const section = createSection('Review checklist');
		section.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', 'Use this short checklist before copying any AI suggestion into a Core proposal or draft.'));

		if (checklist.length) {
			const list = el('ul', 'npcink-toolbox__step-list');
			checklist.slice(0, 5).forEach((item) => {
				list.appendChild(el('li', '', item));
			});
			section.appendChild(list);
		}

		if (rejectIf.length) {
			const warning = el('div', 'npcink-toolbox__result-notice is-warning', 'Reject or revise the result if any of these are true:');
			const list = el('ul', 'npcink-toolbox__step-list');
			rejectIf.slice(0, 5).forEach((item) => {
				list.appendChild(el('li', '', item));
			});
			warning.appendChild(list);
			section.appendChild(warning);
		}

		if (Object.keys(outputShape).length) {
			section.appendChild(createRawDetails(outputShape, 'Expected output shape'));
		}

		container.appendChild(section);
	}

	function renderHostedAiContentSupport(form, payload) {
		const intent = String(payload.intent || '');
		const titleByIntent = {
			title_summary: t('Title and summary suggestions'),
			article_outline: t('Outline suggestions'),
			polish_notes: t('Polish suggestions')
		};
		const summaryByIntent = {
			title_summary: t('Review concise title, excerpt, SEO, and answer-summary options before using them anywhere.'),
			article_outline: t('Use this as a working structure for a human-written article, not as generated body copy.'),
			polish_notes: t('Review the revised wording and keep the original meaning under editor control.')
		};
		const result = renderShell(
			form,
			payload,
			titleByIntent[intent] || 'AI suggestions',
			summaryByIntent[intent] || 'Review the hosted suggestions before moving anything into a Core proposal.'
		);
		if (!result) {
			return;
		}

		const meta = el('div', 'npcink-toolbox__result-meta');
		if (intent === 'media_alt_suggestions') {
			appendMeta(meta, t('Service'), providerLabel(payload));
			appendMeta(meta, t('Status'), payload.status ? formatLabel(payload.status) : '');
		} else {
			appendMeta(meta, t('Profile'), payload.hosted_profile || 'text.ai');
			appendMeta(meta, t('Model'), payload.model_id || '');
			appendMeta(meta, t('Intent'), payload.intent ? formatLabel(payload.intent) : '');
			appendMeta(meta, t('Status'), payload.status ? formatLabel(payload.status) : '');
			appendSupportMeta(meta, t('Run'), payload.run_id || '');
		}
		result.appendChild(meta);

		renderHostedAiQualityGuardrails(result, payload);

		if (payload.output_text) {
			const pre = el('pre', 'npcink-toolbox__result-raw');
			pre.textContent = String(payload.output_text);
			result.appendChild(pre);
		}

		result.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', 'Core proposal approval is required before any WordPress write.'));
		result.appendChild(createRawDetails(payload, 'Complete payload'));
	}

	function hostedAiContentOpportunities(payload) {
		const result = asObject(payload && payload.result);
		const candidates = [
			payload && payload.opportunities,
			result.opportunities,
			payload && payload.content_opportunities,
			result.content_opportunities,
			result.suggestions,
		];
		for (let index = 0; index < candidates.length; index += 1) {
			if (Array.isArray(candidates[index]) && candidates[index].length) {
				return candidates[index];
			}
		}
		return [];
	}

	function contentOpportunityRelatedText(value) {
		const related = asArray(value);
		if (!related.length) {
			return '';
		}
		return related.slice(0, 4).map((item) => {
			if (item && typeof item === 'object') {
				const title = item.title || item.post_title || item.name || item.url || '';
				const id = item.post_id || item.id || '';
				return [id ? '#' + String(id) : '', title].filter(Boolean).join(' ');
			}
			return String(item || '');
		}).filter(Boolean).join(' · ');
	}

	function renderContentOpportunitySuggestions(container, payload) {
		const opportunities = hostedAiContentOpportunities(payload);
		if (!opportunities.length) {
			return false;
		}

		const result = asObject(payload && payload.result);
		const section = createSection('Content opportunities');
		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Opportunities'), opportunities.length);
		appendMeta(meta, t('Sample'), result.snapshot_summary || payload.snapshot_summary || '');
		section.appendChild(meta);

		const list = el('div', 'npcink-toolbox__batch-list');
		opportunities.slice(0, 5).forEach((item, index) => {
			const opportunity = item && typeof item === 'object' ? item : { title: String(item || '') };
			const title = opportunity.title || opportunity.opportunity || opportunity.summary || (t('Opportunity ') + String(index + 1));
			const rationale = opportunity.rationale || opportunity.reason || opportunity.why || opportunity.description || '';
			const related = contentOpportunityRelatedText(opportunity.related_content || opportunity.related_posts || opportunity.posts || opportunity.urls);
			const assumptions = asArray(opportunity.assumptions_to_verify || opportunity.assumptions || opportunity.verify);
			const row = el('div', 'npcink-toolbox__batch-row');
			const body = el('span', 'npcink-toolbox__batch-row-body');
			body.appendChild(el('strong', '', title));
			if (rationale) {
				body.appendChild(el('small', '', truncate(rationale, 220)));
			}
			if (opportunity.suggested_action || opportunity.next_action) {
				body.appendChild(el('small', 'npcink-toolbox__batch-status', t('Suggested action: ') + String(opportunity.suggested_action || opportunity.next_action)));
			}
			if (opportunity.suggested_next_tool || opportunity.next_tool) {
				body.appendChild(el('small', '', t('Next tool: ') + String(opportunity.suggested_next_tool || opportunity.next_tool)));
			}
			if (opportunity.priority) {
				body.appendChild(el('small', '', t('Priority: ') + String(opportunity.priority)));
			}
			if (related) {
				body.appendChild(el('small', '', t('Related content: ') + related));
			}
			if (assumptions.length) {
				body.appendChild(el('small', '', t('Verify: ') + assumptions.slice(0, 3).join(' · ')));
			}
			row.appendChild(body);
			list.appendChild(row);
		});
		section.appendChild(list);
		container.appendChild(section);
		return true;
	}

	function renderHostedAiSiteHelper(form, payload) {
		const intent = String(payload.intent || '');
		const titleByIntent = {
			media_alt_suggestions: 'Review image ALT suggestions',
			content_snapshot_suggestions: 'Content opportunities',
			comment_moderation_suggestions: 'Review pending comment classifications',
			flagged_media_suggestions: 'Review flagged media'
		};
		const summaryByIntent = {
			media_alt_suggestions: 'Review and edit missing ALT drafts. Visually confirmed rows may be submitted to Core review; this scan does not change media ALT.',
			content_snapshot_suggestions: 'Review opportunities from a bounded sample. This is not a full site audit and does not change content.',
			comment_moderation_suggestions: 'Cloud classification hints for pending comments. Handle moderation in WordPress; this review does not change comment status.',
			flagged_media_suggestions: 'Stored Cloud safety statuses for a bounded recent image sample. Handle flagged images in WordPress; this review does not change media.'
		};
		const result = renderShell(
			form,
			payload,
			titleByIntent[intent] || 'AI site-helper suggestions',
			summaryByIntent[intent] || 'Review the hosted suggestions before moving anything into a Core proposal.'
		);
		if (!result) {
			return;
		}

		if (intent !== 'media_alt_suggestions') {
			const meta = el('div', 'npcink-toolbox__result-meta');
			appendMeta(meta, t('Profile'), payload.hosted_profile || 'text.ai');
			appendMeta(meta, t('Model'), payload.model_id || '');
			appendMeta(meta, t('Intent'), payload.intent ? formatLabel(payload.intent) : '');
			appendMeta(meta, t('Status'), payload.status ? formatLabel(payload.status) : '');
			appendSupportMeta(meta, t('Run'), payload.run_id || '');
			result.appendChild(meta);
		}

		if (intent !== 'media_alt_suggestions') {
			renderHostedAiQualityGuardrails(result, payload);
		}

		renderMediaAltCaptionReviewSet(result, payload.media_alt_caption_review_set, form, payload);

		renderCommentModerationReviewSet(result, payload.comment_moderation_review_set, form);

		renderFlaggedMediaReviewSet(result, payload.flagged_media_review_set, form);

		const renderedOpportunities = intent === 'content_snapshot_suggestions' ? renderContentOpportunitySuggestions(result, payload) : false;
		if (payload.output_text && intent !== 'media_alt_suggestions' && !renderedOpportunities) {
			const pre = el('pre', 'npcink-toolbox__result-raw');
			pre.textContent = String(payload.output_text);
			result.appendChild(pre);
		}

		if (intent !== 'media_alt_suggestions') {
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', 'Suggestions only. No media or WordPress content was changed.'));
			result.appendChild(createRawDetails(payload, 'Complete payload'));
		}
	}

	function renderCommentModerationReviewSet(container, reviewSet, form) {
		if (!reviewSet || typeof reviewSet !== 'object' || !reviewSet.contract_version) {
			return;
		}
		const summary = asObject(reviewSet.eligibility_summary);
		const section = createSection(t('Pending comment classifications'));
		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Pending'), summary.pending_total);
		appendMeta(meta, t('Sampled'), summary.sampled_count);
		appendMeta(meta, t('Classified'), summary.selected_count);
		appendMeta(meta, t('Blocked'), summary.blocked_count);
		appendMeta(meta, t('Pending not sampled'), Math.max(0, Number(summary.pending_total || 0) - Number(summary.sampled_count || 0)));
		appendMeta(meta, t('Cloud'), reviewSet.cloud_status ? formatLabel(reviewSet.cloud_status) : '');
		section.appendChild(meta);

		const queueUrl = form.getAttribute('data-toolbox-comments-queue-url') || '';
		const editUrl = form.getAttribute('data-toolbox-comment-edit-url') || '';
		const cloudReady = reviewSet.cloud_status === 'ready';

		if (!cloudReady) {
			section.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', t('Cloud classification is required. Connect the Cloud Addon runtime, then rerun this review. No local fallback classification exists.')));
		}

		const selected = asArray(reviewSet.selected_items);
		if (selected.length) {
			const list = el('div', 'npcink-toolbox__batch-list');
			selected.forEach((item) => {
				if (!item || typeof item !== 'object') {
					return;
				}
				const row = el('div', 'npcink-toolbox__batch-row');
				const body = el('span', 'npcink-toolbox__batch-row-body');
				const classification = String(item.classification || 'uncertain');
				const confidence = item.confidence === undefined || item.confidence === null ? '' : ' (' + String(item.confidence) + ')';
				body.appendChild(el('strong', '', t('Classification: ') + classification + confidence));
				const byline = t('Author: ') + String(item.author_name || '');
				body.appendChild(el('small', '', item.post_title ? byline + t(' · on ') + String(item.post_title) : byline));
				const excerpt = String(item.content || '');
				if (excerpt) {
					body.appendChild(el('small', '', truncate(excerpt, 180)));
				}
				const reasons = asArray(item.reasons);
				if (reasons.length) {
					body.appendChild(el('small', '', t('Reasons: ') + reasons.slice(0, 3).join(' · ')));
				}
				row.appendChild(body);
				if (editUrl && item.comment_id) {
					const link = el('a', 'button button-small');
					link.href = editUrl + '&c=' + encodeURIComponent(String(item.comment_id));
					link.textContent = t('Open in WordPress moderation');
					row.appendChild(link);
				}
				list.appendChild(row);
			});
			section.appendChild(list);
		}

		if (cloudReady) {
			const blocked = asArray(reviewSet.blocked_items);
			if (blocked.length) {
				const blockedSection = createSection(t('Needs manual review'));
				const list = el('div', 'npcink-toolbox__batch-list');
				if (blocked.length > 10) {
					blockedSection.appendChild(el('p', 'description', t('Showing the first 10 blocked comments; ') + String(blocked.length - 10) + t(' more remain in the sampled set.')));
				}
				blocked.slice(0, 10).forEach((item) => {
					if (!item || typeof item !== 'object') {
						return;
					}
					const row = el('div', 'npcink-toolbox__batch-row');
					const body = el('span', 'npcink-toolbox__batch-row-body');
					body.appendChild(el('strong', '', '# ' + String(item.comment_id || '')));
					body.appendChild(el('small', 'npcink-toolbox__batch-status', formatLabel(String(item.blocked_reason || ''))));
					row.appendChild(body);
					list.appendChild(row);
				});
				blockedSection.appendChild(list);
				section.appendChild(blockedSection);
			}
		}

		if (queueUrl) {
			const queueLink = el('a', 'button');
			queueLink.href = queueUrl;
			queueLink.textContent = t('Open the WordPress moderation queue');
			section.appendChild(queueLink);
		}

		section.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', t('No comment status was changed. Classifications are review hints only.')));
		if (reviewSet.retry_guidance) {
			section.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', String(reviewSet.retry_guidance)));
		}
		container.appendChild(section);
	}

	function renderFlaggedMediaReviewSet(container, reviewSet, form) {
		if (!reviewSet || typeof reviewSet !== 'object' || !reviewSet.contract_version) {
			return;
		}
		const summary = asObject(reviewSet.eligibility_summary);
		const section = createSection(t('Flagged media review'));
		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Sampled'), summary.sampled_count);
		appendMeta(meta, t('Flagged'), summary.selected_count);
		appendMeta(meta, t('Safe'), summary.safe_count);
		appendMeta(meta, t('Unknown'), summary.blocked_count);
		appendMeta(meta, t('Cloud'), reviewSet.cloud_status ? formatLabel(reviewSet.cloud_status) : '');
		section.appendChild(meta);

		const editUrl = form.getAttribute('data-toolbox-attachment-edit-url') || '';
		const cloudReady = reviewSet.cloud_status === 'ready';

		if (!cloudReady) {
			section.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', t('Cloud safety status is required. Connect the Cloud Addon runtime, then rerun this review. No local fallback assessment exists.')));
		}

		const selected = asArray(reviewSet.selected_items);
		if (selected.length) {
			const list = el('div', 'npcink-toolbox__batch-list');
			selected.forEach((item) => {
				if (!item || typeof item !== 'object') {
					return;
				}
				const row = el('div', 'npcink-toolbox__batch-row');
				const body = el('span', 'npcink-toolbox__batch-row-body');
				const confidence = item.confidence === undefined || item.confidence === null ? '' : ' (' + String(item.confidence) + ')';
				body.appendChild(el('strong', '', t('Flagged') + confidence));
				const label = String(item.filename || item.title || '');
				body.appendChild(el('small', '', label ? t('Media: ') + label : ''));
				const reasons = asArray(item.reasons);
				if (reasons.length) {
					body.appendChild(el('small', '', t('Reasons: ') + reasons.slice(0, 3).join(' · ')));
				}
				row.appendChild(body);
				if (editUrl && item.attachment_id) {
					const link = el('a', 'button button-small');
					link.href = editUrl + '&post=' + encodeURIComponent(String(item.attachment_id));
					link.textContent = t('Open attachment in WordPress');
					row.appendChild(link);
				}
				list.appendChild(row);
			});
			section.appendChild(list);
		}

		if (cloudReady) {
			const blocked = asArray(reviewSet.blocked_items);
			if (blocked.length) {
				const blockedSection = createSection(t('Needs manual review'));
				const list = el('div', 'npcink-toolbox__batch-list');
				if (blocked.length > 10) {
					blockedSection.appendChild(el('p', 'description', t('Showing the first 10 blocked media items; ') + String(blocked.length - 10) + t(' more remain in the sampled set.')));
				}
				blocked.slice(0, 10).forEach((item) => {
					if (!item || typeof item !== 'object') {
						return;
					}
					const row = el('div', 'npcink-toolbox__batch-row');
					const body = el('span', 'npcink-toolbox__batch-row-body');
					body.appendChild(el('strong', '', '# ' + String(item.attachment_id || '')));
					body.appendChild(el('small', 'npcink-toolbox__batch-status', formatLabel(String(item.blocked_reason || ''))));
					row.appendChild(body);
					list.appendChild(row);
				});
				blockedSection.appendChild(list);
				section.appendChild(blockedSection);
			}
		}

		section.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', t('No media was changed. Deletion is not part of this stage.')));
		if (reviewSet.retry_guidance) {
			section.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', String(reviewSet.retry_guidance)));
		}
		container.appendChild(section);
	}

	function selectedMediaAltCaptionReviewItems(container) {
		return Array.from(container.querySelectorAll('[data-toolbox-media-alt-caption-item]'))
			.filter((checkbox) => checkbox instanceof HTMLInputElement && checkbox.checked)
			.map((checkbox) => {
				const row = checkbox.closest('.npcink-toolbox__batch-row');
				if (!row || !row.__npcinkMediaAltCaptionItem) {
					return null;
				}
				const item = Object.assign({}, row.__npcinkMediaAltCaptionItem);
				const altInput = row.querySelector('[data-toolbox-media-alt-caption-accepted-alt]');
				if (altInput instanceof HTMLInputElement) {
					item.accepted_alt = altInput.value.trim();
				}
				const contextConfirm = row.querySelector('[data-toolbox-media-alt-caption-context-confirmed]');
				if (contextConfirm instanceof HTMLInputElement) {
					item.context_confirmed = contextConfirm.checked;
				}
				const visualConfirm = row.querySelector('[data-toolbox-media-alt-caption-visual-confirmed]');
				if (visualConfirm instanceof HTMLInputElement) {
					item.visual_confirmed = visualConfirm.checked;
				}
				return item;
			})
			.filter(Boolean);
	}

	function renderMediaAltCaptionCoreReceipts(container, receipts, failures) {
		const section = createSection('Core review submission');
		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Submitted'), receipts.length);
		appendMeta(meta, t('Failed'), failures.length);
		appendMeta(meta, t('Status'), failures.length ? 'Needs attention' : 'Waiting for Core review');
		section.appendChild(meta);
		section.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', 'Toolbox stopped after proposal submission. Core owns review and approval; Adapter and Toolkit perform any later governed write.'));
		receipts.forEach((receipt) => {
			const node = renderCoreHandoffReceipt(receipt);
			if (node) {
				section.appendChild(node);
			}
		});
		failures.forEach((failure) => {
			section.appendChild(el('div', 'npcink-toolbox__result-notice is-error', '#' + String(failure.attachment_id || '') + ': ' + String(failure.message || 'Core proposal submission failed.')));
		});
		if (!receipts.length && !failures.length) {
			section.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'No eligible missing ALT rows were submitted.'));
		}
		container.appendChild(section);
	}

	function mediaAltCaptionEligibleForCore(item) {
		const status = String(item.current_alt_status || '').toLowerCase();
		return (status === 'missing' || status === 'empty')
			&& !!String(item.accepted_alt || '').trim()
			&& item.visual_confirmed === true
			&& (!mediaAltCaptionNeedsContext(item) || item.context_confirmed === true);
	}

	function updateMediaAltCaptionHandoffButton(section) {
		const selectedCount = selectedMediaAltCaptionReviewItems(section).filter(mediaAltCaptionEligibleForCore).length;
		const button = section.querySelector('[data-toolbox-media-alt-caption-handoff]');
		const count = section.querySelector('[data-toolbox-media-alt-caption-selected-count]');
		if (count) {
			count.textContent = String(selectedCount);
		}
		if (button instanceof HTMLButtonElement) {
			button.disabled = selectedCount < 1;
		}
	}

	function mediaAltCaptionStatusLabel(value) {
		const labels = {
			missing: 'Missing',
			present: 'Present',
			weak: 'Weak',
			filename_like: 'Looks like a filename',
			long_or_keyword_stuffed: 'Too long or keyword-stuffed',
			empty: 'Missing'
		};
		return t(labels[String(value || '').toLowerCase()] || formatLabel(value));
	}

	function firstMediaAltCandidate(item) {
		const candidates = asArray(item.alt_candidates).filter(Boolean);
		return String(item.accepted_alt || candidates[0] || '');
	}

	function mediaAltCaptionNeedsContext(item) {
		item = asObject(item);
		const flags = asArray(item.candidate_quality_flags).map((flag) => String(flag));
		return item.needs_context_confirmation === true
			|| String(item.candidate_review_status || '') === 'needs_context_confirmation'
			|| flags.indexOf('needs_context_confirmation') !== -1;
	}

	function mediaAltCaptionReasonLabel(value) {
			const labels = {
				missing_alt: 'Missing ALT',
				weak_alt: 'Weak ALT',
			missing_caption: 'Missing caption',
			title_filename_like: 'Title looks like a filename',
			candidate_quality_insufficient: 'Suggestion quality was too weak',
			visual_evidence_unavailable: 'Image recognition did not produce a usable ALT. Check the image and try again.',
			visual_evidence_pending: 'Image recognition is still processing. Try again later.',
			caption_review_only: 'Caption review only',
			context_confirmation_required: 'Location or proper-name context needs confirmation',
			needs_context_confirmation: 'Confirm location or proper-name context',
				context_only: 'Context-only metadata',
				visual_fact: 'External visual evidence, unconfirmed',
				metadata_fact: 'Existing metadata evidence',
				metadata_conflict: 'Metadata needs human review',
			source_attribution_or_url: 'Looks like source attribution or URL',
			runtime_provenance: 'Looks like AI generation details'
		};
		return t(labels[String(value || '').toLowerCase()] || formatLabel(value));
	}

	function renderMediaAltCaptionReviewSet(container, reviewSet, form, payload) {
		reviewSet = asObject(reviewSet);
		if (!reviewSet.contract_version) {
			return;
		}

		payload = asObject(payload);
		const section = createSection('Scan results');
		const eligibility = asObject(reviewSet.eligibility_summary);
		const visualReview = asObject(reviewSet.visual_review);
		if (Number(visualReview.pending_count || 0) > 0) {
			section.appendChild(el('div', 'npcink-toolbox__result-notice', 'Image recognition is still processing. No ALT draft is available for those images yet. Try again later.'));
		}
		if (Number(visualReview.unavailable_count || 0) > 0) {
			section.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'Some images could not be recognized. No ALT was generated for them from metadata. Check Cloud and the image files, then try again.'));
		}

		const allSelectedItems = asArray(reviewSet.selected_items);
		const captionOnlyItems = allSelectedItems.filter((item) => String(item.candidate_review_status || '') === 'caption_review_only');
		const selectedItems = allSelectedItems.filter((item) => {
			const altStatus = String(item.current_alt_status || '').toLowerCase();
			return String(item.candidate_review_status || '') !== 'caption_review_only'
				&& (altStatus === 'missing' || altStatus === 'empty')
				&& asArray(item.alt_candidates).filter(Boolean).length > 0;
		});
		const blockedItems = asArray(reviewSet.blocked_items);
		const imageContextRequest = asObject(reviewSet.image_context_evidence_request);
		const imageContextRequestItems = asArray(imageContextRequest.items);
		const meta = el('div', 'npcink-toolbox__result-meta');
			appendMeta(meta, t('Scanned images'), eligibility.scanned_count);
			appendMeta(meta, t('ALT draft rows'), selectedItems.length);
			appendMeta(meta, t('Local preview rows'), eligibility.local_preview_candidate_count || eligibility.ready_for_handoff_count);
		appendMeta(meta, t('Need context confirmation'), eligibility.context_confirmation_count);
		appendMeta(meta, t('Need manual check'), imageContextRequestItems.length);
		appendMeta(meta, t('Need visual evidence'), eligibility.visual_evidence_request_count);
		appendMeta(meta, t('Excluded'), eligibility.blocked_count || blockedItems.length);
		appendMeta(meta, t('Caption-only rows'), captionOnlyItems.length);
		if (meta.childNodes.length) {
			section.appendChild(meta);
		}

		if (!selectedItems.length) {
			section.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'No ALT suggestions are ready for review from this sample. Try another sample or review excluded images.'));
		} else {
				const noticeText = imageContextRequestItems.length
					? 'Review the rows below. Some images still need visual confirmation before their ALT draft is usable.'
					: 'Review the image and edit the suggested ALT before submitting it to Core review.';
				section.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', noticeText));
				section.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', 'Only missing ALT is eligible. Submission creates one Core proposal per confirmed image; Toolbox does not approve, execute, poll, or write media metadata.'));
			const list = el('div', 'npcink-toolbox__alt-review-table');
			const header = el('div', 'npcink-toolbox__alt-review-header');
			header.appendChild(el('span', '', 'Use'));
			header.appendChild(el('span', '', 'Image'));
			header.appendChild(el('span', '', 'ALT review'));
			list.appendChild(header);
			selectedItems.slice(0, 10).forEach((item, index) => {
				const row = el('div', 'npcink-toolbox__batch-row npcink-toolbox__alt-review-row');
				const needsContext = mediaAltCaptionNeedsContext(item);
				const checkbox = document.createElement('input');
				checkbox.type = 'checkbox';
				checkbox.checked = false;
				checkbox.setAttribute('aria-label', t('Select image for Core ALT review'));
				checkbox.setAttribute('data-toolbox-media-alt-caption-item', String(item.attachment_id || index + 1));
				checkbox.addEventListener('change', () => updateMediaAltCaptionHandoffButton(section));
				row.appendChild(checkbox);
				if (item.thumbnail_url) {
					const image = document.createElement('img');
					image.className = 'npcink-toolbox__media-thumb';
					image.src = String(item.thumbnail_url);
					image.alt = '';
					row.appendChild(image);
				} else {
					row.appendChild(el('span', 'npcink-toolbox__media-thumb is-empty', 'No preview'));
				}
				const body = el('span', 'npcink-toolbox__batch-row-body');
				const title = item.title || item.filename || 'Media item ' + (index + 1);
				body.appendChild(el('strong', '', '#' + String(item.attachment_id || '') + ' ' + String(title)));
				const detail = [
					item.current_alt_status ? t('ALT status: ') + mediaAltCaptionStatusLabel(item.current_alt_status) : '',
					Array.isArray(item.review_reasons) && item.review_reasons.length ? t('Why review: ') + item.review_reasons.map(mediaAltCaptionReasonLabel).join(t(', ')) : '',
				].filter(Boolean).join(t(' | '));
				if (detail) {
					body.appendChild(el('small', '', detail));
				}
				const candidateDetail = [
					item.candidate_review_status ? t('Candidate status: ') + mediaAltCaptionReasonLabel(item.candidate_review_status) : '',
					item.candidate_confidence ? t('Confidence: ') + formatLabel(item.candidate_confidence) : '',
					item.candidate_quality_score || item.candidate_quality_tier ? t('Quality: ') + String(item.candidate_quality_score || 0) + (item.candidate_quality_tier ? ' / ' + formatLabel(item.candidate_quality_tier) : '') : '',
					item.automation_recommendation ? t('Review hint: ') + formatLabel(item.automation_recommendation) : '',
					Array.isArray(item.candidate_fact_types) && item.candidate_fact_types.length ? t('Basis type: ') + item.candidate_fact_types.map(mediaAltCaptionReasonLabel).join(t(', ')) : '',
				].filter(Boolean).join(t(' | '));
				body.appendChild(el('small', '', t('Current ALT: ') + (item.current_alt ? String(item.current_alt) : t('Empty'))));
				const altField = el('label', 'npcink-toolbox__alt-review-field');
				altField.appendChild(el('span', '', 'Suggested ALT'));
				const altInput = document.createElement('input');
				altInput.type = 'text';
				altInput.value = firstMediaAltCandidate(item);
				altInput.setAttribute('data-toolbox-media-alt-caption-accepted-alt', '');
				altInput.placeholder = t('Write concise ALT text');
				altInput.addEventListener('input', () => updateMediaAltCaptionHandoffButton(section));
				altField.appendChild(altInput);
				body.appendChild(altField);
				if (needsContext) {
					body.appendChild(el('small', 'npcink-toolbox__result-notice is-warning', 'Location or proper-name context must be confirmed or removed before this draft can be selected.'));
					const contextLabel = el('label', 'npcink-toolbox__inline-check');
					const contextInput = document.createElement('input');
					contextInput.type = 'checkbox';
					contextInput.setAttribute('data-toolbox-media-alt-caption-context-confirmed', '');
					contextInput.addEventListener('change', () => updateMediaAltCaptionHandoffButton(section));
					contextLabel.appendChild(contextInput);
					contextLabel.appendChild(el('span', '', 'I confirm this location or proper-name context'));
					body.appendChild(contextLabel);
				}
				const visualLabel = el('label', 'npcink-toolbox__inline-check');
				const visualInput = document.createElement('input');
				visualInput.type = 'checkbox';
				visualInput.setAttribute('data-toolbox-media-alt-caption-visual-confirmed', '');
				visualInput.addEventListener('change', () => updateMediaAltCaptionHandoffButton(section));
				visualLabel.appendChild(visualInput);
				visualLabel.appendChild(el('span', '', 'I reviewed this image and confirm the ALT describes it in context'));
				body.appendChild(visualLabel);
				const evidence = asObject(item.image_context_evidence);
				const technicalDetails = document.createElement('details');
				technicalDetails.className = 'npcink-toolbox__result-details npcink-toolbox__alt-technical-details';
				technicalDetails.appendChild(el('summary', '', 'Quality and evidence details'));
				if (candidateDetail) {
					technicalDetails.appendChild(el('small', '', candidateDetail));
				}
				if (evidence.visual_summary) {
					technicalDetails.appendChild(el('small', '', t('Image clue: ') + String(evidence.visual_summary)));
				}
				body.appendChild(technicalDetails);
				if (item.needs_human_visual_check) {
					body.appendChild(el('small', 'npcink-toolbox__muted', 'Check the image before accepting this ALT draft.'));
				}
				row.appendChild(body);
				row.__npcinkMediaAltCaptionItem = item;
				list.appendChild(row);
			});
			section.appendChild(list);
			const actions = el('div', 'npcink-toolbox__result-actions');
			actions.appendChild(el('span', 'npcink-toolbox__result-meta-item', 'Selected images: '));
			const selectedCount = el('strong', '', '0');
			selectedCount.setAttribute('data-toolbox-media-alt-caption-selected-count', '');
			actions.appendChild(selectedCount);
			const handoffButton = el('button', 'button button-primary', 'Submit selected to Core review');
			handoffButton.type = 'button';
			handoffButton.setAttribute('data-toolbox-media-alt-caption-handoff', '');
			handoffButton.addEventListener('click', async () => {
				const selected = selectedMediaAltCaptionReviewItems(section).filter(mediaAltCaptionEligibleForCore);
				if (!selected.length) {
					return;
				}
				handoffButton.disabled = true;
				handoffButton.textContent = t('Submitting to Core review...');
				const receipts = [];
				const failures = [];
				for (const item of selected) {
					const input = {
						attachment_id: Number(item.attachment_id || 0),
						alt: String(item.accepted_alt || '').trim(),
						expected_current_alt: '',
						operator_visual_review_confirmed: true,
						review_set_contract: 'media_alt_caption_review_set.v1',
						source_item_id: String(item.source_item_id || ('media-alt-caption:' + String(item.attachment_id || ''))),
						evidence_refs: asArray(item.evidence_refs).slice(0, 20),
					};
					try {
						const planEnvelope = await postJson(config.adapterRestUrl, 'run-read-ability', {
							ability_id: 'npcink-abilities-toolkit/build-media-alt-apply-plan',
							input,
						});
						const plan = planDataFromEnvelope(planEnvelope) || {};
						const bridge = await postJson(config.adapterRestUrl, 'proposals/from-plan', {
							plan_ability_id: 'npcink-abilities-toolkit/build-media-alt-apply-plan',
							plan,
							plan_input: input,
						});
						receipts.push(coreHandoffReceipt(bridge, {
							sourceItemId: input.source_item_id,
							handoffType: 'missing_media_alt_apply_plan',
							targetAbilityId: 'npcink-abilities-toolkit/update-media-details',
							operatorNextAction: 'review_in_core',
						}));
						const submittedRow = Array.from(section.querySelectorAll('.npcink-toolbox__alt-review-row')).find((row) => {
							return Number(row.__npcinkMediaAltCaptionItem?.attachment_id || 0) === input.attachment_id;
						});
						if (submittedRow) {
							submittedRow.querySelectorAll('input').forEach((field) => {
								if (field instanceof HTMLInputElement) {
									field.checked = false;
									field.disabled = true;
								}
							});
							const body = submittedRow.querySelector('.npcink-toolbox__batch-row-body');
							if (body) {
								body.appendChild(el('small', 'npcink-toolbox__result-notice is-pending', t('Submitted to Core review. Re-scan before creating a revised proposal.')));
							}
						}
					} catch (error) {
						failures.push({
							attachment_id: input.attachment_id,
							message: error && error.message ? error.message : 'Core proposal submission failed.',
						});
					}
				}
				renderMediaAltCaptionCoreReceipts(section, receipts, failures);
				handoffButton.textContent = t('Submit selected to Core review');
				updateMediaAltCaptionHandoffButton(section);
			});
			actions.appendChild(handoffButton);
			section.appendChild(actions);
			updateMediaAltCaptionHandoffButton(section);
		}

		if (blockedItems.length) {
			const details = document.createElement('details');
			details.className = 'npcink-toolbox__result-details';
			details.appendChild(el('summary', '', 'Review excluded images'));
			const blockedList = el('div', 'npcink-toolbox__batch-list');
			blockedItems.slice(0, 10).forEach((item) => {
				const row = el('div', 'npcink-toolbox__batch-row is-skipped');
				const body = el('span', 'npcink-toolbox__batch-row-body');
				body.appendChild(el('strong', '', '#' + String(item.attachment_id || '') + ' ' + t('excluded')));
				body.appendChild(el('small', '', mediaAltCaptionReasonLabel(item.blocked_reason || 'not_selected')));
				row.appendChild(body);
				blockedList.appendChild(row);
			});
			details.appendChild(blockedList);
			section.appendChild(details);
		}

		if (captionOnlyItems.length) {
			const details = document.createElement('details');
			details.className = 'npcink-toolbox__result-details';
			details.setAttribute('data-toolbox-media-alt-caption-caption-only', String(captionOnlyItems.length));
			details.appendChild(el('summary', '', 'Caption-only items (not part of ALT review)'));
			const captionList = el('div', 'npcink-toolbox__batch-list');
			captionOnlyItems.slice(0, 10).forEach((item) => {
				const row = el('div', 'npcink-toolbox__batch-row is-skipped');
				const body = el('span', 'npcink-toolbox__batch-row-body');
				body.appendChild(el('strong', '', '#' + String(item.attachment_id || '') + ' ' + String(item.title || item.filename || 'Media item')));
				body.appendChild(el('small', '', 'This image has no actionable ALT draft; caption review belongs in a separate workflow.'));
				row.appendChild(body);
				captionList.appendChild(row);
			});
			details.appendChild(captionList);
			section.appendChild(details);
		}

		if (imageContextRequest.contract_version && imageContextRequestItems.length) {
			section.appendChild(createRawDetails(imageContextRequest, 'Advanced: image context request'));
		}

		if (payload.output_text) {
			section.appendChild(createTextDetails(payload.output_text, 'Advanced: AI raw output'));
		}
		if (Object.keys(payload).length) {
			section.appendChild(createRawDetails(payload, 'Advanced: full payload'));
		}

		container.appendChild(section);
	}

	function supportItems(section) {
		if (!section || typeof section !== 'object') {
			return [];
		}
		return section.items || section.results || section.candidates || [];
	}

	function renderSupportItems(container, title, items, emptyMessage) {
		const section = createSection(title);
		if (!Array.isArray(items) || !items.length) {
			section.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', emptyMessage || 'No suggestions returned.'));
			container.appendChild(section);
			return;
		}

		const list = el('div', 'npcink-toolbox__result-list');
		items.slice(0, 10).forEach((item, index) => {
			const row = el('article', 'npcink-toolbox__result-item');
			const titleText = item.name || item.title || item.label || item.source_title || item.url || item.id || 'Candidate ' + (index + 1);
			row.appendChild(el('h4', '', titleText));
			const detail = [
				item.value || '',
				item.reason || item.detail || item.excerpt || item.snippet || item.source_url || item.status || '',
				Array.isArray(item.matched_tokens) && item.matched_tokens.length ? 'Matched: ' + item.matched_tokens.slice(0, 6).join(', ') : '',
			].filter(Boolean).join(' · ');
			if (detail) {
				row.appendChild(el('p', '', truncate(detail, 260)));
			}
			if (item.url) {
				row.appendChild(createLink(item.url, item.url));
			}
			const meta = el('div', 'npcink-toolbox__result-meta');
			appendMeta(meta, t('Score'), item.score);
			appendMeta(meta, t('Taxonomy'), item.taxonomy ? formatLabel(item.taxonomy) : '');
			appendMeta(meta, t('Vocabulary'), item.controlled_vocabulary_status ? formatLabel(item.controlled_vocabulary_status) : '');
			appendMeta(meta, t('Normalize'), item.normalization_key);
			appendMeta(meta, t('Post'), item.post_id);
			appendMeta(meta, t('Status'), item.status ? formatLabel(item.status) : '');
			appendMeta(meta, t('Provider'), item.provider ? formatLabel(item.provider) : '');
			if (meta.childNodes.length) {
				row.appendChild(meta);
			}
			list.appendChild(row);
		});
		section.appendChild(list);
		container.appendChild(section);
	}

	function discoverabilitySuggestionItems(section) {
		const suggestions = section && section.candidate_suggestions && typeof section.candidate_suggestions === 'object' ? section.candidate_suggestions : {};
		return Object.keys(suggestions).map((field) => ({
			name: formatLabel(field),
			detail: String(suggestions[field] || ''),
		}));
	}

	function metadataDeltaSummaryItems(delta) {
		if (!delta || typeof delta !== 'object') {
			return [];
		}
		const issue = delta.issue_record && typeof delta.issue_record === 'object' ? delta.issue_record : {};
		const diagnosis = delta.diagnosis && typeof delta.diagnosis === 'object' ? delta.diagnosis : {};
		const authorization = delta.authorization && typeof delta.authorization === 'object' ? delta.authorization : {};
		return [
			{
				name: 'Issue',
				detail: issue.user_expression || 'Current post metadata can be reviewed for discoverability.',
			},
			{
				name: 'Diagnosis',
				detail: [
					diagnosis.summary_quality ? 'Summary: ' + formatLabel(diagnosis.summary_quality) : '',
					diagnosis.taxonomy_quality ? 'Taxonomy: ' + formatLabel(diagnosis.taxonomy_quality) : '',
					diagnosis.evidence_strength ? 'Evidence: ' + formatLabel(diagnosis.evidence_strength) : '',
				].filter(Boolean).join(' · '),
			},
			{
				name: 'Authorization',
				detail: [
					authorization.classification ? formatLabel(authorization.classification) : 'Suggestion only',
					authorization.handoff_preview_ref || '',
					authorization.reason || '',
				].filter(Boolean).join(' · '),
			},
		];
	}

	function metadataDeltaExcerptItems(delta) {
		const excerpt = delta && delta.delta && delta.delta.excerpt && typeof delta.delta.excerpt === 'object' ? delta.delta.excerpt : null;
		if (!excerpt || !excerpt.recommended) {
			return [];
		}
		return [{
			name: 'Recommended excerpt',
			value: excerpt.recommended,
			reason: excerpt.reason || '',
		}];
	}

	function metadataDeltaCheckItems(delta) {
		const checks = delta && delta.outcome_contract && Array.isArray(delta.outcome_contract.checks) ? delta.outcome_contract.checks : [];
		return checks.map((check) => ({
			name: formatLabel(check),
		}));
	}

	function renderContentMetadataDelta(container, delta) {
		if (!delta || typeof delta !== 'object') {
			return;
		}

		const shell = createSection('Content Metadata Delta');
		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Artifact'), delta.artifact_type ? formatLabel(delta.artifact_type) : '');
		appendMeta(meta, t('Post'), delta.target_post_id || '');
		appendMeta(meta, t('Write posture'), delta.write_posture || 'suggestion_only');
		appendMeta(meta, t('Final path'), delta.final_write_path || 'core_proposal_required');
		appendMeta(meta, t('Direct write'), delta.direct_wordpress_write === false ? 'disabled' : '');
		if (meta.childNodes.length) {
			shell.appendChild(meta);
		}
		container.appendChild(shell);

		renderSupportItems(container, 'Delta diagnosis', metadataDeltaSummaryItems(delta), 'No metadata diagnosis returned.');
		renderSupportItems(container, 'Delta excerpt', metadataDeltaExcerptItems(delta), 'No excerpt delta returned.');
		renderSupportItems(container, 'Delta categories', delta.delta && Array.isArray(delta.delta.categories) ? delta.delta.categories : [], 'No category delta returned.');
		renderSupportItems(container, 'Delta tags', delta.delta && Array.isArray(delta.delta.tags) ? delta.delta.tags : [], 'No tag delta returned.');
		renderSupportItems(container, 'Outcome checks', metadataDeltaCheckItems(delta), 'No outcome checks returned.');
	}

	function renderSummaryTermsOptimization(container, section) {
		if (!section || typeof section !== 'object') {
			return;
		}

		const summary = section.summary_candidates && typeof section.summary_candidates === 'object' ? section.summary_candidates : {};
		const shell = createSection('Summary and terms optimization');
		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Artifact'), section.artifact_type ? formatLabel(section.artifact_type) : '');
		appendMeta(meta, t('Write posture'), section.write_posture || 'suggestion_only');
		appendMeta(meta, t('Final path'), section.final_write_path || 'core_proposal_required');
		if (section.input_scope) {
			appendMeta(meta, t('Input scope'), section.input_scope.label || (section.input_scope.id ? formatLabel(section.input_scope.id) : ''));
			appendMeta(meta, t('Scope mode'), section.input_scope.operator_selected_mode ? formatLabel(section.input_scope.operator_selected_mode) : '');
		}
		if (meta.childNodes.length) {
			shell.appendChild(meta);
		}
		if (summary.status === 'error') {
			shell.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', summary.message || 'AI summary candidates were unavailable.'));
		} else if (summary.output_text) {
			const pre = el('pre', 'npcink-toolbox__result-pre');
			pre.textContent = truncate(summary.output_text, 900);
			shell.appendChild(pre);
		}
		container.appendChild(shell);

		if (section.summary_layers) {
			renderSupportItems(container, 'Summary layers', supportItems(section.summary_layers), 'No summary layer candidates returned.');
		}
		if (section.content_metadata_delta) {
			renderContentMetadataDelta(container, section.content_metadata_delta);
		}
		renderSupportItems(container, 'Category candidates', section.category_candidates || [], 'No matching existing categories found.');
		renderSupportItems(container, 'Tag candidates', section.tag_candidates || [], 'No matching existing tags found.');
		if (section.proposed_new_terms) {
			renderSupportItems(container, 'Proposed new terms', supportItems(section.proposed_new_terms), section.proposed_new_terms.empty_message || 'No proposed new terms returned.');
		}
		if (section.optimization_strategy && Array.isArray(section.optimization_strategy.ranking_signals)) {
			renderSupportItems(container, 'Ranking and dedupe strategy', section.optimization_strategy.ranking_signals, 'No ranking strategy returned.');
		}
		if (section.discoverability) {
			renderSupportItems(container, 'Discoverability suggestions', discoverabilitySuggestionItems(section.discoverability), 'No discoverability suggestions returned.');
		}
		if (section.related_content) {
			renderSupportItems(container, 'Related Site Knowledge', supportItems(section.related_content), 'No related public content returned.');
		}
		if (Array.isArray(section.risk_notes)) {
			renderSupportItems(container, 'Review notes', section.risk_notes.map((note) => ({ name: note })), 'No review notes returned.');
		}
			if (section.review_metrics) {
				renderSupportItems(container, 'Review metrics', supportItems(section.review_metrics), 'No review metrics returned.');
			}
			if (section.handoff_preview) {
				if (Array.isArray(section.handoff_preview.core_handoff_candidates)) {
					renderSupportItems(container, 'Core handoff candidates', section.handoff_preview.core_handoff_candidates, 'No Core handoff candidates returned.');
				}
				renderSupportItems(container, 'Handoff preview', (section.handoff_preview.next_steps || []).map((step) => ({ name: step })), 'No handoff preview returned.');
				container.appendChild(createRawDetails(section.handoff_preview, 'Handoff preview packet'));
		}
	}

	function renderEditorContentSupport(form, payload) {
		const sections = payload.sections && typeof payload.sections === 'object' ? payload.sections : {};
		const title = payload.intent ? formatLabel(payload.intent) : 'Content support';
		const result = renderShell(
			form,
			payload,
			title,
			'Fixed support flow returned suggestions only. Final WordPress writes still require Core proposal approval.'
		);
		if (!result) {
			return;
		}

		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Intent'), payload.intent ? formatLabel(payload.intent) : '');
		appendMeta(meta, t('Write posture'), payload.write_posture || 'suggestion_only');
		appendMeta(meta, t('Final path'), payload.final_write_path || 'core_proposal_required');
		if (payload.post_context && payload.post_context.post_id) {
			appendMeta(meta, t('Post'), payload.post_context.post_id);
		}
		result.appendChild(meta);

		if (sections.checks) {
			renderSupportItems(result, 'Checks', supportItems(sections.checks), 'No checks returned.');
		}
		if (sections.summary_terms_optimization) {
			renderSummaryTermsOptimization(result, sections.summary_terms_optimization);
		}
		if (sections.taxonomy_terms) {
			renderSupportItems(result, 'Taxonomy and tag candidates', supportItems(sections.taxonomy_terms), 'No matching existing terms found.');
		}
		if (sections.site_knowledge) {
			renderSupportItems(result, 'Internal link candidates', supportItems(sections.site_knowledge), 'No related public content returned.');
		}
		if (sections.duplicate_check) {
			renderSupportItems(result, 'Duplicate risk', supportItems(sections.duplicate_check), 'No duplicate-risk candidates returned.');
		}
		if (sections.image_candidates) {
			if (sections.image_candidates.status === 'error') {
				result.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', sections.image_candidates.message || 'The AI request did not succeed. Try again later; if it keeps failing, share any run ID shown in Details for support.'));
			} else {
				renderImageList(result, sections.image_candidates.images || sections.image_candidates.image_candidates || sections.image_candidates.candidates);
			}
		}
		if (sections.discoverability && sections.discoverability.candidate_suggestions) {
			renderSupportItems(result, 'Discoverability suggestions', discoverabilitySuggestionItems(sections.discoverability), 'No discoverability suggestions returned.');
		}

		renderHandoff(result, payload.handoff);
		result.appendChild(createRawDetails(payload, 'Complete payload'));
	}

	function renderArticlePlan(form, payload) {
		const risk = payload.article_risk_report || {};
		const ready = risk.ready_for_proposal === true;
		const action = Array.isArray(payload.write_actions) ? payload.write_actions[0] || {} : {};
		const actionInput = action.input || {};
		const result = renderShell(
			form,
			payload,
			'Article write plan',
			ready
				? 'Core-ready planning artifact. Review it, then hand it to Core from-plan intake for approval.'
				: 'Plan is not ready for Core proposal intake. Review risk and blocked claims before handoff.'
		);
		if (!result) {
			return;
		}

		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Artifact'), payload.artifact_type);
		appendMeta(meta, t('Batch'), payload.batch_id);
		appendMeta(meta, t('Risk'), risk.risk_level ? formatLabel(risk.risk_level) : '');
		appendMeta(meta, t('Ready'), ready ? t('Yes') : t('No'));
		appendMeta(meta, t('Final ability'), action.target_ability_id);
		appendMeta(meta, t('Post status'), actionInput.status);
		result.appendChild(meta);

		if (Array.isArray(risk.blocked_claims) && risk.blocked_claims.length) {
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-error', 'Blocked claims must be resolved before Core handoff.'));
		}
		if (risk.risk_level === 'high') {
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'High-risk plans are expected to fail Core proposal intake until revised.'));
		}

		renderArtifactSummary(result, 'Goal brief', payload.article_goal_brief);
		renderArtifactSummary(result, 'Evidence pack', payload.research_evidence_pack);
		renderArtifactSummary(result, 'Outline', payload.article_outline);
		renderArtifactSummary(result, 'Draft candidate', payload.article_draft_candidate);
		renderArtifactSummary(result, 'Discoverability', payload.discoverability_pack);
		renderArtifactSummary(result, 'Risk report', risk);
		renderHandoff(result, payload.handoff);
		result.appendChild(createRawDetails(payload, 'Complete payload'));
	}

	function renderMediaDerivativeHandoff(form, payload) {
		const abilityInput = payload.ability_input || {};
		const result = renderShell(
			form,
			payload,
			'Media derivative handoff',
			'One-run planning artifact. Run the local ability and review the derivative through Core governance before any WordPress media write.'
		);
		if (!result) {
			return;
		}

		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Attachment'), payload.attachment_id);
		appendMeta(meta, t('Ability'), payload.ability_id);
		appendMeta(meta, t('Format'), abilityInput.preferred_format ? String(abilityInput.preferred_format).toUpperCase() : '');
		appendMeta(meta, t('Max width'), abilityInput.target_max_width ? abilityInput.target_max_width + 'px' : '');
		appendMeta(meta, t('Quality'), abilityInput.quality);
		appendMeta(meta, t('Crop'), mediaDerivativeCropLabel(abilityInput));
		appendMeta(meta, t('Watermark'), mediaDerivativeWatermarkLabel(abilityInput));
		appendMeta(meta, t('Toolbox policy'), payload.toolbox_policy_available ? 'Available' : 'Defaults');
		result.appendChild(meta);

		if (Array.isArray(payload.warnings) && payload.warnings.length) {
			payload.warnings.forEach((warning) => {
				result.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', warning));
			});
		}

		renderArtifactSummary(result, 'Ability input', abilityInput);
		renderHandoff(result, payload.handoff);
		result.appendChild(createRawDetails(payload, 'Complete payload'));
	}

	function renderImageCandidateAdoptionPlan(form, payload) {
		const candidate = payload.selected_image_candidate || {};
		const preview = Array.isArray(payload.preview) ? payload.preview[0] || {} : {};
		const actions = Array.isArray(payload.write_actions) ? payload.write_actions : [];
		const result = renderShell(
			form,
			payload,
			'Image import proposal plan',
			'Review the selected image and source evidence, then submit this plan to Core for approval before any media import or featured-image write.'
		);
		if (!result) {
			return;
		}

		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Source type'), candidate.source_type ? formatLabel(candidate.source_type) : '');
		appendMeta(meta, t('Provider'), candidate.provider ? formatLabel(candidate.provider) : '');
		appendMeta(meta, t('License'), candidate.license_review_status ? formatLabel(candidate.license_review_status) : '');
		appendMeta(meta, t('Actions'), actions.length);
		appendMeta(meta, t('Post'), preview.post_id || '');
		appendMeta(meta, t('Featured image'), preview.set_featured_image ? t('Yes') : t('No'));
		result.appendChild(meta);

		if (preview.thumbnail_url || candidate.thumbnail_url || candidate.download_url) {
			const section = createSection('Selected image');
			const image = document.createElement('img');
			image.alt = candidate.alt_description || candidate.description || 'Selected image candidate';
			image.src = preview.thumbnail_url || candidate.thumbnail_url || candidate.download_url;
			image.loading = 'lazy';
			image.className = 'npcink-toolbox__image-preview';
			section.appendChild(image);
			if (candidate.download_url) {
				section.appendChild(createLink(candidate.download_url, 'Open selected image'));
			}
			if (candidate.source_url) {
				section.appendChild(createLink(candidate.source_url, 'Open source page'));
			}
			result.appendChild(section);
		}

		if (candidate.attribution || preview.attribution) {
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-ok', t('Attribution: ') + (candidate.attribution || preview.attribution)));
		}
		if (candidate.requires_human_license_review) {
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'License or source review is required before approval.'));
		}

		renderArtifactSummary(result, 'Candidate evidence', candidate);
		renderArtifactSummary(result, 'Planned write actions', actions);
		renderHandoff(result, payload.handoff);
		result.appendChild(createRawDetails(payload, 'Complete payload'));
	}

	function derivativeFromResult(payload) {
		const cloudResult = payload && payload.cloud_result && typeof payload.cloud_result === 'object' ? payload.cloud_result : {};
		return cloudResult.artifact && typeof cloudResult.artifact === 'object' ? cloudResult.artifact : {};
	}

	function localReviewFromResult(payload) {
		return payload && payload.local_review && typeof payload.local_review === 'object' ? payload.local_review : {};
	}

	const mediaDerivativePreviewObjectUrls = new Map();

	function releaseMediaDerivativePreviewUrl(image, loaded) {
		const active = mediaDerivativePreviewObjectUrls.get(image);
		if (!active) {
			return;
		}
		mediaDerivativePreviewObjectUrls.delete(image);
		URL.revokeObjectURL(active.url);
		if (typeof active.settle === 'function') {
			active.settle(loaded === true);
		}
	}

	function revokeMediaDerivativePreviewUrls(root) {
		mediaDerivativePreviewObjectUrls.forEach((active, image) => {
			if (!root || !image.isConnected || root === image || root.contains(image)) {
				releaseMediaDerivativePreviewUrl(image, false);
			}
		});
	}

	function mediaDerivativeLocalReviewTransport(localReview) {
		localReview = localReview && typeof localReview === 'object' ? localReview : {};
		const artifact = localReview.artifact && typeof localReview.artifact === 'object' ? localReview.artifact : {};
		const expectedArtifactKeys = [
			'artifact_id', 'expires_at', 'mime_type', 'format', 'width', 'height',
			'filesize_bytes', 'sha256', 'suggested_filename', 'filename_basis', 'processing_warnings', 'transform_facts'
		];
		if (localReview.method !== 'POST' || Object.keys(artifact).length !== expectedArtifactKeys.length || !expectedArtifactKeys.every((key) => Object.prototype.hasOwnProperty.call(artifact, key))) {
			return null;
		}
		if (!/^art_[0-9a-f]{32}$/.test(String(artifact.artifact_id || ''))) {
			return null;
		}
		try {
			const endpoint = new URL(String(localReview.endpoint || ''), window.location.href);
			if (
				endpoint.origin !== window.location.origin
				|| endpoint.username !== ''
				|| endpoint.password !== ''
				|| endpoint.search !== ''
				|| endpoint.hash !== ''
				|| !endpoint.pathname.endsWith('/media-derivative-local-review/' + encodeURIComponent(String(artifact.artifact_id)))
			) {
				return null;
			}
			return { endpoint: endpoint.toString(), artifact };
		} catch (error) {
			return null;
		}
	}

	function mediaDerivativeLocalReviewVerified(state) {
		const transport = state ? mediaDerivativeLocalReviewTransport(state.localReview) : null;
		const derivative = state && state.derivative && typeof state.derivative === 'object' ? state.derivative : {};
		return Boolean(
			state
			&& state.localReviewStatus === 'verified'
			&& transport
			&& derivative.artifact_id
			&& transport.artifact.artifact_id === derivative.artifact_id
			&& transport.artifact.expires_at === derivative.expires_at
		);
	}

	function syncWatermarkTemplateSelection(form) {
		const select = form.querySelector('[data-toolbox-watermark-template]');
		const definitionField = form.querySelector('[data-toolbox-watermark-template-definition]');
		const logoUrlField = form.querySelector('[data-toolbox-watermark-template-logo-url]');
		const option = select instanceof HTMLSelectElement && select.selectedIndex >= 0 ? select.options[select.selectedIndex] : null;
		if (definitionField instanceof HTMLInputElement) {
			definitionField.value = option ? String(option.getAttribute('data-watermark-definition') || '') : '';
		}
		if (logoUrlField instanceof HTMLInputElement) {
			logoUrlField.value = option ? String(option.getAttribute('data-watermark-logo-url') || '') : '';
		}
	}

	function renderWatermarkEffect(effect, watermark, logoUrl) {
		clearNode(effect);
		effect.classList.remove('is-logo');
		effect.removeAttribute('style');
		effect.setAttribute('data-position', String(watermark.position || 'bottom_right'));
		effect.style.setProperty('--watermark-margin', String(Math.max(0, Math.min(40, Number(watermark.margin_px ?? 18)))) + 'px');
		effect.style.opacity = String(Math.max(0, Math.min(1, Number(watermark.opacity ?? 0.8))));
		if (watermark.type === 'text') {
			effect.textContent = String(watermark.text || 'AI');
			effect.style.color = String(watermark.color || '#FFFFFF');
			effect.style.background = String(watermark.background || 'rgba(0,0,0,0.35)');
			effect.style.fontSize = String(Math.max(12, Math.min(32, Math.round(Number(watermark.font_size || 28) / 2)))) + 'px';
			return;
		}
		effect.classList.add('is-logo');
		effect.style.width = String(Math.max(14, Math.min(45, Number(watermark.scale_percent || 18)))) + '%';
		if (logoUrl) {
			const logo = el('img');
			logo.src = logoUrl;
			logo.alt = t('Configured watermark logo');
			effect.appendChild(logo);
		} else {
			effect.textContent = t('Logo not configured');
		}
	}

	function updateMediaDerivativeSubmitState(form, state) {
		const submitButton = form.querySelector('[data-toolbox-submit-media-proposal]');
		if (submitButton instanceof HTMLButtonElement) {
			submitButton.disabled = !(state && state.proposalPayload && mediaDerivativeLocalReviewVerified(state));
		}
	}

	async function loadMediaDerivativePreviewImage(image, transport) {
		const response = await fetch(transport.endpoint, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Accept': 'image/avif,image/webp,image/png,image/jpeg',
				'Content-Type': 'application/json',
				'X-WP-Nonce': config.nonce || '',
			},
			body: JSON.stringify({ artifact: transport.artifact }),
		});
		if (!response.ok) {
			const errorPayload = await response.clone().json().catch(() => ({}));
			throw Object.assign({ status: response.status }, errorPayload || {});
		}
		const contentType = String(response.headers.get('content-type') || '').split(';')[0].trim().toLowerCase();
		if (!['image/avif', 'image/jpeg', 'image/png', 'image/webp'].includes(contentType)) {
			throw new Error('Verified local review returned an unsupported image type.');
		}
		const blob = await response.blob();
		if (!image.isConnected || blob.size < 1) {
			return false;
		}

		releaseMediaDerivativePreviewUrl(image, false);
		const objectUrl = URL.createObjectURL(blob);
		return await new Promise((resolve) => {
			mediaDerivativePreviewObjectUrls.set(image, { url: objectUrl, settle: resolve });
			image.addEventListener('load', () => releaseMediaDerivativePreviewUrl(image, true), { once: true });
			image.addEventListener('error', () => releaseMediaDerivativePreviewUrl(image, false), { once: true });
			image.src = objectUrl;
			if (!image.isConnected) {
				releaseMediaDerivativePreviewUrl(image, false);
			}
		});
	}

	function startMediaDerivativePreviewImage(image, localReview, onLoaded, onError) {
		const transport = mediaDerivativeLocalReviewTransport(localReview);
		if (!transport) {
			return false;
		}
		loadMediaDerivativePreviewImage(image, transport)
			.then((loaded) => {
				if (loaded && typeof onLoaded === 'function') {
					onLoaded();
				} else if (!loaded && typeof onError === 'function') {
					onError();
				}
			})
			.catch((error) => {
				releaseMediaDerivativePreviewUrl(image, false);
				if (typeof onError === 'function') {
					onError(error);
				}
			});
		return true;
	}

	function cloudStatus(payload) {
		const cloudRun = payload && payload.cloud_run ? payload.cloud_run : payload && payload.cloud_result ? payload.cloud_result : payload;
		if (!cloudRun || typeof cloudRun !== 'object') {
			return '';
		}
		return String(cloudRun.status || (cloudRun.data && cloudRun.data.status) || '');
	}

	function initProcessedImageTools(chatForm = null, intent = null, onReceipt = null, lock = null) {
		(chatForm ? [chatForm] : document.querySelectorAll('[data-toolbox-processed-image]')).forEach((form) => {
			const task = form.dataset.toolboxProcessedImage;
			const fieldset = form.querySelector('fieldset');
			const preview = form.querySelector('[data-processed-preview]');
			const save = form.querySelector('[data-processed-save]');
			const status = form.querySelector('[data-processed-status]');
			const comparison = form.querySelector('[data-processed-comparison]');
			const storage = form.querySelector('[data-processed-storage]');
			const replace = (!chatForm || intent?.measured_preview === true) ? form.querySelector('[data-processed-replace]') : null;
			const destinationOptions = form.querySelector('[data-processed-destination-options]');
			const destination = form.querySelector('[data-processed-destination]');
			const receipt = form.querySelector('[data-processed-chat-receipt]');
			const defaultSaveLabel = save.textContent;
			const inspection = form.querySelector('[data-processed-inspection]');
			const reviewThreshold = Number(inspection?.dataset.threshold);
			const measuredPreview = intent?.measured_preview === true;
			let sourceCheck = null;
			const imageFacts = (data, requireBytes = true) => {
				if (data?.type !== 'image' || !data.nonces?.update || typeof data.mime !== 'string' || ![data.width, data.height, ...(requireBytes ? [data.filesizeInBytes] : [])].every(value => Number.isSafeInteger(value) && value > 0)) {
					throw new Error(inspection.dataset.unavailable);
				}
				return { bytes: data.filesizeInBytes, width: data.width, height: data.height, mime: data.mime };
			};
			if (measuredPreview) {
				preview.textContent = t('Send to Cloud and generate preview');
			}
			const updateDestination = () => {
				if (!replace) return;
				save.textContent = replace.checked ? t('Request replacement') : (chatForm ? defaultSaveLabel : t('Request save as new media'));
				destination.textContent = replace.checked
					? t('After approval, replace this image and retain the original files for 7 days, then clean up files with no detected site references. Other uses are affected. External references cannot be checked; review them before replacement.')
					: t('Save as a new Media Library image; keep the original and article references unchanged.');
			};
			updateDestination();
			const resetChatDestination = () => {
				if (!chatForm || !replace || !destinationOptions) return;
				replace.checked = false;
				destinationOptions.hidden = true;
				updateDestination();
			};
			let selected = null;
			let reviewed = null;
			let pending = null;
			let busy = false;
			let expiryTimer;
			const backupNode = form.querySelector('[data-processed-backup]');
			const backupStatus = form.querySelector('[data-processed-backup-status]');
			const restore = form.querySelector('[data-processed-restore]');
			const retryBackup = form.querySelector('[data-processed-backup-retry]');
			const authorizeBackup = form.querySelector('[data-processed-backup-authorize]');
			const backupAbility = 'npcink-abilities-toolkit/list-media-backups';
			let restoreInput = null;
			let backupRequest = 0;
			const refreshBackup = async (authorize = false) => {
				if (!selected) return;
				const attachmentId = Number(selected.id);
				const request = ++backupRequest;
				restoreInput = null;
				restore.hidden = true;
				retryBackup.hidden = true;
				if (authorizeBackup) authorizeBackup.hidden = true;
				backupNode.hidden = false;
				backupStatus.textContent = t('Reading original image recovery status...');
				try {
					const read = { ability_id: backupAbility, input: { attachment_id: attachmentId } };
					if (authorize) {
						const grant = await postJson(config.adapterRestUrl, 'read-requests', {
							...read, data_classes: ['media'], bounds: { one_time: true }, purpose: t('Read the recovery status of the selected image only.'),
						});
						if (request !== backupRequest) return;
						const id = grant?.request_id;
						if (typeof id !== 'string' || !/^[A-Za-z0-9_-]{1,100}$/.test(id)) throw new Error(t('Original image recovery status is unavailable.'));
						await postJson(config.coreRestUrl, 'read-requests/' + encodeURIComponent(id) + '/approve', {});
						if (request !== backupRequest) return;
						read.read_request_id = id;
					}
					const response = await postJson(config.adapterRestUrl, 'run-read-ability', read);
					if (request !== backupRequest) return;
					const data = planDataFromEnvelope(response);
					if (!data || !Array.isArray(data.backups)) throw new Error(t('Original image recovery status is unavailable.'));
					const rows = data.backups.filter(row => row.temporary_backup && row.temporary_backup.policy === 'temporary_7_days.v1');
					if (!rows.length) { backupNode.hidden = true; return; }
					const latest = rows[rows.length - 1];
					const receipt = latest.temporary_backup;
					const deadline = new Date(receipt.expires_at_gmt).toLocaleString();
					const messages = [];
					if (latest.operation === 'restore_media_backup') messages.push(t('The original image has been restored.'));
					if (receipt.state === 'cleaned') messages.push(t('Old image files cleaned up. Space released:') + ' ' + (formatMediaBytes(receipt.removed_bytes) || '0 B'));
					else if (Date.parse(receipt.expires_at_gmt) > Date.now()) messages.push((latest.operation === 'restore_media_backup' ? t('Previous processed version retained until:') : t('Original image recoverable until:')) + ' ' + deadline);
					else messages.push(t('The recovery period ended. Cleanup runs during WordPress maintenance.'));
					const reasons = new Set(rows.flatMap(row => row.temporary_backup.blocked_reasons || []));
					const reasonText = {
						file_changed: t('An old file changed or is missing; it was kept for review.'),
						another_attachment: t('An old file is used by another media item; it was kept.'),
						another_recovery: t('An old file is needed by another recovery; it was kept.'),
						local_reference: t('An old file still has a site reference; it was kept.'),
						reference_check_unavailable: t('File references could not be verified; cleanup was stopped.'),
						state_changed: t('Image state changed during cleanup; cleanup was stopped.'),
						delete_failed: t('An old file could not be deleted; maintenance will retry.'),
					};
					for (const reason of reasons) messages.push(reasonText[reason] || t('Some old files were kept for review.'));
					const retained = rows.filter(row => row.temporary_backup.state === 'blocked').reduce((sum, row) => sum + Number(row.temporary_backup.retained_bytes || 0), 0);
					if (retained) messages.push(t('Old files still retained:') + ' ' + formatMediaBytes(retained));
					backupStatus.textContent = messages.join(' ');
					if (receipt.restorable && latest.file_exists && latest.operation !== 'restore_media_backup') {
						restoreInput = { attachment_id: attachmentId, backup_id: latest.backup_id, dry_run: true, commit: false };
						restore.hidden = false;
					}
				} catch (error) {
					if (request !== backupRequest) return;
					if (!authorize && authorizeBackup && config.coreRestUrl && error?.code === 'npcink_openclaw_adapter_core_read_authorization_required') {
						backupStatus.textContent = t('Reading recovery status requires your approval. This does not restore or change the image.');
						authorizeBackup.hidden = false;
						return;
					}
					backupStatus.textContent = t('Original image recovery status is unavailable.');
					retryBackup.hidden = false;
				}
			};
			retryBackup?.addEventListener('click', () => refreshBackup());
			authorizeBackup?.addEventListener('click', () => {
				if (!authorizeBackup.hidden) refreshBackup(true);
			});
			restore?.addEventListener('click', async () => {
				if (busy || !restoreInput) return;
				const input = Object.assign({}, restoreInput);
				busy = true;
				fieldset.disabled = true;
				try {
					const bridge = await postJson(config.adapterRestUrl, 'proposals', { ability_id: 'npcink-abilities-toolkit/restore-media-backup', input, title: t('Restore original image') });
					const id = proposalIdFromResponse(proposalFromPlanResponse(bridge));
					if (!id) throw new Error(t('The save request did not return a review reference.'));
					backupStatus.textContent = t('Restore request submitted. The image is unchanged until approval.');
					backupStatus.appendChild(document.createTextNode(' '));
					backupStatus.appendChild(createLink(config.coreAdminUrl + '&proposal_id=' + encodeURIComponent(id), 'Open in Core review'));
					restore.hidden = true;
					restoreInput = null;
				} catch (error) { backupStatus.textContent = formatErrorMessage(error); }
				finally { busy = false; fieldset.disabled = false; }
			});

			const reset = () => {
				clearTimeout(expiryTimer);
				resetChatDestination();
				revokeMediaDerivativePreviewUrls(form);
				reviewed = null;
				pending = null;
				save.hidden = true;
				save.disabled = true;
				comparison.hidden = true;
				storage.hidden = true;
				status.textContent = '';
				if (receipt) receipt.textContent = '';
				preview.disabled = !selected || Boolean(inspection && !sourceCheck);
				preview.classList.add('button-primary');
			};
			const choose = (image) => {
				if (!image || image.type !== 'image' || !Number.isSafeInteger(Number(image.id)) || Number(image.id) < 1) return false;
				selected = image;
				sourceCheck = null;
				reset();
				form.querySelector('[data-processed-selection]').textContent = selected.filename || selected.title || String(selected.id);
				if (backupNode) refreshBackup();
				if (inspection) {
					try {
						const data = imageFacts(image, !measuredPreview);
						sourceCheck = data;
						const facts = [`${data.width} × ${data.height} px`, data.mime.split('/').pop().toUpperCase()];
						if (!measuredPreview) {
							facts.unshift(formatMediaBytes(data.bytes));
							facts.push((data.bytes >= reviewThreshold ? inspection.dataset.above : inspection.dataset.below) + ' ' + formatMediaBytes(reviewThreshold));
						}
						inspection.textContent = facts.join(' · ');
						preview.disabled = false;
					} catch (_) { inspection.textContent = inspection.dataset.unavailable; }
				}
				return true;
			};
			const chooseButton = form.querySelector('[data-processed-choose]');
			if (intent?.context_bound) chooseButton.hidden = true;
			chooseButton.addEventListener('click', () => {
				if (busy || !window.wp || !wp.media) { return; }
				const frame = wp.media({ title: t('Choose image'), library: { type: 'image' }, multiple: false });
				frame.on('select', () => {
					if (form.isConnected) choose(frame.state().get('selection').first()?.toJSON());
				});
				frame.open();
			});
			if (chatForm && intent) {
				if (['original', 'webp', 'avif', 'jpeg', 'png'].includes(intent.format)) form.elements.format.value = intent.format;
				if (Number.isSafeInteger(intent.attachment_id) && intent.attachment_id > 0 && window.wp?.media) {
					inspection.textContent = inspection.dataset.checking;
					const item = window.wp.media.attachment(intent.attachment_id);
					item.fetch().done(() => { if (form.isConnected && !selected && !choose(item.toJSON())) inspection.textContent = inspection.dataset.unavailable; })
						.fail(() => { if (form.isConnected && !selected) inspection.textContent = inspection.dataset.unavailable; });
				}
			}
			const optionsChanged = (event) => {
				if (event.target === replace) { updateDestination(); return; }
				reset();
			};
			form.addEventListener('input', optionsChanged);
			form.addEventListener('change', optionsChanged);
			form.addEventListener('submit', async (event) => {
				event.preventDefault();
				if (busy || !selected || (inspection && !sourceCheck) || !form.isConnected || !form.reportValidity()) { return; }
				busy = true;
				lock?.(true);
				fieldset.disabled = true;
				save.hidden = true;
				resetChatDestination();
				reviewed = null;
				if (receipt) receipt.textContent = '';
				status.textContent = t('Generating preview. The original is unchanged.');
				try {
					if (!pending) {
						const input = { attachment_id: selected.id, quality: Number(form.elements.quality.value) };
						if (task === 'watermark') {
							const option = form.elements.template.selectedOptions[0];
							Object.assign(input, JSON.parse(option.getAttribute('data-watermark-definition') || '{}'));
						} else {
							input.preferred_format = form.elements.format.value;
						}
						pending = await postJson(config.restUrl, 'processed-image-preview', { task, input });
					}
					const result = await waitForMediaDerivativeResult(pending.run_id);
					if (!form.isConnected) return;
					const localReview = localReviewFromResult(result);
					const transport = mediaDerivativeLocalReviewTransport(localReview);
					const artifact = transport && transport.artifact;
					if (!artifact || pending.source_attachment_id !== Number(selected.id) || artifact.transform_facts.source_checksum !== pending.source_media_fingerprint || artifact.transform_facts.watermark_applied !== (task === 'watermark') || artifact.transform_facts.crop_applied || artifact.transform_facts.resize_applied || Date.parse(artifact.expires_at) <= Date.now()) {
						throw new Error(t('The preview is unavailable or no longer matches this image. Generate it again.'));
					}
					if (inspection && ((measuredPreview ? pending.source_filesize_bytes : sourceCheck.bytes) !== artifact.transform_facts.source_filesize_bytes || sourceCheck.width !== artifact.transform_facts.source_width || sourceCheck.height !== artifact.transform_facts.source_height)) {
						preview.disabled = true;
						sourceCheck = null;
						inspection.textContent = inspection.dataset.changed;
						throw new Error(inspection.dataset.changed);
					}
					if (measuredPreview && (form.elements.format.value === 'original' ? artifact.mime_type !== sourceCheck.mime : artifact.format !== form.elements.format.value)) {
						throw new Error(t('The preview does not match the requested format.'));
					}
					if (measuredPreview && (artifact.width !== sourceCheck.width || artifact.height !== sourceCheck.height)) {
						throw new Error(t('The preview is unavailable or no longer matches this image. Generate it again.'));
					}
					form.querySelector('[data-processed-original]').src = selected.url;
					comparison.hidden = false;
					if (!await loadMediaDerivativePreviewImage(form.querySelector('[data-processed-result]'), transport)) {
						throw new Error(t('The processed preview could not be displayed.'));
					}
					reviewed = { source_attachment_id: Number(selected.id), expected_source_media_fingerprint: pending.source_media_fingerprint, derivative_artifact: artifact, dry_run: true, commit: false, idempotency_key: 'media-import-' + artifact.artifact_id };
					storage.textContent = t('Original') + ': ' + formatMediaBytes(artifact.transform_facts.source_filesize_bytes) + ' → ' + t('Processed copy') + ': ' + formatMediaBytes(artifact.filesize_bytes);
					if (receipt) storage.textContent += ' · ' + String(artifact.format).toUpperCase();
					if (measuredPreview) {
						const before = artifact.transform_facts.source_filesize_bytes;
						const after = artifact.filesize_bytes;
						const percent = new Intl.NumberFormat(undefined, { style: 'percent', maximumFractionDigits: 2, signDisplay: 'exceptZero' }).format((after - before) / before);
						storage.textContent = `${sourceCheck.mime.split('/').pop().toUpperCase()} ${before.toLocaleString()} B → ${artifact.format.toUpperCase()} ${after.toLocaleString()} B (${percent}) · ${artifact.width} × ${artifact.height} px · ${t('Quality')}: ${form.elements.quality.value}. ${t('Saving a copy keeps the original and adds to site storage.')}`;
					}
					if (task === 'compression' && artifact.filesize_bytes >= artifact.transform_facts.source_filesize_bytes) {
						storage.textContent += ' ' + t('This result is not smaller than the original. Saving it will not reduce the image file size.');
					}
					storage.hidden = false;
					if (chatForm && replace && destinationOptions) destinationOptions.hidden = false;
					save.hidden = false;
					save.disabled = false;
					preview.classList.remove('button-primary');
					status.textContent = receipt ? receipt.dataset.ready : t('Compare both images. Request saving only if the result is suitable.');
					if (artifact.processing_warnings.length) {
						status.textContent += ' ' + artifact.processing_warnings.join(' · ');
					}
					expiryTimer = setTimeout(() => { reviewed = null; pending = null; resetChatDestination(); save.disabled = true; status.textContent = t('This preview expired. Generate a new preview before saving.'); }, Math.max(0, Date.parse(artifact.expires_at) - Date.now()));
				} catch (error) {
					status.textContent = formatErrorMessage(error) + (pending && pending.run_id ? ' · ' + pending.run_id : '');
					// A timeout may resume this existing run; a terminal failure needs a fresh preview.
					if (!isMediaDerivativePollTimeout(error)) { pending = null; }
				} finally {
					busy = false;
					fieldset.disabled = false;
					lock?.(false);
				}
			});
			save.addEventListener('click', async () => {
				if (busy || !reviewed || !form.isConnected) { return; }
				if (Date.parse(reviewed.derivative_artifact.expires_at) <= Date.now()) { reset(); status.textContent = t('This preview expired. Generate a new preview before saving.'); return; }
				const replacing = Boolean(replace?.checked);
				const input = replacing ? {
					attachment_id: reviewed.source_attachment_id,
					expected_current_media_fingerprint: reviewed.expected_source_media_fingerprint,
					backup_lifecycle: 'temporary_7_days.v1',
					derivative_artifact: reviewed.derivative_artifact,
					dry_run: true, commit: false,
					idempotency_key: 'media-replace-' + reviewed.derivative_artifact.artifact_id,
				} : reviewed;
				busy = true;
				lock?.(true);
				fieldset.disabled = true;
				save.disabled = true;
				status.textContent = replacing ? t('Submitting the image replacement request...') : t('Submitting the new media save request...');
				let submittedId = '';
				try {
					const bridge = await postJson(config.adapterRestUrl, 'proposals', {
						ability_id: replacing ? 'npcink-abilities-toolkit/adopt-cloud-media-derivative' : 'npcink-abilities-toolkit/import-cloud-media-derivative',
						title: replacing ? t('Replace image with reviewed result') : t('Save processed image as new media'),
						summary: replacing ? t('Replace the selected attachment, back up the original and repair recognized article image URLs. Review all affected uses before approval.') : t('Create a new attachment from the reviewed result. Preserve the original and all article references.'),
						input,
					});
					const proposal = proposalFromPlanResponse(bridge);
					const id = proposalIdFromResponse(proposal);
					if (!id) { throw new Error(t('The save request did not return a review reference.')); }
					submittedId = id;
					clearTimeout(expiryTimer);
					if (receipt && !replacing) {
						const execution = await postJson(config.adapterRestUrl, 'proposals/' + encodeURIComponent(id) + '/approve-and-execute', {});
						const output = execution?.result;
						const savedId = output?.attachment_id;
						if (execution?.success !== true || execution.executed_count !== 1 || execution.failed_count !== 0 || output?.dry_run !== false || output.original_preserved !== true || output.source_attachment_id !== input.source_attachment_id || !Number.isSafeInteger(savedId) || savedId < 1 || savedId === input.source_attachment_id) {
							throw new Error(receipt.dataset.unverified);
						}
						const editUrl = new URL(receipt.dataset.editBase);
						editUrl.searchParams.set('post', savedId);
						const artifact = input.derivative_artifact;
						status.textContent = receipt.dataset.checking;
						try {
							const attachment = window.wp.media.attachment(savedId);
							await attachment.fetch({ timeout: 12000 });
							const saved = imageFacts(attachment.toJSON());
							if (saved.bytes !== artifact.filesize_bytes || saved.width !== artifact.width || saved.height !== artifact.height || saved.mime !== artifact.mime_type) throw new Error(receipt.dataset.checkFailed);
							receipt.textContent = receipt.dataset.success + ' ' + [formatMediaBytes(artifact.transform_facts.source_filesize_bytes) + ' → ' + formatMediaBytes(saved.bytes), saved.mime.split('/').pop().toUpperCase(), `${saved.width} × ${saved.height} px`].join(' · ') + '. ';
							storage.hidden = true;
						} catch (_) { receipt.textContent = receipt.dataset.checkFailed + ' '; }
						onReceipt?.(receipt.textContent.trim() + ' #' + savedId);
						const link = createLink(editUrl.href, receipt.dataset.editLabel);
						link.target = '_blank';
						link.rel = 'noopener noreferrer';
						receipt.appendChild(link);
						status.textContent = '';
						pending = null;
						reviewed = null;
						save.hidden = true;
						preview.disabled = true;
						return;
					}
					status.textContent = replacing ? t('Replacement request submitted. The original is unchanged until approval. Continue in Core review before the preview expires.') : t('Save request submitted. The new image has not been added to the Media Library yet. Continue in Core review before the preview expires.');
					status.appendChild(document.createTextNode(' '));
					status.appendChild(createLink(config.coreAdminUrl + '&proposal_id=' + encodeURIComponent(id), 'Open in Core review'));
					reviewed = null;
					save.hidden = true;
					resetChatDestination();
				} catch (error) {
					if (receipt && !replacing) {
						clearTimeout(expiryTimer);
						reviewed = null;
						pending = null;
						save.hidden = true;
						preview.disabled = true;
						status.textContent = '';
						receipt.textContent = receipt.dataset.unverified;
						onReceipt?.(receipt.textContent);
						if (submittedId) {
							receipt.appendChild(document.createTextNode(' '));
							receipt.appendChild(createLink(config.coreAdminUrl + '&proposal_id=' + encodeURIComponent(submittedId), 'Open in Core review'));
						}
						return;
					}
					status.textContent = formatErrorMessage(error);
					save.disabled = !reviewed;
				} finally {
					busy = false;
					fieldset.disabled = false;
					lock?.(false);
				}
			});
		});
	}

	function mediaDerivativeInput(form) {
		syncWatermarkTemplateSelection(form);
		const raw = serialize(form);
		const input = {};
		['attachment_id', 'quality'].forEach((key) => {
			if (raw[key] !== undefined && raw[key] !== null && String(raw[key]).trim() !== '') {
				input[key] = raw[key];
			}
		});
		if (raw.target_format !== undefined && raw.target_format !== null && String(raw.target_format).trim() !== '') {
			input.preferred_format = raw.target_format;
		}
		if (raw.max_width !== undefined && raw.max_width !== null && String(raw.max_width).trim() !== '') {
			input.target_max_width = raw.max_width;
		}
		Object.assign(input, mediaDerivativeCropInput(raw));
		Object.assign(input, mediaDerivativeWatermarkInput(raw));
		return input;
	}

	function mediaDetailsInput(form) {
		const raw = serialize(form);
		const details = {};
		const fields = {
			media_title: 'title',
			media_alt: 'alt',
			media_caption: 'caption',
			media_description: 'description',
			media_source_type: 'source_type',
		};
		Object.keys(fields).forEach((field) => {
			const value = raw[field];
			if (value !== undefined && value !== null && String(value).trim() !== '') {
				details[fields[field]] = String(value).trim();
			}
		});
		return details;
	}

	function hasReviewedMediaDetails(details) {
		return details && typeof details === 'object' && Object.keys(details).length > 0;
	}

	function mediaDerivativeWatermarkInput(raw) {
		raw = raw || {};
		const template = String(raw.watermark_template || 'custom');
		if (template === 'none') {
			return {};
		}
		if (template !== 'custom' && raw.watermark_template_definition) {
			try {
				const definition = JSON.parse(String(raw.watermark_template_definition));
				if (definition && definition.watermark && typeof definition.watermark === 'object') {
					const input = { watermark: Object.assign({}, definition.watermark) };
					const attachmentId = parseInt(definition.watermark_attachment_id, 10) || 0;
					if (attachmentId > 0) {
						input.watermark_attachment_id = attachmentId;
					}
					return input;
				}
			} catch (error) {
				// Fall through to the bounded built-in/default behavior.
			}
		}
		if (template === 'subtle_text' || template === 'prominent_text') {
			const prominent = template === 'prominent_text';
			return {
				watermark: {
					type: 'text',
					text: String(raw.watermark_text || 'AI').trim().slice(0, 64) || 'AI',
					position: 'bottom_right',
					opacity: prominent ? 0.88 : 0.55,
					font_size: prominent ? 48 : 28,
					color: '#FFFFFF',
					background: prominent ? 'rgba(0,0,0,0.55)' : 'rgba(0,0,0,0.25)',
					margin_px: prominent ? 24 : 18,
				},
			};
		}
		if (template === 'logo_corner') {
			const attachmentId = parseInt(raw.watermark_attachment_id, 10) || 0;
			const logoInput = {
				watermark: {
					type: 'image',
					position: 'bottom_right',
					opacity: 0.8,
					scale_percent: 18,
					margin_px: 24,
				},
			};
			if (attachmentId > 0) {
				logoInput.watermark_attachment_id = attachmentId;
			}
			return logoInput;
		}
		let mode = template === 'custom' ? String(raw.watermark_mode || 'text') : 'default';
		if (mode === 'default') {
			if (String(raw.watermark_policy_enabled || '') !== '1') {
				return {};
			}
			mode = String(raw.watermark_policy_type || 'image');
		}
		if (mode === 'off') {
			return {};
		}
		if (mode !== 'text' && mode !== 'image' && mode !== 'override') {
			return {};
		}

		const opacity = clampInteger(raw.watermark_opacity, 80, 0, 100) / 100;
		const margin = clampInteger(raw.watermark_margin, 24, 0, 1000);
		const position = String(raw.watermark_position || 'bottom_right');
		if (mode === 'text') {
			const text = String(raw.watermark_text || 'AI').trim().slice(0, 64) || 'AI';
			const background = raw.watermark_background_color
				? hexColorToRgba(raw.watermark_background_color, clampInteger(raw.watermark_background_opacity, 35, 0, 100) / 100)
				: String(raw.watermark_background || 'rgba(0,0,0,0.35)').trim() || 'rgba(0,0,0,0.35)';
			return {
				watermark: {
					type: 'text',
					text,
					position,
					opacity,
					font_size: clampInteger(raw.watermark_font_size, 48, 8, 256),
					color: String(raw.watermark_color || '#FFFFFF').trim() || '#FFFFFF',
					background,
					margin_px: margin,
				},
			};
		}

		const imageInput = {
			watermark: {
				type: 'image',
				position,
				opacity,
				scale_percent: clampInteger(raw.watermark_scale, 20, 1, 100),
				margin_px: margin,
			},
		};
		const watermarkAttachmentId = parseInt(raw.watermark_attachment_id, 10);
		if (!Number.isNaN(watermarkAttachmentId) && watermarkAttachmentId > 0) {
			imageInput.watermark_attachment_id = watermarkAttachmentId;
		}
		return imageInput;
	}

	function hexColorToRgba(value, alpha) {
		const normalized = String(value || '#000000').trim().replace(/^#/, '');
		const hex = /^[0-9a-f]{6}$/i.test(normalized) ? normalized : '000000';
		const red = parseInt(hex.slice(0, 2), 16);
		const green = parseInt(hex.slice(2, 4), 16);
		const blue = parseInt(hex.slice(4, 6), 16);
		return 'rgba(' + red + ',' + green + ',' + blue + ',' + Math.max(0, Math.min(1, Number(alpha) || 0)).toFixed(2) + ')';
	}

	function mediaDerivativeCropInput(raw) {
		raw = raw || {};
		const aspectRatio = String(raw.crop_aspect_ratio || '').trim();
		if (!aspectRatio) {
			return {};
		}
		const allowedRatios = ['16:9', '4:3', '1:1', '3:4', '9:16'];
		const ratio = allowedRatios.includes(aspectRatio) ? aspectRatio : '16:9';
		const allowedPositions = ['top_left', 'top', 'top_right', 'left', 'center', 'right', 'bottom_left', 'bottom', 'bottom_right'];
		const position = allowedPositions.includes(String(raw.crop_position || 'center')) ? String(raw.crop_position || 'center') : 'center';
		return {
			crop: {
				type: 'aspect_ratio',
				aspect_ratio: ratio,
				position,
			},
		};
	}

	function clampInteger(value, fallback, min, max) {
		const parsed = parseInt(value, 10);
		const integer = Number.isNaN(parsed) ? fallback : parsed;
		return Math.max(min, Math.min(max, integer));
	}

	function mediaDerivativeWatermarkLabel(input) {
		if (!input || typeof input !== 'object') {
			return '';
		}
		if (input.watermark && typeof input.watermark === 'object') {
			const watermark = input.watermark;
			if (watermark.type === 'text') {
				return [
					'Text "' + String(watermark.text || 'AI') + '"',
					watermark.position ? formatLabel(watermark.position) : '',
					watermark.opacity !== undefined ? String(Math.round(Number(watermark.opacity) * 100)) + '% opacity' : '',
					watermark.font_size ? String(watermark.font_size) + 'px font' : '',
					watermark.margin_px !== undefined ? String(watermark.margin_px) + 'px margin' : '',
				].filter(Boolean).join(' · ');
			}
			return [
				'Image logo',
				watermark.position ? formatLabel(watermark.position) : '',
				watermark.opacity !== undefined ? String(Math.round(Number(watermark.opacity) * 100)) + '% opacity' : '',
				watermark.scale_percent ? String(watermark.scale_percent) + '% scale' : '',
				watermark.margin_px !== undefined ? String(watermark.margin_px) + 'px margin' : '',
			].filter(Boolean).join(' · ');
		}
		return 'Toolbox default';
	}

	function mediaDerivativeCropLabel(input) {
		if (!input || typeof input !== 'object' || !input.crop || typeof input.crop !== 'object') {
			return '';
		}
		const crop = input.crop;
		return [
			crop.aspect_ratio ? String(crop.aspect_ratio) : '',
			crop.position ? formatLabel(crop.position) : '',
		].filter(Boolean).join(' · ');
	}

	function dimensionsFromText(value, fallbackWidth, fallbackHeight) {
		const parts = String(value || '').toLowerCase().split('x');
		const width = parseInt(parts[0] || String(fallbackWidth || 0), 10) || fallbackWidth || 0;
		const height = parseInt(parts[1] || parts[0] || String(fallbackHeight || 0), 10) || fallbackHeight || 0;
		return { width, height };
	}

	function localDateString(date) {
		const pad = (number) => String(number).padStart(2, '0');
		return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());
	}

	function monthBounds(offset) {
		const now = new Date();
		const start = new Date(now.getFullYear(), now.getMonth() + offset, 1);
		const end = new Date(now.getFullYear(), now.getMonth() + offset + 1, 0);
		return {
			date_from: localDateString(start),
			date_to: localDateString(end),
		};
	}

	function resolveMediaBatchScopePreset(raw) {
		raw = raw || {};
		const preset = String(raw.batch_scope_preset || 'current_month');
		let scope = {};
		if (preset === 'current_month') {
			scope = monthBounds(0);
		} else if (preset === 'previous_month') {
			scope = monthBounds(-1);
		} else if (preset === 'custom') {
			scope = {};
		}

		if (raw.batch_date_from) {
			scope.date_from = String(raw.batch_date_from);
		}
		if (raw.batch_date_to) {
			scope.date_to = String(raw.batch_date_to);
		}
		return scope;
	}

	function resolveMediaBatchRecipeDefaults(raw) {
		raw = raw || {};
		const recipe = String(raw.batch_recipe || 'smart_optimize');
		const selectedFormat = String(raw.batch_target_format || 'webp');
		if (recipe === 'resize_only') {
			return {
				recipe,
				target_format: 'original',
				exclude_formats: 'gif,svg',
				min_dimensions: '800x800',
			};
		}
		if (recipe === 'convert_format') {
			return {
				recipe,
				target_format: selectedFormat,
				exclude_formats: selectedFormat + ',gif,svg',
				min_dimensions: '0x0',
			};
		}
		if (recipe === 'watermark') {
			return {
				recipe,
				target_format: selectedFormat,
				exclude_formats: 'gif,svg',
				min_dimensions: '0x0',
			};
		}
		return {
			recipe,
			target_format: selectedFormat || 'webp',
			exclude_formats: 'webp,gif,svg',
			min_dimensions: '800x800',
		};
	}

	function syncMediaBatchFixedFlow(form) {
		const recipeField = form.querySelector('[name="batch_recipe"]');
		const formatField = form.querySelector('[name="batch_target_format"]');
		if (recipeField instanceof HTMLSelectElement && formatField instanceof HTMLSelectElement) {
			if (recipeField.value === 'resize_only') {
				formatField.value = 'original';
			} else if (recipeField.value === 'smart_optimize' && formatField.value === 'original') {
				formatField.value = 'webp';
			}
		}

		const scopeField = form.querySelector('[name="batch_scope_preset"]');
		const advanced = form.querySelector('.npcink-toolbox__advanced-filters');
		if (scopeField instanceof HTMLSelectElement && advanced instanceof HTMLDetailsElement && scopeField.value === 'custom') {
			advanced.open = true;
		}
	}

	function mediaDerivativeBatchPlanInput(form) {
		const raw = serialize(form);
		const preset = String(raw.batch_scope_preset || 'one_month');
		const now = new Date();
		const start = new Date(now.getFullYear(), now.getMonth(), now.getDate());
		if (preset === 'one_month') {
			start.setMonth(start.getMonth() - 1);
		} else if (preset === 'three_months') {
			start.setMonth(start.getMonth() - 3);
		} else if (preset === 'this_year') {
			start.setMonth(0, 1);
		}
		const dateValue = (date) => date.toISOString().slice(0, 10);
		const imageType = String(raw.batch_image_type || 'recommended');
		const imageTypes = ['jpeg', 'png', 'webp'].includes(imageType) ? [imageType] : ['jpeg', 'png', 'webp'];
		const attachmentIds = parseAttachmentIds(raw.attachment_ids || '');
		const input = {
			mime_type: 'image',
			optimization_mode: 'auto_safe',
			optimization_profile: 'auto_safe.v1',
			image_types: imageTypes,
			resize_mode: String(raw.batch_resize_mode || 'preserve') === 'fit' ? 'fit' : 'preserve',
			max_items: 1000,
		};
		if (attachmentIds.length) input.attachment_ids = attachmentIds.slice(0, 1000);
		if (preset === 'custom') {
			if (raw.batch_date_from) input.date_from = String(raw.batch_date_from);
			if (raw.batch_date_to) input.date_to = String(raw.batch_date_to) + ' 23:59:59';
		} else if (preset !== 'all') {
			input.date_from = dateValue(start);
			input.date_to = dateValue(now) + ' 23:59:59';
		}
		return input;
	}

	function mediaAttachmentId(form) {
		const field = form.querySelector('[data-toolbox-media-attachment]');
		if (!(field instanceof HTMLInputElement)) {
			return 0;
		}
		return parseInt(field.value || '0', 10) || 0;
	}

	function mediaUrlValue(form) {
		const field = form.querySelector('[data-toolbox-media-url]');
		return field instanceof HTMLInputElement ? String(field.value || '').trim() : '';
	}

	function basenameFromPath(value) {
		const parts = String(value || '').split('/');
		return parts.length ? parts[parts.length - 1] : '';
	}

	function mediaResolutionCandidateAttachment(candidate) {
		candidate = candidate || {};
		return {
			id: parseInt(candidate.attachment_id || '0', 10) || 0,
			filename: candidate.title || basenameFromPath(candidate.relative_file || candidate.matched_relative_file || candidate.url || ''),
			url: candidate.url || '',
			alt: candidate.title || '',
		};
	}

	function referenceRepairInput(form) {
		return {
			attachment_id: mediaAttachmentId(form),
			max_posts: 20,
			max_replacements_per_post: 20,
		};
	}

	function commaList(value) {
		return String(value || '')
			.split(',')
			.map((item) => item.trim())
			.filter(Boolean);
	}

	function settingsReferenceRepairInput(form) {
		const raw = serialize(form);
		const dimensions = String(raw.settings_min_dimensions || '64x64').toLowerCase().split('x');
		const minWidth = parseInt(dimensions[0] || '64', 10) || 64;
		const minHeight = parseInt(dimensions[1] || dimensions[0] || '64', 10) || 64;
		return {
			attachment_id: mediaAttachmentId(form),
			max_settings: 50,
			max_replacements_per_setting: 20,
			excluded_formats: commaList(raw.settings_excluded_formats || 'svg,gif,ico,pdf'),
			min_width: minWidth,
			min_height: minHeight,
			excluded_filename_patterns: ['logo', 'favicon', 'icon', 'brand', 'payment', 'placeholder'],
		};
	}

	function proposalInputFromState(state) {
		const artifact = state.derivative || {};
		const abilityInput = state.abilityInput || {};
		let proposalArtifact = {};
		if (state.proposalPayload && state.proposalPayload.artifact && typeof state.proposalPayload.artifact === 'object') {
			proposalArtifact = Object.assign({}, state.proposalPayload.artifact);
		} else if (state.localReview && state.localReview.artifact && typeof state.localReview.artifact === 'object') {
			proposalArtifact = Object.assign({}, state.localReview.artifact);
		} else {
			proposalArtifact = {
				artifact_id: artifact.artifact_id || artifact.id || '',
				expires_at: artifact.expires_at || '',
				mime_type: artifact.mime_type || '',
				format: artifact.format || '',
				width: artifact.width || 0,
				height: artifact.height || 0,
				filesize_bytes: artifact.filesize_bytes || 0,
				sha256: String(artifact.sha256 || artifact.checksum || '').replace(/^sha256:/, ''),
				suggested_filename: artifact.suggested_filename || '',
				filename_basis: artifact.filename_basis || {},
				processing_warnings: Array.isArray(artifact.processing_warnings) ? artifact.processing_warnings : [],
			};
		}
		const input = {
			attachment_id: abilityInput.attachment_id,
			derivative_artifact: proposalArtifact,
			expected_derivative_mime_type: artifact.mime_type || '',
			backup_suffix: 'npcink-cloud-backup',
			dry_run: true,
			commit: false,
			idempotency_key: 'media-derivative-' + String(artifact.artifact_id || artifact.id || state.runId || Date.now()),
		};
		const fileName = mediaDerivativeFinalFilename(state.outputFilenameBase, proposalArtifact.mime_type || artifact.mime_type);
		if (fileName) {
			input.file_name = fileName;
		}
		return input;
	}

	function mediaDerivativeOutputFilename(form) {
		const field = form.querySelector('[name="output_filename"]');
		if (!(field instanceof HTMLInputElement)) {
			return '';
		}
		return String(field.value || '')
			.split(/[\\/]/).pop()
			.replace(/\.[^.]+$/, '')
			.replace(/[\u0000-\u001f\u007f<>:"|?*]+/g, '')
			.replace(/\s+/g, '-')
			.replace(/-+/g, '-')
			.replace(/^[.\-_]+|[.\-_]+$/g, '')
			.slice(0, 80);
	}

	function mediaDerivativeFinalFilename(basename, mimeType) {
		basename = String(basename || '').trim();
		if (!basename) {
			return '';
		}
		const extensions = {
			'image/avif': 'avif',
			'image/jpeg': 'jpg',
			'image/jpg': 'jpg',
			'image/png': 'png',
			'image/webp': 'webp',
		};
		return basename + '.' + (extensions[String(mimeType || '').toLowerCase()] || 'webp');
	}

	function preflightInputFromState(state) {
		const proposalInput = proposalInputFromState(state);
		return {
			attachment_id: proposalInput.attachment_id,
			derivative_artifact: proposalInput.derivative_artifact,
		};
	}

	function planDataFromEnvelope(payload) {
		if (payload && payload.result && payload.result.success && payload.result.data) {
			return payload.result.data;
		}
		if (payload && payload.success && payload.data) {
			return payload.data;
		}
		if (payload && payload.result) {
			return payload.result;
		}
		return payload && payload.data ? payload.data : payload;
	}

	function proposalFromPlanResponse(payload) {
		if (payload && Array.isArray(payload.proposals) && payload.proposals.length) {
			return payload.proposals[0];
		}
		if (payload && payload.proposal) {
			return payload.proposal;
		}
		return payload;
	}

	function asArray(value) {
		return Array.isArray(value) ? value : [];
	}

	function asObject(value) {
		return value && typeof value === 'object' && !Array.isArray(value) ? value : {};
	}

	function firstFilled(values, fallback) {
		for (let index = 0; index < values.length; index += 1) {
			const value = values[index];
			if (value !== undefined && value !== null && value !== '') {
				return value;
			}
		}
		return fallback;
	}

	function integerOr(value, fallback) {
		const numeric = parseInt(value, 10);
		return Number.isFinite(numeric) ? numeric : fallback;
	}

	function mediaBatchBlockedReason(item) {
		return firstFilled([
			item && item.blocked_reason,
			item && item.reason,
			item && item.message,
			item && item.status,
		], 'blocked');
	}

	function mediaBatchRetryGuidanceText(value) {
		const guidance = asObject(value);
		return firstFilled([
			guidance.operator_next_action,
			guidance.reason,
			typeof value === 'string' ? value : '',
		], '');
	}

	function buildLocalAutomationMediaConversionReviewSet(plan, candidates, blockedItems) {
		const filters = asObject(plan.filters);
		const eligibility = asObject(plan.eligibility_summary);
		const targetFormat = firstFilled([
			filters.target_format,
			candidates.length ? candidates[0].target_format : '',
			candidates.length ? asObject(candidates[0].cloud_request_input).preferred_format : '',
		], 'webp');
		const selectedItems = candidates.map((candidate) => {
			const attachmentId = integerOr(candidate.attachment_id || candidate.id, 0);
			return {
				attachment_id: attachmentId,
				source_mime_type: firstFilled([candidate.mime_type, candidate.source_mime_type], 'image/unknown'),
				target_format: firstFilled([candidate.target_format, asObject(candidate.cloud_request_input).preferred_format], targetFormat),
				preview_required: true,
				target_ability_id: 'npcink-abilities-toolkit/build-media-derivative-cloud-request',
				proposal_path: 'core_proposal_required',
				result_ref: firstFilled([candidate.result_ref, candidate.result_reference], 'attachment:' + String(attachmentId)),
				direct_wordpress_write: false,
			};
		});
		const normalizedBlocked = blockedItems.map((item) => ({
			attachment_id: integerOr(item.attachment_id || item.id, 0),
			source_mime_type: firstFilled([item.mime_type, item.source_mime_type], 'image/unknown'),
			blocked_reason: mediaBatchBlockedReason(item),
			operator_next_action: firstFilled([item.operator_next_action], 'adjust_filters_or_skip'),
			retryable: false,
		}));
		const retryable = Boolean(plan.retryable);
		const selectedIds = selectedItems.concat(normalizedBlocked)
			.map((item) => integerOr(item.attachment_id, 0))
			.filter(Boolean)
			.filter((value, index, list) => list.indexOf(value) === index);

		return {
			contract_version: 'npcink_local_automation_media_conversion_review_set.v1',
			runtime_owner: 'npcink-local-automation-runtime',
			operation_family: 'media_conversion',
			mode: 'governed_review_set',
			trigger: 'operator_manual_review',
			scope: {
				object_type: 'attachment',
				source: 'media_library',
				target_format: targetFormat,
				max_items: integerOr(filters.max_items, candidates.length),
				selected_attachment_ids: selectedIds,
			},
			eligibility_summary: {
				items_total: integerOr(firstFilled([eligibility.total_count, eligibility.items_total], selectedItems.length + normalizedBlocked.length), selectedItems.length + normalizedBlocked.length),
				eligible_count: integerOr(eligibility.eligible_count, selectedItems.length),
				selected_count: selectedItems.length,
				blocked_count: normalizedBlocked.length,
				needs_input_count: integerOr(eligibility.needs_input_count, 0),
				risk_level: 'medium',
				target_ability_ids: ['npcink-abilities-toolkit/build-media-derivative-cloud-request'],
			},
			selected_items: selectedItems,
			blocked_items: normalizedBlocked,
			operator_next_action: plan.operator_next_action,
			retryable: retryable,
			retry_guidance: {
				retryable: retryable,
				reason: retryable ? 'review_set_can_be_rebuilt' : 'review_set_not_execution_state',
				operator_next_action: mediaBatchRetryGuidanceText(plan.retry_guidance) || (retryable ? 'adjust_filters_or_selection_then_rebuild' : 'adjust_selection_or_generate_selected_previews'),
			},
			safety: {
				dry_run: true,
				direct_wordpress_write: false,
				core_proposal_created: false,
				approval_performed: false,
				preflight_performed: false,
				execution_performed: false,
				action_scheduler_used: false,
				custom_tables_created: false,
				local_queue_created: false,
				lease_store_created: false,
				retry_worker_created: false,
				dead_letter_created: false,
				cloud_scheduler_truth: false,
			},
		};
	}

	function normalizeMediaDerivativeBatchPlan(rawPlan) {
		const plan = Object.assign({}, asObject(rawPlan));
		const sourceSummary = asObject(plan.summary);
		const sourceEligibility = asObject(plan.eligibility_summary);
		const candidates = asArray(firstFilled([plan.candidates, plan.eligible_items], []));
		const skipped = asArray(plan.skipped);
		const blockedItems = asArray(firstFilled([plan.blocked_items, plan.blocked, skipped], []));
		const eligibleCount = integerOr(
			firstFilled([
				sourceEligibility.eligible_count,
				sourceEligibility.candidate_count,
				sourceSummary.eligible_count,
				sourceSummary.candidate_count,
			], candidates.length),
			candidates.length
		);
		const blockedCount = integerOr(
			firstFilled([
				sourceEligibility.blocked_count,
				sourceEligibility.skipped_count,
				sourceSummary.blocked_count,
				sourceSummary.skipped_count,
			], blockedItems.length),
			blockedItems.length
		);
		const totalCount = integerOr(
			firstFilled([
				sourceEligibility.total_count,
				sourceEligibility.total_matched,
				sourceSummary.total_count,
				sourceSummary.total_matched,
			], eligibleCount + blockedCount),
			eligibleCount + blockedCount
		);

		plan.candidates = candidates;
		plan.skipped = skipped;
		plan.blocked_items = blockedItems;
		plan.summary = sourceSummary;
		plan.eligibility_summary = Object.assign({
			total_count: totalCount,
			eligible_count: eligibleCount,
			blocked_count: blockedCount,
			selected_count: eligibleCount,
		}, sourceEligibility);
		plan.retryable = Boolean(plan.retryable);
		plan.retry_guidance = firstFilled([
			plan.retry_guidance,
			plan.retryGuidance,
		], candidates.length ? 'Change the selected items or rebuild the plan after adjusting filters.' : 'Adjust scope, filters, or blocked media details, then rebuild the plan.');
		plan.operator_next_action = firstFilled([
			plan.operator_next_action,
			plan.operatorNextAction,
		], candidates.length ? 'Review eligible items, then generate selected previews.' : 'Review blocked reasons or adjust filters before rebuilding the plan.');
		plan.local_automation_review_set = buildLocalAutomationMediaConversionReviewSet(plan, candidates, blockedItems);
		return plan;
	}

	function proposalIdFromResponse(payload) {
		const proposal = asObject(payload);
		const data = asObject(proposal.data);
		return firstFilled([
			proposal.proposal_id,
			proposal.id,
			data.proposal_id,
			data.id,
		], '');
	}

	function collectCoreHandoffProposalIds(value, ids, depth) {
		ids = ids || [];
		if (!value || depth > 6 || typeof value !== 'object') {
			return ids;
		}
		const proposalId = proposalIdFromResponse(value);
		if (proposalId && ids.indexOf(proposalId) < 0) {
			ids.push(proposalId);
		}
		if (Array.isArray(value)) {
			value.forEach((item) => collectCoreHandoffProposalIds(item, ids, depth + 1));
			return ids;
		}
		Object.keys(value).forEach((key) => {
			collectCoreHandoffProposalIds(value[key], ids, depth + 1);
		});
		return ids;
	}

	function firstCoreHandoffAbilityId(value, depth) {
		if (!value || depth > 6 || typeof value !== 'object') {
			return '';
		}
		if (Array.isArray(value)) {
			for (let index = 0; index < value.length; index += 1) {
				const abilityId = firstCoreHandoffAbilityId(value[index], depth + 1);
				if (abilityId) {
					return abilityId;
				}
			}
			return '';
		}
		if (value.ability_id || value.target_ability_id) {
			return String(value.ability_id || value.target_ability_id);
		}
		const keys = Object.keys(value);
		for (let index = 0; index < keys.length; index += 1) {
			const abilityId = firstCoreHandoffAbilityId(value[keys[index]], depth + 1);
			if (abilityId) {
				return abilityId;
			}
		}
		return '';
	}

	function coreHandoffProposalUrl(proposalId) {
		if (!proposalId || !config.coreAdminUrl) {
			return '';
		}
		return config.coreAdminUrl + '&proposal_id=' + encodeURIComponent(proposalId);
	}

	function coreHandoffReceipt(payload, options) {
		options = options || {};
		const proposal = asObject(options.proposal || proposalFromPlanResponse(payload));
		const proposalIds = collectCoreHandoffProposalIds(payload || proposal, [], 0);
		const proposalId = firstFilled([
			options.proposalId,
			options.proposal_id,
			proposalIdFromResponse(proposal),
			proposalIds.length ? proposalIds[0] : '',
		], '');
		if (proposalId && proposalIds.indexOf(proposalId) < 0) {
			proposalIds.unshift(proposalId);
		}
		return {
			contract_version: 'toolbox_core_handoff_receipt.v1',
			receipt_owner: 'wordpress_toolbox_local',
			storage: 'ephemeral_response_only',
			approval_owner: 'npcink-governance-core',
			proposal_id: proposalId,
			proposal_ids: proposalIds,
			status: firstFilled([options.status, proposal.status, proposal.proposal_status], 'submitted'),
			target_ability_id: firstFilled([options.targetAbilityId, options.target_ability_id, proposal.ability_id, firstCoreHandoffAbilityId(payload, 0)], ''),
			source_item_id: firstFilled([options.sourceItemId, options.source_item_id], ''),
			source_label: firstFilled([options.sourceLabel, options.source_label], ''),
			handoff_type: firstFilled([options.handoffType, options.handoff_type], ''),
			operator_next_action: firstFilled([options.operatorNextAction, options.operator_next_action], 'review_in_core'),
			core_url: coreHandoffProposalUrl(proposalId),
			direct_wordpress_write: false,
			canonical_truth: 'core_governance_record',
		};
	}

	function renderCoreHandoffReceipt(receipt) {
		if (!receipt || typeof receipt !== 'object') {
			return null;
		}
		const section = el('div', 'npcink-toolbox__handoff-receipt');
		section.appendChild(el('h4', '', 'Core handoff receipt'));
		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Receipt'), receipt.contract_version);
		appendMeta(meta, t('Proposal'), receipt.proposal_id);
		appendMeta(meta, t('Status'), receipt.status ? formatLabel(receipt.status) : '');
		appendMeta(meta, t('Ability'), receipt.target_ability_id);
		appendMeta(meta, t('Source item'), receipt.source_item_id || receipt.source_label);
		appendMeta(meta, t('Next action'), receipt.operator_next_action ? formatLabel(receipt.operator_next_action) : '');
		appendMeta(meta, t('Storage'), receipt.storage);
		section.appendChild(meta);
		if (receipt.core_url) {
			const actions = el('div', 'npcink-toolbox__result-actions');
			actions.appendChild(createLink(receipt.core_url, 'Open in Core review'));
			section.appendChild(actions);
		}
		section.appendChild(el('p', '', 'Toolbox keeps this as an ephemeral local receipt. Core remains the canonical approval, preflight, execution, and audit record.'));
		return section;
	}

	function mediaBatchResultStatus(state) {
		if (state && state.batchPreviewError) {
			return 'preview_failed';
		}
		if (state && state.localReviewStatus === 'failed') {
			return 'preview_verification_failed';
		}
		if (state && state.batchExecutionError) {
			return 'execution_failed';
		}
		if (state && state.batchExecutionResult) {
			return 'executed';
		}
		if (state && state.batchProposalError) {
			return 'proposal_failed';
		}
		if (state && state.batchProposalResult) {
			return 'submitted';
		}
		if (state && state.derivative) {
			return state.localReviewStatus === 'verified' ? 'preview_verified' : 'preview_verification_pending';
		}
		return state && state.batchStatus ? state.batchStatus : 'pending';
	}

	function formatMediaBytes(value) {
		let bytes = Number(value || 0);
		if (!Number.isFinite(bytes) || bytes <= 0) {
			return '';
		}
		const units = ['B', 'KB', 'MB', 'GB'];
		let unit = 0;
		while (bytes >= 1024 && unit < units.length - 1) {
			bytes /= 1024;
			unit += 1;
		}
		return (unit === 0 ? String(Math.round(bytes)) : bytes.toFixed(bytes >= 10 ? 1 : 2)) + ' ' + units[unit];
	}

	function mediaBatchSavingsLabel(originalBytes, previewBytes) {
		originalBytes = Number(originalBytes || 0);
		previewBytes = Number(previewBytes || 0);
		if (originalBytes <= 0 || previewBytes <= 0) {
			return '';
		}
		const percent = Math.round((1 - (previewBytes / originalBytes)) * 100);
		return formatMediaBytes(originalBytes) + ' → ' + formatMediaBytes(previewBytes) + ' (' + (percent >= 0 ? '-' + String(percent) : '+' + String(Math.abs(percent))) + '%)';
	}

	function renderMediaDerivativeRun(form, state, message) {
		const payload = state.result || state.create || {};
		const derivative = state.derivative || derivativeFromResult(payload);
		const localReview = state.localReview || localReviewFromResult(payload);
		const result = renderShell(
			form,
			{ provider: 'cloud runtime' },
			'Media derivative preview',
			message || 'Cloud generated a short-lived derivative artifact. Submit a Core replacement proposal before any local adoption.'
		);
		if (!result) {
			return;
		}

		const meta = el('div', 'npcink-toolbox__result-meta');
		appendSupportMeta(meta, t('Run'), state.runId);
		appendMeta(meta, t('Artifact'), derivative.artifact_id || derivative.id);
		appendMeta(meta, t('Format'), derivative.format ? String(derivative.format).toUpperCase() : '');
		appendMeta(meta, t('MIME'), derivative.mime_type);
		appendMeta(meta, t('Size'), derivative.width && derivative.height ? derivative.width + ' x ' + derivative.height : '');
		appendMeta(meta, t('Bytes'), derivative.filesize_bytes);
		appendMeta(meta, t('Expires'), formatDateTime(derivative.expires_at));
		appendMeta(meta, t('Crop'), mediaDerivativeCropLabel(state.abilityInput));
		appendMeta(meta, t('Watermark'), mediaDerivativeWatermarkLabel(state.abilityInput));
		result.appendChild(meta);
		result.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', 'Cloud returned an exact artifact descriptor. Reading the image bytes is still required before Core handoff.'));

		if (Array.isArray(derivative.processing_warnings) && derivative.processing_warnings.length) {
			derivative.processing_warnings.forEach((warning) => {
				result.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', warning));
			});
		}

		const localReviewTransport = mediaDerivativeLocalReviewTransport(localReview);
		if (localReviewTransport) {
			const preview = el('figure', 'npcink-toolbox__derivative-preview');
			const image = el('img');
			image.alt = 'Generated derivative preview';
			image.loading = 'lazy';
			preview.appendChild(image);
			preview.appendChild(el('figcaption', '', 'Capability-gated local review copy. This is not a public Cloud URL or a WordPress media write.'));
			result.appendChild(preview);
			const previewStatus = el('div', 'npcink-toolbox__result-notice is-pending', 'Loading verified preview bytes through local WordPress authorization.');
			result.appendChild(previewStatus);
			startMediaDerivativePreviewImage(
				image,
				localReview,
				() => {
					state.localReviewStatus = 'verified';
					previewStatus.classList.remove('is-pending');
					previewStatus.classList.add('is-ok');
					previewStatus.textContent = t('Verified preview ready. Cloud Addon received and checked the result bytes for this local review.');
					updateMediaDerivativeSubmitState(form, state);
				},
				(error) => {
					state.localReviewStatus = 'failed';
					state.localReviewError = error || { message: 'Verified preview could not be displayed.' };
					previewStatus.classList.remove('is-pending');
					previewStatus.classList.add('is-warning');
					previewStatus.textContent = t('Verified preview could not be displayed. ') + formatErrorMessage(error || {}, 'Retry the preview before artifact expiry.');
					updateMediaDerivativeSubmitState(form, state);
				}
			);
		} else {
			state.localReviewStatus = 'failed';
			updateMediaDerivativeSubmitState(form, state);
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'Preview uses artifact evidence only. The local review response did not return an exact POST transport.'));
		}
		renderArtifactSummary(result, 'Derivative artifact', derivative);
		if (state.fromPlanRequest) {
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-ok', 'Optimization plan is ready for one Core proposal approval. Next action: inspect the preview and preflight evidence, then submit before the artifact expires.'));
			renderArtifactSummary(result, 'Media optimization plan', state.fromPlanRequest.plan || {});
		} else if (state.proposalEnvelope) {
			const guard = state.proposalEnvelope.ability_guard || {};
			const nextStep = state.proposalEnvelope.next_step || 'Add reviewed media details, then generate the preview again before Core proposal submission.';
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', nextStep));
			if (guard.missing_capability_behavior) {
				result.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'If Core lacks the media optimization plan ability, update Core and Abilities before continuing. Do not split this optimization into two proposals.'));
			}
		}
		if (state.proposalPayload) {
			renderArtifactSummary(result, 'Derivative-only payload', state.proposalPayload);
		}
		if (state.preflightEnvelope) {
			const preflight = planDataFromEnvelope(state.preflightEnvelope);
			if (preflight && preflight.artifact_type === 'media_adoption_preflight_summary') {
				const ready = preflight.readiness && preflight.readiness.can_submit_core_proposal;
				result.appendChild(el('div', ready ? 'npcink-toolbox__result-notice is-ok' : 'npcink-toolbox__result-notice is-warning', ready ? t('Adoption preflight passed. Confirm the summary before submitting the Core proposal.') : t('Resolve the adoption preflight findings before submitting the Core proposal.')));
				const preflightMeta = el('div', 'npcink-toolbox__result-meta');
				appendMeta(preflightMeta, t('Proposal ready'), ready ? t('Yes') : t('No'));
				appendMeta(preflightMeta, t('Content-referenced posts'), preflight.content_reference_summary ? preflight.content_reference_summary.post_count : '');
				appendMeta(preflightMeta, t('URL replacements'), preflight.content_reference_summary ? preflight.content_reference_summary.replacement_count : '');
				appendMeta(preflightMeta, t('Settings reference scan'), preflight.settings_reference_summary && preflight.settings_reference_summary.scan_available ? t('Scannable separately') : t('Unavailable'));
				result.appendChild(preflightMeta);
				if (preflight.settings_reference_summary && preflight.settings_reference_summary.scan_available) {
					result.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', t('Old image URLs in backend settings, themes, or other plugins are not replaced automatically with media adoption; use "Submit settings URL repair" when needed.')));
				}
				renderArtifactSummary(result, t('Adoption preflight'), preflight);
			} else if (state.preflightEnvelope.error) {
				result.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', t('Adoption preflight unavailable: ') + state.preflightEnvelope.error));
			}
		}
		result.appendChild(createRawDetails(payload, 'Cloud result payload'));
	}

	function renderMediaDerivativeBatchPlan(form, planEnvelope, plan) {
		const panel = form.querySelector('[data-toolbox-media-batch-plan]');
		if (!panel) {
			return;
		}
		const candidates = asArray(plan.candidates);
		const skipped = asArray(plan.skipped);
		const reviewSet = asObject(plan.local_automation_review_set);
		const reviewSetEligibility = asObject(reviewSet.eligibility_summary);
		const reviewSetScope = asObject(reviewSet.scope);
		const blockedItems = asArray(firstFilled([reviewSet.blocked_items, plan.blocked_items], []));
		const summary = asObject(plan.summary);
		const eligibility = Object.assign({}, asObject(plan.eligibility_summary), reviewSetEligibility);
		panel.hidden = false;
		panel.innerHTML = '';

		const heading = el('div', 'npcink-toolbox__batch-heading');
		heading.appendChild(el('h4', '', 'Media conversion review set'));
		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Eligible'), eligibility.eligible_count || summary.candidate_count || candidates.length);
		appendMeta(meta, t('Blocked'), eligibility.blocked_count || summary.skipped_count || blockedItems.length || skipped.length);
		appendMeta(meta, t('Matched'), eligibility.items_total || eligibility.total_count || summary.total_matched);
		const selectedMetaItem = el('span', 'npcink-toolbox__result-meta-item');
		selectedMetaItem.appendChild(el('span', 'npcink-toolbox__result-meta-label', 'Selected'));
		selectedMetaItem.appendChild(el('span', 'npcink-toolbox__result-meta-value', eligibility.selected_count || candidates.length));
		selectedMetaItem.setAttribute('data-toolbox-media-batch-selected-meta', '');
		meta.appendChild(selectedMetaItem);
		appendMeta(meta, t('Retryable'), reviewSet.retryable || plan.retryable ? t('Yes') : t('No'));
		appendMeta(meta, t('Mode'), reviewSet.mode || plan.plan_mode || 'dry_run');
		appendMeta(meta, t('Contract'), reviewSet.contract_version);
		appendMeta(meta, t('Target'), reviewSetScope.target_format ? String(reviewSetScope.target_format).toUpperCase() : '');
		appendMeta(meta, t('Runtime owner'), reviewSet.runtime_owner);
		heading.appendChild(meta);
		panel.appendChild(heading);

		if (reviewSet.operator_next_action || plan.operator_next_action) {
			panel.appendChild(el('div', 'npcink-toolbox__result-notice is-ok', 'Next action: ' + String(reviewSet.operator_next_action || plan.operator_next_action)));
		}
		const retryGuidanceText = mediaBatchRetryGuidanceText(reviewSet.retry_guidance || plan.retry_guidance);
		if (retryGuidanceText) {
			panel.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'Retry guidance: ' + retryGuidanceText));
		}
		panel.appendChild(el('div', 'npcink-toolbox__result-notice is-ok', 'Toolbox is rendering a governed review set only. Previews and Core proposal submission still require selected operator action.'));

		if (!candidates.length) {
			panel.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'No candidates are ready for derivative previews. Review skipped reasons or adjust filters.'));
		}

		const list = el('div', 'npcink-toolbox__batch-list');
		const selectedItems = asArray(reviewSet.selected_items);
		candidates.forEach((candidate, index) => {
			const reviewItem = selectedItems[index] || {};
			const row = el('label', 'npcink-toolbox__batch-row');
			const checkbox = document.createElement('input');
			checkbox.type = 'checkbox';
			checkbox.checked = true;
			checkbox.setAttribute('data-toolbox-media-batch-candidate', String(candidate.attachment_id || ''));
			checkbox.addEventListener('change', function () {
				updateMediaBatchSelectedCount(form);
			});
			row.appendChild(checkbox);
			const thumbnailUrl = candidate.thumbnail_url || candidate.attachment_url || candidate.url || '';
			if (thumbnailUrl) {
				const thumbnail = el('img', 'npcink-toolbox__batch-thumb');
				thumbnail.src = String(thumbnailUrl);
				thumbnail.alt = '';
				thumbnail.loading = 'lazy';
				row.appendChild(thumbnail);
			}
			const body = el('span', 'npcink-toolbox__batch-row-body');
			body.appendChild(el('strong', '', '#' + String(candidate.attachment_id || '') + ' ' + String(candidate.title || 'Untitled media')));
			const detail = [
				candidate.source_format ? String(candidate.source_format).toUpperCase() : '',
				candidate.target_format ? 'to ' + String(candidate.target_format).toUpperCase() : '',
				candidate.width && candidate.height ? String(candidate.width) + ' x ' + String(candidate.height) : '',
				candidate.filesize_bytes ? String(candidate.filesize_bytes) + ' bytes' : '',
			].filter(Boolean).join(' · ');
			body.appendChild(el('small', '', detail));
			const status = [
				candidate.status ? formatLabel(candidate.status) : 'Eligible',
				candidate.reason || candidate.eligibility_reason || '',
				reviewItem.proposal_path ? formatLabel(reviewItem.proposal_path) : '',
				reviewItem.result_ref || candidate.result_ref || candidate.result_reference || '',
			].filter(Boolean).join(' · ');
			if (status) {
				body.appendChild(el('small', 'npcink-toolbox__batch-status', status));
			}
			row.appendChild(body);
			row.__npcinkMediaBatchCandidate = Object.assign({}, candidate, { batch_index: index });
			list.appendChild(row);
		});
		panel.appendChild(list);

		if (blockedItems.length || skipped.length) {
			const details = el('details', 'npcink-toolbox__result-details');
			details.appendChild(el('summary', '', 'Blocked or skipped media'));
			const blockedTotal = Math.max(blockedItems.length, skipped.length);
			if (blockedTotal > 20) {
				details.appendChild(el('p', 'description', t('Showing the first 20 blocked items; ') + String(blockedTotal - 20) + t(' more are available in the downloaded plan payload.')));
			}
			const skippedList = el('div', 'npcink-toolbox__batch-list');
			(blockedItems.length ? blockedItems : skipped).slice(0, 20).forEach((item) => {
				const row = el('div', 'npcink-toolbox__batch-row is-skipped');
				const body = el('span', 'npcink-toolbox__batch-row-body');
				body.appendChild(el('strong', '', '#' + String(item.attachment_id || '') + ' ' + String(item.title || 'Skipped media')));
				body.appendChild(el('small', '', String(mediaBatchBlockedReason(item))));
				if (item.operator_next_action) {
					body.appendChild(el('small', 'npcink-toolbox__batch-status', 'Next action: ' + String(item.operator_next_action)));
				}
				row.appendChild(body);
				skippedList.appendChild(row);
			});
			details.appendChild(skippedList);
			panel.appendChild(details);
		}

		panel.appendChild(createRawDetails(planEnvelope, 'Batch plan payload'));
		updateMediaBatchSelectedCount(form);
	}

	function renderMediaUrlResolution(form, resolutionEnvelope, resolution) {
		const panel = form.querySelector('[data-toolbox-media-url-resolution]');
		if (!panel) {
			return;
		}

		const candidates = Array.isArray(resolution.candidates) ? resolution.candidates : [];
		panel.hidden = false;
		clearNode(panel);

		const heading = el('div', 'npcink-toolbox__batch-heading');
		heading.appendChild(el('h4', '', 'URL resolution'));
		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Status'), resolution.match_status ? formatLabel(resolution.match_status) : '');
		appendMeta(meta, t('Quality'), resolution.resolution_quality ? formatLabel(resolution.resolution_quality) : '');
		appendMeta(meta, t('Attachment'), resolution.attachment_id);
		appendMeta(meta, t('Candidates'), candidates.length);
		appendMeta(meta, t('Requested'), resolution.requested_relative_file || mediaUrlValue(form));
		heading.appendChild(meta);
		panel.appendChild(heading);

		if (resolution.attachment_id) {
			const resolved = candidates.find((candidate) => parseInt(candidate.attachment_id || '0', 10) === parseInt(resolution.attachment_id || '0', 10)) || {
				attachment_id: resolution.attachment_id,
				url: resolution.normalized_url || mediaUrlValue(form),
				relative_file: resolution.requested_relative_file || '',
			};
			renderSelectedMedia(form, mediaResolutionCandidateAttachment(resolved));
			panel.appendChild(el('div', 'npcink-toolbox__result-notice is-ok', 'Attachment ID resolved locally. Generate a preview before submitting a Core proposal.'));
		} else if (!candidates.length) {
			panel.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'No attachment candidate matched this local uploads URL.'));
		} else {
			panel.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'Review candidate evidence before choosing one attachment.'));
		}

		if (Array.isArray(resolution.warnings) && resolution.warnings.length) {
			resolution.warnings.forEach((warning) => {
				panel.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', warning));
			});
		}

		if (candidates.length) {
			const list = el('div', 'npcink-toolbox__batch-list');
			candidates.forEach((candidate) => {
				const row = el('div', 'npcink-toolbox__batch-row');
				row.setAttribute('data-toolbox-media-resolution-candidate', String(candidate.attachment_id || ''));
				row.__npcinkMediaResolutionCandidate = candidate;
				const button = el('button', 'button button-small', 'Use attachment');
				button.type = 'button';
				button.setAttribute('data-toolbox-use-media-resolution-candidate', String(candidate.attachment_id || ''));
				row.appendChild(button);

				const body = el('span', 'npcink-toolbox__batch-row-body');
				body.appendChild(el('strong', '', '#' + String(candidate.attachment_id || '') + ' ' + String(candidate.title || 'Media attachment')));
				const detail = [
					candidate.match_type ? formatLabel(candidate.match_type) : '',
					candidate.match_score ? 'score ' + String(candidate.match_score) : '',
					candidate.mime_type || '',
					candidate.relative_file || candidate.matched_relative_file || '',
				].filter(Boolean).join(' · ');
				body.appendChild(el('small', '', detail));
				row.appendChild(body);
				list.appendChild(row);
			});
			panel.appendChild(list);
		}

		panel.appendChild(createRawDetails(resolutionEnvelope, 'URL resolution payload'));
	}

	function selectedMediaBatchCandidates(form) {
		const rows = Array.from(form.querySelectorAll('[data-toolbox-media-batch-candidate]'));
		return rows
			.filter((checkbox) => checkbox instanceof HTMLInputElement && checkbox.checked)
			.map((checkbox) => {
				const row = checkbox.closest('.npcink-toolbox__batch-row');
				return row && row.__npcinkMediaBatchCandidate ? row.__npcinkMediaBatchCandidate : null;
			})
			.filter(Boolean);
	}

	function mediaBatchAttachmentId(value) {
		value = asObject(value);
		const abilityInput = asObject(value.abilityInput);
		const candidate = asObject(value.batchCandidate);
		return parseInt(abilityInput.attachment_id || candidate.attachment_id || value.attachment_id || '0', 10) || 0;
	}

	function mediaBatchArtifactReady(state) {
		return Boolean(
			state
			&& !state.batchPreviewError
			&& state.derivative
			&& state.derivative.artifact_id
			&& mediaBatchAttachmentId(state) > 0
			&& mediaDerivativeLocalReviewTransport(state.localReview)
		);
	}

	function mediaBatchPreviewReady(state) {
		return mediaBatchArtifactReady(state) && mediaDerivativeLocalReviewVerified(state);
	}

	function selectedMediaBatchStates(form) {
		const selectedIds = new Set(selectedMediaBatchCandidates(form).map((candidate) => mediaBatchAttachmentId(candidate)).filter(Boolean));
		const states = Array.isArray(form.__npcinkMediaDerivativeBatchStates) ? form.__npcinkMediaDerivativeBatchStates : [];
		return states.filter((state) => selectedIds.has(mediaBatchAttachmentId(state)));
	}

	function selectedMediaBatchPreviewStates(form) {
		return selectedMediaBatchStates(form).filter(mediaBatchPreviewReady);
	}

	function updateMediaBatchSelectedCount(form) {
		const selectedCount = selectedMediaBatchCandidates(form).length;
		const selectedPreviewStates = selectedMediaBatchPreviewStates(form);
		const previewReadyCount = selectedPreviewStates.length;
		const pendingProposalCount = selectedPreviewStates.filter((state) => !state.batchProposalResult).length;
		const selectedValue = form.querySelector('[data-toolbox-media-batch-selected-meta] .npcink-toolbox__result-meta-value');
		const previewButton = form.querySelector('[data-toolbox-run-media-batch-previews]');
		const submitButton = form.querySelector('[data-toolbox-submit-media-batch-proposals]');
		if (selectedValue) {
			selectedValue.textContent = String(selectedCount);
		}
		if (previewButton instanceof HTMLButtonElement) {
			previewButton.disabled = selectedCount < 1;
			previewButton.hidden = !form.__npcinkMediaDerivativeBatchPlan || selectedCount < 1;
		}
		if (submitButton instanceof HTMLButtonElement) {
			submitButton.disabled = selectedCount < 1 || previewReadyCount !== selectedCount || pendingProposalCount < 1;
			submitButton.hidden = previewReadyCount < 1;
		}
	}

	function updateMediaBatchVerificationStatus(form) {
		const statusNode = form.querySelector('[data-toolbox-media-batch-verification-summary]');
		if (!statusNode) {
			return;
		}
		const states = Array.isArray(form.__npcinkMediaDerivativeBatchStates) ? form.__npcinkMediaDerivativeBatchStates : [];
		const returnedCount = states.filter(mediaBatchArtifactReady).length;
		const verifiedCount = states.filter(mediaBatchPreviewReady).length;
		const failedCount = states.filter((state) => state && (state.batchPreviewError || state.localReviewStatus === 'failed')).length;
		statusNode.classList.remove('is-ok', 'is-warning', 'is-pending');
		if (failedCount > 0) {
			statusNode.classList.add('is-warning');
			statusNode.textContent = String(failedCount) + ' item(s) need attention. Verified items remain available; retry only failed preview reads or runs.';
			return;
		}
		if (returnedCount > 0 && verifiedCount === returnedCount) {
			statusNode.classList.add('is-ok');
			statusNode.textContent = String(verifiedCount) + ' verified preview image(s) are ready. Compare them with the originals before Core review.';
			return;
		}
		statusNode.classList.add('is-pending');
		statusNode.textContent = String(returnedCount) + ' artifact descriptor(s) returned; ' + String(verifiedCount) + ' verified image read(s) complete.';
	}

	function renderMediaDerivativeBatchResults(form, states, title, summary, batchContext) {
		batchContext = asObject(batchContext);
		const selectedCount = integerOr(batchContext.selected_count || batchContext.selectedCount, states.length);
		const submittedCount = integerOr(
			batchContext.submitted_count || batchContext.submittedCount,
			states.filter((state) => state && state.batchProposalResult).length
		);
		const failedCount = integerOr(
			batchContext.failed_count || batchContext.failedCount,
			states.filter((state) => state && (state.batchPreviewError || state.batchProposalError || state.localReviewStatus === 'failed')).length
		);
		const returnedCount = states.filter(mediaBatchArtifactReady).length;
		const previewedCount = states.filter(mediaBatchPreviewReady).length;
		const result = renderShell(
			form,
			{ provider: submittedCount > 0 ? 'core governance' : 'cloud runtime' },
			title || 'Batch media derivative previews',
			summary || 'Selected media now have short-lived derivative artifact evidence. Submit Core proposals before artifact expiry.'
		);
		if (!result) {
			return;
		}

		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Selected'), selectedCount);
		appendMeta(meta, t('Returned'), returnedCount);
		appendMeta(meta, t('Verified'), previewedCount);
		appendMeta(meta, t('Submitted'), submittedCount);
		appendMeta(meta, t('Failed'), failedCount);
		appendMeta(meta, t('Partial success'), batchContext.partial_success ? t('Yes') : t('No'));
		appendMeta(meta, t('Retryable'), batchContext.retryable ? t('Yes') : t('No'));
		appendMeta(meta, t('Proposal path'), 'Core review only');
		appendMeta(meta, t('Crop'), states.length ? mediaDerivativeCropLabel(states[0].abilityInput) : '');
		appendMeta(meta, t('Watermark'), states.length ? mediaDerivativeWatermarkLabel(states[0].abilityInput) : '');
		result.appendChild(meta);

		if (submittedCount > 0) {
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-ok', String(submittedCount) + ' selected item(s) were handed to Core review. Toolbox did not approve or execute them.'));
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', 'After any later approved replacement, rollback and backup restoration stay in the governed Core, Adapter, and Abilities path. Return to the Core record for execution evidence or recovery.'));
		} else {
			const verificationSummary = el('div', 'npcink-toolbox__result-notice is-pending', String(returnedCount) + ' artifact descriptor(s) returned; verified browser image reads are still required.');
			verificationSummary.setAttribute('data-toolbox-media-batch-verification-summary', '');
			result.appendChild(verificationSummary);
		}

		if (batchContext.operator_next_action) {
			result.appendChild(el('div', 'npcink-toolbox__result-notice ' + (failedCount > 0 ? 'is-warning' : 'is-ok'), 'Next action: ' + String(batchContext.operator_next_action)));
		}
		if (batchContext.retry_guidance) {
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'Retry guidance: ' + String(batchContext.retry_guidance)));
		}
		if (batchContext.core_preflight_evidence) {
			result.appendChild(createRawDetails(batchContext.core_preflight_evidence, 'Core preflight evidence'));
		}
		if (states.some((state) => state && (state.batchPreviewError || mediaBatchArtifactReady(state)))) {
			const retryActions = el('div', 'npcink-toolbox__result-actions');
			retryActions.hidden = !states.some((state) => state && (state.batchPreviewError || state.localReviewStatus === 'failed'));
			retryActions.setAttribute('data-toolbox-media-retry-actions', '');
			const retryButton = el('button', 'button', 'Retry failed previews');
			retryButton.type = 'button';
			retryButton.setAttribute('data-toolbox-retry-failed-media-previews', '');
			retryActions.appendChild(retryButton);
			result.appendChild(retryActions);
		}

		const list = el('div', 'npcink-toolbox__result-list');
		states.forEach((state) => {
			const derivative = state.derivative || {};
			const localReview = state.localReview || {};
			const candidate = asObject(state.batchCandidate);
			const row = el('article', 'npcink-toolbox__result-item');
			row.appendChild(el('h4', '', '#' + String(state.abilityInput && state.abilityInput.attachment_id ? state.abilityInput.attachment_id : '') + ' ' + String(candidate.title || (derivative.format ? String(derivative.format).toUpperCase() : 'Derivative'))));
			const itemMeta = el('div', 'npcink-toolbox__result-meta');
			appendMeta(itemMeta, t('Status'), formatLabel(mediaBatchResultStatus(state)));
			appendMeta(itemMeta, t('Artifact'), derivative.artifact_id || derivative.id);
			appendMeta(itemMeta, t('Proposal'), proposalIdFromResponse(state.batchProposalResult));
			appendMeta(itemMeta, t('Size'), derivative.width && derivative.height ? derivative.width + ' x ' + derivative.height : '');
			appendMeta(itemMeta, t('File saving'), mediaBatchSavingsLabel(candidate.filesize_bytes, derivative.filesize_bytes));
			appendMeta(itemMeta, t('Expires'), formatDateTime(derivative.expires_at));
			appendMeta(itemMeta, t('Crop'), mediaDerivativeCropLabel(state.abilityInput));
			appendMeta(itemMeta, t('Watermark'), mediaDerivativeWatermarkLabel(state.abilityInput));
			row.appendChild(itemMeta);
			if (candidate.reason || candidate.eligibility_reason || candidate.result_ref || candidate.result_reference) {
				row.appendChild(el('p', '', [
					candidate.reason || candidate.eligibility_reason || '',
					candidate.result_ref || candidate.result_reference || '',
				].filter(Boolean).join(' · ')));
			}
			if (state.batchProposalError) {
				row.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'Core handoff failed: ' + formatErrorMessage(state.batchProposalError) + ' Resolve the error, then submit selected items again; successful proposals will not be resubmitted.'));
			}
			if (state.batchPreviewError) {
				row.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'Preview failed: ' + formatErrorMessage(state.batchPreviewError) + ' Use Retry failed previews or deselect this row before Core submission.'));
				const resumeContext = mediaDerivativeTimeoutContext(state.batchPreviewError);
				if (resumeContext) {
					const continueButton = el('button', 'button button-primary', 'Continue checking this run');
					continueButton.type = 'button';
					continueButton.setAttribute('data-toolbox-continue-media-run', '');
					continueButton.__npcinkMediaDerivativeResume = Object.assign({}, resumeContext, {
						batch_attachment_id: mediaBatchAttachmentId(state),
					});
					row.appendChild(continueButton);
				}
			}
			const localReviewTransport = mediaDerivativeLocalReviewTransport(localReview);
			let verifiedReadStatus = null;
			if (mediaBatchPreviewReady(state) && localReviewTransport) {
				verifiedReadStatus = el('div', 'npcink-toolbox__result-notice is-pending', 'Reading verified preview bytes through local WordPress authorization.');
				row.appendChild(verifiedReadStatus);
			}
			const originalUrl = candidate.thumbnail_url || candidate.attachment_url || candidate.url || '';
			if (originalUrl || localReviewTransport) {
				const comparison = el('div', 'npcink-toolbox__media-comparison');
				if (originalUrl) {
					const originalFigure = el('figure');
					const originalImage = el('img');
					originalImage.src = String(originalUrl);
					originalImage.alt = '';
					originalImage.loading = 'lazy';
					originalFigure.appendChild(originalImage);
					originalFigure.appendChild(el('figcaption', '', 'Original'));
					comparison.appendChild(originalFigure);
				}
				if (localReviewTransport) {
					const previewFigure = el('figure');
					const previewImage = el('img');
					previewImage.alt = '';
					previewImage.loading = 'lazy';
					previewFigure.appendChild(previewImage);
					const previewCaption = el('figcaption', '', 'Loading optimized preview');
					previewFigure.appendChild(previewCaption);
					comparison.appendChild(previewFigure);
					startMediaDerivativePreviewImage(
						previewImage,
						localReview,
						() => {
							state.localReviewStatus = 'verified';
							delete state.localReviewError;
							previewCaption.textContent = t('Optimized preview');
							if (verifiedReadStatus) {
								verifiedReadStatus.classList.remove('is-pending');
								verifiedReadStatus.classList.add('is-ok');
								verifiedReadStatus.textContent = t('Verified preview ready. Compare it with the original before Core review.');
							}
							updateMediaBatchSelectedCount(form);
							updateMediaBatchVerificationStatus(form);
						},
						(error) => {
							state.localReviewStatus = 'failed';
							state.localReviewError = error || { message: 'Optimized preview unavailable.' };
							previewCaption.textContent = t('Optimized preview unavailable');
							if (verifiedReadStatus) {
								verifiedReadStatus.classList.remove('is-pending');
								verifiedReadStatus.classList.add('is-warning');
								verifiedReadStatus.textContent = t('Verified result could not be displayed. Generate a new preview before expiry; do not submit this item to Core yet.');
							}
							updateMediaBatchSelectedCount(form);
							updateMediaBatchVerificationStatus(form);
							const retryActions = form.querySelector('[data-toolbox-media-retry-actions]');
							if (retryActions) {
								retryActions.hidden = false;
							}
						}
					);
				}
				row.appendChild(comparison);
			}
			const feedback = el('div', 'npcink-toolbox__media-canary-feedback');
			feedback.setAttribute('data-toolbox-media-canary-feedback', '');
			const feedbackStatus = el('span', 'npcink-toolbox__batch-status', t('Sample review pending'));
			feedbackStatus.setAttribute('data-toolbox-media-canary-feedback-status', '');
			feedback.appendChild(feedbackStatus);
			const acceptButton = el('button', 'button button-small', t('Sample looks good'));
			acceptButton.type = 'button';
			acceptButton.setAttribute('data-toolbox-media-canary-accept', '');
			const rejectButton = el('button', 'button button-small', t('Sample needs work'));
			rejectButton.type = 'button';
			rejectButton.setAttribute('data-toolbox-media-canary-reject', '');
			const reason = document.createElement('select');
			reason.setAttribute('data-toolbox-media-canary-reason', '');
			reason.innerHTML = '<option value="visual_quality_low">' + t('Visual quality is lower') + '</option><option value="savings_too_low">' + t('Savings are too low') + '</option><option value="original_clearer">' + t('Original is clearer') + '</option><option value="unsafe_or_overreaching">' + t('Should not be processed') + '</option><option value="other">' + t('Other') + '</option>';
			reason.hidden = true;
			feedback.appendChild(acceptButton);
			feedback.appendChild(rejectButton);
			feedback.appendChild(reason);
			const sendFeedback = async (outcome, labels) => {
				acceptButton.disabled = true;
				rejectButton.disabled = true;
				reason.disabled = true;
				feedbackStatus.textContent = t('Saving sample feedback...');
				try {
					const candidateId = mediaBatchAttachmentId(state);
					await postJson(config.adapterRestUrl, 'agent-feedback', {
						agent_id: 'media_governance_canary_reviewer',
						source_runtime: 'media_governance',
						local_surface: 'toolbox_media_governance_canary',
						local_outcome: outcome,
						feedback_labels: labels,
						source_object_type: 'attachment',
						source_object_id: String(candidateId),
						source_action_id: 'media-canary-' + String(candidateId),
						source_reason_codes: labels,
						source_score: Math.round(Number(candidate.filesize_bytes || 0) > 0 && Number(derivative.filesize_bytes || 0) > 0 ? Math.max(0, Math.min(100, (1 - Number(derivative.filesize_bytes) / Number(candidate.filesize_bytes)) * 100)) : 0),
						evidence_ref_ids: [String(derivative.artifact_id || derivative.id || 'attachment:' + String(candidateId))],
					});
				feedbackStatus.textContent = outcome === 'accepted' ? t('Accepted and recorded') : t('Rejected and recorded');
				feedbackStatus.classList.add('is-ok');
				feedback.classList.add('is-complete');
			} catch (error) {
				feedbackStatus.textContent = t('Could not save feedback. Try again.');
					feedbackStatus.classList.add('is-warning');
					acceptButton.disabled = false;
					rejectButton.disabled = false;
					reason.disabled = false;
				}
			};
			acceptButton.addEventListener('click', () => sendFeedback('accepted', ['operator_confidence_high']));
			rejectButton.addEventListener('click', () => {
				if (reason.hidden) {
					reason.hidden = false;
					return;
				}
				sendFeedback('rejected', [reason.value]);
			});
			row.appendChild(feedback);
			const proposalUrl = coreHandoffProposalUrl(proposalIdFromResponse(state.batchProposalResult));
			if (proposalUrl) {
				row.appendChild(createLink(proposalUrl, 'Open in Core review'));
			}
			list.appendChild(row);
		});
		result.appendChild(list);
		updateMediaBatchVerificationStatus(form);
	}

	function renderProposalCreated(form, proposal, options) {
		options = options || {};
		const proposalId = proposalIdFromResponse(proposal);
		const receipt = options.receipt || coreHandoffReceipt(proposal, Object.assign({}, options.receiptContext || {}, {
			proposal,
			proposalId,
		}));
		const result = renderShell(
			form,
			{ provider: 'core governance' },
			options.title || 'Core proposal submitted',
			options.summary || 'The derivative artifact is now in Core review as a local media replacement proposal. WordPress writes still require Core approval and preflight.'
		);
		if (!result) {
			return;
		}

		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Proposal'), proposalId);
		appendMeta(meta, t('Status'), proposal && proposal.status ? formatLabel(proposal.status) : '');
		appendMeta(meta, t('Ability'), proposal && proposal.ability_id);
		result.appendChild(meta);
		if (proposalId && config.coreAdminUrl) {
			const actions = el('div', 'npcink-toolbox__result-actions');
			actions.appendChild(createLink(config.coreAdminUrl + '&proposal_id=' + encodeURIComponent(proposalId), 'Open in Core review'));
			result.appendChild(actions);
		}
		const receiptNode = renderCoreHandoffReceipt(receipt);
		if (receiptNode) {
			result.appendChild(receiptNode);
		}
		result.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', 'Next action: continue in Core to approve or reject the proposal. Any later execution evidence and governed backup restore belong to Core, Adapter, and Abilities; Toolbox does not execute or roll back media.'));
		result.appendChild(createRawDetails(proposal, options.rawTitle || 'Core proposal'));
	}

	function unwrapStructuredPayload(payload) {
		if (!payload || typeof payload !== 'object') {
			return payload;
		}

		const candidates = [
			payload.result,
			payload.output,
			payload.result_json,
			payload.data && payload.data.result,
			payload.data && payload.data.output,
			payload.data && payload.data.result_json,
			payload.data && payload.data.run && payload.data.run.result,
			payload.data && payload.data.run && payload.data.run.result_json,
			payload.data,
		];

		for (let i = 0; i < candidates.length; i += 1) {
			const candidate = candidates[i];
			if (!candidate || typeof candidate !== 'object' || candidate === payload) {
				continue;
			}
			if (
				candidate.artifact_type ||
				candidate.output_contract ||
				candidate.evidence_pack ||
				Array.isArray(candidate.results) ||
				Array.isArray(candidate.candidates) ||
				Array.isArray(candidate.images) ||
				candidate.coverage ||
				candidate.sync
			) {
				return candidate;
			}
		}

		return payload;
	}

	function isWebSearchPayload(payload) {
		if (!payload || typeof payload !== 'object') {
			return false;
		}

		const evidencePack = payload.evidence_pack && typeof payload.evidence_pack === 'object' ? payload.evidence_pack : {};
		return payload.artifact_type === 'web_search_results'
			|| payload.output_contract === 'search_evidence_pack.v1'
			|| evidencePack.contract_version === 'search_evidence_pack.v1'
			|| (payload.cloud_ability === 'npcink-cloud/web-search' && Array.isArray(payload.results));
	}

	function renderStructuredResult(form, payload) {
		if (typeof payload === 'string') {
			renderTextResult(form, payload, 'pending');
			return;
		}

		if (!payload || typeof payload !== 'object') {
			renderTextResult(form, '', 'pending');
			return;
		}

		payload = unwrapStructuredPayload(payload);

		if (renderOperatorFeedback(form, payload)) {
			return;
		}

		if (payload.artifact_type === 'image_source_candidates') {
			renderImageSourceCandidates(
				form,
				payload,
				payload.provider_mode === 'ai_generated' ? 'Host-generated image candidates' : ''
			);
			return;
		}

		if (payload.provider === 'unsplash') {
			renderUnsplash(form, payload);
			return;
		}

		if (payload.provider === 'qdrant') {
			renderQdrant(form, payload);
			return;
		}

		if (payload.artifact_type === 'site_knowledge_status') {
			renderSiteKnowledgeStatus(form, payload);
			return;
		}

		if (payload.artifact_type === 'site_knowledge_sync_request') {
			renderSiteKnowledgeSync(form, payload);
			return;
		}

		if (payload.artifact_type === 'site_knowledge_results') {
			renderSiteKnowledgeResults(form, payload);
			return;
		}

		if (isWebSearchPayload(payload)) {
			renderWebSearchResults(form, payload);
			return;
		}

		if (payload.artifact_type === 'web_search_diagnostics') {
			renderWebSearchDiagnostics(form, payload);
			return;
		}

		if (payload.artifact_type === 'editor_content_support_flow') {
			renderEditorContentSupport(form, payload);
			return;
		}

		if (payload.artifact_type === 'hosted_ai_content_support') {
			renderHostedAiContentSupport(form, payload);
			return;
		}

		if (payload.artifact_type === 'hosted_ai_site_helper') {
			renderHostedAiSiteHelper(form, payload);
			return;
		}

		if (payload.artifact_type === 'article_write_plan') {
			renderArticlePlan(form, payload);
			return;
		}

		if (payload.artifact_type === 'media_derivative_handoff') {
			renderMediaDerivativeHandoff(form, payload);
			return;
		}

		if (payload.artifact_type === 'image_candidate_adoption_plan') {
			renderImageCandidateAdoptionPlan(form, payload);
			return;
		}

		if (payload.provider === 'toolbox' && payload.handoff) {
			renderArticleBrief(form, payload);
			return;
		}

		const result = renderShell(form, payload, 'Toolbox result', 'Structured result returned for operator review.');
		if (result) {
			result.appendChild(createRawDetails(payload, 'Complete payload'));
		}
	}

	function applyWebSearchPreset(select, force) {
		if (!(select instanceof HTMLSelectElement)) {
			return;
		}
		const form = select.closest('form');
		if (!(form instanceof HTMLFormElement)) {
			return;
		}
		const option = select.selectedOptions && select.selectedOptions.length ? select.selectedOptions[0] : null;
		if (!option) {
			return;
		}
		const queryInput = form.querySelector('input[name="query"]');
		const recencyInput = form.querySelector('input[name="recency_days"]');
		const maxResultsInput = form.querySelector('input[name="max_results"]');
		const managedSourceInput = form.querySelector('[name="managed_source"]');
		const presetQuery = option.getAttribute('data-toolbox-query') || '';
		const previousPreset = form.getAttribute('data-toolbox-last-preset-query') || '';
		if (queryInput instanceof HTMLInputElement && presetQuery) {
			const currentQuery = String(queryInput.value || '').trim();
			if (force || !currentQuery || currentQuery === previousPreset) {
				queryInput.value = presetQuery;
				form.setAttribute('data-toolbox-last-preset-query', presetQuery);
			}
		}
		const presetRecency = option.getAttribute('data-toolbox-recency');
		if (recencyInput instanceof HTMLInputElement && presetRecency !== null) {
			recencyInput.value = presetRecency;
		}
		const presetMaxResults = option.getAttribute('data-toolbox-max-results');
		if (maxResultsInput instanceof HTMLInputElement && presetMaxResults !== null) {
			maxResultsInput.value = presetMaxResults;
		}
		const presetManagedSource = option.getAttribute('data-toolbox-managed-source');
		if ((managedSourceInput instanceof HTMLInputElement || managedSourceInput instanceof HTMLSelectElement) && presetManagedSource !== null) {
			managedSourceInput.value = presetManagedSource;
		}
	}

	function initWebSearchPresets() {
		document.querySelectorAll('form[data-toolbox-endpoint="web-search/test"] select[name="intent"]').forEach((select) => {
			if (!(select instanceof HTMLSelectElement)) {
				return;
			}
			applyWebSearchPreset(select, true);
			select.addEventListener('change', () => applyWebSearchPreset(select, false));
		});
	}

	async function runTool(form) {
		const endpoint = form.getAttribute('data-toolbox-endpoint');
		if (!endpoint || !config.restUrl) {
			return;
		}
		if (form.matches('[data-toolbox-media-alt-caption-review]')) {
			updateMediaAltCaptionScope(form);
			const submit = form.querySelector('button[type="submit"]');
			if (!(submit instanceof HTMLButtonElement) || submit.disabled) return;
		}
		if (!beginToolboxInFlight(form, 'tool')) {
			return;
		}

		try {
			renderTextResult(form, config.labels && config.labels.running ? config.labels.running : 'Running...', 'pending');

			const response = await fetch(config.restUrl.replace(/\/$/, '') + '/' + endpoint, {
				method: 'POST',
				headers: {
					'Content-Type': 'application/json',
					'X-WP-Nonce': config.nonce || '',
				},
				body: JSON.stringify(serialize(form)),
			});

			const payload = await response.json();
			if (!response.ok) {
				throw Object.assign({ status: response.status }, payload || {});
			}

			if (payload && payload.text) {
				let text = payload.text;
				if (payload.annotations && payload.annotations.length) {
					text += '\n\nAnnotations:\n' + JSON.stringify(payload.annotations, null, 2);
				}
				renderTextResult(form, text, 'ok');
				return;
			}

			renderStructuredResult(form, payload);
		} finally {
			endToolboxInFlight(form);
		}
	}

	async function waitForMediaDerivativeResult(runId, onProgress) {
		let lastStatus = '';
		for (let attempt = 0; attempt < 30; attempt += 1) {
			const statusPayload = await getJson(config.restUrl, 'media-derivative-preview/' + encodeURIComponent(runId));
			lastStatus = cloudStatus(statusPayload);
			if (lastStatus === 'failed' || lastStatus === 'error') {
				throw statusPayload;
			}
			if (lastStatus === 'succeeded' || lastStatus === 'complete' || lastStatus === 'completed') {
				if (typeof onProgress === 'function') {
					onProgress('read', t('Cloud processing finished. Reading and verifying the short-lived result.'));
				}
				return getJson(config.restUrl, 'media-derivative-preview/' + encodeURIComponent(runId) + '/result');
			}
			if (typeof onProgress === 'function' && attempt === 0) {
				onProgress('process', t('Cloud is processing the uploaded source.'));
			}
			await sleep(1500);
		}
		throw {
			code: 'cloud_media_derivative_poll_timeout',
			message: 'Media derivative run did not finish before the preview timeout.',
			run_id: runId,
			last_status: lastStatus,
		};
	}

	async function finishMediaDerivativePreview(resumeContext, onProgress) {
		resumeContext = asObject(resumeContext);
		const input = asObject(resumeContext.input);
		const mediaDetails = asObject(resumeContext.media_details);
		const previewOnly = resumeContext.preview_only === true;
		const outputFilenameBase = String(resumeContext.output_filename_base || '');
		const createPayload = asObject(resumeContext.create);
		const runId = String(resumeContext.run_id || createPayload.run_id || (createPayload.cloud_run && createPayload.cloud_run.run_id) || '');
		if (!runId || !input.attachment_id) {
			throw { message: 'The existing media derivative run context is incomplete.' };
		}

		let resultPayload;
		try {
			resultPayload = await waitForMediaDerivativeResult(runId, onProgress);
		} catch (error) {
			if (isMediaDerivativePollTimeout(error)) {
				throw Object.assign({}, error, {
					media_derivative_resume: {
						contract_version: 'toolbox_media_derivative_resume.v1',
						run_id: runId,
						create: createPayload,
						input,
						media_details: mediaDetails,
						output_filename_base: outputFilenameBase,
						preview_only: previewOnly,
					},
				});
			}
			throw error;
		}
		const derivative = derivativeFromResult(resultPayload);
		const localReview = localReviewFromResult(resultPayload);
		const optimization = asObject(resultPayload && (resultPayload.optimization || (resultPayload.cloud_result && resultPayload.cloud_result.optimization)));
		if (optimization.status === 'skipped') {
			return {
				abilityInput: input,
				mediaDetailsInput: mediaDetails || {},
				outputFilenameBase,
				create: createPayload,
				result: resultPayload,
				runId,
				skipped: true,
				optimization,
			};
		}
		if (!derivative || !derivative.artifact_id) {
			throw { message: 'Cloud result did not include a derivative artifact id.' };
		}
		const localReviewTransport = mediaDerivativeLocalReviewTransport(localReview);
		if (!localReviewTransport || localReviewTransport.artifact.artifact_id !== derivative.artifact_id || localReviewTransport.artifact.expires_at !== derivative.expires_at) {
			throw { message: 'Toolbox did not return a canonical local review projection for the Cloud artifact.' };
		}
		if (typeof onProgress === 'function') {
			onProgress('read', t('The result descriptor passed validation. Loading the image for visual verification.'));
		}
		if (previewOnly) {
			return {
				abilityInput: input,
				mediaDetailsInput: mediaDetails || {},
				outputFilenameBase,
				create: createPayload,
				result: resultPayload,
				runId,
				derivative,
				localReview,
				localReviewStatus: 'pending',
			};
		}
		const preflightState = {
			abilityInput: input,
			runId,
			derivative,
			localReview,
		};
		let preflightEnvelope = null;
		try {
			preflightEnvelope = await postJson(config.adapterRestUrl, 'run-read-ability', {
				ability_id: 'npcink-abilities-toolkit/build-media-adoption-preflight-summary',
				input: preflightInputFromState(preflightState),
			});
		} catch (error) {
			preflightEnvelope = {
				error: formatErrorMessage(error, 'Media adoption preflight is unavailable.'),
			};
		}

		const proposalRequest = {
			ability_response: createPayload.ability_response || {},
			cloud_result: resultPayload.cloud_result || resultPayload,
			derivative_artifact: derivative,
		};
		if (hasReviewedMediaDetails(mediaDetails)) {
			proposalRequest.media_details_input = mediaDetails;
		}
		const proposalEnvelope = await postJson(config.restUrl, 'media-derivative-optimization-payload', proposalRequest);

		return {
			abilityInput: input,
			mediaDetailsInput: mediaDetails || {},
			outputFilenameBase,
			create: createPayload,
			result: resultPayload,
			runId,
			derivative,
			localReview,
			localReviewStatus: 'pending',
			proposalPayload: proposalEnvelope.proposal_payload || {},
			proposalEnvelope,
			fromPlanRequest: proposalEnvelope.from_plan_request || null,
			preflightEnvelope,
		};
	}

	async function createMediaDerivativePreview(input, mediaDetails, previewOnly, onProgress, outputFilenameBase) {
		if (!input.attachment_id) {
			throw { message: 'Select an image attachment before generating a preview.' };
		}

		if (typeof onProgress === 'function') {
			onProgress('upload', t('Uploading the selected WordPress image through Cloud Addon.'));
		}
		const createPayload = await postJson(config.restUrl, 'media-derivative-preview', { input });
		const runId = createPayload.run_id || (createPayload.cloud_run && createPayload.cloud_run.run_id) || '';
		if (!runId) {
			throw { message: 'Toolbox did not return a Cloud run id.' };
		}
		if (typeof onProgress === 'function') {
			onProgress('process', t('Source accepted. Cloud is generating the optimized image.'));
		}
		return finishMediaDerivativePreview({
			contract_version: 'toolbox_media_derivative_resume.v1',
			run_id: runId,
			create: createPayload,
			input,
			media_details: mediaDetails || {},
			output_filename_base: String(outputFilenameBase || ''),
			preview_only: previewOnly === true,
		}, onProgress);
	}

	async function runMediaDerivative(form) {
		if (!config.restUrl) {
			throw { message: t('Npcink Toolbox REST URL is unavailable.') };
		}

		const input = mediaDerivativeInput(form);
		const mediaDetails = mediaDetailsInput(form);
		const outputFilenameBase = mediaDerivativeOutputFilename(form);
		const previewOnly = form.hasAttribute('data-toolbox-media-derivative-preview-only');
		form.__npcinkMediaDerivativeState = null;
		form.__npcinkMediaDerivativePendingRun = null;
		updateMediaDerivativeSubmitState(form, null);
		renderMediaDerivativeProgress(form, 'upload', t('Preparing the selected image for Cloud processing.'));
		const state = await createMediaDerivativePreview(input, mediaDetails, previewOnly, (stage, detail) => {
			renderMediaDerivativeProgress(form, stage, detail);
		}, outputFilenameBase);
		form.__npcinkMediaDerivativeState = state;
		form.__npcinkMediaDerivativePendingRun = null;
		updateMediaDerivativeSubmitState(form, state);
		renderMediaDerivativeRun(
			form,
			state,
			previewOnly ? 'Cloud generated a short-lived derivative preview. This check does not submit a Core proposal or write media.' : ''
		);
	}

	async function continueMediaDerivativeRun(form, resumeContext) {
		resumeContext = asObject(resumeContext);
		if (!resumeContext.run_id || !resumeContext.create || !resumeContext.input) {
			throw { message: 'No resumable media derivative run context is available.' };
		}
		const batchAttachmentId = parseInt(resumeContext.batch_attachment_id || '0', 10) || 0;
		renderMediaDerivativeProgress(form, 'process', t('Still checking the previous image task. Nothing is uploaded again.'));
		let state;
		try {
			state = await finishMediaDerivativePreview(resumeContext, (stage, detail) => {
				renderMediaDerivativeProgress(form, stage, detail);
			});
		} catch (error) {
			if (batchAttachmentId && isMediaDerivativePollTimeout(error) && mediaDerivativeTimeoutContext(error)) {
				error.media_derivative_resume.batch_attachment_id = batchAttachmentId;
			}
			throw error;
		}

		if (batchAttachmentId) {
			const states = Array.isArray(form.__npcinkMediaDerivativeBatchStates) ? form.__npcinkMediaDerivativeBatchStates : [];
			const stateIndex = states.findIndex((item) => mediaBatchAttachmentId(item) === batchAttachmentId);
			const previousState = stateIndex >= 0 ? states[stateIndex] : {};
			state.batchCandidate = asObject(previousState.batchCandidate);
			state.batchStatus = 'preview_verification_pending';
			if (stateIndex >= 0) {
				states[stateIndex] = state;
			} else {
				states.push(state);
			}
			form.__npcinkMediaDerivativeBatchStates = states;
			updateMediaBatchSelectedCount(form);
			renderMediaDerivativeBatchResults(form, states, 'Cloud run result received', 'The existing run returned artifact evidence. Verified browser image reads are still required before Core submission.', {
				selected_count: selectedMediaBatchCandidates(form).length,
				previewed_count: states.filter(mediaBatchPreviewReady).length,
				failed_count: states.filter((item) => item && (item.batchPreviewError || item.localReviewStatus === 'failed')).length,
				operator_next_action: 'Wait for the local preview image to verify, then review it before Core submission.',
			});
			return;
		}

		form.__npcinkMediaDerivativePendingRun = null;
		form.__npcinkMediaDerivativeState = state;
		updateMediaDerivativeSubmitState(form, state);
		renderMediaDerivativeRun(form, state, 'The existing Cloud run returned an artifact descriptor. Verify the local preview before Core submission.');
	}

	async function resolveMediaAttachmentUrl(form) {
		if (!config.adapterRestUrl) {
			throw { message: t('Npcink Adapter REST URL is unavailable.') };
		}
		const url = mediaUrlValue(form);
		if (!url) {
			throw { message: 'Paste a local uploads URL before resolving an attachment.' };
		}

		renderTextResult(form, t('Resolving media URL...'), 'pending');
		const resolutionEnvelope = await postJson(config.adapterRestUrl, 'run-read-ability', {
			ability_id: 'npcink-abilities-toolkit/resolve-media-attachment-by-url',
			input: {
				url,
				max_candidates: 10,
			},
		});
		const resolution = planDataFromEnvelope(resolutionEnvelope) || {};
		renderMediaUrlResolution(form, resolutionEnvelope, resolution);
		if (resolution.attachment_id) {
			renderTextResult(form, t('Media URL resolved to attachment #') + String(resolution.attachment_id) + t('. Generate a preview to continue.'), 'ok');
			return;
		}
		renderTextResult(form, t('Media URL resolution returned candidates. Choose one attachment before generating a preview.'), 'warning');
	}

	async function buildMediaDerivativeBatchPlan(form) {
		if (!config.restUrl) {
			throw { message: t('Npcink Toolbox REST URL is unavailable.') };
		}
		if (!beginToolboxInFlight(form, 'media-batch-plan')) {
			return;
		}

		try {
			await ensureMediaOptimizationCloudReady(form);
			const input = mediaDerivativeBatchPlanInput(form);
			renderTextResult(form, t('Building media derivative batch plan...'), 'pending');
			const planEnvelope = await postJson(config.restUrl, 'media-optimization-manifest', input);
			await completeMediaDerivativeBatchPlan(form, planEnvelope);
		} finally {
			endToolboxInFlight(form);
		}
	}

	async function ensureMediaOptimizationCloudReady(form) {
		if (!config.restUrl) {
			throw { message: t('Npcink Toolbox REST URL is unavailable.') };
		}

		try {
			const health = await getJson(config.restUrl, 'media-optimization-health');
			if (health && health.ready === true) return health;
			const blockedReason = health && health.blocked_reason ? String(health.blocked_reason) : 'cloud_runtime_unavailable';
			const advice = mediaOptimizationCloudAdvice(blockedReason);
			throw {
				code: 'toolbox_media_cloud_unavailable',
				blocked_reason: blockedReason,
				next_action: health && health.next_action ? String(health.next_action) : 'check_cloud_connection',
				message: advice + ' ' + t('Connect Npcink Cloud and try again.'),
			};
		} catch (error) {
			if (error && error.code === 'toolbox_media_cloud_unavailable') throw error;
			throw Object.assign({}, error || {}, {
				code: error && error.code ? error.code : 'toolbox_media_cloud_unavailable',
				message: mediaOptimizationCloudAdvice(error && error.code ? error.code : 'cloud_runtime_unavailable') + ' ' + t('Connect Npcink Cloud and try again.'),
			});
		}
	}

	function mediaOptimizationCloudAdvice(reason) {
		reason = String(reason || '').toLowerCase();
		if (reason.indexOf('not_installed') >= 0) {
			return t('Install the Cloud Addon plugin, then return here to check media optimization again.');
		}
		if (reason.indexOf('not_connected') >= 0 || reason.indexOf('connection') >= 0) {
			return t('Open Cloud Addon settings, save and verify the connection, then check media optimization again.');
		}
		if (reason.indexOf('capability') >= 0 || reason.indexOf('feature') >= 0 || reason.indexOf('unsupported') >= 0) {
			return t('Cloud Addon is connected, but the media optimization capability is unavailable. Update or enable that capability, then retry.');
		}
		return t('Cloud media optimization is unavailable. Check Cloud Addon transport status, then retry.');
	}

	function representativeMediaCandidates(candidates) {
		const picked = [];
		const add = (candidate) => {
			if (candidate && !picked.some((item) => mediaBatchAttachmentId(item) === mediaBatchAttachmentId(candidate))) picked.push(candidate);
		};
		const bySize = candidates.slice().sort((a, b) => Number(b.filesize_bytes || 0) - Number(a.filesize_bytes || 0));
		add(bySize[0]);
		add(candidates.find((item) => item.is_oversized));
		['png', 'jpeg', 'webp'].forEach((format) => add(candidates.find((item) => String(item.source_format || '') === format)));
		bySize.forEach((candidate) => { if (picked.length < 6) add(candidate); });
		return picked.slice(0, 6);
	}

	function estimatedMediaOptimizationSavings(plan, sampleStates) {
		const qualified = asArray(sampleStates).filter((state) => !state.skipped && Number(asObject(state.derivative).filesize_bytes || 0) > 0);
		const sampledSourceBytes = qualified.reduce((total, state) => total + Number(asObject(state.batchCandidate).filesize_bytes || 0), 0);
		const sampledSavedBytes = qualified.reduce((total, state) => {
			const before = Number(asObject(state.batchCandidate).filesize_bytes || 0);
			const after = Number(asObject(state.derivative).filesize_bytes || 0);
			return total + Math.max(0, before - after);
		}, 0);
		if (!sampledSourceBytes || !sampledSavedBytes) return 0;
		const candidateBytes = asArray(plan.candidates).reduce((total, candidate) => total + Number(candidate.filesize_bytes || 0), 0);
		return Math.round(candidateBytes * sampledSavedBytes / sampledSourceBytes);
	}

	function renderOneClickMediaBatch(form, batch, sampleStates, plan) {
		const host = form.querySelector('[data-toolbox-media-batch-plan]');
		if (!host) return;
		host.hidden = false;
		host.replaceChildren();
		const summary = asObject(batch.summary);
		const planSummary = asObject(asObject(plan).summary);
		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Images found'), Number(planSummary.candidate_count || summary.total || 0));
		appendMeta(meta, t('Estimated saving'), mediaOptimizationBytes(estimatedMediaOptimizationSavings(plan, sampleStates)));
		appendMeta(meta, t('Skipped during check'), Number(planSummary.skipped_count || 0));
		appendMeta(meta, t('Preview sample'), String(asArray(sampleStates).length) + ' / 6');
		appendMeta(meta, t('Maximum batch size'), 1000);
		host.appendChild(meta);
		host.appendChild(el('p', 'description', t('Estimated saving is extrapolated from the small sample checked above; the real result may differ.')));
		const failedIds = new Set(asArray(sampleStates).filter((state) => state && (state.batchPreviewError || state.localReviewStatus === 'failed')).map((state) => mediaBatchAttachmentId(state)).filter(Boolean));
		const selection = el('details', 'npcink-toolbox__result-details');
		selection.open = true;
		selection.appendChild(el('summary', '', t('Images to optimize')));
		const selectionList = el('div', 'npcink-toolbox__batch-list');
		asArray(plan.candidates).forEach((candidate) => {
			const attachmentId = mediaBatchAttachmentId(candidate);
			const row = el('label', 'npcink-toolbox__batch-row');
			const checkbox = document.createElement('input');
			checkbox.type = 'checkbox';
			checkbox.checked = !failedIds.has(attachmentId);
			checkbox.setAttribute('data-toolbox-media-batch-candidate', String(attachmentId));
			checkbox.addEventListener('change', function () { updateMediaBatchSelectedCount(form); });
			row.appendChild(checkbox);
			const body = el('span', 'npcink-toolbox__batch-row-body');
			body.appendChild(el('strong', '', String(candidate.title || ('Image #' + attachmentId))));
			body.appendChild(el('small', '', candidate.filesize_bytes ? mediaOptimizationBytes(candidate.filesize_bytes) : ''));
			row.appendChild(body);
			row.__npcinkMediaBatchCandidate = candidate;
			selectionList.appendChild(row);
		});
		selection.appendChild(selectionList);
		host.appendChild(selection);
		if (Array.isArray(sampleStates) && sampleStates.length) {
			const samples = el('div', 'npcink-toolbox__media-samples');
			sampleStates.forEach((state) => {
				const candidate = asObject(state.batchCandidate);
				const row = el('article', 'npcink-toolbox__result-item');
				row.appendChild(el('h4', '', String(candidate.title || ('Image #' + mediaBatchAttachmentId(candidate)))));
				if (state.batchPreviewError) {
					row.appendChild(el('p', 'npcink-toolbox__result-notice is-error', t('Sample preview could not be verified. Check the images again before starting optimization.')));
				} else if (state.skipped) {
					row.appendChild(el('p', 'npcink-toolbox__result-notice is-pending', t('Cloud checked this image and skipped it because the safe saving threshold was not met.')));
				} else {
					const comparison = el('div', 'npcink-toolbox__media-comparison');
					const original = el('img'); original.src = String(candidate.url || ''); original.alt = '';
					const before = el('figure'); before.append(original, el('figcaption', '', t('Original')));
					comparison.appendChild(before);
					const transport = mediaDerivativeLocalReviewTransport(state.localReview);
					if (transport) {
						const optimized = el('img'); optimized.alt = '';
						const after = el('figure'); after.append(optimized, el('figcaption', '', t('Optimized preview')));
						comparison.appendChild(after);
						startMediaDerivativePreviewImage(optimized, state.localReview, () => {
							state.localReviewStatus = 'verified';
							syncOneClickMediaBatchStartState(form, plan, sampleStates);
						}, () => {
							state.localReviewStatus = 'failed';
							syncOneClickMediaBatchStartState(form, plan, sampleStates);
						});
					}
					row.appendChild(comparison);
					row.appendChild(el('p', '', mediaBatchSavingsLabel(candidate.filesize_bytes, asObject(state.derivative).filesize_bytes)));
				}
				samples.appendChild(row);
			});
			host.appendChild(samples);
		}
	}

	function syncOneClickMediaBatchStartState(form, plan, sampleStates) {
		const submitButton = form.querySelector('[data-toolbox-submit-media-batch-proposals]');
		if (!(submitButton instanceof HTMLButtonElement)) return;
		const states = asArray(sampleStates);
		const selectedIds = new Set(selectedMediaBatchCandidates(form).map((candidate) => mediaBatchAttachmentId(candidate)).filter(Boolean));
		const selectedStates = states.filter((state) => selectedIds.has(mediaBatchAttachmentId(state)));
		const hasVerifiedPreview = selectedStates.some((state) => !state.skipped && state.localReviewStatus === 'verified');
		const allSettled = selectedStates.length === 0 || selectedStates.every((state) => state.skipped || state.localReviewStatus === 'verified' || state.localReviewStatus === 'failed' || state.batchPreviewError);
		const ready = selectedIds.size > 0 && allSettled && hasVerifiedPreview;
		submitButton.disabled = !ready;
		submitButton.hidden = !ready;
	}

	function mediaOptimizationBytes(bytes) {
		bytes = Number(bytes || 0);
		if (bytes >= 1048576) return (bytes / 1048576).toFixed(1) + ' MB';
		if (bytes >= 1024) return Math.round(bytes / 1024) + ' KB';
		return Math.max(0, Math.round(bytes)) + ' B';
	}

	function mediaOptimizationFailureLabel(reason) {
		const labels = {
			processing_failed: t('Optimization failed while processing this image.'),
			cloud_not_qualified: t('Cloud did not find a safe saving threshold for this image.'),
			source_fingerprint_changed: t('The source image changed after the plan was built.'),
		};
		return labels[String(reason || '')] || t('This image needs review before it can be retried.');
	}

	function mediaOptimizationRecoveryLabel(reason) {
		const recovery = {
			processing_failed: t('Retry this image or continue the batch after checking Cloud readiness.'),
			cloud_not_qualified: t('No replacement was applied. Leave it skipped or rebuild the plan after changing the optimization settings.'),
			source_fingerprint_changed: t('Rebuild the exact batch plan before retrying this image.'),
		};
		return recovery[String(reason || '')] || t('Refresh the batch history and retry this image when it is ready.');
	}

	function renderMediaOptimizationHistory(form, batch) {
		const host = form.querySelector('[data-toolbox-media-batch-history]');
		if (!host || !batch || !batch.batch_id) return;
		const previous = host.querySelector('[data-toolbox-media-history-summary]');
		if (previous) previous.remove();
		const previousAttention = host.querySelector('[data-toolbox-media-history-attention]');
		if (previousAttention) previousAttention.remove();
		const summary = asObject(batch.summary);
		const block = el('div', 'npcink-toolbox__media-history-summary');
		block.setAttribute('data-toolbox-media-history-summary', '');
		block.appendChild(el('strong', '', formatDateTime(batch.created_at_gmt) || t('Latest batch')));
		block.appendChild(el('p', '', [
			t('Optimized ') + String(summary.success || 0),
			t('skipped ') + String(summary.skipped || 0),
			t('failed ') + String(summary.failed || 0),
			mediaOptimizationBytes(summary.bytes_saved || 0) + t(' saved'),
		].join(' · ')));
		block.appendChild(el('p', 'description', new Date(String(batch.recoverable_until_gmt || '')).getTime() < Date.now()
			? t('Restore period has ended. Backups are still kept until you separately choose to clean them up.')
			: t('Individual and whole-batch restore remain available until ') + formatDateTime(batch.recoverable_until_gmt) + '.'));
		const cleanup = asObject(batch.backup_cleanup_preview);
		if (Number(cleanup.expired || 0) > 0) {
			block.appendChild(el('p', 'description', t('There are ') + String(cleanup.expired) + t(' expired backup(s) eligible for administrator cleanup. Current media files are never removed.')));
			const cleanupActions = el('div', 'npcink-toolbox__inline-actions');
			const cleanupButton = el('button', 'button', t('Clean expired backups'));
			cleanupButton.type = 'button';
			cleanupButton.setAttribute('data-toolbox-cleanup-expired-backups', '');
			cleanupActions.appendChild(cleanupButton);
			block.appendChild(cleanupActions);
		}
		const restorable = asArray(batch.items).filter((item) => item.status === 'completed' && item.restore_status !== 'restored');
		if (restorable.length) {
			const actions = el('div', 'npcink-toolbox__inline-actions');
			const select = document.createElement('select');
			select.setAttribute('data-toolbox-media-restore-selection', '');
			restorable.forEach((item) => {
				const option = document.createElement('option');
				option.value = String(item.attachment_id || '');
				option.textContent = String(item.title || ('Image #' + item.attachment_id));
				select.appendChild(option);
			});
			const one = el('button', 'button', t('Restore selected image'));
			one.type = 'button'; one.setAttribute('data-toolbox-restore-media-batch-item', '');
			const all = el('button', 'button', t('Restore whole batch'));
			all.type = 'button'; all.setAttribute('data-toolbox-restore-media-batch-all', '');
			actions.append(select, one, all);
			block.appendChild(actions);
		}
		host.appendChild(block);
		const attentionItems = asArray(batch.items).filter((item) => item && (item.status === 'failed' || (item.status === 'skipped' && item.error_code && item.error_code !== 'not_selected')));
		if (attentionItems.length) {
			const attention = el('div', 'npcink-toolbox__media-history-attention');
			attention.setAttribute('data-toolbox-media-history-attention', '');
			attention.appendChild(el('h4', '', t('Items needing attention')));
			const list = el('ul', 'npcink-toolbox__media-history-failures');
			attentionItems.forEach((item) => {
				const reason = String(item.error_code || '');
				const row = el('li', 'npcink-toolbox__media-history-failure');
				row.appendChild(el('strong', '', String(item.title || ('Image #' + item.attachment_id))));
				row.appendChild(el('span', '', mediaOptimizationFailureLabel(reason)));
				row.appendChild(el('small', 'description', mediaOptimizationRecoveryLabel(reason)));
				list.appendChild(row);
			});
			attention.appendChild(list);
			host.appendChild(attention);
		}
	}

	async function restoreMediaOptimizationItem(form, attachmentId) {
		const batch = asObject(form.__npcinkMediaOptimizationBatch);
		if (!batch.batch_id || !attachmentId) throw { message: t('Choose an optimized image to restore.') };
		const updated = await postJson(config.restUrl, 'media-optimization-batches/' + encodeURIComponent(batch.batch_id) + '/items/' + encodeURIComponent(String(attachmentId)) + '/restore', {});
		form.__npcinkMediaOptimizationBatch = updated;
		renderMediaOptimizationHistory(form, updated);
		return updated;
	}

	async function restoreWholeMediaOptimizationBatch(form) {
		let batch = asObject(form.__npcinkMediaOptimizationBatch);
		const items = asArray(batch.items).filter((item) => item.status === 'completed' && item.restore_status !== 'restored');
		if (!window.confirm(t('Restore all ') + String(items.length) + t(' optimized image(s) in this batch to their originals now?'))) {
			return;
		}
		const failedLabels = [];
		for (let index = 0; index < items.length; index += 1) {
			renderTextResult(form, t('Restoring ') + String(index + 1) + t(' of ') + String(items.length) + '...', 'pending');
			try {
				batch = await restoreMediaOptimizationItem(form, items[index].attachment_id);
			} catch (error) {
				// A failed restore is isolated; continue with the next recorded image,
				// but keep it visible so the operator knows exactly which images remain optimized.
				failedLabels.push(String(items[index].title || ('Image #' + items[index].attachment_id)));
			}
		}
		if (failedLabels.length) {
			renderTextResult(form, t('Batch restore finished, but ') + String(failedLabels.length) + t(' image(s) could not be restored: ') + failedLabels.join(', ') + t(' Retry them individually.'), 'error');
		} else {
			renderTextResult(form, t('Batch restore finished. Every image in this batch is back to its original.'), 'ok');
		}
	}

	async function cleanupExpiredMediaBackups(form, button) {
		const preview = asObject(asObject(form.__npcinkMediaOptimizationBatch).backup_cleanup_preview);
		if (Number(preview.expired || 0) <= 0) throw { message: t('No expired backups are available for cleanup.') };
		if (!window.confirm(t('Clean the expired media backups now? Current media files will not be removed.'))) return;
		button.disabled = true;
		const result = await postJson(config.restUrl, 'media-backup-cleanup/confirm', { confirm: true, preview_verified: true, preview_expired: Number(preview.expired || 0) });
		const batch = await getJson(config.restUrl, 'media-optimization-batches/current');
		form.__npcinkMediaOptimizationBatch = batch;
		renderMediaOptimizationHistory(form, batch);
		renderTextResult(form, t('Expired backup cleanup finished.'), 'ok');
		return result;
	}

	async function completeMediaDerivativeBatchPlan(form, planEnvelope) {
		const plan = normalizeMediaDerivativeBatchPlan(planDataFromEnvelope(planEnvelope) || {});
		form.__npcinkMediaDerivativeBatchReadAuthorization = null;
		form.__npcinkMediaDerivativeBatchPlan = plan;
		const batch = await postJson(config.restUrl, 'media-optimization-batches', { plan });
		form.__npcinkMediaOptimizationBatch = batch;
		const resizeChoice = form.querySelector('[data-toolbox-media-resize-choice]');
		if (resizeChoice) resizeChoice.hidden = !(Number(asObject(plan.summary).oversized_count || 0) > 0);
		const samples = representativeMediaCandidates(asArray(plan.candidates));
		const states = [];
		for (let index = 0; index < samples.length; index += 1) {
			const candidate = samples[index];
			renderTextResult(form, t('Checking sample ') + String(index + 1) + t(' of ') + String(samples.length) + '...', 'pending');
			try {
				const state = await createMediaDerivativePreview(asObject(candidate.cloud_request_input), {}, true, null, '', true);
				state.batchCandidate = candidate;
				states.push(state);
			} catch (error) {
				states.push({ batchCandidate: candidate, batchPreviewError: error });
			}
		}
		form.__npcinkMediaDerivativeBatchStates = states;
		renderOneClickMediaBatch(form, batch, states, plan);
		syncOneClickMediaBatchStartState(form, plan, states);
		renderTextResult(form, t('Check complete. Review the samples, then start optimization once.'), 'ok');
	}


	async function runMediaDerivativeBatchPreviews(form) {
		if (!config.adapterRestUrl) {
			throw { message: t('Npcink Adapter REST URL is unavailable.') };
		}

		const candidates = selectedMediaBatchCandidates(form);
		if (!candidates.length) {
			throw { message: t('Select at least one batch candidate before generating previews.') };
		}
		syncWatermarkTemplateSelection(form);
		const raw = serialize(form);
		const cropInput = mediaDerivativeCropInput(raw);
		const watermarkInput = mediaDerivativeWatermarkInput(raw);
		const states = [];
		form.__npcinkMediaDerivativeBatchStates = states;
		updateMediaBatchSelectedCount(form);
		for (let index = 0; index < candidates.length; index += 1) {
			const candidate = candidates[index] || {};
			const input = Object.assign({}, candidate.cloud_request_input || {}, cropInput, watermarkInput);
			if (!input.attachment_id && candidate.attachment_id) {
				input.attachment_id = candidate.attachment_id;
			}
			const itemLabel = 'Item ' + String(index + 1) + ' of ' + String(candidates.length) + ': ';
			renderMediaDerivativeProgress(form, 'upload', itemLabel + 'preparing the selected source.');
			try {
				const state = await createMediaDerivativePreview(input, {}, false, (stage, detail) => {
					renderMediaDerivativeProgress(form, stage, itemLabel + detail);
				});
				state.batchCandidate = candidate;
				state.batchStatus = 'preview_verification_pending';
				states.push(state);
			} catch (error) {
				const resumeContext = mediaDerivativeTimeoutContext(error);
				if (resumeContext) {
					resumeContext.batch_attachment_id = mediaBatchAttachmentId(candidate) || parseInt(input.attachment_id || '0', 10) || 0;
				}
				states.push({
					abilityInput: input,
					batchCandidate: candidate,
					batchStatus: 'preview_failed',
					batchPreviewError: error,
				});
			}
		}

		form.__npcinkMediaDerivativeBatchStates = states;
		const previewReadyCount = states.filter(mediaBatchPreviewReady).length;
		const failedCount = states.filter((state) => state && state.batchPreviewError).length;
		updateMediaBatchSelectedCount(form);
		renderMediaDerivativeBatchResults(form, states, '', '', {
			selected_count: candidates.length,
			submitted_count: 0,
			previewed_count: previewReadyCount,
			failed_count: failedCount,
			retryable: failedCount > 0,
			operator_next_action: failedCount > 0 ? 'Continue checking timed-out runs or retry only failed previews.' : 'Wait for verified local image reads, then review selected previews before Core submission.',
			retry_guidance: failedCount > 0 ? 'Retry failed previews without regenerating successful items, or deselect failed rows before Core submission.' : 'Change selected media or rebuild the plan before generating previews again.',
		});
	}

	async function retryFailedMediaDerivativeBatchPreviews(form) {
		const states = Array.isArray(form.__npcinkMediaDerivativeBatchStates) ? form.__npcinkMediaDerivativeBatchStates : [];
		const failedIndexes = states.map((state, index) => state && (state.batchPreviewError || state.localReviewStatus === 'failed') ? index : -1).filter((index) => index >= 0);
		if (!failedIndexes.length) {
			throw { message: t('No failed previews are available to retry.') };
		}

		for (let offset = 0; offset < failedIndexes.length; offset += 1) {
			const stateIndex = failedIndexes[offset];
			const failedState = states[stateIndex] || {};
			const itemLabel = 'Retry ' + String(offset + 1) + ' of ' + String(failedIndexes.length) + ': ';
			renderMediaDerivativeProgress(form, 'upload', itemLabel + 'preparing the failed item again.');
			try {
				const retriedState = await createMediaDerivativePreview(asObject(failedState.abilityInput), {}, false, (stage, detail) => {
					renderMediaDerivativeProgress(form, stage, itemLabel + detail);
				});
				retriedState.batchCandidate = asObject(failedState.batchCandidate);
				retriedState.batchStatus = 'preview_verification_pending';
				states[stateIndex] = retriedState;
			} catch (error) {
				const resumeContext = mediaDerivativeTimeoutContext(error);
				if (resumeContext) {
					resumeContext.batch_attachment_id = mediaBatchAttachmentId(failedState);
				}
				failedState.batchPreviewError = error;
				failedState.batchStatus = 'preview_failed';
				states[stateIndex] = failedState;
			}
		}

		form.__npcinkMediaDerivativeBatchStates = states;
		const previewReadyCount = states.filter(mediaBatchPreviewReady).length;
		const failedCount = states.filter((state) => state && (state.batchPreviewError || state.localReviewStatus === 'failed')).length;
		updateMediaBatchSelectedCount(form);
		renderMediaDerivativeBatchResults(form, states, 'Preview retry finished', failedCount > 0 ? 'Some previews still need attention.' : 'Artifact descriptors returned; verified browser image reads are still required.', {
			selected_count: selectedMediaBatchCandidates(form).length,
			previewed_count: previewReadyCount,
			failed_count: failedCount,
			retryable: failedCount > 0,
			operator_next_action: failedCount > 0 ? 'Retry failed previews again or deselect those rows.' : 'Review selected previews, then submit selected items to Core review.',
			retry_guidance: failedCount > 0 ? 'Successful preview evidence was preserved.' : '',
		});
	}

	async function submitMediaDerivativeBatchProposals(form) {
		let batch = asObject(form.__npcinkMediaOptimizationBatch);
		if (!batch.batch_id) throw { message: t('Check optimizable images before starting.') };
		// One foreground run per form: a second concurrent loop would double-replace
		// images and overwrite the shared batch state from two directions.
		if (form.hasAttribute('data-toolbox-media-batch-running')) {
			return;
		}
		const selectedCount = selectedMediaBatchCandidates(form).length;
		const resuming = ['running', 'paused'].includes(String(batch.status || ''));
		if (!resuming && !window.confirm(t('Start optimizing the selected images now? ') + String(selectedCount) + t(' selected image(s) will be replaced with Cloud-qualified versions. Originals stay available for restore.'))) {
			return;
		}
		form.setAttribute('data-toolbox-media-batch-running', '1');
		form.__npcinkMediaBatchCancelRequested = false;
		const cancelButton = form.querySelector('[data-toolbox-cancel-media-batch]');
		if (cancelButton instanceof HTMLButtonElement) {
			cancelButton.hidden = false;
			cancelButton.disabled = false;
			cancelButton.textContent = t('Cancel optimization');
		}
		try {
			await ensureMediaOptimizationCloudReady(form);
			batch = await postJson(config.restUrl, 'media-optimization-batches/' + encodeURIComponent(batch.batch_id) + '/confirm', {
				confirm: true,
				manifest_digest: batch.manifest_digest,
			});
			form.__npcinkMediaOptimizationBatch = batch;
			const progress = form.querySelector('[data-toolbox-media-batch-progress]');
			if (progress) progress.hidden = false;
			const selectedIds = new Set(selectedMediaBatchCandidates(form).map((candidate) => mediaBatchAttachmentId(candidate)).filter(Boolean));
			const pending = asArray(batch.items).filter((item) => !['completed', 'skipped'].includes(String(item.status || '')) && selectedIds.has(mediaBatchAttachmentId(item)));
			const deselected = asArray(batch.items).filter((item) => !['completed', 'skipped'].includes(String(item.status || '')) && !selectedIds.has(mediaBatchAttachmentId(item)));
			for (let index = 0; index < deselected.length; index += 1) {
				if (form.__npcinkMediaBatchCancelRequested) break;
				batch = await postJson(config.restUrl, 'media-optimization-batches/' + encodeURIComponent(batch.batch_id) + '/items/' + encodeURIComponent(String(deselected[index].attachment_id)) + '/complete', { status: 'skipped', reason: 'not_selected' });
				form.__npcinkMediaOptimizationBatch = batch;
			}
			for (let index = 0; index < pending.length; index += 1) {
				if (form.__npcinkMediaBatchCancelRequested) break;
				const item = pending[index];
				if (progress) progress.textContent = t('Optimizing ') + String(index + 1) + t(' of ') + String(pending.length) + ' (' + String(pending.length ? Math.round(((index + 1) / pending.length) * 100) : 100) + '%)...';
				let completion;
				try {
					const state = await createMediaDerivativePreview(asObject(item.cloud_request_input), {}, true, null, '', true);
					const localReviewTransport = mediaDerivativeLocalReviewTransport(state.localReview);
					completion = state.skipped
						? { status: 'skipped', reason: asArray(state.optimization.decision_reasons)[0] || 'cloud_not_qualified' }
						: { status: 'qualified', derivative_artifact: localReviewTransport ? localReviewTransport.artifact : null };
				} catch (error) {
					completion = { status: 'failed', reason: String(error && error.code || 'processing_failed') };
				}
				try {
					batch = await postJson(config.restUrl, 'media-optimization-batches/' + encodeURIComponent(batch.batch_id) + '/items/' + encodeURIComponent(String(item.attachment_id)) + '/complete', completion);
				} catch (error) {
					// A dropped connection or interrupted request must not masquerade as a
					// governance failure: the batch is recoverable from its history entry.
					form.__npcinkMediaOptimizationBatch = batch;
					renderMediaOptimizationHistory(form, batch);
					renderTextResult(form, t('The optimization run was interrupted before finishing. Reload this page and use "Continue optimization" from the batch history to resume.'), 'warning');
					return;
				}
				form.__npcinkMediaOptimizationBatch = batch;
				const summary = asObject(batch.summary);
				if (progress) progress.textContent = [
					t('Completed: ') + String(summary.success || 0),
					t('Skipped: ') + String(summary.skipped || 0),
					t('Failed: ') + String(summary.failed || 0),
					mediaOptimizationBytes(summary.bytes_saved || 0) + t(' saved'),
				].join(' · ');
				if (batch.status === 'paused') break;
			}
			renderMediaOptimizationHistory(form, batch);
			if (form.__npcinkMediaBatchCancelRequested) {
				renderTextResult(form, t('Optimization cancelled. Completed items were kept; continue when ready.'), 'warning');
			} else {
				renderTextResult(form, batch.status === 'completed' ? t('Optimization complete. Originals remain available for restore.') : t('Optimization paused. Completed items were kept; continue when ready.'), batch.status === 'completed' ? 'ok' : 'warning');
			}
		} finally {
			form.removeAttribute('data-toolbox-media-batch-running');
			if (cancelButton instanceof HTMLButtonElement) {
				cancelButton.hidden = true;
				cancelButton.disabled = false;
			}
		}
	}

	async function submitMediaDerivativeProposal(form) {
		if (!config.adapterRestUrl) {
			throw { message: t('Npcink Adapter REST URL is unavailable.') };
		}

		const state = form.__npcinkMediaDerivativeState;
		if (!state || !state.proposalEnvelope || !state.derivative) {
			throw { message: t('Generate a derivative preview before submitting a Core proposal.') };
		}
		if (!mediaDerivativeLocalReviewVerified(state)) {
			throw {
				code: 'toolbox_media_derivative_local_review_unverified',
				message: 'The same-origin preview image must load successfully before Core submission.',
			};
		}
		renderTextResult(form, t('Submitting Core optimization proposal...'), 'pending');
		const bridge = await postJson(config.adapterRestUrl, 'proposals', {
			ability_id: 'npcink-abilities-toolkit/adopt-cloud-media-derivative',
			title: t('Replace media file with reviewed Cloud derivative'),
			summary: t('Review one visually confirmed derivative, output filename, backup evidence, and rollback path before replacing the current attachment file.'),
			input: proposalInputFromState(state),
			preview: state.proposalPayload,
		});
		renderProposalCreated(form, proposalFromPlanResponse(bridge), {
			title: t('Media optimization proposal submitted'),
			summary: t('Core created one governed replacement proposal. Approval and execution remain outside Toolbox.'),
			rawTitle: t('Core media optimization response'),
		});
	}

	function nightlyCloudSettingValue(name, fallback) {
		const input = document.querySelector('[name="' + name + '"]');
		if (!input) {
			return fallback;
		}
		if (input.type === 'checkbox') {
			return input.checked ? input.value : '';
		}
		return input.value;
	}

	function nightlyCloudRunIdFromPayload(payload) {
		if (!payload || typeof payload !== 'object') {
			return '';
		}
		if (payload.run_id) {
			return String(payload.run_id);
		}
		if (payload.cloud_run && payload.cloud_run.run_id) {
			return String(payload.cloud_run.run_id);
		}
		if (payload.result && payload.result.run_id) {
			return String(payload.result.run_id);
		}
		return '';
	}

	function nightlyCloudRunId(root) {
		const input = root.querySelector('[data-toolbox-nightly-cloud-run-id]');
		return String(input ? input.value : root.dataset.toolboxNightlyCloudRunId || '').trim();
	}

	function setNightlyCloudRunId(root, runId) {
		const normalized = String(runId || '').trim();
		if (!normalized) {
			return;
		}
		root.dataset.toolboxNightlyCloudRunId = normalized;
		const input = root.querySelector('[data-toolbox-nightly-cloud-run-id]');
		if (input) {
			input.value = normalized;
		}
	}

	function nightlyCloudLocalMorningBrief(root) {
		const encoded = root.dataset.toolboxNightlyLocalBrief || '';
		const marker = root.querySelector('[data-toolbox-nightly-local-brief]');
		const serialized = encoded || (marker ? marker.textContent : '');
		if (!String(serialized || '').trim()) {
			return {};
		}
		try {
			const parsed = JSON.parse(serialized);
			return parsed && typeof parsed === 'object' ? parsed : {};
		} catch (error) {
			return {};
		}
	}

	function nightlyCloudControlsEnabled(root) {
		return root && root.dataset.toolboxNightlyCloudEnabled === '1';
	}

	function nightlyCloudReady(root) {
		return root && root.dataset.toolboxNightlyCloudReady === '1';
	}

	function nightlyCloudSubmitAllowed(root) {
		return nightlyCloudControlsEnabled(root) && root.dataset.toolboxNightlyCloudQuotaExhausted !== '1';
	}

	function nightlyCloudLifecycle(payload) {
		const cloudRun = payload && payload.cloud_run && typeof payload.cloud_run === 'object' ? payload.cloud_run : {};
		return cloudRun.run_lifecycle && typeof cloudRun.run_lifecycle === 'object' ? cloudRun.run_lifecycle : {};
	}

	function nightlyCloudStatus(payload) {
		const lifecycle = nightlyCloudLifecycle(payload);
		const cloudRun = payload && payload.cloud_run && typeof payload.cloud_run === 'object' ? payload.cloud_run : {};
		return String(
			(payload && payload.status) ||
			cloudRun.status ||
			lifecycle.terminal_status ||
			lifecycle.phase ||
			''
		).toLowerCase();
	}

	function nightlyCloudTerminal(payload) {
		const lifecycle = nightlyCloudLifecycle(payload);
		const status = nightlyCloudStatus(payload);
		return ['succeeded', 'failed', 'canceled', 'cancelled'].indexOf(status) >= 0 ||
			['succeeded', 'failed', 'canceled', 'cancelled'].indexOf(String(lifecycle.terminal_status || '').toLowerCase()) >= 0;
	}

	function nightlyCloudSucceeded(payload) {
		const lifecycle = nightlyCloudLifecycle(payload);
		return nightlyCloudStatus(payload) === 'succeeded' || String(lifecycle.terminal_status || '').toLowerCase() === 'succeeded';
	}

	function nightlyCloudRunPhase(payload) {
		const lifecycle = nightlyCloudLifecycle(payload);
		if (lifecycle.phase) {
			return String(lifecycle.phase);
		}
		if (nightlyCloudTerminal(payload)) {
			return 'ended';
		}
		return nightlyCloudStatus(payload) || 'submitted';
	}

	function nightlyCloudCounts(payload) {
		const patch = payload && payload.morning_brief_patch && typeof payload.morning_brief_patch === 'object' ? payload.morning_brief_patch : {};
		const merged = payload && payload.merged_morning_brief && typeof payload.merged_morning_brief === 'object' ? payload.merged_morning_brief : {};
		return {
			actionCount: Number.isFinite(Number(patch.action_count)) ? Number(patch.action_count) : null,
			mergedPriorityCount: merged.cloud_runtime && Number.isFinite(Number(merged.cloud_runtime.merged_priority_count)) ? Number(merged.cloud_runtime.merged_priority_count) : null,
			merged: !!merged.cloud_runtime
		};
	}

	function nightlyCloudResultStatus(payload) {
		const result = payload && payload.result && typeof payload.result === 'object' ? payload.result : {};
		return String((payload && payload.result_status) || result.status || '').toLowerCase();
	}

	function nightlyCloudRunState(payload) {
		const cloudRun = payload && payload.cloud_run && typeof payload.cloud_run === 'object' ? payload.cloud_run : {};
		if (cloudRun.run_state && typeof cloudRun.run_state === 'object') {
			return cloudRun.run_state;
		}
		if (payload && payload.run_state && typeof payload.run_state === 'object') {
			return payload.run_state;
		}
		return {};
	}

	function nightlyCloudRetryGuidance(payload) {
		const result = payload && payload.result && typeof payload.result === 'object' ? payload.result : {};
		const runState = nightlyCloudRunState(payload);
		if (result.retry_guidance && typeof result.retry_guidance === 'object') {
			return result.retry_guidance;
		}
		if (payload && payload.retry_guidance && typeof payload.retry_guidance === 'object') {
			return payload.retry_guidance;
		}
		if (runState.retry && typeof runState.retry === 'object') {
			return runState.retry;
		}
		return {};
	}

	function nightlyCloudRetryable(payload) {
		const guidance = nightlyCloudRetryGuidance(payload);
		return guidance.retryable === true || guidance.available === true;
	}

	function nightlyCloudPayloadFromRecentCard(card) {
		const item = card && typeof card === 'object' ? card : {};
		const summary = item.summary && typeof item.summary === 'object' ? item.summary : {};
		return {
			provider: 'npcink_cloud',
			provider_mode: 'cloud_managed',
			contract_version: 'nightly_site_inspection_recent_run_card.v1',
			status: String(item.status || item.result_status || ''),
			result_status: String(item.result_status || ''),
			cloud_runtime: 'npcink_cloud_addon',
			cloud_run: {
				run_id: String(item.run_id || ''),
				status: String(item.status || ''),
				trace_id: String(item.trace_id || ''),
				run_lifecycle: item.run_lifecycle && typeof item.run_lifecycle === 'object' ? item.run_lifecycle : {},
				run_state: item.run_state && typeof item.run_state === 'object' ? item.run_state : {}
			},
			morning_brief_patch: {
				action_count: Number.isFinite(Number(summary.reviewable_count)) ? Number(summary.reviewable_count) : null
			},
			retry_guidance: item.retry_guidance && typeof item.retry_guidance === 'object' ? item.retry_guidance : {},
			safety: {
				direct_wordpress_write: false,
				cloud_scheduler_truth: false,
				requires_local_review: true
			}
		};
	}

	function nightlyCloudStoredRun() {
		try {
			const parsed = JSON.parse(window.localStorage.getItem(NIGHTLY_CLOUD_RECENT_KEY) || '{}');
			return parsed && typeof parsed === 'object' ? parsed : {};
		} catch (error) {
			return {};
		}
	}

	function storeNightlyCloudRun(root, payload, label) {
		const runId = nightlyCloudRunIdFromPayload(payload) || nightlyCloudRunId(root);
		if (!runId) {
			return;
		}

		const counts = nightlyCloudCounts(payload);
		const record = {
			run_id: runId,
			status: nightlyCloudStatus(payload) || 'submitted',
			result_status: nightlyCloudResultStatus(payload),
			phase: nightlyCloudRunPhase(payload),
			merged: counts.merged,
			retryable: nightlyCloudRetryable(payload),
			action_count: counts.actionCount,
			merged_priority_count: counts.mergedPriorityCount,
			label: label || '',
			updated_at: new Date().toISOString()
		};
		try {
			window.localStorage.setItem(NIGHTLY_CLOUD_RECENT_KEY, JSON.stringify(record));
		} catch (error) {
			// Browser storage is convenience-only; Cloud remains the run-state truth.
		}
		renderNightlyCloudRecentRun(root);
	}

	function renderNightlyCloudRecentRun(root) {
		const container = root.querySelector('[data-toolbox-nightly-cloud-recent-run]');
		if (!container) {
			return;
		}

		const record = nightlyCloudStoredRun();
		clearNode(container);
		if (!record.run_id) {
			container.hidden = true;
			return;
		}

		const label = record.merged
			? 'Merged preview'
			: record.status
				? formatLabel(record.status)
				: 'Recorded';
		const count = Number.isFinite(Number(record.merged_priority_count))
			? String(record.merged_priority_count) + ' local match(es)'
			: Number.isFinite(Number(record.action_count))
				? String(record.action_count) + ' Cloud action(s)'
				: 'Nightly check details';
		container.appendChild(nightlyCloudSummaryItem(
			'Recent run',
			record.merged ? 'ok' : nightlyCloudTerminal({ status: record.status }) ? 'warning' : 'pending',
			label,
			String(record.run_id)
		));
		container.appendChild(nightlyCloudSummaryItem(
			'Next step',
			record.merged ? 'ok' : 'warning',
			record.merged ? 'Needs your review' : 'Result not loaded yet',
			count
		));
		if (record.result_status === 'partially_succeeded' || record.retryable) {
			container.appendChild(nightlyCloudSummaryItem(
				'Retry',
				'warning',
				record.retryable ? 'Available' : 'What to do',
				record.result_status === 'partially_succeeded' ? 'Some items did not finish.' : 'This check can be tried again.'
			));
		}

		const actions = el('div', 'npcink-toolbox__result-actions');
		const useButton = el('button', 'button', 'Use run');
		useButton.type = 'button';
		useButton.addEventListener('click', () => {
			setNightlyCloudRunId(root, record.run_id);
			renderTextResult(root, 'Loaded the last nightly check. You can refresh it below.', 'pending');
		});
		actions.appendChild(useButton);

		const statusButton = el('button', 'button', 'Refresh status');
		statusButton.type = 'button';
		statusButton.disabled = !nightlyCloudControlsEnabled(root);
		statusButton.addEventListener('click', () => {
			setNightlyCloudRunId(root, record.run_id);
			refreshNightlyCloudBatchStatus(root, statusButton);
		});
		actions.appendChild(statusButton);

		const resultButton = el('button', 'button', 'Load result');
		resultButton.type = 'button';
		resultButton.disabled = !nightlyCloudControlsEnabled(root);
		resultButton.addEventListener('click', () => {
			setNightlyCloudRunId(root, record.run_id);
			readNightlyCloudBatchResult(root, resultButton);
		});
		actions.appendChild(resultButton);
		const retryButton = el('button', 'button', 'Retry run');
		retryButton.type = 'button';
		retryButton.disabled = !nightlyCloudControlsEnabled(root);
		retryButton.addEventListener('click', () => {
			setNightlyCloudRunId(root, record.run_id);
			retryNightlyCloudBatch(root, retryButton);
		});
		actions.appendChild(retryButton);
		container.appendChild(actions);
		container.hidden = false;
	}

	function updateNightlyCloudButtonState(root, busy) {
		const controlsEnabled = nightlyCloudControlsEnabled(root);
		root.querySelectorAll('[data-toolbox-nightly-cloud-entitlement]').forEach((button) => {
			button.disabled = busy || !nightlyCloudReady(root);
		});
		root.querySelectorAll('[data-toolbox-nightly-cloud-submit]').forEach((button) => {
			button.disabled = busy || !nightlyCloudSubmitAllowed(root);
		});
		root.querySelectorAll('[data-toolbox-nightly-cloud-status], [data-toolbox-nightly-cloud-result-read], [data-toolbox-nightly-cloud-recent], [data-toolbox-nightly-cloud-retry]').forEach((button) => {
			button.disabled = busy || !controlsEnabled;
		});
	}

	function setNightlyCloudBusy(root, busy, activeButton) {
		root.querySelectorAll('[data-toolbox-nightly-cloud-entitlement], [data-toolbox-nightly-cloud-submit], [data-toolbox-nightly-cloud-status], [data-toolbox-nightly-cloud-result-read], [data-toolbox-nightly-cloud-recent], [data-toolbox-nightly-cloud-retry]').forEach((button) => {
			if (!button.__npcinkOriginalText) {
				button.__npcinkOriginalText = button.textContent;
			}
			button.setAttribute('aria-busy', busy ? 'true' : 'false');
			if (button === activeButton) {
				button.textContent = busy ? 'Working...' : button.__npcinkOriginalText;
			} else if (!busy) {
				button.textContent = button.__npcinkOriginalText;
			}
		});
		updateNightlyCloudButtonState(root, busy);
	}

	function nightlyCloudRequestPayload() {
		const postLimit = Number(nightlyCloudSettingValue('npcink_toolbox_settings[nightly_inspection_post_limit]', 12));
		const mediaLimit = Number(nightlyCloudSettingValue('npcink_toolbox_settings[nightly_inspection_media_limit]', 12));
		const retentionDays = Number(nightlyCloudSettingValue('npcink_toolbox_settings[nightly_inspection_cloud_retention_days]', 14));
		const payloadMode = nightlyCloudSettingValue('npcink_toolbox_settings[nightly_inspection_cloud_payload_mode]', 'metadata_only');
		return {
			post_limit: Number.isFinite(postLimit) && postLimit > 0 ? postLimit : 12,
			media_limit: Number.isFinite(mediaLimit) && mediaLimit > 0 ? mediaLimit : 12,
			payload_mode: payloadMode || 'metadata_only',
			retention_ttl: (Number.isFinite(retentionDays) && retentionDays > 0 ? retentionDays : 14) * 86400,
			idempotency_key: 'nightly-cloud-batch-' + Date.now()
		};
	}

	function renderNightlyCloudEntitlement(root, payload) {
		const runtime = payload && payload.pro_cloud_runtime && typeof payload.pro_cloud_runtime === 'object' ? payload.pro_cloud_runtime : {};
		root.dataset.toolboxNightlyCloudQuotaExhausted = runtime.quota_exhausted ? '1' : '0';
		updateNightlyCloudButtonState(root, false);

		const title = runtime.quota_exhausted ? 'AI credits used up' : 'Credits updated';
		const summary = runtime.quota_exhausted
			? 'No nightly checks are left this billing period. You can still view earlier results.'
			: 'Shows your current plan from Npcink Cloud. Nothing here changes your site.';
		const result = renderShell(root, payload || { provider: 'Your plan' }, title, summary);
		if (!result) {
			return;
		}

		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Package'), payload && payload.package_label ? payload.package_label : '');
		appendMeta(meta, t('Status'), payload && payload.status ? formatLabel(payload.status) : '');
		appendMeta(meta, t('Used'), runtime.used_nightly_inspection_runs);
		appendMeta(meta, t('Remaining'), runtime.remaining_nightly_inspection_runs);
		appendMeta(meta, t('Run limit'), runtime.max_nightly_inspection_runs_per_period);
		appendMeta(meta, t('Batch limit'), runtime.max_batch_items);
		appendMeta(meta, t('Retention'), runtime.result_retention_days ? runtime.result_retention_days + ' days' : '');
		appendMeta(meta, t('Payload modes'), Array.isArray(runtime.payload_modes) ? runtime.payload_modes.map(formatLabel).join(', ') : '');
		appendMeta(meta, t('Cloud role'), runtime.cloud_role ? formatLabel(runtime.cloud_role) : '');
		if (meta.childNodes.length) {
			result.appendChild(meta);
		}

		if (runtime.quota_exhausted) {
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'Your AI credits have run out. Top up on Npcink Cloud, then try again.'));
		}
		result.appendChild(createRawDetails(payload, 'Details for support'));
	}

	function renderNightlyCloudRecentRuns(root, payload) {
		const items = Array.isArray(payload && payload.items) ? payload.items : [];
		const latest = payload && payload.latest && typeof payload.latest === 'object' ? payload.latest : (items[0] || {});
		const latestFailure = payload && payload.latest_failure && typeof payload.latest_failure === 'object' ? payload.latest_failure : {};
		if (latest.run_id) {
			setNightlyCloudRunId(root, latest.run_id);
			storeNightlyCloudRun(root, nightlyCloudPayloadFromRecentCard(latest), 'Last nightly check');
		}

		const result = renderShell(
			root,
			payload || { provider: 'Recent nightly checks' },
			'Recent nightly checks',
			items.length ? 'These are the recent nightly checks for this site. They are for viewing only and do not change your site.' : 'No recent nightly checks yet.'
		);
		if (!result) {
			return;
		}

		const guidance = payload && payload.toolbox_guidance && typeof payload.toolbox_guidance === 'object' ? payload.toolbox_guidance : {};
		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Runs'), items.length);
		appendMeta(meta, t('Next action'), guidance.primary_next_action ? formatLabel(guidance.primary_next_action) : '');
		appendMeta(meta, t('Scheduled by'), guidance.cloud_scheduler_truth === false ? t('No') : '');
		appendMeta(meta, t('Changes your site'), payload && payload.safety && payload.safety.direct_wordpress_write === false ? t('No') : '');
		if (meta.childNodes.length) {
			result.appendChild(meta);
		}

		if (latestFailure.run_id) {
			const failurePayload = nightlyCloudPayloadFromRecentCard(latestFailure);
			const retry = nightlyCloudRetryGuidance(failurePayload);
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', t('The last nightly check did not finish. You can try it again; nothing on your site was changed.')));
			const retryMeta = el('div', 'npcink-toolbox__result-meta');
			appendMeta(retryMeta, t('Retryable'), nightlyCloudRetryable(failurePayload) ? t('Yes') : '');
			appendMeta(retryMeta, t('Unfinished items'), Array.isArray(retry.failed_action_ids) ? retry.failed_action_ids.join(', ') : '');
			appendMeta(retryMeta, t('Next action'), retry.operator_next_action ? formatLabel(retry.operator_next_action) : '');
			if (retryMeta.childNodes.length) {
				result.appendChild(retryMeta);
			}
		}

		if (items.length) {
			const section = createSection('Recent checks');
			items.slice(0, 5).forEach((item) => {
				const card = nightlyCloudPayloadFromRecentCard(item);
				const row = el('article', 'npcink-toolbox__result-item');
				row.appendChild(el('h4', '', t('Nightly check')));
				const rowMeta = el('div', 'npcink-toolbox__result-meta');
				appendSupportMeta(rowMeta, t('Run'), item.run_id || '');
				appendMeta(rowMeta, t('Run status'), item.status ? formatLabel(item.status) : '');
				appendMeta(rowMeta, t('Result'), item.result_status ? formatLabel(item.result_status) : '');
				appendMeta(rowMeta, t('Reviewable'), item.summary && item.summary.reviewable_count);
				appendMeta(rowMeta, t('Retryable'), nightlyCloudRetryable(card) ? t('Yes') : '');
				row.appendChild(rowMeta);
				const actions = el('div', 'npcink-toolbox__result-actions');
				const use = el('button', 'button button-small', 'Use run');
				use.type = 'button';
				use.addEventListener('click', () => {
					setNightlyCloudRunId(root, item.run_id);
					storeNightlyCloudRun(root, card, 'Last nightly check');
					renderTextResult(root, 'Loaded this nightly check. You can refresh, load the result, or try again.', 'pending');
				});
				actions.appendChild(use);
				row.appendChild(actions);
				section.appendChild(row);
			});
			result.appendChild(section);
		}

		result.appendChild(createRawDetails(payload, 'Details for support'));
	}

	function renderNightlyCloudActions(result, patch) {
		const actions = patch && Array.isArray(patch.actions) ? patch.actions : [];
		if (!actions.length) {
			return;
		}

		const section = createSection('Items to review');
		actions.slice(0, 12).forEach((action) => {
			const item = el('article', 'npcink-toolbox__result-item');
			const title = [
				formatLabel(action && action.type ? action.type : 'Review item'),
				action && action.object_type ? formatLabel(action.object_type) : '',
				action && action.object_id ? '#' + action.object_id : ''
			].filter(Boolean).join(' ');
			item.appendChild(el('h4', '', title || 'Review item'));
			if (action && action.recommendation) {
				item.appendChild(el('p', '', action.recommendation));
			}
			const meta = el('div', 'npcink-toolbox__result-meta');
			appendMeta(meta, t('Score'), action && action.score);
			appendMeta(meta, t('Severity'), action && action.severity ? formatLabel(action.severity) : '');
			appendMeta(meta, t('Writes'), action && action.write_path ? action.write_path : 'None');
			if (meta.childNodes.length) {
				item.appendChild(meta);
			}
			section.appendChild(item);
		});
		result.appendChild(section);
	}

	function nightlyCloudResultPayload(payload) {
		return payload && payload.result && typeof payload.result === 'object' ? payload.result : {};
	}

	function nightlyCloudMorningBriefV2(payload) {
		const cloudResult = nightlyCloudResultPayload(payload);
		return cloudResult.morning_brief && typeof cloudResult.morning_brief === 'object' ? cloudResult.morning_brief : {};
	}

	function renderNightlyCloudMorningBrief(result, payload) {
		const brief = nightlyCloudMorningBriefV2(payload);
		const priorityQueue = Array.isArray(brief.priority_queue) ? brief.priority_queue : [];
		const issueGroups = Array.isArray(brief.issue_groups) ? brief.issue_groups : [];
		if (!priorityQueue.length && !issueGroups.length && !brief.top_summary) {
			return;
		}

		const section = createSection('Scheduled review queue');
		const topSummary = brief.top_summary && typeof brief.top_summary === 'object' ? brief.top_summary : {};
		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Scanned'), topSummary.items_scanned);
		appendMeta(meta, t('Reviewable'), topSummary.reviewable_items);
		appendMeta(meta, t('Warnings'), topSummary.warnings);
		appendMeta(meta, t('Critical'), topSummary.critical);
		appendMeta(meta, t('Average score'), topSummary.average_score);
		appendMeta(meta, t('Score version'), topSummary.score_version);
		if (meta.childNodes.length) {
			section.appendChild(meta);
		}

		if (issueGroups.length) {
			renderSupportItems(
				section,
				'Issue groups',
				issueGroups.slice(0, 8).map((group) => ({
					name: formatLabel(group.label || group.id || 'Issue group'),
					value: (group.count || 0) + ' item' + (Number(group.count || 0) === 1 ? '' : 's'),
					reason: Array.isArray(group.reason_codes) ? group.reason_codes.map(formatLabel).join(', ') : ''
				})),
				'No issue groups returned.'
			);
		}

		if (priorityQueue.length) {
			const list = el('div', 'npcink-toolbox__result-list');
			priorityQueue.slice(0, 5).forEach((item) => {
				const row = el('article', 'npcink-toolbox__result-item');
				row.appendChild(el('h4', '', [
					item.title || 'Review item',
					item.object_type ? formatLabel(item.object_type) : '',
					item.object_id ? '#' + item.object_id : ''
				].filter(Boolean).join(' ')));
				if (item.evidence_summary) {
					row.appendChild(el('p', '', item.evidence_summary));
				}
				const itemMeta = el('div', 'npcink-toolbox__result-meta');
				appendMeta(itemMeta, t('Score'), item.score);
				appendMeta(itemMeta, t('Severity'), item.severity ? formatLabel(item.severity) : '');
				appendMeta(itemMeta, t('Priority'), item.priority_reason ? formatLabel(item.priority_reason) : '');
				appendMeta(itemMeta, t('Groups'), Array.isArray(item.group_ids) ? item.group_ids.map(formatLabel).join(', ') : '');
				appendMeta(itemMeta, t('Next action'), item.recommended_next_action ? formatLabel(item.recommended_next_action) : '');
				if (itemMeta.childNodes.length) {
					row.appendChild(itemMeta);
				}
				list.appendChild(row);
			});
			section.appendChild(list);
			section.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', 'These results are for viewing only. History and follow-up are handled in Npcink Cloud.'));
		}
		result.appendChild(section);
	}

	function renderNightlyCloudScoreBreakdown(result, payload) {
		const cloudResult = nightlyCloudResultPayload(payload);
		const actions = Array.isArray(cloudResult.actions) ? cloudResult.actions : [];
		const scoredActions = actions.filter((action) => action && action.score_breakdown && Array.isArray(action.score_breakdown.dimensions));
		if (!scoredActions.length) {
			return;
		}
		const section = createSection('Score breakdown');
		scoredActions.slice(0, 3).forEach((action) => {
			const item = el('article', 'npcink-toolbox__result-item');
			item.appendChild(el('h4', '', [
				action.title || 'Scored item',
				action.object_type ? formatLabel(action.object_type) : '',
				action.object_id ? '#' + action.object_id : ''
			].filter(Boolean).join(' ')));
			const meta = el('div', 'npcink-toolbox__result-meta');
			appendMeta(meta, t('Overall'), action.score);
			appendMeta(meta, t('Severity'), action.severity ? formatLabel(action.severity) : '');
			appendMeta(meta, t('Priority'), action.priority_reason ? formatLabel(action.priority_reason) : '');
			item.appendChild(meta);
			renderSupportItems(
				item,
				'Dimensions',
				action.score_breakdown.dimensions
					.filter((dimension) => Number(dimension.impact || 0) > 0)
					.slice(0, 6)
					.map((dimension) => ({
						name: formatLabel(dimension.label || dimension.id || 'Dimension'),
						value: 'impact ' + String(dimension.impact || 0),
						reason: Array.isArray(dimension.reason_codes) ? dimension.reason_codes.map(formatLabel).join(', ') : ''
					})),
				'No scoring impacts returned.'
			);
			section.appendChild(item);
		});
		result.appendChild(section);
	}

	function firstNightlyCloudText(source, keys) {
		const item = source && typeof source === 'object' ? source : {};
		for (let index = 0; index < keys.length; index += 1) {
			const value = item[keys[index]];
			if (value !== undefined && value !== null && String(value).trim() !== '') {
				return String(value).trim();
			}
		}
		return '';
	}

	function nightlyCloudOutcomeLabel(payload) {
		if (nightlyCloudResultStatus(payload) === 'partially_succeeded') {
			return 'Partial success';
		}
		if (nightlyCloudSucceeded(payload)) {
			return 'Finished';
		}
		if (nightlyCloudTerminal(payload)) {
			return 'Did not finish';
		}
		return 'Running';
	}

	function nightlyCloudReviewFocus(patch, merged) {
		const cloudRuntime = merged && merged.cloud_runtime && typeof merged.cloud_runtime === 'object' ? merged.cloud_runtime : {};
		const mergedCount = Number.isFinite(Number(cloudRuntime.merged_priority_count)) ? Number(cloudRuntime.merged_priority_count) : null;
		const actionCount = Number.isFinite(Number(patch && patch.action_count)) ? Number(patch.action_count) : null;
		if (mergedCount !== null && mergedCount > 0) {
			return {
				label: String(mergedCount) + ' local priorities',
				description: t('Look over the matched items first.')
			};
		}
		if (actionCount !== null && actionCount > 0) {
			return {
				label: String(actionCount) + ' Cloud review items',
				description: t('Load the result first.')
			};
		}
		return {
			label: t('No review items'),
			description: t('Nothing needs follow-up from this check.')
		};
	}

	function renderNightlyCloudRunDetail(result, payload) {
		const cloudRun = payload && payload.cloud_run && typeof payload.cloud_run === 'object' ? payload.cloud_run : {};
		const lifecycle = cloudRun.run_lifecycle && typeof cloudRun.run_lifecycle === 'object' ? cloudRun.run_lifecycle : {};
		const requestSummary = payload && payload.cloud_request_summary && typeof payload.cloud_request_summary === 'object' ? payload.cloud_request_summary : {};
		const retryGuidance = nightlyCloudRetryGuidance(payload);
		const section = createSection('Nightly check details');
		const meta = el('div', 'npcink-toolbox__result-meta');
		appendMeta(meta, t('Run state'), nightlyCloudOutcomeLabel(payload));
		appendMeta(meta, t('Progress'), formatLabel(nightlyCloudRunPhase(payload)));
		appendMeta(meta, t('Result'), nightlyCloudResultStatus(payload) ? formatLabel(nightlyCloudResultStatus(payload)) : '');
		appendMeta(meta, t('Started'), formatDateTime(lifecycle.processing_started_at || lifecycle.started_at || cloudRun.started_at));
		appendMeta(meta, t('Finished'), formatDateTime(lifecycle.processing_finished_at || lifecycle.completed_at || lifecycle.terminal_at || cloudRun.completed_at));
		appendSupportMeta(meta, t('Failure code'), firstNightlyCloudText(lifecycle, ['error_code', 'failure_code', 'reason_code']) || firstNightlyCloudText(cloudRun, ['error_code', 'failure_code', 'reason_code']));
		appendMeta(meta, t('Retryable'), nightlyCloudRetryable(payload) ? t('Yes') : '');
		appendPositiveMeta(meta, 'Items checked', requestSummary.item_count);
		appendMeta(meta, t('Retention'), requestSummary.retention_ttl ? Math.round(Number(requestSummary.retention_ttl) / 86400) + ' days' : '');
		appendSupportMeta(meta, t('Cloud role'), requestSummary.cloud_role ? formatLabel(requestSummary.cloud_role) : '');
		if (meta.childNodes.length) {
			section.appendChild(meta);
		}
		if (nightlyCloudTerminal(payload) && !nightlyCloudSucceeded(payload)) {
			section.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'The AI request did not succeed. Try again later; if it keeps failing, share any run ID shown in Details for support.'));
		} else if (nightlyCloudResultStatus(payload) === 'partially_succeeded') {
			section.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'Some items did not finish. Check the failed items, then try them again.'));
		} else if (!nightlyCloudTerminal(payload)) {
			section.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', 'The check is still running in Npcink Cloud. Refresh later; nothing runs on your site.'));
		}
		if (nightlyCloudRetryable(payload)) {
			const retryMeta = el('div', 'npcink-toolbox__result-meta');
			appendSupportMeta(retryMeta, t('Retry owner'), retryGuidance.retry_owner ? formatLabel(retryGuidance.retry_owner) : 'Npcink Cloud');
			appendMeta(retryMeta, t('Try again'), retryGuidance.operator_next_action ? formatLabel(retryGuidance.operator_next_action) : 'Retry run');
			appendMeta(retryMeta, t('Unfinished items'), Array.isArray(retryGuidance.failed_action_ids) ? retryGuidance.failed_action_ids.join(', ') : '');
			if (retryMeta.childNodes.length) {
				section.appendChild(retryMeta);
			}
		}
		result.appendChild(section);
	}

	function renderNightlyCloudHandoff(result, payload, patch, merged) {
		const focus = nightlyCloudReviewFocus(patch, merged);
		const hasMerged = !!(merged && merged.cloud_runtime);
		const strip = el('div', 'npcink-toolbox__readiness-strip');
		strip.appendChild(nightlyCloudSummaryItem(
			'Nightly check',
			nightlyCloudSucceeded(payload) ? 'ok' : nightlyCloudTerminal(payload) ? 'warning' : 'pending',
			nightlyCloudOutcomeLabel(payload),
			nightlyCloudRunIdFromPayload(payload) ? '' : 'Waiting for the check to start.'
		));
		strip.appendChild(nightlyCloudSummaryItem(
			'Most important',
			focus.label === 'No review items' ? 'warning' : 'ok',
			focus.label,
			focus.description
		));
		strip.appendChild(nightlyCloudSummaryItem(
			'Next step',
			hasMerged ? 'ok' : 'warning',
			hasMerged ? 'Open Npcink Cloud' : 'Load the result first',
			'This page only shows results; it does not change your site.'
		));

		const section = createSection('More in Npcink Cloud');
		section.appendChild(strip);
		if (hasMerged) {
			section.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', 'See full history in Npcink Cloud. Any change to your site still needs your approval.'));
		}
		result.appendChild(section);
	}

	function nightlyCloudSummaryItem(title, status, label, description) {
		const item = el('div', 'npcink-toolbox__readiness-item is-' + (status || 'warning'));
		item.appendChild(el('span', '', title));
		item.appendChild(el('strong', '', label || 'Pending'));
		item.appendChild(el('small', '', description || ''));
		return item;
	}

	function updateNightlyCloudRunSummary(root, payload, stageLabel) {
		const summary = root.querySelector('[data-toolbox-nightly-cloud-run-summary]');
		if (!summary) {
			return;
		}

		clearNode(summary);
		const cloudRun = payload && payload.cloud_run && typeof payload.cloud_run === 'object' ? payload.cloud_run : {};
		const lifecycle = cloudRun.run_lifecycle && typeof cloudRun.run_lifecycle === 'object' ? cloudRun.run_lifecycle : {};
		const patch = payload && payload.morning_brief_patch && typeof payload.morning_brief_patch === 'object' ? payload.morning_brief_patch : {};
		const merged = payload && payload.merged_morning_brief && typeof payload.merged_morning_brief === 'object' ? payload.merged_morning_brief : {};
		const runId = nightlyCloudRunIdFromPayload(payload) || nightlyCloudRunId(root);
		const status = payload && payload.status ? String(payload.status) : String(cloudRun.status || '');
		const resultStatus = nightlyCloudResultStatus(payload);
		const succeeded = status === 'succeeded' || lifecycle.terminal_status === 'succeeded';
		const failed = status === 'failed' || status === 'canceled' || lifecycle.terminal_status === 'failed' || lifecycle.terminal_status === 'canceled';
		const phase = lifecycle.phase || (succeeded || failed ? 'ended' : status || 'submitted');
		const mergedCount = merged.cloud_runtime && Number.isFinite(Number(merged.cloud_runtime.merged_priority_count)) ? Number(merged.cloud_runtime.merged_priority_count) : null;
		const actionCount = Number.isFinite(Number(patch.action_count)) ? Number(patch.action_count) : null;

		summary.appendChild(nightlyCloudSummaryItem(
			'Run status',
			failed || resultStatus === 'partially_succeeded' ? 'warning' : succeeded ? 'ok' : 'warning',
			resultStatus === 'partially_succeeded' ? 'Partial Success' : status ? formatLabel(status) : formatLabel(stageLabel || 'Submitted'),
			runId ? '' : 'Waiting for the check to start.'
		));
		summary.appendChild(nightlyCloudSummaryItem(
			'Progress',
			succeeded ? 'ok' : 'warning',
			formatLabel(phase),
			lifecycle.processing_started_at ? t('Started') + ': ' + formatDateTime(lifecycle.processing_started_at) : 'Runs in Npcink Cloud.'
		));
		summary.appendChild(nightlyCloudSummaryItem(
			'Result',
			merged.cloud_runtime ? 'ok' : 'warning',
			merged.cloud_runtime ? 'Result loaded' : 'Result not loaded yet',
			merged.cloud_runtime ? t('%d matched items; please look them over.').replace('%d', String(mergedCount === null ? actionCount || 0 : mergedCount)) : 'Load the result after the check finishes.'
		));
		summary.hidden = false;
	}

	function renderNightlyCloudBatchPayload(root, payload, title, summary) {
		const result = renderShell(root, payload || { provider: 'Cloud Batch' }, title, summary);
		if (!result) {
			return;
		}
		updateNightlyCloudRunSummary(root, payload, title);

		const meta = el('div', 'npcink-toolbox__result-meta');
		const cloudRun = payload && payload.cloud_run && typeof payload.cloud_run === 'object' ? payload.cloud_run : {};
		const requestSummary = payload && payload.cloud_request_summary && typeof payload.cloud_request_summary === 'object' ? payload.cloud_request_summary : {};
		const patch = payload && payload.morning_brief_patch && typeof payload.morning_brief_patch === 'object' ? payload.morning_brief_patch : {};
		const merged = payload && payload.merged_morning_brief && typeof payload.merged_morning_brief === 'object' ? payload.merged_morning_brief : {};
		appendSupportMeta(meta, t('Run'), nightlyCloudRunIdFromPayload(payload));
		appendMeta(meta, t('Status'), payload && payload.status ? formatLabel(payload.status) : (cloudRun.status ? formatLabel(cloudRun.status) : ''));
		appendMeta(meta, t('Result'), nightlyCloudResultStatus(payload) ? formatLabel(nightlyCloudResultStatus(payload)) : '');
		appendPositiveMeta(meta, 'Items checked', requestSummary.item_count);
		appendMeta(meta, t('Payload'), requestSummary.payload_mode ? formatLabel(requestSummary.payload_mode) : '');
		appendMeta(meta, t('Retention'), requestSummary.retention_ttl ? Math.round(Number(requestSummary.retention_ttl) / 86400) + ' days' : '');
		appendMeta(meta, t('Suggested actions'), patch.action_count);
		appendMeta(meta, t('Matched items'), merged.cloud_runtime && merged.cloud_runtime.merged_priority_count);
		if (meta.childNodes.length) {
			result.appendChild(meta);
		}

		renderNightlyCloudRunDetail(result, payload);
		renderNightlyCloudActions(result, patch);
		renderNightlyCloudMorningBrief(result, payload);
		renderNightlyCloudScoreBreakdown(result, payload);
		renderNightlyCloudHandoff(result, payload, patch, merged);

		if (merged.cloud_runtime) {
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-success', 'The results were added to your review list. Nothing on your site was changed.'));
			result.appendChild(createRawDetails(merged, 'Details for support'));
		} else if (!nightlyCloudTerminal(payload)) {
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-pending', 'The check is still running. This page checks back for a short while; you can also refresh it yourself.'));
		} else if (nightlyCloudSucceeded(payload)) {
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'The check finished. Load the result to see it.'));
		} else if (nightlyCloudTerminal(payload)) {
			result.appendChild(el('div', 'npcink-toolbox__result-notice is-error', 'The check ended without a result. Nothing on your site was changed; you can try again.'));
		}

		storeNightlyCloudRun(root, payload, title);
		result.appendChild(createRawDetails(payload, 'Details for support'));
	}

	async function autoPollNightlyCloudBatch(root, runId) {
		let payload = null;
		for (let attempt = 1; attempt <= 4; attempt += 1) {
			await sleep(attempt === 1 ? 1200 : 2200);
			payload = await getJson(config.restUrl, 'nightly-inspection/cloud-batch/' + encodeURIComponent(runId));
			setNightlyCloudRunId(root, nightlyCloudRunIdFromPayload(payload) || runId);
			renderNightlyCloudBatchPayload(root, payload, 'Nightly check status', t('Checking the status automatically (%1$d of 4). The check runs in Npcink Cloud; nothing runs on your site.').replace('%1$d', String(attempt)));
			if (nightlyCloudTerminal(payload)) {
				break;
			}
		}
		return payload;
	}

	async function autoReadNightlyCloudBatchResult(root, runId) {
		const payload = await postJson(config.restUrl, 'nightly-inspection/cloud-batch/' + encodeURIComponent(runId) + '/result', {
			morning_brief: nightlyCloudLocalMorningBrief(root)
		});
		setNightlyCloudRunId(root, nightlyCloudRunIdFromPayload(payload) || runId);
		renderNightlyCloudBatchPayload(root, payload, 'Nightly check result', 'The results were added to your review list automatically. Nothing on your site was changed.');
		return payload;
	}

	async function submitNightlyCloudBatch(root, button) {
		if (!nightlyCloudSubmitAllowed(root)) {
			renderTextResult(root, t(root.dataset.toolboxNightlyCloudQuotaExhausted === '1' ? 'Your AI credits have run out. Top up on Npcink Cloud, then try again.' : 'Turn on nightly checks in the settings and save, then try again.'), 'warning');
			return null;
		}
		setNightlyCloudBusy(root, true, button);
		try {
			const payload = await postJson(config.restUrl, 'nightly-inspection/cloud-batch', nightlyCloudRequestPayload());
			setNightlyCloudRunId(root, nightlyCloudRunIdFromPayload(payload));
			renderNightlyCloudBatchPayload(root, payload, 'Nightly check started', 'Npcink Cloud is checking your site. Nothing on your site will be changed.');
			const runId = nightlyCloudRunIdFromPayload(payload) || nightlyCloudRunId(root);
			if (!runId) {
				return payload;
			}

			let statusPayload = payload;
			try {
				statusPayload = nightlyCloudTerminal(payload) ? payload : await autoPollNightlyCloudBatch(root, runId);
				if (nightlyCloudSucceeded(statusPayload)) {
					return await autoReadNightlyCloudBatchResult(root, runId);
				}
			} catch (followupError) {
				renderNightlyCloudBatchPayload(root, payload, 'Nightly check started', 'The check started, but this page stopped waiting for it. Refresh later to see the result.');
				const result = root.querySelector('.npcink-toolbox__result');
				if (result) {
					result.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', formatErrorMessage(followupError, 'The AI request did not succeed. Try again later; if it keeps failing, share any run ID shown in Details for support.')));
				}
				return payload;
			}
			if (statusPayload && nightlyCloudTerminal(statusPayload)) {
				renderNightlyCloudBatchPayload(root, statusPayload, 'Nightly check finished', 'The check ended without a result. You can try again.');
				return statusPayload;
			}
			renderNightlyCloudBatchPayload(root, statusPayload || payload, 'Nightly check still running', 'The check is still running in Npcink Cloud. Refresh later to see the result; nothing runs on your site.');
			return statusPayload || payload;
		} catch (error) {
			renderErrorResult(root, error, 'The AI request did not succeed. Try again later; if it keeps failing, share any run ID shown in Details for support.');
			return null;
		} finally {
			setNightlyCloudBusy(root, false, button);
		}
	}

	async function refreshNightlyCloudEntitlement(root, button) {
		setNightlyCloudBusy(root, true, button);
		try {
			const payload = await getJson(config.restUrl, 'nightly-inspection/cloud-runtime-entitlement');
			renderNightlyCloudEntitlement(root, payload);
			return payload;
		} catch (error) {
			renderErrorResult(root, error, 'Could not update your credits. Try again later.');
			return null;
		} finally {
			setNightlyCloudBusy(root, false, button);
		}
	}

	async function refreshNightlyCloudRecentRuns(root, button) {
		setNightlyCloudBusy(root, true, button);
		try {
			const payload = await getJson(config.restUrl, 'nightly-inspection/cloud-batch/recent?limit=5');
			renderNightlyCloudRecentRuns(root, payload);
			return payload;
		} catch (error) {
			renderErrorResult(root, error, 'Could not load recent checks. Try again later.');
			return null;
		} finally {
			setNightlyCloudBusy(root, false, button);
		}
	}

	async function refreshNightlyCloudBatchStatus(root, button) {
		const runId = nightlyCloudRunId(root);
		if (!runId) {
			renderTextResult(root, 'Pick a nightly check first.', 'warning');
			return null;
		}
		setNightlyCloudBusy(root, true, button);
		try {
			const payload = await getJson(config.restUrl, 'nightly-inspection/cloud-batch/' + encodeURIComponent(runId));
			setNightlyCloudRunId(root, nightlyCloudRunIdFromPayload(payload) || runId);
			renderNightlyCloudBatchPayload(root, payload, 'Nightly check status', 'Latest status of this nightly check.');
			if (nightlyCloudSucceeded(payload)) {
				await autoReadNightlyCloudBatchResult(root, runId);
			}
			return payload;
		} catch (error) {
			renderErrorResult(root, error, 'Could not refresh the status. Try again later.');
			return null;
		} finally {
			setNightlyCloudBusy(root, false, button);
		}
	}

	async function readNightlyCloudBatchResult(root, button) {
		const runId = nightlyCloudRunId(root);
		if (!runId) {
			renderTextResult(root, 'Pick a nightly check first.', 'warning');
			return null;
		}
		setNightlyCloudBusy(root, true, button);
		try {
			const payload = await postJson(config.restUrl, 'nightly-inspection/cloud-batch/' + encodeURIComponent(runId) + '/result', {
				morning_brief: nightlyCloudLocalMorningBrief(root)
			});
			setNightlyCloudRunId(root, nightlyCloudRunIdFromPayload(payload) || runId);
			renderNightlyCloudBatchPayload(root, payload, 'Nightly check result', 'Here are the results to review. Nothing on your site was changed.');
			return payload;
		} catch (error) {
			if (error && (Number(error.status) === 409 || String(error.code || '').toLowerCase().indexOf('not_terminal') >= 0 || String(error.message || '').toLowerCase().indexOf('not terminal') >= 0)) {
				renderTextResult(root, 'The result is not ready yet. Refresh after the check finishes.', 'warning');
			} else {
				renderErrorResult(root, error, 'Could not load the result. Try again later.');
			}
			return null;
		} finally {
			setNightlyCloudBusy(root, false, button);
		}
	}

	async function retryNightlyCloudBatch(root, button) {
		const runId = nightlyCloudRunId(root);
		if (!runId) {
			renderTextResult(root, 'Pick a nightly check first.', 'warning');
			return null;
		}
		setNightlyCloudBusy(root, true, button);
		try {
			const payload = await postJson(config.restUrl, 'nightly-inspection/cloud-batch/' + encodeURIComponent(runId) + '/retry', nightlyCloudRequestPayload());
			setNightlyCloudRunId(root, nightlyCloudRunIdFromPayload(payload) || runId);
			renderNightlyCloudBatchPayload(root, payload, 'Trying the check again', 'The check will run again in Npcink Cloud. Nothing on your site was changed.');
			const retryRunId = nightlyCloudRunIdFromPayload(payload);
			if (retryRunId) {
				const statusPayload = await autoPollNightlyCloudBatch(root, retryRunId);
				if (nightlyCloudSucceeded(statusPayload)) {
					return await autoReadNightlyCloudBatchResult(root, retryRunId);
				}
				return statusPayload || payload;
			}
			return payload;
		} catch (error) {
			renderErrorResult(root, error, 'Could not start the check again. Try again later.');
			return null;
		} finally {
			setNightlyCloudBusy(root, false, button);
		}
	}

	function initNightlyCloudBatch() {
		document.querySelectorAll('[data-toolbox-nightly-cloud-batch]').forEach((root) => {
			updateNightlyCloudButtonState(root, false);
			renderNightlyCloudRecentRun(root);
			const entitlementButton = root.querySelector('[data-toolbox-nightly-cloud-entitlement]');
			if (entitlementButton) {
				entitlementButton.addEventListener('click', () => {
					refreshNightlyCloudEntitlement(root, entitlementButton);
				});
			}
			const recentButton = root.querySelector('[data-toolbox-nightly-cloud-recent]');
			if (recentButton) {
				recentButton.addEventListener('click', () => {
					refreshNightlyCloudRecentRuns(root, recentButton);
				});
			}
			const submitButton = root.querySelector('[data-toolbox-nightly-cloud-submit]');
			root.addEventListener('submit', (event) => {
				event.preventDefault();
				if (!nightlyCloudSubmitAllowed(root)) {
					renderTextResult(root, t(root.dataset.toolboxNightlyCloudQuotaExhausted === '1' ? 'Your AI credits have run out. Top up on Npcink Cloud, then try again.' : 'Turn on nightly checks in the settings and save, then try again.'), 'warning');
					return;
				}
				submitNightlyCloudBatch(root, submitButton);
			});
			const statusButton = root.querySelector('[data-toolbox-nightly-cloud-status]');
			if (statusButton) {
				statusButton.addEventListener('click', () => {
					refreshNightlyCloudBatchStatus(root, statusButton);
				});
			}
			const resultButton = root.querySelector('[data-toolbox-nightly-cloud-result-read]');
			if (resultButton) {
				resultButton.addEventListener('click', () => {
					readNightlyCloudBatchResult(root, resultButton);
				});
			}
			const retryButton = root.querySelector('[data-toolbox-nightly-cloud-retry]');
			if (retryButton) {
				retryButton.addEventListener('click', () => {
					retryNightlyCloudBatch(root, retryButton);
				});
			}
		});
	}

	async function submitMediaReferenceRepairProposal(form) {
		if (!config.adapterRestUrl) {
			throw { message: t('Npcink Adapter REST URL is unavailable.') };
		}

		const input = referenceRepairInput(form);
		if (!input.attachment_id) {
			throw { message: 'Select or enter an image attachment before building a URL repair proposal.' };
		}

		renderTextResult(form, t('Building media URL repair plan...'), 'pending');
		const planEnvelope = await postJson(config.adapterRestUrl, 'run-read-ability', {
			ability_id: 'npcink-abilities-toolkit/build-media-reference-repair-plan',
			input,
		});
		const plan = planDataFromEnvelope(planEnvelope) || {};
		const actionCount = Number(plan.action_count || (Array.isArray(plan.write_actions) ? plan.write_actions.length : 0));
		if (actionCount <= 0) {
			const result = renderShell(
				form,
				{ provider: 'core governance' },
				'No exact URL repairs found',
				'No proposal was submitted. Sized image variants and ambiguous references remain review-only.'
			);
			if (result) {
				if (Array.isArray(plan.manual_review) && plan.manual_review.length) {
					result.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'Manual review found references that are not safe for exact automatic replacement.'));
				}
				result.appendChild(createRawDetails(planEnvelope, 'Reference repair plan'));
			}
			return;
		}

		renderTextResult(form, t('Submitting URL repair proposal...'), 'pending');
		const bridge = await postJson(config.adapterRestUrl, 'proposals/from-plan', {
			plan_ability_id: 'npcink-abilities-toolkit/build-media-reference-repair-plan',
			plan,
			plan_input: input,
		});
		renderProposalCreated(form, proposalFromPlanResponse(bridge), {
			title: t('URL repair proposal submitted'),
			summary: t('Exact hard-coded media URLs are now in Core review as patch-post-content actions. WordPress writes still require Core approval and preflight.'),
			rawTitle: t('Core plan-to-proposal response'),
		});
	}

	async function submitMediaSettingsReferenceRepairProposal(form) {
		if (!config.adapterRestUrl) {
			throw { message: t('Npcink Adapter REST URL is unavailable.') };
		}

		const input = settingsReferenceRepairInput(form);
		if (!input.attachment_id) {
			throw { message: 'Select or enter an image attachment before building a settings URL repair proposal.' };
		}

		renderTextResult(form, t('Building settings URL repair plan...'), 'pending');
		const planEnvelope = await postJson(config.adapterRestUrl, 'run-read-ability', {
			ability_id: 'npcink-abilities-toolkit/build-media-settings-reference-repair-plan',
			input,
		});
		const plan = planDataFromEnvelope(planEnvelope) || {};
		const actionCount = Number(plan.action_count || (Array.isArray(plan.write_actions) ? plan.write_actions.length : 0));
		if (actionCount <= 0) {
			const result = renderShell(
				form,
				{ provider: 'core governance' },
				'No exact settings URL repairs found',
				'No proposal was submitted. Excluded formats, small images, serialized values, sized variants, and ambiguous references remain review-only.'
			);
			if (result) {
				if (Array.isArray(plan.manual_review) && plan.manual_review.length) {
					result.appendChild(el('div', 'npcink-toolbox__result-notice is-warning', 'Manual review found setting references that are not safe for exact automatic replacement.'));
				}
				result.appendChild(createRawDetails(planEnvelope, 'Settings reference repair plan'));
			}
			return;
		}

		renderTextResult(form, t('Submitting settings URL repair proposal...'), 'pending');
		const bridge = await postJson(config.adapterRestUrl, 'proposals/from-plan', {
			plan_ability_id: 'npcink-abilities-toolkit/build-media-settings-reference-repair-plan',
			plan,
			plan_input: input,
		});
		renderProposalCreated(form, proposalFromPlanResponse(bridge), {
			title: t('Settings URL repair proposal submitted'),
			summary: t('Exact hard-coded media URLs in settings are now in Core review as patch-setting-value actions. WordPress writes still require Core approval and preflight.'),
			rawTitle: t('Core plan-to-proposal response'),
		});
	}

	function activateTarget(container, buttonSelector, panelSelector, targetAttribute, panelAttribute, target) {
		const buttons = container.querySelectorAll(buttonSelector);
		const panelRoot = container.matches('[data-toolbox-tabs]') ? (container.closest('.npcink-toolbox') || document) : container;
		const panels = panelRoot.querySelectorAll(panelSelector);

		buttons.forEach((button) => {
			const active = button.getAttribute(targetAttribute) === target;
			button.classList.toggle('is-active', active);
			button.classList.toggle('npcink-ai-tab-active', active);
			button.setAttribute('aria-selected', active ? 'true' : 'false');
			if (active) {
				button.setAttribute('aria-current', 'page');
			} else {
				button.removeAttribute('aria-current');
			}
		});

		panels.forEach((panel) => {
			panel.hidden = panel.getAttribute(panelAttribute) !== target;
		});
	}

	function hasTarget(container, selector, attribute, target) {
		let found = false;
		container.querySelectorAll(selector).forEach((node) => {
			if (!found && node.getAttribute(attribute) === target) {
				found = true;
			}
		});
		return found;
	}

	function activeTarget(container, selector, attribute) {
		const active = container.querySelector(selector + '.is-active');
		return active ? active.getAttribute(attribute) : '';
	}

	function toolboxTabForWorkspace(workspace) {
		const panel = workspace ? workspace.closest('[data-toolbox-tab-panel]') : null;
		return panel ? (panel.getAttribute('data-toolbox-tab-panel') || '') : '';
	}

	function toolWorkspaceForTab(tab) {
		let workspace = null;
		document.querySelectorAll('[data-toolbox-tab-panel]').forEach((panel) => {
			if (!workspace && panel.getAttribute('data-toolbox-tab-panel') === tab) {
				workspace = panel.querySelector('[data-toolbox-tools]');
			}
		});
		return workspace;
	}

	function toolWorkspaceForTarget(target) {
		let workspace = null;
		document.querySelectorAll('[data-toolbox-tools]').forEach((candidate) => {
			if (!workspace && hasTarget(candidate, '[data-toolbox-tool-target]', 'data-toolbox-tool-target', target)) {
				workspace = candidate;
			}
		});
		return workspace;
	}

	function toolUrlState(workspace, target) {
		return {
			tab: null,
			tool: null,
			toolbox_tab: toolboxTabForWorkspace(workspace) || 'tools',
			toolbox_tool: target,
			site_check_tab: null,
			site_ops_insights_preview: null,
			site_ops_cloud_analysis: null,
			nightly_inspection_preview: null,
			_wpnonce: null,
		};
	}

	function hasPreviewActionParams(params) {
		return params.has('site_ops_insights_preview') || params.has('site_ops_cloud_analysis') || params.has('nightly_inspection_preview');
	}

	function updateToolboxUrl(values) {
		if (!window.history || typeof window.history.replaceState !== 'function') {
			return;
		}

		const url = new URL(window.location.href);
		Object.keys(values).forEach((key) => {
			const value = values[key];
			if (value === null || value === undefined || value === '') {
				url.searchParams.delete(key);
				return;
			}
			url.searchParams.set(key, value);
		});
		window.history.replaceState({}, '', url.toString());
		document.querySelectorAll('form[action="options.php"]').forEach(syncSettingsFormReturnUrl);
	}

	function syncSettingsFormReturnUrl(form) {
		if (!(form instanceof HTMLFormElement)) {
			return;
		}
		const referer = form.querySelector('input[name="_wp_http_referer"]');
		if (!(referer instanceof HTMLInputElement)) {
			return;
		}
		const url = new URL(window.location.href);
		url.searchParams.delete('settings-updated');
		referer.value = url.pathname + url.search;
	}

	function initSettingsFormReturnUrls() {
		document.querySelectorAll('form[action="options.php"]').forEach((form) => {
			syncSettingsFormReturnUrl(form);
			form.addEventListener('submit', () => syncSettingsFormReturnUrl(form));
		});
	}

	function toolGroupForTool(workspace, target) {
		let group = '';
		workspace.querySelectorAll('[data-toolbox-tool-target]').forEach((button) => {
			if (!group && button.getAttribute('data-toolbox-tool-target') === target) {
				group = button.getAttribute('data-toolbox-tool-group') || '';
			}
		});
		return group;
	}

	function firstToolInGroup(workspace, group) {
		let target = '';
		workspace.querySelectorAll('[data-toolbox-tool-target]').forEach((button) => {
			if (!target && button.getAttribute('data-toolbox-tool-group') === group) {
				target = button.getAttribute('data-toolbox-tool-target') || '';
			}
		});
		return target;
	}

	function activateToolGroupPanel(workspace, group) {
		if (!workspace || !hasTarget(workspace, '[data-toolbox-tool-group-target]', 'data-toolbox-tool-group-target', group)) {
			return false;
		}

		activateTarget(
			workspace,
			'[data-toolbox-tool-group-target]',
			'[data-toolbox-tool-group-panel]',
			'data-toolbox-tool-group-target',
			'data-toolbox-tool-group-panel',
			group
		);

		let activePanel = null;
		workspace.querySelectorAll('[data-toolbox-tool-group-panel]').forEach((panel) => {
			if (!activePanel && panel.getAttribute('data-toolbox-tool-group-panel') === group) {
				activePanel = panel;
			}
		});
		workspace.classList.toggle('is-single-tool-group', !!(activePanel && activePanel.classList.contains('is-single-tool')));

		return true;
	}

	function updateUrlForTopTab(target) {
		if (target === 'tools') {
			const workspace = toolWorkspaceForTab(target);
			updateToolboxUrl(toolUrlState(workspace, workspace ? activeTarget(workspace, '[data-toolbox-tool-target]', 'data-toolbox-tool-target') : ''));
			return;
		}

		updateToolboxUrl({
			tab: null,
			tool: null,
			toolbox_tab: target,
			toolbox_tool: null,
			site_check_tab: target === 'site-and-ask' ? activeSiteCheckTab() : null,
		});
	}

	function activeSiteCheckTab() {
		const workspace = document.querySelector('[data-toolbox-site-check-tabs]');
		if (!workspace) {
			return null;
		}
		const target = activeTarget(workspace, '[data-toolbox-site-check-target]', 'data-toolbox-site-check-target');
		return target || 'current-check';
	}

	function activateSiteCheckTab(target, updateUrl) {
		const workspace = document.querySelector('[data-toolbox-site-check-tabs]');
		if (!workspace || !hasTarget(workspace, '[data-toolbox-site-check-panel]', 'data-toolbox-site-check-panel', target)) {
			return false;
		}

		activateTarget(
			workspace,
			'[data-toolbox-site-check-target]',
			'[data-toolbox-site-check-panel]',
			'data-toolbox-site-check-target',
			'data-toolbox-site-check-panel',
			target
		);

		if (updateUrl) {
			updateToolboxUrl({
				tab: null,
				tool: null,
				toolbox_tab: 'site-and-ask',
				toolbox_tool: null,
				site_check_tab: target,
			});
		}
		return true;
	}

	function activateTopTab(target, updateUrl) {
		const tabs = document.querySelector('[data-toolbox-tabs]');
		const panelRoot = tabs ? (tabs.closest('.npcink-toolbox') || document) : document;
		if (!tabs || !hasTarget(panelRoot, '[data-toolbox-tab-panel]', 'data-toolbox-tab-panel', target)) {
			return false;
		}

		activateTarget(
			tabs,
			'[data-toolbox-tab-target]',
			'[data-toolbox-tab-panel]',
			'data-toolbox-tab-target',
			'data-toolbox-tab-panel',
			target
		);

		if (updateUrl) {
			updateUrlForTopTab(target);
		}
		return true;
	}

	function activateToolPanel(target, updateUrl, preferredWorkspace) {
		const workspace = preferredWorkspace || toolWorkspaceForTarget(target);
		if (!workspace || !hasTarget(workspace, '[data-toolbox-tool-target]', 'data-toolbox-tool-target', target)) {
			return false;
		}

		const group = toolGroupForTool(workspace, target);
		if (group) {
			activateToolGroupPanel(workspace, group);
		}

		activateTarget(
			workspace,
			'[data-toolbox-tool-target]',
			'[data-toolbox-tool-panel]',
			'data-toolbox-tool-target',
			'data-toolbox-tool-panel',
			target
		);

		workspace.querySelectorAll('[data-toolbox-tool-panel-extra]').forEach((panel) => {
			panel.hidden = panel.getAttribute('data-toolbox-tool-panel-extra') !== target;
		});

		if (updateUrl) {
			updateToolboxUrl(toolUrlState(workspace, target));
		}
		return true;
	}

	function activateToolGroup(group, updateUrl, preferredWorkspace) {
		const workspace = preferredWorkspace || document.querySelector('[data-toolbox-tools]');
		if (!activateToolGroupPanel(workspace, group)) {
			return false;
		}

		const target = firstToolInGroup(workspace, group);
		if (!target) {
			return false;
		}

		return activateToolPanel(target, updateUrl, workspace);
	}

	function initUrlState() {
		const params = new URL(window.location.href).searchParams;
		const requestedTab = params.get('toolbox_tab') || '';
		const requestedTool = params.get('toolbox_tool') || '';
		const requestedSiteCheckTab = params.get('site_check_tab') || (params.get('nightly_inspection_preview') === '1' ? 'scheduled-review' : '');
		let tab = requestedTab;

		const requestedToolWorkspace = requestedTool ? toolWorkspaceForTarget(requestedTool) : null;
		const requestedToolTab = requestedToolWorkspace ? toolboxTabForWorkspace(requestedToolWorkspace) : '';

		if (requestedToolTab) {
			const requestedTabWorkspace = tab ? toolWorkspaceForTab(tab) : null;
			if (!tab || !requestedTabWorkspace || !hasTarget(requestedTabWorkspace, '[data-toolbox-tool-target]', 'data-toolbox-tool-target', requestedTool)) {
				tab = requestedToolTab;
			}
		}

		if (!tab && requestedToolTab) {
			tab = requestedToolTab;
		}

		// Legacy top-tab slug: Site Check now folds into Site & Ask.
		if (tab === 'operations-insights') {
			tab = 'site-and-ask';
		}

		if (tab) {
			activateTopTab(tab, false);
		}
		if (tab === 'site-and-ask') {
			activateSiteCheckTab(requestedSiteCheckTab === 'scheduled-review' ? 'scheduled-review' : 'current-check', false);
			if (window.location.hash === '#npcink-toolbox-site-check') {
				const fold = document.getElementById('npcink-toolbox-site-check');
				if (fold && typeof fold.scrollIntoView === 'function') {
					fold.scrollIntoView({ block: 'start' });
				}
			}
		}
		if (tab === 'tools' && requestedTool) {
			activateToolPanel(requestedTool, false, toolWorkspaceForTab(tab) || requestedToolWorkspace);
			if (params.has('tab') || params.has('tool') || hasPreviewActionParams(params)) {
				updateToolboxUrl(toolUrlState(toolWorkspaceForTab(tab) || requestedToolWorkspace, requestedTool));
			}
		}
	}

	function initTopTabs() {
		document.querySelectorAll('[data-toolbox-tabs]').forEach((tabs) => {
			tabs.addEventListener('click', (event) => {
				if (!(event.target instanceof Element)) {
					return;
				}

				const button = event.target.closest('[data-toolbox-tab-target]');
				if (!button || !tabs.contains(button)) {
					return;
				}

				activateTopTab(button.getAttribute('data-toolbox-tab-target'), true);
			});
		});
	}

	function initToolSwitcher() {
		document.querySelectorAll('[data-toolbox-tools]').forEach((workspace) => {
			const activeGroup = activeTarget(workspace, '[data-toolbox-tool-group-target]', 'data-toolbox-tool-group-target');
			if (activeGroup) {
				activateToolGroupPanel(workspace, activeGroup);
			}
			workspace.addEventListener('click', (event) => {
				if (!(event.target instanceof Element)) {
					return;
				}

				const groupButton = event.target.closest('[data-toolbox-tool-group-target]');
				if (groupButton && workspace.contains(groupButton)) {
					if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
						return;
					}
					event.preventDefault();
					activateToolGroup(groupButton.getAttribute('data-toolbox-tool-group-target'), true, workspace);
					return;
				}

				const button = event.target.closest('[data-toolbox-tool-target]');
				if (!button || !workspace.contains(button)) {
					return;
				}

				activateToolPanel(button.getAttribute('data-toolbox-tool-target'), true, workspace);
			});
		});
	}

	function updateMediaAltCaptionScope(form) {
		const scope = form.querySelector('[data-toolbox-media-alt-scope]');
		const postField = form.querySelector('[data-toolbox-media-alt-post-field]');
		const postInput = postField ? postField.querySelector('input[name="post_id"]') : null;
		const selectedIds = parseAttachmentIds(form.querySelector('[data-toolbox-selected-attachment-ids]') instanceof HTMLInputElement ? form.querySelector('[data-toolbox-selected-attachment-ids]').value : '');
		const useArticle = scope instanceof HTMLSelectElement && scope.value === 'current_article_used_images';
		if (postField) {
			postField.hidden = !useArticle || selectedIds.length > 0;
		}
		if (postInput instanceof HTMLInputElement) {
			postInput.required = useArticle && selectedIds.length <= 0;
			if (!useArticle || selectedIds.length > 0) {
				postInput.value = '';
			}
		}
		const sample = form.querySelector('.npcink-toolbox__alt-sample-options');
		const submit = form.querySelector('button[type="submit"]');
		if (submit instanceof HTMLButtonElement) {
			submit.disabled = Boolean(form.__npcinkToolboxInFlight) || (selectedIds.length === 0 && !(sample instanceof HTMLDetailsElement && sample.open));
		}
	}

	function prefillSelectedAttachmentIds(form) {
		const field = form.querySelector('[data-toolbox-selected-attachment-ids]');
		if (!(field instanceof HTMLInputElement)) {
			return;
		}
		const ids = selectedAttachmentIdsFromUrl();
		if (ids.length && !field.value.trim() && !form.matches('[data-toolbox-media-alt-caption-review]')) {
			field.value = ids.join(', ');
		}
		const summary = form.querySelector('[data-toolbox-selected-attachment-summary]');
		const currentIds = parseAttachmentIds(field.value);
		if (summary) {
			if (summary.hasAttribute('data-selected-template')) {
				summary.textContent = currentIds.length
					? summary.getAttribute('data-selected-template').replace('%d', String(currentIds.length))
					: summary.getAttribute('data-empty-summary');
				return;
			}
			summary.textContent = currentIds.length
				? t('Using selected media-library images: ') + currentIds.join(', ')
				: t('You can start from the media library bulk action, or leave this empty to use the bounded sample below.');
		}
	}

	function initMediaAltCaptionControls() {
		document.querySelectorAll('[data-toolbox-media-alt-caption-review]').forEach((form) => {
			prefillSelectedAttachmentIds(form);
			updateMediaAltCaptionScope(form);
			const sample = form.querySelector('.npcink-toolbox__alt-sample-options');
			if (sample) {
				sample.addEventListener('toggle', () => updateMediaAltCaptionScope(form));
			}
			form.addEventListener('input', () => updateMediaAltCaptionScope(form));
			form.addEventListener('change', (event) => {
				if (event.target instanceof Element && event.target.matches('[data-toolbox-media-alt-scope]')) {
					updateMediaAltCaptionScope(form);
				}
				if (event.target instanceof Element && event.target.matches('[data-toolbox-selected-attachment-ids]')) {
					prefillSelectedAttachmentIds(form);
					updateMediaAltCaptionScope(form);
				}
			});
		});
	}

	function activateContextSection(target) {
		const workspace = document.querySelector('[data-toolbox-context-sections]');
		if (!workspace || !hasTarget(workspace, '[data-toolbox-context-target]', 'data-toolbox-context-target', target)) {
			return false;
		}

		activateTarget(
			workspace,
			'[data-toolbox-context-target]',
			'[data-toolbox-context-panel]',
			'data-toolbox-context-target',
			'data-toolbox-context-panel',
			target
		);
		return true;
	}

	function initContextSectionSwitcher() {
		document.querySelectorAll('[data-toolbox-context-sections]').forEach((workspace) => {
			workspace.addEventListener('click', (event) => {
				if (!(event.target instanceof Element)) {
					return;
				}

				const button = event.target.closest('[data-toolbox-context-target]');
				if (!button || !workspace.contains(button)) {
					return;
				}

				activateContextSection(button.getAttribute('data-toolbox-context-target'));
			});
		});
	}

	function activateContextGroup(workspace, target) {
		if (!workspace || !hasTarget(workspace, '[data-toolbox-context-group-target]', 'data-toolbox-context-group-target', target)) {
			return false;
		}

		activateTarget(
			workspace,
			'[data-toolbox-context-group-target]',
			'[data-toolbox-context-group-panel]',
			'data-toolbox-context-group-target',
			'data-toolbox-context-group-panel',
			target
		);
		return true;
	}

	function initContextGroupSwitcher() {
		document.querySelectorAll('[data-toolbox-context-groups]').forEach((workspace) => {
			workspace.addEventListener('click', (event) => {
				if (!(event.target instanceof Element)) {
					return;
				}

				const button = event.target.closest('[data-toolbox-context-group-target]');
				if (!button || !workspace.contains(button)) {
					return;
				}

				activateContextGroup(workspace, button.getAttribute('data-toolbox-context-group-target'));
			});
		});
	}

	function initOperationsInsightsTabs() {
		document.querySelectorAll('[data-toolbox-ops-tabs]').forEach((workspace) => {
			workspace.addEventListener('click', (event) => {
				if (!(event.target instanceof Element)) {
					return;
				}

				const button = event.target.closest('[data-toolbox-ops-target]');
				if (!button || !workspace.contains(button)) {
					return;
				}

				activateTarget(
					workspace,
					'[data-toolbox-ops-target]',
					'[data-toolbox-ops-panel]',
					'data-toolbox-ops-target',
					'data-toolbox-ops-panel',
					button.getAttribute('data-toolbox-ops-target')
				);
			});
		});
	}

	function renderSmartAskSetting(panel, body, lock, onReceipt) {
		if (!panel) return;
		panel.replaceChildren();
		const review = body.setting_review;
		const picker = body.setting_picker;
		panel.hidden = !review && !picker && !body.setting_url;
		if (panel.hidden) return;
		const status = document.createElement('p');
		status.setAttribute('role', 'status');
		const controls = document.createElement('div');
		panel.append(controls, status);
		if (!review && !picker) {
			controls.append(createLink(body.setting_url, t('Open WordPress Settings')));
			return;
		}
		const command = (label, onClick, primary = false, parent = controls) => {
			const button = document.createElement('button');
			button.type = 'button';
			button.className = primary ? 'button button-primary' : 'button';
			button.textContent = label;
			button.addEventListener('click', onClick);
			parent.append(button);
			return button;
		};
		const fieldLabel = (label, field, parent = controls) => {
			const row = document.createElement('p');
			const wrapper = document.createElement('label');
			wrapper.append(label + ' ', field);
			row.append(wrapper);
			parent.append(row);
		};
		const display = (value, description, kind) => {
			if (description?.label !== undefined) value = description.label;
			if (kind === 'switch' || kind === 'status') return ['1', 'open'].includes(value) ? t('On') : t('Off');
			return value === '' ? t('Empty') : window.wp?.htmlEntities?.decodeEntities(String(value)) ?? String(value);
		};
		if (review) {
			const comparison = document.createElement('dl');
			comparison.className = 'npcink-toolbox__ask-setting-values';
			for (const [label, value, description] of [[t('Current value'), review.before, review.display_before], [t('Proposed value'), review.after, review.display_after]]) {
				const name = document.createElement('dt');
				const detail = document.createElement('dd');
				name.textContent = label;
				detail.textContent = display(value, description, review.kind);
				comparison.append(name, detail);
			}
			const heading = document.createElement('h3');
			heading.textContent = review.label;
			controls.append(heading, comparison);
			const actions = document.createElement('div');
			actions.className = 'npcink-toolbox__ask-actions';
			const approvalNote = document.createElement('p');
			approvalNote.id = 'npcink-toolbox-ask-setting-approval';
			approvalNote.className = 'description npcink-toolbox__ask-setting-approval';
			approvalNote.textContent = t('This change is saved only after you confirm it.');
			controls.append(actions, approvalNote);
			const link = document.createElement('a');
			link.href = review.url;
			link.className = 'button';
			link.target = '_blank';
			link.rel = 'noopener noreferrer';
			link.textContent = t('Open WordPress Settings');
			actions.append(link);
			const applyButton = command(t('Apply this change'), async (event) => {
				const apply = event.currentTarget;
				apply.disabled = true;
				approvalNote.hidden = true;
				lock(true);
				status.textContent = t('Saving the setting…');
				try {
					const timezone = review.kind === 'timezone';
					const fields = timezone
						? { action: 'npcink_adapter_change_site_timezone', expected_timezone: review.before, timezone: review.after }
						: { action: panel.dataset.action, setting: review.setting, expected: review.before, value: review.after };
					const response = await fetch(panel.dataset.ajaxUrl, {
						method: 'POST',
						body: new URLSearchParams({ ...fields, _ajax_nonce: review.nonce }),
						signal: AbortSignal.timeout(15000),
					});
					const result = await response.json();
					const value = timezone ? result?.data?.timeZone : result?.data?.value;
					if (!response.ok || result?.success !== true || value !== review.after || (!timezone && result.data.setting !== review.setting)) throw new Error('setting');
					if (timezone) config.dateTime = { ...config.dateTime, timeZone: value, offsetMinutes: result.data.offsetMinutes };
					comparison.querySelector('dd').textContent = display(value, review.display_after, review.kind);
					status.textContent = t('Setting saved and verified.');
					onReceipt?.(`${review.label}: ${display(value, review.display_after, review.kind)}. ${status.textContent}`);
				} catch (_) {
					status.textContent = t('The change could not be verified. Ask again to review the current value.');
				} finally {
					lock(false);
				}
			}, true, actions);
			applyButton.setAttribute('aria-describedby', approvalNote.id);
			return;
		}

		const preview = async (value) => {
			controls.inert = true;
			lock(true);
			status.textContent = t('Preparing the preview…');
			try {
				const result = await postJson(config.restUrl, 'smart-ask', { setting_preview: { setting: picker.setting, value } }, AbortSignal.timeout(12000));
			if (result.setting_review?.setting === picker.setting) {
				renderSmartAskSetting(panel, result, lock, onReceipt);
				panel.querySelector('button.button-primary')?.focus();
			}
				else status.textContent = result.answer || t('Unable to load the preview.');
			} catch (_) {
				status.textContent = t('Unable to load the preview.');
			} finally {
				controls.inert = false;
				lock(false);
			}
		};
		const spec = picker.input;
		const current = document.createElement('p');
		current.textContent = `${picker.label} · ${t('Current value')}: ${display(picker.current, spec.kind === 'toggle' ? { label: picker.current === spec.on ? t('On') : t('Off') } : picker.display)}`;
		controls.append(current);
		if (spec.kind === 'icon' && window.wp?.media) {
			command(t('Choose site icon'), (event) => {
				const frame = window.wp.media({ title: event.currentTarget.textContent, library: { type: 'image' }, multiple: false });
				frame.on('select', () => {
					const id = frame.state().get('selection').first()?.id;
					if (panel.contains(controls) && Number.isSafeInteger(id) && id > 0) preview(String(id));
				});
				frame.open();
			});
			if (picker.current !== '0') command(t('Remove site icon'), () => preview('0'));
		} else if (spec.kind === 'homepage' && spec.choices?.length) {
			for (const choice of spec.choices) command(`${choice.label} (${choice.path})`, () => preview(choice.value));
		} else if (spec.kind === 'homepage') {
			const [currentMode, currentFront, currentPosts] = picker.current.split(':');
			const mode = document.createElement('select');
			mode.add(new Option(t('Your latest posts'), 'posts'));
			mode.add(new Option(t('A static page'), 'page'));
			mode.value = currentMode;
			fieldLabel(t('Your homepage displays'), mode);
			const fields = document.createElement('div');
			controls.append(fields);
			const search = document.createElement('input');
			search.type = 'search';
			const front = document.createElement('select');
			const posts = document.createElement('select');
			front.add(new Option(t('Select'), '0'));
			posts.add(new Option(t('None'), '0'));
			for (const [select, id] of [[front, currentFront], [posts, currentPosts]]) {
				if (Number(id) > 0) select.add(new Option('#' + id, id, true, true));
			}
			fieldLabel(t('Search Pages'), search, fields);
			fieldLabel(t('Homepage'), front, fields);
			fieldLabel(t('Posts page'), posts, fields);
			const submit = command(t('Preview changes'), () => preview((mode.value === 'posts' ? ['posts', currentFront, currentPosts] : ['page', front.value, posts.value]).join(':')));
			const refresh = () => {
				fields.hidden = mode.value !== 'page';
				submit.disabled = !fields.hidden && (front.value === '0' || front.value === posts.value);
			};
			let query;
			let debounce;
			const load = async () => {
				query?.abort();
				query = new AbortController();
				const signal = query.signal;
				try {
					const url = new URL(panel.dataset.pagesUrl);
					for (const [key, value] of Object.entries({ status: 'publish', per_page: '50', orderby: 'title', order: 'asc', _fields: 'id,title,content.protected', search: search.value.trim() })) url.searchParams.set(key, value);
					const response = await fetch(url, { headers: { 'X-WP-Nonce': config.nonce }, signal });
					if (!response.ok) throw new Error('pages');
					const pages = await response.json();
					if (signal.aborted || !panel.contains(controls)) return;
					for (const select of [front, posts]) {
						const selected = select.value;
						const kept = select.selectedOptions[0]?.textContent;
						select.length = 1;
						for (const page of pages) {
							if (page.content?.protected === false) {
								const raw = (page.title?.rendered || '').replace(/<[^>]*>/g, '');
								const title = window.wp?.htmlEntities?.decodeEntities(raw) ?? raw;
								select.add(new Option(`${title} #${page.id}`.trim(), String(page.id)));
							}
						}
						if (selected !== '0' && !Array.from(select.options).some((option) => option.value === selected)) select.add(new Option(kept, selected));
						select.value = selected;
					}
				} catch (_) { if (!signal.aborted && panel.contains(controls)) status.textContent = t('Unable to load pages.'); }
			};
			for (const select of [mode, front, posts]) select.addEventListener('change', refresh);
			search.addEventListener('input', () => { clearTimeout(debounce); debounce = setTimeout(load, 250); });
			refresh();
			load();
		} else if (['toggle', 'select', 'number', 'text'].includes(spec.kind)) {
			const field = document.createElement(spec.kind === 'select' ? 'select' : 'input');
			if (spec.kind === 'select') {
				for (const option of spec.options) field.add(new Option(option.label, option.value));
			} else if (spec.kind === 'toggle') {
				field.type = 'checkbox';
				field.checked = picker.current === spec.on;
			} else {
				field.type = spec.kind;
				if (spec.kind === 'number') Object.assign(field, { min: spec.min, max: spec.max, required: true });
				else field.maxLength = spec.max_length;
			}
			if (spec.kind !== 'toggle') field.value = spec.kind === 'text' ? (window.wp?.htmlEntities?.decodeEntities(picker.current) ?? picker.current) : picker.current;
			fieldLabel(picker.label, field);
			command(t('Preview changes'), () => {
				if (field.reportValidity()) preview(spec.kind === 'toggle' ? (field.checked ? spec.on : spec.off) : field.value);
			});
		}
	}

	function renderSmartAskDiagnosticTables(container, source, title) {
		// Decode only the pipe-delimited format emitted by Smart_Ask_Diagnostics::table().
		const readRow = (line) => {
			const value = line.trim();
			if (!value.startsWith('|') || !value.endsWith('|')) return [];
			const cells = [];
			let cell = '';
			for (let i = 1; i < value.length; i += 1) {
				const char = value[i];
				if (char === '\\' && (value[i + 1] === '|' || value[i + 1] === '\\')) {
					cell += value[++i];
				} else if (char === '|') {
					cells.push(cell.trim());
					cell = '';
				} else {
					cell += char;
				}
			}
			return cell ? [] : cells;
		};
		const tables = source.trim().replace(/\r\n?/g, '\n').split(/\n[ \t]*\n/).map(block => block.split('\n').map(readRow));
		if (tables.some(([head, separator, ...rows]) => !head?.length || !rows.length ||
			separator?.length !== head.length || !separator.every(cell => cell === '---') ||
			rows.some(row => row.length !== head.length))) return false;

		for (const [head, , ...rows] of tables) {
			const table = el('table', 'npcink-toolbox__ask-diagnostic-table');
			const wrapper = el('div', 'npcink-toolbox__ask-diagnostic-table-scroll');
			if (head.length > 3) {
				table.classList.add('is-wide');
				wrapper.tabIndex = 0;
				wrapper.setAttribute('role', 'region');
				wrapper.setAttribute('aria-label', title);
			}
			if (head.length === 2) table.classList.add('is-key-value');
			const appendRow = (group, cells, header = false) => {
				const row = el('tr');
				cells.forEach((value, index) => {
					const scope = header ? 'col' : head.length === 2 && index === 0 ? 'row' : '';
					const cell = el(scope ? 'th' : 'td');
					if (scope) cell.setAttribute('scope', scope);
					cell.textContent = value;
					row.append(cell);
				});
				group.append(row);
			};
			const thead = el('thead');
			const tbody = el('tbody');
			appendRow(thead, head, true);
			rows.forEach(row => appendRow(tbody, row));
			table.append(thead, tbody);
			wrapper.append(table);
			container.append(wrapper);
		}
		return true;
	}

	function initSmartAsk() {
		document.querySelectorAll('[data-toolbox-smart-ask]').forEach((root) => {
			const button = root.querySelector('[data-toolbox-smart-ask-submit]');
			const continueButton = root.querySelector('[data-toolbox-smart-ask-continue]');
			const answerActions = root.querySelector('[data-toolbox-smart-ask-answer-actions]');
			let recheckButton;
			const newButton = root.querySelector('[data-toolbox-smart-ask-new]');
			const newAfterLimit = root.querySelector('[data-toolbox-smart-ask-new-after-limit]');
			const stopButton = root.querySelector('[data-toolbox-smart-ask-stop]');
			const waitBar = root.querySelector('[data-toolbox-smart-ask-wait]');
			const inputRow = root.querySelector('[data-toolbox-smart-ask-input]');
			const progress = root.querySelector('[data-toolbox-smart-ask-progress]');
			const questionField = root.querySelector('[data-toolbox-smart-ask-question]');
			const statusEl = root.querySelector('[data-toolbox-smart-ask-status]');
			const errorActions = root.querySelector('[data-toolbox-smart-ask-error-actions]');
			const resultEl = root.querySelector('[data-toolbox-smart-ask-result]');
			const answerEl = root.querySelector('[data-toolbox-smart-ask-answer]');
			const basisEl = root.querySelector('[data-toolbox-smart-ask-basis]');
			const sourcesEl = root.querySelector('[data-toolbox-smart-ask-sources]');
			const completenessEl = root.querySelector('[data-toolbox-smart-ask-completeness]');
			const originalEl = root.querySelector('[data-toolbox-smart-ask-original]');
			const labelEl = root.querySelector('[data-toolbox-smart-ask-label]');
			const previousEl = root.querySelector('[data-toolbox-smart-ask-previous]');
			const settingsPanel = root.querySelector('[data-toolbox-smart-ask-settings]');
			const settingsShortcut = root.querySelector('[data-toolbox-smart-ask-settings-shortcut]');
			const localShortcuts = Array.from(root.querySelectorAll('[data-toolbox-smart-ask-local-shortcut]'));
			const historyToggle = root.querySelector('[data-toolbox-smart-ask-history-toggle]');
			const narrowHistory = () => window.matchMedia?.('(max-width: 782px)').matches === true;
			const mediaPanel = root.querySelector('[data-toolbox-smart-ask-media]');
			const mediaTemplate = root.querySelector('[data-toolbox-smart-ask-media-template]');
			const imageContext = root.querySelector('[data-toolbox-smart-ask-image-context]');
			let imageId = Number(imageContext?.getAttribute('data-toolbox-smart-ask-image-context') || 0);
			const removeImage = root.querySelector('[data-toolbox-smart-ask-remove-image]');
			const historyList = root.querySelector('[data-toolbox-smart-ask-history-list]');
			const historyClear = root.querySelector('[data-toolbox-smart-ask-history-clear]');
			const historyNote = root.querySelector('[data-toolbox-smart-ask-history-note]');
			const transcript = root.querySelector('[data-toolbox-smart-ask-transcript]');
			const past = root.querySelector('[data-toolbox-smart-ask-past]');
			const attach = root.querySelector('[data-toolbox-smart-ask-attach]');
			const files = root.querySelector('[data-toolbox-smart-ask-files]');
			const fileList = root.querySelector('[data-toolbox-smart-ask-file-list]');
			const fileNote = root.querySelector('[data-toolbox-smart-ask-file-note]');
			if (!button || !questionField || !statusEl || !resultEl || !answerEl) {
				return;
			}

			const resetSources = () => {
				if (sourcesEl) { sourcesEl.hidden = true; sourcesEl.querySelector('ol').replaceChildren(); }
				if (completenessEl) { completenessEl.hidden = true; completenessEl.textContent = ''; }
				if (basisEl) { basisEl.hidden = true; basisEl.textContent = ''; }
			};
			const renderSources = (body) => {
				resetSources();
				if (!sourcesEl || !completenessEl || !body.grounded_evidence) { return; }
				const evidence = body.grounded_evidence;
				const sources = Array.isArray(evidence.sources) ? evidence.sources : [];
				const citations = Array.isArray(body.citations) ? body.citations : [];
				citations.forEach((citation) => {
					const source = sources.find((item) => item.id === citation.id);
					if (!source) { return; }
					const item = document.createElement('li');
					const title = document.createElement('span');
					title.textContent = String(source.title || t('Source references'));
					item.append(title);
					try {
						const url = new URL(source.url);
						if (url.origin === window.location.origin && ['http:', 'https:'].includes(url.protocol)) {
							const link = document.createElement('a');
							link.href = url.href; link.textContent = t('Read source');
							link.target = '_blank'; link.rel = 'noopener noreferrer';
							item.append(document.createTextNode(' · '), link);
						}
					} catch (_) { /* An invalid source URL is never made clickable. */ }
					const quote = document.createElement('blockquote');
					quote.textContent = String(citation.quote || ''); item.append(quote);
					sourcesEl.querySelector('ol').append(item);
				});
				sourcesEl.hidden = false;
				completenessEl.textContent = evidence.status === 'partial'
					? t('Some retrieved material is partial or has unknown completeness. Check the original content.')
					: t('Cited sources were delivered in full. Review the answer against the sources.');
				completenessEl.hidden = false;
			};

			let inFlight = false;
			let attachments = [];
			let hadAttachments = false;
			let selectAttachments;
			let activeRequest = null;
			let question = '';
			let details = [];
			let rounds = 0;
			let addingDetail = false;
			let retryKind = '';
			let sourceHint = root.getAttribute('data-source-hint') || '';
			const submitLabel = root.querySelector('[data-toolbox-smart-ask-submit-label]') || button;
			const idleLabel = submitLabel.textContent;
			const setSubmitLabel = (label) => {
				submitLabel.textContent = label;
				if (submitLabel !== button) button.title = label;
			};
			const idlePlaceholder = questionField.getAttribute('placeholder');
			const withinBudget = (value) => Array.from(value).length <= 2000 && new TextEncoder().encode(value).length <= 8000;
			// Keep the original question and a rolling pair of operator observations. Never replay stored answers.
			const ordinaryAnswer = (body) => ['general_guidance', 'site_summary', 'clarification'].includes(body?.answer_basis) && !body.local_report && !body.media_preview_review && !body.actionReceipt;
			const canContinue = () => rounds > 0 && Boolean(question) && (rounds < 3 || (!hadAttachments && !attachments.length && !imageId && ordinaryAnswer(messages.at(-1)?.body)));
			const followUpDetails = (value) => [...details.slice(-1), value];
			const answerReference = (entry) => {
				if (!entry?.live || !ordinaryAnswer(entry.body)) return '';
				const answer = entry.body.answer.trim();
				return new TextEncoder().encode(answer).length <= 6000 ? answer : '';
			};
			const followsLocalSettings = () => messages.at(-1)?.body?.answer_basis === 'local_settings';
			const canAddDetail = () => canContinue() && !followsLocalSettings();
			const storageScope = root.getAttribute('data-history-scope');
			const storageKey = storageScope ? 'npcink-toolbox.smart-ask.v1.' + storageScope : '';
			const text = (value, limit) => typeof value === 'string' ? value.slice(0, limit) : '';
			const titleFor = (value) => Array.from(value.trim().replace(/\s+/g, ' ')).slice(0, 72).join('');
			const reportSnapshot = (report, includeDetails = false) => {
				const title = text(report?.title, 160);
				const sections = Array.isArray(report?.sections) ? report.sections.slice(0, 8).flatMap(part => {
					const heading = text(part?.title, 160);
					return heading ? [{ title: heading, summary: text(part.summary, 320), ...(includeDetails ? { answer: text(part.answer, 30000) } : {}) }] : [];
				}) : [];
				return title && sections.length ? { title, sample_time: text(report.sample_time, 160), sections } : null;
			};
			const reportText = (report) => [report.title, report.sample_time, ...report.sections.map(part => [part.title, part.summary].filter(Boolean).join(': '))].filter(Boolean).join('\n');
			const validProposalId = (id) => typeof id === 'string' && /^[0-9a-z_-]{1,100}$/i.test(id);
			const mediaTask = (value) => {
				const items = value?.items;
				if (!/^[0-9a-f-]{36}$/.test(value?.operation || '') || !Number.isSafeInteger(value.article_id) || value.article_id < 1 || !Array.isArray(items) || !items.length || items.length > 5) return null;
				const ids = items.map(item => item?.attachment_id);
				if (ids.some(id => !Number.isSafeInteger(id) || id < 1) || new Set(ids).size !== ids.length) return null;
				const task = { operation: value.operation, article_id: value.article_id, items: ids.map(attachment_id => ({ attachment_id })) };
				if (/^[0-9a-f]{64}$/.test(value.batch_proof || '')) task.batch_proof = value.batch_proof;
				if (ids.length === 2 && /^[0-9a-f]{64}$/.test(value.cloud_batch_scope || '')) task.cloud_batch_scope = value.cloud_batch_scope;
				if (validProposalId(value.proposal_id)) task.proposal_id = value.proposal_id;
				if (value.review_initiated === true) task.review_initiated = true;
				return task;
			};
			const snapshot = (body, legacyReceipt, live = false) => {
				const result = { answer: live ? String(body.answer ?? '') : text(body.answer, 12000), answer_basis: text(body.answer_basis, 40) };
				const report = reportSnapshot(body.local_report, live);
				if (report) {
					result.local_report = report;
					result.answer = reportText(report);
				}
				if (live) {
					result.grounded_evidence = body.grounded_evidence;
					if (body.answer_basis === 'evidence') {
						result.evidence = Array.isArray(body.evidence) ? body.evidence : [];
						result.evidence_stop = body.evidence_stop;
						result.evidence_incomplete = body.evidence_incomplete === true;
						result.evidence_context = body.evidence_context;
					}
					result.citations = body.citations;
				} else if (body.grounded_evidence) {
					const list = (value) => Array.isArray(value) ? value.slice(0, 10).filter(Boolean) : [];
					result.grounded_evidence = {
						status: text(body.grounded_evidence.status, 20),
						sources: list(body.grounded_evidence.sources).map((source) => ({ id: text(source.id, 80), title: text(source.title, 200), url: text(source.url, 800) })),
					};
					result.citations = list(body.citations).map((citation) => ({ id: text(citation.id, 80), quote: text(citation.quote, 600) }));
				}
				const task = mediaTask(body.media_preview_task);
				if (task) result.media_preview_task = task;
				if (live && mediaTask(body.media_preview_review)) result.media_preview_review = body.media_preview_review;
				const receipt = body.actionReceipt || legacyReceipt;
				const receiptText = text(typeof receipt === 'string' ? receipt : receipt?.text, 1400);
				if (receiptText) result.actionReceipt = { text: receiptText, at: answerTime(receipt?.at) };
				return result;
			};
			let storage;
			try { if (storageKey) storage = window.localStorage; } catch (_) { /* Browser policy can block storage. */ }
			let history = [];
			let conversationId = '';
			let conversationTitle = '';
			let messages = [];
			const answerTime = (value) => typeof value === 'string' && /^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\.\d{3}Z$/.test(value) && Number.isFinite(Date.parse(value)) ? value : '';
			const readHistory = () => {
				if (!storage) return history;
				let raw;
				try { raw = storage.getItem(storageKey); } catch (_) { storage = null; return history; }
				try {
					const records = raw && raw.length <= 1000000 ? JSON.parse(raw) : [];
					return Array.isArray(records) ? records.slice(0, 20).flatMap((record) => {
						if (!record || !Array.isArray(record.messages) || !text(record.id, 80)) return [];
						const entries = record.messages.slice(-16).flatMap((entry) => {
							if (!entry || typeof entry !== 'object') return [];
							if (entry.body && typeof entry.body === 'object') {
								const body = snapshot(entry.body, entry.actionReceipt);
								if (body.answer.trim()) return [{ body, answeredAt: answerTime(entry.answeredAt) }];
							}
							return typeof entry.text === 'string' ? [{ text: text(entry.text, 4000) }] : [];
						});
						while (entries.length && !entries.at(-1).body) entries.pop();
						if (!entries.length) return [];
						const request = record.request;
						const q = text(request?.question, 4000).trim();
						const more = Array.isArray(request?.details) ? request.details.slice(0, 2).map((detail) => text(detail, 4000).trim()).filter(Boolean) : [];
						const accepted = Number.isSafeInteger(request?.rounds) && request.rounds >= 1 && entries.filter((entry) => entry.body).length <= request.rounds;
						const resumable = accepted && q && withinBudget([q, ...more].join('\n\n'));
						return [{ id: text(record.id, 80), title: titleFor(text(record.title, 400) || q), messages: entries, request: resumable ? { question: q, details: more, rounds: request.rounds, hint: text(request.hint, 64), hadAttachments: request.hadAttachments === true } : null }];
					}) : [];
				} catch (_) { return []; }
			};
			const storeHistory = (records) => {
				history = records.slice(0, 20);
				if (!storage) return;
				let encoded = JSON.stringify(history);
				while (encoded.length > 1000000 && history.length > 1) {
					history.pop();
					encoded = JSON.stringify(history);
				}
				try {
					if (history.length) storage.setItem(storageKey, encoded);
					else storage.removeItem(storageKey);
				} catch (_) { storage = null; }
			};
			history = readHistory();
			const setHistoryOpen = (open) => {
				root.classList.toggle('is-history-open', open);
				historyToggle?.setAttribute('aria-expanded', String(open));
			};
			if (historyToggle) {
				historyToggle.hidden = false;
				root.classList.add('has-history-toggle');
				historyToggle.addEventListener('click', () => setHistoryOpen(historyToggle.getAttribute('aria-expanded') !== 'true'));
				root.addEventListener('keydown', (event) => {
					if (event.key === 'Escape' && narrowHistory() && historyToggle.getAttribute('aria-expanded') === 'true') {
						event.preventDefault();
						setHistoryOpen(false);
						historyToggle.focus();
					}
				});
			}
			const resizeComposer = () => {
				if (questionField.hidden || inputRow?.hidden || !questionField.getClientRects().length) return;
				const scrollTop = questionField.scrollTop;
				// Check wrapping with the controls beside the text, then measure again at full width.
				inputRow?.classList.remove('is-multiline');
				questionField.style.overflowY = 'hidden';
				questionField.style.height = '0px';
				const borders = questionField.offsetHeight - questionField.clientHeight;
				inputRow?.classList.toggle('is-multiline', questionField.scrollHeight > questionField.clientHeight);
				questionField.style.height = (questionField.scrollHeight + borders) + 'px';
				questionField.style.overflowY = '';
				questionField.scrollTop = scrollTop;
			};
			const fitShortcuts = () => {
				const hasContext = Boolean(imageId || attachments.length || questionField.value.trim());
				for (const shortcut of [settingsShortcut, ...localShortcuts]) {
					if (!shortcut) continue;
					shortcut.hidden = rounds > 0;
					shortcut.disabled = inFlight || hasContext;
				}
			};
			const clearFiles = () => {
				for (const item of attachments) if (item.preview) window.URL.revokeObjectURL(item.preview);
				attachments = [];
			};
			const clearImageContext = () => {
				if (!imageId) return;
				imageId = 0;
				imageContext.hidden = true;
				updateToolboxUrl({ ask_image: null });
			};
			const renderFiles = () => {
				if (removeImage) {
					removeImage.hidden = !imageId || rounds > 0;
					removeImage.disabled = inFlight;
				}
				if (attach) {
					attach.hidden = Boolean(imageId) || rounds >= 3 || (rounds > 0 && !canContinue());
					attach.disabled = inFlight;
				}
				if (!fileList || !fileNote) return;
				fileList.replaceChildren();
				fileList.hidden = attachments.length === 0;
				const attachmentNote = attachments.length
					? t('Only relevant text is sent to Cloud when you ask.')
					: hadAttachments && canContinue() ? t('Add the files again to continue this attachment conversation.') : '';
				fileNote.hidden = !attachmentNote;
				if (fileNote.textContent !== attachmentNote) fileNote.textContent = attachmentNote;
				attachments.forEach((item, index) => {
					const row = document.createElement('li');
					const name = document.createElement('span');
					name.textContent = `${index + 1}. ${item.name}`;
					name.title = item.name;
					const remove = document.createElement('button');
					remove.type = 'button';
					remove.className = 'button npcink-toolbox__ask-icon';
					remove.title = t('Remove attachment');
					remove.setAttribute('aria-label', remove.title + ': ' + item.name);
					const icon = document.createElement('span');
					icon.className = 'dashicons dashicons-no-alt';
					icon.setAttribute('aria-hidden', 'true');
					remove.append(icon);
					remove.disabled = inFlight;
					remove.addEventListener('click', () => {
						if (item.preview) window.URL.revokeObjectURL(item.preview);
						attachments = attachments.filter(file => file !== item);
						updateControls();
						attach?.focus();
					});
					if (item.preview) {
						const preview = el('img', 'npcink-toolbox__ask-file-preview');
						preview.src = item.preview;
						preview.alt = '';
						row.append(preview);
					}
					row.append(name, remove);
					fileList.append(row);
				});
			};
			const updateControls = () => {
				button.hidden = questionField.hidden = rounds > 0 && !canContinue();
				fitShortcuts();
				if (newAfterLimit) newAfterLimit.hidden = !button.hidden;
				if (labelEl) {
					labelEl.hidden = questionField.hidden;
					labelEl.textContent = addingDetail ? t('Additional detail') : t('Question');
				}
				questionField.setAttribute('placeholder', addingDetail ? t('What else did you notice?') : idlePlaceholder);
				if (continueButton) continueButton.hidden = !canAddDetail() || addingDetail || !withinBudget([question, ...followUpDetails('x')].join('\n\n'));
				if (recheckButton) {
					recheckButton.hidden = !canContinue() || !retryKind || Boolean(imageId) || attachments.length > 0 || hadAttachments;
					recheckButton.disabled = inFlight || Boolean(questionField.value.trim());
				}
				renderFiles();
				resizeComposer();
				if (originalEl) {
					const lastQuestion = messages.at(-2)?.text;
					originalEl.hidden = !lastQuestion;
					originalEl.textContent = lastQuestion || '';
				}
			};

			const setStatus = (message, kind) => {
				if (errorActions && !errorActions.hidden) {
					errorActions.hidden = true;
					errorActions.replaceChildren();
				}
				statusEl.hidden = !message;
				statusEl.textContent = message || '';
				statusEl.classList.remove('is-ok', 'is-warning', 'is-error', 'is-pending', 'screen-reader-text');
				if (kind) {
					statusEl.classList.add(kind);
				}
			};

			const setBusy = (busy, waitingForAnswer = false) => {
				const focused = document.activeElement;
				const restoreFocus = !busy && stopButton && focused === stopButton;
				const showWait = busy && waitingForAnswer;
				const moveFocus = showWait && focused && (inputRow?.contains(focused) || focused === recheckButton || focused === settingsShortcut || localShortcuts.includes(focused));
				inFlight = busy;
				root.classList.toggle('is-ask-busy', busy);
				button.disabled = busy;
				button.setAttribute('aria-busy', busy ? 'true' : 'false');
				questionField.disabled = busy;
				[continueButton, newButton, newAfterLimit].forEach((control) => {
					if (control) control.disabled = busy;
				});
				if (historyClear) historyClear.disabled = busy || !history.length;
				if (historyList) historyList.querySelectorAll('button').forEach((row) => { row.disabled = busy; });
				if (recheckButton) recheckButton.disabled = busy || Boolean(questionField.value.trim());
				fitShortcuts();
				renderFiles();
				setSubmitLabel(busy ? t('In progress…') : addingDetail ? t('Send detail') : idleLabel);
				if (waitBar) waitBar.hidden = !showWait;
				if (inputRow) inputRow.hidden = showWait;
				if (!showWait) resizeComposer();
				if (progress) progress.textContent = showWait ? t('Processing your question…') : '';
				if (moveFocus) stopButton?.focus({ preventScroll: true });
				if (restoreFocus) (questionField.hidden ? newAfterLimit : questionField)?.focus({ preventScroll: true });
			};
			if (stopButton) {
				stopButton.addEventListener('click', () => {
					if (activeRequest) activeRequest.controller.abort();
				});
			}

			const isBusySlotError = (error) => {
				const data = (error && error.data) || {};
				const status = Number((error && error.status) || data.status || 0);
				const code = String((error && error.code) || data.code || '').toLowerCase();
				const message = String(
					(error && (error.message || error.error)) || data.message || ''
				).toLowerCase();
				const nested = JSON.stringify(data.error_data || data || {}).toLowerCase();
				return (
					status === 429 ||
					code.indexOf('concurrency') >= 0 ||
					message.indexOf('max active') >= 0 ||
					message.indexOf('active cloud run') >= 0 ||
					nested.indexOf('concurrency') >= 0 ||
					nested.indexOf('max active') >= 0
				);
			};

			const formatAskError = (error) => {
				const data = (error && error.data) || {};
				// This surface has a support-copy button instead of a details disclosure.
				if (data.plain_family === 'runtime_failed') return t('Request failed.');
				if (data.plain_message) {
					return String(data.plain_message);
				}
				if (isBusySlotError(error)) {
					return String(
						data.hint ||
							t('The previous AI task on this site has not finished yet. Wait about 3 minutes, then try again.')
					);
				}

				const message =
					(error && (error.message || error.error || data.message)) ||
					(config.labels && config.labels.error) ||
					t('Request failed.');
				return String(message);
			};

			questionField.addEventListener('input', () => {
				if (inFlight) return;
				if (!rounds) resultEl.hidden = true;
				updateControls();
			});
			questionField.addEventListener('keydown', (event) => {
				if (event.key !== 'Enter' || event.isComposing || event.keyCode === 229 || event.shiftKey || event.altKey || event.ctrlKey || event.metaKey || button.disabled || button.hidden) return;
				event.preventDefault();
				return ask(false);
			});
			if (continueButton) {
				continueButton.addEventListener('click', () => {
					if (inFlight || !canAddDetail()) return;
					addingDetail = true;
					setSubmitLabel(t('Send detail'));
					updateControls();
					questionField.focus();
				});
			}
			const basisLabel = (basis) => ({
				site_summary: t('Based on a bounded site summary, not a full-site audit.'),
				public_content: t('Based on retrieved public articles; check the references below.'),
				general_guidance: t('General guidance only. This site has not been checked for this answer.'),
				clarification: t('This site has not been checked for this response.'),
				upload_limit: t('Compared with the upload limit WordPress currently reports. This is not an environment summary or a diagnosis.'),
				local_environment: t('Read directly from this site. No AI was used.'),
				local_settings: t('Read directly from this site. No AI was used.'),
				attachment_guidance: t('Based on text from your attachments. Live site data was not checked.'),
			})[basis] || '';
			const renderMediaReplacement = (block, task, batchFields) => {
				const review = el('button', 'button', t('Review replacement for all images'));
				const section = el('section');
				const details = el('div');
				const status = el('p', 'description');
				status.setAttribute('role', 'status');
				review.type = 'button';
				review.dataset.smartAskMediaReplacementReview = '';
				review.hidden = true;
				section.append(review, status, details);
				block.append(section);
				const ids = task.items.map(item => item.attachment_id);
				let busy = false;
				let batchReady = false;
				const canReview = () => batchReady && config.smartAskMediaReplacementPilot && (batchFields || task.batch_proof) && !task.proposal_id && !task.review_initiated;
				const linkToCore = (id) => createLink(config.coreAdminUrl + '&proposal_id=' + encodeURIComponent(id), t('Open in Core review'));
				const proposalPath = () => 'proposals/' + encodeURIComponent(task.proposal_id);
				const load = async () => {
					details.replaceChildren();
					try {
						const proposal = await getJson(config.adapterRestUrl, proposalPath());
						const rows = proposal?.preview?.media_replacement;
						if (proposal.proposal_id !== task.proposal_id || !Array.isArray(rows) || rows.length !== ids.length || rows.some((row, i) => row.attachment_id !== ids[i] || row.format !== 'webp' || !Array.isArray(row.reference_posts) || !row.reference_posts.includes(task.article_id))) throw new Error(t('The replacement review could not be verified.'));
						const state = proposal.adapter_status;
						const record = state?.execution_record;
						const finished = ['succeeded', 'failed'].includes(state?.execution_status);
						const verified = record?.verification?.items || [];
						status.textContent = finished
							? t('Replacement record: completed / failed') + ' ' + record.executed_count + ' / ' + record.failed_count
							: t('Review all affected images and articles before replacing. A file change can affect other uses of that image.');
						const list = el('ul');
						for (let i = 0; i < rows.length; i++) {
							const row = rows[i];
							const entry = el('li', '', '#' + row.attachment_id + ' · WebP ' + row.width + ' × ' + row.height + ' · ' + row.filesize_bytes + ' ' + t('bytes') + ' · ' + t('Article IDs:') + ' ' + row.reference_posts.join(', ') + ' · ' + t('URL replacements:') + ' ' + row.reference_count);
							if (finished) {
								const applied = verified.find(item => item.recovery_pointer?.attachment_id === row.attachment_id);
								if (applied) {
									entry.append(document.createTextNode(' · ' + t('Replacement verified')));
									if (config.smartAskMediaReplacementPilot) renderMediaRecovery(entry, applied.recovery_pointer, linkToCore);
								} else {
									entry.append(document.createTextNode(' · ' + (record.failed_action_index === i && record.failed_action_id ? t('Replacement failed') : t('No verified replacement for this image'))));
								}
							}
							list.append(entry);
						}
						details.append(list, linkToCore(task.proposal_id));
						if (config.smartAskMediaReplacementPilot && !finished && ['pending', 'approved'].includes(proposal.status) && proposal?.media_replacement_readiness?.ready && rows.every(row => Date.parse(row.expires_at) > Date.now()) && (proposal.status !== 'approved' || state?.executable)) {
							const approve = el('button', 'button button-primary', proposal.status === 'pending' ? t('Approve and replace these images') : t('Execute this approved replacement'));
							approve.type = 'button';
							approve.dataset.smartAskMediaReplacementApply = '';
							approve.addEventListener('click', async () => {
								if (busy) return;
								busy = true;
								approve.disabled = true;
								status.textContent = t('Replacing reviewed images in WordPress…');
								let error;
								try {
									await postJson(config.adapterRestUrl, proposalPath() + (proposal.status === 'pending' ? '/approve-and-execute' : '/execute'), {});
								} catch (failure) { error = failure; }
								if (section.isConnected) {
									await load();
									if (error) status.textContent += ' ' + formatErrorMessage(error);
								}
								busy = false;
							});
							details.prepend(approve);
						}
					} catch (_) {
						status.textContent = t('The replacement review could not be verified. No replacement is reported.');
						details.append(linkToCore(task.proposal_id));
					}
					const refresh = el('button', 'button', t('Refresh replacement status'));
					refresh.type = 'button';
					refresh.addEventListener('click', async () => {
						if (busy) return;
						busy = true;
						try { await load(); } finally { busy = false; }
					});
					details.append(refresh);
				};
				review.addEventListener('click', async () => {
					if (busy || !canReview()) return;
					busy = true;
					task.review_initiated = true;
					persistConversation();
					review.hidden = true;
					status.textContent = t('Checking exact replacement scope…');
					try {
						const receipt = await postJson(config.restUrl, 'smart-ask/media-replacement-review', batchFields ? batchFields() : { operation: task.operation, article_id: task.article_id, attachment_ids: ids, batch_proof: task.batch_proof });
						if (!validProposalId(receipt?.proposal_id)) throw new Error(t('The replacement review could not be verified.'));
						task.proposal_id = receipt.proposal_id;
						persistConversation();
						if (section.isConnected) await load();
					} catch (error) {
						status.textContent = formatErrorMessage(error) + ' ' + t('Check Core before requesting another replacement review.');
					} finally { busy = false; }
				});
				if (task.proposal_id) void load();
				else if (task.review_initiated) status.textContent = t('The review receipt was not recorded here. Check Core before requesting another replacement review.');
				return (ready) => { batchReady = ready; review.hidden = !canReview(); };
			};
			const renderMediaRecovery = (entry, pointer, linkToCore) => {
				if (!config.coreRestUrl || !Number.isSafeInteger(pointer.attachment_id) || !/^cloud_media_replace_[a-zA-Z0-9_-]{1,80}$/.test(pointer.backup_id || '')) return;
				const check = el('button', 'button', t('Check recovery for this image'));
				check.type = 'button';
				check.dataset.smartAskMediaRecoveryCheck = '';
				const status = el('span');
				status.setAttribute('role', 'status');
				entry.append(' ', check, ' ', status);
				check.addEventListener('click', async () => {
					check.disabled = true;
					try {
						// The operator's check click explicitly initiates one sensitive read, not a restore.
						const read = { ability_id: 'npcink-abilities-toolkit/list-media-backups', input: { attachment_id: pointer.attachment_id, include_rolled_back: false } };
						const grant = await postJson(config.adapterRestUrl, 'read-requests', {
							...read, data_classes: ['media'], bounds: { one_time: true }, purpose: t('Read the recovery status of the selected image only.'),
						});
						if (!validProposalId(grant?.request_id)) throw new Error(t('Original image recovery status is unavailable.'));
						await postJson(config.coreRestUrl, 'read-requests/' + encodeURIComponent(grant.request_id) + '/approve', {});
						const response = await postJson(config.adapterRestUrl, 'run-read-ability', { ...read, read_request_id: grant.request_id });
						const data = planDataFromEnvelope(response);
						const backup = data?.backups?.find(row => row.backup_id === pointer.backup_id);
						const file = data?.current_file;
						if (!backup?.file_exists || backup.status !== 'active' || !backup.temporary_backup?.restorable || !file?.relative_file || file.mime_type !== 'image/webp' || file.relative_file !== backup.after?.relative_file) {
							status.textContent = t('The recorded backup is not available for recovery.');
							return;
						}
						const request = el('button', 'button', t('Request separate restore review'));
						request.type = 'button';
						request.dataset.smartAskMediaRecoveryReview = '';
						request.addEventListener('click', async () => {
							request.disabled = true;
							try {
								const response = await postJson(config.adapterRestUrl, 'proposals', {
									ability_id: 'npcink-abilities-toolkit/restore-media-backup', title: t('Restore original image'),
									input: { ...pointer, expected_current_relative_file: file.relative_file, expected_current_mime_type: file.mime_type, target_conflict_mode: 'fail', dry_run: true, commit: false },
								});
								const id = proposalIdFromResponse(proposalFromPlanResponse(response));
								if (!validProposalId(id)) throw new Error(t('The save request did not return a review reference.'));
								status.replaceChildren(document.createTextNode(t('Restore request submitted. The image is unchanged until approval.') + ' '), linkToCore(id));
							} catch (error) { status.textContent = formatErrorMessage(error); }
						});
						status.replaceChildren(request);
						check.hidden = true;
					} catch (error) { status.textContent = formatErrorMessage(error); }
					finally { check.disabled = false; }
				});
			};
			const renderMediaPreview = (element, body) => {
				const review = body.media_preview_review;
				const started = mediaTask(body.media_preview_task);
				const task = started || mediaTask(review);
				if (!task) return;
				const block = el('section');
				block.dataset.smartAskMediaPreview = '';
				block.append(el('h4', '', t('WebP conversion preview')));
				const note = el('p', 'description', started ? t('Conversion alone does not replace images in WordPress.') : t('Starting sends these image files to Cloud for conversion; it does not replace them.'));
				const list = el('ul');
				list.setAttribute('aria-live', 'polite');
				const labels = {
					queued: t('Queued'), running: t('Processing'), succeeded: t('Preview ready'), failed: t('Conversion failed'), canceled: t('Canceled'),
					not_observed: t('No confirmed task receipt yet'), unavailable: t('Status unavailable'), source_changed: t('Image changed after review'), capacity_limited: t('Cloud capacity limit; task not accepted'),
					source_budget_exceeded: t('Images exceed this site’s preview limit. Choose smaller images; nothing was sent.'),
					result_unavailable: t('Cloud finished, but the preview could not be verified'),
				};
				const rows = task.items.map((item) => {
					const row = el('li', '', '#' + item.attachment_id);
					list.append(row);
					return row;
				});
				const control = el('button', 'button', started ? t('Refresh conversion progress') : t('Start conversion preview'));
				control.type = 'button';
				const fields = (item) => ({ operation: task.operation, article_id: task.article_id, attachment_id: item.attachment_id });
				const cloudBatch = Boolean(task.cloud_batch_scope);
				const batchFields = () => ({
					conversation: conversationId, operation: task.operation, article_id: task.article_id,
					attachment_ids: task.items.map(item => item.attachment_id).join(','), cloud_batch_scope: task.cloud_batch_scope,
				});
				const batchRun = el('p', 'description');
				const batchStates = ({ run_id, items, status }) => {
					if (/^run_[0-9a-f]{32}$/.test(run_id || '')) batchRun.textContent = 'run_id: ' + run_id;
					return Array.isArray(items) && items.length === rows.length ? items : rows.map(() => ({ status }));
				};
				let showReview = () => {};
				const show = (results) => {
					showReview(results.every(({ status, output }) => status === 'succeeded' && output?.format === 'webp'));
					results.forEach(({ status, output }, index) => {
						const source = Number.isSafeInteger(output?.source_filesize_bytes) ? output.source_filesize_bytes.toLocaleString() + ' → ' : '';
						const facts = status === 'succeeded' && output?.format === 'webp' && Number.isSafeInteger(output.filesize_bytes)
							? ' · WebP ' + output.width + ' × ' + output.height + ' · ' + source + output.filesize_bytes.toLocaleString() + ' ' + t('bytes') : '';
						rows[index].textContent = '#' + task.items[index].attachment_id + ' · ' + (labels[status] || labels.unavailable) + facts;
					});
				};
				const unavailable = () => ({ status: 'unavailable' });
				const pending = ({ status }) => ['queued', 'running', 'not_observed'].includes(status);
				let rejected = [];
				const refresh = async (attempts = 1, settled = rejected.slice()) => {
					if (!block.isConnected) return;
					control.disabled = true;
					try {
						for (let count = 0; count < attempts && block.isConnected; count++) {
							const states = cloudBatch
								? batchStates(await getJson(config.restUrl, 'smart-ask/media-batch-preview?' + new URLSearchParams(batchFields())).catch(unavailable))
								: await Promise.all(task.items.map((item, index) => {
								if (settled[index]) return settled[index];
								const query = new URLSearchParams(fields(item));
								return getJson(config.restUrl, 'smart-ask/media-preview?' + query).catch(unavailable);
							}));
							if (!block.isConnected) break;
							show(states);
							if (!states.some(pending) || count + 1 === attempts) break;
							settled = states.map(result => pending(result) ? null : result);
							await sleep(5000);
						}
					} finally { control.disabled = false; }
				};
				let dispatched = Boolean(started);
				control.addEventListener('click', async () => {
					if (control.disabled) return;
					if (dispatched) { await refresh(); return; }
					body.media_preview_task = task;
					persistConversation();
					const saved = storage && readHistory().find(record => record.id === conversationId)?.messages.some(entry => entry.body?.media_preview_task?.operation === task.operation);
					if (!saved) {
						delete body.media_preview_task;
						note.textContent = t('This browser could not save the task reference. No images were sent.');
						return;
					}
					dispatched = true;
					delete body.media_preview_review;
					control.textContent = t('Refresh conversion progress');
					control.disabled = true;
					const states = cloudBatch
						? batchStates(await postJson(config.restUrl, 'smart-ask/media-batch-preview', {
							...batchFields(), fingerprints: review.items.map(item => item.fingerprint), manifest_digest: review.manifest_digest,
						}).catch(unavailable))
						: await Promise.all(review.items.map(item => postJson(config.restUrl, 'smart-ask/media-preview', { ...item, ...fields(item) }).catch(unavailable)));
					if (!block.isConnected) return;
					show(states);
					rejected = states.map(result => ['source_changed', 'capacity_limited'].includes(result.status) ? result : null);
					if (states.some(result => pending(result) || result.status === 'unavailable')) await refresh(5);
					else control.disabled = false;
				});
				block.append(note);
				if (cloudBatch) block.append(batchRun);
				block.append(list, control);
				if (config.adapterRestUrl && config.coreAdminUrl && (task.proposal_id || (config.smartAskMediaReplacementPilot && (cloudBatch || task.batch_proof)))) {
					if (started) body.media_preview_task = task;
					showReview = renderMediaReplacement(block, task, cloudBatch ? batchFields : null);
				}
				element.append(block);
				if (started) window.setTimeout(() => refresh(), 0);
			};
			const evidencePublicLinks = (body) => {
				if (body.answer_basis !== 'evidence' || body.evidence_incomplete || !['complete', 'budget'].includes(body.evidence_stop)
					|| typeof body.answer !== 'string' || !body.answer.trim()) return [];
				const links = new Map();
				for (const row of Array.isArray(body.evidence) ? body.evidence : []) {
					if (row?.source !== 'npcink-abilities-toolkit/get-post' || row.status !== 'ok' || row.data?.link !== true) continue;
					const raw = row.public_link?.url;
					// WP supplies an absolute home_url, optionally with a subdirectory, and one canonical ID parameter.
					const match = typeof raw === 'string' && /^https?:\/\/[^/?#@\\\s]+(\/[^?#\\\s]*)\?(?:p|page_id)=[1-9]\d*$/.exec(raw);
					if (!match || match[0] !== raw || !match[1].endsWith('/') || /%2f|%5c/i.test(match[1])) continue;
					try {
						const pathname = decodeURIComponent(match[1]);
						if (/[\s?#%\\\u0000-\u001f\u007f]/u.test(pathname) || /\/(?:wp-admin|wp-login\.php|wp-json|\.{1,2})(?:\/|$)/i.test(pathname)) continue;
						const url = new URL(raw);
						if (url.origin !== window.location.origin || url.username || url.password || url.hash || links.has(url.href)) continue;
						links.set(url.href, { href: url.href, title: typeof row.public_link.title === 'string' ? row.public_link.title : '' });
					} catch (_) { /* Malformed server-provided targets are not displayed or copied. */ }
				}
				return Array.from(links.values());
			};
			const renderAnswer = (element, body) => {
				element.classList.remove('npcink-toolbox__md-formatted');
				element.style.whiteSpace = body.grounded_evidence || body.answer_basis === 'evidence' ? 'pre-wrap' : '';
				if (body.answer_basis === 'evidence') {
					setMarkdownContent(element, body.answer);
					for (const link of element.querySelectorAll('a')) link.replaceWith(link.textContent);
					const details = el('details');
					const rows = body.evidence || [];
					const summary = rows.some(row => row.status === 'ok') ? t('Read-only observations') : t('No site data verified');
					details.append(el('summary', '', summary + ' · ' + rows.length));
					const shown = new Set();
					for (const [index, row] of rows.entries()) {
						for (const item of body.evidence_incomplete || !['complete', 'budget'].includes(body.evidence_stop) ? [] : (row.local_links || [])) {
							if (!Number.isInteger(item.number) || item.number < 1 || shown.has(item.number)) continue;
							let url;
							try { url = new URL(item.url, window.location.href); } catch { continue; }
							if (url.origin !== window.location.origin || url.username || url.password || url.hash || !url.pathname.endsWith('/wp-admin/post.php') || !/^\?post=[1-9]\d*&action=edit$/.test(url.search)) continue;
							const link = el('a', '', `#${item.number} ${item.title || ''}`);
							link.href = url.href;
							link.target = '_blank';
							link.rel = 'noopener noreferrer';
							element.append(el('br'), link);
							shown.add(item.number);
						}
						details.append(el('p', 'description', [`#${index + 1}`, row.source, row.status, row.coverage, row.observed_at].filter(Boolean).join(' · ')));
						const data = el('pre', '', JSON.stringify({ scope: row.scope, see_read: row.see_read, meaning: row.meaning, data: row.data }, null, 2));
						data.style.whiteSpace = 'pre-wrap';
						data.style.overflowWrap = 'anywhere';
						details.append(data);
					}
					for (const { href, title } of evidencePublicLinks(body)) {
						const link = el('a', '', title || href);
						link.href = href;
						link.target = '_blank';
						link.rel = 'noopener noreferrer';
						element.append(el('br'), link);
					}
					if (body.evidence_stop && body.evidence_stop !== 'complete') {
						details.append(el('p', 'description', t('Evidence collection stopped:') + ' ' + body.evidence_stop));
					}
					element.append(details);
					return;
				}
				const report = reportSnapshot(body.local_report, true);
				if (report) {
					const heading = el('h3');
					heading.textContent = report.title;
					element.replaceChildren(heading);
					if (report.sample_time) element.append(el('p', 'description', report.sample_time));
					for (const part of report.sections) {
						const details = el('details');
						const summary = el('summary');
						summary.textContent = [part.title, part.summary].filter(Boolean).join(' · ');
						const content = el('div');
						details.append(summary, content);
						if (part.answer) {
							if (!renderSmartAskDiagnosticTables(content, part.answer, part.title)) setMarkdownContent(content, part.answer);
						} else content.textContent = part.summary;
						element.append(details);
					}
				} else if (body.grounded_evidence) element.textContent = body.answer;
				else setMarkdownContent(element, body.answer);
				if (body.actionReceipt) {
					const receipt = document.createElement('p');
					receipt.className = 'description';
					receipt.textContent = body.actionReceipt.text;
					if (body.actionReceipt.at) receipt.append(document.createTextNode(' · ' + formatDateTime(body.actionReceipt.at)));
					element.append(receipt);
				}
				renderMediaPreview(element, body);
			};
			const answerRetryKind = (basis) => {
				if (['site_summary', 'upload_limit', 'local_environment'].includes(basis)) return 'recheck';
				return ['local_settings', 'public_content', 'general_guidance', 'clarification'].includes(basis) ? 'retry' : '';
			};
			const iconAction = (label, glyph) => {
				const control = el('button', 'button npcink-toolbox__ask-icon');
				control.type = 'button';
				control.title = label;
				control.setAttribute('aria-label', label);
				const icon = el('span', 'dashicons dashicons-' + glyph);
				icon.setAttribute('aria-hidden', 'true');
				control.append(icon);
				return control;
			};
			const buildAnswerActions = (entry, latest = false, support = '') => {
				const toolbar = el('div', 'npcink-toolbox__ask-answer-actions');
				const status = el('span');
				status.setAttribute('role', 'status');
				const fallback = el('textarea', 'large-text npcink-toolbox__ask-copy-fallback');
				fallback.hidden = true;
				fallback.readOnly = true;
				fallback.rows = 3;
				const copy = (label, glyph, value) => {
					const control = iconAction(label, glyph);
					control.addEventListener('click', async () => {
						try {
							await window.navigator.clipboard.writeText(value);
							fallback.hidden = true;
							fallback.value = '';
							status.textContent = t('Copied');
						} catch (_) {
							fallback.value = value;
							fallback.setAttribute('aria-label', label);
							fallback.hidden = false;
							fallback.focus();
							fallback.select();
							status.textContent = t('Copy failed. Copy the selected text manually.');
						}
					});
					return control;
				};
				if (entry) {
					const report = reportSnapshot(entry.body.local_report);
					const urls = evidencePublicLinks(entry.body).map(({ href }) => href);
					const answer = report ? reportText(report) : entry.body.answer;
					toolbar.append(copy(t('Copy answer'), 'admin-page', urls.length ? answer + '\n\n' + urls.join('\n') : answer));
				}
				if (entry && latest && retryKind) {
					recheckButton = iconAction(retryKind === 'recheck' ? t('Recheck now') : t('Retry answer'), 'update');
					recheckButton.setAttribute('data-toolbox-smart-ask-recheck', '');
					recheckButton.addEventListener('click', () => ask(true));
					toolbar.append(recheckButton);
				}
				if (support) toolbar.append(copy(t('Copy for support'), 'clipboard', support));
				if (entry?.answeredAt) {
					const time = el('time', '', formatDateTime(entry.answeredAt));
					time.dateTime = entry.answeredAt;
					time.title = t('Answer time (site time zone)');
					toolbar.append(time);
				}
				toolbar.append(status, fallback);
				return toolbar;
			};
			const renderLast = (entry, support = '') => {
				const { body } = entry;
				renderAnswer(answerEl, body);
				renderSources(body);
				if (basisEl) {
					basisEl.textContent = basisLabel(body.answer_basis);
					basisEl.hidden = !basisEl.textContent;
				}
				retryKind = answerRetryKind(body.answer_basis);
				recheckButton = null;
				if (answerActions) answerActions.replaceChildren(buildAnswerActions(entry, true, support));
				resultEl.hidden = false;
			};
			const renderMedia = (intent) => {
				if (!mediaPanel || !mediaTemplate) return;
				const oldForm = mediaPanel.querySelector('[data-toolbox-processed-image]');
				if (oldForm) revokeMediaDerivativePreviewUrls(oldForm);
				mediaPanel.replaceChildren();
				if (!intent) return;
				const form = mediaTemplate.content.firstElementChild.cloneNode(true);
				mediaPanel.append(form);
				initProcessedImageTools(form, intent, saveReceipt, (busy) => setBusy(busy, false));
			};
			const renderEarlier = () => {
				if (!past) return;
				past.replaceChildren();
				messages.slice(0, -2).forEach((entry) => {
					const turn = document.createElement(entry.body ? 'div' : 'p');
					turn.className = entry.body ? 'npcink-toolbox__ask-earlier-answer' : 'npcink-toolbox__ask-user-turn';
					if (entry.body) {
						const card = el('div', 'npcink-toolbox__ask-answer-card');
						const answer = el('div', 'npcink-toolbox__markdown');
						renderAnswer(answer, entry.body);
						card.append(answer);
						const label = basisLabel(entry.body.answer_basis);
						if (label) {
							card.append(el('p', 'description', label));
						}
						turn.append(card, buildAnswerActions(entry));
					} else turn.textContent = entry.text;
					past.append(turn);
				});
			};
			const scrollToLatest = () => {
				if (transcript) transcript.scrollTop = originalEl && !originalEl.hidden
					? transcript.scrollTop + originalEl.getBoundingClientRect().top - transcript.getBoundingClientRect().top - 2
					: transcript.scrollHeight;
			};
			let closeHistoryActions;
			const exportConversation = (record) => {
				const lines = record.messages.map((entry) => entry.body ? t('Answer') + '\n' + entry.body.answer : t('Question') + '\n' + entry.text);
				const url = window.URL.createObjectURL(new Blob([record.title, '\n\n', lines.join('\n\n')], { type: 'text/plain;charset=utf-8' }));
				const link = el('a');
				link.href = url;
				link.download = 'smart-ask-' + (record.title.replace(/[^\p{L}\p{N}_-]+/gu, '-').slice(0, 45) || 'conversation') + '.txt';
				document.body.append(link);
				link.click();
				link.remove();
				setTimeout(() => window.URL.revokeObjectURL(url), 1000);
			};
			const renderHistory = (focusId = '') => {
				if (!historyList) return;
				closeHistoryActions?.();
				historyList.replaceChildren();
				history.forEach((record) => {
					const item = el('li', 'npcink-toolbox__ask-history-row');
					const row = el('button', 'npcink-toolbox__ask-history-title');
					row.type = 'button';
					row.title = record.title || t('Conversation');
					const label = el('span', 'npcink-toolbox__ask-history-label');
					label.textContent = row.title;
					row.append(label);
					row.setAttribute('aria-pressed', String(record.id === conversationId));
					row.disabled = inFlight;
					row.addEventListener('click', () => {
						if (inFlight) return;
						if (record.id === conversationId) return closeHistoryActions?.(true);
						if (!confirmDiscardDraft()) return;
						openConversation(record, narrowHistory(), narrowHistory() ? '' : record.id);
					});
					const more = iconAction(t('Conversation actions'), 'ellipsis');
					more.classList.add('npcink-toolbox__ask-history-more');
					more.disabled = inFlight;
					const panel = el('div', 'npcink-toolbox__ask-history-menu');
					const actions = el('div', 'npcink-toolbox__ask-history-menu-actions');
					const editor = el('div', 'npcink-toolbox__ask-history-rename');
					const field = el('input');
					field.type = 'text';
					field.setAttribute('aria-label', t('Conversation title'));
					const action = (label, fn, className = 'button-link', glyph = '') => {
						const control = el('button', className);
						control.type = 'button';
						if (glyph) {
							const icon = el('span', 'dashicons dashicons-' + glyph);
							icon.setAttribute('aria-hidden', 'true');
							control.append(icon, document.createTextNode(label));
						} else control.textContent = label;
						control.addEventListener('click', () => { if (!inFlight) fn(); });
						return control;
					};
					const close = (focus = false) => {
						panel.hidden = editor.hidden = true;
						actions.hidden = false;
						more.setAttribute('aria-expanded', 'false');
						closeHistoryActions = null;
						if (focus) more.focus();
					};
					const placeMenu = () => {
						if (window.innerWidth <= 782 || !window.innerWidth) return;
						const anchor = more.getBoundingClientRect();
						const { width, height } = panel.getBoundingClientRect();
						const below = anchor.bottom + 4;
						const top = below + height <= window.innerHeight - 8 ? below : anchor.top - height - 4;
						panel.style.top = Math.max(8, Math.min(top, window.innerHeight - height - 8)) + 'px';
						panel.style.left = Math.max(8, Math.min(anchor.left, document.documentElement.clientWidth - width - 8)) + 'px';
					};
					const saveTitle = () => {
						if (inFlight) return;
						const next = titleFor(field.value);
						if (!next) {
							field.setCustomValidity(t('Enter a conversation title.'));
							field.reportValidity();
							return;
						}
						storeHistory(readHistory().map((entry) => entry.id === record.id ? { ...entry, title: next } : entry));
						if (record.id === conversationId) conversationTitle = next;
						renderHistory(record.id);
					};
					close();
					more.addEventListener('click', () => {
						if (inFlight) return;
						if (!panel.hidden) return close(true);
						closeHistoryActions?.();
						panel.hidden = false;
						more.setAttribute('aria-expanded', 'true');
						closeHistoryActions = close;
						placeMenu();
					});
					item.addEventListener('keydown', (event) => {
						if (event.key === 'Escape' && !panel.hidden) { event.stopPropagation(); close(true); }
					});
					field.addEventListener('input', () => field.setCustomValidity(''));
					field.addEventListener('keydown', (event) => {
						if (event.key === 'Enter' && !event.isComposing && event.keyCode !== 229) { event.preventDefault(); saveTitle(); }
					});
					actions.append(action(t('Rename conversation'), () => {
						field.value = record.title;
						field.setCustomValidity('');
						actions.hidden = true;
						editor.hidden = false;
						placeMenu();
						field.focus();
						field.select();
					}, 'button-link', 'edit'), action(t('Export conversation'), () => { exportConversation(record); close(true); }, 'button-link', 'download'), action(t('Delete conversation'), () => {
						if (!window.confirm(t('Delete this conversation?'))) return;
						if (record.id === conversationId && !confirmDiscardDraft()) return;
						storeHistory(readHistory().filter((entry) => entry.id !== record.id));
						if (record.id === conversationId) openConversation(null, true);
						else { renderHistory(); newButton?.focus(); }
					}, 'button-link button-link-delete', 'trash'));
					editor.append(field, action(t('Save'), saveTitle, 'button'), action(t('Cancel'), () => close(true), 'button'));
					panel.append(actions, editor);
					item.append(row, more, panel);
					historyList.append(item);
					if (record.id === focusId) more.focus();
				});
				if (historyClear) historyClear.disabled = inFlight || !history.length;
				if (historyNote && !storage) historyNote.textContent = t('History will not be kept after you leave this page.');
			};
			const confirmDiscardDraft = () => !(attachments.length || questionField.value.trim()) || window.confirm(t('Discard the unsent draft?'));
			if (historyList) {
				document.addEventListener('click', (event) => {
					if (!event.target.closest?.('.npcink-toolbox__ask-history-more, .npcink-toolbox__ask-history-menu')) closeHistoryActions?.();
				});
			}
			const openConversation = (record, focus, focusId = '') => {
				if (inFlight) return;
				clearFiles();
				setHistoryOpen(false);
				hadAttachments = record?.request?.hadAttachments === true || (record?.messages || []).some(entry => entry.body?.answer_basis === 'attachment_guidance');
					conversationId = record?.id || '';
				conversationTitle = record?.title || '';
					messages = record?.messages.slice() || [];
					question = record?.request?.question || '';
					details = record?.request?.details || [];
					rounds = record ? (record.request?.rounds || 3) : 0;
					addingDetail = canAddDetail();
				retryKind = '';
				recheckButton = null;
				answerActions?.replaceChildren();
					sourceHint = record?.request?.hint || '';
					questionField.value = '';
					setSubmitLabel(addingDetail ? t('Send detail') : idleLabel);
					resultEl.hidden = true;
					answerEl.textContent = '';
					if (previousEl) previousEl.hidden = true;
					const fromCheck = root.querySelector('[data-toolbox-smart-ask-from-check]');
					if (fromCheck) fromCheck.hidden = true;
					resetSources();
					renderSmartAskSetting(settingsPanel, {}, () => {});
					renderMedia(null);
					clearImageContext();
					setStatus('', '');
					const last = messages.at(-1);
					if (last) renderLast(last);
					renderEarlier();
					updateControls();
					renderHistory(focusId);
					scrollToLatest();
					if (focus) (questionField.hidden ? newAfterLimit : questionField)?.focus();
			};
			const persistConversation = () => {
				if (messages.some(entry => entry.body?.answer_basis === 'evidence')) return;
				const records = readHistory();
				const title = records.find((record) => record.id === conversationId)?.title || conversationTitle || titleFor(question);
				const storedMessages = messages.slice(-16).map((entry) => entry.body
					? { body: snapshot(entry.body), answeredAt: entry.answeredAt }
					: { text: text(entry.text, 4000) });
				storeHistory([{ id: conversationId, title, request: { question, details, rounds, hint: sourceHint, hadAttachments }, messages: storedMessages }, ...records.filter((record) => record.id !== conversationId)]);
			};
			const saveReceipt = (message) => {
				const latest = messages.at(-1)?.body;
				if (!latest) return;
				latest.actionReceipt = { text: text(message, 1400), at: new Date().toISOString() };
				persistConversation();
			};
			const startNew = () => { if (!inFlight && confirmDiscardDraft()) openConversation(null, true); };
			newButton?.addEventListener('click', startNew);
			newAfterLimit?.addEventListener('click', startNew);
			removeImage?.addEventListener('click', () => {
				if (inFlight || rounds || !imageId) return;
				clearImageContext();
				updateControls();
				attach?.focus();
			});
			historyClear?.addEventListener('click', () => {
				if (inFlight || !window.confirm(t('Clear all conversation history in this browser?'))) return;
				storeHistory([]);
				openConversation(null, true);
			});

			const ask = async (recheck, shortcut = '', localOnly = false) => {
				if (inFlight) return;

				if (shortcut && (rounds || imageId || attachments.length || questionField.value.trim())) return;
				const typed = shortcut || String(questionField.value || '').trim();
				if (hadAttachments && !attachments.length) {
					setStatus(t('Add the files again to continue this attachment conversation.'), 'is-warning');
					return;
				}
				if (rounds && (!canContinue() || (recheck && (!retryKind || typed || imageId || attachments.length || hadAttachments)))) return;
				if (!recheck && !typed) {
					setStatus(addingDetail ? t('Enter an additional detail.') : t('Enter a question first.'), 'is-warning');
					return;
				}
				// Local settings resolve standalone questions; keep earlier turns only in the transcript.
				const independent = !recheck && followsLocalSettings();
				const nextQuestion = rounds && !independent ? question : typed;
				const nextDetails = independent ? [] : rounds && !recheck ? followUpDetails(typed) : details;
				const nextHint = independent ? '' : sourceHint;
				if (!withinBudget([nextQuestion, ...nextDetails].join('\n\n'))) {
					setStatus(t('Keep the question and details within 2000 characters.'), 'is-warning');
					return;
				}
				const endpoint = 'smart-ask';
				if (!config.restUrl) {
					setStatus(t('REST URL is missing.'), 'is-error');
					return;
				}

				setBusy(true, true);
				setHistoryOpen(false);
				renderSmartAskSetting(settingsPanel, {}, () => {});
				renderMedia(null);
				setStatus('');
				resultEl.hidden = !rounds;
				if (previousEl) previousEl.hidden = !rounds;

				const request = { controller: new AbortController(), timedOut: false };
				activeRequest = request;
				const timeout = setTimeout(() => {
					request.timedOut = true;
					request.controller.abort();
				}, 90000);
				try {
					const payload = { question: nextQuestion, source_hint: nextHint };
					if (nextDetails.length && !recheck && !localOnly && !imageId && !attachments.length && !hadAttachments) {
						const reference = answerReference(messages.at(-1));
						if (reference) payload.previous_answer = reference;
					}
					if (config.smartAskMediaBatchPilot) {
						if (!conversationId) conversationId = window.crypto?.randomUUID?.() || Date.now().toString(36) + Math.random().toString(36).slice(2);
						payload.conversation_id = conversationId;
					}
					if (localOnly || (recheck && !nextDetails.length && messages.at(-1)?.body?.answer_basis === 'local_environment')) payload.local_only = true;
					if (!recheck) {
						if (imageId) payload.image_context_id = imageId;
						else if (attachments.length) payload.attachment_context = selectAttachments(attachments.map(item => item.content), nextQuestion, typed);
					}
					if (nextDetails.length) payload.details = nextDetails;
					const selection = messages.at(-1)?.body?.evidence_context;
					if (selection && nextDetails.length && !recheck && !imageId && !attachments.length) payload.evidence_context = selection;
					if (recheck) payload.recheck = true;
					const body = await postJson(config.restUrl, endpoint, payload, request.controller.signal);
					if (request.controller.signal.aborted) throw new Error('aborted');
					const runId = String((body && body.run_id) || '');
					const answer = String((body && body.answer) || '');
					if (!answer.trim() || !(body.ok || body.grounded_evidence)) {
						throw Object.assign(new Error(t('Request failed.')), { data: { run_id: runId } });
					}
					const packRunId = String((body && body.pack_run_id) || '');
					const elapsed = body && body.elapsed_ms != null ? String(body.elapsed_ms) + 'ms' : '';
					const entry = { live: !imageId && !attachments.length && !localOnly && (body.answer_basis !== 'site_summary' || Boolean(body.decision_run_id)), body: snapshot(body, undefined, true), answeredAt: new Date().toISOString() };
					const traces = [runId && 'run_id: ' + runId, body.decision_run_id && 'decision_run_id: ' + String(body.decision_run_id), body.diagnostic_code && 'diagnostic_code: ' + String(body.diagnostic_code), packRunId && 'pack_run_id: ' + packRunId, elapsed && 'elapsed_ms: ' + elapsed];
					const support = [t('Question') + ': ' + [nextQuestion, ...nextDetails].join('\n\n'), t('Answer summary') + ':\n' + entry.body.answer, basisLabel(body.answer_basis), ...traces].filter(Boolean).join('\n\n');
					const retried = retryKind === 'retry';
					renderLast(entry, support);
					resultEl.hidden = false;
					renderSmartAskSetting(settingsPanel, body, (busy) => setBusy(busy, false), saveReceipt);
					renderMedia(body.media_review);
					if (previousEl) previousEl.hidden = true;
					question = nextQuestion;
					details = nextDetails;
					sourceHint = nextHint;
					rounds++;
					hadAttachments = attachments.length > 0;
					messages.push({ text: recheck ? (retried ? t('Retry answer') : t('Recheck now')) : typed }, entry);
					addingDetail = canAddDetail();
					if (!conversationId) conversationId = window.crypto?.randomUUID?.() || Date.now().toString(36) + Math.random().toString(36).slice(2);
					persistConversation();
					questionField.value = '';
					renderEarlier();
					updateControls();
					renderHistory();
					scrollToLatest();
					const partialSearch = body.answer_basis === 'article_search_partial';
					const incompleteEvidence = body.answer_basis === 'evidence'
						&& (body.evidence_incomplete === true || body.evidence_stop === 'invalid_answer');
					const clarify = body.answer_basis === 'clarification' || body.answer_basis === 'article_search_clarification';
					let message = clarify ? t('Please add a little more detail.') : t('Suggestion ready (no WordPress write).');
					if (recheck && retryKind === 'recheck') {
						message = body.answer_basis === 'upload_limit'
							? t('The upload limit was read again. This is not a new environment summary.')
							: t('Site information checked again.');
					}
					if (!canContinue()) message = t('This question has reached its limit. Start a new question to continue.');
					if (partialSearch) message = t('Search results are available, but there is no publish preflight result.');
					// The localized fallback answer already explains the failure; keep stop codes in details.
					if (incompleteEvidence) message = body.evidence_stop === 'budget' ? t('Partial answer: some details could not be verified.') : '';
					setStatus(message, partialSearch || incompleteEvidence ? 'is-warning' : (clarify ? 'is-pending' : 'is-ok'));
					statusEl.classList.toggle('screen-reader-text', message === t('Suggestion ready (no WordPress write).'));
				} catch (error) {
					if (request.controller.signal.aborted) {
						setStatus(request.timedOut
							? t('The request took too long. Cloud may still be processing; wait before asking again.')
							: t('Stopped waiting. Cloud may still be processing; wait before asking again.'), 'is-warning');
						return;
					}
					const errorData = error && error.data || {};
					const failedRun = String(errorData.run_id || errorData.diagnostic && errorData.diagnostic.run_id || '');
					const busySlot = isBusySlotError(error);
					const message = formatAskError(error);
					setStatus(message, busySlot ? 'is-warning' : 'is-error');
					if (errorActions && failedRun) {
						const diagnostic = error?.code === 'npcink_toolbox_ask_evidence_unavailable' && typeof errorData.diagnostic_code === 'string'
							&& /^invalid_answer_(payload|non_text|length|link|sensitive|empty|reference)$/.test(errorData.diagnostic_code) ? errorData.diagnostic_code : '';
						const support = [message, 'run_id: ' + failedRun, diagnostic && 'diagnostic_code: ' + diagnostic].filter(Boolean).join('\n\n');
						errorActions.replaceChildren(buildAnswerActions(null, false, support));
						errorActions.hidden = false;
					}
				} finally {
					clearTimeout(timeout);
					activeRequest = null;
					setBusy(false);
				}
			};
			if (attach && files && fileList && fileNote) {
				attach.addEventListener('click', () => {
					if (!inFlight && !attach.hidden) files.click();
				});
				files.addEventListener('change', async () => {
					const selected = Array.from(files.files || []);
					files.value = '';
					if (inFlight || attach.hidden || !selected.length) return;
					if (attachments.length + selected.length > 5) {
						setStatus(t('Add up to five attachments per message.'), 'is-warning');
						return;
					}
					setBusy(true, false);
					setStatus(t('Reading attachments…'), 'is-pending');
					const failed = [];
					try {
						const base = new URL(attach.dataset.toolboxSmartAskAttach, window.location.href);
						const [reader, selector] = await Promise.all([import(new URL('reader.mjs', base).href), import(new URL('select.mjs', base).href)]);
						selectAttachments = selector.selectAttachments;
						for (const file of selected) {
							try {
								const content = await reader.readAttachment(file);
								const preview = ['png', 'jpg', 'jpeg', 'webp'].includes(content.kind) ? window.URL.createObjectURL(file) : '';
								attachments.push({ name: file.name, content, preview });
							} catch (error) {
								const reason = {
									'pdf-password': t('This PDF is password protected.'),
									'pdf-no-text': t('This PDF has no selectable text.'),
									'legacy-word': t('Save this Word document as DOCX first.'),
									'format': t('This file type is not supported.'),
									'large': t('This attachment exceeds the size limit.'),
									'text-large': t('This attachment exceeds the size limit.'),
									'image-large': t('This screenshot is too large. Crop it and try again.'),
									'timeout': t('Reading this attachment took too long.'),
								};
								failed.push(file.name + ': ' + (Object.hasOwn(reason, error?.message) ? reason[error.message] : t('Could not extract text from this attachment.')));
							}
						}
						setStatus(failed.join('\n'), failed.length ? 'is-warning' : '');
					} catch (_) {
						setStatus(t('The attachment reader could not load.'), 'is-error');
					} finally {
						setBusy(false);
						updateControls();
						questionField.focus();
					}
				});
				renderFiles();
			}
			button.addEventListener('click', () => ask(false));
			settingsShortcut?.addEventListener('click', () => ask(false, settingsShortcut.getAttribute('data-toolbox-smart-ask-settings-shortcut')));
			localShortcuts.forEach(shortcut => shortcut.addEventListener('click', () => ask(false, shortcut.getAttribute('data-toolbox-smart-ask-local-shortcut'), true)));
			renderHistory();
			updateControls();
			if (inputRow && window.ResizeObserver) {
				let lastWidth;
				new window.ResizeObserver(([entry]) => {
					const width = entry.contentRect.width;
					if (width === lastWidth) return;
					lastWidth = width;
					resizeComposer();
				}).observe(inputRow);
			} else {
				window.addEventListener?.('resize', resizeComposer);
			}

			const adminContent = root.closest?.('#wpbody-content');
			if (adminContent) {
				let availableHeight;
				const fitWorkspace = () => {
					if (!root.getClientRects().length) return;
					// Include notices above the panel and preserve WordPress's footer clearance.
					const top = root.getBoundingClientRect().top + window.scrollY;
					const footerSpace = parseFloat(window.getComputedStyle(adminContent).paddingBottom) || 0;
					const height = Math.floor(window.innerHeight - top - footerSpace);
					if (height === availableHeight) return;
					availableHeight = height;
					root.style.setProperty('--npcink-ask-height', height >= 360 ? height + 'px' : 'auto');
				};
				window.addEventListener('resize', fitWorkspace);
				if (window.ResizeObserver) new window.ResizeObserver(fitWorkspace).observe(adminContent);
				fitWorkspace();
			}
		});
	}

	function initSiteCheckTabs() {
		document.querySelectorAll('[data-toolbox-site-check-tabs]').forEach((workspace) => {
			workspace.addEventListener('click', (event) => {
				if (!(event.target instanceof Element)) {
					return;
				}

				const button = event.target.closest('[data-toolbox-site-check-target]');
				if (!button || !workspace.contains(button)) {
					return;
				}

				activateSiteCheckTab(button.getAttribute('data-toolbox-site-check-target'), true);
			});
		});
	}

	function setContextField(form, key, value) {
		const option = config.contextOption || 'npcink_toolbox_content_context';
		const fieldName = option + '[' + key + ']';
		let field = null;
		form.querySelectorAll('[name]').forEach((candidate) => {
			if (!field && candidate.getAttribute('name') === fieldName) {
				field = candidate;
			}
		});
		if (!field) {
			return;
		}

		if (field instanceof HTMLInputElement && field.type === 'checkbox') {
			field.checked = Boolean(value);
			return;
		}

		field.value = Array.isArray(value) ? value.join('\n') : (value || '');
	}

	function setProposalFields(form, fields) {
		const option = config.contextOption || 'npcink_toolbox_content_context';
		const fieldName = option + '[proposal_allowed_fields][]';
		const allowed = Array.isArray(fields) ? fields : [];

		form.querySelectorAll('[name]').forEach((field) => {
			if (field instanceof HTMLInputElement && field.type === 'checkbox') {
				if (field.getAttribute('name') === fieldName) {
					field.checked = allowed.includes(field.value);
				}
			}
		});
	}

	function applyContextDraft(form, draft) {
		if (!draft) {
			return;
		}

		Object.keys(draft).forEach((key) => {
			if (key === 'proposal_allowed_fields') {
				setProposalFields(form, draft[key]);
				return;
			}

			setContextField(form, key, draft[key]);
		});
		form.setAttribute('data-dirty', '1');

		form.querySelectorAll('.npcink-toolbox__disclosure').forEach((details) => {
			if (details instanceof HTMLDetailsElement) {
				details.open = true;
			}
		});
	}

	function contextFormHasContent(form) {
		return Array.from(form.querySelectorAll('textarea')).some((field) => String(field.value || '').trim() !== '')
			|| Array.from(form.querySelectorAll('input[type="checkbox"]')).some((field) => field.checked);
	}

	function clearContextForm(form) {
		if (!window.confirm(t('Clear all site profile fields? This cannot be undone.'))) {
			return;
		}

		form.querySelectorAll('textarea').forEach((field) => {
			field.value = '';
		});

		form.querySelectorAll('input[type="checkbox"]').forEach((field) => {
			field.checked = false;
		});
		form.setAttribute('data-dirty', '1');
	}

	function initContextDrafts() {
		window.addEventListener('beforeunload', (event) => {
			if (!document.querySelector('[data-toolbox-context-form][data-dirty="1"]')) {
				return;
			}
			event.preventDefault();
			event.returnValue = '';
		});
		document.querySelectorAll('[data-toolbox-context-form]').forEach((form) => {
			form.addEventListener('input', () => form.setAttribute('data-dirty', '1'));
			form.addEventListener('change', () => form.setAttribute('data-dirty', '1'));
			form.addEventListener('submit', () => form.removeAttribute('data-dirty'));
			form.addEventListener('click', (event) => {
				if (!(event.target instanceof Element)) {
					return;
				}

				const draftButton = event.target.closest('[data-toolbox-context-draft]');
				if (draftButton && form.contains(draftButton)) {
					const draftKey = draftButton.getAttribute('data-toolbox-context-draft');
					if (contextFormHasContent(form) && !window.confirm(t('Fill the form with this template? Your current field values will be replaced.'))) {
						return;
					}
					applyContextDraft(form, config.contextDrafts && config.contextDrafts[draftKey]);
					return;
				}

				const clearButton = event.target.closest('[data-toolbox-context-clear]');
				if (clearButton && form.contains(clearButton)) {
					clearContextForm(form);
				}
			});
		});
	}

	function renderSelectedMedia(form, attachment) {
		const preview = form.querySelector('[data-toolbox-media-preview]');
		const name = form.querySelector('[data-toolbox-media-name]');
		const idField = form.querySelector('[data-toolbox-media-attachment]');
		const repairButton = form.querySelector('[data-toolbox-submit-reference-repair]');
		const settingsRepairButton = form.querySelector('[data-toolbox-submit-settings-repair]');
		if (idField instanceof HTMLInputElement && attachment && attachment.id) {
			idField.value = String(attachment.id);
		}
		if (repairButton instanceof HTMLButtonElement) {
			repairButton.disabled = mediaAttachmentId(form) <= 0;
		}
		if (settingsRepairButton instanceof HTMLButtonElement) {
			settingsRepairButton.disabled = mediaAttachmentId(form) <= 0;
		}
		if (name) {
			name.textContent = attachment && attachment.filename ? attachment.filename : 'Selected attachment #' + (attachment && attachment.id ? attachment.id : '');
		}
		if (!preview) {
			return;
		}
		clearNode(preview);
		const url = attachment && attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment && attachment.url;
		if (url) {
			const image = el('img', 'npcink-toolbox__media-thumb');
			image.src = url;
			image.alt = attachment && attachment.alt ? attachment.alt : '';
			preview.appendChild(image);
			return;
		}
		preview.appendChild(el('span', '', 'Attachment selected'));
	}

	function watermarkTemplateEditorField(editor, key) {
		return editor.querySelector('[data-template-field="' + key + '"]');
	}

	function activeWatermarkTemplateEditors(library) {
		return Array.from(library.querySelectorAll('[data-toolbox-watermark-template-editor]'))
			.filter((editor) => editor.getAttribute('data-pending-delete') !== '1');
	}

	function watermarkAttachmentPreviewUrl(attachment, preferredSizes) {
		const sizes = attachment && attachment.sizes && typeof attachment.sizes === 'object' ? attachment.sizes : {};
		for (let index = 0; index < preferredSizes.length; index += 1) {
			const candidate = sizes[preferredSizes[index]];
			if (candidate && candidate.url) {
				return String(candidate.url);
			}
		}
		return attachment && attachment.url ? String(attachment.url) : '';
	}

	function markWatermarkLibraryDirty(library) {
		library.setAttribute('data-dirty', '1');
		const saveBar = library.querySelector('.npcink-toolbox__watermark-save-bar');
		if (saveBar) {
			saveBar.hidden = false;
		}
		const status = library.querySelector('[data-toolbox-watermark-save-status]');
		const discard = library.querySelector('[data-toolbox-watermark-discard]');
		if (status) {
			status.textContent = t('Unsaved changes');
		}
		if (discard instanceof HTMLButtonElement) {
			discard.hidden = false;
		}
	}

	function updateWatermarkLibraryLimits(library) {
		const count = activeWatermarkTemplateEditors(library).length;
		const max = Math.max(1, parseInt(library.getAttribute('data-max-templates') || '20', 10) || 20);
		const countLabel = library.querySelector('[data-toolbox-watermark-template-count]');
		if (countLabel) {
			countLabel.textContent = String(count) + '/' + String(max) + ' ' + t('custom templates');
		}
		library.querySelectorAll('[data-toolbox-add-watermark-template], [data-toolbox-copy-watermark-template]').forEach((button) => {
			if (button instanceof HTMLButtonElement) {
				button.disabled = count >= max;
			}
		});
		return count < max;
	}

	function updateWatermarkTemplateWarnings(library) {
		const editors = activeWatermarkTemplateEditors(library);
		const nameCounts = new Map();
		editors.forEach((editor) => {
			const label = watermarkTemplateEditorField(editor, 'label');
			const normalized = label instanceof HTMLInputElement ? label.value.trim().toLocaleLowerCase() : '';
			if (normalized) {
				nameCounts.set(normalized, (nameCounts.get(normalized) || 0) + 1);
			}
		});
		editors.forEach((editor) => {
			const label = watermarkTemplateEditorField(editor, 'label');
			const normalized = label instanceof HTMLInputElement ? label.value.trim().toLocaleLowerCase() : '';
			const nameWarning = editor.querySelector('[data-template-name-warning]');
			if (nameWarning) {
				nameWarning.hidden = !normalized || (nameCounts.get(normalized) || 0) < 2;
			}
			const type = watermarkTemplateEditorField(editor, 'type');
			const attachment = watermarkTemplateEditorField(editor, 'attachment_id');
			const logoWarning = editor.querySelector('[data-template-logo-warning]');
			if (logoWarning) {
				logoWarning.hidden = !(type instanceof HTMLSelectElement && type.value === 'image') || (attachment instanceof HTMLInputElement && parseInt(attachment.value || '0', 10) > 0 && Boolean(editor.dataset.logoUrl));
			}
		});
	}

	function watermarkTemplateEditorDefinition(editor) {
		const value = (key, fallback) => {
			const field = watermarkTemplateEditorField(editor, key);
			return field instanceof HTMLInputElement || field instanceof HTMLSelectElement ? field.value : fallback;
		};
		const type = value('type', 'text') === 'image' ? 'image' : 'text';
		const watermark = {
			type,
			position: value('position', 'bottom_right'),
			opacity: Math.max(0, Math.min(100, Number(value('opacity', 80)))) / 100,
			margin_px: Math.max(0, Math.min(1000, Number(value('margin', 24)))),
		};
		const definition = { watermark };
		if (type === 'text') {
			watermark.text = String(value('text', 'AI')).trim().slice(0, 64) || 'AI';
			watermark.font_size = Math.max(8, Math.min(256, Number(value('font_size', 48))));
			watermark.color = value('color', '#FFFFFF');
			watermark.background = hexColorToRgba(value('background_color', '#000000'), Math.max(0, Math.min(100, Number(value('background_opacity', 35)))) / 100);
		} else {
			watermark.scale_percent = Math.max(1, Math.min(100, Number(value('scale', 20))));
			const attachmentId = parseInt(value('attachment_id', '0'), 10) || 0;
			if (attachmentId > 0) {
				definition.watermark_attachment_id = attachmentId;
			}
		}
		return definition;
	}

	function reindexWatermarkTemplateEditors(library) {
		activeWatermarkTemplateEditors(library).forEach((editor, index) => {
			editor.querySelectorAll('[name]').forEach((field) => {
				field.disabled = false;
				field.name = String(field.name || '').replace(/\[custom_templates\]\[\d+\]/, '[custom_templates][' + index + ']');
			});
		});
	}

	function syncWatermarkLibraryDefaultOptions(library) {
		const select = library.querySelector('[data-toolbox-watermark-library-default]');
		if (!(select instanceof HTMLSelectElement)) {
			return;
		}
		const selected = select.value;
		select.querySelectorAll('[data-user-watermark-option]').forEach((option) => option.remove());
		activeWatermarkTemplateEditors(library).forEach((editor) => {
			const idField = watermarkTemplateEditorField(editor, 'id');
			const labelField = watermarkTemplateEditorField(editor, 'label');
			if (!(idField instanceof HTMLInputElement) || !(labelField instanceof HTMLInputElement)) {
				return;
			}
			const option = el('option');
			option.value = idField.value;
			option.textContent = labelField.value.trim() || t('New template');
			option.setAttribute('data-user-watermark-option', '1');
			const definition = watermarkTemplateEditorDefinition(editor);
			option.setAttribute('data-watermark-definition', JSON.stringify(definition));
			if (editor.dataset.logoUrl) {
				option.setAttribute('data-watermark-logo-url', editor.dataset.logoUrl);
			}
			if (definition.watermark.type === 'image' && !definition.watermark_attachment_id) {
				option.disabled = true;
				option.setAttribute('data-watermark-logo-missing', '1');
			}
			select.appendChild(option);
		});
		select.value = Array.from(select.options).some((option) => option.value === selected && !option.disabled) ? selected : 'toolbox_default';
	}

	function renderWatermarkLibraryDefinition(library, definition, label, logoUrl) {
		const effect = library.querySelector('[data-toolbox-watermark-library-effect]');
		const previewName = library.querySelector('[data-toolbox-watermark-preview-name]');
		if (effect) {
			if (definition && definition.watermark) {
				renderWatermarkEffect(effect, definition.watermark, String(logoUrl || ''));
			} else {
				clearNode(effect);
			}
		}
		if (previewName) {
			previewName.textContent = String(label || '').trim() || t('No watermark effect');
		}
	}

	function renderWatermarkLibraryOption(library, option) {
		if (!(option instanceof HTMLOptionElement)) {
			return;
		}
		let definition = null;
		try {
			definition = JSON.parse(String(option.getAttribute('data-watermark-definition') || ''));
		} catch (error) {}
		renderWatermarkLibraryDefinition(library, definition, option.textContent, option.getAttribute('data-watermark-logo-url'));
	}

	function syncWatermarkTemplateEditor(library, editor, preview) {
		const typeField = watermarkTemplateEditorField(editor, 'type');
		const labelField = watermarkTemplateEditorField(editor, 'label');
		const type = typeField instanceof HTMLSelectElement ? typeField.value : 'text';
		const textFields = editor.querySelector('[data-template-text-fields]');
		const logoFields = editor.querySelector('[data-template-logo-fields]');
		if (textFields) {
			textFields.hidden = type !== 'text';
		}
		if (logoFields) {
			logoFields.hidden = type !== 'image';
		}
		const name = editor.querySelector('[data-toolbox-watermark-template-name]');
		const typeLabel = editor.querySelector('[data-toolbox-watermark-template-type-label]');
		if (name) {
			name.textContent = labelField instanceof HTMLInputElement && labelField.value.trim() ? labelField.value.trim() : t('New template');
		}
		if (typeLabel) {
			typeLabel.textContent = type === 'image' ? t('Logo watermark') : t('Text watermark');
		}
		editor.querySelectorAll('input[type="range"]').forEach((range) => {
			const output = range.parentElement ? range.parentElement.querySelector('output') : null;
			if (output) {
				output.textContent = String(range.value || '0') + '%';
			}
		});
		if (preview) {
			renderWatermarkLibraryDefinition(
				library,
				watermarkTemplateEditorDefinition(editor),
				labelField instanceof HTMLInputElement && labelField.value.trim() ? labelField.value.trim() : t('New template'),
				editor.dataset.logoUrl
			);
		}
		syncWatermarkLibraryDefaultOptions(library);
		updateWatermarkTemplateWarnings(library);
		updateWatermarkLibraryLimits(library);
	}

	function applyWatermarkDefinitionToEditor(editor, definition, label) {
		const watermark = definition && definition.watermark && typeof definition.watermark === 'object' ? definition.watermark : {};
		const set = (key, value) => {
			const field = watermarkTemplateEditorField(editor, key);
			if (field instanceof HTMLInputElement || field instanceof HTMLSelectElement) {
				field.value = String(value ?? '');
			}
		};
		set('label', label || t('New template'));
		set('type', watermark.type === 'image' ? 'image' : 'text');
		set('text', watermark.text || 'AI');
		set('position', watermark.position || 'bottom_right');
		set('opacity', Math.round(Number(watermark.opacity ?? 0.8) * 100));
		set('margin', watermark.margin_px ?? 24);
		set('font_size', watermark.font_size ?? 48);
		set('color', watermark.color || '#FFFFFF');
		set('scale', watermark.scale_percent ?? 20);
		set('attachment_id', definition.watermark_attachment_id || 0);
		const background = String(watermark.background || 'rgba(0,0,0,0.35)');
		const rgba = background.match(/^rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)(?:\s*,\s*([\d.]+))?/i);
		if (rgba) {
			set('background_color', '#' + [rgba[1], rgba[2], rgba[3]].map((part) => Math.max(0, Math.min(255, Number(part))).toString(16).padStart(2, '0')).join(''));
			set('background_opacity', Math.round(Number(rgba[4] ?? 1) * 100));
		}
	}

	function appendWatermarkTemplateEditor(library, definition, label) {
		if (!updateWatermarkLibraryLimits(library)) {
			return null;
		}
		const prototype = library.querySelector('[data-toolbox-watermark-template-prototype]');
		const list = library.querySelector('[data-toolbox-custom-watermark-template-list]');
		if (!(prototype instanceof HTMLTemplateElement) || !list) {
			return null;
		}
		const fragment = prototype.content.cloneNode(true);
		const editor = fragment.querySelector('[data-toolbox-watermark-template-editor]');
		if (!(editor instanceof HTMLDetailsElement)) {
			return null;
		}
		const idField = watermarkTemplateEditorField(editor, 'id');
		if (idField instanceof HTMLInputElement) {
			idField.value = 'user_' + Date.now().toString(36) + Math.random().toString(36).slice(2, 7);
		}
		applyWatermarkDefinitionToEditor(editor, definition || { watermark: { type: 'text' } }, label || t('New template'));
		list.appendChild(fragment);
		activeWatermarkTemplateEditors(library).forEach((item) => {
			item.open = item === editor;
		});
		const empty = library.querySelector('[data-toolbox-watermark-template-empty]');
		if (empty) {
			empty.hidden = true;
		}
		reindexWatermarkTemplateEditors(library);
		syncWatermarkTemplateEditor(library, editor, true);
		markWatermarkLibraryDirty(library);
		return editor;
	}

	function initWatermarkTemplateLibrary() {
		document.querySelectorAll('[data-toolbox-watermark-library]').forEach((library) => {
			const saveBar = library.querySelector('.npcink-toolbox__watermark-save-bar');
			if (saveBar) {
				saveBar.hidden = true;
			}
			reindexWatermarkTemplateEditors(library);
			syncWatermarkLibraryDefaultOptions(library);
			activeWatermarkTemplateEditors(library).forEach((editor) => syncWatermarkTemplateEditor(library, editor, false));
			updateWatermarkTemplateWarnings(library);
			updateWatermarkLibraryLimits(library);
			const initialDefault = library.querySelector('[data-toolbox-watermark-library-default]');
			if (initialDefault instanceof HTMLSelectElement) {
				renderWatermarkLibraryOption(library, initialDefault.options[initialDefault.selectedIndex]);
			}
			library.addEventListener('toggle', (event) => {
				const editor = event.target;
				if (!(editor instanceof HTMLDetailsElement) || !editor.matches('[data-toolbox-watermark-template-editor]') || !editor.open) {
					return;
				}
				activeWatermarkTemplateEditors(library).forEach((sibling) => {
					if (sibling !== editor) {
						sibling.open = false;
					}
				});
				syncWatermarkTemplateEditor(library, editor, true);
			}, true);
			library.addEventListener('input', (event) => {
				const editor = event.target instanceof Element ? event.target.closest('[data-toolbox-watermark-template-editor]') : null;
				if (editor) {
					syncWatermarkTemplateEditor(library, editor, true);
					markWatermarkLibraryDirty(library);
				}
			});
			library.addEventListener('change', (event) => {
				const editor = event.target instanceof Element ? event.target.closest('[data-toolbox-watermark-template-editor]') : null;
				if (editor) {
					syncWatermarkTemplateEditor(library, editor, true);
					markWatermarkLibraryDirty(library);
					return;
				}
				const select = event.target;
				if (select instanceof HTMLSelectElement && select.matches('[data-toolbox-watermark-library-default]')) {
					renderWatermarkLibraryOption(library, select.options[select.selectedIndex]);
					markWatermarkLibraryDirty(library);
				}
			});
			library.addEventListener('click', (event) => {
				if (!(event.target instanceof Element)) {
					return;
				}
				const addButton = event.target.closest('[data-toolbox-add-watermark-template]');
				if (addButton) {
					appendWatermarkTemplateEditor(library, null, t('New template'));
					return;
				}
				const copyButton = event.target.closest('[data-toolbox-copy-watermark-template]');
				if (copyButton) {
					let definition = { watermark: { type: 'text' } };
					try {
						definition = JSON.parse(String(copyButton.getAttribute('data-template-definition') || ''));
					} catch (error) {}
					appendWatermarkTemplateEditor(library, definition, t('Copy of %s').replace('%s', String(copyButton.getAttribute('data-template-label') || '')));
					return;
				}
				const presetPreviewButton = event.target.closest('[data-toolbox-preview-watermark-template]');
				if (presetPreviewButton) {
					let definition = null;
					try {
						definition = JSON.parse(String(presetPreviewButton.getAttribute('data-template-definition') || ''));
					} catch (error) {}
					renderWatermarkLibraryDefinition(library, definition, presetPreviewButton.getAttribute('data-template-label'), presetPreviewButton.getAttribute('data-template-logo-url'));
					return;
				}
				const deleteButton = event.target.closest('[data-toolbox-delete-watermark-template]');
				if (deleteButton) {
					const editor = deleteButton.closest('[data-toolbox-watermark-template-editor]');
					if (!editor) {
						return;
					}
					const label = watermarkTemplateEditorField(editor, 'label');
					const id = watermarkTemplateEditorField(editor, 'id');
					const defaultSelect = library.querySelector('[data-toolbox-watermark-library-default]');
					library.__npcinkDeletedDefaultTemplate = defaultSelect instanceof HTMLSelectElement && id instanceof HTMLInputElement && defaultSelect.value === id.value ? id.value : '';
					editor.setAttribute('data-pending-delete', '1');
					editor.hidden = true;
					editor.querySelectorAll('[name]').forEach((field) => { field.disabled = true; });
					library.__npcinkDeletedWatermarkEditor = editor;
					reindexWatermarkTemplateEditors(library);
					syncWatermarkLibraryDefaultOptions(library);
					const empty = library.querySelector('[data-toolbox-watermark-template-empty]');
					if (empty) {
						empty.hidden = activeWatermarkTemplateEditors(library).length > 0;
					}
					const undo = library.querySelector('[data-toolbox-watermark-undo]');
					if (undo) {
						const message = undo.querySelector('span');
						if (message) {
							message.textContent = t('Template removed. Save to apply: %s').replace('%s', label instanceof HTMLInputElement ? label.value : '');
						}
						undo.hidden = false;
					}
					updateWatermarkTemplateWarnings(library);
					updateWatermarkLibraryLimits(library);
					markWatermarkLibraryDirty(library);
					return;
				}
				const undoDelete = event.target.closest('[data-toolbox-watermark-undo-delete]');
				if (undoDelete) {
					const editor = library.__npcinkDeletedWatermarkEditor;
					if (editor instanceof HTMLDetailsElement) {
						editor.removeAttribute('data-pending-delete');
						editor.hidden = false;
						editor.open = true;
						reindexWatermarkTemplateEditors(library);
						syncWatermarkTemplateEditor(library, editor, true);
						const empty = library.querySelector('[data-toolbox-watermark-template-empty]');
						if (empty) {
							empty.hidden = true;
						}
						const defaultSelect = library.querySelector('[data-toolbox-watermark-library-default]');
						if (defaultSelect instanceof HTMLSelectElement && library.__npcinkDeletedDefaultTemplate) {
							defaultSelect.value = library.__npcinkDeletedDefaultTemplate;
							renderWatermarkLibraryOption(library, defaultSelect.options[defaultSelect.selectedIndex]);
						}
					}
					const undo = library.querySelector('[data-toolbox-watermark-undo]');
					if (undo) {
						undo.hidden = true;
					}
					library.__npcinkDeletedWatermarkEditor = null;
					library.__npcinkDeletedDefaultTemplate = '';
					markWatermarkLibraryDirty(library);
					return;
				}
				const discardButton = event.target.closest('[data-toolbox-watermark-discard]');
				if (discardButton) {
					library.removeAttribute('data-dirty');
					window.location.reload();
					return;
				}
				const logoButton = event.target.closest('[data-toolbox-select-template-logo]');
				if (logoButton) {
					const editor = logoButton.closest('[data-toolbox-watermark-template-editor]');
					if (!editor || !window.wp || !window.wp.media) {
						return;
					}
					const frame = window.wp.media({ title: t('Select logo'), button: { text: t('Use logo') }, library: { type: 'image' }, multiple: false });
					frame.on('select', () => {
						const attachment = frame.state().get('selection').first()?.toJSON();
						const idField = watermarkTemplateEditorField(editor, 'attachment_id');
						if (idField instanceof HTMLInputElement && attachment) {
							idField.value = String(attachment.id || 0);
							editor.dataset.logoUrl = watermarkAttachmentPreviewUrl(attachment, ['medium', 'thumbnail']);
							const name = editor.querySelector('[data-template-logo-name]');
							if (name) {
								name.textContent = String(attachment.filename || ('#' + attachment.id));
							}
							syncWatermarkTemplateEditor(library, editor, true);
							markWatermarkLibraryDirty(library);
						}
					});
					frame.open();
					return;
				}
				const previewButton = event.target.closest('[data-toolbox-watermark-preview-image]');
				if (previewButton && window.wp && window.wp.media) {
					const frame = window.wp.media({ title: t('Choose preview image'), button: { text: t('Use image') }, library: { type: 'image' }, multiple: false });
					frame.on('select', () => {
						const attachment = frame.state().get('selection').first()?.toJSON();
						const image = library.querySelector('[data-toolbox-watermark-preview-image-element]');
						if (image instanceof HTMLImageElement && attachment) {
							image.src = watermarkAttachmentPreviewUrl(attachment, ['medium_large', 'large', 'medium']);
							image.hidden = !image.src;
						}
					});
					frame.open();
				}
			});
			library.addEventListener('submit', () => {
				reindexWatermarkTemplateEditors(library);
				library.removeAttribute('data-dirty');
				syncSettingsFormReturnUrl(library);
			});
		});
		window.addEventListener('beforeunload', (event) => {
			if (!document.querySelector('[data-toolbox-watermark-library][data-dirty="1"]')) {
				return;
			}
			event.preventDefault();
			event.returnValue = '';
		});
	}

	function initMediaDerivativeControls() {
		window.addEventListener('beforeunload', (event) => {
			if (!document.querySelector('[data-toolbox-media-batch-running="1"]')) {
				return;
			}
			event.preventDefault();
			event.returnValue = '';
		});
		document.querySelectorAll('[data-toolbox-media-derivative]').forEach((form) => {
			let lightbox = form.querySelector('[data-toolbox-image-lightbox]');
			if (!lightbox) {
				lightbox = document.createElement('div');
				lightbox.className = 'npcink-toolbox__image-lightbox';
				lightbox.setAttribute('data-toolbox-image-lightbox', '');
				lightbox.hidden = true;
				lightbox.innerHTML = '<button type="button" class="npcink-toolbox__image-lightbox-close" data-toolbox-close-image-lightbox aria-label="' + t('Close large image') + '">×</button><img alt="" data-toolbox-lightbox-image />';
				form.appendChild(lightbox);
			}
			const idField = form.querySelector('[data-toolbox-media-attachment]');
			const repairButton = form.querySelector('[data-toolbox-submit-reference-repair]');
			const settingsRepairButton = form.querySelector('[data-toolbox-submit-settings-repair]');
			prefillSelectedAttachmentIds(form);
			syncMediaBatchFixedFlow(form);
			const scopeField = form.querySelector('[name="batch_scope_preset"]');
			const customDates = form.querySelector('[data-toolbox-custom-media-dates]');
			const syncCustomDates = () => {
				if (customDates) customDates.hidden = !(scopeField instanceof HTMLSelectElement && scopeField.value === 'custom');
			};
			syncCustomDates();
			if (scopeField instanceof HTMLSelectElement) scopeField.addEventListener('change', syncCustomDates);
			if (form.querySelector('[data-toolbox-media-batch-history]') && config.restUrl) {
				getJson(config.restUrl, 'media-optimization-batches/current').then((batch) => {
					form.__npcinkMediaOptimizationBatch = batch;
					renderMediaOptimizationHistory(form, batch);
					const start = form.querySelector('[data-toolbox-submit-media-batch-proposals]');
					if (start instanceof HTMLButtonElement && ['running', 'paused'].includes(String(batch.status || ''))) {
						start.hidden = false;
						start.disabled = false;
						start.textContent = t('Continue optimization');
					}
				}).catch(() => {});
			}
			form.querySelectorAll('[name="batch_resize_mode"]').forEach((field) => {
				field.addEventListener('change', () => {
					if (!form.__npcinkMediaOptimizationBatch) return;
					buildMediaDerivativeBatchPlan(form).catch((error) => renderTextResult(form, formatErrorMessage(error), 'error'));
				});
			});
			['batch_recipe', 'batch_scope_preset'].forEach((name) => {
				const field = form.querySelector('[name="' + name + '"]');
				if (field instanceof HTMLSelectElement) {
					field.addEventListener('change', () => syncMediaBatchFixedFlow(form));
				}
			});
			if (idField instanceof HTMLInputElement) {
				idField.addEventListener('input', () => {
					if (repairButton instanceof HTMLButtonElement) {
						repairButton.disabled = mediaAttachmentId(form) <= 0;
					}
					if (settingsRepairButton instanceof HTMLButtonElement) {
						settingsRepairButton.disabled = mediaAttachmentId(form) <= 0;
					}
				});
			}
			const selectedIdsField = form.querySelector('[data-toolbox-selected-attachment-ids]');
			if (selectedIdsField instanceof HTMLInputElement) {
				selectedIdsField.addEventListener('input', () => prefillSelectedAttachmentIds(form));
			}
			form.addEventListener('click', (event) => {
				const viewImageButton = event.target.closest('[data-toolbox-view-image]');
				if (viewImageButton && form.contains(viewImageButton)) {
					event.preventDefault();
					const card = viewImageButton.closest('.npcink-toolbox__single-image-card');
					const source = card && card.querySelector('img');
					const target = lightbox.querySelector('[data-toolbox-lightbox-image]');
					if (source && target && source.src) {
						target.src = source.src;
						target.alt = source.alt || '';
						lightbox.hidden = false;
					}
					return;
				}
				if (event.target.closest('[data-toolbox-close-image-lightbox]') || event.target === lightbox) {
					lightbox.hidden = true;
				}
				if (!(event.target instanceof Element)) {
					return;
				}

				const selectButton = event.target.closest('[data-toolbox-select-media]');
				if (selectButton && form.contains(selectButton)) {
					event.preventDefault();
					if (!window.wp || !window.wp.media) {
						renderTextResult(form, t('WordPress media picker is unavailable on this page.'), 'error');
						return;
					}
					const frame = window.wp.media({
						title: t('Select image'),
						button: { text: t('Use image') },
						library: { type: 'image' },
						multiple: false,
					});
					frame.on('select', () => {
						const attachment = frame.state().get('selection').first();
						renderSelectedMedia(form, attachment ? attachment.toJSON() : null);
					});
					frame.open();
					return;
				}

				const resolveButton = event.target.closest('[data-toolbox-resolve-media-url]');
				if (resolveButton && form.contains(resolveButton)) {
					event.preventDefault();
					resolveMediaAttachmentUrl(form).catch((error) => {
						renderTextResult(form, error && error.message ? error.message : (config.labels && config.labels.error ? config.labels.error : t('Request failed.')), 'error');
					});
					return;
				}

				const resolutionCandidateButton = event.target.closest('[data-toolbox-use-media-resolution-candidate]');
				if (resolutionCandidateButton && form.contains(resolutionCandidateButton)) {
					event.preventDefault();
					const row = resolutionCandidateButton.closest('[data-toolbox-media-resolution-candidate]');
					const candidate = row && row.__npcinkMediaResolutionCandidate ? row.__npcinkMediaResolutionCandidate : {
						attachment_id: resolutionCandidateButton.getAttribute('data-toolbox-use-media-resolution-candidate') || '',
					};
					renderSelectedMedia(form, mediaResolutionCandidateAttachment(candidate));
					renderTextResult(form, 'Attachment #' + String(candidate.attachment_id || '') + ' selected. Generate a preview to continue.', 'ok');
					return;
				}

				const runButton = event.target.closest('[data-toolbox-run-media-derivative]');
				if (runButton && form.contains(runButton)) {
					event.preventDefault();
					runMediaDerivative(form).catch((error) => {
						renderMediaDerivativeFailure(form, error, 'preview');
					});
					return;
				}

					const batchPlanButton = event.target.closest('[data-toolbox-build-media-batch-plan]');
				if (batchPlanButton && form.contains(batchPlanButton)) {
					event.preventDefault();
					buildMediaDerivativeBatchPlan(form).catch((error) => {
						renderTextResult(form, error && error.message ? error.message : (config.labels && config.labels.error ? config.labels.error : t('Request failed.')), 'error');
					});
					return;
					}

					const restoreBatchItemButton = event.target.closest('[data-toolbox-restore-media-batch-item]');
					if (restoreBatchItemButton && form.contains(restoreBatchItemButton)) {
						event.preventDefault();
						const select = form.querySelector('[data-toolbox-media-restore-selection]');
						restoreMediaOptimizationItem(form, parseInt(select && select.value || '0', 10)).catch((error) => renderTextResult(form, formatErrorMessage(error), 'error'));
						return;
					}

					const restoreBatchAllButton = event.target.closest('[data-toolbox-restore-media-batch-all]');
					if (restoreBatchAllButton && form.contains(restoreBatchAllButton)) {
						event.preventDefault();
						restoreWholeMediaOptimizationBatch(form).catch((error) => renderTextResult(form, formatErrorMessage(error), 'error'));
						return;
					}

					const cleanupBackupsButton = event.target.closest('[data-toolbox-cleanup-expired-backups]');
					if (cleanupBackupsButton && form.contains(cleanupBackupsButton)) {
						event.preventDefault();
						cleanupExpiredMediaBackups(form, cleanupBackupsButton).catch((error) => {
							cleanupBackupsButton.disabled = false;
							renderTextResult(form, formatErrorMessage(error), 'error');
						});
						return;
					}

				const batchPreviewButton = event.target.closest('[data-toolbox-run-media-batch-previews]');
				if (batchPreviewButton && form.contains(batchPreviewButton)) {
					event.preventDefault();
					runMediaDerivativeBatchPreviews(form).catch((error) => {
						renderMediaDerivativeFailure(form, error, 'preview');
					});
					return;
				}

				const batchProposalButton = event.target.closest('[data-toolbox-submit-media-batch-proposals]');
				if (batchProposalButton && form.contains(batchProposalButton)) {
					event.preventDefault();
					submitMediaDerivativeBatchProposals(form).catch((error) => {
						renderMediaDerivativeFailure(form, error, 'media-batch');
					});
					return;
				}

				const cancelMediaBatchButton = event.target.closest('[data-toolbox-cancel-media-batch]');
				if (cancelMediaBatchButton && form.contains(cancelMediaBatchButton)) {
					event.preventDefault();
					form.__npcinkMediaBatchCancelRequested = true;
					if (cancelMediaBatchButton instanceof HTMLButtonElement) {
						cancelMediaBatchButton.disabled = true;
						cancelMediaBatchButton.textContent = t('Cancelling optimization...');
					}
					return;
				}

				const retryFailedPreviewButton = event.target.closest('[data-toolbox-retry-failed-media-previews]');
				if (retryFailedPreviewButton && form.contains(retryFailedPreviewButton)) {
					event.preventDefault();
					retryFailedMediaDerivativeBatchPreviews(form).catch((error) => {
						renderMediaDerivativeFailure(form, error, 'batch-retry');
					});
					return;
				}

				const continueMediaRunButton = event.target.closest('[data-toolbox-continue-media-run]');
				if (continueMediaRunButton && form.contains(continueMediaRunButton)) {
					event.preventDefault();
					const resumeContext = continueMediaRunButton.__npcinkMediaDerivativeResume || form.__npcinkMediaDerivativePendingRun;
					continueMediaDerivativeRun(form, resumeContext).catch((error) => {
						renderMediaDerivativeFailure(form, error, 'preview');
					});
					return;
				}

				const proposalButton = event.target.closest('[data-toolbox-submit-media-proposal]');
				if (proposalButton && form.contains(proposalButton)) {
					event.preventDefault();
					submitMediaDerivativeProposal(form).catch((error) => {
						renderMediaDerivativeFailure(form, error, 'proposal');
					});
					return;
				}

				const reloadWorkbenchButton = event.target.closest('[data-toolbox-reload-media-workbench]');
				if (reloadWorkbenchButton && form.contains(reloadWorkbenchButton)) {
					event.preventDefault();
					window.location.reload();
					return;
				}

				const repairButton = event.target.closest('[data-toolbox-submit-reference-repair]');
				if (repairButton && form.contains(repairButton)) {
					event.preventDefault();
					submitMediaReferenceRepairProposal(form).catch((error) => {
						renderTextResult(form, error && error.message ? error.message : (config.labels && config.labels.error ? config.labels.error : t('Request failed.')), 'error');
					});
					return;
				}

				const settingsRepairButton = event.target.closest('[data-toolbox-submit-settings-repair]');
				if (settingsRepairButton && form.contains(settingsRepairButton)) {
					event.preventDefault();
					submitMediaSettingsReferenceRepairProposal(form).catch((error) => {
						renderTextResult(form, error && error.message ? error.message : (config.labels && config.labels.error ? config.labels.error : t('Request failed.')), 'error');
					});
				}
			});
		});
	}

	document.addEventListener('keydown', (event) => {
		if (event.key === 'Escape') {
			document.querySelectorAll('[data-toolbox-image-lightbox]').forEach((lightbox) => {
				lightbox.hidden = true;
			});
		}
	});

	function initCopyJsonButtons() {
		document.addEventListener('click', (event) => {
			if (!(event.target instanceof Element)) {
				return;
			}
			const button = event.target.closest('[data-toolbox-copy-json]');
			if (!button) {
				return;
			}
			const container = button.closest('details');
			const source = container ? container.querySelector('[data-toolbox-copy-json-source]') : null;
			if (!(source instanceof HTMLTextAreaElement)) {
				return;
			}
			const text = source.value || '';
			const restore = () => {
				button.textContent = t('Copy JSON to clipboard');
				button.disabled = false;
			};
			const finish = (copied) => {
				button.textContent = copied ? t('Copied') : t('Copy failed; select the JSON text manually.');
				window.setTimeout(restore, 2000);
			};
			button.disabled = true;
			if (window.navigator && window.navigator.clipboard && window.navigator.clipboard.writeText) {
				window.navigator.clipboard.writeText(text).then(() => finish(true), () => finish(false));
				return;
			}
			source.focus();
			source.select();
			finish(Boolean(document.execCommand && document.execCommand('copy')));
		});
	}

	// --- Onboarding tour (client-only; docs/onboarding-tour-design-v1.md) ---
	// Local guidance surface: client-only by design; tour state lives only
	// in localStorage and the module never opens a network connection.
	const TOUR_STATE_KEY = 'npcinkToolboxAdminTour.v1';
	const TOUR_STEPS = [
		{
			anchorId: 'npcink-toolbox-tour-getting-started',
			copy: t('Toolbox returns suggestions and review-only artifacts; nothing is written to WordPress without your review or a governed Core handoff.'),
			prepare: openOverviewTab,
		},
		{
			anchorId: 'npcink-toolbox-tour-cloud-status',
			copy: t('Hosted AI runs need the Cloud Addon connected; everything else works without it.'),
			prepare: openOverviewSystemStatus,
		},
		{
			anchorId: 'npcink-toolbox-tour-batch-optimize',
			copy: t('Image Handling holds the one bounded flow with local write authority; originals stay restorable.'),
			prepare: openImageHandlingTools,
		},
		{
			anchorId: 'npcink-toolbox-tour-system-status',
			copy: t('Readiness and defaults stay visible without becoming a runtime.'),
			prepare: openOverviewSystemStatus,
		},
		{
			anchorId: 'npcink-toolbox-tour-getting-started',
			copy: t('Open any post to see the Npcink Content Support sidebar: suggestions only, and publishing stays native WordPress.'),
			prepare: openOverviewTab,
		},
	];
	let tourCard = null;
	let tourCardCopy = null;
	let tourCardBack = null;
	let tourStepIndex = 0;
	let tourKeyListener = null;
	let tourTrigger = null;

	function tourState() {
		try {
			return window.localStorage.getItem(TOUR_STATE_KEY) || '';
		} catch (error) {
			return '';
		}
	}

	function setTourState(value) {
		try {
			window.localStorage.setItem(TOUR_STATE_KEY, value);
		} catch (error) {
			// localStorage can be unavailable; the tour then simply stays restartable.
		}
	}

	function tourStepLabel(stepNumber) {
		const pattern = t('Step %1$d of %2$d');
		if (typeof i18n.sprintf === 'function') {
			return i18n.sprintf(pattern, stepNumber, TOUR_STEPS.length);
		}
		return String(pattern).replace('%1$d', String(stepNumber)).replace('%2$d', String(TOUR_STEPS.length));
	}

	function openOverviewTab() {
		activateTopTab('start', true);
	}

	function openSystemStatusDetails() {
		const details = document.querySelector('[data-toolbox-start-readiness] .npcink-toolbox__start-support');
		if (details) {
			details.open = true;
		}
	}

	function openImageHandlingTools() {
		activateTopTab('tools', true);
		const workspace = document.querySelector('[data-toolbox-tools]');
		if (workspace) {
			if (!activateToolPanel('media-batch-optimize', false, workspace)) {
				activateToolGroup('media', false, workspace);
			}
		}
	}

	function openOverviewSystemStatus() {
		activateTopTab('start', true);
		openSystemStatusDetails();
	}

	function buildTourCard() {
		const card = el('div', 'npcink-toolbox__result-notice npcink-toolbox__tour-notice');
		card.setAttribute('role', 'status');
		card.setAttribute('aria-live', 'polite');
		card.setAttribute('tabindex', '-1');
		const copy = el('span', 'npcink-toolbox__tour-copy');
		card.appendChild(copy);
		const actions = el('div', 'npcink-toolbox__inline-actions');
		const back = el('button', 'button-link npcink-toolbox__tour-back');
		back.type = 'button';
		back.textContent = t('Back');
		back.addEventListener('click', function () {
			moveTour(-1);
		});
		const next = el('button', 'button-link npcink-toolbox__tour-next');
		next.type = 'button';
		next.textContent = t('Next');
		next.addEventListener('click', function () {
			moveTour(1);
		});
		const skip = el('button', 'button-link npcink-toolbox__tour-skip');
		skip.type = 'button';
		skip.textContent = t('Skip tour');
		skip.addEventListener('click', function () {
			endTour('skipped');
		});
		actions.appendChild(back);
		actions.appendChild(next);
		actions.appendChild(skip);
		card.appendChild(actions);
		return { card: card, copy: copy, back: back };
	}

	function moveTour(direction) {
		const nextIndex = tourStepIndex + direction;
		if (nextIndex < 0) {
			return;
		}
		if (nextIndex >= TOUR_STEPS.length) {
			endTour('done');
			return;
		}
		tourStepIndex = nextIndex;
		renderTourStep();
	}

	function renderTourStep() {
		const step = TOUR_STEPS[tourStepIndex] || null;
		if (!step) {
			endTour('done');
			return;
		}
		const anchor = document.getElementById(step.anchorId);
		if (!anchor) {
			// A missing anchor (filtered status row, hidden tool card) degrades
			// by skipping that step instead of silently ending the tour. Checked
			// before prepare() so a skipped step never fires its side effects.
			moveTour(1);
			return;
		}
		if (typeof step.prepare === 'function') {
			step.prepare();
		}
		if (!tourCard) {
			const built = buildTourCard();
			tourCard = built.card;
			tourCardCopy = built.copy;
			tourCardBack = built.back;
		}
		tourCardCopy.textContent = tourStepLabel(tourStepIndex + 1) + ' — ' + step.copy;
		tourCardBack.disabled = 0 === tourStepIndex;
		anchor.parentNode.insertBefore(tourCard, anchor);
		anchor.scrollIntoView({ block: 'center' });
		tourCard.focus();
	}

	function endTour(state) {
		if (tourKeyListener) {
			document.removeEventListener('keydown', tourKeyListener);
			tourKeyListener = null;
		}
		if (tourCard && tourCard.parentNode) {
			tourCard.parentNode.removeChild(tourCard);
		}
		tourCard = null;
		tourCardCopy = null;
		tourCardBack = null;
		setTourState(state);
		syncTourEntryLinks();
		if (tourTrigger && document.contains(tourTrigger) && !tourTrigger.hidden) {
			tourTrigger.focus();
		} else {
			const restart = document.getElementById('npcink-toolbox-tour-restart');
			if (restart && !restart.hidden) {
				restart.focus();
			}
		}
		tourTrigger = null;
	}

	function startTour(trigger) {
		if (tourCard || tourKeyListener) {
			return;
		}
		tourTrigger = trigger instanceof HTMLElement ? trigger : null;
		tourStepIndex = 0;
		tourKeyListener = function (event) {
			if ('Escape' === event.key) {
				endTour('skipped');
			}
		};
		document.addEventListener('keydown', tourKeyListener);
		renderTourStep();
	}

	function syncTourEntryLinks() {
		const entry = document.getElementById('npcink-toolbox-tour-start');
		const restart = document.getElementById('npcink-toolbox-tour-restart');
		const finished = 'done' === tourState() || 'skipped' === tourState();
		if (entry) {
			entry.hidden = finished;
		}
		if (restart) {
			restart.hidden = !finished;
		}
	}

	function initOnboardingTour() {
		syncTourEntryLinks();
		[document.getElementById('npcink-toolbox-tour-start'), document.getElementById('npcink-toolbox-tour-restart')].forEach(function (link) {
			if (!link) {
				return;
			}
			link.addEventListener('click', function (event) {
				event.preventDefault();
				startTour(event.currentTarget);
			});
		});
	}
	// --- End of onboarding tour ---

	initCopyJsonButtons();
	initTopTabs();
	initToolSwitcher();
	initSettingsFormReturnUrls();
	initContextSectionSwitcher();
	initContextGroupSwitcher();
	initSmartAsk();
	initSiteCheckTabs();
	initOperationsInsightsTabs();
	initContextDrafts();
	initWebSearchPresets();
	initNightlyCloudBatch();
	initWatermarkTemplateLibrary();
	initMediaDerivativeControls();
	initProcessedImageTools();
	initMediaAltCaptionControls();
	initUrlState();
	initOnboardingTour();

	document.addEventListener('submit', function (event) {
		const form = event.target;
		if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-toolbox-endpoint')) {
			return;
		}

		event.preventDefault();
		runTool(form).catch((error) => {
			if (renderOperatorFeedback(form, error)) {
				return;
			}

			renderErrorResult(form, error, config.labels && config.labels.error ? config.labels.error : t('Request failed.'));
		});
	});
}());
