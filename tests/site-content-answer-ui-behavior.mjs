// Execute the real Smart Ask handler with an inert DOM and controlled transport.
import { readFileSync } from 'node:fs';
import assert from 'node:assert/strict';
const source = readFileSync(new URL('../assets/admin.js', import.meta.url), 'utf8');
const start = source.indexOf('\tfunction renderSmartAskSetting(');
const end = source.indexOf('\n\tfunction initSiteCheckTabs(', start);
const urlStart = source.indexOf('\tfunction updateToolboxUrl(');
const urlEnd = source.indexOf('\n\tfunction initSettingsFormReturnUrls(', urlStart);
const elStart = source.indexOf('\tfunction el(');
const elEnd = source.indexOf('\n\tfunction appendMeta(', elStart);
const code = source.slice(elStart, elEnd) + '\n' + source.slice(urlStart, urlEnd) + '\n' + source.slice(start, end);
class Node {
 constructor(tag = 'div') { this.tag = tag; this.textContent = ''; this.children = []; this.attrs = {}; this.handlers = {}; this.style = {}; this.hidden = true; this.classList = {add(){},remove(){},toggle(){}}; }
 append(...children) { this.children.push(...children); }
 replaceChildren(...children) { this.children = children; }
 setAttribute(k, v) { this.attrs[k] = v; }
 getAttribute(k) { return this.attrs[k] || ''; }
 addEventListener(k, fn) { this.handlers[k] = fn; }
 focus() { this.focused = true; }
 select() { this.selected = true; }
 setCustomValidity(value) { this.validationMessage = value; }
 reportValidity() {}
 querySelector(s) { return this.nodes[s]; }
 querySelectorAll(s) { return this.children.flatMap(item => [...(item.tag === s ? [item] : []), ...item.querySelectorAll?.(s) || []]); }
}
const root = new Node();
const parts = ['submit','submit-label','stop','stop-note','question','status','result','answer','answer-actions','run-id','meta','basis','sources','completeness','continue','new','new-after-limit','original','previous','label'];
root.nodes = Object.fromEntries(parts.map(p => [`[data-toolbox-smart-ask-${p}]`, new Node()]));
const node = p => root.nodes[`[data-toolbox-smart-ask-${p}]`];
const answerAction = label => node('answer-actions').children[0]?.children.find(child => child.getAttribute('aria-label') === label);
const recheckButton = () => answerAction('Recheck now');
node('sources').nodes = { ol: new Node('ol') };
root.attrs['data-source-hint'] = 'site_ops';
node('question').value = 'What is in the source?';
const sendIcon = new Node('span');
node('submit-label').textContent = 'Ask';
node('submit').append(sendIcon, node('submit-label'));
let exported;
const document = { addEventListener() {}, body: new Node('body'), querySelectorAll: selector => selector === '[data-toolbox-smart-ask]' ? [root] : [], createElement: tag => {
 const element = new Node(tag);
 if (tag === 'a') { element.click = () => { exported = element.download; }; element.remove = () => {}; }
 return element;
}, createTextNode: text => ({textContent:text}) };
const saved = new Map();
const browser = {location:{origin:'https://site.test'}, confirm: () => true, localStorage: {
 getItem: (key) => saved.get(key), setItem: (key, value) => saved.set(key, value), removeItem: (key) => saved.delete(key),
}};
let reply;
let pending = false;
let transportCalls = 0;
let lastSignal;
let lastPayload;
const timers = new Map();
let timerId = 0;
const postJson = async (_base, path, payload, signal) => {
 transportCalls += 1; lastSignal = signal; lastPayload = payload; assert.equal(path, 'smart-ask');
 if (pending) return new Promise((_resolve, reject) => signal.addEventListener('abort', () => reject(new DOMException('Aborted', 'AbortError')), {once:true}));
 if (reply instanceof Error) throw reply; return reply;
};
const initialize = new Function('document','window','config','t','postJson','setMarkdownContent','formatDateTime','setTimeout','clearTimeout', code + '\nreturn initSmartAsk;');
const boot = () => initialize(document, browser, {restUrl:'/wp-json/'}, text => text, postJson, (el,text) => {el.textContent=text;},
 value => value, (fn, delay) => { const id = ++timerId; timers.set(id, {fn,delay}); return id; }, id => timers.delete(id))();
