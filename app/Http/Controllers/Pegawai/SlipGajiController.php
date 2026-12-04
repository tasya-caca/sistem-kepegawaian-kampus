<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\SlipGaji;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SlipGajiController extends Controller
{
    public function index(Request $request): View
    {
        $pegawai = $request->user()->pegawai;
        abort_if(! $pegawai, 403, 'Profil pegawai tidak ditemukan.');

        $slips = SlipGaji::with('penggajian')
            ->where('pegawai_id', $pegawai->id)
            ->whereHas('penggajian', fn ($q) => $q->where('status', 'released'))
            ->orderByDesc('id')
            ->get();

        return view('pegawai.slip.index', compact('pegawai', 'slips'));
    }

    public function show(SlipGaji $slip): View
    {
        Gate::authorize('view', $slip);
        $slip->load(['penggajian', 'pegawai']);

        return view('pegawai.slip.show', compact('slip'));
    }

    public function downloadPdf(SlipGaji $slip): Response
    {
        Gate::authorize('view', $slip);
        $slip->load(['penggajian', 'pegawai']);

        $pdf = Pdf::loadView('pdf.slip-gaji', compact('slip'))
            ->setPaper('a4', 'portrait');

        $filename = "Slip_Gaji_{$slip->nip_snapshot}_{$slip->penggajian->bulan}_{$slip->penggajian->tahun}.pdf";

        return $pdf->download($filename);
    }
}
