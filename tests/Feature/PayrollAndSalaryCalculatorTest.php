<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use App\Models\Penggajian;
use App\Models\SlipGaji;
use App\Models\User;
use App\Services\SalaryCalculatorService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollAndSalaryCalculatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_kalkulator_gaji_dosen_vs_tendik_dan_rangkap_jabatan(): void
    {
        $calculator = app(SalaryCalculatorService::class);
        $periodeLalu = now()->subMonth();

        // Dosen dengan 1 jabatan (Dr. Aulia)
        $dosen = Pegawai::where('nip', '199208152020122001')->first();
        $calcDosen = $calculator->calculateForPegawai($dosen, $periodeLalu->month, $periodeLalu->year, false);
        $this->assertGreaterThan(0, $calcDosen['honor_sks']);
        $this->assertGreaterThan(0, $calcDosen['gaji_pokok']);
        $this->assertGreaterThan(0, $calcDosen['tunjangan_presensi']);

        // Dosen rangkap jabatan (Kaprodi + Lektor Kepala) mendapat total tunjangan jabatan lebih besar
        $kaprodi = Pegawai::where('nip', '198405102012081001')->first();
        $calcKaprodi = $calculator->calculateForPegawai($kaprodi, $periodeLalu->month, $periodeLalu->year, false);
        $this->assertGreaterThan($calcDosen['tunjangan_jabatan'], $calcKaprodi['tunjangan_jabatan']);

        // Tendik tidak memiliki honor SKS
        $tendik = Pegawai::where('nip', '199409112021031004')->first();
        $calcTendik = $calculator->calculateForPegawai($tendik, $periodeLalu->month, $periodeLalu->year, false);
        $this->assertEquals(0.0, $calcTendik['honor_sks']);
    }

    public function test_proses_penggajian_kunci_rilis_dan_unduh_pdf(): void
    {
        $adminPayroll = User::where('nip_nidn', '199003202017042001')->first();
        $dosenUser = User::where('nip_nidn', '199208152020122001')->first();
        $otherUser = User::where('nip_nidn', '199409112021031004')->first();

        $bulan = now()->month;
        $tahun = now()->year;

        // 1. Hitung draft bulan berjalan
        $this->actingAs($adminPayroll)
            ->post(route('payroll.proses.generate'), ['bulan' => $bulan, 'tahun' => $tahun])
            ->assertRedirect();

        $penggajian = Penggajian::where('bulan', $bulan)->where('tahun', $tahun)->first();
        $this->assertNotNull($penggajian);
        $this->assertEquals('draft', $penggajian->status);

        // 2. Kunci periode
        $this->actingAs($adminPayroll)
            ->post(route('payroll.proses.lock', $penggajian->id))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertEquals('locked', $penggajian->fresh()->status);

        // 3. Coba hitung ulang periode yang sudah dikunci -> ditolak
        $this->actingAs($adminPayroll)
            ->post(route('payroll.proses.generate'), ['bulan' => $bulan, 'tahun' => $tahun])
            ->assertSessionHas('error');

        // 4. Rilis slip gaji
        $this->actingAs($adminPayroll)
            ->post(route('payroll.proses.release', $penggajian->id))
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertEquals('released', $penggajian->fresh()->status);

        // 5. Pemilik slip dapat mengunduh PDF, orang lain mendapat 403
        $slipDosen = SlipGaji::where('penggajian_id', $penggajian->id)
            ->where('pegawai_id', $dosenUser->pegawai->id)
            ->first();

        $pdfRes = $this->actingAs($dosenUser)->get(route('slip-gaji.pdf', $slipDosen->id));
        $pdfRes->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));

        $this->actingAs($otherUser)->get(route('slip-gaji.pdf', $slipDosen->id))->assertForbidden();
    }
}
