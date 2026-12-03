<?php

namespace Tests\Feature;

use App\Models\Admin\Rol;
use App\Models\Admin\CategoriaProducto;
use App\Models\Admin\EstadoOt;
use App\Models\Admin\Usuario;
use App\Models\Cliente\Cliente;
use App\Models\Tecnico\EstadoVehiculo;
use App\Support\ListadoFilters;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ListadosPagesTest extends TestCase
{
    public function test_all_listing_pages_render_their_shared_filters(): void
    {
        // All fixtures and migrations are isolated from the workshop database.
        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array',
            'cache.default' => 'array',
        ]);
        DB::purge('sqlite');
        $this->artisan('migrate', ['--database' => 'sqlite', '--force' => true])->assertExitCode(0);
        $this->withoutExceptionHandling();
        CategoriaProducto::create(['nombre' => 'Pinturas', 'activo' => true]);
        EstadoOt::create(['nombre' => 'En espera']);
        EstadoVehiculo::create(['nombre_estado' => 'Recibido']);
        $panels = [
            'admin' => ['Administrador', ['usuarios', 'productos', 'proveedores', 'servicios', 'inventario', 'vehiculos', 'ordenes', 'cotizaciones', 'facturas', 'ventas']],
            'tecnico' => ['Técnico', ['citas', 'facturas', 'historial', 'ordenes', 'vehiculos', 'ventas']],
            'cliente' => ['Cliente', ['citas', 'cotizaciones', 'facturas', 'historial', 'vehiculos', 'notificaciones']],
        ];
        foreach ($panels as $panel => [$roleName, $modules]) {
            $role = Rol::create(['nombre_rol' => $roleName]);
            $user = Usuario::create(['nombre' => 'Prueba', 'correo' => $panel.'@example.test', 'password' => 'unused', 'activo' => 1, 'id_rol' => $role->id_rol]);
            if ($panel === 'cliente') {
                Cliente::create(['id_usuario' => $user->id_usuario, 'documento' => 'PRUEBA']);
            }
            foreach ($modules as $module) {
                $this->actingAs($user)->get('/'.$panel.'/'.$module)
                    ->assertOk()->assertSee('listing-filter-row', false);
                $filters = [];
                foreach (ListadoFilters::fields($panel.'.'.$module) as $name => $field) {
                    $filters[$name] = match ($field['type']) {
                        'select' => (string) array_key_first(ListadoFilters::options($field)),
                        'date' => $name === 'fecha_hasta' ? '2026-12-31' : '2026-01-01',
                        default => 'Prueba',
                    };
                }
                $this->get('/'.$panel.'/'.$module.'?'.http_build_query($filters))
                    ->assertOk()->assertSee('listing-filter-row', false);
            }
            if ($panel === 'admin') {
                foreach (['productividad', 'ingresos', 'consumo'] as $report) {
                    $this->get('/admin/reportes/'.$report.'?fecha_desde=2026-01-01&fecha_hasta=2026-12-31')
                        ->assertOk()->assertSee('listing-filter-row', false);
                }
            }
        }
    }
}
