<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\GradoController;
use App\Http\Controllers\AlumnoController;
use App\Http\Controllers\LibroController;
use App\Http\Controllers\EntregaController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\UsuarioController;

/*
|--------------------------------------------------------------------------
| 🏠 Página principal
|--------------------------------------------------------------------------
| Redirige al login
*/
Route::get('/', fn() => redirect()->route('login'));

/*
|--------------------------------------------------------------------------
| 🟢 Panel principal (vista general)
|--------------------------------------------------------------------------
*/
Route::get('/admin', fn() => view('admin.panel'))
    ->middleware(['auth', 'verified'])
    ->name('admin.panel');

/*
|--------------------------------------------------------------------------
| 🔒 RUTAS PROTEGIDAS POR LOGIN
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'verified'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | 👩‍💼 SECRETARIA
    |--------------------------------------------------------------------------
    | Gestiona alumnos, grados, usuarios y dashboard
    */
    Route::middleware('role:secretaria')->group(function () {

        // 📊 DASHBOARD
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/export/pdf', [DashboardController::class, 'exportPDF'])->name('dashboard.export.pdf');



        // 📤 Exportar entregas por grado y sección (Excel)
        Route::get('/dashboard/export/excel/entregas', [DashboardController::class, 'exportExcelEntregas'])
            ->middleware(['auth', 'verified'])
            ->name('dashboard.export.entregas');



        // 🏫 GRADOS
        Route::resource('grados', GradoController::class);

        // 👩‍🎓 ALUMNOS
        Route::resource('alumnos', AlumnoController::class);
        Route::post('/alumnos/importar', [AlumnoController::class, 'importar'])->name('alumnos.importar');
        Route::get('/alumnos/grado/{grado}/{seccion}', [AlumnoController::class, 'porGrado'])->name('alumnos.porgrado');
        Route::post('/alumnos/eliminar-seleccionados', [AlumnoController::class, 'eliminarSeleccionados'])
            ->name('alumnos.eliminarSeleccionados');

        // 👤 USUARIOS
        Route::resource('usuarios', UsuarioController::class);
    });

    /*
    |--------------------------------------------------------------------------
    | 📚 ENCARGADO (Bibliotecario)
    |--------------------------------------------------------------------------
    | Gestiona libros, entregas y categorías
    */
    Route::middleware('role:encargado')->group(function () {

        // 📘 LIBROS
        Route::resource('libros', LibroController::class);
        Route::get('/libros/grado/{grado}', [LibroController::class, 'porGrado'])->name('libros.porgrado');
        Route::get('/libros/anio/{anio}', [LibroController::class, 'porAnio'])->name('libros.porAnio');
        Route::resource('categorias', CategoriaController::class);

        // 📦 ENTREGAS
        Route::get('entregas', [EntregaController::class, 'index'])->name('entregas.index');
        Route::get('entregas/create/{alumno_id}', [EntregaController::class, 'create'])->name('entregas.create');
        Route::post('entregas', [EntregaController::class, 'store'])->name('entregas.store');
        Route::post('entregas/{id}/devolver', [EntregaController::class, 'devolver'])->name('entregas.devolver');
        Route::get('entregas/detalles/{alumno_id}', [EntregaController::class, 'detalles'])->name('entregas.detalles');
        Route::get('entregas/{id}/edit', [EntregaController::class, 'edit'])->name('entregas.edit');
        Route::put('entregas/{id}', [EntregaController::class, 'update'])->name('entregas.update');
        Route::delete('entregas/{id}', [EntregaController::class, 'destroy'])->name('entregas.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | 👤 PERFIL DEL USUARIO (todos los roles)
    |--------------------------------------------------------------------------
    */
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| 🔐 Autenticación (Login / Registro)
|--------------------------------------------------------------------------
*/
require __DIR__.'/auth.php';