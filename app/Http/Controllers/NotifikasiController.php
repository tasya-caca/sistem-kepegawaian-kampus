<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    public function index(Request $request): View
    {
        $notifikasis = Notifikasi::where('user_id', $request->user()->id)
            ->latest()
            ->paginate(20);

        return view('notifikasi.index', compact('notifikasis'));
    }

    public function markRead(Request $request, Notifikasi $notifikasi): RedirectResponse
    {
        abort_unless($notifikasi->user_id === $request->user()->id, 403);

        $notifikasi->update(['dibaca_pada' => now()]);

        if ($notifikasi->url) {
            return redirect($notifikasi->url);
        }

        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        Notifikasi::where('user_id', $request->user()->id)
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => now()]);

        return back()->with('success', 'Semua notifikasi telah ditandai dibaca.');
    }
}
