<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CALJIM — Personal y clientes</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}?v={{ filemtime(public_path('css/estilos.css')) }}">
</head>
<body>
    @php
        $abrirPanelInicial = $errors->any() && old('_origen') === 'nuevo_operario';
    @endphp
    <div class="dash-shell">
        @include('partials.sidebar')

        <div class="dash-main usr-page-v2">
            <main class="usr-content-v2">
                <header class="usr-header-v2">
                    <h1 class="usr-h1-v2">Personal y clientes</h1>
                    <button type="button" id="btnAbrirNuevoOp" class="btn-ped-primary" style="width:auto; padding:0 18px;" onclick="abrirPanelOperario()">
                        + Nuevo operario
                    </button>
                </header>

                @if(session('status'))
                    <div class="dash-alert-ok" style="margin-bottom:16px;">{{ session('status') }}</div>
                @endif
                @if(session('error'))
                    <div class="auth-alert auth-alert-error" style="margin-bottom:16px;">{{ session('error') }}</div>
                @endif
                @if($errors->any())
                    <div class="auth-alert auth-alert-error" style="margin-bottom:16px;">{{ $errors->first() }}</div>
                @endif

                <div id="usrLayout" class="usr-layout-v2 {{ $abrirPanelInicial ? 'has-panel' : '' }}">
                    <section class="usr-card-v2">
                        <div class="usr-toolbar-v2">
                            <nav class="fac-pills" aria-label="Filtrar usuarios por rol">
                                <a href="{{ route('usuarios.index', array_filter(['rol' => 'todos', 'buscar' => $buscar])) }}"
                                   class="fac-pill {{ $rolFiltro === 'todos' ? 'active' : '' }}">
                                    Todos ({{ $conteoTodos }})
                                </a>
                                <a href="{{ route('usuarios.index', array_filter(['rol' => 'operario', 'buscar' => $buscar])) }}"
                                   class="fac-pill {{ $rolFiltro === 'operario' ? 'active' : '' }}">
                                    Operarios ({{ $conteoOperarios }})
                                </a>
                                <a href="{{ route('usuarios.index', array_filter(['rol' => 'cliente', 'buscar' => $buscar])) }}"
                                   class="fac-pill {{ $rolFiltro === 'cliente' ? 'active' : '' }}">
                                    Clientes ({{ $conteoClientes }})
                                </a>
                                <a href="{{ route('usuarios.index', array_filter(['rol' => 'admin', 'buscar' => $buscar])) }}"
                                   class="fac-pill {{ $rolFiltro === 'admin' ? 'active' : '' }}">
                                    Admins ({{ $conteoAdmins }})
                                </a>
                            </nav>

                            <form method="GET" action="{{ route('usuarios.index') }}" class="fac-search-form">
                                @if($rolFiltro !== 'todos')
                                    <input type="hidden" name="rol" value="{{ $rolFiltro }}">
                                @endif
                                <input type="search" name="buscar" value="{{ $buscar }}" class="fac-search-input" placeholder="Nombre, correo o cédula">
                            </form>
                        </div>

                        <div class="usr-list">
                            @forelse($usuarios as $u)
                                @php
                                    $partes = preg_split('/\s+/', trim($u->nombre_completo));
                                    $ini = strtoupper(substr($partes[0] ?? 'U', 0, 1) . substr($partes[1] ?? '', 0, 1));
                                    $rolTexto = $u->rol === 'admin' ? 'Administrador' : ($u->rol === 'operario' ? 'Operario' : 'Cliente');
                                    $esRuc = strlen((string) $u->cedula_ruc) === 13;
                                    $detalleRol = $u->rol === 'operario'
                                        ? '$' . number_format((float) $u->tarifa_hora, 2, ',', '.') . '/h, ' . ($u->licencia_conducir ?? 'Sin licencia')
                                        : ($esRuc ? 'RUC ' . $u->cedula_ruc : ($u->telefono ?: $u->cedula_ruc));
                                @endphp
                                <article class="usr-row">
                                    <div class="usr-avatar" aria-hidden="true">{{ $ini }}</div>

                                    <div class="usr-info-col">
                                        <strong>{{ $u->nombre_completo }}</strong>
                                        <span>{{ $u->email }}</span>
                                    </div>

                                    <div class="usr-role-col">
                                        <strong>{{ $rolTexto }}</strong>
                                        <span>{{ $detalleRol }}</span>
                                    </div>

                                    <div class="usr-status-col">
                                        <span class="usr-dot-status {{ $u->estado ? 'activo' : 'inactivo' }}">
                                            {{ $u->estado ? 'Activo' : 'Inactivo' }}
                                        </span>
                                    </div>

                                    <div class="usr-actions">
                                        @if($u->id === $usuario->id)
                                            <span class="usr-self-label">Tu sesión</span>
                                        @else
                                            <button type="button" class="btn-usr-edit"
                                                    onclick="abrirModalEditarUsuario({{ json_encode([
                                                        'id' => $u->id,
                                                        'rol' => $u->rol,
                                                        'nombre' => $u->nombre_completo,
                                                        'email' => $u->email,
                                                        'cedula' => $u->cedula_ruc,
                                                        'telefono' => $u->telefono,
                                                        'direccion' => $u->direccion ?? '',
                                                        'licencia' => $u->licencia_conducir ?? '',
                                                        'tarifa' => $u->tarifa_hora ?? '8.50',
                                                        'url' => route('usuarios.update', $u),
                                                    ]) }})">
                                                Editar
                                            </button>
                                            <form action="{{ route('usuarios.estado', $u) }}" method="POST"
                                                  onsubmit="return confirm('{{ $u->estado ? '¿Seguro que deseas desactivar la cuenta de ' : '¿Deseas activar nuevamente la cuenta de ' }}{{ addslashes($u->nombre_completo) }}?');">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="{{ $u->estado ? 'btn-usr-danger' : 'btn-usr-activate' }}">
                                                    {{ $u->estado ? 'Desactivar' : 'Activar' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </article>
                            @empty
                                <div class="fac-empty-cell" style="text-align:center; padding:26px;">
                                    No se encontraron usuarios con ese filtro.
                                </div>
                            @endforelse
                        </div>
                    </section>

                    <aside id="panelNuevoOperario" class="usr-panel-v2" {{ $abrirPanelInicial ? '' : 'hidden' }}>
                        <div class="jor-panel-head">
                            <h2 class="fac-panel-title">Nuevo operario</h2>
                            <button type="button" class="usr-panel-close" onclick="cerrarPanelOperario()" aria-label="Cerrar panel">×</button>
                        </div>

                        <form action="{{ route('usuarios.operario.store') }}" method="POST" class="fac-panel-form">
                            @csrf
                            <input type="hidden" name="_origen" value="nuevo_operario">

                            <div class="ped-field">
                                <label class="ped-label" for="op_nombre">Nombre completo</label>
                                <input id="op_nombre" type="text" name="nombre_completo" class="ped-select" value="{{ old('nombre_completo') }}" placeholder="Ej. Carlos Medina" required>
                            </div>
                            <div class="ped-field">
                                <label class="ped-label" for="op_cedula">Cédula</label>
                                <input id="op_cedula" type="text" name="cedula_ruc" class="ped-select" value="{{ old('cedula_ruc') }}" maxlength="10" placeholder="10 dígitos" required>
                            </div>
                            <div class="ped-field">
                                <label class="ped-label" for="op_email">Correo</label>
                                <input id="op_email" type="email" name="email" class="ped-select" value="{{ old('email') }}" placeholder="operario2@caljim.com" required>
                            </div>
                            <div class="ped-field">
                                <label class="ped-label" for="op_tel">Teléfono</label>
                                <input id="op_tel" type="text" name="telefono" class="ped-select" value="{{ old('telefono') }}" maxlength="15" placeholder="09XXXXXXXX" required>
                            </div>
                            <div class="ped-field">
                                <label class="ped-label" for="op_lic">Licencia</label>
                                <input id="op_lic" type="text" name="licencia_conducir" class="ped-select" value="{{ old('licencia_conducir', 'Tipo E - Profesional') }}" placeholder="Ej. Tipo E">
                            </div>
                            <div class="ped-field">
                                <label class="ped-label" for="op_tarifa">Tarifa por hora ($)</label>
                                <input id="op_tarifa" type="number" name="tarifa_hora" class="ped-select" value="{{ old('tarifa_hora', '8.50') }}" min="1" step="0.25" required>
                            </div>
                            <div class="ped-field">
                                <label class="ped-label" for="op_dir">Dirección</label>
                                <input id="op_dir" type="text" name="direccion" class="ped-select" value="{{ old('direccion', 'Paquisha, Zamora Chinchipe') }}">
                            </div>

                            <p class="usr-panel-note">
                                Se generará una clave temporal y el operario deberá crear su propia contraseña al ingresar.
                            </p>

                            <button type="submit" class="btn-ped-primary">Registrar operario</button>
                        </form>
                    </aside>
                </div>
            </main>
        </div>
    </div>

    <dialog id="modalEditarUsuario" class="jor-review-dialog" aria-labelledby="usrEditTitle">
        <div class="flota-3d-dialog-head">
            <div>
                <h3 id="usrEditTitle" class="fac-panel-title">Editar usuario</h3>
                <p class="fac-cell-sub" style="margin-top:4px;">Actualiza los datos de contacto y perfil.</p>
            </div>
            <button type="button" class="auth-close-btn" onclick="document.getElementById('modalEditarUsuario').close()" aria-label="Cerrar">×</button>
        </div>

        <form id="formEditarUsuario" method="POST" class="fac-panel-form">
            @csrf
            @method('PUT')
            <div class="ped-field">
                <label class="ped-label" for="ed_nombre">Nombre completo</label>
                <input id="ed_nombre" type="text" name="nombre_completo" class="ped-select" required>
            </div>
            <div class="mat-form-grid" style="margin-top:0;">
                <div class="ped-field">
                    <label class="ped-label" for="ed_cedula">Cédula / RUC</label>
                    <input id="ed_cedula" type="text" name="cedula_ruc" class="ped-select" maxlength="13" required>
                </div>
                <div class="ped-field">
                    <label class="ped-label" for="ed_tel">Teléfono</label>
                    <input id="ed_tel" type="text" name="telefono" class="ped-select" maxlength="15" required>
                </div>
            </div>
            <div class="ped-field">
                <label class="ped-label" for="ed_email">Correo</label>
                <input id="ed_email" type="email" name="email" class="ped-select" required>
            </div>
            <div id="edOperarioFields" class="mat-form-grid" style="margin-top:0;" hidden>
                <div class="ped-field">
                    <label class="ped-label" for="ed_lic">Licencia</label>
                    <input id="ed_lic" type="text" name="licencia_conducir" class="ped-select">
                </div>
                <div class="ped-field">
                    <label class="ped-label" for="ed_tarifa">Tarifa / hora ($)</label>
                    <input id="ed_tarifa" type="number" name="tarifa_hora" class="ped-select" min="1" step="0.25">
                </div>
            </div>
            <div class="ped-field">
                <label class="ped-label" for="ed_dir">Dirección</label>
                <input id="ed_dir" type="text" name="direccion" class="ped-select">
            </div>
            <button type="submit" class="btn-ped-primary">Guardar cambios</button>
        </form>
    </dialog>

    <script>
        function abrirPanelOperario() {
            const layout = document.getElementById('usrLayout');
            const panel = document.getElementById('panelNuevoOperario');
            if (!layout || !panel) return;
            panel.hidden = false;
            layout.classList.add('has-panel');
            const input = document.getElementById('op_nombre');
            if (input) input.focus();
        }

        function cerrarPanelOperario() {
            const layout = document.getElementById('usrLayout');
            const panel = document.getElementById('panelNuevoOperario');
            if (!layout || !panel) return;
            panel.hidden = true;
            layout.classList.remove('has-panel');
        }

        function abrirModalEditarUsuario(u) {
            document.getElementById('formEditarUsuario').action = u.url;
            document.getElementById('ed_nombre').value = u.nombre || '';
            document.getElementById('ed_cedula').value = u.cedula || '';
            document.getElementById('ed_tel').value = u.telefono || '';
            document.getElementById('ed_email').value = u.email || '';
            document.getElementById('ed_dir').value = u.direccion || '';

            const opFields = document.getElementById('edOperarioFields');
            const edTarifa = document.getElementById('ed_tarifa');
            if (u.rol === 'operario') {
                opFields.hidden = false;
                document.getElementById('ed_lic').value = u.licencia || '';
                edTarifa.value = u.tarifa || '8.50';
                edTarifa.required = true;
            } else {
                opFields.hidden = true;
                edTarifa.required = false;
            }

            document.getElementById('modalEditarUsuario').showModal();
        }
    </script>
</body>
</html>
