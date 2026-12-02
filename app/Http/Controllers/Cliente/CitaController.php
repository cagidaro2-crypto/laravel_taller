<?php

namespace App\Http\Controllers\Cliente;

use App\Http\Controllers\Controller;
use App\Models\Tecnico\Cita;
use App\Models\Tecnico\Vehiculo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Auth;

class CitaController extends Controller
{
    use HasClienteProfile;

    public function index()
    {
        $citas = Cita::where('id_cliente', $this->clienteId())
            ->with('vehiculo')
            ->orderByDesc('fecha')
            ->get();

        return view('cliente.citas.index', compact('citas'));
    }

    public function create()
    {
        $vehiculos = Vehiculo::where('id_cliente', $this->clienteId())->get();

        if ($vehiculos->isEmpty()) {
            return redirect()->route('cliente.vehiculos.index')
                ->with('info', 'Debe registrarse e iniciar sesión antes de agendar una cita.');
        }

        return view('cliente.citas.create', compact('vehiculos'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_vehiculo' => 'required|exists:vehiculos,id_vehiculo',
            'fecha'       => 'required|date_format:Y-m-d',
            'hora'        => 'required|date_format:H:i',
            'motivo'      => 'nullable|string|max:255',
        ], [
            'id_vehiculo.required' => 'Debe completar todos los campos obligatorios.',
            'fecha.required'       => 'Debe completar todos los campos obligatorios.',
            'hora.required'        => 'Debe completar todos los campos obligatorios.',
        ]);

        $ahora = now(config('app.zona_horaria_taller'));
        if ($request->fecha . ' ' . $request->hora <= $ahora->format('Y-m-d H:i')) {
            throw ValidationException::withMessages(['hora' => 'Seleccione una fecha y hora futuras.']);
        }

        // BUG #12 CORRECCIÓN: Validar que el vehículo pertenezca al cliente
        $vehiculo = Vehiculo::where('id_vehiculo', $request->id_vehiculo)
            ->where('id_cliente', $this->clienteId())
            ->firstOrFail();

        $clave = 'agenda:'.$request->fecha.':'.$request->hora;
        try {
            $cita = Cache::lock($clave, 30)->block(5, function () use ($request, $vehiculo) {
                // TDLP-020 escenario 2: horario ocupado
                $ocupado = Cita::whereDate('fecha', $request->fecha)
                    ->where('hora', $request->hora)
                    ->whereNotIn('estado', ['Cancelado'])
                    ->exists();

                if ($ocupado) {
                    return null;
                }

                $referencia = 'CIT-' . strtoupper(uniqid());

                return Cita::create([
                    'id_cliente'   => $vehiculo->id_cliente,
                    'id_vehiculo'  => $vehiculo->getKey(),
                    'fecha'        => $request->fecha,
                    'hora'         => $request->hora,
                    'motivo'       => $request->motivo,
                    'estado'       => 'Pendiente',
                    'observaciones'=> $referencia,
                ]);
            });
        } catch (LockTimeoutException) {
            $cita = null;
        }

        if (!$cita) {
            $mensaje = 'El horario seleccionado no está disponible. Por favor elige otro horario.';
            return $request->is('api/*') ? response()->json(['message' => $mensaje], 409)
                : back()->withInput()->with('error', $mensaje);
        }

        $referencia = $cita->observaciones;
        if ($request->is('api/*')) {
            return response()->json(['id_cita' => $cita->getKey(), 'referencia' => $referencia], 201);
        }

        return redirect()->route('cliente.citas.index')
            ->with('success', "Cita agendada exitosamente para el {$cita->fecha->format('d/m/Y')} a las {$cita->hora}. Número de referencia: {$referencia}.");
    }

    public function show(Cita $cita)
    {
        abort_if($cita->id_cliente !== $this->clienteId(), 403);
        $cita->load(['vehiculo', 'usuario']);
        return view('cliente.citas.show', compact('cita'));
    }

    // TDLP-020 escenario 3: cancelar cita
    public function cancelar(Cita $cita)
    {
        abort_if($cita->id_cliente !== $this->clienteId(), 403);

        $cita->update(['estado' => 'Cancelado']);

        return redirect()->route('cliente.citas.index')
            ->with('success', 'Tu cita ha sido cancelada. El taller ha sido notificado del cambio.');
    }
}
