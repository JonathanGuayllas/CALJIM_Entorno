<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CALJIM — Nuevo Pedido</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}?v={{ filemtime(public_path('css/estilos.css')) }}">
</head>
<body>
    <div class="dash-shell" data-node-id="223:2452">
        @include('partials.sidebar')

        <div class="dash-main">
            <header class="dash-topbar">
                <div>
                    <div class="dash-topbar-title">Nuevo pedido</div>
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
                        <div class="dash-eyebrow">— SOLICITUD DE SERVICIO (RF-02 / RF-03)</div>
                        <h1 class="dash-h1">Arma tu pedido</h1>
                        <p class="dash-sub">Completa los datos y coordinaremos contigo el despacho o alquiler.</p>
                    </div>

                    <div class="dash-header-actions">
                        <a href="{{ route('pedidos.index') }}" class="btn-inv-edit" style="text-decoration:none; padding:10px 18px;">
                            ← Ver mis pedidos
                        </a>
                    </div>
                </div>

                @if($errors->any())
                    <div class="auth-alert-error" style="margin-top:0;">
                        {{ $errors->first() }}
                    </div>
                @endif

                <section class="inv-card">
                    <form action="{{ route('pedidos.store') }}" method="POST">
                        @csrf
                        <input type="hidden" id="tipo_servicio" name="tipo_servicio" value="{{ old('tipo_servicio', 'material') }}">
                        <input type="hidden" id="latitud_destino" name="latitud_destino" value="{{ old('latitud_destino') }}">
                        <input type="hidden" id="longitud_destino" name="longitud_destino" value="{{ old('longitud_destino') }}">

                        <label class="auth-label" style="display:block; margin-bottom:10px;">Servicio</label>
                        <div class="service-selector-grid">
                            <div class="service-option-card active" id="cardMaterial" onclick="seleccionarServicio('material')">
                                <div>
                                    <div class="service-option-title">Material y transporte</div>
                                    <div class="service-option-sub">Elige material árido y volumen en m³</div>
                                </div>
                                <span class="service-radio-dot"></span>
                            </div>

                            <div class="service-option-card" id="cardMaquinaria" onclick="seleccionarServicio('maquinaria')">
                                <div>
                                    <div class="service-option-title">Alquiler de maquinaria</div>
                                    <div class="service-option-sub">Solicita horas de equipo pesado</div>
                                </div>
                                <span class="service-radio-dot"></span>
                            </div>
                        </div>

                        <!-- BLOQUE MATERIAL -->
                        <div id="bloqueMaterial" class="pedido-form-grid">
                            <div class="auth-field">
                                <label for="material_id" class="auth-label">Material</label>
                                <select id="material_id" name="material_id" class="mat-input" onchange="actualizarEstimado()">
                                    @foreach($materiales as $mat)
                                        <option value="{{ $mat->id }}" data-precio="{{ $mat->precio_m3 }}">
                                            {{ $mat->nombre }} · {{ number_format($mat->stock_m3, 0) }} m³ disp. (${{ number_format($mat->precio_m3, 2) }}/m³)
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="auth-field">
                                <label for="volumen_m3" class="auth-label">Cantidad (m³)</label>
                                <input
                                    type="number"
                                    id="volumen_m3"
                                    name="volumen_m3"
                                    class="mat-input"
                                    value="{{ old('volumen_m3', 6) }}"
                                    min="0.5"
                                    step="0.5"
                                    oninput="actualizarEstimado()"
                                >
                            </div>
                        </div>

                        <!-- BLOQUE MAQUINARIA -->
                        <div id="bloqueMaquinaria" class="pedido-form-grid hidden">
                            <div class="auth-field">
                                <label for="maquinaria_id" class="auth-label">Maquinaria disponible</label>
                                <select id="maquinaria_id" name="maquinaria_id" class="mat-input" disabled onchange="actualizarEstimado()">
                                    @foreach($maquinarias as $maq)
                                        <option value="{{ $maq->id }}" data-tarifa="{{ $maq->tarifa_hora_alquiler }}">
                                            {{ $maq->nombre }} (${{ number_format($maq->tarifa_hora_alquiler, 2) }}/hora)
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="auth-field">
                                <label for="horas_alquiler" class="auth-label">Horas de alquiler</label>
                                <input
                                    type="number"
                                    id="horas_alquiler"
                                    name="horas_alquiler"
                                    class="mat-input"
                                    value="{{ old('horas_alquiler', 4) }}"
                                    min="1"
                                    step="1"
                                    disabled
                                    oninput="actualizarEstimado()"
                                >
                            </div>
                        </div>

                        <div class="pedido-form-grid" style="margin-top:16px;">
                            <div class="auth-field">
                                <label class="auth-label">Teléfono de contacto</label>
                                <input type="text" class="mat-input" value="{{ $usuario->telefono }}" readonly style="background:#f8fafc;">
                            </div>

                            <div class="auth-field">
                                <label class="auth-label">Valor referencial estimado</label>
                                <input type="text" id="valorEstimadoBox" class="mat-input" value="$0.00" readonly style="background:#f8fafc; font-weight:700; color:#3154ce;">
                            </div>

                            <div class="auth-field pedido-col-full">
                                <label for="direccion_entrega" class="auth-label">Ubicación / destino</label>
                                <input
                                    type="text"
                                    id="direccion_entrega"
                                    name="direccion_entrega"
                                    value="{{ old('direccion_entrega') }}"
                                    class="mat-input"
                                    placeholder="Barrio, sector y referencia de acceso"
                                    required
                                >
                            </div>
                        </div>

                        <div class="pedido-geo-row">
                            <button type="button" class="btn-geo-outline" onclick="compartirUbicacion()">
                                ◎ Compartir ubicación actual
                            </button>
                            <span id="geoStatus" style="font-size:11px; color:#718096;">
                                Opcional, requiere permiso del navegador.
                            </span>
                        </div>

                        <div style="margin-top:20px;">
                            <button type="submit" class="btn-dash-primary" style="padding:13px 26px;">
                                Enviar solicitud ↗
                            </button>
                        </div>
                    </form>
                </section>
            </main>
        </div>
    </div>

    <script>
        function seleccionarServicio(tipo) {
            document.getElementById('tipo_servicio').value = tipo;
            const cardMat = document.getElementById('cardMaterial');
            const cardMaq = document.getElementById('cardMaquinaria');
            const bMat = document.getElementById('bloqueMaterial');
            const bMaq = document.getElementById('bloqueMaquinaria');

            const selMat = document.getElementById('material_id');
            const inpVol = document.getElementById('volumen_m3');
            const selMaq = document.getElementById('maquinaria_id');
            const inpHrs = document.getElementById('horas_alquiler');

            if (tipo === 'maquinaria') {
                cardMat.classList.remove('active');
                cardMaq.classList.add('active');
                bMat.classList.add('hidden');
                bMaq.classList.remove('hidden');

                selMat.disabled = true;
                inpVol.disabled = true;
                selMaq.disabled = false;
                inpHrs.disabled = false;
            } else {
                cardMaq.classList.remove('active');
                cardMat.classList.add('active');
                bMaq.classList.add('hidden');
                bMat.classList.remove('hidden');

                selMaq.disabled = true;
                inpHrs.disabled = true;
                selMat.disabled = false;
                inpVol.disabled = false;
            }
            actualizarEstimado();
        }

        function actualizarEstimado() {
            const tipo = document.getElementById('tipo_servicio').value;
            let total = 0;

            if (tipo === 'material') {
                const sel = document.getElementById('material_id');
                if (sel && sel.options.length > 0) {
                    const precio = parseFloat(sel.options[sel.selectedIndex].getAttribute('data-precio')) || 0;
                    const vol = Math.max(0, parseFloat(document.getElementById('volumen_m3').value) || 0);
                    total = (precio * vol) + 25.00;
                }
            } else {
                const sel = document.getElementById('maquinaria_id');
                if (sel && sel.options.length > 0) {
                    const tarifa = parseFloat(sel.options[sel.selectedIndex].getAttribute('data-tarifa')) || 0;
                    const hrs = Math.max(0, parseFloat(document.getElementById('horas_alquiler').value) || 0);
                    total = tarifa * hrs;
                }
            }

            document.getElementById('valorEstimadoBox').value = '$' + total.toFixed(2) + (tipo === 'material' ? ' (incl. $25 flete)' : '');
        }

        function compartirUbicacion() {
            const status = document.getElementById('geoStatus');
            if (!navigator.geolocation) {
                status.textContent = 'Tu navegador no soporta geolocalización.';
                return;
            }
            status.textContent = 'Obteniendo coordenadas GPS...';
            navigator.geolocation.getCurrentPosition(
                function (pos) {
                    document.getElementById('latitud_destino').value = pos.coords.latitude.toFixed(7);
                    document.getElementById('longitud_destino').value = pos.coords.longitude.toFixed(7);
                    status.textContent = '✓ Ubicación capturada: ' + pos.coords.latitude.toFixed(4) + ', ' + pos.coords.longitude.toFixed(4);
                    status.style.color = '#059669';
                },
                function () {
                    status.textContent = 'No se pudo obtener la ubicación (permiso denegado).';
                    status.style.color = '#dc2626';
                }
            );
        }

        document.addEventListener('DOMContentLoaded', actualizarEstimado);
    </script>
</body>
</html>
