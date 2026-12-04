<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdvancedFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_bagan_organisasi_dan_laporan_pdf_csv(): void
    {
        $pimpinan = User::where('nip_nidn', '197206152000031001')->first();

        $this->actingAs($pimpinan)->get(route('organisasi.chart'))->assertOk()->assertSee('Rektorat');
        $this->actingAs($pimpinan)->get(route('laporan.index'))->assertOk();
        $this->actingAs($pimpinan)->get(route('laporan.excel'))->assertOk();

        $pdf = $this->actingAs($pimpinan)->get(route('laporan.pdf'));
        $pdf->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdf->headers->get('content-type'));
    }

    public function test_super_admin_audit_log_pengaturan_dan_backup(): void
    {
        $superAdmin = User::where('nip_nidn', '198801012015011001')->first();

        $this->actingAs($superAdmin)->get(route('superadmin.audit.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('superadmin.pengaturan.index'))->assertOk();
        $this->actingAs($superAdmin)->put(route('superadmin.pengaturan.update'), [
            'settings' => ['toleransi_terlambat_menit' => '20'],
        ])->assertRedirect()->assertSessionHas('success');

        $this->actingAs($superAdmin)->get(route('superadmin.backup'))->assertOk();
    }

    public function test_admin_sdm_impor_ekspor_pegawai_pengumuman_dan_shift(): void
    {
        $adminSdm = User::where('nip_nidn', '198902142016032001')->first();

        $this->actingAs($adminSdm)->get(route('admin.pegawai.export'))->assertOk();
        $this->actingAs($adminSdm)->get(route('admin.pegawai.template'))->assertOk();

        $csvContent = "nip,nidn,nama_lengkap,email,tipe_pegawai,status_kepegawaian,kode_unit,kode_jabatan,golongan,tanggal_masuk\n"
            . "199812122026011005,0612129801,Laurentius Dwi Cahyo,laurentius@unika.ac.id,dosen,tetap,FIKOM-SI,FUNG-AA,III/b,2026-01-15\n";

        $file = UploadedFile::fake()->createWithContent('import.csv', $csvContent);
        $this->actingAs($adminSdm)
            ->post(route('admin.pegawai.import'), ['file' => $file])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('pegawai', ['nip' => '199812122026011005']);

        // Pengumuman
        $this->actingAs($adminSdm)
            ->post(route('pengumuman.store'), [
                'judul' => 'Uji Pengumuman Kampus',
                'isi' => 'Isi pengumuman resmi untuk seluruh pegawai Unika.',
                'kategori' => 'umum',
                'prioritas' => 'penting',
                'tanggal_terbit' => now()->format('Y-m-d'),
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        // Shift Satpam
        $satpam = Pegawai::whereHas('unitKerja', fn ($q) => $q->where('kode', 'BAU-KAM'))->first();
        $this->actingAs($adminSdm)
            ->post(route('admin.shift.store'), [
                'pegawai_id' => $satpam->id,
                'tanggal' => now()->addDays(10)->format('Y-m-d'),
                'shift' => 'malam',
                'lokasi_pos' => 'Pos Gerbang Utama',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');
    }
}
