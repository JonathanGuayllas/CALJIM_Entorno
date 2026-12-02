<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CALJIM — Jornadas y Nómina</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}?v={{ filemtime(public_path('css/estilos.css')) }}">
</head>
<body>
    <div class="dash-shell" data-node-id="78:2174">
        @include('partials.sidebar')

        <div class="dash-main">
            <header class="dash-topbar">
                <div>
                    <div class="dash-topbar-title">{{ $esAdmin ? 'Jornadas y reportes' : 'Mi jornada' }}</div>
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
                        <div class="dash-eyebrow">— TALENTO HUMANO Y NÓMINA (RF-08 / RF-09)</div>
                        <h1 class="dash-h1">
                            {{ $esAdmin ? 'Jornadas y liquidación de nómina' : 'Hola, ' . explode(' ', $usuario->nombre_completo)[0] . '.' }}
                        </h1>
                        <p class="dash-sub">
                            {{ $esAdmin ? 'Supervisa las marcaciones de campo, calcula horas extra y genera comprobantes de pago en PDF.' : 'Marca tu ingreso o salida y consulta tus comprobantes de pago.' }}
                        </p>
                    </div>

                    <div class="dash-header-actions">
                        @if($esAdmin)
                            <a href="{{ route('jornadas.csv') }}" class="btn-geo-outline" style="text-decoration:none;">
                                ↓ Exportar CSV
                            </a>
                        @else
                            @if(!$jornadaHoy)
                                <form action="{{ route('jornadas.ingreso') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn-dash-green">↗ Registrar ingreso</button>
                                </form>
                            @elseif(!$jornadaHoy->hora_salida)
                                <form action="{{ route('jornadas.salida', $jornadaHoy) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-dash-amber">↘ Registrar salida</button>
                                </form>
                            @endif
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

                @if(!$esAdmin)
                    @php
                        $totalHorasOp = (float) $jornadas->sum('horas_normales') + (float) $jornadas->sum('horas_extra');
                        $totalExtraOp = (float) $jornadas->sum('horas_extra');
                        $estadoHoy = !$jornadaHoy ? 'Sin iniciar' : ($jornadaHoy->hora_salida ? 'Finalizada' : 'En jornada');
                    @endphp
                    <div class="kpi-4-grid">
                        <div class="kpi-stat-card">
                            <span class="kpi-stat-label">Estado de jornada hoy</span>
                            <strong class="kpi-stat-val">{{ $estadoHoy }}</strong>
                            <span class="kpi-stat-sub">
                                {{ $jornadaHoy ? 'Ingreso: ' . $jornadaHoy->hora_entrada : 'Registra tu hora de entrada' }}
                            </span>
                        </div>
                        <div class="kpi-stat-card">
                            <span class="kpi-stat-label">Horas acumuladas</span>
                            <strong class="kpi-stat-val">{{ number_format($totalHorasOp, 1) }} h</strong>
                            <span class="kpi-stat-sub">Normales + extra</span>
                        </div>
                        <div class="kpi-stat-card">
                            <span class="kpi-stat-label">Horas extra</span>
                            <strong class="kpi-stat-val">{{ number_format($totalExtraOp, 1) }} h</strong>
                            <span class="kpi-stat-sub">Recargo 1.5x</span>
                        </div>
                        <div class="kpi-stat-card">
                            <span class="kpi-stat-label">Tarifa base / hora</span>
                            <strong class="kpi-stat-val">${{ number_format((float) ($usuario->tarifa_hora ?? 8.50), 2) }}</strong>
                            <span class="kpi-stat-sub">Configuración de nómina</span>
                        </div>
                    </div>

                    @if($jornadaHoy && !$jornadaHoy->hora_salida)
                        <section class="inv-card">
                            <div class="inv-card-top">
                                <h2 class="inv-card-title">Cerrar jornada de hoy con detalle de actividad</h2>
                                <span class="inv-badge ok">● Activa desde {{ $jornadaHoy->hora_entrada }}</span>
                            </div>
                            <form action="{{ route('jornadas.salida', $jornadaHoy) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <div class="mat-form-grid">
                                    <div class="auth-field">
                                        <label class="auth-label">Pedido / Orden de trabajo (opcional)</label>
                                        <select name="pedido_id" class="mat-input">
                                            <option value="">Trabajo general en planta / obra</option>
                                            @foreach($pedidosAsignados as $ped)
                                                <option value="{{ $ped->id }}">{{ $ped->codigo_pedido }} · {{ $ped->direccion_entrega }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="auth-field">
                                        <label class="auth-label">Observaciones de jornada</label>
                                        <input type="text" name="observaciones" class="mat-input" placeholder="Ej. 3 viajes de arena a Paquisha centro">
                                    </div>
                                </div>
                                <button type="submit" class="btn-dash-amber" style="margin-top:16px;">
                                    Cerrar jornada y calcular horas ↘
                                </button>
                            </form>
                        </section>
                    @endif
                @endif

                @if($esAdmin)
                    <!-- FORMULARIO GENERAR LIQUIDACIÓN DE NÓMINA (SOLO ADMIN - RF-09) -->
                    <section class="inv-card">
                        <div class="inv-card-top">
                            <h2 class="inv-card-title">Generar liquidación de nómina (RF-09)</h2>
                            <span class="inv-count">Cálculo automático por horas normales y extra (1.5x)</span>
                        </div>
                        <form action="{{ route('jornadas.liquidar') }}" method="POST">
                            @csrf
                            <div class="calc-grid">
                                <div class="auth-field">
                                    <label class="auth-label">Operario</label>
                                    <select name="operario_id" class="mat-input" required>
                                        @foreach($operarios as $op)
                                            <option value="{{ $op->id }}">
                                                {{ $op->nombre_completo }} (${{ number_format((float) ($op->tarifa_hora ?? 8.50), 2) }}/h)
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="auth-field">
                                    <label class="auth-label">Desde</label>
                                    <input type="date" name="periodo_inicio" class="mat-input" value="{{ now()->startOfMonth()->toDateString() }}" required>
                                </div>
                                <div class="auth-field">
                                    <label class="auth-label">Hasta</label>
                                    <input type="date" name="periodo_fin" class="mat-input" value="{{ now()->toDateString() }}" required>
                                </div>
                                <div class="auth-field">
                                    <label class="auth-label">Deducciones ($)</label>
                                    <input type="number" name="deducciones" class="mat-input" value="0" min="0" step="0.01">
                                </div>
                                <div>
                                    <button type="submit" class="btn-dash-primary" style="height:42px;">
                                        Liquidar nómina
                                    </button>
                                </div>
                            </div>
                        </form>
                    </section>
                @endif

                <!-- TABLA DE MARCACIONES DE JORNADAS (RF-08) -->
                <section class="inv-card">
                    <div class="inv-card-top">
                        <h2 class="inv-card-title">Marcaciones registradas (RF-08)</h2>
                        <span class="inv-count">{{ $jornadas->count() }} registros</span>
                    </div>

                    <div class="inv-table-wrap">
                        <table class="inv-table">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    @if($esAdmin)
                                        <th>Operario</th>
                                    @endif
                                    <th>Orden / Pedido</th>
                                    <th>Ingreso</th>
                                    <th>Salida</th>
                                    <th>H. Normales</th>
                                    <th>H. Extra</th>
                                    <th>Observaciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($jornadas as $j)
                                    <tr>
                                        <td><strong>{{ $j->fecha?->format('d/m/Y') }}</strong></td>
                                        @if($esAdmin)
                                            <td>{{ $j->operario?->nombre_completo }}</td>
                                        @endif
                                        <td><span class="inv-code">{{ $j->pedido?->codigo_pedido ?? 'General' }}</span></td>
                                        <td>{{ $j->hora_entrada }}</td>
                                        <td>
                                            @if($j->hora_salida)
                                                {{ $j->hora_salida }}
                                            @else
                                                <span class="inv-badge ok">● En curso</span>
                                            @endif
                                        </td>
                                        <td><strong>{{ number_format((float) $j->horas_normales, 2) }} h</strong></td>
                                        <td>{{ number_format((float) $j->horas_extra, 2) }} h</td>
                                        <td style="font-size:11px; color:#64748b;">{{ $j->observaciones }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" style="text-align:center; color:#7b8799; padding:24px;">
                                            No hay marcaciones registradas.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </section>

                <!-- HISTORIAL DE LIQUIDACIONES Y COMPROBANTES PDF (RF-09) -->
                <section class="inv-card">
                    <div class="inv-card-top">
                        <h2 class="inv-card-title">Liquidaciones de nómina y comprobantes PDF (RF-09)</h2>
                        <span class="inv-count">{{ $liquidaciones->count() }} roles de pago</span>
                    </div>

                    <div class="inv-table-wrap">
                        <table class="inv-table">
                            <thead>
                                <tr>
                                    <th>Periodo</th>
                                    @if($esAdmin)
                                        <th>Operario</th>
                                    @endif
                                    <th>Horas norm.</th>
                                    <th>Horas extra</th>
                                    <th>Deducciones</th>
                                    <th>Neto a pagar</th>
                                    <th>Comprobante</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($liquidaciones as $liq)
                                    <tr>
                                        <td>
                                            <strong>{{ $liq->periodo_inicio?->format('d/m/Y') }} — {{ $liq->periodo_fin?->format('d/m/Y') }}</strong>
                                        </td>
                                        @if($esAdmin)
                                            <td>{{ $liq->operario?->nombre_completo }}</td>
                                        @endif
                                        <td>{{ number_format((float) $liq->total_horas_normales, 2) }} h (${{ number_format((float) $liq->monto_horas_normales, 2) }})</td>
                                        <td>{{ number_format((float) $liq->total_horas_extra, 2) }} h (${{ number_format((float) $liq->monto_horas_extra, 2) }})</td>
                                        <td>${{ number_format((float) $liq->deducciones, 2) }}</td>
                                        <td><strong style="color:#059669;">${{ number_format((float) $liq->neto_pagar, 2) }}</strong></td>
                                        <td>
                                            <a href="{{ route('jornadas.nomina.pdf', $liq) }}" target="_blank" class="btn-inv-edit" style="text-decoration:none;">
                                                Descargar PDF
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" style="text-align:center; color:#7b8799; padding:24px;">
                                            Aún no se han generado liquidaciones de nómina.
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
