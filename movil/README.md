# Mi taller · App del cliente

La app Android permite ingresar con el correo y la contraseña de un cliente activo, ver sus vehículos, reservar una cita y consultar su estado. Las citas se guardan en la misma base de datos que usa el portal web. Para la primera prueba se necesita una cuenta de cliente y un vehículo registrado a su nombre. La sesión permanece en memoria mientras la app está abierta.

## Probar en Windows con Laragon y el emulador de Android Studio

1. Abre la rama `app/cliente` del proyecto. En Laragon inicia MySQL y comprueba que el archivo `.env` de Laravel apunta a tu base de datos del taller.
2. Desde la raíz del proyecto ejecuta:

   ```bat
   composer install
   php artisan migrate
   php artisan serve --host=127.0.0.1 --port=8000
   ```

3. Inicia un emulador Android. En otra terminal, desde la raíz del proyecto, ejecuta:

   ```bat
   cd movil
   flutter pub get
   flutter run
   ```

El emulador llega al servidor del PC en `10.0.2.2:8000`. Para un teléfono conectado por USB con depuración habilitada, usa `adb reverse tcp:8000 tcp:8000` y `flutter run --dart-define=API_URL=http://127.0.0.1:8000`. Para un servidor publicado, configura `--dart-define=API_URL=https://tu-dominio`. Usa la URL base sin barra final. La configuración Android permite HTTP solo en la compilación de depuración.

## Comprobar el recorrido

Inicia sesión con una cuenta de cliente. Selecciona **Agendar cita**, elige el vehículo, una fecha y hora futuras en Colombia y confirma. El taller devuelve una referencia. La reserva aparece en **Mis citas** en la app y en **Citas** del portal web con la misma cuenta.

## API de Laravel

Las rutas usan el prefijo `/api/v1/cliente` y devuelven JSON. Conserva la cookie de sesión y envía el valor `csrf` en la cabecera `X-CSRF-TOKEN` al hacer POST. Usa el nuevo valor que devuelve el inicio de sesión.

| Método | Ruta | Función |
|---|---|---|
| GET | /sesion | Iniciar sesión anónima y obtener CSRF |
| POST | /login | Autenticar con correo y password |
| GET | /panel | Consultar vehículos y citas del cliente |
| POST | /citas | Reservar con id_vehiculo, fecha, hora y motivo opcional |
| POST | /logout | Cerrar sesión |
