<?php

namespace App\Http\Controllers;

use App\Models\Entrega;
use App\Models\Alumno;
use App\Models\Grado;
use App\Models\Libro;
use Illuminate\Http\Request;

class EntregaController extends Controller
{
    public function index(Request $request)
    {
        $grados = Grado::all();
        $gradoSeleccionado = $request->get('grado_id');

        $alumnos = $gradoSeleccionado
            ? Alumno::where('grado_id', $gradoSeleccionado)
                ->with(['grado', 'entregas.libro'])
                ->orderBy('apellidos')
                ->get()
            : Alumno::with(['grado', 'entregas.libro'])
                ->orderBy('grado_id')
                ->orderBy('apellidos')
                ->get();


            foreach ($alumnos as $alumno) {
                
                $totalLibrosGrado = Libro::where('grado_nivel', $alumno->grado->grado)->count();
                $alumno->libros_entregados = $alumno->entregas->where('devuelto', false)->count();
                $alumno->libros_totales = $totalLibrosGrado;
            }


        return view('entregas.index', compact('grados', 'gradoSeleccionado', 'alumnos'));
        
    }

    public function create($alumno_id)
    {
        $alumno = Alumno::with('grado')->findOrFail($alumno_id);
        $libros = Libro::where('grado_nivel', $alumno->grado->grado)->get();

        return view('entregas.create', compact('alumno', 'libros'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'alumno_id' => 'required|exists:alumnos,id',
            'libro_id' => 'required|array',
            'libro_id.*' => 'exists:libros,id',
        ]);

        foreach ($request->libro_id as $libroId) {
            $libro = Libro::findOrFail($libroId);

            $yaEntregado = Entrega::where('alumno_id', $request->alumno_id)
                ->where('libro_id', $libroId)
                ->where('devuelto', false)
                ->exists();

            if ($yaEntregado) {
                return back()->with('error', "El libro '{$libro->titulo}' ya fue entregado a este alumno y aún no ha sido devuelto.");
            }

            if ($libro->stock <= 0) {
                return back()->with('error', "No hay stock disponible para el libro '{$libro->titulo}'.");
            }

            Entrega::create([
                'alumno_id' => $request->alumno_id,
                'libro_id' => $libroId,
                'fecha_entrega' => now(),
                'devuelto' => false,
                'estado_devolucion' => null,
            ]);

            $libro->decrement('stock');
        }

            return redirect()
                ->route('entregas.index', ['grado_id' => $request->grado_id])
                ->with('success', "Libros entregados correctamente al alumno.");


    }

    public function detalles($alumno_id)
    {
        $alumno = Alumno::with('grado')->findOrFail($alumno_id);
        $entregas = Entrega::with('libro')
            ->where('alumno_id', $alumno_id)
            ->orderBy('fecha_entrega', 'desc')
            ->get();

        return view('entregas.detalles', compact('alumno', 'entregas'));
    }

    public function devolver(Request $request, $id)
    {
        $entrega = Entrega::with('libro')->findOrFail($id);

        if ($entrega->devuelto) {
            return back()->with('info', 'Este libro ya fue devuelto.');
        }

        $request->validate([
            'estado_devolucion' => 'required|in:Bueno,Dañado,Perdido',
        ]);

        $estado = $request->estado_devolucion;

        $entrega->update([
            'devuelto' => true,
            'fecha_devolucion' => now(),
            'estado_devolucion' => $estado,
        ]);

        // Ajuste de stock al devolver
        if ($estado === 'Bueno') {
            $entrega->libro->increment('stock');
        }
        // Dañado/Perdido => NO se repone stock

        return back()->with('success', "Libro devuelto correctamente con estado: {$estado}.");
    }

    public function edit($id)
    {
        $entrega = Entrega::with(['alumno.grado', 'libro'])->findOrFail($id);
        return view('entregas.edit', compact('entrega'));
    }

    public function update(Request $request, $id)
    {
        $entrega = Entrega::with('libro')->findOrFail($id);

        $request->validate([
            'fecha_entrega' => 'required|date',
            'devuelto' => 'nullable|boolean',
            'fecha_devolucion' => 'nullable|date',
            'estado_devolucion' => 'nullable|in:Bueno,Dañado,Perdido',
        ]);

        // Estado anterior (para calcular diferencias)
        $prevDevuelto = (bool) $entrega->devuelto;
        $prevEstado   = $entrega->estado_devolucion;

        $nuevoDevuelto = (bool) $request->boolean('devuelto');
        $nuevoEstado   = $request->estado_devolucion; // puede ser null si no devuelto

        // Reglas de stock por cambios:
        // 1) false -> true
        if (!$prevDevuelto && $nuevoDevuelto) {
            if ($nuevoEstado === 'Bueno') {
                $entrega->libro->increment('stock');
            }
        }

        // 2) true -> false (reabriste el préstamo)
        if ($prevDevuelto && !$nuevoDevuelto) {
            // si antes estaba en Bueno, se había repuesto → hay que descontar
            if ($prevEstado === 'Bueno') {
                $entrega->libro->decrement('stock');
            }
            $nuevoEstado = null; // sin devolución no hay estado_devolucion
        }

        // 3) true -> true (cambios de estado de devolución)
        if ($prevDevuelto && $nuevoDevuelto) {
            // Bueno -> Dañado/Perdido  => quitar 1 del stock
            if ($prevEstado === 'Bueno' && in_array($nuevoEstado, ['Dañado','Perdido'])) {
                $entrega->libro->decrement('stock');
            }
            // Dañado/Perdido -> Bueno  => sumar 1 al stock
            if (in_array($prevEstado, ['Dañado','Perdido']) && $nuevoEstado === 'Bueno') {
                $entrega->libro->increment('stock');
            }
        }

        // Actualizamos campos
        $datos = [
            'fecha_entrega' => $request->fecha_entrega,
            'devuelto' => $nuevoDevuelto,
            'estado_devolucion' => $nuevoDevuelto ? $nuevoEstado : null,
            'fecha_devolucion' => $nuevoDevuelto
                ? ($request->fecha_devolucion ?: now())
                : null,
        ];

        $entrega->update($datos);

        return redirect()
            ->route('entregas.detalles', $entrega->alumno_id)
            ->with('success', 'Entrega actualizada correctamente.');
    }

    public function destroy($id)
    {
        $entrega = Entrega::findOrFail($id);

        if (!$entrega->devuelto) {
            return back()->with('error', 'Solo se pueden eliminar entregas devueltas.');
        }

        $entrega->delete();

        return back()->with('success', 'Entrega eliminada correctamente.');
    }
}
