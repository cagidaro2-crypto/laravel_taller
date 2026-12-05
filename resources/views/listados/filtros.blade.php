@php($camposListado = \App\Support\ListadoFilters::fields($listado))
<section class="listing-filters" aria-label="Filtros del listado">
    <button type="button" class="btn btn-outline listing-filter-toggle" aria-expanded="{{ $errors->any() ? 'true' : 'false' }}" aria-controls="filtros-{{ $listado }}" hidden>
        Filtros
        <span class="listing-filter-chevron" aria-hidden="true"></span>
    </button>
    <form id="filtros-{{ $listado }}" method="GET" action="{{ url()->current() }}" class="listing-filter-row" role="search">
        @foreach($camposListado as $nombreFiltro => $campoFiltro)
            <div class="listing-filter-field">
                <label for="filtro-{{ $nombreFiltro }}">{{ $campoFiltro['label'] }}</label>
                @if($campoFiltro['type'] === 'select')
                    <select id="filtro-{{ $nombreFiltro }}" name="{{ $nombreFiltro }}">
                        <option value="">Todos</option>
                        @foreach(\App\Support\ListadoFilters::options($campoFiltro) as $valorFiltro => $etiquetaFiltro)
                            <option value="{{ $valorFiltro }}" @selected(is_scalar(request($nombreFiltro)) && (string) request($nombreFiltro) === (string) $valorFiltro)>{{ $etiquetaFiltro }}</option>
                        @endforeach
                    </select>
                @else
                    <input id="filtro-{{ $nombreFiltro }}" type="{{ $campoFiltro['type'] }}" name="{{ $nombreFiltro }}"
                           @if($nombreFiltro === 'marca') data-catalog="{{ str_ends_with($listado, '.vehiculos') ? 'vehicle-brand' : 'product-brand' }}" @endif
                           @if($nombreFiltro === 'modelo' && str_ends_with($listado, '.vehiculos')) data-catalog="vehicle-model" @endif
                           value="{{ is_scalar(request($nombreFiltro)) ? request($nombreFiltro) : '' }}"
                           @if($campoFiltro['type'] === 'search') placeholder="{{ $campoFiltro['label'] }}…" maxlength="150" @endif>
                @endif
            </div>
        @endforeach
        <div class="listing-filter-actions">
            <button type="submit" class="btn btn-primary">Filtrar</button>
            <a href="{{ str_contains($listado, '.reporte-') ? route('admin.reportes.index') : url()->current() }}" class="btn btn-outline">Limpiar</a>
        </div>
    </form>
    @if($errors->any())
        <div class="listing-filter-errors" role="alert">{{ $errors->first() }}</div>
    @endif
</section>
