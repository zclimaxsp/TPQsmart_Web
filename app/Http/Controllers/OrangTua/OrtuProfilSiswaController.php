<?php

namespace App\Http\Controllers\OrangTua;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Siswa;
use Carbon\Carbon;

class OrtuProfilSiswaController extends Controller
{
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

            // 🔑 SAMA dengan Dashboard, Presensi, Perkembangan
            $siswa = Siswa::where('nama_lengkap', $user->name)->first();

            if (!$siswa) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data siswa tidak ditemukan'
                ], 404);
            }

            // Format tanggal lahir
            $formattedTanggalLahir = '-';
            $umur = '-';

            if ($siswa->tanggal_lahir) {
                $tanggalLahir = Carbon::parse($siswa->tanggal_lahir);
                $formattedTanggalLahir =
                    ($siswa->tempat_lahir ? $siswa->tempat_lahir . ', ' : '') .
                    $tanggalLahir->translatedFormat('d F Y');
                $umur = $tanggalLahir->age . ' Tahun';
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'id_siswa' => $siswa->nis,
                    'nama_lengkap' => $siswa->nama_lengkap,
                    'foto' => $siswa->foto,
                    'jenis_kelamin' => $siswa->jenis_kelamin,
                    'tanggal_lahir' => $formattedTanggalLahir,
                    'umur' => $umur,
                    'nama_orang_tua' => 'Wali Murid ' . $siswa->nama_lengkap,
                    'no_handphone' => $siswa->no_hp,
                    'alamat' => $siswa->alamat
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
}
