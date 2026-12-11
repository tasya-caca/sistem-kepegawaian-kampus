<?php

namespace App\Services;

use App\Exceptions\KomponenGajiTidakLengkapException;
use App\Models\BebanMengajar;
use App\Models\KomponenGaji;
use App\Models\Pegawai;
use App\Models\Pengaturan;
use App\Models\Presensi;
use App\Models\SlipGaji;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SalaryCalculatorService
{
    /**
     * Petakan bulan & tahun kalender ke semester dan tahun akademik (dapat dikonfigurasi di tabel pengaturan).
     * Default kalender akademik Unika:
     * - Agustus s.d. Desember = gasal TA tahun/tahun+1
     * - Januari = gasal TA tahun-1/tahun
     * - Februari s.d. Juli = genap TA tahun-1/tahun
     *
     * @return array{semester: string, tahun_akademik: string}
     */
    public static function resolveAkademikPeriod(int $bulan, int $tahun): array
    {
        $rawConfig = Pengaturan::getValue('kalender_semester_json');
        $config = is_string($rawConfig) ? json_decode($rawConfig, true) : null;

        $gasalAwal = is_array($config['gasal_awal'] ?? null)
            ? array_map('intval', $config['gasal_awal'])
            : [8, 9, 10, 11, 12];
        $gasalAkhir = is_array($config['gasal_akhir'] ?? null)
            ? array_map('intval', $config['gasal_akhir'])
            : [1];
        $genap = is_array($config['genap'] ?? null)
            ? array_map('intval', $config['genap'])
            : [2, 3, 4, 5, 6, 7];

        if (in_array($bulan, $gasalAwal, true)) {
            return [
                'semester' => 'gasal',
                'tahun_akademik' => "{$tahun}/" . ($tahun + 1),
            ];
        }

        if (in_array($bulan, $gasalAkhir, true)) {
            return [
                'semester' => 'gasal',
                'tahun_akademik' => ($tahun - 1) . "/{$tahun}",
            ];
        }

        if (in_array($bulan, $genap, true)) {
            return [
                'semester' => 'genap',
                'tahun_akademik' => ($tahun - 1) . "/{$tahun}",
            ];
        }

        return [
            'semester' => 'pendek',
            'tahun_akademik' => ($tahun - 1) . "/{$tahun}",
        ];
    }

    /**
     * Hitung rincian gaji pegawai untuk periode bulan & tahun tertentu dalam bilangan bulat rupiah.
     *
     * @param  Collection<int, KomponenGaji>|null  $komponenAktif
     * @param  Collection<int, Presensi>|null  $presensiCollection
     * @return array<string, mixed>
     */
    public function calculateForPegawai(
        Pegawai $pegawai,
        int $bulan,
        int $tahun,
        bool $preferSnapshot = true,
        ?Collection $komponenAktif = null,
        ?Collection $presensiCollection = null,
        ?int $totalSksDisetujui = null,
    ): array {
        if ($preferSnapshot) {
            $snapshot = SlipGaji::with('penggajian')
                ->where('pegawai_id', $pegawai->id)
                ->whereHas('penggajian', fn ($q) => $q->where('bulan', $bulan)->where('tahun', $tahun))
                ->first();

            if ($snapshot) {
                $rincian = $snapshot->rincian_json ?? [];
                $melebihi = (bool) ($snapshot->potongan_melebihi_pendapatan ?? ($rincian['potongan_melebihi_pendapatan'] ?? false));

                return [
                    'is_snapshot' => true,
                    'status_penggajian' => $snapshot->penggajian->status,
                    'hari_hadir' => (int) $snapshot->hari_hadir,
                    'jumlah_terlambat' => (int) $snapshot->jumlah_terlambat,
                    'jumlah_alpa' => (int) $snapshot->jumlah_alpa,
                    'total_sks' => (int) $snapshot->total_sks,
                    'gaji_pokok' => $this->toRupiahInt($snapshot->gaji_pokok),
                    'tunjangan_jabatan' => $this->toRupiahInt($snapshot->tunjangan_jabatan),
                    'tunjangan_presensi' => $this->toRupiahInt($snapshot->tunjangan_presensi),
                    'honor_sks' => $this->toRupiahInt($snapshot->honor_sks),
                    'tunjangan_lain' => $this->toRupiahInt($snapshot->tunjangan_lain),
                    'total_potongan' => $this->toRupiahInt($snapshot->total_potongan),
                    'total_diterima' => $this->toRupiahInt($snapshot->total_diterima),
                    'potongan_melebihi_pendapatan' => $melebihi,
                    'rincian' => $rincian,
                ];
            }
        }

        $pegawai->loadMissing(['jabatans', 'unitKerja']);
        $komponenAktif = $komponenAktif ?? KomponenGaji::where('is_aktif', true)->get();

        // Validasi semua komponen wajib sebelum menghitung (tanpa hardcode atau fallback lintas golongan)
        $komponenKurang = [];

        // 1. Gaji Pokok: (a) cocok golongan (+ status jika dispesifikkan), atau (b) golongan NULL & status_kepegawaian sama
        $gajiPokokKomp = $this->resolveGajiPokokComponent($komponenAktif, $pegawai);
        if (! $gajiPokokKomp) {
            $golLabel = $pegawai->golongan ?: 'tanpa golongan';
            $komponenKurang[] = "Gaji Pokok (Golongan {$golLabel} / Status {$pegawai->status_kepegawaian})";
        }

        $presensiKomp = $komponenAktif->where('kategori', 'tunjangan_presensi')->first();
        if (! $presensiKomp) {
            $komponenKurang[] = 'Tunjangan Presensi (tunjangan_presensi)';
        }

        $honorSksKomp = null;
        if ($pegawai->tipe_pegawai === 'dosen') {
            $honorSksKomp = $komponenAktif->where('kategori', 'honor_sks')->first();
            if (! $honorSksKomp) {
                $komponenKurang[] = 'Tarif Honor SKS (honor_sks)';
            }
        }

        $potTerlambatKomp = $komponenAktif->where('kategori', 'potongan_terlambat')->first();
        if (! $potTerlambatKomp) {
            $komponenKurang[] = 'Potongan Terlambat (potongan_terlambat)';
        }

        $potAlpaKomp = $komponenAktif->where('kategori', 'potongan_alpa')->first();
        if (! $potAlpaKomp) {
            $komponenKurang[] = 'Potongan Alpa (potongan_alpa)';
        }

        if (! empty($komponenKurang)) {
            throw new KomponenGajiTidakLengkapException($pegawai, $komponenKurang);
        }

        $gajiPokok = $this->toRupiahInt($gajiPokokKomp->nominal);

        // 2. Tunjangan Jabatan aktif (mendukung rangkap jabatan)
        $tunjanganJabatan = 0;
        $detailJabatan = [];
        foreach ($pegawai->jabatans as $jab) {
            $kompJab = $komponenAktif
                ->where('kategori', 'tunjangan_jabatan')
                ->firstWhere('jabatan_id', $jab->id);
            $nom = $this->toRupiahInt($kompJab ? $kompJab->nominal : $jab->tunjangan_default);
            $tunjanganJabatan += $nom;
            $detailJabatan[] = [
                'nama' => 'Tunjangan Jabatan: ' . $jab->nama,
                'nominal' => $nom,
            ];
        }

        // 3. Rekap Presensi pada bulan & tahun terkait memakai whereBetween (memanfaatkan index tanggal)
        $awalBulan = Carbon::create($tahun, $bulan, 1)->startOfMonth()->toDateString();
        $akhirBulan = Carbon::create($tahun, $bulan, 1)->endOfMonth()->toDateString();

        $rekapPresensi = $presensiCollection ?? Presensi::where('pegawai_id', $pegawai->id)
            ->whereBetween('tanggal', [$awalBulan, $akhirBulan])
            ->get();

        $hariHadir = $rekapPresensi->whereIn('status', ['hadir', 'terlambat'])->count();
        $jumlahTerlambat = $rekapPresensi->where('status', 'terlambat')->count();
        $jumlahAlpa = $rekapPresensi->where('status', 'alpa')->count();

        $tarifHadir = $this->toRupiahInt($presensiKomp->nominal);
        $tunjanganPresensi = $hariHadir * $tarifHadir;

        // 4. Honor SKS (khusus dosen dari beban mengajar yang disetujui sesuai kalender semester)
        $totalSks = 0;
        $honorSks = 0;
        if ($pegawai->tipe_pegawai === 'dosen') {
            $periodeAkademik = self::resolveAkademikPeriod($bulan, $tahun);

            $totalSks = $totalSksDisetujui ?? (int) BebanMengajar::where('pegawai_id', $pegawai->id)
                ->where('semester', $periodeAkademik['semester'])
                ->where('tahun_akademik', $periodeAkademik['tahun_akademik'])
                ->where('status_verifikasi', 'disetujui')
                ->where(function ($q) use ($akhirBulan) {
                    $q->whereNull('tanggal_mulai')
                        ->orWhere('tanggal_mulai', '<=', $akhirBulan);
                })
                ->where(function ($q) use ($awalBulan) {
                    $q->whereNull('tanggal_selesai')
                        ->orWhere('tanggal_selesai', '>=', $awalBulan);
                })
                ->sum('sks');

            $tarifSks = $this->toRupiahInt($honorSksKomp->nominal);
            $honorSks = $totalSks * $tarifSks;
        }

        // 5. Tunjangan Lain
        $tunjanganLain = 0;
        $detailTunjanganLain = [];
        foreach ($komponenAktif->where('kategori', 'tunjangan_lain') as $kLain) {
            $nom = $this->toRupiahInt($kLain->nominal);
            $tunjanganLain += $nom;
            $detailTunjanganLain[] = [
                'nama' => $kLain->nama,
                'nominal' => $nom,
            ];
        }

        // 6. Potongan (Terlambat, Alpa, & Potongan Tetap/Persen)
        $tarifPotTerlambat = $this->toRupiahInt($potTerlambatKomp->nominal);
        $tarifPotAlpa = $this->toRupiahInt($potAlpaKomp->nominal);

        $potonganTerlambat = $jumlahTerlambat * $tarifPotTerlambat;
        $potonganAlpa = $jumlahAlpa * $tarifPotAlpa;

        $potonganLainTotal = 0;
        $detailPotonganLain = [];
        foreach ($komponenAktif->where('kategori', 'potongan_lain') as $kPot) {
            $nom = $kPot->satuan === 'persen'
                ? $this->toRupiahInt($gajiPokok * ((float) $kPot->nominal / 100))
                : $this->toRupiahInt($kPot->nominal);
            $potonganLainTotal += $nom;
            $detailPotonganLain[] = [
                'nama' => $kPot->nama . ($kPot->satuan === 'persen' ? " ({$kPot->nominal}%)" : ''),
                'nominal' => $nom,
            ];
        }

        $totalPotongan = $potonganTerlambat + $potonganAlpa + $potonganLainTotal;
        $totalPendapatan = $gajiPokok + $tunjanganJabatan + $tunjanganPresensi + $honorSks + $tunjanganLain;
        $potonganMelebihiPendapatan = $totalPotongan > $totalPendapatan;
        $selisihDefisit = $potonganMelebihiPendapatan ? ($totalPotongan - $totalPendapatan) : 0;
        $totalDiterima = max(0, $totalPendapatan - $totalPotongan);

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
            'potongan_melebihi_pendapatan' => $potonganMelebihiPendapatan,
            'selisih_defisit' => $selisihDefisit,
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
            'potongan_melebihi_pendapatan' => $potonganMelebihiPendapatan,
            'selisih_defisit' => $selisihDefisit,
            'rincian' => $rincian,
        ];
    }

    /**
     * Cocokkan gaji pokok hanya berdasarkan golongan yang sesuai atau status kepegawaian dengan golongan NULL.
     *
     * @param  Collection<int, KomponenGaji>  $komponenAktif
     */
    protected function resolveGajiPokokComponent(Collection $komponenAktif, Pegawai $pegawai): ?KomponenGaji
    {
        $gajiPokokList = $komponenAktif->where('kategori', 'gaji_pokok');

        if (! empty($pegawai->golongan)) {
            $cocokGolDanStatus = $gajiPokokList->first(
                fn (KomponenGaji $k) => ! empty($k->golongan)
                    && strcasecmp($k->golongan, $pegawai->golongan) === 0
                    && $k->status_kepegawaian === $pegawai->status_kepegawaian
            );
            if ($cocokGolDanStatus) {
                return $cocokGolDanStatus;
            }

            $cocokGolUmum = $gajiPokokList->first(
                fn (KomponenGaji $k) => ! empty($k->golongan)
                    && strcasecmp($k->golongan, $pegawai->golongan) === 0
                    && empty($k->status_kepegawaian)
            );
            if ($cocokGolUmum) {
                return $cocokGolUmum;
            }
        }

        return $gajiPokokList->first(
            fn (KomponenGaji $k) => empty($k->golongan)
                && $k->status_kepegawaian === $pegawai->status_kepegawaian
        );
    }

    protected function toRupiahInt(int|float|string|null $value): int
    {
        return (int) round((float) ($value ?? 0), 0, PHP_ROUND_HALF_UP);
    }
}
