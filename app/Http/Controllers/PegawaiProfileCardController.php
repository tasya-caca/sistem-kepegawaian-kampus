<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\Presensi;
use App\Services\SalaryCalculatorService;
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

        $today = now();
        $presensiHariIni = Presensi::where('pegawai_id', $pegawai->id)
            ->whereDate('tanggal', $today->toDateString())
            ->first();

        $bulan = (int) $request->query('bulan', $today->month);
        $tahun = (int) $request->query('tahun', $today->year);

        $presensiBulanIni = Presensi::where('pegawai_id', $pegawai->id)
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->get();

        $rekapPresensi = [
            'hadir' => $presensiBulanIni->where('status', 'hadir')->count(),
            'terlambat' => $presensiBulanIni->where('status', 'terlambat')->count(),
            'izin' => $presensiBulanIni->where('status', 'izin')->count(),
            'sakit' => $presensiBulanIni->where('status', 'sakit')->count(),
            'alpa' => $presensiBulanIni->where('status', 'alpa')->count(),
        ];

        // Rincian gaji HANYA dihitung/ditampilkan untuk Pimpinan, Admin Payroll, dan pemilik data
        $bolehLihatGaji = Gate::allows('viewSalary', $pegawai);
        $rincianGaji = $bolehLihatGaji
            ? $calculator->calculateForPegawai($pegawai, $bulan, $tahun)
            : null;

        $jalurUnit = $this->buildJalurUnit($pegawai);

        return view('pegawai.kartu', compact(
            'pegawai',
            'presensiHariIni',
            'rekapPresensi',
            'bolehLihatGaji',
            'rincianGaji',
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
