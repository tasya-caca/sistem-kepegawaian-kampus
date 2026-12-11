<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\BebanMengajar;
use App\Models\JadwalShift;
use App\Models\JenisCuti;
use App\Models\KalenderLibur;
use App\Models\KomponenGaji;
use App\Models\MataKuliah;
use App\Models\Notifikasi;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\Pengaturan;
use App\Models\Penggajian;
use App\Models\Pengumuman;
use App\Models\Presensi;
use App\Models\SlipGaji;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\SalaryCalculatorService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class OperasionalAndPayrollSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Pengaturan Sistem
        $pengaturans = [
            ['nama_institusi', 'Universitas Katolik Soegijapranata', 'umum', 'Nama Institusi'],
            ['alamat_institusi', 'Jl. Pawiyatan Luhur IV/1, Bendan Duwur, Semarang 50234', 'umum', 'Alamat Kampus'],
            ['telepon_institusi', '(024) 8441555', 'umum', 'Telepon Resmi'],
            ['jam_masuk_kerja', '08:00', 'presensi', 'Jam Masuk Standar'],
            ['jam_pulang_kerja', '16:30', 'presensi', 'Jam Pulang Standar'],
            ['toleransi_terlambat_menit', '15', 'presensi', 'Toleransi Terlambat (Menit)'],
            ['toleransi_lembur_menit', '30', 'presensi', 'Ambang Lembur Setelah Jam Pulang (Menit)'],
            ['tahun_akademik_aktif', '2026/2027', 'akademik', 'Tahun Akademik Aktif'],
            ['semester_aktif', 'gasal', 'akademik', 'Semester Berjalan'],
            ['kalender_semester_json', '{"gasal_awal":[8,9,10,11,12],"gasal_akhir":[1],"genap":[2,3,4,5,6,7]}', 'akademik', 'Pemetaan Bulan ke Semester (JSON)'],
        ];

        foreach ($pengaturans as $p) {
            Pengaturan::updateOrCreate(['kunci' => $p[0]], [
                'nilai' => $p[1],
                'grup' => $p[2],
                'label' => $p[3],
            ]);
        }

        // 2. Jenis Cuti & Kalender Libur
        $jenisCutis = [
            ['CT', 'Cuti Tahunan', 12, true, false, 'Hak cuti tahunan pegawai tetap dan kontrak (12 hari/tahun).'],
            ['CS', 'Cuti Sakit', 14, false, true, 'Wajib melampirkan surat keterangan dokter/poliklinik.'],
            ['CM', 'Cuti Melahirkan', 90, false, true, 'Cuti melahirkan khusus pegawai perempuan (3 bulan).'],
            ['IZ', 'Izin Penting / Dinas', 6, true, false, 'Izin keperluan keluarga mendesak atau tugas seminar.'],
            ['CB', 'Cuti Studi / Sabbatical', 30, false, true, 'Izin tugas belajar atau riset akademik.'],
        ];

        foreach ($jenisCutis as $jc) {
            JenisCuti::updateOrCreate(['kode' => $jc[0]], [
                'nama' => $jc[1],
                'kuota_tahunan' => $jc[2],
                'potong_kuota' => $jc[3],
                'perlu_lampiran' => $jc[4],
                'keterangan' => $jc[5],
            ]);
        }

        $liburs = [
            ['2026-12-25', 'Hari Raya Natal', 'nasional'],
            ['2026-12-26', 'Cuti Bersama Natal', 'cuti_bersama'],
            ['2027-01-01', 'Tahun Baru Masehi', 'nasional'],
            ['2026-11-24', 'Dies Natalis Unika Soegijapranata', 'kampus'],
        ];
        foreach ($liburs as $l) {
            KalenderLibur::updateOrCreate(['tanggal' => $l[0]], ['nama' => $l[1], 'jenis' => $l[2]]);
        }

        // 3. Komponen Gaji
        $komponenData = [
            ['GP-4D', 'Gaji Pokok Golongan IV/d', 'pendapatan', 'gaji_pokok', 'IV/d', 'tetap', 7200000, 'tetap'],
            ['GP-4C', 'Gaji Pokok Golongan IV/c', 'pendapatan', 'gaji_pokok', 'IV/c', 'tetap', 6500000, 'tetap'],
            ['GP-4B', 'Gaji Pokok Golongan IV/b', 'pendapatan', 'gaji_pokok', 'IV/b', 'tetap', 6000000, 'tetap'],
            ['GP-4A', 'Gaji Pokok Golongan IV/a', 'pendapatan', 'gaji_pokok', 'IV/a', 'tetap', 5500000, 'tetap'],
            ['GP-3D', 'Gaji Pokok Golongan III/d', 'pendapatan', 'gaji_pokok', 'III/d', 'tetap', 5000000, 'tetap'],
            ['GP-3C', 'Gaji Pokok Golongan III/c', 'pendapatan', 'gaji_pokok', 'III/c', 'tetap', 4600000, 'tetap'],
            ['GP-3B', 'Gaji Pokok Golongan III/b', 'pendapatan', 'gaji_pokok', 'III/b', 'tetap', 4200000, 'tetap'],
            ['GP-3A', 'Gaji Pokok Golongan III/a', 'pendapatan', 'gaji_pokok', 'III/a', 'tetap', 3800000, 'tetap'],
            ['GP-2B', 'Gaji Pokok Golongan II/b', 'pendapatan', 'gaji_pokok', 'II/b', null, 3100000, 'tetap'],
            ['GP-KON', 'Gaji Pokok Pegawai Kontrak', 'pendapatan', 'gaji_pokok', null, 'kontrak', 3300000, 'tetap'],
            ['GP-DTT', 'Gaji Pokok Dosen Tidak Tetap', 'pendapatan', 'gaji_pokok', null, 'tidak_tetap', 2800000, 'tetap'],
            ['TJ-PRES', 'Tunjangan Kehadiran Harian', 'pendapatan', 'tunjangan_presensi', null, null, 35000, 'per_hari'],
            ['HN-SKS', 'Tarif Honor Mengajar per SKS', 'pendapatan', 'honor_sks', null, null, 150000, 'per_sks'],
            ['TJ-KSR', 'Tunjangan Kesejahteraan Kampus', 'pendapatan', 'tunjangan_lain', null, null, 350000, 'tetap'],
            ['POT-TELAT', 'Potongan Keterlambatan', 'potongan', 'potongan_terlambat', null, null, 15000, 'per_kejadian'],
            ['POT-ALPA', 'Potongan Ketidakhadiran (Alpa)', 'potongan', 'potongan_alpa', null, null, 100000, 'per_kejadian'],
            ['POT-BPJS', 'Iuran BPJS Kesehatan & Ketenagakerjaan', 'potongan', 'potongan_lain', null, null, 3, 'persen'],
        ];

        foreach ($komponenData as $k) {
            KomponenGaji::updateOrCreate(['kode' => $k[0]], [
                'nama' => $k[1],
                'jenis' => $k[2],
                'kategori' => $k[3],
                'golongan' => $k[4],
                'status_kepegawaian' => $k[5],
                'nominal' => $k[6],
                'satuan' => $k[7],
                'is_aktif' => true,
            ]);
        }

        $allPegawai = Pegawai::with('user')->get();
        $today = now();
        $startDate = $today->copy()->subMonths(2)->startOfMonth();
        $endDate = $today->copy()->subDay();

        // 4. Data Presensi 3 Bulan Terakhir (bulan -2, bulan -1, dan bulan berjalan sampai kemarin)
        $presensiBatch = [];
        foreach ($allPegawai as $peg) {
            $cursor = $startDate->copy();
            while ($cursor->lte($endDate)) {
                if (! $cursor->isWeekend()) {
                    $rand = crc32($peg->nip . $cursor->format('Ymd')) % 100;
                    $status = 'hadir';
                    $menitTelat = 0;
                    $jamMasuk = $cursor->copy()->setTime(7, 45 + ($rand % 15), 10);
                    $jamKeluar = $cursor->copy()->setTime(16, 30 + ($rand % 20), 0);

                    if ($rand >= 82 && $rand < 92) {
                        $status = 'terlambat';
                        $menitTelat = 16 + ($rand % 25);
                        $jamMasuk = $cursor->copy()->setTime(8, $menitTelat, 0);
                    } elseif ($rand >= 92 && $rand < 96) {
                        $status = 'izin';
                        $jamMasuk = null;
                        $jamKeluar = null;
                    } elseif ($rand >= 96 && $rand < 98) {
                        $status = 'sakit';
                        $jamMasuk = null;
                        $jamKeluar = null;
                    } elseif ($rand >= 98) {
                        $status = 'alpa';
                        $jamMasuk = null;
                        $jamKeluar = null;
                    }

                    $presensiBatch[] = [
                        'pegawai_id' => $peg->id,
                        'tanggal' => $cursor->format('Y-m-d'),
                        'jam_masuk' => $jamMasuk?->format('Y-m-d H:i:s'),
                        'jam_keluar' => $jamKeluar?->format('Y-m-d H:i:s'),
                        'status' => $status,
                        'menit_terlambat' => $menitTelat,
                        'keterangan' => match ($status) {
                            'hadir' => 'Presensi tepat waktu',
                            'terlambat' => "Terlambat {$menitTelat} menit",
                            'izin' => 'Izin keperluan resmi',
                            'sakit' => 'Sakit dengan keterangan',
                            default => 'Tanpa keterangan',
                        },
                        'ip_address' => '127.0.0.1',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                $cursor->addDay();
            }
        }

        // Insert dalam chunk agar cepat dan anti-duplicate
        if (Presensi::count() === 0) {
            foreach (array_chunk($presensiBatch, 500) as $chunk) {
                Presensi::insert($chunk);
            }
        }

        // 5. Data Pengajuan Cuti (berbagai status: menunggu, disetujui, ditolak)
        $ctTahunan = JenisCuti::where('kode', 'CT')->first();
        $ctSakit = JenisCuti::where('kode', 'CS')->first();
        $ctIzin = JenisCuti::where('kode', 'IZ')->first();
        $aulia = Pegawai::where('nip', '199208152020122001')->first();
        $kaprodiSi = Pegawai::where('nip', '198405102012081001')->first();

        if ($aulia && PengajuanCuti::count() === 0) {
            PengajuanCuti::create([
                'pegawai_id' => $aulia->id,
                'jenis_cuti_id' => $ctTahunan->id,
                'tanggal_mulai' => $today->copy()->subDays(18)->format('Y-m-d'),
                'tanggal_selesai' => $today->copy()->subDays(17)->format('Y-m-d'),
                'jumlah_hari' => 2,
                'alasan' => 'Acara wisuda keluarga di luar kota',
                'status' => 'disetujui',
                'disetujui_oleh' => $kaprodiSi?->user_id,
                'tanggal_persetujuan' => $today->copy()->subDays(19),
                'catatan_atasan' => 'Disetujui. Jadwal kuliah sudah dikoordinasikan.',
            ]);

            PengajuanCuti::create([
                'pegawai_id' => $aulia->id,
                'jenis_cuti_id' => $ctIzin->id,
                'tanggal_mulai' => $today->copy()->addDays(5)->format('Y-m-d'),
                'tanggal_selesai' => $today->copy()->addDays(6)->format('Y-m-d'),
                'jumlah_hari' => 2,
                'alasan' => 'Pemakalah Seminar Nasional Sistem Informasi di Yogyakarta',
                'status' => 'menunggu',
            ]);

            foreach ($allPegawai->where('atasan_id', $kaprodiSi?->id)->take(3) as $idx => $bawahan) {
                if ($bawahan->id === $aulia->id) {
                    continue;
                }
                PengajuanCuti::create([
                    'pegawai_id' => $bawahan->id,
                    'jenis_cuti_id' => $idx % 2 === 0 ? $ctTahunan->id : $ctSakit->id,
                    'tanggal_mulai' => $today->copy()->addDays(3 + $idx)->format('Y-m-d'),
                    'tanggal_selesai' => $today->copy()->addDays(4 + $idx)->format('Y-m-d'),
                    'jumlah_hari' => 2,
                    'alasan' => $idx % 2 === 0 ? 'Keperluan keluarga mendesak' : 'Pemulihan kesehatan pasca rawat jalan',
                    'status' => 'menunggu',
                ]);
            }

            // Contoh ditolak
            $pegRandom = $allPegawai->where('tipe_pegawai', 'tendik')->skip(2)->first();
            if ($pegRandom) {
                PengajuanCuti::create([
                    'pegawai_id' => $pegRandom->id,
                    'jenis_cuti_id' => $ctTahunan->id,
                    'tanggal_mulai' => $today->copy()->subDays(8)->format('Y-m-d'),
                    'tanggal_selesai' => $today->copy()->subDays(6)->format('Y-m-d'),
                    'jumlah_hari' => 3,
                    'alasan' => 'Liburan pribadi saat periode UTS',
                    'status' => 'ditolak',
                    'disetujui_oleh' => $pegRandom->atasan?->user_id,
                    'tanggal_persetujuan' => $today->copy()->subDays(9),
                    'catatan_atasan' => 'Mohon ajukan setelah masa pekan ujian selesai.',
                ]);
            }
        }

        // 6. Master Mata Kuliah & Beban Mengajar Dosen (SKS) disesuaikan per Prodi, Fakultas & Jabatan
        $catalog = $this->courseCatalog();
        $unitByKode = UnitKerja::pluck('id', 'kode');
        $mkIdByKode = [];

        foreach ($catalog as $kodeUnit => $mks) {
            $unitId = $unitByKode[$kodeUnit] ?? null;
            if (! $unitId) {
                continue;
            }
            foreach ($mks as $mk) {
                $mkModel = MataKuliah::updateOrCreate(['kode_mk' => $mk[0]], [
                    'unit_kerja_id' => $unitId,
                    'nama_mk' => $mk[1],
                    'sks' => $mk[2],
                    'semester_rekomendasi' => 'fleksibel',
                    'is_aktif' => true,
                ]);
                $mkIdByKode[$mk[0]] = $mkModel->id;
            }
        }

        // Tambahan pilihan MK resmi di prodi contoh agar tersedia pilihan MK baru untuk diambil dosen
        foreach ([
            ['FIKOM-SI', 'SI-408', 'Kecerdasan Bisnis & Analitik Data', 3],
            ['FPSI-PSI', 'PSI-405', 'Psikologi Pendidikan & Bimbingan', 3],
        ] as $extra) {
            if (isset($unitByKode[$extra[0]])) {
                $mkExtra = MataKuliah::updateOrCreate(['kode_mk' => $extra[1]], [
                    'unit_kerja_id' => $unitByKode[$extra[0]],
                    'nama_mk' => $extra[2],
                    'sks' => $extra[3],
                    'semester_rekomendasi' => 'fleksibel',
                    'is_aktif' => true,
                ]);
                $mkIdByKode[$extra[1]] = $mkExtra->id;
            }
        }

        if (BebanMengajar::count() === 0) {
            $bulanIni = (int) $today->format('n');
            $tahunIni = (int) $today->format('Y');
            $periodeAktif = SalaryCalculatorService::resolveAkademikPeriod($bulanIni, $tahunIni);
            $semAktif = $periodeAktif['semester'];
            $taAktif = $periodeAktif['tahun_akademik'];

            $bulanLalu = $today->copy()->subMonth();
            $periodeLaluSem = SalaryCalculatorService::resolveAkademikPeriod((int) $bulanLalu->format('n'), (int) $bulanLalu->format('Y'));
            $semLalu = $periodeLaluSem['semester'];
            $taLalu = $periodeLaluSem['tahun_akademik'];

            $dosens = Pegawai::with(['unitKerja.parent', 'jabatans', 'atasan'])
                ->where('tipe_pegawai', 'dosen')
                ->where('is_aktif', true)
                ->orderBy('id')
                ->get();

            foreach ($dosens as $urutan => $dosen) {
                $daftarMkDosen = $this->resolveCoursesForDosen($dosen, $urutan, $catalog);
                $verifikatorId = $dosen->atasan?->user_id ?? $kaprodiSi?->user_id;

                foreach ($daftarMkDosen as $idx => $mk) {
                    $statusVerif = ($dosen->id === $aulia?->id && $idx === count($daftarMkDosen) - 1) ? 'menunggu' : 'disetujui';
                    $mkId = $mkIdByKode[$mk[0]] ?? null;
                    BebanMengajar::create([
                        'pegawai_id' => $dosen->id,
                        'mata_kuliah_id' => $mkId,
                        'tahun_akademik' => $taAktif,
                        'semester' => $semAktif,
                        'kode_mk' => $mk[0],
                        'nama_mk' => $mk[1],
                        'sks' => $mk[2],
                        'kelas' => $mk[3],
                        'status_verifikasi' => $statusVerif,
                        'diverifikasi_oleh' => $statusVerif === 'disetujui' ? $verifikatorId : null,
                    ]);

                    if ($taLalu !== $taAktif || $semLalu !== $semAktif) {
                        BebanMengajar::create([
                            'pegawai_id' => $dosen->id,
                            'mata_kuliah_id' => $mkId,
                            'tahun_akademik' => $taLalu,
                            'semester' => $semLalu,
                            'kode_mk' => $mk[0],
                            'nama_mk' => $mk[1],
                            'sks' => $mk[2],
                            'kelas' => $mk[3],
                            'status_verifikasi' => 'disetujui',
                            'diverifikasi_oleh' => $verifikatorId,
                        ]);
                    }
                }
            }
        }

        // 7. Satu Periode Penggajian Bulan Lalu yang Sudah Dirilis (Snapshot)
        $periodeLalu = $today->copy()->subMonth();
        $bulanPayroll = (int) $periodeLalu->format('n');
        $tahunPayroll = (int) $periodeLalu->format('Y');
        $adminPayrollUser = User::where('nip_nidn', '199003202017042001')->first();

        if (! Penggajian::where('bulan', $bulanPayroll)->where('tahun', $tahunPayroll)->exists()) {
            $calculator = new SalaryCalculatorService();

            $penggajian = Penggajian::create([
                'bulan' => $bulanPayroll,
                'tahun' => $tahunPayroll,
                'status' => 'draft',
                'diproses_oleh' => $adminPayrollUser?->id,
            ]);

            $totalAnggaran = 0;
            foreach ($allPegawai as $peg) {
                $peg->loadMissing(['unitKerja', 'jabatans']);
                $calc = $calculator->calculateForPegawai($peg, $bulanPayroll, $tahunPayroll, false);

                SlipGaji::create([
                    'penggajian_id' => $penggajian->id,
                    'pegawai_id' => $peg->id,
                    'nip_snapshot' => $peg->nip,
                    'nama_snapshot' => $peg->nama_bergelar,
                    'unit_snapshot' => $peg->unitKerja->nama,
                    'jabatan_snapshot' => $peg->ringkasan_jabatan,
                    'tipe_pegawai_snapshot' => $peg->tipe_pegawai,
                    'hari_hadir' => $calc['hari_hadir'],
                    'jumlah_terlambat' => $calc['jumlah_terlambat'],
                    'jumlah_alpa' => $calc['jumlah_alpa'],
                    'total_sks' => $calc['total_sks'],
                    'gaji_pokok' => $calc['gaji_pokok'],
                    'tunjangan_jabatan' => $calc['tunjangan_jabatan'],
                    'tunjangan_presensi' => $calc['tunjangan_presensi'],
                    'honor_sks' => $calc['honor_sks'],
                    'tunjangan_lain' => $calc['tunjangan_lain'],
                    'total_potongan' => $calc['total_potongan'],
                    'total_diterima' => $calc['total_diterima'],
                    'potongan_melebihi_pendapatan' => $calc['potongan_melebihi_pendapatan'],
                    'rincian_json' => $calc['rincian'],
                ]);

                $totalAnggaran += $calc['total_diterima'];
            }

            $penggajian->update([
                'total_pegawai' => $allPegawai->count(),
                'total_anggaran' => $totalAnggaran,
                'status' => 'locked',
                'locked_at' => now()->subDays(5),
            ]);

            \App\Observers\PenggajianObserver::allowTransition(function () use ($penggajian) {
                $penggajian->update([
                    'status' => 'released',
                    'released_at' => now()->subDays(4),
                ]);
            });
        }

        // 8. Pengumuman Internal, Notifikasi, Audit Log & Jadwal Shift Satpam
        $adminSdmUser = User::where('nip_nidn', '198902142016032001')->first();
        if (Pengumuman::count() === 0) {
            Pengumuman::create([
                'judul' => 'Edaran Rektorat: Pemutakhiran Data BKD & Beban Mengajar Semester Gasal',
                'isi' => 'Seluruh dosen Unika Soegijapranata dimohon melengkapi dan memverifikasikan beban SKS mengajar melalui portal SIMPEG sebelum akhir bulan untuk keperluan perhitungan honor SKS dan pelaporan BKD.',
                'kategori' => 'akademik',
                'prioritas' => 'penting',
                'tanggal_terbit' => $today->copy()->subDays(3)->format('Y-m-d'),
                'dibuat_oleh' => $adminSdmUser?->id,
                'is_aktif' => true,
            ]);
            Pengumuman::create([
                'judul' => 'Rilis Slip Gaji Periode ' . $periodeLalu->translatedFormat('F Y'),
                'isi' => 'Biro Administrasi Keuangan (BAK) telah merilis slip gaji resmi periode bulan lalu. Seluruh pegawai dapat mengunduh slip gaji PDF melalui menu Slip Gaji Saya.',
                'kategori' => 'keuangan',
                'prioritas' => 'normal',
                'tanggal_terbit' => $today->copy()->subDays(2)->format('Y-m-d'),
                'dibuat_oleh' => $adminPayrollUser?->id,
                'is_aktif' => true,
            ]);
            Pengumuman::create([
                'judul' => 'Pemeriksaan Kesehatan Berkala Civitas di Poliklinik Unika',
                'isi' => 'Poliklinik Universitas membuka layanan pemeriksaan kesehatan tahunan gratis bagi dosen dan tendik setiap hari Selasa dan Kamis pukul 08.30 - 12.00 WIB di Gedung Mikael.',
                'kategori' => 'umum',
                'prioritas' => 'normal',
                'tanggal_terbit' => $today->copy()->subDay()->format('Y-m-d'),
                'dibuat_oleh' => $adminSdmUser?->id,
                'is_aktif' => true,
            ]);
        }

        if ($aulia?->user && Notifikasi::count() === 0) {
            Notifikasi::create([
                'user_id' => $aulia->user->id,
                'judul' => 'Slip Gaji Resmi Telah Dirilis',
                'pesan' => 'Slip gaji Anda untuk periode ' . $periodeLalu->translatedFormat('F Y') . ' sudah tersedia untuk diunduh (PDF).',
                'tipe' => 'sukses',
                'url' => '/slip-gaji',
            ]);
            Notifikasi::create([
                'user_id' => $aulia->user->id,
                'judul' => 'Pengajuan Cuti Tahunan Disetujui',
                'pesan' => 'Pengajuan Cuti Tahunan Anda selama 2 hari telah disetujui oleh Kaprodi Sistem Informasi.',
                'tipe' => 'info',
                'url' => '/cuti',
            ]);
        }

        if (AuditLog::count() === 0) {
            AuditLog::create([
                'user_id' => $adminPayrollUser?->id,
                'aksi' => 'RILIS_PENGGAJIAN',
                'model_type' => Penggajian::class,
                'model_id' => 1,
                'data_lama' => ['status' => 'draft'],
                'data_baru' => ['status' => 'released', 'periode' => $periodeLalu->format('Y-m')],
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Seeder/CLI',
                'created_at' => now()->subDays(4),
            ]);
        }

        // Jadwal Shift Satpam (BAU-KAM) untuk minggu ini
        $satpams = Pegawai::whereHas('unitKerja', fn ($q) => $q->where('kode', 'BAU-KAM'))->get();
        if ($satpams->isNotEmpty() && JadwalShift::count() === 0) {
            $shifts = ['pagi', 'siang', 'malam', 'libur'];
            $jamShift = [
                'pagi' => ['06:00', '14:00'],
                'siang' => ['14:00', '22:00'],
                'malam' => ['22:00', '06:00'],
                'libur' => [null, null],
            ];
            foreach ($satpams as $sIdx => $satpam) {
                for ($d = 0; $d < 7; $d++) {
                    $sh = $shifts[($sIdx + $d) % 4];
                    JadwalShift::create([
                        'pegawai_id' => $satpam->id,
                        'tanggal' => $today->copy()->startOfWeek()->addDays($d)->format('Y-m-d'),
                        'shift' => $sh,
                        'jam_mulai' => $jamShift[$sh][0],
                        'jam_selesai' => $jamShift[$sh][1],
                        'lokasi_pos' => $sIdx % 2 === 0 ? 'Gerbang Utama Bendan Duwur' : 'Pos Gedung Thomas Aquinas',
                    ]);
                }
            }
        }
    }

    /**
     * Tentukan daftar mata kuliah & jumlah SKS realistis sesuai unit kerja (prodi/fakultas)
     * serta peran struktural dosen (Rektor/Dekan/Kaprodi memiliki beban SKS lebih ringkas).
     *
     * @return array<int, array{0: string, 1: string, 2: int, 3: string}>
     */
    protected function resolveCoursesForDosen(Pegawai $dosen, int $urutan, array $catalog): array
    {
        $unitKode = $dosen->unitKerja?->kode ?? 'FIKOM-SI';
        $jabCodes = $dosen->jabatans->pluck('kode')->all();

        $pool = $catalog[$unitKode]
            ?? $catalog[$dosen->unitKerja?->parent?->kode ?? '']
            ?? $catalog['FIKOM-SI'];

        // Pimpinan universitas / Dekan: 2 MK (4-6 SKS)
        if (array_intersect($jabCodes, ['STR-REK', 'STR-WR', 'STR-DEKAN', 'STR-KABIRO'])) {
            return array_slice($pool, 0, min(2, count($pool)));
        }

        // Dosen Demo Aulia (FIKOM-SI) tetap mendapat seluruh 4 MK (3 disetujui + 1 menunggu)
        if ($dosen->nip === '199208152020122001') {
            return $pool;
        }

        // Kaprodi atau Dosen Tidak Tetap: 2-3 MK bervariasi sesuai urutan dosen
        $isKaprodiOrDtt = in_array('STR-KAPRODI', $jabCodes, true) || $dosen->status_kepegawaian === 'tidak_tetap';
        $targetCount = $isKaprodiOrDtt ? min(3, count($pool)) : count($pool);
        if (count($pool) > 3 && $isKaprodiOrDtt && ($urutan % 2 === 0)) {
            $targetCount = 2;
        }

        $selected = [];
        $poolCount = count($pool);
        $startOffset = $urutan % $poolCount;
        for ($i = 0; $i < $targetCount; $i++) {
            $item = $pool[($startOffset + $i) % $poolCount];
            if ($urutan % 2 === 1 && $item[3] === 'A') {
                $item[3] = 'B';
            }
            $selected[] = $item;
        }

        return $selected;
    }

    /**
     * Katalog Master Mata Kuliah per Unit/Prodi/Fakultas Unika Soegijapranata.
     *
     * @return array<string, array<int, array{0: string, 1: string, 2: int, 3: string}>>
     */
    protected function courseCatalog(): array
    {
        return [
            'REK' => [
                ['UNI-501', 'Kepemimpinan & Etika Akademik Unika', 2, 'A'],
                ['UNI-502', 'Tata Kelola Perguruan Tinggi', 2, 'B'],
            ],
            'LPPM' => [
                ['UNI-401', 'Metodologi Riset & Publikasi Ilmiah', 3, 'A'],
                ['UNI-402', 'Pengabdian Masyarakat Berkelanjutan', 2, 'A'],
            ],
            'LPM' => [
                ['UNI-403', 'Sistem Penjaminan Mutu Pendidikan Tinggi', 3, 'A'],
                ['UNI-404', 'Audit Mutu Akademik Internal', 2, 'B'],
            ],
            'LPMA' => [
                ['UNI-305', 'Pengembangan Kepemimpinan Mahasiswa', 3, 'A'],
                ['UNI-306', 'Psikologi Karier & Kewirausahaan', 2, 'A'],
            ],
            'FIKOM' => [
                ['FKM-401', 'Kapita Selekta Teknologi Informasi', 3, 'A'],
                ['FKM-404', 'Metodologi Penelitian Ilmu Komputer', 3, 'A'],
            ],
            'FIKOM-SI' => [
                ['SI-204', 'Manajemen Proyek Sistem Informasi', 3, 'A'],
                ['SI-301', 'Basis Data Terdistribusi', 3, 'B'],
                ['SI-305', 'Analisis & Desain Sistem Enterprise', 3, 'A'],
                ['SI-405', 'Tata Kelola & Audit TI', 2, '01'],
            ],
            'FIKOM-TI' => [
                ['TI-102', 'Algoritma & Pemrograman', 4, 'A'],
                ['TI-205', 'Struktur Data & Kompleksitas', 3, 'B'],
                ['TI-308', 'Kecerdasan Buatan & Pembelajaran Mesin', 3, 'A'],
                ['TI-401', 'Keamanan Jaringan Komputer', 2, '01'],
            ],
            'FIKOM-EC' => [
                ['EC-201', 'Strategi & Model Bisnis E-Commerce', 3, 'A'],
                ['EC-302', 'Pemasaran Digital & Analitik Pelanggan', 3, 'A'],
                ['EC-305', 'Sistem Pembayaran & Keamanan Transaksi', 2, 'B'],
            ],
            'FIKOM-GT' => [
                ['GT-202', 'Desain Mekanika & Narasi Game', 3, 'A'],
                ['GT-301', 'Pemrograman Grafis & Engine 3D', 4, 'A'],
                ['GT-306', 'Interaksi Manusia-Komputer dalam Game', 2, 'B'],
            ],
            'FIKOM-SIAK' => [
                ['AKSI-204', 'Sistem Informasi Akuntansi Terintegrasi', 3, 'A'],
                ['AKSI-301', 'Audit Sistem Informasi Keuangan', 3, 'A'],
                ['AKSI-304', 'Perencanaan Sumber Daya Perusahaan (ERP)', 2, 'B'],
            ],
            'FPSI' => [
                ['PSI-401', 'Etika Profesi & Kode Etik Psikologi', 2, 'A'],
                ['PSI-408', 'Seminar Psikologi Terapan', 3, 'A'],
            ],
            'FPSI-PSI' => [
                ['PSI-201', 'Psikologi Perkembangan Sepanjang Hayat', 3, 'A'],
                ['PSI-205', 'Psikologi Sosial & Perilaku Organisasi', 3, 'B'],
                ['PSI-304', 'Asesmen & Diagnostik Psikologi Klinis', 3, 'A'],
                ['PSI-307', 'Psikoterapi & Konseling Dasar', 2, 'B'],
                ['PSI-310', 'Metodologi Riset Kuantitatif Psikologi', 3, 'A'],
            ],
            'FEB' => [
                ['FEB-401', 'Etika Bisnis & Tata Kelola Korporat', 3, 'A'],
                ['FEB-403', 'Ekonomi Manajerial Lanjutan', 2, 'A'],
            ],
            'FEB-MJ' => [
                ['MJ-201', 'Manajemen Keuangan Perusahaan', 3, 'A'],
                ['MJ-302', 'Manajemen Pemasaran Stratejik', 3, 'B'],
                ['MJ-306', 'Manajemen Operasi & Rantai Pasok', 3, 'A'],
            ],
            'FEB-AK' => [
                ['AK-202', 'Akuntansi Keuangan Menengah', 3, 'A'],
                ['AK-304', 'Auditing & Asuransi', 3, 'A'],
                ['AK-308', 'Perpajakan Lanjutan', 2, 'B'],
            ],
            'FEB-MM' => [
                ['MM-501', 'Manajemen Strategik & Kepemimpinan', 3, 'A'],
                ['MM-504', 'Keuangan Korporat Strategis', 3, 'A'],
            ],
            'FBS' => [
                ['FBS-401', 'Kajian Budaya & Humaniora Kontemporer', 3, 'A'],
                ['FBS-403', 'Seminar Penulisan Ilmiah Bahasa Inggris', 2, 'A'],
            ],
            'FBS-SING' => [
                ['ING-202', 'Academic Reading & Writing', 3, 'A'],
                ['ING-304', 'English Linguistics & Semantics', 3, 'B'],
                ['ING-308', 'Translation & Interpreting Studies', 3, 'A'],
            ],
            'FTP' => [
                ['FTP-401', 'Sistem Jaminan Halal & Keamanan Pangan', 3, 'A'],
                ['FTP-404', 'Inovasi Produk Pangan Fungsional', 2, 'A'],
            ],
            'FTP-TP' => [
                ['TP-201', 'Kimia & Biokimia Pangan', 3, 'A'],
                ['TP-304', 'Mikrobiologi Pangan Industri', 3, 'B'],
                ['TP-308', 'Teknologi Pengolahan Pangan', 3, 'A'],
            ],
            'FT' => [
                ['FT-401', 'Manajemen Proyek & Rekayasa Nilai', 3, 'A'],
                ['FT-405', 'Etika Profesi Keteknikan', 2, 'A'],
            ],
            'FT-TS' => [
                ['TS-202', 'Mekanika Rekayasa & Struktur Beton', 3, 'A'],
                ['TS-304', 'Rekayasa Geoteknik & Pondasi', 3, 'B'],
                ['TS-309', 'Teknik Transportasi & Drainase Kota', 3, 'A'],
            ],
            'FT-TE' => [
                ['TE-201', 'Rangkaian Listrik & Elektronika', 3, 'A'],
                ['TE-301', 'Sistem Kendali & Otomasi Industri', 3, 'A'],
                ['TE-305', 'Konversi Energi & Elektronika Daya', 3, 'B'],
            ],
            'FHK' => [
                ['FHK-401', 'Filsafat Hukum & Etika Komunikasi', 3, 'A'],
                ['FHK-404', 'Hukum Media & Regulasi Penyiaran', 2, 'A'],
            ],
            'FHK-HK' => [
                ['HK-201', 'Hukum Perdata & Perikatan', 3, 'A'],
                ['HK-302', 'Hukum Pidana Khusus & Acara', 3, 'B'],
                ['HK-305', 'Hukum Siber & Transaksi Elektronik', 3, 'A'],
            ],
            'FHK-IK' => [
                ['IK-201', 'Teori Komunikasi & Opini Publik', 3, 'A'],
                ['IK-302', 'Komunikasi Massa & Jurnalistik Digital', 3, 'A'],
                ['IK-307', 'Hubungan Masyarakat Strategis', 3, 'B'],
            ],
            'FAD' => [
                ['FAD-401', 'Sejarah & Kritik Arsitektur Nusantara', 3, 'A'],
                ['FAD-403', 'Metode Perancangan Terpadu', 2, 'A'],
            ],
            'FAD-ARS' => [
                ['ARS-204', 'Studio Perancangan Arsitektur III', 4, 'A'],
                ['ARS-302', 'Fisika Bangunan & Arsitektur Hijau', 3, 'B'],
                ['ARS-306', 'Perkotaan & Tata Ruang Berkelanjutan', 2, 'A'],
            ],
            'FAD-DKV' => [
                ['DKV-202', 'Tipografi & Desain Identitas Visual', 3, 'A'],
                ['DKV-305', 'Desain Media Interaktif & UI/UX', 3, 'A'],
                ['DKV-309', 'Ilustrasi & Komunikasi Periklanan', 3, 'B'],
            ],
            'FK' => [
                ['KED-401', 'Bioetika & Humaniora Kedokteran', 3, 'A'],
                ['KED-405', 'Metodologi Riset Kedokteran Klinik', 2, 'A'],
            ],
            'FK-KED' => [
                ['KED-201', 'Anatomi & Fisiologi Sistem Tubuh', 4, 'A'],
                ['KED-304', 'Ilmu Penyakit Dalam & Farmakologi', 3, 'B'],
                ['KED-308', 'Kesehatan Masyarakat & Epidemiologi', 2, 'A'],
            ],
            'FK-PROF-DR' => [
                ['PROF-501', 'Kepaniteraan Klinik Penyakit Dalam', 4, 'A'],
                ['PROF-503', 'Kepaniteraan Klinik Obstetri & Anak', 4, 'B'],
            ],
        ];
    }
}
