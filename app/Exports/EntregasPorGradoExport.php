<?php

namespace App\Exports;

use App\Models\Entrega;
use Illuminate\Contracts\View\View;
use Maatwebsite\Excel\Concerns\FromView;

class EntregasPorGradoExport implements FromView
{
    protected $grado;
    protected $seccion;
    protected $ordenar;

    public function __construct($grado, $seccion, $ordenar = false)
    {
        $this->grado = $grado;
        $this->seccion = $seccion;
        $this->ordenar = $ordenar;
    }

    public function view(): View
    {
        $entregas = Entrega::with(['alumno.grado', 'libro'])
            ->whereHas('alumno.grado', function ($q) {
                $q->where('grado', $this->grado)
                  ->where('seccion', $this->seccion);
            })
            ->get()
            ->groupBy('alumno_id')
            ->map(function ($registros) {
                $alumno = $registros->first()->alumno;
                return [
                    'nombre' => $alumno->apellidos . ', ' . $alumno->nombres,
                    'grado' => $alumno->grado->grado,
                    'seccion' => strtoupper($alumno->grado->seccion),
                    'libros' => $registros->pluck('libro.titulo')->implode(', '),
                    'fecha_entrega' => $registros->pluck('fecha_entrega')->implode(', '),
                ];
            });

        if ($this->ordenar) {
            $entregas = $entregas->sortBy('nombre');
        }

        return view('exports.entregas_por_grado', [
            'entregas' => $entregas,
            'grado' => $this->grado,
            'seccion' => $this->seccion,
        ]);
    }
}