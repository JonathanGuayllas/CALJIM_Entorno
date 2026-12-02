<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CALJIM — Gestión de Pedidos</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}?v={{ filemtime(public_path('css/estilos.css')) }}">
</head>
<body>
    <div class="dash-shell" data-node-id="77:397">
        @include('partials.sidebar')

        <div class="dash-main">
            <header class="dash-topbar">
                <div>
                    <div class="dash-topbar-title">
                        {{ $usuario->rol === 'admin' ? 'Pedidos' : ($usuario->rol === 'operario' ? 'Despachos asignados' : 'Mis pedidos') }}
                    </div>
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
                        <div class="dash-eyebrow">
                            — {{ $usuario->rol === 'admin' ? 'COORDINACIÓN COMERCIAL (RF-03)' : ($usuario->rol === 'operario' ? 'LOGÍSTICA EN CAMPO (RF-03)' : 'ATENCIÓN CALJIM (RF-03)') }}
                        </div>
                        <h1 class="dash-h1">
                            {{ $usuario->rol === 'admin' ? 'Pedidos recibidos' : ($usuario->rol === 'operario' ? 'Tus despachos asignados' : 'Tus pedidos') }}
                        </h1>
                        <p class="dash-sub">
                            @if($usuario->rol === 'admin')
                                Revisa las solicitudes, asigna conductor/transporte y actualiza el estado de cada despacho.
                            @elseif($usuario->rol === 'operario')
                                Actualiza el avance de tus entregas asignadas (Cargado, En tránsito, Entregado).
                            @else
                                Consulta tus solicitudes registradas y su estado actualizado en tiempo real.
                            @endif
                        </p>
                    </div>

                    <div class="dash-header-actions">
                        @if($usuario->rol === 'admin')
                            <a href="{{ route('pedidos.csv') }}" class="btn-dash-primary" style="text-decoration:none;">
                                ↓ Exportar CSV
                            </a>
                        @else
                            <a href="{{ route('pedidos.create') }}" class="btn-dash-primary" style="text-decoration:none;">
                                + Nuevo pedido
                            </a>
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

                <section class="inv-card">
                    <div class="inv-card-top">
                        <h2 class="inv-card-title">
                            {{ $pedidos->count() }} {{ $pedidos->count() === 1 ? 'solicitud' : 'solicitudes' }}
                        </h2>
                        <span class="inv-count">Ordenadas por fecha</span>
                    </div>

                    <div class="inv-table-wrap">
                        <table class="inv-table">
                            <thead>
                                <tr>
                                    <th>Pedido</th>
                                    @if($usuario->rol !== 'cliente')
                                        <th>Cliente</th>
                                    @endif
                                    <th>Servicio / material</th>
                                    <th>Destino</th>
                                    <th>Asignación</th>
                                    <th>Estado</th>
                                    <th>Valor ref.</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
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

                                @forelse($pedidos as $p)
                                    @php
                                        $matDet = $p->detallesMateriales->first();
                                        $maqDet = $p->detallesMaquinarias->first();
                                        [$estLabel, $estClase] = $etiquetasEstado[$p->estado] ?? ['Solicitado', 'low'];
                                    @endphp
                                    <tr>
                                        <td>
                                            <strong>{{ $p->codigo_pedido }}</strong>
                                            <div style="font-size:10px; color:#7b8799;">
                                                {{ $p->fecha_pedido?->format('d/m/Y H:i') }}
                                            </div>
                                        </td>

                                        @if($usuario->rol !== 'cliente')
                                            <td>
                                                <strong>{{ $p->cliente?->nombre_completo ?? 'Cliente' }}</strong>
                                                <div style="font-size:10px; color:#7b8799;">{{ $p->cliente?->telefono }}</div>
                                            </td>
                                        @endif

                                        <td>
                                            @if($matDet)
                                                <strong>{{ $matDet->material?->nombre }}</strong>
                                                <div style="font-size:10px; color:#7b8799;">{{ number_format($matDet->volumen_m3, 1) }} m³ + flete</div>
                                            @elseif($maqDet)
                                                <strong>{{ $maqDet->maquinaria?->nombre }}</strong>
                                                <div style="font-size:10px; color:#7b8799;">{{ number_format($maqDet->horas_alquiler, 0) }} h de alquiler</div>
                                            @else
                                                <span>Servicio CALJIM</span>
                                            @endif
                                        </td>

                                        <td>
                                            {{ $p->direccion_entrega }}
                                            @if($p->latitud_destino && $p->longitud_destino)
                                                <div style="font-size:10px; color:#3154ce;">
                                                    GPS: {{ number_format($p->latitud_destino, 4) }}, {{ number_format($p->longitud_destino, 4) }}
                                                </div>
                                            @endif
                                        </td>

                                        <td>
                                            @if($p->operario)
                                                <div><strong>{{ $p->operario->nombre_completo }}</strong></div>
                                                <div style="font-size:10px; color:#7b8799;">
                                                    {{ $p->transporte?->nombre ?? ($maqDet?->maquinaria?->nombre ?? 'Sin vehículo') }}
                                                </div>
                                            @elseif($p->transporte || $maqDet)
                                                <div style="color:#94a3b8;">Operario por asignar</div>
                                                <div style="font-size:10px; color:#3154ce; font-weight:600;">
                                                    {{ $p->transporte?->nombre ?? $maqDet?->maquinaria?->nombre }}
                                                </div>
                                            @else
                                                <span style="color:#94a3b8;">Por asignar</span>
                                            @endif
                                        </td>

                                        <td>
                                            <span class="inv-badge {{ $estClase }}">● {{ $estLabel }}</span>
                                        </td>

                                        <td><strong>${{ number_format($p->totalReferencial(), 2) }}</strong></td>

                                        <td>
                                            @if($usuario->rol === 'admin')
                                                <form action="{{ route('pedidos.update', $p) }}" method="POST" class="pedido-assign-form">
                                                    @csrf
                                                    @method('PATCH')
                                                    <select name="operario_id" class="pedido-select-inline" title="Asignar operario">
                                                        <option value="">Operario...</option>
                                                        @foreach($operarios as $op)
                                                            <option value="{{ $op->id }}" {{ $p->operario_id === $op->id ? 'selected' : '' }}>
                                                                {{ $op->nombre_completo }}
                                                            </option>
                                                        @endforeach
                                                    </select>

                                                    @if(!$maqDet)
                                                        <select name="maquinaria_transporte_id" class="pedido-select-inline" title="Asignar volqueta">
                                                            <option value="">Volqueta...</option>
                                                            @foreach($transportes as $tr)
                                                                <option value="{{ $tr->id }}" {{ $p->maquinaria_transporte_id === $tr->id ? 'selected' : '' }}>
                                                                    {{ $tr->nombre }}
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    @endif

                                                    <select name="estado" class="pedido-select-inline">
                                                        @foreach($etiquetasEstado as $key => $info)
                                                            <option value="{{ $key }}" {{ $p->estado === $key ? 'selected' : '' }}>
                                                                {{ $info[0] }}
                                                            </option>
                                                        @endforeach
                                                    </select>

                                                    <button type="submit" class="btn-inv-edit">Guardar</button>
                                                </form>
                                            @elseif($usuario->rol === 'operario')
                                                <form action="{{ route('pedidos.update', $p) }}" method="POST" class="pedido-assign-form">
                                                    @csrf
                                                    @method('PATCH')
                                                    <select name="estado" class="pedido-select-inline">
                                                        @foreach(['confirmado' => 'Confirmado', 'cargado' => 'Cargado', 'en_transito' => 'En tránsito', 'entregado' => 'Entregado'] as $k => $lbl)
                                                            <option value="{{ $k }}" {{ $p->estado === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                                                        @endforeach
                                                    </select>
                                                    <button type="submit" class="btn-inv-edit">Actualizar</button>
                                                </form>
                                            @else
                                                @if($p->estado === 'solicitado')
                                                    <form action="{{ route('pedidos.update', $p) }}" method="POST" onsubmit="return confirm('¿Deseas cancelar el pedido {{ $p->codigo_pedido }}?');">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="estado" value="cancelado">
                                                        <button type="submit" class="btn-inv-del">Cancelar</button>
                                                    </form>
                                                @else
                                                    <span style="font-size:11px; color:#94a3b8;">En gestión</span>
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" style="text-align:center; color:#7b8799; padding:32px;">
                                            No hay pedidos registrados todavía.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <div class="inv-notice-bar" style="background:#edf2ff; border-color:#c7d2fe; color:#1e3a8a;">
                    Sincronización tripartita activa (<strong>RF-03</strong>): los pedidos creados por el <strong>Cliente</strong> aparecen al instante en el panel del <strong>Administrador</strong>, quien asigna conductor y transporte para que el <strong>Operario</strong> actualice su avance en ruta.
                </div>
            </main>
        </div>
    </div>
</body>
</html>
