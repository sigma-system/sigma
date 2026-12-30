<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;

    protected $table = 'usuarios';

    protected $hidden = [
        'clave',
    ];

    protected $casts = [
        'fecha_nacimiento' => 'datetime',
        'estatus' => 'bool',
    ];

    protected $fillable = [
        'nombres',
        'apellidos',
        'cedula',
        'genero',
        'fecha_nacimiento',
        'estado',
        'municipio',
        'parroquia',
        'telefono',
        'correo',
        'clave',
        'estatus',
    ];

    public function getAuthPassword()
    {
        return $this->clave;
    }

    public function asistencias()
    {
        return $this->hasMany(Asistencia::class, 'id_usuario');
    }

    public function inscripciones()
    {
        return $this->hasMany(Inscripcione::class, 'id_usuario');
    }

    public function profesor_seccions()
    {
        return $this->hasMany(ProfesorSeccion::class, 'id_usuario');
    }

    public function usuario_rols()
    {
        return $this->hasMany(UsuarioRol::class, 'id_usuarios');
    }
}