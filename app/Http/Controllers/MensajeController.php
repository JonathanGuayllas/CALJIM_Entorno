<?php

namespace App\Http\Controllers;

use App\Models\MensajeInterno;
use App\Models\Pedido;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MensajeController extends Controller
{
    /**
     * Si la tabla mensajes_internos está vacía, inserta 2 mensajes operativos iniciales.
     */
    public static function asegurarDatosIniciales(): void
    {
        try {
            PedidoController::asegurarDatosIniciales();

            if (MensajeInterno::count() === 0) {
                $admin = Usuario::where('rol', 'admin')->first();
                $operario = Usuario::where('rol', 'operario')->first();
                $cliente = Usuario::where('rol', 'cliente')->first();
                $pedido = Pedido::first();

                if ($admin && $operario) {
                    MensajeInterno::create([
                        'remitente_id' => $admin->id,
                        'destinatario_id' => $operario->id,
                        'pedido_id' => $pedido?->id,
                        'tipo' => 'tarea',
                        'asunto' => 'Confirmación de despacho matutino en Paquisha',
                        'contenido' => 'Por favor revisar nivel de combustible y presión de llantas antes de salir hacia la obra.',
                        'leido' => false,
                        'fecha_envio' => now()->subHours(2),
                    ]);
                }

                if ($cliente && $admin) {
                    MensajeInterno::create([
                        'remitente_id' => $cliente->id,
                        'destinatario_id' => $admin->id,
                        'pedido_id' => $pedido?->id,
                        'tipo' => 'cambio_ruta',
                        'asunto' => 'Acceso alterno por vía principal',
                        'contenido' => 'El ingreso norte de la obra está habilitado para volqueta desde las 08:00.',
                        'leido' => false,
                        'fecha_envio' => now()->subHour(),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // Ignorar si la tabla aún no está disponible
        }
    }

    /**
     * Bandeja de mensajería interna para todos los roles (RF-10).
     */
    public function index(Request $request)
    {
        $usuario = Auth::user();
        self::asegurarDatosIniciales();

        $preDestinatarioId = (int) $request->query('destinatario_id', 0);
        $prePedidoId = (int) $request->query('pedido_id', 0);

        $recibidos = MensajeInterno::with(['remitente', 'pedido'])
            ->where('destinatario_id', $usuario->id)
            ->orderBy('fecha_envio', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $enviados = MensajeInterno::with(['destinatario', 'pedido'])
            ->where('remitente_id', $usuario->id)
            ->orderBy('fecha_envio', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        $noLeidos = $recibidos->where('leido', false)->count();

        $destinatariosQuery = Usuario::where('id', '!=', $usuario->id)
            ->where('estado', 1)
            ->orderBy('rol')
            ->orderBy('nombre_completo');

        if ($usuario->rol === 'cliente') {
            $destinatariosQuery->whereIn('rol', ['admin', 'operario']);
        }
        $destinatarios = $destinatariosQuery->get();

        $pedidosQuery = Pedido::orderBy('id', 'desc');
        if ($usuario->rol === 'cliente') {
            $pedidosQuery->where('cliente_id', $usuario->id);
        } elseif ($usuario->rol === 'operario') {
            $pedidosQuery->where('operario_id', $usuario->id);
        }
        $pedidos = $pedidosQuery->limit(25)->get();

        return view('mensajes.index', [
            'usuario' => $usuario,
            'recibidos' => $recibidos,
            'enviados' => $enviados,
            'noLeidos' => $noLeidos,
            'destinatarios' => $destinatarios,
            'pedidos' => $pedidos,
            'preDestinatarioId' => $preDestinatarioId,
            'prePedidoId' => $prePedidoId,
        ]);
    }

    /**
     * Envía un nuevo mensaje interno operativo (RF-10).
     */
    public function store(Request $request)
    {
        $usuario = Auth::user();

        $data = $request->validate([
            'destinatario_id' => 'required|exists:usuarios,id|different:' . $usuario->id,
            'pedido_id' => 'nullable|exists:pedidos,id',
            'tipo' => 'required|in:tarea,cambio_ruta,incidencia_mecanica,general',
            'asunto' => 'required|string|max:150',
            'contenido' => 'required|string|max:2000',
        ]);

        MensajeInterno::create([
            'remitente_id' => $usuario->id,
            'destinatario_id' => $data['destinatario_id'],
            'pedido_id' => $data['pedido_id'] ?: null,
            'tipo' => $data['tipo'],
            'asunto' => trim($data['asunto']),
            'contenido' => trim($data['contenido']),
            'leido' => false,
            'fecha_envio' => now(),
        ]);

        return redirect()->route('mensajes.index')
            ->with('status', 'Mensaje enviado correctamente.');
    }

    /**
     * Marca un mensaje recibido como leído.
     */
    public function marcarLeido(MensajeInterno $mensaje)
    {
        $usuario = Auth::user();
        if ((int) $mensaje->destinatario_id !== (int) $usuario->id) {
            abort(403, 'Solo el destinatario puede marcar este mensaje como leído.');
        }

        $mensaje->update(['leido' => true]);

        return redirect()->route('mensajes.index')
            ->with('status', 'Mensaje marcado como leído.');
    }
}
