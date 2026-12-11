<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use App\Models\UnitKerja;
use Illuminate\Database\Seeder;

class UnitKerjaAndJabatanSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akar Struktur: Rektorat
        $rektorat = UnitKerja::updateOrCreate(['kode' => 'REK'], [
            'parent_id' => null,
            'nama' => 'Rektorat Universitas Katolik Soegijapranata',
            'tipe' => 'rektorat',
            'deskripsi' => 'Pimpinan tertinggi universitas (Rektor dan Wakil Rektor) di bawah Yayasan Sandjojo.',
            'urutan' => 1,
        ]);

        UnitKerja::updateOrCreate(['kode' => 'REK-KTR'], [
            'parent_id' => $rektorat->id,
            'nama' => 'Kantor Sekretariat Rektorat',
            'tipe' => 'bagian',
            'urutan' => 1,
        ]);

        // 2. Biro Tingkat Universitas
        $biros = [
            ['kode' => 'BAA', 'nama' => 'Biro Administrasi Akademik (BAA)', 'deskripsi' => 'Layanan perkuliahan, Sintak, KRS, data mahasiswa, legalisir, wisuda.', 'urutan' => 10],
            ['kode' => 'BAK', 'nama' => 'Biro Administrasi Keuangan (BAK)', 'deskripsi' => 'Keuangan, verifikasi pembayaran kuliah, anggaran operasional & penggajian.', 'urutan' => 11],
            ['kode' => 'BAU', 'nama' => 'Biro Administrasi Umum (BAU)', 'deskripsi' => 'Kerumahtanggaan, sarana prasarana, pemeliharaan gedung, keamanan, logistik.', 'urutan' => 12],
            ['kode' => 'BMSI', 'nama' => 'Biro Manajemen Sistem Informasi (BMSI)', 'deskripsi' => 'Pengembangan aplikasi, jaringan, perangkat keras IT.', 'urutan' => 13],
        ];

        foreach ($biros as $b) {
            $biroUnit = UnitKerja::updateOrCreate(['kode' => $b['kode']], [
                'parent_id' => $rektorat->id,
                'nama' => $b['nama'],
                'tipe' => 'biro',
                'deskripsi' => $b['deskripsi'],
                'urutan' => $b['urutan'],
            ]);

            if ($b['kode'] === 'BAU') {
                foreach ([
                    ['BAU-RT', 'Bagian Kerumahtanggaan & Sarana Prasarana'],
                    ['BAU-GD', 'Bagian Pemeliharaan Gedung & Logistik'],
                    ['BAU-KAM', 'Bagian Keamanan & Satpam Kampus'],
                ] as $idx => $sub) {
                    UnitKerja::updateOrCreate(['kode' => $sub[0]], [
                        'parent_id' => $biroUnit->id,
                        'nama' => $sub[1],
                        'tipe' => 'bagian',
                        'urutan' => $idx + 1,
                    ]);
                }
            }
        }

        // 3. Lembaga & Pusat Pengembangan
        $lembagas = [
            ['kode' => 'LPSDM', 'nama' => 'Lembaga Pengembangan Sumber Daya Manusia (LPSDM)', 'deskripsi' => 'Kepegawaian, rekrutmen, pelatihan, karier.', 'urutan' => 20],
            ['kode' => 'LPPM', 'nama' => 'Lembaga Penelitian dan Pengabdian kepada Masyarakat (LPPM)', 'deskripsi' => 'Riset dan pengabdian masyarakat dosen.', 'urutan' => 21],
            ['kode' => 'LPM', 'nama' => 'Lembaga Penjaminan Mutu (LPM)', 'deskripsi' => 'Audit mutu internal dan akreditasi.', 'urutan' => 22],
            ['kode' => 'LPMA', 'nama' => 'Lembaga Pengembangan Mahasiswa dan Alumni (LPMA)', 'deskripsi' => 'Kemahasiswaan, beasiswa, ORMAWA/UKM, SSCC.', 'urutan' => 23],
        ];

        foreach ($lembagas as $l) {
            UnitKerja::updateOrCreate(['kode' => $l['kode']], [
                'parent_id' => $rektorat->id,
                'nama' => $l['nama'],
                'tipe' => 'lembaga',
                'deskripsi' => $l['deskripsi'],
                'urutan' => $l['urutan'],
            ]);
        }

        // 4. UPT & Layanan Khusus
        $upts = [
            ['kode' => 'UPT-PERPUS', 'nama' => 'UPT Perpustakaan', 'deskripsi' => 'Layanan perpustakaan dan repositori akademik.', 'urutan' => 30],
            ['kode' => 'UPT-PMB', 'nama' => 'PMB dan Humas', 'deskripsi' => 'Penerimaan Mahasiswa Baru dan hubungan masyarakat.', 'urutan' => 31],
            ['kode' => 'UPT-CM', 'nama' => 'Campus Ministry', 'deskripsi' => 'Layanan pastoral dan kerohanian sivitas akademika.', 'urutan' => 32],
            ['kode' => 'UPT-POLI', 'nama' => 'Poliklinik Universitas', 'deskripsi' => 'Layanan kesehatan mahasiswa dan pegawai.', 'urutan' => 33],
        ];

        foreach ($upts as $u) {
            UnitKerja::updateOrCreate(['kode' => $u['kode']], [
                'parent_id' => $rektorat->id,
                'nama' => $u['nama'],
                'tipe' => 'upt',
                'deskripsi' => $u['deskripsi'],
                'urutan' => $u['urutan'],
            ]);
        }

        // 5. Fakultas + Program Studi + Tata Usaha
        // Contoh pembanding: FIKOM (multi-prodi: TI + gabungan SIEGA) vs FPSI (1 prodi S1 Psikologi)
        $fakultasData = [
            [
                'kode' => 'FIKOM',
                'nama' => 'Fakultas Ilmu Komputer',
                'deskripsi' => 'Fakultas dengan beberapa program studi: S1 Teknik Informatika dan SIEGA (Sistem Informasi, E-Commerce, Game Technology, SI + Akuntansi).',
                'prodi' => [
                    ['TI', 'S1 Teknik Informatika', 'S1', null],
                    ['SI', 'S1 Sistem Informasi (SIEGA)', 'S1', 'FIKOM-SIEGA'],
                    ['EC', 'S1 E-Commerce (SIEGA)', 'S1', 'FIKOM-SIEGA'],
                    ['GT', 'S1 Game Technology (SIEGA)', 'S1', 'FIKOM-SIEGA'],
                    ['SIAK', 'S1 Sistem Informasi + Akuntansi (SIEGA)', 'S1', 'FIKOM-SIEGA'],
                ],
                'has_siega_group' => true,
            ],
            [
                'kode' => 'FEB',
                'nama' => 'Fakultas Ekonomi dan Bisnis',
                'prodi' => [
                    ['MJ', 'S1 Manajemen', 'S1'],
                    ['AK', 'S1 Akuntansi', 'S1'],
                    ['MM', 'S2 Magister Manajemen', 'S2'],
                ],
            ],
            [
                'kode' => 'FBS',
                'nama' => 'Fakultas Bahasa dan Seni',
                'prodi' => [
                    ['SING', 'S1 Sastra Inggris', 'S1'],
                ],
            ],
            [
                'kode' => 'FPSI',
                'nama' => 'Fakultas Psikologi',
                'deskripsi' => 'Contoh fakultas dengan satu program studi tunggal (S1 Psikologi) langsung di bawah koordinasi fakultas.',
                'prodi' => [
                    ['PSI', 'S1 Psikologi', 'S1'],
                ],
            ],
            [
                'kode' => 'FTP',
                'nama' => 'Fakultas Teknologi Pertanian',
                'prodi' => [
                    ['TP', 'S1 Teknologi Pangan', 'S1'],
                ],
            ],
            [
                'kode' => 'FT',
                'nama' => 'Fakultas Teknik',
                'prodi' => [
                    ['TS', 'S1 Teknik Sipil', 'S1'],
                    ['TE', 'S1 Teknik Elektro', 'S1'],
                ],
            ],
            [
                'kode' => 'FHK',
                'nama' => 'Fakultas Hukum dan Komunikasi',
                'prodi' => [
                    ['HK', 'S1 Ilmu Hukum', 'S1'],
                    ['IK', 'S1 Ilmu Komunikasi', 'S1'],
                ],
            ],
            [
                'kode' => 'FAD',
                'nama' => 'Fakultas Arsitektur dan Desain',
                'prodi' => [
                    ['ARS', 'S1 Arsitektur', 'S1'],
                    ['DKV', 'S1 Desain Komunikasi Visual', 'S1'],
                ],
            ],
            [
                'kode' => 'FK',
                'nama' => 'Fakultas Kedokteran',
                'prodi' => [
                    ['KED', 'S1 Kedokteran', 'S1'],
                    ['PROF-DR', 'Profesi Dokter', 'Profesi'],
                ],
            ],
        ];

        $urutanFak = 40;
        foreach ($fakultasData as $fak) {
            $fakUnit = UnitKerja::updateOrCreate(['kode' => $fak['kode']], [
                'parent_id' => $rektorat->id,
                'nama' => $fak['nama'],
                'tipe' => 'fakultas',
                'deskripsi' => $fak['deskripsi'] ?? null,
                'urutan' => $urutanFak++,
            ]);

            $siegaUnit = null;
            if (! empty($fak['has_siega_group'])) {
                $siegaUnit = UnitKerja::updateOrCreate(['kode' => 'FIKOM-SIEGA'], [
                    'parent_id' => $fakUnit->id,
                    'nama' => 'Program Studi SIEGA (SI, E-Commerce, Game Tech, SI+Akuntansi)',
                    'tipe' => 'prodi',
                    'jenjang' => 'S1',
                    'deskripsi' => 'Rumpun gabungan prodi SIEGA di bawah Fakultas Ilmu Komputer: Sistem Informasi, E-Commerce, Game Technology, dan Sistem Informasi + Akuntansi.',
                    'urutan' => 2,
                ]);
            }

            foreach ($fak['prodi'] as $idx => $pr) {
                $parentId = (! empty($pr[3]) && $pr[3] === 'FIKOM-SIEGA' && $siegaUnit)
                    ? $siegaUnit->id
                    : $fakUnit->id;

                UnitKerja::updateOrCreate(['kode' => $fak['kode'] . '-' . $pr[0]], [
                    'parent_id' => $parentId,
                    'nama' => $pr[1],
                    'tipe' => 'prodi',
                    'jenjang' => $pr[2],
                    'urutan' => $idx + 1,
                ]);
            }

            UnitKerja::updateOrCreate(['kode' => $fak['kode'] . '-TU'], [
                'parent_id' => $fakUnit->id,
                'nama' => 'Tata Usaha ' . $fak['nama'],
                'tipe' => 'bagian',
                'deskripsi' => 'Administrasi Akademik & TA, Umum & Keuangan, Kemahasiswaan, serta Laboran/Teknisi.',
                'urutan' => 99,
            ]);
        }

        // Pastikan Fakultas Psikologi hanya memiliki 1 prodi (FPSI-PSI); pindahkan jika masih ada sisa FPSI-MPSI
        $fpsiPsi = UnitKerja::where('kode', 'FPSI-PSI')->first();
        $fpsiMpsi = UnitKerja::where('kode', 'FPSI-MPSI')->first();
        if ($fpsiMpsi && $fpsiPsi) {
            \App\Models\Pegawai::where('unit_kerja_id', $fpsiMpsi->id)->update(['unit_kerja_id' => $fpsiPsi->id]);
            \App\Models\RiwayatJabatan::where('unit_kerja_id', $fpsiMpsi->id)->update(['unit_kerja_id' => $fpsiPsi->id, 'unit_nama' => $fpsiPsi->nama]);
            $fpsiMpsi->delete();
        }

        // 6. Master Jabatan Struktural & Fungsional
        $jabatans = [
            // Struktural
            ['kode' => 'STR-REK', 'nama' => 'Rektor', 'jenis' => 'struktural', 'golongan' => 'IV/d', 'tunjangan_default' => 8500000, 'level' => 1, 'is_pimpinan' => true, 'is_atasan' => true],
            ['kode' => 'STR-WR', 'nama' => 'Wakil Rektor', 'jenis' => 'struktural', 'golongan' => 'IV/c', 'tunjangan_default' => 6500000, 'level' => 2, 'is_pimpinan' => true, 'is_atasan' => true],
            ['kode' => 'STR-DEKAN', 'nama' => 'Dekan Fakultas', 'jenis' => 'struktural', 'golongan' => 'IV/b', 'tunjangan_default' => 4500000, 'level' => 3, 'is_pimpinan' => false, 'is_atasan' => true],
            ['kode' => 'STR-KABIRO', 'nama' => 'Kepala Biro / Lembaga', 'jenis' => 'struktural', 'golongan' => 'IV/a', 'tunjangan_default' => 4000000, 'level' => 3, 'is_pimpinan' => true, 'is_atasan' => true],
            ['kode' => 'STR-KAUPT', 'nama' => 'Kepala UPT / Layanan', 'jenis' => 'struktural', 'golongan' => 'III/d', 'tunjangan_default' => 2750000, 'level' => 4, 'is_pimpinan' => false, 'is_atasan' => true],
            ['kode' => 'STR-KAPRODI', 'nama' => 'Ketua Program Studi (Kaprodi)', 'jenis' => 'struktural', 'golongan' => 'III/d', 'tunjangan_default' => 2500000, 'level' => 4, 'is_pimpinan' => false, 'is_atasan' => true],
            ['kode' => 'STR-KABAG', 'nama' => 'Kepala Bagian / Kepala Tata Usaha', 'jenis' => 'struktural', 'golongan' => 'III/c', 'tunjangan_default' => 2000000, 'level' => 4, 'is_pimpinan' => false, 'is_atasan' => true],

            // Fungsional Dosen
            ['kode' => 'FUNG-GB', 'nama' => 'Guru Besar (Profesor)', 'jenis' => 'fungsional', 'golongan' => 'IV/d', 'tunjangan_default' => 3500000, 'level' => 2, 'is_pimpinan' => false, 'is_atasan' => false],
            ['kode' => 'FUNG-LK', 'nama' => 'Lektor Kepala', 'jenis' => 'fungsional', 'golongan' => 'IV/a', 'tunjangan_default' => 2200000, 'level' => 3, 'is_pimpinan' => false, 'is_atasan' => false],
            ['kode' => 'FUNG-LEK', 'nama' => 'Lektor', 'jenis' => 'fungsional', 'golongan' => 'III/c', 'tunjangan_default' => 1500000, 'level' => 4, 'is_pimpinan' => false, 'is_atasan' => false],
            ['kode' => 'FUNG-AA', 'nama' => 'Asisten Ahli', 'jenis' => 'fungsional', 'golongan' => 'III/b', 'tunjangan_default' => 1000000, 'level' => 5, 'is_pimpinan' => false, 'is_atasan' => false],
            ['kode' => 'FUNG-DTT', 'nama' => 'Dosen Tidak Tetap', 'jenis' => 'fungsional', 'golongan' => 'III/a', 'tunjangan_default' => 600000, 'level' => 6, 'is_pimpinan' => false, 'is_atasan' => false],

            // Fungsional Tendik
            ['kode' => 'TND-IT', 'nama' => 'Programmer & Teknisi IT', 'jenis' => 'fungsional', 'golongan' => 'III/b', 'tunjangan_default' => 1100000, 'level' => 5, 'is_pimpinan' => false, 'is_atasan' => false],
            ['kode' => 'TND-ADM', 'nama' => 'Staf Administrasi Akademik & TA', 'jenis' => 'fungsional', 'golongan' => 'III/a', 'tunjangan_default' => 850000, 'level' => 5, 'is_pimpinan' => false, 'is_atasan' => false],
            ['kode' => 'TND-KEU', 'nama' => 'Staf Administrasi Umum & Keuangan', 'jenis' => 'fungsional', 'golongan' => 'III/a', 'tunjangan_default' => 850000, 'level' => 5, 'is_pimpinan' => false, 'is_atasan' => false],
            ['kode' => 'TND-MHS', 'nama' => 'Staf Administrasi Kemahasiswaan', 'jenis' => 'fungsional', 'golongan' => 'III/a', 'tunjangan_default' => 800000, 'level' => 5, 'is_pimpinan' => false, 'is_atasan' => false],
            ['kode' => 'TND-LAB', 'nama' => 'Laboran & Teknisi Fakultas', 'jenis' => 'fungsional', 'golongan' => 'III/a', 'tunjangan_default' => 850000, 'level' => 5, 'is_pimpinan' => false, 'is_atasan' => false],
            ['kode' => 'TND-PUST', 'nama' => 'Pustakawan', 'jenis' => 'fungsional', 'golongan' => 'III/b', 'tunjangan_default' => 900000, 'level' => 5, 'is_pimpinan' => false, 'is_atasan' => false],
            ['kode' => 'TND-PAST', 'nama' => 'Staf Pastoral Campus Ministry', 'jenis' => 'fungsional', 'golongan' => 'III/a', 'tunjangan_default' => 850000, 'level' => 5, 'is_pimpinan' => false, 'is_atasan' => false],
            ['kode' => 'TND-MED', 'nama' => 'Dokter & Tenaga Medis Poliklinik', 'jenis' => 'fungsional', 'golongan' => 'III/c', 'tunjangan_default' => 1800000, 'level' => 4, 'is_pimpinan' => false, 'is_atasan' => false],
            ['kode' => 'TND-SEC', 'nama' => 'Petugas Keamanan (Satpam)', 'jenis' => 'fungsional', 'golongan' => 'II/b', 'tunjangan_default' => 600000, 'level' => 6, 'is_pimpinan' => false, 'is_atasan' => false],
            ['kode' => 'TND-CS', 'nama' => 'Petugas Kebersihan & Sarpras', 'jenis' => 'fungsional', 'golongan' => 'II/a', 'tunjangan_default' => 500000, 'level' => 6, 'is_pimpinan' => false, 'is_atasan' => false],
        ];

        foreach ($jabatans as $jab) {
            Jabatan::updateOrCreate(['kode' => $jab['kode']], $jab);
        }
    }
}
