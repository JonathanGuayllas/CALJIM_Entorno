<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CALJIM — Personal y Clientes</title>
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
                    <div class="dash-topbar-title">Personal y clientes</div>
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
                        <div class="dash-eyebrow">— CONTROL DE ACCESO Y EQUIPO (RBAC)</div>
                        <h1 class="dash-h1">Personal operativo y clientes</h1>
                        <p class="dash-sub">Registra nuevos operarios con tarifa y licencia, y administra el estado de cuentas activas.</p>
                    </div>
                </div>

                @if(session('status'))
                    <div class="auth-alert auth-alert-success">{{ session('status') }}</div>
                @endif
                @if(session('error'))
                    <div class="auth-alert auth-alert-error">{{ session('error') }}</div>
                @endif
                @if($errors->any())
                    <div class="auth-alert auth-alert-error">{{ $errors->first() }}</div>
                @endif

                <section class="inv-card">
                    <div class="inv-card-top">
                        <h2 class="inv-card-title">Registrar nuevo operario / conductor</h2>
                        <span class="inv-count">Cifrado Bcrypt</span>
                    </div>

                    <form action="{{ route('usuarios.operario.store') }}" method="POST" class="pedido-form-grid">
                        @csrf
                        <div class="auth-field">
                            <label class="auth-label">Nombre completo</label>
                            <input type="text" name="nombre_completo" class="mat-input" placeholder="Ej. Carlos Medina" required>
                        </div>
                        <div class="auth-field">
                            <label class="auth-label">Correo electrónico</label>
                            <input type="email" name="email" class="mat-input" placeholder="operario2@caljim.com" required>
                        </div>
                        <div class="auth-field">
                            <label class="auth-label">Cédula</label>
                            <input type="text" name="cedula_ruc" class="mat-input" placeholder="1900445566" required>
                        </div>
                        <div class="auth-field">
                            <label class="auth-label">Teléfono</label>
                            <input type="text" name="telefono" class="mat-input" placeholder="0998877665" required>
                        </div>
                        <div class="auth-field">
                            <label class="auth-label">Licencia de conducir</label>
                            <input type="text" name="licencia_conducir" class="mat-input" value="Tipo E - Profesional">
                        </div>
                        <div class="auth-field">
                            <label class="auth-label">Tarifa por hora ($)</label>
                            <input type="number" name="tarifa_hora" class="mat-input" value="8.50" min="1" step="0.25" required>
                        </div>
                        <div class="auth-field">
                            <label class="auth-label">Dirección</label>
                            <input type="text" name="direccion" class="mat-input" value="Paquisha, Zamora Chinchipe">
                        </div>
                        <div class="auth-field">
                            <label class="auth-label">Contraseña (mín. 8, número y símbolo)</label>
                            <input type="password" name="password" class="mat-input" placeholder="Ej. Caljim#2026" required>
                        </div>
                        <div class="pedido-col-full" style="display:flex; justify-content:flex-end;">
                            <button type="submit" class="btn-dash-primary">+ Registrar operario</button>
                        </div>
                    </form>
                </section>

                <section class="inv-card">
                    <div class="inv-card-top">
                        <h2 class="inv-card-title">Directorio de usuarios</h2>
                        <span class="inv-count">{{ $usuarios->count() }} cuentas</span>
                    </div>

                    <div class="inv-table-wrap">
                        <table class="inv-table">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Rol</th>
                                    <th>Correo / Teléfono</th>
                                    <th>Cédula / RUC</th>
                                    <th>Tarifa / Licencia</th>
                                    <th>Estado</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($usuarios as $u)
                                    <tr>
                                        <td><strong>{{ $u->nombre_completo }}</strong></td>
                                        <td><span class="inv-cat-pill">{{ ucfirst($u->rol) }}</span></td>
                                        <td>
                                            <div>{{ $u->email }}</div>
                                            <div style="font-size:11px; color:#64748b;">{{ $u->telefono }}</div>
                                        </td>
                                        <td>{{ $u->cedula_ruc }}</td>
                                        <td>
                                            @if($u->rol === 'operario')
                                                ${{ number_format((float) $u->tarifa_hora, 2) }}/h · {{ $u->licencia_conducir ?? '—' }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td>
                                            <span class="status-pill {{ $u->estado ? 'entregado' : 'cancelado' }}">
                                                {{ $u->estado ? 'Activo' : 'Inactivo' }}
                                            </span>
                                        </td>
                                        <td>
                                            @if($u->id !== $usuario->id)
                                                <form action="{{ route('usuarios.estado', $u) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn-row-edit">
                                                        {{ $u->estado ? 'Desactivar' : 'Activar' }}
                                                    </button>
                                                </form>
                                            @else
                                                <span style="font-size:11px; color:#64748b;">En sesión</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
