import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';
import { previewCode } from '../assets/editor-code-format/preview-worker.mjs';

// Cases carried forward from Cloud #1458, plus browser-path bounds and an
// executable-looking sample that must be treated only as text.
for (const [source, language, expected] of [
	['a{color:red}', 'css', 'a {\n  color: red;\n}\n'],
	['const demo=()=>1', 'javascript', 'const demo = () => 1;\n'],
	['{"a":1}', 'json', '{ "a": 1 }\n'],
	['{ "a": 1 }\n', 'json', '{ "a": 1 }\n'],
	['{"a":}', 'json', null],
	["{'a':1}", 'json', null],
	['// prettier-ignore\nconst a=1', 'javascript', null],
	['a{\r\ncolor:red\n}', 'css', null],
	['const a=1\r\n', 'javascript', 'const a = 1;\r\n'],
	['<?php echo 1;', 'php', null],
	['const a="\0"', 'javascript', null],
	['const a="\uD800"', 'javascript', null],
	['const a="😀"', 'javascript', 'const a = "😀";\n'],
	['const a="' + '中'.repeat(5462) + '";', 'javascript', null],
	['globalThis.toolboxTestExecuted=true;', 'javascript', 'globalThis.toolboxTestExecuted = true;\n'],
]) {
	assert.equal(await previewCode(source, language), expected, language);
	if (expected !== null) assert.equal(await previewCode(expected, language), expected);
}
assert.equal(globalThis.toolboxTestExecuted, undefined);

const script = readFileSync(new URL('../assets/editor-content-format.js', import.meta.url), 'utf8');
const code = 'const x=1';
const candidate = 'const x = 1;\n';

for (const scenario of ['apply', 'close', 'edit-undo', 'post-switch', 'skip', 'invalid', 'unchanged', 'cross-origin', 'timeout', 'cancel-pending', 'off', 'nested', 'wrong-type']) {
	let block = { name: 'core/code', attributes: { content: code }, innerBlocks: [] };
	if (scenario === 'wrong-type') block.name = 'core/paragraph';
	let postId = 42;
	let listener;
	let cleanup;
	let payload;
	let terminated = false;
	let expire;
	const updates = [];
	let stop;
	const states = new Map();
	let cursor;
	let refs = [];
	const data = {
		select: (name) => name === 'core/editor' ? { getCurrentPostId: () => postId } : {
			getSelectedBlockClientId: () => 'target', getBlock: () => block,
			getBlockRootClientId: () => scenario === 'nested' ? 'parent' : '',
			getBlockEditingMode: () => 'default',
		},
		useSelect(callback) { return callback(this.select); },
		subscribe: (callback) => { listener = callback; return () => { stop = true; }; },
		dispatch: () => ({ updateBlockAttributes: (...args) => updates.push(args) }),
	};
	const wp = {
		data,
		components: { Button: 'button', Modal: 'modal', SelectControl: 'select' },
		blocks: { serialize: JSON.stringify, parse: JSON.parse },
		richText: { create: ({ html, text }) => ({ text: html ?? text }), toHTMLString: ({ value }) => value.text },
		element: {
			createElement: (type, props, ...children) => ({ type, props, children }),
			useState(value) { const key = cursor++; if (!states.has(key)) states.set(key, value); return [states.get(key), (next) => states.set(key, next)]; },
			useRef(value) { const key = cursor++; return refs[key] ??= { current: value }; },
			useEffect(effect) { cleanup ??= effect(); },
		},
		apiFetch: async () => { assert.fail('Code preview must never use REST.'); },
	};
	class Worker {
		constructor(url, options) {
			assert.equal(url.href, 'https://example.test/formatter.mjs');
			assert.equal(options.type, 'module');
		}
		postMessage(value) {
			payload = value;
			if (['timeout', 'cancel-pending'].includes(scenario)) return;
			this.onmessage({ data: scenario === 'invalid' ? {} : { candidate: scenario === 'skip' ? null : scenario === 'unchanged' ? code : candidate } });
		}
		terminate() { terminated = true; }
	}
	const workerUrl = scenario === 'off' ? '' : scenario === 'cross-origin' ? 'https://cdn.example/formatter.mjs' : '/formatter.mjs';
	const window = { wp, Worker, setTimeout: (callback) => { expire = callback; }, clearTimeout: () => {},
		location: new URL('https://example.test/editor'), NpcinkToolboxEditorSupport: { codeFormatWorkerUrl: workerUrl } };
	vm.runInNewContext(script, { window, URL, AbortController, TextEncoder });
	const render = (component, props) => { cursor = 0; return component(props); };
	const control = render(window.NpcinkToolboxContentFormat.Control, {});
	const entry = control.children.find((child) => child?.type?.name === 'CodeFormat');
	if (scenario === 'off') { assert.equal(entry, undefined); continue; }
	states.clear();
	refs = [];
	const format = render(entry.type, entry.props);
	if (scenario === 'nested' || scenario === 'wrong-type') { assert.equal(format, null); continue; }
	format.children[0].props.onClick();
	const modal = render(entry.type, entry.props).children[1];
	states.clear();
	refs = [];
	cleanup = undefined;
	let view = render(modal.type, modal.props);
	assert.equal(view.children.at(-1).props.disabled, true);
	view.children[0].props.onChange('javascript');
	view = render(modal.type, modal.props);
	const pending = view.children.at(-1).props.onClick();
	if (scenario === 'timeout') expire();
	if (scenario === 'cancel-pending') cleanup();
	await pending;
	if (scenario === 'cross-origin') {
		assert.equal(payload, undefined, 'Do not start a worker from another origin.');
	} else {
		assert.deepEqual(JSON.parse(JSON.stringify(payload)), { language: 'javascript', code });
		assert.equal(terminated, true);
	}
	assert.deepEqual(updates, [], 'Preview must not change the editor.');
	if (scenario === 'cancel-pending') continue;
	view = render(modal.type, modal.props);
	if (['skip', 'invalid', 'unchanged', 'cross-origin', 'timeout'].includes(scenario)) {
		assert.equal(view.children.at(-1).children[0], 'Preview code formatting');
		cleanup();
		continue;
	}
	assert.equal(view.children.at(-1).children[0], 'Apply to this code block');
	if (scenario === 'close') { view.children.at(-3).props.onClick(); cleanup(); assert.ok(stop); continue; }
	if (scenario === 'edit-undo') {
		const saved = block;
		block = { ...block };
		listener();
		block = saved;
		listener();
	}
	if (scenario === 'post-switch') { postId = 43; listener(); }
	view.children.at(-1).props.onClick();
	assert.deepEqual(JSON.parse(JSON.stringify(updates)), scenario === 'apply' ? [['target', { content: candidate }]] : []);
	cleanup();
}

console.log('PASS: contextual code preview, no preview writes, explicit single-block application and stale-result refusal.');
