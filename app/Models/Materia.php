<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Materia extends Model
{
    protected $table = 'materias';

    protected $casts = [
        'unidades_creditos' => 'int',
        'id_tipo_materia' => 'int',
        'estatus' => 'bool',
    ];

    protected $fillable = [
        'codigo',
        'nombre',
        'unidades_creditos',
        'id_tipo_materia',
        'estatus',
    ];

    public function scopeActivos($query)
    {
        return $query->where('estatus', true);
    }

    public function tipo_materium()
    {
        return $this->belongsTo(TipoMaterium::class, 'id_tipo_materia');
    }

    public function pensums()
    {
        return $this->hasMany(Pensum::class, 'id_materia');
    }

    public function prelaciones()
    {
        return $this->hasMany(Prelacione::class, 'id_materia_preladora');
    }

    public function profesor_seccions()
    {
        return $this->hasMany(ProfesorSeccion::class, 'id_materia');
    }
}
