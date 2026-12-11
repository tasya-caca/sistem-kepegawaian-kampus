<?php

namespace Tests\Feature;

use App\Exceptions\KomponenGajiTidakLengkapException;
use App\Models\AuditLog;
use App\Models\BebanMengajar;
use App\Models\Jabatan;
use App\Models\KomponenGaji;
use App\Models\Kontrak;
use App\Models\Notifikasi;
use App\Models\Pegawai;
use App\Models\Pengaturan;
use App\Models\Penggajian;
use App\Models\Presensi;
use App\Models\SlipGaji;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\PayrollService;
use App\Services\SalaryCalculatorService;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PayrollAndSalaryCalculatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::create(2026, 11, 15, 9, 0, 0));
        $this->seed(DatabaseSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_semua_pegawai_aktif_seeder_dapat_dihitung_tanpa_exception(): void
    {
        $calculator = app(SalaryCalculatorService::class);
        $komponenAktif = KomponenGaji::where('is_aktif', true)->get();
        $pegawais = Pegawai::with(['jabatans', 'unitKerja'])->where('is_aktif', true)->get();

        $this->assertGreaterThanOrEqual(60, $pegawais->count());

        foreach ($pegawais as $pegawai) {
            $hasil = $calculator->calculateForPegawai($pegawai, 11, 2026, false, $komponenAktif);
            $this->assertIsInt($hasil['gaji_pokok']);
            $this->assertIsInt($hasil['total_diterima']);
            $this->assertGreaterThan(0, $hasil['gaji_pokok'], "Gaji pokok {$pegawai->nip} harus > 0");
        }
    }

    public function test_kalkulator_gaji_eksak_tendik_dan_dosen_rangkap_jabatan_serta_potongan(): void
    {
        // Gunakan data & komponen terisolasi dengan tarif pasti
        KomponenGaji::query()->delete();

        $unit = UnitKerja::first();
        $jabUtama = Jabatan::create([
            'kode' => 'TST-UTAMA',
            'nama' => 'Jabatan Uji Utama',
            'jenis' => 'struktural',
            'tunjangan_default' => 700000,
            'level' => 2,
        ]);
        $jabRangkap = Jabatan::create([
            'kode' => 'TST-RANGKAP',
            'nama' => 'Jabatan Uji Rangkap',
            'jenis' => 'fungsional',
            'tunjangan_default' => 300000,
            'level' => 3,
        ]);
        $jabKedaluwarsa = Jabatan::create([
            'kode' => 'TST-EXPIRED',
            'nama' => 'Jabatan Uji Berakhir',
            'jenis' => 'struktural',
            'tunjangan_default' => 999999,
            'level' => 4,
        ]);

        KomponenGaji::create([
            'kode' => 'GP-UJI-3D', 'nama' => 'GP III/d Uji', 'jenis' => 'pendapatan',
            'kategori' => 'gaji_pokok', 'golongan' => 'III/d', 'status_kepegawaian' => 'tetap',
            'nominal' => 5000000, 'satuan' => 'tetap', 'is_aktif' => true,
        ]);
        KomponenGaji::create([
            'kode' => 'PRES-UJI', 'nama' => 'Presensi Uji', 'jenis' => 'pendapatan',
            'kategori' => 'tunjangan_presensi', 'nominal' => 25000, 'satuan' => 'per_hari', 'is_aktif' => true,
        ]);
        KomponenGaji::create([
            'kode' => 'SKS-UJI', 'nama' => 'Honor SKS Uji', 'jenis' => 'pendapatan',
            'kategori' => 'honor_sks', 'nominal' => 150000, 'satuan' => 'per_sks', 'is_aktif' => true,
        ]);
        KomponenGaji::create([
            'kode' => 'TELAT-UJI', 'nama' => 'Pot Terlambat Uji', 'jenis' => 'potongan',
            'kategori' => 'potongan_terlambat', 'nominal' => 15000, 'satuan' => 'per_kejadian', 'is_aktif' => true,
        ]);
        KomponenGaji::create([
            'kode' => 'ALPA-UJI', 'nama' => 'Pot Alpa Uji', 'jenis' => 'potongan',
            'kategori' => 'potongan_alpa', 'nominal' => 100000, 'satuan' => 'per_kejadian', 'is_aktif' => true,
        ]);

        // 1. Uji Tendik dengan 18 hadir + 2 terlambat (total hari hadir = 20) + 1 alpa
        $tendik = Pegawai::create([
            'nip' => '99990001',
            'nama_lengkap' => 'Tendik Eksak',
            'jenis_kelamin' => 'L',
            'tipe_pegawai' => 'tendik',
            'status_kepegawaian' => 'tetap',
            'unit_kerja_id' => $unit->id,
            'golongan' => 'III/d',
            'tanggal_masuk' => '2024-01-01',
            'is_aktif' => true,
        ]);
        $tendik->jabatans()->attach($jabUtama->id, ['unit_kerja_id' => $unit->id, 'is_utama' => true, 'tanggal_mulai' => '2024-01-01']);

        for ($d = 1; $d <= 18; $d++) {
            Presensi::create(['pegawai_id' => $tendik->id, 'tanggal' => sprintf('2026-10-%02d', $d), 'status' => 'hadir']);
        }
        for ($d = 19; $d <= 20; $d++) {
            Presensi::create(['pegawai_id' => $tendik->id, 'tanggal' => sprintf('2026-10-%02d', $d), 'status' => 'terlambat', 'menit_terlambat' => 20]);
        }
        Presensi::create(['pegawai_id' => $tendik->id, 'tanggal' => '2026-10-21', 'status' => 'alpa']);

        $calcTendik = app(SalaryCalculatorService::class)->calculateForPegawai($tendik, 10, 2026, false);
        // 5.000.000 + 700.000 + (20 * 25.000) - (2 * 15.000) - (1 * 100.000) = 6.200.000 - 130.000 = 6.070.000
        $this->assertSame(5000000, $calcTendik['gaji_pokok']);
        $this->assertSame(700000, $calcTendik['tunjangan_jabatan']);
        $this->assertSame(500000, $calcTendik['tunjangan_presensi']);
        $this->assertSame(0, $calcTendik['honor_sks']);
        $this->assertSame(130000, $calcTendik['total_potongan']);
        $this->assertSame(6070000, $calcTendik['total_diterima']);
        $this->assertFalse($calcTendik['potongan_melebihi_pendapatan']);

        // 2. Uji Dosen dengan rangkap jabatan aktif vs jabatan kedaluwarsa + 6 SKS disetujui (Nov 2026 = gasal 2026/2027)
        $dosen = Pegawai::create([
            'nip' => '99990002',
            'nama_lengkap' => 'Dosen Rangkap Eksak',
            'jenis_kelamin' => 'P',
            'tipe_pegawai' => 'dosen',
            'status_kepegawaian' => 'tetap',
            'unit_kerja_id' => $unit->id,
            'golongan' => 'III/d',
            'tanggal_masuk' => '2024-01-01',
            'is_aktif' => true,
        ]);
        $dosen->jabatans()->attach($jabUtama->id, ['unit_kerja_id' => $unit->id, 'is_utama' => true, 'tanggal_mulai' => '2024-01-01']);
        $dosen->jabatans()->attach($jabRangkap->id, ['unit_kerja_id' => $unit->id, 'is_utama' => false, 'tanggal_mulai' => '2025-01-01']);
        $dosen->jabatans()->attach($jabKedaluwarsa->id, ['unit_kerja_id' => $unit->id, 'is_utama' => false, 'tanggal_mulai' => '2023-01-01', 'tanggal_selesai' => '2026-10-01']);

        BebanMengajar::create([
            'pegawai_id' => $dosen->id,
            'tahun_akademik' => '2026/2027',
            'semester' => 'gasal',
            'kode_mk' => 'MK-01',
            'nama_mk' => 'Audit Sistem',
            'sks' => 6,
            'kelas' => 'A',
            'status_verifikasi' => 'disetujui',
        ]);

        $calcDosen = app(SalaryCalculatorService::class)->calculateForPegawai($dosen, 11, 2026, false);
        // Jabatan berakhir TIDAK ikut dihitung: 700.000 + 300.000 = 1.000.000
        $this->assertSame(1000000, $calcDosen['tunjangan_jabatan']);
        $this->assertSame(900000, $calcDosen['honor_sks']); // 6 * 150.000
        $this->assertSame(6900000, $calcDosen['total_diterima']); // 5.000.000 + 1.000.000 + 900.000

        // 3. Uji flag potongan melebihi pendapatan
        KomponenGaji::create([
            'kode' => 'POT-BESAR', 'nama' => 'Potongan Uji Besar', 'jenis' => 'potongan',
            'kategori' => 'potongan_lain', 'nominal' => 9000000, 'satuan' => 'tetap', 'is_aktif' => true,
        ]);
        $calcDefisit = app(SalaryCalculatorService::class)->calculateForPegawai($tendik, 11, 2026, false);
        $this->assertTrue($calcDefisit['potongan_melebihi_pendapatan']);
        $this->assertSame(0, $calcDefisit['total_diterima']);
    }

    public function test_pemetaan_semester_januari_dan_juli_menghasilkan_honor_sks_benar(): void
    {
        $dosen = Pegawai::where('nip', '199208152020122001')->first();
        BebanMengajar::where('pegawai_id', $dosen->id)->delete();

        BebanMengajar::create([
            'pegawai_id' => $dosen->id,
            'tahun_akademik' => '2026/2027',
            'semester' => 'gasal',
            'kode_mk' => 'SI-JAN',
            'nama_mk' => 'Rekayasa Kebutuhan',
            'sks' => 4,
            'kelas' => 'A',
            'status_verifikasi' => 'disetujui',
        ]);
        BebanMengajar::create([
            'pegawai_id' => $dosen->id,
            'tahun_akademik' => '2026/2027',
            'semester' => 'genap',
            'kode_mk' => 'SI-JUL',
            'nama_mk' => 'Arsitektur Enterprise',
            'sks' => 5,
            'kelas' => 'A',
            'status_verifikasi' => 'disetujui',
        ]);

        $calculator = app(SalaryCalculatorService::class);

        // Januari 2027 masih semester GASAL TA 2026/2027 (4 SKS x 150.000 = 600.000)
        $calcJan = $calculator->calculateForPegawai($dosen, 1, 2027, false);
        $this->assertSame(4, $calcJan['total_sks']);
        $this->assertSame(600000, $calcJan['honor_sks']);

        // Juli 2027 masih semester GENAP TA 2026/2027 (5 SKS x 150.000 = 750.000)
        $calcJul = $calculator->calculateForPegawai($dosen, 7, 2027, false);
        $this->assertSame(5, $calcJul['total_sks']);
        $this->assertSame(750000, $calcJul['honor_sks']);

        // Konfigurasi kustom di tabel pengaturan langsung dihormati
        Pengaturan::setValue('kalender_semester_json', '{"gasal_awal":[9,10,11,12],"gasal_akhir":[1,2],"genap":[3,4,5,6,7,8]}', 'akademik');
        $periodeFeb = SalaryCalculatorService::resolveAkademikPeriod(2, 2027);
        $this->assertSame('gasal', $periodeFeb['semester']);
        $this->assertSame('2026/2027', $periodeFeb['tahun_akademik']);
    }

    public function test_komponen_wajib_hilang_lempar_exception_dan_dilewati_saat_generate_draft_dengan_konfirmasi_parsial(): void
    {
        $adminPayroll = User::where('nip_nidn', '199003202017042001')->first();
        $unit = UnitKerja::first();

        // Pegawai tanpa komponen golongan yang cocok (Golongan V/x tidak ada di KomponenGaji, dan tidak ada GP tetap ber-golongan NULL)
        $pegBermasalah = Pegawai::create([
            'nip' => '99990088',
            'nama_lengkap' => 'Budi Tanpa Komponen',
            'jenis_kelamin' => 'L',
            'tipe_pegawai' => 'tendik',
            'status_kepegawaian' => 'tetap',
            'unit_kerja_id' => $unit->id,
            'golongan' => 'V/x',
            'tanggal_masuk' => '2025-01-01',
            'is_aktif' => true,
        ]);

        // 1. Direct calculator melempar exception khusus dengan pesan jelas (nama + komponen)
        try {
            app(SalaryCalculatorService::class)->calculateForPegawai($pegBermasalah, 11, 2026, false);
            $this->fail('Seharusnya melempar KomponenGajiTidakLengkapException');
        } catch (KomponenGajiTidakLengkapException $e) {
            $this->assertStringContainsString('Budi Tanpa Komponen', $e->getMessage());
            $this->assertStringContainsString('Gaji Pokok', $e->getMessage());
        }

        // 2. Generate draft melewati pegawai bermasalah dan menampilkan peringatan di halaman Proses Penggajian
        $this->actingAs($adminPayroll)
            ->post(route('payroll.proses.generate'), ['bulan' => 11, 'tahun' => 2026])
            ->assertRedirect()
            ->assertSessionHas('warning');

        $penggajian = Penggajian::where('bulan', 11)->where('tahun', 2026)->first();
        $this->assertNotNull($penggajian);
        $this->assertFalse(SlipGaji::where('penggajian_id', $penggajian->id)->where('pegawai_id', $pegBermasalah->id)->exists());
        $this->assertNotEmpty($penggajian->skipped_pegawai_json);

        $this->actingAs($adminPayroll)
            ->get(route('payroll.proses.index', ['periode_id' => $penggajian->id]))
            ->assertOk()
            ->assertSee('Budi Tanpa Komponen')
            ->assertSee('konfirmasi_parsial');

        // 3. Kunci TANPA centang konfirmasi parsial DITOLAK
        $this->actingAs($adminPayroll)
            ->post(route('payroll.proses.lock', $penggajian->id))
            ->assertSessionHas('error');
        $this->assertSame('draft', $penggajian->fresh()->status);

        // 4. Kunci DENGAN centang konfirmasi parsial BERHASIL dan masuk Audit Log beserta daftar pegawai dilewati
        $this->actingAs($adminPayroll)
            ->post(route('payroll.proses.lock', $penggajian->id), ['konfirmasi_parsial' => '1'])
            ->assertSessionHas('success');

        $penggajian->refresh();
        $this->assertSame('locked', $penggajian->status);
        $this->assertTrue($penggajian->konfirmasi_parsial);

        $auditLock = AuditLog::where('aksi', 'KUNCI_PENGGAJIAN')->where('model_id', $penggajian->id)->latest('id')->first();
        $this->assertNotNull($auditLock);
        $this->assertTrue($auditLock->data_baru['konfirmasi_parsial'] ?? false);
        $this->assertSame('99990088', $auditLock->data_baru['pegawai_dilewati'][0]['nip'] ?? null);
    }

    public function test_alur_payroll_draft_locked_unlock_released_observer_dan_hak_akses(): void
    {
        $adminPayroll = User::where('nip_nidn', '199003202017042001')->first();
        $adminSdm = User::where('nip_nidn', '198902142016032001')->first();
        $superAdmin = User::where('nip_nidn', '198801012015011001')->first();
        $pimpinan = User::where('nip_nidn', '197206152000031001')->first();
        $atasan = User::where('nip_nidn', '198405102012081001')->first();
        $dosenUser = User::where('nip_nidn', '199208152020122001')->first();
        $otherUser = User::where('nip_nidn', '199409112021031004')->first();

        // 1. Tolak generate periode masa depan (Desember 2026 saat sekarang 15 Nov 2026)
        $this->actingAs($adminPayroll)
            ->post(route('payroll.proses.generate'), ['bulan' => 12, 'tahun' => 2026])
            ->assertSessionHas('error');
        $this->assertNull(Penggajian::where('bulan', 12)->where('tahun', 2026)->first());

        // Tambah pegawai masa masuk masa depan & kontrak habis -> tidak boleh ikut draft Nov 2026
        $unit = UnitKerja::first();
        $pegMasaDepan = Pegawai::create([
            'nip' => '99990071', 'nama_lengkap' => 'Pegawai Baru Des', 'jenis_kelamin' => 'L',
            'tipe_pegawai' => 'tendik', 'status_kepegawaian' => 'tetap', 'unit_kerja_id' => $unit->id,
            'golongan' => 'III/b', 'tanggal_masuk' => '2026-12-01', 'is_aktif' => true,
        ]);
        $pegKontrakHabis = Pegawai::create([
            'nip' => '99990072', 'nama_lengkap' => 'Pegawai Kontrak Habis', 'jenis_kelamin' => 'L',
            'tipe_pegawai' => 'tendik', 'status_kepegawaian' => 'kontrak', 'unit_kerja_id' => $unit->id,
            'golongan' => null, 'tanggal_masuk' => '2025-01-01', 'is_aktif' => true,
        ]);
        Kontrak::create([
            'pegawai_id' => $pegKontrakHabis->id, 'nomor_kontrak' => 'EXP-01', 'jenis_kontrak' => 'PKWT',
            'tanggal_mulai' => '2025-01-01', 'tanggal_selesai' => '2026-10-15', 'status' => 'aktif',
        ]);

        // 2. Hitung draft Nov 2026
        $this->actingAs($adminPayroll)
            ->post(route('payroll.proses.generate'), ['bulan' => 11, 'tahun' => 2026])
            ->assertRedirect();

        $penggajian = Penggajian::where('bulan', 11)->where('tahun', 2026)->firstOrFail();
        $this->assertSame('draft', $penggajian->status);
        $this->assertFalse(SlipGaji::where('penggajian_id', $penggajian->id)->where('pegawai_id', $pegMasaDepan->id)->exists());
        $this->assertFalse(SlipGaji::where('penggajian_id', $penggajian->id)->where('pegawai_id', $pegKontrakHabis->id)->exists());

        // Nonaktifkan pegawai setelah draft dibuat, lalu hitung ulang -> slip lamanya terhapus & total_anggaran = SUM(slip)
        $pegDinonaktif = Pegawai::where('nip', '199409112021031004')->first();
        $pegDinonaktif->update(['is_aktif' => false]);

        $this->actingAs($adminPayroll)
            ->post(route('payroll.proses.generate'), ['bulan' => 11, 'tahun' => 2026])
            ->assertRedirect();

        $penggajian->refresh();
        $this->assertFalse(SlipGaji::where('penggajian_id', $penggajian->id)->where('pegawai_id', $pegDinonaktif->id)->exists());
        $this->assertSame(
            (int) SlipGaji::where('penggajian_id', $penggajian->id)->sum('total_diterima'),
            (int) $penggajian->total_anggaran
        );

        // Aktifkan lagi untuk test berikutnya & hitung ulang
        $pegDinonaktif->update(['is_aktif' => true]);
        $this->actingAs($adminPayroll)->post(route('payroll.proses.generate'), ['bulan' => 11, 'tahun' => 2026]);
        $penggajian->refresh();

        $slipDosen = SlipGaji::where('penggajian_id', $penggajian->id)->where('pegawai_id', $dosenUser->pegawai->id)->firstOrFail();

        // 3. Saat masih DRAFT:
        // - Rilis dari draft DITOLAK
        $this->actingAs($adminPayroll)
            ->post(route('payroll.proses.release', $penggajian->id))
            ->assertSessionHas('error');
        $this->assertSame('draft', $penggajian->fresh()->status);

        // - Pemilik slip mendapat 403 di /slip-gaji/{id} dan tidak melihat nominal draft di Kartu Profil
        $this->actingAs($dosenUser)->get(route('slip-gaji.show', $slipDosen->id))->assertForbidden();
        $this->actingAs($dosenUser)
            ->get(route('pegawai.kartu', ['pegawai' => $dosenUser->pegawai->id, 'bulan' => 11, 'tahun' => 2026]))
            ->assertOk()
            ->assertDontSee('Total Gaji Bersih Diterima');

        // - Pimpinan melihat badge 'Draft' di Kartu Profil, tapi 403 di slip draft lewat SlipGajiPolicy
        $this->actingAs($pimpinan)->get(route('slip-gaji.show', $slipDosen->id))->assertForbidden();
        $this->actingAs($pimpinan)
            ->get(route('pegawai.kartu', ['pegawai' => $dosenUser->pegawai->id, 'bulan' => 11, 'tahun' => 2026]))
            ->assertOk()
            ->assertSee('Draft')
            ->assertSee('Total Gaji Bersih Diterima');

        // 4. Kunci periode
        $this->actingAs($adminPayroll)
            ->post(route('payroll.proses.lock', $penggajian->id))
            ->assertSessionHas('success');
        $penggajian->refresh();
        $this->assertSame('locked', $penggajian->status);

        // - Generate ulang saat locked ditolak
        $this->actingAs($adminPayroll)
            ->post(route('payroll.proses.generate'), ['bulan' => 11, 'tahun' => 2026])
            ->assertSessionHas('error');

        // - Koreksi presensi untuk tanggal Nov 2026 (locked) ditolak
        $this->actingAs($adminSdm)
            ->post(route('admin.presensi.koreksi.store'), [
                'pegawai_id' => $dosenUser->pegawai->id,
                'tanggal' => '2026-11-10',
                'status' => 'hadir',
                'keterangan' => 'Coba ubah presensi bulan terkunci',
            ])
            ->assertSessionHas('error');

        // - Observer menolak update/delete langsung pada Penggajian & SlipGaji saat locked
        $nominalAwal = $slipDosen->total_diterima;
        $this->expectExceptionMessageOrAssert(fn () => $slipDosen->update(['total_diterima' => 1]));
        $this->expectExceptionMessageOrAssert(fn () => $penggajian->update(['total_anggaran' => 1]));

        // - Mengubah master KomponenGaji setelah locked TIDAK mengubah snapshot slip
        $kompPresensi = KomponenGaji::where('kategori', 'tunjangan_presensi')->firstOrFail();
        $kompPresensi->update(['nominal' => 99999]);
        $calcSnapshot = app(SalaryCalculatorService::class)->calculateForPegawai($dosenUser->pegawai, 11, 2026, true);
        $this->assertSame($nominalAwal, $calcSnapshot['total_diterima']);

        // - Pimpinan boleh melihat slip berstatus locked
        $this->actingAs($pimpinan)->get(route('slip-gaji.show', $slipDosen->id))->assertOk();

        // 5. Uji Buka Kunci (Unlock) oleh Admin Payroll
        $this->actingAs($adminPayroll)
            ->post(route('payroll.proses.unlock', $penggajian->id), ['alasan' => 'Perlu perbaikan tunjangan jabatan'])
            ->assertSessionHas('success');
        $this->assertSame('draft', $penggajian->fresh()->status);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'BUKA_KUNCI_PENGGAJIAN', 'model_id' => $penggajian->id]);

        // Kunci kembali lalu rilis
        $this->actingAs($adminPayroll)->post(route('payroll.proses.lock', $penggajian->id))->assertSessionHas('success');
        $this->actingAs($adminPayroll)->post(route('payroll.proses.release', $penggajian->id))->assertSessionHas('success');
        $this->assertSame('released', $penggajian->fresh()->status);

        // Buka kunci pada periode RELEASED ditolak
        $this->actingAs($adminPayroll)
            ->post(route('payroll.proses.unlock', $penggajian->id), ['alasan' => 'Coba buka setelah rilis'])
            ->assertSessionHas('error');
        $this->assertSame('released', $penggajian->fresh()->status);

        // Notifikasi rilis tidak memuat nominal Rp
        $notif = Notifikasi::where('user_id', $dosenUser->id)->where('judul', 'like', '%November 2026%')->first();
        $this->assertNotNull($notif);
        $this->assertStringNotContainsString('Rp ', $notif->pesan);

        // 6. Hak akses setelah released: pemilik OK (PDF & Kartu), Admin SDM / Atasan / Super Admin / orang lain 403 di slip, laporan gaji hanya Pimpinan & Payroll
        $pdfRes = $this->actingAs($dosenUser)->get(route('slip-gaji.pdf', $slipDosen->id));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));

        foreach ([$otherUser, $adminSdm, $atasan, $superAdmin] as $unauthorizedUser) {
            $this->actingAs($unauthorizedUser)->get(route('slip-gaji.show', $slipDosen->id))->assertForbidden();
        }

        $this->actingAs($adminSdm)->get(route('laporan.gaji'))->assertForbidden();
        $this->actingAs($pimpinan)->get(route('laporan.gaji'))->assertOk();
        $this->actingAs($adminPayroll)->get(route('laporan.gaji'))->assertOk();
    }

    public function test_ekspor_csv_menetralkan_formula_injection(): void
    {
        $adminPayroll = User::where('nip_nidn', '199003202017042001')->first();
        $penggajian = Penggajian::firstOrFail();

        $peg = Pegawai::first();
        SlipGaji::where('penggajian_id', $penggajian->id)->first();
        // Uji unit sanitizer langsung + endpoint ekspor
        $this->assertSame("'=SUM(A1:A2)", \App\Support\CsvSanitizer::escapeCell('=SUM(A1:A2)'));
        $this->assertSame("'+CMD", \App\Support\CsvSanitizer::escapeCell('+CMD'));
        $this->assertSame("'-1+1", \App\Support\CsvSanitizer::escapeCell('-1+1'));
        $this->assertSame("'@SUM", \App\Support\CsvSanitizer::escapeCell('@SUM'));

        $response = $this->actingAs($adminPayroll)->get(route('payroll.proses.export', $penggajian->id));
        $response->assertOk();
    }

    public function test_kalkulator_gaji_menghentikan_honor_sks_setelah_tanggal_selesai(): void
    {
        $dosen = Pegawai::where('nip', '199208152020122001')->firstOrFail();
        BebanMengajar::where('pegawai_id', $dosen->id)->forceDelete();

        // MK A berakhir 2026-11-30 (tetap dibayar di November, tidak dibayar di Desember)
        BebanMengajar::create([
            'pegawai_id' => $dosen->id,
            'tahun_akademik' => '2026/2027',
            'semester' => 'gasal',
            'kode_mk' => 'SI-SWP1',
            'nama_mk' => 'MK Paruh 1 Berakhir November',
            'sks' => 3,
            'kelas' => 'A',
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => '2026-11-30',
            'status_verifikasi' => 'disetujui',
            'slot_aktif' => 1,
        ]);

        // MK B aktif terus sepanjang semester
        BebanMengajar::create([
            'pegawai_id' => $dosen->id,
            'tahun_akademik' => '2026/2027',
            'semester' => 'gasal',
            'kode_mk' => 'SI-SWP2',
            'nama_mk' => 'MK Penuh Semester',
            'sks' => 2,
            'kelas' => 'A',
            'tanggal_mulai' => '2026-09-01',
            'tanggal_selesai' => null,
            'status_verifikasi' => 'disetujui',
            'slot_aktif' => 1,
        ]);

        $calc = new SalaryCalculatorService();
        $hasilNov = $calc->calculateForPegawai($dosen, 11, 2026);
        $hasilDes = $calc->calculateForPegawai($dosen, 12, 2026);

        $this->assertSame(5, $hasilNov['total_sks']);
        $this->assertSame(2, $hasilDes['total_sks']);
    }

    protected function expectExceptionMessageOrAssert(callable $fn): void
    {
        try {
            $fn();
            $this->fail('Seharusnya observer menolak modifikasi periode terkunci.');
        } catch (\RuntimeException $e) {
            $this->assertNotEmpty($e->getMessage());
        }
    }
}
