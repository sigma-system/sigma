<?php

namespace App\Services\Concerns;

trait NormalizesEstatus
{
    protected function parsearEstatus(mixed $valor): ?bool
    {
        if (is_bool($valor)) {
            return $valor;
        }
        if ($valor === 1 || $valor === '1') {
            return true;
        }
        if ($valor === 0 || $valor === '0') {
            return false;
        }

        $texto = mb_strtolower(trim((string) $valor));
        if (in_array($texto, ['activo', 'true', 'si', 'sí'], true)) {
            return true;
        }
        if (in_array($texto, ['inactivo', 'false', 'no'], true)) {
            return false;
        }

        return null;
    }
}
