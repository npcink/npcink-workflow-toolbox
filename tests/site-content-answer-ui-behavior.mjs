// Execute the real Smart Ask handler with an inert DOM and controlled transport.
import { readFileSync } from 'node:fs';
import assert from 'node:assert/strict';
const source = readFileSync(new URL('../assets/admin.js', import.meta.url), 'utf8');
const start = source.indexOf('\tfunction renderSmartAskSetting(');
const end = source.indexOf('\n\tfunction setContextField(', start);
const urlStart = source.indexOf('\tfunction updateToolboxUrl(');
const urlEnd = source.indexOf('\n\tfunction initSettingsFormReturnUrls(', urlStart);
const elStart = source.indexOf('\tfunction el(');
const elEnd = source.indexOf('\n\tfunction appendMeta(', elStart);
assert.ok(start >= 0 && end > start, "Smart Ask fixture boundaries must exist");
const code = source.slice(elStart, elEnd) + '\n' + source.slice(urlStart, urlEnd) + '\n' + source.slice(start, end);
class Node {
 constructor(tag = 'div') { this.tag = tag; this.textContent = ''; this.children = []; this.attrs = {}; this.handlers = {}; this.style = {}; this.hidden = true; this.classList = {add(){},remove(){},toggle(){}}; }
 append(...children) { this.children.push(...children); }
 replaceChildren(...children) { this.children = children; }
 setAttribute(k, v) { this.attrs[k] = v; }
 getAttribute(k) { return this.attrs[k] || ''; }
 addEventListener(k, fn) { this.handlers[k] = fn; }
 focus() { this.focused = true; document.activeElement = this; }
 contains(node) { return this === node || this.children.some(child => child.contains?.(node)); }
 select() { this.selected = true; }
 setCustomValidity(value) { this.validationMessage = value; }
 reportValidity() {}
 querySelector(s) { return this.nodes[s]; }
 querySelectorAll(s) { return this.children.flatMap(item => [...(item.tag === s ? [item] : []), ...item.querySelectorAll?.(s) || []]); }
}
const root = new Node();
const parts = ['submit','submit-label','stop','wait','input','progress','question','status','error-actions','result','answer','answer-actions','basis','sources','completeness','continue','new','new-after-limit','original','previous','label'];
root.nodes = Object.fromEntries(parts.map(p => [`[data-toolbox-smart-ask-${p}]`, new Node()]));
const node = p => root.nodes[`[data-toolbox-smart-ask-${p}]`];
const toolbarAction = (toolbar, label) => node(toolbar).children[0]?.children.find(child => child.getAttribute('aria-label') === label);
const answerAction = label => toolbarAction('answer-actions', label);
const errorSupport = () => toolbarAction('error-actions', 'Copy for support');
const recheckButton = () => answerAction('Recheck now');
node('sources').nodes = { ol: new Node('ol') };
root.attrs['data-source-hint'] = 'site_ops';
node('question').value = 'What is in the source?';
Object.assign(node('question'), { getClientRects: () => [{}], scrollHeight: 36, clientHeight: 36, offsetHeight: 38, scrollTop: 0 });
const inputClasses = new Set();
node('input').classList = {
 remove: name => inputClasses.delete(name),
 toggle: (name, enabled) => enabled ? inputClasses.add(name) : inputClasses.delete(name),
};
const sendIcon = new Node('span');
node('submit-label').textContent = 'Ask';
node('submit').append(sendIcon, node('submit-label'));
node('input').append(node('question'), node('submit'));
node('input').hidden = false;
let exported;
const document = { addEventListener() {}, body: new Node('body'), querySelectorAll: selector => selector === '[data-toolbox-smart-ask]' ? [root] : [], createElement: tag => {
 const element = new Node(tag);
 if (tag === 'a') { element.click = () => { exported = element.download; }; element.remove = () => {}; }
 return element;
}, createTextNode: text => ({textContent:text}) };
const saved = new Map();
let clipboard;
const browser = {location:{origin:'https://site.test'}, confirm: () => true, localStorage: {
 getItem: (key) => saved.get(key), setItem: (key, value) => saved.set(key, value), removeItem: (key) => saved.delete(key),
}, navigator: {clipboard:{writeText: async text => { clipboard = text; }}}};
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
assert.equal(node('answer').textContent, '');
assert.equal(node('result').hidden, true, 'A first request failure does not render an empty answer card.');
assert.equal(node('error-actions').hidden, false);
await errorSupport().handlers.click();
assert.match(clipboard, /run_id: run_failed/);
assert.equal(node('submit').disabled, false);
assert.equal(node('submit-label').textContent, 'Ask');
assert.equal(node('submit').title, 'Ask');
assert.equal(node('submit').children[0], sendIcon, 'Updating the action label preserves the icon.');
assert.equal(node('wait').hidden, true, 'Stop guidance is absent after a failed request.');
reply = new Error('Normalized Cloud failure'); reply.data = {diagnostic:{run_id:'run_diagnostic'},status:502,plain_family:'runtime_failed',plain_message:'See Details for support.'};
await node('submit').handlers.click();
assert.equal(node('status').textContent, 'Request failed.', 'The error never points to the removed disclosure.');
await errorSupport().handlers.click();
assert.match(clipboard, /run_id: run_diagnostic/, 'The support control retains the normalized Cloud correlation ID.');
reply = fixture('https://site.test/source'); await node('submit').handlers.click();
assert.equal(node('error-actions').hidden, true);
assert.equal(errorSupport(), undefined, 'A later success clears the previous error diagnostics.');
newQuestion();
assert.equal(node('result').hidden, true); assert.equal(node('sources').hidden, true);
assert.equal(timers.size, 0, 'Success and failure clear the request deadline.');

