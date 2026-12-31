<?php

namespace Database\Seeders;

use App\Models\EstadoAsistencium;
use Illuminate\Database\Seeder;

class EstadoAsistenciaSeeder extends Seeder
{
    public function run(): void
    {
        $estados = ['presente', 'ausente', 'justificado'];

        foreach ($estados as $nombre) {
            EstadoAsistencium::updateOrCreate(
                ['nombre' => $nombre],
                ['estatus' => true]
            );
        }
    }
}
