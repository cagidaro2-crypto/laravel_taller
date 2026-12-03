<div class="table-wrapper">
    <div class="overflow-x-auto">
        <table class="data-table">
            <caption class="sr-only">Historial de servicios de los vehículos</caption>
            <thead><tr><th scope="col">ID</th><th scope="col">Vehículo</th><th scope="col">Estado</th><th scope="col">Fecha del servicio</th><th scope="col">Acciones</th></tr></thead>
            <tbody>
                @forelse($historial as $registro)
                    <tr>
                        <td>#{{ $registro->id_historial }}</td>
                        <td class="td-primary">{{ $registro->vehiculo->placa ?? 'No disponible' }}</td>
                        <td><span class="badge badge-warning">{{ $registro->estado_nuevo ?: ($registro->estado ?: 'Sin estado') }}</span></td>
                        <td>{{ $registro->fecha?->format('d/m/Y') ?? '—' }}</td>
                        <td><a class="record-link" href="{{ route($panel.'.historial.show', $registro) }}" aria-label="Ver servicio {{ $registro->id_historial }}">Ver</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><h3 class="empty-state-title">No hay servicios registrados</h3><p class="empty-state-desc">Los trabajos realizados en tus vehículos aparecerán aquí.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($historial instanceof \Illuminate\Contracts\Pagination\Paginator && $historial->hasPages())
        <div class="pagination-wrapper">{{ $historial->links() }}</div>
    @endif
</div>
