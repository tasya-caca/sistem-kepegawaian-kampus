<?php

namespace App\Services;

use App\Exceptions\KomponenGajiTidakLengkapException;
use App\Models\BebanMengajar;
use App\Models\KomponenGaji;
use App\Models\Notifikasi;
use App\Models\Pegawai;
use App\Models\Penggajian;
use App\Models\Presensi;
use App\Models\SlipGaji;
use App\Observers\PenggajianObserver;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class PayrollService
{
    public function __construct(
        protected SalaryCalculatorService $calculator
    ) {}

    public function generateDraft(int $bulan, int $tahun, int $userId): Penggajian
    {
        $awalPeriode = Carbon::create($tahun, $bulan, 1)->startOfMonth();
        $akhirPeriode = Carbon::create($tahun, $bulan, 1)->endOfMonth();

        if ($awalPeriode->gt(now()->startOfMonth())) {
            throw new \RuntimeException('Periode penggajian tidak boleh melampaui bulan berjalan.');
        }

        return DB::transaction(function () use ($bulan, $tahun, $userId, $awalPeriode, $akhirPeriode) {
            $penggajian = Penggajian::where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->lockForUpdate()
                ->first();

            if (! $penggajian) {
                try {
                    $penggajian = Penggajian::create([
                        'bulan' => $bulan,
                        'tahun' => $tahun,
                        'status' => 'draft',
                        'diproses_oleh' => $userId,
                    ]);
                } catch (QueryException) {
                    $penggajian = Penggajian::where('bulan', $bulan)
                        ->where('tahun', $tahun)
                        ->lockForUpdate()
                        ->firstOrFail();
                }
            }

            if ($penggajian->status !== 'draft') {
                throw new \RuntimeException('Periode penggajian sudah dikunci/dirilis dan tidak dapat diubah.');
            }

            $awalStr = $awalPeriode->toDateString();
            $akhirStr = $akhirPeriode->toDateString();

            $pegawais = Pegawai::with(['unitKerja', 'jabatans'])
                ->where('is_aktif', true)
                ->where(function ($q) use ($akhirStr) {
                    $q->whereNull('tanggal_masuk')
                        ->orWhereDate('tanggal_masuk', '<=', $akhirStr);
                })
                ->where(function ($q) use ($awalStr, $akhirStr) {
                    $q->where('status_kepegawaian', 'tetap')
                        ->orWhereHas('kontrak', function ($kq) use ($awalStr, $akhirStr) {
                            $kq->where('status', 'aktif')
                                ->whereDate('tanggal_mulai', '<=', $akhirStr)
                                ->whereDate('tanggal_selesai', '>=', $awalStr);
                        });
                })
                ->orderBy('nama_lengkap')
                ->get();

            $komponenAktif = KomponenGaji::where('is_aktif', true)->get();

            $pegawaiIds = $pegawais->pluck('id');
            $presensiByPegawai = $pegawaiIds->isEmpty()
                ? collect()
                : Presensi::whereIn('pegawai_id', $pegawaiIds)
                    ->whereBetween('tanggal', [$awalStr, $akhirStr])
                    ->get()
                    ->groupBy('pegawai_id');

            $periodeAkademik = SalaryCalculatorService::resolveAkademikPeriod($bulan, $tahun);
            $sksByPegawai = $pegawaiIds->isEmpty()
                ? collect()
                : BebanMengajar::whereIn('pegawai_id', $pegawaiIds)
                    ->where('semester', $periodeAkademik['semester'])
                    ->where('tahun_akademik', $periodeAkademik['tahun_akademik'])
                    ->where('status_verifikasi', 'disetujui')
                    ->selectRaw('pegawai_id, SUM(sks) as total_sks')
                    ->groupBy('pegawai_id')
                    ->pluck('total_sks', 'pegawai_id');

            $processedIds = [];
            $skippedPegawais = [];

            foreach ($pegawais as $pegawai) {
                try {
                    $calc = $this->calculator->calculateForPegawai(
                        $pegawai,
                        $bulan,
                        $tahun,
                        false,
                        $komponenAktif,
                        $presensiByPegawai->get($pegawai->id, collect()),
                        (int) ($sksByPegawai[$pegawai->id] ?? 0),
                    );
                } catch (KomponenGajiTidakLengkapException $e) {
                    $skippedPegawais[] = [
                        'pegawai_id' => $pegawai->id,
                        'nip' => $pegawai->nip,
                        'nama' => $pegawai->nama_bergelar,
                        'unit' => $pegawai->unitKerja?->nama ?? '-',
                        'komponen_kurang' => $e->komponenKurang,
                        'pesan' => $e->getMessage(),
                    ];

                    continue;
                }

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
                        'potongan_melebihi_pendapatan' => $calc['potongan_melebihi_pendapatan'],
                        'rincian_json' => $calc['rincian'],
                    ]
                );

                $processedIds[] = $pegawai->id;
            }

            // Hapus slip lama milik pegawai yang sudah tidak termasuk (nonaktif / kontrak habis / komponen tidak lengkap)
            $staleQuery = SlipGaji::where('penggajian_id', $penggajian->id);
            if (! empty($processedIds)) {
                $staleQuery->whereNotIn('pegawai_id', $processedIds);
            }
            $staleQuery->delete();

            $totalPegawai = SlipGaji::where('penggajian_id', $penggajian->id)->count();
            $totalAnggaran = (int) SlipGaji::where('penggajian_id', $penggajian->id)->sum('total_diterima');

            $penggajian->update([
                'total_pegawai' => $totalPegawai,
                'total_anggaran' => $totalAnggaran,
                'skipped_pegawai_json' => $skippedPegawais,
                'konfirmasi_parsial' => false,
                'diproses_oleh' => $userId,
            ]);

            AuditLoggerService::log('HITUNG_DRAFT_PENGGAJIAN', Penggajian::class, $penggajian->id, null, [
                'periode' => "{$bulan}/{$tahun}",
                'total_pegawai' => $totalPegawai,
                'total_anggaran' => $totalAnggaran,
                'pegawai_dilewati_count' => count($skippedPegawais),
            ], $userId);

            return $penggajian->fresh('slipGajis');
        });
    }

    public function lock(Penggajian $penggajian, int $userId, bool $konfirmasiParsial = false): void
    {
        DB::transaction(function () use ($penggajian, $userId, $konfirmasiParsial) {
            $lockedRow = Penggajian::whereKey($penggajian->id)->lockForUpdate()->firstOrFail();

            if ($lockedRow->status !== 'draft') {
                throw new \RuntimeException('Hanya penggajian berstatus Draft yang dapat dikunci.');
            }

            $skipped = $lockedRow->skipped_pegawai_json ?? [];
            if (! empty($skipped) && ! $konfirmasiParsial) {
                throw new \RuntimeException(
                    'Terdapat ' . count($skipped) . ' pegawai dengan komponen gaji belum lengkap. Centang konfirmasi eksplisit terlebih dahulu sebelum mengunci periode.'
                );
            }

            if ($lockedRow->slipGajis()->count() === 0) {
                throw new \RuntimeException('Tidak ada slip gaji yang dapat dikunci pada periode ini.');
            }

            $old = ['status' => $lockedRow->status];

            PenggajianObserver::allowTransition(function () use ($lockedRow, $userId, $skipped, $konfirmasiParsial) {
                $lockedRow->update([
                    'status' => 'locked',
                    'locked_at' => now(),
                    'konfirmasi_parsial' => ! empty($skipped) && $konfirmasiParsial,
                    'diproses_oleh' => $userId,
                ]);
            });

            $newData = ['status' => 'locked'];
            if (! empty($skipped)) {
                $newData['konfirmasi_parsial'] = true;
                $newData['pegawai_dilewati'] = array_map(fn ($item) => [
                    'pegawai_id' => $item['pegawai_id'] ?? null,
                    'nip' => $item['nip'] ?? null,
                    'nama' => $item['nama'] ?? null,
                    'komponen_kurang' => $item['komponen_kurang'] ?? [],
                ], $skipped);
            }

            AuditLoggerService::log('KUNCI_PENGGAJIAN', Penggajian::class, $lockedRow->id, $old, $newData, $userId);
        });
    }

    public function unlock(Penggajian $penggajian, int $userId, string $alasan): void
    {
        $alasanBersih = trim($alasan);
        if (mb_strlen($alasanBersih) < 5) {
            throw new \RuntimeException('Alasan buka kunci wajib diisi minimal 5 karakter.');
        }

        DB::transaction(function () use ($penggajian, $userId, $alasanBersih) {
            $lockedRow = Penggajian::whereKey($penggajian->id)->lockForUpdate()->firstOrFail();

            if ($lockedRow->status !== 'locked') {
                throw new \RuntimeException('Hanya periode berstatus Terkunci (Locked) yang dapat dibuka kuncinya. Periode yang sudah dirilis tidak dapat dibuka kembali.');
            }

            $old = ['status' => $lockedRow->status];

            PenggajianObserver::allowTransition(function () use ($lockedRow, $userId, $alasanBersih) {
                $lockedRow->update([
                    'status' => 'draft',
                    'alasan_buka_kunci' => $alasanBersih,
                    'unlocked_at' => now(),
                    'unlocked_by' => $userId,
                    'diproses_oleh' => $userId,
                ]);
            });

            AuditLoggerService::log(
                'BUKA_KUNCI_PENGGAJIAN',
                Penggajian::class,
                $lockedRow->id,
                $old,
                ['status' => 'draft', 'alasan_buka_kunci' => $alasanBersih],
                $userId
            );
        });
    }

    public function release(Penggajian $penggajian, int $userId): void
    {
        DB::transaction(function () use ($penggajian, $userId) {
            $lockedRow = Penggajian::whereKey($penggajian->id)->lockForUpdate()->firstOrFail();

            if ($lockedRow->status !== 'locked') {
                throw new \RuntimeException('Hanya penggajian berstatus Terkunci (Locked) yang dapat dirilis.');
            }

            $old = ['status' => $lockedRow->status];

            PenggajianObserver::allowTransition(function () use ($lockedRow, $userId) {
                $lockedRow->update([
                    'status' => 'released',
                    'released_at' => now(),
                    'diproses_oleh' => $userId,
                ]);
            });

            // Kirim notifikasi ke seluruh penerima slip TANPA menyertakan nominal gaji
            $slips = $lockedRow->slipGajis()->with('pegawai')->get();
            $notifBatch = [];
            foreach ($slips as $slip) {
                if ($slip->pegawai?->user_id) {
                    $notifBatch[] = [
                        'user_id' => $slip->pegawai->user_id,
                        'judul' => 'Slip Gaji ' . $lockedRow->periode_label . ' Dirilis',
                        'pesan' => 'Slip gaji resmi Anda periode ' . $lockedRow->periode_label . ' sudah tersedia dan dapat diunduh melalui menu Slip Gaji.',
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

            AuditLoggerService::log('RILIS_PENGGAJIAN', Penggajian::class, $lockedRow->id, $old, ['status' => 'released'], $userId);
        });
    }
}
