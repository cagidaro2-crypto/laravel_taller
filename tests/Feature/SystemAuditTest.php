<?php

namespace Tests\Feature;

use App\Models\Admin\CategoriaProducto;
use App\Models\Admin\Cotizacion;
use App\Models\Admin\EstadoOt;
use App\Models\Admin\Factura;
use App\Models\Admin\Inventario;
use App\Models\Admin\Notificacion;
use App\Models\Admin\Producto;
use App\Models\Admin\Proveedor;
use App\Models\Admin\Rol;
use App\Models\Admin\Servicio;
use App\Models\Admin\Usuario;
use App\Models\Admin\Venta;
use App\Models\Cliente\Cliente;
use App\Models\Tecnico\Cita;
use App\Models\Tecnico\EstadoVehiculo;
use App\Models\Tecnico\HistorialVehiculo;
use App\Models\Tecnico\OrdenTrabajo;
use App\Models\Tecnico\Vehiculo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Reproducible audit: all requests and writes use synthetic data in SQLite memory. */
class SystemAuditTest extends TestCase
{
    private static array $results = [];

    private static ?string $passwordHash = null;

    private int $start;

    private array $data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->start = count(self::$results);
        $compiled = storage_path('framework/testing/system-audit-views');
        File::ensureDirectoryExists($compiled);
        config([
            'database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array', 'cache.default' => 'array', 'view.compiled' => $compiled,
            'logging.default' => 'audit', 'logging.channels.audit' => ['driver' => 'single', 'path' => storage_path('framework/testing/system-audit.log')],
            'dompdf.options.isRemoteEnabled' => false,
        ]);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
        Mail::fake();
        Storage::fake('public');
        self::$passwordHash ??= Hash::make('Prueba123!');
        $users = [];
        foreach (['admin' => 'Administrador', 'tecnico' => 'Técnico', 'cliente' => 'Cliente', 'otro_tecnico' => 'Técnico', 'otro_cliente' => 'Cliente'] as $key => $name) {
            $role = Rol::firstOrCreate(['nombre_rol' => $name]);
            $users[$key] = Usuario::create(['nombre' => 'Prueba '.str_replace('_', ' ', $key), 'correo' => $key.'@example.test', 'password' => self::$passwordHash, 'activo' => true, 'id_rol' => $role->id_rol]);
        }
        $client = Cliente::create(['id_usuario' => $users['cliente']->id_usuario, 'documento' => 'AUD-001']);
        $otherClient = Cliente::create(['id_usuario' => $users['otro_cliente']->id_usuario, 'documento' => 'AUD-002']);
        $state = EstadoVehiculo::create(['nombre_estado' => 'Recibido']);
        $orderState = EstadoOt::create(['nombre' => 'En espera']);
        $vehicle = Vehiculo::create(['id_cliente' => $client->id_cliente, 'id_estado' => $state->id_estado, 'placa' => 'ABC-123', 'marca' => 'Toyota', 'modelo' => 'Corolla', 'anio' => 2024]);
        $otherVehicle = Vehiculo::create(['id_cliente' => $otherClient->id_cliente, 'id_estado' => $state->id_estado, 'placa' => 'DEF-456', 'marca' => 'Ford', 'modelo' => 'Fiesta', 'anio' => 2023]);
        $category = CategoriaProducto::create(['nombre' => 'Pinturas', 'activo' => true]);
        $supplier = Proveedor::create(['nombre' => 'Proveedor de prueba', 'documento' => 'AUD-P', 'correo' => 'proveedor@example.test', 'activo' => true]);
        $product = Producto::create(['id_categoria' => $category->id_categoria, 'id_proveedor' => $supplier->id_proveedor, 'nombre' => 'Pintura de prueba', 'codigo' => 'AUD-001', 'precio_compra' => 500, 'precio_venta' => 1000, 'stock_minimo' => 2, 'activo' => true]);
        $inventory = $product->inventario()->create(['cantidad' => 10, 'stock_minimo' => 2]);
        $service = Servicio::create(['nombre' => 'Servicio de pintura', 'precio_base' => 15000, 'activo' => true]);
        $order = OrdenTrabajo::create(['id_vehiculo' => $vehicle->id_vehiculo, 'id_estado' => $orderState->id_estado, 'id_usuario' => $users['tecnico']->id_usuario, 'fecha_ingreso' => now()->toDateString(), 'subtotal' => 32000, 'impuesto' => 6080, 'total' => 38080]);
        $otherOrder = OrdenTrabajo::create(['id_vehiculo' => $otherVehicle->id_vehiculo, 'id_estado' => $orderState->id_estado, 'id_usuario' => $users['otro_tecnico']->id_usuario, 'fecha_ingreso' => now()->toDateString(), 'subtotal' => 1000, 'impuesto' => 190, 'total' => 1190]);
        $order->servicios()->create(['id_servicio' => $service->id_servicio, 'cantidad' => 2, 'precio' => 15000, 'subtotal' => 30000]);
        $order->productos()->create(['id_producto' => $product->id_producto, 'cantidad' => 2, 'precio_unitario' => 1000, 'subtotal' => 2000]);
        $quote = Cotizacion::create(['id_cliente' => $client->id_cliente, 'id_vehiculo' => $vehicle->id_vehiculo, 'id_usuario' => $users['admin']->id_usuario, 'fecha' => now()->toDateString(), 'fecha_vencimiento' => now()->addDays(10)->toDateString(), 'estado' => 'Pendiente', 'subtotal' => 32000, 'impuesto' => 6080, 'total' => 38080]);
        $quote->servicios()->create(['id_servicio' => $service->id_servicio, 'cantidad' => 2, 'precio' => 15000, 'subtotal' => 30000]);
        $quote->productos()->create(['id_producto' => $product->id_producto, 'cantidad' => 2, 'precio_unitario' => 1000, 'subtotal' => 2000]);
        $invoice = Factura::create(['id_cliente' => $client->id_cliente, 'id_orden' => $order->id_orden, 'numero_factura' => 'AUD-F-001', 'fecha' => now()->toDateString(), 'subtotal' => 32000, 'impuesto' => 6080, 'total' => 38080, 'estado' => 'Pendiente']);
        $otherInvoice = Factura::create(['id_cliente' => $otherClient->id_cliente, 'id_orden' => $otherOrder->id_orden, 'numero_factura' => 'AUD-F-002', 'fecha' => now()->toDateString(), 'subtotal' => 1000, 'impuesto' => 190, 'total' => 1190, 'estado' => 'Pendiente']);
        $sale = Venta::create(['id_cliente' => $client->id_cliente, 'id_vehiculo' => $vehicle->id_vehiculo, 'id_usuario' => $users['tecnico']->id_usuario, 'fecha' => now()->toDateString(), 'subtotal' => 1000, 'impuesto' => 190, 'total' => 1190, 'estado' => 'Completada']);
        $sale->detalles()->create(['id_producto' => $product->id_producto, 'cantidad' => 1, 'precio_unitario' => 1000, 'subtotal' => 1000]);
        $history = HistorialVehiculo::create(['id_vehiculo' => $vehicle->id_vehiculo, 'id_usuario' => $users['tecnico']->id_usuario, 'fecha' => now()->toDateString(), 'descripcion' => 'Servicio de pintura', 'valor' => 38080, 'estado' => 'Pendiente', 'estado_anterior' => 'Recibido', 'estado_nuevo' => 'Recibido']);
        $appointment = Cita::create(['id_cliente' => $client->id_cliente, 'id_vehiculo' => $vehicle->id_vehiculo, 'id_usuario' => $users['tecnico']->id_usuario, 'fecha' => now()->addDay()->toDateString(), 'hora' => '10:00', 'motivo' => 'Pintura', 'estado' => 'Pendiente']);
        // SQLite preserves literal strings; normalize to MySQL DATE/TIME storage.
        DB::table('citas')->where('id_cita', $appointment->id_cita)->update(['fecha' => now()->addDay()->toDateString(), 'hora' => '10:00:00']);
        $notification = Notificacion::create(['id_usuario_destinatario' => $users['cliente']->id_usuario, 'id_vehiculo' => $vehicle->id_vehiculo, 'id_orden' => $order->id_orden, 'tipo' => 'estado_orden_cambio', 'titulo' => 'Prueba', 'descripcion' => 'Notificación de prueba', 'leida' => false]);
        $this->data = compact('users', 'client', 'otherClient', 'state', 'orderState', 'vehicle', 'otherVehicle', 'category', 'supplier', 'product', 'inventory', 'service', 'order', 'otherOrder', 'quote', 'invoice', 'otherInvoice', 'sale', 'history', 'appointment', 'notification');
    }

    private function asRole(?string $role): void
    {
        Auth::forgetGuards();
        if ($role) {
            $this->actingAs($this->data['users'][$role]);
        } else {
            Auth::logout();
        }
        $this->withSession(['_token' => 'audit-token'])->withHeader('X-CSRF-TOKEN', 'audit-token');
    }

    private function probe(string $name, callable $callback): void
    {
        $bufferLevel = ob_get_level();
        fwrite(STDOUT, 'AUDIT '.$name."\n");
        try {
            $callback();
            self::$results[] = ['name' => $name, 'status' => 'passed'];
        } catch (\Throwable $error) {
            self::$results[] = ['name' => $name, 'status' => 'failed', 'detail' => mb_substr($error->getMessage(), 0, 2500)];
        } finally {
            while (ob_get_level() > $bufferLevel) {
                ob_end_clean();
            }
        }
    }

    private function finishProbes(): void
    {
        $failed = array_values(array_filter(array_slice(self::$results, $this->start), fn ($row) => $row['status'] === 'failed'));
        $this->assertSame([], $failed, json_encode($failed, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    protected function tearDown(): void
    {
        File::ensureDirectoryExists(storage_path('app/testing'));
        File::put(storage_path('app/testing/system-audit.json'), json_encode(['date' => now()->timezone('America/Bogota')->toIso8601String(), 'database' => 'SQLite :memory:; synthetic fixtures; mail/storage fakes', 'probes' => self::$results], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        parent::tearDown();
    }

    public function test_pages_with_realistic_related_records_and_downloads(): void
    {
        $public = ['/', '/login', '/register', '/recuperar-contrasena'];
        $this->asRole(null);
        foreach ($public as $url) {
            $this->probe('Público GET '.$url, fn () => $this->get($url)->assertOk());
        }
        $routes = [
            'admin' => ['/admin/dashboard', '/admin/usuarios', '/admin/usuarios/create', '/admin/usuarios/1', '/admin/usuarios/1/edit', '/admin/productos', '/admin/productos/create', '/admin/productos/1', '/admin/productos/1/edit', '/admin/servicios', '/admin/servicios/create', '/admin/servicios/1', '/admin/servicios/1/edit', '/admin/proveedores', '/admin/proveedores/create', '/admin/proveedores/1', '/admin/proveedores/1/edit', '/admin/inventario', '/admin/inventario/1/edit', '/admin/ordenes', '/admin/ordenes/create', '/admin/ordenes/1', '/admin/ordenes/1/edit', '/admin/cotizaciones', '/admin/cotizaciones/create', '/admin/cotizaciones/1', '/admin/facturas', '/admin/facturas/1', '/admin/ventas', '/admin/ventas/create', '/admin/ventas/1', '/admin/vehiculos', '/admin/vehiculos/1', '/admin/reportes', '/admin/ventas/get-vehiculos/1'],
            'tecnico' => ['/tecnico/dashboard', '/tecnico/citas', '/tecnico/citas/1', '/tecnico/ordenes', '/tecnico/ordenes/1', '/tecnico/ordenes/1/materiales', '/tecnico/facturas', '/tecnico/facturas/create', '/tecnico/facturas/1', '/tecnico/vehiculos', '/tecnico/vehiculos/1', '/tecnico/historial', '/tecnico/historial/1', '/tecnico/ventas', '/tecnico/ventas/create', '/tecnico/ventas/1', '/tecnico/ventas/get-vehiculos/1'],
            'cliente' => ['/cliente/dashboard', '/cliente/vehiculos', '/cliente/vehiculos/1', '/cliente/vehiculos/1/edit', '/cliente/citas', '/cliente/citas/create', '/cliente/citas/1', '/cliente/cotizaciones', '/cliente/cotizaciones/1', '/cliente/facturas', '/cliente/facturas/1', '/cliente/historial', '/cliente/historial/1', '/cliente/notificaciones', '/cliente/notificaciones/api/no-leidas', '/cambiar-contrasena'],
        ];
        foreach ($routes as $role => $urls) {
            $this->asRole($role);
            foreach ($urls as $url) {
                $this->probe($role.' GET '.$url, fn () => $this->get($url)->assertOk());
            }
            $this->probe($role.' descarga factura PDF', function () use ($role) {
                $response = $this->get('/'.$role.'/facturas/1/pdf')->assertOk();
                $this->assertStringStartsWith('%PDF-', $response->getContent());
            });
        }
        $this->asRole('admin');
        $period = '?fecha_desde='.now()->startOfMonth()->toDateString().'&fecha_hasta='.now()->endOfMonth()->toDateString();
        foreach (['productividad', 'ingresos', 'consumo'] as $report) {
            $this->probe('Reporte '.$report, fn () => $this->get('/admin/reportes/'.$report.$period)->assertOk());
            $this->probe('CSV '.$report, fn () => $this->get('/admin/reportes/exportar'.$period.'&tipo='.$report)->assertOk());
        }
        $this->finishProbes();
    }

    public function test_access_boundaries_and_sensitive_guest_endpoints(): void
    {
        $this->asRole(null);
        foreach (['admin', 'tecnico', 'cliente'] as $role) {
            $this->probe('Invitado no accede a '.$role, fn () => $this->get('/'.$role.'/dashboard')->assertRedirect(route('login')));
        }
        $this->probe('Diagnóstico no expone usuarios al público', function () {
            $response = $this->get('/debug/login-test');
            $this->assertNotSame(200, $response->status(), 'GET /debug/login-test devuelve 200 sin autenticación y contiene correos y roles de usuarios.');
        });
        $this->asRole('cliente');
        foreach (['/admin/usuarios', '/tecnico/ordenes', '/cliente/vehiculos/2', '/cliente/vehiculos/2/edit', '/cliente/facturas/2', '/cliente/facturas/2/pdf'] as $url) {
            $this->probe('Cliente bloqueado '.$url, fn () => $this->get($url)->assertForbidden());
        }
        $this->asRole('otro_cliente');
        foreach (['/cliente/citas/1', '/cliente/cotizaciones/1', '/cliente/historial/1'] as $url) {
            $this->probe('Otro cliente bloqueado '.$url, fn () => $this->get($url)->assertForbidden());
        }
        $this->probe('Otro cliente no cambia una notificación ajena', fn () => $this->post('/cliente/notificaciones/1/leida')->assertForbidden());
        $this->asRole('otro_tecnico');
        foreach (['/tecnico/ordenes/1', '/tecnico/ordenes/1/materiales', '/tecnico/citas/1', '/tecnico/ventas/1'] as $url) {
            $this->probe('Otro técnico bloqueado '.$url, fn () => $this->get($url)->assertForbidden());
        }
        $this->probe('Otro técnico no actualiza orden ajena', fn () => $this->patch('/tecnico/ordenes/1/estado', ['id_estado' => 1])->assertForbidden());
        $this->finishProbes();
    }

    public function test_authentication_registration_and_password_recovery(): void
    {
        foreach (['admin' => 'admin', 'tecnico' => 'tecnico', 'cliente' => 'cliente'] as $role => $panel) {
            $this->probe('Login '.$role, function () use ($role, $panel) {
                $this->asRole(null);
                $this->post('/login', ['correo' => $role.'@example.test', 'password' => 'Prueba123!'])->assertRedirect(route($panel.'.dashboard'));
                $this->assertAuthenticatedAs($this->data['users'][$role]);
            });
        }
        $this->probe('Credenciales incorrectas', function () {
            $this->asRole(null);
            $this->post('/login', ['correo' => 'cliente@example.test', 'password' => 'incorrecta1'])->assertSessionHasErrors('correo');
            $this->assertGuest();
        });
        $this->probe('Cuenta inactiva no inicia sesión', function () {
            $this->data['users']['otro_cliente']->update(['activo' => false]);
            $this->asRole(null);
            $this->post('/login', ['correo' => 'otro_cliente@example.test', 'password' => 'Prueba123!'])->assertSessionHasErrors('correo');
            $this->assertGuest();
        });
        $this->probe('Registro público crea cliente y sesión', function () {
            $this->asRole(null);
            $this->post('/register', ['nombre' => 'Registro Prueba', 'correo' => 'nuevo@example.test', 'documento' => 'AUD-NEW', 'password' => 'Registro123!', 'password_confirmation' => 'Registro123!'])->assertRedirect(route('cliente.dashboard'));
            $this->assertDatabaseHas('clientes', ['documento' => 'AUD-NEW']);
        });
        $this->probe('Recuperación no entrega enlace privado al solicitante', function () {
            $this->asRole(null);
            $this->post('/recuperar-contrasena', ['correo' => 'cliente@example.test'])->assertRedirect();
            $flash = session('success', '');
            $this->assertStringNotContainsString('/reset-contrasena/', $flash, 'El enlace de cambio de contraseña se devuelve en pantalla sin demostrar acceso al correo.');
        });
        $this->probe('Recuperación envía correo de verdad a través del mailer', fn () => Mail::assertSentCount(1));
        $this->probe('Enlace con barra en el token se puede abrir', function () {
            $this->asRole(null);
            $token = 'token/con/barra';
            cache()->put('password_reset_3', ['token_hash' => hash('sha256', $token), 'expires_at' => now()->addMinutes(30)], 1800);
            $url = route('password.reset.form', ['id' => 3, 'token' => $token]);
            $this->get($url)->assertOk();
        });
        $this->probe('Cambio de contraseña autenticado', function () {
            $this->asRole('cliente');
            $this->post('/cambiar-contrasena', ['password_actual' => 'Prueba123!', 'password_nueva' => 'Nueva123!', 'password_nueva_confirmation' => 'Nueva123!'])->assertSessionHas('success');
            $this->assertTrue(Hash::check('Nueva123!', $this->data['users']['cliente']->fresh()->password));
        });
        $this->probe('Cierre de sesión', function () {
            $this->asRole('cliente');
            $this->post('/logout')->assertRedirect(route('login'));
            $this->assertGuest();
        });
        $this->finishProbes();
    }

    public function test_product_service_supplier_and_user_forms(): void
    {
        $this->asRole('admin');
        $this->probe('Alta producto usando exactamente los nombres del formulario', function () {
            $page = $this->get('/admin/productos/create')->assertOk();
            $dom = new \DOMDocument;
            @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$page->getContent());
            $values = [];
            $examples = ['nombre' => 'Producto formulario', 'codigo' => 'AUD-FORM', 'id_categoria' => 1, 'id_proveedor' => 1, 'marca' => 'Bosch', 'unidad_medida' => 'litro', 'stock_minimo' => 2, 'stock_inicial' => 5, 'precio_compra' => 500, 'precio_venta' => 1000];
            foreach ((new \DOMXPath($dom))->query('//form[contains(@action,"/admin/productos")]//input[@name] | //form[contains(@action,"/admin/productos")]//select[@name]') as $input) {
                if ($input->getAttribute('type') === 'file') {
                    continue;
                }
                $name = $input->getAttribute('name');
                $values[$name] = $examples[$name] ?? $input->getAttribute('value');
            }
            $this->postJson('/admin/productos', $values)->assertStatus(302);
            $this->assertDatabaseHas('productos', ['nombre' => 'Producto formulario']);
        });
        $this->probe('Alta producto con contrato correcto del controlador', function () {
            $this->post('/admin/productos', ['nombre' => 'Producto correcto', 'codigo' => 'AUD-NEW', 'id_categoria' => 1, 'precio_venta' => 1000, 'precio_compra' => 500, 'stock_minimo' => 2, 'stock_inicial' => 5])->assertSessionHas('success');
            $this->assertDatabaseHas('productos', ['codigo' => 'AUD-NEW']);
        });
        $this->probe('Código de producto omitido genera validación, no error 500', fn () => $this->postJson('/admin/productos', ['nombre' => 'Producto sin código', 'id_categoria' => 1, 'precio_venta' => 1000, 'stock_minimo' => 2])->assertStatus(422));
        $this->probe('Duración estimada del servicio se guarda', function () {
            $this->post('/admin/servicios', ['nombre' => 'Servicio nuevo', 'precio_base' => 1000, 'duracion_estimada' => 2.5])->assertSessionHas('success');
            $service = Servicio::where('nombre', 'Servicio nuevo')->firstOrFail();
            $this->assertSame(2.5, (float) $service->getAttribute('duracion_estimada'), 'Se envía 2.5 horas pero el dato no queda almacenado.');
        });
        $this->probe('Alta proveedor', function () {
            $this->post('/admin/proveedores', ['nombre' => 'Proveedor nuevo', 'documento' => 'AUD-P2', 'correo' => 'nuevo-proveedor@example.test'])->assertSessionHas('success');
            $this->assertDatabaseHas('proveedores', ['documento' => 'AUD-P2']);
        });
        $this->probe('Alta usuario cliente crea su perfil', function () {
            $this->post('/admin/usuarios', ['nombre' => 'Usuario nuevo', 'correo' => 'usuario-nuevo@example.test', 'id_rol' => $this->data['users']['cliente']->id_rol, 'password' => 'Prueba123!', 'password_confirmation' => 'Prueba123!', 'documento' => 'AUD-U'])->assertSessionHas('success');
            $this->assertDatabaseHas('clientes', ['documento' => 'AUD-U']);
        });
        $this->finishProbes();
    }

    public function test_sales_stock_and_material_totals(): void
    {
        $this->asRole('tecnico');
        $sale = ['id_cliente' => 1, 'id_vehiculo' => 1, 'fecha' => now()->toDateString(), 'items' => [['id_producto' => 1, 'cantidad' => 2]]];
        $this->probe('Venta técnico descuenta stock y calcula IVA', function () use ($sale) {
            $this->post('/tecnico/ventas', $sale)->assertSessionHas('success');
            $this->assertSame(8, Inventario::find(1)->cantidad);
            $this->assertEquals(2380, Venta::orderByDesc('id_venta')->first()->total);
        });
        $this->probe('Venta sin stock se rechaza', function () use ($sale) {
            $sale['items'][0]['cantidad'] = 500;
            $before = Venta::count();
            $this->post('/tecnico/ventas', $sale)->assertSessionHas('error');
            $this->assertSame($before, Venta::count());
        });
        $this->probe('Venta técnico no asocia vehículo de otro cliente', function () use ($sale) {
            $sale['id_vehiculo'] = 2;
            $before = Venta::count();
            $this->post('/tecnico/ventas', $sale);
            $this->assertSame($before, Venta::count(), 'Se creó una venta para cliente 1 vinculada al vehículo del cliente 2.');
        });
        $this->probe('Consumo de material conserva el valor de servicios', function () {
            $before = Inventario::find(1)->cantidad;
            $this->post('/tecnico/ordenes/1/materiales', ['id_producto' => 1, 'cantidad_usada' => 1])->assertSessionHas('success');
            $this->assertSame($before - 1, Inventario::find(1)->cantidad);
            $this->assertEquals(33000, OrdenTrabajo::find(1)->subtotal, 'Esperado: servicios 30000 + productos 2000 + material 1000.');
        });
        $this->asRole('admin');
        $this->probe('Venta administrador no permite sobreventa por renglones duplicados', function () use ($sale) {
            Inventario::find(1)->update(['cantidad' => 5]);
            $sale['items'] = [['id_producto' => 1, 'cantidad' => 4], ['id_producto' => 1, 'cantidad' => 4]];
            $before = Venta::count();
            $this->post('/admin/ventas', $sale);
            $this->assertSame($before, Venta::count(), 'Se vendieron 8 unidades cuando solamente había 5 disponibles.');
            $this->assertGreaterThanOrEqual(0, Inventario::find(1)->cantidad);
        });
        $this->probe('Ajuste inventario con motivo deja auditoría', function () {
            $before = DB::table('auditoria_inventario')->count();
            $this->patch('/admin/inventario/1', ['cantidad' => 15, 'motivo' => 'Conteo de prueba'])->assertSessionHas('success');
            $this->assertGreaterThan($before, DB::table('auditoria_inventario')->count(), 'El motivo se solicita pero no se registra en la auditoría de inventario.');
        });
        $this->finishProbes();
    }

    public function test_appointments_quotes_invoices_and_notifications(): void
    {
        $this->asRole('cliente');
        $this->probe('Agendar cita propia', function () {
            $this->post('/cliente/citas', ['id_vehiculo' => 1, 'fecha' => now()->addDays(2)->toDateString(), 'hora' => '12:00', 'motivo' => 'Revisión'])->assertSessionHas('success');
            $this->assertDatabaseHas('citas', ['id_vehiculo' => 1, 'hora' => '12:00:00']);
        });
        $this->probe('Horario ocupado no genera otra cita', function () {
            $before = Cita::count();
            $this->post('/cliente/citas', ['id_vehiculo' => 1, 'fecha' => now()->addDay()->toDateString(), 'hora' => '10:00:00'])->assertSessionHas('error');
            $this->assertSame($before, Cita::count());
        });
        $this->probe('Cancelar cita', function () {
            $this->patch('/cliente/citas/1/cancelar')->assertSessionHas('success');
            $this->assertSame('Cancelado', Cita::find(1)->estado);
        });
        $this->probe('Aprobar cotización vigente', function () {
            $this->patch('/cliente/cotizaciones/1/aprobar')->assertSessionHas('success');
            $this->assertSame('Aprobada', Cotizacion::find(1)->estado);
        });
        $this->probe('Leer notificación', function () {
            $this->post('/cliente/notificaciones/1/leida')->assertSessionHas('success');
            $this->assertTrue((bool) Notificacion::find(1)->leida);
        });
        $this->asRole('admin');
        $this->probe('Abono factura calcula saldo', function () {
            $this->post('/admin/facturas/1/pago', ['monto' => 10000, 'metodo_pago' => 'Efectivo', 'fecha_pago' => now()->toDateString()])->assertSessionHas('success');
            $this->assertEquals(10000, Factura::find(1)->pagos()->sum('monto'));
            $this->assertSame('Pendiente', Factura::find(1)->estado);
        });
        $this->probe('Instalación nueva admite notificaciones de factura', function () {
            $notification = Notificacion::create(['id_usuario_destinatario' => $this->data['users']['cliente']->id_usuario, 'tipo' => 'factura_generada', 'titulo' => 'Factura', 'descripcion' => 'Nueva factura']);
            $this->assertDatabaseHas('notificaciones', ['id_notificacion' => $notification->id_notificacion, 'tipo' => 'factura_generada']);
        });
        $this->probe('Conversión repetida no duplica facturas', function () {

            $this->post('/admin/cotizaciones/1/factura')->assertRedirect();
            $before = Factura::where('id_cotizacion', 1)->count();
            $this->post('/admin/cotizaciones/1/factura')->assertRedirect();
            $this->assertSame($before, Factura::where('id_cotizacion', 1)->count(), 'Una misma cotización aprobada permite generar varias facturas.');

        });
        $this->asRole('cliente');
        $this->probe('Cliente no puede confirmar pagos sin verificación del administrador', function () {
            $this->postJson('/cliente/facturas/1/marcar-pagada')->assertForbidden();
            $invoice = Factura::find(1);
            $this->assertEquals(10000, $invoice->pagos()->sum('monto'));
            $this->assertSame('Pendiente', $invoice->estado);
        });
        $this->finishProbes();
    }

    public function test_updates_deactivations_and_deletions(): void
    {
        $this->asRole('admin');
        $this->probe('Editar proveedor persiste los cambios', function () {
            $this->put('/admin/proveedores/1', ['nombre' => 'Proveedor editado', 'documento' => 'AUD-P', 'correo' => 'proveedor@example.test'])->assertSessionHas('success');
            $this->assertSame('Proveedor editado', Proveedor::find(1)->nombre);
        });
        $this->probe('Eliminar proveedor elimina el registro indicado', function () {
            $this->delete('/admin/proveedores/1')->assertSessionHas('success');
            $this->assertDatabaseMissing('proveedores', ['id_proveedor' => 1]);
        });
        $this->probe('Desmarcar usuario activo desactiva la cuenta', function () {
            $user = $this->data['users']['otro_cliente'];
            $this->put('/admin/usuarios/'.$user->id_usuario, ['nombre' => $user->nombre, 'correo' => $user->correo, 'id_rol' => $user->id_rol])->assertSessionHas('success');
            $this->assertFalse((bool) $user->fresh()->activo, 'El checkbox desmarcado no envía activo y boolean(activo, true) vuelve a activarlo.');
        });
        $this->probe('Editar producto', function () {
            $this->put('/admin/productos/1', ['nombre' => 'Producto editado', 'codigo' => 'AUD-001', 'id_categoria' => 1, 'precio_venta' => 1200])->assertSessionHas('success');
            $this->assertSame('Producto editado', Producto::find(1)->nombre);
        });
        $this->probe('Desactivar producto', function () {
            $this->patch('/admin/productos/1/desactivar')->assertSessionHas('success');
            $this->assertFalse((bool) Producto::find(1)->activo);
        });
        $this->probe('Eliminar producto con ventas preserva su historial', function () {
            $this->delete('/admin/productos/1')->assertSessionHas('success');
            $this->assertDatabaseHas('productos', ['id_producto' => 1, 'activo' => false]);
        });
        $this->probe('Editar servicio', function () {
            $this->put('/admin/servicios/1', ['nombre' => 'Servicio editado', 'precio_base' => 16000])->assertSessionHas('success');
            $this->assertSame('Servicio editado', Servicio::find(1)->nombre);
        });
        $this->probe('Desactivar servicio', function () {
            $this->delete('/admin/servicios/1')->assertSessionHas('success');
            $this->assertFalse((bool) Servicio::find(1)->activo);
        });
        $this->probe('Editar orden admite fecha de salida válida', function () {
            $this->put('/admin/ordenes/1', ['id_estado' => 1, 'id_usuario' => 2, 'fecha_salida' => now()->addDay()->toDateString(), 'subtotal' => 32000, 'impuesto' => 6080, 'total' => 38080])->assertSessionHas('success');
            $this->assertSame(now()->addDay()->toDateString(), OrdenTrabajo::find(1)->fecha_salida?->toDateString());
        });
        $this->probe('No permite crear segunda orden activa', function () {
            $before = OrdenTrabajo::count();
            $this->post('/admin/ordenes', ['id_vehiculo' => 1, 'id_estado' => 1, 'id_usuario' => 2, 'fecha_ingreso' => now()->toDateString()])->assertSessionHas('error');
            $this->assertSame($before, OrdenTrabajo::count());
        });
        $this->probe('Anular venta devuelve unidades al inventario', function () {
            $before = Inventario::find(1)->cantidad;
            $this->patch('/admin/ventas/1/anular')->assertSessionHas('success');
            $this->assertSame($before + 1, Inventario::find(1)->cantidad);
            $this->assertSame('Anulada', Venta::find(1)->estado);
        });
        $this->asRole('cliente');
        $this->probe('Editar vehículo propio', function () {
            $this->put('/cliente/vehiculos/1', ['placa' => 'ABC-123', 'marca' => 'Toyota', 'modelo' => 'Corolla', 'anio' => 2024, 'color' => 'Azul'])->assertRedirect(route('cliente.vehiculos.show', 1));
            $this->assertSame('Azul', Vehiculo::find(1)->color);
        });
        $this->finishProbes();
    }
}
