<?php

namespace App\Http\Controllers;

use App\Models\DataDepartemen;
use App\Models\DataPc;
use App\Services\WeightedProductService;
use App\Support\ExcelHelper;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class PenilaianKondisiController extends Controller
{
    public function index(Request $request, WeightedProductService $wpService)
    {
        $evaluation = $wpService->evaluateAll();
        $allItems = $evaluation['items'];

        // Filter pencarian & kategori
        $filtered = $allItems;

        if ($q = trim((string) $request->q)) {
            $filtered = $filtered->filter(function ($item) use ($q) {
                return str_contains(strtolower($item['kode_inventaris']), strtolower($q))
                    || str_contains(strtolower($item['nama_pc']), strtolower($q))
                    || str_contains(strtolower($item['karyawan']), strtolower($q))
                    || str_contains(strtolower($item['departemen']), strtolower($q));
            });
        }

        if ($kategori = $request->kategori) {
            $filtered = $filtered->filter(fn ($item) => $item['status']['key'] === $kategori);
        }

        if ($dept = $request->departemen) {
            $filtered = $filtered->filter(fn ($item) => $item['departemen'] === $dept);
        }

        // Pagination untuk hasil evaluasi
        $page = (int) $request->input('page', 1);
        $perPage = 12;
        $total = $filtered->count();
        $itemsForCurrentPage = $filtered->slice(($page - 1) * $perPage, $perPage)->values();

        $paginatedItems = new LengthAwarePaginator(
            $itemsForCurrentPage,
            $total,
            $perPage,
            $page,
            ['path' => route('penilaian.index'), 'query' => $request->query()]
        );

        $departemenList = DataDepartemen::where('status_departemen', 'aktif')
            ->orderBy('nama_departemen')
            ->pluck('nama_departemen');

        return view('penilaian.index', [
            'items' => $paginatedItems,
            'summary' => $evaluation['summary'] ?? [
                'total' => 0,
                'prima' => 0,
                'baik' => 0,
                'perhatian' => 0,
                'kritis' => 0,
            ],
            'sumVectorS' => $evaluation['sum_vector_s'] ?? 0,
            'weights' => $evaluation['weights'] ?? [
                'c1' => WeightedProductService::WEIGHT_C1,
                'c2' => WeightedProductService::WEIGHT_C2,
                'c3' => WeightedProductService::WEIGHT_C3,
                'c4' => WeightedProductService::WEIGHT_C4,
            ],
            'departemenList' => $departemenList,
        ]);
    }

    public function show(DataPc $pc, WeightedProductService $wpService)
    {
        $evaluation = $wpService->evaluateSingle($pc);

        return view('penilaian.show', [
            'pc' => $pc,
            'eval' => $evaluation,
            'weights' => [
                'c1' => WeightedProductService::WEIGHT_C1,
                'c2' => WeightedProductService::WEIGHT_C2,
                'c3' => WeightedProductService::WEIGHT_C3,
                'c4' => WeightedProductService::WEIGHT_C4,
            ],
        ]);
    }

    public function syncPeremajaan(WeightedProductService $wpService)
    {
        $evaluation = $wpService->evaluateAll();
        $updatedCount = 0;

        foreach ($evaluation['items'] as $item) {
            $isPerlu = $item['perlu_peremajaan'];
            $pc = $item['pc'];

            if ($pc->perlu_peremajaan !== $isPerlu) {
                $pc->update(['perlu_peremajaan' => $isPerlu]);
                $updatedCount++;
            }
        }

        return redirect()->route('penilaian.index')
            ->with('success', "Sinkronisasi selesai! {$updatedCount} unit PC diperbarui status peremajaannya sesuai rekomendasi ISO 55001:2024 (WP).");
    }

    public function exportExcel(WeightedProductService $wpService)
    {
        $evaluation = $wpService->evaluateAll();
        $filename = 'penilaian_kondisi_pc_wp_' . date('Ymd_His') . '.xlsx';

        return ExcelHelper::exportPenilaianWp($evaluation['items'], $filename);
    }
}

