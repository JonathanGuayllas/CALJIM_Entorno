<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CALJIM — Mensajería Interna</title>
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
                    <div class="dash-topbar-title">Mensajería interna</div>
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
                        <div class="dash-eyebrow">— COMUNICACIÓN OPERATIVA (RF-10)</div>
                        <h1 class="dash-h1">Centro de mensajes y alertas</h1>
                        <p class="dash-sub">Coordina tareas, cambios de ruta e incidencias mecánicas entre Administración, Operarios y Clientes.</p>
                    </div>
                </div>

                @if(session('status'))
                    <div class="auth-alert auth-alert-success">{{ session('status') }}</div>
                @endif
                @if($errors->any())
                    <div class="auth-alert auth-alert-error">{{ $errors->first() }}</div>
                @endif

                <section class="inv-card">
                    <div class="inv-card-top">
                        <h2 class="inv-card-title">Enviar nuevo mensaje</h2>
                        <span class="inv-count">Sin leer: {{ $noLeidos }}</span>
                    </div>

                    <form action="{{ route('mensajes.store') }}" method="POST" class="pedido-form-grid">
                        @csrf
                        <div class="auth-field">
                            <label for="destinatario_id" class="auth-label">Destinatario</label>
                            <select id="destinatario_id" name="destinatario_id" class="mat-input" required>
                                @foreach($destinatarios as $dest)
                                    <option value="{{ $dest->id }}" {{ ($preDestinatarioId ?? 0) === $dest->id ? 'selected' : '' }}>{{ $dest->nombre_completo }} ({{ ucfirst($dest->rol) }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="auth-field">
                            <label for="tipo" class="auth-label">Tipo de comunicación</label>
                            <select id="tipo" name="tipo" class="mat-input" required>
                                <option value="general">General</option>
                                <option value="tarea">Tarea operativa</option>
                                <option value="cambio_ruta">Cambio de ruta</option>
                                <option value="incidencia_mecanica">Incidencia mecánica</option>
                            </select>
                        </div>

                        <div class="auth-field">
                            <label for="pedido_id" class="auth-label">Pedido vinculado (opcional)</label>
                            <select id="pedido_id" name="pedido_id" class="mat-input">
                                <option value="">Sin pedido específico</option>
                                @foreach($pedidos as $ped)
                                    <option value="{{ $ped->id }}" {{ ($prePedidoId ?? 0) === $ped->id ? 'selected' : '' }}>{{ $ped->codigo_pedido }} · {{ $ped->direccion_entrega }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="auth-field">
                            <label for="asunto" class="auth-label">Asunto</label>
                            <input type="text" id="asunto" name="asunto" class="mat-input" placeholder="Ej. Confirmar ingreso a obra" required>
                        </div>

                        <div class="auth-field pedido-col-full">
                            <label for="contenido" class="auth-label">Mensaje</label>
                            <textarea id="contenido" name="contenido" rows="3" class="mat-input" placeholder="Escribe el detalle operativo..." required></textarea>
                        </div>

                        <div class="pedido-col-full" style="display:flex; justify-content:flex-end;">
                            <button type="submit" class="btn-dash-primary">Enviar mensaje ↗</button>
                        </div>
                    </form>
                </section>

                <div class="jornada-split-grid">
                    <section class="inv-card">
                        <div class="inv-card-top">
                            <h2 class="inv-card-title">Bandeja de entrada</h2>
                            <span class="inv-count">{{ $recibidos->count() }} recibidos</span>
                        </div>

                        <div class="msg-list">
                            @forelse($recibidos as $msg)
                                <div class="msg-item {{ $msg->leido ? '' : 'unread' }}">
                                    <div class="msg-item-head">
                                        <span class="msg-asunto">{{ $msg->asunto }}</span>
                                        <span class="badge-tipo {{ $msg->tipo }}">{{ str_replace('_', ' ', ucfirst($msg->tipo)) }}</span>
                                    </div>
                                    <div class="msg-meta">
                                        De: <strong>{{ $msg->remitente?->nombre_completo }}</strong>
                                        @if($msg->pedido)
                                            · Pedido: <strong>{{ $msg->pedido->codigo_pedido }}</strong>
                                        @endif
                                        · {{ $msg->fecha_envio?->format('d/m/Y H:i') }}
                                    </div>
                                    <div class="msg-body">{{ $msg->contenido }}</div>
                                    @if(!$msg->leido)
                                        <form action="{{ route('mensajes.leer', $msg) }}" method="POST" style="margin-top:4px;">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn-row-edit">Marcar como leído</button>
                                        </form>
                                    @endif
                                </div>
                            @empty
                                <p class="dash-sub">No tienes mensajes recibidos.</p>
                            @endforelse
                        </div>
                    </section>

                    <section class="inv-card">
                        <div class="inv-card-top">
                            <h2 class="inv-card-title">Mensajes enviados</h2>
                            <span class="inv-count">{{ $enviados->count() }} enviados</span>
                        </div>

                        <div class="msg-list">
                            @forelse($enviados as $msg)
                                <div class="msg-item">
                                    <div class="msg-item-head">
                                        <span class="msg-asunto">{{ $msg->asunto }}</span>
                                        <span class="badge-tipo {{ $msg->tipo }}">{{ str_replace('_', ' ', ucfirst($msg->tipo)) }}</span>
                                    </div>
                                    <div class="msg-meta">
                                        Para: <strong>{{ $msg->destinatario?->nombre_completo }}</strong>
                                        @if($msg->pedido)
                                            · Pedido: <strong>{{ $msg->pedido->codigo_pedido }}</strong>
                                        @endif
                                        · {{ $msg->fecha_envio?->format('d/m/Y H:i') }}
                                        · {{ $msg->leido ? 'Leído' : 'Enviado' }}
                                    </div>
                                    <div class="msg-body">{{ $msg->contenido }}</div>
                                </div>
                            @empty
                                <p class="dash-sub">Aún no has enviado mensajes.</p>
                            @endforelse
                        </div>
                    </section>
                </div>
            </main>
        </div>
    </div>
</body>
</html>
