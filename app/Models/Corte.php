<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Corte extends Model
{
    protected $table = 'cortes';

    protected $casts = [
        'id_profesor_seccion' => 'int',
        'numero_corte' => 'int',
        'porcentaje' => 'float',
        'estatus' => 'bool',
    ];

    protected $fillable = [
        'id_profesor_seccion',
        'numero_corte',
        'nombre',
        'porcentaje',
        'estatus',
    ];

    public function scopeActivos($query)
    {
        return $query->where('estatus', true);
    }

    public function profesor_seccion()
    {
        return $this->belongsTo(ProfesorSeccion::class, 'id_profesor_seccion');
    }

    public function notas()
    {
        return $this->hasMany(Nota::class, 'id_corte');
    }
}
