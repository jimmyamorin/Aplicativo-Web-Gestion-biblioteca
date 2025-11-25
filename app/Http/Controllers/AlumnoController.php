<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\Grado;
use Illuminate\Http\Request;
use App\Imports\AlumnosImport;
use Maatwebsite\Excel\Facades\Excel;

class AlumnoController extends Controller
{
    // ✅ Vista principal: Tarjetas por grado/sección
    public function index()
    {
        $grados = Grado::orderBy('grado')
                        ->orderBy('seccion')
                        ->get();

        return view('alumnos.index', compact('grados'));
    }

    // ✅ Ver alumnos por grado
    public function porGrado($grado, $seccion, \Illuminate\Http\Request $request)
    {
        $gradoData = Grado::where('grado', $grado)
            ->where('seccion', $seccion)
            ->firstOrFail();

        // ✅ tomar el orden desde la query (?orden=asc|desc), por defecto asc
        $orden = $request->get('orden', 'asc');

        $alumnos = Alumno::where('grado_id', $gradoData->id)
            ->orderBy('apellidos', $orden)
            ->get();

        // ✅ ahora sí enviamos $orden a la vista
        return view('alumnos.lista_por_grado', compact('gradoData', 'alumnos', 'orden'));
    }



    public function create()
    {
        $grados = Grado::orderBy('grado')->orderBy('seccion')->get();
        return view('alumnos.create', compact('grados'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'nombres' => 'required',
            'apellidos' => 'required',
            'grado_id' => 'required'
        ]);

        Alumno::create($request->all());
        return redirect()->route('alumnos.index')
            ->with('success', 'Alumno creado correctamente.');
    }

    public function edit(Alumno $alumno)
    {
        $grados = Grado::orderBy('grado')->orderBy('seccion')->get();
        return view('alumnos.edit', compact('alumno', 'grados'));
    }

    public function update(Request $request, Alumno $alumno)
    {
        $alumno->update($request->all());

        $grado = $alumno->grado->grado;
        $seccion = $alumno->grado->seccion;

        return redirect()
            ->route('alumnos.porgrado', ['grado' => $grado, 'seccion' => $seccion])
            ->with('success', 'Alumno actualizado correctamente.');
    }


    public function destroy(Request $request, Alumno $alumno)
    {
        $grado   = $request->input('grado');   // llega desde la vista
        $seccion = $request->input('seccion'); // llega desde la vista

        $alumno->delete();

        if ($grado && $seccion) {
            return redirect()
                ->route('alumnos.porgrado', ['grado' => $grado, 'seccion' => $seccion])
                ->with('success', 'Alumno eliminado correctamente.');
        }

        return redirect()->route('alumnos.index')->with('success', '🗑 Alumno eliminado.');
    }


    // ✅ ELIMINAR VARIOS alumnos a la vez
   public function eliminarSeleccionados(Request $request)
    {
        $ids     = $request->input('ids', []);
        $grado   = $request->input('grado');
        $seccion = $request->input('seccion');

        if (empty($ids)) {
            return back()->with('info', '⚠ Selecciona al menos un alumno para eliminar.');
        }

        Alumno::whereIn('id', $ids)->delete();

        return redirect()
            ->route('alumnos.porgrado', ['grado' => $grado, 'seccion' => $seccion])
            ->with('success', 'Alumnos eliminados correctamente.');
    }


    // ✅ Importación desde Excel
    public function importar(Request $request)
    {
        $request->validate([
            'archivo_excel' => 'required|file|mimes:xlsx,xls'
        ]);

        try {
            Excel::import(new AlumnosImport, $request->file('archivo_excel'));
            return back()->with('success', '✅ Alumnos importados correctamente.');
        } catch (\Exception $e) {
            return back()->with('error', '❌ Error al importar: ' . $e->getMessage());
        }
    }
}
