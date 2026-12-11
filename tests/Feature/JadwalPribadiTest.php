<?php

namespace Tests\Feature;

use App\Models\JadwalPribadi;
use App\Models\Notifikasi;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JadwalPribadiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_dosen_can_create_a_private_schedule_visible_on_dashboard(): void
    {
        $dosen = User::where('nip_nidn', '199208152020122001')->firstOrFail();
        $waktuMulai = now()->addDay()->startOfMinute();

        $response = $this->actingAs($dosen)->post(route('jadwal.store'), [
            'judul' => 'Persiapan kuliah',
            'catatan' => 'Siapkan bahan presentasi.',
            'waktu_mulai' => $waktuMulai->format('Y-m-d\TH:i'),
        ]);

        $response->assertRedirect(route('jadwal.index'))->assertSessionHas('success');
        $this->assertDatabaseHas('jadwal_pribadi', [
            'user_id' => $dosen->id,
            'judul' => 'Persiapan kuliah',
        ]);

        $this->actingAs($dosen)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Jadwal & Catatan Mendatang')
            ->assertSee('Persiapan kuliah')
            ->assertSee('Siapkan bahan presentasi.');

        $jadwal = JadwalPribadi::where('user_id', $dosen->id)->firstOrFail();
        $this->actingAs($dosen)
            ->put(route('jadwal.update', $jadwal), [
                'judul' => 'Persiapan kuliah diperbarui',
                'catatan' => 'Siapkan bahan dan daftar hadir.',
                'waktu_mulai' => $waktuMulai->addHour()->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('jadwal.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('jadwal_pribadi', [
            'id' => $jadwal->id,
            'judul' => 'Persiapan kuliah diperbarui',
        ]);

        $this->actingAs($dosen)
            ->delete(route('jadwal.destroy', $jadwal))
            ->assertRedirect(route('jadwal.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('jadwal_pribadi', ['id' => $jadwal->id]);
    }

    public function test_dosen_cannot_view_or_delete_another_dosens_private_schedule(): void
    {
        $dosen = User::where('nip_nidn', '199208152020122001')->firstOrFail();
        $otherDosen = User::where('nip_nidn', '198405102012081001')->firstOrFail();
        $jadwal = JadwalPribadi::create([
            'user_id' => $dosen->id,
            'judul' => 'Catatan pribadi rahasia',
            'waktu_mulai' => now()->addDay(),
        ]);

        $this->actingAs($otherDosen)
            ->get(route('jadwal.index'))
            ->assertOk()
            ->assertDontSee('Catatan pribadi rahasia');

        $this->actingAs($otherDosen)
            ->delete(route('jadwal.destroy', $jadwal))
            ->assertNotFound();

        $this->assertDatabaseHas('jadwal_pribadi', ['id' => $jadwal->id]);
    }

    public function test_non_dosen_cannot_access_personal_schedules(): void
    {
        $adminSdm = User::where('nip_nidn', '198902142016032001')->firstOrFail();

        $this->actingAs($adminSdm)
            ->get(route('jadwal.index'))
            ->assertForbidden();
    }

    public function test_due_schedule_sends_one_notification_and_future_schedule_waits(): void
    {
        $dosen = User::where('nip_nidn', '199208152020122001')->firstOrFail();
        $dueSchedule = JadwalPribadi::create([
            'user_id' => $dosen->id,
            'judul' => 'Rapat dosen',
            'catatan' => 'Bawa notulen.',
            'waktu_mulai' => now()->subMinute(),
        ]);
        $futureSchedule = JadwalPribadi::create([
            'user_id' => $dosen->id,
            'judul' => 'Kuliah minggu depan',
            'waktu_mulai' => now()->addWeek(),
        ]);

        $this->artisan('jadwal:kirim-pengingat')->assertSuccessful();
        $this->artisan('jadwal:kirim-pengingat')->assertSuccessful();

        $this->assertNotNull($dueSchedule->fresh()->diingatkan_pada);
        $this->assertNull($futureSchedule->fresh()->diingatkan_pada);
        $this->assertSame(
            1,
            Notifikasi::where('user_id', $dosen->id)
                ->where('judul', 'Pengingat jadwal: Rapat dosen')
                ->count()
        );

        $this->actingAs($dosen)
            ->put(route('jadwal.update', $dueSchedule), [
                'judul' => 'Rapat diubah setelah pengingat',
                'waktu_mulai' => now()->addDay()->format('Y-m-d\TH:i'),
            ])
            ->assertSessionHas('error');

        $this->assertDatabaseHas('jadwal_pribadi', [
            'id' => $dueSchedule->id,
            'judul' => 'Rapat dosen',
        ]);
    }

    public function test_dosen_cannot_create_a_schedule_in_the_past(): void
    {
        $dosen = User::where('nip_nidn', '199208152020122001')->firstOrFail();

        $this->actingAs($dosen)
            ->from(route('jadwal.index'))
            ->post(route('jadwal.store'), [
                'judul' => 'Kegiatan lampau',
                'waktu_mulai' => now()->subDay()->format('Y-m-d\TH:i'),
            ])
            ->assertRedirect(route('jadwal.index'))
            ->assertSessionHasErrors('waktu_mulai');

        $this->assertDatabaseMissing('jadwal_pribadi', ['judul' => 'Kegiatan lampau']);
    }
}
