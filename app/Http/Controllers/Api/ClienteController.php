<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Cliente\HasClienteProfile;
use App\Http\Controllers\Controller;
use App\Models\Admin\Usuario;
use App\Models\Tecnico\Cita;
use App\Models\Tecnico\Vehiculo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClienteController extends Controller
{
    use HasClienteProfile;

    public function login(Request $request)
    {
        $datos = $request->validate(['correo' => 'required|email', 'password' => 'required|string']);
        $aceptado = Auth::attemptWhen($datos, fn (Usuario $usuario) =>
            $usuario->activo && $usuario->rol?->nombre_rol === 'Cliente'
        );
        if (!$aceptado) {
            return response()->json(['message' => 'Verifica tus datos y que tu cuenta de cliente esté activa.'], 401);
        }
        $request->session()->regenerate();

        return response()->json(['nombre' => $request->user()->nombre, 'csrf' => csrf_token()]);
    }

    public function panel()
    {
        $cliente = $this->clienteId();
        $vehiculos = Vehiculo::where('id_cliente', $cliente)->orderBy('placa')
            ->get(['id_vehiculo', 'placa', 'marca', 'modelo']);
        $citas = Cita::where('id_cliente', $cliente)->with('vehiculo:id_vehiculo,placa')
            ->orderByDesc('fecha')->orderBy('hora')->get()->map(fn (Cita $cita) => [
                'id_cita' => $cita->getKey(), 'placa' => $cita->vehiculo?->placa,
                'fecha' => $cita->fecha->format('Y-m-d'), 'hora' => substr($cita->hora, 0, 5),
                'estado' => $cita->estado, 'motivo' => $cita->motivo,
            ]);

        return response()->json(compact('vehiculos', 'citas'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
