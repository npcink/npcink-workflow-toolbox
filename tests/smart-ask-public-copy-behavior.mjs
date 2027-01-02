import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const source = readFileSync(new URL('../assets/admin.js', import.meta.url), 'utf8');
const code = (start, end) => {
	const i = source.indexOf(`const ${start} = `);
	const j = source.indexOf(end, i);
	assert.ok(i >= 0 && j > i);
	return source.slice(i, j);
};
const make = new Function('deps', `
	const { window, el, text, t, reportSnapshot, reportText, mediaTask, setMarkdownContent, iconAction, retryKind } = deps;
	${code('snapshot', '\n\t\t\tlet storage;')}
	${code('evidencePublicLinks', '\n\t\t\tconst iconAction')}
	${code('buildAnswerActions', '\n\t\t\tconst renderLast')}
	return { snapshot, renderAnswer, buildAnswerActions };
`);
const el = (type, _classes = '', label = '') => ({
	type, label, hidden: false, value: '', style: {}, children: [], attrs: {},
	classList: { remove() {} }, append(...items) { this.children.push(...items); },
	setAttribute(key, value) { this.attrs[key] = value; },
	addEventListener(_type, cb) { this.click = cb; },
	focus() { this.focused = true; }, select() { this.selected = true; },
	querySelectorAll() { return []; },
});
const sent = [];
let denyClipboard = false;
const origin = 'https://fixture.invalid';
const window = { location: new URL(origin + '/cms/wp-admin/admin.php'), navigator: { clipboard: { writeText: async value => {
	if (denyClipboard) throw new Error('permission denied');
	sent.push(value);
} } } };
const { snapshot, renderAnswer, buildAnswerActions } = make({
	window, el, text: value => value, t: value => value, reportSnapshot: value => value,
	reportText: report => report.text, mediaTask: () => null, setMarkdownContent: (node, value) => { node.markdown = value; }, iconAction: label => el('button', '', label), retryKind: '',
});

const post = origin + '/?p=42', page = origin + '/cms/?page_id=12';
const admin = origin + '/cms/wp-admin/post.php?post=42&action=edit';
const good = (url, extra = {}) => ({ source: 'npcink-abilities-toolkit/get-post', status: 'ok', data: { link: true }, public_link: { title: '合成原文', url }, ...extra });
const body = {
	answer_basis: 'evidence', evidence_stop: 'complete', answer: '第一段。\n\n第二段。', diagnostic_code: 'internal',
	evidence: [good(post, { local_links: [{ number: 1, url: admin }] }), good(page), good(post),
		good(origin + '/?p=91', { source: 'npcink-abilities-toolkit/list-posts' }),
		good(origin + '/?p=92', { status: 'denied' }),
		good(origin + '/?p=93', { data: {} }), good(origin + '/?p=94', { data: { link: 1 } }),
		...['https://outside.invalid/?p=1', 'https://user@fixture.invalid/?p=2', 'https://@fixture.invalid/?p=6',
			origin + '/?p=1#', origin + '/?p=1#part', origin + '/?p=1&p=2', origin + '/?page_id=1&x=1', origin + '/?p=0',
			origin + '/?p=2\n', origin + '/wp-admin/?p=1', origin + '/cms/%77p-admin/?p=2', origin + '/wp-admin/../?p=3',
			origin + '/cms%2fhidden/?p=2', origin + '/%252Fwp-admin/?p=2', origin + '/%xx/?p=2', 'https://[bad/?p=1',
			'blob:' + origin + '/?p=1', 'javascript:alert(1)', '//fixture.invalid/?p=1', '/?p=1', null].map(url => good(url))],
};
const getActions = (value, support = '') => buildAnswerActions({ body: value }, false, support).children;
const visibleLinks = value => {
	const answer = el('div'); renderAnswer(answer, value);
	return answer.children.filter(n => n.type === 'a').map(n => n.href);
};
const live = snapshot(body, undefined, true);
assert.deepEqual(visibleLinks(live), [admin, post, page]);
const [copyAnswer, copySupport, , fallback] = getActions(live, '仅排障摘要');
const expected = body.answer + '\n\n' + post + '\n' + page;
await copyAnswer.click();
assert.equal(sent.pop(), expected);
await copySupport.click();
assert.equal(sent.pop(), '仅排障摘要');
denyClipboard = true;
await copyAnswer.click();
assert.deepEqual([fallback.value, fallback.hidden, fallback.focused, fallback.selected], [expected, false, true, true]);
await copySupport.click();
assert.equal(fallback.value, '仅排障摘要');
denyClipboard = false;

