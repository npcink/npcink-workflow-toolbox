// The real image form handler with controlled WordPress, preview, and Adapter replies.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const js = readFileSync(new URL('../assets/admin.js', import.meta.url), 'utf8');
const handler = js.slice(js.indexOf('\tfunction initProcessedImageTools('), js.indexOf('\n\tfunction mediaDerivativeInput('));
const init = new Function('deps', `const { document, window, wp, config, t, postJson, waitForMediaDerivativeResult, isMediaDerivativePollTimeout, localReviewFromResult, mediaDerivativeLocalReviewTransport, loadMediaDerivativePreviewImage, revokeMediaDerivativePreviewUrls, formatMediaBytes, formatErrorMessage, proposalFromPlanResponse, proposalIdFromResponse, planDataFromEnvelope, createLink, setTimeout, clearTimeout } = deps;\n${handler}\nreturn initProcessedImageTools;`);

function fixture({ bytes = 600, receiptBytes = 1000, format = 'webp', measured = true, recovery = false, width = 400, initialAttachment = 0 } = {}) {
	const requests = [];
	const nodes = new Map();
	const node = (name) => {
		if (!nodes.has(name)) nodes.set(name, {
			hidden: true, disabled: true, dataset: {}, handlers: {},
			textContent: '', appendChild() {}, classList: { add() {}, remove() {} },
			addEventListener(type, callback) { this.handlers[type] = callback; },
		});
		return nodes.get(name);
	};
	const form = node('form');
	form.dataset.toolboxProcessedImage = 'compression';
	form.isConnected = true;
	form.elements = { format: { value: 'original' }, quality: { value: '82' } };
	form.reportValidity = () => true;
	form.querySelector = (selector) => {
		const key = selector.match(/^\[data-processed-(.+)\]$/)?.[1] ?? selector;
		return !recovery && ['backup', 'backup-status', 'restore', 'backup-retry', 'backup-authorize'].includes(key) ? null : node(key);
	};
	Object.assign(node('inspection').dataset, { changed: 'source changed', unavailable: 'unavailable' });
	Object.assign(node('chat-receipt').dataset, { ready: 'preview ready', success: 'verified', editBase: 'https://site.test/wp-admin/post.php?action=edit' });
	node('choose').hidden = false;
	const image = (id) => ({ type: 'image', id, mime: id === 42 ? 'image/jpeg' : 'image/webp', nonces: { update: 'fixture' }, width: 400, height: 200, filesizeInBytes: id === 42 ? 9999 : bytes, url: 'https://site.test/image.jpg' });
	let onSelect;
	const media = () => ({ on: (event, callback) => { assert.equal(event, 'select'); onSelect = callback; }, open() {}, state: () => ({ get: () => ({ first: () => ({ toJSON: () => image(42) }) }) }) });
	media.attachment = (id) => ({
		toJSON: () => image(id),
		fetch: () => id === 42 ? { done(fn) { fn(); return this; }, fail() {} } : Promise.resolve(),
	});
	const wp = { media };
	const checksum = 'sha256:fixture';
	const artifact = { artifact_id: 'art_fixture', expires_at: new Date(Date.now() + 60000).toISOString(), format, mime_type: 'image/' + format, width, height: 200, filesize_bytes: bytes, processing_warnings: [], transform_facts: { source_checksum: checksum, source_filesize_bytes: 1000, source_width: 400, source_height: 200, watermark_applied: false, crop_applied: false, resize_applied: false } };
	const deps = {
		document: { createTextNode: value => value }, window: { wp }, wp, config: { restUrl: 'toolbox/', adapterRestUrl: 'adapter/', coreRestUrl: 'core/', coreAdminUrl: 'https://site.test/wp-admin/admin.php?page=core' }, t: value => value,
		postJson: async (base, route, body) => {
			requests.push({ base, route, body });
			if (route === 'processed-image-preview') return { run_id: 'fixture-run', source_attachment_id: 42, source_media_fingerprint: checksum, source_filesize_bytes: receiptBytes };
			if (route === 'proposals') return { id: 'fixture-proposal' };
			if (route === 'proposals/fixture-proposal/approve-and-execute') return { success: true, executed_count: 1, failed_count: 0, result: { dry_run: false, original_preserved: true, source_attachment_id: 42, attachment_id: 43 } };
			if (route === 'run-read-ability' && !body.read_request_id) throw { code: 'npcink_openclaw_adapter_core_read_authorization_required' };
			if (route === 'read-requests') return { request_id: 'grant-fixture' };
			if (route === 'read-requests/grant-fixture/approve') return { status: 'approved' };
			if (route === 'run-read-ability' && body.read_request_id === 'grant-fixture') return { result: { data: { backups: [{ backup_id: 'backup-fixture', file_exists: true, temporary_backup: { policy: 'temporary_7_days.v1', expires_at_gmt: artifact.expires_at, restorable: true } }] } } };
			assert.fail(`Unexpected route: ${route}`);
		},
		waitForMediaDerivativeResult: async () => ({ artifact }), isMediaDerivativePollTimeout: () => false, localReviewFromResult: result => result,
		mediaDerivativeLocalReviewTransport: value => value, loadMediaDerivativePreviewImage: async () => true,
		revokeMediaDerivativePreviewUrls() {}, formatMediaBytes: value => `${value} B`, formatErrorMessage: error => error.message,
		proposalFromPlanResponse: value => value, proposalIdFromResponse: value => value.id, planDataFromEnvelope: value => value.result.data, createLink: () => ({}), setTimeout: () => 1, clearTimeout() {},
	};
	init(deps)(form, { attachment_id: initialAttachment, context_bound: initialAttachment > 0, measured_preview: measured, format: 'webp' });
	return { node, requests, preview: () => form.handlers.submit({ preventDefault() {} }), save: () => node('save').handlers.click(),
		choose() { node('choose').handlers.click(); onSelect(); },
		setReplace(value) { node('replace').checked = value; form.handlers.change({ target: node('replace') }); },
		changeFormat() { form.handlers.change({ target: form.elements.format }); },
	};
}

