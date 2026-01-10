<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Siswa;
use App\Models\Guru;
use Carbon\Carbon;

class GuruDashboardController extends Controller
{
    /**
     * Display dashboard untuk guru
     * Support both WEB (return view) dan API (return JSON)
     */
    public function index(Request $request)
    {
        try {
            // Ambil user yang login
            $user = Auth::user();

            // ✅ CEK 1: Pastikan user ada
            if (!$user) {
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'User tidak terautentikasi'
                    ], 401);
                }
                return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu');
            }

            // ✅ CEK 2: Pastikan user punya role guru
            if ($user->role !== 'guru') {
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Akses ditolak. Anda bukan guru!'
                    ], 403);
                }
                return redirect()->route('login')->with('error', 'Akses ditolak!');
            }

            // ✅ CEK 3: Ambil data guru dari relasi dengan pengecekan
            $guru = $user->guru;

            if (!$guru) {
                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Data profil guru tidak ditemukan. Silakan hubungi administrator.'
                    ], 404);
                }
                return redirect()->route('login')->with('error', 'Data guru tidak ditemukan!');
            }

            // 📊 STATISTIK DASHBOARD

            // 1. Total siswa di kelas yang diajar guru ini
            $totalSiswa = Siswa::where('kelas', $guru->kelas)->count();

            // 2. Siswa hadir hari ini (placeholder)
            $siswaHadirHariIni = 0;

            // 3. Persentase kehadiran
            $persentaseKehadiran = $totalSiswa > 0 
                ? round(($siswaHadirHariIni / $totalSiswa) * 100) 
                : 0;

            // 4. Siswa yang perlu evaluasi (placeholder)
            $siswaPerluEvaluasi = 0;

            // 5. Catatan perkembangan minggu ini (placeholder)
            $catatanPerkembanganMingguIni = 0;

            // 6. Aktivitas terbaru (placeholder)
            $aktivitasTerbaru = [];

            // 7. List siswa di kelas
            $daftarSiswa = Siswa::where('kelas', $guru->kelas)
                ->orderBy('nama_lengkap', 'asc')
                ->get();

            // ✅ RETURN JSON kalau dari API (UNTUK MOBILE) - SIMPLE, SESUAI GAMBAR
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Data dashboard guru berhasil diambil',
                    'data' => [
                        'nama_lengkap' => $guru->nama_lengkap,
                        'nama_panggilan' => explode(' ', $guru->nama_lengkap)[0], // Nama depan untuk greeting
                        'kelas' => $guru->kelas,
                        'role' => 'Guru',
                        'foto_url' => $guru->foto_url ?? null,
                        'menu' => [
                            [
                                'id' => 'presensi',
                                'title' => 'Presensi',
                                'icon' => 'calendar-check',
                                'route' => '/api/guru/presensi',
                                'color' => 'green'
                            ],
                            [
                                'id' => 'profil-siswa',
                                'title' => 'Profil Siswa',
                                'icon' => 'users',
                                'route' => '/api/guru/siswa',
                                'color' => 'green'
                            ],
                            [
                                'id' => 'perkembangan',
                                'title' => 'Perkembangan',
                                'icon' => 'chart-line',
                                'route' => '/api/guru/perkembangan',
                                'color' => 'green'
                            ],
                            [
                                'id' => 'laporan-evaluasi',
                                'title' => 'Laporan Evaluasi',
                                'icon' => 'folder',
                                'route' => '/api/guru/laporan-evaluasi',
                                'color' => 'green'
                            ],
                            [
                                'id' => 'keluar',
                                'title' => 'Keluar',
                                'icon' => 'logout',
                                'route' => '/api/logout',
                                'color' => 'yellow'
                            ]
                        ]
                    ],
                    'timestamp' => now()->toDateTimeString()
                ], 200);
            }

            // ✅ RETURN VIEW kalau dari web (TETAP SAMA)
            return view('guru.dashboard', compact(
                'guru',
                'totalSiswa',
                'siswaHadirHariIni',
                'persentaseKehadiran',
                'siswaPerluEvaluasi',
                'catatanPerkembanganMingguIni',
                'aktivitasTerbaru',
                'daftarSiswa'
            ));

        } catch (\Exception $e) {
            // ✅ CATCH semua error unexpected
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terjadi kesalahan pada server',
                    'error' => $e->getMessage(),
                    'trace' => config('app.debug') ? $e->getTraceAsString() : null
                ], 500);
            }

            return redirect()->back()->with('error', 'Terjadi kesalahan: ' . $e->getMessage());
        }
    }

    /**
     * Get quick stats
     */
    public function getQuickStats(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user || $user->role !== 'guru') {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak'
                ], 403);
            }

            $guru = $user->guru;

            if (!$guru) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data guru tidak ditemukan'
                ], 404);
            }

            $totalSiswa = Siswa::where('kelas', $guru->kelas)->count();
            $siswaHadirHariIni = 0;
            $persentaseKehadiran = $totalSiswa > 0 
                ? round(($siswaHadirHariIni / $totalSiswa) * 100) 
                : 0;

            return response()->json([
                'success' => true,
                'data' => [
                    'total_siswa' => $totalSiswa,
                    'siswa_hadir' => $siswaHadirHariIni,
                    'persentase_kehadiran' => $persentaseKehadiran,
                ],
                'timestamp' => now()->toDateTimeString()
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan',
                'error' => $e->getMessage()
            ], 500);
        }
    }
} 