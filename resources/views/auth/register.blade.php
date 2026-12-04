<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear cuenta | Taller Latonería</title>
    <link rel="icon" type="image/png" href="{{ asset('img/logo.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <main class="auth-shell auth-registration">
        @include('auth.partials.brand')
        <section class="auth-form-panel" aria-labelledby="registration-heading">
            @include('auth.partials.mobile-logo')
            <h1 id="registration-heading">Crea tu cuenta</h1>
            <p class="auth-intro">Completa tus datos para consultar tus vehículos y servicios. Los campos con * son obligatorios.</p>
            @auth
                <div class="mb-6 p-4 rounded-2xl bg-teal-500/10 border border-teal-500/25 text-teal-200 text-sm space-y-2">
                    <div class="flex items-center gap-2 font-semibold text-teal-300">
                        <svg class="w-5 h-5 flex-shrink-0 text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Sesión activa actualmente</span>
                    </div>
                    <p class="text-xs text-slate-300">
                        Estás conectado como <strong class="text-white">{{ Auth::user()->nombre }}</strong>. Al registrar un nuevo cliente, se creará su cuenta y accederás con el nuevo perfil.
                    </p>
                    <div class="pt-1">
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                        <button type="submit" class="text-xs font-bold text-rose-400 hover:text-rose-300 underline">
                            Cerrar sesión actual &rarr;
                        </button>
                        </form>
                    </div>
                </div>
            @endauth

            @if($errors->any())
                <div class="mb-6 p-4 rounded-2xl bg-rose-500/10 border border-rose-500/20 text-rose-300 text-sm space-y-1">
                    <div class="flex items-center gap-2 font-semibold text-rose-200">
                        <svg class="w-5 h-5 flex-shrink-0 text-rose-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <span>Corrige los siguientes campos:</span>
                    </div>
                    <ul class="list-disc list-inside text-xs pl-6 space-y-0.5 text-rose-300/90">
                        @foreach($errors->all() as $e)
                            <li>{{ $e }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register.post') }}" class="registration-form">
                @csrf

                <h3>Datos personales</h3>
                <div>
                    <label for="registro-nombre" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-2">
                        Nombre completo <span class="text-blue-400">*</span>
                    </label>
                    <input
                        id="registro-nombre" type="text"
                        name="nombre" data-person-name pattern="(?=.*\p{L})[\p{L}\p{M} \x27\u2019\-]+" maxlength="100" autocomplete="name" title="Solo letras, espacios, tildes, guiones y apóstrofes."
                        value="{{ old('nombre') }}"
                        required
                        placeholder="Ej. Juan Carlos Pérez"
                        class="w-full px-4 py-3 bg-slate-950/80 border border-slate-700 rounded-xl text-white placeholder-slate-500 text-sm focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all shadow-sm @error('nombre') border-rose-500 @enderror"
                    >
                </div>

                <!-- Fila 2: Documento y Teléfono -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="registro-documento" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-2">
                            Identificación / Cédula <span class="text-blue-400">*</span>
                        </label>
                        <input
                            id="registro-documento" type="text"
                            name="documento"
                            value="{{ old('documento') }}"
                            required
                            placeholder="Número de documento"
                            class="w-full px-4 py-3 bg-slate-950/80 border border-slate-700 rounded-xl text-white placeholder-slate-500 text-sm focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all shadow-sm @error('documento') border-rose-500 @enderror"
                        >
                    </div>

                    <div>
                        <label for="registro-telefono" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-2">
                            Teléfono / Móvil
                        </label>
                        <input
                            id="registro-telefono" type="tel"
                            name="telefono" data-digits-only inputmode="numeric" pattern="[0-9]{7,20}" minlength="7" maxlength="20" autocomplete="tel" title="Escribe entre 7 y 20 números, sin letras, espacios ni símbolos."
                            value="{{ old('telefono') }}"
                            placeholder="Ej. 573001234567"
                            class="w-full px-4 py-3 bg-slate-950/80 border border-slate-700 rounded-xl text-white placeholder-slate-500 text-sm focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all shadow-sm"
                        >
                    </div>
                </div>

                <!-- Fila 3: Correo y Dirección -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="registro-correo" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-2">
                            Correo electrónico <span class="text-blue-400">*</span>
                        </label>
                        <input
                            id="registro-correo" type="email"
                            name="correo"
                            value="{{ old('correo') }}"
                            required
                            placeholder="tu@correo.com"
                            class="w-full px-4 py-3 bg-slate-950/80 border border-slate-700 rounded-xl text-white placeholder-slate-500 text-sm focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all shadow-sm @error('correo') border-rose-500 @enderror"
                        >
                    </div>

                    <div>
                        <label for="registro-direccion" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-2">
                            Dirección de residencia
                        </label>
                        <input
                            id="registro-direccion" type="text"
                            name="direccion"
                            value="{{ old('direccion') }}"
                            placeholder="Ciudad, Calle o Carrera"
                            class="w-full px-4 py-3 bg-slate-950/80 border border-slate-700 rounded-xl text-white placeholder-slate-500 text-sm focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all shadow-sm"
                        >
                    </div>
                </div>

                <h3>Seguridad de tu cuenta</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="registro-password" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-2">
                            Contraseña <span class="text-blue-400">*</span>
                        </label>
                        <input
                            id="registro-password" type="password"
                            name="password" autocomplete="new-password"
                            required
                            placeholder="••••••••"
                            class="w-full px-4 py-3 bg-slate-950/80 border border-slate-700 rounded-xl text-white placeholder-slate-500 text-sm focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all shadow-sm @error('password') border-rose-500 @enderror"
                        >
                        <p class="text-[11px] text-slate-400 mt-1">Mínimo 6 caracteres.</p>
                    </div>

                    <div>
                        <label for="registro-password_confirmation" class="block text-xs font-bold text-slate-300 uppercase tracking-wider mb-2">
                            Confirmar contraseña <span class="text-blue-400">*</span>
                        </label>
                        <input
                            id="registro-password_confirmation" type="password"
                            name="password_confirmation" autocomplete="new-password"
                            required
                            placeholder="••••••••"
                            class="w-full px-4 py-3 bg-slate-950/80 border border-slate-700 rounded-xl text-white placeholder-slate-500 text-sm focus:outline-none focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 transition-all shadow-sm"
                        >
                    </div>
                </div>

                <!-- Botón de Registro -->
                <button
                    type="submit"
                    class="w-full py-3.5 px-4 rounded-xl bg-gradient-to-r from-blue-500 to-teal-600 hover:from-blue-600 hover:to-teal-700 text-white font-bold text-sm shadow-lg shadow-blue-500/25 hover:shadow-blue-500/35 transition-all duration-200 transform active:scale-98 flex items-center justify-center gap-2"
                >
                    <span>Completar Registro</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                    </svg>
                </button>
            </form>

            <div class="auth-footer">
                <p class="text-sm text-slate-400">
                    ¿Ya tienes una cuenta registrada?
                    <a href="{{ route('login') }}" class="font-bold text-blue-400 hover:text-blue-300 transition-colors ml-1">
                        Inicia sesión aquí
                    </a>
                </p>
            </div>
        </section>
    </main>
</body>
</html>
