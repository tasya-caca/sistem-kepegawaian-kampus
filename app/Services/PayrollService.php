<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\Pegawai;
use App\Models\Penggajian;
use App\Models\SlipGaji;
use Illuminate\Support\Facades\DB;

class PayrollService
{
    public function __construct(
        protected SalaryCalculatorService $calculator
    ) {}

    public function generateDraft(int $bulan, int $tahun, int $userId): Penggajian
    {
        return DB::transaction(function () use ($bulan, $tahun, $userId) {
            $penggajian = Penggajian::firstOrCreate(
                ['bulan' => $bulan, 'tahun' => $tahun],
                ['status' => 'draft', 'diproses_oleh' => $userId]
            );

            if ($penggajian->status !== 'draft') {
                throw new \RuntimeException('Periode penggajian sudah dikunci/dirilis dan tidak dapat diubah.');
            }

            $pegawais = Pegawai::with(['unitKerja', 'jabatans'])
                ->where('is_aktif', true)
                ->get();

            $totalAnggaran = 0.0;
            foreach ($pegawais as $pegawai) {
                $calc = $this->calculator->calculateForPegawai($pegawai, $bulan, $tahun, false);

                SlipGaji::updateOrCreate(
                    ['penggajian_id' => $penggajian->id, 'pegawai_id' => $pegawai->id],
                    [
                        'nip_snapshot' => $pegawai->nip,
                        'nama_snapshot' => $pegawai->nama_bergelar,
                        'unit_snapshot' => $pegawai->unitKerja?->nama ?? '-',
                        'jabatan_snapshot' => $pegawai->ringkasan_jabatan,
                        'tipe_pegawai_snapshot' => $pegawai->tipe_pegawai,
                        'hari_hadir' => $calc['hari_hadir'],
                        'jumlah_terlambat' => $calc['jumlah_terlambat'],
                        'jumlah_alpa' => $calc['jumlah_alpa'],
                        'total_sks' => $calc['total_sks'],
                        'gaji_pokok' => $calc['gaji_pokok'],
                        'tunjangan_jabatan' => $calc['tunjangan_jabatan'],
                        'tunjangan_presensi' => $calc['tunjangan_presensi'],
                        'honor_sks' => $calc['honor_sks'],
                        'tunjangan_lain' => $calc['tunjangan_lain'],
                        'total_potongan' => $calc['total_potongan'],
                        'total_diterima' => $calc['total_diterima'],
                        'rincian_json' => $calc['rincian'],
                    ]
                );

                $totalAnggaran += $calc['total_diterima'];
            }

            $penggajian->update([
                'total_pegawai' => $pegawais->count(),
                'total_anggaran' => $totalAnggaran,
                'diproses_oleh' => $userId,
            ]);

            AuditLoggerService::log('HITUNG_DRAFT_PENGGAJIAN', Penggajian::class, $penggajian->id, null, [
                'periode' => "{$bulan}/{$tahun}",
                'total_pegawai' => $pegawais->count(),
                'total_anggaran' => $totalAnggaran,
            ], $userId);

            return $penggajian->fresh('slipGajis');
        });
    }

    public function lock(Penggajian $penggajian, int $userId): void
    {
        if ($penggajian->status !== 'draft') {
            throw new \RuntimeException('Hanya penggajian berstatus Draft yang dapat dikunci.');
        }

        $old = ['status' => $penggajian->status];
        $penggajian->update([
            'status' => 'locked',
            'locked_at' => now(),
            'diproses_oleh' => $userId,
        ]);

        AuditLoggerService::log('KUNCI_PENGGAJIAN', Penggajian::class, $penggajian->id, $old, ['status' => 'locked'], $userId);
    }

    public function release(Penggajian $penggajian, int $userId): void
    {
        if (! in_array($penggajian->status, ['draft', 'locked'])) {
            throw new \RuntimeException('Penggajian ini sudah dirilis sebelumnya.');
        }

        DB::transaction(function () use ($penggajian, $userId) {
            $old = ['status' => $penggajian->status];
            $penggajian->update([
                'status' => 'released',
                'locked_at' => $penggajian->locked_at ?? now(),
                'released_at' => now(),
                'diproses_oleh' => $userId,
            ]);

            // Kirim notifikasi ke seluruh penerima slip
            $slips = $penggajian->slipGajis()->with('pegawai')->get();
            $notifBatch = [];
            foreach ($slips as $slip) {
                if ($slip->pegawai?->user_id) {
                    $notifBatch[] = [
                        'user_id' => $slip->pegawai->user_id,
                        'judul' => 'Slip Gaji ' . $penggajian->periode_label . ' Dirilis',
                        'pesan' => 'Slip gaji resmi Anda periode ' . $penggajian->periode_label . ' sebesar Rp ' . number_format($slip->total_diterima, 0, ',', '.') . ' sudah dapat diunduh.',
                        'tipe' => 'sukses',
                        'url' => '/slip-gaji',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            if (! empty($notifBatch)) {
                Notifikasi::insert($notifBatch);
            }

            AuditLoggerService::log('RILIS_PENGGAJIAN', Penggajian::class, $penggajian->id, $old, ['status' => 'released'], $userId);
        });
    }
}
