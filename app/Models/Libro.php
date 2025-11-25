<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Libro extends Model
{
    use HasFactory;

    protected $fillable = [
        'titulo',
        'autor',
        'editorial',
        'grado_nivel',
        'stock',
        'imagen',
        'estado',
    ];

    // Un libro puede tener muchas entregas
    public function entregas()
    {
        return $this->hasMany(Entrega::class);
    }

    // Un libro puede estar asociado a varios alumnos a través de entregas
    public function alumnos()
    {
        return $this->belongsToMany(Alumno::class, 'entregas')
                    ->withPivot('fecha_entrega', 'fecha_devolucion', 'devuelto')
                    ->withTimestamps();
    }

     public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

}
