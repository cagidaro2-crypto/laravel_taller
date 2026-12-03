<?php

namespace Tests\Feature;

use App\Models\Admin\Inventario;
use App\Models\Admin\Producto;
use App\Models\Admin\Usuario;
use App\Models\Admin\Venta;
use App\Support\ListadoFilters;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ListadoFiltersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        Schema::create('productos', function (Blueprint $table) {
            $table->increments('id_producto');
            $table->string('nombre');
            $table->string('codigo');
            $table->string('marca');
            $table->integer('id_categoria');
            $table->boolean('activo');
        });
        Schema::create('inventario', function (Blueprint $table) {
            $table->increments('id_inventario');
            $table->integer('id_producto');
            $table->integer('cantidad');
            $table->integer('stock_minimo');
        });
        Schema::create('ventas', function (Blueprint $table) {
            $table->increments('id_venta');
            $table->integer('id_usuario');
            $table->date('fecha');
            $table->string('estado');
        });
        Schema::create('usuarios', function (Blueprint $table) {
            $table->increments('id_usuario');
            $table->string('nombre');
            $table->string('correo');
            $table->boolean('activo');
        });
    }

    public function test_product_search_cannot_bypass_inactive_filter_with_a_code_match(): void
    {
        DB::table('productos')->insert([
            ['nombre' => 'Pintura', 'codigo' => 'ABC', 'marca' => 'A', 'id_categoria' => 1, 'activo' => 1],
            ['nombre' => 'Pintura', 'codigo' => 'ABC', 'marca' => 'A', 'id_categoria' => 1, 'activo' => 0],
            ['nombre' => 'Otro', 'codigo' => 'XYZ', 'marca' => 'A', 'id_categoria' => 1, 'activo' => 0],
        ]);
        $query = ListadoFilters::apply(Producto::query(), 'admin.productos', Request::create('/', 'GET', ['buscar' => 'ABC', 'activo' => '0']));
        $this->assertSame([2], $query->pluck('id_producto')->all());
    }

    public function test_sales_dates_and_status_preserve_the_technician_scope(): void
    {
        DB::table('ventas')->insert([
            ['id_usuario' => 1, 'fecha' => '2026-11-01', 'estado' => 'Completada'],
            ['id_usuario' => 1, 'fecha' => '2026-11-30', 'estado' => 'Completada'],
            ['id_usuario' => 2, 'fecha' => '2026-11-15', 'estado' => 'Completada'],
            ['id_usuario' => 1, 'fecha' => '2026-12-01', 'estado' => 'Completada'],
            ['id_usuario' => 1, 'fecha' => '2026-11-15', 'estado' => 'Anulada'],
        ]);
        $query = ListadoFilters::apply(Venta::where('id_usuario', 1), 'tecnico.ventas', Request::create('/', 'GET', [
            'fecha_desde' => '2026-11-01', 'fecha_hasta' => '2026-11-30', 'estado' => 'Completada',
        ]));
        $this->assertSame([1, 2], $query->pluck('id_venta')->all());
    }

    public function test_stock_and_related_product_search_work_with_the_inventory_join(): void
    {
        DB::table('productos')->insert(['nombre' => 'Pintura', 'codigo' => 'P-10', 'marca' => 'A', 'id_categoria' => 1, 'activo' => 1]);
        DB::table('inventario')->insert([
            ['id_producto' => 1, 'cantidad' => 2, 'stock_minimo' => 2],
            ['id_producto' => 1, 'cantidad' => 10, 'stock_minimo' => 2],
        ]);
        foreach (['1' => 1, '0' => 2] as $stock => $id) {
            $query = Inventario::join('productos', 'inventario.id_producto', '=', 'productos.id_producto');
            ListadoFilters::apply($query, 'admin.inventario', Request::create('/', 'GET', ['buscar' => 'P-10', 'bajo_stock' => (string) $stock]));
            $this->assertSame([$id], $query->pluck('inventario.id_inventario')->all());
        }
    }

    public function test_user_email_search_and_zero_status_combine(): void
    {
        DB::table('usuarios')->insert([
            ['nombre' => 'Ana', 'correo' => 'ana@example.test', 'activo' => 0],
            ['nombre' => 'Ana', 'correo' => 'ana2@example.test', 'activo' => 1],
        ]);
        $query = ListadoFilters::apply(Usuario::query(), 'admin.usuarios', Request::create('/', 'GET', ['buscar' => 'example.test', 'activo' => '0']));
        $this->assertSame([1], $query->pluck('id_usuario')->all());
    }

    public function test_reversed_date_ranges_are_rejected(): void
    {
        $this->expectException(ValidationException::class);
        ListadoFilters::apply(Venta::query(), 'tecnico.ventas', Request::create('/', 'GET', ['fecha_desde' => '2026-12-01', 'fecha_hasta' => '2026-11-01']));
    }

    public function test_array_parameters_are_rejected(): void
    {
        $this->expectException(ValidationException::class);
        ListadoFilters::apply(Venta::query(), 'tecnico.ventas', Request::create('/', 'GET', ['estado' => ['Anulada']]));
    }

    public function test_filter_controls_render_in_one_form_with_accessible_labels_and_reset(): void
    {
        $html = view('listados.filtros', [
            'listado' => 'tecnico.ventas', 'errors' => (new ViewErrorBag)->put('default', new MessageBag),
        ])->render();
        $this->assertSame(1, substr_count($html, '<form '));
        $this->assertStringContainsString('listing-filter-row', $html);
        $this->assertStringContainsString('for="filtro-cliente"', $html);
        $this->assertStringContainsString('name="fecha_desde"', $html);
        $this->assertStringContainsString('Limpiar', $html);
        $this->assertStringNotContainsString('name="page"', $html);
    }
}
