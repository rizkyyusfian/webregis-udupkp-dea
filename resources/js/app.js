import './bootstrap';
import 'bootstrap';
import '../css/app.scss';

if ('serviceWorker' in navigator && window.location.protocol !== 'file:') {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js'));
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelector('[role="alert"][tabindex="-1"]')?.focus();

    const registrationForm = document.querySelector('[data-registration-form]');

    if (registrationForm) {
        const status = {
            set textContent(message) {
                document.querySelectorAll('[data-autosave-status]').forEach((region) => { region.textContent = message; });
            },
        };
        const submitButton = document.querySelector('[data-submit-registration]');
        const category = registrationForm.querySelector('#registration-category');
        const level = registrationForm.querySelector('#registration-level');
        const levelGroup = registrationForm.querySelector('[data-upkp-level]');
        let autosaveTimer;
        let saveQueue = Promise.resolve(true);
        let committing = false;
        let nativeSubmit = false;

        const toggleLevel = () => {
            const isUpkp = category?.selectedOptions[0]?.dataset.code === 'upkp';
            levelGroup.hidden = !isUpkp;
            level.required = isUpkp;
            if (!isUpkp) level.value = '';
        };
        const save = (interactive = false) => {
            // Serialize writes so an older response cannot overwrite newer input.
            saveQueue = saveQueue.then(async () => {
                if (!(interactive ? registrationForm.reportValidity() : registrationForm.checkValidity())) {
                    status.textContent = 'Lengkapi pilihan wajib agar draf dapat disimpan.';
                    return false;
                }
                status.textContent = 'Menyimpan draf…';
                try {
                    const payload = new FormData(registrationForm);
                    const fingerprint = new URLSearchParams(payload).toString();
                    const response = await fetch(registrationForm.action, {
                        method: 'POST',
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body: payload,
                    });
                    if (!response.ok) {
                        const error = await response.json().catch(() => null);
                        throw new Error(error?.errors ? Object.values(error.errors).flat().join(' ') : 'Periksa koneksi atau muat ulang halaman jika sesi berakhir.');
                    }
                    const result = await response.json();
                    registrationForm.dataset.savedFingerprint = fingerprint;
                    submitButton.formAction = result.submit_url;
                    const scopeChanged = !registrationForm.dataset.registrationId
                        || registrationForm.dataset.categoryId !== category.value
                        || (registrationForm.dataset.levelId || '') !== (level.value || '');
                    if (fingerprint !== new URLSearchParams(new FormData(registrationForm)).toString()) {
                        status.textContent = 'Perubahan terbaru belum tersimpan.';
                        return true;
                    }
                    if (scopeChanged) {
                        status.textContent = 'Draf tersimpan. Memperbarui daftar dokumen…';
                        window.location.reload();
                        return false;
                    }
                    status.textContent = `Draf tersimpan pada ${new Date(result.saved_at).toLocaleTimeString('id-ID', { timeZone: 'Asia/Jayapura' })} WIT.`;
                    return true;
                } catch (error) {
                    status.textContent = `Draf belum tersimpan. ${error.message} Gunakan Simpan draf untuk mencoba kembali.`;
                    return false;
                }
            });
            return saveQueue;
        };
        const setBusy = (disabled) => {
            registrationForm.setAttribute('aria-busy', String(disabled));
            submitButton.disabled = disabled;
        };
        registrationForm.addEventListener('input', () => {
            if (committing) return;
            clearTimeout(autosaveTimer);
            status.textContent = 'Perubahan belum tersimpan.';
            autosaveTimer = setTimeout(() => save(), 800);
        });
        registrationForm.addEventListener('submit', async (event) => {
            if (nativeSubmit) { nativeSubmit = false; return; }
            event.preventDefault();
            if (committing) return;
            const finalSubmission = event.submitter === submitButton;
            if (!finalSubmission) document.querySelector('#truth-declaration').setCustomValidity('');
            const declaration = document.querySelector('#truth-declaration');
            if (finalSubmission && !declaration.checked) {
                declaration.setCustomValidity('Setujui pernyataan kebenaran data sebelum mengirim.');
                declaration.reportValidity();
                declaration.setCustomValidity('');
                return;
            }
            committing = true;
            clearTimeout(autosaveTimer);
            setBusy(true);
            let saved = await save(true);
            while (saved && registrationForm.dataset.savedFingerprint !== new URLSearchParams(new FormData(registrationForm)).toString()) {
                saved = await save(true);
            }
            if (saved && finalSubmission) {
                nativeSubmit = true;
                submitButton.disabled = false;
                submitButton.textContent = 'Mengirim…';
                registrationForm.requestSubmit(submitButton);
            } else {
                committing = false;
                setBusy(false);
            }
        });
        document.querySelectorAll('#registration-documents form').forEach((uploadForm) => {
            let uploadReady = false;
            uploadForm.addEventListener('submit', async (event) => {
                if (uploadReady) return;
                event.preventDefault();
                if (committing) return;
                committing = true;
                clearTimeout(autosaveTimer);
                document.querySelector('#truth-declaration').setCustomValidity('');
                setBusy(true);
                const saved = await save(true);
                if (saved && registrationForm.dataset.savedFingerprint === new URLSearchParams(new FormData(registrationForm)).toString()) {
                    uploadReady = true;
                    uploadForm.requestSubmit(event.submitter);
                } else {
                    committing = false;
                    setBusy(false);
                }
            });
        });
        document.querySelector('#truth-declaration')?.addEventListener('change', (event) => event.target.setCustomValidity(''));
        category?.addEventListener('change', toggleLevel);
        toggleLevel();
    }

    const profileForm = document.querySelector('[data-profile-form]');

    if (!profileForm) {
        return;
    }

    const toggleProfileFields = () => {
        const origin = profileForm.querySelector('[name="origin_type"]:checked')?.value;
        const holdsPosition = profileForm.querySelector('[name="holds_position"]:checked')?.value === '1';
        const institution = profileForm.querySelector('#institution_id');
        const workUnit = profileForm.querySelector('#work_unit_id');

        profileForm.querySelectorAll('[data-sorong-fields]').forEach((group) => {
            group.hidden = origin !== 'sorong';
            group.querySelectorAll('select').forEach((field) => field.required = origin === 'sorong');
        });
        profileForm.querySelectorAll('[data-outside-fields]').forEach((group) => {
            group.hidden = origin !== 'outside';
            group.querySelectorAll('input').forEach((field) => field.required = origin === 'outside');
        });
        profileForm.querySelectorAll('[data-position-detail]').forEach((group) => {
            group.hidden = !holdsPosition;
            group.querySelectorAll('input').forEach((field) => field.required = holdsPosition);
        });

        if (institution && workUnit) {
            Array.from(workUnit.options).forEach((option) => {
                if (option.value) {
                    option.hidden = option.dataset.institution !== institution.value;
                }
            });

            if (workUnit.selectedOptions[0]?.hidden) {
                workUnit.value = '';
            }
        }
    };

    profileForm.addEventListener('change', (event) => {
        if (['origin_type', 'holds_position', 'institution_id'].includes(event.target.name)) {
            toggleProfileFields();
        }
    });
    toggleProfileFields();
});
