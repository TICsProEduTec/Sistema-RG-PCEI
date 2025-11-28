<?php

use App\Http\Controllers\AreaController;
use App\Http\Controllers\CursoController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GradoController;
use App\Http\Controllers\PeriodoController;
use App\Http\Controllers\PlantillaController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

//Periodos
Route::resource('periodos', PeriodoController::class)->names('periodos');
Route::get('/periodo/{periodo}/consultargrados', [PeriodoController::class, 'consultargrados'])->name('periodo.consultargrados');
Route::delete('/grados/{id}', [GradoController::class, 'destroy'])->name('grado.destroy');

//users
Route::resource('users', UserController::class)->names('users');
//importar csv
Route::get('/usuarios/csv', [UserController::class, 'formularioCsv']);
Route::post('/usuarios/importar-csv', [UserController::class, 'importarCsv'])->name('usuarios.importarCsv');
//Exportar csv
Route::get('/usuarios/exportar', [UserController::class, 'exportarCsv'])->name('usuarios.exportarCsv');

//Plantilla
Route::resource('plantillas', PlantillaController::class)->names('plantillas');
//Cursos
Route::resource('cursos', CursoController::class)->names('cursos');
Route::get('curso/{plantilla}/crearcurso', [CursoController::class, 'crearcurso'])->name('curso.crearcurso');
Route::post('curso/{plantilla}/store2', [CursoController::class, 'store2'])->name('curso.store2');
Route::delete('curso/{curso}/{plantilla}/destroy2', [CursoController::class, 'destroy2'])->name('curso.destroy2');
//grados
Route::resource('grados', GradoController::class)->names('grados');
Route::get('grado/{periodo}/creargrado', [GradoController::class, 'creargrado'])->name('grado.creargrado');
Route::post('grado/{periodo}/store2', [GradoController::class, 'store2'])->name('grado.store2');
Route::get('/grados/{grado}/consultarmatricula', [GradoController::class, 'consultarmatricula'])->name('grado.consultarmatricula');
Route::post('grado/{grado}/matricular', [GradoController::class, 'matricular'])->name('grado.matricular');
// Ruta única, misma función sirve para ambos casos
Route::post('/grados/{grado}/desmatricular', [GradoController::class, 'desmatricular'])->name('grado.desmatricular');
Route::get('/grados/{grado}/desmatricular/{user}', [GradoController::class, 'desmatricular'])->name('grado.desmatricular.individual');
Route::get('/grados/{grado}/usuarios/{user}/notas', [GradoController::class, 'consultarnotas'])->name('grado.consultarnotas');
//Consultar Notas
Route::get('/grados/{grado}/usuarios/{user}/area/{area}/detalle', 
    [GradoController::class, 'verDetalleNota'])
    ->name('grado.verDetalleNota');

// Mostrar el formulario de edición de nota
Route::get(
    '/grados/{grado}/usuarios/{user}/area/{area}/editar',
    [GradoController::class, 'editarNota']
)->name('grado.editarNota');


//areas
Route::resource('areas', AreaController::class)->names('areas');
//Generar PDF
Route::get('grados/{grado}/notas/{user}/pdf', [GradoController::class, 'generarPDF'])->name('grado.generarPDF');
Route::get('grados/{grado}/usuarios/{user}/notas.pdf', [GradoController::class, 'generarPDF'])
     ->name('grados.notaspdf');

// Listado de cursos
Route::get('dashboard/docentes', [DashboardController::class, 'index'])
     ->name('dashboard.docentes.index');

// Dashboard de un curso
Route::get('dashboard/docentes/{courseId}', [DashboardController::class, 'show'])
     ->name('dashboard.docentes.show');


//Feedback
// Agrupar bajo /dashboard para organización
Route::prefix('dashboard')->group(function () {
    
    // Lista de cursos del docente (inicio del dashboard)
    Route::get('/', [DashboardController::class, 'index'])
        ->name('dashboard.index');

    // Mostrar feedback y alertas de un curso específico
    Route::get('/{courseId}', [DashboardController::class, 'show'])
        ->name('dashboard.show');

    // Regenerar feedback por IA para un estudiante (AJAX)
    Route::post('/{courseId}/feedback/{userId}', [DashboardController::class, 'regenerateFeedback'])
        ->name('feedbacks.regenerate');

    // Guardar edición manual de feedback
    Route::put('/{courseId}/feedbacks/{userId}', [DashboardController::class, 'updateFeedback'])
        ->name('feedbacks.update');
    // Obtener la nota final de un estudiante
    Route::get('/{courseId}/nota-final/{userId}', [DashboardController::class, 'obtenerNotaFinal'])
    ->name('dashboard.notaFinal');
});

