<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Models\JadwalPribadi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class JadwalPribadiController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeDosen($request);
        $userId = $request->user()->id;

        $jadwalMendatang = JadwalPribadi::where('user_id', $userId)
            ->where('waktu_mulai', '>=', now())
            ->orderBy('waktu_mulai')
            ->get();
        $jadwalLalu = JadwalPribadi::where('user_id', $userId)
            ->where('waktu_mulai', '<', now())
            ->orderByDesc('waktu_mulai')
            ->limit(10)
            ->get();

        return view('pegawai.jadwal.index', compact('jadwalMendatang', 'jadwalLalu'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorizeDosen($request);
        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'waktu_mulai' => ['required', 'date', 'after:now'],
        ]);

        JadwalPribadi::create([
            'user_id' => $request->user()->id,
            'judul' => $validated['judul'],
            'catatan' => $validated['catatan'] ?? null,
            'waktu_mulai' => $validated['waktu_mulai'],
        ]);

        return redirect()->route('jadwal.index')->with('success', 'Jadwal berhasil disimpan. Pengingat akan dikirim melalui notifikasi aplikasi.');
    }

    public function update(Request $request, JadwalPribadi $jadwal): RedirectResponse
    {
        $this->authorizeDosen($request);
        abort_unless($jadwal->user_id === $request->user()->id, 404);

        if ($jadwal->diingatkan_pada) {
            return back()->with('error', 'Jadwal yang sudah diingatkan tidak dapat diubah.');
        }

        $validated = $request->validate([
            'judul' => ['required', 'string', 'max:150'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'waktu_mulai' => ['required', 'date', 'after:now'],
        ]);

        $jadwal->update([
            'judul' => $validated['judul'],
            'catatan' => $validated['catatan'] ?? null,
            'waktu_mulai' => $validated['waktu_mulai'],
        ]);

        return redirect()->route('jadwal.index')->with('success', 'Jadwal berhasil diperbarui.');
    }

    public function destroy(Request $request, JadwalPribadi $jadwal): RedirectResponse
    {
        $this->authorizeDosen($request);
        abort_unless($jadwal->user_id === $request->user()->id, 404);

        $jadwal->delete();

        return redirect()->route('jadwal.index')->with('success', 'Jadwal berhasil dihapus.');
    }

    private function authorizeDosen(Request $request): void
    {
        abort_unless($request->user()?->pegawai?->tipe_pegawai === 'dosen', 403, 'Menu jadwal pribadi hanya tersedia untuk dosen.');
    }
}
