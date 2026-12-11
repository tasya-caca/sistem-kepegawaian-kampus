<?php

namespace Database\Seeders;

use App\Models\Jabatan;
use App\Models\Kontrak;
use App\Models\Pegawai;
use App\Models\RiwayatJabatan;
use App\Models\UnitKerja;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PegawaiSeeder extends Seeder
{
    public function run(): void
    {
        $defaultPassword = Hash::make('Password123!');

        $units = UnitKerja::pluck('id', 'kode');
        $jabatans = Jabatan::all()->keyBy('kode');

        $createPegawai = function (array $data) use ($defaultPassword, $units, $jabatans): Pegawai {
            $user = User::updateOrCreate(
                ['nip_nidn' => $data['nip']],
                [
                    'name' => $data['nama_lengkap'],
                    'email' => $data['email'],
                    'password' => $defaultPassword,
                    'must_change_password' => $data['must_change_password'] ?? false,
                    'is_active' => $data['is_active'] ?? true,
                ]
            );
            $user->syncRoles([$data['role']]);

            $pegawai = Pegawai::updateOrCreate(
                ['nip' => $data['nip']],
                [
                    'user_id' => $user->id,
                    'nidn' => $data['nidn'] ?? null,
                    'nama_lengkap' => $data['nama_lengkap'],
                    'gelar_depan' => $data['gelar_depan'] ?? null,
                    'gelar_belakang' => $data['gelar_belakang'] ?? null,
                    'jenis_kelamin' => $data['jk'] ?? 'L',
                    'tempat_lahir' => $data['tempat_lahir'] ?? 'Semarang',
                    'tanggal_lahir' => $data['tanggal_lahir'] ?? '1988-05-12',
                    'alamat' => $data['alamat'] ?? 'Jl. Pawiyatan Luhur, Bendan Duwur, Semarang',
                    'no_hp' => $data['no_hp'] ?? '0812' . rand(10000000, 99999999),
                    'email_institusi' => $data['email'],
                    'tipe_pegawai' => $data['tipe'],
                    'status_kepegawaian' => $data['status'] ?? 'tetap',
                    'unit_kerja_id' => $units[$data['unit']],
                    'atasan_id' => $data['atasan_id'] ?? null,
                    'golongan' => $data['golongan'] ?? 'III/b',
                    'pangkat' => $data['pangkat'] ?? 'Penata Muda Tk. I',
                    'no_rekening' => '13500' . rand(1000000, 9999999),
                    'nama_bank' => $data['bank'] ?? 'Bank Mandiri',
                    'tanggal_masuk' => $data['tanggal_masuk'] ?? '2018-08-01',
                    'is_aktif' => $data['is_active'] ?? true,
                ]
            );

            // Pasang jabatan (mendukung rangkap jabatan)
            $syncData = [];
            foreach ($data['jabatans'] as $idx => $jabCode) {
                $jab = $jabatans[$jabCode];
                $syncData[$jab->id] = [
                    'unit_kerja_id' => $units[$data['unit']],
                    'is_utama' => $idx === 0,
                    'tanggal_mulai' => $data['tanggal_masuk'] ?? '2018-08-01',
                    'nomor_sk' => 'SK/' . rand(100, 999) . '/YYS-UNIKA/' . date('Y'),
                ];

                RiwayatJabatan::firstOrCreate([
                    'pegawai_id' => $pegawai->id,
                    'jabatan_id' => $jab->id,
                    'jenis_perubahan' => $idx === 0 ? 'pengangkatan' : 'rangkap',
                ], [
                    'unit_kerja_id' => $units[$data['unit']],
                    'jabatan_nama' => $jab->nama,
                    'unit_nama' => UnitKerja::find($units[$data['unit']])->nama,
                    'nomor_sk' => 'SK/' . rand(100, 999) . '/YYS-UNIKA/' . date('Y'),
                    'tanggal_efektif' => $data['tanggal_masuk'] ?? '2018-08-01',
                    'keterangan' => $idx === 0 ? 'Pengangkatan jabatan utama' : 'Penugasan rangkap jabatan universitas',
                ]);
            }
            $pegawai->jabatans()->sync($syncData);

            // Tambahkan kontrak jika berstatus kontrak / tidak_tetap
            if (($data['status'] ?? 'tetap') !== 'tetap') {
                $daysOffset = $data['kontrak_sisa_hari'] ?? 180;
                Kontrak::updateOrCreate(
                    ['pegawai_id' => $pegawai->id, 'status' => 'aktif'],
                    [
                        'nomor_kontrak' => 'PKWT/' . rand(100, 999) . '/LPSDM/' . date('Y'),
                        'jenis_kontrak' => ($data['status'] === 'kontrak') ? 'PKWT Tendik/Dosen' : 'Dosen Tidak Tetap',
                        'tanggal_mulai' => now()->subYear()->format('Y-m-d'),
                        'tanggal_selesai' => now()->addDays($daysOffset)->format('Y-m-d'),
                        'keterangan' => 'Kontrak kerja aktif di Unika Soegijapranata',
                    ]
                );
            }

            return $pegawai;
        };

        // ============================================================
        // 1. PIMPINAN UNIVERSITAS (Rektor & Wakil Rektor)
        // ============================================================
        $rektor = $createPegawai([
            'nip' => '197206152000031001',
            'nidn' => '0615067201',
            'nama_lengkap' => 'Ferdinandus Wijaya',
            'gelar_depan' => 'Prof. Dr.',
            'gelar_belakang' => 'S.E., M.Si.',
            'email' => 'rektor@unika.ac.id',
            'role' => 'pimpinan',
            'tipe' => 'dosen',
            'unit' => 'REK',
            'golongan' => 'IV/d',
            'pangkat' => 'Pembina Utama Madya',
            'tanggal_masuk' => '2000-03-01',
            'jabatans' => ['STR-REK', 'FUNG-GB'], // Rangkap jabatan
        ]);

        $wr1 = $createPegawai([
            'nip' => '197504112002122001',
            'nidn' => '0611047501',
            'nama_lengkap' => 'Veronika Larasati',
            'gelar_depan' => 'Dr.',
            'gelar_belakang' => 'S.E., M.Si., Akt.',
            'jk' => 'P',
            'email' => 'warek1@unika.ac.id',
            'role' => 'pimpinan',
            'tipe' => 'dosen',
            'unit' => 'REK',
            'atasan_id' => $rektor->id,
            'golongan' => 'IV/c',
            'pangkat' => 'Pembina Utama Muda',
            'tanggal_masuk' => '2002-12-01',
            'jabatans' => ['STR-WR', 'FUNG-LK'],
        ]);

        $wr2 = $createPegawai([
            'nip' => '197609222003121001',
            'nidn' => '0622097601',
            'nama_lengkap' => 'Ignatius Baskoro Putra',
            'gelar_depan' => 'Dr.',
            'gelar_belakang' => 'S.T., M.T.',
            'email' => 'warek2@unika.ac.id',
            'role' => 'pimpinan',
            'tipe' => 'dosen',
            'unit' => 'REK',
            'atasan_id' => $rektor->id,
            'golongan' => 'IV/b',
            'pangkat' => 'Pembina Tk. I',
            'tanggal_masuk' => '2003-12-01',
            'jabatans' => ['STR-WR', 'FUNG-LK'],
        ]);

        // ============================================================
        // 2. AKUN DEMO PER ROLE UTAMA (BMSI, LPSDM, BAK, ATASAN, PEGAWAI)
        // ============================================================
        $kabiroBmsi = $createPegawai([
            'nip' => '198801012015011001',
            'nama_lengkap' => 'Antonius Budi Santoso',
            'gelar_belakang' => 'S.Kom., M.T.',
            'email' => 'bmsi.admin@unika.ac.id',
            'role' => 'super_admin',
            'tipe' => 'tendik',
            'unit' => 'BMSI',
            'atasan_id' => $wr2->id,
            'golongan' => 'IV/a',
            'pangkat' => 'Pembina',
            'tanggal_masuk' => '2015-01-05',
            'jabatans' => ['STR-KABIRO', 'TND-IT'],
        ]);

        $adminSdm = $createPegawai([
            'nip' => '198902142016032001',
            'nama_lengkap' => 'Maria Goretti Wulandari',
            'gelar_belakang' => 'S.Psi., M.M.',
            'jk' => 'P',
            'email' => 'sdm.lpsdm@unika.ac.id',
            'role' => 'admin_sdm',
            'tipe' => 'tendik',
            'unit' => 'LPSDM',
            'atasan_id' => $wr2->id,
            'golongan' => 'III/d',
            'pangkat' => 'Penata Tk. I',
            'tanggal_masuk' => '2016-03-10',
            'jabatans' => ['STR-KABAG', 'TND-ADM'],
        ]);

        $adminPayroll = $createPegawai([
            'nip' => '199003202017042001',
            'nama_lengkap' => 'Elisabeth Ratna Dewi',
            'gelar_belakang' => 'S.E., M.Ak.',
            'jk' => 'P',
            'email' => 'payroll.bak@unika.ac.id',
            'role' => 'admin_payroll',
            'tipe' => 'tendik',
            'unit' => 'BAK',
            'atasan_id' => $wr2->id,
            'golongan' => 'III/d',
            'pangkat' => 'Penata Tk. I',
            'tanggal_masuk' => '2017-04-01',
            'jabatans' => ['STR-KABAG', 'TND-KEU'],
        ]);

        // Dekan FIKOM & Kaprodi SI (Atasan Demo)
        $dekanFikom = $createPegawai([
            'nip' => '197808182005011001',
            'nidn' => '0618087801',
            'nama_lengkap' => 'Albertus Bagus Mahendra',
            'gelar_depan' => 'Dr.',
            'gelar_belakang' => 'S.Kom., M.Kom.',
            'email' => 'dekan.fikom@unika.ac.id',
            'role' => 'atasan',
            'tipe' => 'dosen',
            'unit' => 'FIKOM',
            'atasan_id' => $wr1->id,
            'golongan' => 'IV/b',
            'pangkat' => 'Pembina Tk. I',
            'tanggal_masuk' => '2005-01-15',
            'jabatans' => ['STR-DEKAN', 'FUNG-LK'],
        ]);

        $kaprodiSi = $createPegawai([
            'nip' => '198405102012081001',
            'nidn' => '0610058401',
            'nama_lengkap' => 'Yohanes Dwi Prasetyo',
            'gelar_depan' => 'Dr.',
            'gelar_belakang' => 'S.Kom., M.Cs.',
            'email' => 'kaprodi.si@unika.ac.id',
            'role' => 'atasan',
            'tipe' => 'dosen',
            'unit' => 'FIKOM-SI',
            'atasan_id' => $dekanFikom->id,
            'golongan' => 'IV/a',
            'pangkat' => 'Pembina',
            'tanggal_masuk' => '2012-08-01',
            'jabatans' => ['STR-KAPRODI', 'FUNG-LK'], // Rangkap jabatan
        ]);

        // Pegawai Demo (Dosen FIKOM SI - bawahan langsung Kaprodi SI)
        $createPegawai([
            'nip' => '199208152020122001',
            'nidn' => '0615089201',
            'nama_lengkap' => 'Aulia Rahmawati',
            'gelar_depan' => 'Dr.',
            'gelar_belakang' => 'S.Kom., M.Kom.',
            'jk' => 'P',
            'email' => 'aulia.rahmawati@unika.ac.id',
            'role' => 'pegawai',
            'tipe' => 'dosen',
            'unit' => 'FIKOM-SI',
            'atasan_id' => $kaprodiSi->id,
            'golongan' => 'III/c',
            'pangkat' => 'Penata',
            'tanggal_masuk' => '2020-12-01',
            'jabatans' => ['FUNG-LEK'],
        ]);

        // Akun uji wajib ganti password saat login pertama
        $createPegawai([
            'nip' => '199901012025011099',
            'nama_lengkap' => 'Damianus Bagus Prakoso',
            'gelar_belakang' => 'S.Kom.',
            'email' => 'damianus.bagus@unika.ac.id',
            'role' => 'pegawai',
            'tipe' => 'tendik',
            'status' => 'kontrak',
            'kontrak_sisa_hari' => 25, // Kontrak segera berakhir < 30 hari
            'unit' => 'BMSI',
            'atasan_id' => $kabiroBmsi->id,
            'golongan' => 'III/a',
            'tanggal_masuk' => '2025-01-02',
            'must_change_password' => true,
            'jabatans' => ['TND-IT'],
        ]);

        // ============================================================
        // 3. PEGAWAI TAMBAHAN LINTAS BIRO, LEMBAGA, UPT & FAKULTAS (Total >= 65 Pegawai)
        // ============================================================
        $unitAtasanMap = [
            'REK-KTR' => $rektor->id,
            'BMSI' => $kabiroBmsi->id,
            'LPSDM' => $adminSdm->id,
            'BAK' => $adminPayroll->id,
            'FIKOM-SI' => $kaprodiSi->id,
            'FIKOM-SIEGA' => $dekanFikom->id,
            'FIKOM-EC' => $dekanFikom->id,
            'FIKOM-GT' => $dekanFikom->id,
            'FIKOM-SIAK' => $dekanFikom->id,
            'FIKOM-TI' => $dekanFikom->id,
            'FIKOM-TU' => $dekanFikom->id,
        ];

        $rosterTambahan = [
            // Biro & Sekretariat Rektorat
            ['198103122008011002', null, 'Fransiskus Bramantyo', null, 'S.H., M.M.', 'L', 'REK-KTR', 'tendik', 'tetap', 'III/c', ['STR-KABAG'], 'pimpinan'],
            ['198607212011012002', null, 'Clara Sekar Kinanthi', null, 'S.Sos.', 'P', 'REK-KTR', 'tendik', 'tetap', 'III/b', ['TND-ADM'], 'pegawai'],
            ['198004052006041003', null, 'Bernadus Darmawan', null, 'S.Pd., M.Pd.', 'L', 'BAA', 'tendik', 'tetap', 'IV/a', ['STR-KABIRO', 'TND-ADM'], 'pimpinan'],
            ['199105142018022003', null, 'Natalia Puspita Sari', null, 'S.E.', 'P', 'BAA', 'tendik', 'tetap', 'III/a', ['TND-ADM'], 'pegawai'],
            ['199409112021031004', null, 'Gregorius Dimas Saputra', null, 'S.Kom.', 'L', 'BAA', 'tendik', 'kontrak', 'III/a', ['TND-ADM'], 'pegawai', 45],
            ['198211202009031004', null, 'Paulus Adi Nugraha', null, 'S.E., M.M.', 'L', 'BAK', 'tendik', 'tetap', 'IV/a', ['STR-KABIRO', 'TND-KEU'], 'pimpinan'],
            ['199304172019042005', null, 'Agnes Kartika Sari', null, 'S.Ak.', 'P', 'BAK', 'tendik', 'tetap', 'III/a', ['TND-KEU'], 'pegawai'],
            ['197906032005011005', null, 'Stephanus Joko Purnomo', null, 'S.T., M.M.', 'L', 'BAU', 'tendik', 'tetap', 'IV/a', ['STR-KABIRO'], 'pimpinan'],
            ['199008182016051006', null, 'Hendrikus Adi Nugroho', null, 'S.T.', 'L', 'BAU-RT', 'tendik', 'tetap', 'III/b', ['TND-KEU'], 'pegawai'],
            ['199502252022011007', null, 'Slamet Widodo', null, null, 'L', 'BAU-GD', 'tendik', 'kontrak', 'II/b', ['TND-CS'], 'pegawai', 75],
            ['198709142014061008', null, 'Teguh Santoso', null, null, 'L', 'BAU-KAM', 'tendik', 'tetap', 'II/b', ['TND-SEC'], 'pegawai'],
            ['199603092023021009', null, 'Arif Kurniawan', null, null, 'L', 'BAU-KAM', 'tendik', 'kontrak', 'II/b', ['TND-SEC'], 'pegawai', 20],
            ['199710152024011010', null, 'Rudi Hartawan', null, null, 'L', 'BAU-KAM', 'tendik', 'kontrak', 'II/b', ['TND-SEC'], 'pegawai', 85],
            ['199301282019081011', null, 'Kevin Pratama Putra', null, 'S.Kom.', 'L', 'BMSI', 'tendik', 'tetap', 'III/b', ['TND-IT'], 'pegawai'],
            ['199606122022032012', null, 'Nadia Putri Maharani', null, 'S.T.', 'P', 'BMSI', 'tendik', 'kontrak', 'III/a', ['TND-IT'], 'pegawai', 52],

            // Lembaga & UPT
            ['198305222010012013', null, 'Katarina Sri Lestari', null, 'S.Psi., M.Psi.', 'P', 'LPSDM', 'tendik', 'tetap', 'IV/a', ['STR-KABIRO'], 'pimpinan'],
            ['199407042020022014', null, 'Margareta Dewi Anggraini', null, 'S.Psi.', 'P', 'LPSDM', 'tendik', 'tetap', 'III/a', ['TND-ADM'], 'pegawai'],
            ['197712012003041015', '0601127701', 'Budi Santosa', 'Prof. Dr.', 'M.Sc.', 'L', 'LPPM', 'dosen', 'tetap', 'IV/d', ['STR-KABIRO', 'FUNG-GB'], 'pimpinan'],
            ['198809302015072016', null, 'Yustina Novita Sari', null, 'S.Sos.', 'P', 'LPPM', 'tendik', 'tetap', 'III/b', ['TND-ADM'], 'pegawai'],
            ['198002152007012017', '0615028001', 'Christina Ratna Puspita', 'Dr.', 'M.T.', 'P', 'LPM', 'dosen', 'tetap', 'IV/b', ['STR-KABIRO', 'FUNG-LK'], 'pimpinan'],
            ['198510082012041018', '0608108501', 'Dominikus Adi Prasetya', null, 'S.Psi., M.Psi.', 'L', 'LPMA', 'dosen', 'tetap', 'IV/a', ['STR-KABIRO', 'FUNG-LEK'], 'pimpinan'],
            ['199203192018092019', null, 'Lydia Natalia Permata', null, 'S.I.Kom.', 'P', 'LPMA', 'tendik', 'tetap', 'III/b', ['TND-MHS'], 'pegawai'],
            ['198604272013052020', null, 'Rosa Mistika Hapsari', null, 'S.I.Pust., M.A.', 'P', 'UPT-PERPUS', 'tendik', 'tetap', 'III/d', ['STR-KAUPT', 'TND-PUST'], 'atasan'],
            ['199411032021061021', null, 'Emanuel Fajar Kurniawan', null, 'S.I.Pust.', 'L', 'UPT-PERPUS', 'tendik', 'tetap', 'III/a', ['TND-PUST'], 'pegawai'],
            ['199101142017082022', null, 'Sisilia Anggit Larasati', null, 'S.I.Kom.', 'P', 'UPT-PMB', 'tendik', 'tetap', 'III/b', ['STR-KAUPT', 'TND-MHS'], 'atasan'],
            ['198208062009091023', null, 'Petrus Wahyu Pratomo', null, 'S.Fil., M.Th.', 'L', 'UPT-CM', 'tendik', 'tetap', 'III/c', ['STR-KAUPT', 'TND-PAST'], 'atasan'],
            ['199006212018012024', null, 'Anastasia Melani Putri', 'dr.', 'MARS', 'P', 'UPT-POLI', 'tendik', 'tetap', 'III/d', ['STR-KAUPT', 'TND-MED'], 'atasan'],
            ['199508142022072025', null, 'Monica Dwi Astuti', null, 'A.Md.Kep.', 'P', 'UPT-POLI', 'tendik', 'kontrak', 'III/a', ['TND-MED'], 'pegawai', 28],

            // Fakultas Ilmu Komputer (FIKOM — Contoh Fakultas Multi-Prodi: TI & SIEGA [SI, E-Commerce, Game Tech, SI+Akuntansi])
            ['198506182012031026', '0618068501', 'Bambang Wicaksono', null, 'S.T., M.T.', 'L', 'FIKOM-SI', 'dosen', 'tetap', 'III/d', ['FUNG-LK'], 'pegawai'],
            ['198909202015042027', '0620098901', 'Nadia Kusuma Wardani', null, 'S.Kom., M.Cs.', 'P', 'FIKOM-SI', 'dosen', 'tetap', 'III/c', ['FUNG-LEK'], 'pegawai'],
            ['199312052021021028', '0605129301', 'Reza Mahendra Putra', null, 'S.Kom., M.Kom.', 'L', 'FIKOM-SI', 'dosen', 'tetap', 'III/b', ['FUNG-AA'], 'pegawai'],
            ['199008112017022066', '0611089001', 'Theresia Vania Wijaya', null, 'S.Kom., M.M.', 'P', 'FIKOM-EC', 'dosen', 'tetap', 'III/c', ['STR-KAPRODI', 'FUNG-LEK'], 'atasan'],
            ['199404192021081067', '0619049401', 'Kornelius Evan Prasetyo', null, 'S.Kom., M.Cs.', 'L', 'FIKOM-GT', 'dosen', 'tetap', 'III/b', ['STR-KAPRODI', 'FUNG-AA'], 'atasan'],
            ['198810032016042068', '0603108801', 'Helena Clarissa Tanuwijaya', null, 'S.Kom., M.Akt.', 'P', 'FIKOM-SIAK', 'dosen', 'tetap', 'III/c', ['STR-KAPRODI', 'FUNG-LEK'], 'atasan'],
            ['198307142010081029', '0614078301', 'Samuel Adi Nugroho', 'Dr.', 'S.Kom., M.Eng.', 'L', 'FIKOM-TI', 'dosen', 'tetap', 'IV/a', ['STR-KAPRODI', 'FUNG-LK'], 'atasan'],
            ['199004232018031030', '0623049001', 'Andre Kurniawan', null, 'S.Kom., M.T.', 'L', 'FIKOM-TI', 'dosen', 'tetap', 'III/c', ['FUNG-LEK'], 'pegawai'],
            ['199601172023082031', '0617019601', 'Felicia Kartika', null, 'S.Kom., M.Cs.', 'P', 'FIKOM-TI', 'dosen', 'tidak_tetap', 'III/a', ['FUNG-DTT'], 'pegawai', 60],
            ['198811092014021032', null, 'Eko Prasetyo', null, 'S.Kom.', 'L', 'FIKOM-TU', 'tendik', 'tetap', 'III/b', ['STR-KABAG', 'TND-LAB'], 'atasan'],
            ['199704022023012033', null, 'Ratih Kumalasari', null, 'A.Md.', 'P', 'FIKOM-TU', 'tendik', 'kontrak', 'III/a', ['TND-ADM'], 'pegawai', 18],

            // Fakultas Ekonomi & Bisnis (FEB)
            ['197903142004011034', '0614037901', 'Hendrawan Kusumo', 'Prof. Dr.', 'S.E., M.Si.', 'L', 'FEB', 'dosen', 'tetap', 'IV/d', ['STR-DEKAN', 'FUNG-GB'], 'atasan'],
            ['198410222011052035', '0622108401', 'Priscila Anindya Putri', 'Dr.', 'S.E., M.Si.', 'P', 'FEB-MJ', 'dosen', 'tetap', 'IV/a', ['STR-KAPRODI', 'FUNG-LK'], 'atasan'],
            ['199107112018061036', '0611079101', 'Michael Christian Hadi', null, 'S.E., M.M.', 'L', 'FEB-MJ', 'dosen', 'tetap', 'III/b', ['FUNG-AA'], 'pegawai'],
            ['198602192013072037', '0619028601', 'Stevania Kirana Dewi', 'Dr.', 'S.E., M.Si., Akt.', 'P', 'FEB-AK', 'dosen', 'tetap', 'IV/a', ['STR-KAPRODI', 'FUNG-LK'], 'atasan'],
            ['198205082008092038', '0608058201', 'Oktavianus Bayu Setiawan', 'Dr.', 'S.E., M.Si.', 'L', 'FEB-MM', 'dosen', 'tetap', 'IV/b', ['STR-KAPRODI', 'FUNG-LK'], 'atasan'],
            ['198906242016032039', null, 'Melisa Puspita Sari', null, 'S.E.', 'P', 'FEB-TU', 'tendik', 'tetap', 'III/b', ['TND-KEU'], 'pegawai'],

            // Fakultas Bahasa & Seni (FBS)
            ['198109122007042040', '0612098101', 'Cecilia Arum Pertiwi', 'Dr.', 'M.A.', 'P', 'FBS', 'dosen', 'tetap', 'IV/b', ['STR-DEKAN', 'FUNG-LK'], 'atasan'],
            ['198704152014081041', '0615048701', 'Antonius Dharmawan', null, 'S.Pd., M.A.', 'L', 'FBS-SING', 'dosen', 'tetap', 'III/c', ['STR-KAPRODI', 'FUNG-LEK'], 'atasan'],
            ['199305292020032042', null, 'Beatrix Ayu Puspita', null, 'S.S.', 'P', 'FBS-TU', 'tendik', 'tetap', 'III/a', ['TND-ADM'], 'pegawai'],

            // Fakultas Psikologi (FPSI — Contoh Fakultas dengan 1 Prodi Tunggal: S1 Psikologi)
            ['197805042003022043', '0604057801', 'Kristiana Indah Sari', 'Dr.', 'M.Si., Psikolog', 'P', 'FPSI', 'dosen', 'tetap', 'IV/b', ['STR-DEKAN', 'FUNG-LK'], 'atasan'],
            ['198611162013092044', '0616118601', 'Lucia Widya Paramita', null, 'S.Psi., M.Si., Psikolog', 'P', 'FPSI-PSI', 'dosen', 'tetap', 'III/d', ['STR-KAPRODI', 'FUNG-LEK'], 'atasan'],
            ['198301252010052045', '0625018301', 'Bernadeta Nirmala Putri', 'Dr.', 'M.S., Psikolog', 'P', 'FPSI-PSI', 'dosen', 'tetap', 'IV/b', ['FUNG-LK'], 'pegawai'],
            ['199402102021041046', null, 'Bagas Adhi Pratama', null, 'S.Psi.', 'L', 'FPSI-TU', 'tendik', 'kontrak', 'III/a', ['TND-LAB'], 'pegawai', 55],

            // Fakultas Teknologi Pertanian (FTP)
            ['198008212006022047', '0621088001', 'Victoria Sekar Ayu', 'Dr.', 'S.T., M.Sc.', 'P', 'FTP', 'dosen', 'tetap', 'IV/b', ['STR-DEKAN', 'FUNG-LK'], 'atasan'],
            ['198803142015012048', '0614038801', 'Laksmi Prameswari', null, 'S.Si., M.P.', 'P', 'FTP-TP', 'dosen', 'tetap', 'III/d', ['STR-KAPRODI', 'FUNG-LEK'], 'atasan'],
            ['199210072019031049', null, 'Wahyu Tri Utomo', null, 'A.Md.', 'L', 'FTP-TU', 'tendik', 'tetap', 'III/a', ['TND-LAB'], 'pegawai'],

            // Fakultas Teknik (FT)
            ['197704092002051050', '0609047701', 'Darmanto Wibisono', 'Dr. Ir.', 'M.Si.', 'L', 'FT', 'dosen', 'tetap', 'IV/c', ['STR-DEKAN', 'FUNG-LK'], 'atasan'],
            ['198512182012061051', '0618128501', 'Daniel Prasetyo', null, 'S.T., M.T.', 'L', 'FT-TS', 'dosen', 'tetap', 'III/d', ['STR-KAPRODI', 'FUNG-LEK'], 'atasan'],
            ['198706232014091052', '0623068701', 'Leonardus Aryo Wibowo', 'Dr.', 'S.T., M.T.', 'L', 'FT-TE', 'dosen', 'tetap', 'IV/a', ['STR-KAPRODI', 'FUNG-LK'], 'atasan'],
            ['199109032018041053', null, 'Fajar Hidayatullah', null, 'S.T.', 'L', 'FT-TU', 'tendik', 'tetap', 'III/a', ['TND-LAB'], 'pegawai'],

            // Fakultas Hukum dan Komunikasi (FHK)
            ['197911282005032054', '0628117901', 'Marcella Dian Permatasari', 'Dr.', 'S.H., C.N., M.Hum.', 'P', 'FHK', 'dosen', 'tetap', 'IV/b', ['STR-DEKAN', 'FUNG-LK'], 'atasan'],
            ['198608142013041055', '0614088601', 'Bima Satria Perkasa', null, 'S.H., M.Hum.', 'L', 'FHK-HK', 'dosen', 'tetap', 'III/d', ['STR-KAPRODI', 'FUNG-LEK'], 'atasan'],
            ['198905032016072056', '0603058901', 'Clara Cintya Hutagalung', null, 'S.Sos., M.I.Kom.', 'P', 'FHK-IK', 'dosen', 'tetap', 'III/c', ['STR-KAPRODI', 'FUNG-LEK'], 'atasan'],
            ['199503122022052057', null, 'Siska Amelia Putri', null, 'S.H.', 'P', 'FHK-TU', 'tendik', 'kontrak', 'III/a', ['TND-ADM'], 'pegawai', 78],

            // Fakultas Arsitektur dan Desain (FAD)
            ['197809172004061058', '0617097801', 'Brigitta Ratih Kusuma', 'Dr.', 'M.A.', 'P', 'FAD', 'dosen', 'tetap', 'IV/b', ['STR-DEKAN', 'FUNG-LK'], 'atasan'],
            ['198404222011021059', '0622048401', 'Christian Adi Negara', null, 'S.T., M.Ars.', 'L', 'FAD-ARS', 'dosen', 'tetap', 'III/d', ['STR-KAPRODI', 'FUNG-LEK'], 'atasan'],
            ['199011152017091060', '0615119001', 'Stefanus Raka Pratama', null, 'S.Sn., M.Ds.', 'L', 'FAD-DKV', 'dosen', 'tetap', 'III/c', ['STR-KAPRODI', 'FUNG-LEK'], 'atasan'],
            ['199308202020061061', null, 'Galih Pramudya Kusuma', null, 'S.Sn.', 'L', 'FAD-TU', 'tendik', 'tetap', 'III/a', ['TND-LAB'], 'pegawai'],

            // Fakultas Kedokteran (FK)
            ['197402112001032062', '0611027401', 'Maria Theresia Kartika', 'Dr. dr.', 'M.Kes., Sp.MK', 'P', 'FK', 'dosen', 'tetap', 'IV/c', ['STR-DEKAN', 'FUNG-LK'], 'atasan'],
            ['198507052012091063', '0605078501', 'Yoseph Bagas Nugroho', 'dr.', 'M.Biomed.', 'L', 'FK-KED', 'dosen', 'tetap', 'IV/a', ['STR-KAPRODI', 'FUNG-LEK'], 'atasan'],
            ['198709192015032064', '0619098701', 'Brigitta Melati Oktavia', 'dr.', 'Sp.PD.', 'P', 'FK-PROF-DR', 'dosen', 'tetap', 'III/d', ['STR-KAPRODI', 'FUNG-LEK'], 'atasan'],
            ['199406182021092065', null, 'Theresa Novianti', null, 'S.KM.', 'P', 'FK-TU', 'tendik', 'kontrak', 'III/a', ['TND-ADM'], 'pegawai', 25],
        ];

        $unitMetaMap = UnitKerja::with('parent')->get()->keyBy('kode');

        foreach ($rosterTambahan as $r) {
            $emailSlug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '.', $r[2]));
            $email = trim($emailSlug, '.') . '@unika.ac.id';
            $unitCode = $r[6];
            $jabCodes = $r[10];

            // Tentukan atasan langsung secara hierarkis (Dosen -> Kaprodi -> Dekan -> WR1)
            $atasanId = $unitAtasanMap[$unitCode] ?? null;
            if (! $atasanId && isset($unitMetaMap[$unitCode])) {
                $parentKode = $unitMetaMap[$unitCode]->parent?->kode;
                if ($parentKode && isset($unitAtasanMap[$parentKode])) {
                    $atasanId = $unitAtasanMap[$parentKode];
                }
            }

            $created = $createPegawai([
                'nip' => $r[0],
                'nidn' => $r[1],
                'nama_lengkap' => $r[2],
                'gelar_depan' => $r[3],
                'gelar_belakang' => $r[4],
                'jk' => $r[5],
                'unit' => $unitCode,
                'tipe' => $r[7],
                'status' => $r[8],
                'golongan' => $r[9],
                'jabatans' => $jabCodes,
                'role' => $r[11],
                'kontrak_sisa_hari' => $r[12] ?? 180,
                'email' => $email,
                'atasan_id' => $atasanId ?? $wr1->id,
            ]);

            // Daftarkan pimpinan unit (Dekan, Kaprodi, Kabiro, KaUPT, Kabag TU) agar staf/bawahan di unitnya otomatis merujuk ke dirinya
            $isHeadOfUnit = collect($jabCodes)->intersect(['STR-DEKAN', 'STR-KAPRODI', 'STR-KABIRO', 'STR-KAUPT', 'STR-KABAG'])->isNotEmpty();
            if ($isHeadOfUnit) {
                $unitAtasanMap[$unitCode] = $created->id;
                if (in_array('STR-DEKAN', $jabCodes, true)) {
                    // Default atasan untuk prodi dan TU di bawah fakultas sebelum Kaprodi masing-masing didaftarkan
                    foreach ($unitMetaMap as $kodeAnak => $uAnak) {
                        if ($uAnak->parent?->kode === $unitCode && ! isset($unitAtasanMap[$kodeAnak])) {
                            $unitAtasanMap[$kodeAnak] = $created->id;
                        }
                    }
                }
            }
        }
    }
}
