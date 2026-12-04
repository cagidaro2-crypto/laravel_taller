<?php

namespace Tests\Feature;

use App\Http\Controllers\Tecnico\ConsumoMaterialController;
use App\Models\Admin\CategoriaProducto;
use App\Models\Admin\EstadoOt;
use App\Models\Admin\Producto;
use App\Models\Admin\Rol;
use App\Models\Admin\Usuario;
use App\Models\Cliente\Cliente;
use App\Models\Tecnico\EstadoVehiculo;
use App\Models\Tecnico\OrdenTrabajo;
use App\Models\Tecnico\Vehiculo;
use Database\Seeders\ProductionSeeder;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\DatabaseSessionHandler;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class ConsistencyAuditTest extends TestCase
{
    private Usuario $admin;

    private Usuario $tech;

    private Usuario $customer;

    private Cliente $client;

    private Vehiculo $vehicle;

    private OrdenTrabajo $order;

    private Producto $product;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
        $this->seed(ProductionSeeder::class);
        Mail::fake();
        Storage::fake('public');
        $hash = Hash::make('Prueba123!');
        foreach (['admin' => 'Administrador', 'tech' => 'Técnico', 'customer' => 'Cliente'] as $key => $role) {
            $this->$key = Usuario::create(['nombre' => 'Prueba de sistema', 'correo' => $key.'@example.test', 'password' => $hash, 'activo' => true, 'id_rol' => Rol::where('nombre_rol', $role)->value('id_rol')]);
        }
        $this->client = Cliente::create(['id_usuario' => $this->customer->id_usuario, 'documento' => 'CONSISTENCIA']);
        $this->vehicle = Vehiculo::create(['id_cliente' => $this->client->id_cliente, 'id_estado' => EstadoVehiculo::firstOrFail()->id_estado, 'placa' => 'CON-123', 'marca' => 'Toyota', 'modelo' => 'Corolla']);
        $this->order = OrdenTrabajo::create(['id_vehiculo' => $this->vehicle->id_vehiculo, 'id_estado' => EstadoOt::firstOrFail()->id_estado, 'id_usuario' => $this->tech->id_usuario, 'fecha_ingreso' => today()->toDateString()]);
        $category = CategoriaProducto::create(['nombre' => 'Pinturas', 'activo' => true]);
        $this->product = Producto::create(['id_categoria' => $category->id_categoria, 'nombre' => 'Pintura', 'codigo' => 'CON-P', 'precio_venta' => 1000, 'activo' => true]);
        $this->product->inventario()->create(['cantidad' => 10, 'stock_minimo' => 1]);
        $this->withSession(['_token' => 'consistency'])->withHeader('X-CSRF-TOKEN', 'consistency');
    }

    public function test_fresh_install_supports_the_real_database_session_handler(): void
    {
        $this->actingAs($this->customer);
        $handler = new DatabaseSessionHandler(DB::connection(), 'sessions', 120, app());
        $handler->write('consistency-session', 'session-payload');
        $this->assertDatabaseHas('sessions', ['id' => 'consistency-session', 'user_id' => $this->customer->id_usuario]);
        $this->assertSame('session-payload', $handler->read('consistency-session'));
    }

    public function test_login_can_persist_authenticated_sessions_in_the_database(): void
    {
        config(['session.driver' => 'database']);
        $this->app->forgetInstance('session.store');
        $this->app['session']->forgetDrivers();
        Auth::forgetGuards();
        $page = $this->get('/login')->assertOk();
        $cookieName = config('session.cookie');
        $cookie = $page->getCookie($cookieName)->getValue();
        $token = $this->app['session']->driver('database')->token();
        $this->withCookie($cookieName, $cookie)->withHeader('X-CSRF-TOKEN', $token)
            ->post('/login', ['correo' => $this->customer->correo, 'password' => 'Prueba123!'])
            ->assertRedirect(route('cliente.dashboard'));
        $this->assertAuthenticatedAs($this->customer);
        $this->assertDatabaseHas('sessions', ['user_id' => $this->customer->id_usuario]);
    }

    public function test_session_migration_preserves_legacy_associations_and_existing_user_ids(): void
    {
        $row = ['id_usuario' => $this->customer->id_usuario, 'payload' => '', 'last_activity' => now()->timestamp];
        DB::table('sessions')->insert($row + ['id' => 'legacy-session', 'user_id' => null]);
        DB::table('sessions')->insert($row + ['id' => 'standard-session', 'user_id' => $this->admin->id_usuario]);
        $migration = require database_path('migrations/2026_12_04_000002_add_standard_user_id_to_sessions.php');
        $migration->up();
        $migration->up();
        $this->assertDatabaseHas('sessions', ['id' => 'legacy-session', 'user_id' => $this->customer->id_usuario]);
        $this->assertDatabaseHas('sessions', ['id' => 'standard-session', 'user_id' => $this->admin->id_usuario]);
        $this->assertDatabaseCount('sessions', 2);
    }

    public function test_session_migration_repairs_a_database_missing_its_session_table(): void
    {
        Schema::drop('sessions');
        $migration = require database_path('migrations/2026_12_04_000002_add_standard_user_id_to_sessions.php');
        $migration->up();
        $migration->up();
        $this->actingAs($this->customer);
        $handler = new DatabaseSessionHandler(DB::connection(), 'sessions', 120, app());
        $handler->write('restored-session', 'valid-session');
        $this->assertDatabaseHas('sessions', ['id' => 'restored-session', 'user_id' => $this->customer->id_usuario]);
        $this->assertSame('valid-session', $handler->read('restored-session'));
    }

    public function test_order_and_quote_identifiers_cannot_be_arrays(): void
    {
        $this->actingAs($this->admin);
        $this->postJson('/admin/ordenes', ['id_vehiculo' => [$this->vehicle->id_vehiculo], 'id_usuario' => $this->tech->id_usuario, 'id_estado' => $this->order->id_estado, 'fecha_ingreso' => today()->toDateString()])->assertUnprocessable()->assertJsonValidationErrors('id_vehiculo');
        $this->postJson('/admin/cotizaciones', ['id_cliente' => [$this->client->id_cliente], 'fecha' => today()->toDateString(), 'servicios' => []])->assertUnprocessable()->assertJsonValidationErrors('id_cliente');
        $this->assertDatabaseCount('ordenes_trabajo', 1);
        $this->assertDatabaseCount('cotizaciones', 0);
    }

    public function test_consumption_product_identifier_cannot_be_an_array(): void
    {
        $this->actingAs($this->tech)->postJson('/tecnico/ordenes/'.$this->order->id_orden.'/materiales', ['id_producto' => [$this->product->id_producto], 'cantidad_usada' => 1])->assertUnprocessable()->assertJsonValidationErrors('id_producto');
        $this->assertEquals(10, $this->product->inventario->fresh()->cantidad);
    }

    public function test_vehicle_extra_fields_are_validated_before_inserting(): void
    {
        $this->actingAs($this->customer)->postJson('/cliente/vehiculos', ['placa' => 'NUE-123', 'marca' => 'Toyota', 'modelo' => 'Corolla', 'tipo' => ['Sedán'], 'vin' => ['VIN123']])->assertUnprocessable()->assertJsonValidationErrors(['tipo', 'vin']);
        $this->assertDatabaseCount('vehiculos', 1);
    }

    public function test_failed_photo_storage_does_not_leave_a_registered_vehicle(): void
    {
        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('putFileAs')->once()->andReturnFalse();
        Storage::shouldReceive('disk')->with('public')->andReturn($disk);
        $this->actingAs($this->customer)->postJson('/cliente/vehiculos', ['placa' => 'NUE-123', 'marca' => 'Toyota', 'modelo' => 'Corolla', 'fotos' => [UploadedFile::fake()->image('foto.jpg')]])->assertUnprocessable()->assertJsonValidationErrors('fotos');
        $this->assertDatabaseCount('vehiculos', 1);
        $this->assertDatabaseCount('vehiculo_fotos', 0);
    }

    public function test_partial_photo_failure_rolls_back_records_and_cleans_saved_files(): void
    {
        $realDisk = Storage::disk('public');
        $disk = Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('putFileAs')->once()->andReturnUsing(fn (...$args) => $realDisk->putFileAs(...$args));
        $disk->shouldReceive('putFileAs')->once()->andReturnFalse();
        $disk->shouldReceive('delete')->andReturnUsing(fn ($paths) => $realDisk->delete($paths));
        Storage::shouldReceive('disk')->with('public')->andReturn($disk);
        $this->actingAs($this->customer)->postJson('/cliente/vehiculos', ['placa' => 'NUE-123', 'marca' => 'Toyota', 'modelo' => 'Corolla', 'fotos' => [UploadedFile::fake()->image('primera.jpg'), UploadedFile::fake()->image('segunda.jpg')]])->assertUnprocessable();
        $this->assertDatabaseCount('vehiculos', 1);
        $this->assertDatabaseCount('vehiculo_fotos', 0);
        $this->assertCount(0, $realDisk->allFiles());
    }

    public function test_invalid_photo_description_is_rejected_before_storing_the_file(): void
    {
        $this->actingAs($this->customer)->postJson('/cliente/vehiculos/'.$this->vehicle->id_vehiculo.'/foto', ['foto' => UploadedFile::fake()->image('foto.jpg'), 'descripcion' => ['incorrecta']])->assertUnprocessable()->assertJsonValidationErrors('descripcion');
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_repeated_consumption_deletion_does_not_credit_inventory_twice(): void
    {
        $this->actingAs($this->tech);
        $this->product->inventario()->update(['cantidad' => 8]);
        $consumption = $this->order->consumoMateriales()->create(['id_producto' => $this->product->id_producto, 'cantidad_usada' => 2, 'precio_unitario' => 1000, 'subtotal' => 2000, 'fecha_consumo' => now()]);
        $stale = $consumption->fresh();
        app(ConsumoMaterialController::class)->destroy($consumption);
        app(ConsumoMaterialController::class)->destroy($stale);
        $this->assertEquals(10, $this->product->inventario()->firstOrFail()->cantidad);
        $this->assertDatabaseCount('consumo_materiales', 0);
    }

    public function test_changing_password_invalidates_previously_issued_recovery_links(): void
    {
        $token = 'enlace-anterior';
        cache()->put('password_reset_'.$this->customer->id_usuario, ['token_hash' => hash('sha256', $token), 'expires_at' => now()->addMinutes(30)], 1800);
        $this->actingAs($this->customer)->post('/cambiar-contrasena', ['password_actual' => 'Prueba123!', 'password_nueva' => 'Nueva123!', 'password_nueva_confirmation' => 'Nueva123!'])->assertSessionHas('success');
        Auth::logout();
        $this->get(route('password.reset.form', ['id' => $this->customer->id_usuario, 'token' => $token]))->assertRedirect(route('login'))->assertSessionHas('error');
    }

    public function test_array_current_password_produces_validation_instead_of_a_server_error(): void
    {
        $this->actingAs($this->customer)->postJson('/cambiar-contrasena', ['password_actual' => ['Prueba123!'], 'password_nueva' => 'Nueva123!', 'password_nueva_confirmation' => 'Nueva123!'])->assertUnprocessable()->assertJsonValidationErrors('password_actual');
    }

    public function test_registration_logout_button_submits_post_with_csrf(): void
    {
        $page = $this->actingAs($this->customer)->get('/register')->assertOk()->getContent();
        $dom = new \DOMDocument;
        @$dom->loadHTML($page);
        $xpath = new \DOMXPath($dom);
        $this->assertSame(1, $xpath->query('//form[contains(@action,"/logout") and translate(@method,"post","POST")="POST"]//input[@name="_token"]')->length);
    }

    public function test_recovery_route_uses_its_path_parameters_and_rejects_non_numeric_ids(): void
    {
        $token = 'token-de-la-ruta';
        cache()->put('password_reset_'.$this->customer->id_usuario, ['token_hash' => hash('sha256', $token), 'expires_at' => now()->addMinutes(30)], 1800);
        $url = route('password.reset.form', ['id' => $this->customer->id_usuario, 'token' => $token]);
        $this->get($url.'?'.http_build_query(['id' => [$this->customer->id_usuario], 'token' => ['alterado']]))
            ->assertOk()->assertSee('name="token" value="'.$token.'"', false);
        $this->get(route('password.reset.form', ['id' => 'incorrecto', 'token' => $token]))->assertNotFound();
    }
}
