import { __debug, format } from './prettier-3.9.6/standalone.mjs';

// The browser build has no Node dependencies, user configuration or code execution.
const javascriptPlugins = () => Promise.all([
	import('./prettier-3.9.6/plugins/babel.mjs'),
	import('./prettier-3.9.6/plugins/estree.mjs'),
]);
const parsers = new Map([
	['javascript', ['babel', javascriptPlugins]],
	['json', ['json', javascriptPlugins]],
	['css', ['css', () => Promise.all([import('./prettier-3.9.6/plugins/postcss.mjs')])]],
]);
const encoder = new TextEncoder();
const validCode = (code, maxBytes) => typeof code === 'string' && code.trim() !== ''
	&& !code.includes('\0') && !/[\uD800-\uDFFF]/u.test(code) && encoder.encode(code).length <= maxBytes;

// Compare normalized parser trees, not source strings or lossy JSON serialization.
// Refuse any non-plain values the parser has not normalized.
function equalTrees(left, right) {
	const pending = [[left, right]];
	while (pending.length) {
		const [a, b] = pending.pop();
		if (Object.is(a, b)) continue;
		if (!a || !b || typeof a !== 'object' || typeof b !== 'object') return false;
		const prototype = Object.getPrototypeOf(a);
		if (prototype !== Object.getPrototypeOf(b) || ![Array.prototype, Object.prototype, null].includes(prototype)) return false;
		if (Array.isArray(a) && a.length !== b.length) return false;
		const keys = Object.keys(a);
		if (keys.length !== Object.keys(b).length) return false;
		for (const key of keys) {
			if (!Object.hasOwn(b, key)) return false;
			pending.push([a[key], b[key]]);
		}
	}
	return true;
}

// A null candidate means keep the input byte-for-byte, never apply a partial result.
export async function previewCode(code, language) {
	const config = parsers.get(language);
	if (!config || !validCode(code, 16384) || code.includes('prettier-ignore')) return null;
	const crlf = code.includes('\r\n');
	const remaining = code.replaceAll('\r\n', '');
	if (remaining.includes('\r') || (crlf && remaining.includes('\n'))) return null;
	const [parser, loadPlugins] = config;
	const options = { parser, plugins: (await loadPlugins()).map((plugin) => plugin.default), endOfLine: crlf ? 'crlf' : 'lf', embeddedLanguageFormatting: 'off' };
	try {
		if (language === 'json') JSON.parse(code);
		const output = await format(code, options);
		if (!validCode(output, 65536)) return null;
		if (language === 'json') JSON.parse(output);
		const before = await __debug.parse(code, options, { massage: true });
		const after = await __debug.parse(output, options, { massage: true });
		if (!equalTrees(before.ast, after.ast) || await format(output, options) !== output) return null;
		return output;
	} catch (error) {
		if (error instanceof SyntaxError) return null;
		throw error;
	}
}

if (typeof DedicatedWorkerGlobalScope !== 'undefined' && self instanceof DedicatedWorkerGlobalScope) {
	self.onmessage = async ({ data }) => {
		try {
			self.postMessage({ candidate: await previewCode(data.code, data.language) });
		} catch {
			// Diagnostics may include code. Return only a generic failure.
			self.postMessage({ unavailable: true });
		}
	};
}
