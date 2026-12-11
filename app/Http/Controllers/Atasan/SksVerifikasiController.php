<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use App\Models\BebanMengajar;
use App\Models\Notifikasi;
use App\Models\Pegawai;
use App\Models\Penggajian;
use App\Services\AuditLoggerService;
use Carbon\Carbon;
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

        $query = BebanMengajar::with(['pegawai.unitKerja', 'verifikator', 'penghenti']);

        if ($statusFilter === 'dihapus') {
            $query->onlyTrashed();
        } elseif ($statusFilter === 'semua') {
            $query->withTrashed();
        }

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

        if ($statusFilter === 'menunggu') {
            $query->where('status_verifikasi', 'menunggu');
        } elseif ($statusFilter === 'disetujui') {
            $query->where('status_verifikasi', 'disetujui')->whereNull('tanggal_selesai');
        } elseif ($statusFilter === 'selesai') {
            $query->where('status_verifikasi', 'disetujui')->whereNotNull('tanggal_selesai');
        } elseif ($statusFilter === 'ditolak') {
            $query->where('status_verifikasi', 'ditolak');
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
            'diverifikasi_pada' => now(),
            'catatan_verifikasi' => ($validated['catatan_verifikasi'] ?? null) ?: 'Diverifikasi oleh atasan unit',
        ]);

        if ($beban->pegawai?->user_id) {
            Notifikasi::create([
                'user_id' => $beban->pegawai->user_id,
                'judul' => 'Verifikasi SKS: ' . ucfirst($validated['status_verifikasi']),
                'pesan' => "Mata kuliah {$beban->nama_mk} ({$beban->sks} SKS) telah {$validated['status_verifikasi']} pada " . now()->format('d/m/Y') . '.',
                'tipe' => $validated['status_verifikasi'] === 'disetujui' ? 'sukses' : 'peringatan',
                'url' => '/sks',
            ]);
        }

        AuditLoggerService::log('VERIFIKASI_SKS', BebanMengajar::class, $beban->id, $old, $beban->fresh()->toArray());

        return back()->with('success', "Beban mengajar {$beban->nama_mk} berhasil {$validated['status_verifikasi']}.");
    }

    /**
     * Tandai pengampuan mata kuliah selesai / dialihkan ke dosen pengganti di tengah semester.
     */
    public function stop(Request $request, BebanMengajar $beban): RedirectResponse
    {
        Gate::authorize('verify', $beban);

        if ($beban->status_verifikasi !== 'disetujui') {
            return back()->with('error', 'Hanya beban mengajar yang sudah disetujui yang dapat ditandai selesai/dialihkan.');
        }

        if ($beban->tanggal_selesai !== null) {
            return back()->with('error', 'Pengampuan mata kuliah ini sudah diakhiri sebelumnya.');
        }

        $validated = $request->validate([
            'tanggal_selesai' => ['required', 'date'],
            'catatan_penghentian' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'tanggal_selesai.required' => 'Tanggal efektif selesai/pengalihan wajib diisi.',
            'catatan_penghentian.required' => 'Alasan penghentian atau nama dosen pengganti wajib diisi.',
            'catatan_penghentian.min' => 'Catatan penghentian minimal 5 karakter.',
        ]);

        $tglSelesai = Carbon::parse($validated['tanggal_selesai'])->startOfDay();
        if ($beban->tanggal_mulai && $tglSelesai->lt($beban->tanggal_mulai->copy()->startOfDay())) {
            return back()->withErrors([
                'tanggal_selesai' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai mengajar (' . $beban->tanggal_mulai->format('d/m/Y') . ').',
            ]);
        }

        $periodeTerkunci = Penggajian::where('bulan', $tglSelesai->month)
            ->where('tahun', $tglSelesai->year)
            ->whereIn('status', ['locked', 'released'])
            ->exists();

        if ($periodeTerkunci) {
            return back()->with('error', 'Tanggal selesai berada pada periode penggajian yang sudah dikunci atau dirilis. Pilih tanggal efektif pada bulan berjalan.');
        }

        $old = $beban->toArray();
        $beban->update([
            'tanggal_selesai' => $tglSelesai->toDateString(),
            'dihentikan_oleh' => $request->user()->id,
            'catatan_penghentian' => trim($validated['catatan_penghentian']),
        ]);

        if ($beban->pegawai?->user_id) {
            Notifikasi::create([
                'user_id' => $beban->pegawai->user_id,
                'judul' => 'Pengampuan SKS Diakhiri / Dialihkan',
                'pesan' => "Pengampuan {$beban->kode_mk} ({$beban->nama_mk}) Kelas {$beban->kelas} ditandai selesai per {$tglSelesai->format('d/m/Y')}. Catatan: {$beban->catatan_penghentian}",
                'tipe' => 'peringatan',
                'url' => '/sks',
            ]);
        }

        AuditLoggerService::log('AKHIRI_SKS', BebanMengajar::class, $beban->id, $old, $beban->fresh()->toArray());

        return back()->with('success', "Pengampuan {$beban->kode_mk} Kelas {$beban->kelas} ditandai selesai per {$tglSelesai->format('d/m/Y')}.");
    }
}
