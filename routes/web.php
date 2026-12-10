<?php

use App\Http\Controllers\ChatController;
use App\Http\Controllers\MitigationController;
use App\Http\Controllers\PwaController;
use App\Http\Controllers\WindStatusController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'dashboard')->name('home');
Route::view('dashboard', 'dashboard')->name('dashboard');
Route::get('gunung-api', [MitigationController::class, 'gunungApi'])->name('gunung-api');
Route::get('gerakan-tanah', [MitigationController::class, 'gerakanTanah'])->name('gerakan-tanah');
Route::get('gempa-bumi-tsunami', [MitigationController::class, 'gempaBumiTsunami'])->name('gempa-bumi-tsunami');
Route::view('edukasi', 'edukasi')->name('edukasi');

Route::get('manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('sw.js', [PwaController::class, 'serviceWorker'])->name('pwa.sw');
Route::get('offline', [PwaController::class, 'offline'])->name('pwa.offline');

Route::prefix('api/weather')->group(function () {
    Route::get('wind', [WindStatusController::class, 'show'])->name('api.weather.wind');
    Route::get('locations', [WindStatusController::class, 'search'])->name('api.weather.locations');
});

Route::get('api/mitigation/nearby', [MitigationController::class, 'nearby'])->name('api.mitigation.nearby');
Route::get('api/mitigation/volcano/{code}', [MitigationController::class, 'volcanoDetail'])->name('api.mitigation.volcano.detail');
Route::post('api/chat', ChatController::class)->middleware('throttle:30,1')->name('api.chat');

require __DIR__.'/settings.php';
