#!/usr/bin/env node
/**
 * Browser fixture smoke for the hardened operator flows in admin.js.
 *
 * Loads the real admin JavaScript in a small DOM with mocked REST responses and
 * verifies the review guards added by the UX hardening pass:
 *   1. Stale optimization controls cannot initiate writes.
 *   2. Whole-batch restore reports per-item failures as an error instead of
 *      claiming universal success.
 * No WordPress, Cloud, Adapter, or Core records are created.
 */

import { createRequire } from 'node:module';
import { existsSync } from 'node:fs';
import { pathToFileURL } from 'node:url';
import { resolve } from 'node:path';

function pass(message) {
	console.log(`PASS: ${message}`);
}

function fail(message) {
	console.error(`FAIL: ${message}`);
	process.exit(1);
}

function assert(condition, message) {
	if (!condition) {
		fail(message);
	}
	pass(message);
}

async function loadPlaywright() {
	try {
		return await import('playwright');
	} catch (error) {
		const require = createRequire(import.meta.url);
		const paths = String(process.env.NODE_PATH || '').split(':').filter(Boolean);
		try {
			const resolved = require.resolve('playwright', { paths });
			const module = await import(pathToFileURL(resolved).href);
			return module.chromium ? module : module.default;
		} catch (fallbackError) {
			fail(`Playwright is not available. Install it or set NODE_PATH to the bundled runtime. ${fallbackError.message || error.message}`);
		}
	}
}

const { chromium } = await loadPlaywright();
const browserOptions = {
	headless: process.env.HEADLESS !== '0',
};
const chrome = '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome';
if (process.env.BROWSER_EXECUTABLE) {
	browserOptions.executablePath = process.env.BROWSER_EXECUTABLE;
} else if (existsSync(chrome)) {
	browserOptions.executablePath = chrome;
}

const browser = await chromium.launch(browserOptions);
try {
	const page = await browser.newPage();
	page.on('pageerror', (error) => fail(`Fixture page error: ${String(error).slice(0, 400)}`));
	await page.setContent(`
		<!doctype html>
		<html>
			<body>
				<form data-toolbox-media-derivative>
					<div class="npcink-toolbox__result is-empty" hidden></div>
					<button type="button" data-toolbox-submit-media-batch-proposals>Start optimization</button>
					<section data-toolbox-media-batch-history></section>
				</form>
			</body>
		</html>
	`);
	await page.evaluate(() => {
		window.wp = { i18n: { __: (text) => String(text) } };
		window.NpcinkToolbox = {
			restUrl: 'https://fixture.local/wp-json/npcink-toolbox/v1',
			adapterRestUrl: 'https://fixture.local/wp-json/npcink-openclaw-adapter/v1',
			nonce: 'fixture',
			labels: { running: 'Running...', error: 'Request failed.' },
		};
		window.__uxSmokeRequests = [];
		const jsonResponse = (status, body) => Promise.resolve({
			ok: status >= 200 && status < 300,
			status,
			json: () => Promise.resolve(body),
		});
		const batchShape = (items) => ({
			batch_id: 'media_opt_fixture',
			manifest_digest: 'fixture-digest',
			status: 'completed',
			items,
			summary: { success: 0, skipped: 0, failed: 0, bytes_saved: 0 },
		});
		window.fetch = async (url, options) => {
			const requestUrl = String(url);
			window.__uxSmokeRequests.push({
				url: requestUrl,
				method: String(options && options.method || 'GET'),
				body: String(options && options.body || ''),
			});
			if (requestUrl.endsWith('/media-optimization-batches/current')) {
				return jsonResponse(200, batchShape([
					{ attachment_id: 101, title: 'first.png', status: 'completed' },
					{ attachment_id: 102, title: 'second.png', status: 'completed' },
				]));
			}
			if (/items\/101\/restore$/.test(requestUrl)) {
				return jsonResponse(500, { code: 'fixture_restore_failed', message: 'Fixture restore failure.' });
			}
			if (/items\/102\/restore$/.test(requestUrl)) {
				return jsonResponse(200, batchShape([]));
			}
			return jsonResponse(200, { status: 'completed' });
		};
	});
	await page.addScriptTag({ path: resolve('assets/admin.js') });

	const resultText = () => page.evaluate(() => {
		const node = document.querySelector('.npcink-toolbox__result');
		return node ? node.textContent : '';
	});

	// Stale markup cannot start a run, even on repeated clicks.
	let dialogs = [];
	page.on('dialog', async (dialog) => {
		dialogs.push(dialog.type());
		await dialog.accept();
	});
	await page.dblclick('[data-toolbox-submit-media-batch-proposals]');
	assert(dialogs.length === 0, 'Retired optimization controls do not ask for confirmation.');
	assert(await page.evaluate(() => window.__uxSmokeRequests.every(({ method }) => method === 'GET')), 'Retired controls cannot submit a run.');
	// A failing whole-batch restore reports the failing item as an error.
	dialogs = [];
	page.removeAllListeners('dialog');
	page.on('dialog', async (dialog) => {
		dialogs.push({ type: dialog.type(), message: dialog.message() });
		await dialog.accept().catch(() => {});
	});
	await page.click('[data-toolbox-restore-media-batch-all]');
	await page.getByText(/could not be restored: first\.png/).waitFor({ timeout: 3000 });
	assert(dialogs.length === 1 && dialogs[0].message.includes('2'), 'Whole-batch restore confirms the exact item count before running.');
	const restoreOutcome = await resultText();
	assert(restoreOutcome.includes('1') && restoreOutcome.toLowerCase().includes('could not be restored'), 'A failing whole-batch restore reports the per-item failure count instead of claiming success.');
	assert((await page.evaluate(() => window.__uxSmokeRequests.filter((request) => /\/restore$/.test(request.url)).length)) === 2, 'Both restore attempts were made despite the isolated failure.');
	pass('UX hardening browser fixture smoke completed.');
} finally {
	await browser.close();
}
