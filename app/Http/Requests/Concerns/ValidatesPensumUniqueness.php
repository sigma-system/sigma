<?php

namespace App\Http\Requests\Concerns;

use App\Models\Pensum;
use Illuminate\Validation\Validator;

trait ValidatesPensumUniqueness
{
    protected function validarMateriasNoRegistradasEnPensum(
        Validator $validator,
        string $campo,
        int $idCarrera,
        array $materiasIds,
        ?int $ignorarPensumId = null
    ): void {
        if ($materiasIds === []) {
            return;
        }

        $duplicadas = Pensum::with(['materia', 'semestre'])
            ->where('id_carrera', $idCarrera)
            ->whereIn('id_materia', $materiasIds)
            ->when(
                $ignorarPensumId !== null,
                fn ($query) => $query->where('id', '!=', $ignorarPensumId),
                fn ($query) => $query->where('estatus', true)
            )
            ->get();

        if ($duplicadas->isEmpty()) {
            return;
        }

        $detalle = $duplicadas
            ->map(fn (Pensum $item): string => "{$item->materia?->codigo} - {$item->materia?->nombre} ({$item->semestre?->nombre})")
            ->implode('; ');

        $mensaje = $duplicadas->count() === 1
            ? "Error: ya se había registrado esta materia en el pensum de esta carrera ({$detalle})."
            : "Error: ya se habían registrado estas materias en el pensum de esta carrera ({$detalle}).";

        $validator->errors()->add($campo, $mensaje);
    }
}
