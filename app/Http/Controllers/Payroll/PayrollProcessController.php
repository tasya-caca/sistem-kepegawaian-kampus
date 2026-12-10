<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Penggajian;
use App\Models\SlipGaji;
use App\Services\PayrollService;
use App\Support\CsvSanitizer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayrollProcessController extends Controller
{
    public function index(Request $request): View
    {
        $periodes = Penggajian::orderByDesc('tahun')->orderByDesc('bulan')->get();
        $selectedId = $request->query('periode_id', $periodes->first()?->id);
        $penggajianAktif = $selectedId ? Penggajian::find($selectedId) : null;

        $search = trim((string) $request->query('q', ''));
        $slips = collect();

        if ($penggajianAktif) {
            $slipQuery = SlipGaji::with('pegawai')
                ->where('penggajian_id', $penggajianAktif->id);

            if ($search !== '') {
                $slipQuery->where(function ($q) use ($search) {
                    $q->where('nip_snapshot', 'like', "%{$search}%")
                        ->orWhere('nama_snapshot', 'like', "%{$search}%")
                        ->orWhere('unit_snapshot', 'like', "%{$search}%");
                });
            }

            $slips = $slipQuery->orderBy('nama_snapshot')->paginate(20)->withQueryString();
        }

        return view('payroll.proses.index', compact('periodes', 'penggajianAktif', 'slips', 'search'));
    }

    public function generate(Request $request, PayrollService $payrollService): RedirectResponse
    {
        $data = $request->validate([
            'bulan' => ['required', 'integer', 'min:1', 'max:12'],
            'tahun' => ['required', 'integer', 'min:2020', 'max:2035'],
        ]);

        try {
            $penggajian = $payrollService->generateDraft((int) $data['bulan'], (int) $data['tahun'], $request->user()->id);
            $skippedCount = count($penggajian->skipped_pegawai_json ?? []);

            $redirect = redirect()->route('payroll.proses.index', ['periode_id' => $penggajian->id])
                ->with('success', "Draft penggajian {$penggajian->periode_label} berhasil dihitung ({$penggajian->total_pegawai} pegawai).");

            if ($skippedCount > 0) {
                $redirect->with('warning', "Perhatian: {$skippedCount} pegawai dilewati karena komponen gaji wajib belum lengkap. Periksa daftar peringatan sebelum mengunci.");
            }

            return $redirect;
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function lock(Request $request, Penggajian $penggajian, PayrollService $payrollService): RedirectResponse
    {
        try {
            $payrollService->lock($penggajian, $request->user()->id, $request->boolean('konfirmasi_parsial'));

            return back()->with('success', "Penggajian {$penggajian->periode_label} berhasil dikunci. Data kini permanen.");
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function unlock(Request $request, Penggajian $penggajian, PayrollService $payrollService): RedirectResponse
    {
        $data = $request->validate([
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'alasan.required' => 'Alasan buka kunci periode wajib diisi.',
            'alasan.min' => 'Alasan buka kunci minimal 5 karakter.',
        ]);

        try {
            $payrollService->unlock($penggajian, $request->user()->id, $data['alasan']);

            return back()->with('success', "Kunci penggajian {$penggajian->periode_label} berhasil dibuka kembali ke status Draft.");
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function release(Request $request, Penggajian $penggajian, PayrollService $payrollService): RedirectResponse
    {
        try {
            $payrollService->release($penggajian, $request->user()->id);

            return back()->with('success', "Slip gaji periode {$penggajian->periode_label} resmi dirilis ke seluruh pegawai.");
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function downloadPdf(SlipGaji $slip): Response
    {
        $slip->load(['penggajian', 'pegawai']);

        $pdf = Pdf::loadView('pdf.slip-gaji', compact('slip'))
            ->setPaper('a4', 'portrait');

        $filename = "Slip_Gaji_{$slip->nip_snapshot}_{$slip->penggajian->bulan}_{$slip->penggajian->tahun}.pdf";

        return $pdf->download($filename);
    }

    public function exportExcelCsv(Penggajian $penggajian): StreamedResponse
    {
        $slips = $penggajian->slipGajis()->orderBy('nama_snapshot')->get();
        $filename = "Rekap_Penggajian_{$penggajian->bulan}_{$penggajian->tahun}.csv";

        return response()->streamDownload(function () use ($slips) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['NIP', 'Nama Pegawai', 'Tipe', 'Unit Kerja', 'Jabatan', 'Hari Hadir', 'Total SKS', 'Gaji Pokok', 'Tunjangan Jabatan', 'Tunjangan Presensi', 'Honor SKS', 'Tunjangan Lain', 'Total Potongan', 'Total Diterima']);
            foreach ($slips as $s) {
                fputcsv($out, CsvSanitizer::escapeRow([
                    $s->nip_snapshot,
                    $s->nama_snapshot,
                    strtoupper($s->tipe_pegawai_snapshot),
                    $s->unit_snapshot,
                    $s->jabatan_snapshot,
                    $s->hari_hadir,
                    $s->total_sks,
                    (int) $s->gaji_pokok,
                    (int) $s->tunjangan_jabatan,
                    (int) $s->tunjangan_presensi,
                    (int) $s->honor_sks,
                    (int) $s->tunjangan_lain,
                    (int) $s->total_potongan,
                    (int) $s->total_diterima,
                ]));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
