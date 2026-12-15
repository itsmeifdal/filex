import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import { runInNewContext } from 'node:vm';

const script = readFileSync(new URL('../../public/js/working-group-archive-download.js', import.meta.url), 'utf8');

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
