<dialog id="logout-confirmation" class="logout-dialog" aria-labelledby="logout-dialog-title" aria-describedby="logout-dialog-description">
    <div class="logout-dialog-content">
        <div class="logout-dialog-icon" aria-hidden="true">
            <svg width="25" height="25" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.7">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 8l4 4m0 0l-4 4m4-4H9m3-7H5a2 2 0 00-2 2v10a2 2 0 002 2h7"/>
            </svg>
        </div>
        <p class="logout-dialog-caption">Tu cuenta</p>
        <h2 id="logout-dialog-title">¿Deseas cerrar sesión?</h2>
        <p id="logout-dialog-description">Saldrás de tu cuenta. Puedes volver a ingresar cuando lo necesites.</p>
    </div>
    <div class="logout-dialog-actions">
        <button type="button" class="logout-dialog-cancel" data-logout-cancel autofocus>Seguir aquí</button>
        <button type="button" class="logout-dialog-confirm" data-logout-confirm>
            <span data-logout-confirm-label>Sí, cerrar sesión</span>
            <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-5-5l5 5-5 5"/></svg>
        </button>
    </div>
</dialog>
