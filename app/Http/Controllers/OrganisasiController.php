<?php

namespace App\Http\Controllers;

use App\Models\UnitKerja;
use Illuminate\View\View;

class OrganisasiController extends Controller
{
    public function chart(): View
    {
        $roots = UnitKerja::whereNull('parent_id')
            ->with([
                'childrenRecursive.pegawai.jabatans',
                'pegawai.jabatans',
            ])
            ->orderBy('urutan')
            ->get();

        return view('organisasi.chart', compact('roots'));
    }
}
