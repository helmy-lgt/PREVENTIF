<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'permission' => \App\Http\Middleware\CheckRolePermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Sesi telah berakhir, silakan muat ulang halaman.'], 419);
            }

            if ($request->is('logout')) {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return redirect()->route('login')->with('success', 'Anda telah berhasil keluar.');
            }

            $request->session()->regenerateToken();

            if ($request->is('login') || $request->routeIs('login*')) {
                if (Auth::check()) {
                    return redirect()->route('dashboard');
                }

                return redirect()
                    ->route('login')
                    ->withInput($request->except(['password', '_token']))
                    ->withErrors(['username' => 'Sesi halaman sempat kedaluwarsa dan telah diperbarui otomatis. Silakan klik Masuk kembali.']);
            }

            return redirect()
                ->back(fallback: route('login'))
                ->withInput($request->except(['password', 'kata_sandi', '_token']))
                ->with('warning', 'Sesi formulir sempat kedaluwarsa dan telah diperbarui. Silakan ulangi tindakan Anda.');
        });
    })->create();

