<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\CategoriaProducto;
use App\Models\Admin\Producto;
use App\Models\Admin\Proveedor;
use App\Models\Tecnico\ConsumoMaterial;
use App\Support\ListadoFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductoController extends Controller
{
    public function index(Request $request)
    {
        $query = Producto::with(['categoria', 'proveedor', 'inventario']);

        $productos = $query->tap(fn ($query) => ListadoFilters::apply($query, 'admin.productos'))->paginate(15)->withQueryString();
        $categorias = CategoriaProducto::where('activo', true)->get();
        $proveedores = Proveedor::where('activo', true)->get();

        return view('admin.productos.index', compact('productos', 'categorias', 'proveedores'));
    }

    public function create()
    {
        $categorias = CategoriaProducto::where('activo', true)->get();
        $proveedores = Proveedor::where('activo', true)->get();

        return view('admin.productos.create', compact('categorias', 'proveedores'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre' => 'required|string|max:150',
            'id_categoria' => 'required|integer|exists:categorias_productos,id_categoria',
            'precio_venta' => 'required|numeric|min:0',
            'stock_minimo' => 'required|integer|min:0',
            'stock_inicial' => 'nullable|integer|min:0',
            'codigo' => 'required|string|max:50|unique:productos,codigo',
            'id_proveedor' => 'nullable|integer|exists:proveedores,id_proveedor',
            'precio_compra' => 'nullable|numeric|min:0',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png|max:10240',
        ], [
            'nombre.required' => 'Por favor complete todos los campos obligatorios.',
            'id_categoria.required' => 'Por favor complete todos los campos obligatorios.',
            'precio_venta.required' => 'Por favor complete todos los campos obligatorios.',
            'foto.mimes' => 'Formato de imagen no permitido. Use JPG o PNG.',
            'foto.max' => 'El archivo supera el tamaño máximo permitido de 10 MB.',
        ]);

        // TDLP-017 escenario duplicado
        $existe = Producto::where('nombre', $request->nombre)
            ->where('id_categoria', $request->id_categoria)
            ->exists();

        if ($existe) {
            return back()->withInput()->with('error', 'Este repuesto ya está registrado en el inventario.');
        }

        $producto = Producto::create($request->only([
            'id_categoria', 'id_proveedor', 'nombre', 'codigo',
            'descripcion', 'marca', 'unidad_medida',
            'precio_compra', 'precio_venta', 'stock_minimo',
        ]) + ['activo' => true]);

        if ($request->hasFile('foto')) {
            $path = $request->file('foto')->store('productos', 'public');
            $producto->fotos()->create(['ruta_foto' => $path]);
        }

        // Crear registro de inventario inicial
        $producto->inventario()->create([
            'cantidad' => $request->stock_inicial ?? 0,
            'stock_minimo' => $request->stock_minimo,
            'ultima_actualizacion' => now(),
        ]);

        return redirect()->route('admin.productos.index')
            ->with('success', 'Producto registrado exitosamente.');
    }

    public function show(Producto $producto)
    {
        $producto->load(['categoria', 'proveedor', 'fotos', 'inventario']);

        return view('admin.productos.show', compact('producto'));
    }

    public function edit(Producto $producto)
    {
        $categorias = CategoriaProducto::where('activo', true)->get();
        $proveedores = Proveedor::where('activo', true)->get();

        return view('admin.productos.edit', compact('producto', 'categorias', 'proveedores'));
    }

    public function update(Request $request, Producto $producto)
    {
        $request->validate([
            'nombre' => 'required|string|max:150',
            'id_categoria' => 'required|integer|exists:categorias_productos,id_categoria',
            'precio_venta' => 'required|numeric|min:0',
            'codigo' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('productos', 'codigo')->ignore($producto->id_producto, 'id_producto')],
            'id_proveedor' => 'nullable|integer|exists:proveedores,id_proveedor',
            'precio_compra' => 'nullable|numeric|min:0|max:9999999999.99',
            'stock_minimo' => 'sometimes|required|integer|min:0|max:2147483647',
            'activo' => 'sometimes|boolean',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png|max:10240',
        ], [
            'foto.mimes' => 'Formato de imagen no permitido. Use JPG o PNG.',
            'foto.max' => 'El archivo supera el tamaño máximo permitido de 10 MB.',
        ]);

        DB::transaction(function () use ($request, $producto) {
            $producto->update($request->only([
                'id_categoria', 'id_proveedor', 'nombre', 'codigo',
                'descripcion', 'marca', 'unidad_medida',
                'precio_compra', 'precio_venta', 'stock_minimo', 'activo',
            ]));
            if ($request->has('stock_minimo')) {
                $producto->inventario()->update(['stock_minimo' => $request->integer('stock_minimo')]);
            }
        });

        if ($request->hasFile('foto')) {
            $path = $request->file('foto')->store('productos', 'public');
            $producto->fotos()->create(['ruta_foto' => $path]);
        }

        return redirect()->route('admin.productos.index')
            ->with('success', 'Producto actualizado exitosamente.');
    }

    public function desactivar(Producto $producto)
    {
        $producto->update(['activo' => false]);

        return redirect()->route('admin.productos.index')
            ->with('success', 'Producto desactivado exitosamente.');
    }

    public function destroy(Producto $producto)
    {
        $tieneVentas = $producto->ventas()->exists();
        $tieneOrdenes = $producto->ordenes()->exists();
        $tieneCotizaciones = $producto->cotizaciones()->exists();
        $tieneConsumos = ConsumoMaterial::where('id_producto', $producto->id_producto)->exists();
        $tieneAuditoria = DB::table('auditoria_inventario')->where('id_producto', $producto->id_producto)->exists();

        if ($tieneVentas || $tieneOrdenes || $tieneCotizaciones || $tieneConsumos || $tieneAuditoria) {
            $producto->update(['activo' => false]);

            return redirect()->route('admin.productos.index')
                ->with('success', 'El producto tiene registros históricos asociados; ha sido desactivado en lugar de eliminado.');
        }

        $producto->inventario()->delete();
        $producto->fotos()->delete();
        $producto->delete();

        return redirect()->route('admin.productos.index')
            ->with('success', 'Producto eliminado exitosamente.');
    }
}
