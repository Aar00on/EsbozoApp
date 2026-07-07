<?php

use App\Http\Controllers\ProfileController;
use App\Livewire\Dashboard;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
})->name('landing');

Route::get('/dashboard', Dashboard::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Rutas placeholder de los módulos del sidebar — el CRUD real de cada
    // uno llega en fases posteriores (Fase 4: Clientes/Proyectos, Fase 5:
    // Facturas, Fase 6: Reportes/Usuarios). Existen desde ya para que el
    // sidebar compartido pueda generar sus enlaces sin romper.
    Route::get('/clientes', function () {
        return view('modulos.proximamente', [
            'title' => 'Clientes',
            'subtitle' => 'Gestión de clientes de la agencia.',
        ]);
    })->name('clientes.index');

    Route::get('/proyectos', function () {
        return view('modulos.proximamente', [
            'title' => 'Proyectos',
            'subtitle' => 'Seguimiento de proyectos y entregables.',
        ]);
    })->name('proyectos.index');

    Route::get('/facturas', function () {
        return view('modulos.proximamente', [
            'title' => 'Facturas',
            'subtitle' => 'Facturación y cobranza.',
        ]);
    })->name('facturas.index');

    Route::get('/reportes', function () {
        return view('modulos.proximamente', [
            'title' => 'Reportes',
            'subtitle' => 'Reportes y métricas del negocio.',
        ]);
    })->name('reportes.index');

    Route::get('/usuarios', function () {
        return view('modulos.proximamente', [
            'title' => 'Usuarios',
            'subtitle' => 'Cuentas del equipo de Esbozo.',
        ]);
    })->middleware('admin')->name('usuarios.index');
});

// Páginas de footer estáticas (borrador para revisión de Will — ver
// resources/views/legal/pagina.blade.php).
Route::view('/derechos', 'legal.pagina', [
    'title' => 'Derechos de autor',
    'paragrafos' => [
        'Todo el contenido, diseño, marca y código de Esbozo App es propiedad de Esbozo y sus respectivos titulares.',
        'Queda prohibida la reproducción total o parcial de este material sin autorización previa por escrito.',
    ],
])->name('legal.derechos');

Route::view('/privacidad', 'legal.pagina', [
    'title' => 'Política de privacidad',
    'paragrafos' => [
        'Esbozo recopila únicamente la información necesaria para operar el servicio y gestionar la relación con sus clientes.',
        'Los datos personales no se comparten con terceros salvo obligación legal.',
    ],
])->name('legal.privacidad');

Route::view('/terminos', 'legal.pagina', [
    'title' => 'Términos de servicio',
    'paragrafos' => [
        'El uso de Esbozo App implica la aceptación de estos términos.',
        'Esbozo se reserva el derecho de modificar el servicio y estos términos en cualquier momento.',
    ],
])->name('legal.terminos');

Route::view('/cookies', 'legal.pagina', [
    'title' => 'Política de cookies',
    'paragrafos' => [
        'Esbozo App utiliza cookies estrictamente necesarias para el funcionamiento de la sesión y la seguridad.',
        'No se utilizan cookies de terceros con fines publicitarios.',
    ],
])->name('legal.cookies');

require __DIR__.'/auth.php';
