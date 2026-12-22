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
     * Dashboard Gerencial y Analítica Financiera con Chart.js (RF-12) — exclusivo Admin.
     */
    public function resumen()
    {
        $usuario = Auth::user();
        if ($usuario->rol !== 'admin') {
            abort(403, 'Acceso denegado: el resumen gerencial es exclusivo de Administración.');
        }

        FacturaController::asegurarDatosIniciales();
        JornadaController::asegurarDatosIniciales();
        MaquinariaController::asegurarDatosIniciales();
        MensajeController::asegurarDatosIniciales();

        $ingresosFacturados = (float) Factura::where('estado_pago', '!=', 'anulada')->sum('total_pagar');
        $ingresosCobrados = (float) Factura::where('estado_pago', 'pagada')->sum('total_pagar');
        $gastoNomina = (float) LiquidacionNomina::sum('neto_pagar');
        $gastoMantenimiento = (float) Mantenimiento::sum('costo_total');
        $egresosTotales = $gastoNomina + $gastoMantenimiento;
        $utilidadEstimada = $ingresosFacturados - $egresosTotales;

        $totalPedidos = Pedido::count();
        $pedidosActivos = Pedido::whereIn('estado', ['solicitado', 'asignado', 'en_ruta'])->count();
        $flotaOperativa = Maquinaria::where('estado', '!=', 'en_mantenimiento')->count();
        $flotaTotal = Maquinaria::count();
        $mensajesSinLeer = MensajeInterno::where('destinatario_id', $usuario->id)->where('leido', false)->count();

        // Datos para Chart.js: 1) Pedidos por estado
        $estadosOrden = ['solicitado', 'asignado', 'en_ruta', 'entregado', 'cancelado'];
        $pedidosPorEstado = [];
        foreach ($estadosOrden as $estado) {
            $pedidosPorEstado[] = Pedido::where('estado', $estado)->count();
        }

        // Datos para Chart.js: 2) Stock de materiales (m3)
        $materiales = Material::orderBy('nombre')->get(['nombre', 'stock_m3', 'stock_minimo_m3']);

        return view('resumen.index', [
            'usuario' => $usuario,
            'ingresosFacturados' => $ingresosFacturados,
            'ingresosCobrados' => $ingresosCobrados,
            'gastoNomina' => $gastoNomina,
            'gastoMantenimiento' => $gastoMantenimiento,
            'egresosTotales' => $egresosTotales,
            'utilidadEstimada' => $utilidadEstimada,
            'totalPedidos' => $totalPedidos,
            'pedidosActivos' => $pedidosActivos,
            'flotaOperativa' => $flotaOperativa,
            'flotaTotal' => $flotaTotal,
            'mensajesSinLeer' => $mensajesSinLeer,
            'chartFinanciero' => [
                'labels' => ['Ingresos Facturados', 'Nómina Pagada', 'Mantenimiento Flota', 'Utilidad Estimada'],
                'values' => [
                    round($ingresosFacturados, 2),
                    round($gastoNomina, 2),
                    round($gastoMantenimiento, 2),
                    round($utilidadEstimada, 2),
                ],
            ],
            'chartPedidos' => [
                'labels' => ['Solicitado', 'Asignado', 'En ruta', 'Entregado', 'Cancelado'],
                'values' => $pedidosPorEstado,
            ],
            'chartMateriales' => [
                'labels' => $materiales->pluck('nombre')->values(),
                'stocks' => $materiales->pluck('stock_m3')->map(fn ($v) => (float) $v)->values(),
                'minimos' => $materiales->pluck('stock_minimo_m3')->map(fn ($v) => (float) $v)->values(),
            ],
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
