<?php

use App\Http\Controllers\PwaController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::get('manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('sw.js', [PwaController::class, 'serviceWorker'])->name('pwa.sw');
Route::get('offline', [PwaController::class, 'offline'])->name('pwa.offline');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
    Route::view('disputed-items', 'disputed-items')->name('disputed-items');
    Route::view('action-plan', 'action-plan')->name('action-plan');
    Route::view('documents', 'documents')->name('documents');
});

require __DIR__.'/settings.php';
