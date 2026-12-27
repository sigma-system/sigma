<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pensum extends Model
{
    protected $table = 'pensums';

    protected $casts = [
        'id_carrera' => 'int',
        'id_semestre' => 'int',
        'id_materia' => 'int',
        'estatus' => 'bool',
    ];

    protected $fillable = [
        'id_carrera',
        'id_semestre',
        'id_materia',
        'estatus',
    ];

    public function carrera()
    {
        return $this->belongsTo(Carrera::class, 'id_carrera');
    }

    public function materia()
    {
        return $this->belongsTo(Materia::class, 'id_materia');
    }

    public function semestre()
    {
        return $this->belongsTo(Semestre::class, 'id_semestre');
    }
}
