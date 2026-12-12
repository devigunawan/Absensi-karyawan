<?php

use App\Http\Controllers\App\AttendanceController;
use App\Http\Controllers\App\AuthController;
use App\Http\Controllers\App\HomeController;
use App\Http\Controllers\AttendancePhotoController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/app');

// Aplikasi karyawan (PWA)
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:10,1');
});
Route::post('/keluar', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::prefix('app')->middleware(['auth', 'employee'])->name('app.')->group(function () {
    Route::get('/', [HomeController::class, 'home'])->name('home');
    Route::get('/riwayat', [HomeController::class, 'history'])->name('history');
    Route::get('/profil', [HomeController::class, 'profile'])->name('profile');
    Route::get('/absen/{type}', [AttendanceController::class, 'show'])->whereIn('type', ['masuk', 'pulang'])->name('absen');
    Route::post('/absen/cek', [AttendanceController::class, 'check'])->middleware('throttle:30,1')->name('absen.check');
    Route::post('/absen/{type}', [AttendanceController::class, 'store'])->whereIn('type', ['masuk', 'pulang'])->middleware('throttle:10,1')->name('absen.store');
});

// Foto absen (privat) untuk web admin, lewat link bertanda tangan yang kedaluwarsa
Route::get('/foto-absen/{attendance}/{kind}', AttendancePhotoController::class)
    ->whereIn('kind', ['masuk', 'pulang'])
    ->middleware(['auth', 'signed'])
    ->name('absensi.foto');
