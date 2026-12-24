<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FacturaController;
use App\Http\Controllers\JornadaController;
use App\Http\Controllers\MaquinariaController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\MensajeController;
use App\Http\Controllers\PedidoController;
use App\Http\Controllers\SeguimientoController;
use Illuminate\Support\Facades\Route;

// 1. Pantalla Principal + Modal de Logueo y Registro de CALJIM (Diseño Figma)
Route::get('/', [AuthController::class, 'showLogin'])->name('inicio');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/registro', [AuthController::class, 'register'])->name('registro.post');
Route::post('/recuperar-codigo', [AuthController::class, 'sendResetCode'])->name('password.code.post');
Route::post('/recuperar-verificar', [AuthController::class, 'verifyResetCode'])->name('password.verify.post');
Route::post('/recuperar-password', [AuthController::class, 'resetPassword'])->name('password.reset.post');
Route::get('/recuperar-reiniciar', [AuthController::class, 'restartReset'])->name('password.restart');
Route::get('/captcha', [AuthController::class, 'captcha'])->name('captcha.svg');
Route::get('/demo-login/{perfil}', [AuthController::class, 'demoLogin'])->name('login.demo');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Módulos operativos protegidos por sesión autenticada (RBAC)
Route::middleware('auth')->group(function () {
    // Módulo 1: Materiales e Inventario (RF-01, RF-02)
    Route::get('/inventario', [MaterialController::class, 'index'])->name('inventario.index');
    Route::post('/inventario', [MaterialController::class, 'store'])->name('inventario.store');
    Route::put('/inventario/{material}', [MaterialController::class, 'update'])->name('inventario.update');
    Route::delete('/inventario/{material}', [MaterialController::class, 'destroy'])->name('inventario.destroy');

    // Módulo 2 (Parte A): Gestión de Pedidos Tripartito (RF-03)
    Route::get('/pedidos', [PedidoController::class, 'index'])->name('pedidos.index');
    Route::get('/pedidos/nuevo', [PedidoController::class, 'create'])->name('pedidos.create');
    Route::post('/pedidos', [PedidoController::class, 'store'])->name('pedidos.store');
    Route::patch('/pedidos/{pedido}', [PedidoController::class, 'updateEstado'])->name('pedidos.update');
    Route::get('/pedidos/exportar-csv', [PedidoController::class, 'exportCsv'])->name('pedidos.csv');
    // Módulo 2 (Parte B): Telemetría, Mapas Satelitales y Rastreo GPS (RF-04, RF-05)
    Route::get('/seguimiento', [SeguimientoController::class, 'index'])->name('seguimiento.index');
    Route::get('/seguimiento/datos/{pedido}', [SeguimientoController::class, 'datosGps'])->name('seguimiento.datos');
    Route::post('/seguimiento/registrar', [SeguimientoController::class, 'registrar'])->name('seguimiento.registrar');

    // Módulo 3: Flota, Equipos y Mantenimiento (RF-06, RF-07)
    Route::get('/flota', [MaquinariaController::class, 'index'])->name('flota.index');
    Route::post('/flota', [MaquinariaController::class, 'store'])->name('flota.store');
    Route::patch('/flota/{maquinaria}', [MaquinariaController::class, 'updateEstado'])->name('flota.update');
    Route::post('/flota/mantenimiento', [MaquinariaController::class, 'storeMantenimiento'])->name('flota.mantenimiento.store');
    Route::patch('/flota/mantenimiento/{mantenimiento}/completar', [MaquinariaController::class, 'completarMantenimiento'])->name('flota.mantenimiento.completar');

    // Módulo 4: Talento Humano, Jornadas y Nómina (RF-08, RF-09)
    Route::get('/jornadas', [JornadaController::class, 'index'])->name('jornadas.index');
    Route::post('/jornadas/ingreso', [JornadaController::class, 'registrarIngreso'])->name('jornadas.ingreso');
    Route::patch('/jornadas/{jornada}/salida', [JornadaController::class, 'registrarSalida'])->name('jornadas.salida');
    Route::patch('/jornadas/{jornada}/revisar', [JornadaController::class, 'revisarJornada'])->name('jornadas.revisar');
    Route::delete('/jornadas/{jornada}', [JornadaController::class, 'destroy'])->name('jornadas.destroy');
    Route::post('/jornadas/liquidar', [JornadaController::class, 'liquidarNomina'])->name('jornadas.liquidar');
    Route::get('/jornadas/nomina/{liquidacion}/pdf', [JornadaController::class, 'nominaPdf'])->name('jornadas.nomina.pdf');
    Route::get('/jornadas/exportar-csv', [JornadaController::class, 'exportCsv'])->name('jornadas.csv');

    // Módulo 5 y Cierre Web V1: Analítica Chart.js (RF-12), Facturación DomPDF (RF-11), Mensajería (RF-10), Personal y Perfil
    Route::get('/resumen', [DashboardController::class, 'resumen'])->name('resumen.index');
    Route::get('/facturas', [FacturaController::class, 'index'])->name('facturas.index');
    Route::get('/facturas/exportar-csv', [FacturaController::class, 'exportCsv'])->name('facturas.csv');
    Route::post('/facturas', [FacturaController::class, 'store'])->name('facturas.store');
    Route::patch('/facturas/{factura}', [FacturaController::class, 'updateEstado'])->name('facturas.update');
    Route::get('/facturas/{factura}/pdf', [FacturaController::class, 'descargarPdf'])->name('facturas.pdf');
    Route::get('/mensajes', [MensajeController::class, 'index'])->name('mensajes.index');
    Route::post('/mensajes', [MensajeController::class, 'store'])->name('mensajes.store');
    Route::post('/mensajes/{mensaje}/reenviar', [MensajeController::class, 'reenviarConductor'])->name('mensajes.reenviar');
    Route::patch('/mensajes/{mensaje}/leer', [MensajeController::class, 'marcarLeido'])->name('mensajes.leer');
    Route::get('/usuarios', [DashboardController::class, 'usuarios'])->name('usuarios.index');
    Route::post('/usuarios/operario', [DashboardController::class, 'storeOperario'])->name('usuarios.operario.store');
    Route::put('/usuarios/{usuarioTarget}', [DashboardController::class, 'updateUsuario'])->name('usuarios.update');
    Route::patch('/usuarios/{usuarioTarget}/estado', [DashboardController::class, 'toggleEstado'])->name('usuarios.estado');
    Route::get('/perfil', [DashboardController::class, 'perfil'])->name('perfil.index');
    Route::put('/perfil', [DashboardController::class, 'updatePerfil'])->name('perfil.update');
    Route::put('/perfil/password', [DashboardController::class, 'updatePassword'])->name('perfil.password');
});
