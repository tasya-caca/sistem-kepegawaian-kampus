<?php

namespace App\Console\Commands;

use App\Models\JadwalPribadi;
use App\Models\Notifikasi;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

#[Signature('jadwal:kirim-pengingat')]
#[Description('Kirim notifikasi untuk jadwal dosen yang telah tiba.')]
class KirimPengingatJadwalCommand extends Command
{
    public function handle(): int
    {
        $jumlahPengingat = 0;

        JadwalPribadi::whereNull('diingatkan_pada')
            ->where('waktu_mulai', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function (Collection $jadwals) use (&$jumlahPengingat): void {
                foreach ($jadwals as $jadwal) {
                    $dikirim = DB::transaction(function () use ($jadwal): bool {
                        $claimed = JadwalPribadi::whereKey($jadwal->id)
                            ->whereNull('diingatkan_pada')
                            ->update(['diingatkan_pada' => now()]);

                        if ($claimed === 0) {
                            return false;
                        }

                        Notifikasi::create([
                            'user_id' => $jadwal->user_id,
                            'judul' => 'Pengingat jadwal: '.$jadwal->judul,
                            'pesan' => $jadwal->catatan ?: 'Jadwal Anda dimulai sekarang.',
                            'tipe' => 'info',
                            'url' => '/jadwal-pribadi',
                        ]);

                        return true;
                    });

                    if ($dikirim) {
                        $jumlahPengingat++;
                    }
                }
            });

        $this->info("{$jumlahPengingat} pengingat jadwal dikirim.");

        return self::SUCCESS;
    }
}
