// existing-checked: tests/accept-all-sync-check.mjs - that check drives the block
// checkout script against a WooCommerce store stand-in; the consent banner needs
// a DOM with focus, which nothing else in tests/ provides.
//
// 1.59.2: while the cookie banner was open, Escape anywhere on the page declined
// consent and closed the banner, because the keydown listener sits on document
// in the capture phase. A visitor pressing Escape to close the shop menu or a
// mobile drawer rejected all cookies and the menu stayed open. Run against
// 1.59.2's build, case 1 fails.
//
// Run after `npm run build`: node tests/consent-escape-check.mjs [path/to/frontend-consent.js]
import { readFileSync } from 'node:fs';
import assert from 'node:assert';
import { JSDOM } from 'jsdom';

const file = process.argv[2] ?? new URL('../build/frontend-consent.js', import.meta.url);
const source = readFileSync(file, 'utf8');

async function page() {
	const dom = new JSDOM(
		`<button id="menu">Menu</button>
		<div id="polski-consent-banner" hidden>
			<button data-polski-consent-action="reject">Reject</button>
			<button data-polski-consent-action="accept">Accept</button>
		</div>`,
		{ runScripts: 'outside-only', url: 'https://shop.test/' },
	);
	const w = dom.window;
	w.fetch = () => Promise.resolve({ ok: true });
	w.polskiConsent = {
		cookie: 'polski_consent',
		event: 'polskiConsentChange',
		version: 'v1',
		categories: ['necessary', 'analytics'],
		consentMode: false,
		consentModeMap: {},
		restUrl: 'https://shop.test/wp-json/polski/v1/consent',
		nonce: 'n',
	};
	w.eval(source);
	if (w.document.readyState === 'loading') {
		await new Promise((resolve) => w.document.addEventListener('DOMContentLoaded', resolve));
	}
	return w;
}

function escape(w) {
	w.document.activeElement.dispatchEvent(
		new w.KeyboardEvent('keydown', { key: 'Escape', bubbles: true, cancelable: true }),
	);
}

// 1. Escape with focus outside the banner (site menu) leaves consent alone.
{
	const w = await page();
	const banner = w.document.getElementById('polski-consent-banner');
	assert.ok(!banner.hasAttribute('hidden'), 'banner opens on first visit');
	w.document.getElementById('menu').focus();
	escape(w);
	assert.ok(!banner.hasAttribute('hidden'), 'Escape outside the banner closed it');
	assert.ok(!w.document.cookie.includes('polski_consent'), 'Escape outside the banner recorded a choice');
}

// 2. Escape inside the banner still declines and closes it.
{
	const w = await page();
	const banner = w.document.getElementById('polski-consent-banner');
	banner.querySelector('button').focus();
	escape(w);
	assert.ok(banner.hasAttribute('hidden'), 'Escape inside the banner did not close it');
	assert.ok(w.document.cookie.includes('polski_consent'), 'Escape inside the banner did not record the decline');
}

console.log('consent-escape-check: OK');
