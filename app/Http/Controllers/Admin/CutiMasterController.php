<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JenisCuti;
use App\Models\KalenderLibur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CutiMasterController extends Controller
{
    public function index(): View
    {
        $jenisCutis = JenisCuti::orderBy('kode')->get();
        $liburs = KalenderLibur::orderBy('tanggal')->get();

        return view('admin.cuti.master', compact('jenisCutis', 'liburs'));
    }

    public function updateJenis(Request $request, JenisCuti $jenisCuti): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'kuota_tahunan' => ['required', 'integer', 'min:0', 'max:365'],
            'potong_kuota' => ['nullable', 'boolean'],
            'perlu_lampiran' => ['nullable', 'boolean'],
        ]);

        $jenisCuti->update([
            'nama' => $data['nama'],
            'kuota_tahunan' => $data['kuota_tahunan'],
            'potong_kuota' => $request->boolean('potong_kuota'),
            'perlu_lampiran' => $request->boolean('perlu_lampiran'),
        ]);

        return back()->with('success', "Jenis cuti '{$jenisCuti->nama}' berhasil diperbarui.");
    }

    public function storeLibur(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date', 'unique:kalender_libur,tanggal'],
            'nama' => ['required', 'string', 'max:150'],
            'jenis' => ['required', 'in:nasional,kampus,cuti_bersama'],
        ], [
            'tanggal.unique' => 'Tanggal tersebut sudah terdaftar di kalender libur.',
        ]);

        KalenderLibur::create($data);

        return back()->with('success', 'Hari libur berhasil ditambahkan ke kalender.');
    }

    public function destroyLibur(KalenderLibur $libur): RedirectResponse
    {
        $libur->delete();

        return back()->with('success', 'Hari libur dihapus dari kalender.');
    }
}
