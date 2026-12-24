<?php

namespace App\Http\Controllers;

use App\Models\DetallePedidoMaquinaria;
use App\Models\DetallePedidoMaterial;
use App\Models\Maquinaria;
use App\Models\Material;
use App\Models\Pedido;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PedidoController extends Controller
{
    /**
     * Si maquinarias o pedidos están vacíos, inserta datos iniciales de demostración.
     */
    public static function asegurarDatosIniciales(): void
    {
        try {
            MaterialController::asegurarMaterialesIniciales();

            if (Maquinaria::count() === 0) {
                Maquinaria::create([
                    'codigo_placa' => 'ZMA-0412',
                    'nombre' => 'Volqueta Hino GH 12 m³',
                    'tipo' => 'volqueta',
                    'marca_modelo' => 'Hino GH 2022',
                    'capacidad_m3' => 12.00,
                    'tarifa_hora_alquiler' => 35.00,
                    'horometro_actual' => 1420.00,
                    'proximo_mantenimiento_hrs' => 1500.00,
                    'estado' => 'disponible',
                ]);
                Maquinaria::create([
                    'codigo_placa' => 'MAQ-0108',
                    'nombre' => 'Retroexcavadora CAT 420F',
                    'tipo' => 'retroexcavadora',
                    'marca_modelo' => 'Caterpillar 420F',
                    'capacidad_m3' => 1.20,
                    'tarifa_hora_alquiler' => 30.00,
                    'horometro_actual' => 980.00,
                    'proximo_mantenimiento_hrs' => 1250.00,
                    'estado' => 'disponible',
                ]);
                Maquinaria::create([
                    'codigo_placa' => 'MAQ-0204',
                    'nombre' => 'Excavadora Komatsu PC200',
                    'tipo' => 'excavadora',
                    'marca_modelo' => 'Komatsu PC200-8',
                    'capacidad_m3' => 1.50,
                    'tarifa_hora_alquiler' => 48.00,
                    'horometro_actual' => 2100.00,
                    'proximo_mantenimiento_hrs' => 2250.00,
                    'estado' => 'disponible',
                ]);
            }

            if (Pedido::count() === 0) {
                $cliente = Usuario::where('rol', 'cliente')->first();
                $operario = Usuario::where('rol', 'operario')->first();
                $arena = Material::first();
                $volqueta = Maquinaria::where('tipo', 'volqueta')->first();
                $retro = Maquinaria::where('tipo', 'retroexcavadora')->first();

                if ($cliente && $arena) {
                    $p1 = Pedido::create([
                        'codigo_pedido' => 'CJ-2050',
                        'cliente_id' => $cliente->id,
                        'operario_id' => $operario?->id,
                        'maquinaria_transporte_id' => $volqueta?->id,
                        'fecha_pedido' => now()->subHours(3),
                        'direccion_entrega' => 'Sector central, Paquisha, Zamora Chinchipe',
                        'costo_flete' => 25.00,
                        'estado' => 'en_transito',
                    ]);
                    DetallePedidoMaterial::create([
                        'pedido_id' => $p1->id,
                        'material_id' => $arena->id,
                        'volumen_m3' => 6.00,
                        'precio_unitario_m3' => $arena->precio_m3,
                        'subtotal' => 6.00 * (float) $arena->precio_m3,
                    ]);
                }

                if ($cliente && $retro) {
                    $p2 = Pedido::create([
                        'codigo_pedido' => 'CJ-2051',
                        'cliente_id' => $cliente->id,
                        'operario_id' => null,
                        'maquinaria_transporte_id' => $retro->id,
                        'fecha_pedido' => now()->subHour(),
                        'direccion_entrega' => 'Vía a Nuevo Quito, Paquisha',
                        'costo_flete' => 0.00,
                        'estado' => 'solicitado',
                    ]);
                    DetallePedidoMaquinaria::create([
                        'pedido_id' => $p2->id,
                        'maquinaria_id' => $retro->id,
                        'operario_asignado_id' => $operario?->id,
                        'horas_alquiler' => 4.00,
                        'tarifa_hora' => $retro->tarifa_hora_alquiler,
                        'subtotal' => 4.00 * (float) $retro->tarifa_hora_alquiler,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // No interrumpir si hay un error temporal
        }
    }

    /**
     * Lista pedidos según el rol RBAC con filtros por estado, búsqueda y panel de asignación.
     */
    public function index(Request $request)
    {
        self::asegurarDatosIniciales();

        $usuario = Auth::user();
        $buscar = trim((string) $request->query('buscar', ''));

        $consulta = Pedido::with([
            'cliente',
            'operario',
            'transporte',
            'detallesMateriales.material',
            'detallesMaquinarias.maquinaria',
        ])->orderBy('id', 'desc');

        if ($usuario->rol === 'cliente') {
            $consulta->where('cliente_id', $usuario->id);
        } elseif ($usuario->rol === 'operario') {
            $consulta->where('operario_id', $usuario->id);
        }

        if ($buscar !== '') {
            $consulta->where(function ($q) use ($buscar) {
                $q->where('codigo_pedido', 'like', "%{$buscar}%")
                  ->orWhere('direccion_entrega', 'like', "%{$buscar}%")
                  ->orWhereHas('cliente', fn ($qc) => $qc->where('nombre_completo', 'like', "%{$buscar}%"));
            });
        }

        $todosPedidos = $consulta->get();

        if ($usuario->rol === 'admin') {
            $filtros = [
                'por_asignar' => [
                    'label' => 'Por asignar',
                    'count' => $todosPedidos->where('estado', 'solicitado')->count(),
                    'estados' => ['solicitado'],
                ],
                'programados' => [
                    'label' => 'Programados',
                    'count' => $todosPedidos->whereIn('estado', ['programado', 'confirmado'])->count(),
                    'estados' => ['programado', 'confirmado'],
                ],
                'en_transito' => [
                    'label' => 'En tránsito',
                    'count' => $todosPedidos->whereIn('estado', ['en_transito', 'cargado'])->count(),
                    'estados' => ['en_transito', 'cargado'],
                ],
                'cancelados' => [
                    'label' => 'Cancelados',
                    'count' => $todosPedidos->where('estado', 'cancelado')->count(),
                    'estados' => ['cancelado'],
                ],
                'todos' => [
                    'label' => 'Todos',
                    'count' => $todosPedidos->count(),
                    'estados' => null,
                ],
            ];
            $filtroDefault = 'por_asignar';
        } elseif ($usuario->rol === 'operario') {
            $progCount = $todosPedidos->whereIn('estado', ['programado', 'confirmado'])->count();
            $filtros = [
                'programados' => [
                    'label' => 'Programados',
                    'count' => $progCount,
                    'estados' => ['programado', 'confirmado'],
                ],
                'en_transito' => [
                    'label' => 'En tránsito',
                    'count' => $todosPedidos->whereIn('estado', ['en_transito', 'cargado'])->count(),
                    'estados' => ['en_transito', 'cargado'],
                ],
                'entregados' => [
                    'label' => 'Entregados',
                    'count' => $todosPedidos->where('estado', 'entregado')->count(),
                    'estados' => ['entregado'],
                ],
                'todos' => [
                    'label' => 'Todos',
                    'count' => $todosPedidos->count(),
                    'estados' => null,
                ],
            ];
            $filtroDefault = $progCount > 0 ? 'programados' : 'en_transito';
        } else {
            $filtros = [
                'activos' => [
                    'label' => 'Activos',
                    'count' => $todosPedidos->whereIn('estado', ['solicitado', 'programado', 'confirmado', 'cargado', 'en_transito'])->count(),
                    'estados' => ['solicitado', 'programado', 'confirmado', 'cargado', 'en_transito'],
                ],
                'entregados' => [
                    'label' => 'Entregados',
                    'count' => $todosPedidos->where('estado', 'entregado')->count(),
                    'estados' => ['entregado'],
                ],
                'cancelados' => [
                    'label' => 'Cancelados',
                    'count' => $todosPedidos->where('estado', 'cancelado')->count(),
                    'estados' => ['cancelado'],
                ],
                'todos' => [
                    'label' => 'Todos',
                    'count' => $todosPedidos->count(),
                    'estados' => null,
                ],
            ];
            $filtroDefault = 'activos';
        }

        $filtroActivo = (string) $request->query('filtro', $filtroDefault);
        if (!array_key_exists($filtroActivo, $filtros)) {
            $filtroActivo = $filtroDefault;
        }

        $estadosFiltro = $filtros[$filtroActivo]['estados'];
        $pedidos = $estadosFiltro === null
            ? $todosPedidos->values()
            : $todosPedidos->whereIn('estado', $estadosFiltro)->values();

        $pedidoId = (int) $request->query('pedido_id', 0);
        $pedidoActivo = $pedidoId > 0
            ? ($pedidos->firstWhere('id', $pedidoId) ?? $pedidos->first())
            : $pedidos->first();

        $operarios = $usuario->rol === 'admin'
            ? Usuario::where('rol', 'operario')->where('estado', 1)->orderBy('nombre_completo')->get()
            : collect();

        $transportes = $usuario->rol === 'admin'
            ? Maquinaria::orderByRaw("FIELD(tipo, 'volqueta', 'retroexcavadora', 'excavadora', 'cargadora', 'rodillo')")->orderBy('nombre')->get()
            : collect();

        return view('pedidos.index', [
            'usuario' => $usuario,
            'buscar' => $buscar,
            'filtros' => $filtros,
            'filtroActivo' => $filtroActivo,
            'pedidos' => $pedidos,
            'pedidoActivo' => $pedidoActivo,
            'operarios' => $operarios,
            'transportes' => $transportes,
        ]);
    }

    /**
     * Muestra el formulario "Nuevo pedido" con tarjetas de materiales/maquinaria, disponibilidad y resumen con IVA.
     */
    public function create()
    {
        self::asegurarDatosIniciales();

        $usuario = Auth::user();
        $materiales = Material::where('disponible', true)->where('stock_m3', '>', 0)->orderBy('id')->get();
        $maquinarias = Maquinaria::with(['mantenimientos' => fn ($q) => $q->where('estado', 'pendiente')])
            ->orderBy('id')
            ->get();

        $hoy = now()->startOfDay();
        foreach ($maquinarias as $maq) {
            $tieneAtrasado = $maq->mantenimientos->contains(function ($m) use ($hoy) {
                return $m->fecha_programada && $m->fecha_programada->lt($hoy);
            });
            $maq->bloqueada_mantenimiento = ($maq->estado === 'en_mantenimiento') || $tieneAtrasado;
            $maq->motivo_bloqueo = $maq->estado === 'en_mantenimiento'
                ? 'En mantenimiento'
                : ($tieneAtrasado ? 'Mantenimiento atrasado' : '');
        }

        $reservasMaquinaria = DetallePedidoMaquinaria::with('pedido')
            ->whereHas('pedido', function ($q) {
                $q->whereNotIn('estado', ['cancelado', 'entregado'])
                    ->whereNotNull('fecha_entrega_estimada');
            })
            ->get()
            ->map(function (DetallePedidoMaquinaria $det) {
                $inicio = $det->pedido?->fecha_entrega_estimada;
                if (! $inicio) {
                    return null;
                }
                $fin = $inicio->copy()->addMinutes((int) round((float) $det->horas_alquiler * 60));

                return [
                    'maquinaria_id' => (int) $det->maquinaria_id,
                    'inicio' => $inicio->format('Y-m-d\TH:i:s'),
                    'fin' => $fin->format('Y-m-d\TH:i:s'),
                    'codigo' => $det->pedido?->codigo_pedido ?? '',
                ];
            })
            ->filter()
            ->values()
            ->all();

        return view('pedidos.create', [
            'usuario' => $usuario,
            'materiales' => $materiales,
            'maquinarias' => $maquinarias,
            'reservasMaquinaria' => $reservasMaquinaria,
        ]);
    }

    /**
     * Registra un nuevo pedido (material árido con flete por viajes o alquiler de maquinaria con validación de horario).
     */
    public function store(Request $request)
    {
        $usuario = Auth::user();

        $datos = $request->validate([
            'tipo_servicio' => ['required', 'in:material,maquinaria'],
            'material_id' => ['required_if:tipo_servicio,material', 'nullable', 'exists:materiales,id'],
            'volumen_m3' => ['required_if:tipo_servicio,material', 'nullable', 'numeric', 'min:0.5'],
            'maquinaria_id' => ['required_if:tipo_servicio,maquinaria', 'nullable', 'exists:maquinarias,id'],
            'horas_alquiler' => ['required_if:tipo_servicio,maquinaria', 'nullable', 'numeric', 'min:1'],
            'fecha_inicio' => ['required_if:tipo_servicio,maquinaria', 'nullable', 'date', 'after_or_equal:today'],
            'hora_inicio' => ['required_if:tipo_servicio,maquinaria', 'nullable', 'date_format:H:i'],
            'direccion_entrega' => ['required', 'string', 'max:255'],
            'latitud_destino' => ['nullable', 'numeric'],
            'longitud_destino' => ['nullable', 'numeric'],
        ], [
            'direccion_entrega.required' => 'Indica la ubicación o destino de entrega.',
            'volumen_m3.min' => 'La cantidad mínima es 0.5 m³.',
            'horas_alquiler.min' => 'El alquiler mínimo es 1 hora.',
            'fecha_inicio.required_if' => 'Selecciona la fecha de inicio del alquiler.',
            'fecha_inicio.after_or_equal' => 'La fecha de inicio no puede ser anterior a hoy.',
            'hora_inicio.required_if' => 'Selecciona la hora de inicio del alquiler.',
        ]);

        $esMaquinaria = $datos['tipo_servicio'] === 'maquinaria';
        $inicioSolicitado = null;

        if (! $esMaquinaria) {
            $material = Material::findOrFail($datos['material_id']);
            if ((float) $datos['volumen_m3'] > (float) $material->stock_m3) {
                return back()->withInput()->withErrors([
                    'volumen_m3' => 'La cantidad solicitada supera el stock disponible (' . number_format((float) $material->stock_m3, 0) . ' m³).',
                ]);
            }
        } else {
            $maquinaria = Maquinaria::with(['mantenimientos' => fn ($q) => $q->where('estado', 'pendiente')])
                ->findOrFail($datos['maquinaria_id']);

            $hoy = now()->startOfDay();
            $tieneAtrasado = $maquinaria->mantenimientos->contains(function ($m) use ($hoy) {
                return $m->fecha_programada && $m->fecha_programada->lt($hoy);
            });

            if ($maquinaria->estado === 'en_mantenimiento' || $tieneAtrasado) {
                return back()->withInput()->withErrors([
                    'maquinaria_id' => 'Esta maquinaria tiene mantenimiento atrasado o está en taller y no puede reservarse por el momento.',
                ]);
            }

            $inicioSolicitado = \Carbon\Carbon::parse($datos['fecha_inicio'] . ' ' . $datos['hora_inicio'] . ':00');
            $finSolicitado = $inicioSolicitado->copy()->addMinutes((int) round((float) $datos['horas_alquiler'] * 60));

            $existentes = DetallePedidoMaquinaria::with('pedido')
                ->where('maquinaria_id', $maquinaria->id)
                ->whereHas('pedido', function ($q) {
                    $q->whereNotIn('estado', ['cancelado', 'entregado'])
                        ->whereNotNull('fecha_entrega_estimada');
                })
                ->get();

            foreach ($existentes as $det) {
                $iniEx = $det->pedido?->fecha_entrega_estimada;
                if (! $iniEx) {
                    continue;
                }
                $finEx = $iniEx->copy()->addMinutes((int) round((float) $det->horas_alquiler * 60));
                if ($iniEx->lt($finSolicitado) && $finEx->gt($inicioSolicitado)) {
                    return back()->withInput()->withErrors([
                        'maquinaria_id' => 'La maquinaria seleccionada ya está reservada en ese horario. Elige otra hora o equipo.',
                    ]);
                }
            }
        }

        $codigo = 'CJ-' . random_int(2060, 9999);
        while (Pedido::where('codigo_pedido', $codigo)->exists()) {
            $codigo = 'CJ-' . random_int(2060, 9999);
        }

        DB::transaction(function () use ($datos, $usuario, $codigo, $esMaquinaria, $inicioSolicitado) {
            $viajes = $esMaquinaria ? 0 : (int) max(1, ceil((float) $datos['volumen_m3'] / 12));
            $costoFlete = $esMaquinaria ? 0.00 : ($viajes * 25.00);

            $pedido = Pedido::create([
                'codigo_pedido' => $codigo,
                'cliente_id' => $usuario->id,
                'maquinaria_transporte_id' => $esMaquinaria ? $datos['maquinaria_id'] : null,
                'fecha_pedido' => now(),
                'fecha_entrega_estimada' => $esMaquinaria ? $inicioSolicitado : null,
                'direccion_entrega' => trim($datos['direccion_entrega']),
                'latitud_destino' => $datos['latitud_destino'] ?? null,
                'longitud_destino' => $datos['longitud_destino'] ?? null,
                'costo_flete' => $costoFlete,
                'estado' => 'solicitado',
            ]);

            if (! $esMaquinaria) {
                $material = Material::findOrFail($datos['material_id']);
                $vol = (float) $datos['volumen_m3'];

                DetallePedidoMaterial::create([
                    'pedido_id' => $pedido->id,
                    'material_id' => $material->id,
                    'volumen_m3' => $vol,
                    'precio_unitario_m3' => $material->precio_m3,
                    'subtotal' => $vol * (float) $material->precio_m3,
                ]);
            } else {
                $maquinaria = Maquinaria::findOrFail($datos['maquinaria_id']);
                $horas = (float) $datos['horas_alquiler'];

                DetallePedidoMaquinaria::create([
                    'pedido_id' => $pedido->id,
                    'maquinaria_id' => $maquinaria->id,
                    'horas_alquiler' => $horas,
                    'tarifa_hora' => $maquinaria->tarifa_hora_alquiler,
                    'subtotal' => $horas * (float) $maquinaria->tarifa_hora_alquiler,
                ]);
            }
        });

        return redirect()->route('pedidos.index')
            ->with('exito', "Solicitud {$codigo} registrada correctamente. Pronto confirmaremos la coordinación.");
    }

    /**
     * Actualiza el estado del pedido mediante acciones de flujo (solicitado → programado → en_transito → entregado / cancelado).
     */
    public function updateEstado(Request $request, Pedido $pedido)
    {
        $usuario = Auth::user();
        $accion = (string) $request->input('accion', '');

        if ($accion !== '') {
            if ($accion === 'asignar_programar') {
                if ($usuario->rol !== 'admin') {
                    abort(403, 'Solo la administración puede asignar y programar pedidos.');
                }
                $datos = $request->validate([
                    'operario_id' => ['required', 'exists:usuarios,id'],
                    'maquinaria_transporte_id' => ['required', 'exists:maquinarias,id'],
                ], [
                    'operario_id.required' => 'Selecciona un operario antes de programar el pedido.',
                    'maquinaria_transporte_id.required' => 'Selecciona una unidad para este despacho.',
                ]);

                $pedido->update([
                    'operario_id' => $datos['operario_id'],
                    'maquinaria_transporte_id' => $datos['maquinaria_transporte_id'],
                    'estado' => 'programado',
                ]);

                return redirect()->route('pedidos.index', ['filtro' => 'programados', 'pedido_id' => $pedido->id])
                    ->with('exito', "Pedido {$pedido->codigo_pedido} asignado y programado correctamente.");
            }

            if ($accion === 'iniciar_transito') {
                if (!($usuario->rol === 'admin' || ($usuario->rol === 'operario' && (int) $pedido->operario_id === (int) $usuario->id))) {
                    abort(403, 'No tienes permisos para iniciar este tránsito.');
                }
                $pedido->update(['estado' => 'en_transito']);
                return redirect()->route('pedidos.index', ['filtro' => 'en_transito', 'pedido_id' => $pedido->id])
                    ->with('exito', "Pedido {$pedido->codigo_pedido} ahora está en tránsito.");
            }

            if ($accion === 'marcar_entregado') {
                if (!($usuario->rol === 'admin' || ($usuario->rol === 'operario' && (int) $pedido->operario_id === (int) $usuario->id))) {
                    abort(403, 'No tienes permisos para finalizar este pedido.');
                }
                $pedido->update(['estado' => 'entregado']);
                return redirect()->route('pedidos.index', ['filtro' => 'todos', 'pedido_id' => $pedido->id])
                    ->with('exito', "Pedido {$pedido->codigo_pedido} marcado como entregado.");
            }

            if ($accion === 'cancelar') {
                $puedeAdmin = $usuario->rol === 'admin';
                $puedeCliente = $usuario->rol === 'cliente'
                    && (int) $pedido->cliente_id === (int) $usuario->id
                    && in_array($pedido->estado, ['solicitado', 'programado'], true);

                if (!$puedeAdmin && !$puedeCliente) {
                    abort(403, 'No puedes cancelar este pedido en su estado actual.');
                }
                $pedido->update(['estado' => 'cancelado']);
                return redirect()->route('pedidos.index', ['filtro' => 'cancelados', 'pedido_id' => $pedido->id])
                    ->with('exito', "Pedido {$pedido->codigo_pedido} cancelado.");
            }

            abort(422, 'Acción no válida.');
        }

        // Compatibilidad con actualización directa de estado
        if ($usuario->rol === 'admin') {
            $datos = $request->validate([
                'estado' => ['required', 'in:solicitado,programado,confirmado,cargado,en_transito,entregado,cancelado'],
                'operario_id' => ['nullable', 'exists:usuarios,id'],
                'maquinaria_transporte_id' => ['nullable', 'exists:maquinarias,id'],
            ]);

            $pedido->update([
                'estado' => $datos['estado'],
                'operario_id' => $datos['operario_id'] ?? $pedido->operario_id,
                'maquinaria_transporte_id' => $datos['maquinaria_transporte_id'] ?? $pedido->maquinaria_transporte_id,
            ]);
        } elseif ($usuario->rol === 'operario' && (int) $pedido->operario_id === (int) $usuario->id) {
            $datos = $request->validate([
                'estado' => ['required', 'in:programado,confirmado,cargado,en_transito,entregado'],
            ]);
            $pedido->update(['estado' => $datos['estado']]);
        } elseif ($usuario->rol === 'cliente' && (int) $pedido->cliente_id === (int) $usuario->id && $pedido->estado === 'solicitado') {
            $pedido->update(['estado' => 'cancelado']);
        } else {
            abort(403, 'No tienes permisos para modificar este pedido.');
        }

        return redirect()->route('pedidos.index')
            ->with('exito', "Pedido {$pedido->codigo_pedido} actualizado correctamente.");
    }

    /**
     * Exporta los pedidos a un archivo CSV (botón Exportar CSV de Figma).
     */
    public function exportCsv()
    {
        if (Auth::user()->rol !== 'admin') {
            abort(403);
        }

        $pedidos = Pedido::with(['cliente', 'operario', 'detallesMateriales.material', 'detallesMaquinarias.maquinaria'])
            ->orderBy('id', 'desc')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="pedidos-caljim.csv"',
        ];

        $callback = function () use ($pedidos) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($file, ['Codigo', 'Fecha', 'Cliente', 'Servicio / Material', 'Destino', 'Operario', 'Estado', 'Valor Ref ($)']);

            foreach ($pedidos as $p) {
                $detalle = $p->detallesMateriales->first()
                    ? $p->detallesMateriales->first()->material->nombre . ' (' . $p->detallesMateriales->first()->volumen_m3 . ' m3)'
                    : ($p->detallesMaquinarias->first()
                        ? $p->detallesMaquinarias->first()->maquinaria->nombre . ' (' . $p->detallesMaquinarias->first()->horas_alquiler . ' h)'
                        : 'Servicio');

                fputcsv($file, [
                    $p->codigo_pedido,
                    $p->fecha_pedido?->format('d/m/Y H:i'),
                    $p->cliente?->nombre_completo ?? 'Cliente',
                    $detalle,
                    $p->direccion_entrega,
                    $p->operario?->nombre_completo ?? 'Sin asignar',
                    $p->estado,
                    number_format($p->totalReferencial(), 2, '.', ''),
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