const valid = fixture();
assert.equal(valid.node('preview').textContent, 'Send to Cloud and generate preview');
assert.equal(valid.node('destination-options').hidden, true);
assert.equal(valid.node('choose').hidden, false);
assert.equal(valid.node('preview').disabled, true);
await valid.save();
await valid.preview();
assert.deepEqual(valid.requests, [], 'Opening the card and clicking before a valid preview cannot send bytes or start a write.');
valid.choose();
assert.equal(valid.node('preview').disabled, false);
assert.deepEqual(valid.requests, [], 'Choosing an image alone does not send it to Cloud.');
await valid.preview();
assert.equal(valid.requests.length, 1);
assert.deepEqual(valid.requests[0].body, { task: 'compression', input: { attachment_id: 42, quality: 82, preferred_format: 'webp' } });
assert.ok(valid.node('storage').textContent.startsWith(`JPEG ${(1000).toLocaleString()} B → WEBP ${(600).toLocaleString()} B`));
assert.equal(valid.node('save').hidden, false);
assert.equal(valid.node('destination-options').hidden, false);
assert.equal(valid.node('replace').checked, false);
await Promise.all([valid.save(), valid.save()]);
assert.deepEqual(valid.requests.map(entry => entry.route), ['processed-image-preview', 'proposals', 'proposals/fixture-proposal/approve-and-execute']);
assert.equal(valid.requests[1].body.ability_id, 'npcink-abilities-toolkit/import-cloud-media-derivative');
assert.match(valid.node('chat-receipt').textContent, /verified/);

const replacement = fixture();
replacement.choose();
await replacement.preview();
replacement.setReplace(true);
assert.match(replacement.node('destination').textContent, /7 days.*External references cannot be checked/);
assert.equal(replacement.requests.length, 1, 'Changing the destination neither previews nor writes.');
replacement.changeFormat();
assert.equal(replacement.node('replace').checked, false, 'A different preview must not inherit replacement intent.');
assert.equal(replacement.node('destination-options').hidden, true);
await replacement.save();
assert.equal(replacement.requests.length, 1);
await replacement.preview();
replacement.setReplace(true);
await Promise.all([replacement.save(), replacement.save()]);
assert.deepEqual(replacement.requests.map(entry => entry.route), ['processed-image-preview', 'processed-image-preview', 'proposals']);
const request = replacement.requests.at(-1).body;
assert.equal(request.ability_id, 'npcink-abilities-toolkit/adopt-cloud-media-derivative');
assert.equal(request.input.attachment_id, 42);
assert.equal(request.input.expected_current_media_fingerprint, 'sha256:fixture');
assert.equal(request.input.backup_lifecycle, 'temporary_7_days.v1');
assert.equal(request.input.commit, false);
assert.equal(request.input.dry_run, true);
assert.match(replacement.node('status').textContent, /unchanged until approval/);

const larger = fixture({ bytes: 1400 });
larger.choose();
await larger.preview();
const increase = new Intl.NumberFormat(undefined, { style: 'percent', maximumFractionDigits: 2, signDisplay: 'exceptZero' }).format(0.4);
assert.ok(larger.node('storage').textContent.includes(increase));
assert.match(larger.node('storage').textContent, /not smaller/);
for (const invalid of [fixture({ receiptBytes: 999 }), fixture({ format: 'png' }), fixture({ width: 401 })]) {
	invalid.choose();
	await invalid.preview();
	await invalid.save();
	assert.equal(invalid.node('save').hidden, true);
	assert.deepEqual(invalid.requests.map(entry => entry.route), ['processed-image-preview']);
}
const recovery = fixture({ recovery: true, initialAttachment: 42 });
await new Promise(setImmediate);
assert.deepEqual(recovery.requests.map(entry => entry.route), ['run-read-ability']);
assert.equal(recovery.node('backup-authorize').hidden, false);
assert.equal(recovery.node('restore').hidden, true);
recovery.node('backup-authorize').handlers.click();
recovery.node('backup-authorize').handlers.click();
await new Promise(setImmediate);
assert.deepEqual(recovery.requests.map(entry => entry.route), ['run-read-ability', 'read-requests', 'read-requests/grant-fixture/approve', 'run-read-ability']);
assert.deepEqual(recovery.requests[1].body.bounds, { one_time: true });
assert.equal(recovery.requests[2].base, 'core/');
assert.deepEqual(recovery.requests[3].body, { ...recovery.requests[0].body, read_request_id: 'grant-fixture' });
assert.equal(recovery.node('restore').hidden, false);
await recovery.node('restore').handlers.click();
assert.equal(recovery.requests.at(-1).route, 'proposals');
assert.deepEqual(recovery.requests.at(-1).body.input, { attachment_id: 42, backup_id: 'backup-fixture', dry_run: true, commit: false });
console.log('Smart Ask image comparison, governed save/replacement, and explicit single-image recovery authorization passed.');
