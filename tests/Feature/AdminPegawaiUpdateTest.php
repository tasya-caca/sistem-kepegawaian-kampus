<?php

namespace Tests\Feature;

use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPegawaiUpdateTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_sdm_update_pegawai_mempertahankan_pivot_profil_dan_status_aktif(): void
    {
        $adminSdm = User::where('nip_nidn', '198902142016032001')->first();
        $pegawai = Pegawai::with(['jabatans', 'user'])->where('nip', '198405102012081001')->firstOrFail();

        $pivotSebelum = $pegawai->jabatans->mapWithKeys(fn ($j) => [
            $j->id => [
                'tanggal_mulai' => $j->pivot->tanggal_mulai,
                'nomor_sk' => $j->pivot->nomor_sk,
                'is_utama' => (bool) $j->pivot->is_utama,
            ],
        ])->all();
        $riwayatCountSebelum = $pegawai->riwayatJabatan()->count();
        $tempatLahirAwal = $pegawai->tempat_lahir;
        $tanggalLahirAwal = $pegawai->tanggal_lahir?->format('Y-m-d');
        $alamatAwal = $pegawai->alamat;
        $pangkatAwal = $pegawai->pangkat;

        $jabIds = $pegawai->jabatans->pluck('id')->all();
        $utamaId = $pegawai->jabatans->firstWhere('pivot.is_utama', true)?->id ?? $jabIds[0];

        // 1. Update data kontak & nonaktifkan lewat form edit (tanpa mengirim tempat_lahir/tanggal_lahir/alamat/pangkat)
        $this->actingAs($adminSdm)
            ->put(route('admin.pegawai.update', $pegawai->id), [
                'nip' => $pegawai->nip,
                'nidn' => $pegawai->nidn,
                'nama_lengkap' => $pegawai->nama_lengkap,
                'gelar_depan' => $pegawai->gelar_depan,
                'gelar_belakang' => $pegawai->gelar_belakang,
                'jenis_kelamin' => $pegawai->jenis_kelamin,
                'no_hp' => '081299887766',
                'email_institusi' => $pegawai->email_institusi,
                'tipe_pegawai' => $pegawai->tipe_pegawai,
                'status_kepegawaian' => $pegawai->status_kepegawaian,
                'unit_kerja_id' => $pegawai->unit_kerja_id,
                'atasan_id' => $pegawai->atasan_id,
                'golongan' => $pegawai->golongan,
                'nama_bank' => $pegawai->nama_bank,
                'no_rekening' => $pegawai->no_rekening,
                'tanggal_masuk' => $pegawai->tanggal_masuk->format('Y-m-d'),
                'is_aktif' => '0',
                'jabatan_ids' => $jabIds,
                'jabatan_utama_id' => $utamaId,
            ])
            ->assertRedirect(route('admin.pegawai.index'))
            ->assertSessionHas('success');

        $pegawai->refresh()->load(['jabatans', 'user']);
        $this->assertEquals('081299887766', $pegawai->no_hp);
        $this->assertFalse($pegawai->is_aktif);
        $this->assertFalse($pegawai->user->is_active);
        $this->assertEquals($tempatLahirAwal, $pegawai->tempat_lahir);
        $this->assertEquals($tanggalLahirAwal, $pegawai->tanggal_lahir?->format('Y-m-d'));
        $this->assertEquals($alamatAwal, $pegawai->alamat);
        $this->assertEquals($pangkatAwal, $pegawai->pangkat);
        $this->assertEquals($riwayatCountSebelum, $pegawai->riwayatJabatan()->count());

        foreach ($pegawai->jabatans as $jab) {
            $this->assertEquals($pivotSebelum[$jab->id]['tanggal_mulai'], $jab->pivot->tanggal_mulai);
            $this->assertEquals($pivotSebelum[$jab->id]['nomor_sk'], $jab->pivot->nomor_sk);
        }

        // 2. Validasi jabatan_utama_id harus termasuk dalam jabatan_ids
        $jabatanLain = Jabatan::whereNotIn('id', $jabIds)->firstOrFail();
        $this->actingAs($adminSdm)
            ->put(route('admin.pegawai.update', $pegawai->id), [
                'nip' => $pegawai->nip,
                'nama_lengkap' => $pegawai->nama_lengkap,
                'jenis_kelamin' => $pegawai->jenis_kelamin,
                'email_institusi' => $pegawai->email_institusi,
                'tipe_pegawai' => $pegawai->tipe_pegawai,
                'status_kepegawaian' => $pegawai->status_kepegawaian,
                'unit_kerja_id' => $pegawai->unit_kerja_id,
                'tanggal_masuk' => $pegawai->tanggal_masuk->format('Y-m-d'),
                'is_aktif' => '1',
                'jabatan_ids' => $jabIds,
                'jabatan_utama_id' => $jabatanLain->id,
            ])
            ->assertSessionHasErrors('jabatan_utama_id');
    }
}
