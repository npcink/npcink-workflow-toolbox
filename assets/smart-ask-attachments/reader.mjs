const base = new URL('./', import.meta.url);
const maxFileBytes = 5 * 1024 * 1024;
const maxTextBytes = 256 * 1024;
const maxPdfPages = 40;

const decode = (data) => new TextDecoder('utf-8', { fatal: true }).decode(data);

async function readDocx(file) {
	const { unzipSync } = await import('./lib/fflate.mjs');
	const bytes = new Uint8Array(await file.arrayBuffer());
	if (bytes[0] !== 0x50 || bytes[1] !== 0x4b || bytes[2] !== 3 || bytes[3] !== 4) throw new Error('invalid');
	const part = 'word/document.xml';
	let found = false;
	const files = unzipSync(bytes, { filter: ({ name, size, originalSize }) => {
		if (name !== part) return false;
		if (found || size > 1024 * 1024 || originalSize > 1024 * 1024) throw new Error('large');
		found = true;
		return true;
	} });
	if (!files[part]) throw new Error('invalid');
	const xml = decode(files[part]);
	if (/<!DOCTYPE/i.test(xml)) throw new Error('invalid');
	const document = new DOMParser().parseFromString(xml, 'application/xml');
	const root = document.documentElement;
	const namespace = root.namespaceURI;
	if (root.localName !== 'document' || !['http://schemas.openxmlformats.org/wordprocessingml/2006/main', 'http://purl.oclc.org/ooxml/wordprocessingml/main'].includes(namespace)) throw new Error('invalid');
	const body = root.getElementsByTagNameNS(namespace, 'body')[0];
	if (!body) throw new Error('invalid');
	// Read the document body only. Package relationships, metadata and macros are never opened.
	return Array.from(body.getElementsByTagNameNS(namespace, 'p'), (paragraph) =>
		Array.from(paragraph.getElementsByTagNameNS(namespace, 't'), (run) => run.textContent).join('')
	).filter(Boolean).join('\n');
}

async function readPdf(file, signal) {
	const pdfjs = await import('./lib/pdf.min.mjs');
	signal.throwIfAborted();
	pdfjs.GlobalWorkerOptions.workerSrc = new URL('./lib/pdf.worker.min.mjs', base).href;
	const data = await file.arrayBuffer();
	signal.throwIfAborted();
	const task = pdfjs.getDocument({
		data,
		cMapUrl: new URL('./lib/cmaps/', base).href,
		cMapPacked: true,
		standardFontDataUrl: new URL('./lib/standard_fonts/', base).href,
		useSystemFonts: false,
		useWasm: false,
		enableXfa: false,
		isEvalSupported: false,
	});
	const abort = () => task.destroy().catch(() => {});
	signal.addEventListener('abort', abort, { once: true });
	try {
		const pdf = await task.promise;
		const units = [];
		let size = 0;
		const encoder = new TextEncoder();
		let page = 1;
		for (; page <= Math.min(pdf.numPages, maxPdfPages); page++) {
			signal.throwIfAborted();
			const content = await (await pdf.getPage(page)).getTextContent();
			const pageText = content.items.map((item) => typeof item.str === 'string' ? item.str + (item.hasEOL ? '\n' : ' ') : '').join('').trim();
			size += encoder.encode(pageText).length;
			if (size > maxTextBytes) break;
			if (pageText) units.push({ position: 'p.' + page, text: pageText });
		}
		if (!units.length) throw new Error('pdf-no-text');
		return { units, limited: page <= pdf.numPages || units.length < page - 1 };
	} catch (error) {
		if (error?.name === 'PasswordException') throw new Error('pdf-password');
		throw error;
	} finally {
		signal.removeEventListener('abort', abort);
		await task.destroy();
	}
}

async function readScreenshot(file, signal) {
	const { default: tesseract } = await import('./lib/tesseract.mjs');
	signal.throwIfAborted();
	const image = await createImageBitmap(file);
	const canvas = document.createElement('canvas');
	try {
		signal.throwIfAborted();
		if (image.width * image.height > 24000000) throw new Error('image-large');
		const scale = Math.min(1, 2800 / Math.max(image.width, image.height));
		canvas.width = Math.max(1, Math.round(image.width * scale));
		canvas.height = Math.max(1, Math.round(image.height * scale));
		const ctx = canvas.getContext('2d', { alpha: false });
		ctx.fillStyle = '#fff';
		ctx.fillRect(0, 0, canvas.width, canvas.height);
		ctx.drawImage(image, 0, 0, canvas.width, canvas.height);
	} finally {
		image.close();
	}
	const worker = await tesseract.createWorker(['chi_sim', 'eng'], 1, {
		workerPath: new URL('./lib/ocr/worker.min.js', base).href,
		corePath: new URL('./lib/ocr/tesseract-core-lstm.wasm.js', base).href,
		langPath: new URL('./lib/ocr', base).href,
		workerBlobURL: false,
		cacheMethod: 'none',
		errorHandler: () => {},
	});
	const abort = () => worker.terminate();
	signal.addEventListener('abort', abort, { once: true });
	try {
		signal.throwIfAborted();
		const { data } = await worker.recognize(canvas);
		return data.text.replace(/(\p{Script=Han})[ \t]+(?=\p{Script=Han})/gu, '$1');
	} finally {
		signal.removeEventListener('abort', abort);
		await worker.terminate();
	}
}

export async function readAttachment(file) {
	const ext = /\.([a-z0-9]+)$/i.exec(file.name)?.[1].toLowerCase();
	const textFile = ['txt', 'log', 'md', 'csv', 'json'].includes(ext);
	const screenshot = ['png', 'jpg', 'jpeg', 'webp'].includes(ext);
	if (ext === 'doc') throw new Error('legacy-word');
	if (!textFile && !screenshot && ext !== 'pdf' && ext !== 'docx') throw new Error('format');
	if (file.size > (textFile ? maxTextBytes : maxFileBytes)) throw new Error(textFile ? 'text-large' : 'large');
	const signal = AbortSignal.timeout(45000);
	let onAbort;
	const timeout = new Promise((_, reject) => {
		onAbort = () => reject(new Error('timeout'));
		signal.addEventListener('abort', onAbort, { once: true });
	});
	try {
		const result = await Promise.race([timeout, textFile ? file.arrayBuffer().then(decode) : screenshot ? readScreenshot(file, signal) : ext === 'pdf' ? readPdf(file, signal) : readDocx(file)]);
		const text = typeof result === 'string' ? result : result.units.map(unit => unit.text).join('\n\n');
		if (!text || /[\u0000-\u0008\u000b\u000c\u000e-\u001f]/.test(text)) throw new Error('invalid');
		if (new TextEncoder().encode(text).length > maxTextBytes) throw new Error('large');
		const units = typeof result === 'string' ? text.split(/\r\n?|\n/).map((line, i) => ({ position: (ext === 'docx' ? 'para.' : 'line ') + (i + 1), text: line.trim() })).filter(unit => unit.text) : result.units;
		if (!units.length) throw new Error('invalid');
		return { text: text.trim(), units, limited: screenshot || Boolean(result.limited), kind: ext };
	} finally {
		signal.removeEventListener('abort', onAbort);
	}
}
