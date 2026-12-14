<?php

namespace App\Http\Controllers;

use App\Models\DataDepartemen;
use App\Models\DataKaryawan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DepartemenController extends Controller
{
    public function index(Request $request)
    {
        $perPage = in_array((int) $request->per_page, [10, 30, 50, 100]) ? (int) $request->per_page : 10;

        $departemens = DataDepartemen::withCount('karyawan')
            ->when($request->q, function ($q, $v) {
                $q->where(function ($sub) use ($v) {
                    $sub->where('kode_departemen', 'like', "%{$v}%")
                        ->orWhere('nama_departemen', 'like', "%{$v}%")
                        ->orWhere('lokasi_gedung', 'like', "%{$v}%");
                });
            })
            ->when($request->status, fn ($q, $s) => $q->where('status_departemen', $s))
            ->orderBy('nama_departemen')
            ->paginate($perPage)
            ->withQueryString();

        return view('departemen.index', compact('departemens'));
    }

    public function create()
    {
        return view('departemen.form', [
            'departemen' => new DataDepartemen(['status_departemen' => 'aktif']),
        ]);
    }

    public function store(Request $request)
    {
        $kodeInput = strtoupper(trim((string) $request->input('kode_departemen')));
        $namaInput = trim((string) $request->input('nama_departemen'));

        if ($kodeInput !== '' || $namaInput !== '') {
            DataDepartemen::onlyTrashed()
                ->where(function ($q) use ($kodeInput, $namaInput) {
                    if ($kodeInput !== '') {
                        $q->where('kode_departemen', $kodeInput);
                    }
                    if ($namaInput !== '') {
                        $q->orWhere('nama_departemen', $namaInput);
                    }
                })
                ->forceDelete();
        }

        $request->merge([
            'kode_departemen' => $kodeInput,
            'nama_departemen' => $namaInput,
        ]);

        $data = $request->validate([
            'kode_departemen' => ['required', 'string', 'max:30', Rule::unique('data_departemen', 'kode_departemen')->whereNull('deleted_at')],
            'nama_departemen' => ['required', 'string', 'max:150', Rule::unique('data_departemen', 'nama_departemen')->whereNull('deleted_at')],
            'sub_departemen' => ['nullable', 'string'],
            'lokasi_gedung' => ['nullable', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string'],
            'status_departemen' => ['nullable', 'in:aktif,tidak_aktif'],
        ]);

        $subDept = $request->input('sub_departemen');
        $keterangan = $subDept !== null ? trim($subDept) : ($data['keterangan'] ?? null);

        DataDepartemen::create([
            'kode_departemen' => $data['kode_departemen'],
            'nama_departemen' => $data['nama_departemen'],
            'lokasi_gedung' => $data['lokasi_gedung'] ?? null,
            'keterangan' => $keterangan ?: null,
            'status_departemen' => $data['status_departemen'] ?? 'aktif',
        ]);

        return redirect()->route('departemen.index')->with('success', 'Data Departemen berhasil ditambahkan.');
    }

    public function show(DataDepartemen $departemen)
    {
        return redirect()->route('departemen.edit', $departemen);
    }

    public function edit(DataDepartemen $departemen)
    {
        return view('departemen.form', compact('departemen'));
    }

    public function update(Request $request, DataDepartemen $departemen)
    {
        $kodeInput = strtoupper(trim((string) $request->input('kode_departemen')));
        $namaInput = trim((string) $request->input('nama_departemen'));

        $request->merge([
            'kode_departemen' => $kodeInput,
            'nama_departemen' => $namaInput,
        ]);

        $data = $request->validate([
            'kode_departemen' => ['required', 'string', 'max:30', Rule::unique('data_departemen', 'kode_departemen')->ignore($departemen->data_departemen_id, 'data_departemen_id')->whereNull('deleted_at')],
            'nama_departemen' => ['required', 'string', 'max:150', Rule::unique('data_departemen', 'nama_departemen')->ignore($departemen->data_departemen_id, 'data_departemen_id')->whereNull('deleted_at')],
            'sub_departemen' => ['nullable', 'string'],
            'lokasi_gedung' => ['nullable', 'string', 'max:150'],
            'keterangan' => ['nullable', 'string'],
            'status_departemen' => ['nullable', 'in:aktif,tidak_aktif'],
        ]);

        $subDept = $request->input('sub_departemen');
        $keterangan = $subDept !== null ? trim($subDept) : ($data['keterangan'] ?? $departemen->keterangan);

        $departemen->update([
            'kode_departemen' => $data['kode_departemen'],
            'nama_departemen' => $data['nama_departemen'],
            'lokasi_gedung' => array_key_exists('lokasi_gedung', $data) ? $data['lokasi_gedung'] : $departemen->lokasi_gedung,
            'keterangan' => $keterangan ?: null,
            'status_departemen' => $data['status_departemen'] ?? ($departemen->status_departemen ?: 'aktif'),
        ]);

        return redirect()->route('departemen.index')->with('success', 'Data Departemen berhasil diperbarui.');
    }

    public function destroy(DataDepartemen $departemen)
    {
        DataKaryawan::where('data_departemen_id', $departemen->data_departemen_id)->update(['data_departemen_id' => null]);
        $departemen->delete();

        return redirect()->route('departemen.index')->with('success', 'Data Departemen berhasil dinonaktifkan.');
    }

    public function bulkAction(Request $request)
    {
        $action = $request->input('bulk_action');

        if ($action === 'delete') {
            $msg = '';
            DB::transaction(function () use ($request, &$msg) {
                if ($request->boolean('all_data')) {
                    $total = DataDepartemen::count();
                    $allIds = DataDepartemen::pluck('data_departemen_id')->toArray();
                    if (! empty($allIds)) {
                        DataKaryawan::whereIn('data_departemen_id', $allIds)->update(['data_departemen_id' => null]);
                        DataDepartemen::whereIn('data_departemen_id', $allIds)->delete();
                    }
                    $msg = "Seluruh data departemen ({$total} data) berhasil dihapus.";
                } else {
                    $ids = $request->input('ids', []);
                    if (! empty($ids) && is_array($ids)) {
                        DataKaryawan::whereIn('data_departemen_id', $ids)->update(['data_departemen_id' => null]);
                        $count = DataDepartemen::whereIn('data_departemen_id', $ids)->delete();
                        $msg = "{$count} data departemen terpilih berhasil dihapus.";
                    }
                }
            });

            return redirect()->route('departemen.index')
                ->with('success', $msg ?: 'Tidak ada data departemen yang dipilih.');
        }

        return redirect()->route('departemen.index');
    }
}

