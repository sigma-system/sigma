<?php

use App\Models\Carrera;
use App\Models\Materia;
use App\Models\Pensum;
use App\Models\Prelacione;
use App\Models\Semestre;
use App\Models\TipoMaterium;
use App\Services\PrelacionService;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function autenticarSanctum(): void
{
    $user = new class extends Authenticatable
    {
        use HasApiTokens;

        protected $guarded = [];
    };

    $user->forceFill([
        'id' => 1,
        'name' => 'Coordinador Academico',
        'email' => 'coord@sigma.test',
    ]);

    Sanctum::actingAs($user);
}

test('carreras maneja 404 amigable, separa inhabilitadas, oculta ids y entrega resumen academico', function () {
    autenticarSanctum();

    $this->getJson('/api/carreras/9999')
        ->assertStatus(404)
        ->assertJsonPath('status', 'error')
        ->assertJsonPath('message', 'Carrera no encontrada.');

    $this->getJson('/api/carreras/9999/resumen')
        ->assertStatus(404)
        ->assertJsonPath('message', 'Carrera no encontrada.');

    $this->postJson('/api/carreras', [
        'codigo' => 'syc invalid',
        'nombre' => '',
    ])
        ->assertStatus(422)
        ->assertJsonStructure(['message', 'errors' => ['codigo', 'nombre']]);

    $this->postJson('/api/carreras', [
        'codigo' => 'SYC',
        'nombre' => 'Ingeniería de Sistemas',
    ])
        ->assertCreated()
        ->assertJsonMissingPath('data.id')
        ->assertJsonPath('data.codigo', 'SYC');

    $carrera = Carrera::where('codigo', 'SYC')->firstOrFail();

    $this->putJson("/api/carreras/{$carrera->id}", [
        'codigo' => 'SYC',
        'nombre' => 'Ingeniería de Sistemas Actualizada',
    ])
        ->assertOk()
        ->assertJsonMissingPath('data.id')
        ->assertJsonPath('data.nombre', 'Ingeniería de Sistemas Actualizada');

    $inactiva = Carrera::create([
        'codigo' => 'IND',
        'nombre' => 'Ingeniería Industrial',
        'estatus' => false,
    ]);

    $this->getJson('/api/carreras')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.codigo', 'SYC')
        ->assertJsonMissingPath('data.0.id');

    $this->getJson('/api/carreras/inhabilitadas')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.codigo', $inactiva->codigo)
        ->assertJsonMissingPath('data.0.id');

    $tipo = TipoMaterium::create(['nombre' => 'Teórica', 'estatus' => true]);
    $sem1 = Semestre::create(['nombre' => 'Semestre I', 'estatus' => true]);
    $sem2 = Semestre::create(['nombre' => 'Semestre II', 'estatus' => true]);

    $mat1 = Materia::create([
        'codigo' => 'MAT-101',
        'nombre' => 'Matemática I',
        'unidades_creditos' => 5,
        'id_tipo_materia' => $tipo->id,
        'estatus' => true,
    ]);
    $mat2 = Materia::create([
        'codigo' => 'MAT-102',
        'nombre' => 'Matemática II',
        'unidades_creditos' => 4,
        'id_tipo_materia' => $tipo->id,
        'estatus' => true,
    ]);

    Pensum::create(['id_carrera' => $carrera->id, 'id_semestre' => $sem1->id, 'id_materia' => $mat1->id, 'estatus' => true]);
    Pensum::create(['id_carrera' => $carrera->id, 'id_semestre' => $sem2->id, 'id_materia' => $mat2->id, 'estatus' => true]);
    Prelacione::create([
        'id_carrera' => $carrera->id,
        'id_materia_prelada' => $mat2->id,
        'id_materia_preladora' => $mat1->id,
        'estatus' => true,
    ]);

    $this->getJson("/api/carreras/{$carrera->id}/resumen")
        ->assertOk()
        ->assertJsonMissingPath('data.carrera.id')
        ->assertJsonPath('data.total_semestres', 2)
        ->assertJsonPath('data.cantidad_materias', 2)
        ->assertJsonPath('data.total_unidades_credito', 9)
        ->assertJsonPath('data.total_prelaciones', 1);
});

