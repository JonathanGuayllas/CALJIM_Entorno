<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CALJIM — Mensajería</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}?v={{ filemtime(public_path('css/estilos.css')) }}">
</head>
<body>
    @php
        $tiposLabel = [
            'tarea' => 'tarea',
            'cambio_ruta' => 'cambio de ruta',
            'incidencia_mecanica' => 'incidencia mecánica',
            'general' => 'general',
        ];
    @endphp
    <div class="dash-shell">
        @include('partials.sidebar')

        <div class="dash-main msg-page-v2">
            <main class="msg-content-v2">
                <header class="msg-header-v2">
                    <h1 class="msg-h1-v2">Mensajería</h1>
                    <button type="button" class="btn-ped-primary" style="width:auto; padding:0 18px;" onclick="document.getElementById('modalNuevoMensaje').showModal()">
                        + Nuevo mensaje
                    </button>
                </header>

                @if(session('status'))
                    <div class="dash-alert-ok" style="margin-bottom:16px;">{{ session('status') }}</div>
                @endif
                @if($errors->any())
                    <div class="auth-alert auth-alert-error" style="margin-bottom:16px;">{{ $errors->first() }}</div>
                @endif

                <section class="msg-shell-v2">
                    <aside class="msg-sidebar-v2">
                        <form method="GET" action="{{ route('mensajes.index') }}" class="fac-search-form" style="width:100%;">
                            @if($filtro !== 'todos')
                                <input type="hidden" name="filtro" value="{{ $filtro }}">
                            @endif
                            <input type="search" name="buscar" value="{{ $buscar }}" class="fac-search-input" style="width:100%;" placeholder="Buscar mensajes">
                        </form>

                        <nav class="fac-pills" aria-label="Filtrar mensajes">
                            <a href="{{ route('mensajes.index', array_filter(['filtro' => 'todos', 'buscar' => $buscar])) }}"
                               class="fac-pill {{ $filtro === 'todos' ? 'active' : '' }}">
                                Todos
                            </a>
                            <a href="{{ route('mensajes.index', array_filter(['filtro' => 'sin_leer', 'buscar' => $buscar])) }}"
                               class="fac-pill {{ $filtro === 'sin_leer' ? 'active' : '' }}">
                                Sin leer ({{ $noLeidos }})
                            </a>
                            <a href="{{ route('mensajes.index', array_filter(['filtro' => 'enviados', 'buscar' => $buscar])) }}"
                               class="fac-pill {{ $filtro === 'enviados' ? 'active' : '' }}">
                                Enviados
                            </a>
                        </nav>

                        <div class="msg-thread-list">
                            @forelse($mensajes as $m)
                                @php
                                    $esEnviado = (int) $m->remitente_id === (int) $usuario->id;
                                    $contraparte = $esEnviado ? $m->destinatario?->nombre_completo : $m->remitente?->nombre_completo;
                                    $esSinLeer = ! $esEnviado && ! $m->leido;
                                    $tipoTxt = $tiposLabel[$m->tipo] ?? $m->tipo;
                                    $esActivo = $mensajeActivo && $mensajeActivo->id === $m->id;
                                @endphp
                                <a href="{{ route('mensajes.index', array_filter(['ver' => $m->id, 'filtro' => $filtro, 'buscar' => $buscar])) }}"
                                   class="msg-thread-card {{ $esActivo ? 'active' : '' }}">
                                    <div class="msg-thread-top">
                                        <strong>{{ $contraparte ?? 'Usuario' }}</strong>
                                        <span>{{ $m->fecha_envio?->format('d/m H:i') }}</span>
                                    </div>
                                    <div class="msg-thread-sub">{{ $m->asunto }}</div>
                                    <div class="msg-thread-meta {{ $esSinLeer ? 'unread' : '' }}">
                                        @if($esSinLeer)
                                            ● Sin leer, {{ $tipoTxt }}
                                        @elseif($esEnviado)
                                            Enviado, {{ $tipoTxt }}
                                        @else
                                            Leído, {{ $tipoTxt }}
                                        @endif
                                    </div>
                                </a>
                            @empty
                                <div class="fac-empty-cell" style="text-align:center; padding:22px 10px;">
                                    No hay mensajes para este filtro.
                                </div>
                            @endforelse
                        </div>
                    </aside>

                    <div class="msg-reader-v2">
                        @if($mensajeActivo)
                            @php
                                $actEsEnviado = (int) $mensajeActivo->remitente_id === (int) $usuario->id;
                                $actContraparteObj = $actEsEnviado ? $mensajeActivo->destinatario : $mensajeActivo->remitente;
                                $actAsuntoResp = str_starts_with($mensajeActivo->asunto, 'Re:')
                                    ? $mensajeActivo->asunto
                                    : 'Re: ' . $mensajeActivo->asunto;
                                $conductorDestino = $mensajeActivo->pedido?->operario;
                                $mostrarReenviar = $usuario->rol === 'admin'
                                    && $conductorDestino
                                    && (int) $mensajeActivo->remitente_id !== (int) $conductorDestino->id
                                    && (int) $mensajeActivo->destinatario_id !== (int) $conductorDestino->id;
                            @endphp
                            <div class="msg-reader-head">
                                <div>
                                    <h2 class="msg-reader-title">{{ $mensajeActivo->asunto }}</h2>
                                    <div class="msg-reader-sub">{{ $actContraparteObj?->nombre_completo ?? 'Usuario' }}</div>
                                </div>
                                @if($mensajeActivo->pedido)
                                    <a href="{{ route('pedidos.index', ['ver' => $mensajeActivo->pedido_id]) }}" class="btn-fac-pdf">
                                        Ver pedido {{ $mensajeActivo->pedido->codigo_pedido }}
                                    </a>
                                @endif
                            </div>

                            <div class="msg-reader-body">
                                <article class="msg-bubble {{ $actEsEnviado ? 'is-mine' : '' }}">
                                    <p>{{ $mensajeActivo->contenido }}</p>
                                    <span class="msg-bubble-time">{{ $mensajeActivo->fecha_envio?->format('d/m/Y H:i') }}</span>
                                </article>

                                @if($mostrarReenviar)
                                    <form action="{{ route('mensajes.reenviar', $mensajeActivo) }}" method="POST"
                                          onsubmit="return confirm('¿Reenviar este mensaje a {{ addslashes($conductorDestino->nombre_completo) }}?');">
                                        @csrf
                                        <button type="submit" class="btn-msg-forward">
                                            Reenviar al conductor
                                        </button>
                                    </form>
                                @endif
                            </div>

                            @if($actContraparteObj && (int) $actContraparteObj->id !== (int) $usuario->id)
                                <form action="{{ route('mensajes.store') }}" method="POST" class="msg-reply-bar">
                                    @csrf
                                    <input type="hidden" name="destinatario_id" value="{{ $actContraparteObj->id }}">
                                    <input type="hidden" name="pedido_id" value="{{ $mensajeActivo->pedido_id }}">
                                    <input type="hidden" name="tipo" value="{{ $mensajeActivo->tipo }}">
                                    <input type="hidden" name="asunto" value="{{ mb_substr($actAsuntoResp, 0, 150) }}">
                                    <textarea name="contenido" rows="2" class="msg-reply-input" placeholder="Escribe una respuesta" required></textarea>
                                    <button type="submit" class="btn-ped-primary" style="width:auto; padding:0 22px;">Responder</button>
                                </form>
                            @endif
                        @else
                            <div class="msg-empty-reader">
                                Selecciona un mensaje de la lista o pulsa <strong>+ Nuevo mensaje</strong>.
                            </div>
                        @endif
                    </div>
                </section>
            </main>
        </div>
    </div>

    <dialog id="modalNuevoMensaje" class="jor-review-dialog" aria-labelledby="msgNewTitle">
        <div class="flota-3d-dialog-head">
            <div>
                <h3 id="msgNewTitle" class="fac-panel-title">Nuevo mensaje</h3>
                <p class="fac-cell-sub" style="margin-top:4px;">Envía una coordinación o alerta vinculada a un pedido.</p>
            </div>
            <button type="button" class="auth-close-btn" onclick="document.getElementById('modalNuevoMensaje').close()" aria-label="Cerrar">×</button>
        </div>

        <form action="{{ route('mensajes.store') }}" method="POST" class="fac-panel-form">
            @csrf
            <div class="ped-field">
                <label class="ped-label" for="new_dest">Destinatario</label>
                <select id="new_dest" name="destinatario_id" class="ped-select" required>
                    @foreach($destinatarios as $dest)
                        <option value="{{ $dest->id }}" {{ $preDestinatarioId === $dest->id ? 'selected' : '' }}>
                            {{ $dest->nombre_completo }} ({{ ucfirst($dest->rol) }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mat-form-grid" style="margin-top:0;">
                <div class="ped-field">
                    <label class="ped-label" for="new_tipo">Tipo</label>
                    <select id="new_tipo" name="tipo" class="ped-select" required>
                        <option value="general">General</option>
                        <option value="tarea">Tarea operativa</option>
                        <option value="cambio_ruta">Cambio de ruta</option>
                        <option value="incidencia_mecanica">Incidencia mecánica</option>
                    </select>
                </div>
                <div class="ped-field">
                    <label class="ped-label" for="new_ped">Pedido (opcional)</label>
                    <select id="new_ped" name="pedido_id" class="ped-select">
                        <option value="">Sin pedido</option>
                        @foreach($pedidos as $ped)
                            <option value="{{ $ped->id }}" {{ $prePedidoId === $ped->id ? 'selected' : '' }}>
                                {{ $ped->codigo_pedido }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="ped-field">
                <label class="ped-label" for="new_asunto">Asunto</label>
                <input id="new_asunto" type="text" name="asunto" class="ped-select" placeholder="Ej. Confirmar ingreso a obra" required>
            </div>

            <div class="ped-field">
                <label class="ped-label" for="new_contenido">Mensaje</label>
                <textarea id="new_contenido" name="contenido" rows="3" class="msg-reply-input" placeholder="Escribe el detalle..." required></textarea>
            </div>

            <button type="submit" class="btn-ped-primary">Enviar mensaje</button>
        </form>
    </dialog>

    @if($preDestinatarioId > 0 || $prePedidoId > 0 || $errors->any())
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const dlg = document.getElementById('modalNuevoMensaje');
                if (dlg && !dlg.open) dlg.showModal();
            });
        </script>
    @endif
</body>
</html>
