<?php

namespace App\Http\Controllers;

use App\Models\Maquinaria;
use App\Models\Pedido;
use App\Models\UbicacionGps;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SeguimientoController extends Controller
{
    /**
     * Si ubicaciones_gps está vacía, inserta una ruta inicial realista en Paquisha, Zamora Chinchipe.
     */
    public static function asegurarRutaDemo(): void
    {
        try {
            PedidoController::asegurarDatosIniciales();

            if (UbicacionGps::count() === 0) {
                $pedido = Pedido::where('codigo_pedido', 'CJ-2050')->first() ?? Pedido::first();
                $maquinaria = Maquinaria::where('tipo', 'volqueta')->first() ?? Maquinaria::first();
                $operario = Usuario::where('rol', 'operario')->first();

                if ($pedido && $maquinaria && $operario) {
                    $puntos = [
                        ['lat' => -3.9278000, 'lng' => -78.6642000, 'vel' => 0.0, 'parada' => true, 'min' => 25],
                        ['lat' => -3.9296000, 'lng' => -78.6665000, 'vel' => 34.5, 'parada' => false, 'min' => 18],
                        ['lat' => -3.9315000, 'lng' => -78.6688000, 'vel' => 41.2, 'parada' => false, 'min' => 10],
                        ['lat' => -3.9334000, 'lng' => -78.6709000, 'vel' => 28.0, 'parada' => false, 'min' => 2],
                    ];

                    foreach ($puntos as $pt) {
                        UbicacionGps::create([
                            'pedido_id' => $pedido->id,
                            'maquinaria_id' => $maquinaria->id,
                            'operario_id' => $operario->id,
                            'latitud' => $pt['lat'],
                            'longitud' => $pt['lng'],
                            'velocidad_kmh' => $pt['vel'],
                            'en_parada' => $pt['parada'],
                            'fecha_hora_registro' => now()->subMinutes($pt['min']),
                        ]);
                    }
                }
            }
        } catch (\Throwable $e) {
            // No interrumpir si hay un error temporal
        }
    }

    /**
     * Muestra la pantalla de Seguimiento, Mapa Satelital (Leaflet.js) y Auditoría GPS (RF-04, RF-05).
     */
    public function index(Request $request)
    {
        self::asegurarRutaDemo();

        $usuario = Auth::user();
        $consulta = Pedido::with(['cliente', 'operario', 'transporte', 'detallesMateriales.material', 'detallesMaquinarias.maquinaria'])
            ->orderBy('id', 'desc');

        if ($usuario->rol === 'cliente') {
            $consulta->where('cliente_id', $usuario->id);
        } elseif ($usuario->rol === 'operario') {
            $consulta->where('operario_id', $usuario->id);
        }

        $pedidos = $consulta->get();
        $pedidoId = (int) $request->query('pedido_id', $pedidos->first()?->id ?? 0);
        $pedidoActivo = $pedidos->firstWhere('id', $pedidoId) ?? $pedidos->first();

        $historialGps = collect();
        $puntosIniciales = [];
        if ($pedidoActivo) {
            $historialGps = UbicacionGps::with(['maquinaria', 'operario'])
                ->where('pedido_id', $pedidoActivo->id)
                ->orderBy('fecha_hora_registro', 'asc')
                ->get();

            $puntosIniciales = $historialGps->map(function ($pt) {
                return [
                    'latitud' => (float) $pt->latitud,
                    'longitud' => (float) $pt->longitud,
                    'velocidad_kmh' => (float) $pt->velocidad_kmh,
                    'en_parada' => (bool) $pt->en_parada,
                    'hora' => $pt->fecha_hora_registro?->format('H:i:s'),
                ];
            })->values()->all();
        }

        return view('seguimiento.index', [
            'usuario' => $usuario,
            'pedidos' => $pedidos,
            'pedidoActivo' => $pedidoActivo,
            'historialGps' => $historialGps,
            'puntosIniciales' => $puntosIniciales,
        ]);
    }

    /**
     * Endpoint JSON para sincronización GPS periódica cada 5-10s (Fetch API - RNF-03).
     */
    public function datosGps(Pedido $pedido)
    {
        $usuario = Auth::user();
        if ($usuario->rol === 'cliente' && $pedido->cliente_id !== $usuario->id) {
            abort(403);
        }
        if ($usuario->rol === 'operario' && $pedido->operario_id !== $usuario->id) {
            abort(403);
        }

        $puntos = UbicacionGps::where('pedido_id', $pedido->id)
            ->orderBy('fecha_hora_registro', 'asc')
            ->get()
            ->map(function ($pt) {
                return [
                    'id' => $pt->id,
                    'latitud' => (float) $pt->latitud,
                    'longitud' => (float) $pt->longitud,
                    'velocidad_kmh' => (float) $pt->velocidad_kmh,
                    'en_parada' => (bool) $pt->en_parada,
                    'hora' => $pt->fecha_hora_registro?->format('H:i:s'),
                ];
            });

        return response()->json([
            'pedido' => $pedido->codigo_pedido,
            'estado' => $pedido->estado,
            'puntos' => $puntos,
        ]);
    }

    /**
     * Registra una nueva coordenada GPS en la tabla ubicaciones_gps (Operario o Admin - RF-05).
     */
    public function registrar(Request $request)
    {
        $usuario = Auth::user();
        if ($usuario->rol === 'cliente') {
            abort(403, 'Solo operarios o administradores pueden transmitir coordenadas GPS.');
        }

        $datos = $request->validate([
            'pedido_id' => ['required', 'exists:pedidos,id'],
            'latitud' => ['required', 'numeric', 'between:-90,90'],
            'longitud' => ['required', 'numeric', 'between:-180,180'],
            'velocidad_kmh' => ['nullable', 'numeric', 'min:0', 'max:150'],
            'en_parada' => ['nullable', 'boolean'],
        ]);

        $pedido = Pedido::findOrFail($datos['pedido_id']);
        $maquinariaId = $pedido->maquinaria_transporte_id
            ?? Maquinaria::first()?->id;

        if (!$maquinariaId) {
            return response()->json(['error' => 'No hay maquinaria registrada para asociar el GPS.'], 422);
        }

        $punto = UbicacionGps::create([
            'pedido_id' => $pedido->id,
            'maquinaria_id' => $maquinariaId,
            'operario_id' => $pedido->operario_id ?? $usuario->id,
            'latitud' => $datos['latitud'],
            'longitud' => $datos['longitud'],
            'velocidad_kmh' => $datos['velocidad_kmh'] ?? 32.0,
            'en_parada' => (bool) ($datos['en_parada'] ?? false),
            'fecha_hora_registro' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'punto' => [
                    'latitud' => (float) $punto->latitud,
                    'longitud' => (float) $punto->longitud,
                    'velocidad_kmh' => (float) $punto->velocidad_kmh,
                    'en_parada' => (bool) $punto->en_parada,
                    'hora' => $punto->fecha_hora_registro?->format('H:i:s'),
                ],
            ]);
        }

        return redirect()->route('seguimiento.index', ['pedido_id' => $pedido->id])
            ->with('exito', 'Coordenada GPS registrada en el historial de ruta.');
    }
}
