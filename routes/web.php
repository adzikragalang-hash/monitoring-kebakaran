<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HotspotController;
use App\Http\Controllers\MonitoringSettingsController;
use App\Http\Controllers\PerhutaniUploadController;
use App\Http\Middleware\EnsureUserIsSuperAdmin;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'create'])->name('login');
    Route::post('/login', [AuthController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::post('/logout', [AuthController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function (): void {
    Route::get('/', [HotspotController::class, 'index'])->name('peta');
    Route::get('/api/hotspots', [HotspotController::class, 'data'])->name('api.hotspots');
    Route::get('/api/hotspots/snapshot', [HotspotController::class, 'snapshot'])->name('api.hotspots.snapshot');
    Route::get('/api/wilayah', [HotspotController::class, 'wilayah'])->name('api.wilayah');
    Route::get('/api/perhutani/options', [HotspotController::class, 'perhutaniOptions'])->name('api.perhutani.options');
    Route::get('/api/perhutani', [HotspotController::class, 'perhutani'])->name('api.perhutani');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/pengaturan/monitoring', [MonitoringSettingsController::class, 'edit'])
        ->middleware(EnsureUserIsSuperAdmin::class)
        ->name('monitoring.settings');
    Route::put('/pengaturan/monitoring', [MonitoringSettingsController::class, 'update'])
        ->middleware(EnsureUserIsSuperAdmin::class)
        ->name('monitoring.settings.update');
    Route::post('/perhutani/upload', [PerhutaniUploadController::class, 'store'])
        ->middleware('throttle:3,1')
        ->name('perhutani.upload.store');
    Route::delete('/perhutani', [PerhutaniUploadController::class, 'destroy'])
        ->name('perhutani.destroy');
    Route::get('/dashboard/export/{format}', [DashboardController::class, 'export'])
        ->whereIn('format', ['pdf', 'excel'])
        ->name('dashboard.export');
    Route::get('/hotspot/{hotspot}', [HotspotController::class, 'show'])->name('hotspot.show');
});
