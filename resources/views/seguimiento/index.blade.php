<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>CALJIM — Seguimiento y Rastreo GPS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Leaflet.js CSS (Mapa interactivo y satelital - RF-04 / RF-05) -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}?v={{ filemtime(public_path('css/estilos.css')) }}">
</head>
<body>
    <div class="dash-shell" data-node-id="223:2721">
        @include('partials.sidebar')

        <div class="dash-main">
            <header class="dash-topbar">
                <div>
                    <div class="dash-topbar-title">Seguimiento GPS</div>
                    <div class="dash-topbar-sub">Operación CALJIM · Paquisha, Ecuador</div>
                </div>

                <div class="dash-topbar-right">
                    <span class="dash-live-pill">
                        <span class="dash-live-dot"></span>
                        Sincronización GPS activa (8s)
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
                        <div class="dash-eyebrow">— TELEMETRÍA Y RASTREO SATELITAL (RF-04 / RF-05)</div>
                        <h1 class="dash-h1">Seguimiento en tiempo real</h1>
                        <p class="dash-sub">
                            @if($usuario->rol === 'cliente')
                                Consulta la ruta en vivo y el estado de entrega de tus pedidos en Leaflet + OpenStreetMap.
                            @else
                                Monitorea las rutas georreferenciadas, velocidades y paradas de la flota en campo.
                            @endif
                        </p>
                    </div>

                    @if($pedidoActivo && $usuario->rol !== 'cliente')
                        <div class="dash-header-actions">
                            <button type="button" class="btn-geo-outline" onclick="transmitirGpsReal()">
                                ◎ Transmitir mi GPS real
                            </button>
                            <button type="button" class="btn-dash-primary" onclick="simularAvanceRuta()">
                                ▸ Simular avance en ruta
                            </button>
                        </div>
                    @endif
                </div>

                @if(session('exito'))
                    <div class="dash-alert-ok">{{ session('exito') }}</div>
                @endif

                <div id="gpsLiveAlert" class="dash-alert-ok hidden"></div>

                @if($pedidos->isEmpty())
                    <section class="inv-card" style="text-align:center; padding:40px;">
                        <p class="dash-sub">No hay pedidos activos para rastrear todavía.</p>
                    </section>
                @else
                    @php
                        $etiquetasEstado = [
                            'solicitado' => ['Solicitado', 'low'],
                            'confirmado' => ['Confirmado', 'info'],
                            'cargado' => ['Cargado', 'purple'],
                            'en_transito' => ['En tránsito', 'info'],
                            'entregado' => ['Entregado', 'ok'],
                            'cancelado' => ['Cancelado', 'out'],
                        ];
                    @endphp

                    <div class="gps-layout-grid">
                        <!-- LISTA DE PEDIDOS (Izquierda) -->
                        <div class="gps-orders-list">
                            @foreach($pedidos as $p)
                                @php
                                    $matDet = $p->detallesMateriales->first();
                                    $maqDet = $p->detallesMaquinarias->first();
                                    $desc = $matDet
                                        ? ($matDet->material?->nombre . ' (' . number_format($matDet->volumen_m3, 0) . ' m³)')
                                        : ($maqDet ? ($maqDet->maquinaria?->nombre . ' (' . number_format($maqDet->horas_alquiler, 0) . ' h)') : 'Servicio');
                                    [$estLbl, $estCls] = $etiquetasEstado[$p->estado] ?? ['Solicitado', 'low'];
                                @endphp
                                <a
                                    href="{{ route('seguimiento.index', ['pedido_id' => $p->id]) }}"
                                    class="gps-order-item {{ $pedidoActivo && $pedidoActivo->id === $p->id ? 'active' : '' }}"
                                >
                                    <div class="gps-order-top">
                                        <span class="gps-order-code">{{ $p->codigo_pedido }} · {{ $desc }}</span>
                                        <span class="inv-badge {{ $estCls }}">● {{ $estLbl }}</span>
                                    </div>
                                    <div class="gps-order-meta">
                                        <div>Destino: {{ $p->direccion_entrega }}</div>
                                        <div>Vehículo: {{ $p->transporte?->nombre ?? 'Por asignar' }}</div>
                                    </div>
                                </a>
                            @endforeach
                        </div>

                        <!-- MAPA SATELITAL Y TELEMETRÍA (Derecha) -->
                        @if($pedidoActivo)
                            @php
                                $ultimoPunto = $historialGps->last();
                                [$actLbl, $actCls] = $etiquetasEstado[$pedidoActivo->estado] ?? ['Solicitado', 'low'];
                            @endphp
                            <div class="gps-map-card">
                                <div class="gps-map-header">
                                    <div>
                                        <div class="inv-card-title">
                                            Ruta en vivo: {{ $pedidoActivo->codigo_pedido }}
                                            <span class="inv-badge {{ $actCls }}" style="margin-left:6px;">● {{ $actLbl }}</span>
                                        </div>
                                        <div class="dash-sub">
                                            Conductor: <strong>{{ $pedidoActivo->operario?->nombre_completo ?? 'Por asignar' }}</strong>
                                            &bull; Unidad: <strong>{{ $pedidoActivo->transporte?->nombre ?? 'Sin asignar' }}</strong>
                                        </div>
                                    </div>

                                    <div class="gps-layer-switch">
                                        <button type="button" id="btnCapaOsm" class="gps-layer-btn active" onclick="cambiarCapaMapa('osm')">
                                            Mapa Vial
                                        </button>
                                        <button type="button" id="btnCapaSat" class="gps-layer-btn" onclick="cambiarCapaMapa('sat')">
                                            Vista Satelital
                                        </button>
                                    </div>
                                </div>

                                <div id="mapaCaljim" class="gps-map-box"></div>

                                <div class="gps-kpi-grid">
                                    <div class="gps-kpi-box">
                                        <span>Velocidad actual</span>
                                        <strong id="kpiVelocidad">
                                            {{ $ultimoPunto ? number_format($ultimoPunto->velocidad_kmh, 1) . ' km/h' : '0.0 km/h' }}
                                        </strong>
                                    </div>
                                    <div class="gps-kpi-box">
                                        <span>Estado vehículo</span>
                                        <strong id="kpiParada">
                                            {{ $ultimoPunto ? ($ultimoPunto->en_parada ? 'En parada' : 'En movimiento') : 'Sin señal' }}
                                        </strong>
                                    </div>
                                    <div class="gps-kpi-box">
                                        <span>Último reporte</span>
                                        <strong id="kpiHora">
                                            {{ $ultimoPunto ? $ultimoPunto->fecha_hora_registro?->format('H:i:s') : '--:--:--' }}
                                        </strong>
                                    </div>
                                    <div class="gps-kpi-box">
                                        <span>Puntos en ruta</span>
                                        <strong id="kpiTotal">{{ $historialGps->count() }}</strong>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    @if($pedidoActivo)
                        <!-- HISTORIAL Y AUDITORÍA DE RUTA (RF-05) -->
                        <section class="inv-card">
                            <div class="inv-card-top">
                                <h2 class="inv-card-title">Auditoría de trayectoria GPS — {{ $pedidoActivo->codigo_pedido }} (RF-05)</h2>
                                <span class="inv-count">Tabla <code>ubicaciones_gps</code></span>
                            </div>

                            <div class="inv-table-wrap">
                                <table class="inv-table">
                                    <thead>
                                        <tr>
                                            <th>Hora</th>
                                            <th>Latitud</th>
                                            <th>Longitud</th>
                                            <th>Velocidad</th>
                                            <th>Estado</th>
                                        </tr>
                                    </thead>
                                    <tbody id="tablaAuditoriaBody">
                                        @forelse($historialGps->reverse() as $pt)
                                            <tr>
                                                <td><strong>{{ $pt->fecha_hora_registro?->format('d/m/Y H:i:s') }}</strong></td>
                                                <td><span class="inv-code">{{ number_format($pt->latitud, 6) }}</span></td>
                                                <td><span class="inv-code">{{ number_format($pt->longitud, 6) }}</span></td>
                                                <td>{{ number_format($pt->velocidad_kmh, 1) }} km/h</td>
                                                <td>
                                                    @if($pt->en_parada)
                                                        <span class="inv-badge low">● En parada</span>
                                                    @else
                                                        <span class="inv-badge ok">● En movimiento</span>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="5" style="text-align:center; color:#7b8799; padding:24px;">
                                                    Aún no hay coordenadas registradas para este pedido.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    @endif
                @endif
            </main>
        </div>
    </div>

    <!-- Leaflet.js -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>

    @if($pedidoActivo)
    <script>
        const pedidoId = {{ $pedidoActivo->id }};
        const urlDatos = "{{ route('seguimiento.datos', $pedidoActivo) }}";
        const urlRegistrar = "{{ route('seguimiento.registrar') }}";
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        const puntosIniciales = @json($puntosIniciales);

        const destinoLat = {{ $pedidoActivo->latitud_destino ?? 'null' }};
        const destinoLng = {{ $pedidoActivo->longitud_destino ?? 'null' }};

        const centroInicial = puntosIniciales.length > 0
            ? [puntosIniciales[puntosIniciales.length - 1].latitud, puntosIniciales[puntosIniciales.length - 1].longitud]
            : (destinoLat && destinoLng ? [destinoLat, destinoLng] : [-3.9305, -78.6675]);

        const mapa = L.map('mapaCaljim').setView(centroInicial, 15);

        const capaOsm = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap'
        }).addTo(mapa);

        const capaSat = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            maxZoom: 19,
            attribution: '&copy; Esri Satelital'
        });

        let capaActual = 'osm';
        function cambiarCapaMapa(tipo) {
            if (tipo === 'sat' && capaActual !== 'sat') {
                mapa.removeLayer(capaOsm);
                capaSat.addTo(mapa);
                capaActual = 'sat';
                document.getElementById('btnCapaOsm').classList.remove('active');
                document.getElementById('btnCapaSat').classList.add('active');
            } else if (tipo === 'osm' && capaActual !== 'osm') {
                mapa.removeLayer(capaSat);
                capaOsm.addTo(mapa);
                capaActual = 'osm';
                document.getElementById('btnCapaSat').classList.remove('active');
                document.getElementById('btnCapaOsm').classList.add('active');
            }
        }

        let lineaRuta = L.polyline([], { color: '#3154ce', weight: 5, opacity: 0.85 }).addTo(mapa);
        let marcadorVehiculo = null;
        let ultimoPunto = null;

        if (destinoLat && destinoLng) {
            L.marker([destinoLat, destinoLng]).addTo(mapa)
                .bindPopup('<strong>Destino del cliente</strong><br>{{ addslashes($pedidoActivo->direccion_entrega) }}');
        }

        function renderizarPuntos(puntos) {
            if (!puntos || puntos.length === 0) return;

            const coords = puntos.map(p => [p.latitud, p.longitud]);
            lineaRuta.setLatLngs(coords);

            const ult = puntos[puntos.length - 1];
            ultimoPunto = ult;

            const textoPopup = `<strong>{{ $pedidoActivo->codigo_pedido }}</strong><br>Velocidad: ${ult.velocidad_kmh.toFixed(1)} km/h<br>Hora: ${ult.hora}`;
            if (!marcadorVehiculo) {
                marcadorVehiculo = L.marker([ult.latitud, ult.longitud]).addTo(mapa).bindPopup(textoPopup).openPopup();
            } else {
                marcadorVehiculo.setLatLng([ult.latitud, ult.longitud]).setPopupContent(textoPopup);
            }

            document.getElementById('kpiVelocidad').textContent = ult.velocidad_kmh.toFixed(1) + ' km/h';
            document.getElementById('kpiParada').textContent = ult.en_parada ? 'En parada' : 'En movimiento';
            document.getElementById('kpiHora').textContent = ult.hora || '--:--:--';
            document.getElementById('kpiTotal').textContent = puntos.length;
        }

        renderizarPuntos(puntosIniciales);

        // Polling periódico cada 8 segundos (RNF-03)
        setInterval(function () {
            fetch(urlDatos)
                .then(r => r.json())
                .then(data => {
                    if (data && data.puntos) {
                        renderizarPuntos(data.puntos);
                    }
                })
                .catch(() => {});
        }, 8000);

        function mostrarAviso(texto) {
            const box = document.getElementById('gpsLiveAlert');
            box.textContent = texto;
            box.classList.remove('hidden');
            setTimeout(() => box.classList.add('hidden'), 4000);
        }

        function enviarCoordenada(lat, lng, vel, parada) {
            fetch(urlRegistrar, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    pedido_id: pedidoId,
                    latitud: lat,
                    longitud: lng,
                    velocidad_kmh: vel,
                    en_parada: parada
                })
            })
            .then(r => r.json())
            .then(res => {
                if (res.ok) {
                    mostrarAviso('✓ Coordenada GPS guardada en MySQL (' + lat.toFixed(5) + ', ' + lng.toFixed(5) + ').');
                    fetch(urlDatos).then(r => r.json()).then(d => {
                        renderizarPuntos(d.puntos);
                        mapa.panTo([lat, lng]);
                    });
                }
            });
        }

        function transmitirGpsReal() {
            if (!navigator.geolocation) {
                alert('Tu navegador no soporta geolocalización.');
                return;
            }
            navigator.geolocation.getCurrentPosition(function (pos) {
                const vel = pos.coords.speed ? (pos.coords.speed * 3.6) : 25.0;
                enviarCoordenada(pos.coords.latitude, pos.coords.longitude, vel, false);
            }, function () {
                alert('No se pudo acceder al GPS del dispositivo.');
            });
        }

        function simularAvanceRuta() {
            const baseLat = ultimoPunto ? ultimoPunto.latitud : -3.9305;
            const baseLng = ultimoPunto ? ultimoPunto.longitud : -78.6675;
            const nuevaLat = baseLat - 0.0014;
            const nuevaLng = baseLng - 0.0016;
            const vel = Math.round((24 + Math.random() * 22) * 10) / 10;
            enviarCoordenada(nuevaLat, nuevaLng, vel, false);
        }
    </script>
    @endif
</body>
</html>
