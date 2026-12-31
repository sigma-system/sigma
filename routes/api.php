<?php

use App\Http\Controllers\Api\AsistenciaController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CarreraController;
use App\Http\Controllers\Api\HorarioController;
use App\Http\Controllers\Api\InscripcionController;
use App\Http\Controllers\Api\MateriaController;
use App\Http\Controllers\Api\NotasController;
use App\Http\Controllers\Api\OfertaAcademicaController;
use App\Http\Controllers\Api\PensumController;
use App\Http\Controllers\Api\PeriodoController;
use App\Http\Controllers\Api\PrelacionController;
use App\Http\Controllers\Api\RolesController;
use App\Http\Controllers\Api\SeccionController;
use App\Http\Controllers\Api\SemestreController;
use App\Http\Controllers\Api\TipoMateriaController;
use App\Http\Controllers\Api\UsuarioController;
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

    // Seguridad: Usuarios y Roles/Permisos
    Route::get('/usuarios', [UsuarioController::class, 'index']);
    Route::get('/usuarios/{id}', [UsuarioController::class, 'show'])->whereNumber('id');
    Route::post('/usuarios', [UsuarioController::class, 'store']);
    Route::put('/usuarios/{id}', [UsuarioController::class, 'update'])->whereNumber('id');
    Route::delete('/usuarios/{id}', [UsuarioController::class, 'destroy'])->whereNumber('id');

    Route::get('/roles/options', [RolesController::class, 'options']);
    Route::get('/roles', [RolesController::class, 'index']);
    Route::post('/roles', [RolesController::class, 'store']);
    Route::put('/roles/{id}', [RolesController::class, 'update'])->whereNumber('id');
    Route::delete('/roles/{id}', [RolesController::class, 'destroy'])->whereNumber('id');
    Route::put('/roles/{id}/permisos', [RolesController::class, 'syncPermisos'])->whereNumber('id');

    // Académico: Períodos, Catálogo de filtros, Asistencias, Notas y Reportes
    Route::get('/periodos', [PeriodoController::class, 'index']);
    Route::get('/periodos/{id}', [PeriodoController::class, 'show'])->whereNumber('id');
    Route::post('/periodos', [PeriodoController::class, 'store']);
    Route::put('/periodos/{id}', [PeriodoController::class, 'update'])->whereNumber('id');
    Route::patch('/periodos/{id}/activar', [PeriodoController::class, 'activar'])->whereNumber('id');
    Route::delete('/periodos/{id}', [PeriodoController::class, 'destroy'])->whereNumber('id');

    Route::get('/academico/filtros', [AsistenciaController::class, 'filtros']);

    Route::get('/asistencias', [AsistenciaController::class, 'index']);
    Route::post('/asistencias', [AsistenciaController::class, 'store']);
    Route::get('/reportes/asistencia', [AsistenciaController::class, 'reporte']);

    Route::get('/notas', [NotasController::class, 'index']);
    Route::post('/notas', [NotasController::class, 'store']);
    Route::get('/notas/boletin', [NotasController::class, 'boletin']);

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

    Route::get('/secciones', [SeccionController::class, 'index']);
    Route::post('/secciones', [SeccionController::class, 'store']);
    Route::put('/secciones/{id}', [SeccionController::class, 'update'])->whereNumber('id');
    Route::delete('/secciones/{id}', [SeccionController::class, 'destroy'])->whereNumber('id');

    Route::get('/inscripciones/periodo-activo', [OfertaAcademicaController::class, 'periodoActivo']);
    Route::get('/inscripciones/oferta', [OfertaAcademicaController::class, 'oferta']);
    Route::get('/oferta-secciones/catalogos', [OfertaAcademicaController::class, 'catalogos']);
    Route::get('/oferta-secciones/materias-elegibles', [OfertaAcademicaController::class, 'materiasElegibles']);
    Route::post('/oferta-secciones/asignar-lote', [OfertaAcademicaController::class, 'asignarLote']);
    Route::get('/oferta-secciones', [OfertaAcademicaController::class, 'listarOfertaSecciones']);
    Route::post('/oferta-secciones', [OfertaAcademicaController::class, 'guardarOfertaSeccion']);
    Route::delete('/oferta-secciones/{id}', [OfertaAcademicaController::class, 'desactivarOfertaSeccion'])->whereNumber('id');
    Route::get('/inscripciones/planilla/{usuario}', [InscripcionController::class, 'planilla'])->whereNumber('usuario');
    Route::get('/inscripciones/seccion/{id}/nomina', [InscripcionController::class, 'nomina'])->whereNumber('id');

    Route::apiResource('inscripciones', InscripcionController::class);
    Route::post('/inscripciones/{id}/materias', [InscripcionController::class, 'agregarMaterias'])->whereNumber('id');
    Route::patch('/inscripciones/materias/{id}/retirar', [InscripcionController::class, 'retirarMateria'])->whereNumber('id');

    Route::prefix('horarios')->group(function () {
        Route::get('/', [HorarioController::class, 'index']);
        Route::get('/bloques', [HorarioController::class, 'bloquesDisponibles']);
        Route::get('/estudiante/{idEstudiante}/periodo/{idPeriodo}', [HorarioController::class, 'horarioEstudiante']);
        Route::get('/profesor/{idProfesor}/periodo/{idPeriodo}', [HorarioController::class, 'horarioProfesor']);
        Route::get('/seccion/{idProfesorSeccion}', [HorarioController::class, 'horarioSeccion']);

        Route::post('/asignar', [HorarioController::class, 'asignarBloques']);
        Route::put('/bloque/{idHorario}', [HorarioController::class, 'actualizarBloque'])->whereNumber('idHorario');
        Route::delete('/bloque/{idHorario}', [HorarioController::class, 'eliminarBloque'])->whereNumber('idHorario');
    });
});