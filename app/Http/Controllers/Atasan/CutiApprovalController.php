<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use App\Models\KalenderLibur;
use App\Models\Notifikasi;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\Penggajian;
use App\Models\Presensi;
use App\Services\AuditLoggerService;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class CutiApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $pegawai = $user->pegawai;
        $statusFilter = $request->query('status', 'menunggu');

        $query = PengajuanCuti::with(['pegawai.unitKerja', 'jenisCuti', 'penyetuju']);

        if (! $user->hasRole('admin_sdm')) {
            $bawahanIds = $pegawai ? Pegawai::where('atasan_id', $pegawai->id)->pluck('id') : collect();
            $query->whereIn('pegawai_id', $bawahanIds);
        }

        if (in_array($statusFilter, ['menunggu', 'disetujui', 'ditolak'])) {
            $query->where('status', $statusFilter);
        }

        $daftarCuti = $query->latest()->paginate(15)->withQueryString();

        return view('atasan.cuti.index', compact('daftarCuti', 'statusFilter'));
    }

    public function decide(Request $request, PengajuanCuti $cuti): RedirectResponse
    {
        Gate::authorize('approve', $cuti);

        $validated = $request->validate([
            'status' => ['required', 'in:disetujui,ditolak'],
            'catatan_atasan' => ['nullable', 'string', 'max:500'],
        ]);

        if ($cuti->status !== 'menunggu') {
            return back()->with('error', 'Pengajuan cuti ini sudah diproses sebelumnya.');
        }

        $liburDates = [];
        $period = CarbonPeriod::create($cuti->tanggal_mulai, $cuti->tanggal_selesai);
        if ($validated['status'] === 'disetujui') {
            $liburDates = KalenderLibur::whereBetween('tanggal', [$cuti->tanggal_mulai, $cuti->tanggal_selesai])
                ->pluck('tanggal')
                ->map(fn ($d) => $d->format('Y-m-d'))
                ->all();

            $periodeChecked = [];
            foreach ($period as $date) {
                if (! $date->isWeekend() && ! in_array($date->format('Y-m-d'), $liburDates)) {
                    $key = $date->year . '-' . $date->month;
                    if (! isset($periodeChecked[$key])) {
                        $periodeChecked[$key] = true;
                        $terkunci = Penggajian::where('bulan', (int) $date->month)
                            ->where('tahun', (int) $date->year)
                            ->whereIn('status', ['locked', 'released'])
                            ->exists();
                        if ($terkunci) {
                            return back()->with('error', 'Persetujuan cuti pada rentang tanggal tersebut ditolak karena periode penggajian bulan terkait sudah dikunci atau dirilis.');
                        }
                    }
                }
            }
        }

        $old = $cuti->toArray();
        $cuti->update([
            'status' => $validated['status'],
            'disetujui_oleh' => $request->user()->id,
            'tanggal_persetujuan' => now(),
            'catatan_atasan' => ($validated['catatan_atasan'] ?? null) ?: ($validated['status'] === 'disetujui' ? 'Disetujui oleh atasan' : 'Ditolak oleh atasan'),
        ]);

        // Sinkronisasi ke tabel presensi jika disetujui
        if ($validated['status'] === 'disetujui') {
            $presensiStatus = str_contains(strtolower($cuti->jenisCuti->nama), 'sakit') ? 'sakit' : 'izin';
            foreach ($period as $date) {
                if (! $date->isWeekend() && ! in_array($date->format('Y-m-d'), $liburDates)) {
                    Presensi::updateOrCreate(
                        ['pegawai_id' => $cuti->pegawai_id, 'tanggal' => $date->format('Y-m-d')],
                        [
                            'status' => $presensiStatus,
                            'keterangan' => $cuti->jenisCuti->nama . ': ' . $cuti->alasan,
                        ]
                    );
                }
            }
        }

        if ($cuti->pegawai?->user_id) {
            Notifikasi::create([
                'user_id' => $cuti->pegawai->user_id,
                'judul' => 'Status Pengajuan Cuti: ' . ucfirst($validated['status']),
                'pesan' => "Pengajuan {$cuti->jenisCuti->nama} Anda telah {$validated['status']}. Catatan: {$cuti->catatan_atasan}",
                'tipe' => $validated['status'] === 'disetujui' ? 'sukses' : 'bahaya',
                'url' => '/cuti',
            ]);
        }

        AuditLoggerService::log('KEPUTUSAN_CUTI', PengajuanCuti::class, $cuti->id, $old, $cuti->fresh()->toArray());

        return back()->with('success', "Pengajuan cuti {$cuti->pegawai->nama_lengkap} berhasil {$validated['status']}.");
    }
}
