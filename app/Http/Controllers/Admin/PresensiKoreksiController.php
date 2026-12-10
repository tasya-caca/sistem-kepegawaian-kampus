<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use App\Models\Pegawai;
use App\Models\Penggajian;
use App\Models\Presensi;
use App\Services\AuditLoggerService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PresensiKoreksiController extends Controller
{
    public function index(Request $request): View
    {
        $tanggal = $request->query('tanggal', today()->format('Y-m-d'));
        $statusFilter = $request->query('status', '');
        $search = trim((string) $request->query('q', ''));

        $query = Presensi::with(['pegawai.unitKerja'])
            ->orderByDesc('tanggal')
            ->orderBy('pegawai_id');

        if (! empty($tanggal)) {
            $query->whereDate('tanggal', $tanggal);
        }

        if ($statusFilter === 'lupa_keluar') {
            $query->whereNotNull('jam_masuk')->whereNull('jam_keluar');
        } elseif (in_array($statusFilter, ['hadir', 'terlambat', 'izin', 'sakit', 'alpa'])) {
            $query->where('status', $statusFilter);
        }

        if ($search !== '') {
            $query->whereHas('pegawai', function ($q) use ($search) {
                $q->where('nip', 'like', "%{$search}%")
                    ->orWhere('nama_lengkap', 'like', "%{$search}%");
            });
        }

        $logs = $query->paginate(20)->withQueryString();
        $pegawais = Pegawai::with('unitKerja')
            ->where('is_aktif', true)
            ->orderBy('nama_lengkap')
            ->get();

        return view('admin.presensi.koreksi', compact('logs', 'pegawais', 'tanggal', 'statusFilter', 'search'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'pegawai_id' => ['required', 'exists:pegawai,id'],
            'tanggal' => ['required', 'date'],
            'status' => ['required', Rule::in(['hadir', 'terlambat', 'izin', 'sakit', 'alpa'])],
            'jam_masuk' => ['nullable', 'date_format:H:i'],
            'jam_keluar' => ['nullable', 'date_format:H:i'],
            'menit_terlambat' => ['nullable', 'integer', 'min:0', 'max:720'],
            'keterangan' => ['required', 'string', 'min:3', 'max:500'],
        ], [
            'pegawai_id.required' => 'Pegawai wajib dipilih.',
            'tanggal.required' => 'Tanggal wajib diisi.',
            'keterangan.required' => 'Alasan koreksi presensi wajib diisi.',
        ]);

        $tglKoreksi = Carbon::parse($data['tanggal']);
        $periodeTerkunci = Penggajian::where('bulan', (int) $tglKoreksi->month)
            ->where('tahun', (int) $tglKoreksi->year)
            ->whereIn('status', ['locked', 'released'])
            ->exists();

        if ($periodeTerkunci) {
            return back()->with('error', 'Koreksi presensi ditolak karena periode penggajian bulan tersebut sudah dikunci atau dirilis.');
        }

        $pegawai = Pegawai::findOrFail($data['pegawai_id']);
        $existing = Presensi::where('pegawai_id', $pegawai->id)
            ->whereDate('tanggal', $data['tanggal'])
            ->first();
        $old = $existing?->toArray();

        $jamMasuk = ! empty($data['jam_masuk'])
            ? Carbon::parse($data['tanggal'] . ' ' . $data['jam_masuk'] . ':00')
            : null;
        $jamKeluar = ! empty($data['jam_keluar'])
            ? Carbon::parse($data['tanggal'] . ' ' . $data['jam_keluar'] . ':00')
            : null;

        $payload = [
            'pegawai_id' => $pegawai->id,
            'tanggal' => $data['tanggal'],
            'jam_masuk' => $jamMasuk,
            'jam_keluar' => $jamKeluar,
            'status' => $data['status'],
            'menit_terlambat' => $data['status'] === 'terlambat' ? (int) ($data['menit_terlambat'] ?? 0) : 0,
            'keterangan' => '[Koreksi LPSDM] ' . $data['keterangan'],
        ];

        if ($existing) {
            $existing->update($payload);
            $presensi = $existing->fresh();
        } else {
            $presensi = Presensi::create($payload);
        }

        if ($pegawai->user_id) {
            Notifikasi::create([
                'user_id' => $pegawai->user_id,
                'judul' => 'Koreksi Presensi Tanggal ' . Carbon::parse($data['tanggal'])->format('d/m/Y'),
                'pesan' => 'Admin SDM memperbarui catatan presensi Anda menjadi ' . strtoupper($data['status']) . ". Catatan: {$data['keterangan']}",
                'tipe' => 'info',
                'url' => '/presensi',
            ]);
        }

        AuditLoggerService::log('KOREKSI_PRESENSI', Presensi::class, $presensi->id, $old, $presensi->fresh()->toArray());

        return back()->with('success', "Presensi {$pegawai->nama_lengkap} tanggal " . Carbon::parse($data['tanggal'])->format('d/m/Y') . ' berhasil disimpan.');
    }
}
