const base = new URL('./', import.meta.url);
const maxFileBytes = 5 * 1024 * 1024;
const maxTextBytes = 256 * 1024;
const maxPdfPages = 40;

const decode = (data) => new TextDecoder('utf-8', { fatal: true }).decode(data);
const encoder = new TextEncoder();

export function fitPageText(text, budget) {
	const bytes = encoder.encode(text);
	if (bytes.length <= budget) return { text, bytes: bytes.length, limited: false };
	let end = Math.max(0, budget);
	while (end > 0 && (bytes[end] & 0xc0) === 0x80) end--;
	return { text: decode(bytes.subarray(0, end)).trimEnd(), bytes: end, limited: true };
}

async function readDocx(file, signal) {
	const xml = await readInWorker('docx', await file.arrayBuffer(), signal);
	signal.throwIfAborted();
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
		let partial = false;
		let page = 1;
		for (; page <= Math.min(pdf.numPages, maxPdfPages); page++) {
			signal.throwIfAborted();
			const content = await (await pdf.getPage(page)).getTextContent();
			const pageText = content.items.map((item) => typeof item.str === 'string' ? item.str + (item.hasEOL ? '\n' : ' ') : '').join('').trim();
			if (!pageText) { partial = true; continue; }
			const separator = units.length ? 2 : 0;
			const fitted = fitPageText(pageText, maxTextBytes - size - separator);
			if (fitted.text) {
				units.push({ position: 'p.' + page, text: fitted.text });
				size += separator + fitted.bytes;
			}
			if (fitted.limited) { partial = true; break; }
		}
		if (!units.length) throw new Error('pdf-no-text');
		return { units, limited: partial || page <= pdf.numPages };
	} catch (error) {
		if (error?.name === 'PasswordException') throw new Error('pdf-password');
		throw error;
	} finally {
		signal.removeEventListener('abort', abort);
		await task.destroy();
	}
}

// Read bounded container headers before the browser allocates a decoded bitmap.
export function screenshotDimensions(buffer, ext) {
	const view = new DataView(buffer);
	const len = view.byteLength;
	if (ext === 'png' && len >= 24 && view.getUint32(0) === 0x89504e47 && view.getUint32(4) === 0x0d0a1a0a && view.getUint32(12) === 0x49484452) {
		return [view.getUint32(16), view.getUint32(20)];
	}
	if (ext === 'webp' && len >= 30 && view.getUint32(0) === 0x52494646 && view.getUint32(8) === 0x57454250) {
		const chunk = view.getUint32(12);
		if (chunk === 0x56503858) {
			if (view.getUint8(20) & 2) throw new Error('invalid'); // Animated WebP is not a screenshot.
			const uint24 = i => view.getUint16(i, true) + (view.getUint8(i + 2) << 16);
			return [1 + uint24(24), 1 + uint24(27)];
		}
		if (chunk === 0x5650384c && view.getUint8(20) === 0x2f) {
			const bits = view.getUint32(21, true);
			return [1 + (bits & 0x3fff), 1 + ((bits >>> 14) & 0x3fff)];
		}
		if (chunk === 0x56503820 && view.getUint8(23) === 0x9d && view.getUint16(24) === 0x012a) {
			return [view.getUint16(26, true) & 0x3fff, view.getUint16(28, true) & 0x3fff];
		}
	}
	if ((ext === 'jpg' || ext === 'jpeg') && len >= 4 && view.getUint16(0) === 0xffd8) {
		let i = 2;
		while (i + 4 <= len && view.getUint8(i++) === 0xff) {
			while (i < len && view.getUint8(i) === 0xff) i++;
			if (i + 3 > len) break;
			const marker = view.getUint8(i++);
			const size = view.getUint16(i);
			if (marker === 0xda || marker === 0xd9 || size < 2 || i + size > len) break;
			if ([0xc0, 0xc1, 0xc2, 0xc3, 0xc5, 0xc6, 0xc7, 0xc9, 0xca, 0xcb, 0xcd, 0xce, 0xcf].includes(marker) && size >= 8) {
				return [view.getUint16(i + 5), view.getUint16(i + 3)];
			}
			i += size;
		}
	}
	throw new Error('invalid');
}

async function readScreenshot(file, signal, ext) {
	const [width, height] = screenshotDimensions(await file.arrayBuffer(), ext);
	if (!width || !height || width * height > 24000000) throw new Error('image-large');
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
	const reduced = await new Promise(resolve => canvas.toBlob(resolve, 'image/png'));
	if (!reduced) throw new Error('invalid');
	const bytes = await reduced.arrayBuffer();
	signal.throwIfAborted();
	const text = await readInWorker('ocr', bytes, signal);
	return text.replace(/(\p{Script=Han})[ \t]+(?=\p{Script=Han})/gu, '$1');
}

async function readInWorker(kind, bytes, signal) {
	signal.throwIfAborted();
	// The parent owns cancellation before any library initialization starts.
	const worker = new Worker(new URL('./extract-worker.mjs', base), { type: 'module' });
	let abort;
	try {
		signal.throwIfAborted();
		return await new Promise((resolve, reject) => {
			abort = () => reject(signal.reason);
			signal.addEventListener('abort', abort, { once: true });
			worker.onmessage = ({ data }) => typeof data === 'string' ? resolve(data) : reject(new Error('invalid'));
			worker.onerror = () => reject(new Error('invalid'));
			worker.postMessage({ kind, bytes }, [bytes]);
		});
	} finally {
		if (abort) signal.removeEventListener('abort', abort);
		worker.terminate();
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
		const result = await Promise.race([timeout, textFile ? file.arrayBuffer().then(decode) : screenshot ? readScreenshot(file, signal, ext) : ext === 'pdf' ? readPdf(file, signal) : readDocx(file, signal)]);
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
