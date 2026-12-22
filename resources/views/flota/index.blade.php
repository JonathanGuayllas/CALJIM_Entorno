<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CALJIM — Flota y Mantenimiento</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}?v={{ filemtime(public_path('css/estilos.css')) }}">
</head>

<body>
    <div class="dash-shell" data-node-id="78:1300">
        @include('partials.sidebar')

        <div class="dash-main">
            <header class="dash-topbar">
                <div>
                    <div class="dash-topbar-title">Flota y equipos</div>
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
                        <div class="dash-eyebrow">— MANTENIMIENTO Y DISPONIBILIDAD (RF-06 / RF-07)</div>
                        <h1 class="dash-h1">Flota y equipos</h1>
                        <p class="dash-sub">Control de disponibilidad, horómetro y mantenimientos preventivos o
                            correctivos.</p>
                    </div>

                    <div class="dash-header-actions">
                        <button type="button" class="btn-geo-outline" onclick="abrirModalMant()">
                            + Reportar mantenimiento / falla
                        </button>
                        @if($esAdmin)
                            <button type="button" class="btn-dash-primary" onclick="abrirModalNuevaMaq()">
                                + Nueva maquinaria
                            </button>
                        @endif
                    </div>
                </div>

                @if(session('exito'))
                    <div class="dash-alert-ok">{{ session('exito') }}</div>
                @endif

                @if($errors->any())
                    <div class="auth-alert-error" style="margin-top:0;">
                        {{ $errors->first() }}
                    </div>
                @endif

                @php
                    $estadosMaq = [
                        'disponible' => ['Disponible', 'ok'],
                        'alquilado' => ['Alquilado', 'info'],
                        'en_ruta' => ['En ruta', 'purple'],
                        'en_mantenimiento' => ['En mantenimiento', 'low'],
                    ];
                @endphp

                <!-- TARJETAS DE MAQUINARIA -->
                <div class="flota-grid">
                    @foreach($maquinarias as $maq)
                        @php
                            [$estLbl, $estCls] = $estadosMaq[$maq->estado] ?? ['Disponible', 'ok'];
                            $actual = (float) $maq->horometro_actual;
                            $prox = max(1, (float) $maq->proximo_mantenimiento_hrs);
                            $restante = $prox - $actual;
                            $pct = min(100, max(5, round(($actual / $prox) * 100)));
                            $enAlerta = $restante <= 50;
                            $fuel = min(100, max(0, (int) ($maq->nivel_combustible ?? 80)));
                            $fuelCls = $fuel >= 60 ? 'ok' : ($fuel >= 30 ? 'mid' : 'low');
                            $fuelLbl = $fuel >= 60 ? 'Óptimo' : ($fuel >= 30 ? 'Medio' : 'Bajo');
                        @endphp
                        <article class="flota-card">
                            <div class="flota-card-top">
                                <span class="inv-badge {{ $estCls }}">● {{ $estLbl }}</span>
                                <span class="flota-placa">{{ $maq->codigo_placa }}</span>
                            </div>

                            <div>
                                <div class="flota-title">{{ $maq->nombre }}</div>
                                <div class="flota-sub">
                                    {{ ucfirst($maq->tipo) }}
                                    @if($maq->marca_modelo) · {{ $maq->marca_modelo }} @endif
                                    · ${{ number_format($maq->tarifa_hora_alquiler, 2) }}/h
                                </div>
                            </div>

                            <div class="horometro-wrap">
                                <div class="horometro-head">
                                    <span>Horómetro: <strong>{{ number_format($actual, 0) }} h</strong></span>
                                    <span>Próx. mant.: <strong>{{ number_format($prox, 0) }} h</strong></span>
                                </div>
                                <div class="horometro-bar">
                                    <div class="horometro-fill {{ $enAlerta ? 'alerta' : '' }}" style="width: {{ $pct }}%;">
                                    </div>
                                </div>
                                @if($enAlerta)
                                    <div style="font-size:10px; color:#b45309; font-weight:600;">
                                        ⚠ Alerta preventiva: faltan {{ max(0, number_format($restante, 0)) }} h para
                                        mantenimiento.
                                    </div>
                                @endif
                            </div>

                            <div class="fuel-wrap">
                                <div class="fuel-head">
                                    <span>Combustible</span>
                                    <span class="fuel-pct {{ $fuelCls }}">{{ $fuel }}% · {{ $fuelLbl }}</span>
                                </div>
                                <div class="fuel-bar-track" title="Nivel de combustible: {{ $fuel }}%">
                                    <div class="fuel-bar-fill {{ $fuelCls }}" style="width: {{ $fuel }}%;"></div>
                                </div>
                                <div class="fuel-scale">
                                    <span>E</span>
                                    <span>1/2</span>
                                    <span>F</span>
                                </div>
                            </div>

                            <div class="flota-actions">
                                @if($esAdmin)
                                    <button type="button" class="btn-inv-edit" onclick='abrirModalEstado(@json($maq))'>
                                        Actualizar estado
                                    </button>
                                @endif
                                <button type="button" class="btn-inv-edit" onclick="abrirModalMant({{ $maq->id }})">
                                    Reportar falla
                                </button>
                            </div>
                        </article>
                    @endforeach
                </div>

                <!-- TABLA DE REPORTES DE MANTENIMIENTO (RF-07) -->
                <section class="inv-card">
                    <div class="inv-card-top">
                        <h2 class="inv-card-title">Reportes de mantenimiento (Preventivo y Correctivo)</h2>
                        <span class="inv-count">{{ $mantenimientos->count() }}
                            {{ $mantenimientos->count() === 1 ? 'reporte' : 'reportes' }}</span>
                    </div>

                    <div class="inv-table-wrap">
                        <table class="inv-table">
                            <thead>
                                <tr>
                                    <th>Equipo</th>
                                    <th>Tipo</th>
                                    <th>Fecha prog.</th>
                                    <th>Trabajo / Repuestos</th>
                                    <th>Costo</th>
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
                                            <strong>{{ $mant->maquinaria?->nombre }}</strong>
                                            <div style="font-size:10px; color:#7b8799;">
                                                Horómetro: {{ number_format($mant->horometro_registro, 0) }} h
                                            </div>
                                        </td>
                                        <td>
                                            <span class="inv-badge {{ $mant->tipo === 'correctivo' ? 'out' : 'info' }}">
                                                {{ ucfirst($mant->tipo) }}
                                            </span>
                                        </td>
                                        <td>
                                            {{ $mant->fecha_programada?->format('d/m/Y') }}
                                            @if($mant->fecha_realizada)
                                                <div style="font-size:10px; color:#059669;">Realizado:
                                                    {{ $mant->fecha_realizada->format('d/m/Y') }}</div>
                                            @endif
                                        </td>
                                        <td>
                                            <div>{{ $mant->descripcion_trabajo }}</div>
                                            @if($mant->repuestos_utilizados)
                                                <div style="font-size:10px; color:#64748b;">Repuestos:
                                                    {{ $mant->repuestos_utilizados }}</div>
                                            @endif
                                        </td>
                                        <td><strong>${{ number_format($mant->costo_total, 2) }}</strong></td>
                                        <td>
                                            @if($mant->estado === 'completado')
                                                <span class="inv-badge ok">● Completado</span>
                                            @elseif($mant->estado === 'en_proceso')
                                                <span class="inv-badge low">● En proceso</span>
                                            @else
                                                <span class="inv-badge info">● Pendiente</span>
                                            @endif
                                        </td>
                                        @if($esAdmin)
                                            <td>
                                                @if($mant->estado !== 'completado')
                                                    <form action="{{ route('flota.mantenimiento.completar', $mant) }}"
                                                        method="POST">
                                                        @csrf
                                                        @method('PATCH')
                                                        <button type="submit" class="btn-inv-edit">Completar</button>
                                                    </form>
                                                @else
                                                    <span style="font-size:11px; color:#94a3b8;">Cerrado</span>
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" style="text-align:center; color:#7b8799; padding:24px;">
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
                    <h2 class="mat-modal-title">Reportar mantenimiento o falla</h2>
                    <p class="mat-modal-sub">Registra intervenciones preventivas o correctivas en la tabla
                        mantenimientos.</p>
                </div>
                <button type="button" class="auth-close-btn" onclick="cerrarModal('modalMantBackdrop')">×</button>
            </div>

            <form action="{{ route('flota.mantenimiento.store') }}" method="POST">
                @csrf
                <div class="mat-form-grid">
                    <div class="auth-field">
                        <label for="mant_maq" class="auth-label">Maquinaria</label>
                        <select id="mant_maq" name="maquinaria_id" class="mat-input" required>
                            @foreach($maquinarias as $maq)
                                <option value="{{ $maq->id }}">{{ $maq->nombre }} ({{ $maq->codigo_placa }})</option>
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
                        <input type="date" id="mant_fecha" name="fecha_programada" class="mat-input"
                            value="{{ date('Y-m-d') }}" required>
                    </div>

                    <div class="auth-field">
                        <label for="mant_costo" class="auth-label">Costo estimado ($)</label>
                        <input type="number" id="mant_costo" name="costo_total" class="mat-input" value="0" min="0"
                            step="0.01">
                    </div>

                    <div class="auth-field pedido-col-full">
                        <label for="mant_desc" class="auth-label">Descripción del trabajo o falla</label>
                        <input type="text" id="mant_desc" name="descripcion_trabajo" class="mat-input"
                            placeholder="Ej. Cambio de manguera hidráulica" required>
                    </div>

                    <div class="auth-field pedido-col-full">
                        <label for="mant_rep" class="auth-label">Repuestos utilizados (opcional)</label>
                        <input type="text" id="mant_rep" name="repuestos_utilizados" class="mat-input"
                            placeholder="Ej. Manguera 1/2 pulgada, aceite hidráulico">
                    </div>
                </div>

                <button type="submit" class="auth-submit-btn" style="height:48px; margin-top:18px;">
                    Guardar reporte
                </button>
            </form>
        </div>
    </div>

    @if($esAdmin)
        <!-- MODAL ACTUALIZAR ESTADO Y HORÓMETRO -->
        <div id="modalEstadoBackdrop" class="auth-modal-backdrop hidden">
            <div class="mat-modal-card">
                <div class="auth-header">
                    <div>
                        <h2 class="mat-modal-title" id="estModalTitle">Actualizar estado</h2>
                        <p class="mat-modal-sub">Modifica disponibilidad y lectura de horómetro.</p>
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
                            <input type="number" id="est_horo" name="horometro_actual" class="mat-input" min="0" step="0.5"
                                required>
                        </div>
                        <div class="auth-field">
                            <label for="est_prox" class="auth-label">Próximo mantenimiento (h)</label>
                            <input type="number" id="est_prox" name="proximo_mantenimiento_hrs" class="mat-input" min="1"
                                step="1" required>
                        </div>
                        <div class="auth-field pedido-col-full">
                            <label for="est_fuel" class="auth-label">Nivel de combustible (%)</label>
                            <input type="number" id="est_fuel" name="nivel_combustible" class="mat-input" min="0"
                                max="100" step="1" required>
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
                            <input type="text" name="nombre" class="mat-input" placeholder="Ej. Cargadora Frontal CAT"
                                required>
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
                            <input type="number" name="tarifa_hora_alquiler" class="mat-input" value="35" min="0" step="0.5"
                                required>
                        </div>
                        <div class="auth-field">
                            <label class="auth-label">Horómetro actual (h)</label>
                            <input type="number" name="horometro_actual" class="mat-input" value="0" min="0" step="1"
                                required>
                        </div>
                        <div class="auth-field">
                            <label class="auth-label">Próximo mantenimiento (h)</label>
                            <input type="number" name="proximo_mantenimiento_hrs" class="mat-input" value="250" min="1"
                                step="1" required>
                        </div>
                        <div class="auth-field">
                            <label class="auth-label">Nivel de combustible (%)</label>
                            <input type="number" name="nivel_combustible" class="mat-input" value="80" min="0" max="100"
                                step="1" required>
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
    </script>
</body>

</html>