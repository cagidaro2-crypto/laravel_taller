<?php

namespace Tests\Feature;

use App\Models\Admin\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class IntegridadTallerTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $rol): Usuario
    {
        $id = DB::table('roles')->insertGetId(['nombre_rol' => $rol]);
        return Usuario::create(['id_rol' => $id, 'nombre' => $rol, 'correo' => "$rol@example.test", 'password' => 'sin-acceso']);
    }

    private function cliente(Usuario $usuario): int
    {
        return DB::table('clientes')->insertGetId(['id_usuario' => $usuario->getKey(), 'documento' => 'DOC-'.$usuario->getKey()]);
    }

    private function vehiculo(int $cliente): int
    {
        $estado = DB::table('estado_vehiculo')->insertGetId(['nombre_estado' => 'Recibido']);
        return DB::table('vehiculos')->insertGetId(['id_cliente' => $cliente, 'id_estado' => $estado, 'placa' => 'TST123', 'marca' => 'Prueba', 'modelo' => 'A']);
    }

    private function producto(): int
    {
        $categoria = DB::table('categorias_productos')->insertGetId(['nombre' => 'Pinturas']);
        $id = DB::table('productos')->insertGetId(['id_categoria' => $categoria, 'codigo' => 'P1', 'nombre' => 'Pintura', 'precio_venta' => 20000]);
        DB::table('inventario')->insert(['id_producto' => $id, 'cantidad' => 5]);
        return $id;
    }

    public function test_cotizacion_calcula_importes_y_factura_con_consecutivo(): void
    {
        $this->actingAs($this->usuario('Administrador'));
        $cliente = $this->cliente($this->usuario('Cliente'));
        $servicio = DB::table('servicios')->insertGetId(['nombre' => 'Pintar']);
        $this->post('/admin/cotizaciones', [
            'id_cliente' => $cliente, 'fecha' => '2026-12-02', 'total' => 0,
            'servicios' => [['id' => $servicio, 'cantidad' => 2, 'precio' => '100.50', 'subtotal' => 0]],
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cotizaciones', ['subtotal' => 201, 'impuesto' => 38.19, 'total' => 239.19]);
        $this->assertDatabaseHas('cotizacion_servicios', ['subtotal' => 201]);
        $id = DB::table('cotizaciones')->value('id_cotizacion');
        DB::table('cotizaciones')->where('id_cotizacion', $id)->update(['estado' => 'Aprobada']);
        DB::table('consecutivo_facturas')->update(['ultimo' => 18]);
        $this->post("/admin/cotizaciones/$id/factura")->assertRedirect();
        $this->assertDatabaseHas('facturas', ['numero_factura' => 'F-000019', 'total' => 239.19]);
    }

    public function test_venta_valida_stock_agrupado_y_anula_una_sola_vez(): void
    {
        $this->actingAs($this->usuario('Administrador'));
        $cliente = $this->cliente($this->usuario('Cliente'));
        $producto = $this->producto();
        $item = ['id_producto' => $producto, 'cantidad' => 3];
        $venta = ['id_cliente' => $cliente, 'fecha' => '2026-12-02'];
        $this->post('/admin/ventas', $venta + ['items' => [$item, $item]])->assertSessionHas('error');
        $this->assertDatabaseCount('ventas', 0);
        $this->post('/admin/ventas', $venta + ['items' => [$item]])->assertRedirect();
        $this->assertDatabaseHas('inventario', ['cantidad' => 2]);
        $id = DB::table('ventas')->value('id_venta');
        $this->patch("/admin/ventas/$id/anular")->assertSessionHas('success');
        $this->patch("/admin/ventas/$id/anular")->assertSessionHas('error');
        $this->assertDatabaseHas('inventario', ['cantidad' => 5]);
    }

    public function test_venta_rechaza_vehiculo_de_otro_cliente_y_ajuste_guarda_motivo(): void
    {
        $admin = $this->usuario('Administrador');
        $this->actingAs($admin);
        $cliente = $this->cliente($this->usuario('Cliente'));
        $vehiculo = $this->vehiculo($this->cliente($admin));
        $producto = $this->producto();
        $this->post('/admin/ventas', ['id_cliente' => $cliente, 'id_vehiculo' => $vehiculo,
            'fecha' => '2026-12-02', 'items' => [['id_producto' => $producto, 'cantidad' => 1]],
        ])->assertSessionHasErrors('id_vehiculo');
        $inv = DB::table('inventario')->value('id_inventario');
        $this->patch("/admin/inventario/$inv", ['cantidad' => 3, 'motivo' => 'Rotura'])->assertRedirect();
        $this->assertDatabaseHas('auditoria_inventario', ['descripcion' => 'Rotura', 'cantidad_cambio' => -2, 'id_usuario' => $admin->getKey()]);
    }

    public function test_citas_respetan_hora_local_incluso_cuando_utc_ya_es_otro_dia(): void
    {
        $this->travelTo(now('America/Bogota')->setDate(2026, 12, 2)->setTime(20, 0));
        $usuario = $this->usuario('Cliente');
        $this->actingAs($usuario);
        $cita = ['id_vehiculo' => $this->vehiculo($this->cliente($usuario)), 'fecha' => '2026-12-02'];
        $this->post('/cliente/citas', $cita + ['hora' => '19:59'])->assertSessionHasErrors('hora');
        $this->assertDatabaseCount('citas', 0);
        $this->post('/cliente/citas', $cita + ['hora' => '20:01'])->assertRedirect();
        $this->assertDatabaseHas('citas', ['hora' => '20:01']);
    }

    public function test_consumo_conserva_servicios_y_diagnostico_esta_retirado(): void
    {
        $this->get('/debug/login-test')->assertNotFound();
        $tecnico = $this->usuario('Empleado');
        $this->actingAs($tecnico);
        $vehiculo = $this->vehiculo($this->cliente($this->usuario('Cliente')));
        $estado = DB::table('estados_ot')->insertGetId(['nombre' => 'Abierta']);
        $orden = DB::table('ordenes_trabajo')->insertGetId(['id_usuario' => $tecnico->getKey(), 'id_estado' => $estado, 'id_vehiculo' => $vehiculo, 'fecha_ingreso' => '2026-12-02']);
        $servicio = DB::table('servicios')->insertGetId(['nombre' => 'Latonería']);
        DB::table('orden_servicios')->insert(['id_orden' => $orden, 'id_servicio' => $servicio, 'cantidad' => 2, 'precio' => 50000, 'subtotal' => 100000]);
        $this->post("/tecnico/ordenes/$orden/materiales", ['id_producto' => $this->producto(), 'cantidad_usada' => 1])->assertRedirect();
        $this->assertDatabaseHas('ordenes_trabajo', ['id_orden' => $orden, 'subtotal' => 120000]);
    }
}
