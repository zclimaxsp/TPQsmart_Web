<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Siswa;

class AuthController extends Controller
{
    // ============================================
    // 1. LOGIN WEB (untuk Admin & Guru)
    // ============================================
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => 'required',
            'password' => 'required'
        ]);

        if (Auth::attempt($credentials)) {
            $user = Auth::user();
            
            // Redirect based on role
            if ($user->role === 'admin') {
                return redirect()->route('admin.dashboard_admin');
            } else if ($user->role === 'guru') {
                return redirect()->route('guru.dashboard');
            }
            
            return redirect('/');
        }

        return back()->withErrors([
            'username' => 'Username atau password salah.',
        ]);
    }

    // ============================================
    // 2. LOGIN API (untuk Mobile App) - PAKAI SANCTUM
    // ============================================
    public function loginApi(Request $request)
    {
        $request->validate([
            'username' => 'required',
            'password' => 'required'
        ]);

        $username = $request->username;
        $password = $request->password;

        // Cari user di tabel users
        $user = User::where('username', $username)->first();

        // Verifikasi password
        if ($user && Hash::check($password, $user->password)) {
            
            // ✅ GENERATE TOKEN SANCTUM (bukan custom token!)
            $token = $user->createToken('mobile-app')->plainTextToken;

            // JIKA ROLE-NYA SISWA, RESPONSE SEBAGAI ORTU
            if ($user->role === 'siswa') {
                $siswa = Siswa::where('nama_lengkap', $user->name)->first();
                $siswaId = $siswa ? $siswa->id : $user->id;

                return response()->json([
                    'success' => true,
                    'message' => 'Login Berhasil sebagai Orang Tua',
                    'token' => $token, // ✅ Token Sanctum
                    'data' => [
                        'user_id'    => $user->id,
                        'username'   => $user->username,
                        'nama'       => 'Orang Tua ' . $user->name,
                        'role'       => 'ortu',
                        'siswa_id'   => $siswaId,
                        'nama_siswa' => $user->name,
                    ]
                ], 200);
            }

            // JIKA ROLE-NYA ADMIN/GURU
            return response()->json([
                'success' => true,
                'message' => 'Login berhasil',
                'token' => $token, // ✅ Token Sanctum
                'data' => [
                    'user_id'  => $user->id,
                    'username' => $user->username,
                    'nama'     => $user->name,
                    'role'     => $user->role,
                ]
            ], 200);
        }

        \Log::warning('Login failed:', ['username' => $username]);

        return response()->json([
            'success' => false,
            'message' => 'Username atau password salah'
        ], 401);
    }

    // ============================================
    // 3. LOGOUT API
    // ============================================
    public function logoutApi(Request $request)
    {
        // Hapus token yang sedang dipakai
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil'
        ], 200);
    }

    // ============================================
    // 4. LOGOUT WEB
    // ============================================
    public function logout(Request $request)
    {
        Auth::logout();
        return redirect('/login');
    }
}