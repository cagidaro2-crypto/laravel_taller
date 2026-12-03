<?php

namespace Tests\Feature;

use App\Models\Admin\Rol;
use App\Models\Admin\Usuario;
use App\Models\Cliente\Cliente;
use App\Models\Tecnico\EstadoVehiculo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VehicleRegistrationTest extends TestCase
{
    private Cliente $cliente;

    protected function setUp(): void
    {
        parent::setUp();
        $compiled = storage_path('framework/testing/vehicle-registration-views');
        \Illuminate\Support\Facades\File::ensureDirectoryExists($compiled);
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:', 'session.driver' => 'array', 'cache.default' => 'array', 'view.compiled' => $compiled]);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
        $role = Rol::create(['nombre_rol' => 'Cliente']);
        $user = Usuario::create(['nombre' => 'Cliente de prueba', 'correo' => 'cliente@example.test', 'password' => 'unused', 'id_rol' => $role->id_rol, 'activo' => true]);
        $this->cliente = Cliente::create(['id_usuario' => $user->id_usuario, 'documento' => 'PRUEBA']);
        EstadoVehiculo::create(['nombre_estado' => 'Recibido']);
        $this->actingAs($user);
        $this->withSession(['_token' => 'registration-test-token'])->withHeader('X-CSRF-TOKEN', 'registration-test-token');
    }

    public function test_registration_opens_on_the_existing_list_and_dashboard(): void
    {
        $this->get(route('cliente.vehiculos.create'))->assertRedirect(route('cliente.vehiculos.index', ['registrar' => 1]));
        $this->get(route('cliente.vehiculos.index', ['registrar' => 1]))->assertOk()
            ->assertSee('id="vehicle-registration"', false)->assertSee('data-open-on-load', false)->assertSee('data-open-vehicle', false);
        $this->get(route('cliente.dashboard'))->assertOk()->assertSee('id="vehicle-registration"', false)->assertSee('data-open-vehicle', false);
    }

    public function test_registration_returns_json_and_uses_the_authenticated_customer(): void
    {
        $this->postJson(route('cliente.vehiculos.store'), [
            'placa' => 'ABC-123', 'marca' => 'Toyota', 'modelo' => 'Corolla', 'anio' => 2024, 'color' => 'Blanco', 'id_cliente' => 999,
        ])->assertCreated()->assertJsonPath('message', 'Vehículo registrado exitosamente.')->assertJsonStructure(['id']);
        $this->assertDatabaseHas('vehiculos', ['placa' => 'ABC-123', 'id_cliente' => $this->cliente->id_cliente, 'anio' => 2024]);
    }

    public function test_invalid_fields_return_errors_without_creating_a_vehicle(): void
    {
        $this->postJson(route('cliente.vehiculos.store'), ['placa' => 'incorrecta', 'anio' => 1800])
            ->assertUnprocessable()->assertJsonValidationErrors(['placa', 'marca', 'modelo', 'anio']);
        $this->assertDatabaseCount('vehiculos', 0);
    }

    public function test_duplicate_submission_does_not_create_another_vehicle(): void
    {
        $data = ['placa' => 'ABC-123', 'marca' => 'Toyota', 'modelo' => 'Corolla'];
        $this->postJson(route('cliente.vehiculos.store'), $data)->assertCreated();
        $this->postJson(route('cliente.vehiculos.store'), $data)->assertUnprocessable()->assertJsonValidationErrors('placa');
        $this->assertDatabaseCount('vehiculos', 1);
    }

    public function test_photos_are_stored_with_the_created_vehicle(): void
    {
        Storage::fake('public');
        $this->post(route('cliente.vehiculos.store'), [
            'placa' => 'ABC-123', 'marca' => 'Toyota', 'modelo' => 'Corolla',
            'fotos' => [UploadedFile::fake()->image('frente.jpg'), UploadedFile::fake()->image('lateral.png')],
        ], ['Accept' => 'application/json'])->assertCreated();
        $vehicle = $this->cliente->vehiculos()->firstOrFail();
        $this->assertCount(2, $vehicle->fotos);
        foreach ($vehicle->fotos as $photo) {
            Storage::disk('public')->assertExists($photo->ruta_foto);
        }
    }

    public function test_missing_initial_state_returns_an_error_in_the_modal(): void
    {
        EstadoVehiculo::query()->delete();
        $this->postJson(route('cliente.vehiculos.store'), ['placa' => 'ABC-123', 'marca' => 'Toyota', 'modelo' => 'Corolla'])
            ->assertUnprocessable()->assertJsonValidationErrors('estado');
        $this->assertDatabaseCount('vehiculos', 0);
    }
}