const budget = snapshot({ ...body, evidence_stop: 'budget' }, undefined, true);
const incompleteBudget = snapshot({ ...body, evidence_stop: 'budget', evidence_incomplete: true }, undefined, true);
assert.equal(incompleteBudget.evidence_incomplete, true);
assert.deepEqual(visibleLinks(budget), [admin, post, page]);
await getActions(budget)[0].click();
assert.equal(sent.pop(), expected);
for (const value of [incompleteBudget, { ...live, evidence_incomplete: true }, { ...live, evidence_stop: 'invalid_answer' },
	{ ...live, evidence_stop: 'runtime_error' }, { ...live, evidence_stop: undefined }, { ...live, answer: ' ' }]) {
	assert.deepEqual(visibleLinks(value), value.evidence_incomplete || !['complete', 'budget'].includes(value.evidence_stop) ? [] : [admin]); // The existing edit locator remains display-only.
	await getActions(value)[0].click();
	assert.equal(sent.pop(), value.answer);
}
const stored = snapshot(live, undefined, false);
assert.equal(stored.evidence, undefined);
assert.equal(stored.evidence_incomplete, undefined);
for (const value of [stored, { ...live, evidence: [] }, { ...live, answer_basis: 'site_content' }]) {
	await getActions(value)[0].click();
	assert.equal(sent.pop(), body.answer);
}
await getActions({ answer: 'legacy', local_report: { text: '普通报告' } })[0].click();
assert.equal(sent.pop(), '普通报告');
console.log('Smart Ask public copy: same validated sources as display, manual fallback, budget and privacy passed.');

// Reuse actual draft controls and receipt projection, not a second implementation.
const draft = { hidden: false };
const conversation = new Function('root', `
 let rounds = 1, question = 'images', details = [], messages = [{ body: { answer_basis: 'clarification' } }];
 let hadAttachments = false, imageId = 0, attachments = [];
 ${code('withinBudget', 'const storageScope')}
 return { canContinue, followUpTurns, reset() { question = ''; },
 mode(basis) { hadAttachments = basis === 'attachment_guidance'; attachments = hadAttachments ? [{}] : []; imageId = basis === 'local_media_action' ? 42 : 0; messages = [{body:{answer_basis:basis}}]; }, next(value) { [question, ...details] = followUpTurns(value); rounds++; } };
`)({ querySelector: () => draft });
assert.equal(conversation.canContinue(), true);
conversation.next('above 500KB');
assert.deepEqual(conversation.followUpTurns('WebP'), ['images', 'above 500KB', 'WebP']);
conversation.next('WebP');
for (const basis of ['article_image_inventory', 'attachment_guidance', 'local_media_action', 'local_settings', 'site_summary', 'evidence', 'site_content', 'general_guidance']) {
 draft.hidden = basis !== 'article_image_inventory';
 conversation.mode(basis);
 for (let i = 0; i < 12; i++) {
  assert.equal(conversation.canContinue(), true, basis);
  conversation.next(String(i));
  const turns = conversation.followUpTurns('next');
  if (!draft.hidden) assert.deepEqual(turns, ['images', 'above 500KB', 'WebP', ...Array.from({length:i+1}, (_, n) => String(n)), 'next']);
  else assert.deepEqual(turns, ['images', String(i), 'next']);
 }
}
draft.hidden = false;
assert.deepEqual(conversation.followUpTurns('图'.repeat(1996)), ['11', '图'.repeat(1996)]);
assert.deepEqual(conversation.followUpTurns('😀'.repeat(2000)), ['😀'.repeat(2000)]);
conversation.reset();
assert.equal(conversation.canContinue(), false);
const delta = new Function('t', `${code('batchDelta', 'const renderMediaPreview')} return batchDelta;`)(value => value);
const item = (before, after) => ({ status: 'succeeded', output: { format: 'webp', source_filesize_bytes: before, filesize_bytes: after } });
assert.match(delta([item(923793, 218094), item(923793, 218140)]), /-76.39%/);
assert.match(delta([item(10, 15), item(10, 10)]), /[+]25.00%/);
for (const row of [{status:'failed'}, item(undefined, 1), item(10, 0)]) assert.equal(delta([row, item(10, 5)]), '');
console.log('Draft dialogue bounds and verified batch size changes passed.');
const updateDraftOffers = new Function(`${code('updateDraftOffers', 'const batchDelta')} return updateDraftOffers;`)();
const task = { cloud_batch_scope: 'first', article_id: 9, items: [{ attachment_id: 42 }, { attachment_id: 44 }] };
const history = [{ text: 'images' }, { body: { media_preview_review: task } }, { body: { media_preview_task: task } }];
const duplicate = { media_preview_review: { ...task, cloud_batch_scope: 'new-operation' } };
updateDraftOffers(history, duplicate);
assert.equal(history[1].body.media_preview_review, undefined);
assert.equal(history[2].body.media_preview_task, task);
assert.equal(duplicate.media_preview_review, undefined);
const changed = { media_preview_review: { ...task, cloud_batch_scope: 'second', items: [task.items[0], { attachment_id: 45 }] } };
updateDraftOffers(history, changed);
assert.ok(changed.media_preview_review);
assert.equal(task.superseded, true);
for (const count of [1, 2, 3, 4, 5]) {
	assert.match(delta(Array(count).fill(item(10, 5))), /-50.00%/);
	const items = Array.from({length: count}, (_, i) => ({attachment_id: 42 + 2 * i}));
	const offer = {media_preview_review: {...task, items}};
	updateDraftOffers([{body:{media_preview_task:{...task, superseded:false}}}], offer);
	assert.equal(Boolean(offer.media_preview_review), count !== 2);
}
assert.equal(delta([]), '');
assert.equal(delta(Array(6).fill(item(10, 5))), '');
const readTask = new Function('validProposalId', `${code('mediaTask', 'const snapshot')} return mediaTask;`)(() => false);
for (const count of [1, 2, 3, 4, 5, 6]) {
	const items = Array.from({length: count}, (_, i) => ({attachment_id: i + 1, fingerprint: 'private'}));
	const saved = readTask({operation: 'a'.repeat(36), article_id: 9, items, cloud_batch_scope: 'b'.repeat(64)});
	if (count === 6) assert.equal(saved, null);
	else {
		assert.equal(saved.cloud_batch_scope, 'b'.repeat(64));
		assert.equal(saved.items.length, count);
		assert.ok(!JSON.stringify(saved).includes('private'));
	}
}

