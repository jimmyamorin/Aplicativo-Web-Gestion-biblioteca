<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Grado extends Model
{
    use HasFactory;

    protected $fillable = ['grado', 'seccion'];

    public function alumnos()
    {
        return $this->hasMany(Alumno::class);
    }

    public function libros()
    {
        return $this->hasMany(Libro::class);
    }
}