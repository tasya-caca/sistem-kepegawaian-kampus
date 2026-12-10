<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use App\Models\BebanMengajar;
use App\Models\Notifikasi;
use App\Models\Pegawai;
use App\Services\AuditLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class SksVerifikasiController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $pegawai = $user->pegawai;
        $statusFilter = $request->query('status', 'menunggu');

        $query = BebanMengajar::with(['pegawai.unitKerja', 'verifikator']);

        if (! $user->hasRole('admin_sdm')) {
            $bawahanIds = $pegawai
                ? Pegawai::where('id', '!=', $pegawai->id)
                    ->where(function ($q) use ($pegawai) {
                        $q->where('atasan_id', $pegawai->id)
                            ->orWhere('unit_kerja_id', $pegawai->unit_kerja_id);
                    })
                    ->pluck('id')
                : collect();
            $query->whereIn('pegawai_id', $bawahanIds);
        }

        if (in_array($statusFilter, ['menunggu', 'disetujui', 'ditolak'])) {
            $query->where('status_verifikasi', $statusFilter);
        }

        $daftarSks = $query->latest()->paginate(15)->withQueryString();

        return view('atasan.sks.index', compact('daftarSks', 'statusFilter'));
    }

    public function decide(Request $request, BebanMengajar $beban): RedirectResponse
    {
        Gate::authorize('verify', $beban);

        $validated = $request->validate([
            'status_verifikasi' => ['required', 'in:disetujui,ditolak'],
            'catatan_verifikasi' => ['nullable', 'string', 'max:500'],
        ]);

        $old = $beban->toArray();
        $beban->update([
            'status_verifikasi' => $validated['status_verifikasi'],
            'diverifikasi_oleh' => $request->user()->id,
            'catatan_verifikasi' => ($validated['catatan_verifikasi'] ?? null) ?: 'Diverifikasi oleh atasan unit',
        ]);

        if ($beban->pegawai?->user_id) {
            Notifikasi::create([
                'user_id' => $beban->pegawai->user_id,
                'judul' => 'Verifikasi SKS: ' . ucfirst($validated['status_verifikasi']),
                'pesan' => "Mata kuliah {$beban->nama_mk} ({$beban->sks} SKS) telah {$validated['status_verifikasi']}.",
                'tipe' => $validated['status_verifikasi'] === 'disetujui' ? 'sukses' : 'peringatan',
                'url' => '/sks',
            ]);
        }

        AuditLoggerService::log('VERIFIKASI_SKS', BebanMengajar::class, $beban->id, $old, $beban->fresh()->toArray());

        return back()->with('success', "Beban mengajar {$beban->nama_mk} berhasil {$validated['status_verifikasi']}.");
    }
}
