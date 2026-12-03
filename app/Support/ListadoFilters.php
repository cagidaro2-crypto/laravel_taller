<?php

namespace App\Support;

use App\Models\Admin\CategoriaProducto;
use App\Models\Admin\EstadoOt;
use App\Models\Admin\Rol;
use App\Models\Tecnico\EstadoVehiculo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

class ListadoFilters
{
    /** One definition drives both the visible controls and the database filters. */
    public static function fields(string $list): array
    {
        [$panel, $module] = explode('.', $list);
        $text = fn ($label, $columns) => ['label' => $label, 'type' => 'search', 'columns' => (array) $columns];
        $select = fn ($label, $column, $options) => ['label' => $label, 'type' => 'select', 'column' => $column, 'options' => $options];
        $states = fn ($values) => array_combine($values, $values);
        $active = $select('Estado', 'activo', [1 => 'Activo', 0 => 'Inactivo']);
        $dates = [
            'fecha_desde' => ['label' => 'Desde', 'type' => 'date', 'column' => 'fecha', 'operator' => '>='],
            'fecha_hasta' => ['label' => 'Hasta', 'type' => 'date', 'column' => 'fecha', 'operator' => '<='],
        ];
        $fields = match ($module) {
            'usuarios' => [
                'buscar' => $text('Nombre o correo', ['nombre', 'correo']),
                'rol' => $select('Rol', 'id_rol', fn () => Rol::orderBy('nombre_rol')->pluck('nombre_rol', 'id_rol')->all()),
                'activo' => $active,
            ],
            'productos' => [
                'buscar' => $text('Nombre o código', ['nombre', 'codigo']),
                'categoria' => $select('Categoría', 'id_categoria', fn () => CategoriaProducto::orderBy('nombre')->pluck('nombre', 'id_categoria')->all()),
                'marca' => $text('Marca', 'marca'), 'activo' => $active,
            ],
            'proveedores' => ['buscar' => $text('Nombre o documento', ['nombre', 'documento']), 'correo' => $text('Correo', 'correo'), 'activo' => $active],
            'servicios' => ['buscar' => $text('Nombre o descripción', ['nombre', 'descripcion']), 'activo' => $active],
            'inventario' => [
                'buscar' => $text('Producto o código', ['producto.nombre', 'producto.codigo']),
                'categoria' => $select('Categoría', 'producto.id_categoria', fn () => CategoriaProducto::orderBy('nombre')->pluck('nombre', 'id_categoria')->all()),
                'bajo_stock' => $select('Existencias', 'cantidad', [1 => 'Stock bajo', 0 => 'Stock suficiente']),
            ],
            'vehiculos' => [
                'placa' => $text('Placa', 'placa'), 'marca' => $text('Marca', 'marca'),
                'modelo' => $text('Modelo', 'modelo'),
                'estado' => $select('Estado', 'id_estado', fn () => EstadoVehiculo::orderBy('nombre_estado')->pluck('nombre_estado', 'id_estado')->all()),
            ],
            'ordenes' => [
                'placa' => $text('Placa', 'vehiculo.placa'),
                'estado' => $select('Estado', 'id_estado', fn () => EstadoOt::orderBy('nombre')->pluck('nombre', 'id_estado')->all()),
                'fecha_desde' => array_replace($dates['fecha_desde'], ['column' => 'fecha_ingreso']),
                'fecha_hasta' => array_replace($dates['fecha_hasta'], ['column' => 'fecha_ingreso']),
            ],
            'citas' => [
                'placa' => $text('Placa', 'vehiculo.placa'),
                'estado' => $select('Estado', 'estado', $states(['Pendiente', 'Confirmada', 'En Progreso', 'Completado', 'Cancelado'])),
                'fecha' => ['label' => 'Fecha de la cita', 'type' => 'date', 'column' => 'fecha', 'operator' => '='],
            ],
            'cotizaciones' => ['estado' => $select('Estado', 'estado', $states(['Pendiente', 'Aprobada', 'Rechazada', 'Vencida']))] + $dates,
            'facturas' => [
                'buscar' => $text('Número de factura', 'numero_factura'),
                'estado' => $select('Estado', 'estado', $states(['Pendiente', 'Pagada', 'Anulada'])),
            ] + $dates,
            'ventas' => ['estado' => $select('Estado', 'estado', $states(['Completada', 'Anulada']))] + $dates,
            'historial' => ['placa' => $text('Placa', 'vehiculo.placa'), 'buscar' => $text('Descripción del servicio', 'descripcion')] + $dates,
            'notificaciones' => [
                'leida' => $select('Lectura', 'leida', [0 => 'Sin leer', 1 => 'Leídas']),
                'tipo' => $select('Tipo', 'tipo', ['estado_vehiculo_cambio' => 'Estado del vehículo', 'estado_orden_cambio' => 'Estado de la orden']),
            ],
            default => [],
        };
        if ($panel !== 'cliente' && in_array($module, ['ventas', 'facturas', 'cotizaciones'])) {
            $fields = ['cliente' => $text('Cliente', 'cliente.usuario.nombre')] + $fields;
        }
        if ($panel === 'admin' && $module === 'vehiculos') {
            $fields = ['cliente' => $text('Cliente', 'cliente.usuario.nombre')] + $fields;
        }
        if ($panel === 'admin' && $module === 'ordenes') {
            $fields = ['tecnico' => $text('Técnico asignado', 'usuario.nombre')] + $fields;
        }
        if (str_starts_with($module, 'reporte-')) {
            $fields = $dates;
        }

        return $fields;
    }

