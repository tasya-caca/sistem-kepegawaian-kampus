<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\Penggajian;
use App\Models\Presensi;
use App\Models\SlipGaji;
use App\Models\UnitKerja;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $units = UnitKerja::orderBy('urutan')->orderBy('nama')->get();
        $periodes = Penggajian::orderByDesc('tahun')->orderByDesc('bulan')->get();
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

        $rekapKehadiran = $pegawais->map(function (Pegawai $p) use ($bulan, $tahun) {
            $logs = Presensi::where('pegawai_id', $p->id)
                ->whereMonth('tanggal', $bulan)
                ->whereYear('tanggal', $tahun)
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

        $bolehLihatGaji = $request->user()->can('lihat_semua_gaji');
        $rekapGajiPerUnit = collect();
        if ($bolehLihatGaji && $periodes->isNotEmpty()) {
            $periodeId = $request->query('periode_id', $periodes->first()->id);
            $rekapGajiPerUnit = SlipGaji::where('penggajian_id', $periodeId)
                ->selectRaw('unit_snapshot, COUNT(*) as jumlah_pegawai, SUM(total_diterima) as total_anggaran')
                ->groupBy('unit_snapshot')
                ->orderByDesc('total_anggaran')
                ->get();
        }

        return view('laporan.index', compact(
            'units',
            'periodes',
            'bulan',
            'tahun',
            'unitId',
            'rekapKehadiran',
            'bolehLihatGaji',
            'rekapGajiPerUnit'
        ));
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

        $rekap = $pegawais->map(function (Pegawai $p) use ($bulan, $tahun) {
            $logs = Presensi::where('pegawai_id', $p->id)
                ->whereMonth('tanggal', $bulan)
                ->whereYear('tanggal', $tahun)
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

        return response()->streamDownload(function () use ($pegawais, $bulan, $tahun) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['NIP', 'NIDN', 'Nama Lengkap', 'Tipe', 'Unit Kerja', 'Jabatan', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa']);
            foreach ($pegawais as $p) {
                $logs = Presensi::where('pegawai_id', $p->id)->whereMonth('tanggal', $bulan)->whereYear('tanggal', $tahun)->get();
                fputcsv($out, [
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
                ]);
            }
            fclose($out);
        }, "Laporan_SDM_Unika_{$bulan}_{$tahun}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
