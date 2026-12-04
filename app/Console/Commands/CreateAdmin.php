<?php

namespace App\Console\Commands;

use App\Models\Admin\Rol;
use App\Models\Admin\Usuario;
use App\Rules\PersonName;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAdmin extends Command
{
    protected $signature = 'app:create-admin';

    protected $description = 'Crear un administrador sin contraseñas de ejemplo ni cambios en cuentas existentes';

    public function handle(): int
    {
        $data = [
            'nombre' => $this->ask('Nombre completo'),
            'correo' => $this->ask('Correo electrónico'),
            'password' => $this->secret('Contraseña (mínimo 12 caracteres)'),
            'password_confirmation' => $this->secret('Repite la contraseña'),
        ];
        $validator = Validator::make($data, [
            'nombre' => ['required', 'string', 'max:100', new PersonName],
            'correo' => 'required|email|max:150|unique:usuarios,correo',
            'password' => 'required|string|min:12|confirmed',
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }
        $rol = Rol::firstOrCreate(['nombre_rol' => 'Administrador']);
        Usuario::create([
            'nombre' => $data['nombre'], 'correo' => $data['correo'],
            'password' => Hash::make($data['password']), 'id_rol' => $rol->id_rol, 'activo' => true,
        ]);
        $this->info('Administrador creado.');

        return self::SUCCESS;
    }
}