test('materias, semestres y tipos de materia separan inhabilitados, manejan 404 y no exponen ids', function () {
    autenticarSanctum();

    $teorica = TipoMaterium::create(['nombre' => 'Teórica', 'estatus' => true]);
    TipoMaterium::create(['nombre' => 'Práctica', 'estatus' => true]);
    TipoMaterium::create(['nombre' => 'Laboratorio', 'estatus' => false]);

    $this->getJson('/api/tipos-materia')
        ->assertOk()
        ->assertJsonCount(2, 'data')
        ->assertJsonMissingPath('data.0.id');

    $this->getJson('/api/tipo-materia/inhabilitados')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.nombre', 'Laboratorio')
        ->assertJsonMissingPath('data.0.id');

    $this->getJson('/api/materias/9999')
        ->assertStatus(404)
        ->assertJsonPath('message', 'Materia no encontrada.');

    $this->postJson('/api/materias', [
        'codigo' => 'BAD CODE!',
        'nombre' => 'Algebra',
        'unidades_creditos' => 0,
        'id_tipo_materia' => 999,
    ])
        ->assertStatus(422)
        ->assertJsonStructure(['message', 'errors' => ['codigo', 'unidades_creditos', 'id_tipo_materia']]);

    $this->postJson('/api/materias', [
        'codigo' => 'MAT-21215',
        'nombre' => 'Matemática I',
        'unidades_creditos' => 5,
        'id_tipo_materia' => $teorica->id,
    ])
        ->assertCreated()
        ->assertJsonMissingPath('data.id');

    Materia::create([
        'codigo' => 'MAT-00001',
        'nombre' => 'Materia Desactivada',
        'unidades_creditos' => 2,
        'id_tipo_materia' => $teorica->id,
        'estatus' => false,
    ]);

    $this->getJson('/api/materias')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonMissingPath('data.0.id');

    $this->getJson('/api/materias/inhabilitadas')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.codigo', 'MAT-00001')
        ->assertJsonMissingPath('data.0.id');

    $this->getJson('/api/materias/codigo/mat-21215')
        ->assertOk()
        ->assertJsonMissingPath('data.id')
        ->assertJsonPath('data.codigo', 'MAT-21215')
        ->assertJsonPath('data.tipo', 'Teórica');

    $this->getJson('/api/materias/codigo/NO-EXISTE')
        ->assertStatus(404);
});

