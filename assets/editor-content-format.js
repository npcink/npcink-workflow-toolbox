(function (wp) {
	'use strict';

	const { createElement: h, useState, useRef, useEffect } = wp.element;
	const { Button, Modal, Notice, SelectControl } = wp.components;
	const i18n = wp.i18n || {};
	const __ = typeof i18n.__ === 'function' ? i18n.__ : (text) => text;
	const permitted = ['core/paragraph', 'core/heading', 'core/list', 'core/list-item', 'core/quote', 'core/code', 'core/preformatted'];

	function t(text) {
		return __(String(text), 'npcink-workflow-toolbox');
	}

	function countText(text, ...values) {
		return t(text).replace(/%(?:(\d+)\$)?d/g, (_, index) => String(values[index ? Number(index) - 1 : 0]));
	}

	// Describe validated blocks, never infer formatting operations from net counts.
	function layoutCounts(blocks) {
		const counts = { paragraphs: 0, items: 0, breaks: 0 };
		function visit(items) {
			items.forEach((block) => {
				if (block.name === 'core/paragraph') counts.paragraphs++;
				if (block.name === 'core/list-item') counts.items++;
				if (typeof block.attributes.content === 'string') {
					const doc = new DOMParser().parseFromString(block.attributes.content, 'text/html');
					counts.breaks += doc.body.querySelectorAll('br').length;
				}
				visit(block.innerBlocks || []);
			});
		}
		visit(blocks);
		return counts;
	}

	function formatFeedback(sourceBlocks, result, changed) {
		const skipped = result.protected_content_skipped || ['PARTIAL', 'REVIEW'].includes(result.status);
		const spaces = result.inserted_spaces;
		const structure = result.structural_changes || 0;
		const metrics = [];
		if (changed) {
			metrics.push(countText('Spacing insertions: %d', spaces));
			const before = layoutCounts(sourceBlocks);
			const after = layoutCounts(wp.blocks.parse(result.candidate));
			if (before.paragraphs !== after.paragraphs) metrics.push(countText('Paragraphs: %1$d → %2$d', before.paragraphs, after.paragraphs));
			if (before.items !== after.items) metrics.push(countText('List items: %1$d → %2$d', before.items, after.items));
			if (before.breaks !== after.breaks) metrics.push(countText('Line breaks: %1$d → %2$d', before.breaks, after.breaks));
		}
		return { status: 'info', compact: true, skipped, metrics, text: changed
			? countText('Formatted · spacing: %1$d · layout: %2$d', spaces, structure)
			: (skipped ? t('No changes; some content was skipped.') : t('The article body needs no changes.')) };
	}

	function Feedback({ notice, onRemove }) {
		if (!notice.compact) return h(Notice, { className: 'npcink-toolbox-editor-support__flow-feedback', status: notice.status, isDismissible: true, onRemove }, notice.text);
		return h('div', { className: 'npcink-toolbox-editor-support__flow-feedback npcink-toolbox-editor-format__feedback' },
			h('div', null,
				h('p', null, notice.text),
				notice.skipped && notice.metrics?.length ? h('p', null, t('Protected content was skipped.')) : null),
			notice.metrics ? h('details', null, h('summary', null, t('View formatting details')),
				notice.metrics.length ? h('ul', null, notice.metrics.map((metric) => h('li', { key: metric }, metric))) : null,
				h('p', null, t('Words and punctuation are preserved. Links, media, code, and tables are protected.')),
				h('p', null, t('Review the layout in the editor before saving.'))) : null);
	}

	function onlyInsertedSpaces(source, candidate) {
		let i = 0;
		for (let j = 0; j < candidate.length; j++) {
			if (i < source.length && source[i] === candidate[j]) i++;
			else if (candidate[j] !== ' ' || candidate[j + 1] !== source[i]
				|| !/^(?:[\u3400-\u4dbf\u4e00-\u9fff][A-Za-z0-9]|[A-Za-z0-9][\u3400-\u4dbf\u4e00-\u9fff])$/.test((source[i - 1] || '') + (source[i] || ''))) return false;
		}
		return i === source.length;
	}

	function equalAttributes(a, b) {
		const keys = Array.from(new Set([...Object.keys(a), ...Object.keys(b)]));
		return keys.every((key) => key === 'content' || JSON.stringify(a[key]) === JSON.stringify(b[key]));
	}

	function prepare(sourceBlocks, source, result) {
		if (result?.contract_version === 'content_format_candidate.v2') return prepareStructure(sourceBlocks, source, result);
		if (!result || result.contract_version !== 'content_format_candidate.v1' || result.format !== 'html'
			|| !['CHANGED', 'UNCHANGED', 'PARTIAL', 'REVIEW'].includes(result.status) || result.visible_characters_preserved !== true
			|| result.direct_wordpress_write !== false || result.persisted !== false
			|| typeof result.candidate !== 'string' || new TextEncoder().encode(result.candidate).length > 524288
			|| !onlyInsertedSpaces(source, result.candidate) || wp.blocks.serialize(sourceBlocks) !== source) {
			throw new Error(t('The formatting result failed the body protection check. The original text is unchanged.'));
		}
		const updates = [];
		if (result.status === 'REVIEW') {
			if (result.candidate !== source) throw new Error(t('The formatting result needs review. The original text is unchanged.'));
			return updates;
		}
		function visit(before, after) {
			if (before.length !== after.length) throw new Error(t('The block structure changed. The original text is unchanged.'));
			return before.map((block, index) => {
				const next = after[index];
				// Keep unchanged protected subtrees, including their original client IDs.
				if (wp.blocks.serialize([block]) === wp.blocks.serialize([next])) return block;
				if (!permitted.includes(block.name) || block.name !== next.name || block.isValid === false || next.isValid === false
					|| !equalAttributes(block.attributes, next.attributes)) throw new Error(t('The article contains blocks that formatting does not support yet. The original text is unchanged.'));
				const original = block.attributes.content;
				const replacement = next.attributes.content;
				if (String(original ?? '') !== String(replacement ?? '')) {
					if (['core/code', 'core/preformatted'].includes(block.name)
						|| !onlyInsertedSpaces(String(original ?? ''), String(replacement ?? ''))) throw new Error(t('Protected content changed. The original text is unchanged.'));
					updates.push({ clientId: block.clientId, before: original, after: replacement });
				}
				return { ...block, attributes: { ...block.attributes, ...next.attributes }, innerBlocks: visit(block.innerBlocks || [], next.innerBlocks || []) };
			});
		}
		const updated = visit(sourceBlocks, wp.blocks.parse(result.candidate));
		if (wp.blocks.serialize(updated) !== result.candidate) throw new Error(t('The formatting result could not be restored as editor blocks. The original text is unchanged.'));
		return updates;
	}

	// A fixed-layout heading/quote still uses the existing v1 spacing guard.
	function spacingPreserved(source, candidate) {
		if (source === candidate) return true;
		try {
			prepare(wp.blocks.parse(source), source, { contract_version: 'content_format_candidate.v1', format: 'html',
				status: source === candidate ? 'UNCHANGED' : 'CHANGED', candidate,
				visible_characters_preserved: true, direct_wordpress_write: false, persisted: false });
		} catch { return false; }
		const parse = (html) => new DOMParser().parseFromString(html, 'text/html').body;
		const attributes = (node) => JSON.stringify(Array.from(node.attributes).map((a) => [a.name, a.value]).sort());
		const editable = ['BODY', 'P', 'H1', 'H2', 'H3', 'H4', 'H5', 'H6', 'UL', 'OL', 'LI', 'BLOCKQUOTE', 'STRONG', 'EM', 'B', 'I', 'S', 'DEL', 'BR'];
		function same(before, after) {
			if (before.nodeType !== after.nodeType) return false;
			if (before.nodeType === 3) return onlyInsertedSpaces(before.nodeValue, after.nodeValue);
			if (before.nodeType !== 1) return before.nodeValue === after.nodeValue;
			if (before.tagName !== after.tagName || attributes(before) !== attributes(after)) return false;
			if (!editable.includes(before.tagName)) return before.outerHTML === after.outerHTML;
			return before.childNodes.length === after.childNodes.length && Array.from(before.childNodes).every((node, i) => same(node, after.childNodes[i]));
		}
		return same(parse(source), parse(candidate));
	}

	function prepareStructure(sourceBlocks, source, result) {
		if (result.format !== 'html' || result.visible_characters_preserved !== true || result.direct_wordpress_write !== false
			|| result.persisted !== false || typeof result.candidate !== 'string' || new TextEncoder().encode(result.candidate).length > 524288
			|| !['CHANGED', 'UNCHANGED', 'PARTIAL', 'REVIEW'].includes(result.status) || wp.blocks.serialize(sourceBlocks) !== source) {
			throw new Error(t('The formatting result failed the body protection check. The original text is unchanged.'));
		}
		const changed = source !== result.candidate;
		if (changed !== ['CHANGED', 'PARTIAL'].includes(result.status)) throw new Error(t('The formatting status is inconsistent. The original text is unchanged.'));
		if (!changed) return [];
		const after = wp.blocks.parse(result.candidate);
		function projection(blocks) {
			const tokens = [];
			const append = (kind, value) => {
				if (kind === 'text' && tokens.at(-1)?.[0] === kind) tokens.at(-1)[1] += value;
				else tokens.push([kind, value]);
			};
			function inline(html) {
				const result = [];
				const append = (kind, value) => result.push([kind, value]);
				const doc = new DOMParser().parseFromString(html, 'text/html');
				function walk(node, linked = false) {
					if (node.nodeType === 3) { append(linked ? 'protected_text' : 'text', node.nodeValue); return; }
					if (node.nodeType !== 1) throw new Error(t('The article contains unsupported structure.'));
					const attrs = Array.from(node.attributes).map((a) => [a.name, a.value]).sort();
					if (node.tagName === 'BR' && !attrs.length) return;
					if (!['A', 'STRONG', 'EM', 'B', 'I', 'S', 'DEL', 'CODE'].includes(node.tagName)) throw new Error(t('The article contains unsupported structure.'));
					append('tag', JSON.stringify([node.tagName, attrs]));
					node.childNodes.forEach((child) => walk(child, linked || ['A', 'CODE'].includes(node.tagName)));
					append('close', node.tagName);
				}
				doc.body.childNodes.forEach((node) => walk(node));
				return result;
			}
			const plain = (block, keys) => Object.entries(block.attributes).every(([key, value]) => {
				const schema = wp.blocks.getBlockType(block.name)?.attributes?.[key];
				return keys.includes(key) || (key === 'values' && value === '') || (['dropCap', 'ordered', 'reversed'].includes(key) && value === false)
					|| (schema && Object.prototype.hasOwnProperty.call(schema, 'default') && JSON.stringify(value) === JSON.stringify(schema.default));
			});
			for (const block of blocks) {
				const raw = wp.blocks.serialize([block]);
				if (block.isValid === false) { append('protected', raw); continue; }
				let fragments;
				if (block.name === 'core/paragraph' && plain(block, ['content']) && !block.innerBlocks.length) fragments = [block.attributes.content];
				else if (block.name === 'core/list' && plain(block, []) && !block.attributes.ordered
					&& block.innerBlocks.every((item) => item.name === 'core/list-item' && item.isValid !== false && plain(item, ['content']) && !item.innerBlocks.length)) {
					fragments = block.innerBlocks.map((item) => item.attributes.content);
				} else {
					append(permitted.includes(block.name) && !['core/code', 'core/preformatted'].includes(block.name) && !block.attributes.metadata ? 'spacing' : 'protected', raw);
					continue;
				}
				let projected;
				try { projected = fragments.flatMap(inline); }
				catch { append('protected', raw); continue; }
				projected.forEach(([kind, value]) => append(kind, value));
			}
			return tokens;
		}
		const beforeTokens = projection(sourceBlocks);
		const afterTokens = projection(after);
		if (beforeTokens.length !== afterTokens.length || beforeTokens.some(([kind, value], index) => {
			const next = afterTokens[index];
			return kind !== next[0] || (kind === 'text' ? !onlyInsertedSpaces(value, next[1]) : kind === 'spacing' ? !spacingPreserved(value, next[1]) : value !== next[1]);
		})) throw new Error(t('The formatting result changed the original or protected content. The original text is unchanged.'));
		const originals = new Map();
		sourceBlocks.forEach((block) => {
			const key = wp.blocks.serialize([block]);
			if (!originals.has(key)) originals.set(key, []);
			originals.get(key).push(block);
		});
		const preserved = after.map((block) => originals.get(wp.blocks.serialize([block]))?.shift() || block);
		if (wp.blocks.serialize(preserved) !== result.candidate) throw new Error(t('The formatting result could not be restored as valid blocks.'));
		return [{ structure: true, before: sourceBlocks, after: preserved }];
	}

	function snapshot() {
		const editor = wp.data.select('core/editor');
		const blocks = wp.data.select('core/block-editor').getBlocks();
		const ids = (items) => items.map((item) => [item.clientId, ids(item.innerBlocks || [])]);
		return { postId: editor.getCurrentPostId(), content: editor.getEditedPostContent(), blocks, identity: JSON.stringify(ids(blocks)) };
	}

	function apply(updates, direction) {
		if (updates[0]?.structure) {
			wp.data.dispatch('core/block-editor').replaceBlocks(wp.data.select('core/block-editor').getBlocks().map((block) => block.clientId), updates[0][direction]);
			return;
		}
		const attributes = {};
		updates.forEach((item) => { attributes[item.clientId] = { content: item[direction] }; });
		wp.data.dispatch('core/block-editor').updateBlockAttributes(updates.map((item) => item.clientId), attributes, true);
	}

	function Description({ text, details = '' }) {
		const [expanded, setExpanded] = useState(false);
		const [overflow, setOverflow] = useState(false);
		const preview = useRef(null);
		const fullText = details ? text + ' ' + details : text;
		useEffect(() => {
			const node = preview.current;
			if (!node || expanded) return;
			const measure = () => setOverflow(node.scrollHeight > node.clientHeight + 1);
			measure();
			const observer = new ResizeObserver(measure);
			observer.observe(node);
			return () => observer.disconnect();
		}, [fullText, expanded]);
		return h('div', { className: 'npcink-toolbox-editor-support__flow-description' + (expanded ? ' is-expanded' : '') },
			h('p', { ref: preview, className: 'npcink-toolbox-editor-support__description-text' }, fullText),
			(overflow || expanded) ? h('button', {
				type: 'button', className: 'npcink-toolbox-editor-support__description-toggle',
				'aria-expanded': expanded, 'aria-label': expanded ? t('Collapse') : t('Expand'), onClick: () => setExpanded(!expanded),
			}, expanded ? t('Collapse') : t('Expand')) : null);
	}

	function Control({ disabled = false, siteModel = false }) {
		const [busy, setBusy] = useState(false);
		const [notice, setNotice] = useState(null);
		const [undo, setUndo] = useState(null);
		const active = useRef(null);
		useEffect(() => () => { if (active.current) active.current.abort(); active.current = null; }, []);

		async function format() {
			if (active.current || disabled) return;
			const source = snapshot();
			if (!source.postId || !source.content.trim()) { setNotice({ status: 'warning', text: t('The article body is empty. Nothing to format.') }); return; }
			if (Array.from(source.content).length > 50000 || new TextEncoder().encode(source.content).length > 262144) { setNotice({ status: 'warning', text: t('Use up to 50000 characters for article formatting. The original text is unchanged.') }); return; }
			const controller = new AbortController();
			active.current = controller;
			setBusy(true);
			setNotice(null);
			const timeout = window.setTimeout(() => controller.abort(), 35000);
			// Observe block references without serializing on each keystroke. Even a
			// quick edit followed by undo invalidates the in-flight result.
			let stale = false;
			const stopStaleWatch = wp.data.subscribe(() => {
				if (wp.data.select('core/editor').getCurrentPostId() !== source.postId
					|| wp.data.select('core/block-editor').getBlocks() !== source.blocks) stale = true;
			});
			try {
				const config = window.NpcinkToolboxEditorSupport;
				const result = await wp.apiFetch({
					url: config.restUrl.replace(/\/$/, '') + '/editor/content-support', method: 'POST',
					headers: { 'X-WP-Nonce': config.nonce }, signal: controller.signal,
					data: { ...(siteModel ? { site_model: 'deepseek-flash' } : {}), intent: 'format_content', post_id: source.postId, content: source.content },
				});
				if (active.current !== controller) return;
				const current = snapshot();
				if (stale || result.post_id !== source.postId || current.postId !== source.postId
					|| current.content !== source.content || current.identity !== source.identity) throw new Error(t('The article changed while waiting. This result was not applied.'));
				const updates = prepare(source.blocks, source.content, result);
				const feedback = formatFeedback(source.blocks, result, updates.length > 0);
				stopStaleWatch();
				if (updates.length) {
					apply(updates, 'after');
					setUndo({ postId: source.postId, content: snapshot().content, identity: snapshot().identity, updates });
				}
				setNotice(feedback);
			} catch (error) {
				if (active.current === controller) setNotice({ status: 'warning', text: error.name === 'AbortError' ? t('The formatting request timed out. The original text is unchanged.') : (error.message || t('Formatting failed. The original text is unchanged.')) });
			} finally {
				stopStaleWatch();
				window.clearTimeout(timeout);
				if (active.current === controller) { active.current = null; setBusy(false); }
			}
		}

		function restore() {
			const current = snapshot();
			if (!undo || current.postId !== undo.postId || current.content !== undo.content || current.identity !== undo.identity
				|| (!undo.updates[0]?.structure && undo.updates.some((item) => String(wp.data.select('core/block-editor').getBlock(item.clientId)?.attributes.content ?? '') !== String(item.after ?? '')))) {
				setNotice({ status: 'warning', text: t('The article has later edits. Use the editor undo.') });
				setUndo(null);
				return;
			}
			apply(undo.updates, 'before');
			setUndo(null);
			setNotice({ status: 'info', compact: true, text: t('This formatting has been undone.') });
		}

		return h('div', { className: 'npcink-toolbox-editor-format npcink-toolbox-editor-support__flow' },
			h('div', { className: 'npcink-toolbox-editor-support__flow-main' }, h('strong', { title: t('Adjust spacing and layout only.') }, t('Body formatting'))),
			h('div', { className: 'npcink-toolbox-editor-support__flow-actions' },
				h(Button, { variant: 'secondary', title: t('Adjust spacing and layout only.'), 'aria-description': t('Adjust spacing and layout only.'), 'aria-label': busy ? t('Formatting text') : t('Format text'), disabled: disabled || busy, isBusy: busy, onClick: format }, busy ? t('Formatting text') : t('Format text')),
				undo ? h(Button, { variant: 'tertiary', icon: 'undo', label: t('Undo this text formatting'), showTooltip: true, disabled: busy, onClick: restore }) : null),
			h(Description, { text: t('Adjust spacing and layout only.') }),
			notice ? h(Feedback, { notice, onRemove: () => setNotice(null) }) : null,
			window.NpcinkToolboxEditorSupport?.codeFormatPilot === '1' ? h(CodeFormat, { disabled: disabled || busy }) : null,
			// Keep the live region mounted before its text changes. It occupies no row.
			h('span', { className: 'screen-reader-text', role: 'status', 'aria-live': 'polite', 'aria-atomic': true },
				notice?.compact ? notice.text + (notice.skipped && notice.metrics?.length ? ' ' + t('Protected content was skipped.') : '') : ''));
	}

	const codeLanguages = ['javascript', 'css', 'json'];
	const compareStyle = { maxBlockSize: '24vh', overflow: 'auto', whiteSpace: 'pre-wrap', overflowWrap: 'anywhere' };

	function selectedCode(select) {
		const editor = select('core/editor');
		const blocks = select('core/block-editor');
		const id = blocks.getSelectedBlockClientId();
		const block = id && blocks.getBlock(id);
		const postId = editor.getCurrentPostId();
		if (!postId || !block || block.name !== 'core/code' || block.isValid === false
			|| blocks.getBlockRootClientId(id) !== '' || blocks.getBlockEditingMode(id) === 'disabled'
			|| block.attributes.metadata?.bindings || block.innerBlocks.length) return null;
		return { block, id, postId };
	}

	function codeText(block) {
		const content = block.attributes.content;
		const html = typeof content === 'string' ? content : content?.toHTMLString?.({ preserveWhiteSpace: true });
		// Plain native Code only: do not normalize styled code, markup, or BRs.
		if (typeof html !== 'string' || html.includes('<')) return null;
		const value = wp.richText.create({ html });
		return value.text;
	}

	function CodeFormat({ disabled }) {
		const target = wp.data.useSelect(selectedCode, []);
		const [opened, setOpened] = useState(null);
		const [applied, setApplied] = useState(false);
		if (!target && !opened && !applied) return null;
		return h('div', { className: 'npcink-toolbox-editor-support__flow-feedback' },
			target ? h(Button, { variant: 'tertiary', disabled, onClick: () => {
				setApplied(false);
				setOpened(target);
			} }, t('Format this code block…')) : null,
			opened ? h(CodePreview, { target: opened, close: () => setOpened(null), applied: () => {
				setOpened(null);
				setApplied(true);
			} }) : null,
			applied ? h('p', { role: 'status' }, t('Code replaced in the editor. Use editor Undo to revert.')) : null);
	}

	function CodePreview({ target, close, applied }) {
		const [language, setLanguage] = useState('');
		const [result, setResult] = useState(null);
		const [message, setMessage] = useState('');
		const [busy, setBusy] = useState(false);
		const active = useRef(null);
		const stale = useRef(false);
		const code = codeText(target.block);
		const eligible = typeof code === 'string' && code.trim() && !code.includes('\0') && new TextEncoder().encode(code).length <= 16384;
		function stillSelected() {
			const current = selectedCode(wp.data.select);
			return current?.block === target.block && current.id === target.id && current.postId === target.postId;
		}
		useEffect(() => {
			function checkSelection() { if (!stillSelected()) stale.current = true; }
			const stop = wp.data.subscribe(checkSelection);
			checkSelection();
			return () => { stop(); active.current?.abort(); active.current = null; };
		}, []);

		function isCurrent() {
			if (!stale.current && stillSelected()) return true;
			setResult(null);
			setMessage(t('The selected code block changed. Close this preview and try again.'));
			return false;
		}

		async function preview() {
			if (active.current || !eligible || !codeLanguages.includes(language) || !isCurrent()) return;
			const controller = new AbortController();
			active.current = controller;
			setBusy(true);
			setResult(null);
			setMessage('');
			const timeout = window.setTimeout(() => controller.abort(), 15000);
			try {
				const config = window.NpcinkToolboxEditorSupport;
				const next = await wp.apiFetch({
					url: config.restUrl.replace(/\/$/, '') + '/editor/content-support', method: 'POST',
					headers: { 'X-WP-Nonce': config.nonce }, signal: controller.signal,
					data: { intent: 'format_code_block', post_id: target.postId, language, code },
				});
				if (active.current !== controller || !isCurrent()) return;
				if (controller.signal.aborted) throw new Error();
				if (next?.contract_version !== 'code_format_candidate.v1' || next.language !== language
					|| next.persisted !== false || next.direct_wordpress_write !== false || typeof next.candidate !== 'string'
					|| !next.candidate.trim() || next.candidate.includes('\0') || new TextEncoder().encode(next.candidate).length > 65536
					|| (next.candidate === code ? !['UNCHANGED', 'SKIPPED'].includes(next.status) : next.status !== 'CHANGED')) throw new Error();
				if (next.status === 'CHANGED') setResult(next.candidate);
				else setMessage(next.status === 'UNCHANGED' ? t('This code is already formatted.') : t('This code could not be formatted safely. It was not changed.'));
			} catch {
				if (active.current === controller) setMessage(t('The code preview is unavailable. The original code is unchanged.'));
			} finally {
				window.clearTimeout(timeout);
				if (active.current === controller) { active.current = null; setBusy(false); }
			}
		}

		function applyCode() {
			if (result === null || !isCurrent()) return;
			const content = wp.richText.toHTMLString({ value: wp.richText.create({ text: result }), preserveWhiteSpace: true });
			// Confirm that native serialization keeps the reviewed text and attributes.
			const attrs = { ...target.block.attributes, content };
			const parsed = wp.blocks.parse(wp.blocks.serialize([{ ...target.block, attributes: attrs }]));
			if (parsed.length !== 1 || parsed[0].name !== 'core/code' || parsed[0].isValid === false
				|| !equalAttributes(parsed[0].attributes, attrs) || codeText(parsed[0]) !== result) {
				setResult(null);
				setMessage(t('This code could not be formatted safely. It was not changed.'));
				return;
			}
			wp.data.dispatch('core/block-editor').updateBlockAttributes(target.id, { content });
			applied();
		}

		return h(Modal, { title: t('Format this code block'), onRequestClose: close },
			h(SelectControl, {
				label: t('Code language'), value: language, disabled: busy,
				help: t('Only this code block is sent to Npcink Cloud. Do not send secrets.'),
				options: [{ value: '', label: t('Select a language') }, ...['JavaScript', 'CSS', 'JSON'].map((label, i) => ({ label, value: codeLanguages[i] }))],
				onChange: (value) => { setLanguage(value); setMessage(''); setResult(null); },
			}),
			!eligible ? h('p', null, t('Select a nonempty plain code block of up to 16 KiB.')) : null,
			message ? h('p', { role: 'status' }, message) : null,
			result !== null ? h('div', null,
				h('strong', null, t('Before formatting')), h('pre', { style: compareStyle, tabIndex: 0, 'aria-label': t('Before formatting') }, h('code', null, code)),
				h('strong', null, t('After formatting')), h('pre', { style: compareStyle, tabIndex: 0, 'aria-label': t('After formatting') }, h('code', null, result))) : null,
			h(Button, { variant: 'secondary', onClick: close }, t('Cancel')), ' ',
			result === null ? h(Button, { variant: 'primary', isBusy: busy, disabled: busy || !eligible || !language, onClick: preview }, t('Preview with Cloud'))
				: h(Button, { variant: 'primary', onClick: applyCode }, t('Apply to this code block')));
	}

	window.NpcinkToolboxContentFormat = { Control, Description, prepare, onlyInsertedSpaces, formatFeedback };
})(window.wp);
