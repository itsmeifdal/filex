<script>
    // Keep each PHP response below the web server's dynamic response size limit.
    const archiveChunkSize = 8 * 1024 * 1024;

    document.addEventListener('click', async (event) => {
        const link = event.target.closest('[data-archive-download]');

        if (!link) {
            return;
        }

        event.preventDefault();

        if (link.dataset.busy === 'true') {
            return;
        }

        const status = document.querySelector(`[data-archive-status="${link.dataset.archiveDownload}"]`);
        const setStatus = (message) => {
            if (status) {
                status.textContent = message;
            }
        };
        let writer;

        link.dataset.busy = 'true';
        link.setAttribute('aria-disabled', 'true');

        try {
            // Call the picker while the click still has user activation.
            const handle = window.showSaveFilePicker
                ? await window.showSaveFilePicker({
                    suggestedName: link.dataset.archiveName,
                    types: [{ description: 'ZIP archive', accept: { 'application/zip': ['.zip'] } }],
                })
                : null;

            setStatus('Menyiapkan ZIP…');
            const manifestResponse = await fetch(`${link.href}?manifest=1`, { credentials: 'same-origin' });

            if (!manifestResponse.ok) {
                throw new Error(`Server mengembalikan HTTP ${manifestResponse.status}.`);
            }

            const { name, size } = await manifestResponse.json();

            if (!Number.isSafeInteger(size) || size < 1 || typeof name !== 'string') {
                throw new Error('Informasi ukuran arsip tidak valid.');
            }

            if (handle) {
                writer = await handle.createWritable();
            }

            const parts = [];

            for (let start = 0; start < size; start += archiveChunkSize) {
                const end = Math.min(start + archiveChunkSize, size) - 1;
                const response = await fetch(link.href, {
                    credentials: 'same-origin',
                    headers: { Range: `bytes=${start}-${end}` },
                });
                const range = response.headers.get('Content-Range');

                if (response.status !== 206 || range !== `bytes ${start}-${end}/${size}`) {
                    throw new Error(`Potongan arsip tidak valid (HTTP ${response.status}).`);
                }

                const part = await response.blob();

                if (part.size !== end - start + 1) {
                    throw new Error('Ukuran potongan arsip tidak sesuai.');
                }

                if (writer) {
                    await writer.write(part);
                } else {
                    parts.push(part);
                }

                setStatus(`${Math.round(((end + 1) / size) * 100)}%`);
            }

            if (writer) {
                await writer.close();
                writer = null;
            } else {
                const url = URL.createObjectURL(new Blob(parts, { type: 'application/zip' }));
                const downloadLink = document.createElement('a');
                downloadLink.href = url;
                downloadLink.download = name;
                downloadLink.click();
                setTimeout(() => URL.revokeObjectURL(url), 60_000);
            }

            setStatus('Selesai');
        } catch (error) {
            if (writer) {
                await writer.abort().catch(() => {});
            }

            setStatus(error.name === 'AbortError' ? 'Dibatalkan' : `Gagal: ${error.message}`);
        } finally {
            delete link.dataset.busy;
            link.removeAttribute('aria-disabled');
        }
    });
</script>
