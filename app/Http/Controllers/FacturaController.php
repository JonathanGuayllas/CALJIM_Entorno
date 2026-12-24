<?php

namespace App\Http\Controllers;

use App\Models\Factura;
use App\Models\Pedido;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class FacturaController extends Controller
{
    /**
     * Si la tabla facturas está vacía, genera 1 factura de muestra vinculada al primer pedido entregado.
     */
    public static function asegurarDatosIniciales(): void
    {
        try {
            PedidoController::asegurarDatosIniciales();

            if (Factura::count() === 0) {
                $pedido = Pedido::with(['detallesMateriales', 'detallesMaquinarias'])
                    ->where('estado', 'entregado')
                    ->orderBy('id')
                    ->first();

                if ($pedido) {
                    $subMat = (float) $pedido->detallesMateriales->sum('subtotal');
                    $subMaq = (float) $pedido->detallesMaquinarias->sum('subtotal');
                    $flete = (float) $pedido->costo_flete;
                    $base = $subMat + $subMaq + $flete;
                    $iva = round($base * 0.15, 2);
                    $total = round($base + $iva, 2);

                    Factura::create([
                        'numero_factura' => 'FAC-001-001-000001',
                        'pedido_id' => $pedido->id,
                        'fecha_emision' => now(),
                        'subtotal_materiales' => $subMat,
                        'subtotal_maquinaria' => $subMaq,
                        'costo_flete' => $flete,
                        'porcentaje_iva' => 15.00,
                        'monto_iva' => $iva,
                        'total_pagar' => $total,
                        'estado_pago' => 'pagada',
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // Ignorar si la tabla aún no está disponible
        }
    }

    /**
     * Listado de facturas según rol (RF-11). Admin y Cliente tienen acceso; Operario no.
     */
    public function index(Request $request)
    {
        $usuario = Auth::user();
        if ($usuario->rol === 'operario') {
            abort(403, 'Acceso denegado: el módulo de facturación es exclusivo de Administración y Clientes.');
        }

        self::asegurarDatosIniciales();

        $esAdmin = $usuario->rol === 'admin';
        $estadoFiltro = $request->query('estado', 'todas');
        if (! in_array($estadoFiltro, ['todas', 'pendiente', 'pagada', 'anulada'], true)) {
            $estadoFiltro = 'todas';
        }
        $buscar = trim((string) $request->query('buscar', ''));

        $baseQuery = Factura::with([
            'pedido.cliente',
            'pedido.detallesMateriales.material',
            'pedido.detallesMaquinarias.maquinaria',
        ]);

        if (! $esAdmin) {
            $baseQuery->whereHas('pedido', fn ($q) => $q->where('cliente_id', $usuario->id));
        }

        $todasFacturas = (clone $baseQuery)->orderBy('id', 'desc')->get();

        $totalFacturado = (float) $todasFacturas
            ->where('estado_pago', '!=', 'anulada')
            ->sum('total_pagar');
        $pendienteCobro = (float) $todasFacturas
            ->where('estado_pago', 'pendiente')
            ->sum('total_pagar');

        $conteoTodas = $todasFacturas->count();
        $conteoPendientes = $todasFacturas->where('estado_pago', 'pendiente')->count();
        $conteoPagadas = $todasFacturas->where('estado_pago', 'pagada')->count();
        $conteoAnuladas = $todasFacturas->where('estado_pago', 'anulada')->count();

        $facturas = $todasFacturas->filter(function (Factura $fac) use ($estadoFiltro, $buscar) {
            if ($estadoFiltro !== 'todas' && $fac->estado_pago !== $estadoFiltro) {
                return false;
            }
            if ($buscar !== '') {
                $q = mb_strtolower($buscar);
                $num = mb_strtolower((string) $fac->numero_factura);
                $cod = mb_strtolower((string) $fac->pedido?->codigo_pedido);
                $cli = mb_strtolower((string) $fac->pedido?->cliente?->nombre_completo);

                return str_contains($num, $q) || str_contains($cod, $q) || str_contains($cli, $q);
            }

            return true;
        })->values();

        $pedidosPendientes = collect();
        $pedidosDesglose = [];

        if ($esAdmin) {
            $pedidosPendientes = Pedido::with([
                'cliente',
                'detallesMateriales.material',
                'detallesMaquinarias.maquinaria',
            ])
                ->whereDoesntHave('factura')
                ->where('estado', 'entregado')
                ->orderBy('id', 'desc')
                ->get();

            foreach ($pedidosPendientes as $ped) {
                $lineas = [];
                foreach ($ped->detallesMateriales as $dm) {
                    $nombre = $dm->material?->nombre ?? 'Material pétreo';
                    $cant = rtrim(rtrim(number_format((float) $dm->cantidad_m3, 2, '.', ''), '0'), '.');
                    $precio = number_format((float) $dm->precio_unitario, 2, ',', '.');
                    $lineas[] = [
                        'label' => "{$nombre}, {$cant} m³ × \${$precio}",
                        'monto' => (float) $dm->subtotal,
                    ];
                }
                foreach ($ped->detallesMaquinarias as $dq) {
                    $nombre = $dq->maquinaria?->nombre ?? 'Maquinaria';
                    $horas = rtrim(rtrim(number_format((float) $dq->horas_alquiler, 2, '.', ''), '0'), '.');
                    $tarifa = number_format((float) $dq->tarifa_hora, 2, ',', '.');
                    $lineas[] = [
                        'label' => "{$nombre}, {$horas} h × \${$tarifa}",
                        'monto' => (float) $dq->subtotal,
                    ];
                }
                $flete = (float) $ped->costo_flete;
                if ($flete > 0) {
                    $lineas[] = [
                        'label' => 'Flete y transporte',
                        'monto' => $flete,
                    ];
                }

                $subtotal = (float) $ped->detallesMateriales->sum('subtotal')
                    + (float) $ped->detallesMaquinarias->sum('subtotal')
                    + $flete;
                $iva = round($subtotal * 0.15, 2);
                $total = round($subtotal + $iva, 2);

                $pedidosDesglose[(string) $ped->id] = [
                    'codigo' => $ped->codigo_pedido,
                    'cliente' => $ped->cliente?->nombre_completo ?? 'Cliente',
                    'lineas' => $lineas,
                    'subtotal' => $subtotal,
                    'iva' => $iva,
                    'total' => $total,
                ];
            }
        }

        return view('facturas.index', [
            'usuario' => $usuario,
            'esAdmin' => $esAdmin,
            'facturas' => $facturas,
            'estadoFiltro' => $estadoFiltro,
            'buscar' => $buscar,
            'totalFacturado' => $totalFacturado,
            'pendienteCobro' => $pendienteCobro,
            'conteoTodas' => $conteoTodas,
            'conteoPendientes' => $conteoPendientes,
            'conteoPagadas' => $conteoPagadas,
            'conteoAnuladas' => $conteoAnuladas,
            'pedidosPendientes' => $pedidosPendientes,
            'pedidosDesglose' => $pedidosDesglose,
        ]);
    }

    /**
     * Emite una nueva factura electrónica con IVA 15% para un pedido entregado (RF-11).
     */
    public function store(Request $request)
    {
        $usuario = Auth::user();
        if ($usuario->rol !== 'admin') {
            abort(403, 'Solo la administración puede emitir facturas.');
        }

        $data = $request->validate([
            'pedido_id' => 'required|exists:pedidos,id|unique:facturas,pedido_id',
            'estado_pago' => 'nullable|in:pendiente,pagada',
            'ya_pagada' => 'nullable|boolean',
        ], [
            'pedido_id.unique' => 'Este pedido ya cuenta con una factura emitida.',
        ]);

        $pedido = Pedido::with(['detallesMateriales', 'detallesMaquinarias'])->findOrFail($data['pedido_id']);
        if ($pedido->estado !== 'entregado') {
            return redirect()->route('facturas.index')
                ->withErrors(['pedido_id' => 'Solo se pueden facturar pedidos que ya hayan sido entregados.']);
        }

        $estadoPago = $request->boolean('ya_pagada')
            ? 'pagada'
            : ($data['estado_pago'] ?? 'pendiente');

        $subMat = (float) $pedido->detallesMateriales->sum('subtotal');
        $subMaq = (float) $pedido->detallesMaquinarias->sum('subtotal');
        $flete = (float) $pedido->costo_flete;
        $base = $subMat + $subMaq + $flete;
        $porcentajeIva = 15.00;
        $montoIva = round($base * ($porcentajeIva / 100), 2);
        $totalPagar = round($base + $montoIva, 2);

        $siguiente = (Factura::max('id') ?? 0) + 1;
        $numero = 'FAC-001-001-' . str_pad((string) $siguiente, 6, '0', STR_PAD_LEFT);

        $factura = Factura::create([
            'numero_factura' => $numero,
            'pedido_id' => $pedido->id,
            'fecha_emision' => now(),
            'subtotal_materiales' => $subMat,
            'subtotal_maquinaria' => $subMaq,
            'costo_flete' => $flete,
            'porcentaje_iva' => $porcentajeIva,
            'monto_iva' => $montoIva,
            'total_pagar' => $totalPagar,
            'estado_pago' => $estadoPago,
        ]);

        return redirect()->route('facturas.index')
            ->with('status', "Factura {$factura->numero_factura} emitida por $" . number_format($totalPagar, 2, ',', '.') . '.');
    }

    /**
     * Actualiza el estado de pago de una factura (Admin).
     */
    public function updateEstado(Request $request, Factura $factura)
    {
        if (Auth::user()->rol !== 'admin') {
            abort(403, 'Solo la administración puede cambiar el estado de una factura.');
        }

        $data = $request->validate([
            'estado_pago' => 'required|in:pendiente,pagada,anulada',
        ]);

        $factura->update(['estado_pago' => $data['estado_pago']]);

        $mensaje = $data['estado_pago'] === 'pagada'
            ? "Pago registrado en la factura {$factura->numero_factura}."
            : "Estado de la factura {$factura->numero_factura} actualizado a «{$data['estado_pago']}».";

        return redirect()->route('facturas.index')->with('status', $mensaje);
    }

    /**
     * Genera y descarga el comprobante de factura electrónica en PDF con DomPDF (RF-11).
     */
    public function descargarPdf(Factura $factura)
    {
        $usuario = Auth::user();
        $factura->load(['pedido.cliente', 'pedido.detallesMateriales.material', 'pedido.detallesMaquinarias.maquinaria']);

        if ($usuario->rol === 'operario') {
            abort(403, 'Acceso denegado.');
        }
        if ($usuario->rol === 'cliente' && $factura->pedido?->cliente_id !== $usuario->id) {
            abort(403, 'No tienes permiso para descargar esta factura.');
        }

        $pdf = Pdf::loadView('pdf.factura', [
            'factura' => $factura,
        ]);

        return $pdf->download("Factura-{$factura->numero_factura}.pdf");
    }

    /**
     * Exporta las facturas visibles para el rol actual en formato CSV UTF-8.
     */
    public function exportCsv()
    {
        $usuario = Auth::user();
        if ($usuario->rol === 'operario') {
            abort(403, 'Acceso denegado.');
        }

        $query = Factura::with(['pedido.cliente'])->orderBy('id', 'desc');
        if ($usuario->rol !== 'admin') {
            $query->whereHas('pedido', fn ($q) => $q->where('cliente_id', $usuario->id));
        }

        $facturas = $query->get();

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="facturas-caljim.csv"',
        ];

        return response()->stream(function () use ($facturas) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Numero', 'Fecha', 'Pedido', 'Cliente', 'Subtotal', 'IVA', 'Total', 'Estado']);
            foreach ($facturas as $fac) {
                $subtotal = (float) $fac->subtotal_materiales + (float) $fac->subtotal_maquinaria + (float) $fac->costo_flete;
                fputcsv($out, [
                    $fac->numero_factura,
                    $fac->fecha_emision?->format('d/m/Y H:i') ?? '',
                    $fac->pedido?->codigo_pedido ?? '',
                    $fac->pedido?->cliente?->nombre_completo ?? '',
                    number_format($subtotal, 2, '.', ''),
                    number_format((float) $fac->monto_iva, 2, '.', ''),
                    number_format((float) $fac->total_pagar, 2, '.', ''),
                    ucfirst($fac->estado_pago),
                ]);
            }
            fclose($out);
        }, 200, $headers);
    }
}
