<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CALJIM — Mis datos</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}?v={{ filemtime(public_path('css/estilos.css')) }}">
</head>
<body>
    @php
        $partesPrf = preg_split('/\s+/', trim($usuario->nombre_completo));
        $inicialesPrf = strtoupper(substr($partesPrf[0] ?? 'U', 0, 1) . substr($partesPrf[1] ?? '', 0, 1));
        $rolEtiqueta = $usuario->rol === 'admin' ? 'Administrador' : ($usuario->rol === 'operario' ? 'Operario' : 'Cliente');
    @endphp
    <div class="dash-shell">
        @include('partials.sidebar')

        <div class="dash-main prf-page-v2">
            <main class="prf-content-v2">
                <header class="prf-header-v2">
                    <h1 class="prf-h1-v2">Mis datos</h1>
                </header>

                @if(session('status'))
                    <div class="dash-alert-ok" style="margin-bottom:16px;">{{ session('status') }}</div>
                @endif
                @if($usuario->debe_cambiar_password)
                    <div class="inv-notice-bar" style="margin-bottom:16px;">
                        Por seguridad, crea tu propia contraseña personal en el bloque <strong>Cambiar contraseña</strong>.
                    </div>
                @endif
                @if($errors->any())
                    <div class="auth-alert auth-alert-error" style="margin-bottom:16px;">{{ $errors->first() }}</div>
                @endif

                <div class="prf-layout-v2">
                    <aside class="prf-summary-card">
                        <div class="prf-avatar-lg" aria-hidden="true">{{ $inicialesPrf }}</div>
                        <strong class="prf-name">{{ $usuario->nombre_completo }}</strong>
                        <span class="prf-role">{{ $rolEtiqueta }}</span>
                        <span class="prf-email">{{ $usuario->email }}</span>
                    </aside>

                    <div class="prf-forms-col">
                        <section class="prf-card">
                            <h2 class="prf-card-title">Datos personales</h2>

                            <form action="{{ route('perfil.update') }}" method="POST" class="prf-form">
                                @csrf
                                @method('PUT')
                                <div class="prf-form-grid">
                                    <div class="ped-field">
                                        <label class="ped-label" for="prf_nombre">Nombre completo</label>
                                        <input id="prf_nombre" type="text" name="nombre_completo" class="ped-select" value="{{ old('nombre_completo', $usuario->nombre_completo) }}" required>
                                    </div>
                                    <div class="ped-field">
                                        <label class="ped-label" for="prf_cedula">Cédula / RUC</label>
                                        <input id="prf_cedula" type="text" name="cedula_ruc" class="ped-select" value="{{ old('cedula_ruc', $usuario->cedula_ruc) }}" maxlength="13" required>
                                    </div>
                                    <div class="ped-field">
                                        <label class="ped-label" for="prf_tel">Teléfono</label>
                                        <input id="prf_tel" type="text" name="telefono" class="ped-select" value="{{ old('telefono', $usuario->telefono) }}" maxlength="15" required>
                                    </div>
                                    <div class="ped-field">
                                        <label class="ped-label" for="prf_dir">Dirección</label>
                                        <input id="prf_dir" type="text" name="direccion" class="ped-select" value="{{ old('direccion', $usuario->direccion) }}">
                                    </div>
                                    @if($usuario->rol === 'operario')
                                        <div class="ped-field prf-col-full">
                                            <label class="ped-label" for="prf_lic">Licencia de conducir</label>
                                            <input id="prf_lic" type="text" name="licencia_conducir" class="ped-select" value="{{ old('licencia_conducir', $usuario->licencia_conducir) }}">
                                        </div>
                                    @endif
                                </div>

                                <div class="prf-card-foot">
                                    <button type="submit" class="btn-ped-primary" style="width:auto; padding:0 22px;">Guardar datos</button>
                                </div>
                            </form>
                        </section>

                        <section class="prf-card">
                            <h2 class="prf-card-title">Cambiar contraseña</h2>

                            <form action="{{ route('perfil.password') }}" method="POST" class="prf-form">
                                @csrf
                                @method('PUT')
                                <div class="prf-form-grid">
                                    <div class="ped-field">
                                        <label class="ped-label" for="prf_pass_actual">Contraseña actual</label>
                                        <input id="prf_pass_actual" type="password" name="current_password" class="ped-select" autocomplete="current-password" required>
                                    </div>
                                    <div class="ped-field">
                                        <label class="ped-label" for="prf_pass_nueva">Nueva contraseña</label>
                                        <input id="prf_pass_nueva" type="password" name="password" class="ped-select" autocomplete="new-password" required>
                                    </div>
                                    <div class="ped-field prf-col-full">
                                        <label class="ped-label" for="prf_pass_conf">Confirmar contraseña</label>
                                        <input id="prf_pass_conf" type="password" name="password_confirmation" class="ped-select" autocomplete="new-password" required>
                                    </div>
                                </div>

                                <p class="prf-help-text">Mínimo 8 caracteres, con al menos un número y un símbolo.</p>

                                <div class="prf-card-foot">
                                    <button type="submit" class="btn-prf-outline">Actualizar contraseña</button>
                                </div>
                            </form>
                        </section>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
