<?php

namespace Tests\Feature;

use App\Models\Admin\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ClienteMovilTest extends TestCase
{
    use RefreshDatabase;

    public function test_cliente_reserva_desde_app_y_comparte_agenda_con_web(): void
    {
        $this->withoutVite();
        $api = '/api/v1/cliente';
        $rol = DB::table('roles')->insertGetId(['nombre_rol' => 'Cliente']);
        $estado = DB::table('estado_vehiculo')->insertGetId(['nombre_estado' => 'Activo']);
        foreach (['ANA123', 'LUZ456'] as $placa) {
            $usuario = Usuario::create(['id_rol' => $rol, 'nombre' => $placa,
                'correo' => "$placa@example.test", 'password' => Hash::make('clave-de-prueba'), 'activo' => true]);
            $cliente = DB::table('clientes')->insertGetId(['id_usuario' => $usuario->getKey(), 'documento' => $placa]);
            $vehiculos[$placa] = DB::table('vehiculos')->insertGetId(['id_cliente' => $cliente,
                'id_estado' => $estado, 'placa' => $placa, 'marca' => 'Prueba', 'modelo' => 'A']);
        }
        $this->getJson("$api/panel")->assertUnauthorized();
        $this->getJson("$api/sesion")->assertOk()->assertJsonStructure(['csrf']);
        $this->postJson("$api/login", ['correo' => 'ANA123@example.test', 'password' => 'clave-de-prueba'])
            ->assertOk()->assertJsonPath('nombre', 'ANA123');
        $this->getJson("$api/panel")->assertOk()->assertJsonCount(1, 'vehiculos')->assertJsonPath('vehiculos.0.placa', 'ANA123');
        $datos = ['fecha' => now()->addWeek()->toDateString(), 'hora' => '09:30', 'motivo' => 'Revisión de pintura'];
        $this->postJson("$api/citas", $datos + ['id_vehiculo' => $vehiculos['LUZ456']])->assertNotFound();
        $cita = $datos + ['id_vehiculo' => $vehiculos['ANA123']];
        $this->postJson("$api/citas", $cita)->assertCreated()->assertJsonStructure(['id_cita', 'referencia']);
        $this->postJson("$api/citas", $cita)->assertConflict();
        $this->post('/cliente/citas', $cita)->assertSessionHas('error');
        $this->getJson("$api/panel")->assertJsonCount(1, 'citas')->assertJsonPath('citas.0.estado', 'Pendiente');
        $this->get('/cliente/citas')->assertViewHas('citas', fn ($citas) => $citas->count() === 1);
        $this->postJson("$api/logout")->assertNoContent();
        $this->getJson("$api/panel")->assertUnauthorized();
    }
}
