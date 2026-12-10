<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\JadwalShift;
use App\Models\Pengaturan;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PresensiController extends Controller
{
    public function index(Request $request): View
    {
        $pegawai = $request->user()->pegawai;
        abort_if(! $pegawai, 403, 'Profil pegawai tidak ditemukan untuk akun ini.');

        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);

        $presensiHariIni = Presensi::where('pegawai_id', $pegawai->id)
            ->whereDate('tanggal', today())
            ->first();

        $awalBulan = Carbon::create($tahun, $bulan, 1)->startOfMonth()->toDateString();
        $akhirBulan = Carbon::create($tahun, $bulan, 1)->endOfMonth()->toDateString();

        $riwayat = Presensi::where('pegawai_id', $pegawai->id)
            ->whereBetween('tanggal', [$awalBulan, $akhirBulan])
            ->orderByDesc('tanggal')
            ->get();

        $rekap = [
            'hadir' => $riwayat->where('status', 'hadir')->count(),
            'terlambat' => $riwayat->where('status', 'terlambat')->count(),
            'izin' => $riwayat->where('status', 'izin')->count(),
            'sakit' => $riwayat->where('status', 'sakit')->count(),
            'alpa' => $riwayat->where('status', 'alpa')->count(),
        ];

        $jamMasukKerja = Pengaturan::getValue('jam_masuk_kerja', '08:00');
        $toleransiMenit = (int) Pengaturan::getValue('toleransi_terlambat_menit', 15);

        $shiftHariIni = JadwalShift::where('pegawai_id', $pegawai->id)
            ->whereDate('tanggal', today())
            ->first();

        if ($shiftHariIni && $shiftHariIni->shift !== 'libur' && $shiftHariIni->jam_mulai) {
            $jamMasukKerja = $shiftHariIni->jam_mulai;
        }

        $jadwalShifts = JadwalShift::where('pegawai_id', $pegawai->id)
            ->whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')
            ->limit(7)
            ->get();

        return view('pegawai.presensi.index', compact(
            'pegawai',
            'presensiHariIni',
            'riwayat',
            'rekap',
            'bulan',
            'tahun',
            'jamMasukKerja',
            'toleransiMenit',
            'shiftHariIni',
            'jadwalShifts'
        ));
    }

    public function absenMasuk(Request $request): RedirectResponse
    {
        $pegawai = $request->user()->pegawai;
        abort_if(! $pegawai, 403, 'Profil pegawai tidak ditemukan.');

        $serverNow = now();
        $today = $serverNow->toDateString();

        if (Presensi::where('pegawai_id', $pegawai->id)->whereDate('tanggal', $today)->exists()) {
            return back()->with('error', 'Anda sudah melakukan presensi masuk hari ini. Absen ganda tidak diperbolehkan.');
        }

        $jamMasukConfig = Pengaturan::getValue('jam_masuk_kerja', '08:00');
        $shiftHariIni = JadwalShift::where('pegawai_id', $pegawai->id)->whereDate('tanggal', $today)->first();
        if ($shiftHariIni && $shiftHariIni->shift !== 'libur' && $shiftHariIni->jam_mulai) {
            $jamMasukConfig = $shiftHariIni->jam_mulai;
        }
        $toleransi = (int) Pengaturan::getValue('toleransi_terlambat_menit', 15);
        $batasMasuk = $serverNow->copy()->setTimeFromTimeString($jamMasukConfig)->addMinutes($toleransi);

        $isTerlambat = $serverNow->gt($batasMasuk);
        $menitTerlambat = $isTerlambat ? (int) $batasMasuk->diffInMinutes($serverNow) : 0;
        $status = $isTerlambat ? 'terlambat' : 'hadir';

        Presensi::create([
            'pegawai_id' => $pegawai->id,
            'tanggal' => $today,
            'jam_masuk' => $serverNow,
            'status' => $status,
            'menit_terlambat' => $menitTerlambat,
            'keterangan' => $isTerlambat
                ? "Terlambat {$menitTerlambat} menit (batas toleransi {$batasMasuk->format('H:i')} WIB)"
                : 'Presensi masuk tepat waktu',
            'ip_address' => $request->ip(),
        ]);

        return back()->with('success', "Absen masuk tercatat pada {$serverNow->format('H:i:s')} WIB (" . strtoupper($status) . ').');
    }

    public function absenKeluar(Request $request): RedirectResponse
    {
        $pegawai = $request->user()->pegawai;
        abort_if(! $pegawai, 403, 'Profil pegawai tidak ditemukan.');

        $serverNow = now();
        $presensi = Presensi::where('pegawai_id', $pegawai->id)
            ->whereDate('tanggal', $serverNow->toDateString())
            ->first();

        if (! $presensi || ! $presensi->jam_masuk) {
            return back()->with('error', 'Anda belum melakukan absen masuk hari ini.');
        }

        if ($presensi->jam_keluar) {
            return back()->with('error', 'Anda sudah melakukan absen keluar hari ini.');
        }

        $presensi->update(['jam_keluar' => $serverNow]);

        return back()->with('success', "Absen keluar berhasil dicatat pada {$serverNow->format('H:i:s')} WIB.");
    }
}
