<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Siswa;
use App\Models\Guru;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    /**
     * Tampilkan dashboard admin
     */
    public function index(Request $request)
    {
        // STEP 1: Hitung statistik utama
        $stats = $this->getStatistics();
        
        // STEP 2: Ambil data chart kehadiran
        $chartData = $this->getAttendanceChartData();
        
        // ✅ TAMBAHAN INI DOANG
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'success' => true,
                'data' => [
                    'statistics' => $stats,
                    'chart' => $chartData
                ]
            ]);
        }


        return view('admin.dashboard_admin', [
            // Statistik Cards
            'totalGuru' => $stats['totalGuru'],
            'totalOrangTua' => $stats['totalWali'],
            'totalSiswa' => $stats['totalSiswa'],
            'totalNotifikasi' => $stats['totalNotifikasi'],
            
            // Data Chart
            'chartLabels' => $chartData['labels'],
            'chartDatasets' => $chartData['datasets'],
            'kelasNames' => $chartData['kelasNames'],
            
            // Additional Stats
            'percentageGuru' => $stats['percentageGuru'],
            'percentageWali' => $stats['percentageWali'],
            'percentageSiswa' => $stats['percentageSiswa'],
        ]);
    }
    
    /**
     * Hitung statistik untuk card
     */
    private function getStatistics()
    {
        // ✅ Total Guru (dari tabel gurus)
        $totalGuru = Guru::count();
        
        // ✅ Total Siswa (dari tabel siswas)
        $totalSiswa = Siswa::count();
        
        // ✅ Total Orang Tua/Wali (berdasarkan no_hp yang UNIQUE)
        // Logika: Jika 2 siswa punya no_hp sama = 1 orang tua
        $totalWali = Siswa::distinct('no_hp')->count('no_hp');
        
        // ✅ Total Notifikasi (placeholder - nanti buat tabel notifications)
        $totalNotifikasi = 0; // TODO: Notifications::count();
        
        // Hitung persentase (untuk visual progress)
        $totalUsers = $totalGuru + $totalSiswa + $totalWali;
        $percentageGuru = $totalUsers > 0 ? round(($totalGuru / $totalUsers) * 100) : 0;
        $percentageWali = $totalUsers > 0 ? round(($totalWali / $totalUsers) * 100) : 0;
        $percentageSiswa = $totalUsers > 0 ? round(($totalSiswa / $totalUsers) * 100) : 0;
        
        return [
            'totalGuru' => $totalGuru,
            'totalWali' => $totalWali,
            'totalSiswa' => $totalSiswa,
            'totalNotifikasi' => $totalNotifikasi,
            'percentageGuru' => $percentageGuru,
            'percentageWali' => $percentageWali,
            'percentageSiswa' => $percentageSiswa,
        ];
    }
    
    /**
     * Ambil data untuk chart kehadiran per kelas
     */
    private function getAttendanceChartData()
    {
        // ✅ Ambil distribusi siswa per kelas
        $siswaPerKelas = Siswa::select('kelas', DB::raw('count(*) as total'))
            ->groupBy('kelas')
            ->orderBy('kelas')
            ->get();
        
        // Jika tidak ada data siswa, return empty
        if ($siswaPerKelas->isEmpty()) {
            return [
                'labels' => ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'],
                'kelasNames' => [],
                'datasets' => [],
            ];
        }
        
        // Generate labels bulan
        $labels = ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'];
        
        // Transform data untuk Chart.js
        $datasets = [];
        $kelasNames = [];
        
        foreach ($siswaPerKelas as $kelas) {
            $kelasNames[] = 'Kelas ' . $kelas->kelas;
            
            // Generate dummy data untuk demo (nanti diganti dengan data presensi real)
            $data = [];
            for ($i = 0; $i < 12; $i++) {
                // Random antara 0 - total siswa di kelas
                $data[] = rand(0, $kelas->total);
            }
            
            $datasets[] = [
                'label' => 'Kelas ' . $kelas->kelas,
                'data' => $data
            ];
        }
        
        return [
            'labels' => $labels,
            'kelasNames' => $kelasNames,
            'datasets' => $datasets,
        ];
    }
    
    /**
     * API untuk filter chart (AJAX)
     */
    public function getChartData(Request $request)
    {
        $period = $request->input('period', '12');
        
        $labels = $this->getLabelsForPeriod($period);
        $chartData = $this->getAttendanceChartData();
        
        return response()->json([
            'success' => true,
            'labels' => $labels,
            'datasets' => $chartData['datasets'],
        ]);
    }
    
    /**
     * Helper untuk generate label chart sesuai periode
     */
    private function getLabelsForPeriod($months)
    {
        if ($months == 1) {
            return ['Week 1', 'Week 2', 'Week 3', 'Week 4'];
        } elseif ($months == 6) {
            return ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN'];
        } else {
            return ['JAN', 'FEB', 'MAR', 'APR', 'MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT', 'NOV', 'DEC'];
        }
    }

    public function getStatisticsRawSQL()
    {
        try {
            // ✅ Total Guru dengan RAW SQL
            $totalGuru = DB::select('SELECT COUNT(*) as total FROM gurus')[0]->total;
            
            // ✅ Total Siswa dengan RAW SQL
            $totalSiswa = DB::select('SELECT COUNT(*) as total FROM siswas')[0]->total;
            
            // ✅ Total Wali (no_hp unique) dengan RAW SQL
            $totalWali = DB::select('SELECT COUNT(DISTINCT no_hp) as total FROM siswas')[0]->total;
            
            // ✅ Total Notifikasi (placeholder)
            $totalNotifikasi = 0;
            
            // Hitung persentase
            $totalUsers = $totalGuru + $totalSiswa + $totalWali;
            $percentageGuru = $totalUsers > 0 ? round(($totalGuru / $totalUsers) * 100) : 0;
            $percentageWali = $totalUsers > 0 ? round(($totalWali / $totalUsers) * 100) : 0;
            $percentageSiswa = $totalUsers > 0 ? round(($totalSiswa / $totalUsers) * 100) : 0;
            
            return response()->json([
                'success' => true,
                'method' => 'Raw SQL Queries',
                'data' => [
                    'totalGuru' => $totalGuru,
                    'totalWali' => $totalWali,
                    'totalSiswa' => $totalSiswa,
                    'totalNotifikasi' => $totalNotifikasi,
                    'percentageGuru' => $percentageGuru,
                    'percentageWali' => $percentageWali,
                    'percentageSiswa' => $percentageSiswa,
                ]
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 🆕 Ambil data siswa per kelas menggunakan RAW SQL QUERIES
     */
    public function getSiswaPerKelasRawSQL()
    {
        try {
            // ✅ Query siswa per kelas dengan RAW SQL
            $siswaPerKelas = DB::select('
                SELECT kelas, COUNT(*) as total 
                FROM siswas 
                GROUP BY kelas 
                ORDER BY kelas
            ');
            
            return response()->json([
                'success' => true,
                'method' => 'Raw SQL Queries',
                'data' => $siswaPerKelas
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
    public function createNotificationRawSQL(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'user_id' => 'nullable|integer',
        ]);

        try {
            // ✅ INSERT menggunakan RAW SQL
            $result = DB::insert('
                INSERT INTO notifications (title, message, user_id, created_at, updated_at) 
                VALUES (?, ?, ?, ?, ?)
            ', [
                $validated['title'],
                $validated['message'],
                $validated['user_id'] ?? null,
                now(),
                now()
            ]);
            
            return response()->json([
                'success' => true,
                'method' => 'Raw SQL Queries - INSERT',
                'message' => 'Notifikasi berhasil ditambahkan dengan Raw SQL!',
                'affected_rows' => $result
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * 🆕 BONUS: Perbandingan 3 metode sekaligus
     * Untuk testing dan pembelajaran
     */
    public function compareMethodsExample()
    {
        // 1️⃣ RAW SQL QUERIES
        $rawSQLResult = DB::select('SELECT COUNT(*) as total FROM gurus')[0]->total;
        
        // 2️⃣ QUERY BUILDER
        $queryBuilderResult = DB::table('gurus')->count();
        
        // 3️⃣ ELOQUENT ORM
        $eloquentResult = Guru::count();
        
        return response()->json([
            'success' => true,
            'comparison' => [
                'raw_sql' => [
                    'method' => 'DB::select()',
                    'result' => $rawSQLResult,
                    'code' => "DB::select('SELECT COUNT(*) as total FROM gurus')[0]->total"
                ],
                'query_builder' => [
                    'method' => 'DB::table()->count()',
                    'result' => $queryBuilderResult,
                    'code' => "DB::table('gurus')->count()"
                ],
                'eloquent_orm' => [
                    'method' => 'Model::count()',
                    'result' => $eloquentResult,
                    'code' => "Guru::count()"
                ]
            ],
            'note' => 'Semua method menghasilkan hasil yang sama, tinggal pilih sesuai kebutuhan!'
        ]);
    }
}