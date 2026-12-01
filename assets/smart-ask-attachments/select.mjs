export const maxExcerptChars = 12000;
const chars = text => Array.from(text);
const tokens = text => [...(text.toLowerCase().match(/[a-z0-9_./-]{2,}|\p{Script=Han}+/gu) || [])].flatMap(word => /^\p{Script=Han}+$/u.test(word) && word.length > 2 ? [...word].slice(0, -1).map((_, i) => word.slice(i, i + 2)) : [word]);

export function selectAttachments(files, question, latest = question) {
	const words = [...new Set(tokens(latest))];
	const earlier = [...new Set(tokens(question))].filter(word => !words.includes(word));
	const earliest = /最早|首次|第一次|\b(first|earliest)\b/i.test(latest);
	const logIntent = /报错|失败|错误|异常|故障|超时|\b(error|fail\w*|timeout|exception)\b/i.test(question + ' ' + latest);
	const event = /(?:\b(?:fatal|error|exception|failed|timeout)\b|报错|失败|错误|异常|超时)/i;
	const count = /(?:多少|几次|次数|\bhow many\b|\bcount\b)/i.test(latest);
	const literal = latest.match(/[「“`](.{2,80}?)[」”`]/u)?.[1];
	const perFile = Math.floor(maxExcerptChars / Math.max(1, files.length));
	return files.map(file => {
		if (count && /^(txt|md|log)$/.test(file.kind) && (literal || logIntent)) {
			const matching = file.units.filter(unit => literal ? unit.text.toLowerCase().includes(literal.toLowerCase()) : event.test(unit.text));
			const rule = literal ? `the literal ${JSON.stringify(literal)}` : 'generic error/failure markers (fatal, error, exception, failed, timeout, or their Chinese equivalents)';
			return { text: `Local count: ${matching.length} lines match ${rule}. This is a line count, not a count of distinct incidents.`, coverage: file.limited ? 'partial_source' : 'local_count' };
		}
		const segments = file.units.flatMap(unit => {
			const points = chars(unit.text);
			const result = [];
			for (let i = 0; i < points.length; i += 700) result.push({ position: unit.position, text: points.slice(i, i + 700).join('') });
			return result;
		});
		const render = unit => `[${unit.position}] ${unit.text}`;
		const complete = segments.map(render).join('\n');
		if (chars(complete).length <= perFile) return { text: complete, coverage: file.limited ? 'partial_source' : 'complete' };
		const ranked = segments.map((unit, index) => {
			const lower = unit.text.toLowerCase();
			return { index, score: words.reduce((sum, word) => sum + 3 * Number(lower.includes(word)), 0) + earlier.reduce((sum, word) => sum + Number(lower.includes(word)), 0) + (logIntent && event.test(lower) ? 6 : 0) };
		}).sort((a, b) => b.score - a.score || (earliest ? a.index - b.index : b.index - a.index));
		const picked = new Map();
		const seen = new Set();
		let used = 0;
		const take = index => {
			if (!segments[index] || picked.has(index) || used >= perFile) return;
			const content = segments[index].text.trim();
			if (seen.has(content)) return;
			const text = chars(render(segments[index])).slice(0, perFile - used);
			if (!text.length) return;
			seen.add(content);
			picked.set(index, text.join(''));
			used += text.length + 1;
		};
		const top = ranked[0];
		if (top) {
			take(top.index);
			if (top.score > 0) { take(top.index - 1); take(top.index + 1); }
		}
		for (const hit of ranked) {
			if (hit.score <= 0 || used >= perFile) break;
			take(hit.index);
		}
		// With weak relevance, sample across the document rather than assuming the start is enough.
		for (let i = 0; i < 5; i++) take(Math.floor(i * (segments.length - 1) / 4));
		return { text: [...picked].sort((a, b) => a[0] - b[0]).map(([, text]) => text).join('\n'), coverage: file.limited ? 'partial_source' : 'selected' };
	});
}
