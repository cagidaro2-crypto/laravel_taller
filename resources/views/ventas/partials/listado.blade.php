<div class="table-wrapper">
    <div class="overflow-x-auto">
        <table class="data-table">
            <caption class="sr-only">Registro de ventas del taller</caption>
            <thead><tr><th scope="col">ID</th><th scope="col">Cliente</th><th scope="col">Estado</th><th scope="col">Fecha</th><th scope="col">Acciones</th></tr></thead>
            <tbody>
                @forelse($ventas as $venta)
                    <tr>
                        <td>#{{ $venta->id_venta }}</td>
                        <td class="td-primary">{{ $venta->cliente->usuario->nombre ?? 'Sin cliente' }}</td>
                        <td><span class="badge {{ $venta->estado === 'Anulada' ? 'badge-error' : 'badge-success' }}">{{ $venta->estado }}</span></td>
                        <td>{{ \Carbon\Carbon::parse($venta->fecha)->format('d/m/Y') }}</td>
                        <td><a class="record-link" href="{{ route($panel.'.ventas.show', $venta) }}" aria-label="Ver venta {{ $venta->id_venta }}">Ver</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5"><div class="empty-state"><h3 class="empty-state-title">No hay ventas registradas</h3><p class="empty-state-desc">Las ventas que registres aparecerán aquí.</p></div></td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($ventas->hasPages())<div class="pagination-wrapper">{{ $ventas->links() }}</div>@endif
</div>
