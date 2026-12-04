<?php

namespace App\Services;

use App\Models\BebanMengajar;
use App\Models\KomponenGaji;
use App\Models\Pegawai;
use App\Models\Presensi;
use App\Models\SlipGaji;

class SalaryCalculatorService
{
    /**
     * Hitung rincian gaji pegawai untuk periode bulan & tahun tertentu.
     *
     * @return array<string, mixed>
     */
    public function calculateForPegawai(Pegawai $pegawai, int $bulan, int $tahun, bool $preferSnapshot = true): array
    {
        if ($preferSnapshot) {
            $snapshot = SlipGaji::with('penggajian')
                ->where('pegawai_id', $pegawai->id)
                ->whereHas('penggajian', fn ($q) => $q->where('bulan', $bulan)->where('tahun', $tahun))
                ->first();

            if ($snapshot) {
                return [
                    'is_snapshot' => true,
                    'status_penggajian' => $snapshot->penggajian->status,
                    'hari_hadir' => $snapshot->hari_hadir,
                    'jumlah_terlambat' => $snapshot->jumlah_terlambat,
                    'jumlah_alpa' => $snapshot->jumlah_alpa,
                    'total_sks' => $snapshot->total_sks,
                    'gaji_pokok' => (float) $snapshot->gaji_pokok,
                    'tunjangan_jabatan' => (float) $snapshot->tunjangan_jabatan,
                    'tunjangan_presensi' => (float) $snapshot->tunjangan_presensi,
                    'honor_sks' => (float) $snapshot->honor_sks,
                    'tunjangan_lain' => (float) $snapshot->tunjangan_lain,
                    'total_potongan' => (float) $snapshot->total_potongan,
                    'total_diterima' => (float) $snapshot->total_diterima,
                    'rincian' => $snapshot->rincian_json ?? [],
                ];
            }
        }

        $pegawai->loadMissing(['jabatans', 'unitKerja']);
        $komponenAktif = KomponenGaji::where('is_aktif', true)->get();

        // 1. Gaji Pokok berdasarkan golongan atau status kepegawaian
        $gajiPokokKomp = $komponenAktif
            ->where('kategori', 'gaji_pokok')
            ->first(fn ($k) => $k->golongan && $pegawai->golongan && strcasecmp($k->golongan, $pegawai->golongan) === 0)
            ?? $komponenAktif
                ->where('kategori', 'gaji_pokok')
                ->first(fn ($k) => $k->status_kepegawaian === $pegawai->status_kepegawaian)
            ?? $komponenAktif->where('kategori', 'gaji_pokok')->first();

        $gajiPokok = $gajiPokokKomp ? (float) $gajiPokokKomp->nominal : 4000000.0;

        // 2. Tunjangan Jabatan (mendukung rangkap jabatan)
        $tunjanganJabatan = 0.0;
        $detailJabatan = [];
        foreach ($pegawai->jabatans as $jab) {
            $kompJab = $komponenAktif
                ->where('kategori', 'tunjangan_jabatan')
                ->firstWhere('jabatan_id', $jab->id);
            $nom = $kompJab ? (float) $kompJab->nominal : (float) $jab->tunjangan_default;
            $tunjanganJabatan += $nom;
            $detailJabatan[] = [
                'nama' => 'Tunjangan Jabatan: ' . $jab->nama,
                'nominal' => $nom,
            ];
        }

        // 3. Rekap Presensi pada bulan & tahun terkait
        $rekapPresensi = Presensi::where('pegawai_id', $pegawai->id)
            ->whereMonth('tanggal', $bulan)
            ->whereYear('tanggal', $tahun)
            ->get();

        $hariHadir = $rekapPresensi->whereIn('status', ['hadir', 'terlambat'])->count();
        $jumlahTerlambat = $rekapPresensi->where('status', 'terlambat')->count();
        $jumlahAlpa = $rekapPresensi->where('status', 'alpa')->count();

        $tarifHadir = (float) ($komponenAktif->where('kategori', 'tunjangan_presensi')->first()?->nominal ?? 25000);
        $tunjanganPresensi = $hariHadir * $tarifHadir;

        // 4. Honor SKS (khusus dosen dari beban mengajar yang disetujui)
        $totalSks = 0;
        $honorSks = 0.0;
        if ($pegawai->tipe_pegawai === 'dosen') {
            $semester = $bulan >= 7 ? 'gasal' : 'genap';
            $tahunAkademik = $bulan >= 7
                ? $tahun . '/' . ($tahun + 1)
                : ($tahun - 1) . '/' . $tahun;

            $totalSks = (int) BebanMengajar::where('pegawai_id', $pegawai->id)
                ->where('semester', $semester)
                ->where('tahun_akademik', $tahunAkademik)
                ->where('status_verifikasi', 'disetujui')
                ->sum('sks');

            $tarifSks = (float) ($komponenAktif->where('kategori', 'honor_sks')->first()?->nominal ?? 150000);
            $honorSks = $totalSks * $tarifSks;
        }

        // 5. Tunjangan Lain
        $tunjanganLain = 0.0;
        $detailTunjanganLain = [];
        foreach ($komponenAktif->where('kategori', 'tunjangan_lain') as $kLain) {
            $nom = (float) $kLain->nominal;
            $tunjanganLain += $nom;
            $detailTunjanganLain[] = [
                'nama' => $kLain->nama,
                'nominal' => $nom,
            ];
        }

        // 6. Potongan (Terlambat, Alpa, & Potongan Tetap/Persen)
        $tarifPotTerlambat = (float) ($komponenAktif->where('kategori', 'potongan_terlambat')->first()?->nominal ?? 15000);
        $tarifPotAlpa = (float) ($komponenAktif->where('kategori', 'potongan_alpa')->first()?->nominal ?? 100000);

        $potonganTerlambat = $jumlahTerlambat * $tarifPotTerlambat;
        $potonganAlpa = $jumlahAlpa * $tarifPotAlpa;

        $potonganLainTotal = 0.0;
        $detailPotonganLain = [];
        foreach ($komponenAktif->where('kategori', 'potongan_lain') as $kPot) {
            $nom = $kPot->satuan === 'persen'
                ? round($gajiPokok * ((float) $kPot->nominal / 100), 2)
                : (float) $kPot->nominal;
            $potonganLainTotal += $nom;
            $detailPotonganLain[] = [
                'nama' => $kPot->nama . ($kPot->satuan === 'persen' ? " ({$kPot->nominal}%)" : ''),
                'nominal' => $nom,
            ];
        }

        $totalPotongan = $potonganTerlambat + $potonganAlpa + $potonganLainTotal;
        $totalPendapatan = $gajiPokok + $tunjanganJabatan + $tunjanganPresensi + $honorSks + $tunjanganLain;
        $totalDiterima = max(0.0, $totalPendapatan - $totalPotongan);

        $rincian = [
            'pendapatan' => array_merge(
                [['nama' => 'Gaji Pokok (' . ($pegawai->golongan ?? ucfirst($pegawai->status_kepegawaian)) . ')', 'nominal' => $gajiPokok]],
                $detailJabatan,
                [['nama' => "Tunjangan Presensi ({$hariHadir} hari x Rp " . number_format($tarifHadir, 0, ',', '.') . ')', 'nominal' => $tunjanganPresensi]],
                $pegawai->tipe_pegawai === 'dosen'
                    ? [['nama' => "Honor Mengajar SKS ({$totalSks} SKS disetujui)", 'nominal' => $honorSks]]
                    : [],
                $detailTunjanganLain
            ),
            'potongan' => array_merge(
                $potonganTerlambat > 0 ? [['nama' => "Potongan Terlambat ({$jumlahTerlambat}x)", 'nominal' => $potonganTerlambat]] : [],
                $potonganAlpa > 0 ? [['nama' => "Potongan Alpa ({$jumlahAlpa} hari)", 'nominal' => $potonganAlpa]] : [],
                $detailPotonganLain
            ),
        ];

        return [
            'is_snapshot' => false,
            'status_penggajian' => 'estimasi',
            'hari_hadir' => $hariHadir,
            'jumlah_terlambat' => $jumlahTerlambat,
            'jumlah_alpa' => $jumlahAlpa,
            'total_sks' => $totalSks,
            'gaji_pokok' => $gajiPokok,
            'tunjangan_jabatan' => $tunjanganJabatan,
            'tunjangan_presensi' => $tunjanganPresensi,
            'honor_sks' => $honorSks,
            'tunjangan_lain' => $tunjanganLain,
            'total_potongan' => $totalPotongan,
            'total_diterima' => $totalDiterima,
            'rincian' => $rincian,
        ];
    }
}
