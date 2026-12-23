<?php

namespace App\Http\Controllers;

use App\Models\Factura;
use App\Models\LiquidacionNomina;
use App\Models\Mantenimiento;
use App\Models\Maquinaria;
use App\Models\Material;
use App\Models\MensajeInterno;
use App\Models\Pedido;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class DashboardController extends Controller
{
    /**
     * Dashboard Gerencial y Analítica Financiera (exclusivo Admin).
     */
    public function resumen(Request $request)
    {
        $usuario = Auth::user();
        if ($usuario->rol !== 'admin') {
            abort(403, 'Acceso denegado: el resumen gerencial es exclusivo de Administración.');
        }

        FacturaController::asegurarDatosIniciales();
        JornadaController::asegurarDatosIniciales();
        MaquinariaController::asegurarDatosIniciales();
        MensajeController::asegurarDatosIniciales();

        $mesesEs = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];

        $mesActualKey = now()->format('Y-m');
        $periodo = (string) $request->query('periodo', $mesActualKey);
        if ($periodo !== 'todo' && !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periodo)) {
            $periodo = $mesActualKey;
        }

        $etiquetaPeriodo = 'Todo el historial';
        if ($periodo !== 'todo') {
            $fechaSel = \Carbon\Carbon::createFromFormat('Y-m', $periodo);
            $etiquetaPeriodo = $mesesEs[$fechaSel->month] . ' ' . $fechaSel->year;
        }

        $facturasQuery = Factura::where('estado_pago', '!=', 'anulada');
        $mantenimientosQuery = Mantenimiento::query();
        $nominaQuery = LiquidacionNomina::query();
        $pedidosQuery = Pedido::query();

        if ($periodo !== 'todo') {
            $inicioMes = \Carbon\Carbon::createFromFormat('Y-m', $periodo)->startOfMonth();
            $finMes = $inicioMes->copy()->endOfMonth();

            $facturasQuery->whereBetween('fecha_emision', [$inicioMes, $finMes]);
            $mantenimientosQuery->whereBetween('fecha_programada', [$inicioMes->toDateString(), $finMes->toDateString()]);
            $nominaQuery->whereBetween('periodo_fin', [$inicioMes->toDateString(), $finMes->toDateString()]);
            $pedidosQuery->whereBetween('fecha_pedido', [$inicioMes, $finMes]);
        }

        $facturasValidas = $facturasQuery->get();
        $ingresosSinIva = (float) $facturasValidas->sum(function ($f) {
            return (float) $f->subtotal_materiales + (float) $f->subtotal_maquinaria + (float) $f->costo_flete;
        });
        $facturadoCobrado = (float) $facturasValidas->where('estado_pago', 'pagada')->sum('total_pagar');
        $facturadoTotalIva = (float) $facturasValidas->sum('total_pagar');

        $mantenimientosPeriodo = $mantenimientosQuery->get();
        $gastoMantenimientoTotal = (float) $mantenimientosPeriodo->sum('costo_total');
        $gastoMantenimientoSinIva = (float) $mantenimientosPeriodo->sum(function ($m) {
            $sub = (float) ($m->subtotal_sin_iva ?? 0);
            return $sub > 0 ? $sub : round((float) $m->costo_total / 1.15, 2);
        });
        $gastoMantenimientoIva = max(0, round($gastoMantenimientoTotal - $gastoMantenimientoSinIva, 2));
        $gastoNomina = (float) $nominaQuery->sum('neto_pagar');
        $egresosTotales = $gastoMantenimientoSinIva + $gastoNomina;
        $resultadoEstimado = $ingresosSinIva - $egresosTotales;
        $principalGasto = $gastoMantenimientoSinIva >= $gastoNomina ? 'mantenimiento' : 'nómina';

        $todosPedidos = $pedidosQuery->orderBy('id', 'desc')->get();
        $totalPedidos = $todosPedidos->count();

        // Conteo exacto usando los estados reales del ENUM de pedidos
        $conteoSolicitado = $todosPedidos->where('estado', 'solicitado')->count();
        $conteoProgramado = $todosPedidos->whereIn('estado', ['programado', 'confirmado'])->count();
        $conteoTransito = $todosPedidos->whereIn('estado', ['en_transito', 'cargado'])->count();
        $conteoCancelado = $todosPedidos->where('estado', 'cancelado')->count();
        $conteoEntregado = $todosPedidos->where('estado', 'entregado')->count();

        $pedidosEnCurso = $conteoTransito;
        $pedidosActivosTotal = $conteoSolicitado + $conteoProgramado + $conteoTransito;

        $pedidosPorAsignarCodigos = $todosPedidos
            ->where('estado', 'solicitado')
            ->pluck('codigo_pedido')
            ->values();

        $flotaOperativa = Maquinaria::where('estado', '!=', 'en_mantenimiento')->count();
        $flotaTotal = Maquinaria::count();
        $mensajesSinLeer = MensajeInterno::where('destinatario_id', $usuario->id)->where('leido', false)->count();

        $materiales = Material::orderBy('stock_m3', 'desc')->get(['nombre', 'stock_m3', 'stock_minimo_m3']);
        $maxStock = max(1, (float) $materiales->max('stock_m3'));
        $maxStockRef = $maxStock * 1.12;
        $materialesEnAlerta = $materiales->filter(fn ($m) => (float) $m->stock_m3 <= (float) $m->stock_minimo_m3)->count();

        $barrasPedidos = [
            ['label' => 'Solicitado', 'count' => $conteoSolicitado, 'color' => '#a14b07'],
            ['label' => 'Programado', 'count' => $conteoProgramado, 'color' => '#6366f1'],
            ['label' => 'En tránsito', 'count' => $conteoTransito, 'color' => '#2f58d8'],
            ['label' => 'Cancelado', 'count' => $conteoCancelado, 'color' => '#7c8aa0'],
            ['label' => 'Entregado', 'count' => $conteoEntregado, 'color' => '#10b981'],
        ];
        $maxPedidoBar = max(1, max(array_column($barrasPedidos, 'count')));

        return view('resumen.index', [
            'usuario' => $usuario,
            'periodo' => $periodo,
            'mesActualKey' => $mesActualKey,
            'etiquetaPeriodo' => $etiquetaPeriodo,
            'ingresosSinIva' => $ingresosSinIva,
            'facturadoCobrado' => $facturadoCobrado,
            'facturadoTotalIva' => $facturadoTotalIva,
            'gastoMantenimiento' => $gastoMantenimientoSinIva,
            'gastoMantenimientoIva' => $gastoMantenimientoIva,
            'gastoMantenimientoTotal' => $gastoMantenimientoTotal,
            'gastoNomina' => $gastoNomina,
            'egresosTotales' => $egresosTotales,
            'resultadoEstimado' => $resultadoEstimado,
            'principalGasto' => $principalGasto,
            'totalPedidos' => $totalPedidos,
            'pedidosEnCurso' => $pedidosEnCurso,
            'pedidosActivosTotal' => $pedidosActivosTotal,
            'pedidosPorAsignarCodigos' => $pedidosPorAsignarCodigos,
            'flotaOperativa' => $flotaOperativa,
            'flotaTotal' => $flotaTotal,
            'mensajesSinLeer' => $mensajesSinLeer,
            'barrasPedidos' => $barrasPedidos,
            'maxPedidoBar' => $maxPedidoBar,
            'materiales' => $materiales,
            'maxStockRef' => $maxStockRef,
            'materialesEnAlerta' => $materialesEnAlerta,
        ]);
    }

    /**
     * Gestión de Personal y Clientes (Admin).
     */
    public function usuarios()
    {
        $usuario = Auth::user();
        if ($usuario->rol !== 'admin') {
            abort(403, 'Acceso denegado: módulo exclusivo de Administración.');
        }

        $usuarios = Usuario::orderByRaw("FIELD(rol, 'admin', 'operario', 'cliente')")
            ->orderBy('nombre_completo')
            ->get();

        return view('usuarios.index', [
            'usuario' => $usuario,
            'usuarios' => $usuarios,
        ]);
    }

    /**
     * Registra un nuevo operario desde el panel administrativo (con Bcrypt).
     */
    public function storeOperario(Request $request)
    {
        if (Auth::user()->rol !== 'admin') {
            abort(403, 'Solo la administración puede registrar operarios.');
        }

        $data = $request->validate([
            'nombre_completo' => 'required|string|max:120',
            'email' => 'required|email|max:120|unique:usuarios,email',
            'cedula_ruc' => 'required|string|max:20|unique:usuarios,cedula_ruc',
            'telefono' => 'required|string|max:20|unique:usuarios,telefono',
            'licencia_conducir' => 'nullable|string|max:50',
            'tarifa_hora' => 'required|numeric|min:1',
            'direccion' => 'nullable|string|max:255',
            'password' => ['required', Password::min(8)->numbers()->symbols()],
        ]);

        Usuario::create([
            'nombre_completo' => trim($data['nombre_completo']),
            'email' => strtolower(trim($data['email'])),
            'password' => Hash::make($data['password'], ['rounds' => 12]),
            'rol' => 'operario',
            'cedula_ruc' => trim($data['cedula_ruc']),
            'telefono' => trim($data['telefono']),
            'direccion' => $data['direccion'] ?: 'Paquisha, Zamora Chinchipe',
            'licencia_conducir' => $data['licencia_conducir'] ?: 'Tipo E - Profesional',
            'tarifa_hora' => $data['tarifa_hora'],
            'estado' => true,
        ]);

        return redirect()->route('usuarios.index')
            ->with('status', "Operario «{$data['nombre_completo']}» registrado correctamente.");
    }

    /**
     * Activa o desactiva una cuenta de usuario (excepto la propia).
     */
    public function toggleEstado(Usuario $usuarioTarget)
    {
        $admin = Auth::user();
        if ($admin->rol !== 'admin') {
            abort(403, 'Solo la administración puede modificar estados de usuarios.');
        }
        if ((int) $usuarioTarget->id === (int) $admin->id) {
            return redirect()->route('usuarios.index')
                ->with('error', 'No puedes desactivar tu propia cuenta en sesión.');
        }

        $usuarioTarget->update(['estado' => !$usuarioTarget->estado]);

        $estadoTexto = $usuarioTarget->estado ? 'activada' : 'desactivada';
        return redirect()->route('usuarios.index')
            ->with('status', "Cuenta de {$usuarioTarget->nombre_completo} {$estadoTexto}.");
    }

    /**
     * Vista "Mis datos" para cualquier rol autenticado.
     */
    public function perfil()
    {
        return view('perfil.index', [
            'usuario' => Auth::user(),
        ]);
    }

    /**
     * Actualiza datos personales y contraseña opcional del usuario autenticado.
     */
    public function updatePerfil(Request $request)
    {
        $usuario = Auth::user();

        $data = $request->validate([
            'nombre_completo' => 'required|string|max:120',
            'telefono' => 'required|string|max:20|unique:usuarios,telefono,' . $usuario->id,
            'cedula_ruc' => 'required|string|max:20|unique:usuarios,cedula_ruc,' . $usuario->id,
            'direccion' => 'nullable|string|max:255',
            'licencia_conducir' => 'nullable|string|max:50',
            'password' => ['nullable', 'confirmed', Password::min(8)->numbers()->symbols()],
        ]);

        $update = [
            'nombre_completo' => trim($data['nombre_completo']),
            'telefono' => trim($data['telefono']),
            'cedula_ruc' => trim($data['cedula_ruc']),
            'direccion' => $data['direccion'],
        ];

        if ($usuario->rol === 'operario') {
            $update['licencia_conducir'] = $data['licencia_conducir'];
        }

        if (!empty($data['password'])) {
            $update['password'] = Hash::make($data['password'], ['rounds' => 12]);
        }

        $usuario->update($update);

        return redirect()->route('perfil.index')
            ->with('status', 'Tus datos personales fueron actualizados correctamente.');
    }
}
