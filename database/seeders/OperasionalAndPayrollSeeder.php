<?php

namespace Database\Seeders;

use App\Models\AuditLog;
use App\Models\BebanMengajar;
use App\Models\JadwalShift;
use App\Models\JenisCuti;
use App\Models\KalenderLibur;
use App\Models\KomponenGaji;
use App\Models\Notifikasi;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\Pengaturan;
use App\Models\Penggajian;
use App\Models\Pengumuman;
use App\Models\Presensi;
use App\Models\SlipGaji;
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

        // 6. Beban Mengajar Dosen (SKS) untuk semua dosen aktif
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

            $daftarMkSample = [
                ['SI-204', 'Manajemen Proyek Sistem Informasi', 3, 'A'],
                ['SI-301', 'Basis Data Terdistribusi', 3, 'B'],
                ['SI-102', 'Algoritma & Pemrograman', 4, 'A'],
                ['SI-405', 'Tata Kelola & Audit TI', 2, '01'],
            ];

            foreach ($allPegawai->where('tipe_pegawai', 'dosen') as $dosen) {
                foreach ($daftarMkSample as $idx => $mk) {
                    $statusVerif = ($dosen->id === $aulia?->id && $idx === 3) ? 'menunggu' : 'disetujui';
                    BebanMengajar::create([
                        'pegawai_id' => $dosen->id,
                        'tahun_akademik' => $taAktif,
                        'semester' => $semAktif,
                        'kode_mk' => $mk[0],
                        'nama_mk' => $mk[1],
                        'sks' => $mk[2],
                        'kelas' => $mk[3],
                        'status_verifikasi' => $statusVerif,
                        'diverifikasi_oleh' => $statusVerif === 'disetujui' ? $kaprodiSi?->user_id : null,
                    ]);

                    if ($taLalu !== $taAktif || $semLalu !== $semAktif) {
                        BebanMengajar::create([
                            'pegawai_id' => $dosen->id,
                            'tahun_akademik' => $taLalu,
                            'semester' => $semLalu,
                            'kode_mk' => $mk[0],
                            'nama_mk' => $mk[1],
                            'sks' => $mk[2],
                            'kelas' => $mk[3],
                            'status_verifikasi' => 'disetujui',
                            'diverifikasi_oleh' => $kaprodiSi?->user_id,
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
}
