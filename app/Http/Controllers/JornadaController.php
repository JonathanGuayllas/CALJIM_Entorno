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
                        'horas_normales' => 8.00,
                        'horas_extra' => 1.00,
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
    public function index()
    {
        $usuario = Auth::user();
        if ($usuario->rol === 'cliente') {
            abort(403, 'Acceso denegado: módulo exclusivo de Operarios y Administración.');
        }

        self::asegurarDatosIniciales();

        $hoy = now()->toDateString();

        if ($usuario->rol === 'operario') {
            $jornadaHoy = JornadaLaboral::where('operario_id', $usuario->id)
                ->where('fecha', $hoy)
                ->orderBy('id', 'desc')
                ->first();

            $jornadas = JornadaLaboral::with(['operario', 'pedido'])
                ->where('operario_id', $usuario->id)
                ->orderBy('fecha', 'desc')
                ->orderBy('id', 'desc')
                ->get();

            $liquidaciones = LiquidacionNomina::with('operario')
                ->where('operario_id', $usuario->id)
                ->orderBy('id', 'desc')
                ->get();

            $pedidosAsignados = Pedido::where('operario_id', $usuario->id)
                ->orderBy('id', 'desc')
                ->get();

            $operarios = collect();
        } else {
            $jornadaHoy = null;
            $jornadas = JornadaLaboral::with(['operario', 'pedido'])
                ->orderBy('fecha', 'desc')
                ->orderBy('id', 'desc')
                ->get();

            $liquidaciones = LiquidacionNomina::with('operario')
                ->orderBy('id', 'desc')
                ->get();

            $pedidosAsignados = collect();
            $operarios = Usuario::where('rol', 'operario')
                ->where('estado', 1)
                ->orderBy('nombre_completo')
                ->get();
        }

        return view('jornadas.index', [
            'usuario' => $usuario,
            'esAdmin' => $usuario->rol === 'admin',
            'jornadaHoy' => $jornadaHoy,
            'jornadas' => $jornadas,
            'liquidaciones' => $liquidaciones,
            'pedidosAsignados' => $pedidosAsignados,
            'operarios' => $operarios,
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
            'horas_normales' => 0.00,
            'horas_extra' => 0.00,
            'observaciones' => $request->input('observaciones') ?: 'Inicio de jornada en campo.',
        ]);

        return redirect()->route('jornadas.index')
            ->with('exito', 'Ingreso registrado correctamente a las ' . now()->format('H:i:s') . '.');
    }

    /**
     * Marca la salida y calcula horas normales y extra trabajadas (RF-08).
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

        $minutos = max(30, $inicio->diffInMinutes($fin));
        $totalHoras = round($minutos / 60, 2);

        $horasNormales = min(8.00, $totalHoras);
        $horasExtra = max(0.00, round($totalHoras - 8.00, 2));

        $jornada->update([
            'hora_salida' => $horaSalida,
            'pedido_id' => $request->input('pedido_id') ?: $jornada->pedido_id,
            'horas_normales' => $horasNormales,
            'horas_extra' => $horasExtra,
            'observaciones' => $request->input('observaciones') ?: $jornada->observaciones,
        ]);

        return redirect()->route('jornadas.index')
            ->with('exito', "Salida registrada ({$horaSalida}). Total computado: {$totalHoras} h.");
    }

    /**
     * Calcula y genera una liquidación de nómina para un operario en un periodo (Solo Admin - RF-09).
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
        $tarifa = (float) ($operario->tarifa_hora ?? 8.50);

        $jornadas = JornadaLaboral::where('operario_id', $operario->id)
            ->whereBetween('fecha', [$datos['periodo_inicio'], $datos['periodo_fin']])
            ->whereNotNull('hora_salida')
            ->get();

        $totalNormales = (float) $jornadas->sum('horas_normales');
        $totalExtra = (float) $jornadas->sum('horas_extra');

        $montoNormales = round($totalNormales * $tarifa, 2);
        $montoExtra = round($totalExtra * ($tarifa * 1.5), 2);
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

        return redirect()->route('jornadas.index')
            ->with('exito', 'Liquidación de nómina generada para ' . $operario->nombre_completo . ' ($' . number_format($neto, 2) . ').');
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
     * Exporta las marcaciones de jornadas a un archivo CSV (Solo Admin).
     */
    public function exportCsv()
    {
        if (Auth::user()->rol !== 'admin') {
            abort(403);
        }

        $jornadas = JornadaLaboral::with(['operario', 'pedido'])
            ->orderBy('fecha', 'desc')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="jornadas-caljim.csv"',
        ];

        $callback = function () use ($jornadas) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, ['Fecha', 'Operario', 'Pedido', 'Entrada', 'Salida', 'Horas Normales', 'Horas Extra', 'Observaciones']);

            foreach ($jornadas as $j) {
                fputcsv($file, [
                    $j->fecha?->format('d/m/Y'),
                    $j->operario?->nombre_completo ?? 'Operario',
                    $j->pedido?->codigo_pedido ?? 'General',
                    $j->hora_entrada,
                    $j->hora_salida ?? 'En curso',
                    number_format((float) $j->horas_normales, 2, '.', ''),
                    number_format((float) $j->horas_extra, 2, '.', ''),
                    $j->observaciones ?? '',
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
