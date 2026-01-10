<?php

namespace App\Http\Controllers\OrangTua;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Siswa;

class OrtuDashboardController extends Controller
{
    /**
     * Dashboard Orang Tua - Simple untuk Mobile
     */
    public function dashboard(Request $request)
    {
        try {
            // Ambil user yang login
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak terautentikasi'
                ], 401);
            }

            // Cari data siswa (anak)
            $siswa = null;
            
            if ($user->role === 'siswa') {
                $siswa = Siswa::where('nama_lengkap', $user->name)->first();
            }

            if (!$siswa) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data anak tidak ditemukan'
                ], 404);
            }

            // 📱 DATA HEADER
            $greeting = "Hi, " . $user->name;
            $subtitle = $siswa->kelas . " | Rinco Mecca";
            $tahunAjaran = "2025-2026"; // Bisa dari config atau database
            $fotoProfil = $user->foto_profil ?? asset('images/default-avatar.png');

            // 📱 MENU (4 Items - Sesuai Gambar)
            $menu = [
                [
                    'id' => 1,
                    'title' => 'Profil Siswa',
                    'icon' => 'person',
                    'route' => '/profil-siswa',
                    'color' => '#4A9B8E',
                    'highlighted' => false
                ],
                [
                    'id' => 2,
                    'title' => 'Presensi',
                    'icon' => 'calendar',
                    'route' => '/presensi',
                    'color' => '#4A9B8E',
                    'highlighted' => false
                ],
                [
                    'id' => 3,
                    'title' => 'Perkembangan',
                    'icon' => 'document',
                    'route' => '/perkembangan',
                    'color' => '#4A9B8E',
                    'highlighted' => false
                ],
                [
                    'id' => 4,
                    'title' => 'Keluar',
                    'icon' => 'logout',
                    'route' => '/logout',
                    'color' => '#F4C542',
                    'highlighted' => true // Yang ini dikasih highlight kuning
                ]
            ];

            // ✅ RESPONSE - SIMPLE & CLEAN
            return response()->json([
                'success' => true,
                'message' => 'Dashboard berhasil dimuat',
                'data' => [
                    'header' => [
                        'greeting' => $greeting,
                        'subtitle' => $subtitle,
                        'tahun_ajaran' => $tahunAjaran,
                        'foto_profil' => $fotoProfil,
                    ],
                    'menu' => $menu,
                ],
                'timestamp' => now()->toDateTimeString()
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}