<?php

namespace App\Services\Academico;

use App\Models\PeriodoAcademico;
use App\Models\Seccione;
use App\Services\Concerns\NormalizesEstatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SeccionService
{
    use NormalizesEstatus;

    public function listar(array $filtros = []): Collection
    {
        $periodoActualId = PeriodoAcademico::query()->activos()->orderByDesc('id')->value('id');

        $query = Seccione::query()
            ->withCount(['profesor_seccions as ofertas_activas_count' => function ($q) use ($periodoActualId) {
                $q->where('estatus', true);
                if ($periodoActualId) {
                    $q->where('id_periodo_academico', $periodoActualId);
                }
            }])
            ->orderBy('nombre');

        if ($search = trim((string) ($filtros['q'] ?? ''))) {
            $query->where('nombre', 'like', '%'.$search.'%');
        }

        if (isset($filtros['estatus']) && $filtros['estatus'] !== '') {
            $estatusBool = $this->parsearEstatus($filtros['estatus']);
            if ($estatusBool !== null) {
                $query->where('estatus', $estatusBool);
            }
        }

        return $query->get();
    }

    public function crear(array $validated): Seccione
    {
        $estatus = $this->parsearEstatus($validated['estatus'] ?? true) ?? true;

        $seccion = Seccione::create([
            'nombre' => trim($validated['nombre']),
            'estatus' => $estatus,
        ]);

        return $this->cargarConteo($seccion);
    }

    public function actualizar(int $id, array $validated): Seccione
    {
        $seccion = Seccione::findOrFail($id);

        $nuevoEstatus = array_key_exists('estatus', $validated)
            ? ($this->parsearEstatus($validated['estatus']) ?? $seccion->estatus)
            : $seccion->estatus;

        if ($seccion->estatus && ! $nuevoEstatus) {
            $this->validarSinOfertasPeriodoActual($seccion->id);
        }

        $seccion->update([
            'nombre' => array_key_exists('nombre', $validated) ? trim($validated['nombre']) : $seccion->nombre,
            'estatus' => $nuevoEstatus,
        ]);

        return $this->cargarConteo($seccion->refresh());
    }

    public function desactivar(int $id): Seccione
    {
        $seccion = Seccione::findOrFail($id);
        $this->validarSinOfertasPeriodoActual($seccion->id);

        DB::transaction(fn () => $seccion->update(['estatus' => false]));

        return $this->cargarConteo($seccion->refresh());
    }

    private function validarSinOfertasPeriodoActual(int $idSeccion): void
    {
        $periodoActualId = PeriodoAcademico::query()->activos()->orderByDesc('id')->value('id');
        if (! $periodoActualId) {
            return;
        }

        $ofertas = DB::table('profesor_seccion')
            ->where('id_seccion', $idSeccion)
            ->where('id_periodo_academico', $periodoActualId)
            ->where('estatus', true)
            ->count();

        if ($ofertas > 0) {
            throw ValidationException::withMessages([
                'seccion' => "No se puede desactivar esta sección porque tiene {$ofertas} materia(s) ofertada(s) en el período actual.",
            ]);
        }
    }

    private function cargarConteo(Seccione $seccion): Seccione
    {
        $periodoActualId = PeriodoAcademico::query()->activos()->orderByDesc('id')->value('id');

        return $seccion->loadCount(['profesor_seccions as ofertas_activas_count' => function ($q) use ($periodoActualId) {
            $q->where('estatus', true);
            if ($periodoActualId) {
                $q->where('id_periodo_academico', $periodoActualId);
            }
        }]);
    }
}
