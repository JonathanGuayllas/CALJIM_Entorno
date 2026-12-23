<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CALJIM — {{ $usuario->rol === 'admin' ? 'Pedidos' : ($usuario->rol === 'operario' ? 'Despachos' : 'Mis pedidos') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}?v={{ filemtime(public_path('css/estilos.css')) }}">
</head>
<body>
    <div class="dash-shell" data-node-id="77:397">
        @include('partials.sidebar')

        <div class="dash-main ped-page-v2">
            <main class="dash-content ped-content-v2">
                @php
                    $titulo = $usuario->rol === 'admin' ? 'Pedidos' : ($usuario->rol === 'operario' ? 'Despachos' : 'Mis pedidos');
                    $etiquetasEstado = [
                        'solicitado' => ['Solicitado', 'low'],
                        'programado' => ['Programado', 'info'],
                        'confirmado' => ['Programado', 'info'],
                        'cargado' => ['En tránsito', 'info'],
                        'en_transito' => ['En tránsito', 'info'],
                        'entregado' => ['Entregado', 'ok'],
                        'cancelado' => ['Cancelado', 'out'],
                    ];
                    $ordenFlujo = ['solicitado' => 1, 'programado' => 2, 'confirmado' => 2, 'cargado' => 3, 'en_transito' => 3, 'entregado' => 4];
                @endphp

                <!-- ENCABEZADO -->
                <div class="ped-header-v2">
                    <h1 class="ped-h1-v2">{{ $titulo }}</h1>

                    <div class="ped-header-actions-v2">
                        <form action="{{ route('pedidos.index') }}" method="GET" class="inv-search-form-v2">
                            <input type="hidden" name="filtro" value="{{ $filtroActivo }}">
                            <input
                                type="text"
                                name="buscar"
                                value="{{ $buscar }}"
                                class="inv-search-input-v2"
                                placeholder="{{ $usuario->rol === 'cliente' ? 'Buscar por código o destino' : 'Buscar por código o cliente' }}"
                            >
                            @if($buscar !== '')
                                <a href="{{ route('pedidos.index', ['filtro' => $filtroActivo]) }}" class="btn-inv-clear-v2">×</a>
                            @endif
                        </form>

                        @if($usuario->rol === 'admin')
                            <a href="{{ route('pedidos.csv') }}" class="btn-ped-export">Exportar CSV</a>
                        @elseif($usuario->rol === 'cliente')
                            <a href="{{ route('pedidos.create') }}" class="btn-inv-add-v2" style="display:inline-flex; align-items:center; text-decoration:none;">+ Nuevo pedido</a>
                        @endif
                    </div>
                </div>

                <!-- FILTROS POR ESTADO -->
                <div class="ped-filters-v2">
                    @foreach($filtros as $key => $meta)
                        <a
                            href="{{ route('pedidos.index', ['filtro' => $key, 'buscar' => $buscar]) }}"
                            class="ped-filter-pill {{ $filtroActivo === $key ? 'active' : '' }}"
                        >
                            {{ $meta['label'] }} ({{ $meta['count'] }})
                        </a>
                    @endforeach
                </div>

                @if(session('exito'))
                    <div class="dash-alert-ok">{{ session('exito') }}</div>
                @endif
                @if($errors->any())
                    <div class="auth-alert-error" style="margin-top:0;">{{ $errors->first() }}</div>
                @endif

                <div class="ped-layout-v2">
                    <!-- IZQUIERDA: LISTA LIMPIA DE PEDIDOS -->
                    <section class="ped-list-v2">
                        @forelse($pedidos as $p)
                            @php
                                $matDet = $p->detallesMateriales->first();
                                $maqDet = $p->detallesMaquinarias->first();
                                $servicioTitulo = $matDet
                                    ? ($matDet->material?->nombre ?? 'Material')
                                    : ($maqDet ? ($maqDet->maquinaria?->nombre ?? 'Maquinaria') : 'Servicio CALJIM');
                                $servicioSub = $matDet
                                    ? (rtrim(rtrim(number_format($matDet->volumen_m3, 2), '0'), '.') . ' m³ de material')
                                    : ($maqDet ? (rtrim(rtrim(number_format($maqDet->horas_alquiler, 2), '0'), '.') . ' h de alquiler') : 'Coordinación');
                                $esActivo = $pedidoActivo && $pedidoActivo->id === $p->id;
                                $valorFmt = number_format($p->totalReferencial(), 2, ',', '.');

                                if ($usuario->rol === 'admin') {
                                    $btnTxt = $esActivo
                                        ? ($p->estado === 'solicitado' ? 'Asignando' : 'Seleccionado')
                                        : ($p->estado === 'solicitado' ? 'Asignar' : 'Gestionar');
                                } elseif ($usuario->rol === 'operario') {
                                    $btnTxt = $esActivo ? 'Seleccionado' : 'Gestionar';
                                } else {
                                    $btnTxt = $esActivo ? 'Viendo' : 'Ver detalle';
                                }
                            @endphp
                            <article class="ped-row-card {{ $esActivo ? 'active' : '' }}">
                                <div class="ped-row-col ped-col-code">
                                    <strong>{{ $p->codigo_pedido }}</strong>
                                    <span>{{ $p->fecha_pedido?->format('d/m, H:i') }}</span>
                                </div>

                                <div class="ped-row-col ped-col-service">
                                    <strong>{{ $servicioTitulo }}</strong>
                                    <span>{{ $servicioSub }}</span>
                                </div>

                                <div class="ped-row-col ped-col-dest">
                                    <span class="ped-dest-addr">{{ $p->direccion_entrega }}</span>
                                    @if($usuario->rol !== 'cliente')
                                        <span class="ped-dest-client">{{ $p->cliente?->nombre_completo ?? 'Cliente' }}</span>
                                    @else
                                        <span class="ped-dest-client">{{ ($etiquetasEstado[$p->estado] ?? ['Solicitado'])[0] }}</span>
                                    @endif
                                </div>

                                <div class="ped-row-price">${{ $valorFmt }}</div>

                                <a
                                    href="{{ route('pedidos.index', ['filtro' => $filtroActivo, 'buscar' => $buscar, 'pedido_id' => $p->id]) }}"
                                    class="btn-ped-row {{ $esActivo ? 'active' : '' }}"
                                >
                                    {{ $btnTxt }}
                                </a>
                            </article>
                        @empty
                            <div class="inv-empty-v2">
                                No hay pedidos en este filtro.
                            </div>
                        @endforelse
                    </section>

                    <!-- DERECHA: PANEL DE ASIGNACIÓN / ACCIONES POR ROL -->
                    <aside class="ped-panel-v2">
                        @if($pedidoActivo)
                            @php
                                $aMat = $pedidoActivo->detallesMateriales->first();
                                $aMaq = $pedidoActivo->detallesMaquinarias->first();
                                $resumenServ = $aMat
                                    ? (rtrim(rtrim(number_format($aMat->volumen_m3, 2), '0'), '.') . ' m³ de ' . ($aMat->material?->nombre ?? 'material'))
                                    : ($aMaq ? ('Alquiler de ' . rtrim(rtrim(number_format($aMaq->horas_alquiler, 2), '0'), '.') . ' h') : 'Servicio');
                                [$actLbl, $actCls] = $etiquetasEstado[$pedidoActivo->estado] ?? ['Solicitado', 'low'];
                                $pasoActual = $ordenFlujo[$pedidoActivo->estado] ?? 0;
                                $preUnidadId = $pedidoActivo->maquinaria_transporte_id ?? ($aMaq?->maquinaria_id ?? null);
                            @endphp

                            <div class="ped-panel-head">
                                <h2 class="ped-panel-title">
                                    @if($usuario->rol === 'admin' && $pedidoActivo->estado === 'solicitado')
                                        Asignar {{ $pedidoActivo->codigo_pedido }}
                                    @else
                                        {{ $pedidoActivo->codigo_pedido }}
                                    @endif
                                </h2>
                                <span class="inv-badge {{ $actCls }}">● {{ $actLbl }}</span>
                            </div>

                            <p class="ped-panel-sub">
                                {{ $resumenServ }} con destino a {{ $pedidoActivo->direccion_entrega }}.
                                @if($usuario->rol !== 'cliente' && $pedidoActivo->cliente?->telefono)
                                    Cliente: {{ $pedidoActivo->cliente->telefono }}.
                                @endif
                            </p>

                            @if($usuario->rol === 'admin')
                                @if($pedidoActivo->estado === 'solicitado')
                                    <form action="{{ route('pedidos.update', $pedidoActivo) }}" method="POST" class="ped-panel-form">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="accion" value="asignar_programar">

                                        <div class="ped-field">
                                            <label for="operario_id" class="ped-label">Operario</label>
                                            <select id="operario_id" name="operario_id" class="ped-select" required>
                                                <option value="">Elige un operario</option>
                                                @foreach($operarios as $op)
                                                    <option value="{{ $op->id }}" {{ (int) $pedidoActivo->operario_id === (int) $op->id ? 'selected' : '' }}>
                                                        {{ $op->nombre_completo }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <div class="ped-field">
                                            <label for="maquinaria_transporte_id" class="ped-label">Unidad</label>
                                            <select id="maquinaria_transporte_id" name="maquinaria_transporte_id" class="ped-select" required>
                                                <option value="">Elige una unidad</option>
                                                @foreach($transportes as $tr)
                                                    <option value="{{ $tr->id }}" {{ (int) $preUnidadId === (int) $tr->id ? 'selected' : '' }}>
                                                        {{ $tr->nombre }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>

                                        <button type="submit" class="btn-ped-primary">Asignar y programar</button>
                                    </form>

                                    <form action="{{ route('pedidos.update', $pedidoActivo) }}" method="POST" onsubmit="return confirm('¿Confirmas cancelar el pedido {{ $pedidoActivo->codigo_pedido }}?');">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="accion" value="cancelar">
                                        <button type="submit" class="btn-ped-cancel">Cancelar pedido</button>
                                    </form>
                                @elseif(in_array($pedidoActivo->estado, ['programado', 'confirmado'], true))
                                    <div class="ped-info-box">
                                        <div><span>Operario:</span> <strong>{{ $pedidoActivo->operario?->nombre_completo ?? 'Sin asignar' }}</strong></div>
                                        <div><span>Unidad:</span> <strong>{{ $pedidoActivo->transporte?->nombre ?? 'Sin asignar' }}</strong></div>
                                    </div>

                                    <form action="{{ route('pedidos.update', $pedidoActivo) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="accion" value="iniciar_transito">
                                        <button type="submit" class="btn-ped-primary">Iniciar tránsito</button>
                                    </form>

                                    <form action="{{ route('pedidos.update', $pedidoActivo) }}" method="POST" onsubmit="return confirm('El pedido {{ $pedidoActivo->codigo_pedido }} ya está programado. ¿Seguro que deseas cancelarlo?');">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="accion" value="cancelar">
                                        <button type="submit" class="btn-ped-cancel">Cancelar pedido</button>
                                    </form>
                                @elseif(in_array($pedidoActivo->estado, ['en_transito', 'cargado'], true))
                                    <div class="ped-info-box">
                                        <div><span>Operario:</span> <strong>{{ $pedidoActivo->operario?->nombre_completo ?? 'Sin asignar' }}</strong></div>
                                        <div><span>Unidad:</span> <strong>{{ $pedidoActivo->transporte?->nombre ?? 'Sin asignar' }}</strong></div>
                                    </div>

                                    <form action="{{ route('pedidos.update', $pedidoActivo) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="accion" value="marcar_entregado">
                                        <button type="submit" class="btn-ped-primary">Marcar entregado</button>
                                    </form>

                                    <a href="{{ route('seguimiento.index', ['filtro' => 'en_transito', 'pedido_id' => $pedidoActivo->id]) }}" class="btn-ped-link">
                                        Ver en Rastreo GPS ↗
                                    </a>
                                @else
                                    <div class="ped-info-box">
                                        <div><span>Operario:</span> <strong>{{ $pedidoActivo->operario?->nombre_completo ?? 'Sin asignar' }}</strong></div>
                                        <div><span>Unidad:</span> <strong>{{ $pedidoActivo->transporte?->nombre ?? 'Sin asignar' }}</strong></div>
                                        <div><span>Total ref.:</span> <strong>${{ number_format($pedidoActivo->totalReferencial(), 2, ',', '.') }}</strong></div>
                                    </div>
                                @endif
                            @elseif($usuario->rol === 'operario')
                                <div class="ped-info-box">
                                    <div><span>Cliente:</span> <strong>{{ $pedidoActivo->cliente?->nombre_completo ?? 'Cliente' }}</strong></div>
                                    <div><span>Unidad:</span> <strong>{{ $pedidoActivo->transporte?->nombre ?? 'Por asignar' }}</strong></div>
                                    <div><span>Total ref.:</span> <strong>${{ number_format($pedidoActivo->totalReferencial(), 2, ',', '.') }}</strong></div>
                                </div>

                                @if(in_array($pedidoActivo->estado, ['programado', 'confirmado'], true))
                                    <form action="{{ route('pedidos.update', $pedidoActivo) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="accion" value="iniciar_transito">
                                        <button type="submit" class="btn-ped-primary">Iniciar tránsito</button>
                                    </form>
                                @elseif(in_array($pedidoActivo->estado, ['en_transito', 'cargado'], true))
                                    <form action="{{ route('pedidos.update', $pedidoActivo) }}" method="POST">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="accion" value="marcar_entregado">
                                        <button type="submit" class="btn-ped-primary">Marcar entregado</button>
                                    </form>
                                @endif

                                <a href="{{ route('seguimiento.index', ['filtro' => 'todos', 'pedido_id' => $pedidoActivo->id]) }}" class="btn-ped-link">
                                    Abrir Ruta GPS ↗
                                </a>
                            @else
                                <!-- CLIENTE: Progreso del pedido + cancelar si aún no sale a ruta -->
                                @if($pedidoActivo->estado !== 'cancelado')
                                    <div class="ped-steps">
                                        <div class="ped-step {{ $pasoActual >= 1 ? 'done' : '' }}">1. Solicitado</div>
                                        <div class="ped-step {{ $pasoActual >= 2 ? 'done' : '' }}">2. Programado</div>
                                        <div class="ped-step {{ $pasoActual >= 3 ? 'done' : '' }}">3. En tránsito</div>
                                        <div class="ped-step {{ $pasoActual >= 4 ? 'done' : '' }}">4. Entregado</div>
                                    </div>
                                @endif

                                <div class="ped-info-box">
                                    <div><span>Conductor:</span> <strong>{{ $pedidoActivo->operario?->nombre_completo ?? 'Por asignar' }}</strong></div>
                                    <div><span>Unidad:</span> <strong>{{ $pedidoActivo->transporte?->nombre ?? 'Por asignar' }}</strong></div>
                                    <div><span>Valor ref.:</span> <strong>${{ number_format($pedidoActivo->totalReferencial(), 2, ',', '.') }}</strong></div>
                                </div>

                                @if(in_array($pedidoActivo->estado, ['en_transito', 'cargado'], true))
                                    <a href="{{ route('seguimiento.index', ['filtro' => 'en_transito', 'pedido_id' => $pedidoActivo->id]) }}" class="btn-ped-primary" style="text-decoration:none; display:flex; align-items:center; justify-content:center;">
                                        Seguir en vivo
                                    </a>
                                @endif

                                @if(in_array($pedidoActivo->estado, ['solicitado', 'programado'], true))
                                    <form action="{{ route('pedidos.update', $pedidoActivo) }}" method="POST" onsubmit="return confirm('{{ $pedidoActivo->estado === 'programado' ? 'Este pedido ya está programado. ' : '' }}¿Seguro que deseas cancelar el pedido {{ $pedidoActivo->codigo_pedido }}?');">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="accion" value="cancelar">
                                        <button type="submit" class="btn-ped-cancel">Cancelar pedido</button>
                                    </form>
                                @endif
                            @endif
                        @else
                            <div style="text-align:center; padding:20px 8px; color:#64748b; font-size:12.5px;">
                                Selecciona un pedido de la lista para ver sus detalles y acciones.
                            </div>
                        @endif
                    </aside>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
