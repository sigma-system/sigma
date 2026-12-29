<?php

namespace App\Http\Requests\Concerns;

use App\Models\Pensum;
use App\Models\Prelacione;
use Illuminate\Validation\Validator;

trait ValidatesPrelacionCurricular
{
    protected function validarIntegridadPrelacion(
        Validator $validator,
        int $idCarrera,
        int $idPrelada,
        int $idPreladora,
        ?int $ignorarPrelacionId = null
    ): void {
        if ($idPrelada === $idPreladora) {
            $validator->errors()->add('id_materia_preladora', 'Una materia no puede prelarse a sí misma.');

            return;
        }

        $duplicadaQuery = Prelacione::where('id_carrera', $idCarrera)
            ->where('id_materia_prelada', $idPrelada)
            ->where('id_materia_preladora', $idPreladora);

        if ($ignorarPrelacionId !== null) {
            $duplicadaQuery->where('id', '!=', $ignorarPrelacionId);
        } else {
            $duplicadaQuery->where('estatus', true);
        }

        if ($duplicadaQuery->exists()) {
            $validator->errors()->add('id_materia_preladora', 'Error: ya se había registrado esta prelación en la carrera seleccionada.');

            return;
        }

        $pensumPrelada = Pensum::where('id_carrera', $idCarrera)
            ->where('id_materia', $idPrelada)
            ->where('estatus', true)
            ->first();

        if (! $pensumPrelada) {
            $validator->errors()->add('id_materia_prelada', 'La materia prelada no pertenece al pensum activo de la carrera seleccionada.');
        }

        $pensumPreladora = Pensum::where('id_carrera', $idCarrera)
            ->where('id_materia', $idPreladora)
            ->where('estatus', true)
            ->first();

        if (! $pensumPreladora) {
            $validator->errors()->add('id_materia_preladora', 'La materia preladora no pertenece al pensum activo de la carrera seleccionada.');
        }

        if ($pensumPrelada && $pensumPreladora && $pensumPreladora->id_semestre >= $pensumPrelada->id_semestre) {
            $validator->errors()->add('id_materia_preladora', 'La materia preladora debe pertenecer a un semestre anterior al de la materia prelada.');
        }
    }
}
