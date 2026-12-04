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
        Gate::authorize('view', $pegawai);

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
        $bolehLihatGaji = Gate::allows('viewGaji', $pegawai);
        $rincianGaji = $bolehLihatGaji
            ? $calculator->calculateForPegawai($pegawai, $bulan, $tahun)
            : null;

        // Bangun rantai hierarki unit kerja ke atas
        $jalurUnit = [];
        $cursor = $pegawai->unitKerja;
        while ($cursor) {
            array_unshift($jalurUnit, $cursor);
            $cursor = $cursor->parent;
        }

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
}