boot();
function fixture(url, partial = false) {
 return {answer:'<img src=x onerror=bad()>\n[1]',run_id:'run_ui',citations:[{id:'source-1',quote:'<script>bad()</script>'}],grounded_evidence:{status:partial?'partial':'available',sources:[{id:'source-1',title:'<b>Untrusted title</b>',url}]}};
}
reply = fixture('https://site.test/source');
await node('submit').handlers.click();
assert.equal(lastPayload.source_hint, 'site_ops');
assert.equal(node('answer').textContent, reply.answer);
assert.equal(node('answer').children.length, 0, 'Answer HTML is never parsed.');
assert.equal(node('answer').style.whiteSpace, 'pre-wrap');
let row = node('sources').nodes.ol.children[0];
assert.equal(row.children[0].textContent, '<b>Untrusted title</b>');
assert.equal(row.children.at(-1).textContent, '<script>bad()</script>');
const link = row.children.find(x => x.tag === 'a');
assert.equal(link.href, 'https://site.test/source'); assert.equal(link.rel, 'noopener noreferrer');
function newQuestion(value = 'What is in the source?') {
 node('new').handlers.click();
 node('question').value = value;
 node('question').handlers.input();
}
for (const url of ['javascript:bad()', 'https://other.test/source', 'invalid']) {
 newQuestion();
 reply = fixture(url, true); await node('submit').handlers.click();
 row = node('sources').nodes.ol.children[0];
 assert.equal(row.children.some(x => x.tag === 'a'), false, 'Unsafe or foreign source URLs stay inert.');
 assert.match(node('completeness').textContent, /partial/);
}
newQuestion();
reply = new Error('Unavailable'); reply.data = {run_id:'run_failed',status:503};
await node('submit').handlers.click();
assert.equal(node('sources').hidden, true); assert.equal(node('sources').nodes.ol.children.length, 0);
assert.equal(node('answer').textContent, ''); assert.equal(node('run-id').textContent, 'run_failed');
assert.equal(node('submit').disabled, false);
assert.equal(node('submit-label').textContent, 'Ask');
assert.equal(node('submit').title, 'Ask');
assert.equal(node('submit').children[0], sendIcon, 'Updating the action label preserves the icon.');
assert.equal(node('stop-note').hidden, true, 'Stop guidance is absent after a failed request.');
reply = new Error('Normalized Cloud failure'); reply.data = {diagnostic:{run_id:'run_diagnostic'},status:502};
await node('submit').handlers.click();
assert.equal(node('run-id').textContent, 'run_diagnostic', 'Normalized Toolbox errors retain the Cloud correlation ID in support details.');
assert.equal(node('result').hidden, false);
reply = fixture('https://site.test/source'); await node('submit').handlers.click();
newQuestion();
assert.equal(node('result').hidden, true); assert.equal(node('sources').hidden, true);
assert.equal(timers.size, 0, 'Success and failure clear the request deadline.');

