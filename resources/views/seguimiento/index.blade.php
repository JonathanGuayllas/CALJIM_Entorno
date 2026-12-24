<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>CALJIM — {{ $usuario->rol === 'admin' ? 'Rastreo GPS' : ($usuario->rol === 'operario' ? 'Ruta GPS' : 'Seguimiento') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}?v={{ filemtime(public_path('css/estilos.css')) }}">
</head>
<body>
    <div class="dash-shell" data-node-id="223:2721">
        @include('partials.sidebar')

        <div class="dash-main gps-page-v2">
            <main class="dash-content gps-content-v2">
                @php
                    $tituloSeccion = $usuario->rol === 'admin'
                        ? 'Rastreo GPS'
                        : ($usuario->rol === 'operario' ? 'Ruta GPS' : 'Seguimiento');

                    $etiquetasEstado = [
                        'solicitado' => ['Solicitado', 'low'],
                        'programado' => ['Programado', 'info'],
                        'confirmado' => ['Confirmado', 'info'],
                        'cargado' => ['Cargado', 'purple'],
                        'en_transito' => ['En tránsito', 'info'],
                        'en_ruta' => ['En tránsito', 'info'],
                        'entregado' => ['Entregado', 'ok'],
                        'cancelado' => ['Cancelado', 'out'],
                    ];
                @endphp

                <div class="gps-header-v2">
                    <h1 class="gps-h1-v2">{{ $tituloSeccion }}</h1>

                    <div class="gps-sync-indicator" id="gpsSyncText">
                        <span class="gps-sync-dot"></span>
                        <span>Actualizado hace <strong id="gpsSecondsAgo">0</strong> s</span>
                    </div>
                </div>

                @if(session('exito'))
                    <div class="dash-alert-ok">{{ session('exito') }}</div>
                @endif
                <div id="gpsLiveAlert" class="dash-alert-ok hidden"></div>

                <div class="gps-shell-v2">
                    <!-- COLUMNA IZQUIERDA: FILTROS Y LISTA -->
                    <section class="gps-left-v2">
                        <div class="gps-filters-row">
                            <a
                                href="{{ route('seguimiento.index', ['filtro' => 'en_transito']) }}"
                                class="gps-filter-btn {{ $filtroActivo === 'en_transito' ? 'active' : '' }}"
                            >
                                En tránsito
                            </a>
                            <a
                                href="{{ route('seguimiento.index', ['filtro' => 'por_asignar']) }}"
                                class="gps-filter-btn {{ $filtroActivo === 'por_asignar' ? 'active' : '' }}"
                            >
                                {{ $usuario->rol === 'admin' ? 'Por asignar' : 'Programados' }}
                            </a>
                            <a
                                href="{{ route('seguimiento.index', ['filtro' => 'todos']) }}"
                                class="gps-filter-btn {{ $filtroActivo === 'todos' ? 'active' : '' }}"
                            >
                                Todos
                            </a>
                        </div>

                        <div class="gps-orders-list-v2">
                            @forelse($pedidos as $p)
                                @php
                                    $matDet = $p->detallesMateriales->first();
                                    $maqDet = $p->detallesMaquinarias->first();
                                    $desc = $matDet
                                        ? ($matDet->material?->nombre . ' (' . rtrim(rtrim(number_format($matDet->volumen_m3, 2), '0'), '.') . ' m³)')
                                        : ($maqDet ? ($maqDet->maquinaria?->nombre . ' (' . rtrim(rtrim(number_format($maqDet->horas_alquiler, 2), '0'), '.') . ' h)') : 'Servicio');
                                    [$estLbl, $estCls] = $etiquetasEstado[$p->estado] ?? ['Solicitado', 'low'];
                                @endphp
                                <a
                                    href="{{ route('seguimiento.index', ['filtro' => $filtroActivo, 'pedido_id' => $p->id]) }}"
                                    class="gps-order-card-v2 {{ $pedidoActivo && $pedidoActivo->id === $p->id ? 'active' : '' }}"
                                >
                                    <span class="gps-order-state {{ $estCls }}">● {{ $estLbl }}</span>
                                    <div class="gps-order-title-v2">{{ $p->codigo_pedido }} · {{ $desc }}</div>
                                    <div class="gps-order-addr-v2">{{ $p->direccion_entrega }}</div>
                                </a>
                            @empty
                                <div class="gps-empty-list">
                                    No hay pedidos en este filtro.
                                </div>
                            @endforelse
                        </div>

                        <p class="gps-filter-note">
                            Los pedidos solicitados y cancelados están en los otros filtros.
                        </p>
                    </section>

                    <!-- COLUMNA DERECHA: TARJETA UNIFICADA (DATOS + MAPA + HISTORIAL PLEGADO) -->
                    <section class="gps-right-v2">
                        @if($pedidoActivo)
                            @php
                                $ultimoPunto = $historialGps->last();
                                $velocidadActual = $ultimoPunto ? number_format((float) $ultimoPunto->velocidad_kmh, 0) . ' km/h' : '0 km/h';
                                $nombreConductor = $pedidoActivo->operario?->nombre_completo ?? 'Por asignar';
                                $nombreUnidad = $pedidoActivo->transporte?->nombre ?? 'Sin asignar';
                            @endphp
                            <div class="gps-card-v2">
                                <!-- BARRA SUPERIOR: HORA DE LLEGADA GRANDE + CONDUCTOR + UNIDAD + VELOCIDAD + ACCIÓN -->
                                <div class="gps-telemetry-bar">
                                    <div class="gps-eta-block">
                                        <span class="gps-meta-label">Llegada estimada</span>
                                        <strong class="gps-eta-val" id="kpiEta">{{ $horaLlegadaEstimada }}</strong>
                                    </div>

                                    <div class="gps-meta-block">
                                        <span class="gps-meta-label">Conductor</span>
                                        <strong class="gps-meta-val">{{ $nombreConductor }}</strong>
                                    </div>

                                    <div class="gps-meta-block">
                                        <span class="gps-meta-label">Unidad</span>
                                        <strong class="gps-meta-val">{{ $nombreUnidad }}</strong>
                                    </div>

                                    <div class="gps-meta-block">
                                        <span class="gps-meta-label">Velocidad</span>
                                        <strong class="gps-meta-val" id="kpiVelocidad">{{ $velocidadActual }}</strong>
                                    </div>

                                    <div class="gps-action-block">
                                        @if($usuario->rol === 'operario')
                                            <button type="button" class="btn-gps-outline-v2" onclick="transmitirGpsReal()">
                                                Transmitir GPS
                                            </button>
                                            <button type="button" class="btn-gps-primary-v2" onclick="simularAvanceRuta()">
                                                Simular avance
                                            </button>
                                        @else
                                            @if($pedidoActivo->operario_id)
                                                <a
                                                    href="{{ route('mensajes.index', ['destinatario_id' => $pedidoActivo->operario_id, 'pedido_id' => $pedidoActivo->id]) }}"
                                                    class="btn-gps-primary-v2"
                                                >
                                                    Contactar conductor
                                                </a>
                                            @else
                                                <button type="button" class="btn-gps-primary-v2 disabled" disabled title="Aún no hay conductor asignado">
                                                    Contactar conductor
                                                </button>
                                            @endif
                                        @endif
                                    </div>
                                </div>

                                <!-- MAPA CENTRADO EN LA RUTA -->
                                <div class="gps-map-wrapper-v2">
                                    <div id="mapaCaljim" class="gps-map-v2"></div>
                                    <div class="gps-layer-float">
                                        <button type="button" id="btnCapaOsm" class="gps-layer-pill active" onclick="cambiarCapaMapa('osm')">Vial</button>
                                        <button type="button" id="btnCapaSat" class="gps-layer-pill" onclick="cambiarCapaMapa('sat')">Satelital</button>
                                    </div>
                                </div>

                                <!-- HISTORIAL PLEGADO -->
                                <details class="gps-history-details">
                                    <summary class="gps-history-summary">Historial del recorrido</summary>
                                    <div class="gps-history-body">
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
                                                            <td><span class="inv-code">{{ number_format((float) $pt->latitud, 6) }}</span></td>
                                                            <td><span class="inv-code">{{ number_format((float) $pt->longitud, 6) }}</span></td>
                                                            <td>{{ number_format((float) $pt->velocidad_kmh, 1) }} km/h</td>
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
                                                            <td colspan="5" style="text-align:center; color:#7b8799; padding:20px;">
                                                                Aún no hay coordenadas registradas para este pedido.
                                                            </td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </details>
                            </div>
                        @else
                            <div class="gps-card-v2 gps-empty-card">
                                <p>No hay pedidos seleccionados en este filtro. Cambia a <strong>Todos</strong> para ver el resto.</p>
                            </div>
                        @endif
                    </section>
                </div>
            </main>
        </div>
    </div>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>

    @if($pedidoActivo)
    <script>
        const pedidoId = {{ $pedidoActivo->id }};
        const codigoPedido = @json($pedidoActivo->codigo_pedido);
        const direccionDestino = @json($pedidoActivo->direccion_entrega);
        const urlDatos = "{{ route('seguimiento.datos', $pedidoActivo) }}";
        const urlRegistrar = "{{ route('seguimiento.registrar') }}";
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        const puntosIniciales = @json($puntosIniciales);

        const destinoLatRaw = {{ $pedidoActivo->latitud_destino !== null ? (float) $pedidoActivo->latitud_destino : 'null' }};
        const destinoLngRaw = {{ $pedidoActivo->longitud_destino !== null ? (float) $pedidoActivo->longitud_destino : 'null' }};

        // Fallback realista en Paquisha si el pedido no tiene coordenadas de destino guardadas
        const destinoCoord = (destinoLatRaw !== null && destinoLngRaw !== null)
            ? [destinoLatRaw, destinoLngRaw]
            : [-3.9362, -78.6745];

        const mapa = L.map('mapaCaljim', { zoomControl: true }).setView(destinoCoord, 14);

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

        function crearIconoPunto(clase) {
            if (clase === 'destino') {
                return L.divIcon({
                    className: 'gps-pin-wrap',
                    html: `<svg class="gps-pin-svg" viewBox="0 0 24 32" width="30" height="40" aria-label="Destino">
                        <path d="M12 0C5.37 0 0 5.37 0 12c0 8.5 12 20 12 20s12-11.5 12-20C24 5.37 18.63 0 12 0z" fill="#EA4335" stroke="#ffffff" stroke-width="1.4"/>
                        <circle cx="12" cy="11.5" r="4.5" fill="#B31412"/>
                    </svg>`,
                    iconSize: [30, 40],
                    iconAnchor: [15, 38],
                    tooltipAnchor: [0, -34],
                });
            }
            if (clase === 'origen') {
                return L.divIcon({
                    className: 'gps-pin-wrap',
                    html: `<svg class="gps-pin-svg" viewBox="0 0 24 32" width="26" height="34" aria-label="Origen">
                        <path d="M12 0C5.37 0 0 5.37 0 12c0 8.5 12 20 12 20s12-11.5 12-20C24 5.37 18.63 0 12 0z" fill="#0F172A" stroke="#ffffff" stroke-width="1.4"/>
                        <circle cx="12" cy="11.5" r="4.2" fill="#FFFFFF"/>
                    </svg>`,
                    iconSize: [26, 34],
                    iconAnchor: [13, 32],
                    tooltipAnchor: [0, 4],
                });
            }
            return L.divIcon({
                className: 'gps-pin-wrap',
                html: `<span class="gps-pin-truck" aria-label="Vehículo">
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/>
                        <path d="M15 18H9"/>
                        <path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.624l-3.48-4.35A1 1 0 0 0 17.52 8H14"/>
                        <circle cx="17" cy="18" r="2"/>
                        <circle cx="7" cy="18" r="2"/>
                    </svg>
                </span>`,
                iconSize: [32, 32],
                iconAnchor: [16, 16],
                tooltipAnchor: [0, 14],
            });
        }

        const lineaRecorrida = L.polyline([], { color: '#2f58d8', weight: 5, opacity: 0.95 }).addTo(mapa);
        const lineaPendiente = L.polyline([], { color: '#2f58d8', weight: 4, opacity: 0.78, dashArray: '8, 10' }).addTo(mapa);

        let marcadorOrigen = null;
        let marcadorVehiculo = null;
        let marcadorDestino = null;
        let ultimoPunto = null;
        let ajusteInicialHecho = false;
        let segundosDesdeSync = 0;
        const cacheRutasViales = new Map();

        setInterval(() => {
            segundosDesdeSync += 1;
            const el = document.getElementById('gpsSecondsAgo');
            if (el) el.textContent = segundosDesdeSync;
        }, 1000);

        async function obtenerRutaVial(desde, hasta) {
            const key = `${desde[0].toFixed(5)},${desde[1].toFixed(5)}->${hasta[0].toFixed(5)},${hasta[1].toFixed(5)}`;
            if (cacheRutasViales.has(key)) {
                return cacheRutasViales.get(key);
            }
            try {
                const url = `https://router.project-osrm.org/route/v1/driving/${desde[1]},${desde[0]};${hasta[1]},${hasta[0]}?overview=full&geometries=geojson`;
                const resp = await fetch(url);
                if (resp.ok) {
                    const data = await resp.json();
                    const coords = data?.routes?.[0]?.geometry?.coordinates;
                    if (Array.isArray(coords) && coords.length >= 2) {
                        const latLngs = coords.map(c => [c[1], c[0]]);
                        cacheRutasViales.set(key, latLngs);
                        return latLngs;
                    }
                }
            } catch (e) {
                // Fallback a línea directa si no hay conexión con OSRM
            }
            return [desde, hasta];
        }

        async function renderizarRuta(puntos) {
            const lista = Array.isArray(puntos) ? puntos : [];
            let boundsCoords = [destinoCoord];

            if (!marcadorDestino) {
                marcadorDestino = L.marker(destinoCoord, { icon: crearIconoPunto('destino') })
                    .addTo(mapa)
                    .bindTooltip('Destino: ' + direccionDestino, { permanent: true, direction: 'top', offset: [0, -2], className: 'gps-pin-label' });
            }

            if (lista.length > 0) {
                const coordsRecorridas = lista.map(p => [p.latitud, p.longitud]);
                const origen = coordsRecorridas[0];
                const actual = coordsRecorridas[coordsRecorridas.length - 1];
                ultimoPunto = lista[lista.length - 1];

                if (!marcadorOrigen) {
                    marcadorOrigen = L.marker(origen, { icon: crearIconoPunto('origen') })
                        .addTo(mapa)
                        .bindTooltip('Origen', { permanent: true, direction: 'bottom', offset: [0, 2], className: 'gps-pin-label' });
                } else {
                    marcadorOrigen.setLatLng(origen);
                }

                if (!marcadorVehiculo) {
                    marcadorVehiculo = L.marker(actual, { icon: crearIconoPunto('actual') })
                        .addTo(mapa)
                        .bindTooltip(codigoPedido, { permanent: true, direction: 'bottom', offset: [0, 4], className: 'gps-pin-label' });
                } else {
                    marcadorVehiculo.setLatLng(actual);
                }

                const elVel = document.getElementById('kpiVelocidad');
                if (elVel) elVel.textContent = Math.round(ultimoPunto.velocidad_kmh) + ' km/h';

                const tramoPendiente = await obtenerRutaVial(actual, destinoCoord);
                lineaPendiente.setLatLngs(tramoPendiente);
                boundsCoords = boundsCoords.concat(tramoPendiente);

                if (coordsRecorridas.length >= 2) {
                    const tramoRecorrido = await obtenerRutaVial(origen, actual);
                    lineaRecorrida.setLatLngs(tramoRecorrido);
                    boundsCoords = boundsCoords.concat(tramoRecorrido);
                } else {
                    lineaRecorrida.setLatLngs(coordsRecorridas);
                    boundsCoords = boundsCoords.concat(coordsRecorridas);
                }
            } else {
                const origenDefault = [-3.9278, -78.6642];
                if (!marcadorOrigen) {
                    marcadorOrigen = L.marker(origenDefault, { icon: crearIconoPunto('origen') })
                        .addTo(mapa)
                        .bindTooltip('Origen', { permanent: true, direction: 'bottom', offset: [0, 2], className: 'gps-pin-label' });
                }
                lineaRecorrida.setLatLngs([]);
                const tramoPendiente = await obtenerRutaVial(origenDefault, destinoCoord);
                lineaPendiente.setLatLngs(tramoPendiente);
                boundsCoords = boundsCoords.concat(tramoPendiente);
            }

            if (!ajusteInicialHecho && boundsCoords.length >= 2) {
                mapa.fitBounds(boundsCoords, { padding: [45, 55] });
                ajusteInicialHecho = true;
            }
        }

        function actualizarTablaHistorial(puntos) {
            const body = document.getElementById('tablaAuditoriaBody');
            if (!body || !Array.isArray(puntos) || puntos.length === 0) return;

            const filas = [...puntos].reverse().map(pt => `
                <tr>
                    <td><strong>${pt.hora || '--:--:--'}</strong></td>
                    <td><span class="inv-code">${Number(pt.latitud).toFixed(6)}</span></td>
                    <td><span class="inv-code">${Number(pt.longitud).toFixed(6)}</span></td>
                    <td>${Number(pt.velocidad_kmh).toFixed(1)} km/h</td>
                    <td>${pt.en_parada ? '<span class="inv-badge low">● En parada</span>' : '<span class="inv-badge ok">● En movimiento</span>'}</td>
                </tr>
            `).join('');
            body.innerHTML = filas;
        }

        renderizarRuta(puntosIniciales);

        // Polling periódico cada 8 segundos
        setInterval(function () {
            fetch(urlDatos)
                .then(r => r.json())
                .then(data => {
                    if (data && data.puntos) {
                        segundosDesdeSync = 0;
                        renderizarRuta(data.puntos);
                        actualizarTablaHistorial(data.puntos);
                    }
                })
                .catch(() => {});
        }, 8000);

        function mostrarAviso(texto) {
            const box = document.getElementById('gpsLiveAlert');
            if (!box) return;
            box.textContent = texto;
            box.classList.remove('hidden');
            setTimeout(() => box.classList.add('hidden'), 3500);
        }

        function enviarCoordenada(lat, lng, vel, enParada) {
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
                    en_parada: enParada
                })
            })
            .then(r => r.json())
            .then(data => {
                if (data && data.ok) {
                    segundosDesdeSync = 0;
                    fetch(urlDatos).then(r => r.json()).then(d => {
                        if (d && d.puntos) {
                            renderizarRuta(d.puntos);
                            actualizarTablaHistorial(d.puntos);
                        }
                    });
                    mostrarAviso('Coordenada registrada en la ruta.');
                }
            })
            .catch(() => mostrarAviso('No se pudo registrar la coordenada.'));
        }

        function transmitirGpsReal() {
            if (!navigator.geolocation) {
                mostrarAviso('Tu navegador no soporta geolocalización GPS.');
                return;
            }
            navigator.geolocation.getCurrentPosition(
                pos => {
                    const vel = pos.coords.speed ? Math.max(0, pos.coords.speed * 3.6) : 0;
                    enviarCoordenada(pos.coords.latitude, pos.coords.longitude, vel, vel < 1);
                },
                () => mostrarAviso('Permiso de ubicación denegado o no disponible.')
            );
        }

        function simularAvanceRuta() {
            const base = ultimoPunto
                ? [ultimoPunto.latitud, ultimoPunto.longitud]
                : [-3.9278, -78.6642];
            const nuevoLat = base[0] + (destinoCoord[0] - base[0]) * 0.25;
            const nuevoLng = base[1] + (destinoCoord[1] - base[1]) * 0.25;
            const vel = 24 + Math.random() * 18;
            enviarCoordenada(nuevoLat, nuevoLng, vel, false);
        }
    </script>
    @endif
</body>
</html>
