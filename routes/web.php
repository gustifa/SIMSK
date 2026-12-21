<?php

use App\Http\Controllers\StudentAuthController;
use App\Http\Controllers\StudentPortalController;
use App\Http\Controllers\KioskAttendanceController;
use App\Http\Controllers\StudentCardPdfController;
use Illuminate\Support\Facades\Route;

// Arahkan halaman utama langsung ke Portal atau Login Siswa
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('portal.dashboard')
        : redirect()->route('login');
});

// Halaman Login & Proses Autentikasi Siswa
Route::middleware('guest')->group(function () {
    Route::get('/login', [StudentAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [StudentAuthController::class, 'login'])->name('login.post');
});

Route::post('/logout', [StudentAuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// Portal Siswa Mobile (Inertia.js + React)
Route::middleware(['auth', 'role:siswa'])
    ->prefix('portal')
    ->name('portal.')
    ->group(function () {
        Route::get('/', [StudentPortalController::class, 'dashboard'])->name('dashboard');
        Route::post('/attendance', [StudentPortalController::class, 'storeAttendance'])->name('attendance.store');
        Route::post('/pkl-journal', [StudentPortalController::class, 'storePklJournal'])->name('pkl.store');
        Route::get('/cbt/{exam}', [StudentPortalController::class, 'showExam'])->name('cbt.show');
        Route::post('/cbt/{session}/autosave', [StudentPortalController::class, 'autoSaveExam'])->name('cbt.autosave');
        Route::post('/cbt/{session}/finish', [StudentPortalController::class, 'finishExam'])->name('cbt.finish');
    });

Route::middleware(['auth', 'role:admin|piket'])->prefix('kiosk')->group(function () {
    Route::get('/', [KioskAttendanceController::class, 'index'])->name('kiosk.index');
    Route::post('/scan', [KioskAttendanceController::class, 'scan'])->name('kiosk.scan');
});

Route::middleware(['auth'])
    ->prefix('admin/students/cards')
    ->name('admin.students.cards.')
    ->group(function () {
        Route::get('/pdf', [StudentCardPdfController::class, 'download'])->name('pdf');
    });