<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StrukturController extends Controller
{
    public function saya(Request $request): View
    {
        $pegawai = $request->user()->pegawai;
        abort_if(! $pegawai, 403, 'Profil pegawai tidak ditemukan.');

        $pegawai->load(['unitKerja.parent', 'jabatans', 'atasan.jabatans', 'bawahan.jabatans']);

        $jalurUnit = [];
        $cursor = $pegawai->unitKerja;
        while ($cursor) {
            array_unshift($jalurUnit, $cursor);
            $cursor = $cursor->parent;
        }

        $rekanUnit = Pegawai::with('jabatans')
            ->where('unit_kerja_id', $pegawai->unit_kerja_id)
            ->where('id', '!=', $pegawai->id)
            ->where('is_aktif', true)
            ->orderBy('nama_lengkap')
            ->get();

        return view('pegawai.struktur', compact('pegawai', 'jalurUnit', 'rekanUnit'));
    }
}
