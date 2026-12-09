<?php

use App\Http\Controllers\AdminRegisterController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\WindStatusController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'dashboard')->name('home');
Route::view('dashboard', 'dashboard')->name('dashboard');
Route::view('disputed-items', 'disputed-items')->name('disputed-items');
Route::view('action-plan', 'action-plan')->name('action-plan');
Route::view('documents', 'documents')->name('documents');

Route::get('manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('sw.js', [PwaController::class, 'serviceWorker'])->name('pwa.sw');
Route::get('offline', [PwaController::class, 'offline'])->name('pwa.offline');

Route::prefix('api/weather')->group(function () {
    Route::get('wind', [WindStatusController::class, 'show'])->name('api.weather.wind');
    Route::get('locations', [WindStatusController::class, 'search'])->name('api.weather.locations');
});

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('register', [AdminRegisterController::class, 'create'])->name('register');
    Route::post('register', [AdminRegisterController::class, 'store'])->name('register.store');
});

require __DIR__.'/settings.php';
