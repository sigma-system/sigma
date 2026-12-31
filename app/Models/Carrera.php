<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Carrera extends Model
{
    protected $table = 'carreras';

    protected $casts = [
        'estatus' => 'bool',
    ];

    protected $fillable = [
        'codigo',
        'nombre',
        'estatus',
    ];

    public function scopeActivos($query)
    {
        return $query->where('estatus', true);
    }

    public function inscripciones()
    {
        return $this->hasMany(Inscripcione::class, 'id_carrera');
    }

    public function pensums()
    {
        return $this->hasMany(Pensum::class, 'id_carrera');
    }

    public function prelaciones()
    {
        return $this->hasMany(Prelacione::class, 'id_carrera');
    }

    public function profesor_seccions()
    {
        return $this->hasMany(ProfesorSeccion::class, 'id_carrera');
    }
}
