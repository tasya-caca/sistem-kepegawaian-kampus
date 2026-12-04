<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJabatanRequest;
use App\Models\Jabatan;
use App\Services\AuditLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class JabatanController extends Controller
{
    public function index(): View
    {
        $jabatans = Jabatan::withCount('pegawais')
            ->orderBy('jenis')
            ->orderBy('level')
            ->orderBy('nama')
            ->get();

        return view('admin.jabatan.index', compact('jabatans'));
    }

    public function store(StoreJabatanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_pimpinan'] = $request->boolean('is_pimpinan');
        $data['is_atasan'] = $request->boolean('is_atasan');

        $jabatan = Jabatan::create($data);
        AuditLoggerService::log('TAMBAH_JABATAN', Jabatan::class, $jabatan->id, null, $jabatan->toArray());

        return back()->with('success', "Jabatan '{$jabatan->nama}' berhasil ditambahkan.");
    }

    public function update(StoreJabatanRequest $request, Jabatan $jabatan): RedirectResponse
    {
        $old = $jabatan->toArray();
        $data = $request->validated();
        $data['is_pimpinan'] = $request->boolean('is_pimpinan');
        $data['is_atasan'] = $request->boolean('is_atasan');

        $jabatan->update($data);
        AuditLoggerService::log('UBAH_JABATAN', Jabatan::class, $jabatan->id, $old, $jabatan->fresh()->toArray());

        return back()->with('success', "Jabatan '{$jabatan->nama}' berhasil diperbarui.");
    }

    public function destroy(Jabatan $jabatan): RedirectResponse
    {
        if ($jabatan->pegawais()->exists()) {
            return back()->with('error', 'Jabatan tidak dapat dihapus karena masih diduduki oleh pegawai.');
        }

        $old = $jabatan->toArray();
        $jabatan->delete();
        AuditLoggerService::log('HAPUS_JABATAN', Jabatan::class, $old['id'], $old, null);

        return back()->with('success', 'Jabatan berhasil dihapus.');
    }
}
