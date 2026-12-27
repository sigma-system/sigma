<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TipoMaterium extends Model
{
    protected $table = 'tipo_materia';

    protected $casts = [
        'estatus' => 'bool',
    ];

    protected $fillable = [
        'nombre',
        'estatus',
    ];

    public function materias()
    {
        return $this->hasMany(Materia::class, 'id_tipo_materia');
    }
}