pending = true;
const waiting = node('submit').handlers.click();
assert.equal(node('stop').hidden, false);
assert.equal(node('stop-note').hidden, false, 'Stop guidance appears only while waiting.');
assert.equal(node('question').disabled, true);
const callsBeforeDuplicate = transportCalls;
await node('submit').handlers.click();
assert.equal(transportCalls, callsBeforeDuplicate, 'Double clicks never start another request.');
node('stop').handlers.click();
await waiting;
assert.equal(lastSignal.aborted, true);
assert.match(node('status').textContent, /Stopped waiting.*Cloud may still be processing/);
assert.equal(node('stop').hidden, true);
assert.equal(node('stop-note').hidden, true, 'Stop guidance leaves with the stop control.');
assert.equal(node('submit').disabled, false);
assert.equal(node('question').disabled, false);
assert.equal(root.nodes['[data-toolbox-smart-ask-pack]'], undefined, 'No data-package selector is required.');
assert.equal(node('result').hidden, true, 'Stopping never exposes the previous answer.');
assert.equal(timers.size, 0);

const expired = node('submit').handlers.click();
const deadline = [...timers.values()][0];
assert.equal(deadline.delay, 90000, 'The browser wait is bounded without extending the Cloud budget.');
deadline.fn();
await expired;
assert.match(node('status').textContent, /took too long.*Cloud may still be processing/);
assert.equal(node('submit').disabled, false);
assert.equal(timers.size, 0);
pending = false;
assert.equal(node('stop-note').hidden, true, 'Timeout also clears stop guidance.');

reply = {ok:true, answer:'Fresh summary', run_id:'run_fresh', answer_basis:'site_summary'};
await node('submit').handlers.click();
assert.equal(lastSignal.aborted, false, 'A user retry gets a fresh request signal.');
assert.equal(node('answer').textContent, 'Fresh summary');
assert.equal(node('run-id').textContent, 'run_fresh');
assert.match(node('basis').textContent, /bounded site summary/);
assert.equal(node('sources').hidden, true);
assert.equal(timers.size, 0);

for (const [basis, label] of [['clarification',/has not been checked/], ['general_guidance',/has not been checked/]]) {
 newQuestion();
 reply = {ok:true, answer:'A short response', run_id:'run_short', answer_basis:basis};
 await node('submit').handlers.click();
 assert.match(node('basis').textContent, label);
 assert.equal(node('basis').hidden, false);
 assert.equal(node('sources').hidden, true);
 assert.equal(node('answer').textContent, 'A short response');
}

newQuestion('Why does my upload fail?');
reply = {ok:true, answer:'How large is the file?', run_id:'run_clarify', answer_basis:'clarification'};
await node('submit').handlers.click();
assert.equal(recheckButton(), undefined, 'Clarification did not check the site.');
assert.equal(answerAction('Retry answer').hidden, false);
node('continue').handlers.click();
node('question').value = '18 MB in Media Library';
node('question').handlers.input();
reply = new Error('Unavailable'); reply.data = {run_id:'run_failed_followup'};
await node('submit').handlers.click();
assert.deepEqual(lastPayload, {question:'Why does my upload fail?', source_hint:'', details:['18 MB in Media Library']});
assert.equal(node('previous').hidden, false);
assert.equal(node('answer').textContent, 'How large is the file?');
assert.equal(node('question').value, '18 MB in Media Library');
assert.equal(node('run-id').textContent, 'run_clarify');
assert.match(node('meta').textContent, /run_failed_followup/);
reply = {ok:true, answer:'WordPress reports 8 MB', run_id:'run_upload', answer_basis:'upload_limit'};
await node('submit').handlers.click();
assert.match(node('basis').textContent, /upload limit WordPress currently reports/);
assert.doesNotMatch(node('basis').textContent, /site summary/);
assert.equal(recheckButton().hidden, false, 'A local upload-limit answer may re-read the current limit.');
reply = {ok:true, answer:'WordPress now reports 32 MB', run_id:'run_recheck', answer_basis:'upload_limit'};
await recheckButton().handlers.click();
assert.deepEqual(lastPayload, {question:'Why does my upload fail?', source_hint:'', details:['18 MB in Media Library'], recheck:true});
assert.equal(node('answer').textContent, reply.answer);
assert.match(node('basis').textContent, /not an environment summary/);
assert.equal(node('previous').hidden, true);
assert.equal(node('continue').hidden, true);
assert.equal(recheckButton().hidden, true);
assert.equal(node('new-after-limit').hidden, false);
node('new-after-limit').handlers.click();
assert.equal(node('new-after-limit').hidden, true);
node('question').value = 'How many published articles?';
assert.equal(node('result').hidden, true);
await node('submit').handlers.click();
assert.deepEqual(lastPayload, {question:'How many published articles?', source_hint:''}, 'Starting a new question drops all prior details and entry hints.');

