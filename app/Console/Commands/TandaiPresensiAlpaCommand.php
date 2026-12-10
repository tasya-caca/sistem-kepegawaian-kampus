<?php

namespace App\Console\Commands;

use App\Models\JadwalShift;
use App\Models\KalenderLibur;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\Penggajian;
use App\Models\Presensi;
use Carbon\Carbon;
use Illuminate\Console\Command;

class TandaiPresensiAlpaCommand extends Command
{
    protected $signature = 'presensi:tandai-alpa {--tanggal= : Tanggal target (YYYY-MM-DD), default hari ini}';

    protected $description = 'Tandai status alpa bagi pegawai aktif yang tidak absen pada hari kerja (di luar akhir pekan, hari libur, shift libur, dan cuti disetujui).';

    public function handle(): int
    {
        $tanggalInput = $this->option('tanggal');
        $targetDate = $tanggalInput
            ? Carbon::parse((string) $tanggalInput)->startOfDay()
            : today();
        $dateStr = $targetDate->toDateString();

        if ($targetDate->isWeekend()) {
            $this->info("Tanggal {$dateStr} adalah akhir pekan. Dilewati.");

            return self::SUCCESS;
        }

        if (KalenderLibur::whereDate('tanggal', $dateStr)->exists()) {
            $this->info("Tanggal {$dateStr} tercatat pada Kalender Libur. Dilewati.");

            return self::SUCCESS;
        }

        $periodeTerkunci = Penggajian::where('bulan', (int) $targetDate->month)
            ->where('tahun', (int) $targetDate->year)
            ->whereIn('status', ['locked', 'released'])
            ->exists();

        if ($periodeTerkunci) {
            $this->warn("Periode penggajian untuk {$dateStr} sudah dikunci/dirilis. Tidak membuat baris alpa baru.");

            return self::SUCCESS;
        }

        $sudahPresensiIds = Presensi::whereDate('tanggal', $dateStr)->pluck('pegawai_id')->all();
        $shiftLiburIds = JadwalShift::whereDate('tanggal', $dateStr)
            ->where('shift', 'libur')
            ->pluck('pegawai_id')
            ->all();
        $cutiDisetujuiIds = PengajuanCuti::where('status', 'disetujui')
            ->whereDate('tanggal_mulai', '<=', $dateStr)
            ->whereDate('tanggal_selesai', '>=', $dateStr)
            ->pluck('pegawai_id')
            ->all();

        $excludeIds = array_values(array_unique(array_merge(
            $sudahPresensiIds,
            $shiftLiburIds,
            $cutiDisetujuiIds
        )));

        $pegawaiTanpaAbsen = Pegawai::where('is_aktif', true)
            ->where(function ($q) use ($dateStr) {
                $q->whereNull('tanggal_masuk')
                    ->orWhereDate('tanggal_masuk', '<=', $dateStr);
            })
            ->where(function ($q) use ($dateStr) {
                $q->where('status_kepegawaian', 'tetap')
                    ->orWhereHas('kontrak', function ($kq) use ($dateStr) {
                        $kq->where('status', 'aktif')
                            ->whereDate('tanggal_mulai', '<=', $dateStr)
                            ->whereDate('tanggal_selesai', '>=', $dateStr);
                    });
            })
            ->when(! empty($excludeIds), fn ($q) => $q->whereNotIn('id', $excludeIds))
            ->get();

        $jumlahDitandai = 0;
        foreach ($pegawaiTanpaAbsen as $pegawai) {
            $presensi = Presensi::firstOrCreate(
                ['pegawai_id' => $pegawai->id, 'tanggal' => $dateStr],
                [
                    'status' => 'alpa',
                    'menit_terlambat' => 0,
                    'keterangan' => '[Otomatis Sistem] Tidak melakukan presensi pada hari kerja',
                ]
            );
            if ($presensi->wasRecentlyCreated) {
                $jumlahDitandai++;
            }
        }

        $this->info("Selesai memproses tanggal {$dateStr}: {$jumlahDitandai} pegawai ditandai alpa.");

        return self::SUCCESS;
    }
}
