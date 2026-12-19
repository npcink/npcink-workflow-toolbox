import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const config = JSON.parse(execFileSync('php', ['tests/article-credential-check-behavior.php', '--rules']));
const window = { NpcinkArticleCredentialRules: config, wp: { plugins: {}, data: {}, element: {}, components: {}, i18n: { __: (x) => x, sprintf: (x, n) => x.replace('%d', n) } } };
const document = { createElement: () => ({ set innerHTML(value) { this.value = value.replace('&#95;', '_'); } }) };
vm.runInNewContext(readFileSync('assets/article-credential-editor.js', 'utf8'), { window, document, TextEncoder });
const { scan, applyFinding, guardTransfer, captureBlock, recoveryStatus, transferFindings, hasAdvisory } = window.NpcinkToolboxCredentialCheck;
const key = 'sk_' + 'live_' + 'a'.repeat(24);
const token = 'gh' + 'p_' + 'b'.repeat(36);
const block = { clientId: 'c1', name: 'core/code', attributes: { content: `first=${key}; second=${token}` } };
const link = { clientId: 'c2', name: 'core/paragraph', attributes: { content: `<a href="https://example.invalid/?key=${key}">link</a>` } };
const encoded = { clientId: 'c3', name: 'core/paragraph', attributes: { content: token.replace('_', '&#95;') } };
const source = { title: '', excerpt: '', content: '', blocks: [block, link, encoded] };
const { items, partial } = scan(source);
assert.equal(partial, false);
assert.equal(items.length, 4);
assert.equal(items[2].span, undefined, 'HTML attributes are manual only');
assert.equal(items[3].span, null, 'Encoded text is manual only');
assert.equal(scan({ ...source, content: 'a'.repeat(config.maxBytes + 1) }).partial, true);
const splitToken = `${token.slice(0, 2)}<strong>${token.slice(2)}</strong>`;
const formatted = { ...link, attributes: { content: splitToken } };
const splitBody = { intent: 'body_faq', post_id: 7, content: `<!-- wp:paragraph --><p>${splitToken}</p><!-- /wp:paragraph -->` };
const formattedFinding = scan({ ...source, content: splitBody.content, blocks: [formatted] }).items[0];
assert.equal(formattedFinding.block.clientId, 'c2');
assert.equal(formattedFinding.span, undefined, 'Never replace using projected offsets');
assert.equal(scan({ ...source, excerpt: splitToken, blocks: [] }).items[0].location, 'Excerpt');
assert.equal(scan({ ...source, content: splitBody.content, blocks: [] }).items[0].location, 'Article body (manual review)');
for (const intent of ['body_faq', 'publish_preflight']) {
	const payload = { ...splitBody, intent };
	assert.throws(() => guardTransfer('/editor/content-support', payload), { code: 'npcink_article_credential_check_hit' });
	const [finding] = transferFindings(payload, [formatted]).items;
	assert.equal(finding.block.clientId, 'c2');
	assert.equal(finding.span, undefined);
	assert.doesNotThrow(() => guardTransfer('/editor/content-support', { ...payload, content: `<p>gh</p><p>${token.slice(2)}</p>` }));
}

let current = block;
let postId = 7;
let canEdit = true;
let updates = 0;
const data = {
	select: (store) => store === 'core/editor' ? { getCurrentPostId: () => postId, isSavingPost: () => false } : { getBlock: () => current, canEditBlock: () => canEdit },
	dispatch: () => ({ updateBlockAttributes: (id, value) => {
		assert.equal(id, 'c1');
		assert.equal(value.content, `first=YOUR_API_KEY; second=${token}`);
		current = { ...current, attributes: value };
		updates++;
	} }),
};
assert.equal(applyFinding(items[0], 7, data), true);
assert.equal(applyFinding(items[1], 7, data), false, 'Old snapshot cannot edit the changed block');
current = block;
canEdit = false;
assert.equal(applyFinding(items[0], 7, data), false);
canEdit = true;
postId++;
assert.equal(applyFinding(items[0], 7, data), false);
assert.equal(updates, 1);

for (const payload of [{ intent: 'body_faq', content: key }, { intent: 'publish_preflight', article_review_snapshot: { blocks: [{ text: key }] } }]) {
	assert.throws(() => guardTransfer('editor/content-support', payload), (error) => error.code === 'npcink_article_credential_check_hit' && !error.message.includes(key));
}
assert.doesNotThrow(() => guardTransfer('/editor/content-support', { intent: 'body_faq', content: 'YOUR_API_KEY' }));
assert.doesNotThrow(() => guardTransfer('/editor/content-support', { intent: 'format_content', content: key }));
const advisory = 'password = "not-a-real-value"';
assert.equal(hasAdvisory([advisory]), true);
assert.equal(hasAdvisory(['password = "YOUR_PASSWORD"']), false);
assert.equal(scan({ ...source, title: advisory, blocks: [] }).items[0].rule.advisory, true);
assert.doesNotThrow(() => guardTransfer('editor/content-support', { intent: 'body_faq', content: advisory }));
assert.throws(() => guardTransfer('editor/content-support', { intent: 'publish_preflight', content: advisory, selected_block_text: key }), { code: 'npcink_article_credential_check_hit' });

