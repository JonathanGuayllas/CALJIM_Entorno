<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CALJIM — Facturación Electrónica</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}?v={{ filemtime(public_path('css/estilos.css')) }}">
</head>
<body>
    <div class="dash-shell">
        @include('partials.sidebar')

        <div class="dash-main">
            <header class="dash-topbar">
                <div>
                    <div class="dash-topbar-title">{{ $esAdmin ? 'Facturación electrónica' : 'Mis facturas' }}</div>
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
                        <div class="dash-eyebrow">— COMPROBANTES Y TRIBUTACIÓN (RF-11)</div>
                        <h1 class="dash-h1">{{ $esAdmin ? 'Gestión de facturas e IVA (15%)' : 'Historial de facturas emitidas' }}</h1>
                        <p class="dash-sub">Desglose de materiales, alquiler de maquinaria, flete, cálculo de IVA 15% y descarga de comprobantes PDF.</p>
                    </div>
                </div>

                @if(session('status'))
                    <div class="auth-alert auth-alert-success">{{ session('status') }}</div>
                @endif
                @if($errors->any())
                    <div class="auth-alert auth-alert-error">{{ $errors->first() }}</div>
                @endif

                @if($esAdmin)
                    <section class="inv-card">
                        <div class="inv-card-top">
                            <h2 class="inv-card-title">Emitir nueva factura desde pedido</h2>
                            <span class="inv-count">{{ $pedidosPendientes->count() }} por facturar</span>
                        </div>

                        @if($pedidosPendientes->isEmpty())
                            <p class="dash-sub">Todos los pedidos activos ya cuentan con factura emitida.</p>
                        @else
                            <form action="{{ route('facturas.store') }}" method="POST" class="jornada-liq-form">
                                @csrf
                                <div class="auth-field" style="flex:2; min-width:240px;">
                                    <label for="pedido_id" class="auth-label">Pedido a facturar</label>
                                    <select id="pedido_id" name="pedido_id" class="mat-input" required>
                                        @foreach($pedidosPendientes as $ped)
                                            @php
                                                $base = $ped->totalReferencial();
                                                $totalEst = $base * 1.15;
                                            @endphp
                                            <option value="{{ $ped->id }}">
                                                {{ $ped->codigo_pedido }} · {{ $ped->cliente?->nombre_completo }} · Total c/IVA ${{ number_format($totalEst, 2) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="auth-field" style="flex:1; min-width:160px;">
                                    <label for="estado_pago" class="auth-label">Estado inicial</label>
                                    <select id="estado_pago" name="estado_pago" class="mat-input">
                                        <option value="pendiente">Pendiente de cobro</option>
                                        <option value="pagada">Pagada</option>
                                    </select>
                                </div>
                                <button type="submit" class="btn-dash-primary">Generar factura (15% IVA)</button>
                            </form>
                        @endif
                    </section>
                @endif

                <section class="inv-card">
                    <div class="inv-card-top">
                        <h2 class="inv-card-title">Comprobantes electrónicos emitidos</h2>
                        <span class="inv-count">{{ $facturas->count() }} {{ $facturas->count() === 1 ? 'factura' : 'facturas' }}</span>
                    </div>

                    <div class="inv-table-wrap">
                        <table class="inv-table">
                            <thead>
                                <tr>
                                    <th>N° Factura</th>
                                    <th>Pedido / Cliente</th>
                                    <th>Fecha emisión</th>
                                    <th>Subtotal</th>
                                    <th>IVA (15%)</th>
                                    <th>Total a pagar</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($facturas as $fac)
                                    @php
                                        $subtotal = (float) $fac->subtotal_materiales + (float) $fac->subtotal_maquinaria + (float) $fac->costo_flete;
                                    @endphp
                                    <tr>
                                        <td><strong>{{ $fac->numero_factura }}</strong></td>
                                        <td>
                                            <div><strong>{{ $fac->pedido?->codigo_pedido }}</strong></div>
                                            <div style="font-size:11px; color:#64748b;">{{ $fac->pedido?->cliente?->nombre_completo }}</div>
                                        </td>
                                        <td>{{ $fac->fecha_emision?->format('d/m/Y H:i') }}</td>
                                        <td>${{ number_format($subtotal, 2) }}</td>
                                        <td>${{ number_format((float) $fac->monto_iva, 2) }}</td>
                                        <td><strong style="color:#059669;">${{ number_format((float) $fac->total_pagar, 2) }}</strong></td>
                                        <td>
                                            <span class="status-pill {{ $fac->estado_pago }}">
                                                {{ ucfirst($fac->estado_pago) }}
                                            </span>
                                        </td>
                                        <td class="inv-actions-cell">
                                            <a href="{{ route('facturas.pdf', $fac) }}" class="btn-row-edit" style="text-decoration:none;">
                                                Descargar PDF
                                            </a>
                                            @if($esAdmin)
                                                <form action="{{ route('facturas.update', $fac) }}" method="POST" style="display:inline-flex; gap:4px;">
                                                    @csrf
                                                    @method('PATCH')
                                                    <select name="estado_pago" class="mat-input" style="padding:4px 8px; font-size:11px; width:auto;">
                                                        <option value="pendiente" {{ $fac->estado_pago === 'pendiente' ? 'selected' : '' }}>Pendiente</option>
                                                        <option value="pagada" {{ $fac->estado_pago === 'pagada' ? 'selected' : '' }}>Pagada</option>
                                                        <option value="anulada" {{ $fac->estado_pago === 'anulada' ? 'selected' : '' }}>Anulada</option>
                                                    </select>
                                                    <button type="submit" class="btn-row-edit">Guardar</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" style="text-align:center; padding:26px; color:#64748b;">
                                            No hay facturas registradas todavía.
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
</body>
</html>
