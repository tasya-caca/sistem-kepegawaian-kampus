<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAndPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_semua_dashboard_dan_portal_role_berfungsi_tanpa_error(): void
    {
        $adminSdm = User::where('nip_nidn', '198902142016032001')->first();
        $this->actingAs($adminSdm)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Monitoring Kontrak Hampir Habis');

        $pimpinan = User::where('nip_nidn', '197206152000031001')->first();
        $this->actingAs($pimpinan)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Sebaran Pegawai per Unit Kerja')
            ->assertSee('Rasio Dosen vs Tenaga Kependidikan');

        $atasan = User::where('nip_nidn', '198405102012081001')->first();
        $this->actingAs($atasan)->get(route('dashboard'))->assertOk();
        $this->actingAs($atasan)->get(route('atasan.tim.index'))->assertOk()->assertSee('Anggota Tim');
        $this->actingAs($atasan)->get(route('atasan.tim.export'))->assertOk();

        $pegawai = User::where('nip_nidn', '199208152020122001')->first();
        $this->actingAs($pegawai)->get(route('struktur.saya'))->assertOk()->assertSee('Jalur Hierarki Unit Kerja');
        $this->actingAs($pegawai)->get(route('atasan.tim.index'))->assertForbidden();
    }
}