pending = true;
node('question').scrollHeight = 300;
node('question').handlers.input();
assert.equal(inputClasses.has('is-multiline'), true);
assert.equal(node('question').style.height, '302px', 'A long draft is measured without the previous hard-coded height cap.');
node('question').focus();
const waitingDraft = node('question').value;
const waiting = node('submit').handlers.click();
assert.equal(node('wait').hidden, false);
assert.equal(node('input').hidden, true, 'The waiting bar replaces the composer controls.');
assert.equal(node('progress').textContent, 'Processing your question…');
assert.equal(node('status').hidden, true, 'Waiting does not show a separate result notice.');
assert.equal(document.activeElement, node('stop'));
assert.equal(node('question').disabled, true);
const callsBeforeDuplicate = transportCalls;
await node('submit').handlers.click();
assert.equal(transportCalls, callsBeforeDuplicate, 'Double clicks never start another request.');
assert.equal(node('status').hidden, true);
node('question').scrollHeight = 256;
assert.equal(node('question').style.height, '302px');
node('stop').handlers.click();
await waiting;
assert.equal(lastSignal.aborted, true);
assert.match(node('status').textContent, /Stopped waiting.*Cloud may still be processing/);
assert.equal(node('wait').hidden, true);
assert.equal(node('input').hidden, false);
assert.equal(node('progress').textContent, '');
assert.equal(node('question').value, waitingDraft);
assert.equal(node('question').style.height, '258px', 'The restored draft is remeasured once the composer is visible.');
assert.equal(document.activeElement, node('question'));
assert.equal(node('submit').disabled, false);
assert.equal(node('question').disabled, false);
assert.equal(root.nodes['[data-toolbox-smart-ask-pack]'], undefined, 'No data-package selector is required.');
assert.equal(node('result').hidden, true, 'Stopping never exposes the previous answer.');
assert.equal(timers.size, 0);
node('question').scrollHeight = 36;
node('question').handlers.input();
assert.equal(inputClasses.has('is-multiline'), false);
assert.equal(node('question').style.height, '38px', 'Deleting back to one line restores the compact composer.');

const expired = node('submit').handlers.click();
const deadline = [...timers.values()][0];
assert.equal(deadline.delay, 90000, 'The browser wait is bounded without extending the Cloud budget.');
deadline.fn();
await expired;
assert.match(node('status').textContent, /took too long.*Cloud may still be processing/);
assert.equal(node('submit').disabled, false);
assert.equal(timers.size, 0);
pending = false;
assert.equal(node('wait').hidden, true, 'Timeout also clears stop guidance.');
assert.equal(node('input').hidden, false);
assert.equal(node('question').value, waitingDraft);

