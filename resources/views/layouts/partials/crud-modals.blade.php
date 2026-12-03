<div id="crudEditModal" class="crud-modal" aria-hidden="true">
    <section class="crud-modal__dialog crud-modal__dialog--edit" role="dialog" aria-modal="true" aria-label="Editar registro">
        <button type="button" class="crud-modal__close" data-crud-close aria-label="Cerrar">&times;</button>
        <iframe id="crudEditFrame" title="Formulario de edición"></iframe>
    </section>
</div>

<div id="crudDeleteModal" class="crud-modal" aria-hidden="true">
    <section class="crud-modal__dialog crud-modal__dialog--confirm" role="alertdialog" aria-modal="true" aria-labelledby="crudDeleteTitle" aria-describedby="crudDeleteMessage">
        <div class="crud-modal__icon" aria-hidden="true">!</div>
        <h2 id="crudDeleteTitle">Confirmar eliminación</h2>
        <p id="crudDeleteMessage">¿Estás seguro de que deseas eliminar este registro? Esta acción no se puede deshacer.</p>
        <div class="crud-modal__actions">
            <button type="button" class="crud-modal__button crud-modal__button--cancel" data-crud-close>Cancelar</button>
            <button type="button" class="crud-modal__button crud-modal__button--delete" id="crudDeleteConfirm">Eliminar</button>
        </div>
    </section>
</div>
