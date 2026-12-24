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
     * Bandeja unificada de mensajería interna para todos los roles (RF-10).
     */
    public function index(Request $request)
    {
        $usuario = Auth::user();
        self::asegurarDatosIniciales();

        $filtro = $request->query('filtro', 'todos');
        if (! in_array($filtro, ['todos', 'sin_leer', 'enviados'], true)) {
            $filtro = 'todos';
        }
        $buscar = trim((string) $request->query('buscar', ''));
        $verId = (int) $request->query('ver', 0);
        $preDestinatarioId = (int) $request->query('destinatario_id', 0);
        $prePedidoId = (int) $request->query('pedido_id', 0);

        $todos = MensajeInterno::with(['remitente', 'destinatario', 'pedido.operario'])
            ->where(function ($q) use ($usuario) {
                $q->where('destinatario_id', $usuario->id)
                    ->orWhere('remitente_id', $usuario->id);
            })
            ->orderBy('fecha_envio', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // Marcar como leído automáticamente al abrir explícitamente un mensaje recibido
        if ($verId > 0) {
            $abierto = $todos->firstWhere('id', $verId);
            if ($abierto && (int) $abierto->destinatario_id === (int) $usuario->id && ! $abierto->leido) {
                $abierto->update(['leido' => true]);
                $abierto->leido = true;
            }
        }

        $noLeidos = $todos->filter(function (MensajeInterno $m) use ($usuario) {
            return (int) $m->destinatario_id === (int) $usuario->id && ! $m->leido;
        })->count();

        $mensajes = $todos->filter(function (MensajeInterno $m) use ($usuario, $filtro, $buscar) {
            $esEnviado = (int) $m->remitente_id === (int) $usuario->id;
            $esSinLeer = ! $esEnviado && ! $m->leido;

            if ($filtro === 'sin_leer' && ! $esSinLeer) {
                return false;
            }
            if ($filtro === 'enviados' && ! $esEnviado) {
                return false;
            }

            if ($buscar !== '') {
                $q = mb_strtolower($buscar);
                $asunto = mb_strtolower((string) $m->asunto);
                $contenido = mb_strtolower((string) $m->contenido);
                $rem = mb_strtolower((string) $m->remitente?->nombre_completo);
                $dest = mb_strtolower((string) $m->destinatario?->nombre_completo);
                $ped = mb_strtolower((string) $m->pedido?->codigo_pedido);

                return str_contains($asunto, $q)
                    || str_contains($contenido, $q)
                    || str_contains($rem, $q)
                    || str_contains($dest, $q)
                    || str_contains($ped, $q);
            }

            return true;
        })->values();

        $mensajeActivo = null;
        if ($verId > 0) {
            $mensajeActivo = $mensajes->firstWhere('id', $verId) ?? $todos->firstWhere('id', $verId);
        }
        if (! $mensajeActivo) {
            $mensajeActivo = $mensajes->first();
        }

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
            'mensajes' => $mensajes,
            'mensajeActivo' => $mensajeActivo,
            'filtro' => $filtro,
            'buscar' => $buscar,
            'noLeidos' => $noLeidos,
            'destinatarios' => $destinatarios,
            'pedidos' => $pedidos,
            'preDestinatarioId' => $preDestinatarioId,
            'prePedidoId' => $prePedidoId,
        ]);
    }

    /**
     * Envía un nuevo mensaje interno o una respuesta rápida (RF-10).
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

        $nuevo = MensajeInterno::create([
            'remitente_id' => $usuario->id,
            'destinatario_id' => $data['destinatario_id'],
            'pedido_id' => $data['pedido_id'] ?: null,
            'tipo' => $data['tipo'],
            'asunto' => trim($data['asunto']),
            'contenido' => trim($data['contenido']),
            'leido' => false,
            'fecha_envio' => now(),
        ]);

        return redirect()->route('mensajes.index', ['ver' => $nuevo->id])
            ->with('status', 'Mensaje enviado correctamente.');
    }

    /**
     * Reenvía un aviso (ej. cambio de ruta del cliente) al conductor del pedido vinculado (Solo Admin).
     */
    public function reenviarConductor(MensajeInterno $mensaje)
    {
        $admin = Auth::user();
        if ($admin->rol !== 'admin') {
            abort(403, 'Solo la administración puede reenviar avisos al conductor.');
        }

        $mensaje->load(['remitente', 'pedido.operario']);
        $conductor = $mensaje->pedido?->operario
            ?? Usuario::where('rol', 'operario')->where('estado', 1)->first();

        if (! $conductor) {
            return redirect()->route('mensajes.index', ['ver' => $mensaje->id])
                ->withErrors(['reenviar' => 'No hay un conductor activo disponible para reenviar este mensaje.']);
        }

        if ((int) $mensaje->destinatario_id === (int) $admin->id && ! $mensaje->leido) {
            $mensaje->update(['leido' => true]);
        }

        $asunto = str_starts_with($mensaje->asunto, 'Reenvío:')
            ? $mensaje->asunto
            : 'Reenvío: ' . $mensaje->asunto;

        $reenviado = MensajeInterno::create([
            'remitente_id' => $admin->id,
            'destinatario_id' => $conductor->id,
            'pedido_id' => $mensaje->pedido_id,
            'tipo' => $mensaje->tipo,
            'asunto' => mb_substr($asunto, 0, 150),
            'contenido' => 'Aviso de ' . ($mensaje->remitente?->nombre_completo ?? 'Cliente') . ': ' . $mensaje->contenido,
            'leido' => false,
            'fecha_envio' => now(),
        ]);

        return redirect()->route('mensajes.index', ['ver' => $reenviado->id])
            ->with('status', "Mensaje reenviado a {$conductor->nombre_completo}.");
    }

    /**
     * Mantiene compatibilidad de ruta PATCH para marcar un mensaje como leído.
     */
    public function marcarLeido(MensajeInterno $mensaje)
    {
        $usuario = Auth::user();
        if ((int) $mensaje->destinatario_id !== (int) $usuario->id) {
            abort(403, 'Solo el destinatario puede marcar este mensaje como leído.');
        }

        $mensaje->update(['leido' => true]);

        return redirect()->route('mensajes.index', ['ver' => $mensaje->id])
            ->with('status', 'Mensaje marcado como leído.');
    }
}