    public static function options(array $field): array
    {
        return is_callable($field['options']) ? ($field['options'])() : $field['options'];
    }

    public static function apply(Builder $query, string $list, ?Request $request = null): Builder
    {
        $request ??= request();
        $fields = self::fields($list);
        $rules = [];
        foreach ($fields as $name => $field) {
            $rules[$name] = ['nullable', 'string', 'max:150'];
            if ($field['type'] === 'date') {
                $rules[$name][] = 'date_format:Y-m-d';
            }
        }
        if (isset($fields['fecha_hasta']) && $request->filled('fecha_desde')) {
            $rules['fecha_hasta'][] = 'after_or_equal:fecha_desde';
        }
        $values = $request->validate($rules);
        foreach ($fields as $name => $field) {
            $value = trim($values[$name] ?? '');
            if ($value === '') {
                continue;
            }
            if ($field['type'] === 'select') {
                if (!array_key_exists($value, self::options($field))) {
                    continue;
                }
                if ($name === 'bajo_stock') {
                    $query->whereColumn($query->qualifyColumn('cantidad'), $value === '1' ? '<=' : '>', $query->qualifyColumn('stock_minimo'));
                } else {
                    self::condition($query, $field['column'], '=', $value);
                }
            } elseif ($field['type'] === 'date') {
                $query->whereDate($query->qualifyColumn($field['column']), $field['operator'], $value);
            } else {
                // Group OR searches so they never bypass state, ownership or role restrictions.
                $query->where(function (Builder $group) use ($field, $value) {
                    foreach ($field['columns'] as $column) {
                        $group->orWhere(fn (Builder $part) => self::condition($part, $column, 'like', '%'.$value.'%'));
                    }
                });
            }
        }

        return $query;
    }

    private static function condition(Builder $query, string $path, string $operator, string $value): void
    {
        $position = strrpos($path, '.');
        if ($position === false) {
            $query->where($query->qualifyColumn($path), $operator, $value);
        } else {
            $relation = substr($path, 0, $position);
            $column = substr($path, $position + 1);
            $query->whereHas($relation, fn (Builder $related) => $related->where($related->qualifyColumn($column), $operator, $value));
        }
    }
}
