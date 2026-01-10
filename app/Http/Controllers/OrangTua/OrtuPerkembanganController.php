<?php

namespace App\Http\Controllers\OrangTua;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Siswa;
use App\Models\Perkembangan;
use Carbon\Carbon;

class OrtuPerkembanganController extends Controller
{
    /**
     * Ambil data perkembangan hari ini / tanggal tertentu
     */
    public function index(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak terautentikasi'
                ], 401);
            }

            // 🔑 SAMA dengan OrtuDashboard
            $siswa = Siswa::where('nama_lengkap', $user->name)->first();

            if (!$siswa) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data siswa tidak ditemukan'
                ], 404);
            }

            $tanggal = $request->input('tanggal', now()->format('Y-m-d'));

            $perkembangan = Perkembangan::where('siswa_id', $siswa->id)
                ->where('tanggal', $tanggal)
                ->first();

            if (!$perkembangan) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data perkembangan untuk tanggal ini belum ada'
                ], 404);
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'tanggal' => Carbon::parse($perkembangan->tanggal)->translatedFormat('d F Y'),
                    'tilawati' => $perkembangan->tilawati,
                    'halaman' => $perkembangan->halaman,
                    'kemampuan' => $perkembangan->kemampuan,
                    'hafalan' => $perkembangan->hafalan,
                    'ayat' => $perkembangan->ayat,
                    'tata_krama' => $perkembangan->tata_krama,
                    'catatan' => $perkembangan->catatan,
                    'dicatat_oleh' => $perkembangan->dicatat_oleh
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Perkembangan berdasarkan rentang tanggal
     */
    public function getByDateRange(Request $request)
    {
        try {
            $user = Auth::user();

            $siswa = Siswa::where('nama_lengkap', $user->name)->first();

            if (!$siswa) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data siswa tidak ditemukan'
                ], 404);
            }

            $startDate = $request->input('start_date', now()->startOfMonth()->format('Y-m-d'));
            $endDate = $request->input('end_date', now()->endOfMonth()->format('Y-m-d'));

            $perkembangan = Perkembangan::where('siswa_id', $siswa->id)
                ->whereBetween('tanggal', [$startDate, $endDate])
                ->orderBy('tanggal', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $perkembangan
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Evaluasi / catatan guru
     */
    public function getEvaluasi(Request $request)
    {
        try {
            $user = Auth::user();

            $siswa = Siswa::where('nama_lengkap', $user->name)->first();

            if (!$siswa) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data siswa tidak ditemukan'
                ], 404);
            }

            $evaluasi = Perkembangan::where('siswa_id', $siswa->id)
                ->whereNotNull('catatan')
                ->where('catatan', '!=', '')
                ->orderBy('tanggal', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $evaluasi
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}
