const catalogElement = document.getElementById('form-catalogues');

if (catalogElement) {
    const catalogues = JSON.parse(catalogElement.textContent);
    const pickers = new WeakMap();
    const normalize = (value) => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es').trim();
    const sorted = (values) => [...new Set(values.filter(Boolean))].sort((a, b) => a.localeCompare(b, 'es', { sensitivity: 'base', numeric: true }));
    let active = null;
    let nextId = 0;

    function enhance(input) {
        if (pickers.has(input)) return;
        const type = input.dataset.catalog;
        const wrapper = document.createElement('div');
        wrapper.className = 'catalog-picker';
        input.before(wrapper);
        wrapper.append(input);
        input.id ||= `catalog-input-${++nextId}`;
        const label = wrapper.parentElement.querySelector('label');
        if (label && !label.htmlFor) label.htmlFor = input.id;
        const fieldName = type === 'vehicle-model' ? 'modelos' : 'marcas';
        input.autocomplete = 'off';
        input.setAttribute('role', 'combobox');
        input.setAttribute('aria-autocomplete', 'list');
        input.setAttribute('aria-expanded', 'false');
        input.setAttribute('aria-haspopup', 'listbox');

        const toggle = document.createElement('button');
        toggle.type = 'button';
        toggle.className = 'catalog-picker-toggle';
        toggle.setAttribute('aria-label', `Ver lista de ${fieldName}`);
        toggle.innerHTML = '<svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/></svg>';
        wrapper.append(toggle);

        const panel = document.createElement('div');
        panel.className = 'catalog-picker-panel';
        panel.hidden = true;
        const floating = typeof panel.showPopover === 'function';
        if (floating) panel.setAttribute('popover', 'manual');
        const help = document.createElement('p');
        help.className = 'catalog-picker-hint';
        help.id = `${input.id}-help`;
        help.textContent = 'Escribe las primeras letras para filtrar.';
        const list = document.createElement('div');
        list.className = 'catalog-picker-options';
        list.id = `${input.id}-options`;
        list.setAttribute('role', 'listbox');
        list.setAttribute('aria-label', `Lista de ${fieldName}`);
        const empty = document.createElement('p');
        empty.className = 'catalog-picker-empty';
        empty.textContent = 'No hay coincidencias. Puedes escribir una opción diferente.';
        panel.append(help, list, empty);
        wrapper.append(panel);
        input.setAttribute('aria-controls', list.id);
        input.setAttribute('aria-describedby', [input.getAttribute('aria-describedby'), help.id].filter(Boolean).join(' '));

        const brandInput = type === 'vehicle-model' ? input.form?.querySelector('[data-catalog="vehicle-brand"]') : null;
        const originalBrand = brandInput?.value || '';
        const originalModel = input.value;
        let lastBrand = originalBrand;
        let opened = false;
        let options = [];
        let highlighted = -1;

        function values() {
            if (type === 'vehicle-brand') return sorted(Object.keys(catalogues.vehicles));
            if (type === 'product-brand') return sorted(catalogues.product_brands);
            const brand = brandInput?.value.trim() || '';
            const key = Object.keys(catalogues.vehicles).find((name) => normalize(name) === normalize(brand));
            return sorted([...(catalogues.vehicles[key] || []), ...(normalize(brand) === normalize(originalBrand) ? [originalModel] : [])]);
        }
        function position() {
            if (!opened || !floating) return;
            const bounds = input.getBoundingClientRect();
            const below = window.innerHeight - bounds.bottom - 12;
            const above = bounds.top - 12;
            const upward = below < 180 && above > below;
            panel.style.width = `${bounds.width}px`;
            panel.style.left = `${Math.min(bounds.left, window.innerWidth - bounds.width - 8)}px`;
            panel.style.maxHeight = `${Math.min(280, Math.max(100, upward ? above : below))}px`;
            panel.style.top = upward ? 'auto' : `${bounds.bottom + 5}px`;
            panel.style.bottom = upward ? `${window.innerHeight - bounds.top + 5}px` : 'auto';
        }
        function highlight(index) {
            highlighted = index;
            list.querySelectorAll('[role=option]').forEach((item, number) => {
                item.classList.toggle('is-highlighted', number === index);
            });
            if (index >= 0) {
                const item = list.children[index];
                input.setAttribute('aria-activedescendant', item.id);
                item.scrollIntoView({ block: 'nearest' });
            } else input.removeAttribute('aria-activedescendant');
        }
        function render(filter) {
            const query = filter ? normalize(input.value) : '';
            options = values().filter((value) => normalize(value).startsWith(query));
            list.replaceChildren();
            options.forEach((value, index) => {
                const item = document.createElement('div');
                item.id = `${list.id}-${index}`;
                item.setAttribute('role', 'option');
                item.setAttribute('aria-selected', String(normalize(value) === normalize(input.value)));
                item.dataset.value = value;
                item.textContent = value;
                list.append(item);
            });
            empty.hidden = options.length > 0;
            highlight(-1);
            position();
        }
        function close() {
            if (!opened) return;
            if (floating && panel.matches(':popover-open')) panel.hidePopover();
            panel.hidden = true;
            opened = false;
            input.setAttribute('aria-expanded', 'false');
            input.removeAttribute('aria-activedescendant');
            if (active === picker) active = null;
        }
        function open(filter = false) {
            if (input.disabled) return;
            if (active && active !== picker) active.close();
            active = picker;
            opened = true;
            panel.hidden = false;
            render(filter);
            if (floating && !panel.matches(':popover-open')) panel.showPopover();
            position();
            input.setAttribute('aria-expanded', 'true');
        }
        function choose(value) {
            input.value = value;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
            close();
            input.focus();
        }
        const picker = { close, position, open };
        pickers.set(input, picker);
        input.addEventListener('focus', () => { if (!opened) open(); });
        input.addEventListener('input', () => { if (document.activeElement === input) open(true); });
        input.addEventListener('blur', () => setTimeout(() => { if (!wrapper.contains(document.activeElement)) close(); }, 0));
        toggle.addEventListener('mousedown', (event) => event.preventDefault());
        toggle.addEventListener('click', () => {
            if (opened) close();
            else { input.focus(); open(); }
        });
        panel.addEventListener('mousedown', (event) => event.preventDefault());
        panel.addEventListener('click', (event) => {
            const option = event.target.closest('[role=option]');
            if (option) choose(option.dataset.value);
        });
        input.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                event.preventDefault();
                if (!opened) open();
                if (options.length) highlight(highlighted < 0 ? (event.key === 'ArrowDown' ? 0 : options.length - 1) : (highlighted + (event.key === 'ArrowDown' ? 1 : -1) + options.length) % options.length);
            } else if (event.key === 'Enter' && opened && (highlighted >= 0 || options.length === 1)) {
                event.preventDefault();
                choose(options[highlighted >= 0 ? highlighted : 0]);
            } else if (event.key === 'Escape' && opened) {
                event.preventDefault();
                event.stopPropagation();
                close();
            } else if (event.key === 'Tab') close();
        });

        if (brandInput) {
            function updateModels(reset) {
                const brand = brandInput.value.trim();
                if (reset && normalize(brand) !== normalize(lastBrand)) { input.value = ''; close(); }
                if (reset) lastBrand = brand;
                input.disabled = !brand;
                toggle.disabled = !brand;
                input.placeholder = brand ? 'Selecciona o busca un modelo' : 'Selecciona primero una marca';
            }
            brandInput.addEventListener('input', () => updateModels(false));
            brandInput.addEventListener('change', () => updateModels(true));
            updateModels(false);
            input.form.addEventListener('reset', () => queueMicrotask(() => { lastBrand = brandInput.defaultValue; updateModels(false); close(); }));
        } else input.form?.addEventListener('reset', close);
        input.closest('dialog')?.addEventListener('close', close);
    }

    function initialize(root = document) {
        root.querySelectorAll('input[data-catalog]').forEach(enhance);
    }
    initialize();
    new MutationObserver((mutations) => {
        if (mutations.some((mutation) => Array.from(mutation.addedNodes).some((node) => node.nodeType === Node.ELEMENT_NODE && (node.matches('input[data-catalog]') || node.querySelector('input[data-catalog]'))))) initialize();
    }).observe(document.querySelector('main.page-content') || document.body, { childList: true, subtree: true });
    document.addEventListener('pointerdown', (event) => {
        if (active && !event.target.closest('.catalog-picker')) active.close();
    });
    window.addEventListener('resize', () => active?.position());
    document.addEventListener('scroll', () => active?.position(), true);
}
