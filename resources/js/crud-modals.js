const editModal = document.getElementById('crudEditModal');
const editFrame = document.getElementById('crudEditFrame');
const deleteModal = document.getElementById('crudDeleteModal');
const deleteMessage = document.getElementById('crudDeleteMessage');
const deleteConfirm = document.getElementById('crudDeleteConfirm');

if (editModal && editFrame && deleteModal && deleteMessage && deleteConfirm) {
    let activeModal = null;
    let pendingDeleteForm = null;
    let lastFocusedElement = null;

    const showModal = (modal) => {
        lastFocusedElement = document.activeElement;
        activeModal = modal;
        modal.classList.add('is-open');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('crud-modal-open');
        const focusTarget = modal.querySelector('[data-crud-close], #crudDeleteConfirm');
        if (focusTarget) focusTarget.focus();
    };

    const closeModal = () => {
        if (!activeModal) return;
        activeModal.classList.remove('is-open');
        activeModal.setAttribute('aria-hidden', 'true');
        activeModal = null;
        pendingDeleteForm = null;
        document.body.classList.remove('crud-modal-open');
        editFrame.src = 'about:blank';
        if (lastFocusedElement) lastFocusedElement.focus();
    };

    document.addEventListener('click', (event) => {
        const editLink = event.target.closest('a[href]');
        if (!editLink || event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || editLink.target) return;

        const url = new URL(editLink.href, window.location.href);
        if (url.origin !== window.location.origin || !url.pathname.split('/').includes('edit')) return;

        event.preventDefault();
        url.searchParams.set('modal', '1');
        editFrame.src = url.toString();
        showModal(editModal);
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) return;
        const method = form.querySelector('input[name="_method"]');
        if (!method || method.value.toUpperCase() !== 'DELETE') return;

        event.preventDefault();
        event.stopImmediatePropagation();
        pendingDeleteForm = form;
        deleteMessage.textContent = form.dataset.confirmMessage || '¿Estás seguro de que deseas eliminar este registro? Esta acción no se puede deshacer.';
        showModal(deleteModal);
    }, true);

    deleteConfirm.addEventListener('click', () => {
        if (!pendingDeleteForm) return;
        const form = pendingDeleteForm;
        closeModal();
        HTMLFormElement.prototype.submit.call(form);
    });

    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-crud-close]')) {
            closeModal();
            return;
        }
        if (event.target === activeModal) closeModal();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && activeModal) closeModal();
    });

    editFrame.addEventListener('load', () => {
        try {
            const frameUrl = new URL(editFrame.contentWindow.location.href);
            if (frameUrl.searchParams.has('modal') || frameUrl.href === 'about:blank') return;
            window.location.reload();
        } catch (error) {
            console.error('No se pudo verificar el resultado del formulario de edición.', error);
        }
    });
}