test('pensum soporta verPorCarrera, asignarLoteMaterias y clonarPensum sin exponer ids', function () {
    autenticarSanctum();

    $tipo = TipoMaterium::create(['nombre' => 'Teórica', 'estatus' => true]);
    $sem1 = Semestre::create(['nombre' => 'Semestre I', 'estatus' => true]);
    $sem2 = Semestre::create(['nombre' => 'Semestre II', 'estatus' => true]);

    $origen = Carrera::create(['codigo' => 'SYC', 'nombre' => 'Sistemas', 'estatus' => true]);
    $destino = Carrera::create(['codigo' => 'ELN', 'nombre' => 'Electrónica', 'estatus' => true]);

    $m1 = Materia::create(['codigo' => 'MAT-101', 'nombre' => 'Matemática I', 'unidades_creditos' => 5, 'id_tipo_materia' => $tipo->id, 'estatus' => true]);
    $m2 = Materia::create(['codigo' => 'ING-101', 'nombre' => 'Inglés I', 'unidades_creditos' => 3, 'id_tipo_materia' => $tipo->id, 'estatus' => true]);
    $m3 = Materia::create(['codigo' => 'MAT-102', 'nombre' => 'Matemática II', 'unidades_creditos' => 5, 'id_tipo_materia' => $tipo->id, 'estatus' => true]);

    $this->getJson('/api/pensum/carrera/9999')
        ->assertStatus(404)
        ->assertJsonPath('message', 'Carrera no encontrada.');

    $this->postJson('/api/pensum/lote', [
        'id_carrera' => $origen->id,
        'id_semestre' => $sem1->id,
        'materias' => [$m1->id, $m2->id],
    ])
        ->assertCreated()
        ->assertJsonPath('total_asignadas', 2)
        ->assertJsonMissingPath('data.0.id');

    $this->postJson('/api/pensum/lote', [
        'id_carrera' => $origen->id,
        'id_semestre' => $sem2->id,
        'materias' => [$m1->id],
    ])
        ->assertStatus(422)
        ->assertJsonPath(
            'errors.materias.0',
            'Error: ya se había registrado esta materia en el pensum de esta carrera (MAT-101 - Matemática I (Semestre I)).'
        );

    $this->postJson('/api/pensum', [
        'id_carrera' => $origen->id,
        'id_semestre' => $sem2->id,
        'id_materia' => $m3->id,
    ])->assertCreated();

    $this->postJson('/api/prelaciones', [
        'id_carrera' => $origen->id,
        'id_materia_prelada' => $m3->id,
        'id_materia_preladora' => $m1->id,
    ])->assertCreated();

    $this->getJson("/api/pensum/carrera/{$origen->id}")
        ->assertOk()
        ->assertJsonMissingPath('data.carrera.id')
        ->assertJsonMissingPath('data.semestres.0.id_semestre')
        ->assertJsonMissingPath('data.semestres.0.materias.0.id_materia')
        ->assertJsonPath('data.total_unidades_credito', 13)
        ->assertJsonPath('data.total_materias', 3)
        ->assertJsonPath('data.semestres.0.semestre', 'Semestre I')
        ->assertJsonPath('data.semestres.0.total_unidades_credito', 8)
        ->assertJsonPath('data.semestres.1.semestre', 'Semestre II')
        ->assertJsonPath('data.semestres.1.total_unidades_credito', 5);

    $this->getJson("/api/carreras/{$origen->id}/pensum")
        ->assertOk()
        ->assertJsonMissingPath('carrera.id')
        ->assertJsonPath('pensum.0.total_uc', 8)
        ->assertJsonPath('pensum.0.materias.0.uc', 3)
        ->assertJsonPath('pensum.0.materias.1.uc', 5)
        ->assertJsonPath('pensum.1.materias.0.prelaciones.0', 'MAT-101 (Matemática I)');

    $pensumM2 = Pensum::where('id_carrera', $origen->id)->where('id_materia', $m2->id)->firstOrFail();
    $this->deleteJson("/api/pensum/{$pensumM2->id}")->assertOk();

    $this->getJson('/api/pensum/inhabilitados')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.materia.codigo', 'ING-101');

    expect($pensumM2->fresh()->estatus)->toBeFalse();

    $this->postJson('/api/pensum/clonar', [
        'id_carrera_origen' => $origen->id,
        'id_carrera_destino' => $origen->id,
    ])->assertStatus(422);

    $this->postJson('/api/pensum/clonar', [
        'id_carrera_origen' => $origen->id,
        'id_carrera_destino' => $destino->id,
    ])
        ->assertCreated()
        ->assertJsonPath('data.materias_copiadas', 2)
        ->assertJsonPath('data.prelaciones_copiadas', 1);

    $this->getJson("/api/pensum/carrera/{$destino->id}")
        ->assertOk()
        ->assertJsonPath('data.total_unidades_credito', 10);

    $this->postJson('/api/pensum/lote', [
        'id_carrera' => $origen->id,
        'id_semestre' => $sem2->id,
        'materias' => [$m2->id],
    ])->assertCreated();

    expect($pensumM2->fresh()->estatus)->toBeTrue();
    expect($pensumM2->fresh()->id_semestre)->toBe($sem2->id);
});

