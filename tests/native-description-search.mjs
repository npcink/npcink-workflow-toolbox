import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {runInNewContext} from 'node:vm';

const source = readFileSync(new URL('../assets/native-description-search.js', import.meta.url), 'utf8');
function view(status, keyword = '') {
	const events = {};
	const listen = (name, fn) => { events[name] = fn; };
	let button;
	const anchor = {after(node) { button = node; }};
	const form = {id: 'posts-filter', addEventListener: listen, querySelector: key => key === '#search-submit' ? anchor : null};
	const field = {form, value: keyword, addEventListener: listen};
	const document = {
		readyState: 'complete', getElementById: () => null,
		querySelector: key => key.startsWith('#posts-filter') ? field : {after() {}},
		createElement: () => ({style: {}, setAttribute() {}, addEventListener: listen})
	};
	const location = {href: `https://example.test/edit.php?post_status=${status}&npcink_matches=7,2&npcink_degraded=1`};
	runInNewContext(source, {URL, document, location, window: {npcinkArticleSearch: {action: 'find'}}});
	const formData = new URLSearchParams();
	events.submit({submitter: {id: 'post-query-submit'}});
	events.formdata?.({formData});
	return {button, events, formData};
}
for (const status of ['draft', 'pending', 'private', 'future', 'trash']) {
	const {button, events} = view(status);
	assert.equal(button.disabled, true);
	assert.equal(events.click, undefined);
}
for (const status of ['', 'publish', 'all']) {
	const {events, formData} = view(status);
	assert.equal(typeof events.click, 'function');
	assert.deepEqual(Object.fromEntries(formData), {npcink_matches: '7,2', orderby: 'post__in', npcink_degraded: '1'});
	assert.equal(view(status, 'keyword').formData.toString(), '');
}
