import './bootstrap';
import { Modal, Dropdown } from 'bootstrap';
import '../css/bootstrap.css';
import '../css/app.css';
import '../css/participant.css';
import '../css/interface.css';
import { initializeAdminShell } from './admin-shell';
import { initializeComboboxes } from './combobox';
import { initializeDocumentUploads } from './document-upload';

if ('serviceWorker' in navigator && window.location.protocol !== 'file:') {
    window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js'));
}

document.addEventListener('DOMContentLoaded', () => {
    initializeAdminShell();
    initializeComboboxes();
    initializeDocumentUploads();
    document.querySelectorAll('.participant-notifications [data-bs-toggle="dropdown"]').forEach((button) => {
        Dropdown.getOrCreateInstance(button);
        button.addEventListener('shown.bs.dropdown', () => document.getElementById(button.getAttribute('aria-controls'))?.focus());
    });
    document.querySelector('[role="alert"][tabindex="-1"]')?.focus();

    document.querySelectorAll('.is-invalid[id]').forEach((input) => {
        const feedback = input.nextElementSibling?.matches('.invalid-feedback') ? input.nextElementSibling : input.parentElement.querySelector('.invalid-feedback');
        input.setAttribute('aria-invalid', 'true');
        if (feedback) {
            feedback.id ||= `${input.id}-error`;
            input.setAttribute('aria-describedby', [...new Set([...(input.getAttribute('aria-describedby') || '').split(/\s+/), feedback.id].filter(Boolean))].join(' '));
        }
    });
    document.querySelectorAll('.admin-app .modal').forEach((element) => {
        element.addEventListener('shown.bs.modal', () => {
            (element.querySelector('.is-invalid') || element.querySelector('input:not([type="hidden"]), textarea') || element.querySelector('.btn-close'))?.focus();
        });
        if (element.dataset.modalOpen === 'true') Modal.getOrCreateInstance(element).show();
    });

    document.querySelectorAll('[data-password-toggle]').forEach((button) => {
        const input = document.getElementById(button.dataset.passwordToggle);

        if (!input) return;

        button.addEventListener('click', () => {
            const reveal = input.type === 'password';
            const label = `${reveal ? 'Sembunyikan' : 'Tampilkan'} kata sandi`;
            input.type = reveal ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(reveal));
            button.setAttribute('aria-label', label);
            button.querySelector('[data-password-label]').textContent = label;
            button.querySelector('[data-password-icon="show"]').hidden = reveal;
            button.querySelector('[data-password-icon="hide"]').hidden = !reveal;
        });
    });

    const registrationForm = document.querySelector('[data-registration-check-form]');

    if (registrationForm) {
        const category = registrationForm.querySelector('#registration-category');
        const education = registrationForm.querySelector('#jenjang_pendidikan_id');
        const derivedUpkp = registrationForm.querySelector('[data-derived-upkp]');
        const derivedUpkpGroup = registrationForm.querySelector('[data-derived-upkp-group]');
        const paperTitle = registrationForm.querySelector('#paper-title');
        const paperTitleGroup = registrationForm.querySelector('[data-paper-title]');
        const degreeGroup = registrationForm.querySelector('[data-degree-position]');
        const staleNotice = registrationForm.querySelector('[data-eligibility-stale]');
        const eligibilityResult = document.querySelector('[data-eligibility-result]');
        const modalElement = document.querySelector('[data-eligibility-modal]');
        const modal = modalElement ? Modal.getOrCreateInstance(modalElement) : null;
        modalElement?.querySelector('[data-bs-dismiss="modal"]')?.addEventListener('click', () => {
            modal?.hide();
            window.setTimeout(() => modal?.hide(), 350);
        });
        let previousCategory = category?.selectedOptions[0]?.dataset.code || '';

        const toggleCategoryFields = () => {
            const categoryCode = category?.selectedOptions[0]?.dataset.code;
            const educationOption = education?.selectedOptions[0];
            const upkpLevelCode = educationOption?.dataset.upkpLevel;
            const isUpkp = categoryCode === 'upkp';
            const needsPaperTitle = categoryCode === 'ud-ii' || (isUpkp && ['s-1', 's-2', 's-3'].includes(upkpLevelCode));
            const holdsPosition = registrationForm.querySelector('[name="menduduki_jabatan"]:checked')?.value === '1';
            const needsDegreeDeclaration = isUpkp && ['d-iv', 's-1'].includes(upkpLevelCode) && holdsPosition;

            derivedUpkpGroup.hidden = !isUpkp;
            if (derivedUpkp) derivedUpkp.value = isUpkp ? (educationOption?.dataset.upkpLabel || 'Pilih pendidikan terakhir') : '';

            paperTitleGroup.hidden = !needsPaperTitle;
            paperTitle.disabled = !needsPaperTitle;
            paperTitle.required = needsPaperTitle;
            degreeGroup.hidden = !needsDegreeDeclaration;
            degreeGroup.querySelectorAll('input').forEach((input) => {
                input.disabled = !needsDegreeDeclaration;
                input.required = needsDegreeDeclaration;
            });
        };

        category?.addEventListener('change', () => {
            const categoryCode = category.selectedOptions[0]?.dataset.code || '';
            toggleCategoryFields();
            if (categoryCode && categoryCode !== previousCategory && modalElement?.querySelector(`[data-guidance="${categoryCode}"]`)) {
                modalElement.querySelectorAll('[data-guidance]').forEach((item) => item.hidden = item.dataset.guidance !== categoryCode);
                modal?.show();
            }
            previousCategory = categoryCode;
        });

        registrationForm.addEventListener('change', (event) => {
            if (event.target.matches('#jenjang_pendidikan_id, [name="menduduki_jabatan"]')) toggleCategoryFields();
            if (eligibilityResult && event.target.matches('select, input:not([type="hidden"])')) {
                staleNotice.hidden = false;
                document.querySelectorAll('[data-final-submission] button, .document-upload input, .document-upload button').forEach((control) => control.disabled = true);
            }
        });

        if (modalElement?.dataset.open === 'true') modal?.show();
        toggleCategoryFields();
    }

    document.querySelectorAll('[data-reference-panel]').forEach((panel) => {
        const search = panel.querySelector('[data-reference-search]');
        const items = [...panel.querySelectorAll('[data-reference-item]')];
        const empty = panel.querySelector('[data-reference-empty]');
        search?.addEventListener('input', () => {
            const query = search.value.trim().toLocaleLowerCase('id-ID');
            let visible = 0;
            items.forEach((item) => {
                const matches = !query || item.dataset.searchText.includes(query);
                item.hidden = !matches;
                if (matches) visible += 1;
            });
            if (empty) empty.hidden = visible > 0;
        });
    });

    const profileForm = document.querySelector('[data-profile-form]');

    if (!profileForm) {
        return;
    }

    const toggleProfileFields = () => {
        const origin = profileForm.querySelector('[name="jenis_asal"]:checked')?.value;
        const holdsPosition = profileForm.querySelector('[name="menduduki_jabatan"]:checked')?.value === '1';
        const institution = profileForm.querySelector('#instansi_id');
        const workUnit = profileForm.querySelector('#unit_kerja_id');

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
            group.querySelectorAll('input, select').forEach((field) => field.required = holdsPosition);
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
        if (['jenis_asal', 'menduduki_jabatan', 'instansi_id'].includes(event.target.name)) {
            toggleProfileFields();
        }
    });
    toggleProfileFields();
});
