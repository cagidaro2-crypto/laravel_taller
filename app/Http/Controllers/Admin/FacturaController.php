<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Factura;
use App\Models\Admin\Pago;
use App\Models\Cliente\Cliente;
use Illuminate\Http\Request;

class FacturaController extends Controller
{
    // RF-62: Listar y filtrar facturas
    public function index(Request $request)
    {
        $query = Factura::with(['cliente.usuario', 'orden', 'pagos']);

        $facturas = $query->orderByDesc('fecha')->tap(fn ($query) => \App\Support\ListadoFilters::apply($query, 'admin.facturas'))->paginate(15)->withQueryString();

        return view('admin.facturas.index', compact('facturas'));
    }

    // RF-58: Ver detalle de factura
    public function show(Factura $factura)
    {
        $factura->load(['cliente.usuario', 'orden.servicios.servicio', 'orden.productos.producto', 'pagos']);
        return view('admin.facturas.show', compact('factura'));
    }

    // RF-64: Registrar pago
    public function registrarPago(Request $request, Factura $factura)
    {
        $request->validate([
            'monto'       => 'required|numeric|min:0.01',
            'metodo_pago' => 'required|string|max:50',
            'fecha_pago'  => 'required|date',
            'referencia'  => 'nullable|string|max:100',
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $factura) {
            $factura = Factura::whereKey($factura->getKey())->lockForUpdate()->firstOrFail();
            $saldo = round((float) $factura->total - (float) $factura->pagos()->sum('monto'), 2);
            if ($factura->estado === 'Anulada' || $saldo <= 0 || round((float) $request->monto, 2) > $saldo) {
                throw \Illuminate\Validation\ValidationException::withMessages(['monto' => 'El abono debe corresponder a una factura pendiente y no superar su saldo.']);
            }
            Pago::create($request->only(['monto', 'metodo_pago', 'fecha_pago', 'referencia']) + ['id_factura' => $factura->id_factura]);
            if (round((float) $factura->pagos()->sum('monto'), 2) >= (float) $factura->total) {
                $factura->update(['estado' => 'Pagada']);
            }
        });

        return redirect()->route('admin.facturas.show', $factura)
            ->with('success', 'Pago registrado correctamente.');
    }

    // RF-61: Descargar / ver factura como PDF imprimible
    public function pdf(Factura $factura)
    {
        $factura->load([
            'cliente.usuario',
            'orden.vehiculo',
            'orden.servicios.servicio',
            'orden.productos.producto',
            'orden.consumoMateriales.producto',
            'cotizacion.vehiculo',
            'cotizacion.servicios.servicio',
            'cotizacion.productos.producto',
            'pagos'
        ]);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('facturas.pdf_template', compact('factura'));
        return $pdf->download("Factura_{$factura->numero_factura}.pdf");
    }
}
