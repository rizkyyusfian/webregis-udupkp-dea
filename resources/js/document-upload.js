export function initializeDocumentUploads() {
    const forms = [...document.querySelectorAll('[data-document-upload]')];
    const eligibilityIsStale = () => document.querySelector('[data-eligibility-stale]')?.hidden === false;
    const updateSubmitState = () => {
        const busy = forms.some((form) => form.dataset.uploading === 'true');
        document.querySelectorAll('[data-final-submission] button[type="submit"]').forEach((button) => button.disabled = busy || eligibilityIsStale());
    };
    forms.forEach((form) => form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (form.dataset.uploading === 'true' || !form.reportValidity()) return;
        const row = form.closest('[data-document-row]');
        const input = form.querySelector('input[type="file"]');
        const button = form.querySelector('button[type="submit"]');
        const feedback = row.querySelector('[data-upload-feedback]');
        if (input.files[0]?.size > 2 * 1024 * 1024) {
            input.setAttribute('aria-invalid', 'true');
            input.classList.add('is-invalid');
            feedback.classList.add('text-danger');
            feedback.textContent = 'Ukuran berkas tidak boleh melebihi 2 MB.';
            return;
        }
        const originalLabel = button.textContent;
        const body = new FormData(form);
        form.dataset.uploading = 'true';
        form.setAttribute('aria-busy', 'true');
        button.disabled = input.disabled = true;
        button.textContent = 'Mengunggah…';
        feedback.classList.remove('text-danger');
        feedback.textContent = 'Mengunggah dokumen…';
        input.removeAttribute('aria-invalid');
        input.classList.remove('is-invalid');
        updateSubmitState();
        try {
            const response = await fetch(form.action, {method: 'POST', body, headers: {Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest'}});
            if (response.status === 401 || response.status === 419 || response.redirected) {
                throw new Error('Sesi Anda berakhir. Muat ulang halaman dan masuk kembali sebelum mengunggah.');
            }
            if (!response.headers.get('content-type')?.includes('application/json')) throw new Error('Hasil unggah belum dapat dikonfirmasi. Muat ulang halaman untuk memeriksa berkas sebelum mencoba lagi.');
            const result = await response.json();
            if (!response.ok) {
                if (response.status === 422) {
                    input.setAttribute('aria-invalid', 'true');
                    input.classList.add('is-invalid');
                    throw new Error(Object.values(result.errors || {}).flat().join(' ') || 'Dokumen belum dapat diunggah. Periksa berkas Anda.');
                }
                throw new Error(response.status === 403 ? 'Anda tidak dapat mengunggah dokumen ini. Muat ulang halaman untuk memeriksa status pengajuan.' : 'Hasil unggah belum dapat dikonfirmasi. Muat ulang halaman untuk memeriksa berkas sebelum mencoba lagi.');
            }
            const file = result.document;
            if (!file?.download_url) throw new Error('Hasil unggah belum dapat dikonfirmasi. Muat ulang halaman untuk memeriksa berkas.');
            row.classList.add('document-row--uploaded');
            const state = row.querySelector('[data-document-state]');
            state.classList.add('document-state--success');
            state.textContent = 'Sudah diunggah';
            row.querySelector('[data-document-name]').textContent = file.name;
            row.querySelector('[data-document-version]').textContent = `Versi ${file.version}`;
            row.querySelector('[data-document-link]').href = file.preview_url || file.download_url;
            row.querySelector('[data-document-link]').setAttribute('aria-label', `${file.preview_url ? 'Pratinjau' : 'Unduh'} ${file.name} (tab baru)`);
            row.querySelector('[data-document-link-label]').textContent = file.preview_url ? 'Pratinjau' : 'Unduh dokumen';
            row.querySelector('[data-document-preview]').hidden = false;
            const history = row.querySelector('[data-document-history]');
            if (history) {
                history.querySelectorAll('[data-current-version]').forEach((marker) => marker.remove());
                const entry = document.createElement('li');
                entry.textContent = `Versi ${file.version} `;
                const marker = document.createElement('strong');
                marker.dataset.currentVersion = '';
                marker.textContent = '(terbaru)';
                entry.append(marker);
                history.prepend(entry);
            }
            input.value = '';
            button.textContent = 'Ganti dokumen';
            feedback.textContent = '';
        } catch (error) {
            button.textContent = originalLabel;
            feedback.classList.add('text-danger');
            feedback.textContent = error instanceof TypeError ? 'Koneksi terputus. Muat ulang halaman untuk memeriksa berkas sebelum mencoba lagi.' : error.message;
        } finally {
            form.dataset.uploading = 'false';
            form.removeAttribute('aria-busy');
            button.disabled = input.disabled = eligibilityIsStale();
            updateSubmitState();
        }
    }));
}