test('prelaciones valida semestres, maneja 404, separa inhabilitadas y verifica requisitos del estudiante', function () {
    autenticarSanctum();

    $tipo = TipoMaterium::create(['nombre' => 'Teórica', 'estatus' => true]);
    $sem1 = Semestre::create(['nombre' => 'Semestre I', 'estatus' => true]);
    $sem2 = Semestre::create(['nombre' => 'Semestre II', 'estatus' => true]);
    $carrera = Carrera::create(['codigo' => 'SYC', 'nombre' => 'Sistemas', 'estatus' => true]);

    $mat1 = Materia::create(['codigo' => 'MAT-101', 'nombre' => 'Matemática I', 'unidades_creditos' => 5, 'id_tipo_materia' => $tipo->id, 'estatus' => true]);
    $ing1 = Materia::create(['codigo' => 'ING-101', 'nombre' => 'Inglés I', 'unidades_creditos' => 3, 'id_tipo_materia' => $tipo->id, 'estatus' => true]);
    $mat2 = Materia::create(['codigo' => 'MAT-102', 'nombre' => 'Matemática II', 'unidades_creditos' => 5, 'id_tipo_materia' => $tipo->id, 'estatus' => true]);

    Pensum::create(['id_carrera' => $carrera->id, 'id_semestre' => $sem1->id, 'id_materia' => $mat1->id, 'estatus' => true]);
    Pensum::create(['id_carrera' => $carrera->id, 'id_semestre' => $sem1->id, 'id_materia' => $ing1->id, 'estatus' => true]);
    Pensum::create(['id_carrera' => $carrera->id, 'id_semestre' => $sem2->id, 'id_materia' => $mat2->id, 'estatus' => true]);

    $this->getJson('/api/prelaciones/9999')
        ->assertStatus(404)
        ->assertJsonPath('message', 'Prelación no encontrada.');

    $this->postJson('/api/prelaciones', [
        'id_carrera' => $carrera->id,
        'id_materia_prelada' => $mat1->id,
        'id_materia_preladora' => $mat1->id,
    ])->assertStatus(422);

    $this->postJson('/api/prelaciones', [
        'id_carrera' => $carrera->id,
        'id_materia_prelada' => $mat1->id,
        'id_materia_preladora' => $mat2->id,
    ])->assertStatus(422);

    $this->postJson('/api/prelaciones', [
        'id_carrera' => $carrera->id,
        'id_materia_prelada' => $mat2->id,
        'id_materia_preladora' => $mat1->id,
    ])
        ->assertCreated()
        ->assertJsonMissingPath('data.id');

    $this->getJson("/api/prelaciones/carrera/{$carrera->id}")
        ->assertOk()
        ->assertJsonMissingPath('data.prelaciones.0.id')
        ->assertJsonPath('data.total_prelaciones', 1)
        ->assertJsonPath('data.prelaciones.0.relacion', 'MAT-101 (Matemática I) -> MAT-102 (Matemática II)');

    $prelacion = Prelacione::firstOrFail();
    $this->deleteJson("/api/prelaciones/{$prelacion->id}")->assertOk();

    $this->getJson('/api/prelaciones')
        ->assertOk()
        ->assertJsonCount(0, 'data');

    $this->getJson('/api/prelaciones/inhabilitadas')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->postJson('/api/prelaciones', [
        'id_carrera' => $carrera->id,
        'id_materia_prelada' => $mat2->id,
        'id_materia_preladora' => $mat1->id,
    ])->assertCreated();

    $idUsuario = DB::table('usuarios')->insertGetId([
        'nombres' => 'Ana',
        'apellidos' => 'Pérez',
        'cedula' => 'V-28000001',
        'genero' => 'Femenino',
        'fecha_nacimiento' => '2002-05-10',
        'estado' => 'Miranda',
        'municipio' => 'Guaicaipuro',
        'parroquia' => 'Los Teques',
        'telefono' => '04141234567',
        'correo' => 'ana@sigma.test',
        'clave' => Hash::make('secret'),
        'estatus' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $prelacionService = app(PrelacionService::class);

    expect($prelacionService->verificarRequisitosEstudiante($idUsuario, $carrera->id, $mat1->id))->toBeTrue();
    expect($prelacionService->verificarRequisitosEstudiante($idUsuario, $carrera->id, $mat2->id))->toBeFalse();

    $idSeccion = DB::table('secciones')->insertGetId([
        'nombre' => '01S-2601-D1',
        'estatus' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $idPeriodoPasado = DB::table('periodo_academicos')->insertGetId([
        'nombre' => '2025-I',
        'fecha_inicio' => '2025-03-01',
        'fecha_culminacion' => '2025-07-31',
        'estatus' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $idOferta = DB::table('profesor_seccion')->insertGetId([
        'id_usuario' => $idUsuario,
        'id_seccion' => $idSeccion,
        'id_materia' => $mat1->id,
        'id_carrera' => $carrera->id,
        'id_periodo_academico' => $idPeriodoPasado,
        'estatus' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $idInscripcion = DB::table('inscripciones')->insertGetId([
        'id_usuario' => $idUsuario,
        'id_carrera' => $carrera->id,
        'id_semestre' => $sem1->id,
        'id_seccion' => $idSeccion,
        'id_periodo_academico' => $idPeriodoPasado,
        'estatus' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('inscripcion_materias')->insert([
        'id_inscripcion' => $idInscripcion,
        'id_profesor_seccion' => $idOferta,
        'estatus' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect($prelacionService->verificarRequisitosEstudiante($idUsuario, $carrera->id, $mat2->id))->toBeTrue();
});

test('vistas modulares HTML cargan sin errores y permiten desasignar materias del pensum', function () {
    $tipo = TipoMaterium::create(['nombre' => 'Teórica', 'estatus' => true]);
    $sem1 = Semestre::create(['nombre' => '1er Semestre', 'estatus' => true]);
    $car = Carrera::create(['codigo' => 'SYC', 'nombre' => 'Ingeniería de Sistemas', 'estatus' => true]);
    $mat = Materia::create([
        'codigo' => 'MAT-101',
        'nombre' => 'Matemática I',
        'unidades_creditos' => 5,
        'id_tipo_materia' => $tipo->id,
        'estatus' => true,
    ]);

    $this->get(route('academico.prueba'))->assertOk()->assertSee('Módulos Disponibles');
    $this->get(route('prueba.carreras'))->assertOk()->assertSee('SYC');
    $this->get(route('prueba.materias'))->assertOk()->assertSee('MAT-101');
    $this->get(route('prueba.pensum'))->assertOk()->assertSee('Disponible');
    $this->get(route('prueba.prelaciones'))->assertOk()->assertSee('Módulo de Prelaciones');

    $this->post(route('prueba.pensum.lote'), [
        'id_carrera' => $car->id,
        'id_semestre' => $sem1->id,
        'materias' => [$mat->id],
    ])->assertRedirect();

    $pensum = Pensum::firstOrFail();

    $this->get(route('prueba.pensum', ['carrera' => $car->id]))
        ->assertOk()
        ->assertSee('Sumatoria UC 1er Semestre')
        ->assertSee('Total UC del Pensum');

    $this->delete(route('prueba.pensum.destroy', $pensum->id), ['desde_editar' => 1])
        ->assertRedirect(route('prueba.pensum', ['carrera' => $car->id]));

    expect($pensum->fresh())->not->toBeNull();
    expect($pensum->fresh()->estatus)->toBeFalse();

    $this->get(route('prueba.pensum', ['carrera' => $car->id]))
        ->assertOk()
        ->assertSee('<td>Disponible</td>', false);
});
