<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Alumno extends Model
{
    use HasFactory;

    protected $fillable = [
        'nombres',
        'apellidos',
        'grado_id',
    ];

    public function grado()
    {
        return $this->belongsTo(Grado::class);
    }

    public function entregas()
    {
        return $this->hasMany(Entrega::class);
    }

    public function libros()
    {
        return $this->belongsToMany(Libro::class, 'entregas')
                    ->withPivot('fecha_entrega', 'fecha_devolucion', 'devuelto')
                    ->withTimestamps();
    }

    public function nombreCompleto()
    {
        return "{$this->nombres} {$this->apellidos}";
    }
}
