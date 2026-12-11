<?php

use App\Http\Controllers\MainController;
use App\Http\Middleware\VerificarClaveAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', [MainController::class, 'menu'])->name('menu');
Route::get('/rifa', [MainController::class, 'index'])->name('rifa');
Route::get('/estado-rifa', [MainController::class, 'estadoRifa'])->name('rifa.estado');
Route::get('/premios-disponibles', [MainController::class, 'getPremiosDisponibles']);
Route::get('/premios-tablero', [MainController::class, 'getPremiosTablero']);
Route::get('/empleados-disponibles', [MainController::class, 'getEmpleadosDisponibles']);
Route::post('/registrar-ganador', [MainController::class, 'registrarGanador']);
Route::post('/sorteo-extraoficial', [MainController::class, 'sorteoExtraoficial']);
Route::get('/ganadores', [MainController::class, 'getGanadores']);
Route::get('/premios/icono', [MainController::class, 'iconoPremio']);

Route::post('/resultados', [MainController::class, 'store']);

Route::get('/admin', [MainController::class, 'admin'])->name('admin');
Route::get('/admin/lista/empleados', [MainController::class, 'listaEmpleados'])->name('admin.lista.empleados');
Route::get('/admin/lista/premios', [MainController::class, 'listaPremios'])->name('admin.lista.premios');
Route::get('/admin/resumen', [MainController::class, 'resumenAdmin'])->name('admin.resumen');
Route::get('/admin/lista/ganadores', [MainController::class, 'listaGanadores'])->name('admin.lista.ganadores');
Route::get('/admin/ganadores/descargar', [MainController::class, 'descargarGanadores'])->name('admin.ganadores.descargar');
Route::get('/admin/lista/ganadores-anteriores', [MainController::class, 'listaGanadoresAnteriores'])->name('admin.lista.anteriores');
Route::middleware(VerificarClaveAdmin::class)->group(function () {
    Route::post('/admin/empleados', [MainController::class, 'uploadEmpleados'])->name('admin.upload.empleados');
    Route::post('/admin/premios', [MainController::class, 'uploadPremios'])->name('admin.upload.premios');
    Route::post('/admin/premios/agregar', [MainController::class, 'agregarPremio'])->name('admin.premios.agregar');
    Route::post('/admin/ganadores-anteriores', [MainController::class, 'uploadGanadoresAnteriores'])->name('admin.upload.anteriores');
    Route::post('/admin/vaciar/{lista}', [MainController::class, 'vaciarLista'])
        ->whereIn('lista', ['empleados', 'premios', 'anteriores'])
        ->name('admin.vaciar');
    Route::post('/admin/reset', [MainController::class, 'resetSystem'])->name('admin.reset');
    Route::post('/admin/reset/ganadores', [MainController::class, 'resetGanadores'])->name('admin.reset.ganadores');
});