for (const key of ['history-list', 'history-clear', 'past']) {
 root.nodes[`[data-toolbox-smart-ask-${key}]`] = new Node();
}
node('history-list').nodes = {};
root.attrs['data-history-scope'] = 'site-account-1';
boot();
newQuestion('Why does my upload fail?');
reply = {ok:true, answer:'WordPress reports 8 MB', answer_basis:'upload_limit', setting_review:{nonce:'must-not-be-stored'}};
await node('submit').handlers.click();
const historyKey = 'npcink-toolbox.smart-ask.v1.site-account-1';
assert.ok(saved.has(historyKey));
assert.doesNotMatch(saved.get(historyKey), /must-not-be-stored|setting_review/);
const openFirst = () => node('history-list').children[0].children[0].handlers.click();
boot();
const callsBeforeOpen = transportCalls;
openFirst();
assert.equal(transportCalls, callsBeforeOpen, 'Opening a saved conversation is local.');
assert.equal(node('answer').textContent, 'WordPress reports 8 MB');
assert.equal(recheckButton().hidden, false);
node('question').value = '18 MB in Media Library';
await node('submit').handlers.click();
assert.deepEqual(lastPayload, {question:'Why does my upload fail?', source_hint:'', details:['18 MB in Media Library']});
assert.equal(node('past').children.length, 2);
boot();
openFirst();
await recheckButton().handlers.click();
assert.deepEqual(lastPayload, {question:'Why does my upload fail?', source_hint:'', details:['18 MB in Media Library'], recheck:true});
assert.equal(recheckButton().hidden, true, 'Reload does not reset the three-round budget.');
root.attrs['data-history-scope'] = 'site-account-2';
boot();
assert.equal(node('history-list').children.length, 0);
root.attrs['data-history-scope'] = 'site-account-1';
boot();
node('history-clear').handlers.click();
assert.equal(saved.has(historyKey), false);

