<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Pegawai;
use App\Models\User;
use App\Support\AvatarHelper;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FotoProfilTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_avatar_inisial_konsisten_dan_tampil_di_seluruh_halaman(): void
    {
        $superAdmin = User::where('nip_nidn', '198801012015011001')->first();
        $adminSdm = User::where('nip_nidn', '198902142016032001')->first();
        $atasan = User::where('nip_nidn', '198405102012081001')->first();
        $pimpinan = User::where('nip_nidn', '197206152000031001')->first();
        $dosen = User::where('nip_nidn', '199208152020122001')->first();

        // Warna avatar deterministik per pegawai (konsisten pada pemanggilan berulang)
        $c1 = AvatarHelper::colors($dosen->pegawai);
        $c2 = AvatarHelper::colors($dosen->pegawai);
        $this->assertEquals($c1, $c2);
        $this->assertEquals('AR', AvatarHelper::initials($dosen->pegawai->nama_lengkap));

        // Pastikan lightbox dan avatar ter-render di titik-titik utama
        $this->actingAs($dosen)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('open-avatar-lightbox')
            ->assertSee($c1['bg']);

        $this->actingAs($dosen)->get(route('profil.show'))
            ->assertOk()
            ->assertSee('open-avatar-lightbox');

        $this->actingAs($dosen)->get(route('pegawai.kartu', $dosen->pegawai->id))
            ->assertOk()
            ->assertSee('open-avatar-lightbox');

        $this->actingAs($atasan)->get(route('atasan.tim.index'))->assertOk()->assertSee('open-avatar-lightbox');
        $this->actingAs($atasan)->get(route('atasan.cuti.index'))->assertOk()->assertSee('open-avatar-lightbox');
        $this->actingAs($atasan)->get(route('atasan.sks.index'))->assertOk()->assertSee('open-avatar-lightbox');
        $this->actingAs($adminSdm)->get(route('admin.pegawai.index'))->assertOk()->assertSee('open-avatar-lightbox');
        $this->actingAs($superAdmin)->get(route('admin.users.index'))->assertOk()->assertSee('open-avatar-lightbox');
        $this->actingAs($pimpinan)->get(route('pencarian.index'))->assertOk()->assertSee('open-avatar-lightbox');
    }

    public function test_pegawai_unggah_ganti_hapus_foto_crop_persegi_dan_audit_log(): void
    {
        Storage::fake('public');

        $dosenUser = User::where('nip_nidn', '199208152020122001')->first();
        $dosenPeg = $dosenUser->pegawai;

        // 1. Unggah foto pertama (persegi panjang 800x400 -> harus dicrop & resize ke 400x400)
        $file1 = UploadedFile::fake()->image('profil1.jpg', 800, 400);
        $this->actingAs($dosenUser)
            ->put(route('profil.update'), [
                'no_hp' => '081234567890',
                'alamat' => 'Semarang Selatan',
                'foto' => $file1,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $dosenPeg->refresh();
        $path1 = $dosenPeg->foto_path;
        $this->assertNotNull($path1);
        $this->assertStringStartsWith('foto-pegawai/', $path1);
        Storage::disk('public')->assertExists($path1);

        $dims = getimagesizefromstring(Storage::disk('public')->get($path1));
        $this->assertEquals(400, $dims[0]);
        $this->assertEquals(400, $dims[1]);

        $this->assertDatabaseHas('audit_log', [
            'user_id' => $dosenUser->id,
            'aksi' => 'UNGGAH_FOTO_PEGAWAI',
            'model_id' => $dosenPeg->id,
        ]);

        // Pastikan foto terlihat di autocomplete pencarian oleh Pimpinan
        $pimpinan = User::where('nip_nidn', '197206152000031001')->first();
        $this->actingAs($pimpinan)
            ->getJson('/api/pencarian-pegawai?q=Aulia')
            ->assertOk()
            ->assertJsonFragment(['foto_url' => asset('storage/' . $path1)]);

        // 2. Ganti foto kedua -> file lama harus terhapus
        $file2 = UploadedFile::fake()->image('profil2.png', 500, 700);
        $this->actingAs($dosenUser)
            ->put(route('profil.update'), ['foto' => $file2])
            ->assertRedirect()
            ->assertSessionHas('success');

        $dosenPeg->refresh();
        $path2 = $dosenPeg->foto_path;
        $this->assertNotEquals($path1, $path2);
        Storage::disk('public')->assertMissing($path1);
        Storage::disk('public')->assertExists($path2);

        $this->assertDatabaseHas('audit_log', [
            'user_id' => $dosenUser->id,
            'aksi' => 'GANTI_FOTO_PEGAWAI',
            'model_id' => $dosenPeg->id,
        ]);

        // 3. Hapus foto sendiri -> file terhapus & kembali null
        $this->actingAs($dosenUser)
            ->delete(route('profil.foto.destroy'))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNull($dosenPeg->fresh()->foto_path);
        Storage::disk('public')->assertMissing($path2);
        $this->assertDatabaseHas('audit_log', [
            'user_id' => $dosenUser->id,
            'aksi' => 'HAPUS_FOTO_PEGAWAI',
            'model_id' => $dosenPeg->id,
        ]);
    }

    public function test_rbac_foto_pegawai_lain_atasan_admin_sdm_dan_super_admin(): void
    {
        Storage::fake('public');

        $dosenUser = User::where('nip_nidn', '199208152020122001')->first();
        $dosenPeg = $dosenUser->pegawai;
        $rekanPeg = Pegawai::where('nip', '198506182012031026')->first();
        $atasan = User::where('nip_nidn', '198405102012081001')->first();
        $adminSdm = User::where('nip_nidn', '198902142016032001')->first();
        $superAdmin = User::where('nip_nidn', '198801012015011001')->first();

        $jabIds = $dosenPeg->jabatans->pluck('id')->all();
        $utamaId = $dosenPeg->jabatans->firstWhere('pivot.is_utama', true)?->id ?? $jabIds[0];

        $payloadAdminEdit = [
            'nip' => $dosenPeg->nip,
            'nidn' => $dosenPeg->nidn,
            'nama_lengkap' => $dosenPeg->nama_lengkap,
            'jenis_kelamin' => $dosenPeg->jenis_kelamin,
            'email_institusi' => $dosenPeg->email_institusi,
            'tipe_pegawai' => $dosenPeg->tipe_pegawai,
            'status_kepegawaian' => $dosenPeg->status_kepegawaian,
            'unit_kerja_id' => $dosenPeg->unit_kerja_id,
            'atasan_id' => $dosenPeg->atasan_id,
            'tanggal_masuk' => $dosenPeg->tanggal_masuk->format('Y-m-d'),
            'jabatan_ids' => $jabIds,
            'jabatan_utama_id' => $utamaId,
            'is_aktif' => 1,
            'foto' => UploadedFile::fake()->image('baru.webp', 600, 600),
        ];

        // Pegawai lain tidak bisa mengubah atau menghapus foto rekan
        $this->actingAs($rekanPeg->user)
            ->put(route('admin.pegawai.update', $dosenPeg->id), $payloadAdminEdit)
            ->assertForbidden();
        $this->actingAs($rekanPeg->user)
            ->delete(route('admin.pegawai.foto.destroy', $dosenPeg->id))
            ->assertForbidden();

        // Atasan tidak bisa mengubah atau menghapus foto bawahan
        $this->actingAs($atasan)
            ->put(route('admin.pegawai.update', $dosenPeg->id), $payloadAdminEdit)
            ->assertForbidden();
        $this->actingAs($atasan)
            ->delete(route('admin.pegawai.foto.destroy', $dosenPeg->id))
            ->assertForbidden();
        $this->actingAs($atasan)
            ->delete(route('admin.users.reset-foto', $dosenUser->id))
            ->assertForbidden();

        // Admin SDM bisa mengubah foto pegawai via Edit Pegawai
        $this->actingAs($adminSdm)
            ->put(route('admin.pegawai.update', $dosenPeg->id), $payloadAdminEdit)
            ->assertRedirect(route('admin.pegawai.index'))
            ->assertSessionHas('success');

        $fotoAdminPath = $dosenPeg->fresh()->foto_path;
        $this->assertNotNull($fotoAdminPath);
        Storage::disk('public')->assertExists($fotoAdminPath);

        // Super Admin TIDAK bisa mengganti foto via Edit Pegawai, tetapi BOLEH mereset/menghapus via Kelola User
        $this->actingAs($superAdmin)
            ->put(route('admin.pegawai.update', $dosenPeg->id), $payloadAdminEdit)
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->delete(route('admin.users.reset-foto', $dosenUser->id))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNull($dosenPeg->fresh()->foto_path);
        Storage::disk('public')->assertMissing($fotoAdminPath);
        $this->assertTrue(
            AuditLog::where('aksi', 'RESET_FOTO_ADMIN')
                ->where('user_id', $superAdmin->id)
                ->where('model_id', $dosenPeg->id)
                ->exists()
        );
    }

    public function test_validasi_format_foto_bahasa_indonesia(): void
    {
        $dosenUser = User::where('nip_nidn', '199208152020122001')->first();
        $invalidFile = UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf');

        $res = $this->actingAs($dosenUser)
            ->put(route('profil.update'), ['foto' => $invalidFile]);

        $res->assertSessionHasErrors('foto');
        $errors = session('errors')->get('foto');
        $this->assertStringContainsString('gambar', strtolower($errors[0]));
    }
}
