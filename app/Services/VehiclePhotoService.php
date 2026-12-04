<?php

namespace App\Services;

use App\Models\Tecnico\Vehiculo;
use App\Models\Tecnico\VehiculoFoto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class VehiclePhotoService
{
    public function attach(Vehiculo $vehicle, UploadedFile $file, ?string $description = null, string $field = 'foto', string $bag = 'default'): VehiculoFoto
    {
        try {
            $path = $file->store('vehiculos', 'public');
        } catch (Throwable $error) {
            report($error);
            $path = false;
        }

        if (! is_string($path) || $path === '') {
            throw ValidationException::withMessages([
                $field => 'No se pudo guardar la fotografía. Intenta de nuevo o comunícate con el taller.',
            ])->errorBag($bag);
        }

        try {
            return $vehicle->fotos()->create(['ruta_foto' => $path, 'descripcion' => $description]);
        } catch (Throwable $error) {
            $this->removeFiles([$path]);
            throw $error;
        }
    }

    public function removeFiles(array $paths): void
    {
        if (! $paths) {
            return;
        }
        try {
            if (! Storage::disk('public')->delete($paths)) {
                report(new \RuntimeException('No se pudieron limpiar fotografías de una operación fallida.'));
            }
        } catch (Throwable $error) {
            report($error);
        }
    }
}
