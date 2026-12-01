async function docxXml(data) {
	const bytes = new Uint8Array(data);
	if (bytes[0] !== 0x50 || bytes[1] !== 0x4b || bytes[2] !== 3 || bytes[3] !== 4) throw new Error('invalid');
	const { unzipSync } = await import('./lib/fflate.mjs');
	const part = 'word/document.xml';
	let found = false;
	const files = unzipSync(bytes, { filter: ({ name, size, originalSize }) => {
		if (name !== part) return false;
		if (found || size > 1024 * 1024 || originalSize > 1024 * 1024) throw new Error('large');
		found = true;
		return true;
	} });
	if (!files[part] || files[part].length > 1024 * 1024) throw new Error('invalid');
	return new TextDecoder('utf-8', { fatal: true }).decode(files[part]);
}

self.onmessage = async ({ data: { kind, bytes } }) => {
	let worker;
	try {
		if (kind === 'docx') {
			self.postMessage(await docxXml(bytes));
			return;
		}
		if (kind !== 'ocr') return;
		const { default: tesseract } = await import('./lib/tesseract.mjs');
		worker = await tesseract.createWorker(['chi_sim', 'eng'], 1, {
			workerPath: new URL('./lib/ocr/worker.min.js', import.meta.url).href,
			corePath: new URL('./lib/ocr/tesseract-core-lstm.wasm.js', import.meta.url).href,
			langPath: new URL('./lib/ocr', import.meta.url).href,
			workerBlobURL: false,
			cacheMethod: 'none',
			errorHandler: () => self.postMessage(null),
		});
		const result = await worker.recognize(new Uint8Array(bytes));
		self.postMessage(result.data.text);
	} catch (_) {
		self.postMessage(null);
	} finally {
		await worker?.terminate();
	}
};
