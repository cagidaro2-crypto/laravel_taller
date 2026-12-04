<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Cotizacion;
use App\Models\Admin\Factura;
use App\Models\Admin\Notificacion;
use App\Models\Admin\Producto;
use App\Models\Admin\Servicio;
use App\Models\Cliente\Cliente;
use App\Models\Tecnico\Vehiculo;
use App\Support\ListadoFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CotizacionController extends Controller
{
    public function index(Request $request)
    {
        $query = Cotizacion::with(['cliente.usuario', 'vehiculo', 'usuario']);

        $cotizaciones = $query->orderByDesc('fecha')->tap(fn ($query) => ListadoFilters::apply($query, 'admin.cotizaciones'))->paginate(15)->withQueryString();

        return view('admin.cotizaciones.index', compact('cotizaciones'));
    }

    public function create()
    {
        $clientes = Cliente::with('usuario')->get();
        $vehiculos = Vehiculo::with('cliente.usuario')->get();
        $servicios = Servicio::where('activo', true)->get();
        $productos = Producto::where('activo', true)->get();

        return view('admin.cotizaciones.create', compact('clientes', 'vehiculos', 'servicios', 'productos'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_cliente' => 'required|integer|exists:clientes,id_cliente',
            'id_vehiculo' => 'nullable|integer|exists:vehiculos,id_vehiculo',
            'fecha' => 'required|date',
            'fecha_vencimiento' => 'nullable|date|after_or_equal:fecha',
            'servicios' => 'nullable|array|max:100',
            'servicios.*' => 'required|array',
            'servicios.*.id' => 'required|integer|distinct|exists:servicios,id_servicio',
            'servicios.*.cantidad' => 'required|integer|min:1|max:10000',
            'servicios.*.precio' => 'required|numeric|min:0|max:999999999',
            'productos' => 'nullable|array|max:100',
            'productos.*' => 'required|array',
            'productos.*.id' => 'required|integer|distinct|exists:productos,id_producto',
            'productos.*.cantidad' => 'required|integer|min:1|max:10000',
            'productos.*.precio' => 'required|numeric|min:0|max:999999999',
            'observaciones' => 'nullable|string|max:5000',
        ], [
            'id_cliente.required' => 'Complete todos los campos requeridos para generar la cotización.',
        ]);

        if (empty($request->servicios) && empty($request->productos)) {
            return back()->withInput()->with('error', 'Complete todos los campos requeridos para generar la cotización.');
        }

        if ($request->filled('id_vehiculo') && ! Vehiculo::whereKey($request->id_vehiculo)->where('id_cliente', $request->id_cliente)->exists()) {
            throw ValidationException::withMessages(['id_vehiculo' => 'El vehículo no pertenece al cliente seleccionado.']);
        }

        $subtotal = 0;
        foreach (array_merge($request->servicios ?? [], $request->productos ?? []) as $linea) {
            $subtotal += round((int) $linea['cantidad'] * round((float) $linea['precio'], 2), 2);
        }
        $subtotal = round($subtotal, 2);
        $impuesto = round($subtotal * 0.19, 2);
        $total = round($subtotal + $impuesto, 2);
        if ($total > 9999999999.99) {
            throw ValidationException::withMessages(['servicios' => 'El total supera el importe permitido.']);
        }

        DB::transaction(function () use ($request, $subtotal, $impuesto, $total) {
            $cotizacion = Cotizacion::create([
                'id_cliente' => $request->id_cliente,
                'id_vehiculo' => $request->id_vehiculo,
                'id_usuario' => Auth::id(),
                'fecha' => $request->fecha,
                'fecha_vencimiento' => $request->fecha_vencimiento,
                'estado' => 'Pendiente',
                'subtotal' => $subtotal,
                'impuesto' => $impuesto,
                'total' => $total,
                'observaciones' => $request->observaciones,
            ]);

            if ($request->filled('servicios')) {
                foreach ($request->servicios as $s) {
                    $cotizacion->servicios()->create([
                        'id_servicio' => $s['id'],
                        'cantidad' => $s['cantidad'],
                        'precio' => round((float) $s['precio'], 2),
                        'subtotal' => round((int) $s['cantidad'] * round((float) $s['precio'], 2), 2),
                    ]);
                }
            }

            if ($request->filled('productos')) {
                foreach ($request->productos as $p) {
                    $cotizacion->productos()->create([
                        'id_producto' => $p['id'],
                        'cantidad' => $p['cantidad'],
                        'precio_unitario' => round((float) $p['precio'], 2),
                        'subtotal' => round((int) $p['cantidad'] * round((float) $p['precio'], 2), 2),
                    ]);
                }
            }
        });

        return redirect()->route('admin.cotizaciones.index')
            ->with('success', 'Cotización creada exitosamente.');
    }

    public function show(Cotizacion $cotizacione)
    {
        $cotizacione->load(['cliente.usuario', 'vehiculo', 'usuario', 'servicios.servicio', 'productos.producto']);

        return view('admin.cotizaciones.show', compact('cotizacione'));
    }

    // TDLP-010 escenario 3: Convertir cotización aprobada en factura
    public function convertirFactura(Cotizacion $cotizacione)
    {
        if ($cotizacione->estado !== 'Aprobada') {
            return back()->with('error', 'Solo se pueden convertir cotizaciones aprobadas.');
        }

        $factura = DB::transaction(function () use ($cotizacione) {
            $cotizacione = Cotizacion::whereKey($cotizacione->getKey())->lockForUpdate()->firstOrFail();
            $existente = Factura::where('id_cotizacion', $cotizacione->id_cotizacion)->first();
            if ($existente) {
                return $existente;
            }
            abort_unless($cotizacione->estado === 'Aprobada', 422);
            $numero = 'F-'.Str::ulid();

            $factura = Factura::create([
                'id_cliente' => $cotizacione->id_cliente,
                'id_orden' => null,
                'id_cotizacion' => $cotizacione->id_cotizacion,
                'numero_factura' => $numero,
                'fecha' => now()->toDateString(),
                'subtotal' => $cotizacione->subtotal,
                'impuesto' => $cotizacione->impuesto,
                'total' => $cotizacione->total,
                'estado' => 'Pendiente',
            ]);

            // Notificar al cliente
            if ($cotizacione->cliente?->id_usuario) {
                Notificacion::create([
                    'id_usuario_destinatario' => $cotizacione->cliente->id_usuario,
                    'id_vehiculo' => $cotizacione->id_vehiculo,
                    'tipo' => 'factura_generada',
                    'titulo' => "Factura Generada #{$numero}",
                    'descripcion' => "Se ha generado la factura {$numero} correspondiente a tu cotización #{$cotizacione->id_cotizacion}. Ya puedes consultarla y descargarla en PDF desde tu portal.",
                    'leida' => false,
                ]);
            }

            return $factura;
        });

        return redirect()->route('admin.facturas.show', $factura)
            ->with('success', "Factura {$factura->numero_factura} generada exitosamente a partir de la cotización.");
    }

    // TDLP-010 escenario 6: Rechazar cotización
    public function rechazar(Cotizacion $cotizacione)
    {
        $cotizacione->update(['estado' => 'Rechazada']);

        return redirect()->route('admin.cotizaciones.show', $cotizacione)
            ->with('success', 'Cotización marcada como Rechazada.');
    }
}
