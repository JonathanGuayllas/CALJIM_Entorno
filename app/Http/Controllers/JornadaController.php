<?php

namespace App\Http\Controllers;

use App\Models\JornadaLaboral;
use App\Models\LiquidacionNomina;
use App\Models\Pedido;
use App\Models\Usuario;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class JornadaController extends Controller
{
    /**
     * Calcula horas normales, suplementarias (50% - 1.5x) y extraordinarias (100% - 2.0x)
     * conforme al Art. 55 del Código del Trabajo de Ecuador.
     */
    public static function calcularHorasEcuador(Carbon $inicio, Carbon $fin, int $minutosAlmuerzo = 0): array
    {
        if ($fin->lt($inicio)) {
            $fin = $fin->copy()->addDay();
        }

        $segundos = $inicio->diffInSeconds($fin);

        // Marcaciones menores a 5 minutos se consideran erróneas/accidentales: no suman mínimo forzado
        if ($segundos < 300) {
            return [
                'minutos_almuerzo' => 0,
                'horas_normales' => 0.00,
                'horas_extra' => 0.00,
                'horas_extra_100' => 0.00,
                'estado_revision' => 'por_revisar',
            ];
        }

        $minBrutos = $segundos / 60;
        $almuerzo = max(0, min($minutosAlmuerzo, (int) floor($minBrutos)));
        $minNetos = max(0, $minBrutos - $almuerzo);
        $horasNetas = round($minNetos / 60, 2);

        // Fines de semana (sábado o domingo): recargo 100% (horas extraordinarias)
        if ($inicio->isWeekend()) {
            return [
                'minutos_almuerzo' => $almuerzo,
                'horas_normales' => 0.00,
                'horas_extra' => 0.00,
                'horas_extra_100' => $horasNetas,
                'estado_revision' => 'correcta',
            ];
        }

        $horasNormales = min(8.00, $horasNetas);
        $excedente = max(0.00, round($horasNetas - 8.00, 2));

        // Separar excedente nocturno (00:00 a 06:00 -> 100%) vs diurno/vespertino (06:00 a 24:00 -> 50%)
        $extra50 = $excedente;
        $extra100 = 0.00;

        if ($excedente > 0) {
            $minNocturnos = self::minutosEnFranjaNocturna($inicio, $fin);
            if ($minNocturnos > 0) {
                $horasNocturnas = round($minNocturnos / 60, 2);
                $extra100 = min($excedente, $horasNocturnas);
                $extra50 = round(max(0.00, $excedente - $extra100), 2);
            }
        }

        return [
            'minutos_almuerzo' => $almuerzo,
            'horas_normales' => $horasNormales,
            'horas_extra' => $extra50,
            'horas_extra_100' => $extra100,
            'estado_revision' => 'correcta',
        ];
    }

    /**
     * Cuenta los minutos del intervalo [inicio, fin] que caen entre las 00:00 y las 06:00.
     */
    private static function minutosEnFranjaNocturna(Carbon $inicio, Carbon $fin): int
    {
        $minutos = 0;
        $cursor = $inicio->copy()->startOfMinute();
        $limite = $fin->copy()->startOfMinute();

        while ($cursor->lt($limite)) {
            $hora = $cursor->hour;
            if ($hora >= 0 && $hora < 6) {
                $minutos++;
            }
            $cursor->addMinute();
        }

        return $minutos;
    }

    /**
     * Si jornadas_laborales está vacía, inserta 1 jornada cerrada de muestra para Alfonso Ocampo.
     */
    public static function asegurarDatosIniciales(): void
    {
        try {
            PedidoController::asegurarDatosIniciales();

            if (JornadaLaboral::count() === 0) {
                $operario = Usuario::where('rol', 'operario')->first();
                $pedido = Pedido::where('codigo_pedido', 'CJ-2050')->first() ?? Pedido::first();

                if ($operario) {
                    JornadaLaboral::create([
                        'operario_id' => $operario->id,
                        'pedido_id' => $pedido?->id,
                        'fecha' => now()->subDay()->toDateString(),
                        'hora_entrada' => '07:00:00',
                        'hora_salida' => '16:00:00',
                        'minutos_almuerzo' => 60,
                        'horas_normales' => 8.00,
                        'horas_extra' => 0.00,
                        'horas_extra_100' => 0.00,
                        'estado_revision' => 'correcta',
                        'observaciones' => 'Despacho de arena de río en sector central de Paquisha.',
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // No interrumpir si hay un error temporal
        }
    }

    /**
     * Muestra Jornadas Laborales y Nómina según el rol RBAC (RF-08, RF-09).
     */
    public function index(Request $request)
    {
        $usuario = Auth::user();
        if ($usuario->rol === 'cliente') {
            abort(403, 'Acceso denegado: módulo exclusivo de Operarios y Administración.');
        }

        self::asegurarDatosIniciales();

        $esAdmin = $usuario->rol === 'admin';
        $hoy = now()->toDateString();
        $desde = $request->query('desde', now()->startOfMonth()->toDateString());
        $hasta = $request->query('hasta', $hoy);
        $tab = $request->query('tab', 'marcaciones');
        if (! in_array($tab, ['marcaciones', 'roles'], true)) {
            $tab = 'marcaciones';
        }

        if ($esAdmin) {
            $operarios = Usuario::where('rol', 'operario')
                ->where('estado', 1)
                ->orderBy('nombre_completo')
                ->get();

            $operarioIdReq = (int) $request->query('operario_id', 0);
            $operarioActivo = $operarios->firstWhere('id', $operarioIdReq) ?? $operarios->first();
            $jornadaHoy = null;
            $pedidosAsignados = collect();
        } else {
            $operarios = collect();
            $operarioActivo = $usuario;
            $jornadaHoy = JornadaLaboral::where('operario_id', $usuario->id)
                ->where('fecha', $hoy)
                ->orderBy('id', 'desc')
                ->first();
            $pedidosAsignados = Pedido::where('operario_id', $usuario->id)
                ->orderBy('id', 'desc')
                ->get();
        }

        $jornadasQuery = JornadaLaboral::with(['operario', 'pedido'])
            ->whereBetween('fecha', [$desde, $hasta]);

        $liquidacionesQuery = LiquidacionNomina::with('operario')
            ->where('periodo_inicio', '<=', $hasta)
            ->where('periodo_fin', '>=', $desde);

        if ($operarioActivo) {
            $jornadasQuery->where('operario_id', $operarioActivo->id);
            $liquidacionesQuery->where('operario_id', $operarioActivo->id);
        }

        $jornadas = $jornadasQuery
            ->orderBy('fecha', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $liquidaciones = $liquidacionesQuery
            ->orderBy('id', 'desc')
            ->get();

        $totalNormales = (float) $jornadas->sum('horas_normales');
        $totalExtra50 = (float) $jornadas->sum('horas_extra');
        $totalExtra100 = (float) $jornadas->sum('horas_extra_100');
        $totalExtra = round($totalExtra50 + $totalExtra100, 2);

        $porRevisarCount = $jornadas->filter(function (JornadaLaboral $j) {
            return $j->estado_revision === 'por_revisar' || $j->hora_salida === null;
        })->count();

        $tarifaActiva = (float) ($operarioActivo?->tarifa_hora ?? 8.50);
        $montoNormales = round($totalNormales * $tarifaActiva, 2);
        $montoExtra50 = round($totalExtra50 * ($tarifaActiva * 1.5), 2);
        $montoExtra100 = round($totalExtra100 * ($tarifaActiva * 2.0), 2);
        $netoEstimado = round($montoNormales + $montoExtra50 + $montoExtra100, 2);

        return view('jornadas.index', [
            'usuario' => $usuario,
            'esAdmin' => $esAdmin,
            'operarios' => $operarios,
            'operarioActivo' => $operarioActivo,
            'desde' => $desde,
            'hasta' => $hasta,
            'tab' => $tab,
            'jornadaHoy' => $jornadaHoy,
            'jornadas' => $jornadas,
            'liquidaciones' => $liquidaciones,
            'pedidosAsignados' => $pedidosAsignados,
            'totalNormales' => $totalNormales,
            'totalExtra50' => $totalExtra50,
            'totalExtra100' => $totalExtra100,
            'totalExtra' => $totalExtra,
            'porRevisarCount' => $porRevisarCount,
            'tarifaActiva' => $tarifaActiva,
            'montoNormales' => $montoNormales,
            'montoExtra50' => $montoExtra50,
            'montoExtra100' => $montoExtra100,
            'netoEstimado' => $netoEstimado,
        ]);
    }

    /**
     * Marca la entrada del operario en campo (RF-08).
     */
    public function registrarIngreso(Request $request)
    {
        $usuario = Auth::user();
        if ($usuario->rol !== 'operario') {
            abort(403, 'Solo los operarios pueden registrar marcación de jornada.');
        }

        $hoy = now()->toDateString();
        $abierta = JornadaLaboral::where('operario_id', $usuario->id)
            ->where('fecha', $hoy)
            ->whereNull('hora_salida')
            ->first();

        if ($abierta) {
            return redirect()->route('jornadas.index')
                ->with('exito', 'Ya tienes una jornada iniciada hoy a las ' . $abierta->hora_entrada . '.');
        }

        JornadaLaboral::create([
            'operario_id' => $usuario->id,
            'pedido_id' => $request->input('pedido_id') ?: null,
            'fecha' => $hoy,
            'hora_entrada' => now()->format('H:i:s'),
            'hora_salida' => null,
            'minutos_almuerzo' => 0,
            'horas_normales' => 0.00,
            'horas_extra' => 0.00,
            'horas_extra_100' => 0.00,
            'estado_revision' => 'por_revisar',
            'observaciones' => $request->input('observaciones') ?: 'Inicio de jornada en campo.',
        ]);

        return redirect()->route('jornadas.index')
            ->with('exito', 'Ingreso registrado correctamente a las ' . now()->format('H:i:s') . '.');
    }

    /**
     * Marca la salida y calcula horas reales (sin mínimo forzado) con almuerzo y recargos de Ecuador (RF-08).
     */
    public function registrarSalida(Request $request, JornadaLaboral $jornada)
    {
        $usuario = Auth::user();
        if ($usuario->rol !== 'operario' || $jornada->operario_id !== $usuario->id) {
            abort(403);
        }

        if ($jornada->hora_salida !== null) {
            return redirect()->route('jornadas.index')
                ->with('exito', 'Esta jornada ya fue cerrada.');
        }

        $horaSalida = now()->format('H:i:s');
        $inicio = Carbon::parse($jornada->fecha->format('Y-m-d') . ' ' . $jornada->hora_entrada);
        $fin = Carbon::parse($jornada->fecha->format('Y-m-d') . ' ' . $horaSalida);
        $duracionMin = $inicio->diffInMinutes($fin);

        $incluyoAlmuerzo = $request->has('incluyo_almuerzo')
            ? $request->boolean('incluyo_almuerzo')
            : ($duracionMin >= 300);
        $minutosAlmuerzo = $incluyoAlmuerzo ? 60 : 0;

        $calc = self::calcularHorasEcuador($inicio, $fin, $minutosAlmuerzo);

        $jornada->update([
            'hora_salida' => $horaSalida,
            'pedido_id' => $request->input('pedido_id') ?: $jornada->pedido_id,
            'minutos_almuerzo' => $calc['minutos_almuerzo'],
            'horas_normales' => $calc['horas_normales'],
            'horas_extra' => $calc['horas_extra'],
            'horas_extra_100' => $calc['horas_extra_100'],
            'estado_revision' => $calc['estado_revision'],
            'observaciones' => $request->input('observaciones') ?: $jornada->observaciones,
        ]);

        if ($calc['estado_revision'] === 'por_revisar') {
            return redirect()->route('jornadas.index')
                ->with('exito', "Salida registrada ({$horaSalida}). Marcación menor a 5 minutos: quedó marcada para revisión administrativa sin sumar horas.");
        }

        $totalHoras = $calc['horas_normales'] + $calc['horas_extra'] + $calc['horas_extra_100'];

        return redirect()->route('jornadas.index')
            ->with('exito', "Salida registrada ({$horaSalida}). Total neto: " . number_format($totalHoras, 2, ',', '.') . ' h.');
    }

    /**
     * Permite al administrador corregir horarios/almuerzo y validar una marcación por revisar.
     */
    public function revisarJornada(Request $request, JornadaLaboral $jornada)
    {
        if (Auth::user()->rol !== 'admin') {
            abort(403, 'Solo el Administrador puede revisar marcaciones.');
        }

        $datos = $request->validate([
            'hora_entrada' => ['required', 'date_format:H:i'],
            'hora_salida' => ['required', 'date_format:H:i'],
            'minutos_almuerzo' => ['required', 'integer', 'min:0', 'max:180'],
            'observaciones' => ['nullable', 'string', 'max:255'],
        ]);

        $inicio = Carbon::parse($jornada->fecha->format('Y-m-d') . ' ' . $datos['hora_entrada'] . ':00');
        $fin = Carbon::parse($jornada->fecha->format('Y-m-d') . ' ' . $datos['hora_salida'] . ':00');
        $calc = self::calcularHorasEcuador($inicio, $fin, (int) $datos['minutos_almuerzo']);

        if ($calc['estado_revision'] === 'por_revisar') {
            return back()->withErrors([
                'hora_salida' => 'La duración sigue siendo menor a 5 minutos. Corrige el horario o descarta la marcación accidental.',
            ]);
        }

        $jornada->update([
            'hora_entrada' => $datos['hora_entrada'] . ':00',
            'hora_salida' => $datos['hora_salida'] . ':00',
            'minutos_almuerzo' => $calc['minutos_almuerzo'],
            'horas_normales' => $calc['horas_normales'],
            'horas_extra' => $calc['horas_extra'],
            'horas_extra_100' => $calc['horas_extra_100'],
            'estado_revision' => 'correcta',
            'observaciones' => $datos['observaciones'] ?? $jornada->observaciones,
        ]);

        return back()->with('exito', 'Marcación revisada y recalculada correctamente.');
    }

    /**
     * Descarta una marcación accidental o inválida (Solo Admin).
     */
    public function destroy(JornadaLaboral $jornada)
    {
        if (Auth::user()->rol !== 'admin') {
            abort(403, 'Solo el Administrador puede descartar marcaciones.');
        }

        $fecha = $jornada->fecha?->format('d/m/Y') ?? '';
        $jornada->delete();

        return back()->with('exito', "Marcación accidental del {$fecha} descartada.");
    }

    /**
     * Calcula y genera una liquidación de nómina bloqueando si hay marcaciones por revisar (Solo Admin - RF-09).
     */
    public function liquidarNomina(Request $request)
    {
        if (Auth::user()->rol !== 'admin') {
            abort(403, 'Solo el Administrador puede liquidar nómina.');
        }

        $datos = $request->validate([
            'operario_id' => ['required', 'exists:usuarios,id'],
            'periodo_inicio' => ['required', 'date'],
            'periodo_fin' => ['required', 'date', 'after_or_equal:periodo_inicio'],
            'deducciones' => ['nullable', 'numeric', 'min:0'],
        ], [
            'periodo_fin.after_or_equal' => 'La fecha fin debe ser igual o posterior a la fecha de inicio.',
        ]);

        $operario = Usuario::where('id', $datos['operario_id'])->where('rol', 'operario')->firstOrFail();

        $pendientes = JornadaLaboral::where('operario_id', $operario->id)
            ->whereBetween('fecha', [$datos['periodo_inicio'], $datos['periodo_fin']])
            ->where(function ($q) {
                $q->where('estado_revision', 'por_revisar')
                    ->orWhereNull('hora_salida');
            })
            ->count();

        if ($pendientes > 0) {
            return redirect()->route('jornadas.index', [
                'operario_id' => $operario->id,
                'desde' => $datos['periodo_inicio'],
                'hasta' => $datos['periodo_fin'],
            ])->withErrors([
                'liquidar' => "No se puede liquidar: hay {$pendientes} marcación(es) por revisar o sin salida en este periodo.",
            ]);
        }

        $tarifa = (float) ($operario->tarifa_hora ?? 8.50);

        $jornadas = JornadaLaboral::where('operario_id', $operario->id)
            ->whereBetween('fecha', [$datos['periodo_inicio'], $datos['periodo_fin']])
            ->whereNotNull('hora_salida')
            ->get();

        $totalNormales = (float) $jornadas->sum('horas_normales');
        $totalExtra50 = (float) $jornadas->sum('horas_extra');
        $totalExtra100 = (float) $jornadas->sum('horas_extra_100');
        $totalExtra = round($totalExtra50 + $totalExtra100, 2);

        $montoNormales = round($totalNormales * $tarifa, 2);
        $montoExtra = round(($totalExtra50 * $tarifa * 1.5) + ($totalExtra100 * $tarifa * 2.0), 2);
        $deducciones = round((float) ($datos['deducciones'] ?? 0), 2);
        $neto = max(0.00, round($montoNormales + $montoExtra - $deducciones, 2));

        LiquidacionNomina::create([
            'operario_id' => $operario->id,
            'periodo_inicio' => $datos['periodo_inicio'],
            'periodo_fin' => $datos['periodo_fin'],
            'total_horas_normales' => $totalNormales,
            'total_horas_extra' => $totalExtra,
            'monto_horas_normales' => $montoNormales,
            'monto_horas_extra' => $montoExtra,
            'deducciones' => $deducciones,
            'neto_pagar' => $neto,
            'fecha_pago' => now()->toDateString(),
        ]);

        return redirect()->route('jornadas.index', [
            'operario_id' => $operario->id,
            'desde' => $datos['periodo_inicio'],
            'hasta' => $datos['periodo_fin'],
            'tab' => 'roles',
        ])->with('exito', 'Liquidación de nómina generada para ' . $operario->nombre_completo . ' ($' . number_format($neto, 2, ',', '.') . ').');
    }

    /**
     * Genera el comprobante de liquidación de nómina en PDF usando DomPDF (RF-09).
     */
    public function nominaPdf(LiquidacionNomina $liquidacion)
    {
        $usuario = Auth::user();
        if ($usuario->rol === 'cliente' || ($usuario->rol === 'operario' && $liquidacion->operario_id !== $usuario->id)) {
            abort(403);
        }

        $liquidacion->load('operario');

        $pdf = Pdf::loadView('pdf.nomina', [
            'liquidacion' => $liquidacion,
        ]);

        return $pdf->stream('rol-pago-caljim-' . $liquidacion->id . '.pdf');
    }

    /**
     * Exporta las marcaciones filtradas de jornadas a CSV (Solo Admin).
     */
    public function exportCsv(Request $request)
    {
        if (Auth::user()->rol !== 'admin') {
            abort(403);
        }

        $query = JornadaLaboral::with(['operario', 'pedido'])->orderBy('fecha', 'desc');
        if ($request->filled('operario_id')) {
            $query->where('operario_id', (int) $request->query('operario_id'));
        }
        if ($request->filled('desde') && $request->filled('hasta')) {
            $query->whereBetween('fecha', [$request->query('desde'), $request->query('hasta')]);
        }

        $jornadas = $query->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="jornadas-caljim.csv"',
        ];

        $callback = function () use ($jornadas) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, ['Fecha', 'Operario', 'Pedido', 'Entrada', 'Salida', 'Almuerzo (min)', 'Horas Normales', 'Extra 50%', 'Extra 100%', 'Estado', 'Observaciones']);

            foreach ($jornadas as $j) {
                fputcsv($file, [
                    $j->fecha?->format('d/m/Y'),
                    $j->operario?->nombre_completo ?? 'Operario',
                    $j->pedido?->codigo_pedido ?? 'General',
                    $j->hora_entrada,
                    $j->hora_salida ?? 'En curso',
                    (int) ($j->minutos_almuerzo ?? 0),
                    number_format((float) $j->horas_normales, 2, '.', ''),
                    number_format((float) $j->horas_extra, 2, '.', ''),
                    number_format((float) ($j->horas_extra_100 ?? 0), 2, '.', ''),
                    $j->estado_revision ?? 'correcta',
                    $j->observaciones ?? '',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
