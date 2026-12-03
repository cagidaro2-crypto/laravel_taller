<dialog id="vehicle-registration" class="vehicle-dialog" aria-labelledby="vehicle-dialog-title" aria-describedby="vehicle-dialog-description"
        @if(request()->boolean('registrar') || $errors->vehicleRegistration->any()) data-open-on-load @endif>
    <form action="{{ route('cliente.vehiculos.store') }}" method="POST" enctype="multipart/form-data" data-vehicle-registration>
        @csrf
        <header class="vehicle-dialog-header">
            <div class="vehicle-dialog-heading">
                <div class="vehicle-dialog-icon" aria-hidden="true">
                    <svg width="24" height="24" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="M5 17H3v-6l2-6h14l2 6v6h-2M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m0 0h6m0 0a2 2 0 104 0m-4 0a2 2 0 114 0M3 11h18M7 14h.01M17 14h.01"/></svg>
                </div>
                <div>
                    <p class="vehicle-dialog-caption">Mis vehículos</p>
                    <h2 id="vehicle-dialog-title">Registrar vehículo</h2>
                </div>
            </div>
            <button type="button" class="vehicle-dialog-close" data-close-vehicle aria-label="Cerrar formulario">
                <svg width="19" height="19" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M6 18L18 6"/></svg>
            </button>
        </header>
        <div class="vehicle-dialog-body">
            <p id="vehicle-dialog-description">Agrega los datos de tu vehículo para gestionar sus citas y servicios. Los campos con * son obligatorios.</p>
            <div class="vehicle-dialog-errors" data-vehicle-errors role="alert" tabindex="-1" @if(!$errors->vehicleRegistration->any()) hidden @endif>
                @if($errors->vehicleRegistration->any())
                    <ul>@foreach($errors->vehicleRegistration->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                @endif
            </div>
            <div class="vehicle-form-grid">
                <div class="vehicle-form-field">
                    <label for="vehicle-placa">Placa <span>*</span></label>
                    <input id="vehicle-placa" name="placa" type="text" value="{{ old('placa') }}" placeholder="ABC-123" maxlength="20" pattern="[A-Z]{3}-[0-9]{3}" title="Usa el formato ABC-123" required autofocus autocomplete="off" aria-describedby="vehicle-placa-help vehicle-placa-error">
                    <p id="vehicle-placa-help" class="vehicle-field-help">Tres letras, un guion y tres números.</p>
                    <p id="vehicle-placa-error" class="vehicle-field-error" data-field-error="placa" hidden></p>
                </div>
                <div class="vehicle-form-field">
                    <label for="vehicle-marca">Marca <span>*</span></label>
                    <input id="vehicle-marca" name="marca" type="text" data-catalog="vehicle-brand" value="{{ old('marca') }}" placeholder="Selecciona o busca una marca" maxlength="80" required aria-describedby="vehicle-marca-error">
                    <p id="vehicle-marca-error" class="vehicle-field-error" data-field-error="marca" hidden></p>
                </div>
                <div class="vehicle-form-field">
                    <label for="vehicle-modelo">Modelo <span>*</span></label>
                    <input id="vehicle-modelo" name="modelo" type="text" data-catalog="vehicle-model" value="{{ old('modelo') }}" placeholder="Selecciona primero una marca" maxlength="80" required aria-describedby="vehicle-modelo-error">
                    <p id="vehicle-modelo-error" class="vehicle-field-error" data-field-error="modelo" hidden></p>
                </div>
                <div class="vehicle-form-field">
                    <label for="vehicle-anio">Año <small>(opcional)</small></label>
                    <input id="vehicle-anio" name="anio" type="number" value="{{ old('anio') }}" placeholder="Ej. {{ now()->year }}" min="1900" max="{{ now()->year + 1 }}" aria-describedby="vehicle-anio-error">
                    <p id="vehicle-anio-error" class="vehicle-field-error" data-field-error="anio" hidden></p>
                </div>
                <div class="vehicle-form-field vehicle-form-wide">
                    <label for="vehicle-color">Color <small>(opcional)</small></label>
                    <input id="vehicle-color" name="color" type="text" value="{{ old('color') }}" placeholder="Ej. Blanco perlado" maxlength="50" aria-describedby="vehicle-color-error">
                    <p id="vehicle-color-error" class="vehicle-field-error" data-field-error="color" hidden></p>
                </div>
                <div class="vehicle-form-field vehicle-form-wide">
                    <label for="vehicle-fotos">Fotos del vehículo <small>(opcional)</small></label>
                    <input id="vehicle-fotos" name="fotos[]" type="file" multiple accept="image/jpeg,image/png" aria-describedby="vehicle-fotos-help vehicle-fotos-error">
                    <p id="vehicle-fotos-help" class="vehicle-field-help">Puedes seleccionar varias fotos JPG o PNG. Máximo 10 MB por foto.</p>
                    <p id="vehicle-fotos-error" class="vehicle-field-error" data-field-error="fotos" hidden></p>
                    <div class="vehicle-photo-preview" data-vehicle-photo-preview></div>
                </div>
            </div>
        </div>
        <footer class="vehicle-dialog-actions">
            <p>El taller asignará el estado inicial.</p>
            <div>
                <button type="button" class="vehicle-button-secondary" data-close-vehicle>Cancelar</button>
                <button type="submit" class="vehicle-button-primary" data-save-vehicle>Registrar vehículo</button>
            </div>
        </footer>
    </form>
</dialog>