let clipboard;
browser.navigator = {clipboard:{writeText: async text => { clipboard = text; }}};
newQuestion('Which settings can change?');
reply = {ok:true, answer:'One setting at a time.', answer_basis:'local_settings', run_id:'run_copy'};
await node('submit').handlers.click();
assert.equal(answerAction('Retry answer').hidden, false);
const callsAfterAnswer = transportCalls;
await answerAction('Copy answer').handlers.click();
assert.equal(clipboard, reply.answer);
await answerAction('Copy for support').handlers.click();
assert.match(clipboard, /Which settings can change\?[\s\S]*run_id: run_copy/);
browser.navigator.clipboard.writeText = async () => { throw new Error('Clipboard unavailable'); };
await answerAction('Copy answer').handlers.click();
const fallback = node('answer-actions').children[0].children.find(child => child.tag === 'textarea');
assert.equal(fallback.value, reply.answer);
assert.equal(fallback.hidden, false);
assert.equal(fallback.selected, true);
assert.equal(transportCalls, callsAfterAnswer);
const firstRow = () => node('history-list').children[0].children;
let [, more, panel] = firstRow();
assert.equal(panel.hidden, true);
more.handlers.click();
assert.equal(more.getAttribute('aria-expanded'), 'true');
const [menu, editor] = panel.children;
menu.children[0].handlers.click();
editor.children[0].value = '  Settings   review  ';
editor.children[1].handlers.click();
assert.equal(firstRow()[0].textContent, 'Settings review');
node('question').value = 'unsent';
node('question').handlers.input();
assert.equal(answerAction('Retry answer').disabled, true);
await answerAction('Retry answer').handlers.click();
assert.equal(transportCalls, callsAfterAnswer);
node('question').value = '';
node('question').handlers.input();
await answerAction('Retry answer').handlers.click();
assert.deepEqual(lastPayload, {question:'Which settings can change?', source_hint:'', recheck:true});
assert.equal(firstRow()[0].textContent, 'Settings review', 'Retry does not replace a renamed title.');
boot();
openFirst();
assert.equal(firstRow()[0].textContent, 'Settings review');
assert.equal(answerAction('Copy for support'), undefined, 'Support diagnostics are not recreated from saved history.');
assert.ok(node('answer-actions').children[0].children.some(child => child.tag === 'time' && child.dateTime));
[, more, panel] = firstRow();
let exportedText;
browser.URL = {createObjectURL: blob => { exportedText = blob.text(); return 'blob:fixture'; }, revokeObjectURL() {}};
more.handlers.click();
panel.children[0].children[1].handlers.click();
assert.equal(exported, 'smart-ask-Settings-review.txt');
assert.match(await exportedText, /Settings review[\s\S]+One setting at a time/);
assert.doesNotMatch(await exportedText, /run_copy/);
for (const [id, timer] of timers) { assert.equal(timer.delay, 1000); timer.fn(); timers.delete(id); }
more.handlers.click();
browser.confirm = () => false;
panel.children[0].children[2].handlers.click();
assert.equal(node('history-list').children.length, 1);
browser.confirm = () => true;
panel.children[0].children[2].handlers.click();
assert.equal(node('history-list').children.length, 0);
assert.equal(node('result').hidden, true);
assert.equal(transportCalls, callsAfterAnswer + 1, 'Only the explicit retry made a request.');

for (const key of ['image-context', 'remove-image', 'attach', 'files', 'file-list', 'file-note']) {
 root.nodes[`[data-toolbox-smart-ask-${key}]`] = new Node();
}
node('attach').dataset = {toolboxSmartAskAttach:new URL('../assets/smart-ask-attachments/', import.meta.url).href};
let pickerOpens = 0;
node('files').click = () => pickerOpens++;
const attachmentFixture = new File(['Image fixture: blue background.'], 'fixture.txt');
const selectFile = async () => {
 node('files').files = [attachmentFixture];
 await node('files').handlers.change();
};
const bootWithImage = () => {
 browser.location.href = 'https://site.test/wp-admin/admin.php?page=npcink-toolbox&toolbox_tab=site-and-ask&ask_image=281073#ask';
 browser.history = {replaceState: (_state, _title, url) => { browser.location.href = url; }};
 node('image-context').setAttribute('data-toolbox-smart-ask-image-context', '281073');
 node('image-context').hidden = false;
 node('question').value = 'Describe what is attached.';
 boot();
 assert.equal(node('remove-image').hidden, false);
 assert.equal(node('attach').hidden, true);
};
bootWithImage();
node('attach').handlers.click();
assert.equal(pickerOpens, 0, 'An image-bound question cannot open the file picker.');
await selectFile();
assert.equal(node('file-list').children.length, 0);
reply = {ok:true, answer:'Image response'};
await node('submit').handlers.click();
assert.equal(lastPayload.image_context_id, 281073);
assert.equal(Object.hasOwn(lastPayload, 'attachment_context'), false);
assert.equal(node('remove-image').hidden, true, 'Switching after an image answer requires a new conversation.');

