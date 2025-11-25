<?php

namespace App\Http\Controllers;

use App\Models\Libro;
use App\Models\Categoria;
use App\Models\Grado;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LibroController extends Controller
{
    // ✅ Vista principal: Tarjetas por año + botón Añadir Libro
    public function index()
    {
        $anios = Grado::select('grado')
                ->distinct()
                ->orderBy('grado')
                ->get();

        return view('libros.index', compact('anios'));
    }

    // ✅ Libros por año
    public function porAnio($anio)
    {
        $libros = Libro::where('grado_nivel', $anio)->get();

        return view('libros.lista_por_anio', compact('anio', 'libros'));
    }

    // ✅ Formulario de crear libro (desde index)
    public function create()
    {
        $categorias = Categoria::orderBy('nombre')->get();
        $anios = Grado::select('grado')->distinct()->orderBy('grado')->get();

        return view('libros.create', compact('categorias', 'anios'));
    }

    // ✅ Guardar libro
    public function store(Request $request)
    {
        $request->validate([
            'titulo'       => 'required|string|max:255',
            'autor'        => 'nullable|string|max:255',
            'editorial'    => 'nullable|string|max:255',
            'grado_nivel'  => 'required|string|max:255',
            'categoria_id' => 'nullable|exists:categorias,id',
            'stock'        => 'required|integer|min:0',
            'estado'       => 'required|in:Bueno,Dañado,Perdido',
            'imagen'       => 'nullable|image|max:2048',
        ]);

        $data = $request->all();

        if ($request->hasFile('imagen')) {
            $data['imagen'] = $request->file('imagen')->store('libros', 'public');
        }

        Libro::create($data);

        // ✅ REDIRIGIR AL AÑO DEL LIBRO RECIÉN CREADO
       return redirect()
            ->route('libros.index')
            ->with('success', 'Libro registrado correctamente');



    }

    // ✅ Editar libro
    public function edit($id)
    {
        $libro = Libro::findOrFail($id);
        $categorias = Categoria::orderBy('nombre')->get();
        $anios = Grado::select('grado')->distinct()->orderBy('grado')->get();

        return view('libros.edit', compact('libro', 'categorias', 'anios'));
    }

    // ✅ Actualizar libro
    public function update(Request $request, $id)
{
    $libro = Libro::findOrFail($id);

    // Validación
    $request->validate([
        'titulo'       => 'required|string|max:255',
        'autor'        => 'nullable|string|max:255',
        'editorial'    => 'nullable|string|max:255',
        'grado_nivel'  => 'required|string|max:255',
        'categoria_id' => 'nullable|exists:categorias,id',
        'stock'        => 'required|integer|min:0',
        'estado'       => 'required|in:Bueno,Dañado,Perdido',
        'imagen'       => 'nullable|image|max:2048',
    ]);

    $data = $request->all();

    // Imagen
    if ($request->hasFile('imagen')) {
        if ($libro->imagen && Storage::disk('public')->exists($libro->imagen)) {
            Storage::disk('public')->delete($libro->imagen);
        }
        $data['imagen'] = $request->file('imagen')->store('libros', 'public');
    }

    $libro->update($data);

    // ✅ Mantenerse en el año correspondiente
        if ($request->has('anio')) {
        return redirect()
            ->route('libros.porAnio', $request->anio)
            ->with('success', 'Libro actualizado correctamente.');
    }


    return redirect()->route('libros.index')
        ->with('success', 'Libro actualizado correctamente.');
}

    // ✅ Eliminar libro
            public function destroy(Request $request, $id)
                {
                    $libro = Libro::findOrFail($id);

                    if ($libro->imagen && Storage::disk('public')->exists($libro->imagen)) {
                        Storage::disk('public')->delete($libro->imagen);
                    }

                    $anio = $request->anio;

                    $libro->delete();

                    return redirect()
                        ->route('libros.porAnio', $anio)
                        ->with('success', 'Libro eliminado correctamente.');
                }



}
