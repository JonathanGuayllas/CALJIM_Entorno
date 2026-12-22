<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CALJIM — Mis Datos</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}?v={{ filemtime(public_path('css/estilos.css')) }}">
</head>
<body>
    <div class="dash-shell">
        @include('partials.sidebar')

        <div class="dash-main">
            <header class="dash-topbar">
                <div>
                    <div class="dash-topbar-title">Mis datos</div>
                    <div class="dash-topbar-sub">Operación CALJIM · Paquisha, Ecuador</div>
                </div>

                <div class="dash-topbar-right">
                    <span class="dash-live-pill">
                        <span class="dash-live-dot"></span>
                        Base de datos MySQL activa
                    </span>

                    <form action="{{ route('logout') }}" method="POST" style="display:inline;">
                        @csrf
                        <button type="submit" class="dash-logout-btn">Salir ↗</button>
                    </form>
                </div>
            </header>

            <main class="dash-content">
                <div class="dash-page-header">
                    <div>
                        <div class="dash-eyebrow">— PERFIL DE CUENTA</div>
                        <h1 class="dash-h1">Información personal y seguridad</h1>
                        <p class="dash-sub">Actualiza tus datos de contacto o cambia tu contraseña cifrada con Bcrypt.</p>
                    </div>
                </div>

                @if(session('status'))
                    <div class="auth-alert auth-alert-success">{{ session('status') }}</div>
                @endif
                @if($errors->any())
                    <div class="auth-alert auth-alert-error">{{ $errors->first() }}</div>
                @endif

                <section class="inv-card">
                    <div class="inv-card-top">
                        <h2 class="inv-card-title">Datos registrados</h2>
                        <span class="inv-count">Rol: {{ ucfirst($usuario->rol) }}</span>
                    </div>

                    <form action="{{ route('perfil.update') }}" method="POST" class="pedido-form-grid">
                        @csrf
                        @method('PUT')

                        <div class="auth-field">
                            <label class="auth-label">Nombre completo</label>
                            <input type="text" name="nombre_completo" class="mat-input" value="{{ old('nombre_completo', $usuario->nombre_completo) }}" required>
                        </div>

                        <div class="auth-field">
                            <label class="auth-label">Correo electrónico (no editable)</label>
                            <input type="email" class="mat-input" value="{{ $usuario->email }}" disabled>
                        </div>

                        <div class="auth-field">
                            <label class="auth-label">Cédula / RUC</label>
                            <input type="text" name="cedula_ruc" class="mat-input" value="{{ old('cedula_ruc', $usuario->cedula_ruc) }}" required>
                        </div>

                        <div class="auth-field">
                            <label class="auth-label">Teléfono</label>
                            <input type="text" name="telefono" class="mat-input" value="{{ old('telefono', $usuario->telefono) }}" required>
                        </div>

                        <div class="auth-field {{ $usuario->rol === 'operario' ? '' : 'pedido-col-full' }}">
                            <label class="auth-label">Dirección</label>
                            <input type="text" name="direccion" class="mat-input" value="{{ old('direccion', $usuario->direccion) }}">
                        </div>

                        @if($usuario->rol === 'operario')
                            <div class="auth-field">
                                <label class="auth-label">Licencia de conducir</label>
                                <input type="text" name="licencia_conducir" class="mat-input" value="{{ old('licencia_conducir', $usuario->licencia_conducir) }}">
                            </div>
                        @endif

                        <div class="auth-field">
                            <label class="auth-label">Nueva contraseña (opcional · mín. 8, número y símbolo)</label>
                            <input type="password" name="password" class="mat-input" placeholder="Dejar vacío para mantener la actual">
                        </div>

                        <div class="auth-field">
                            <label class="auth-label">Confirmar nueva contraseña</label>
                            <input type="password" name="password_confirmation" class="mat-input" placeholder="Repite la nueva contraseña">
                        </div>

                        <div class="pedido-col-full" style="display:flex; justify-content:flex-end;">
                            <button type="submit" class="btn-dash-primary">Guardar cambios</button>
                        </div>
                    </form>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
