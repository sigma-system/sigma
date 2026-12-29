<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarreraController;
use App\Http\Controllers\Api\HorarioController;
use App\Http\Controllers\Api\InscripcionController;
use App\Http\Controllers\Api\MateriaController;
use App\Http\Controllers\Api\OfertaAcademicaController;
use App\Http\Controllers\Api\PensumController;
use App\Http\Controllers\Api\PrelacionController;
use App\Http\Controllers\Api\SemestreController;
use App\Http\Controllers\Api\TipoMateriaController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::get('/prueba', function () {
    return response()->json([
        'status' => 'ok',
        'mensaje' => 'Conexión exitosa con Laravel 13 desde Android/Web',
        'fecha' => now()->toDateTimeString(),
        'datos' => [
            ['id' => 1, 'nombre' => 'Matemática I'],
            ['id' => 2, 'nombre' => 'Programación II'],
        ],
    ]);
});

Route::get('/carreras', [CarreraController::class, 'index']);
Route::get('/carreras/{id}/pensum', [PensumController::class, 'pensumPorCarrera'])->whereNumber('id');

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/carreras/inhabilitadas', [CarreraController::class, 'inhabilitadas']);
    Route::get('/carreras/{idCarrera}/resumen', [CarreraController::class, 'resumenAcademico'])->whereNumber('idCarrera');
    Route::apiResource('carreras', CarreraController::class)->except(['index']);

    Route::get('/tipos-materia', [MateriaController::class, 'tiposMateria']);
    Route::get('/tipo-materia/inhabilitados', [TipoMateriaController::class, 'inhabilitados']);
    Route::apiResource('tipo-materia', TipoMateriaController::class)->parameters([
        'tipo-materia' => 'tipoMateria',
    ]);

    Route::get('/semestres/inhabilitados', [SemestreController::class, 'inhabilitados']);
    Route::apiResource('semestres', SemestreController::class);

    Route::get('/materias/inhabilitadas', [MateriaController::class, 'inhabilitadas']);
    Route::get('/materias/codigo/{codigo}', [MateriaController::class, 'buscarPorCodigo']);
    Route::apiResource('materias', MateriaController::class);

    Route::get('/pensum/inhabilitados', [PensumController::class, 'inhabilitados']);
    Route::get('/pensum/carrera/{idCarrera}', [PensumController::class, 'verPorCarrera'])->whereNumber('idCarrera');
    Route::post('/pensum/lote', [PensumController::class, 'asignarLoteMaterias']);
    Route::post('/pensum/clonar', [PensumController::class, 'clonarPensum']);
    Route::apiResource('pensum', PensumController::class);

    Route::get('/prelaciones/inhabilitadas', [PrelacionController::class, 'inhabilitadas']);
    Route::get('/prelaciones/carrera/{idCarrera}', [PrelacionController::class, 'verPorCarrera'])->whereNumber('idCarrera');
    Route::apiResource('prelaciones', PrelacionController::class)->parameters([
        'prelaciones' => 'prelacion',
    ]);

    Route::get('/inscripciones/periodo-activo', [OfertaAcademicaController::class, 'periodoActivo']);
    Route::get('/inscripciones/oferta', [OfertaAcademicaController::class, 'oferta']);
    Route::get('/inscripciones/planilla/{usuario}', [InscripcionController::class, 'planilla'])->whereNumber('usuario');
    Route::get('/inscripciones/seccion/{id}/nomina', [InscripcionController::class, 'nomina'])->whereNumber('id');

    Route::apiResource('inscripciones', InscripcionController::class);
    Route::post('/inscripciones/{id}/materias', [InscripcionController::class, 'agregarMaterias'])->whereNumber('id');
    Route::patch('/inscripciones/materias/{id}/retirar', [InscripcionController::class, 'retirarMateria'])->whereNumber('id');

    Route::prefix('horarios')->group(function () {
        Route::get('/bloques', [HorarioController::class, 'bloquesDisponibles']);
        Route::get('/estudiante/{idEstudiante}/periodo/{idPeriodo}', [HorarioController::class, 'horarioEstudiante']);
        Route::get('/profesor/{idProfesor}/periodo/{idPeriodo}', [HorarioController::class, 'horarioProfesor']);
        Route::get('/seccion/{idProfesorSeccion}', [HorarioController::class, 'horarioSeccion']);

        Route::post('/asignar', [HorarioController::class, 'asignarBloques']);
        Route::delete('/bloque/{idHorario}', [HorarioController::class, 'eliminarBloque']);
    });
});