reply = {ok:true, answer:'Fresh summary', run_id:'run_fresh', answer_basis:'site_summary'};
await node('submit').handlers.click();
assert.equal(lastSignal.aborted, false, 'A user retry gets a fresh request signal.');
assert.equal(node('answer').textContent, 'Fresh summary');
await answerAction('Copy for support').handlers.click();
assert.match(clipboard, /run_id: run_fresh/);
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
assert.deepEqual(lastPayload, {question:'Why does my upload fail?', source_hint:'', details:['18 MB in Media Library'], previous_answer:'How large is the file?'});
assert.equal(node('previous').hidden, false);
assert.equal(node('answer').textContent, 'How large is the file?');
assert.equal(node('question').value, '18 MB in Media Library');
await answerAction('Copy for support').handlers.click();
assert.match(clipboard, /run_id: run_clarify/);
assert.doesNotMatch(clipboard, /run_failed_followup/);
await errorSupport().handlers.click();
assert.match(clipboard, /run_id: run_failed_followup/);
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
assert.equal(recheckButton().hidden, false);
assert.equal(node('question').hidden, false);
node('new').handlers.click();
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
assert.equal(recheckButton().hidden, false, 'Reload allows another deliberate recheck.');
root.attrs['data-history-scope'] = 'site-account-2';
boot();
assert.equal(node('history-list').children.length, 0);
root.attrs['data-history-scope'] = 'site-account-1';
boot();
node('history-clear').handlers.click();
assert.equal(saved.has(historyKey), false);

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
assert.equal(firstRow()[0].children[0].textContent, 'Settings review');
assert.equal(firstRow()[0].title, 'Settings review', 'The full title remains available when the row is clipped visually.');
node('question').value = 'unsent';
node('question').handlers.input();
assert.equal(answerAction('Retry answer').disabled, true);
await answerAction('Retry answer').handlers.click();
assert.equal(transportCalls, callsAfterAnswer);
node('question').value = '';
node('question').handlers.input();
await answerAction('Retry answer').handlers.click();
assert.deepEqual(lastPayload, {question:'Which settings can change?', source_hint:'', recheck:true});
assert.equal(firstRow()[0].children[0].textContent, 'Settings review', 'Retry does not replace a renamed title.');
boot();
openFirst();
assert.equal(firstRow()[0].children[0].textContent, 'Settings review');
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
for (let i = 2; i <= 6; i++) {
 node('question').value = `Continue ${i}`;
 await node('submit').handlers.click();
 assert.equal(node('question').hidden, false);
 assert.equal(lastPayload.previous_answer, undefined);
 assert.equal(lastPayload.details.at(-1), `Continue ${i}`);
 assert.equal(lastPayload.image_context_id, 281073);
}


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
assert.equal(node('file-note').hidden, false);
assert.equal(node('file-note').textContent, 'Only relevant text is sent to Cloud when you ask.');
reply = {ok:true, answer:'Attachment response', answer_basis:'attachment_guidance'};
await node('submit').handlers.click();
assert.match(lastPayload.attachment_context[0].text, /blue background/);
assert.equal(Object.hasOwn(lastPayload, 'image_context_id'), false);
assert.doesNotMatch(JSON.stringify(lastPayload), /fixture\.txt/);
for (let i = 2; i <= 6; i++) {
 node('question').value = `Continue ${i}`;
 await node('submit').handlers.click();
 assert.equal(node('question').hidden, false);
 assert.equal(lastPayload.previous_answer, undefined);
 assert.equal(lastPayload.details.at(-1), `Continue ${i}`);
 assert.match(lastPayload.attachment_context[0].text, /blue background/);
 assert.equal(node('attach').hidden, false);
}


