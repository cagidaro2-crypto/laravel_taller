<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión | Taller Latonería</title>
    <link rel="icon" type="image/png" href="{{ asset('img/logo.png') }}">
    @fonts
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="auth-page">
    <main class="auth-shell">
        @include('auth.partials.brand')
        <section class="auth-form-panel" aria-labelledby="login-heading">
            @include('auth.partials.mobile-logo')
            <p>Bienvenido a tu taller</p>
            <h1 id="login-heading">Iniciar sesión</h1>
            <p class="auth-intro">Ingresa tus datos para acceder a tu espacio de trabajo.</p>
            @if(session('success'))
                <div class="alert alert-success" role="status">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="alert alert-error" role="alert">
                    <ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif
            @auth
                <div class="alert alert-info">
                    <p>Ya tienes una sesión como {{ auth()->user()->nombre }}.
                        <a href="{{ match(auth()->user()->rol?->nombre_rol) { 'Administrador' => route('admin.dashboard'), 'Técnico', 'Empleado' => route('tecnico.dashboard'), default => route('cliente.dashboard') } }}">Ir a mi panel</a>
                    </p>
                </div>
            @endauth
            <form method="POST" action="{{ route('login.post') }}" id="loginForm">
                @csrf
                <div>
                    <label for="correo">Correo electrónico</label>
                    <input type="email" id="correo" name="correo" value="{{ old('correo') }}" placeholder="tu@correo.com" required autofocus autocomplete="username">
                </div>
                <div>
                    <div class="auth-field-heading">
                        <label for="passwordInput">Contraseña</label>
                        <a href="{{ route('password.forgot') }}">¿La olvidaste?</a>
                    </div>
                    <div class="auth-password">
                        <input type="password" name="password" id="passwordInput" required autocomplete="current-password">
                        <button type="button" id="passwordToggle" aria-controls="passwordInput" aria-pressed="false">Mostrar</button>
                    </div>
                </div>
                <label class="auth-remember"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Mantener sesión iniciada</label>
                <button type="submit" class="auth-submit">Ingresar al sistema</button>
            </form>
            <div class="auth-footer">
                <p>¿Todavía no tienes cuenta? <a href="{{ route('register') }}">Regístrate aquí</a></p>
                <a class="auth-back" href="{{ route('inicio') }}">← Volver al inicio</a>
            </div>
        </section>
    </main>
    <script>
        document.getElementById('passwordToggle').addEventListener('click', function () {
            const input = document.getElementById('passwordInput');
            const visible = input.type === 'password';
            input.type = visible ? 'text' : 'password';
            this.textContent = visible ? 'Ocultar' : 'Mostrar';
            this.setAttribute('aria-pressed', String(visible));
        });
    </script>
</body>
</html>
