<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin\Rol;
use App\Models\Admin\Usuario;
use App\Models\Cliente\Cliente;
use App\Rules\ContactNumber;
use App\Rules\PersonName;
use App\Support\ListadoFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class UsuarioController extends Controller
{
    public function index(Request $request)
    {
        $query = Usuario::with('rol');

        $usuarios = $query->tap(fn ($query) => ListadoFilters::apply($query, 'admin.usuarios'))->paginate(15)->withQueryString();
        $roles = Rol::all();

        return view('admin.usuarios.index', compact('usuarios', 'roles'));
    }

    public function create()
    {
        $roles = Rol::all();

        return view('admin.usuarios.create', compact('roles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:100', new PersonName],
            'correo' => 'required|email|max:150|unique:usuarios,correo',
            'id_rol' => 'required|integer|exists:roles,id_rol',
            'telefono' => ['nullable', 'string', new ContactNumber],
            'password' => 'required|string|min:8|confirmed',
            'documento' => 'nullable|string|max:30|unique:clientes,documento',
            'direccion' => 'nullable|string|max:200',
        ], [
            'nombre.required' => 'Debe completar todos los campos obligatorios antes de continuar.',
            'correo.unique' => 'Ya existe un usuario registrado con este número de identificación.',
            'id_rol.required' => 'Debe completar todos los campos obligatorios antes de continuar.',
            'password.required' => 'Debe completar todos los campos obligatorios antes de continuar.',
        ]);

        $usuario = DB::transaction(function () use ($request) {
            $rol = Rol::find($request->id_rol);

            $usuario = Usuario::create([
                'id_rol' => $request->id_rol,
                'nombre' => $request->nombre,
                'correo' => $request->correo,
                'password' => Hash::make($request->password),
                'telefono' => $request->telefono,
                'activo' => true,
            ]);

            if ($rol && $rol->nombre_rol === 'Cliente') {
                Cliente::create([
                    'id_usuario' => $usuario->id_usuario,
                    'documento' => $request->documento ?: ('CLI-'.str_pad($usuario->id_usuario, 6, '0', STR_PAD_LEFT)),
                    'direccion' => $request->direccion ?: 'No especificada',
                ]);
            }

            return $usuario;
        });

        return redirect()->route('admin.usuarios.index')
            ->with('success', 'Usuario registrado exitosamente.');
    }

    public function show(Usuario $usuario)
    {
        $usuario->load('rol', 'cliente');

        return view('admin.usuarios.show', compact('usuario'));
    }

    public function edit(Usuario $usuario)
    {
        $roles = Rol::all();

        return view('admin.usuarios.edit', compact('usuario', 'roles'));
    }

    public function update(Request $request, Usuario $usuario)
    {
        $request->validate([
            'nombre' => ['required', 'string', 'max:100', new PersonName],
            'correo' => 'required|email|max:150|unique:usuarios,correo,'.$usuario->id_usuario.',id_usuario',
            'id_rol' => 'required|integer|exists:roles,id_rol',
            'telefono' => ['nullable', 'string', new ContactNumber],
        ], [
            'nombre.required' => 'Los datos ingresados contienen errores. Por favor corrija los campos señalados.',
            'correo.email' => 'Los datos ingresados contienen errores. Por favor corrija los campos señalados.',
        ]);

        return DB::transaction(function () use ($request, $usuario) {
            $administradores = Usuario::where('activo', true)->whereHas('rol', fn ($q) => $q->where('nombre_rol', 'Administrador'))->lockForUpdate()->get();
            if ($administradores->contains('id_usuario', $usuario->id_usuario)
                && (! $request->boolean('activo') || Rol::findOrFail($request->id_rol)->nombre_rol !== 'Administrador')
                && $administradores->count() === 1) {
                throw ValidationException::withMessages(['id_rol' => 'Debe existir al menos un administrador activo.']);
            }

            $usuario->update([
                'id_rol' => $request->id_rol,
                'nombre' => $request->nombre,
                'correo' => $request->correo,
                'telefono' => $request->telefono,
                'activo' => $request->boolean('activo'),
            ]);

            return redirect()->route('admin.usuarios.index')
                ->with('success', 'Información actualizada correctamente.');
        });
    }

    public function destroy(Usuario $usuario)
    {
        if ($usuario->id_usuario === auth()->id()) {
            return back()->with('error', 'No puedes eliminar tu propia cuenta.');
        }
        // Verificar registros activos (TDLP-003 escenario 8)
        $tieneActivos = $usuario->ordenesTrabajo()->exists()
            || $usuario->citas()->exists()
            || $usuario->cotizaciones()->exists()
            || $usuario->ventas()->exists()
            || $usuario->cliente()->where(function ($query) {
                $query->whereHas('vehiculos')->orWhereHas('cotizaciones')->orWhereHas('facturas')->orWhereHas('ventas')->orWhereHas('citas');
            })->exists();

        if ($tieneActivos) {
            return back()->with('error', 'No es posible eliminar este usuario porque tiene registros activos asociados. Finalice o reasigne los registros antes de continuar.');
        }

        $usuario->delete();

        return redirect()->route('admin.usuarios.index')
            ->with('success', 'Usuario eliminado correctamente.');
    }
}
