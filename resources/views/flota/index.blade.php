<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CALJIM — Flota y Equipos</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}?v={{ filemtime(public_path('css/estilos.css')) }}">
    <script type="importmap">
    {
        "imports": {
            "three": "https://cdn.jsdelivr.net/npm/three@0.169.0/build/three.module.js",
            "three/addons/": "https://cdn.jsdelivr.net/npm/three@0.169.0/examples/jsm/"
        }
    }
    </script>
</head>
<body>
    <div class="dash-shell" data-node-id="78:1300">
        @include('partials.sidebar')

        <div class="dash-main flota-page-v2">
            <main class="dash-content flota-content-v2">
                <!-- ENCABEZADO -->
                <div class="flota-header-v2">
                    <h1 class="flota-h1-v2">Flota y equipos</h1>

                    <div class="flota-header-actions-v2">
                        <button type="button" class="btn-flota-outline" onclick="abrirModalMant(null)">
                            Reportar mantenimiento
                        </button>
                        @if($esAdmin)
                            <button type="button" class="btn-inv-add-v2" onclick="abrirModalNuevaMaq()">
                                + Nueva maquinaria
                            </button>
                        @endif
                    </div>
                </div>

                @if(session('exito'))
                    <div class="dash-alert-ok">{{ session('exito') }}</div>
                @endif
                @if($errors->any())
                    <div class="auth-alert-error" style="margin-top:0;">{{ $errors->first() }}</div>
                @endif

                <!-- BARRA DE FILTROS: TIPO + BUSCADOR + ESTADO -->
                <div class="flota-toolbar-v2">
                    <div class="flota-type-pills">
                        <a
                            href="{{ route('flota.index', ['tipo' => 'todos', 'buscar' => $buscar, 'estado' => $estadoFiltro]) }}"
                            class="flota-type-btn {{ $tipoFiltro === 'todos' ? 'active' : '' }}"
                        >
                            Todos ({{ $conteosTipo['todos'] }})
                        </a>
                        @foreach($conteosTipo as $clave => $cnt)
                            @if($clave !== 'todos')
                                <a
                                    href="{{ route('flota.index', ['tipo' => $clave, 'buscar' => $buscar, 'estado' => $estadoFiltro]) }}"
                                    class="flota-type-btn {{ $tipoFiltro === $clave ? 'active' : '' }}"
                                >
                                    {{ $tiposDisponibles[$clave] ?? ucfirst($clave) }} ({{ $cnt }})
                                </a>
                            @endif
                        @endforeach
                    </div>

                    <form action="{{ route('flota.index') }}" method="GET" class="flota-search-group">
                        <input type="hidden" name="tipo" value="{{ $tipoFiltro }}">
                        <input
                            type="text"
                            name="buscar"
                            value="{{ $buscar }}"
                            class="flota-search-input"
                            placeholder="Buscar por nombre o placa"
                        >
                        <select name="estado" class="flota-state-select" onchange="this.form.submit()" aria-label="Filtrar por estado">
                            <option value="">Cualquier estado</option>
                            <option value="disponible" {{ $estadoFiltro === 'disponible' ? 'selected' : '' }}>Disponible</option>
                            <option value="alquilado" {{ $estadoFiltro === 'alquilado' ? 'selected' : '' }}>Alquilado</option>
                            <option value="en_ruta" {{ $estadoFiltro === 'en_ruta' ? 'selected' : '' }}>En ruta</option>
                            <option value="en_mantenimiento" {{ $estadoFiltro === 'en_mantenimiento' ? 'selected' : '' }}>En mantenimiento</option>
                        </select>
                    </form>
                </div>

                <!-- GRID DE TARJETAS DE MAQUINARIA (3 COLUMNAS) -->
                <div class="flota-grid-v2">
                    @forelse($maquinarias as $maq)
                        @php
                            $actual = (float) $maq->horometro_actual;
                            $prox = max(1, (float) $maq->proximo_mantenimiento_hrs);
                            $fuel = min(100, max(0, (int) ($maq->nivel_combustible ?? 80)));
                            $fuelCls = $fuel >= 60 ? 'ok' : ($fuel >= 30 ? 'mid' : 'low');

                            $estadoMantMaq = $mantPorMaquina[$maq->id] ?? null;
                            if ($estadoMantMaq === 'atrasado') {
                                $dotLbl = 'Mantenimiento atrasado';
                                $dotCls = 'err';
                            } elseif ($estadoMantMaq === 'pendiente') {
                                $dotLbl = 'Mantenimiento pendiente';
                                $dotCls = 'warn';
                            } elseif ($maq->estado === 'en_mantenimiento') {
                                $dotLbl = 'En mantenimiento';
                                $dotCls = 'err';
                            } elseif ($maq->estado === 'en_ruta') {
                                $dotLbl = 'En ruta';
                                $dotCls = 'info';
                            } elseif ($maq->estado === 'alquilado') {
                                $dotLbl = 'Alquilado';
                                $dotCls = 'info';
                            } elseif ($fuel < 30) {
                                $dotLbl = 'Disponible, combustible bajo';
                                $dotCls = 'warn';
                            } else {
                                $dotLbl = 'Disponible';
                                $dotCls = 'ok';
                            }
                        @endphp
                        <article class="flota-card-v2">
                            <!-- MINIATURA 3D INTERACTIVA THREE.JS (150px de alto) -->
                            <div
                                class="flota-model-box"
                                data-model-3d="{{ $maq->tipo }}"
                                role="img"
                                aria-label="Modelo 3D interactivo de {{ $maq->nombre }}"
                            >
                                @if($maq->tipo === 'volqueta')
                                    <svg viewBox="0 0 220 120" class="flota-model-svg" aria-hidden="true">
                                        <ellipse cx="110" cy="102" rx="76" ry="8" fill="#cbd5e1" opacity="0.65"/>
                                        <polygon points="88,42 184,32 174,78 88,78" fill="#f59e0b" stroke="#d97706" stroke-width="2"/>
                                        <line x1="112" y1="40" x2="108" y2="78" stroke="#d97706" stroke-width="2"/>
                                        <line x1="138" y1="37" x2="134" y2="78" stroke="#d97706" stroke-width="2"/>
                                        <line x1="164" y1="34" x2="158" y2="78" stroke="#d97706" stroke-width="2"/>
                                        <path d="M40 78 L45 48 Q47 42 54 42 L84 42 L84 78 Z" fill="#2563eb"/>
                                        <polygon points="49,47 72,47 72,62 46,62" fill="#dbeafe"/>
                                        <rect x="38" y="76" width="144" height="9" rx="3" fill="#0f172a"/>
                                        <circle cx="62" cy="89" r="13" fill="#1e293b"/><circle cx="62" cy="89" r="5" fill="#e2e8f0"/>
                                        <circle cx="128" cy="89" r="13" fill="#1e293b"/><circle cx="128" cy="89" r="5" fill="#e2e8f0"/>
                                        <circle cx="158" cy="89" r="13" fill="#1e293b"/><circle cx="158" cy="89" r="5" fill="#e2e8f0"/>
                                    </svg>
                                @elseif($maq->tipo === 'retroexcavadora')
                                    <svg viewBox="0 0 220 120" class="flota-model-svg" aria-hidden="true">
                                        <ellipse cx="110" cy="102" rx="76" ry="8" fill="#cbd5e1" opacity="0.65"/>
                                        <polygon points="88,70 60,26 42,58 34,54 56,14 96,64" fill="#f59e0b"/>
                                        <polygon points="36,56 26,64 38,76 46,68" fill="#334155"/>
                                        <polygon points="136,72 178,52 184,60 142,80" fill="#f59e0b"/>
                                        <polygon points="178,52 194,46 196,62 180,62" fill="#334155"/>
                                        <rect x="82" y="64" width="60" height="16" rx="4" fill="#f59e0b"/>
                                        <rect x="108" y="34" width="32" height="32" rx="4" fill="#475569"/>
                                        <rect x="114" y="40" width="20" height="18" rx="2" fill="#e2e8f0"/>
                                        <rect x="76" y="79" width="72" height="18" rx="9" fill="#0f172a"/>
                                        <circle cx="92" cy="88" r="5" fill="#475569"/><circle cx="112" cy="88" r="5" fill="#475569"/><circle cx="132" cy="88" r="5" fill="#475569"/>
                                    </svg>
                                @else
                                    <svg viewBox="0 0 220 120" class="flota-model-svg" aria-hidden="true">
                                        <ellipse cx="110" cy="102" rx="72" ry="8" fill="#cbd5e1" opacity="0.65"/>
                                        <polygon points="94,70 66,22 44,58 36,54 62,12 102,64" fill="#f59e0b"/>
                                        <polygon points="36,54 24,66 36,78 46,68" fill="#334155"/>
                                        <rect x="82" y="62" width="68" height="18" rx="4" fill="#f59e0b"/>
                                        <rect x="110" y="34" width="34" height="30" rx="4" fill="#475569"/>
                                        <rect x="116" y="40" width="22" height="17" rx="2" fill="#e2e8f0"/>
                                        <rect x="74" y="79" width="84" height="18" rx="9" fill="#0f172a"/>
                                        <circle cx="92" cy="88" r="5" fill="#475569"/><circle cx="116" cy="88" r="5" fill="#475569"/><circle cx="140" cy="88" r="5" fill="#475569"/>
                                    </svg>
                                @endif
                                <button
                                    type="button"
                                    class="flota-3d-badge"
                                    onclick='abrirVisor3D(@json($maq->tipo), @json($maq->nombre))'
                                    aria-label="Ampliar modelo 3D de {{ $maq->nombre }}"
                                >
                                    3D
                                </button>
                            </div>

                            <div class="flota-card-body-v2">
                                <span class="flota-dot-status {{ $dotCls }}">● {{ $dotLbl }}</span>
                                <div class="flota-name-v2">{{ $maq->nombre }}</div>
                                <div class="flota-meta-v2">{{ $maq->codigo_placa }}, ${{ number_format((float) $maq->tarifa_hora_alquiler, 2, ',', '.') }}/h</div>

                                <div class="flota-horo-line">
                                    Horómetro: <strong>{{ number_format($actual, 0, ',', '.') }} / {{ number_format($prox, 0, ',', '.') }} h</strong>
                                </div>

                                <div class="flota-fuel-v2">
                                    <div class="flota-fuel-head-v2">
                                        <span>Combustible</span>
                                        <strong>{{ $fuel }} %</strong>
                                    </div>
                                    <div class="flota-fuel-track-v2">
                                        <div class="flota-fuel-fill-v2 {{ $fuelCls }}" style="width: {{ $fuel }}%;"></div>
                                    </div>
                                </div>

                                <div class="flota-actions-v2">
                                    @if($esAdmin)
                                        <button type="button" class="btn-inv-card-edit" onclick='abrirModalEstado(@json($maq))'>
                                            Actualizar estado
                                        </button>
                                    @endif
                                    <button type="button" class="btn-inv-card-edit" onclick="abrirModalMant({{ $maq->id }})">
                                        Reportar falla
                                    </button>
                                </div>
                            </div>
                        </article>
                    @empty
                        <div class="inv-empty-v2">
                            No se encontraron maquinarias con esos filtros.
                        </div>
                    @endforelse
                </div>

                <!-- FRANJA INFERIOR: MANTENIMIENTO PRIORITARIO -->
                @if($mantDestacado)
                    @php
                        $esAtrasado = $mantDestacado->estado_visual === 'atrasado';
                    @endphp
                    <section class="flota-mant-banner {{ $esAtrasado ? 'atrasado' : 'pendiente' }}">
                        <div class="flota-mant-info">
                            <div class="flota-mant-title-row">
                                <span class="flota-mant-pill {{ $mantDestacado->estado_visual }}">
                                    ● {{ $esAtrasado ? 'Atrasado' : 'Pendiente' }}
                                </span>
                                <strong>
                                    {{ ucfirst($mantDestacado->tipo) }} {{ $esAtrasado ? 'atrasado' : 'pendiente' }}:
                                    {{ $mantDestacado->maquinaria?->nombre ?? 'Equipo' }}
                                </strong>
                            </div>
                            <div class="flota-mant-sub">
                                {{ $mantDestacado->fecha_programada?->format('d/m') }}.
                                {{ $mantDestacado->descripcion_trabajo }}
                                ${{ number_format((float) $mantDestacado->costo_total, 2, ',', '.') }}
                            </div>
                        </div>

                        <div class="flota-mant-actions">
                            <button type="button" class="flota-link-reportes" onclick="toggleReportes()">
                                Ver todos los reportes ({{ $mantenimientos->count() }})
                            </button>
                            @if($esAdmin)
                                <form action="{{ route('flota.mantenimiento.completar', $mantDestacado) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-inv-add-v2" style="height:38px; padding:0 16px;">
                                        Completar
                                    </button>
                                </form>
                            @endif
                        </div>
                    </section>
                @else
                    <section class="flota-mant-banner realizado">
                        <div class="flota-mant-info">
                            <div class="flota-mant-title-row">
                                <span class="flota-mant-pill realizado">● Realizado</span>
                                <strong>Sin mantenimientos pendientes en la flota.</strong>
                            </div>
                            <div class="flota-mant-sub">Todos los reportes registrados están completados.</div>
                        </div>
                        <button type="button" class="flota-link-reportes" onclick="toggleReportes()">
                            Ver todos los reportes ({{ $mantenimientos->count() }})
                        </button>
                    </section>
                @endif

                <!-- SECCIÓN DESPLEGABLE: TODOS LOS REPORTES CON INDICADORES -->
                <section id="seccionReportes" class="inv-card hidden" style="margin-top:16px;">
                    <div class="inv-card-top" style="flex-wrap:wrap; gap:10px;">
                        <h2 class="inv-card-title">Todos los reportes de mantenimiento</h2>
                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                            <span class="flota-mant-pill atrasado">● {{ $conteoMant['atrasado'] }} Atrasados</span>
                            <span class="flota-mant-pill pendiente">● {{ $conteoMant['pendiente'] }} Pendientes</span>
                            <span class="flota-mant-pill realizado">● {{ $conteoMant['realizado'] }} Realizados</span>
                        </div>
                    </div>

                    <div class="inv-table-wrap">
                        <table class="inv-table">
                            <thead>
                                <tr>
                                    <th>Equipo</th>
                                    <th>Tipo</th>
                                    <th>Programado</th>
                                    <th>Descripción / repuestos</th>
                                    <th>Costo total</th>
                                    <th>Estado</th>
                                    @if($esAdmin)
                                        <th>Acción</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($mantenimientos as $mant)
                                    <tr>
                                        <td>
                                            <strong>{{ $mant->maquinaria?->nombre ?? 'Equipo' }}</strong>
                                            <div style="font-size:10px; color:#64748b;">
                                                Horómetro: {{ number_format((float) $mant->horometro_registro, 0, ',', '.') }} h
                                            </div>
                                        </td>
                                        <td><span class="inv-cat-pill">{{ ucfirst($mant->tipo) }}</span></td>
                                        <td>
                                            {{ $mant->fecha_programada?->format('d/m/Y') }}
                                            @if($mant->fecha_realizada)
                                                <div style="font-size:10px; color:#059669;">Realizado: {{ $mant->fecha_realizada->format('d/m/Y') }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            <div>{{ $mant->descripcion_trabajo }}</div>
                                            @if($mant->repuestos_utilizados)
                                                <div style="font-size:10px; color:#64748b;">Repuestos: {{ $mant->repuestos_utilizados }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            <strong>${{ number_format((float) $mant->costo_total, 2, ',', '.') }}</strong>
                                        </td>
                                        <td>
                                            @if($mant->estado_visual === 'atrasado')
                                                <span class="flota-mant-pill atrasado">● Atrasado</span>
                                            @elseif($mant->estado_visual === 'pendiente')
                                                <span class="flota-mant-pill pendiente">● Pendiente</span>
                                            @else
                                                <span class="flota-mant-pill realizado">● Realizado</span>
                                            @endif
                                        </td>
                                        @if($esAdmin)
                                            <td>
                                                @if($mant->estado !== 'completado')
                                                    <form action="{{ route('flota.mantenimiento.completar', $mant) }}" method="POST">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="btn-row-edit">Completar</button>
                                                    </form>
                                                @else
                                                    <span style="font-size:11px; color:#64748b;">Cerrado</span>
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="{{ $esAdmin ? 7 : 6 }}" style="text-align:center; padding:24px; color:#64748b;">
                                            No hay reportes de mantenimiento registrados.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <!-- MODAL REPORTAR MANTENIMIENTO / FALLA -->
    <div id="modalMantBackdrop" class="auth-modal-backdrop hidden">
        <div class="mat-modal-card">
            <div class="auth-header">
                <div>
                    <h2 class="mat-modal-title">Reportar mantenimiento</h2>
                    <p class="mat-modal-sub">Registra un mantenimiento preventivo o una falla correctiva en campo.</p>
                </div>
                <button type="button" class="auth-close-btn" onclick="cerrarModal('modalMantBackdrop')">×</button>
            </div>

            <form action="{{ route('flota.mantenimiento.store') }}" method="POST">
                @csrf
                <div class="mat-form-grid">
                    <div class="auth-field">
                        <label for="mant_maq" class="auth-label">Maquinaria</label>
                        <select id="mant_maq" name="maquinaria_id" class="mat-input" required>
                            @foreach($todasMaquinarias as $m)
                                <option value="{{ $m->id }}">{{ $m->nombre }} ({{ $m->codigo_placa }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="auth-field">
                        <label for="mant_tipo" class="auth-label">Tipo</label>
                        <select id="mant_tipo" name="tipo" class="mat-input" required>
                            <option value="preventivo">Preventivo</option>
                            <option value="correctivo">Correctivo (falla)</option>
                        </select>
                    </div>

                    <div class="auth-field">
                        <label for="mant_fecha" class="auth-label">Fecha programada</label>
                        <input type="date" id="mant_fecha" name="fecha_programada" class="mat-input" value="{{ date('Y-m-d') }}" required>
                    </div>

                    <div class="auth-field">
                        <label for="mant_costo" class="auth-label">Costo total c/IVA ($)</label>
                        <input type="number" id="mant_costo" name="costo_total" class="mat-input" value="0" min="0" step="0.01">
                    </div>

                    <div class="auth-field pedido-col-full">
                        <label for="mant_desc" class="auth-label">Descripción del trabajo o falla</label>
                        <input type="text" id="mant_desc" name="descripcion_trabajo" class="mat-input" placeholder="Ej. Cambio de manguera hidráulica" required>
                    </div>

                    <div class="auth-field pedido-col-full">
                        <label for="mant_rep" class="auth-label">Repuestos utilizados (opcional)</label>
                        <input type="text" id="mant_rep" name="repuestos_utilizados" class="mat-input" placeholder="Ej. Manguera 1/2 pulgada, aceite hidráulico">
                    </div>
                </div>

                <button type="submit" class="auth-submit-btn" style="height:48px; margin-top:18px;">
                    Guardar reporte
                </button>
            </form>
        </div>
    </div>

    @if($esAdmin)
        <!-- MODAL ACTUALIZAR ESTADO, HORÓMETRO Y COMBUSTIBLE -->
        <div id="modalEstadoBackdrop" class="auth-modal-backdrop hidden">
            <div class="mat-modal-card">
                <div class="auth-header">
                    <div>
                        <h2 class="mat-modal-title" id="estModalTitle">Actualizar maquinaria</h2>
                        <p class="mat-modal-sub">Modifica el estado operativo, horómetro y nivel de combustible.</p>
                    </div>
                    <button type="button" class="auth-close-btn" onclick="cerrarModal('modalEstadoBackdrop')">×</button>
                </div>

                <form id="formEstadoMaq" action="" method="POST">
                    @csrf
                    @method('PATCH')
                    <div class="mat-form-grid">
                        <div class="auth-field pedido-col-full">
                            <label for="est_estado" class="auth-label">Estado operativo</label>
                            <select id="est_estado" name="estado" class="mat-input" required>
                                <option value="disponible">Disponible</option>
                                <option value="alquilado">Alquilado</option>
                                <option value="en_ruta">En ruta</option>
                                <option value="en_mantenimiento">En mantenimiento</option>
                            </select>
                        </div>
                        <div class="auth-field">
                            <label for="est_horo" class="auth-label">Horómetro actual (h)</label>
                            <input type="number" id="est_horo" name="horometro_actual" class="mat-input" min="0" step="0.5" required>
                        </div>
                        <div class="auth-field">
                            <label for="est_prox" class="auth-label">Próximo mantenimiento (h)</label>
                            <input type="number" id="est_prox" name="proximo_mantenimiento_hrs" class="mat-input" min="1" step="1" required>
                        </div>
                        <div class="auth-field pedido-col-full">
                            <label for="est_fuel" class="auth-label">Nivel de combustible (%)</label>
                            <input type="number" id="est_fuel" name="nivel_combustible" class="mat-input" min="0" max="100" step="1" required>
                        </div>
                    </div>

                    <button type="submit" class="auth-submit-btn" style="height:48px; margin-top:18px;">
                        Guardar cambios
                    </button>
                </form>
            </div>
        </div>

        <!-- MODAL NUEVA MAQUINARIA -->
        <div id="modalNuevaMaqBackdrop" class="auth-modal-backdrop hidden">
            <div class="mat-modal-card">
                <div class="auth-header">
                    <div>
                        <h2 class="mat-modal-title">Nueva maquinaria</h2>
                        <p class="mat-modal-sub">Registra un nuevo vehículo o equipo pesado en la flota.</p>
                    </div>
                    <button type="button" class="auth-close-btn" onclick="cerrarModal('modalNuevaMaqBackdrop')">×</button>
                </div>

                <form action="{{ route('flota.store') }}" method="POST">
                    @csrf
                    <div class="mat-form-grid">
                        <div class="auth-field">
                            <label class="auth-label">Código / Placa</label>
                            <input type="text" name="codigo_placa" class="mat-input" placeholder="Ej. MAQ-0301" required>
                        </div>
                        <div class="auth-field">
                            <label class="auth-label">Nombre del equipo</label>
                            <input type="text" name="nombre" class="mat-input" placeholder="Ej. Cargadora Frontal CAT" required>
                        </div>
                        <div class="auth-field">
                            <label class="auth-label">Tipo</label>
                            <select name="tipo" class="mat-input" required>
                                <option value="volqueta">Volqueta</option>
                                <option value="retroexcavadora">Retroexcavadora</option>
                                <option value="excavadora">Excavadora</option>
                                <option value="cargadora">Cargadora</option>
                                <option value="rodillo">Rodillo</option>
                            </select>
                        </div>
                        <div class="auth-field">
                            <label class="auth-label">Marca / Modelo</label>
                            <input type="text" name="marca_modelo" class="mat-input" placeholder="Ej. Caterpillar 950H">
                        </div>
                        <div class="auth-field">
                            <label class="auth-label">Tarifa alquiler ($ / h)</label>
                            <input type="number" name="tarifa_hora_alquiler" class="mat-input" value="35" min="0" step="0.5" required>
                        </div>
                        <div class="auth-field">
                            <label class="auth-label">Horómetro actual (h)</label>
                            <input type="number" name="horometro_actual" class="mat-input" value="0" min="0" step="1" required>
                        </div>
                        <div class="auth-field">
                            <label class="auth-label">Próximo mantenimiento (h)</label>
                            <input type="number" name="proximo_mantenimiento_hrs" class="mat-input" value="250" min="1" step="1" required>
                        </div>
                        <div class="auth-field">
                            <label class="auth-label">Nivel de combustible (%)</label>
                            <input type="number" name="nivel_combustible" class="mat-input" value="80" min="0" max="100" step="1" required>
                        </div>
                    </div>

                    <button type="submit" class="auth-submit-btn" style="height:48px; margin-top:18px;">
                        Guardar maquinaria
                    </button>
                </form>
            </div>
        </div>
    @endif

    <script>
        function cerrarModal(id) {
            document.getElementById(id).classList.add('hidden');
        }

        function abrirModalMant(maqId) {
            if (maqId) {
                document.getElementById('mant_maq').value = maqId;
            }
            document.getElementById('modalMantBackdrop').classList.remove('hidden');
        }

        function abrirModalNuevaMaq() {
            document.getElementById('modalNuevaMaqBackdrop').classList.remove('hidden');
        }

        function abrirModalEstado(maq) {
            document.getElementById('estModalTitle').textContent = 'Actualizar: ' + maq.nombre;
            document.getElementById('formEstadoMaq').action = "{{ url('/flota') }}/" + maq.id;
            document.getElementById('est_estado').value = maq.estado;
            document.getElementById('est_horo').value = maq.horometro_actual;
            document.getElementById('est_prox').value = maq.proximo_mantenimiento_hrs;
            document.getElementById('est_fuel').value = maq.nivel_combustible ?? 80;
            document.getElementById('modalEstadoBackdrop').classList.remove('hidden');
        }

        function toggleReportes() {
            const sec = document.getElementById('seccionReportes');
            sec.classList.toggle('hidden');
            if (!sec.classList.contains('hidden')) {
                sec.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }
    </script>
    <dialog id="modalVisor3d" class="flota-3d-dialog" aria-labelledby="visor3dTitle">
        <div class="flota-3d-dialog-head">
            <div>
                <h2 id="visor3dTitle" class="mat-modal-title">Modelo 3D</h2>
                <p class="mat-modal-sub">Arrastra para girar 360° · Rueda del ratón para acercar o alejar.</p>
            </div>
            <button type="button" class="auth-close-btn" onclick="document.getElementById('modalVisor3d').close()" aria-label="Cerrar visor 3D">×</button>
        </div>
        <div id="visor3dCanvasWrap" class="flota-3d-canvas-wrap"></div>
        <div class="flota-3d-dialog-foot">
            <button type="button" id="btnVisorReset" class="btn-flota-outline" style="height:38px; padding:0 16px;">
                Restablecer vista
            </button>
            <button type="button" class="btn-inv-add-v2" style="height:38px; padding:0 18px;" onclick="document.getElementById('modalVisor3d').close()">
                Cerrar
            </button>
        </div>
    </dialog>

    <script type="module" src="{{ asset('js/flota-3d.js') }}?v={{ filemtime(public_path('js/flota-3d.js')) }}"></script>
</body>
</html>
