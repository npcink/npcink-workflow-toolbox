import tesseract from './lib/tesseract.mjs';

self.onmessage = async ({ data }) => {
	let worker;
	try {
		worker = await tesseract.createWorker(['chi_sim', 'eng'], 1, {
			workerPath: new URL('./lib/ocr/worker.min.js', import.meta.url).href,
			corePath: new URL('./lib/ocr/tesseract-core-lstm.wasm.js', import.meta.url).href,
			langPath: new URL('./lib/ocr', import.meta.url).href,
			workerBlobURL: false,
			cacheMethod: 'none',
			errorHandler: () => self.postMessage(null),
		});
		const result = await worker.recognize(new Uint8Array(data));
		self.postMessage(result.data.text);
	} catch (_) {
		self.postMessage(null);
	} finally {
		await worker?.terminate();
	}
};
