<?php

namespace App\Http\Controllers;

use App\Exceptions\KomponenGajiTidakLengkapException;
use App\Models\Pegawai;
use App\Models\Presensi;
use App\Models\SlipGaji;
use App\Services\SalaryCalculatorService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PegawaiProfileCardController extends Controller
{
    public function show(Request $request, Pegawai $pegawai, SalaryCalculatorService $calculator): View
    {
        Gate::authorize('viewFull', $pegawai);

        $pegawai->load([
            'unitKerja.parent',
            'jabatans',
            'atasan',
            'bawahan',
            'kontrakAktif',
            'riwayatJabatan',
        ]);

        $bolehLihatKontrak = Gate::allows('viewContractAndHistory', $pegawai);
        $bolehLihatPresensiHarian = Gate::allows('viewDailyAttendance', $pegawai);

        $today = now();
        $presensiHariIni = $bolehLihatPresensiHarian
            ? Presensi::where('pegawai_id', $pegawai->id)
                ->whereDate('tanggal', $today->toDateString())
                ->first()
            : null;

        $bulan = (int) $request->query('bulan', $today->month);
        $tahun = (int) $request->query('tahun', $today->year);

        $awalBulan = Carbon::create($tahun, $bulan, 1)->startOfMonth()->toDateString();
        $akhirBulan = Carbon::create($tahun, $bulan, 1)->endOfMonth()->toDateString();

        $presensiBulanIni = Presensi::where('pegawai_id', $pegawai->id)
            ->whereBetween('tanggal', [$awalBulan, $akhirBulan])
            ->get();

        $rekapPresensi = [
            'hadir' => $presensiBulanIni->where('status', 'hadir')->count(),
            'terlambat' => $presensiBulanIni->where('status', 'terlambat')->count(),
            'izin' => $presensiBulanIni->where('status', 'izin')->count(),
            'sakit' => $presensiBulanIni->where('status', 'sakit')->count(),
            'alpa' => $presensiBulanIni->where('status', 'alpa')->count(),
        ];

        // Rincian gaji HANYA untuk Pimpinan, Admin Payroll, dan pemilik data (khusus periode released)
        $bolehLihatGaji = Gate::allows('viewSalary', $pegawai);
        $isPrivilegedSalaryViewer = $request->user()->hasAnyRole(['pimpinan', 'admin_payroll']);
        $rincianGaji = null;
        $gajiBelumRilis = false;
        $gajiError = null;

        if ($bolehLihatGaji) {
            $snapshot = SlipGaji::with('penggajian')
                ->where('pegawai_id', $pegawai->id)
                ->whereHas('penggajian', fn ($q) => $q->where('bulan', $bulan)->where('tahun', $tahun))
                ->first();

            if (! $isPrivilegedSalaryViewer) {
                if ($snapshot && $snapshot->penggajian?->status === 'released') {
                    $rincianGaji = $calculator->calculateForPegawai($pegawai, $bulan, $tahun);
                } else {
                    $gajiBelumRilis = true;
                }
            } else {
                try {
                    $rincianGaji = $calculator->calculateForPegawai($pegawai, $bulan, $tahun);
                } catch (KomponenGajiTidakLengkapException $e) {
                    $gajiError = $e->getMessage();
                }
            }
        }

        $jalurUnit = $this->buildJalurUnit($pegawai);

        return view('pegawai.kartu', compact(
            'pegawai',
            'presensiHariIni',
            'rekapPresensi',
            'bolehLihatGaji',
            'bolehLihatKontrak',
            'bolehLihatPresensiHarian',
            'rincianGaji',
            'gajiBelumRilis',
            'gajiError',
            'jalurUnit',
            'bulan',
            'tahun'
        ));
    }

    /**
     * Tampilkan Profil Publik Direktori (hanya informasi publik kampus, tanpa presensi/gaji/data pribadi).
     */
    public function showPublic(Pegawai $pegawai): View
    {
        Gate::authorize('viewPublic', $pegawai);

        $pegawai->load([
            'unitKerja.parent',
            'jabatans',
            'atasan.jabatans',
        ]);

        $jalurUnit = $this->buildJalurUnit($pegawai);
        $bolehLihatLengkap = Gate::allows('viewFull', $pegawai);

        return view('pegawai.publik', compact('pegawai', 'jalurUnit', 'bolehLihatLengkap'));
    }

    /**
     * Bangun rantai hierarki unit kerja dari atas ke unit pegawai.
     *
     * @return array<int, \App\Models\UnitKerja>
     */
    protected function buildJalurUnit(Pegawai $pegawai): array
    {
        $jalurUnit = [];
        $cursor = $pegawai->unitKerja;
        while ($cursor) {
            array_unshift($jalurUnit, $cursor);
            $cursor = $cursor->parent;
        }

        return $jalurUnit;
    }
}