const faq = { post_id: 7, intent: 'body_faq', content: `<pre>${key}</pre>`, title: token };
const unrelated = { ...link, attributes: { content: `<a href="https://example.invalid/?key=${token}">link</a>` } };
const faqReport = transferFindings(faq, [block, unrelated]);
assert.equal(faqReport.items.length, 1, 'FAQ lists only the credential in the outbound body, not title or unrelated block attributes');
assert.equal(faqReport.items[0].block.clientId, 'c1');
assert.ok(faqReport.items[0].span);
const manual = transferFindings({ ...faq, content: `<a href="https://example.invalid/?key=${token}">link</a>` }, [unrelated]);
assert.equal(manual.items[0].block.clientId, 'c2');
assert.equal(manual.items[0].span, undefined, 'A matching link attribute remains manual');
const snapshot = { ...faq, intent: 'publish_preflight', content: '', article_review_snapshot: { blocks: [{ kind: 'body', client_id: 'c1', text: key }] } };
assert.deepEqual(Array.from(transferFindings(snapshot, [block]).items, ({ location }) => location), ['Title', 'Block 1']);
assert.equal(transferFindings(faq, []).items[0].location, 'Article body (manual review)');
const hit = { code: 'npcink_article_credential_check_hit' };
const blocked = captureBlock(hit, faq);
assert.equal(blocked.serverFields, null);
assert.equal(recoveryStatus(blocked, faq), hit.code);
assert.equal(recoveryStatus(blocked, { ...faq, post_id: 8 }), 'different_post');
assert.equal(recoveryStatus(blocked, { ...faq, content: '<pre>YOUR_API_KEY</pre>' }), '');
const serverOnly = { ...faq, content: 'initial body' };
const serverBlocked = captureBlock(hit, serverOnly);
assert.equal(recoveryStatus(serverBlocked, { ...serverOnly, title: 'Title edit' }), 'server_hit', 'Editing a field FAQ does not send is not a remediation');
assert.equal(recoveryStatus(serverBlocked, { ...serverOnly, content: 'revised body' }), '');
assert.equal(captureBlock({ code: 'provider_error' }, faq), null);
console.log('Article credential editor behavior: ok');

// Exercise the real administrator handlers with local batches and a stubbed Smart Ask response.
{
	const node = () => ({
		parentElement: {}, append() {}, replaceChildren() {}, focus() {},
		addEventListener(event, callback) { this[event] = callback; },
	});
	const controls = Object.fromEntries(['scan', 'stop', 'status', 'results', 'review', 'ask', 'advice'].map(name => [name, node()]));
	controls.results.tBodies = [{ replaceChildren() {}, insertRow: () => ({ insertCell: node }) }];
	controls.review.hidden = true;
	const settings = {
		url: '/ajax', action: 'scan', nonce: 'scan-only', askUrl: '/smart-ask', askNonce: 'rest-only',
		question: 'Review possible credential types.', confirm: 'Send?', asking: 'Waiting', askError: 'Unavailable',
		locations: { title: 'Title', body: 'Body' }, labels: { api_key: key, access_token: token, unexpected: 'Unknown' }, advisory: [],
	};
	const item = { id: 93751, edit_url: 'https://example.invalid/edit/93751', content: key, findings: [
		{ field: 'title', type: 'api_key', value: key }, { field: 'body', type: 'api_key' }, { field: 'body', type: 'unexpected' },
	] };
	const batch = (items, done, after) => ({ success: true, data: { items, done, after, upper: 93752, scanned: items.length, skipped: 0 } });
	const batches = [batch([item], false, 93751), null, batch([{ ...item, id: 93752, findings: [...item.findings, { field: 'body', type: 'access_token' }] }], true, 93752), batch([], true, 0)];
	const requests = [];
	let approved = false;
	let preview;
	let answer = { answer_basis: 'attachment_guidance', answer: '<b>Review manually</b>' };
	const fetch = async (url, options) => {
		if (url === settings.url) {
			const data = batches.shift();
			return { ok: !!data, json: async () => data };
		}
		requests.push({ url, options });
		return { ok: true, json: async () => answer };
	};
	vm.runInNewContext(readFileSync('assets/article-credential-admin.js', 'utf8'), {
		window: { wp: window.wp, NpcinkArticleCredentialAdmin: settings, location: new URL('https://example.invalid/'), confirm(text) { preview = text; return approved; } },
		document: { getElementById: () => ({ querySelector: selector => controls[selector.slice(6, -1)] }), createElement: node },
		fetch, URL, URLSearchParams, AbortController, AbortSignal,
	});
	await controls.scan.click();
	assert.equal(controls.review.hidden, true, 'Interrupted scans cannot send partial counts');
	await controls.ask.click();
	assert.equal(preview, undefined);
	await controls.scan.click();
	assert.equal(controls.review.hidden, false);
	assert.equal(requests.length, 0, 'Completing a scan never sends a question');
	await controls.ask.click();
	const summary = '2 × api_key\n1 × access_token';
	assert.equal(preview, `Send?\n\n${settings.question}\n\n${summary}`);
	assert.equal(requests.length, 0, 'Cancellation stays local');
	approved = true;
	const sending = controls.ask.click();
	await controls.ask.click();
	await sending;
	assert.equal(requests.length, 1);
	const { url, options } = requests[0];
	assert.equal(url, settings.askUrl);
	assert.equal(options.headers['X-WP-Nonce'], settings.askNonce);
	assert.deepEqual(JSON.parse(options.body), { question: settings.question, attachment_context: [{ coverage: 'complete', text: summary }] });
	assert.equal(controls.advice.textContent, answer.answer);
	answer = { answer_basis: 'evidence', answer: key };
	await controls.ask.click();
	assert.equal(controls.advice.textContent, settings.askError, 'Never render unexpected responses');
	await controls.scan.click();
	assert.equal(controls.review.hidden, true);
	assert.equal(controls.advice.textContent, '');
	assert.equal(batches.length, 0);
	console.log('Article credential administrator suggestions: ok');
}
