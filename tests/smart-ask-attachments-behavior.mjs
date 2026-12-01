import assert from 'node:assert/strict';
import { fitPageText, readAttachment } from '../assets/smart-ask-attachments/reader.mjs';
import { maxExcerptChars, selectAttachments } from '../assets/smart-ask-attachments/select.mjs';

const filler = Array.from({ length: 650 }, (_, i) => `09:05:02 INFO worker processed fixture row ${i}`).join('\n');
const source = `07:10:00 ERROR E_UPLOAD fixture first attempt\n${filler}\n18:43:14 ERROR E_UPLOAD fixture last attempt`;
const log = await readAttachment(new File([source], 'sample.log'));
assert.equal(log.units.at(-1).position, 'line 652');
assert.equal(log.limited, false);
assert.equal(log.text, source);
assert.match(selectAttachments([log], 'Where is the last E_UPLOAD error?')[0].text, /\[line 652\] 18:43:14/);
assert.match(selectAttachments([log], 'Where is the last E_UPLOAD error?', '最早什么时候报错？')[0].text, /\[line 1\] 07:10:00/);
const counted = selectAttachments([log], 'Look at the log', 'How many lines contain `E_UPLOAD`?')[0];
assert.equal(counted.coverage, 'local_count');
assert.match(counted.text, /2 lines match/);

const documents = await Promise.all(Array.from({ length: 5 }, (_, i) => readAttachment(new File([
	`${filler}\nUnique outcome ${i}: diagnostic code E_UPLOAD`,
], `private-file-name-${i}.txt`))));
const comparison = selectAttachments(documents, 'Compare the diagnostic code E_UPLOAD in all documents');
assert.equal(comparison.length, 5);
assert.ok(comparison.reduce((total, item) => total + Array.from(item.text).length, 0) <= maxExcerptChars);
comparison.forEach((item, i) => {
	assert.match(item.text, new RegExp(`Unique outcome ${i}`));
	assert.equal(item.coverage, 'selected');
	assert.doesNotMatch(item.text, /private-file-name/);
});
const morning = await readAttachment(new File([`${filler}\n23:41:00 ERROR E_META Metadata write failed`], 'morning.log'));
const evening = await readAttachment(new File([`${filler}\n23:42:00 ERROR E_THUMB Thumbnail generation failed`], 'evening.log'));
const excerpts = selectAttachments([morning, evening], 'Compare E_META and other failures in the logs');
assert.deepEqual(excerpts.map(item => item.coverage), ['selected', 'selected']);
assert.match(excerpts[0].text, /E_META/);
assert.doesNotMatch(excerpts[1].text, /E_META/); // This remains a selected excerpt, not whole-file absence.
const pdf = { units: [{ position: 'p.1', text: 'Fixture foreword' }, { position: 'p.25', text: 'The decisive E_UPLOAD result' }], limited: true };
assert.match(selectAttachments([pdf], 'What is the E_UPLOAD result?')[0].text, /\[p.25\] The decisive/);
assert.equal(selectAttachments([pdf], 'What is the E_UPLOAD result?')[0].coverage, 'partial_source');
await assert.rejects(readAttachment(new File(['x'.repeat(262145)], 'large.log')), /text-large/);
const pngHeader = Buffer.from('89504e470d0a1a0a0000000d494844520000400000004000', 'hex');
await assert.rejects(readAttachment(new File([pngHeader], 'oversize.png')), /image-large/);
const densePage = fitPageText('中文'.repeat(50000), 256 * 1024 - 2);
assert.equal(densePage.limited, true);
assert.equal(densePage.bytes, Buffer.byteLength(densePage.text));
assert.ok(densePage.bytes > 256 * 1024 - 6 && !densePage.text.includes('\ufffd'));
console.log('Smart Ask attachments: late log evidence, follow-up, local count, five-file budget, and PDF coverage passed.');