bootWithImage();
node('remove-image').handlers.click();
assert.equal(node('question').value, 'Describe what is attached.', 'Removing the image preserves the existing draft.');
assert.equal(node('image-context').hidden, true);
assert.equal(node('attach').hidden, false);
assert.equal(node('attach').focused, true);
assert.equal(browser.location.href, 'https://site.test/wp-admin/admin.php?page=npcink-toolbox&toolbox_tab=site-and-ask#ask');
node('attach').handlers.click();
assert.equal(pickerOpens, 1);
await selectFile();
assert.equal(node('file-list').children.length, 1);
reply = {ok:true, answer:'Attachment response', answer_basis:'attachment_guidance'};
await node('submit').handlers.click();
assert.match(lastPayload.attachment_context[0].text, /blue background/);
assert.equal(Object.hasOwn(lastPayload, 'image_context_id'), false);
assert.doesNotMatch(JSON.stringify(lastPayload), /fixture\.txt/);

bootWithImage();
openFirst();
assert.equal(node('image-context').hidden, true, 'Opening history clears the deep-linked image.');
assert.equal(node('attach').hidden, false);
assert.equal(node('file-note').hidden, false, 'A saved attachment conversation still requires reattaching.');
bootWithImage();
node('new').handlers.click();
assert.equal(node('image-context').hidden, true);
assert.equal(node('attach').hidden, false, 'New conversation makes the paperclip available without a reload.');
assert.equal(new URL(browser.location.href).searchParams.has('ask_image'), false);

// Both formats shared the same storage key. A subsequent successful turn must not erase old reports.
const savedQuestion = 'View full site diagnostics';
const savedReport = { title: 'Legacy report', sample_time: 'Sample time', sections: [{ title: 'Plugins', summary: 'Count: 1', answer: 'do-not-persist-detail' }] };
saved.set(historyKey, JSON.stringify([{ id: 'legacy', title: 'Legacy', request: { question: savedQuestion, details: [], rounds: 1 }, messages: [
 { text: savedQuestion }, { body: { answer_basis: 'local_environment', local_report: savedReport, setting_review: { nonce: 'do-not-persist-nonce' } }, actionReceipt: { text: 'Legacy receipt', at: '2026-11-30T10:00:00.000Z' } },
] }]));
const shortcut = new Node('button');
shortcut.setAttribute('data-toolbox-smart-ask-local-shortcut', savedQuestion);
root.children.push(shortcut);
const normalQuery = root.querySelectorAll.bind(root);
root.querySelectorAll = selector => selector === '[data-toolbox-smart-ask-local-shortcut]' ? [shortcut] : normalQuery(selector);
root.nodes['[data-toolbox-smart-ask-settings-shortcut]'] = new Node();
node('settings-shortcut').textContent = 'Which settings can change?';
root.nodes['[data-toolbox-smart-ask-history-toggle]'] = new Node();
browser.matchMedia = () => ({ matches: true });
node('question').scrollHeight = 300;
node('image-context').setAttribute('data-toolbox-smart-ask-image-context', '0');
boot();
assert.equal(node('question').style.height, '125px', 'The composer caps its automatic height.');
node('history-toggle').handlers.click();
assert.equal(node('history-toggle').getAttribute('aria-expanded'), 'true');
root.handlers.keydown({ key: 'Escape', preventDefault() {} });
assert.equal(node('history-toggle').getAttribute('aria-expanded'), 'false');
node('history-toggle').handlers.click();
openFirst();
assert.equal(node('history-toggle').getAttribute('aria-expanded'), 'false');
assert.ok(node('answer').children.some(child => child.tag === 'details' && child.children[0].textContent.includes('Count: 1')));
assert.ok(node('answer').children.some(child => child.tag === 'p' && child.textContent === 'Legacy receipt'));
const reportDetail = (container) => container.children.find(child => child.tag === 'details')?.children[1].textContent;
assert.equal(reportDetail(node('answer')), 'Count: 1');
reply = { ok: true, answer: 'Fresh report', local_report: savedReport, answer_basis: 'local_environment', actionReceipt: 'Fresh plain receipt' };
await recheckButton().handlers.click();
assert.deepEqual(lastPayload, { question: savedQuestion, source_hint: '', local_only: true, recheck: true });
assert.equal(reportDetail(node('answer')), 'do-not-persist-detail', 'Fresh diagnostic details remain expandable.');
assert.ok(node('answer').children.some(child => child.tag === 'p' && child.textContent === 'Fresh plain receipt'), 'Live and archived receipts use the same display shape.');
assert.match(saved.get(historyKey), /Legacy receipt/);
assert.doesNotMatch(saved.get(historyKey), /do-not-persist/);
node('question').value = 'Please explain the difference.';
reply = { ok: true, answer: 'Explanation', answer_basis: 'general_guidance' };
await node('submit').handlers.click();
assert.equal(reportDetail(node('past').children[3].children[0]), 'do-not-persist-detail', 'Earlier live details stay available until the conversation is left.');
assert.doesNotMatch(JSON.stringify(lastPayload) + saved.get(historyKey), /do-not-persist/);

