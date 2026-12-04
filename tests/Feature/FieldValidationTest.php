<?php

namespace Tests\Feature;

use App\Models\Admin\EstadoOt;
use App\Models\Admin\Proveedor;
use App\Models\Admin\Rol;
use App\Models\Admin\Usuario;
use App\Models\Cliente\Cliente;
use App\Models\Tecnico\EstadoVehiculo;
use App\Models\Tecnico\OrdenTrabajo;
use App\Models\Tecnico\Vehiculo;
use Database\Seeders\ProductionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FieldValidationTest extends TestCase
{
    private Usuario $admin;

    private Usuario $tech;

    private Usuario $customer;

    private Vehiculo $vehicle;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
        $this->seed(ProductionSeeder::class);
        $hash = Hash::make('Prueba123!');
        foreach (['admin' => 'Administrador', 'tech' => 'Técnico', 'customer' => 'Cliente'] as $key => $role) {
            $this->$key = Usuario::create(['nombre' => 'María José Pérez', 'correo' => $key.'@example.test', 'password' => $hash, 'activo' => true, 'id_rol' => Rol::where('nombre_rol', $role)->value('id_rol')]);
        }
        $client = Cliente::create(['id_usuario' => $this->customer->id_usuario, 'documento' => 'VALIDACION']);
        $this->vehicle = Vehiculo::create(['id_cliente' => $client->id_cliente, 'id_estado' => EstadoVehiculo::firstOrFail()->id_estado, 'placa' => 'VAL-123', 'marca' => 'Toyota', 'modelo' => 'Corolla 2024', 'anio' => 2024]);
        $this->withSession(['_token' => 'validation-test'])->withHeader('X-CSRF-TOKEN', 'validation-test');
    }

    private function registration(): array
    {
        return ['nombre' => 'María José Pérez', 'documento' => '12345678', 'correo' => 'nuevo@example.test', 'telefono' => '3001234567', 'password' => 'Registro123!', 'password_confirmation' => 'Registro123!', 'direccion' => 'Calle 12 # 3-45'];
    }

    private function order(string $date): array
    {
        return ['id_vehiculo' => $this->vehicle->id_vehiculo, 'id_usuario' => $this->tech->id_usuario, 'id_estado' => EstadoOt::where('nombre', 'Pendiente')->value('id_estado'), 'fecha_ingreso' => $date];
    }

    public function test_registration_rejects_non_numeric_contact_and_names_with_numbers(): void
    {
        $payload = $this->registration();
        $payload['telefono'] = '300ABC4567';
        $payload['nombre'] = 'María 123';
        $this->postJson('/register', $payload)->assertUnprocessable()->assertJsonValidationErrors(['telefono', 'nombre']);
        $this->assertDatabaseMissing('usuarios', ['correo' => $payload['correo']]);
    }

    public function test_registration_accepts_accents_and_preserves_numeric_contact_and_address(): void
    {
        $payload = $this->registration();
        $payload['nombre'] = "María-José O'Connor";
        $payload['telefono'] = '03001234567';
        $this->postJson('/register', $payload)->assertRedirect(route('cliente.dashboard'));
        $this->assertDatabaseHas('usuarios', ['correo' => $payload['correo'], 'nombre' => $payload['nombre'], 'telefono' => '03001234567']);
        $this->assertDatabaseHas('clientes', ['documento' => '12345678', 'direccion' => 'Calle 12 # 3-45']);
    }

    public function test_optional_phone_can_be_left_empty(): void
    {
        $payload = $this->registration();
        $payload['telefono'] = null;
        $this->post('/register', $payload)->assertRedirect(route('cliente.dashboard'));
        $this->assertDatabaseHas('usuarios', ['correo' => $payload['correo'], 'telefono' => null]);
    }

    public function test_admin_create_and_update_apply_person_and_contact_rules(): void
    {
        $payload = ['nombre' => 'Carlos 123', 'correo' => 'alta@example.test', 'id_rol' => $this->customer->id_rol, 'telefono' => 'numero123', 'password' => 'Prueba123!', 'password_confirmation' => 'Prueba123!'];
        $this->actingAs($this->admin)->postJson('/admin/usuarios', $payload)->assertUnprocessable()->assertJsonValidationErrors(['nombre', 'telefono']);
        unset($payload['password'], $payload['password_confirmation']);
        $payload['correo'] = $this->customer->correo;
        $this->putJson('/admin/usuarios/'.$this->customer->id_usuario, $payload)->assertUnprocessable()->assertJsonValidationErrors(['nombre', 'telefono']);
        $this->assertSame('María José Pérez', $this->customer->fresh()->nombre);
    }

    public function test_provider_business_names_allow_numbers_but_contacts_do_not(): void
    {
        $payload = ['nombre' => '3M Repuestos S.A.S.', 'documento' => '900123456-1', 'telefono' => '3001234567'];
        $this->actingAs($this->admin)->post('/admin/proveedores', $payload)->assertSessionHas('success');
        $provider = Proveedor::firstOrFail();
        $this->assertSame($payload['nombre'], $provider->nombre);
        $payload['telefono'] = '300abc4567';
        $this->putJson('/admin/proveedores/'.$provider->id_proveedor, $payload)->assertUnprocessable()->assertJsonValidationErrors('telefono');
        $this->assertSame('3001234567', $provider->fresh()->telefono);
        $payload['documento'] = '900123456-2';
        $this->postJson('/admin/proveedores', $payload)->assertUnprocessable()->assertJsonValidationErrors('telefono');
    }

    public function test_contact_rejects_symbols_short_numbers_and_non_scalar_values(): void
    {
        $this->actingAs($this->admin);
        foreach (['+573001234567', '123', '300 123 4567', ['3001234567'], '123456789012345678901'] as $phone) {
            $this->putJson('/admin/usuarios/'.$this->customer->id_usuario, ['nombre' => 'María José Pérez', 'correo' => $this->customer->correo, 'id_rol' => $this->customer->id_rol, 'telefono' => $phone, 'activo' => 1])->assertUnprocessable()->assertJsonValidationErrors('telefono');
        }
    }

    public function test_new_order_rejects_past_or_malformed_dates_even_with_direct_requests(): void
    {
        $this->actingAs($this->admin);
        foreach ([today()->subDay()->toDateString(), '2026-02-30', 'ayer'] as $date) {
            $this->postJson('/admin/ordenes', $this->order($date))->assertUnprocessable()->assertJsonValidationErrors('fecha_ingreso');
        }
        $this->assertDatabaseCount('ordenes_trabajo', 0);
    }

    public function test_new_order_accepts_today(): void
    {
        $this->actingAs($this->admin)->post('/admin/ordenes', $this->order(today()->toDateString()))->assertSessionHas('success');
        $this->assertDatabaseCount('ordenes_trabajo', 1);
    }

    public function test_new_order_accepts_future_dates(): void
    {
        $this->actingAs($this->admin)->post('/admin/ordenes', $this->order(today()->addDay()->toDateString()))->assertSessionHas('success');
        $this->assertDatabaseCount('ordenes_trabajo', 1);
    }

    public function test_order_calendar_disables_past_dates_and_historical_orders_remain_editable(): void
    {
        $this->actingAs($this->admin)->get('/admin/ordenes/create')->assertOk()->assertSee('min="'.today()->toDateString().'"', false);
        $order = OrdenTrabajo::create($this->order(today()->subDays(5)->toDateString()));
        $this->put('/admin/ordenes/'.$order->id_orden, ['id_estado' => $order->id_estado, 'observaciones' => 'Seguimiento de orden histórica'])->assertSessionHas('success');
        $this->assertSame('Seguimiento de orden histórica', $order->fresh()->observaciones);
    }
}
