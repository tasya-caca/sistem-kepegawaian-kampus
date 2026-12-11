<?php

namespace Tests\Feature;

use App\Models\Pegawai;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_single_gateway_dengan_nip_dan_nidn(): void
    {
        // Login dengan NIP dosen
        $res = $this->post('/login', [
            'nip_nidn' => '199208152020122001',
            'password' => 'Password123!',
        ]);
        $res->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $this->post('/logout');
        $this->assertGuest();

        // Login dengan NIDN dosen yang sama
        $res2 = $this->post('/login', [
            'nip_nidn' => '0615089201',
            'password' => 'Password123!',
        ]);
        $res2->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_akun_diblokir_tidak_dapat_login(): void
    {
        $user = User::where('nip_nidn', '199208152020122001')->first();
        $user->update(['is_active' => false]);

        $res = $this->post('/login', [
            'nip_nidn' => '199208152020122001',
            'password' => 'Password123!',
        ]);
        $res->assertSessionHasErrors('nip_nidn');
        $this->assertGuest();
    }

    public function test_wajib_ganti_password_saat_login_pertama(): void
    {
        $res = $this->post('/login', [
            'nip_nidn' => '199901012025011099',
            'password' => 'Password123!',
        ]);
        $res->assertRedirect('/ganti-password-wajib');

        // Akses dashboard sebelum ganti sandi tetap dialihkan
        $this->get('/dashboard')->assertRedirect('/ganti-password-wajib');
    }

    public function test_rbac_melindungi_rute_admin_sdm(): void
    {
        $pegawaiUser = User::where('nip_nidn', '199208152020122001')->first();
        $this->actingAs($pegawaiUser)->get('/admin/pegawai')->assertForbidden();

        $adminSdm = User::where('nip_nidn', '198902142016032001')->first();
        $this->actingAs($adminSdm)->get('/admin/pegawai')->assertOk();
    }

    public function test_privasi_rincian_gaji_pada_kartu_profil(): void
    {
        $targetPegawai = Pegawai::where('nip', '199208152020122001')->first();

        // Admin SDM & Atasan tidak boleh melihat rincian gaji orang lain
        $adminSdm = User::where('nip_nidn', '198902142016032001')->first();
        $this->actingAs($adminSdm)
            ->get(route('pegawai.kartu', $targetPegawai->id))
            ->assertOk()
            ->assertSee('Rincian gaji bersifat rahasia');

        $atasan = User::where('nip_nidn', '198405102012081001')->first();
        $this->actingAs($atasan)
            ->get(route('pegawai.kartu', $targetPegawai->id))
            ->assertOk()
            ->assertSee('Rincian gaji bersifat rahasia');

        // Pimpinan, Admin Payroll, dan Pemilik data BOLEH melihat rincian gaji
        $pimpinan = User::where('nip_nidn', '197206152000031001')->first();
        $this->actingAs($pimpinan)
            ->get(route('pegawai.kartu', $targetPegawai->id))
            ->assertOk()
            ->assertSee('Total Gaji Bersih Diterima');

        $payroll = User::where('nip_nidn', '199003202017042001')->first();
        // Admin Payroll boleh melihat Kartu & Gaji, namun kontrak & presensi harian disembunyikan (hak minimum)
        $this->actingAs($payroll)
            ->get(route('pegawai.kartu', $targetPegawai->id))
            ->assertOk()
            ->assertSee('Total Gaji Bersih Diterima')
            ->assertDontSee('Masa Kontrak')
            ->assertDontSee('Status Presensi Hari Ini');

        // Super Admin tidak mengakses kartu profil, profil publik, maupun direktori pegawai lain (403)
        $superAdmin = User::where('nip_nidn', '198801012015011001')->first();
        $this->actingAs($superAdmin)
            ->get(route('pegawai.kartu', $targetPegawai->id))
            ->assertForbidden();
        $this->actingAs($superAdmin)
            ->get(route('pegawai.publik', $targetPegawai->id))
            ->assertForbidden();
        $this->actingAs($superAdmin)
            ->get(route('pencarian.index'))
            ->assertForbidden();

        $owner = User::where('nip_nidn', '199208152020122001')->first();
        // Periode bulan berjalan belum dirilis -> pemilik tidak boleh melihat rincian estimasi/draft
        $this->actingAs($owner)
            ->get(route('pegawai.kartu', $targetPegawai->id))
            ->assertOk()
            ->assertDontSee('Total Gaji Bersih Diterima')
            ->assertSee('belum dirilis');

        // Periode yang sudah dirilis (bulan lalu) BOLEH dilihat pemilik
        $periodeLalu = now()->subMonth();
        $this->actingAs($owner)
            ->get(route('pegawai.kartu', [
                'pegawai' => $targetPegawai->id,
                'bulan' => $periodeLalu->month,
                'tahun' => $periodeLalu->year,
            ]))
            ->assertOk()
            ->assertSee('Total Gaji Bersih Diterima');
    }

    public function test_admin_sdm_tidak_boleh_eskalasi_role_dan_user_tidak_boleh_ubah_role_sendiri(): void
    {
        $adminSdm = User::where('nip_nidn', '198902142016032001')->first();
        $superAdmin = User::where('nip_nidn', '198801012015011001')->first();
        $pimpinan = User::where('nip_nidn', '197206152000031001')->first();
        $payroll = User::where('nip_nidn', '199003202017042001')->first();
        $dosenUser = User::where('nip_nidn', '199208152020122001')->first();

        // Admin SDM tidak boleh menaikkan role pegawai biasa menjadi super_admin / admin_payroll / pimpinan
        foreach (['super_admin', 'admin_payroll', 'pimpinan'] as $restricted) {
            $this->actingAs($adminSdm)
                ->patch(route('admin.users.role', $dosenUser->id), ['role' => $restricted])
                ->assertForbidden();
        }

        // Admin SDM boleh mengubah role pegawai biasa ke atasan
        $this->actingAs($adminSdm)
            ->patch(route('admin.users.role', $dosenUser->id), ['role' => 'atasan'])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertTrue($dosenUser->fresh()->hasRole('atasan'));

        // Admin SDM tidak boleh mengubah role, reset password, atau memblokir akun privileged
        foreach ([$superAdmin, $pimpinan, $payroll] as $target) {
            $this->actingAs($adminSdm)
                ->patch(route('admin.users.role', $target->id), ['role' => 'pegawai'])
                ->assertForbidden();
            $this->actingAs($adminSdm)
                ->post(route('admin.users.reset-password', $target->id))
                ->assertForbidden();
            $this->actingAs($adminSdm)
                ->patch(route('admin.users.toggle-active', $target->id))
                ->assertForbidden();
        }

        // Tidak ada yang boleh mengubah role atau memblokir akunnya sendiri (termasuk Super Admin)
        $this->actingAs($superAdmin)
            ->patch(route('admin.users.role', $superAdmin->id), ['role' => 'pegawai'])
            ->assertForbidden();
        $this->actingAs($superAdmin)
            ->patch(route('admin.users.toggle-active', $superAdmin->id))
            ->assertForbidden();

        // Super Admin boleh mengubah role & status akun lain
        $this->actingAs($superAdmin)
            ->patch(route('admin.users.role', $dosenUser->id), ['role' => 'pegawai'])
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    public function test_throttle_lupa_sandi_dan_reset_sandi(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('password.forgot.post'), ['nip_nidn' => '199208152020122001'])
                ->assertStatus(302);
        }

        $this->post(route('password.forgot.post'), ['nip_nidn' => '199208152020122001'])
            ->assertStatus(429);
    }

    public function test_pencarian_global_autocomplete(): void
    {
        $user = User::where('nip_nidn', '198902142016032001')->first();
        $res = $this->actingAs($user)->getJson('/api/pencarian-pegawai?q=Aulia');
        $res->assertOk()
            ->assertJsonFragment(['nip' => '199208152020122001']);
    }
}
