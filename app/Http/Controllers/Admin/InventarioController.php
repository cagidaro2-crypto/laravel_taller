<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Inventario;
use App\Models\Admin\Producto;
use Illuminate\Http\Request;

class InventarioController extends Controller
{
    public function index(Request $request)
    {
        $query = Inventario::with(['producto.categoria'])
            ->join('productos', 'inventario.id_producto', '=', 'productos.id_producto');

        $inventario    = $query->select('inventario.*')->tap(fn ($query) => \App\Support\ListadoFilters::apply($query, 'admin.inventario'))->paginate(15)->withQueryString();
        $bajoStock     = Inventario::with('producto')->whereRaw('cantidad <= stock_minimo')->get();

        return view('admin.inventario.index', compact('inventario', 'bajoStock'));
    }

    public function edit(Inventario $inventario)
    {
        $inventario->load('producto.categoria');
        return view('admin.inventario.edit', compact('inventario'));
    }

    public function update(Request $request, Inventario $inventario)
    {
        $request->validate([
            'cantidad' => 'required|integer|min:0',
            'motivo'   => 'required|string|max:255',
        ], [
            'cantidad.integer' => 'Los datos ingresados son inválidos. Verifique los campos señalados.',
            'cantidad.min'     => 'Los datos ingresados son inválidos. Verifique los campos señalados.',
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $inventario) {
            $inventario = Inventario::whereKey($inventario->getKey())->lockForUpdate()->firstOrFail();
            \Illuminate\Support\Facades\DB::table('auditoria_inventario')->insert([
                'id_producto' => $inventario->id_producto,
                'cantidad_cambio' => (int) $request->cantidad - $inventario->cantidad,
                'tipo_movimiento' => 'ajuste',
                'id_usuario' => $request->user()->getAuthIdentifier(),
                'descripcion' => $request->motivo,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $inventario->update([
                'cantidad' => $request->cantidad,
                'ultima_actualizacion' => now(),
            ]);
        });

        return redirect()->route('admin.inventario.index')
            ->with('success', 'Inventario actualizado correctamente.');
    }
}