const historyWindow = new Function(`${code('historyWindow', 'const persistConversation')} return historyWindow;`)();
const longThread = [...history, ...Array.from({length: 24}, (_, i) => ({text: String(i)}))];
assert.equal(historyWindow(longThread)[0].body.media_preview_task, task);
assert.ok(historyWindow(longThread).length <= 16);
assert.equal(historyWindow(longThread).at(-1).text, '23');

const old = [{body: {media_preview_review: task}}, {body: {media_preview_task: {...task, superseded:false}}}];
updateDraftOffers(old, {answer_basis: 'article_image_inventory', editor_selection:'empty'});
assert.equal(old[0].body.media_preview_review, undefined);
assert.equal(old[1].body.media_preview_task.superseded, true);

// Redrawing earlier tasks must not fan out GETs. Reopening and manual reads still work.
const reads = [];
const buttonNodes = [];
const fixtureNode = (type, classes, label) => {
 const node = {...el(type, classes, label), dataset:{}, isConnected:true, replaceChildren() { this.children = []; }};
 if (type === 'button') buttonNodes.push(node);
 return node;
};
const renderTask = new Function('el', 'getJson', 'window', `
 const t = x => x, mediaTask = x => x, inFlight = false, conversationId = 'test-conversation';
 const config = {adapterRestUrl:'adapter', coreAdminUrl:'core', restUrl:'rest'};
 const createLink = () => el('a');
 ${code('renderMediaReplacement', 'const renderMediaRecovery')}
 ${code('batchDelta', 'const evidencePublicLinks')}
 return renderMediaPreview;
`)(fixtureNode, async (base) => { reads.push(base); return {}; }, {setTimeout: cb => cb()});
const prior = {media_preview_task: {...task, proposal_id:'review-1', superseded:true}};
for (let i = 0; i < 20; i++) renderTask(fixtureNode('div'), prior, false);
assert.deepEqual(reads, []);
await buttonNodes.find(node => node.label === 'Refresh replacement status').click();
await buttonNodes.find(node => node.label === 'Refresh conversion progress').click();
assert.deepEqual(reads, ['adapter', 'rest']);
renderTask(fixtureNode('div'), prior, true);
assert.deepEqual(reads, ['adapter', 'rest', 'adapter', 'rest']);

// A confirmed quota refusal is not an active task, even though both use HTTP 429.
{
 const format = new Function('config', 't', `${code('isBusySlotError', 'questionField.addEventListener')} return formatAskError;`)({}, s => s);
 for (const [code, status] of [['agent_quota_exceeded', 429], ['agent_budget_exceeded', 503], ['agent_unavailable', 503]]) {
  assert.equal(format({code, status, message: 'reason: ' + code}), 'reason: ' + code);
 }
 assert.match(format({status: 429}), /previous AI task/);
}

