<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\IntegrationController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\SotkController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Middleware\ActiveUser;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});
Route::middleware(['auth', ActiveUser::class])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/pengguna/{user}/masuk-sebagai',[ImpersonationController::class,'start'])->whereNumber('user')->middleware('throttle:10,1')->name('impersonation.start');
    Route::post('/impersonasi/kembali',[ImpersonationController::class,'stop'])->name('impersonation.stop');
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/profil', [AuthController::class, 'profile']);
    Route::put('/profil', [AuthController::class, 'updateProfile']);
    Route::get('/organisasi', [DashboardController::class, 'organization']);
    Route::get('/organisasi/unit/{unit}/sotk/{document?}',[SotkController::class,'unit'])->whereNumber(['unit','document'])->name('units.sotk');
    Route::get('/organisasi/jenis-unit/{type}/sotk/{document?}',[SotkController::class,'type'])->whereNumber(['type','document'])->name('unit-types.sotk');
    Route::get('/organisasi/jabatan/{position}/sotk/{document?}',[SotkController::class,'position'])->whereNumber(['position','document'])->name('positions.sotk');
    Route::get('/organisasi/unit/{unit}/jabatan/{position}/sotk/{document?}',[SotkController::class,'unitPosition'])->whereNumber(['unit','position','document'])->name('units.position-sotk');
    Route::get('/audit', [DashboardController::class, 'audit']);
    Route::get('/master/{resource}', [ResourceController::class, 'index'])->name('resources.index');
    Route::post('/master/{resource}', [ResourceController::class, 'save'])->name('resources.store');
    Route::put('/master/{resource}/{id}', [ResourceController::class, 'save'])->name('resources.update');
    Route::delete('/master/{resource}/{id}', [ResourceController::class, 'delete'])->name('resources.delete');
    Route::get('/penugasan', [ResourceController::class, 'memberships']);
    Route::post('/penugasan', [ResourceController::class, 'grant']);
    Route::delete('/penugasan/{id}', [ResourceController::class, 'revoke']);
    Route::get('/integrasi', [IntegrationController::class, 'index']);
    Route::post('/integrasi/sinkronisasi', [IntegrationController::class, 'sync'])->middleware('throttle:3,10');
    Route::post('/integrasi/snapshot/{id}/sahkan', [IntegrationController::class, 'approve']);
    Route::post('/integrasi/snapshot/{id}/validasi-periode',[IntegrationController::class,'validatePeriod']);
    Route::get('/integrasi/export', [IntegrationController::class, 'export']);
    Route::get('/dokumen', [DocumentController::class, 'index']);
    Route::post('/dokumen', [DocumentController::class, 'store']);
    Route::put('/dokumen/{id}', [DocumentController::class, 'update']);
    Route::post('/dokumen/{id}/versi', [DocumentController::class, 'store']);
    Route::get('/dokumen/versi/{id}/unduh', [DocumentController::class, 'download']);
});
