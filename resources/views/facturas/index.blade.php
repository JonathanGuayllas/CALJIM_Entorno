<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CALJIM — {{ $esAdmin ? 'Facturación' : 'Mis facturas' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}?v={{ filemtime(public_path('css/estilos.css')) }}">
</head>
<body>
    <div class="dash-shell">
        @include('partials.sidebar')

        <div class="dash-main fac-page-v2">
            <main class="fac-content-v2">
                <header class="fac-header-v2">
                    <h1 class="fac-h1-v2">{{ $esAdmin ? 'Facturación' : 'Mis facturas' }}</h1>
                    <a href="{{ route('facturas.csv') }}" class="btn-ped-export">Exportar</a>
                </header>

                @if(session('status'))
                    <div class="dash-alert-ok" style="margin-bottom:16px;">{{ session('status') }}</div>
                @endif
                @if($errors->any())
                    <div class="auth-alert auth-alert-error" style="margin-bottom:16px;">{{ $errors->first() }}</div>
                @endif

                <section class="fac-kpi-grid" aria-label="Resumen de facturación">
                    <article class="fac-kpi-card">
                        <span class="fac-kpi-label">Total facturado</span>
                        <strong class="fac-kpi-val">${{ number_format($totalFacturado, 2, ',', '.') }}</strong>
                    </article>
                    <article class="fac-kpi-card">
                        <span class="fac-kpi-label">{{ $esAdmin ? 'Pendiente de cobro' : 'Pendiente de pago' }}</span>
                        <strong class="fac-kpi-val {{ $pendienteCobro > 0 ? 'warn' : '' }}">${{ number_format($pendienteCobro, 2, ',', '.') }}</strong>
                    </article>
                    <article class="fac-kpi-card">
                        <span class="fac-kpi-label">{{ $esAdmin ? 'Pedidos por facturar' : 'Comprobantes emitidos' }}</span>
                        <strong class="fac-kpi-val">{{ $esAdmin ? $pedidosPendientes->count() : $conteoTodas }}</strong>
                    </article>
                </section>

                <div class="fac-layout-v2 {{ $esAdmin ? '' : 'is-full' }}">
                    <section class="fac-card-v2">
                        <div class="fac-toolbar-v2">
                            <nav class="fac-pills" aria-label="Filtrar facturas por estado">
                                <a href="{{ route('facturas.index', array_filter(['estado' => 'todas', 'buscar' => $buscar])) }}"
                                   class="fac-pill {{ $estadoFiltro === 'todas' ? 'active' : '' }}">
                                    Todas ({{ $conteoTodas }})
                                </a>
                                <a href="{{ route('facturas.index', array_filter(['estado' => 'pendiente', 'buscar' => $buscar])) }}"
                                   class="fac-pill {{ $estadoFiltro === 'pendiente' ? 'active' : '' }}">
                                    Pendientes ({{ $conteoPendientes }})
                                </a>
                                <a href="{{ route('facturas.index', array_filter(['estado' => 'pagada', 'buscar' => $buscar])) }}"
                                   class="fac-pill {{ $estadoFiltro === 'pagada' ? 'active' : '' }}">
                                    Pagadas ({{ $conteoPagadas }})
                                </a>
                                @if($conteoAnuladas > 0)
                                    <a href="{{ route('facturas.index', array_filter(['estado' => 'anulada', 'buscar' => $buscar])) }}"
                                       class="fac-pill {{ $estadoFiltro === 'anulada' ? 'active' : '' }}">
                                        Anuladas ({{ $conteoAnuladas }})
                                    </a>
                                @endif
                            </nav>

                            <form method="GET" action="{{ route('facturas.index') }}" class="fac-search-form">
                                @if($estadoFiltro !== 'todas')
                                    <input type="hidden" name="estado" value="{{ $estadoFiltro }}">
                                @endif
                                <input type="search" name="buscar" value="{{ $buscar }}" class="fac-search-input" placeholder="Buscar factura o cliente">
                            </form>
                        </div>

                        <div class="inv-table-wrap">
                            <table class="fac-table-v2">
                                <thead>
                                    <tr>
                                        <th>Factura</th>
                                        <th>Pedido</th>
                                        <th class="num">Subtotal</th>
                                        <th class="num">Total</th>
                                        <th>Estado</th>
                                        <th aria-label="Acciones"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($facturas as $fac)
                                        @php
                                            $subtotal = (float) $fac->subtotal_materiales + (float) $fac->subtotal_maquinaria + (float) $fac->costo_flete;
                                            $sufijo = strlen($fac->numero_factura) > 6 ? '...' . substr($fac->numero_factura, -6) : $fac->numero_factura;
                                        @endphp
                                        <tr>
                                            <td>
                                                <div class="fac-cell-main" title="{{ $fac->numero_factura }}">{{ $sufijo }}</div>
                                                <div class="fac-cell-sub">{{ $fac->fecha_emision?->format('d/m/Y') }}</div>
                                            </td>
                                            <td>
                                                <div class="fac-cell-main">{{ $fac->pedido?->codigo_pedido ?? '—' }}</div>
                                                <div class="fac-cell-sub">{{ $fac->pedido?->cliente?->nombre_completo ?? 'Cliente' }}</div>
                                            </td>
                                            <td class="num">
                                                <div class="fac-cell-val">${{ number_format($subtotal, 2, ',', '.') }}</div>
                                                <div class="fac-cell-sub">IVA ${{ number_format((float) $fac->monto_iva, 2, ',', '.') }}</div>
                                            </td>
                                            <td class="num">
                                                <strong class="fac-cell-total">${{ number_format((float) $fac->total_pagar, 2, ',', '.') }}</strong>
                                            </td>
                                            <td>
                                                <span class="fac-dot-status {{ $fac->estado_pago }}">
                                                    {{ ucfirst($fac->estado_pago) }}
                                                </span>
                                            </td>
                                            <td>
                                                <div class="fac-row-actions">
                                                    @if($esAdmin && $fac->estado_pago === 'pendiente')
                                                        <form action="{{ route('facturas.update', $fac) }}" method="POST"
                                                              onsubmit="return confirm('¿Confirmas registrar el pago de la factura {{ $fac->numero_factura }}?');">
                                                            @csrf
                                                            @method('PATCH')
                                                            <input type="hidden" name="estado_pago" value="pagada">
                                                            <button type="submit" class="btn-fac-pay">Registrar pago</button>
                                                        </form>
                                                    @endif
                                                    <a href="{{ route('facturas.pdf', $fac) }}" class="btn-fac-pdf">PDF</a>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="fac-empty-cell">
                                                No se encontraron facturas con el filtro actual.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </section>

                    @if($esAdmin)
                        <aside class="fac-panel-v2">
                            <h2 class="fac-panel-title">Nueva factura</h2>

                            @if($pedidosPendientes->isEmpty())
                                <div class="fac-empty-panel">
                                    <p>No hay pedidos entregados por facturar.</p>
                                    <a href="{{ route('pedidos.index') }}" class="btn-ped-link">Ver pedidos</a>
                                </div>
                            @else
                                <form id="formNuevaFactura" action="{{ route('facturas.store') }}" method="POST" class="fac-panel-form">
                                    @csrf
                                    <div class="ped-field">
                                        <label for="pedido_id" class="ped-label">Pedido</label>
                                        <select id="pedido_id" name="pedido_id" class="ped-select" required>
                                            @foreach($pedidosPendientes as $ped)
                                                <option value="{{ $ped->id }}">
                                                    {{ $ped->codigo_pedido }}, {{ $ped->cliente?->nombre_completo }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="fac-breakdown-box" aria-live="polite">
                                        <div id="facBreakdownLines"></div>
                                        <div class="fac-breakdown-row">
                                            <span>IVA 15 %</span>
                                            <span id="facBreakdownIva">$0,00</span>
                                        </div>
                                        <div class="fac-breakdown-total">
                                            <span>Total</span>
                                            <strong id="facBreakdownTotal">$0,00</strong>
                                        </div>
                                    </div>

                                    <label class="fac-check-row">
                                        <input type="checkbox" name="ya_pagada" value="1">
                                        <span>Ya fue pagada</span>
                                    </label>

                                    <button type="submit" class="btn-ped-primary">Revisar y emitir</button>
                                </form>
                            @endif
                        </aside>
                    @endif
                </div>
            </main>
        </div>
    </div>

    @if($esAdmin && $pedidosPendientes->isNotEmpty())
        <script>
            (function () {
                const desgloses = @json($pedidosDesglose);
                const select = document.getElementById('pedido_id');
                const linesEl = document.getElementById('facBreakdownLines');
                const ivaEl = document.getElementById('facBreakdownIva');
                const totalEl = document.getElementById('facBreakdownTotal');
                const form = document.getElementById('formNuevaFactura');

                function fmt(val) {
                    return '$' + Number(val || 0).toLocaleString('es-EC', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                }

                function actualizar() {
                    const data = desgloses[select.value];
                    if (!data) return;
                    linesEl.innerHTML = '';
                    (data.lineas || []).forEach(function (item) {
                        const row = document.createElement('div');
                        row.className = 'fac-breakdown-row';
                        const lbl = document.createElement('span');
                        lbl.textContent = item.label;
                        const amt = document.createElement('span');
                        amt.textContent = fmt(item.monto);
                        row.appendChild(lbl);
                        row.appendChild(amt);
                        linesEl.appendChild(row);
                    });
                    ivaEl.textContent = fmt(data.iva);
                    totalEl.textContent = fmt(data.total);
                }

                select.addEventListener('change', actualizar);
                actualizar();

                form.addEventListener('submit', function (e) {
                    const data = desgloses[select.value];
                    if (!data) return;
                    const ok = confirm('¿Emitir factura para ' + data.codigo + ' (' + data.cliente + ') por un total de ' + fmt(data.total) + '?');
                    if (!ok) e.preventDefault();
                });
            })();
        </script>
    @endif
</body>
</html>
