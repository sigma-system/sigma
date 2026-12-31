<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Semestre extends Model
{
    protected $table = 'semestres';

    protected $casts = [
        'estatus' => 'bool',
    ];

    protected $fillable = [
        'nombre',
        'estatus',
    ];

    public function scopeActivos($query)
    {
        return $query->where('estatus', true);
    }

    public function inscripciones()
    {
        return $this->hasMany(Inscripcione::class, 'id_semestre');
    }

    public function pensums()
    {
        return $this->hasMany(Pensum::class, 'id_semestre');
    }
}
