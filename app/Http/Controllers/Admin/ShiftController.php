<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JadwalShift;
use App\Models\Pegawai;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShiftController extends Controller
{
    public function index(Request $request): View
    {
        $tanggalMulai = $request->query('mulai', now()->startOfWeek()->format('Y-m-d'));
        $satpams = Pegawai::whereHas('unitKerja', fn ($q) => $q->where('kode', 'BAU-KAM'))
            ->orWhereHas('jabatans', fn ($q) => $q->where('kode', 'TND-SEC'))
            ->where('is_aktif', true)
            ->orderBy('nama_lengkap')
            ->get();

        $shifts = JadwalShift::with('pegawai')
            ->where('tanggal', '>=', $tanggalMulai)
            ->orderBy('tanggal')
            ->orderBy('pegawai_id')
            ->paginate(21);

        return view('admin.shift.index', compact('satpams', 'shifts', 'tanggalMulai'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pegawai_id' => ['required', 'exists:pegawai,id'],
            'tanggal' => ['required', 'date'],
            'shift' => ['required', 'in:pagi,siang,malam,libur'],
            'lokasi_pos' => ['nullable', 'string', 'max:120'],
        ]);

        $jam = match ($data['shift']) {
            'pagi' => ['06:00', '14:00'],
            'siang' => ['14:00', '22:00'],
            'malam' => ['22:00', '06:00'],
            default => [null, null],
        };

        $payload = [
            'pegawai_id' => $data['pegawai_id'],
            'tanggal' => $data['tanggal'],
            'shift' => $data['shift'],
            'jam_mulai' => $jam[0],
            'jam_selesai' => $jam[1],
            'lokasi_pos' => $data['lokasi_pos'] ?: 'Gerbang Utama Bendan Duwur',
        ];

        $existing = JadwalShift::where('pegawai_id', $data['pegawai_id'])
            ->whereDate('tanggal', $data['tanggal'])
            ->first();

        if ($existing) {
            $existing->update($payload);
        } else {
            JadwalShift::create($payload);
        }

        return back()->with('success', 'Jadwal shift keamanan berhasil disimpan.');
    }
}
