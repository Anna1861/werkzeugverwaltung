<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DefectReportController;
use App\Http\Controllers\DeviceController;
use App\Http\Controllers\InspectionController;
use App\Http\Controllers\LabelController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\MyDevicesController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QrController;
use App\Http\Controllers\WarehouseController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // QR-Code-Ziel: /g/{qr_token} (Gäste → Login → zurück zum Gerät)
    Route::get('g/{qrToken}', QrController::class)->whereUuid('qrToken')->name('qr.show');

    // Etiketten (vor der Resource-Route, sonst greift devices/{device})
    Route::get('devices/labels', LabelController::class)
        ->middleware('role:pruefer,admin')
        ->name('devices.labels');

    Route::resource('devices', DeviceController::class);

    // Defekte
    Route::post('devices/{device}/defects', [DefectReportController::class, 'store'])->name('defects.store');
    Route::middleware('role:pruefer,admin')->group(function () {
        Route::get('defekte', [DefectReportController::class, 'index'])->name('defects.index');
        Route::patch('defects/{defectReport}/status', [DefectReportController::class, 'updateStatus'])->name('defects.update-status');

        // Prüfungen
        Route::get('pruefungen', [InspectionController::class, 'index'])->name('inspections.index');
        Route::post('devices/{device}/inspections', [InspectionController::class, 'store'])->name('inspections.store');
    });

    // Ausleihe (Monteur)
    Route::post('devices/{device}/loans', [LoanController::class, 'store'])->name('loans.store');
    Route::get('meine-geraete', MyDevicesController::class)->name('loans.mine');
    Route::post('loans/{loan}/return-request', [LoanController::class, 'requestReturn'])->name('loans.request-return');

    // Lager
    Route::middleware('role:lager,admin')->group(function () {
        Route::get('lager', WarehouseController::class)->name('warehouse');
        Route::post('loans/{loan}/approve', [LoanController::class, 'approve'])->name('loans.approve');
        Route::post('loans/{loan}/reject', [LoanController::class, 'reject'])->name('loans.reject');
        Route::post('loans/{loan}/return', [LoanController::class, 'confirmReturn'])->name('loans.confirm-return');
    });
});

require __DIR__.'/auth.php';
