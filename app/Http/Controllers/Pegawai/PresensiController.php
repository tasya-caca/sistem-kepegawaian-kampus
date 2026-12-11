<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\JadwalShift;
use App\Models\Pegawai;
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

        $modeFilter = $request->query('mode', 'bulan');
        if (! in_array($modeFilter, ['bulan', 'custom', 'semua'], true)) {
            $modeFilter = 'bulan';
        }

        $bulan = (int) $request->query('bulan', now()->month);
        $tahun = (int) $request->query('tahun', now()->year);
        $tanggalMulai = (string) $request->query('tanggal_mulai', now()->startOfMonth()->toDateString());
        $tanggalSelesai = (string) $request->query('tanggal_selesai', now()->toDateString());

        $presensiHariIni = Presensi::where('pegawai_id', $pegawai->id)
            ->whereDate('tanggal', today())
            ->first();

        $riwayatQuery = Presensi::where('pegawai_id', $pegawai->id);

        if ($modeFilter === 'custom') {
            $start = Carbon::parse($tanggalMulai)->startOfDay();
            $end = Carbon::parse($tanggalSelesai)->endOfDay();
            if ($start->gt($end)) {
                [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
                $tanggalMulai = $start->toDateString();
                $tanggalSelesai = $end->toDateString();
            }
            $riwayatQuery->whereBetween('tanggal', [$start->toDateString(), $end->toDateString()]);
            $labelPeriode = $start->translatedFormat('d M Y') . ' – ' . $end->translatedFormat('d M Y');
        } elseif ($modeFilter === 'semua') {
            $labelPeriode = 'Keseluruhan Riwayat Presensi';
        } else {
            $awalBulan = Carbon::create($tahun, $bulan, 1)->startOfMonth()->toDateString();
            $akhirBulan = Carbon::create($tahun, $bulan, 1)->endOfMonth()->toDateString();
            $riwayatQuery->whereBetween('tanggal', [$awalBulan, $akhirBulan]);
            $labelPeriode = Carbon::create($tahun, $bulan, 1)->translatedFormat('F Y');
        }

        $riwayat = $riwayatQuery->orderByDesc('tanggal')->get();

        $rekap = [
            'hadir' => $riwayat->where('status', 'hadir')->count(),
            'terlambat' => $riwayat->where('status', 'terlambat')->count(),
            'izin' => $riwayat->where('status', 'izin')->count(),
            'sakit' => $riwayat->where('status', 'sakit')->count(),
            'alpa' => $riwayat->where('status', 'alpa')->count(),
        ];
        $totalRekap = array_sum($rekap);

        $serverNow = now();
        $jadwalKerja = $this->resolveJadwalKerja($pegawai, $serverNow);
        $jamMasukKerja = $jadwalKerja['jam_masuk'];
        $jamPulangKerja = $jadwalKerja['jam_pulang'];
        $isJadwalFleksibel = $jadwalKerja['is_fleksibel'];
        $toleransiMenit = (int) Pengaturan::getValue('toleransi_terlambat_menit', 15);
        $toleransiLemburMenit = max(0, (int) Pengaturan::getValue('toleransi_lembur_menit', 30));

        // Hitung batas pulang & timestamp untuk UI jam server
        $batasPulangTs = null;
        $batasLemburTs = null;
        $statusPulangSaatIni = 'normal';
        $selisihMenitPulang = 0;

        if (! $isJadwalFleksibel && $jamPulangKerja) {
            $refTanggal = $presensiHariIni?->tanggal ?? today();
            $batasPulang = $refTanggal->copy()->setTimeFromTimeString($jamPulangKerja);
            if ($jadwalKerja['is_overnight']) {
                $batasPulang->addDay();
            }
            $batasLembur = $batasPulang->copy()->addMinutes($toleransiLemburMenit);
            $batasPulangTs = $batasPulang->timestamp * 1000;
            $batasLemburTs = $batasLembur->timestamp * 1000;

            if ($serverNow->lt($batasPulang)) {
                $statusPulangSaatIni = 'pulang_cepat';
                $selisihMenitPulang = max(1, (int) $serverNow->diffInMinutes($batasPulang));
            } elseif ($serverNow->gt($batasLembur)) {
                $statusPulangSaatIni = 'lembur';
                $selisihMenitPulang = max(1, (int) $batasPulang->diffInMinutes($serverNow));
            }
        }

        $shiftHariIni = JadwalShift::where('pegawai_id', $pegawai->id)
            ->whereDate('tanggal', today())
            ->first();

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
            'totalRekap',
            'modeFilter',
            'labelPeriode',
            'bulan',
            'tahun',
            'tanggalMulai',
            'tanggalSelesai',
            'jamMasukKerja',
            'jamPulangKerja',
            'isJadwalFleksibel',
            'toleransiMenit',
            'toleransiLemburMenit',
            'batasPulangTs',
            'batasLemburTs',
            'statusPulangSaatIni',
            'selisihMenitPulang',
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

        $jadwal = $this->resolveJadwalKerja($pegawai, $serverNow);
        $toleransi = (int) Pengaturan::getValue('toleransi_terlambat_menit', 15);
        $batasMasuk = $serverNow->copy()->setTimeFromTimeString($jadwal['jam_masuk'])->addMinutes($toleransi);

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

        $request->validate([
            'catatan_pulang' => ['nullable', 'string', 'max:500'],
        ], [
            'catatan_pulang.max' => 'Catatan kepulangan maksimal 500 karakter.',
        ]);

        $catatan = trim((string) $request->input('catatan_pulang', ''));
        $jadwal = $this->resolveJadwalKerja($pegawai, $presensi->tanggal->copy());
        $toleransiLembur = max(0, (int) Pengaturan::getValue('toleransi_lembur_menit', 30));

        $statusPulang = 'normal';
        $menitPulangCepat = 0;
        $menitLembur = 0;

        if (! $jadwal['is_fleksibel'] && $jadwal['jam_pulang']) {
            $batasPulang = $presensi->tanggal->copy()->setTimeFromTimeString($jadwal['jam_pulang']);
            if ($jadwal['is_overnight']) {
                $batasPulang->addDay();
            }

            if ($serverNow->lt($batasPulang)) {
                $menitPulangCepat = max(1, (int) $serverNow->diffInMinutes($batasPulang));
                if (mb_strlen($catatan) < 5) {
                    return back()
                        ->withInput()
                        ->withErrors([
                            'catatan_pulang' => "Absen keluar {$menitPulangCepat} menit sebelum jam pulang ({$jadwal['jam_pulang']} WIB) terdeteksi Pulang Cepat. Alasan wajib diisi minimal 5 karakter.",
                        ])
                        ->with('error', 'Alasan pulang cepat wajib diisi minimal 5 karakter.');
                }
                $statusPulang = 'pulang_cepat';
            } elseif ($serverNow->gt($batasPulang->copy()->addMinutes($toleransiLembur))) {
                $menitLembur = max(1, (int) $batasPulang->diffInMinutes($serverNow));
                $statusPulang = 'lembur';
            }
        }

        $presensi->update([
            'jam_keluar' => $serverNow,
            'status_pulang' => $statusPulang,
            'menit_pulang_cepat' => $menitPulangCepat,
            'menit_lembur' => $menitLembur,
            'catatan_pulang' => $catatan !== '' ? $catatan : null,
        ]);

        $pesan = "Absen keluar tercatat pada {$serverNow->format('H:i:s')} WIB";
        if ($statusPulang === 'pulang_cepat') {
            $pesan .= " (Pulang Cepat {$menitPulangCepat} menit).";
        } elseif ($statusPulang === 'lembur') {
            $pesan .= " (Lembur {$menitLembur} menit).";
        } else {
            $pesan .= '.';
        }

        return back()->with('success', $pesan);
    }

    /**
     * Tentukan jadwal kerja acuan per pegawai:
     * - Jadwal Shift (Satpam/petugas shift) memakai jam shift hari terkait
     * - Dosen memakai jadwal fleksibel (tidak terkunci jam pulang kantor)
     * - Tendik memakai jam kerja standar universitas dari Pengaturan
     *
     * @return array{is_fleksibel: bool, jam_masuk: string, jam_pulang: ?string, is_overnight: bool}
     */
    protected function resolveJadwalKerja(Pegawai $pegawai, Carbon $date): array
    {
        $shift = JadwalShift::where('pegawai_id', $pegawai->id)
            ->whereDate('tanggal', $date->toDateString())
            ->first();

        if ($shift && $shift->shift !== 'libur' && $shift->jam_mulai && $shift->jam_selesai) {
            return [
                'is_fleksibel' => false,
                'jam_masuk' => $shift->jam_mulai,
                'jam_pulang' => $shift->jam_selesai,
                'is_overnight' => $shift->jam_selesai <= $shift->jam_mulai,
            ];
        }

        $jamMasukDefault = (string) Pengaturan::getValue('jam_masuk_kerja', '08:00');
        $jamPulangDefault = (string) Pengaturan::getValue('jam_pulang_kerja', '16:30');

        if ($pegawai->tipe_pegawai === 'dosen') {
            return [
                'is_fleksibel' => true,
                'jam_masuk' => $jamMasukDefault,
                'jam_pulang' => null,
                'is_overnight' => false,
            ];
        }

        return [
            'is_fleksibel' => false,
            'jam_masuk' => $jamMasukDefault,
            'jam_pulang' => $jamPulangDefault,
            'is_overnight' => false,
        ];
    }
}
