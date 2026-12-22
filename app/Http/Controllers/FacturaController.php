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
     * Si la tabla facturas está vacía, genera 1 factura de muestra vinculada al primer pedido existente.
     */
    public static function asegurarDatosIniciales(): void
    {
        try {
            PedidoController::asegurarDatosIniciales();

            if (Factura::count() === 0) {
                $pedido = Pedido::with(['detallesMateriales', 'detallesMaquinarias'])
                    ->whereIn('estado', ['entregado', 'en_ruta', 'asignado', 'solicitado'])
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
    public function index()
    {
        $usuario = Auth::user();
        if ($usuario->rol === 'operario') {
            abort(403, 'Acceso denegado: el módulo de facturación es exclusivo de Administración y Clientes.');
        }

        self::asegurarDatosIniciales();

        if ($usuario->rol === 'admin') {
            $facturas = Factura::with(['pedido.cliente', 'pedido.detallesMateriales.material', 'pedido.detallesMaquinarias.maquinaria'])
                ->orderBy('id', 'desc')
                ->get();

            $pedidosPendientes = Pedido::with(['cliente', 'detallesMateriales', 'detallesMaquinarias'])
                ->whereDoesntHave('factura')
                ->where('estado', '!=', 'cancelado')
                ->orderBy('id', 'desc')
                ->get();
        } else {
            $facturas = Factura::with(['pedido.cliente', 'pedido.detallesMateriales.material', 'pedido.detallesMaquinarias.maquinaria'])
                ->whereHas('pedido', fn ($q) => $q->where('cliente_id', $usuario->id))
                ->orderBy('id', 'desc')
                ->get();

            $pedidosPendientes = collect();
        }

        return view('facturas.index', [
            'usuario' => $usuario,
            'esAdmin' => $usuario->rol === 'admin',
            'facturas' => $facturas,
            'pedidosPendientes' => $pedidosPendientes,
        ]);
    }

    /**
     * Emite una nueva factura electrónica con IVA 15% para un pedido (RF-11).
     */
    public function store(Request $request)
    {
        $usuario = Auth::user();
        if ($usuario->rol !== 'admin') {
            abort(403, 'Solo la administración puede emitir facturas.');
        }

        $data = $request->validate([
            'pedido_id' => 'required|exists:pedidos,id|unique:facturas,pedido_id',
            'estado_pago' => 'required|in:pendiente,pagada',
        ], [
            'pedido_id.unique' => 'Este pedido ya cuenta con una factura emitida.',
        ]);

        $pedido = Pedido::with(['detallesMateriales', 'detallesMaquinarias'])->findOrFail($data['pedido_id']);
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
            'estado_pago' => $data['estado_pago'],
        ]);

        return redirect()->route('facturas.index')
            ->with('status', "Factura {$factura->numero_factura} emitida por $" . number_format($totalPagar, 2) . '.');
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

        return redirect()->route('facturas.index')
            ->with('status', "Estado de la factura {$factura->numero_factura} actualizado a «{$data['estado_pago']}».");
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
}
