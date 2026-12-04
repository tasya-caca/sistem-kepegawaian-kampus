<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreCutiRequest;
use App\Models\JenisCuti;
use App\Models\KalenderLibur;
use App\Models\Notifikasi;
use App\Models\PengajuanCuti;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CutiController extends Controller
{
    public function index(Request $request): View
    {
        $pegawai = $request->user()->pegawai;
        abort_if(! $pegawai, 403, 'Profil pegawai tidak ditemukan.');

        $jenisCutis = JenisCuti::orderBy('nama')->get();
        $kuotaTahunan = $jenisCutis->firstWhere('kode', 'CT')?->kuota_tahunan ?? 12;

        $cutiTerpakai = (int) PengajuanCuti::where('pegawai_id', $pegawai->id)
            ->whereYear('tanggal_mulai', now()->year)
            ->where('status', 'disetujui')
            ->whereHas('jenisCuti', fn ($q) => $q->where('potong_kuota', true))
            ->sum('jumlah_hari');

        $sisaKuota = max(0, $kuotaTahunan - $cutiTerpakai);

        $riwayatCuti = PengajuanCuti::with(['jenisCuti', 'penyetuju'])
            ->where('pegawai_id', $pegawai->id)
            ->latest()
            ->paginate(10);

        $hariLibur = KalenderLibur::whereYear('tanggal', '>=', now()->year)->orderBy('tanggal')->get();

        return view('pegawai.cuti.index', compact(
            'pegawai',
            'jenisCutis',
            'kuotaTahunan',
            'cutiTerpakai',
            'sisaKuota',
            'riwayatCuti',
            'hariLibur'
        ));
    }

    public function store(StoreCutiRequest $request): RedirectResponse
    {
        $pegawai = $request->user()->pegawai;
        $data = $request->validated();
        $jenisCuti = JenisCuti::findOrFail($data['jenis_cuti_id']);

        // Hitung jumlah hari kerja (abaikan Sabtu/Minggu dan Kalender Libur)
        $liburDates = KalenderLibur::whereBetween('tanggal', [$data['tanggal_mulai'], $data['tanggal_selesai']])
            ->pluck('tanggal')
            ->map(fn ($d) => $d->format('Y-m-d'))
            ->all();

        $jumlahHari = 0;
        $period = CarbonPeriod::create($data['tanggal_mulai'], $data['tanggal_selesai']);
        foreach ($period as $date) {
            if (! $date->isWeekend() && ! in_array($date->format('Y-m-d'), $liburDates)) {
                $jumlahHari++;
            }
        }

        if ($jumlahHari <= 0) {
            return back()->withInput()->with('error', 'Rentang tanggal yang dipilih hanya berisi akhir pekan atau hari libur.');
        }

        if ($jenisCuti->potong_kuota) {
            $kuotaTahunan = JenisCuti::where('kode', 'CT')->value('kuota_tahunan') ?? 12;
            $terpakai = (int) PengajuanCuti::where('pegawai_id', $pegawai->id)
                ->whereYear('tanggal_mulai', now()->year)
                ->where('status', 'disetujui')
                ->whereHas('jenisCuti', fn ($q) => $q->where('potong_kuota', true))
                ->sum('jumlah_hari');

            if (($terpakai + $jumlahHari) > $kuotaTahunan) {
                $sisa = max(0, $kuotaTahunan - $terpakai);
                return back()->withInput()->with('error', "Kuota cuti tahunan tidak mencukupi (sisa {$sisa} hari, pengajuan {$jumlahHari} hari).");
            }
        }

        $lampiranPath = $request->hasFile('lampiran')
            ? $request->file('lampiran')->store('lampiran-cuti', 'public')
            : null;

        $cuti = PengajuanCuti::create([
            'pegawai_id' => $pegawai->id,
            'jenis_cuti_id' => $jenisCuti->id,
            'tanggal_mulai' => $data['tanggal_mulai'],
            'tanggal_selesai' => $data['tanggal_selesai'],
            'jumlah_hari' => $jumlahHari,
            'alasan' => $data['alasan'],
            'lampiran_path' => $lampiranPath,
            'status' => 'menunggu',
        ]);

        // Kirim notifikasi ke atasan langsung
        if ($pegawai->atasan?->user_id) {
            Notifikasi::create([
                'user_id' => $pegawai->atasan->user_id,
                'judul' => 'Pengajuan Cuti Baru Memerlukan Persetujuan',
                'pesan' => "{$pegawai->nama_bergelar} mengajukan {$jenisCuti->nama} ({$jumlahHari} hari kerja).",
                'tipe' => 'peringatan',
                'url' => '/atasan/cuti',
            ]);
        }

        return redirect()->route('cuti.index')
            ->with('success', "Pengajuan {$jenisCuti->nama} ({$jumlahHari} hari kerja) berhasil dikirim dan menunggu persetujuan atasan.");
    }

    public function destroy(Request $request, PengajuanCuti $cuti): RedirectResponse
    {
        $pegawai = $request->user()->pegawai;
        abort_unless($pegawai && $cuti->pegawai_id === $pegawai->id, 403);

        if ($cuti->status !== 'menunggu') {
            return back()->with('error', 'Hanya pengajuan yang masih berstatus Menunggu yang dapat dibatalkan.');
        }

        $cuti->delete();

        return back()->with('success', 'Pengajuan cuti berhasil dibatalkan.');
    }
}
