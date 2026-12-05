<?php

namespace Tests\Feature;

use App\Models\KomponenGaji;
use App\Models\Penggajian;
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
            $this->actingAs($u)->get(route('pencarian.index'))->assertOk();
            $this->actingAs($u)->get(route('presensi.index'))->assertOk();
            $this->actingAs($u)->get(route('cuti.index'))->assertOk();
            $this->actingAs($u)->get(route('slip-gaji.index'))->assertOk();
            $this->actingAs($u)->get(route('struktur.saya'))->assertOk();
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

        // Saat status draft, pegawai pemilik dilarang membuka slip langsung lewat URL
        $this->actingAs($dosenUser)->get(route('slip-gaji.show', $slipDosen->id))->assertForbidden();
        $this->actingAs($dosenUser)->get(route('slip-gaji.pdf', $slipDosen->id))->assertForbidden();

        // Admin Payroll tetap boleh mencetak preview PDF
        $this->actingAs($adminPayroll)->get(route('payroll.slip.pdf', $slipDosen->id))->assertOk();

        // Setelah released, pemilik boleh melihat dan mengunduh
        $this->actingAs($adminPayroll)->post(route('payroll.proses.release', $penggajian->id))->assertRedirect();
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
}
