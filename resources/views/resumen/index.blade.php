<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CALJIM — Resumen</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}?v={{ filemtime(public_path('css/estilos.css')) }}">
</head>
<body>
    <div class="dash-shell">
        @include('partials.sidebar')

        <div class="dash-main res-page-v2">
            <main class="dash-content res-content-v2">
                <!-- ENCABEZADO -->
                <div class="res-header-v2">
                    <h1 class="res-h1-v2">Resumen</h1>

                    <div class="res-period-controls">
                        <form action="{{ route('resumen.index') }}" method="GET" style="display:flex; align-items:center; gap:8px;">
                            <input
                                type="month"
                                name="periodo"
                                value="{{ $periodo === 'todo' ? $mesActualKey : $periodo }}"
                                class="res-period-select"
                                onchange="this.form.submit()"
                                aria-label="Seleccionar mes y año"
                            >
                        </form>
                        <a
                            href="{{ route('resumen.index', ['periodo' => 'todo']) }}"
                            class="res-period-all {{ $periodo === 'todo' ? 'active' : '' }}"
                        >
                            Todo
                        </a>
                    </div>
                </div>

                <!-- 4 TARJETAS KPI EN UNA FILA -->
                <section class="res-kpi-grid">
                    <article class="res-kpi-card">
                        <div class="res-kpi-label">Ingresos sin IVA</div>
                        <div class="res-kpi-val">${{ number_format($ingresosSinIva, 2, ',', '.') }}</div>
                        <div class="res-kpi-sub">Facturado y cobrado: ${{ number_format($facturadoCobrado, 2, ',', '.') }}</div>
                    </article>

                    <article class="res-kpi-card">
                        <div class="res-kpi-label">Egresos sin IVA</div>
                        <div class="res-kpi-val">${{ number_format($egresosTotales, 2, ',', '.') }}</div>
                        <div class="res-kpi-sub">
                            Mant. ${{ number_format($gastoMantenimiento, 2, ',', '.') }} (IVA ${{ number_format($gastoMantenimientoIva, 2, ',', '.') }}), nómina ${{ number_format($gastoNomina, 0, ',', '.') }}
                        </div>
                    </article>

                    <article class="res-kpi-card">
                        <div class="res-kpi-label">Resultado estimado</div>
                        <div class="res-kpi-val {{ $resultadoEstimado < 0 ? 'neg' : 'pos' }}">
                            {{ $resultadoEstimado < 0 ? '−$' . number_format(abs($resultadoEstimado), 2, ',', '.') : '$' . number_format($resultadoEstimado, 2, ',', '.') }}
                        </div>
                        <div class="res-kpi-sub">
                            {{ $resultadoEstimado < 0 ? 'Pérdida: egresos sobre ingresos' : 'Utilidad neta operativa' }}
                        </div>
                    </article>

                    <article class="res-kpi-card">
                        <div class="res-kpi-label">Pedidos activos</div>
                        <div class="res-kpi-val">{{ $pedidosActivosTotal }} de {{ $totalPedidos }}</div>
                        <div class="res-kpi-sub">Flota operativa: {{ $flotaOperativa }} de {{ $flotaTotal }}</div>
                    </article>
                </section>

                <!-- FILA INTERMEDIA: REQUIERE ATENCIÓN + PEDIDOS POR ESTADO -->
                <div class="res-mid-grid">
                    <section class="res-card">
                        <h2 class="res-card-title">Requiere atención</h2>

                        <div class="res-attn-list">
                            @if($pedidosPorAsignarCodigos->count() > 0)
                                <div class="res-attn-row">
                                    <div>
                                        <div class="res-attn-main">
                                            {{ $pedidosPorAsignarCodigos->count() }}
                                            {{ $pedidosPorAsignarCodigos->count() === 1 ? 'pedido por asignar' : 'pedidos por asignar' }}
                                        </div>
                                        <div class="res-attn-sub">{{ $pedidosPorAsignarCodigos->join(' y ') }}</div>
                                    </div>
                                    <a href="{{ route('pedidos.index', ['filtro' => 'por_asignar']) }}" class="res-attn-link">Asignar</a>
                                </div>
                            @endif

                            @if($mensajesSinLeer > 0)
                                <div class="res-attn-row">
                                    <div>
                                        <div class="res-attn-main">
                                            {{ $mensajesSinLeer }}
                                            {{ $mensajesSinLeer === 1 ? 'mensaje sin leer' : 'mensajes sin leer' }}
                                        </div>
                                        <div class="res-attn-sub">Mensajería</div>
                                    </div>
                                    <a href="{{ route('mensajes.index') }}" class="res-attn-link">Ver mensaje</a>
                                </div>
                            @endif

                            @if($resultadoEstimado < 0)
                                <div class="res-attn-row">
                                    <div>
                                        <div class="res-attn-main">Egresos mayores que ingresos</div>
                                        <div class="res-attn-sub">Principal gasto: {{ $principalGasto }}</div>
                                    </div>
                                    <a href="{{ route('flota.index') }}" class="res-attn-link">Ver detalle</a>
                                </div>
                            @endif

                            @if($materialesEnAlerta > 0)
                                <div class="res-attn-row">
                                    <div>
                                        <div class="res-attn-main">
                                            {{ $materialesEnAlerta }}
                                            {{ $materialesEnAlerta === 1 ? 'material bajo stock mínimo' : 'materiales bajo stock mínimo' }}
                                        </div>
                                        <div class="res-attn-sub">Inventario</div>
                                    </div>
                                    <a href="{{ route('inventario.index') }}" class="res-attn-link">Revisar</a>
                                </div>
                            @endif

                            @if($pedidosPorAsignarCodigos->count() === 0 && $mensajesSinLeer === 0 && $resultadoEstimado >= 0 && $materialesEnAlerta === 0)
                                <div class="res-attn-ok">Todo al día. No hay alertas pendientes en este período.</div>
                            @endif
                        </div>
                    </section>

                    <section class="res-card">
                        <h2 class="res-card-title">Pedidos por estado</h2>

                        <div class="res-hbar-list">
                            @foreach($barrasPedidos as $bp)
                                @php
                                    $pct = $bp['count'] > 0 ? max(8, round(($bp['count'] / $maxPedidoBar) * 100)) : 0;
                                @endphp
                                <div class="res-hbar-row">
                                    <span class="res-hbar-label">{{ $bp['label'] }}</span>
                                    <div class="res-hbar-track">
                                        @if($pct > 0)
                                            <div class="res-hbar-fill" style="width: {{ $pct }}%; background: {{ $bp['color'] }};"></div>
                                        @endif
                                    </div>
                                    <strong class="res-hbar-val">{{ $bp['count'] }}</strong>
                                </div>
                            @endforeach
                        </div>
                    </section>
                </div>

                <!-- STOCK DE MATERIALES (BARRAS HORIZONTALES + MARCA DE MÍNIMO) -->
                <section class="res-card">
                    <h2 class="res-card-title">Stock de materiales</h2>
                    <p class="res-card-sub">
                        La línea oscura marca el mínimo.
                        @if($materialesEnAlerta === 0)
                            Todos están por encima.
                        @else
                            {{ $materialesEnAlerta }} {{ $materialesEnAlerta === 1 ? 'está en alerta.' : 'están en alerta.' }}
                        @endif
                    </p>

                    <div class="res-stock-list">
                        @foreach($materiales as $mat)
                            @php
                                $sVal = (float) $mat->stock_m3;
                                $mVal = (float) $mat->stock_minimo_m3;
                                $sPct = min(100, max(2, round(($sVal / $maxStockRef) * 100, 1)));
                                $mPct = min(98, max(2, round(($mVal / $maxStockRef) * 100, 1)));
                                $enAlerta = $sVal <= $mVal;
                            @endphp
                            <div class="res-stock-row">
                                <span class="res-stock-name">{{ $mat->nombre }}</span>
                                <div class="res-stock-track">
                                    <div class="res-stock-fill {{ $enAlerta ? 'alerta' : '' }}" style="width: {{ $sPct }}%;"></div>
                                    <span class="res-stock-min-line" style="left: {{ $mPct }}%;" title="Mínimo: {{ rtrim(rtrim(number_format($mVal, 2), '0'), '.') }} m³"></span>
                                </div>
                                <strong class="res-stock-val">{{ rtrim(rtrim(number_format($sVal, 2), '0'), '.') }} m³</strong>
                            </div>
                        @endforeach
                    </div>
                </section>
            </main>
        </div>
    </div>
</body>
</html>