bootWithImage();
openFirst();
assert.equal(node('image-context').hidden, true, 'Opening history clears the deep-linked image.');
assert.equal(node('attach').hidden, false);
assert.equal(node('file-note').hidden, false, 'A saved attachment conversation still requires reattaching.');
assert.equal(node('file-note').textContent, 'Add the files again to continue this attachment conversation.');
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
shortcut.textContent = 'Site diagnostics';
root.children.push(shortcut);
const normalQuery = root.querySelectorAll.bind(root);
root.querySelectorAll = selector => selector === '[data-toolbox-smart-ask-local-shortcut]' ? [shortcut] : normalQuery(selector);
root.nodes['[data-toolbox-smart-ask-settings-shortcut]'] = new Node();
node('settings-shortcut').textContent = 'Editable site settings';
node('settings-shortcut').setAttribute('data-toolbox-smart-ask-settings-shortcut', 'Which site settings can I change?');
root.nodes['[data-toolbox-smart-ask-history-toggle]'] = new Node();
browser.matchMedia = () => ({ matches: true });
node('image-context').setAttribute('data-toolbox-smart-ask-image-context', '0');
boot();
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
const opcache = { title: 'Web OPcache', summary: 'Enabled: Yes', answer: [
 '| Item | Value |', '| --- | --- |', '| Enabled | Yes |', '| Hit rate (%) | 93.21 |',
 '| Label with \\| pipe | <img src=x> C:\\\\tmp |', '',
 '| Hook | Schedule | Next run | Source |', '| --- | --- | --- | --- |', '| cleanup | hourly | 12:00 | local |',
].join('\r\n') };
reply = { ok: true, answer: 'Fresh report', local_report: { ...savedReport, sections: [...savedReport.sections, opcache] }, answer_basis: 'local_environment', actionReceipt: 'Fresh plain receipt' };
await recheckButton().handlers.click();
assert.deepEqual(lastPayload, { question: savedQuestion, source_hint: '', local_only: true, recheck: true });
assert.equal(reportDetail(node('answer')), 'do-not-persist-detail', 'Fresh diagnostic details remain expandable.');
const opcacheDetails = container => container.children.filter(child => child.tag === 'details')[1];
const diagnosticContent = opcacheDetails(node('answer')).children[1];
const [metrics, wide] = diagnosticContent.children;
const [head, rows] = metrics.children[0].children;
assert.equal(metrics.children[0].tag, 'table');
assert.deepEqual(head.children[0].children.map(cell => [cell.tag, cell.getAttribute('scope'), cell.textContent]), [['th', 'col', 'Item'], ['th', 'col', 'Value']]);
assert.deepEqual(rows.children[2].children.map(cell => [cell.tag, cell.getAttribute('scope'), cell.textContent]), [['th', 'row', 'Label with | pipe'], ['td', '', '<img src=x> C:\\tmp']]);
assert.equal(wide.children[0].tag, 'table', 'A second table is kept separate.');
assert.equal(wide.tabIndex, 0, 'Wide tables are keyboard-scrollable.');
assert.ok(node('answer').children.some(child => child.tag === 'p' && child.textContent === 'Fresh plain receipt'), 'Live and archived receipts use the same display shape.');
assert.match(saved.get(historyKey), /Legacy receipt/);
assert.doesNotMatch(saved.get(historyKey), /do-not-persist/);
assert.doesNotMatch(saved.get(historyKey), /93\.21|Label with/);
node('question').value = 'Please explain the difference.';
reply = { ok: true, answer: 'Explanation', answer_basis: 'general_guidance' };
await node('submit').handlers.click();
const [earlierCard, earlierToolbar] = node('past').children[3].children;
assert.equal(earlierCard.className, 'npcink-toolbox__ask-answer-card');
assert.equal(earlierToolbar.className, 'npcink-toolbox__ask-answer-actions', 'Earlier answer actions sit outside the answer card.');
assert.equal(reportDetail(earlierCard.children[0]), 'do-not-persist-detail', 'Earlier live details stay available until the conversation is left.');
assert.equal(opcacheDetails(earlierCard.children[0]).children[1].children[0].children[0].tag, 'table');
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
assert.equal(errorSupport(), undefined, 'Errors without a tracing ID do not show an empty support action.');
node('question').value = '';
node('question').handlers.input();
await shortcut.handlers.click();
assert.deepEqual(lastPayload, { question: savedQuestion, source_hint: '', local_only: true });
assert.equal(node('question').value, '', 'Failed shortcut never becomes the draft.');
await node('settings-shortcut').handlers.click();
assert.deepEqual(lastPayload, { question: 'Which site settings can I change?', source_hint: '' });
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

const firstSetting = 'Change week starts on to Tuesday';
const secondSetting = 'Change date format to Y-m-d';
node('submit-label').textContent = 'Ask';
boot();
node('question').value = firstSetting;
reply = { ok: true, answer: 'Review first change', answer_basis: 'local_settings' };
await node('submit').handlers.click();
assert.deepEqual(lastPayload, { question: firstSetting, source_hint: 'site_ops' });
assert.equal(node('label').textContent, 'Question');
assert.equal(node('submit-label').textContent, 'Ask');
assert.equal(node('continue').hidden, true);
const settingsConversation = JSON.parse(saved.get(historyKey))[0];
node('new').handlers.click();
openFirst();
assert.equal(node('label').textContent, 'Question', 'Reopening settings history does not resume detail mode.');
node('question').value = secondSetting;
reply = { ok: true, answer: 'Review second change', answer_basis: 'local_settings' };
await node('question').handlers.keydown({ key: 'Enter', preventDefault() {} });
assert.deepEqual(lastPayload, { question: secondSetting, source_hint: '' });
const continuedSettings = JSON.parse(saved.get(historyKey))[0];
assert.equal(continuedSettings.id, settingsConversation.id);
assert.equal(continuedSettings.title, firstSetting);
assert.equal(continuedSettings.request.rounds, 2);
assert.deepEqual(continuedSettings.messages.filter(entry => entry.text).map(entry => entry.text), [firstSetting, secondSetting]);
await answerAction('Retry answer').handlers.click();
assert.deepEqual(lastPayload, { question: secondSetting, source_hint: '', recheck: true }, 'A retry uses the latest independent question.');
assert.equal(node('question').hidden, false, 'Settings stay open for a new independent question.');

