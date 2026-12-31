<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Nota extends Model
{
    protected $table = 'notas';

    protected $casts = [
        'id_inscripcion_materia' => 'int',
        'id_corte' => 'int',
        'valor' => 'float',
        'estatus' => 'bool',
    ];

    protected $fillable = [
        'id_inscripcion_materia',
        'id_corte',
        'valor',
        'observacion',
        'estatus',
    ];

    public function scopeActivos($query)
    {
        return $query->where('estatus', true);
    }

    public function inscripcion_materia()
    {
        return $this->belongsTo(InscripcionMateria::class, 'id_inscripcion_materia');
    }

    public function corte()
    {
        return $this->belongsTo(Corte::class, 'id_corte');
    }
}
