import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

function worker() {
    const handlers = {};
    const stores = new Map([['unrelated-cache', new Map()], ['ud-upkp-public-v2', new Map([['/', new Response('private homepage')]])]]);
    let online = true;
    let networkResponse = new Response('network');
    let claimed = false;
    const caches = {
        keys: async () => [...stores.keys()],
        delete: async (key) => stores.delete(key),
        open: async (key) => {
            if (!stores.has(key)) stores.set(key, new Map());
            const store = stores.get(key);
            return {
                addAll: async (paths) => paths.forEach((path) => store.set(path, new Response(path === '/offline.html' ? 'offline' : 'asset'))),
                match: async (request) => store.get(typeof request === 'string' ? request : new URL(request.url).pathname)?.clone(),
                put: async (request, response) => store.set(new URL(typeof request === 'string' ? request : request.url, 'https://app.test').pathname, response),
            };
        },
    };
    vm.runInNewContext(readFileSync('public/sw.js', 'utf8'), {
        self: { location: { origin: 'https://app.test' }, addEventListener: (name, handler) => handlers[name] = handler,
            skipWaiting: async () => {}, clients: { claim: async () => claimed = true } },
        caches, URL, Response,
        fetch: async () => { if (!online) throw new TypeError('offline'); return networkResponse.clone(); },
    });
    return {
        stores,
        setOnline: (value) => online = value,
        setResponse: (value) => networkResponse = value,
        claimed: () => claimed,
        lifecycle: (name) => new Promise((resolve, reject) => handlers[name]({ waitUntil: (promise) => promise.then(resolve, reject) })),
        request: (path, options = {}) => {
            let response;
            handlers.fetch({ request: { url: new URL(path, 'https://app.test').href, method: 'GET', mode: 'cors', ...options }, waitUntil: () => {}, respondWith: (promise) => response = promise });
            return response;
        },
    };
}

test('upgrade removes old private homepage cache, preserves other applications', async () => {
    const app = worker();
    await app.lifecycle('install');
    await app.lifecycle('activate');
    assert.equal(app.stores.has('ud-upkp-public-v2'), false);
    assert.equal(app.stores.has('unrelated-cache'), true);
    assert.equal(app.claimed(), true);
    assert.equal(app.stores.get('ud-upkp-public-v5').has('/'), false);
});

test('all pages use network, offline navigation receives generic fallback only', async () => {
    const app = worker();
    await app.lifecycle('install');
    for (const path of ['/', '/peserta', '/admin', '/peserta/registrasi', '/login', '/dokumen/1']) {
        assert.equal(await (await app.request(path, { mode: 'navigate' })).text(), 'network');
        assert.equal(app.stores.get('ud-upkp-public-v5').has(path), false);
    }
    app.setOnline(false);
    assert.equal(await (await app.request('/peserta', { mode: 'navigate' })).text(), 'offline');
    app.stores.get('ud-upkp-public-v5').clear();
    assert.equal((await app.request('/', { mode: 'navigate' })).status, 503);
});

test('private requests, mutations, cross-origin and query assets are not intercepted', () => {
    const app = worker();
    for (const path of ['/peserta', '/dokumen/1', '/build/assets/app.js?secret=x', 'https://other.test/build/assets/app.js']) {
        assert.equal(app.request(path), undefined);
    }
    assert.equal(app.request('/peserta/registrasi', { method: 'POST' }), undefined);
});

test('static cache accepts assets but rejects HTML, errors and private responses', async () => {
    const app = worker();
    await app.lifecycle('install');
    for (const headers of [{ 'Content-Type': 'text/html' }, { 'Cache-Control': 'private' }, { 'Cache-Control': 'no-store' }]) {
        app.setResponse(new Response('sensitive', { headers }));
        await app.request('/build/assets/app.js');
        assert.equal(app.stores.get('ud-upkp-public-v5').has('/build/assets/app.js'), false);
    }
    app.setResponse(new Response('error', { status: 500 }));
    await app.request('/build/assets/app.js');
    assert.equal(app.stores.get('ud-upkp-public-v5').has('/build/assets/app.js'), false);
    app.setResponse(new Response('public-js', { headers: { 'Content-Type': 'text/javascript' } }));
    await app.request('/build/assets/app.js');
    app.setOnline(false);
    assert.equal(await (await app.request('/build/assets/app.js')).text(), 'public-js');
});

const pwaSource = readFileSync('resources/js/pwa.js', 'utf8').replace('export function', 'function');
function installUi({ ios = false, installed = false } = {}) {
    const events = {};
    const button = { hidden: true, disabled: false, addEventListener: (_, callback) => button.click = callback };
    const instructions = { hidden: true };
    const status = { textContent: '' };
    const panel = { hidden: true, querySelector: (selector) => selector === 'button' ? button : selector === '[role="status"]' ? status : instructions };
    const display = { matches: installed, addEventListener: (_, callback) => display.change = callback };
    vm.runInNewContext(`${pwaSource}\ninitializePwa();`, {
        window: { isSecureContext: true, matchMedia: () => display, addEventListener: (name, callback) => events[name] = callback },
        navigator: { serviceWorker: { register: async () => {} }, userAgent: ios ? 'iPhone' : 'Desktop', platform: '', maxTouchPoints: 0 },
        document: { readyState: 'complete', querySelector: () => panel },
    });
    return { panel, button, instructions, status, events };
}

test('install action only appears on supported browser and handles cancellation', async () => {
    const ui = installUi();
    assert.equal(ui.panel.hidden, true);
    let prompted = false;
    let prevented = false;
    ui.events.beforeinstallprompt({ preventDefault: () => prevented = true, prompt: async () => prompted = true, userChoice: Promise.resolve({ outcome: 'dismissed' }) });
    assert.equal(ui.panel.hidden, false);
    assert.equal(ui.button.hidden, false);
    await ui.button.click();
    assert.equal(prompted && prevented, true);
    assert.equal(ui.panel.hidden, true);
    assert.equal(ui.button.disabled, false);
});

test('install failures provide feedback; completed install hides the panel', async () => {
    const ui = installUi();
    ui.events.beforeinstallprompt({ preventDefault() {}, prompt: async () => { throw new Error('unavailable'); } });
    await ui.button.click();
    assert.match(ui.status.textContent, /belum tersedia/);
    assert.equal(ui.panel.hidden, false);
    assert.equal(ui.button.hidden, true);
    ui.events.appinstalled();
    assert.equal(ui.panel.hidden, true);
});

test('iOS shows instructions, installed applications show no install controls', () => {
    const ios = installUi({ ios: true });
    assert.equal(ios.panel.hidden, false);
    assert.equal(ios.instructions.hidden, false);
    assert.equal(ios.button.hidden, true);
    assert.equal(installUi({ ios: true, installed: true }).panel.hidden, true);
});


test('offline public pages use guest snapshots, private and unknown pages retain fallback', async () => {
    const app = worker();
    app.setResponse(new Response('guest information', { headers: { 'X-PWA-Public': '1' } }));
    await app.lifecycle('install');
    app.setOnline(false);
    for (const path of ['/', '/privasi']) {
        assert.equal(await (await app.request(path, { mode: 'navigate' })).text(), 'guest information');
    }
    for (const path of ['/peserta', '/admin', '/berkas/1', '/masuk', '/unknown', '/?account=1']) {
        assert.equal(await (await app.request(path, { mode: 'navigate' })).text(), 'offline');
    }
});
