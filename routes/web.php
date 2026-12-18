<?php

use App\Http\Controllers\ClinicController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login')->name('home');

Route::middleware('auth')->group(function () {
    Route::get('dashboard', [ClinicController::class, 'dashboard'])->name('dashboard');
    Route::get('kepala-poli/laporan', [ClinicController::class, 'queueReport'])->name('kepala-poli.laporan');
    Route::get('poli/{slug}', [ClinicController::class, 'showPoli'])->name('poli.show');
    Route::post('poli/{poli}/antrian', [ClinicController::class, 'storeQueue'])->name('antrian.store');
    Route::get('antrian/{antrian}', [ClinicController::class, 'showQueue'])->name('antrian.show');
    Route::get('antrian/{antrian}/status', [ClinicController::class, 'queueStatus'])->name('antrian.status');
    Route::get('antrian/{antrian}/download', [ClinicController::class, 'downloadQueue'])->name('antrian.download');
    Route::post('antrian/{antrian}/cancel', [ClinicController::class, 'cancelQueue'])->name('antrian.cancel');

    Route::patch('antrian/{antrian}', [ClinicController::class, 'updateQueue'])->name('antrian.update');
    Route::post('admin/pasien', [ClinicController::class, 'createPatient'])->name('admin.pasien.store');
    Route::patch('admin/users/{user}/role', [ClinicController::class, 'updateUserRole'])->name('admin.users.role');
    Route::delete('admin/pasien/{user}', [ClinicController::class, 'deletePatient'])->name('admin.pasien.destroy');
    Route::post('admin/poli', [ClinicController::class, 'createPoli'])->name('admin.poli.store');
    Route::delete('admin/poli/{poli}', [ClinicController::class, 'deletePoli'])->name('admin.poli.destroy');
});

require __DIR__.'/settings.php';
