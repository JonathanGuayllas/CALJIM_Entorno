<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CALJIM — Resumen Gerencial</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}?v={{ filemtime(public_path('css/estilos.css')) }}">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
</head>
<body>
    <div class="dash-shell">
        @include('partials.sidebar')

        <div class="dash-main">
            <header class="dash-topbar">
                <div>
                    <div class="dash-topbar-title">Resumen Gerencial</div>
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
                        <div class="dash-eyebrow">— ANALÍTICA FINANCIERA Y OPERATIVA (RF-12)</div>
                        <h1 class="dash-h1">Panel de control ejecutivo</h1>
                        <p class="dash-sub">Indicadores consolidados de facturación, nómina, mantenimiento de flota, pedidos e inventario en tiempo real.</p>
                    </div>

                    <div class="dash-header-actions">
                        <a href="{{ route('facturas.index') }}" class="btn-dash-primary" style="text-decoration:none;">Facturación ↗</a>
                        <a href="{{ route('mensajes.index') }}" class="btn-dash-outline" style="text-decoration:none;">
                            Mensajes ({{ $mensajesSinLeer }})
                        </a>
                    </div>
                </div>

                <div class="kpi-stats-grid">
                    <div class="kpi-stat-card">
                        <span class="kpi-stat-label">Ingresos facturados (IVA incl.)</span>
                        <span class="kpi-stat-val" style="color:#2563eb;">${{ number_format($ingresosFacturados, 2) }}</span>
                        <span class="kpi-stat-sub">Cobrado: ${{ number_format($ingresosCobrados, 2) }}</span>
                    </div>
                    <div class="kpi-stat-card">
                        <span class="kpi-stat-label">Egresos operativos</span>
                        <span class="kpi-stat-val" style="color:#b45309;">${{ number_format($egresosTotales, 2) }}</span>
                        <span class="kpi-stat-sub">Nómina ${{ number_format($gastoNomina, 2) }} · Mant. ${{ number_format($gastoMantenimiento, 2) }}</span>
                    </div>
                    <div class="kpi-stat-card">
                        <span class="kpi-stat-label">Utilidad neta estimada</span>
                        <span class="kpi-stat-val" style="color:{{ $utilidadEstimada >= 0 ? '#059669' : '#dc2626' }};">
                            ${{ number_format($utilidadEstimada, 2) }}
                        </span>
                        <span class="kpi-stat-sub">Balance ingresos vs. costos</span>
                    </div>
                    <div class="kpi-stat-card">
                        <span class="kpi-stat-label">Operación en campo</span>
                        <span class="kpi-stat-val">{{ $pedidosActivos }} / {{ $totalPedidos }}</span>
                        <span class="kpi-stat-sub">Pedidos activos · Flota operativa {{ $flotaOperativa }}/{{ $flotaTotal }}</span>
                    </div>
                </div>

                <div class="chart-grid-2">
                    <section class="inv-card">
                        <div class="inv-card-top">
                            <h2 class="inv-card-title">Balance financiero (USD)</h2>
                            <span class="inv-count">Chart.js · En vivo</span>
                        </div>
                        <div class="chart-box">
                            <canvas id="chartFinanciero"></canvas>
                        </div>
                    </section>

                    <section class="inv-card">
                        <div class="inv-card-top">
                            <h2 class="inv-card-title">Pedidos por estado</h2>
                            <span class="inv-count">{{ $totalPedidos }} totales</span>
                        </div>
                        <div class="chart-box">
                            <canvas id="chartPedidos"></canvas>
                        </div>
                    </section>
                </div>

                <section class="inv-card">
                    <div class="inv-card-top">
                        <h2 class="inv-card-title">Disponibilidad de materiales pétreos vs. stock mínimo (m³)</h2>
                        <span class="inv-count">Control de inventario</span>
                    </div>
                    <div class="chart-box">
                        <canvas id="chartMateriales"></canvas>
                    </div>
                </section>
            </main>
        </div>
    </div>

    <script>
        const finData = @json($chartFinanciero);
        const pedData = @json($chartPedidos);
        const matData = @json($chartMateriales);

        new Chart(document.getElementById('chartFinanciero'), {
            type: 'bar',
            data: {
                labels: finData.labels,
                datasets: [{
                    label: 'USD ($)',
                    data: finData.values,
                    backgroundColor: ['#2563eb', '#f59e0b', '#ef4444', '#10b981'],
                    borderRadius: 8,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });

        new Chart(document.getElementById('chartPedidos'), {
            type: 'doughnut',
            data: {
                labels: pedData.labels,
                datasets: [{
                    data: pedData.values,
                    backgroundColor: ['#f59e0b', '#6366f1', '#2563eb', '#10b981', '#94a3b8'],
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });

        new Chart(document.getElementById('chartMateriales'), {
            type: 'bar',
            data: {
                labels: matData.labels,
                datasets: [
                    {
                        label: 'Stock actual (m³)',
                        data: matData.stocks,
                        backgroundColor: '#2563eb',
                        borderRadius: 6,
                    },
                    {
                        label: 'Stock mínimo (m³)',
                        data: matData.minimos,
                        backgroundColor: '#cbd5e1',
                        borderRadius: 6,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true } }
            }
        });
    </script>
</body>
</html>
