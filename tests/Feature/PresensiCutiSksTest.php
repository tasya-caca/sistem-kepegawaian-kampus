<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BebanMengajar;
use App\Models\JadwalShift;
use App\Models\JenisCuti;
use App\Models\KalenderLibur;
use App\Models\MataKuliah;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\Penggajian;
use App\Models\Presensi;
use App\Models\UnitKerja;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PresensiCutiSksTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_presensi_masuk_keluar_dan_cegah_absen_ganda(): void
    {
        $dosenUser = User::where('nip_nidn', '199208152020122001')->first();

        // Absen masuk pertama berhasil
        $this->actingAs($dosenUser)
            ->post(route('presensi.masuk'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue(
            Presensi::where('pegawai_id', $dosenUser->pegawai->id)
                ->whereDate('tanggal', now()->toDateString())
                ->exists()
        );

        // Absen masuk kedua di hari yang sama ditolak
        $this->actingAs($dosenUser)
            ->post(route('presensi.masuk'))
            ->assertRedirect()
            ->assertSessionHas('error');

        // Absen keluar berhasil
        $this->actingAs($dosenUser)
            ->post(route('presensi.keluar'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $presensi = Presensi::where('pegawai_id', $dosenUser->pegawai->id)
            ->whereDate('tanggal', now()->toDateString())
            ->first();
        $this->assertNotNull($presensi->jam_keluar);

        // Filter Rekap Presensi: Per Bulan, Custom Tanggal, & Keseluruhan + Diagram Lingkaran
        $this->actingAs($dosenUser)
            ->get(route('presensi.index', ['mode' => 'bulan', 'bulan' => now()->month, 'tahun' => now()->year]))
            ->assertOk()
            ->assertSee('presensiDoughnutChart')
            ->assertSee('Diagram Proporsi Kehadiran');

        $this->actingAs($dosenUser)
            ->get(route('presensi.index', [
                'mode' => 'custom',
                'tanggal_mulai' => now()->subDays(5)->toDateString(),
                'tanggal_selesai' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertSee('presensiDoughnutChart');

        $this->actingAs($dosenUser)
            ->get(route('presensi.index', ['mode' => 'semua']))
            ->assertOk()
            ->assertSee('Keseluruhan Riwayat Presensi')
            ->assertSee('presensiDoughnutChart');
    }

    public function test_pengajuan_dan_persetujuan_cuti_atasan(): void
    {
        $dosenUser = User::where('nip_nidn', '199208152020122001')->first();
        $atasanUser = User::where('nip_nidn', '198405102012081001')->first();
        $jenisCuti = JenisCuti::where('kode', 'CT')->first();

        // Tanggal yang sudah berlalu dibekukan di UI & ditolak validasi backend
        $kemarin = now()->subDay()->format('Y-m-d');
        $this->actingAs($dosenUser)
            ->get(route('cuti.index'))
            ->assertOk()
            ->assertSee('min="' . now()->format('Y-m-d') . '"', false);

        $this->actingAs($dosenUser)
            ->post(route('cuti.store'), [
                'jenis_cuti_id' => $jenisCuti->id,
                'tanggal_mulai' => $kemarin,
                'tanggal_selesai' => now()->format('Y-m-d'),
                'alasan' => 'Mencoba memilih tanggal kemarin',
            ])
            ->assertSessionHasErrors('tanggal_mulai');

        // Pilih Senin-Selasa minggu depan agar pasti hari kerja
        $senin = now()->next(\Carbon\Carbon::MONDAY);
        $selasa = $senin->copy()->addDay();

        $this->actingAs($dosenUser)
            ->post(route('cuti.store'), [
                'jenis_cuti_id' => $jenisCuti->id,
                'tanggal_mulai' => $senin->format('Y-m-d'),
                'tanggal_selesai' => $selasa->format('Y-m-d'),
                'alasan' => 'Keperluan keluarga penting',
            ])
            ->assertRedirect(route('cuti.index'))
            ->assertSessionHas('success');

        $cuti = PengajuanCuti::latest('id')->first();
        $this->assertEquals(2, $cuti->jumlah_hari);
        $this->assertEquals('menunggu', $cuti->status);

        // Atasan menyetujui
        $this->actingAs($atasanUser)
            ->post(route('atasan.cuti.decide', $cuti->id), [
                'status' => 'disetujui',
                'catatan_atasan' => 'Disetujui Kaprodi',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertEquals('disetujui', $cuti->fresh()->status);

        // Status presensi otomatis terisi izin
        $this->assertTrue(
            Presensi::where('pegawai_id', $dosenUser->pegawai->id)
                ->whereDate('tanggal', $senin->format('Y-m-d'))
                ->where('status', 'izin')
                ->exists()
        );
    }

    public function test_input_dan_verifikasi_sks_khusus_dosen(): void
    {
        $dosenUser = User::where('nip_nidn', '199208152020122001')->first();
        $atasanUser = User::where('nip_nidn', '198405102012081001')->first();
        $tendikUser = User::where('nip_nidn', '199409112021031004')->first();

        // Tendik tidak boleh mengakses modul SKS
        $this->actingAs($tendikUser)->get(route('sks.index'))->assertForbidden();

        // Dosen biasa, Admin SDM, & Kepala TU non-akademik tidak boleh mengakses Master Mata Kuliah
        $this->actingAs($dosenUser)->get(route('atasan.mata-kuliah.index'))->assertForbidden();
        $adminSdm = User::where('nip_nidn', '198902142016032001')->firstOrFail();
        $this->actingAs($adminSdm)->get(route('atasan.mata-kuliah.index'))->assertForbidden();
        $kepalaTu = User::where('nip_nidn', '198811092014021032')->firstOrFail(); // FIKOM-TU
        $this->actingAs($kepalaTu)->get(route('atasan.mata-kuliah.index'))->assertForbidden();

        // Kaprodi SI menambahkan mata kuliah baru pada prodi FIKOM-SI (langsung aktif)
        $fikomSiUnit = UnitKerja::where('kode', 'FIKOM-SI')->firstOrFail();
        $this->actingAs($atasanUser)
            ->post(route('atasan.mata-kuliah.store'), [
                'unit_kerja_id' => $fikomSiUnit->id,
                'kode_mk' => 'SI-999',
                'nama_mk' => 'Arsitektur Enterprise Kampus',
                'sks' => 3,
                'semester_rekomendasi' => 'gasal',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $mkBaru = MataKuliah::where('kode_mk', 'SI-999')->firstOrFail();
        $this->assertTrue($mkBaru->is_aktif);

        // Kaprodi SI tidak boleh mengubah mata kuliah milik Psikologi (403)
        $mkPsikologi = MataKuliah::where('kode_mk', 'PSI-201')->firstOrFail();
        $this->actingAs($atasanUser)
            ->patch(route('atasan.mata-kuliah.toggle', $mkPsikologi->id))
            ->assertForbidden();

        // Dekan FIKOM berhak mengelola mata kuliah lintas prodi di bawah fakultasnya (FIKOM-TI & FIKOM-SI)
        $dekanFikom = User::where('nip_nidn', '197808182005011001')->firstOrFail();
        $this->actingAs($dekanFikom)
            ->put(route('atasan.mata-kuliah.update', $mkBaru->id), [
                'unit_kerja_id' => $fikomSiUnit->id,
                'kode_mk' => 'SI-999',
                'nama_mk' => 'Arsitektur Enterprise Kampus Lanjut',
                'sks' => 4,
                'semester_rekomendasi' => 'gasal',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertSame(4, $mkBaru->fresh()->sks);

        // Dosen tidak boleh memilih mata kuliah dari prodi/fakultas lain
        $this->actingAs($dosenUser)
            ->post(route('sks.store'), [
                'mata_kuliah_id' => $mkPsikologi->id,
                'tahun_akademik' => '2026/2027',
                'semester' => 'gasal',
                'kelas' => 'A',
            ])
            ->assertSessionHasErrors('mata_kuliah_id');

        // Dosen memilih MK dari Master Mata Kuliah prodi sendiri (kode/nama/sks diambil otomatis dari master)
        $this->actingAs($dosenUser)
            ->post(route('sks.store'), [
                'mata_kuliah_id' => $mkBaru->id,
                'tahun_akademik' => '2026/2027',
                'semester' => 'gasal',
                'kelas' => 'A',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $beban = BebanMengajar::where('kode_mk', 'SI-999')->first();
        $this->assertEquals('menunggu', $beban->status_verifikasi);
        $this->assertSame($mkBaru->id, $beban->mata_kuliah_id);
        $this->assertSame(4, $beban->sks);

        // Atasan memverifikasi SKS
        $this->actingAs($atasanUser)
            ->post(route('atasan.sks.decide', $beban->id), [
                'status_verifikasi' => 'disetujui',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertEquals('disetujui', $beban->fresh()->status_verifikasi);

        // Input duplikat MK + kelas pada semester & TA yang sama ditolak dengan ramah
        $this->actingAs($dosenUser)
            ->post(route('sks.store'), [
                'mata_kuliah_id' => $mkBaru->id,
                'tahun_akademik' => '2026/2027',
                'semester' => 'gasal',
                'kelas' => 'a',
            ])
            ->assertSessionHas('error');

        // Atasan (Kaprodi) TIDAK boleh memverifikasi SKS miliknya sendiri (403)
        $bebanKaprodi = BebanMengajar::create([
            'pegawai_id' => $atasanUser->pegawai->id,
            'tahun_akademik' => '2026/2027',
            'semester' => 'gasal',
            'kode_mk' => 'SI-KPD',
            'nama_mk' => 'Kapita Selekta Kaprodi',
            'sks' => 2,
            'kelas' => 'A',
            'status_verifikasi' => 'menunggu',
        ]);

        $this->actingAs($atasanUser)
            ->post(route('atasan.sks.decide', $bebanKaprodi->id), ['status_verifikasi' => 'disetujui'])
            ->assertForbidden();

        // Pengajuan sendiri tidak muncul di inbox verifikasi SKS atasan
        $this->actingAs($atasanUser)
            ->get(route('atasan.sks.index'))
            ->assertOk()
            ->assertDontSee('SI-KPD');

        // Mata kuliah & total SKS tiap prodi/jabatan berbeda sesuai bidang masing-masing
        $dosenPsikologi = User::where('nip_nidn', '198301252010052045')->firstOrFail();

        $this->actingAs($dosenPsikologi)
            ->get(route('sks.index'))
            ->assertOk()
            ->assertSee('PSI-')
            ->assertDontSee('Manajemen Proyek Sistem Informasi');

        $this->actingAs($dekanFikom)
            ->get(route('sks.index'))
            ->assertOk()
            ->assertSee('FKM-401')
            ->assertSee('6 SKS')
            ->assertDontSee('Tata Kelola &amp; Audit TI');
    }

    public function test_command_presensi_alpa_harian_dan_proteksi_cuti_periode_terkunci(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 7, 23, 55, 0));

        try {
            $dosen = Pegawai::where('nip', '199208152020122001')->firstOrFail();
            $kaprodi = Pegawai::where('nip', '198405102012081001')->firstOrFail();
            $satpam = Pegawai::whereHas('unitKerja', fn ($q) => $q->where('kode', 'BAU-KAM'))->firstOrFail();
            $jenisCuti = JenisCuti::where('kode', 'CT')->firstOrFail();

            // Siapkan kondisi pengecualian pada Senin 2026-12-07 (bulan aktif belum dirilis):
            // - Kaprodi sudah absen hadir
            Presensi::where('pegawai_id', $kaprodi->id)->whereDate('tanggal', '2026-12-07')->delete();
            Presensi::create(['pegawai_id' => $kaprodi->id, 'tanggal' => '2026-12-07', 'status' => 'hadir']);
            // - Dosen punya cuti disetujui pada 2026-12-07
            Presensi::where('pegawai_id', $dosen->id)->whereDate('tanggal', '2026-12-07')->delete();
            PengajuanCuti::create([
                'pegawai_id' => $dosen->id,
                'jenis_cuti_id' => $jenisCuti->id,
                'tanggal_mulai' => '2026-12-07',
                'tanggal_selesai' => '2026-12-07',
                'jumlah_hari' => 1,
                'alasan' => 'Izin resmi',
                'status' => 'disetujui',
            ]);
            // - Satpam punya jadwal shift libur
            Presensi::where('pegawai_id', $satpam->id)->whereDate('tanggal', '2026-12-07')->delete();
            JadwalShift::where('pegawai_id', $satpam->id)->whereDate('tanggal', '2026-12-07')->delete();
            JadwalShift::create([
                'pegawai_id' => $satpam->id,
                'tanggal' => '2026-12-07',
                'shift' => 'libur',
            ]);

            // Pegawai aktif lain tanpa absen ditandai alpa
            $tendik = Pegawai::where('nip', '199409112021031004')->firstOrFail();
            Presensi::where('pegawai_id', $tendik->id)->whereDate('tanggal', '2026-12-07')->delete();

            // Jalankan command
            $this->artisan('presensi:tandai-alpa', ['--tanggal' => '2026-12-07'])
                ->assertSuccessful();

            // Kaprodi tetap hadir, Dosen & Satpam TIDAK ditandai alpa
            $this->assertSame('hadir', Presensi::where('pegawai_id', $kaprodi->id)->whereDate('tanggal', '2026-12-07')->value('status'));
            $this->assertFalse(Presensi::where('pegawai_id', $dosen->id)->whereDate('tanggal', '2026-12-07')->where('status', 'alpa')->exists());
            $this->assertFalse(Presensi::where('pegawai_id', $satpam->id)->whereDate('tanggal', '2026-12-07')->where('status', 'alpa')->exists());

            $this->assertSame('alpa', Presensi::where('pegawai_id', $tendik->id)->whereDate('tanggal', '2026-12-07')->value('status'));

            // Jalankan lagi pada hari yang sama -> idempotent
            $this->artisan('presensi:tandai-alpa', ['--tanggal' => '2026-12-07'])
                ->assertSuccessful();

            // Akhir pekan (Minggu 2026-12-06) & hari libur (Selasa 2026-12-08) dilewati
            Presensi::where('pegawai_id', $tendik->id)->whereDate('tanggal', '2026-12-06')->delete();
            $this->artisan('presensi:tandai-alpa', ['--tanggal' => '2026-12-06'])
                ->assertSuccessful();
            $this->assertFalse(Presensi::whereDate('tanggal', '2026-12-06')->where('status', 'alpa')->exists());

            Presensi::where('pegawai_id', $tendik->id)->whereDate('tanggal', '2026-12-08')->delete();
            KalenderLibur::firstOrCreate(['tanggal' => '2026-12-08'], ['nama' => 'Libur Uji', 'jenis' => 'kampus']);
            $this->artisan('presensi:tandai-alpa', ['--tanggal' => '2026-12-08'])
                ->assertSuccessful();
            $this->assertFalse(Presensi::whereDate('tanggal', '2026-12-08')->where('status', 'alpa')->exists());

            // Tanggal pada bulan penggajian RELEASED (2026-11) dilewati oleh command
            Presensi::where('pegawai_id', $tendik->id)->whereDate('tanggal', '2026-11-16')->delete();
            $this->artisan('presensi:tandai-alpa', ['--tanggal' => '2026-11-16'])
                ->assertSuccessful();
            $this->assertFalse(Presensi::where('pegawai_id', $tendik->id)->whereDate('tanggal', '2026-11-16')->exists());

            // Approval cuti yang menyentuh periode penggajian RELEASED/LOCKED ditolak
            $periodeReleased = Penggajian::where('status', 'released')->firstOrFail();
            $tglReleased = Carbon::create($periodeReleased->tahun, $periodeReleased->bulan, 10);
            if ($tglReleased->isWeekend()) {
                $tglReleased->next(Carbon::MONDAY);
            }
            $cutiLockedPeriod = PengajuanCuti::create([
                'pegawai_id' => $dosen->id,
                'jenis_cuti_id' => $jenisCuti->id,
                'tanggal_mulai' => $tglReleased->format('Y-m-d'),
                'tanggal_selesai' => $tglReleased->format('Y-m-d'),
                'jumlah_hari' => 1,
                'alasan' => 'Cuti susulan bulan terkunci',
                'status' => 'menunggu',
            ]);

            $atasanUser = User::where('nip_nidn', '198405102012081001')->firstOrFail();
            $this->actingAs($atasanUser)
                ->post(route('atasan.cuti.decide', $cutiLockedPeriod->id), ['status' => 'disetujui'])
                ->assertSessionHas('error');
            $this->assertSame('menunggu', $cutiLockedPeriod->fresh()->status);
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_absen_keluar_tendik_pulang_cepat_wajib_alasan_dan_lembur_otomatis_sedangkan_dosen_fleksibel(): void
    {
        try {
            // 1. Tendik pulang cepat (14:30 WIB, jam pulang 16:30 WIB -> 120 menit sebelum pulang)
            Carbon::setTestNow(Carbon::create(2026, 12, 11, 8, 0, 0));
            $tendikUser = User::where('nip_nidn', '199409112021031004')->firstOrFail();
            $tendikPegawaiId = $tendikUser->pegawai->id;
            Presensi::where('pegawai_id', $tendikPegawaiId)->whereDate('tanggal', '2026-12-11')->delete();

            $this->actingAs($tendikUser)
                ->post(route('presensi.masuk'))
                ->assertSessionHas('success');

            Carbon::setTestNow(Carbon::create(2026, 12, 11, 14, 30, 0));
            // Tanpa alasan ditolak validasi
            $this->actingAs($tendikUser)
                ->post(route('presensi.keluar'), [])
                ->assertSessionHasErrors('catatan_pulang');

            $logMasihBelumKeluar = Presensi::where('pegawai_id', $tendikPegawaiId)->whereDate('tanggal', '2026-12-11')->firstOrFail();
            $this->assertNull($logMasihBelumKeluar->jam_keluar);

            // Dengan alasan minimal 5 karakter -> berhasil sebagai pulang_cepat
            $this->actingAs($tendikUser)
                ->post(route('presensi.keluar'), [
                    'catatan_pulang' => 'Mengantar keluarga kontrol ke rumah sakit',
                ])
                ->assertSessionHas('success');

            $logPulangCepat = $logMasihBelumKeluar->fresh();
            $this->assertSame('pulang_cepat', $logPulangCepat->status_pulang);
            $this->assertSame(120, $logPulangCepat->menit_pulang_cepat);
            $this->assertSame(0, $logPulangCepat->menit_lembur);
            $this->assertSame('Mengantar keluarga kontrol ke rumah sakit', $logPulangCepat->catatan_pulang);

            // 2. Tendik lembur (18:00 WIB -> +90 menit melewati 16:30 + toleransi 30 mnt)
            Carbon::setTestNow(Carbon::create(2026, 12, 12, 8, 5, 0));
            Presensi::where('pegawai_id', $tendikPegawaiId)->whereDate('tanggal', '2026-12-12')->delete();
            $this->actingAs($tendikUser)->post(route('presensi.masuk'))->assertSessionHas('success');

            Carbon::setTestNow(Carbon::create(2026, 12, 12, 18, 0, 0));
            $this->actingAs($tendikUser)
                ->post(route('presensi.keluar'), [
                    'catatan_pulang' => 'Menyelesaikan rekonsiliasi data SDM',
                ])
                ->assertSessionHas('success');

            $logLembur = Presensi::where('pegawai_id', $tendikPegawaiId)->whereDate('tanggal', '2026-12-12')->firstOrFail();
            $this->assertSame('lembur', $logLembur->status_pulang);
            $this->assertSame(0, $logLembur->menit_pulang_cepat);
            $this->assertSame(90, $logLembur->menit_lembur);

            // 3. Dosen jadwal fleksibel: pulang pukul 14:30 tanpa alasan tetap dicatat normal
            $dosenUser = User::where('nip_nidn', '199208152020122001')->firstOrFail();
            $dosenPegawaiId = $dosenUser->pegawai->id;
            Presensi::where('pegawai_id', $dosenPegawaiId)->whereDate('tanggal', '2026-12-11')->delete();

            Carbon::setTestNow(Carbon::create(2026, 12, 11, 8, 10, 0));
            $this->actingAs($dosenUser)->post(route('presensi.masuk'))->assertSessionHas('success');

            Carbon::setTestNow(Carbon::create(2026, 12, 11, 14, 30, 0));
            $this->actingAs($dosenUser)
                ->post(route('presensi.keluar'), [])
                ->assertSessionHas('success');

            $logDosen = Presensi::where('pegawai_id', $dosenPegawaiId)->whereDate('tanggal', '2026-12-11')->firstOrFail();
            $this->assertSame('normal', $logDosen->status_pulang);
            $this->assertSame(0, $logDosen->menit_pulang_cepat);
            $this->assertSame(0, $logDosen->menit_lembur);

            // 4. Halaman presensi & tim atasan menampilkan informasi pulang cepat & lembur
            $this->actingAs($tendikUser)
                ->get(route('presensi.index'))
                ->assertOk()
                ->assertSee('PULANG CEPAT')
                ->assertSee('LEMBUR');

            $atasanUser = User::where('nip_nidn', '198405102012081001')->firstOrFail();
            $this->actingAs($atasanUser)
                ->get(route('atasan.tim.index'))
                ->assertOk()
                ->assertSee('Pulang Cepat')
                ->assertSee('Lembur');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_riwayat_tanggal_soft_delete_dan_pengakhiran_sks_tengah_semester(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 11, 9, 0, 0));

        try {
            $dosenUser = User::where('nip_nidn', '199208152020122001')->firstOrFail();
            $atasanUser = User::where('nip_nidn', '198405102012081001')->firstOrFail();
            $mkExtra = MataKuliah::where('kode_mk', 'SI-408')->firstOrFail();

            // 1. Dosen mengajukan MK dengan skema Paruh 1 (Pra-UTS), lalu membatalkan sebelum disetujui
            $this->actingAs($dosenUser)
                ->post(route('sks.store'), [
                    'mata_kuliah_id' => $mkExtra->id,
                    'tahun_akademik' => '2026/2027',
                    'semester' => 'gasal',
                    'kelas' => 'C',
                    'skema_pengampuan' => 'paruh_1',
                    'tanggal_mulai' => '2026-09-01',
                ])
                ->assertSessionHas('success');

            $bebanAwal = BebanMengajar::where('pegawai_id', $dosenUser->pegawai->id)
                ->where('kode_mk', 'SI-408')
                ->where('kelas', 'C')
                ->firstOrFail();

            $this->actingAs($dosenUser)
                ->delete(route('sks.destroy', $bebanAwal->id), [
                    'alasan_hapus' => 'Salah memilih skema pengampuan kelas',
                ])
                ->assertSessionHas('success');

            $this->assertSoftDeleted('beban_mengajar', ['id' => $bebanAwal->id]);
            $this->assertSame('Salah memilih skema pengampuan kelas', BebanMengajar::withTrashed()->findOrFail($bebanAwal->id)->alasan_hapus);
            $this->assertTrue(AuditLog::where('aksi', 'HAPUS_SKS')->where('model_id', $bebanAwal->id)->exists());

            // Riwayat penghapusan muncul di halaman Dosen & tab Dihapus Dosen milik Kaprodi
            $this->actingAs($dosenUser)
                ->get(route('sks.index'))
                ->assertOk()
                ->assertSee('Riwayat Pembatalan / Penghapusan SKS')
                ->assertSee('Salah memilih skema pengampuan kelas');

            $this->actingAs($atasanUser)
                ->get(route('atasan.sks.index', ['status' => 'dihapus']))
                ->assertOk()
                ->assertSee('Salah memilih skema pengampuan kelas');

            // 2. Setelah soft-delete, Dosen dapat mengajukan ulang MK & kelas yang sama
            $this->actingAs($dosenUser)
                ->post(route('sks.store'), [
                    'mata_kuliah_id' => $mkExtra->id,
                    'tahun_akademik' => '2026/2027',
                    'semester' => 'gasal',
                    'kelas' => 'C',
                    'skema_pengampuan' => 'team_teaching',
                    'tanggal_mulai' => '2026-10-01',
                ])
                ->assertSessionHas('success');

            $bebanBaru = BebanMengajar::where('pegawai_id', $dosenUser->pegawai->id)
                ->where('kode_mk', 'SI-408')
                ->where('kelas', 'C')
                ->firstOrFail();

            // 3. Kaprodi menyetujui -> diverifikasi_pada terisi & tidak bisa dihapus lagi oleh dosen
            $this->actingAs($atasanUser)
                ->post(route('atasan.sks.decide', $bebanBaru->id), ['status_verifikasi' => 'disetujui'])
                ->assertSessionHas('success');

            $this->assertNotNull($bebanBaru->fresh()->diverifikasi_pada);

            $this->actingAs($dosenUser)
                ->delete(route('sks.destroy', $bebanBaru->id))
                ->assertSessionHas('error');
            $this->assertNull($bebanBaru->fresh()->deleted_at);

            // 4. Dosen tidak bisa menghentikan SKS sendiri (403); tanggal pada bulan payroll released ditolak; bulan terbuka berhasil
            $this->actingAs($dosenUser)
                ->post(route('atasan.sks.stop', $bebanBaru->id), [
                    'tanggal_selesai' => '2026-12-11',
                    'catatan_penghentian' => 'Mencoba akhiri sendiri',
                ])
                ->assertForbidden();

            $this->actingAs($atasanUser)
                ->post(route('atasan.sks.stop', $bebanBaru->id), [
                    'tanggal_selesai' => '2026-11-15',
                    'catatan_penghentian' => 'Mundur ke periode November yang sudah dirilis',
                ])
                ->assertSessionHas('error');

            $this->actingAs($atasanUser)
                ->post(route('atasan.sks.stop', $bebanBaru->id), [
                    'tanggal_selesai' => '2026-12-11',
                    'catatan_penghentian' => 'Pertukaran pengampu pasca-UTS dialihkan ke Dr. Bambang',
                ])
                ->assertSessionHas('success');

            $bebanBaru->refresh();
            $this->assertSame('2026-12-11', $bebanBaru->tanggal_selesai->format('Y-m-d'));
            $this->assertSame($atasanUser->id, $bebanBaru->dihentikan_oleh);
            $this->assertTrue(AuditLog::where('aksi', 'AKHIRI_SKS')->where('model_id', $bebanBaru->id)->exists());

            // Riwayat tanggal tampil di halaman Dosen & tab Selesai / Dialihkan Atasan
            $this->actingAs($dosenUser)
                ->get(route('sks.index'))
                ->assertOk()
                ->assertSee('Selesai/Dialihkan: 11/12/2026')
                ->assertSee('Pertukaran pengampu pasca-UTS dialihkan ke Dr. Bambang');

            $this->actingAs($atasanUser)
                ->get(route('atasan.sks.index', ['status' => 'selesai']))
                ->assertOk()
                ->assertSee('Pertukaran pengampu pasca-UTS dialihkan ke Dr. Bambang');
        } finally {
            Carbon::setTestNow();
        }
    }
}
