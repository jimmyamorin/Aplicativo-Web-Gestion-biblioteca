<?php

namespace App\Imports;

use App\Models\Alumno;
use App\Models\Grado;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class AlumnosImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        // Buscamos el grado según el nombre y la sección
        $grado = Grado::where('grado', $row['grado'])
                      ->where('seccion', strtoupper($row['seccion']))
                      ->first();

        if (!$grado) {
            return null; // Si no hay grado, se ignora esa fila
        }

        return new Alumno([
            'nombres' => $row['nombres'],
            'apellidos' => $row['apellidos'],
            'grado_id' => $grado->id,
        ]);
    }
}
