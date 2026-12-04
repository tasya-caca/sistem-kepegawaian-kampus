<?php

namespace Tests\Feature;

use App\Models\BebanMengajar;
use App\Models\JenisCuti;
use App\Models\PengajuanCuti;
use App\Models\Presensi;
use App\Models\User;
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
    }

    public function test_pengajuan_dan_persetujuan_cuti_atasan(): void
    {
        $dosenUser = User::where('nip_nidn', '199208152020122001')->first();
        $atasanUser = User::where('nip_nidn', '198405102012081001')->first();
        $jenisCuti = JenisCuti::where('kode', 'CT')->first();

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

        // Dosen menginput SKS baru
        $this->actingAs($dosenUser)
            ->post(route('sks.store'), [
                'tahun_akademik' => '2026/2027',
                'semester' => 'gasal',
                'kode_mk' => 'SI-999',
                'nama_mk' => 'Arsitektur Enterprise Kampus',
                'sks' => 3,
                'kelas' => 'A',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $beban = BebanMengajar::where('kode_mk', 'SI-999')->first();
        $this->assertEquals('menunggu', $beban->status_verifikasi);

        // Atasan memverifikasi SKS
        $this->actingAs($atasanUser)
            ->post(route('atasan.sks.decide', $beban->id), [
                'status_verifikasi' => 'disetujui',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertEquals('disetujui', $beban->fresh()->status_verifikasi);
    }
}
