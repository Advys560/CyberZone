<?php

use App\Http\Controllers\Admin\RentalController as AdminRentalController;
use App\Http\Controllers\Cliente\RentalController as ClienteRentalController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

// Portada pública
Route::get('/', function () {
    $servicios = [
        [
            'titulo' => 'Alquiler de PCs Gamer y Oficina',
            'descripcion' => 'Equipos de alto rendimiento con internet de fibra óptica, ideales para gaming competitivo, trabajos universitarios o navegación.',
            'tarifa' => '$8.000 COP / hora',
            'disponibles' => 12,
            'icono' => '💻',
        ],
        [
            'titulo' => 'Zona de Consolas',
            'descripcion' => 'Alquiler por horas de PlayStation y Xbox con controles adicionales, pantallas 4K y catálogo actualizado de juegos.',
            'tarifa' => '$4.000 COP / hora',
            'disponibles' => 4,
            'icono' => '🎮',
        ],
        [
            'titulo' => 'Préstamo de Películas',
            'descripcion' => 'Catálogo físico y digital de estrenos y clásicos para llevar a casa o ver en sala privada por días.',
            'tarifa' => '$3.500 COP / día',
            'disponibles' => 45,
            'icono' => '🎬',
        ],
    ];
    

    return view('welcome', compact('servicios'));
})->name('home');

// Redirección única según rol al iniciar sesión
Route::get('/dashboard', function () {
    return Auth::user()->isAdmin()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('cliente.dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

// Rutas del Cliente
Route::middleware(['auth'])->prefix('cliente')->name('cliente.')->group(function () {
    Route::get('/dashboard', [ClienteRentalController::class, 'index'])->name('dashboard');
    Route::post('/rentals', [ClienteRentalController::class, 'store'])->name('rentals.store');
});

// Perfil de usuario (Breeze)
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Rutas del Administrador
Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminRentalController::class, 'index'])->name('dashboard');
    Route::patch('/rentals/{rental}/estado', [AdminRentalController::class, 'updateEstado'])->name('rentals.estado');
    Route::patch('/rentals/{rental}/finalizar', [AdminRentalController::class, 'finalizar'])->name('rentals.finalizar');
    Route::post('/products', [AdminRentalController::class, 'storeProduct'])->name('products.store');
});
require __DIR__.'/auth.php';