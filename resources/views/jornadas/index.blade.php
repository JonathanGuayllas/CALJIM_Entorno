<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CALJIM — {{ $esAdmin ? 'Jornadas y nómina' : 'Mi jornada' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/estilos.css') }}?v={{ filemtime(public_path('css/estilos.css')) }}">
</head>
<body>
    <div class="dash-shell">
        @include('partials.sidebar')

        <div class="dash-main jor-page-v2">
            <main class="jor-content-v2">
                <header class="jor-header-v2">
                    <h1 class="jor-h1-v2">{{ $esAdmin ? 'Jornadas y nómina' : 'Mi jornada' }}</h1>

                    <div class="jor-header-actions">
                        @if($esAdmin)
                            <a href="{{ route('jornadas.csv', array_filter(['operario_id' => $operarioActivo?->id, 'desde' => $desde, 'hasta' => $hasta])) }}"
                               class="btn-ped-export">
                                Exportar CSV
                            </a>
                        @else
                            @if(!$jornadaHoy)
                                <form action="{{ route('jornadas.ingreso') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn-dash-green">Registrar ingreso</button>
                                </form>
                            @elseif(!$jornadaHoy->hora_salida)
                                <span class="inv-badge ok">● En curso desde {{ substr($jornadaHoy->hora_entrada, 0, 5) }}</span>
                            @endif
                        @endif
                    </div>
                </header>

                <form method="GET" action="{{ route('jornadas.index') }}" class="jor-filter-bar" aria-label="Filtrar periodo y operario">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    @if($esAdmin)
                        <div class="jor-filter-group">
                            <select name="operario_id" class="ped-select" aria-label="Operario" onchange="this.form.submit()">
                                @foreach($operarios as $op)
                                    <option value="{{ $op->id }}" {{ $operarioActivo?->id === $op->id ? 'selected' : '' }}>
                                        {{ $op->nombre_completo }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <label class="jor-filter-date">
                        <span>Desde</span>
                        <input type="date" name="desde" class="ped-select" value="{{ $desde }}" onchange="this.form.submit()">
                    </label>
                    <label class="jor-filter-date">
                        <span>Hasta</span>
                        <input type="date" name="hasta" class="ped-select" value="{{ $hasta }}" onchange="this.form.submit()">
                    </label>
                </form>

                @if(session('exito'))
                    <div class="dash-alert-ok" style="margin-bottom:16px;">{{ session('exito') }}</div>
                @endif
                @if($errors->any())
                    <div class="auth-alert auth-alert-error" style="margin-bottom:16px;">{{ $errors->first() }}</div>
                @endif

                @if(!$esAdmin && $jornadaHoy && !$jornadaHoy->hora_salida)
                    <section class="jor-card-v2" style="margin-bottom:18px;">
                        <h2 class="fac-panel-title" style="margin-bottom:12px;">Cerrar jornada de hoy</h2>
                        <form action="{{ route('jornadas.salida', $jornadaHoy) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <div class="mat-form-grid" style="margin-top:0;">
                                <div class="ped-field">
                                    <label class="ped-label" for="op_pedido_id">Pedido / orden (opcional)</label>
                                    <select id="op_pedido_id" name="pedido_id" class="ped-select">
                                        <option value="">General</option>
                                        @foreach($pedidosAsignados as $ped)
                                            <option value="{{ $ped->id }}">{{ $ped->codigo_pedido }} · {{ $ped->direccion_entrega }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="ped-field">
                                    <label class="ped-label" for="op_obs">Observaciones</label>
                                    <input id="op_obs" type="text" name="observaciones" class="ped-select" placeholder="Ej. Despacho en Paquisha centro">
                                </div>
                            </div>
                            <label class="fac-check-row" style="margin-top:12px;">
                                <input type="checkbox" name="incluyo_almuerzo" value="1" checked>
                                <span>Incluyó 1 hora de descanso / almuerzo (se descuenta automáticamente)</span>
                            </label>
                            <button type="submit" class="btn-dash-amber" style="margin-top:12px;">Registrar salida</button>
                        </form>
                    </section>
                @endif

                <section class="jor-kpi-grid" aria-label="Resumen de horas y alertas">
                    <article class="jor-kpi-card">
                        <span class="fac-kpi-label">Horas normales</span>
                        <strong class="jor-kpi-val">{{ number_format($totalNormales, 2, ',', '.') }} h</strong>
                    </article>
                    <article class="jor-kpi-card">
                        <span class="fac-kpi-label">Horas extra</span>
                        <strong class="jor-kpi-val">{{ number_format($totalExtra, 2, ',', '.') }} h</strong>
                        @if($totalExtra > 0)
                            <span class="jor-kpi-sub">
                                50%: {{ number_format($totalExtra50, 2, ',', '.') }} h · 100%: {{ number_format($totalExtra100, 2, ',', '.') }} h
                            </span>
                        @endif
                    </article>
                    <article class="jor-kpi-card">
                        <span class="fac-kpi-label">Marcaciones por revisar</span>
                        <strong class="jor-kpi-val {{ $porRevisarCount > 0 ? 'err' : '' }}">{{ $porRevisarCount }}</strong>
                    </article>
                </section>

                <div class="jor-layout-v2 {{ $esAdmin ? '' : 'is-full' }}">
                    <section class="jor-card-v2">
                        <nav class="jor-tabs" aria-label="Vista de registros">
                            <a href="{{ route('jornadas.index', array_filter(['operario_id' => $esAdmin ? $operarioActivo?->id : null, 'desde' => $desde, 'hasta' => $hasta, 'tab' => 'marcaciones'])) }}"
                               class="fac-pill {{ $tab === 'marcaciones' ? 'active' : '' }}">
                                Marcaciones ({{ $jornadas->count() }})
                            </a>
                            <a href="{{ route('jornadas.index', array_filter(['operario_id' => $esAdmin ? $operarioActivo?->id : null, 'desde' => $desde, 'hasta' => $hasta, 'tab' => 'roles'])) }}"
                               class="fac-pill {{ $tab === 'roles' ? 'active' : '' }}">
                                Roles de pago ({{ $liquidaciones->count() }})
                            </a>
                        </nav>

                        @if($tab === 'marcaciones')
                            <div class="jor-list">
                                @forelse($jornadas as $j)
                                    @php
                                        $esPorRevisar = $j->estado_revision === 'por_revisar' || $j->hora_salida === null;
                                        $duracionTexto = '';
                                        if ($j->hora_salida) {
                                            $iniC = \Carbon\Carbon::parse($j->fecha->format('Y-m-d') . ' ' . $j->hora_entrada);
                                            $finC = \Carbon\Carbon::parse($j->fecha->format('Y-m-d') . ' ' . $j->hora_salida);
                                            if ($finC->lt($iniC)) $finC->addDay();
                                            $seg = $iniC->diffInSeconds($finC);
                                            if ($seg < 60) {
                                                $duracionTexto = "({$seg} segundos)";
                                            } elseif ($j->minutos_almuerzo > 0) {
                                                $duracionTexto = "({$j->minutos_almuerzo} min almuerzo desc.)";
                                            }
                                        }
                                        $tituloRow = $j->pedido?->codigo_pedido
                                            ? $j->pedido->codigo_pedido . ': ' . ($j->pedido->direccion_entrega ?: 'Obra asignada')
                                            : 'General';
                                        $totalExtraRow = (float) $j->horas_extra + (float) ($j->horas_extra_100 ?? 0);
                                    @endphp
                                    <article class="jor-row">
                                        <div class="jor-date">{{ $j->fecha?->format('d/m') }}</div>
                                        <div class="jor-detail">
                                            <strong>{{ $tituloRow }}</strong>
                                            <span>
                                                @if($j->hora_salida)
                                                    {{ substr($j->hora_entrada, 0, 8) }} a {{ substr($j->hora_salida, 0, 8) }}
                                                    {{ $duracionTexto }}
                                                @else
                                                    Desde {{ substr($j->hora_entrada, 0, 5) }} (sin salida)
                                                @endif
                                            </span>
                                        </div>
                                        <div class="jor-hours">
                                            <span>Normal: <strong>{{ number_format((float) $j->horas_normales, 2, ',', '.') }} h</strong></span>
                                            <span>
                                                Extra: <strong>{{ number_format($totalExtraRow, 2, ',', '.') }} h</strong>
                                                @if((float) ($j->horas_extra_100 ?? 0) > 0)
                                                    <small>(100%)</small>
                                                @endif
                                            </span>
                                        </div>
                                        <div class="jor-status-cell">
                                            @if($esPorRevisar && $esAdmin)
                                                <button type="button" class="btn-jor-review"
                                                        onclick="abrirModalRevision({{ $j->id }}, '{{ $j->fecha?->format('d/m/Y') }}', '{{ substr($j->hora_entrada, 0, 5) }}', '{{ $j->hora_salida ? substr($j->hora_salida, 0, 5) : '' }}', {{ (int) ($j->minutos_almuerzo ?? 0) }}, {{ json_encode($j->observaciones ?? '') }}, '{{ route('jornadas.revisar', $j) }}', '{{ route('jornadas.destroy', $j) }}')">
                                                    Revisar
                                                </button>
                                            @elseif($esPorRevisar)
                                                <span class="jor-dot-status warn">Por revisar</span>
                                            @else
                                                <span class="jor-dot-status ok">Correcta</span>
                                            @endif
                                        </div>
                                    </article>
                                @empty
                                    <div class="fac-empty-cell" style="text-align:center; padding:26px;">
                                        No hay marcaciones en este periodo.
                                    </div>
                                @endforelse
                            </div>
                        @else
                            <div class="inv-table-wrap">
                                <table class="fac-table-v2">
                                    <thead>
                                        <tr>
                                            <th>Periodo</th>
                                            <th class="num">H. normales</th>
                                            <th class="num">H. extra</th>
                                            <th class="num">Deducciones</th>
                                            <th class="num">Neto</th>
                                            <th aria-label="Comprobante"></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($liquidaciones as $liq)
                                            <tr>
                                                <td>
                                                    <div class="fac-cell-main">{{ $liq->periodo_inicio?->format('d/m/Y') }} — {{ $liq->periodo_fin?->format('d/m/Y') }}</div>
                                                    <div class="fac-cell-sub">Pagado: {{ $liq->fecha_pago?->format('d/m/Y') }}</div>
                                                </td>
                                                <td class="num">{{ number_format((float) $liq->total_horas_normales, 2, ',', '.') }} h</td>
                                                <td class="num">{{ number_format((float) $liq->total_horas_extra, 2, ',', '.') }} h</td>
                                                <td class="num">${{ number_format((float) $liq->deducciones, 2, ',', '.') }}</td>
                                                <td class="num"><strong class="fac-cell-total">${{ number_format((float) $liq->neto_pagar, 2, ',', '.') }}</strong></td>
                                                <td>
                                                    <div class="fac-row-actions">
                                                        <a href="{{ route('jornadas.nomina.pdf', $liq) }}" target="_blank" class="btn-fac-pdf">PDF</a>
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="6" class="fac-empty-cell">
                                                    Aún no hay roles de pago generados en este periodo.
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </section>

                    @if($esAdmin)
                        <aside class="jor-panel-v2">
                            <div class="jor-panel-head">
                                <h2 class="fac-panel-title">Liquidación</h2>
                                <span class="jor-rate-tag">${{ number_format($tarifaActiva, 2, ',', '.') }}/h</span>
                            </div>

                            <div class="fac-breakdown-box">
                                <div class="fac-breakdown-row">
                                    <span>{{ number_format($totalNormales, 2, ',', '.') }} h × tarifa</span>
                                    <span>${{ number_format($montoNormales, 2, ',', '.') }}</span>
                                </div>
                                <div class="fac-breakdown-row">
                                    <span>{{ number_format($totalExtra50, 2, ',', '.') }} h extra × 1,5</span>
                                    <span>${{ number_format($montoExtra50, 2, ',', '.') }}</span>
                                </div>
                                @if($totalExtra100 > 0)
                                    <div class="fac-breakdown-row">
                                        <span>{{ number_format($totalExtra100, 2, ',', '.') }} h extra × 2,0</span>
                                        <span>${{ number_format($montoExtra100, 2, ',', '.') }}</span>
                                    </div>
                                @endif
                                <div class="fac-breakdown-row">
                                    <span>Deducciones</span>
                                    <span id="jorPrevDed">$0,00</span>
                                </div>
                                <div class="fac-breakdown-total">
                                    <span>Neto</span>
                                    <strong id="jorPrevNeto">${{ number_format($netoEstimado, 2, ',', '.') }}</strong>
                                </div>
                            </div>

                            @if($operarioActivo)
                                <form action="{{ route('jornadas.liquidar') }}" method="POST" class="fac-panel-form">
                                    @csrf
                                    <input type="hidden" name="operario_id" value="{{ $operarioActivo->id }}">
                                    <input type="hidden" name="periodo_inicio" value="{{ $desde }}">
                                    <input type="hidden" name="periodo_fin" value="{{ $hasta }}">

                                    <div class="ped-field">
                                        <label for="jorDeducciones" class="ped-label">Deducciones ($)</label>
                                        <input id="jorDeducciones" type="number" name="deducciones" class="ped-select" value="0" min="0" step="0.01">
                                    </div>

                                    @if($porRevisarCount > 0)
                                        <p class="jor-lock-msg">
                                            Revisa {{ $porRevisarCount === 1 ? 'la marcación pendiente' : 'las ' . $porRevisarCount . ' marcaciones pendientes' }} antes de liquidar.
                                        </p>
                                    @endif

                                    <button type="submit"
                                            class="{{ ($porRevisarCount > 0 || ($totalNormales + $totalExtra) <= 0) ? 'btn-jor-disabled' : 'btn-ped-primary' }}"
                                            {{ ($porRevisarCount > 0 || ($totalNormales + $totalExtra) <= 0) ? 'disabled' : '' }}>
                                        Liquidar nómina
                                    </button>
                                </form>
                            @endif
                        </aside>
                    @endif
                </div>
            </main>
        </div>
    </div>

    @if($esAdmin)
        <dialog id="modalRevisarJornada" class="jor-review-dialog" aria-labelledby="jorRevTitle">
            <div class="flota-3d-dialog-head">
                <div>
                    <h3 id="jorRevTitle" class="fac-panel-title">Revisar marcación <span id="jorRevFecha"></span></h3>
                    <p class="fac-cell-sub" style="margin-top:4px;">Corrige el horario y el almuerzo, o descarta la marcación si fue accidental.</p>
                </div>
                <button type="button" class="auth-close-btn" onclick="document.getElementById('modalRevisarJornada').close()" aria-label="Cerrar">×</button>
            </div>

            <form id="formRevisarJornada" method="POST" class="fac-panel-form">
                @csrf
                @method('PATCH')
                <div class="mat-form-grid" style="margin-top:0;">
                    <div class="ped-field">
                        <label class="ped-label" for="revEntrada">Hora entrada</label>
                        <input id="revEntrada" type="time" name="hora_entrada" class="ped-select" required>
                    </div>
                    <div class="ped-field">
                        <label class="ped-label" for="revSalida">Hora salida</label>
                        <input id="revSalida" type="time" name="hora_salida" class="ped-select" required>
                    </div>
                </div>
                <div class="ped-field">
                    <label class="ped-label" for="revAlmuerzo">Almuerzo / descanso (minutos)</label>
                    <input id="revAlmuerzo" type="number" name="minutos_almuerzo" class="ped-select" min="0" max="180" value="60" required>
                </div>
                <div class="ped-field">
                    <label class="ped-label" for="revObs">Observaciones</label>
                    <input id="revObs" type="text" name="observaciones" class="ped-select" maxlength="255">
                </div>
                <button type="submit" class="btn-ped-primary">Guardar y validar</button>
            </form>

            <form id="formDescartarJornada" method="POST" style="margin-top:10px;"
                  onsubmit="return confirm('¿Seguro que deseas descartar esta marcación accidental?');">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn-ped-cancel">Descartar marcación</button>
            </form>
        </dialog>

        <script>
            (function () {
                const dedInput = document.getElementById('jorDeducciones');
                const dedEl = document.getElementById('jorPrevDed');
                const netoEl = document.getElementById('jorPrevNeto');
                const bruto = {{ json_encode($netoEstimado) }};

                function fmt(v) {
                    return '$' + Number(v || 0).toLocaleString('es-EC', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    });
                }

                if (dedInput && dedEl && netoEl) {
                    dedInput.addEventListener('input', function () {
                        const d = Math.max(0, parseFloat(dedInput.value) || 0);
                        dedEl.textContent = fmt(d);
                        netoEl.textContent = fmt(Math.max(0, bruto - d));
                    });
                }
            })();

            function abrirModalRevision(id, fecha, entrada, salida, almuerzo, obs, urlRevisar, urlDescartar) {
                document.getElementById('jorRevFecha').textContent = fecha;
                document.getElementById('revEntrada').value = entrada || '';
                document.getElementById('revSalida').value = salida || '';
                document.getElementById('revAlmuerzo').value = almuerzo || 0;
                document.getElementById('revObs').value = obs || '';
                document.getElementById('formRevisarJornada').action = urlRevisar;
                document.getElementById('formDescartarJornada').action = urlDescartar;
                document.getElementById('modalRevisarJornada').showModal();
            }
        </script>
    @endif
</body>
</html>
