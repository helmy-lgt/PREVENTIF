<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class CheckRolePermission
{
    /**
     * Memastikan pengguna yang terautentikasi aktif dan memiliki minimal salah satu izin yang disyaratkan.
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $akun = $user->resolveLinkedAkun();
        if ($akun && $akun->status_akun !== 'aktif' && ! $user->isProtectedAdmin()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'username' => 'Akun pengguna Anda telah dinonaktifkan.',
            ]);
        }

        if (empty($permissions)) {
            return $next($request);
        }

        foreach ($permissions as $perm) {
            if ($user->canAccess($perm)) {
                return $next($request);
            }
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Akses ditolak: Anda tidak memiliki izin untuk mengakses fitur ini.',
            ], 403);
        }

        abort(403, 'Akses ditolak: Anda tidak memiliki izin untuk membuka halaman atau melakukan tindakan ini.');
    }
}
