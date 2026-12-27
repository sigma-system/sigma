<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Prelacione extends Model
{
    protected $table = 'prelaciones';

    protected $casts = [
        'id_carrera' => 'int',
        'id_materia_prelada' => 'int',
        'id_materia_preladora' => 'int',
        'estatus' => 'bool',
    ];

    protected $fillable = [
        'id_carrera',
        'id_materia_prelada',
        'id_materia_preladora',
        'estatus',
    ];

    public function carrera()
    {
        return $this->belongsTo(Carrera::class, 'id_carrera');
    }

    public function materiaPrelada()
    {
        return $this->belongsTo(Materia::class, 'id_materia_prelada');
    }

    public function materiaPreladora()
    {
        return $this->belongsTo(Materia::class, 'id_materia_preladora');
    }
}
