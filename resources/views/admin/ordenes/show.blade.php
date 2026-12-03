@extends('layouts.admin')
@section('title', 'Orden #' . $ordene->id_orden)

@section('content')
<div class="flex flex-wrap justify-between items-center mb-4">
    <h2 class="font-bold mb-0">Orden de trabajo #{{ $ordene->id_orden }}</h2>
    <div class="flex flex-wrap gap-2">
        @if($ordene->factura)
            <a href="{{ route('admin.facturas.show', $ordene->factura) }}" class="btn btn-sm btn-outline">
                Factura ({{ $ordene->factura->numero_factura }})
            </a>
        @else
            <form action="{{ route('admin.ordenes.factura', $ordene) }}" method="POST" onsubmit="return confirm('¿Deseas generar la factura para esta orden?');">
                @csrf
                <button type="submit" class="btn btn-sm btn-primary">
                    Generar Factura
                </button>
            </form>
        @endif
        <a href="{{ route('admin.ordenes.edit', $ordene) }}" class="btn btn-sm btn-outline">Editar</a>
        <a href="{{ route('admin.ordenes.index') }}" class="btn btn-sm btn-outline">← Volver</a>
    </div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div class="min-w-0">
        <div class="card shadow-sm border-0 h-full">
            <div class="card-header font-semibold bg-slate-50">Información general</div>
            <div class="card-body">
                <dl class="grid grid-cols-[100px_minmax(0,1fr)] gap-x-4 gap-y-3 mb-0">
                    <dt class="text-slate-500">Estado</dt>
                    <dd class="font-medium text-slate-800"><span class="badge bg-sky-100 text-slate-700">{{ $ordene->estado->nombre }}</span></dd>
                    <dt class="text-slate-500">Vehículo</dt>
                    <dd class="font-medium text-slate-800">{{ $ordene->vehiculo->placa }} — {{ $ordene->vehiculo->marca }} {{ $ordene->vehiculo->modelo }}</dd>
                    <dt class="text-slate-500">Cliente</dt>
                    <dd class="font-medium text-slate-800">{{ $ordene->vehiculo->cliente->usuario->nombre }}</dd>
                    <dt class="text-slate-500">Técnico</dt>
                    <dd class="font-medium text-slate-800">{{ $ordene->usuario->nombre }}</dd>
                    <dt class="text-slate-500">Ingreso</dt>
                    <dd class="font-medium text-slate-800">{{ $ordene->fecha_ingreso->format('d/m/Y') }}</dd>
                    <dt class="text-slate-500">Salida</dt>
                    <dd class="font-medium text-slate-800">{{ $ordene->fecha_salida?->format('d/m/Y') ?? '—' }}</dd>
                    <dt class="text-slate-500">Problema</dt>
                    <dd class="font-medium text-slate-800">{{ $ordene->descripcion_problema ?? '—' }}</dd>
                    <dt class="text-slate-500">Diagnóstico</dt>
                    <dd class="font-medium text-slate-800">{{ $ordene->diagnostico ?? '—' }}</dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="min-w-0">
        <div class="card shadow-sm border-0 h-full">
            <div class="card-header font-semibold bg-slate-50">Fotos del Vehículo</div>
            <div class="card-body">
                @if($ordene->vehiculo->fotos->isEmpty())
                    <div class="text-center text-slate-500 p-3">
                        <svg class="mb-2" width="32" height="32" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <p class="text-sm">No hay fotos del vehículo</p>
                    </div>
                @else
                    <div class="grid grid-cols-2 gap-3">
                        @foreach($ordene->vehiculo->fotos as $foto)
                            <div class="min-w-0">
                                <img src="{{ asset('storage/' . $foto->ruta_foto) }}" 
                                     alt="Foto del vehículo" 
                                     class="w-full rounded"
                                     style="height: 100px; object-fit: cover;">
                                @if($foto->descripcion)
                                    <small class="block text-slate-500 mt-1">{{ $foto->descripcion }}</small>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="min-w-0">
        <div class="card shadow-sm border-0 h-full">
            <div class="card-header font-semibold bg-slate-50">Totales</div>
            <div class="card-body">
                <dl class="grid grid-cols-[100px_minmax(0,1fr)] gap-x-4 gap-y-3 mb-0">
                    <dt class="text-slate-500">Subtotal</dt><dd class="font-medium text-slate-800">${{ number_format($ordene->subtotal, 2) }}</dd>
                    <dt class="text-slate-500">Impuesto</dt><dd class="font-medium text-slate-800">${{ number_format($ordene->impuesto, 2) }}</dd>
                    <dt class="text-slate-500 font-bold">Total</dt><dd class="font-medium text-slate-800 font-bold">${{ number_format($ordene->total, 2) }}</dd>
                </dl>
            </div>
        </div>
    </div>

    <div class="md:col-span-2 min-w-0">
        <div class="card shadow-sm border-0">
            <div class="card-header font-semibold bg-slate-50">Servicios</div>
            <div class="card-body overflow-x-auto">
                <table class="table table-sm mb-0">
                    <thead class="table-light"><tr><th>Servicio</th><th>Cantidad</th><th>Precio</th><th>Subtotal</th></tr></thead>
                    <tbody>
                        @forelse($ordene->servicios as $s)
                        <tr>
                            <td>{{ $s->servicio->nombre }}</td>
                            <td>{{ $s->cantidad }}</td>
                            <td>${{ number_format($s->precio, 2) }}</td>
                            <td>${{ number_format($s->subtotal, 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-slate-500 p-3">Sin servicios.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="md:col-span-2 min-w-0">
        <div class="card shadow-sm border-0">
            <div class="card-header font-semibold bg-slate-50">Productos utilizados</div>
            <div class="card-body overflow-x-auto">
                <table class="table table-sm mb-0">
                    <thead class="table-light"><tr><th>Producto</th><th>Cantidad</th><th>Precio unitario</th><th>Subtotal</th></tr></thead>
                    <tbody>
                        @forelse($ordene->productos as $p)
                        <tr>
                            <td>{{ $p->producto->nombre }}</td>
                            <td>{{ $p->cantidad }}</td>
                            <td>${{ number_format($p->precio_unitario, 2) }}</td>
                            <td>${{ number_format($p->subtotal, 2) }}</td>
                        </tr>
                        @empty
                        <tr><td colspan="4" class="text-center text-slate-500 p-3">Sin productos.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
