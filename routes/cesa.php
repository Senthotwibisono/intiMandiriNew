<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\cesa\FrontController;
use App\Http\Controllers\cesa\BackController;
use App\Http\Controllers\cesa\MonitoringController;
use App\Http\Controllers\CFS\MonitoringCfsController;

Route::prefix('/cesa/dokumen')->name('cesa.dokumen.')->controller(BackController::class)->group(function(){
    Route::post('/plp', 'plpOnDemand')->name('plp');
    Route::post('/sppb', 'sppbOnDemand')->name('sppb');
    Route::post('/bc23', 'bc23OnDemand')->name('bc23');
    Route::post('/pabean', 'pabeanOnDemand')->name('pabean');
    Route::post('/manual', 'manualOnDemand')->name('manual');
    Route::post('/spjm', 'spjmOnDemand')->name('spjm');
});

// Monitoring Coari / Codeco ke CESA
Route::middleware(['auth', 'role:admin|adminLCL|adminFCL|tpsLCL|tpsFCL'])
    ->prefix('/cesa/monitoring')->name('cesa.monitoring.')->controller(MonitoringController::class)->group(function(){
    Route::get('/', 'index')->name('index');
    Route::get('/stats', 'stats')->name('stats');
    Route::get('/data', 'data')->name('data');
    Route::get('/gagal', 'gagal')->name('gagal');
    Route::post('/kirim', 'kirim')->name('kirim');
});

// Monitoring pengiriman ke Pelindo CFS Center
Route::middleware(['auth', 'role:admin|adminLCL|tpsLCL'])
    ->prefix('/cfs/monitoring')->name('cfs.monitoring.')->controller(MonitoringCfsController::class)->group(function(){
    Route::get('/', 'index')->name('index');
    Route::get('/stats', 'stats')->name('stats');
    Route::get('/data', 'data')->name('data');
    Route::get('/gagal', 'gagal')->name('gagal');
    Route::post('/kirim', 'kirim')->name('kirim');
});
