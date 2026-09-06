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
        const status = registrationForm.querySelector('[data-autosave-status]');
        const submitButton = registrationForm.querySelector('[data-submit-registration]');
        const category = registrationForm.querySelector('#registration-category');
        const level = registrationForm.querySelector('#registration-level');
        const levelGroup = registrationForm.querySelector('[data-upkp-level]');
        let autosaveTimer;

        const toggleLevel = () => {
            const isUpkp = category?.selectedOptions[0]?.dataset.code === 'upkp';
            levelGroup.hidden = !isUpkp;
            levelGroup.querySelector('select').required = isUpkp;
            if (!isUpkp) levelGroup.querySelector('select').value = '';
        };
        const autosave = async () => {
            if (!registrationForm.reportValidity()) return;
            status.textContent = 'Menyimpan draf…';
            try {
                const response = await fetch(registrationForm.action, {
                    method: 'POST',
                    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    body: new FormData(registrationForm),
                });
                if (!response.ok) throw new Error('autosave-failed');
                const result = await response.json();
                submitButton.formAction = result.submit_url;
                submitButton.disabled = false;
                const scopeChanged = !registrationForm.dataset.registrationId
                    || registrationForm.dataset.categoryId !== category.value
                    || (registrationForm.dataset.levelId || '') !== (level.value || '');
                if (scopeChanged) {
                    window.location.reload();
                    return;
                }
                status.textContent = `Draf tersimpan pada ${new Date(result.saved_at).toLocaleTimeString('id-ID')}.`;
            } catch {
                status.textContent = 'Draf belum tersimpan. Periksa koneksi lalu coba lagi.';
            }
        };

        registrationForm.addEventListener('input', () => {
            clearTimeout(autosaveTimer);
            autosaveTimer = setTimeout(autosave, 800);
        });
        registrationForm.addEventListener('submit', (event) => {
            if (event.submitter !== submitButton) return;
            if (submitButton.dataset.processing === 'true') {
                event.preventDefault();
                return;
            }
            submitButton.dataset.processing = 'true';
            submitButton.textContent = 'Mengirim…';
            setTimeout(() => { submitButton.disabled = true; }, 0);
        });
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
