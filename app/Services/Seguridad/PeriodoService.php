<?php

namespace App\Services\Seguridad;

use App\Models\PeriodoAcademico;
use App\Services\Concerns\NormalizesEstatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeriodoService
{
    use NormalizesEstatus;

    public function verificarPeriodoActual(int $idPeriodo): bool
    {
        $ultimoPeriodo = PeriodoAcademico::where('estatus', 1)->latest('id')->first();

        if (! $ultimoPeriodo) {
            return false;
        }

        return $idPeriodo === $ultimoPeriodo->id;
    }

    public function obtenerPeriodoActualId(): ?int
    {
        return PeriodoAcademico::query()->activos()->latest('id')->value('id');
    }

    public function listar(): Collection
    {
        return PeriodoAcademico::query()->orderByDesc('id')->get();
    }

    public function obtener(int $id): PeriodoAcademico
    {
        return PeriodoAcademico::findOrFail($id);
    }

    public function crear(array $validated): PeriodoAcademico
    {
        $estatus = $this->parsearEstatus($validated['estatus'] ?? true) ?? true;

        return DB::transaction(function () use ($validated, $estatus) {
            return PeriodoAcademico::create([
                'nombre' => trim($validated['nombre']),
                'fecha_inicio' => $validated['fecha_inicio'],
                'fecha_culminacion' => $validated['fecha_culminacion'],
                'estatus' => $estatus,
            ]);
        });
    }

    public function actualizar(int $id, array $validated): PeriodoAcademico
    {
        $periodo = PeriodoAcademico::findOrFail($id);

        $fechaInicio = $validated['fecha_inicio'] ?? $periodo->fecha_inicio?->format('Y-m-d');
        $fechaFin = $validated['fecha_culminacion'] ?? $periodo->fecha_culminacion?->format('Y-m-d');

        if ($fechaInicio && $fechaFin && $fechaFin <= $fechaInicio) {
            throw ValidationException::withMessages([
                'fecha_culminacion' => 'La fecha de culminación debe ser posterior a la fecha de inicio.',
            ]);
        }

        $periodo->update([
            'nombre' => array_key_exists('nombre', $validated) ? trim($validated['nombre']) : $periodo->nombre,
            'fecha_inicio' => $fechaInicio,
            'fecha_culminacion' => $fechaFin,
            'estatus' => array_key_exists('estatus', $validated)
                ? ($this->parsearEstatus($validated['estatus']) ?? $periodo->estatus)
                : $periodo->estatus,
        ]);

        return $periodo->refresh();
    }

    public function activar(int $id): PeriodoAcademico
    {
        $periodo = PeriodoAcademico::findOrFail($id);

        DB::transaction(function () use ($periodo) {
            $periodo->update(['estatus' => true]);
        });

        return $periodo->refresh();
    }

    public function desactivar(int $id): PeriodoAcademico
    {
        $periodo = PeriodoAcademico::findOrFail($id);

        DB::transaction(function () use ($periodo) {
            $periodo->update(['estatus' => false]);
        });

        return $periodo->refresh();
    }
}
