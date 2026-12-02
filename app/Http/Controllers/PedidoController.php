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
     * Lista pedidos según el rol RBAC (Admin ve todos, Operario sus asignados, Cliente los suyos).
     */
    public function index()
    {
        self::asegurarDatosIniciales();

        $usuario = Auth::user();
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

        $pedidos = $consulta->get();
        $operarios = $usuario->rol === 'admin'
            ? Usuario::where('rol', 'operario')->where('estado', 1)->orderBy('nombre_completo')->get()
            : collect();
        $transportes = $usuario->rol === 'admin'
            ? Maquinaria::where('tipo', 'volqueta')->orderBy('nombre')->get()
            : collect();

        return view('pedidos.index', [
            'usuario' => $usuario,
            'pedidos' => $pedidos,
            'operarios' => $operarios,
            'transportes' => $transportes,
        ]);
    }

    /**
     * Muestra el formulario "Arma tu pedido" (ClienteNuevoPedido de Figma).
     */
    public function create()
    {
        self::asegurarDatosIniciales();

        $usuario = Auth::user();
        $materiales = Material::where('disponible', true)->where('stock_m3', '>', 0)->orderBy('id')->get();
        $maquinarias = Maquinaria::where('estado', '!=', 'en_mantenimiento')->orderBy('id')->get();

        return view('pedidos.create', [
            'usuario' => $usuario,
            'materiales' => $materiales,
            'maquinarias' => $maquinarias,
        ]);
    }

    /**
     * Registra un nuevo pedido (material árido o alquiler de maquinaria) en transacción ACID.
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
            'direccion_entrega' => ['required', 'string', 'max:255'],
            'latitud_destino' => ['nullable', 'numeric'],
            'longitud_destino' => ['nullable', 'numeric'],
        ], [
            'direccion_entrega.required' => 'Indica la ubicación o destino de entrega.',
            'volumen_m3.min' => 'La cantidad mínima es 0.5 m³.',
            'horas_alquiler.min' => 'El alquiler mínimo es 1 hora.',
        ]);

        $codigo = 'CJ-' . random_int(2060, 9999);
        while (Pedido::where('codigo_pedido', $codigo)->exists()) {
            $codigo = 'CJ-' . random_int(2060, 9999);
        }

        DB::transaction(function () use ($datos, $usuario, $codigo) {
            $esMaquinaria = $datos['tipo_servicio'] === 'maquinaria';
            $costoFlete = $esMaquinaria ? 0.00 : 25.00;

            $pedido = Pedido::create([
                'codigo_pedido' => $codigo,
                'cliente_id' => $usuario->id,
                'maquinaria_transporte_id' => $esMaquinaria ? $datos['maquinaria_id'] : null,
                'fecha_pedido' => now(),
                'direccion_entrega' => trim($datos['direccion_entrega']),
                'latitud_destino' => $datos['latitud_destino'] ?? null,
                'longitud_destino' => $datos['longitud_destino'] ?? null,
                'costo_flete' => $costoFlete,
                'estado' => 'solicitado',
            ]);

            if ($datos['tipo_servicio'] === 'material') {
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
     * Actualiza estado y asignaciones del pedido según rol RBAC (RF-03).
     */
    public function updateEstado(Request $request, Pedido $pedido)
    {
        $usuario = Auth::user();

        if ($usuario->rol === 'admin') {
            $datos = $request->validate([
                'estado' => ['required', 'in:solicitado,confirmado,cargado,en_transito,entregado,cancelado'],
                'operario_id' => ['nullable', 'exists:usuarios,id'],
                'maquinaria_transporte_id' => ['nullable', 'exists:maquinarias,id'],
            ]);

            $pedido->update([
                'estado' => $datos['estado'],
                'operario_id' => $datos['operario_id'] ?? $pedido->operario_id,
                'maquinaria_transporte_id' => $datos['maquinaria_transporte_id'] ?? $pedido->maquinaria_transporte_id,
            ]);
        } elseif ($usuario->rol === 'operario' && $pedido->operario_id === $usuario->id) {
            $datos = $request->validate([
                'estado' => ['required', 'in:confirmado,cargado,en_transito,entregado'],
            ]);
            $pedido->update(['estado' => $datos['estado']]);
        } elseif ($usuario->rol === 'cliente' && $pedido->cliente_id === $usuario->id && $pedido->estado === 'solicitado') {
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
