<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\Grado;
use App\Models\Libro;
use App\Models\Entrega;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use App\Exports\EntregasPorGradoExport;
use Maatwebsite\Excel\Facades\Excel;
class DashboardController extends Controller
{
    public function index()
    {
        // Años/Grados disponibles (p. ej. 1..5)
        $anios = Grado::select('grado')->distinct()->orderBy('grado')->pluck('grado');

        // === 1) Alumnos por grado ===
        $alumnosPorGrado = [];
        foreach ($anios as $g) {
            $alumnosPorGrado[$g] = Alumno::whereHas('grado', fn($q) => $q->where('grado', $g))->count();
        }

        // === 2) Libros registrados vs stock ===
        $librosPorGrado = [];
        foreach ($anios as $g) {
            $libros = Libro::where('grado_nivel', $g)->get();
            $items = [];
            foreach ($libros as $libro) {
                $prestamosActivos = Entrega::where('libro_id', $libro->id)
                    ->where('devuelto', false)
                    ->count();
                $totalRegistrado = $libro->stock + $prestamosActivos;

                $items[] = [
                    'titulo'      => $libro->titulo,
                    'registrados' => $totalRegistrado,
                    'stock'       => $libro->stock,
                ];
            }
            $librosPorGrado[$g] = $items;
        }

        // === 3) Estado de préstamos por libro ===
        $prestamosPorGrado = [];
        foreach ($anios as $g) {
            $libros = Libro::where('grado_nivel', $g)->get();
            $items = [];
            foreach ($libros as $libro) {
                $prestadosActivos = Entrega::where('libro_id', $libro->id)
                    ->where('devuelto', false)
                    ->count();
                $devueltosBuenos = Entrega::where('libro_id', $libro->id)
                    ->where('devuelto', true)
                    ->where('estado_devolucion', 'Bueno')
                    ->count();
                $danadosPerdidos = Entrega::where('libro_id', $libro->id)
                    ->where('devuelto', true)
                    ->whereIn('estado_devolucion', ['Dañado', 'Perdido'])
                    ->count();

                $items[] = [
                    'titulo'   => $libro->titulo,
                    'prestados'=> $prestadosActivos,
                    'buenos'   => $devueltosBuenos,
                    'danados'  => $danadosPerdidos,
                ];
            }
            $prestamosPorGrado[$g] = $items;
        }

        return view('admin.dashboard', compact(
            'anios',
            'alumnosPorGrado',
            'librosPorGrado',
            'prestamosPorGrado'
        ));
    }

    // 🔹 Exportar PDF
    public function exportPDF()
    {
        $data = $this->getDashboardData();
        $pdf = Pdf::loadView('admin.dashboard-pdf', $data)
                  ->setPaper('a4', 'portrait');

        return $pdf->download('Reporte_Biblioteca_' . date('Ymd') . '.pdf');
    }

    // 🔹 Reutilizar datos del dashboard
    private function getDashboardData()
    {
        $anios = Grado::select('grado')->distinct()->orderBy('grado')->pluck('grado');

        $alumnosPorGrado = [];
        foreach ($anios as $g) {
            $alumnosPorGrado[$g] = Alumno::whereHas('grado', fn($q) => $q->where('grado', $g))->count();
        }

        $librosPorGrado = [];
        foreach ($anios as $g) {
            $libros = Libro::where('grado_nivel', $g)->get();
            $items = [];
            foreach ($libros as $libro) {
                $prestamosActivos = Entrega::where('libro_id', $libro->id)
                    ->where('devuelto', false)
                    ->count();
                $totalRegistrado = $libro->stock + $prestamosActivos;

                $items[] = [
                    'titulo'      => $libro->titulo,
                    'registrados' => $totalRegistrado,
                    'stock'       => $libro->stock,
                ];
            }
            $librosPorGrado[$g] = $items;
        }

        $prestamosPorGrado = [];
        foreach ($anios as $g) {
            $libros = Libro::where('grado_nivel', $g)->get();
            $items = [];
            foreach ($libros as $libro) {
                $prestadosActivos = Entrega::where('libro_id', $libro->id)
                    ->where('devuelto', false)
                    ->count();
                $devueltosBuenos = Entrega::where('libro_id', $libro->id)
                    ->where('devuelto', true)
                    ->where('estado_devolucion', 'Bueno')
                    ->count();
                $danadosPerdidos = Entrega::where('libro_id', $libro->id)
                    ->where('devuelto', true)
                    ->whereIn('estado_devolucion', ['Dañado', 'Perdido'])
                    ->count();

                $items[] = [
                    'titulo'   => $libro->titulo,
                    'prestados'=> $prestadosActivos,
                    'buenos'   => $devueltosBuenos,
                    'danados'  => $danadosPerdidos,
                ];
            }
            $prestamosPorGrado[$g] = $items;
        }

        return compact('anios', 'alumnosPorGrado', 'librosPorGrado', 'prestamosPorGrado');
    }

   // 📗 Exportar entregas por grado y sección en Excel
        public function exportExcelEntregas(Request $request)
        {
            $grado   = $request->input('grado');
            $seccion = $request->input('seccion');

            // ⚠ Validar selección de grado y sección
            if (!$grado || !$seccion) {
                return redirect()->route('dashboard')
                    ->with('info', 'Por favor selecciona un grado y una sección antes de exportar.');
            }

            // 📦 Verificar si existen entregas registradas para ese grado y sección
            $hayDatos = Entrega::whereHas('alumno.grado', function ($q) use ($grado, $seccion) {
                $q->where('grado', $grado)->where('seccion', $seccion);
            })->exists();

            if (!$hayDatos) {
                return redirect()->route('dashboard')
                    ->with('info', "No hay entregas registradas para {$grado}° {$seccion}.");
            }

            // ✅ Si hay datos, exportar Excel ordenado alfabéticamente por apellidos
            $nombre = "Entregas_{$grado}{$seccion}_" . date('Ymd') . ".xlsx";
            return Excel::download(new EntregasPorGradoExport($grado, $seccion, true), $nombre);
        }
}
