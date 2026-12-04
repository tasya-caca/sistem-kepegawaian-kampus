<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Jabatan;
use App\Models\KomponenGaji;
use App\Services\AuditLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KomponenGajiController extends Controller
{
    public function index(): View
    {
        $komponens = KomponenGaji::with('jabatan')
            ->orderBy('jenis')
            ->orderBy('kategori')
            ->orderBy('kode')
            ->get();

        $jabatans = Jabatan::orderBy('level')->orderBy('nama')->get();

        return view('payroll.komponen.index', compact('komponens', 'jabatans'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'max:40', 'unique:komponen_gaji,kode'],
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', Rule::in(['pendapatan', 'potongan'])],
            'kategori' => ['required', Rule::in(['gaji_pokok', 'tunjangan_jabatan', 'tunjangan_presensi', 'honor_sks', 'tunjangan_lain', 'potongan_terlambat', 'potongan_alpa', 'potongan_lain'])],
            'golongan' => ['nullable', 'string', 'max:20'],
            'status_kepegawaian' => ['nullable', Rule::in(['tetap', 'tidak_tetap', 'kontrak'])],
            'jabatan_id' => ['nullable', 'exists:jabatan,id'],
            'nominal' => ['required', 'numeric', 'min:0'],
            'satuan' => ['required', Rule::in(['tetap', 'per_hari', 'per_sks', 'per_kejadian', 'persen'])],
            'is_aktif' => ['nullable', 'boolean'],
        ]);

        $data['is_aktif'] = $request->boolean('is_aktif', true);
        $komp = KomponenGaji::create($data);

        AuditLoggerService::log('TAMBAH_KOMPONEN_GAJI', KomponenGaji::class, $komp->id, null, $komp->toArray());

        return back()->with('success', "Komponen gaji '{$komp->nama}' berhasil ditambahkan.");
    }

    public function update(Request $request, KomponenGaji $komponen): RedirectResponse
    {
        $old = $komponen->toArray();
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'nominal' => ['required', 'numeric', 'min:0'],
            'satuan' => ['required', Rule::in(['tetap', 'per_hari', 'per_sks', 'per_kejadian', 'persen'])],
            'is_aktif' => ['nullable', 'boolean'],
        ]);

        $data['is_aktif'] = $request->boolean('is_aktif');
        $komponen->update($data);

        AuditLoggerService::log('UBAH_KOMPONEN_GAJI', KomponenGaji::class, $komponen->id, $old, $komponen->fresh()->toArray());

        return back()->with('success', "Komponen '{$komponen->nama}' berhasil diperbarui.");
    }
}
