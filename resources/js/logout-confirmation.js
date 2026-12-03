const dialog = document.getElementById('logout-confirmation');

if (dialog) {
    const confirmButton = dialog.querySelector('[data-logout-confirm]');
    const cancelButton = dialog.querySelector('[data-logout-cancel]');
    const confirmedForms = new WeakSet();
    let pendingForm = null;
    let pendingSubmitter = null;
    let opener = null;

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.matches('[data-confirm-logout]') || confirmedForms.has(form)) return;

        event.preventDefault();
        if (dialog.open) return;
        pendingForm = form;
        pendingSubmitter = event.submitter;
        opener = event.submitter || document.activeElement;
        document.documentElement.classList.add('has-confirmation');
        dialog.showModal();
    });

    cancelButton.addEventListener('click', () => dialog.close());
    dialog.addEventListener('cancel', (event) => {
        if (confirmButton.disabled) event.preventDefault();
    });
    dialog.addEventListener('keydown', (event) => {
        // Let the native dialog handle Escape before the page's menu handlers.
        if (event.key === 'Escape') event.stopPropagation();
    });
    dialog.addEventListener('click', (event) => {
        if (event.target !== dialog || confirmButton.disabled) return;
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
    });
    dialog.addEventListener('close', () => {
        document.documentElement.classList.remove('has-confirmation');
        pendingForm = null;
        pendingSubmitter = null;
        if (opener?.getClientRects().length) opener.focus();
        else document.getElementById('profileToggle')?.focus();
    });

    confirmButton.addEventListener('click', () => {
        if (!pendingForm || confirmButton.disabled) return;
        confirmedForms.add(pendingForm);
        confirmButton.disabled = true;
        cancelButton.disabled = true;
        dialog.querySelector('[data-logout-confirm-label]').textContent = 'Cerrando sesión…';
        if (pendingSubmitter) pendingForm.requestSubmit(pendingSubmitter);
        else pendingForm.requestSubmit();
    });
}
