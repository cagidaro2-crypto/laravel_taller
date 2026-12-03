const vehicleDialog = document.getElementById('vehicle-registration');

if (vehicleDialog) {
    const form = vehicleDialog.querySelector('[data-vehicle-registration]');
    const saveButton = form.querySelector('[data-save-vehicle]');
    const errorsBox = form.querySelector('[data-vehicle-errors]');
    const photos = form.querySelector('#vehicle-fotos');
    const preview = form.querySelector('[data-vehicle-photo-preview]');
    let saving = false;
    let opener = null;
    let previewUrls = [];

    function openVehicleDialog(trigger) {
        if (vehicleDialog.open) return;
        opener = trigger || document.activeElement;
        document.documentElement.classList.add('has-vehicle-dialog');
        vehicleDialog.showModal();
    }

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-open-vehicle]');
        if (!trigger || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        openVehicleDialog(trigger);
    });
    vehicleDialog.querySelectorAll('[data-close-vehicle]').forEach((button) => {
        button.addEventListener('click', () => { if (!saving) vehicleDialog.close(); });
    });
    vehicleDialog.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') event.stopPropagation();
    });
    vehicleDialog.addEventListener('cancel', (event) => {
        if (saving) event.preventDefault();
    });
    vehicleDialog.addEventListener('click', (event) => {
        if (event.target !== vehicleDialog || saving) return;
        const bounds = vehicleDialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) vehicleDialog.close();
    });
    vehicleDialog.addEventListener('close', () => {
        document.documentElement.classList.remove('has-vehicle-dialog');
        if (opener?.isConnected) opener.focus();
        else document.querySelector('[data-open-vehicle]')?.focus();
    });
    form.querySelector('#vehicle-placa').addEventListener('input', (event) => {
        event.target.value = event.target.value.toUpperCase();
    });

    function clearPreviews() {
        previewUrls.forEach((url) => URL.revokeObjectURL(url));
        previewUrls = [];
        preview.replaceChildren();
    }
    photos.addEventListener('change', () => {
        clearPreviews();
        Array.from(photos.files).forEach((file) => {
            if (!['image/jpeg', 'image/png'].includes(file.type) || file.size > 10 * 1024 * 1024) return;
            const url = URL.createObjectURL(file);
            previewUrls.push(url);
            const item = document.createElement('figure');
            const image = document.createElement('img');
            image.src = url;
            image.alt = `Vista previa de ${file.name}`;
            const caption = document.createElement('figcaption');
            caption.textContent = file.name;
            item.append(image, caption);
            preview.append(item);
        });
    });

    function clearErrors() {
        errorsBox.hidden = true;
        errorsBox.replaceChildren();
        form.querySelectorAll('[aria-invalid]').forEach((input) => input.removeAttribute('aria-invalid'));
        form.querySelectorAll('[data-field-error]').forEach((message) => { message.hidden = true; message.textContent = ''; });
    }
    function showErrors(errors) {
        const list = document.createElement('ul');
        Object.entries(errors).forEach(([name, messages]) => {
            const values = Array.isArray(messages) ? messages : [messages];
            values.forEach((message) => {
                const item = document.createElement('li');
                item.textContent = message;
                list.append(item);
            });
            const field = name.split('.')[0];
            const input = form.elements.namedItem(field === 'fotos' ? 'fotos[]' : field);
            input?.setAttribute('aria-invalid', 'true');
            const message = Array.from(form.querySelectorAll('[data-field-error]')).find((element) => element.dataset.fieldError === field);
            if (message) { message.textContent = values[0]; message.hidden = false; }
        });
        errorsBox.replaceChildren(list);
        errorsBox.hidden = false;
        errorsBox.focus();
    }
    function setSaving(value) {
        saving = value;
        saveButton.disabled = value;
        saveButton.textContent = value ? 'Registrando…' : 'Registrar vehículo';
        form.setAttribute('aria-busy', String(value));
        vehicleDialog.querySelectorAll('[data-close-vehicle]').forEach((button) => { button.disabled = value; });
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (saving) return;
        clearErrors();
        if (Array.from(photos.files).some((file) => !['image/jpeg', 'image/png'].includes(file.type) || file.size > 10 * 1024 * 1024)) {
            showErrors({ fotos: ['Selecciona fotos JPG o PNG de máximo 10 MB cada una.'] });
            return;
        }
        setSaving(true);
        try {
            const response = await fetch(form.action, {
                method: 'POST', body: new FormData(form), credentials: 'same-origin',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            const data = await response.json().catch(() => null);
            if (!response.ok || !data) {
                if (response.status === 422 && data?.errors) showErrors(data.errors);
                else if (response.status === 419 || response.redirected) showErrors({ general: ['Tu sesión ha vencido. Actualiza la página e ingresa de nuevo.'] });
                else if (response.status === 413) showErrors({ fotos: ['Las fotos superan el tamaño permitido por el servidor. Prueba con archivos más pequeños.'] });
                else showErrors({ general: ['No fue posible registrar el vehículo. Conservamos tus datos para que puedas intentarlo de nuevo.'] });
                return;
            }

            // Refresh only the visible content, retaining the current URL and filters.
            let refreshed = false;
            try {
                const page = await fetch(window.location.href, { credentials: 'same-origin', headers: { Accept: 'text/html' }, cache: 'no-store' });
                if (!page.ok || page.redirected) throw new Error('Unable to refresh');
                const html = new DOMParser().parseFromString(await page.text(), 'text/html');
                const updated = html.querySelector('main.page-content');
                const current = document.querySelector('main.page-content');
                if (!updated || !current) throw new Error('Missing page content');
                current.replaceChildren(...updated.childNodes);
                refreshed = true;
            } catch {
                // Creation already succeeded: never ask the customer to submit twice.
            }
            form.reset();
            clearPreviews();
            vehicleDialog.close();
            const notice = document.createElement('div');
            notice.className = 'alert alert-success';
            notice.setAttribute('role', 'status');
            notice.textContent = refreshed ? data.message : `${data.message} Actualiza la página para verlo en el listado.`;
            document.querySelector('main.page-content')?.prepend(notice);
        } catch {
            showErrors({ general: ['No pudimos confirmar el registro. Revisa tu conexión y verifica el listado antes de volver a intentarlo.'] });
        } finally {
            setSaving(false);
        }
    });

    if (vehicleDialog.hasAttribute('data-open-on-load')) {
        openVehicleDialog();
        const url = new URL(window.location.href);
        if (url.searchParams.has('registrar')) {
            url.searchParams.delete('registrar');
            window.history.replaceState(window.history.state, '', url);
        }
    }
}
