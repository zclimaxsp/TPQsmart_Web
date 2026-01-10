<?php

namespace App\Http\Controllers\OrangTua;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Siswa;
use App\Models\Presensi;
use Carbon\Carbon;

class OrtuPresensiController extends Controller
{
    /**
     * Presensi bulanan (calendar view)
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

            // 🔑 SAMA dengan Dashboard & Perkembangan
            $siswa = Siswa::where('nama_lengkap', $user->name)->first();

            if (!$siswa) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data siswa tidak ditemukan'
                ], 404);
            }

            $month = $request->input('month', now()->month);
            $year  = $request->input('year', now()->year);

            $presensi = Presensi::where('siswa_id', $siswa->id)
                ->whereMonth('tanggal', $month)
                ->whereYear('tanggal', $year)
                ->orderBy('tanggal', 'asc')
                ->get();

            $presensiFormatted = $presensi->map(function ($item) {
                return [
                    'tanggal'    => $item->tanggal,
                    'hari'       => Carbon::parse($item->tanggal)->day,
                    'status'     => ucfirst(strtolower($item->status)),
                    'waktu'      => $item->waktu,
                    'keterangan' => $item->keterangan
                ];
            });

            return response()->json([
                'success' => true,
                'data' => [
                    'bulan' => Carbon::create($year, $month)->translatedFormat('F Y'),
                    'presensi' => $presensiFormatted
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Presensi berdasarkan rentang tanggal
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
            $endDate   = $request->input('end_date', now()->endOfMonth()->format('Y-m-d'));

            $presensi = Presensi::where('siswa_id', $siswa->id)
                ->whereBetween('tanggal', [$startDate, $endDate])
                ->orderBy('tanggal', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $presensi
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
