import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {runInNewContext} from 'node:vm';
const source = readFileSync(new URL('../assets/native-description-search.js', import.meta.url), 'utf8');
const token = 'a'.repeat(32);
function view(status = 'publish', response = {token, degraded: false, fallback: false}, empty = false) {
	const node = () => ({style: {}, events: {}, setAttribute() {}, after(...els) {this.next = els;}, append(...els) {this.children = els;}, addEventListener(key, fn) {
		const old = this.events[key];
		this.events[key] = old ? event => { old(event); return fn(event); } : fn;
	}});
	const button = node(), form = node(), field = node(), window = node();
	Object.assign(form, {id:'posts-filter', elements:{namedItem: () => null}, querySelector: key => key === '#search-submit' ? button : null});
	Object.assign(field, {form, value:''});
	const document = {readyState:'complete',getElementById:id=>id==='posts-filter'?form:null,querySelector:key=>key.startsWith('#posts-filter')?(empty?null:field):node(),createElement:node};
	const location = {href:`https://example.test/edit.php?post_status=${status}&npcink_results=${token}&paged=2`,pathname:'/edit.php',assign(path){this.to = path;}};
	window.npcinkArticleSearch = {action:'find', busy:'Busy',blocked:'Blocked',waiting:'Slow',error:'Error'};
	const calls = [], timers = {};
	const fetch = async (_, req) => {calls.push(req.body);return {ok:true,status:response.status,json:async()=>({success:true,data:response})};};
	const submit = () => form.events.submit({submitter:button,preventDefault(){}});
	button.click = submit;
	runInNewContext(source,{URL, URLSearchParams, AbortController, FormData:URLSearchParams, document,location,window,fetch,setTimeout(fn,n){timers[n]=fn;},clearTimeout(){}});
	return {field,form,button,submit,location,calls,timers};
}
for (const status of ['draft','pending','private','future','trash']) assert.equal(view(status).button.next,undefined);
for (const status of ['','all','publish']) {
	const {form,field,submit,button,location,calls,timers} = view(status);
	const formData = new URLSearchParams();
	await form.events.submit({submitter:{id:'post-query-submit'}});
	form.events.formdata({formData});
	assert.deepEqual(Object.fromEntries(formData),{npcink_results:token,orderby:'post__in'});
	field.value = 'AI生成封面';
	field.events.keydown({key:'Enter',isComposing:true});
	assert.equal(calls.length,0);
	field.events.keydown({key:'Enter',preventDefault(){}});
	assert.equal(button.disabled,true);
	assert.equal(button.value,'Busy');
	timers[5000]();
	assert.equal(button.next[1].children[1].textContent,'Slow');
	await submit(); await new Promise(resolve => setImmediate(resolve));
	assert.equal(calls.length,1);
	assert.equal(calls[0].get('hybrid'),'1');
	assert.ok(location.to.includes(token) && !location.to.includes('paged') && !location.to.includes('生成'));
}
{
	const {button,field,calls,submit,location,timers} = view();
	field.value='example';
	const local = button.next[0].children[0];
	local.checked=true;await submit();assert.equal(calls.length,0);
	local.checked=false;const promise=submit();timers[5000]();button.next[1].children[3].events.click();await promise;
	assert.equal(location.to,undefined);assert.equal(button.disabled,false);
}
for (const [response,msg] of [[{status:422},'Blocked'],[{token:'bad',degraded:false,fallback:false},'Error']]) {
	const {button,field,submit,location}=view('publish',response);field.value='test';await submit();
	assert.equal(location.to,undefined);assert.equal(button.next[1].children[1].textContent,msg);
}
{
	const {form, calls} = view();
	let stopped = 0;
	for (const href of ['/edit.php?paged=2', `/edit.php?npcink_results=${token}&paged=2`]) {
		form.events.click({target: {closest: () => ({href})}, stopPropagation() { stopped++; }});
	}
	assert.equal(stopped, 1);
	assert.equal(calls.length, 0);
	assert.equal(view('publish&s=test').button.next[0].children[0].checked, true);
}

for (const value of ['', 'unsent text']) {
	const {form, field, location, calls} = view();
	field.value = value;
	let prevented = false;
	form.events.keydown({key: 'Enter', target: {id: 'current-page-selector', value: '3'}, preventDefault() {prevented = true;}, stopPropagation() {}});
	assert.ok(prevented && location.to.includes('paged=3') && location.to.includes(token));
	assert.equal(calls.length, 0);
}
{
	const {form} = view('publish', undefined, true);
	form.events.submit({submitter: {id: 'post-query-submit'}});
	const formData = new URLSearchParams('s=unsent');
	form.events.formdata({formData});
	assert.deepEqual(Object.fromEntries(formData), {npcink_results: token, orderby: 'post__in'});
	assert.equal(view('all&show_sticky=1').button.next, undefined);
}

// WP can create the search field and the library after the load event.
{
	let field, button, observe, expire, disconnected = 0, created = 0;
	const window = {npcinkMediaSearch:{action:'findMedia'}};
	const document = {readyState:'complete',body:{},querySelector:()=>null,
		getElementById:id=>id==='media-search-input'?field:button,
		createElement:()=>{created++;return {style:{},setAttribute(){},addEventListener(){}};}};
	class MutationObserver {
		constructor(fn){observe=fn;}
		observe(target){assert.equal(target,document.body);}
		disconnect(){disconnected++;}
	}
	const context = {window,document,MutationObserver,URL,location:{href:'https://example.test/upload.php'},
		setTimeout(fn){expire=fn;},clearTimeout(){expire=null;}};
	runInNewContext(source,context);
	field={addEventListener(){},after(el){if(el.id)button=el;}};
	observe();assert.equal(created,0);
	window.wp={media:{frames:{browse:{state:()=>({get:()=>({props:{}})})}}}};
	observe();assert.equal(button.id,'findMedia');assert.equal(disconnected,1);assert.equal(expire,null);
	runInNewContext(source,context);assert.equal(created,2);
	field=button=null;runInNewContext(source,context);expire();assert.equal(disconnected,2);
}