// Legacy site summaries without a delegated decision ID must never become model context.
for (const reading of ['PHP 8.5.12', 'Load 3.77', 'OPcache is disabled']) {
 newQuestion('Show the current value');
 reply = {ok:true, answer:reading, answer_basis:'site_summary', run_id:'run_decision'};
 await node('submit').handlers.click();
 node('question').value = 'How do I interpret it?';
 reply = {ok:true, answer:'General advice', answer_basis:'general_guidance'};
 await node('submit').handlers.click();
 assert.equal(lastPayload.previous_answer, undefined);
 assert.ok(!JSON.stringify(lastPayload).includes(reading), 'The local reading stays in WordPress.');
 assert.deepEqual(lastPayload.details, ['How do I interpret it?']);
}

newQuestion('How can I improve this site?');
reply = {ok:true, answer:'1. ALT\n2. Internal links', answer_basis:'site_summary', decision_run_id:'run_selector'};
await node('submit').handlers.click();
for (let turn = 2; turn <= 10; turn++) {
 if (turn === 4) {
  assert.equal(node('attach').hidden, false, 'A long text conversation still accepts attachments.');
 }
 assert.equal(node('question').hidden, false);
 node('question').value = `Explain the second point ${turn}`;
 reply = {ok:true, answer:`Advice ${turn}`, answer_basis:'general_guidance'};
 await node('submit').handlers.click();
 assert.equal(lastPayload.previous_answer, turn === 2 ? '1. ALT\n2. Internal links' : `Advice ${turn-1}`);
 assert.equal(lastPayload.attachment_context, undefined);
 assert.equal(lastPayload.details.at(-1), `Explain the second point ${turn}`);
 assert.ok(lastPayload.details.length <= 2);
}
assert.equal(JSON.parse(saved.get(historyKey))[0].messages.length, 16);
boot();
openFirst();
assert.equal(node('question').hidden, false);
node('question').value = 'Continue after reload';
await node('submit').handlers.click();
assert.equal(lastPayload.previous_answer, undefined, 'Browser history is not automatically forwarded.');
assert.deepEqual(lastPayload.details, ['Explain the second point 10', 'Continue after reload']);
newQuestion('New topic');
await node('submit').handlers.click();
assert.equal(lastPayload.previous_answer, undefined);
assert.equal(lastPayload.details, undefined);

const transportStart = source.indexOf('\tasync function postJson(');
const transportEnd = source.indexOf('\n\tasync function ', transportStart + 10);
let fetchOptions;
const realPostJson = new Function('fetch','joinRestUrl','config', source.slice(transportStart, transportEnd) + '\nreturn postJson;')(
 async (_url, options) => { fetchOptions = options; return {ok:true,json:async()=>({ok:true})}; }, (base,path)=>base+path, {nonce:'test'});
const controller = new AbortController();
await realPostJson('/wp-json/', 'site-ops/insight-pack-qa', {question:'Test'}, controller.signal);
assert.equal(fetchOptions.signal, controller.signal, 'The real transport forwards cancellation to fetch.');
assert.equal(fetchOptions.headers['X-WP-Nonce'], 'test');
console.log('Smart Ask UI: history, independent settings questions, draft protection, keyboard, answer actions, attachments, cancellation and retry passed.');

root.nodes['[data-editor-media]'] = {hidden:false,dataset:{editorMedia:'8.testdraft1'}};
browser.location.href = 'https://site.test/wp-admin/admin.php?page=npcink-toolbox&ask_draft=8.testdraft1#ask';
node('question').value = '';
boot();
node('new').handlers.click();
assert.equal(root.nodes['[data-editor-media]'].hidden, true);
assert.equal(browser.location.href, 'https://site.test/wp-admin/admin.php?page=npcink-toolbox#ask');
