export function initializeComboboxes() {
    document.querySelectorAll('[data-combobox]').forEach((root) => {
        const input = root.querySelector('[data-combobox-input]');
        const select = root.querySelector('[data-combobox-select]');
        const listbox = root.querySelector('[data-combobox-listbox]');
        if (!input || !select || !listbox) return;

        const options = [...select.options].filter((option) => option.value);
        let matches = [];
        let activeIndex = -1;
        root.classList.add('combobox-enhanced');
        input.hidden = false;
        select.required = false;

        const close = () => {
            listbox.hidden = true;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            activeIndex = -1;
        };
        const choose = (option) => {
            select.value = option.value;
            input.value = option.textContent.trim();
            input.setCustomValidity('');
            select.dispatchEvent(new Event('change', { bubbles: true }));
            close();
        };
        const activate = (index) => {
            if (!matches.length) return;
            activeIndex = (index + matches.length) % matches.length;
            listbox.querySelectorAll('[role="option"]').forEach((item, itemIndex) => {
                item.setAttribute('aria-selected', String(itemIndex === activeIndex));
            });
            const active = listbox.children[activeIndex];
            input.setAttribute('aria-activedescendant', active.id);
            active.scrollIntoView({ block: 'nearest' });
        };
        const render = () => {
            const query = input.value.trim().toLocaleLowerCase('id-ID');
            matches = options
                .filter((option) => option.textContent.toLocaleLowerCase('id-ID').includes(query))
                .slice(0, 40);
            listbox.replaceChildren();
            matches.forEach((option, index) => {
                const item = document.createElement('button');
                item.type = 'button';
                item.id = `${listbox.id}-option-${index}`;
                item.className = 'combobox-option';
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', 'false');
                item.textContent = option.textContent;
                item.addEventListener('mousedown', (event) => event.preventDefault());
                item.addEventListener('click', () => choose(option));
                listbox.append(item);
            });
            if (!matches.length) {
                const empty = document.createElement('p');
                empty.className = 'combobox-no-results';
                empty.textContent = 'Tidak ada pilihan yang cocok.';
                listbox.append(empty);
            }
            listbox.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            activeIndex = -1;
        };

        input.addEventListener('focus', render);
        input.addEventListener('input', () => {
            if (input.value !== select.selectedOptions[0]?.textContent.trim()) select.value = '';
            input.setCustomValidity('');
            render();
        });
        input.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown') { event.preventDefault(); if (listbox.hidden) render(); activate(activeIndex + 1); }
            if (event.key === 'ArrowUp') { event.preventDefault(); if (listbox.hidden) render(); activate(activeIndex - 1); }
            if (event.key === 'Enter' && activeIndex >= 0) { event.preventDefault(); choose(matches[activeIndex]); }
            if (event.key === 'Escape') { event.preventDefault(); close(); }
        });
        input.addEventListener('blur', () => {
            window.setTimeout(() => {
                if (!select.value && input.value) input.setCustomValidity('Pilih salah satu data yang tersedia.');
                close();
            }, 100);
        });
        select.addEventListener('change', () => {
            input.value = select.selectedOptions[0]?.value ? select.selectedOptions[0].textContent.trim() : '';
        });
    });
}
