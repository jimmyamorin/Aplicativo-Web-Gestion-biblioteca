<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Entrega extends Model
{
    use HasFactory;

    protected $fillable = [
        'alumno_id',
        'libro_id',
        'fecha_entrega',
        'fecha_devolucion',
        'devuelto',
        'estado_devolucion', // 👈 IMPORTANTE
    ];

    protected $casts = [
        'fecha_entrega' => 'datetime',
        'fecha_devolucion' => 'datetime',
        'devuelto' => 'boolean',
    ];

    public function alumno()
    {
        return $this->belongsTo(Alumno::class);
    }

    public function libro()
    {
        return $this->belongsTo(Libro::class);
    }
}
