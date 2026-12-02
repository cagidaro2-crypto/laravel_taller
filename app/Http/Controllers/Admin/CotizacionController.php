<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Cotizacion;
use App\Models\Admin\Factura;
use App\Models\Admin\Servicio;
use App\Models\Admin\Producto;
use App\Models\Cliente\Cliente;
use App\Models\Tecnico\Vehiculo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CotizacionController extends Controller
{
    public function index(Request $request)
    {
        $query = Cotizacion::with(['cliente.usuario', 'vehiculo', 'usuario']);

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }
        if ($request->filled('cliente')) {
            $query->whereHas('cliente.usuario', fn($q) => $q->where('nombre', 'like', '%' . $request->cliente . '%'));
        }

        $cotizaciones = $query->orderByDesc('fecha')->paginate(15);

        return view('admin.cotizaciones.index', compact('cotizaciones'));
    }

    public function create()
    {
        $clientes  = Cliente::with('usuario')->get();
        $vehiculos = Vehiculo::with('cliente.usuario')->get();
        $servicios = Servicio::where('activo', true)->get();
        $productos = Producto::where('activo', true)->get();

        return view('admin.cotizaciones.create', compact('clientes', 'vehiculos', 'servicios', 'productos'));
    }

    public function store(Request $request)
    {
        $reglas = [
            'id_cliente' => 'required|exists:clientes,id_cliente',
            'id_vehiculo' => ['nullable', \Illuminate\Validation\Rule::exists('vehiculos', 'id_vehiculo')->where('id_cliente', $request->input('id_cliente'))],
            'fecha' => 'required|date',
            'fecha_vencimiento' => 'nullable|date|after_or_equal:fecha',
        ];
        foreach (['servicios' => 'id_servicio', 'productos' => 'id_producto'] as $tabla => $clave) {
            $reglas[$tabla] = 'nullable|array';
            $reglas["{$tabla}.*.id"] = "required|integer|exists:{$tabla},{$clave}";
            $reglas["{$tabla}.*.cantidad"] = 'required|integer|min:1|max:2147483647';
            $reglas["{$tabla}.*.precio"] = 'required|numeric|decimal:0,2|min:0|max:9999999999.99';
        }
        $datos = $request->validate($reglas, [
            'id_cliente.required' => 'Complete todos los campos requeridos para generar la cotización.',
        ]);

        $servicios = $datos['servicios'] ?? [];
        $productos = $datos['productos'] ?? [];
        if (!$servicios && !$productos) {
            return back()->withInput()->with('error', 'Complete todos los campos requeridos para generar la cotización.');
        }

        $subtotal = 0;
        foreach (array_merge($servicios, $productos) as $linea) {
            $subtotal += round($linea['cantidad'] * $linea['precio'], 2);
        }
        $impuesto = round($subtotal * 0.19, 2);
        $total = round($subtotal + $impuesto, 2);
        if ($total > 9999999999.99) {
            return back()->withInput()->with('error', 'El total supera el importe máximo de la cotización.');
        }

        DB::transaction(function () use ($request, $servicios, $productos, $subtotal, $impuesto, $total) {
            $cotizacion = Cotizacion::create([
                'id_cliente'        => $request->id_cliente,
                'id_vehiculo'       => $request->id_vehiculo,
                'id_usuario'        => Auth::id(),
                'fecha'             => $request->fecha,
                'fecha_vencimiento' => $request->fecha_vencimiento,
                'estado'            => 'Pendiente',
                'subtotal'          => $subtotal,
                'impuesto'          => $impuesto,
                'total'             => $total,
                'observaciones'     => $request->observaciones,
            ]);

            foreach ($servicios as $s) {
                $cotizacion->servicios()->create([
                    'id_servicio' => $s['id'],
                    'cantidad'    => $s['cantidad'],
                    'precio'      => $s['precio'],
                    'subtotal'    => round($s['cantidad'] * $s['precio'], 2),
                ]);
            }

            foreach ($productos as $p) {
                $cotizacion->productos()->create([
                    'id_producto'    => $p['id'],
                    'cantidad'       => $p['cantidad'],
                    'precio_unitario'=> $p['precio'],
                    'subtotal'       => round($p['cantidad'] * $p['precio'], 2),
                ]);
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
            $numero = Factura::siguienteNumero();

            $factura = Factura::create([
                'id_cliente'     => $cotizacione->id_cliente,
                'id_orden'       => null,
                'id_cotizacion'  => $cotizacione->id_cotizacion,
                'numero_factura' => $numero,
                'fecha'          => now()->toDateString(),
                'subtotal'       => $cotizacione->subtotal,
                'impuesto'       => $cotizacione->impuesto,
                'total'          => $cotizacione->total,
                'estado'         => 'Pendiente',
            ]);

            // Notificar al cliente
            if ($cotizacione->cliente?->id_usuario) {
                \App\Models\Admin\Notificacion::create([
                    'id_usuario_destinatario' => $cotizacione->cliente->id_usuario,
                    'id_vehiculo'            => $cotizacione->id_vehiculo,
                    'tipo'                   => 'factura_generada',
                    'titulo'                 => "Factura Generada #{$numero}",
                    'descripcion'            => "Se ha generado la factura {$numero} correspondiente a tu cotización #{$cotizacione->id_cotizacion}. Ya puedes consultarla y descargarla en PDF desde tu portal.",
                    'leida'                  => false,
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