newQuestion('Keep the draft');
const beforeKeyboard = transportCalls;
node('question').handlers.input();
assert.equal(node('settings-shortcut').disabled, true);
assert.equal(shortcut.disabled, true);
await node('settings-shortcut').handlers.click();
await shortcut.handlers.click();
for (const options of [{ shiftKey: true }, { isComposing: true }, { keyCode: 229 }]) {
 await node('question').handlers.keydown({ key: 'Enter', ...options, preventDefault() { assert.fail('Do not swallow IME confirmation or newline.'); } });
}
assert.equal(node('question').value, 'Keep the draft');
assert.equal(transportCalls, beforeKeyboard);
reply = new Error('Controlled failure');
await node('question').handlers.keydown({ key: 'Enter', preventDefault() {} });
assert.equal(transportCalls, beforeKeyboard + 1);
assert.equal(node('question').value, 'Keep the draft');
node('question').value = '';
node('question').handlers.input();
await shortcut.handlers.click();
assert.deepEqual(lastPayload, { question: savedQuestion, source_hint: '', local_only: true });
assert.equal(node('question').value, '', 'Failed shortcut never becomes the draft.');
node('files').files = [new File(['not a supported format'], 'fixture.zip')];
await node('files').handlers.change();
assert.match(node('status').textContent, /fixture\.zip: This file type is not supported/);

newQuestion('Return a long answer');
browser.navigator.clipboard.writeText = async value => { clipboard = value; };
const longAnswer = 'x'.repeat(12000) + '\nComplete ending';
reply = { ok: true, answer: longAnswer, answer_basis: 'general_guidance' };
await node('submit').handlers.click();
assert.equal(node('answer').textContent, longAnswer);
await answerAction('Copy answer').handlers.click();
assert.equal(clipboard, longAnswer);
await answerAction('Copy for support').handlers.click();
assert.match(clipboard, /Complete ending/);
assert.doesNotMatch(saved.get(historyKey), /Complete ending/, 'Only browser history truncates long answers.');

const transportStart = source.indexOf('\tasync function postJson(');
const transportEnd = source.indexOf('\n\tasync function ', transportStart + 10);
let fetchOptions;
const realPostJson = new Function('fetch','joinRestUrl','config', source.slice(transportStart, transportEnd) + '\nreturn postJson;')(
 async (_url, options) => { fetchOptions = options; return {ok:true,json:async()=>({ok:true})}; }, (base,path)=>base+path, {nonce:'test'});
const controller = new AbortController();
await realPostJson('/wp-json/', 'site-ops/insight-pack-qa', {question:'Test'}, controller.signal);
assert.equal(fetchOptions.signal, controller.signal, 'The real transport forwards cancellation to fetch.');
assert.equal(fetchOptions.headers['X-WP-Nonce'], 'test');
console.log('Smart Ask UI: legacy reports and receipts, draft protection, keyboard, narrow history, answer actions, attachment switching, cancellation and retry passed.');
