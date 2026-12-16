import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { runInNewContext } from 'node:vm';

const script = readFileSync(new URL('../../resources/views/partials/working-group-archive-script.blade.php', import.meta.url), 'utf8')
    .replace(/^<script>\s*/, '')
    .replace(/\s*<\/script>\s*$/, '');

test('writes a large archive in verified ranges to one file', async () => {
    const size = 8 * 1024 * 1024 + 3;
    const requests = [];
    const writes = [];
    const status = { textContent: '' };
    const link = {
        href: 'https://example.test/working-groups/4/archive',
        dataset: { archiveDownload: '4', archiveName: 'PMKP.zip' },
        setAttribute() {},
        removeAttribute() {},
    };
    let clickHandler;
    let closed = false;

    const document = {
        addEventListener(name, handler) {
            assert.equal(name, 'click');
            clickHandler = handler;
        },
        querySelector() { return status; },
    };
    const window = {
        showSaveFilePicker: async () => ({
            createWritable: async () => ({
                write: async (part) => writes.push(part.size),
                close: async () => { closed = true; },
                abort: async () => {},
            }),
        }),
    };
    const fetch = async (url, options) => {
        if (url.endsWith('?manifest=1')) {
            return { ok: true, json: async () => ({ name: 'PMKP.zip', size }) };
        }

        const range = options.headers.Range;
        requests.push(range);
        const [start, end] = range.slice(6).split('-').map(Number);

        return {
            status: 206,
            headers: { get: () => `bytes ${start}-${end}/${size}` },
            blob: async () => new Blob([new Uint8Array(end - start + 1)]),
        };
    };

    runInNewContext(script, { document, window, fetch, Blob, URL, setTimeout });
    await clickHandler({ target: { closest: () => link }, preventDefault() {} });

    assert.deepEqual(requests, ['bytes=0-8388607', 'bytes=8388608-8388610']);
    assert.deepEqual(writes, [8388608, 3]);
    assert.equal(closed, true);
    assert.equal(status.textContent, 'Selesai');
});

test('downloads the ZIP through a browser link when the file picker is unavailable', async () => {
    const size = 3;
    const status = { textContent: '' };
    const link = {
        href: 'https://example.test/working-groups/5/archive',
        dataset: { archiveDownload: '5', archiveName: 'PPI.zip' },
        setAttribute() {},
        removeAttribute() {},
    };
    const downloadLink = { clickCount: 0, click() { this.clickCount++; } };
    const requests = [];
    let clickHandler;
    let revokedUrl;

    const document = {
        addEventListener(name, handler) { clickHandler = handler; },
        querySelector() { return status; },
        createElement(name) {
            assert.equal(name, 'a');
            return downloadLink;
        },
    };
    const fetch = async (url, options) => {
        if (url.endsWith('?manifest=1')) {
            return { ok: true, json: async () => ({ name: 'PPI.zip', size }) };
        }

        requests.push(options.headers.Range);
        return {
            status: 206,
            headers: { get: () => 'bytes 0-2/3' },
            blob: async () => new Blob([new Uint8Array(size)]),
        };
    };
    const URL = {
        createObjectURL(blob) {
            assert.equal(blob.size, size);
            return 'blob:archive';
        },
        revokeObjectURL(url) { revokedUrl = url; },
    };

    runInNewContext(script, {
        document, window: {}, fetch, Blob, URL,
        setTimeout(callback) { callback(); },
    });
    await clickHandler({ target: { closest: () => link }, preventDefault() {} });

    assert.deepEqual(requests, ['bytes=0-2']);
    assert.equal(downloadLink.href, 'blob:archive');
    assert.equal(downloadLink.download, 'PPI.zip');
    assert.equal(downloadLink.clickCount, 1);
    assert.equal(revokedUrl, 'blob:archive');
    assert.equal(status.textContent, 'Selesai');
});
