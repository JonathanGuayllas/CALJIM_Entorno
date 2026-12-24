<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CALJIM — Nuevo pedido</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}?v={{ filemtime(public_path('css/estilos.css')) }}">
    <script type="importmap">
    {
        "imports": {
            "three": "https://unpkg.com/three@0.170.0/build/three.module.js",
            "three/addons/": "https://unpkg.com/three@0.170.0/examples/jsm/"
        }
    }
    </script>
</head>
<body>
    @php
        $tipoInicial = old('tipo_servicio', 'material');
        $primerMaterial = $materiales->first();
        $materialInicialId = (int) old('material_id', $primerMaterial?->id ?? 0);
        $primeraMaqLibre = $maquinarias->first(fn ($m) => ! $m->bloqueada_mantenimiento) ?? $maquinarias->first();
        $maqInicialId = (int) old('maquinaria_id', $primeraMaqLibre?->id ?? 0);
    @endphp
    <div class="dash-shell">
        @include('partials.sidebar')

        <div class="dash-main np-page-v2">
            <main class="np-content-v2">
                <header class="np-header-v2">
                    <h1 class="np-h1-v2">Nuevo pedido</h1>
                </header>

                <div class="np-tabs" role="tablist" aria-label="Tipo de servicio">
                    <button type="button" id="tabMaterial" class="np-tab-btn {{ $tipoInicial === 'material' ? 'active' : '' }}" onclick="seleccionarServicio('material')">
                        Material y transporte
                    </button>
                    <button type="button" id="tabMaquinaria" class="np-tab-btn {{ $tipoInicial === 'maquinaria' ? 'active' : '' }}" onclick="seleccionarServicio('maquinaria')">
                        Alquiler de maquinaria
                    </button>
                </div>

                @if($errors->any())
                    <div class="auth-alert auth-alert-error" style="margin-bottom:16px;">{{ $errors->first() }}</div>
                @endif

                <form id="formNuevoPedido" action="{{ route('pedidos.store') }}" method="POST">
                    @csrf
                    <input type="hidden" id="tipo_servicio" name="tipo_servicio" value="{{ $tipoInicial }}">
                    <input type="hidden" id="material_id" name="material_id" value="{{ $materialInicialId }}">
                    <input type="hidden" id="maquinaria_id" name="maquinaria_id" value="{{ $maqInicialId }}">
                    <input type="hidden" id="latitud_destino" name="latitud_destino" value="{{ old('latitud_destino') }}">
                    <input type="hidden" id="longitud_destino" name="longitud_destino" value="{{ old('longitud_destino') }}">

                    <div class="np-layout-v2">
                        <div class="np-steps-col">
                            <!-- FLUJO MATERIAL Y TRANSPORTE -->
                            <div id="bloqueMaterial" class="{{ $tipoInicial === 'material' ? '' : 'hidden' }}">
                                <section class="np-step-card">
                                    <h2 class="np-step-title">1. Material</h2>
                                    <div class="np-cards-grid">
                                        @foreach($materiales as $mat)
                                            @php
                                                $activo = (int) $mat->id === $materialInicialId;
                                            @endphp
                                            <button type="button"
                                                    class="np-select-card mat-card {{ $activo ? 'active' : '' }}"
                                                    data-id="{{ $mat->id }}"
                                                    data-nombre="{{ $mat->nombre }}"
                                                    data-precio="{{ (float) $mat->precio_m3 }}"
                                                    data-stock="{{ (float) $mat->stock_m3 }}"
                                                    onclick="elegirMaterial(this)">
                                                <div class="np-card-photo">
                                                    @if(!empty($mat->imagen_url))
                                                        <img src="{{ asset($mat->imagen_url) }}" alt="{{ $mat->nombre }}">
                                                    @else
                                                        <span>Foto de {{ mb_strtolower($mat->nombre) }}</span>
                                                    @endif
                                                </div>
                                                <div class="np-card-body">
                                                    <strong>{{ $mat->nombre }}</strong>
                                                    <span>${{ number_format((float) $mat->precio_m3, 2, ',', '.') }} / m³, {{ number_format((float) $mat->stock_m3, 0) }} m³ disp.</span>
                                                </div>
                                            </button>
                                        @endforeach
                                    </div>
                                </section>

                                <section class="np-step-card">
                                    <h2 class="np-step-title">2. Cantidad y entrega</h2>
                                    <div class="np-delivery-grid">
                                        <div class="ped-field">
                                            <label class="ped-label" for="volumen_m3">Cantidad (m³)</label>
                                            <div class="np-stepper">
                                                <button type="button" class="np-stepper-btn" onclick="ajustarValor('volumen_m3', -1, 0.5)">−</button>
                                                <input type="number" id="volumen_m3" name="volumen_m3" class="np-stepper-input" value="{{ old('volumen_m3', 6) }}" min="0.5" step="0.5" oninput="actualizarResumen()">
                                                <button type="button" class="np-stepper-btn" onclick="ajustarValor('volumen_m3', 1, 0.5)">+</button>
                                            </div>
                                        </div>
                                        <div class="ped-field">
                                            <label class="ped-label">Teléfono de contacto</label>
                                            <input type="text" class="ped-select" value="{{ $usuario->telefono }}" readonly style="background:#f8fafc;">
                                        </div>
                                    </div>

                                    <div id="avisoViajes" class="np-trip-alert" hidden></div>

                                    <div class="ped-field" style="margin-top:14px;">
                                        <label class="ped-label" for="direccion_mat">Destino</label>
                                        <input type="text" id="direccion_mat" name="direccion_entrega" class="ped-select" value="{{ old('direccion_entrega') }}" placeholder="Barrio, sector y referencia de acceso" required>
                                    </div>

                                    <div class="np-geo-row">
                                        <button type="button" class="btn-fac-pdf" onclick="compartirUbicacion()">Usar mi ubicación actual</button>
                                        <span id="geoStatus" class="np-geo-status"></span>
                                    </div>
                                </section>
                            </div>

                            <!-- FLUJO ALQUILER DE MAQUINARIA -->
                            <div id="bloqueMaquinaria" class="{{ $tipoInicial === 'maquinaria' ? '' : 'hidden' }}">
                                <section class="np-step-card">
                                    <h2 class="np-step-title">1. Máquina</h2>
                                    <div class="np-cards-grid">
                                        @foreach($maquinarias as $maq)
                                            @php
                                                $activo = (int) $maq->id === $maqInicialId && ! $maq->bloqueada_mantenimiento;
                                                $nombreCorto = explode(' ', trim($maq->nombre))[0] ?? $maq->nombre;
                                            @endphp
                                            <div role="button"
                                                    tabindex="{{ $maq->bloqueada_mantenimiento ? '-1' : '0' }}"
                                                    aria-disabled="{{ $maq->bloqueada_mantenimiento ? 'true' : 'false' }}"
                                                    class="np-select-card maq-card {{ $activo ? 'active' : '' }} {{ $maq->bloqueada_mantenimiento ? 'is-blocked' : '' }}"
                                                    data-id="{{ $maq->id }}"
                                                    data-nombre="{{ $maq->nombre }}"
                                                    data-corto="{{ $nombreCorto }}"
                                                    data-tarifa="{{ (float) $maq->tarifa_hora_alquiler }}"
                                                    data-bloqueada="{{ $maq->bloqueada_mantenimiento ? '1' : '0' }}"
                                                    data-disabled="{{ $maq->bloqueada_mantenimiento ? '1' : '0' }}"
                                                    data-motivo="{{ $maq->motivo_bloqueo }}"
                                                    onclick="elegirMaquinaria(this)"
                                                    onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();elegirMaquinaria(this);}">
                                                <div class="np-card-3d flota-model-box" data-model-3d="{{ $maq->tipo }}" role="img" aria-label="Modelo 3D interactivo de {{ $maq->nombre }}">
                                                    @if($maq->tipo === 'volqueta')
                                                        <svg viewBox="0 0 220 115" class="flota-model-svg" aria-hidden="true">
                                                            <ellipse cx="110" cy="100" rx="76" ry="8" fill="#dbe3ee"/>
                                                            <path d="M56 32 L145 24 L164 68 L62 68 Z" fill="#f59e0b"/>
                                                            <path d="M64 36 L140 29 L154 64 L68 64 Z" fill="#eab308"/>
                                                            <rect x="28" y="42" width="38" height="36" rx="6" fill="#2f58d8"/>
                                                            <rect x="33" y="48" width="22" height="16" rx="2" fill="#e2e8f0"/>
                                                            <rect x="28" y="68" width="142" height="13" rx="3" fill="#1e293b"/>
                                                            <circle cx="52" cy="84" r="14" fill="#0f172a"/><circle cx="52" cy="84" r="6" fill="#cbd5e1"/>
                                                            <circle cx="118" cy="84" r="14" fill="#0f172a"/><circle cx="118" cy="84" r="6" fill="#cbd5e1"/>
                                                            <circle cx="150" cy="84" r="14" fill="#0f172a"/><circle cx="150" cy="84" r="6" fill="#cbd5e1"/>
                                                        </svg>
                                                    @elseif($maq->tipo === 'retroexcavadora')
                                                        <svg viewBox="0 0 220 115" class="flota-model-svg" aria-hidden="true">
                                                            <ellipse cx="110" cy="100" rx="74" ry="8" fill="#dbe3ee"/>
                                                            <path d="M136 58 L168 38 L186 68" stroke="#f59e0b" stroke-width="11" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                                                            <path d="M180 65 L196 76 L185 88 L173 74 Z" fill="#1e293b"/>
                                                            <path d="M76 58 L54 24 L28 56" stroke="#f59e0b" stroke-width="11" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                                                            <path d="M22 53 L36 60 L26 76 L14 66 Z" fill="#1e293b"/>
                                                            <rect x="74" y="48" width="66" height="28" rx="6" fill="#f59e0b"/>
                                                            <rect x="92" y="28" width="32" height="26" rx="4" fill="#334155"/>
                                                            <rect x="97" y="33" width="22" height="15" rx="2" fill="#e2e8f0"/>
                                                            <rect x="66" y="74" width="84" height="22" rx="11" fill="#0f172a"/>
                                                        </svg>
                                                    @else
                                                        <svg viewBox="0 0 220 115" class="flota-model-svg" aria-hidden="true">
                                                            <ellipse cx="110" cy="100" rx="70" ry="8" fill="#dbe3ee"/>
                                                            <path d="M98 54 L70 22 L40 58" stroke="#f59e0b" stroke-width="12" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                                                            <path d="M33 55 L49 62 L38 78 L24 68 Z" fill="#1e293b"/>
                                                            <rect x="86" y="48" width="68" height="28" rx="6" fill="#f59e0b"/>
                                                            <rect x="104" y="27" width="32" height="26" rx="4" fill="#334155"/>
                                                            <rect x="109" y="32" width="22" height="15" rx="2" fill="#e2e8f0"/>
                                                            <rect x="78" y="74" width="84" height="22" rx="11" fill="#0f172a"/>
                                                        </svg>
                                                    @endif
                                                    <span class="np-card-badge-wrap">
                                                        @if($maq->bloqueada_mantenimiento)
                                                            <span class="np-card-badge err">{{ $maq->motivo_bloqueo }}</span>
                                                        @else
                                                            <span class="np-card-badge ok hidden" data-busy-badge>Ocupada en este horario</span>
                                                        @endif
                                                    </span>
                                                    <button
                                                        type="button"
                                                        class="flota-3d-badge"
                                                        onclick='event.stopPropagation(); abrirVisor3D(@json($maq->tipo), @json($maq->nombre))'
                                                        aria-label="Ampliar modelo 3D de {{ $maq->nombre }}"
                                                    >
                                                        3D
                                                    </button>
                                                </div>
                                                <div class="np-card-body">
                                                    <strong>{{ $maq->nombre }}</strong>
                                                    <span>${{ number_format((float) $maq->tarifa_hora_alquiler, 2, ',', '.') }} por hora</span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </section>

                                <section class="np-step-card">
                                    <h2 class="np-step-title">2. Horario y lugar</h2>
                                    <div class="np-schedule-grid">
                                        <div class="ped-field">
                                            <label class="ped-label" for="horas_alquiler">Horas de alquiler</label>
                                            <div class="np-stepper">
                                                <button type="button" class="np-stepper-btn" onclick="ajustarValor('horas_alquiler', -1, 1)">−</button>
                                                <input type="number" id="horas_alquiler" name="horas_alquiler" class="np-stepper-input" value="{{ old('horas_alquiler', 4) }}" min="1" step="1" oninput="evaluarDisponibilidad(); actualizarResumen()">
                                                <button type="button" class="np-stepper-btn" onclick="ajustarValor('horas_alquiler', 1, 1)">+</button>
                                            </div>
                                        </div>
                                        <div class="ped-field">
                                            <label class="ped-label" for="fecha_inicio">Fecha</label>
                                            <input type="date" id="fecha_inicio" name="fecha_inicio" class="ped-select" min="{{ now()->toDateString() }}" value="{{ old('fecha_inicio', now()->addDay()->toDateString()) }}" onchange="evaluarDisponibilidad(); actualizarResumen()">
                                        </div>
                                        <div class="ped-field">
                                            <label class="ped-label" for="hora_inicio">Hora de inicio</label>
                                            <input type="time" id="hora_inicio" name="hora_inicio" class="ped-select" value="{{ old('hora_inicio', '08:00') }}" onchange="evaluarDisponibilidad(); actualizarResumen()">
                                        </div>
                                        <div class="ped-field">
                                            <label class="ped-label">Teléfono de contacto</label>
                                            <input type="text" class="ped-select" value="{{ $usuario->telefono }}" readonly style="background:#f8fafc;">
                                        </div>
                                    </div>

                                    <div class="ped-field" style="margin-top:14px;">
                                        <label class="ped-label" for="direccion_maq">Lugar de trabajo</label>
                                        <input type="text" id="direccion_maq" class="ped-select" value="{{ old('direccion_entrega') }}" placeholder="Barrio, sector y referencia de acceso" oninput="document.getElementById('direccion_mat').value = this.value">
                                    </div>

                                    <div class="np-geo-row">
                                        <button type="button" class="btn-fac-pdf" onclick="compartirUbicacion()">Usar mi ubicación actual</button>
                                        <span id="geoStatusMaq" class="np-geo-status"></span>
                                    </div>
                                </section>
                            </div>
                        </div>

                        <!-- RESUMEN LATERAL -->
                        <aside class="np-summary-card">
                            <h2 class="fac-panel-title">Tu pedido</h2>

                            <div class="fac-breakdown-box" aria-live="polite">
                                <div class="fac-breakdown-row">
                                    <span id="resLineaPrincipal">Material</span>
                                    <span id="resMontoPrincipal">$0,00</span>
                                </div>
                                <div class="fac-breakdown-row" id="resRowFlete">
                                    <span id="resLabelFlete">Flete</span>
                                    <span id="resMontoFlete">$25,00</span>
                                </div>
                                <div class="fac-breakdown-row">
                                    <span>IVA 15 %</span>
                                    <span id="resMontoIva">$0,00</span>
                                </div>
                                <div class="fac-breakdown-total">
                                    <span>Total</span>
                                    <strong id="resMontoTotal">$0,00</strong>
                                </div>
                            </div>

                            <p id="resInclusions" class="np-inclusions-note" hidden>
                                Incluye operador y combustible. Traslado según zona de obra.
                            </p>

                            <p id="resDisclaimer" class="np-summary-note">
                                Valor estimado. CALJIM confirmará el despacho.
                            </p>

                            <p id="resBloqueoMsg" class="jor-lock-msg" hidden></p>

                            <button type="submit" id="btnEnviarSolicitud" class="btn-ped-primary">
                                Enviar solicitud
                            </button>
                        </aside>
                    </div>
                </form>
            </main>
        </div>
    </div>

    <dialog id="modalVisor3d" class="flota-3d-dialog" aria-labelledby="visor3dTitle">
        <div class="flota-3d-dialog-head">
            <div>
                <h2 id="visor3dTitle" class="fac-panel-title">Modelo 3D</h2>
                <p class="fac-cell-sub" style="margin-top:4px;">Arrastra para girar 360° · Rueda del ratón para acercar o alejar.</p>
            </div>
            <button type="button" class="auth-close-btn" onclick="document.getElementById('modalVisor3d').close()" aria-label="Cerrar">×</button>
        </div>
        <div id="visor3dCanvasWrap" class="flota-3d-canvas-wrap"></div>
        <div class="flota-3d-dialog-foot">
            <button type="button" id="btnVisorReset" class="btn-fac-pdf">Restablecer vista</button>
            <button type="button" class="btn-ped-primary" style="width:auto; padding:0 18px;" onclick="document.getElementById('modalVisor3d').close()">Cerrar</button>
        </div>
    </dialog>

    <script>
        const reservasMaquinaria = @json($reservasMaquinaria);

        function fmt(val) {
            return '$' + Number(val || 0).toLocaleString('es-EC', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        }

        function seleccionarServicio(tipo) {
            document.getElementById('tipo_servicio').value = tipo;
            document.getElementById('tabMaterial').classList.toggle('active', tipo === 'material');
            document.getElementById('tabMaquinaria').classList.toggle('active', tipo === 'maquinaria');
            document.getElementById('bloqueMaterial').classList.toggle('hidden', tipo !== 'material');
            document.getElementById('bloqueMaquinaria').classList.toggle('hidden', tipo !== 'maquinaria');

            const dirMat = document.getElementById('direccion_mat');
            const dirMaq = document.getElementById('direccion_maq');
            if (tipo === 'maquinaria') {
                dirMaq.value = dirMat.value;
                dirMat.required = false;
                dirMaq.required = true;
                document.getElementById('fecha_inicio').required = true;
                document.getElementById('hora_inicio').required = true;
                evaluarDisponibilidad();
            } else {
                dirMat.value = dirMaq.value || dirMat.value;
                dirMat.required = true;
                dirMaq.required = false;
                document.getElementById('fecha_inicio').required = false;
                document.getElementById('hora_inicio').required = false;
            }
            actualizarResumen();
        }

        function elegirMaterial(btn) {
            document.querySelectorAll('.mat-card').forEach(c => c.classList.remove('active'));
            btn.classList.add('active');
            document.getElementById('material_id').value = btn.dataset.id;
            actualizarResumen();
        }

        function elegirMaquinaria(card) {
            if (card.dataset.disabled === '1') return;
            document.querySelectorAll('.maq-card').forEach(c => c.classList.remove('active'));
            card.classList.add('active');
            document.getElementById('maquinaria_id').value = card.dataset.id;
            actualizarResumen();
        }

        function ajustarValor(id, delta, min) {
            const input = document.getElementById(id);
            const val = parseFloat(input.value) || min;
            const nuevo = Math.max(min, val + delta);
            input.value = (id === 'horas_alquiler') ? Math.round(nuevo) : nuevo;
            if (id === 'horas_alquiler') evaluarDisponibilidad();
            actualizarResumen();
        }

        function evaluarDisponibilidad() {
            const fecha = document.getElementById('fecha_inicio').value;
            const hora = document.getElementById('hora_inicio').value;
            const horas = Math.max(1, parseFloat(document.getElementById('horas_alquiler').value) || 1);
            if (!fecha || !hora) return;

            const inicio = new Date(fecha + 'T' + hora + ':00');
            const fin = new Date(inicio.getTime() + horas * 3600000);

            document.querySelectorAll('.maq-card').forEach(card => {
                if (card.dataset.bloqueada === '1') {
                    card.dataset.disabled = '1';
                    card.setAttribute('aria-disabled', 'true');
                    return;
                }
                const maqId = parseInt(card.dataset.id, 10);
                const ocupada = reservasMaquinaria.some(r => {
                    if (r.maquinaria_id !== maqId) return false;
                    const rIni = new Date(r.inicio);
                    const rFin = new Date(r.fin);
                    return rIni < fin && rFin > inicio;
                });
                card.dataset.disabled = ocupada ? '1' : '0';
                card.setAttribute('aria-disabled', ocupada ? 'true' : 'false');
                card.setAttribute('tabindex', ocupada ? '-1' : '0');
                card.classList.toggle('is-blocked', ocupada);
                const badge = card.querySelector('[data-busy-badge]');
                if (badge) badge.classList.toggle('hidden', !ocupada);
                if (ocupada && card.classList.contains('active')) {
                    card.classList.remove('active');
                }
            });

            if (!document.querySelector('.maq-card.active')) {
                const primeraLibre = document.querySelector('.maq-card:not([data-disabled="1"])');
                if (primeraLibre) {
                    primeraLibre.classList.add('active');
                    document.getElementById('maquinaria_id').value = primeraLibre.dataset.id;
                } else {
                    document.getElementById('maquinaria_id').value = '';
                }
            }
        }

        function actualizarResumen() {
            const tipo = document.getElementById('tipo_servicio').value;
            const lineaEl = document.getElementById('resLineaPrincipal');
            const montoEl = document.getElementById('resMontoPrincipal');
            const rowFlete = document.getElementById('resRowFlete');
            const lblFlete = document.getElementById('resLabelFlete');
            const montoFleteEl = document.getElementById('resMontoFlete');
            const ivaEl = document.getElementById('resMontoIva');
            const totalEl = document.getElementById('resMontoTotal');
            const inclusions = document.getElementById('resInclusions');
            const disclaimer = document.getElementById('resDisclaimer');
            const bloqueoMsg = document.getElementById('resBloqueoMsg');
            const btnSubmit = document.getElementById('btnEnviarSolicitud');
            const avisoViajes = document.getElementById('avisoViajes');

            if (tipo === 'material') {
                const card = document.querySelector('.mat-card.active');
                const nombre = card ? card.dataset.nombre : 'Material';
                const precio = card ? (parseFloat(card.dataset.precio) || 0) : 0;
                const vol = Math.max(0.5, parseFloat(document.getElementById('volumen_m3').value) || 0.5);
                const viajes = Math.max(1, Math.ceil(vol / 12));
                const flete = viajes * 25;
                const subMat = precio * vol;
                const base = subMat + flete;
                const iva = Math.round(base * 0.15 * 100) / 100;
                const total = Math.round((base + iva) * 100) / 100;

                lineaEl.textContent = nombre + ', ' + vol + ' m³';
                montoEl.textContent = fmt(subMat);
                rowFlete.classList.remove('hidden');
                lblFlete.textContent = viajes > 1 ? 'Flete (' + viajes + ' viajes)' : 'Flete';
                montoFleteEl.textContent = fmt(flete);
                ivaEl.textContent = fmt(iva);
                totalEl.textContent = fmt(total);

                inclusions.hidden = true;
                disclaimer.textContent = 'Valor estimado. CALJIM confirmará el despacho.';
                bloqueoMsg.hidden = true;
                btnSubmit.disabled = false;

                if (viajes > 1) {
                    avisoViajes.hidden = false;
                    avisoViajes.textContent = 'Supera la capacidad de 12 m³ por volqueta: se requieren ' + viajes + ' viajes (flete recalculado a ' + fmt(flete) + ').';
                } else {
                    avisoViajes.hidden = true;
                }
            } else {
                const card = document.querySelector('.maq-card.active');
                const hrs = Math.max(1, parseFloat(document.getElementById('horas_alquiler').value) || 1);
                rowFlete.classList.add('hidden');
                inclusions.hidden = false;
                disclaimer.textContent = 'Valor estimado. CALJIM confirmará la disponibilidad.';
                avisoViajes.hidden = true;

                if (!card) {
                    lineaEl.textContent = 'Sin máquina disponible';
                    montoEl.textContent = fmt(0);
                    ivaEl.textContent = fmt(0);
                    totalEl.textContent = fmt(0);
                    bloqueoMsg.hidden = false;
                    bloqueoMsg.textContent = 'No hay maquinaria disponible en el horario elegido. Cambia la fecha u hora.';
                    btnSubmit.disabled = true;
                    return;
                }

                const corto = card.dataset.corto || card.dataset.nombre;
                const tarifa = parseFloat(card.dataset.tarifa) || 0;
                const sub = tarifa * hrs;
                const iva = Math.round(sub * 0.15 * 100) / 100;
                const total = Math.round((sub + iva) * 100) / 100;

                lineaEl.textContent = corto + ', ' + hrs + ' h × $' + Math.round(tarifa);
                montoEl.textContent = fmt(sub);
                ivaEl.textContent = fmt(iva);
                totalEl.textContent = fmt(total);
                bloqueoMsg.hidden = true;
                btnSubmit.disabled = false;
            }
        }

        function compartirUbicacion() {
            const status = document.getElementById('geoStatus');
            const statusMaq = document.getElementById('geoStatusMaq');
            if (!navigator.geolocation) {
                status.textContent = 'Tu navegador no soporta geolocalización.';
                statusMaq.textContent = status.textContent;
                return;
            }
            status.textContent = 'Obteniendo ubicación...';
            statusMaq.textContent = 'Obteniendo ubicación...';
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    document.getElementById('latitud_destino').value = pos.coords.latitude.toFixed(7);
                    document.getElementById('longitud_destino').value = pos.coords.longitude.toFixed(7);
                    const okTxt = 'Ubicación capturada (' + pos.coords.latitude.toFixed(4) + ', ' + pos.coords.longitude.toFixed(4) + ')';
                    status.textContent = okTxt;
                    statusMaq.textContent = okTxt;
                    status.style.color = '#059669';
                    statusMaq.style.color = '#059669';
                },
                function () {
                    const errTxt = 'No se pudo obtener la ubicación (permiso denegado).';
                    status.textContent = errTxt;
                    statusMaq.textContent = errTxt;
                    status.style.color = '#dc2626';
                    statusMaq.style.color = '#dc2626';
                }
            );
        }

        seleccionarServicio(@json($tipoInicial));
    </script>
    <script type="module" src="{{ asset('js/flota-3d.js') }}?v={{ filemtime(public_path('js/flota-3d.js')) }}"></script>
</body>
</html>
