<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

// Controller Guru
use App\Http\Controllers\Guru\GuruDashboardController;
use App\Http\Controllers\Guru\GuruProfilSiswaController;
use App\Http\Controllers\Guru\GuruPresensiController;
use App\Http\Controllers\Guru\GuruPerkembanganController;

// Controller Admin
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\DataPenggunaController;
use App\Http\Controllers\Admin\GuruController;
use App\Http\Controllers\Admin\SiswaController;
use App\Http\Controllers\Admin\PresensiController;
use App\Http\Controllers\Admin\LaporanEvaluasiController;

// Controller Ortu
use App\Http\Controllers\OrangTua\OrtuDashboardController;
use App\Http\Controllers\OrangTua\OrtuPresensiController;
use App\Http\Controllers\OrangTua\OrtuPerkembanganController;
use App\Http\Controllers\OrangTua\OrtuProfilSiswaController;

/*
|--------------------------------------------------------------------------
| API Routes - TPQSmart Mobile App
|--------------------------------------------------------------------------
*/

// ==========================================
// 1. PUBLIC ROUTES
// ==========================================
Route::get('/', function () {
    return response()->json([
        'success' => true,
        'message' => 'TPQSmart API v1.0',
        'timestamp' => now()->toDateTimeString()
    ]);
});

// Login API
Route::post('/login', [AuthController::class, 'loginApi']);

// Logout
Route::post('/logout', [AuthController::class, 'logoutApi'])->middleware('auth:sanctum');

// Check Auth User
Route::get('/me', function (Request $request) {
    return response()->json([
        'success' => true,
        'user' => $request->user()
    ]);
})->middleware('auth:sanctum');

// ==========================================
// 2. ADMIN ROUTES
// ==========================================
Route::prefix('admin')->middleware('auth:sanctum')->name('api.admin.')->group(function () {
    
    // Dashboard Admin
    Route::get('/dashboard', [AdminDashboardController::class, 'index']);
    
    // Data Pengguna
    Route::get('/data-pengguna', [DataPenggunaController::class, 'index']);
    
    // GURU
    Route::get('/guru', [GuruController::class, 'index']);
    Route::get('/guru/{id}', [GuruController::class, 'show']);
    Route::post('/guru/store', [GuruController::class, 'store']);
    Route::put('/guru/update/{id}', [GuruController::class, 'update']);
    
    // SISWA
    Route::get('/siswa', [SiswaController::class, 'index']);
    Route::get('/siswa/{id}', [SiswaController::class, 'show']);
    Route::post('/siswa/store', [SiswaController::class, 'store']);
    Route::put('/siswa/update/{id}', [SiswaController::class, 'update']);
    
    // Data Presensi
    Route::get('/data-presensi', [PresensiController::class, 'index']);
    
    // Laporan Evaluasi
    Route::get('/laporan-evaluasi', [LaporanEvaluasiController::class, 'index']);
    Route::get('/laporan-evaluasi/detail', [LaporanEvaluasiController::class, 'getDetail']);
    Route::get('/laporan-evaluasi/by-class', [LaporanEvaluasiController::class, 'getByClassAndDate']);
});

// ==========================================
// 3. ORANG TUA ROUTES
// ==========================================
Route::prefix('ortu')->middleware('auth:sanctum')->name('api.ortu.')->group(function () {
    
    // Dashboard
    Route::get('/dashboard', [OrtuDashboardController::class, 'dashboard']);
    
    // Profil Anak
    Route::get('/profil-anak', [OrtuProfilSiswaController::class, 'index']);
    
    // Presensi Anak
    Route::get('/presensi', [OrtuPresensiController::class, 'index']);
    Route::get('/presensi/by-date', [OrtuPresensiController::class, 'getByDateRange']);
    
    // Perkembangan Anak
    Route::get('/perkembangan', [OrtuPerkembanganController::class, 'index']);
    Route::get('/perkembangan/by-date', [OrtuPerkembanganController::class, 'getByDateRange']);

});

// ==========================================
// 4. GURU ROUTES
// ==========================================
Route::prefix('guru')->middleware('auth:sanctum')->name('api.guru.')->group(function () {
    
    // Dashboard
    Route::get('/dashboard', [GuruDashboardController::class, 'index']);
    
    // Profil Siswa
    Route::get('/profil-siswa', [GuruProfilSiswaController::class, 'index']);
    Route::get('/profil-siswa/detail/{nis}', [GuruProfilSiswaController::class, 'getDetail']);
    Route::get('/profil-siswa/search', [GuruProfilSiswaController::class, 'search']);
    
    // Presensi
    Route::get('/presensi', [GuruPresensiController::class, 'index']);
    Route::post('/presensi/store', [GuruPresensiController::class, 'store']);
    Route::post('/presensi/update-single', [GuruPresensiController::class, 'updateSingle']);
    Route::get('/presensi/by-date', [GuruPresensiController::class, 'getByDate']);
    
    // Perkembangan
    Route::get('/perkembangan', [GuruPerkembanganController::class, 'index']);
    Route::post('/perkembangan/store', [GuruPerkembanganController::class, 'store']);
    Route::get('/perkembangan/by-date', [GuruPerkembanganController::class, 'getByDate']);
    Route::get('/perkembangan/detail', [GuruPerkembanganController::class, 'getDetail']);
});