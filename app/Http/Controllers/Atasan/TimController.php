<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use App\Models\Pegawai;
use App\Models\Presensi;
use App\Support\CsvSanitizer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class TimController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $pegawai = $user->pegawai;
        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);

        $anggota = $this->getAnggotaQuery($user, $pegawai)->get();

        $rekap = $anggota->map(function (Pegawai $p) use ($bulan, $tahun) {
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
                'pulang_cepat' => $logs->where('status_pulang', 'pulang_cepat')->count(),
                'lembur' => $logs->where('status_pulang', 'lembur')->count(),
            ];
        });

        return view('atasan.tim.index', compact('rekap', 'bulan', 'tahun'));
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $user = $request->user();
        $pegawai = $user->pegawai;
        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);
        $anggota = $this->getAnggotaQuery($user, $pegawai)->get();

        $filename = "Rekap_Presensi_Tim_{$bulan}_{$tahun}.csv";

        $awalBulan = Carbon::create($tahun, $bulan, 1)->startOfMonth()->toDateString();
        $akhirBulan = Carbon::create($tahun, $bulan, 1)->endOfMonth()->toDateString();

        return response()->streamDownload(function () use ($anggota, $awalBulan, $akhirBulan) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['NIP', 'Nama Pegawai', 'Unit Kerja', 'Hadir', 'Terlambat', 'Izin', 'Sakit', 'Alpa', 'Pulang Cepat', 'Lembur']);
            foreach ($anggota as $p) {
                $logs = Presensi::where('pegawai_id', $p->id)
                    ->whereBetween('tanggal', [$awalBulan, $akhirBulan])
                    ->get();
                fputcsv($out, CsvSanitizer::escapeRow([
                    $p->nip,
                    $p->nama_bergelar,
                    $p->unitKerja?->nama ?? '-',
                    $logs->where('status', 'hadir')->count(),
                    $logs->where('status', 'terlambat')->count(),
                    $logs->where('status', 'izin')->count(),
                    $logs->where('status', 'sakit')->count(),
                    $logs->where('status', 'alpa')->count(),
                    $logs->where('status_pulang', 'pulang_cepat')->count(),
                    $logs->where('status_pulang', 'lembur')->count(),
                ]));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    protected function getAnggotaQuery($user, ?Pegawai $pegawai)
    {
        $query = Pegawai::with(['unitKerja', 'jabatans'])->where('is_aktif', true);

        if (! $user->hasAnyRole(['admin_sdm', 'pimpinan']) && $pegawai) {
            $unit = $pegawai->unitKerja()->with('childrenRecursive')->first();
            $unitScopeIds = $unit ? $unit->descendantIds() : [$pegawai->unit_kerja_id];

            $query->where(function ($q) use ($pegawai, $unitScopeIds) {
                $q->where('atasan_id', $pegawai->id)
                    ->orWhere(function ($sub) use ($pegawai, $unitScopeIds) {
                        $sub->whereIn('unit_kerja_id', $unitScopeIds)
                            ->where('id', '!=', $pegawai->id);
                    });
            });
        }

        return $query->orderBy('nama_lengkap');
    }
}
