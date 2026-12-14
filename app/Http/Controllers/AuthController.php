<?php

namespace App\Http\Controllers;

use App\Models\AkunPengguna;
use App\Models\User;
use App\Support\RolePermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'username' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'username.required' => 'Username wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $akun = AkunPengguna::where('nama_pengguna', $credentials['username'])->first();

        if ($akun) {
            if ($akun->status_akun !== 'aktif') {
                return back()->withErrors(['username' => 'Akun pengguna ini sedang tidak aktif.'])->onlyInput('username');
            }

            if (Hash::check($credentials['password'], $akun->kata_sandi)) {
                $user = User::updateOrCreate(
                    ['username' => $akun->nama_pengguna],
                    [
                        'name' => $akun->nama_lengkap,
                        'email' => $akun->surel ?: ($akun->nama_pengguna . '@simait.local'),
                        'password' => $akun->kata_sandi,
                        'role' => RolePermissionService::toUserTableRole($akun->peran),
                    ]
                );

                Auth::login($user, $request->boolean('remember'));
                $akun->update(['terakhir_masuk' => now()]);
                $request->session()->regenerate();

                return redirect()->intended($user->defaultHomeRoute());
            }
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()->withErrors(['username' => 'Username atau password tidak sesuai.'])->onlyInput('username');
        }

        /** @var User $authUser */
        $authUser = Auth::user();
        $authUser->akunPengguna()->update(['terakhir_masuk' => now()]);

        $request->session()->regenerate();

        return redirect()->intended($authUser->defaultHomeRoute());
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar.');
    }
}
