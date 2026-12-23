<?php

namespace App\Http\Controllers;

use App\Models\Maquinaria;
use App\Models\Mantenimiento;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MaquinariaController extends Controller
{
    /**
     * Si la tabla mantenimientos está vacía, inserta 1 mantenimiento preventivo de demostración.
     */
    public static function asegurarDatosIniciales(): void
    {
        try {
            PedidoController::asegurarDatosIniciales();

            if (Mantenimiento::count() === 0) {
                $volqueta = Maquinaria::where('tipo', 'volqueta')->first() ?? Maquinaria::first();
                $admin = Usuario::where('rol', 'admin')->first() ?? Usuario::first();

                if ($volqueta && $admin) {
                    Mantenimiento::create([
                        'maquinaria_id' => $volqueta->id,
                        'responsable_id' => $admin->id,
                        'tipo' => 'preventivo',
                        'fecha_programada' => now()->addDays(5)->toDateString(),
                        'fecha_realizada' => null,
                        'horometro_registro' => $volqueta->horometro_actual,
                        'descripcion_trabajo' => 'Cambio de aceite de motor, filtros de combustible y revisión de frenos.',
                        'repuestos_utilizados' => 'Filtro de aceite 15W40, filtro de aire primario',
                        'subtotal_sin_iva' => round(145.00 / 1.15, 2),
                        'monto_iva' => round(145.00 - round(145.00 / 1.15, 2), 2),
                        'costo_total' => 145.00,
                        'estado' => 'pendiente',
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // No interrumpir si hay un error temporal
        }
    }

    /**
     * Muestra la pantalla de Flota, Equipos y Mantenimientos con filtros y estados visuales.
     */
    public function index(Request $request)
    {
        $usuario = Auth::user();
        if ($usuario->rol === 'cliente') {
            abort(403, 'Acceso denegado: módulo exclusivo de Administración y Operarios.');
        }

        self::asegurarDatosIniciales();

        $todasMaquinarias = Maquinaria::orderBy('id', 'asc')->get();

        $tipoFiltro = strtolower(trim((string) $request->query('tipo', 'todos')));
        $estadoFiltro = strtolower(trim((string) $request->query('estado', '')));
        $buscar = trim((string) $request->query('buscar', ''));

        $tiposDisponibles = [
            'volqueta' => 'Volquetas',
            'retroexcavadora' => 'Retroexcavadoras',
            'excavadora' => 'Excavadoras',
            'cargadora' => 'Cargadoras',
            'rodillo' => 'Rodillos',
        ];

        $conteosTipo = ['todos' => $todasMaquinarias->count()];
        foreach ($tiposDisponibles as $clave => $etiqueta) {
            $cnt = $todasMaquinarias->where('tipo', $clave)->count();
            if ($cnt > 0 || $tipoFiltro === $clave) {
                $conteosTipo[$clave] = $cnt;
            }
        }

        $maquinarias = $todasMaquinarias->filter(function ($m) use ($tipoFiltro, $estadoFiltro, $buscar) {
            if ($tipoFiltro !== '' && $tipoFiltro !== 'todos' && $m->tipo !== $tipoFiltro) {
                return false;
            }
            if ($estadoFiltro !== '' && $m->estado !== $estadoFiltro) {
                return false;
            }
            if ($buscar !== '') {
                $needle = mb_strtolower($buscar);
                $matchNombre = str_contains(mb_strtolower($m->nombre), $needle);
                $matchPlaca = str_contains(mb_strtolower($m->codigo_placa), $needle);
                if (!$matchNombre && !$matchPlaca) {
                    return false;
                }
            }
            return true;
        })->values();

        $hoy = now()->startOfDay();
        $mantenimientos = Mantenimiento::with(['maquinaria', 'responsable'])
            ->orderBy('fecha_programada', 'asc')
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($mant) use ($hoy) {
                if ($mant->estado === 'completado') {
                    $mant->estado_visual = 'realizado';
                } elseif ($mant->fecha_programada && $mant->fecha_programada->lt($hoy)) {
                    $mant->estado_visual = 'atrasado';
                } else {
                    $mant->estado_visual = 'pendiente';
                }
                return $mant;
            });

        $mantAtrasados = $mantenimientos->where('estado_visual', 'atrasado')->values();
        $mantPendientes = $mantenimientos->where('estado_visual', 'pendiente')->values();
        $mantRealizados = $mantenimientos->where('estado_visual', 'realizado')->values();

        $mantDestacado = $mantAtrasados->first() ?? $mantPendientes->first();

        $mantPorMaquina = [];
        foreach ($mantenimientos as $mant) {
            if ($mant->estado_visual === 'realizado') {
                continue;
            }
            $mid = $mant->maquinaria_id;
            if (!isset($mantPorMaquina[$mid]) || $mant->estado_visual === 'atrasado') {
                $mantPorMaquina[$mid] = $mant->estado_visual;
            }
        }

        return view('flota.index', [
            'usuario' => $usuario,
            'maquinarias' => $maquinarias,
            'todasMaquinarias' => $todasMaquinarias,
            'tiposDisponibles' => $tiposDisponibles,
            'conteosTipo' => $conteosTipo,
            'tipoFiltro' => $tipoFiltro,
            'estadoFiltro' => $estadoFiltro,
            'buscar' => $buscar,
            'mantenimientos' => $mantenimientos,
            'mantDestacado' => $mantDestacado,
            'mantPorMaquina' => $mantPorMaquina,
            'conteoMant' => [
                'atrasado' => $mantAtrasados->count(),
                'pendiente' => $mantPendientes->count(),
                'realizado' => $mantRealizados->count(),
            ],
            'esAdmin' => $usuario->rol === 'admin',
        ]);
    }

    /**
     * Registra una nueva unidad de maquinaria en la flota (Solo Administrador - RF-06).
     */
    public function store(Request $request)
    {
        if (Auth::user()->rol !== 'admin') {
            abort(403, 'Solo el Administrador puede registrar nueva maquinaria.');
        }

        $datos = $request->validate([
            'codigo_placa' => ['required', 'string', 'max:30', 'unique:maquinarias,codigo_placa'],
            'nombre' => ['required', 'string', 'max:100'],
            'tipo' => ['required', 'in:volqueta,excavadora,cargadora,retroexcavadora,rodillo'],
            'marca_modelo' => ['nullable', 'string', 'max:100'],
            'capacidad_m3' => ['nullable', 'numeric', 'min:0'],
            'tarifa_hora_alquiler' => ['required', 'numeric', 'min:0'],
            'horometro_actual' => ['required', 'numeric', 'min:0'],
            'proximo_mantenimiento_hrs' => ['required', 'numeric', 'min:1'],
            'nivel_combustible' => ['nullable', 'integer', 'min:0', 'max:100'],
        ], [
            'codigo_placa.unique' => 'Ya existe una maquinaria con ese código o placa.',
            'nombre.required' => 'Ingresa el nombre de la maquinaria.',
        ]);

        Maquinaria::create([
            'codigo_placa' => strtoupper(trim($datos['codigo_placa'])),
            'nombre' => trim($datos['nombre']),
            'tipo' => $datos['tipo'],
            'marca_modelo' => $datos['marca_modelo'] ?? null,
            'capacidad_m3' => $datos['capacidad_m3'] ?? null,
            'tarifa_hora_alquiler' => $datos['tarifa_hora_alquiler'],
            'horometro_actual' => $datos['horometro_actual'],
            'proximo_mantenimiento_hrs' => $datos['proximo_mantenimiento_hrs'],
            'nivel_combustible' => $datos['nivel_combustible'] ?? 80,
            'estado' => 'disponible',
        ]);

        return redirect()->route('flota.index')
            ->with('exito', 'Maquinaria "' . $datos['nombre'] . '" registrada correctamente.');
    }

    /**
     * Actualiza el estado y horómetro de una maquinaria (Solo Administrador - RF-06).
     */
    public function updateEstado(Request $request, Maquinaria $maquinaria)
    {
        if (Auth::user()->rol !== 'admin') {
            abort(403, 'Solo el Administrador puede modificar el estado de la flota.');
        }

        $datos = $request->validate([
            'estado' => ['required', 'in:disponible,alquilado,en_ruta,en_mantenimiento'],
            'horometro_actual' => ['required', 'numeric', 'min:0'],
            'proximo_mantenimiento_hrs' => ['required', 'numeric', 'min:1'],
            'nivel_combustible' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $maquinaria->update([
            'estado' => $datos['estado'],
            'horometro_actual' => $datos['horometro_actual'],
            'proximo_mantenimiento_hrs' => $datos['proximo_mantenimiento_hrs'],
            'nivel_combustible' => $datos['nivel_combustible'] ?? $maquinaria->nivel_combustible ?? 80,
        ]);

        return redirect()->route('flota.index')
            ->with('exito', 'Estado y horómetro de "' . $maquinaria->nombre . '" actualizados.');
    }

    /**
     * Registra un mantenimiento preventivo o correctivo (Admin u Operario - RF-07).
     */
    public function storeMantenimiento(Request $request)
    {
        $usuario = Auth::user();
        if ($usuario->rol === 'cliente') {
            abort(403);
        }

        $datos = $request->validate([
            'maquinaria_id' => ['required', 'exists:maquinarias,id'],
            'tipo' => ['required', 'in:preventivo,correctivo'],
            'fecha_programada' => ['required', 'date'],
            'descripcion_trabajo' => ['required', 'string', 'max:1000'],
            'repuestos_utilizados' => ['nullable', 'string', 'max:500'],
            'costo_total' => ['nullable', 'numeric', 'min:0'],
            'estado' => ['nullable', 'in:pendiente,en_proceso'],
        ], [
            'descripcion_trabajo.required' => 'Describe el trabajo o falla reportada.',
        ]);

        $maquinaria = Maquinaria::findOrFail($datos['maquinaria_id']);
        $estadoMant = $datos['estado'] ?? ($datos['tipo'] === 'correctivo' ? 'en_proceso' : 'pendiente');

        $costoTotal = (float) ($datos['costo_total'] ?? 0.00);
        $subtotalSinIva = round($costoTotal / 1.15, 2);
        $montoIva = round($costoTotal - $subtotalSinIva, 2);

        Mantenimiento::create([
            'maquinaria_id' => $maquinaria->id,
            'responsable_id' => $usuario->id,
            'tipo' => $datos['tipo'],
            'fecha_programada' => $datos['fecha_programada'],
            'horometro_registro' => $maquinaria->horometro_actual,
            'descripcion_trabajo' => trim($datos['descripcion_trabajo']),
            'repuestos_utilizados' => $datos['repuestos_utilizados'] ?? null,
            'subtotal_sin_iva' => $subtotalSinIva,
            'monto_iva' => $montoIva,
            'costo_total' => $costoTotal,
            'estado' => $estadoMant,
        ]);

        if ($datos['tipo'] === 'correctivo' || $estadoMant === 'en_proceso') {
            $maquinaria->update(['estado' => 'en_mantenimiento']);
        }

        return redirect()->route('flota.index')
            ->with('exito', 'Reporte de mantenimiento registrado para "' . $maquinaria->nombre . '".');
    }

    /**
     * Marca un mantenimiento como completado y habilita la maquinaria (Solo Admin - RF-07).
     */
    public function completarMantenimiento(Mantenimiento $mantenimiento)
    {
        if (Auth::user()->rol !== 'admin') {
            abort(403, 'Solo el Administrador puede cerrar mantenimientos.');
        }

        $mantenimiento->update([
            'estado' => 'completado',
            'fecha_realizada' => now()->toDateString(),
        ]);

        $maquinaria = $mantenimiento->maquinaria;
        if ($maquinaria) {
            $maquinaria->update([
                'estado' => 'disponible',
                'proximo_mantenimiento_hrs' => (float) $maquinaria->horometro_actual + 250.00,
            ]);
        }

        return redirect()->route('flota.index')
            ->with('exito', 'Mantenimiento completado. La unidad vuelve a estar Disponible.');
    }
}
