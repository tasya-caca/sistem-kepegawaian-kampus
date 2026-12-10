<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\Penggajian;
use App\Models\Presensi;
use App\Models\SlipGaji;
use App\Models\UnitKerja;
use App\Support\CsvSanitizer;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $units = UnitKerja::orderBy('urutan')->orderBy('nama')->get();
        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);
        $unitId = $request->query('unit_id');

        $pegawaiQuery = Pegawai::with(['unitKerja', 'jabatans'])->where('is_aktif', true);
        if (! empty($unitId)) {
            $unit = UnitKerja::with('childrenRecursive')->find($unitId);
            if ($unit) {
                $pegawaiQuery->whereIn('unit_kerja_id', $unit->descendantIds());
            }
        }
        $pegawais = $pegawaiQuery->orderBy('nama_lengkap')->get();

        $awalBulan = Carbon::create($tahun, $bulan, 1)->startOfMonth()->toDateString();
        $akhirBulan = Carbon::create($tahun, $bulan, 1)->endOfMonth()->toDateString();

        $rekapKehadiran = $pegawais->map(function (Pegawai $p) use ($awalBulan, $akhirBulan) {
            $logs = Presensi::where('pegawai_id', $p->id)
                ->whereBetween('tanggal', [$awalBulan, $akhirBulan])
                ->get();

            return [
                'pegawai' => $p,
                'hadir' => $logs->where('status', 'hadir')->count(),
                'terlambat' => $logs->where('status', 'terlambat')->count(),
                'izin' => $logs->where('status', 'izin')->count(),
                'sakit' => $logs->where('status', 'sakit')->count(),
                'alpa' => $logs->where('status', 'alpa')->count(),
            ];
        });

        $bolehLihatLaporanGaji = $request->user()->hasAnyRole(['pimpinan', 'admin_payroll']);

        return view('laporan.index', compact(
            'units',
            'bulan',
            'tahun',
            'unitId',
            'rekapKehadiran',
            'bolehLihatLaporanGaji'
        ));
    }

    /**
     * Laporan Realisasi Anggaran & Gaji per Unit (khusus Pimpinan & Admin Payroll).
     */
    public function salaryIndex(Request $request): View
    {
        abort_unless($request->user()->hasAnyRole(['pimpinan', 'admin_payroll']), 403);

        $periodes = Penggajian::orderByDesc('tahun')->orderByDesc('bulan')->get();
        $periodeId = $request->query('periode_id', $periodes->first()?->id);
        $periodeAktif = $periodeId ? Penggajian::find($periodeId) : null;

        $rekapGajiPerUnit = collect();
        if ($periodeAktif) {
            $rekapGajiPerUnit = SlipGaji::where('penggajian_id', $periodeAktif->id)
                ->selectRaw('unit_snapshot, COUNT(*) as jumlah_pegawai, SUM(gaji_pokok) as total_gaji_pokok, SUM(total_diterima) as total_anggaran')
                ->groupBy('unit_snapshot')
                ->orderByDesc('total_anggaran')
                ->get();
        }

        return view('laporan.gaji', compact('periodes', 'periodeAktif', 'rekapGajiPerUnit'));
    }

    public function exportSalaryCsv(Request $request): StreamedResponse
    {
        abort_unless($request->user()->hasAnyRole(['pimpinan', 'admin_payroll']), 403);

        $periodes = Penggajian::orderByDesc('tahun')->orderByDesc('bulan')->get();
        $periodeId = $request->query('periode_id', $periodes->first()?->id);
        $periodeAktif = $periodeId ? Penggajian::find($periodeId) : null;

        $rows = $periodeAktif
            ? SlipGaji::where('penggajian_id', $periodeAktif->id)
                ->selectRaw('unit_snapshot, COUNT(*) as jumlah_pegawai, SUM(gaji_pokok) as total_gaji_pokok, SUM(total_diterima) as total_anggaran')
                ->groupBy('unit_snapshot')
                ->orderByDesc('total_anggaran')
                ->get()
            : collect();

        $labelFile = $periodeAktif ? "{$periodeAktif->bulan}_{$periodeAktif->tahun}" : 'kosong';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Unit Kerja', 'Jumlah Penerima', 'Total Gaji Pokok', 'Total Realisasi Gaji']);
            foreach ($rows as $r) {
                fputcsv($out, CsvSanitizer::escapeRow([
                    $r->unit_snapshot,
                    (int) $r->jumlah_pegawai,
                    (int) $r->total_gaji_pokok,
                    (int) $r->total_anggaran,
                ]));
            }
            fclose($out);
        }, "Laporan_Anggaran_Gaji_{$labelFile}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(Request $request): Response
    {
        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);
        $unitId = $request->query('unit_id');

        $pegawaiQuery = Pegawai::with(['unitKerja', 'jabatans'])->where('is_aktif', true);
        $unitNama = 'Semua Unit Kerja';
        if (! empty($unitId)) {
            $unit = UnitKerja::with('childrenRecursive')->find($unitId);
            if ($unit) {
                $unitNama = $unit->nama;
                $pegawaiQuery->whereIn('unit_kerja_id', $unit->descendantIds());
            }
        }
        $pegawais = $pegawaiQuery->orderBy('nama_lengkap')->get();

        $awalBulan = Carbon::create($tahun, $bulan, 1)->startOfMonth()->toDateString();
        $akhirBulan = Carbon::create($tahun, $bulan, 1)->endOfMonth()->toDateString();

        $rekap = $pegawais->map(function (Pegawai $p) use ($awalBulan, $akhirBulan) {
            $logs = Presensi::where('pegawai_id', $p->id)
                ->whereBetween('tanggal', [$awalBulan, $akhirBulan])
                ->get();

            return [
                'pegawai' => $p,
                'hadir' => $logs->where('status', 'hadir')->count(),
                'terlambat' => $logs->where('status', 'terlambat')->count(),
                'izin' => $logs->where('status', 'izin')->count(),
                'sakit' => $logs->where('status', 'sakit')->count(),
                'alpa' => $logs->where('status', 'alpa')->count(),
            ];
        });

        $pdf = Pdf::loadView('pdf.laporan-sdm', compact('rekap', 'bulan', 'tahun', 'unitNama'))
            ->setPaper('a4', 'landscape');

        return $pdf->download("Laporan_SDM_Unika_{$bulan}_{$tahun}.pdf");
    }

    public function exportExcelCsv(Request $request): StreamedResponse
    {
        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);
        $unitId = $request->query('unit_id');

        $pegawaiQuery = Pegawai::with(['unitKerja', 'jabatans'])->where('is_aktif', true);
        if (! empty($unitId)) {
            $unit = UnitKerja::with('childrenRecursive')->find($unitId);
            if ($unit) {
                $pegawaiQuery->whereIn('unit_kerja_id', $unit->descendantIds());
            }
        }
        $pegawais = $pegawaiQuery->orderBy('nama_lengkap')->get();

        $awalBulan = Carbon::create($tahun, $bulan, 1)->startOfMonth()->toDateString();
        $akhirBulan = Carbon::create($tahun, $bulan, 1)->endOfMonth()->toDateString();

        return response()->streamDownload(function () use ($pegawais, $awalBulan, $akhirBulan) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['NIP', 'NIDN', 'Nama Lengkap', 'Tipe', 'Unit Kerja', 'Jabatan', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa']);
            foreach ($pegawais as $p) {
                $logs = Presensi::where('pegawai_id', $p->id)->whereBetween('tanggal', [$awalBulan, $akhirBulan])->get();
                fputcsv($out, CsvSanitizer::escapeRow([
                    $p->nip,
                    $p->nidn ?? '-',
                    $p->nama_bergelar,
                    strtoupper($p->tipe_pegawai),
                    $p->unitKerja?->nama ?? '-',
                    $p->ringkasan_jabatan,
                    $logs->where('status', 'hadir')->count(),
                    $logs->where('status', 'terlambat')->count(),
                    $logs->where('status', 'izin')->count(),
                    $logs->where('status', 'sakit')->count(),
                    $logs->where('status', 'alpa')->count(),
                ]));
            }
            fclose($out);
        }, "Laporan_SDM_Unika_{$bulan}_{$tahun}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