// Exercise the actual composer continuation without an HTTP service.
{
 const helper = source.slice(source.indexOf('\tasync function waitForSmartAsk('), source.indexOf('\tfunction initSmartAsk('));
 const make = new Function('postJson', 'sleep', 'config', 't', `${helper}\nreturn waitForSmartAsk;`);
 const receipt = {agent_receipt: 'a'.repeat(64)};
 const question = {question: 'test', ask_notice: 'notice'};
 const sent = [];
 const wait = make(async (_, path, body) => {
  sent.push(body);
  return sent.length < 3 ? receipt : {ok:true};
 }, async () => {}, {}, s => s);
 const progress = {}, waitLabel = {};
 const setProgress = new Function('progress', 'waitLabel', `${code('setProgress', '};')}}; return setProgress;`)(progress, waitLabel);
 assert.deepEqual(await wait('smart-ask', question, {}, setProgress), {ok:true});
 assert.match(progress.textContent, /analysis is running/);
 assert.equal(waitLabel.textContent, progress.textContent);
 assert.deepEqual(sent, [question, receipt, receipt]);
 for (const mode of ['abort', 'unknown', 'timeout']) {
  const signal = {aborted:false};
  let count = 0;
  const run = make(async () => {
   count++;
   if (mode === 'unknown') throw new Error('unknown');
   return receipt;
  }, async () => {signal.aborted = mode === 'abort';}, {}, s => s);
  await assert.rejects(run('smart-ask', question, signal));
  assert.equal(count, mode === 'timeout' ? 31 : 1);
 }
}

// Plain sends include the displayed terms, never an execution choice.
{
	const root = { querySelector: () => ({ dataset: { toolboxAskNotice: 'notice' } }) };
	const start = source.indexOf("const notice = root.querySelector('[data-toolbox-ask-notice]')");
	assert.ok(start > 0);
	const send = new Function('root', 'shortcut', 'nextHint', `const payload = {}, recheck = false, localOnly = false, imageId = 0, attachments = [], draftActive = () => false;
		${source.slice(start, source.indexOf('const body = await waitForSmartAsk', start))} return payload;`);
	assert.deepEqual(send(root, false), { ask_notice: 'notice' });
	assert.deepEqual(send(root, true), {});
	assert.deepEqual(send({ querySelector: () => null }, false), {});
	// Site Check bypasses offline task selection, not the Cloud cost warning.
	const offline = { querySelector: () => ({ dataset: { toolboxAskNotice: '' } }) };
	assert.deepEqual(send(offline, false, 'site_ops'), {});
	const page = readFileSync(new URL('../includes/Admin_Page.php', import.meta.url), 'utf8');
	const terms = page.slice(page.indexOf('data-toolbox-ask-notice='), page.indexOf('</p>', page.indexOf('data-toolbox-ask-notice=')));
	assert.match(terms, /else :[^]*Only offline Agent tasks are free\.[^]*Site Check[^]*Cloud and incur charges/);
	const posts = [], receipt = 'a'.repeat(64);
	const wait = new Function('postJson', `const config = {}, sleep = async () => {};
		${source.slice(source.indexOf('async function waitForSmartAsk('), source.indexOf('function initSmartAsk()'))} return waitForSmartAsk;`)(async (_, route, body) => {
		posts.push(body);
		return posts.length === 1 ? { agent_receipt: receipt } : { ok: true };
	});
	await wait('smart-ask', { ask_notice: 'notice' }, {});
	assert.deepEqual(posts, [{ ask_notice: 'notice' }, { agent_receipt: receipt }]);
}

const managed = snapshot({ answer_basis: 'managed', answer: '## 观点比较\n\n- **TinyPNG**', article_links: [
	{ title: '#42 合成原文', url: post }, { url: page }, { url: 'https://outside.invalid/?p=9' },
] }, undefined, true);
assert.deepEqual(visibleLinks(managed), [post]);
await getActions(managed)[0].click();
assert.equal(sent.pop(), managed.answer + '\n\n' + post);
const managedHistory = snapshot(managed);
assert.equal(managedHistory.article_links, undefined);
for (const value of [managed, managedHistory]) {
	const node = el('div');
	let removed = false;
	node.querySelectorAll = () => [{ textContent: 'label', replaceWith(text) { removed = text === 'label'; } }];
	renderAnswer(node, value);
	assert.equal(node.markdown, managed.answer);
	assert.ok(removed);
}
assert.deepEqual(visibleLinks(managedHistory), []);
