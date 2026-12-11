<?php

namespace Tests\Feature;

use App\Models\JadwalShift;
use App\Models\KomponenGaji;
use App\Models\Kontrak;
use App\Models\Pegawai;
use App\Models\Penggajian;
use App\Models\Presensi;
use App\Models\SlipGaji;
use App\Models\UnitKerja;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrossModuleIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_semua_halaman_utama_tiap_role_dapat_diakses_tanpa_error(): void
    {
        $superAdmin = User::where('nip_nidn', '198801012015011001')->first();
        $adminSdm = User::where('nip_nidn', '198902142016032001')->first();
        $adminPayroll = User::where('nip_nidn', '199003202017042001')->first();
        $atasan = User::where('nip_nidn', '198405102012081001')->first();
        $pimpinan = User::where('nip_nidn', '197206152000031001')->first();
        $dosen = User::where('nip_nidn', '199208152020122001')->first();

        // Halaman umum semua role
        foreach ([$superAdmin, $adminSdm, $adminPayroll, $atasan, $pimpinan, $dosen] as $u) {
            $this->actingAs($u)->get(route('dashboard'))->assertOk();
            $this->actingAs($u)->get(route('profil.show'))->assertOk();
            $this->actingAs($u)->get(route('notifikasi.index'))->assertOk();
            $this->actingAs($u)->get(route('presensi.index'))->assertOk();
            $this->actingAs($u)->get(route('cuti.index'))->assertOk();
            $this->actingAs($u)->get(route('slip-gaji.index'))->assertOk();
            $this->actingAs($u)->get(route('struktur.saya'))->assertOk();
        }

        // Direktori Pegawai hanya untuk pihak berwenang (Admin SDM, Payroll, Pimpinan, Atasan); Super Admin & Pegawai ditolak
        foreach ([$adminSdm, $adminPayroll, $atasan, $pimpinan] as $u) {
            $this->actingAs($u)->get(route('pencarian.index'))->assertOk();
        }
        foreach ([$superAdmin, $dosen] as $u) {
            $this->actingAs($u)->get(route('pencarian.index'))->assertForbidden();
        }

        // Khusus Dosen
        $this->actingAs($dosen)->get(route('sks.index'))->assertOk();

        // Atasan
        $this->actingAs($atasan)->get(route('atasan.cuti.index'))->assertOk();
        $this->actingAs($atasan)->get(route('atasan.sks.index'))->assertOk();
        $this->actingAs($atasan)->get(route('atasan.tim.index'))->assertOk();

        // Admin SDM
        $this->actingAs($adminSdm)->get(route('admin.pegawai.index'))->assertOk();
        $this->actingAs($adminSdm)->get(route('admin.pegawai.create'))->assertOk();
        $this->actingAs($adminSdm)->get(route('admin.unit-kerja.index'))->assertOk();
        $this->actingAs($adminSdm)->get(route('admin.jabatan.index'))->assertOk();
        $this->actingAs($adminSdm)->get(route('admin.cuti.master'))->assertOk();
        $this->actingAs($adminSdm)->get(route('pengumuman.index'))->assertOk();
        $this->actingAs($adminSdm)->get(route('admin.shift.index'))->assertOk();
        $this->actingAs($adminSdm)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($adminSdm)->get(route('organisasi.chart'))->assertOk();
        $this->actingAs($adminSdm)->get(route('laporan.index'))->assertOk();

        // Admin Payroll
        $this->actingAs($adminPayroll)->get(route('payroll.komponen.index'))->assertOk();
        $this->actingAs($adminPayroll)->get(route('payroll.proses.index'))->assertOk();
        $this->actingAs($adminPayroll)->get(route('laporan.index'))->assertOk();

        // Pimpinan
        $this->actingAs($pimpinan)->get(route('organisasi.chart'))->assertOk();
        $this->actingAs($pimpinan)->get(route('laporan.index'))->assertOk();

        // Super Admin
        $this->actingAs($superAdmin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('superadmin.audit.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('superadmin.pengaturan.index'))->assertOk();
    }

    public function test_pegawai_tidak_dapat_mengakses_slip_draft_atau_locked_sebelum_released(): void
    {
        $adminPayroll = User::where('nip_nidn', '199003202017042001')->first();
        $dosenUser = User::where('nip_nidn', '199208152020122001')->first();

        $bulan = now()->month;
        $tahun = now()->year;

        $this->actingAs($adminPayroll)
            ->post(route('payroll.proses.generate'), ['bulan' => $bulan, 'tahun' => $tahun])
            ->assertRedirect();

        $penggajian = Penggajian::where('bulan', $bulan)->where('tahun', $tahun)->first();
        $slipDosen = SlipGaji::where('penggajian_id', $penggajian->id)
            ->where('pegawai_id', $dosenUser->pegawai->id)
            ->first();

        // Saat status draft, rilis langsung ditolak & pegawai pemilik dilarang membuka slip langsung lewat URL
        $this->actingAs($adminPayroll)->post(route('payroll.proses.release', $penggajian->id))->assertSessionHas('error');
        $this->actingAs($dosenUser)->get(route('slip-gaji.show', $slipDosen->id))->assertForbidden();
        $this->actingAs($dosenUser)->get(route('slip-gaji.pdf', $slipDosen->id))->assertForbidden();

        // Admin Payroll tetap boleh mencetak preview PDF
        $this->actingAs($adminPayroll)->get(route('payroll.slip.pdf', $slipDosen->id))->assertOk();

        // Saat status locked, pegawai pemilik masih dilarang membuka slip
        $this->actingAs($adminPayroll)->post(route('payroll.proses.lock', $penggajian->id))->assertSessionHas('success');
        $this->actingAs($dosenUser)->get(route('slip-gaji.show', $slipDosen->id))->assertForbidden();

        // Setelah released dari locked, pemilik boleh melihat dan mengunduh
        $this->actingAs($adminPayroll)->post(route('payroll.proses.release', $penggajian->id))->assertSessionHas('success');
        $this->actingAs($dosenUser)->get(route('slip-gaji.show', $slipDosen->id))->assertOk();
        $this->actingAs($dosenUser)->get(route('slip-gaji.pdf', $slipDosen->id))->assertOk();
    }

    public function test_pembaruan_komponen_gaji_dan_filter_unit_laporan_csv(): void
    {
        $adminPayroll = User::where('nip_nidn', '199003202017042001')->first();
        $komponen = KomponenGaji::where('kode', 'TJ-PRES')->first();

        $this->actingAs($adminPayroll)
            ->put(route('payroll.komponen.update', $komponen->id), [
                'nama' => 'Tunjangan Kehadiran Harian',
                'nominal' => 40000,
                'satuan' => 'per_hari',
                'is_aktif' => 1,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertEquals(40000.0, (float) $komponen->fresh()->nominal);

        // Uji filter unit pada Laporan CSV
        $pimpinan = User::where('nip_nidn', '197206152000031001')->first();
        $fikom = UnitKerja::where('kode', 'FIKOM')->first();

        $res = $this->actingAs($pimpinan)->get(route('laporan.excel', [
            'bulan' => now()->month,
            'tahun' => now()->year,
            'unit_id' => $fikom->id,
        ]));
        $res->assertOk();
        $csvText = $res->streamedContent();
        $this->assertStringContainsString('Aulia', $csvText);
        $this->assertStringNotContainsString('Rektor', $csvText);
    }

    public function test_manajemen_kontrak_pegawai_shift_presensi_dan_koreksi_sdm(): void
    {
        $adminSdm = User::where('nip_nidn', '198902142016032001')->first();
        $pegawaiKontrak = Pegawai::where('nip', '199901012025011099')->first();

        // 1. Tambah kontrak baru di edit pegawai
        $this->actingAs($adminSdm)
            ->get(route('admin.pegawai.edit', $pegawaiKontrak->id))
            ->assertOk()
            ->assertSee('Tambah / Perpanjang Kontrak');

        $this->actingAs($adminSdm)
            ->post(route('admin.pegawai.kontrak.store', $pegawaiKontrak->id), [
                'nomor_kontrak' => '099/SK-SDM/2026',
                'jenis_kontrak' => 'PKWT',
                'tanggal_mulai' => now()->format('Y-m-d'),
                'tanggal_selesai' => now()->addYear()->format('Y-m-d'),
                'status' => 'aktif',
                'keterangan' => 'Perpanjangan kontrak 1 tahun',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $kontrakBaru = Kontrak::where('nomor_kontrak', '099/SK-SDM/2026')->first();
        $this->assertNotNull($kontrakBaru);
        $this->assertEquals('aktif', $kontrakBaru->status);

        // Update status kontrak
        $this->actingAs($adminSdm)
            ->put(route('admin.kontrak.update', $kontrakBaru->id), [
                'status' => 'selesai',
                'tanggal_selesai' => now()->addMonths(6)->format('Y-m-d'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertEquals('selesai', $kontrakBaru->fresh()->status);

        // 2. Jadwal shift tampil di portal presensi satpam (update atau buat shift hari ini via controller)
        $satpam = Pegawai::whereHas('unitKerja', fn ($q) => $q->where('kode', 'BAU-KAM'))->first();
        $this->assertNotNull($satpam);

        $this->actingAs($adminSdm)
            ->post(route('admin.shift.store'), [
                'pegawai_id' => $satpam->id,
                'tanggal' => now()->format('Y-m-d'),
                'shift' => 'siang',
                'lokasi_pos' => 'Pos Bendan Duwur',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->actingAs($satpam->user)
            ->get(route('presensi.index'))
            ->assertOk()
            ->assertSee('Jadwal Shift Keamanan Saya')
            ->assertSee('Pos Bendan Duwur');

        // 3. Koreksi presensi Admin SDM
        $this->actingAs($satpam->user)->get(route('admin.presensi.koreksi.index'))->assertForbidden();
        $this->actingAs($adminSdm)->get(route('admin.presensi.koreksi.index'))->assertOk();

        $tglKoreksi = now()->subDays(2)->format('Y-m-d');
        $this->actingAs($adminSdm)
            ->post(route('admin.presensi.koreksi.store'), [
                'pegawai_id' => $pegawaiKontrak->id,
                'tanggal' => $tglKoreksi,
                'status' => 'hadir',
                'jam_masuk' => '07:55',
                'jam_keluar' => '16:35',
                'keterangan' => 'Lupa absen keluar di sistem',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue(
            Presensi::where('pegawai_id', $pegawaiKontrak->id)
                ->whereDate('tanggal', $tglKoreksi)
                ->where('status', 'hadir')
                ->whereNotNull('jam_keluar')
                ->exists()
        );
    }

    public function test_direktori_pegawai_profil_publik_vs_profil_lengkap_dan_gaji(): void
    {
        $dosenUser = User::where('nip_nidn', '199208152020122001')->first(); // Dr. Aulia Rahmawati (pegawai)
        $rekanSatuUnit = Pegawai::where('nip', '198506182012031026')->first(); // Bambang Wicaksono (bukan bawahan atasan SI)
        $bawahanSi = $dosenUser->pegawai; // Dr. Aulia (bawahan langsung Kaprodi SI)
        $atasan = User::where('nip_nidn', '198405102012081001')->first(); // Kaprodi SI
        $pimpinan = User::where('nip_nidn', '197206152000031001')->first(); // Rektor

        $this->assertNotNull($rekanSatuUnit);

        // 1. Kotak pencarian di topbar dihapus; Pegawai biasa & Super Admin tidak memiliki menu/akses Direktori Pegawai
        $this->actingAs($dosenUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Direktori Pegawai')
            ->assertDontSee('Cari Direktori:');

        $this->actingAs($dosenUser)->get(route('pencarian.index'))->assertForbidden();
        $this->actingAs($dosenUser)->getJson('/api/pencarian-pegawai?q=Bambang')->assertForbidden();

        // 2. Pegawai biasa DITOLAK (403) saat mencoba membuka Profil Publik maupun Kartu Profil rekan lain
        $this->actingAs($dosenUser)->get(route('pegawai.publik', $rekanSatuUnit->id))->assertForbidden();
        $this->actingAs($dosenUser)->get(route('pegawai.kartu', $rekanSatuUnit->id))->assertForbidden();

        // 3. Pimpinan & Admin SDM tetap bisa memakai menu Direktori Pegawai (tanpa kotak pencarian topbar)
        $this->actingAs($pimpinan)
            ->get(route('pencarian.index', ['q' => 'Bambang']))
            ->assertOk()
            ->assertDontSee('Cari Direktori:')
            ->assertSee($rekanSatuUnit->nama_lengkap);

        // Atasan pada Direktori Pegawai hanya dapat mencari bawahan langsungnya (bukan unit lain)
        $nonBawahan = Pegawai::where('nip', '199301282019081011')->first(); // Staf BMSI
        $this->actingAs($atasan)
            ->get(route('pencarian.index'))
            ->assertOk()
            ->assertDontSee('Cari Direktori:')
            ->assertSee($bawahanSi->nama_lengkap)
            ->assertDontSee($nonBawahan->nama_lengkap);

        // Di halaman Struktur Saya, daftar atasan/bawahan/rekan hanya informasional (tidak bisa diklik masuk ke profil/kartu oleh role mana pun)
        $this->actingAs($dosenUser)
            ->get(route('struktur.saya'))
            ->assertOk()
            ->assertDontSee(route('pegawai.publik', $rekanSatuUnit->id))
            ->assertDontSee(route('pegawai.kartu', $rekanSatuUnit->id))
            ->assertDontSee(route('pegawai.publik', $atasan->pegawai->id))
            ->assertDontSee(route('pegawai.kartu', $atasan->pegawai->id));

        foreach ([$atasan, $pimpinan] as $roleUser) {
            $this->actingAs($roleUser)
                ->get(route('struktur.saya'))
                ->assertOk()
                ->assertDontSee(route('pegawai.publik', $rekanSatuUnit->id))
                ->assertDontSee(route('pegawai.kartu', $rekanSatuUnit->id))
                ->assertDontSee(route('pegawai.publik', $bawahanSi->id))
                ->assertDontSee(route('pegawai.kartu', $bawahanSi->id));
        }

        // 4. Pegawai biasa hanya melihat gaji miliknya sendiri pada periode yang sudah dirilis (bukan draft/estimasi)
        $this->actingAs($dosenUser)
            ->get(route('pegawai.kartu', $bawahanSi->id))
            ->assertOk()
            ->assertDontSee('Total Gaji Bersih Diterima');

        $periodeRilis = now()->subMonth();
        $this->actingAs($dosenUser)
            ->get(route('pegawai.kartu', [
                'pegawai' => $bawahanSi->id,
                'bulan' => $periodeRilis->month,
                'tahun' => $periodeRilis->year,
            ]))
            ->assertOk()
            ->assertSee('Total Gaji Bersih Diterima');

        // 5. Atasan bisa melihat Profil Lengkap bawahan langsung (termasuk NIP & presensi), tapi BUKAN gaji
        $this->actingAs($atasan)
            ->get(route('pegawai.kartu', $bawahanSi->id))
            ->assertOk()
            ->assertSee($bawahanSi->nip)
            ->assertSee('Status Presensi Hari Ini')
            ->assertSee('Rincian gaji bersifat rahasia')
            ->assertDontSee('Total Gaji Bersih Diterima');

        // Atasan tidak boleh membuka Kartu Profil Lengkap pegawai di luar bawahannya (403)
        $nonBawahan = Pegawai::where('nip', '199301282019081011')->first(); // Staf BMSI
        $this->actingAs($atasan)
            ->get(route('pegawai.kartu', $nonBawahan->id))
            ->assertForbidden();

        // 6. Pimpinan dapat melihat Profil Lengkap beserta rincian gaji siapa pun
        $this->actingAs($pimpinan)
            ->get(route('pegawai.kartu', $bawahanSi->id))
            ->assertOk()
            ->assertSee($bawahanSi->nip)
            ->assertSee('Status Presensi Hari Ini')
            ->assertSee('Total Gaji Bersih Diterima');
    }

    public function test_struktur_fakultas_multi_prodi_fikom_dan_fakultas_tunggal_psikologi(): void
    {
        $fikom = UnitKerja::where('kode', 'FIKOM')->with('childrenRecursive')->firstOrFail();
        $siega = UnitKerja::where('kode', 'FIKOM-SIEGA')->with('childrenRecursive')->firstOrFail();
        $fpsi = UnitKerja::where('kode', 'FPSI')->with('childrenRecursive')->firstOrFail();

        // FIKOM memiliki beberapa prodi: TI + rumpun SIEGA (SI, E-Commerce, Game Technology, SI + Akuntansi)
        $this->assertTrue(UnitKerja::where('kode', 'FIKOM-TI')->where('parent_id', $fikom->id)->exists());
        $this->assertSame(
            ['FIKOM-EC', 'FIKOM-GT', 'FIKOM-SI', 'FIKOM-SIAK'],
            $siega->children->pluck('kode')->sort()->values()->all()
        );

        // Fakultas Psikologi hanya memiliki 1 program studi (S1 Psikologi) + Tata Usaha
        $prodiPsikologi = $fpsi->children->where('tipe', 'prodi');
        $this->assertCount(1, $prodiPsikologi);
        $this->assertSame('FPSI-PSI', $prodiPsikologi->first()->kode);

        // Dekan FIKOM melihat seluruh prodi di bawah fakultasnya pada halaman Tim Unit
        $dekanFikom = User::where('nip_nidn', '197808182005011001')->firstOrFail();
        $this->actingAs($dekanFikom)
            ->get(route('atasan.tim.index'))
            ->assertOk()
            ->assertSee('Samuel Adi Nugroho') // Kaprodi TI
            ->assertSee('Yohanes Dwi Prasetyo') // Kaprodi SI (SIEGA)
            ->assertSee('Theresia Vania Wijaya') // E-Commerce (SIEGA)
            ->assertSee('Kornelius Evan Prasetyo') // Game Technology (SIEGA)
            ->assertSee('Helena Clarissa Tanuwijaya') // SI+Akuntansi (SIEGA)
            ->assertSee('Aulia Rahmawati'); // Dosen SI (bawahan langsung Kaprodi SI)

        // Dekan Psikologi melihat 1 prodi S1 Psikologi & TU Psikologi
        $dekanPsikologi = User::where('nip_nidn', '197805042003022043')->firstOrFail();
        $this->actingAs($dekanPsikologi)
            ->get(route('atasan.tim.index'))
            ->assertOk()
            ->assertSee('Lucia Widya Paramita') // Kaprodi S1 Psikologi
            ->assertSee('Bernadeta Nirmala Putri') // Dosen S1 Psikologi
            ->assertSee('Bagas Adhi Pratama'); // TU Psikologi
    }
}
