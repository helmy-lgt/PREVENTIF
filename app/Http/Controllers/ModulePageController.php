<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class ModulePageController extends Controller
{
    public function __invoke(Request $request, string $page)
    {
        $requiredPermission = match ($page) {
            'jadwal', 'konfirmasi', 'reschedule' => 'preventive.jadwal',
            'checklist' => 'preventive.checklist',
            'validasi-ketua' => 'validasi.ketua',
            'validasi-karyawan', 'pemindaian-qr' => 'qr.scan',
            'pengaturan' => 'settings.manage',
            default => null,
        };

        if ($requiredPermission !== null && (! $request->user() || ! $request->user()->canAccess($requiredPermission))) {
            abort(403, 'Akses ditolak: Anda tidak memiliki izin untuk membuka halaman ini.');
        }

        return match ($page) {
            'jadwal' => app(PreventiveController::class)->jadwal($request),
            'konfirmasi' => app(PreventiveController::class)->konfirmasi($request),
            'checklist' => app(PreventiveController::class)->checklist($request),
            'reschedule' => app(PreventiveController::class)->reschedule($request),
            'validasi-karyawan' => app(ValidasiQrController::class)->validasiKaryawan($request),
            'validasi-ketua' => app(ValidasiQrController::class)->validasiKetua($request),
            'pemindaian-qr' => app(ValidasiQrController::class)->riwayatQr($request),
            'pengaturan' => app(PengaturanController::class)->index(),
            default => abort(404),
        };
    }
}
