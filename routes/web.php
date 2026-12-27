<?php

use App\Http\Controllers\AcademicoPruebaController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : view('login');
})->name('login');

Route::get('/modulo', [AcademicoPruebaController::class, 'inicio'])->name('academico.prueba');
Route::get('/modulo/carreras', [AcademicoPruebaController::class, 'carreras'])->name('prueba.carreras');
Route::get('/modulo/materias', [AcademicoPruebaController::class, 'materias'])->name('prueba.materias');
Route::get('/modulo/pensum', [AcademicoPruebaController::class, 'pensum'])->name('prueba.pensum');
Route::get('/modulo/prelaciones', [AcademicoPruebaController::class, 'prelaciones'])->name('prueba.prelaciones');

Route::post('/prueba/carreras', [AcademicoPruebaController::class, 'guardarCarrera'])->name('prueba.carreras.store');
Route::put('/prueba/carreras/{carrera}', [AcademicoPruebaController::class, 'actualizarCarrera'])->name('prueba.carreras.update');
Route::delete('/prueba/carreras/{carrera}', [AcademicoPruebaController::class, 'inhabilitarCarrera'])->name('prueba.carreras.destroy');
Route::patch('/prueba/carreras/{carrera}/habilitar', [AcademicoPruebaController::class, 'habilitarCarrera'])->name('prueba.carreras.enable');

Route::post('/prueba/materias', [AcademicoPruebaController::class, 'guardarMateria'])->name('prueba.materias.store');
Route::put('/prueba/materias/{materia}', [AcademicoPruebaController::class, 'actualizarMateria'])->name('prueba.materias.update');
Route::delete('/prueba/materias/{materia}', [AcademicoPruebaController::class, 'inhabilitarMateria'])->name('prueba.materias.destroy');
Route::patch('/prueba/materias/{materia}/habilitar', [AcademicoPruebaController::class, 'habilitarMateria'])->name('prueba.materias.enable');

Route::post('/prueba/pensum/lote', [AcademicoPruebaController::class, 'asignarLotePensum'])->name('prueba.pensum.lote');
Route::post('/prueba/pensum/clonar', [AcademicoPruebaController::class, 'clonarPensum'])->name('prueba.pensum.clonar');
Route::put('/prueba/pensum/{pensum}', [AcademicoPruebaController::class, 'actualizarPensum'])->name('prueba.pensum.update');
Route::delete('/prueba/pensum/{pensum}/desasignar', [AcademicoPruebaController::class, 'desasignarPensum'])->name('prueba.pensum.unassign');
Route::delete('/prueba/pensum/{pensum}', [AcademicoPruebaController::class, 'inhabilitarPensum'])->name('prueba.pensum.destroy');
Route::patch('/prueba/pensum/{pensum}/habilitar', [AcademicoPruebaController::class, 'habilitarPensum'])->name('prueba.pensum.enable');

Route::post('/prueba/prelaciones', [AcademicoPruebaController::class, 'guardarPrelacion'])->name('prueba.prelaciones.store');
Route::put('/prueba/prelaciones/{prelacion}', [AcademicoPruebaController::class, 'actualizarPrelacion'])->name('prueba.prelaciones.update');
Route::delete('/prueba/prelaciones/{prelacion}', [AcademicoPruebaController::class, 'inhabilitarPrelacion'])->name('prueba.prelaciones.destroy');
Route::patch('/prueba/prelaciones/{prelacion}/habilitar', [AcademicoPruebaController::class, 'habilitarPrelacion'])->name('prueba.prelaciones.enable');

Route::post('/login', [AuthenticatedSessionController::class, 'store'])
    ->middleware(['guest', 'throttle:5,1'])
    ->name('login.store');

Route::middleware('auth')->group(function () {
    Route::view('/dashboard', 'dashboard')->name('dashboard');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
