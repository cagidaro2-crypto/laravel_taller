<?php

namespace App\Http\Controllers\Tecnico;

use App\Http\Controllers\Controller;
use App\Models\Tecnico\EstadoVehiculo;
use App\Models\Tecnico\Vehiculo;
use App\Services\VehiclePhotoService;
use App\Support\ListadoFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VehiculoController extends Controller
{
    public function index(Request $request)
    {
        // CORRECCIÓN: Técnico ve TODOS los vehículos (necesita ver clientes nuevos)
        // Ya que puede ser asignado a órdenes de cualquier vehículo
        // La seguridad está en que solo puede actualizar vehículos de sus órdenes
        $query = Vehiculo::with(['cliente.usuario', 'estado', 'fotos', 'ordenesTrabajo' => function ($q) {
            $q->where('id_usuario', Auth::id());
        }]);

        $vehiculos = $query->tap(fn ($query) => ListadoFilters::apply($query, 'tecnico.vehiculos'))->paginate(15)->withQueryString();
        $estados = EstadoVehiculo::all();

        return view('tecnico.vehiculos.index', compact('vehiculos', 'estados'));
    }

    public function show(Vehiculo $vehiculo)
    {
        $vehiculo->load(['cliente.usuario', 'estado', 'fotos', 'historial', 'ordenesTrabajo.estado', 'ventas.usuario', 'ventas.detalles']);

        return view('tecnico.vehiculos.show', compact('vehiculo'));
    }

    // TDLP-008: Actualizar estado del vehículo
    public function actualizarEstado(Request $request, Vehiculo $vehiculo)
    {
        abort_unless($vehiculo->ordenesTrabajo()->where('id_usuario', Auth::id())->exists(), 403);
        // BUG #4 CORRECCIÓN: ALTO - Lógica de máquina de estado inconsistente
        // Definir transiciones de estado válidas según el flujo de trabajo
        $estadosFinales = ['Terminado', 'Finalizado', 'Listo para Entregar', 'Entregado'];

        $request->validate([
            'id_estado' => 'required|integer|exists:estado_vehiculo,id_estado',
        ]);

        $nuevoEstado = EstadoVehiculo::findOrFail($request->id_estado);

        // BUG FIX: Permitir transición a estado final SOLO si tiene orden activa (no finalizada)
        // Para estados no-finales, simplemente permitir cambio
        // Para estados finales, verificar que haya al menos una orden completada
        if (in_array($nuevoEstado->nombre_estado, $estadosFinales)) {
            $tieneOrdenCompletada = $vehiculo->ordenesTrabajo()
                ->where('id_usuario', Auth::id())
                ->whereHas('estado', fn ($q) => $q->whereIn('nombre', ['Terminado', 'Finalizado', 'Entregado']))
                ->exists();

            if (! $tieneOrdenCompletada) {
                return back()->with('error', 'No es posible marcar como '.$nuevoEstado->nombre_estado.' porque el vehículo no tiene órdenes de trabajo completadas.');
            }
        } else {
            // Para estados intermedios, verificar que haya al menos una orden en proceso
            $tieneOrdenActiva = $vehiculo->ordenesTrabajo()
                ->where('id_usuario', Auth::id())
                ->whereHas('estado', fn ($q) => $q->whereNotIn('nombre', ['Terminado', 'Finalizado', 'Entregado', 'Cancelado']))
                ->exists();

            if (! $tieneOrdenActiva) {
                return back()->with('error', 'No es posible actualizar el estado porque el vehículo no tiene una orden de servicio activa.');
            }
        }

        $vehiculo->update(['id_estado' => $request->id_estado]);

        return back()->with('success', 'Estado del vehículo actualizado correctamente.');
    }

    // TDLP-009: Subir foto del vehículo
    public function subirFoto(Request $request, Vehiculo $vehiculo)
    {
        abort_unless($vehiculo->ordenesTrabajo()->where('id_usuario', Auth::id())->exists(), 403);
        $request->validate([
            'foto' => 'required|image|mimes:jpg,jpeg,png|max:10240',
            'descripcion' => 'nullable|string|max:255',
        ], [
            'foto.required' => 'Seleccione una fotografía.',
            'foto.mimes' => 'El formato del archivo no es válido. Se aceptan únicamente: JPG, PNG, JPEG.',
            'foto.max' => 'El archivo supera el tamaño máximo permitido de 10 MB.',
        ]);

        app(VehiclePhotoService::class)->attach($vehiculo, $request->file('foto'), $request->descripcion);

        return back()->with('success', 'Fotografía subida exitosamente.');
    }
}
