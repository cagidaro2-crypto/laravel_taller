<?php

namespace Tests\Feature;

use App\Models\Admin\CategoriaProducto;
use App\Models\Admin\Cotizacion;
use App\Models\Admin\EstadoOt;
use App\Models\Admin\Factura;
use App\Models\Admin\Producto;
use App\Models\Admin\Rol;
use App\Models\Admin\Servicio;
use App\Models\Admin\Usuario;
use App\Models\Cliente\Cliente;
use App\Models\Tecnico\EstadoVehiculo;
use App\Models\Tecnico\OrdenTrabajo;
use App\Models\Tecnico\Vehiculo;
use Database\Seeders\CategoriaProductoSeeder;
use Database\Seeders\EstadoOtSeeder;
use Database\Seeders\EstadoVehiculoSeeder;
use Database\Seeders\ProductionSeeder;
use Database\Seeders\RolSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdditionalBusinessAuditTest extends TestCase
{
    private array $users = [];

    private Cliente $client;

    private Vehiculo $vehicle;

    private Vehiculo $otherVehicle;

    private OrdenTrabajo $order;

    private Servicio $service;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
        $this->seed(ProductionSeeder::class);
        Mail::fake();
        Storage::fake('public');
        foreach (['admin' => 'Administrador', 'tech' => 'Técnico', 'other_tech' => 'Técnico', 'client' => 'Cliente', 'other_client' => 'Cliente'] as $key => $role) {
            $this->users[$key] = Usuario::create(['nombre' => $key, 'correo' => $key.'@example.test', 'password' => Hash::make('Prueba123!'), 'activo' => true, 'id_rol' => Rol::where('nombre_rol', $role)->value('id_rol')]);
        }
        $this->client = Cliente::create(['id_usuario' => $this->users['client']->id_usuario, 'documento' => 'TEST-1']);
        $otherClient = Cliente::create(['id_usuario' => $this->users['other_client']->id_usuario, 'documento' => 'TEST-2']);
        $state = EstadoVehiculo::where('nombre_estado', 'Recibido')->firstOrFail();
        $this->vehicle = Vehiculo::create(['id_cliente' => $this->client->id_cliente, 'id_estado' => $state->id_estado, 'placa' => 'TES-123', 'marca' => 'Toyota', 'modelo' => 'Corolla', 'anio' => 2024]);
        $this->otherVehicle = Vehiculo::create(['id_cliente' => $otherClient->id_cliente, 'id_estado' => $state->id_estado, 'placa' => 'TES-456', 'marca' => 'Toyota', 'modelo' => 'Corolla', 'anio' => 2024]);
        $this->order = OrdenTrabajo::create(['id_vehiculo' => $this->vehicle->id_vehiculo, 'id_usuario' => $this->users['tech']->id_usuario, 'id_estado' => EstadoOt::where('nombre', 'En proceso')->value('id_estado'), 'fecha_ingreso' => today()->toDateString(), 'subtotal' => 2000, 'impuesto' => 380, 'total' => 2380]);
        $this->service = Servicio::create(['nombre' => 'Pintura', 'precio_base' => 1000, 'activo' => true]);
        $this->order->servicios()->create(['id_servicio' => $this->service->id_servicio, 'cantidad' => 2, 'precio' => 1000, 'subtotal' => 2000]);
        $this->withSession(['_token' => 'additional-audit'])->withHeader('X-CSRF-TOKEN', 'additional-audit');
    }

    private function quotePayload(): array
    {
        return ['id_cliente' => $this->client->id_cliente, 'id_vehiculo' => $this->vehicle->id_vehiculo, 'fecha' => today()->toDateString(), 'servicios' => [['id' => $this->service->id_servicio, 'cantidad' => 2, 'precio' => 1000, 'subtotal' => 1]], 'subtotal' => 1, 'impuesto' => 0, 'total' => 1];
    }

    public function test_technician_cannot_change_state_of_an_unassigned_vehicle(): void
    {
        $this->actingAs($this->users['other_tech'])->patch('/tecnico/vehiculos/'.$this->vehicle->id_vehiculo.'/estado', ['id_estado' => EstadoVehiculo::where('nombre_estado', 'En proceso')->value('id_estado')])->assertForbidden();
        $this->assertSame('Recibido', $this->vehicle->fresh()->estado->nombre_estado);
    }

    public function test_technician_cannot_upload_photos_to_an_unassigned_vehicle(): void
    {
        $this->actingAs($this->users['other_tech'])->post('/tecnico/vehiculos/'.$this->vehicle->id_vehiculo.'/foto', ['foto' => UploadedFile::fake()->image('foto.jpg')])->assertForbidden();
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_assigned_technician_can_use_states_from_the_production_catalogue(): void
    {
        $id = EstadoVehiculo::where('nombre_estado', 'En proceso')->value('id_estado');
        $this->actingAs($this->users['tech'])->patch('/tecnico/vehiculos/'.$this->vehicle->id_vehiculo.'/estado', ['id_estado' => $id])->assertSessionHas('success');
        $this->assertEquals($id, $this->vehicle->fresh()->id_estado);
    }

    public function test_other_technician_cannot_generate_an_order_invoice(): void
    {
        $this->actingAs($this->users['other_tech'])->post('/tecnico/ordenes/'.$this->order->id_orden.'/factura')->assertForbidden();
        $this->assertDatabaseCount('facturas', 0);
    }

    public function test_order_invoice_generation_is_repeatable_without_duplicates(): void
    {
        $this->actingAs($this->users['tech']);
        $url = '/tecnico/ordenes/'.$this->order->id_orden.'/factura';
        $this->post($url)->assertSessionHas('success');
        $this->post($url)->assertRedirect();
        $this->assertDatabaseCount('facturas', 1);
        $this->assertEquals(2380, Factura::firstOrFail()->total);
    }

    public function test_direct_invoice_does_not_bypass_order_assignment(): void
    {
        $this->actingAs($this->users['other_tech'])->post('/tecnico/facturas', ['id_cliente' => $this->client->id_cliente, 'id_orden' => $this->order->id_orden, 'subtotal' => 2000])->assertForbidden();
        $this->assertDatabaseCount('facturas', 0);
    }

    public function test_quote_totals_are_calculated_from_validated_lines(): void
    {
        $this->actingAs($this->users['admin'])->post('/admin/cotizaciones', $this->quotePayload())->assertSessionHas('success');
        $quote = Cotizacion::firstOrFail();
        $this->assertEquals(2000, $quote->subtotal);
        $this->assertEquals(380, $quote->impuesto);
        $this->assertEquals(2380, $quote->total);
        $this->assertEquals(2000, $quote->servicios()->firstOrFail()->subtotal);
    }

    public function test_quote_cannot_link_a_vehicle_belonging_to_another_customer(): void
    {
        $payload = $this->quotePayload();
        $payload['id_vehiculo'] = $this->otherVehicle->id_vehiculo;
        $this->actingAs($this->users['admin'])->postJson('/admin/cotizaciones', $payload)->assertUnprocessable()->assertJsonValidationErrors('id_vehiculo');
        $this->assertDatabaseCount('cotizaciones', 0);
    }

    public function test_quote_rejects_invalid_line_quantities_before_writing(): void
    {
        $payload = $this->quotePayload();
        $payload['servicios'][0]['cantidad'] = -2;
        $this->actingAs($this->users['admin'])->postJson('/admin/cotizaciones', $payload)->assertUnprocessable()->assertJsonValidationErrors('servicios.0.cantidad');
        $this->assertDatabaseCount('cotizaciones', 0);
    }

    public function test_quote_remains_valid_through_its_expiration_date(): void
    {
        $this->travelTo(today()->addHours(15));
        $quote = Cotizacion::create(['id_cliente' => $this->client->id_cliente, 'id_usuario' => $this->users['admin']->id_usuario, 'fecha' => today()->toDateString(), 'fecha_vencimiento' => today()->toDateString(), 'estado' => 'Pendiente', 'subtotal' => 2000, 'impuesto' => 380, 'total' => 2380]);
        $this->actingAs($this->users['client'])->patch('/cliente/cotizaciones/'.$quote->id_cotizacion.'/aprobar')->assertSessionHas('success');
        $this->assertSame('Aprobada', $quote->fresh()->estado);
    }

    public function test_finished_or_cancelled_order_does_not_block_a_new_order(): void
    {
        $this->actingAs($this->users['admin']);
        foreach (['Terminado', 'Cancelado'] as $state) {
            OrdenTrabajo::query()->update(['id_estado' => EstadoOt::where('nombre', $state)->value('id_estado')]);
            $this->post('/admin/ordenes', ['id_vehiculo' => $this->vehicle->id_vehiculo, 'id_usuario' => $this->users['tech']->id_usuario, 'id_estado' => EstadoOt::where('nombre', 'Pendiente')->value('id_estado'), 'fecha_ingreso' => today()->toDateString()])->assertSessionHas('success');
        }
        $this->assertDatabaseCount('ordenes_trabajo', 3);
    }

    public function test_order_cannot_be_assigned_to_a_customer(): void
    {
        $this->actingAs($this->users['admin'])->postJson('/admin/ordenes', ['id_vehiculo' => $this->otherVehicle->id_vehiculo, 'id_usuario' => $this->users['client']->id_usuario, 'id_estado' => EstadoOt::where('nombre', 'Pendiente')->value('id_estado'), 'fecha_ingreso' => today()->toDateString()])->assertUnprocessable()->assertJsonValidationErrors('id_usuario');
    }

    public function test_appointment_requires_a_real_time_and_rejects_a_past_time_today(): void
    {
        $this->actingAs($this->users['client']);
        $payload = ['id_vehiculo' => $this->vehicle->id_vehiculo, 'fecha' => today()->addDay()->toDateString(), 'hora' => 'cualquier-cosa'];
        $this->postJson('/cliente/citas', $payload)->assertUnprocessable()->assertJsonValidationErrors('hora');
        $this->travelTo(today()->addHours(15));
        $payload['fecha'] = today()->toDateString();
        $payload['hora'] = '10:00';
        $this->postJson('/cliente/citas', $payload)->assertUnprocessable();
        $this->assertDatabaseCount('citas', 0);
    }

    public function test_admin_creating_a_customer_with_duplicate_document_gets_validation(): void
    {
        $this->actingAs($this->users['admin'])->postJson('/admin/usuarios', ['nombre' => 'Nuevo', 'correo' => 'nuevo@example.test', 'id_rol' => $this->users['client']->id_rol, 'documento' => $this->client->documento, 'password' => 'Prueba123!', 'password_confirmation' => 'Prueba123!'])->assertUnprocessable()->assertJsonValidationErrors('documento');
        $this->assertDatabaseMissing('usuarios', ['correo' => 'nuevo@example.test']);
    }

    public function test_individual_catalogue_seeders_use_existing_models(): void
    {
        $this->seed([RolSeeder::class, EstadoOtSeeder::class, EstadoVehiculoSeeder::class, CategoriaProductoSeeder::class]);
        $this->assertDatabaseHas('categorias_productos', ['nombre' => 'Accesorios']);
        $this->assertDatabaseHas('estado_vehiculo', ['nombre_estado' => 'Terminado']);
    }

    private function product(string $code): Producto
    {
        $category = CategoriaProducto::firstOrCreate(['nombre' => 'Pinturas'], ['activo' => true]);
        $product = Producto::create(['id_categoria' => $category->id_categoria, 'nombre' => $code, 'codigo' => $code, 'precio_venta' => 1000, 'stock_minimo' => 1, 'activo' => true]);
        $product->inventario()->create(['cantidad' => 10, 'stock_minimo' => 1]);

        return $product;
    }

    public function test_product_update_validates_duplicate_codes_and_synchronizes_stock_threshold(): void
    {
        $product = $this->product('PROD-1');
        $other = $this->product('PROD-2');
        $payload = ['nombre' => $product->nombre, 'id_categoria' => $product->id_categoria, 'precio_venta' => 1000, 'codigo' => $other->codigo];
        $this->actingAs($this->users['admin'])->putJson('/admin/productos/'.$product->id_producto, $payload)->assertUnprocessable()->assertJsonValidationErrors('codigo');
        $payload['codigo'] = $product->codigo;
        $payload['stock_minimo'] = 20;
        $this->put('/admin/productos/'.$product->id_producto, $payload)->assertSessionHas('success');
        $this->assertEquals(20, $product->fresh()->inventario->stock_minimo);
    }

    public function test_deleting_a_consumed_product_preserves_inventory_and_history(): void
    {
        $product = $this->product('CONSUMIDO');
        $this->order->consumoMateriales()->create(['id_producto' => $product->id_producto, 'cantidad_usada' => 1, 'precio_unitario' => 1000, 'subtotal' => 1000, 'fecha_consumo' => now()]);
        $this->actingAs($this->users['admin'])->delete('/admin/productos/'.$product->id_producto)->assertSessionHas('success');
        $this->assertFalse($product->fresh()->activo);
        $this->assertDatabaseHas('inventario', ['id_producto' => $product->id_producto]);
        $this->assertDatabaseCount('consumo_materiales', 1);
    }

    public function test_productivity_report_counts_terminated_orders_and_validates_export_filters(): void
    {
        $this->order->update(['id_estado' => EstadoOt::where('nombre', 'Terminado')->value('id_estado')]);
        $this->actingAs($this->users['admin'])->get('/admin/reportes/productividad?fecha_desde='.today()->toDateString().'&fecha_hasta='.today()->toDateString())->assertOk()->assertViewHas('ordenesCompletadas', 1);
        $this->getJson('/admin/reportes/exportar?tipo=desconocido')->assertUnprocessable()->assertJsonValidationErrors(['tipo', 'fecha_desde', 'fecha_hasta']);
    }

    public function test_order_exit_date_cannot_precede_saved_entry_date(): void
    {
        $this->actingAs($this->users['admin'])->putJson('/admin/ordenes/'.$this->order->id_orden, ['id_estado' => $this->order->id_estado, 'fecha_salida' => today()->subDay()->toDateString()])->assertUnprocessable()->assertJsonValidationErrors('fecha_salida');
        $this->assertNull($this->order->fresh()->fecha_salida);
    }

    public function test_login_rejects_array_password_without_a_server_error(): void
    {
        $this->postJson('/login', ['correo' => $this->users['client']->correo, 'password' => array_fill(0, 8, 'incorrecta')])->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_direct_invoice_uses_order_lines_instead_of_a_tampered_subtotal(): void
    {
        $this->actingAs($this->users['tech'])->post('/tecnico/facturas', ['id_cliente' => $this->client->id_cliente, 'id_orden' => $this->order->id_orden, 'subtotal' => 1])->assertSessionHas('success');
        $this->assertEquals(2380, Factura::firstOrFail()->total);
    }

    public function test_consumption_report_and_csv_include_materials_as_well_as_order_products(): void
    {
        $product = $this->product('MATERIAL-TEST');
        $this->order->productos()->create(['id_producto' => $product->id_producto, 'cantidad' => 2, 'precio_unitario' => 1000, 'subtotal' => 2000]);
        $this->order->consumoMateriales()->create(['id_producto' => $product->id_producto, 'cantidad_usada' => 3, 'precio_unitario' => 1000, 'subtotal' => 3000, 'fecha_consumo' => now()]);
        $period = '?fecha_desde='.today()->toDateString().'&fecha_hasta='.today()->toDateString();
        $this->actingAs($this->users['admin'])->get('/admin/reportes/consumo'.$period)->assertOk()->assertViewHas('consumo', fn ($rows) => $rows->count() === 1 && (int) $rows->first()->total_cantidad === 5 && (float) $rows->first()->total_subtotal === 5000.0);
        $this->get('/admin/reportes/exportar'.$period.'&tipo=consumo')->assertOk()->assertSee('MATERIAL-TEST,5,"5,000.00"', false);
    }

    public function test_user_deletion_preserves_customer_vehicles_and_orders(): void
    {
        $this->actingAs($this->users['admin'])->delete('/admin/usuarios/'.$this->users['client']->id_usuario)->assertSessionHas('error');
        $this->assertModelExists($this->users['client']);
        $this->assertModelExists($this->vehicle);
        $this->assertModelExists($this->order);
    }

    public function test_admin_cannot_delete_self_or_remove_last_admin_access(): void
    {
        $admin = $this->users['admin'];
        $this->actingAs($admin)->delete('/admin/usuarios/'.$admin->id_usuario)->assertSessionHas('error');
        $this->putJson('/admin/usuarios/'.$admin->id_usuario, ['nombre' => $admin->nombre, 'correo' => $admin->correo, 'id_rol' => $this->users['client']->id_rol, 'activo' => 1])->assertUnprocessable()->assertJsonValidationErrors('id_rol');
        $this->assertTrue($admin->fresh()->activo);
        $this->assertEquals($admin->id_rol, $admin->fresh()->id_rol);
    }
}
