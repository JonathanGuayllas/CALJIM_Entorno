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
use Illuminate\Support\Str;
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
    /**
     * Valida cédula ecuatoriana (10 dígitos, algoritmo módulo 10) o RUC (13 dígitos).
     */
    public static function validarCedulaORuc(string $valor, bool $soloCedula = false): bool
    {
        $valor = trim($valor);
        if (! preg_match('/^\d+$/', $valor)) {
            return false;
        }
        if (preg_match('/^(\d)\1+$/', $valor)) {
            return false;
        }

        $len = strlen($valor);
        if ($len === 10) {
            $prov = (int) substr($valor, 0, 2);
            if (! (($prov >= 1 && $prov <= 24) || $prov === 30)) {
                return false;
            }
            $tercer = (int) $valor[2];
            if ($tercer > 5) {
                return false;
            }
            $coef = [2, 1, 2, 1, 2, 1, 2, 1, 2];
            $suma = 0;
            for ($i = 0; $i < 9; $i++) {
                $p = ((int) $valor[$i]) * $coef[$i];
                if ($p >= 10) {
                    $p -= 9;
                }
                $suma += $p;
            }
            $digito = (10 - ($suma % 10)) % 10;

            return $digito === (int) $valor[9];
        }

        if ($len === 13 && ! $soloCedula) {
            $prov = (int) substr($valor, 0, 2);
            if (! (($prov >= 1 && $prov <= 24) || $prov === 30)) {
                return false;
            }
            if (substr($valor, 10, 3) === '000') {
                return false;
            }
            $tercer = (int) $valor[2];
            if ($tercer <= 5) {
                return self::validarCedulaORuc(substr($valor, 0, 10), true);
            }

            return $tercer === 6 || $tercer === 9;
        }

        return false;
    }

    public function usuarios(Request $request)
    {
        $usuario = Auth::user();
        if ($usuario->rol !== 'admin') {
            abort(403, 'Acceso denegado: módulo exclusivo de Administración.');
        }

        $rolFiltro = $request->query('rol', 'todos');
        if (! in_array($rolFiltro, ['todos', 'operario', 'cliente', 'admin'], true)) {
            $rolFiltro = 'todos';
        }
        $buscar = trim((string) $request->query('buscar', ''));

        $todos = Usuario::orderByRaw("FIELD(rol, 'operario', 'cliente', 'admin')")
            ->orderBy('nombre_completo')
            ->get();

        $conteoTodos = $todos->count();
        $conteoOperarios = $todos->where('rol', 'operario')->count();
        $conteoClientes = $todos->where('rol', 'cliente')->count();
        $conteoAdmins = $todos->where('rol', 'admin')->count();

        $usuarios = $todos->filter(function (Usuario $u) use ($rolFiltro, $buscar) {
            if ($rolFiltro !== 'todos' && $u->rol !== $rolFiltro) {
                return false;
            }
            if ($buscar !== '') {
                $q = mb_strtolower($buscar);
                $nom = mb_strtolower((string) $u->nombre_completo);
                $mail = mb_strtolower((string) $u->email);
                $ced = mb_strtolower((string) $u->cedula_ruc);

                return str_contains($nom, $q) || str_contains($mail, $q) || str_contains($ced, $q);
            }

            return true;
        })->values();

        return view('usuarios.index', [
            'usuario' => $usuario,
            'usuarios' => $usuarios,
            'rolFiltro' => $rolFiltro,
            'buscar' => $buscar,
            'conteoTodos' => $conteoTodos,
            'conteoOperarios' => $conteoOperarios,
            'conteoClientes' => $conteoClientes,
            'conteoAdmins' => $conteoAdmins,
        ]);
    }

    /**
     * Registra un nuevo operario con contraseña temporal que deberá cambiar al ingresar.
     */
    public function storeOperario(Request $request)
    {
        if (Auth::user()->rol !== 'admin') {
            abort(403, 'Solo la administración puede registrar operarios.');
        }

        $data = $request->validate([
            'nombre_completo' => 'required|string|max:120',
            'email' => 'required|email|max:120|unique:usuarios,email',
            'cedula_ruc' => [
                'required',
                'string',
                'max:20',
                'unique:usuarios,cedula_ruc',
                function ($attribute, $value, $fail) {
                    if (! self::validarCedulaORuc((string) $value, true)) {
                        $fail('La cédula ingresada no es válida en Ecuador.');
                    }
                },
            ],
            'telefono' => 'required|string|max:20|unique:usuarios,telefono',
            'licencia_conducir' => 'nullable|string|max:50',
            'tarifa_hora' => 'required|numeric|min:1',
            'direccion' => 'nullable|string|max:255',
        ]);

        $claveTemporal = 'Caljim#' . strtoupper(Str::random(4)) . random_int(10, 99);

        Usuario::create([
            'nombre_completo' => trim($data['nombre_completo']),
            'email' => strtolower(trim($data['email'])),
            'password' => Hash::make($claveTemporal, ['rounds' => 12]),
            'rol' => 'operario',
            'cedula_ruc' => trim($data['cedula_ruc']),
            'telefono' => trim($data['telefono']),
            'direccion' => $data['direccion'] ?: 'Paquisha, Zamora Chinchipe',
            'licencia_conducir' => $data['licencia_conducir'] ?: 'Tipo E - Profesional',
            'tarifa_hora' => $data['tarifa_hora'],
            'estado' => true,
            'debe_cambiar_password' => true,
        ]);

        return redirect()->route('usuarios.index')
            ->with('status', "Operario «{$data['nombre_completo']}» registrado. Clave temporal: {$claveTemporal} (deberá cambiarla al iniciar sesión).");
    }

    /**
     * Edita los datos de un usuario desde el directorio administrativo.
     */
    public function updateUsuario(Request $request, Usuario $usuarioTarget)
    {
        if (Auth::user()->rol !== 'admin') {
            abort(403, 'Solo la administración puede editar usuarios.');
        }

        $soloCedula = $usuarioTarget->rol === 'operario';

        $rules = [
            'nombre_completo' => 'required|string|max:120',
            'email' => 'required|email|max:120|unique:usuarios,email,' . $usuarioTarget->id,
            'cedula_ruc' => [
                'required',
                'string',
                'max:20',
                'unique:usuarios,cedula_ruc,' . $usuarioTarget->id,
                function ($attribute, $value, $fail) use ($soloCedula) {
                    if (! self::validarCedulaORuc((string) $value, $soloCedula)) {
                        $fail($soloCedula ? 'La cédula ingresada no es válida en Ecuador.' : 'La cédula o RUC ingresado no es válido.');
                    }
                },
            ],
            'telefono' => 'required|string|max:20|unique:usuarios,telefono,' . $usuarioTarget->id,
            'direccion' => 'nullable|string|max:255',
        ];

        if ($usuarioTarget->rol === 'operario') {
            $rules['licencia_conducir'] = 'nullable|string|max:50';
            $rules['tarifa_hora'] = 'required|numeric|min:1';
        }

        $data = $request->validate($rules);

        $update = [
            'nombre_completo' => trim($data['nombre_completo']),
            'email' => strtolower(trim($data['email'])),
            'cedula_ruc' => trim($data['cedula_ruc']),
            'telefono' => trim($data['telefono']),
            'direccion' => $data['direccion'] ?: 'Paquisha, Zamora Chinchipe',
        ];

        if ($usuarioTarget->rol === 'operario') {
            $update['licencia_conducir'] = $data['licencia_conducir'] ?: 'Tipo E - Profesional';
            $update['tarifa_hora'] = $data['tarifa_hora'];
        }

        $usuarioTarget->update($update);

        return redirect()->route('usuarios.index')
            ->with('status', "Datos de «{$update['nombre_completo']}» actualizados.");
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
     * Actualiza datos personales del usuario autenticado (sin contraseña).
     */
    public function updatePerfil(Request $request)
    {
        $usuario = Auth::user();
        $soloCedula = $usuario->rol === 'operario';

        $data = $request->validate([
            'nombre_completo' => 'required|string|max:120',
            'telefono' => 'required|string|max:20|unique:usuarios,telefono,' . $usuario->id,
            'cedula_ruc' => [
                'required',
                'string',
                'max:20',
                'unique:usuarios,cedula_ruc,' . $usuario->id,
                function ($attribute, $value, $fail) use ($soloCedula) {
                    if (! self::validarCedulaORuc((string) $value, $soloCedula)) {
                        $fail($soloCedula ? 'La cédula ingresada no es válida en Ecuador.' : 'La cédula o RUC ingresado no es válido.');
                    }
                },
            ],
            'direccion' => 'nullable|string|max:255',
            'licencia_conducir' => 'nullable|string|max:50',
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

        $usuario->update($update);

        return redirect()->route('perfil.index')
            ->with('status', 'Tus datos personales fueron actualizados correctamente.');
    }

    /**
     * Actualiza la contraseña validando la contraseña actual en el servidor.
     */
    public function updatePassword(Request $request)
    {
        $usuario = Auth::user();

        $data = $request->validate([
            'current_password' => 'required|string',
            'password' => ['required', 'confirmed', Password::min(8)->numbers()->symbols()],
        ], [
            'current_password.required' => 'Ingresa tu contraseña actual.',
            'password.confirmed' => 'La confirmación de la nueva contraseña no coincide.',
        ]);

        if (! Hash::check($data['current_password'], $usuario->password)) {
            return back()->withErrors([
                'current_password' => 'La contraseña actual no es correcta.',
            ]);
        }

        $usuario->update([
            'password' => Hash::make($data['password'], ['rounds' => 12]),
            'debe_cambiar_password' => false,
        ]);

        return redirect()->route('perfil.index')
            ->with('status', 'Tu contraseña ha sido actualizada correctamente.');
    }
}
