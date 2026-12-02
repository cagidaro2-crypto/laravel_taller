<?php

namespace Tests\Feature;

use App\Models\Admin\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RegistroProductoTest extends TestCase
{
    use RefreshDatabase;

    public function test_formulario_del_administrador_registra_producto_e_inventario(): void
    {
        $this->withoutVite();
        $rol = DB::table('roles')->insertGetId(['nombre_rol' => 'Administrador']);
        $this->actingAs(Usuario::create(['id_rol' => $rol, 'nombre' => 'Admin', 'correo' => 'admin@example.test', 'password' => 'prueba']));
        $categoria = DB::table('categorias_productos')->insertGetId(['nombre' => 'Pinturas']);
        $proveedor = DB::table('proveedores')->insertGetId(['nombre' => 'Proveedor de prueba']);
        $producto = [
            'nombre' => 'Esmalte rojo', 'codigo' => 'P-001', 'id_categoria' => $categoria,
            'id_proveedor' => $proveedor, 'marca' => 'Prueba', 'unidad_medida' => 'litro',
            'precio_compra' => 15000, 'precio_venta' => 21000, 'stock_minimo' => 2,
        ];
        $datos = $producto + ['stock_inicial' => 8];
        $pagina = $this->get(route('admin.productos.create'))->assertOk();
        foreach (array_keys($datos) as $campo) {
            $pagina->assertSee('name="'.$campo.'"', false);
        }
        $this->post(route('admin.productos.store'), $datos)
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.productos.index'));
        $this->assertDatabaseHas('productos', $producto);
        $id = DB::table('productos')->where('codigo', 'P-001')->value('id_producto');
        $this->assertDatabaseHas('inventario', ['id_producto' => $id, 'cantidad' => 8, 'stock_minimo' => 2]);
    }
}
