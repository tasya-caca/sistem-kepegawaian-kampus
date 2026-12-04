<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreUnitKerjaRequest;
use App\Models\UnitKerja;
use App\Services\AuditLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UnitKerjaController extends Controller
{
    public function index(): View
    {
        $roots = UnitKerja::whereNull('parent_id')
            ->with('childrenRecursive')
            ->withCount('pegawai')
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        $allUnits = UnitKerja::with('parent')
            ->withCount('pegawai')
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        return view('admin.unit_kerja.index', compact('roots', 'allUnits'));
    }

    public function store(StoreUnitKerjaRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_aktif'] = $request->boolean('is_aktif', true);
        $data['urutan'] = $data['urutan'] ?? 0;

        $unit = UnitKerja::create($data);
        AuditLoggerService::log('TAMBAH_UNIT_KERJA', UnitKerja::class, $unit->id, null, $unit->toArray());

        return back()->with('success', "Unit kerja '{$unit->nama}' berhasil ditambahkan.");
    }

    public function update(StoreUnitKerjaRequest $request, UnitKerja $unit_kerja): RedirectResponse
    {
        $old = $unit_kerja->toArray();
        $data = $request->validated();
        $data['is_aktif'] = $request->boolean('is_aktif', true);

        $unit_kerja->update($data);
        AuditLoggerService::log('UBAH_UNIT_KERJA', UnitKerja::class, $unit_kerja->id, $old, $unit_kerja->fresh()->toArray());

        return back()->with('success', "Unit kerja '{$unit_kerja->nama}' berhasil diperbarui.");
    }

    public function destroy(UnitKerja $unit_kerja): RedirectResponse
    {
        if ($unit_kerja->children()->exists() || $unit_kerja->pegawai()->exists()) {
            return back()->with('error', 'Unit kerja tidak dapat dihapus karena masih memiliki sub-unit atau pegawai terdaftar.');
        }

        $old = $unit_kerja->toArray();
        $unit_kerja->delete();
        AuditLoggerService::log('HAPUS_UNIT_KERJA', UnitKerja::class, $old['id'], $old, null);

        return back()->with('success', 'Unit kerja berhasil dihapus.');
    }
}
