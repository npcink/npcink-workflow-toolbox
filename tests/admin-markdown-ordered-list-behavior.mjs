// Exercise the real Smart Ask renderer with the exact browser bundle WordPress loads.
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import path from 'node:path';
import markdownit from '../assets/smart-ask-markdown/markdown-it.min.js';

const root = path.dirname(path.dirname(fileURLToPath(import.meta.url)));
const source = readFileSync(path.join(root, 'assets/admin.js'), 'utf8');

const start = source.indexOf('\tlet smartAskMarkdown;');
const end = source.indexOf('\n\tfunction appendPositiveMeta(', start);
assert.ok(start >= 0 && end > start);
const makeRenderer = new Function('window', source.slice(start, end) + '\nreturn { renderSafeMarkdown, setMarkdownContent };');
const { renderSafeMarkdown } = makeRenderer({markdownit});

let failures = 0;
function check(ok, label) {
	if (!ok) { failures += 1; console.error('FAIL: ' + label); }
}
const count = (html, needle) => html.split(needle).length - 1;

const answer = [
	'结论：先处理旧文和内链。',
	'',
	'1. 清老文章',
	'',
	'做什么：挑 10 篇最旧的文章更新。',
	'为什么：长期未更新。',
	'怎么做：先看标题样本。',
	'',
	'2. 补站内互相链接',
	'',
	'做什么：给相关文章互相加链接。',
	'   缩进的补充说明',
	'- 子要点 A',
	'- 子要点 B',
	'',
	'3. 补 SEO 描述',
	'做什么：给重点页写描述。',
	'',
	'以上仅供参考。',
].join('\n');
const html = renderSafeMarkdown(answer);
check(count(html, '<ol') === 1, 'consecutive numbered items share one <ol>');
check(count(html, '<li>') >= 5 && (html.match(/<ol[^>]*>(.*?)<\/ol>/s) || [''])[0].split('<li>').length - 1 === 5, 'three items plus two nested bullets');
check(!/ start=/.test(html), 'list starting at 1 has no start attribute');
check(html.startsWith('<p>结论'), 'leading conclusion is a paragraph before the list');
check(html.indexOf('做什么：挑') > html.indexOf('<ol>') && html.indexOf('做什么：挑') < html.indexOf('</li>'), 'continuation lines stay inside the item');
check(/<\/ol>\s*<p>以上仅供参考。<\/p>\s*$/.test(html), 'closing paragraph after the list is not swallowed');
check(html.includes('缩进的补充说明'), 'indented continuation kept');

const split = renderSafeMarkdown('## 第一部分\n\n1. 甲\n\n## 第二部分\n\n2. 乙\n3. 丙');
check(count(split, '<ol') === 2 && split.includes('<ol start="2">'), 'list resumed after a heading honors source number via start');

const evil = renderSafeMarkdown('1. <img src=x onerror=alert(1)>\n\n做什么：<script>alert(1)</script>\n\n2. ok');
check(!evil.includes('<img') && !evil.includes('<script') && evil.includes('&lt;script&gt;'), 'list content is HTML-escaped first');

const bullets = renderSafeMarkdown('- a\n- b');
check(/<ul>\s*<li>a<\/li>\s*<li>b<\/li>\s*<\/ul>/.test(bullets), 'plain bullet lists unchanged');

const formats = renderSafeMarkdown([
	'## 标题', '', '**加粗**、_斜体_、~~删除线~~、`post_status`', '',
	'> 引用\n>\n> - 引用内列表', '', '---', '',
	'- [x] 已完成', '- [ ] **待处理**', '  - 子项', '',
	'项目 | 结果', '--- | ---:', 'A \\| B | 42', '',
	'```html', '<b>literal</b>', '```', '',
	'[文档](https://example.test/guide) ![远程图片](https://example.test/remote.png)',
].join('\n'));
for (const part of ['<h2>标题</h2>', '<strong>加粗</strong>', '<em>斜体</em>', '<s>删除线</s>', '<code>post_status</code>',
	'<blockquote>', '<hr>', '<li>子项</li>', '<input type="checkbox" disabled checked', '<input type="checkbox" disabled aria-label=',
	'<thead>', '<td>A | B</td>', '<td style="text-align:right">42</td>', '<pre tabindex="0"><code', '&lt;b&gt;literal&lt;/b&gt;',
	'href="https://example.test/guide" target="_blank" rel="noopener noreferrer"', '远程图片']) {
	check(formats.includes(part), 'renders ' + part);
}
check(!formats.includes('<img') && !formats.includes('/remote.png'), 'image markdown shows only alt text and cannot load remote pixels');
const rejected = renderSafeMarkdown('<iframe src="https://example.test"></iframe>\n\n[local](//example.test/) [relative](/wp-admin) [unsupported](file:///sample)');
check(rejected.includes('&lt;iframe') && !rejected.includes('<iframe') && !rejected.includes('href='), 'raw HTML and non-HTTP(S) links remain inert');
check(!renderSafeMarkdown('- \\[x] literal\n\n[x] paragraph').includes('<input'), 'escaped or non-list task markers remain literal');
const target = {classList: {toggle() {}}, style: {}};
makeRenderer({}).setMarkdownContent(target, '## fallback\n<br>');
assert.equal(target.textContent, '## fallback\n<br>');
assert.equal(target.innerHTML, undefined);
assert.equal(target.style.whiteSpace, 'pre-wrap');

if (failures) { process.exit(1); }
console.log('Smart Ask Markdown: common formatting, legacy lists, safe output and plain fallback passed.');
