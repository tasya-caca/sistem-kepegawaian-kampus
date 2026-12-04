<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use App\Models\Pengumuman;
use App\Models\User;
use App\Services\AuditLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengumumanController extends Controller
{
    public function index(): View
    {
        $pengumumans = Pengumuman::with('pembuat')->orderByDesc('tanggal_terbit')->orderByDesc('id')->paginate(12);

        return view('admin.pengumuman.index', compact('pengumumans'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:200'],
            'isi' => ['required', 'string'],
            'kategori' => ['required', 'in:umum,akademik,sdm,keuangan'],
            'prioritas' => ['required', 'in:normal,penting,mendesak'],
            'tanggal_terbit' => ['required', 'date'],
        ]);

        $data['dibuat_oleh'] = $request->user()->id;
        $data['is_aktif'] = true;

        $pengumuman = Pengumuman::create($data);

        // Notifikasi ke pengguna aktif
        $userIds = User::where('is_active', true)->pluck('id');
        $notifRows = $userIds->map(fn ($uid) => [
            'user_id' => $uid,
            'judul' => 'Pengumuman: ' . $pengumuman->judul,
            'pesan' => str($pengumuman->isi)->limit(120)->toString(),
            'tipe' => $pengumuman->prioritas === 'mendesak' ? 'bahaya' : 'info',
            'url' => '/dashboard',
            'created_at' => now(),
            'updated_at' => now(),
        ])->all();

        foreach (array_chunk($notifRows, 100) as $chunk) {
            Notifikasi::insert($chunk);
        }

        AuditLoggerService::log('TERBIT_PENGUMUMAN', Pengumuman::class, $pengumuman->id, null, $pengumuman->toArray());

        return back()->with('success', 'Pengumuman berhasil diterbitkan dan dikirimkan sebagai notifikasi.');
    }

    public function destroy(Pengumuman $pengumuman): RedirectResponse
    {
        $old = $pengumuman->toArray();
        $pengumuman->delete();
        AuditLoggerService::log('HAPUS_PENGUMUMAN', Pengumuman::class, $old['id'], $old, null);

        return back()->with('success', 'Pengumuman berhasil dihapus.');
    }
}
