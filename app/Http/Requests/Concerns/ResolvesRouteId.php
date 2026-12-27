<?php

namespace App\Http\Requests\Concerns;

trait ResolvesRouteId
{
    protected function resolverIdRuta(string ...$parametros): int|string|null
    {
        foreach ($parametros as $parametro) {
            $valor = $this->route($parametro);

            if ($valor !== null) {
                return is_object($valor) ? $valor->getKey() : $valor;
            }
        }

        return null;
    }
}
