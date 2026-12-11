<?php

namespace App\Http\Controllers\Pegawai;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBebanMengajarRequest;
use App\Models\BebanMengajar;
use App\Models\MataKuliah;
use App\Models\Notifikasi;
use App\Models\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BebanMengajarController extends Controller
{
    public function index(Request $request): View
    {
        $pegawai = $request->user()->pegawai;
        abort_if(! $pegawai || $pegawai->tipe_pegawai !== 'dosen', 403, 'Modul Beban Mengajar (SKS) khusus untuk Dosen.');

        $tahunAkademik = $request->query('tahun_akademik', Pengaturan::getValue('tahun_akademik_aktif', '2026/2027'));
        $semester = $request->query('semester', Pengaturan::getValue('semester_aktif', 'gasal'));

        $query = BebanMengajar::with('verifikator')->where('pegawai_id', $pegawai->id);

        if ($tahunAkademik !== 'semua') {
            $query->where('tahun_akademik', $tahunAkademik);
        }
        if ($semester !== 'semua') {
            $query->where('semester', $semester);
        }

        $bebans = $query->orderByDesc('id')->get();
        $totalSksDisetujui = $bebans->where('status_verifikasi', 'disetujui')->sum('sks');
        $totalSksMenunggu = $bebans->where('status_verifikasi', 'menunggu')->sum('sks');

        $masterMataKuliah = MataKuliah::with('unitKerja')
            ->whereIn('unit_kerja_id', $pegawai->lecturingCourseUnitIds())
            ->where('is_aktif', true)
            ->orderBy('kode_mk')
            ->get();

        return view('pegawai.sks.index', compact(
            'pegawai',
            'bebans',
            'masterMataKuliah',
            'tahunAkademik',
            'semester',
            'totalSksDisetujui',
            'totalSksMenunggu'
        ));
    }

    public function store(StoreBebanMengajarRequest $request): RedirectResponse
    {
        $pegawai = $request->user()->pegawai;
        $data = $request->validated();
        $mk = MataKuliah::findOrFail((int) $data['mata_kuliah_id']);

        if (! $mk->is_aktif) {
            return back()->withInput()->withErrors([
                'mata_kuliah_id' => "Mata kuliah {$mk->kode_mk} sedang dinonaktifkan dan tidak dapat diambil.",
            ]);
        }

        if (! in_array($mk->unit_kerja_id, $pegawai->lecturingCourseUnitIds(), true)) {
            return back()->withInput()->withErrors([
                'mata_kuliah_id' => 'Anda hanya dapat memilih mata kuliah dari program studi atau fakultas Anda sendiri.',
            ]);
        }

        $kodeMk = $mk->kode_mk;
        $kelas = strtoupper(trim($data['kelas']));

        $duplikat = BebanMengajar::where('pegawai_id', $pegawai->id)
            ->where('tahun_akademik', $data['tahun_akademik'])
            ->where('semester', $data['semester'])
            ->where('kode_mk', $kodeMk)
            ->where('kelas', $kelas)
            ->exists();

        if ($duplikat) {
            return back()->withInput()->with(
                'error',
                "Mata kuliah {$kodeMk} kelas {$kelas} untuk semester {$data['semester']} TA {$data['tahun_akademik']} sudah terdaftar."
            );
        }

        $beban = BebanMengajar::create([
            'pegawai_id' => $pegawai->id,
            'mata_kuliah_id' => $mk->id,
            'tahun_akademik' => $data['tahun_akademik'],
            'semester' => $data['semester'],
            'kode_mk' => $mk->kode_mk,
            'nama_mk' => $mk->nama_mk,
            'sks' => $mk->sks,
            'kelas' => $kelas,
            'status_verifikasi' => 'menunggu',
        ]);

        if ($pegawai->atasan?->user_id) {
            Notifikasi::create([
                'user_id' => $pegawai->atasan->user_id,
                'judul' => 'Verifikasi Beban Mengajar (SKS)',
                'pesan' => "{$pegawai->nama_bergelar} menginput {$beban->nama_mk} ({$beban->sks} SKS) untuk diverifikasi.",
                'tipe' => 'info',
                'url' => '/atasan/sks',
            ]);
        }

        return back()->with('success', "Mata kuliah {$beban->nama_mk} ({$beban->sks} SKS) berhasil ditambahkan dan menunggu verifikasi.");
    }

    public function destroy(Request $request, BebanMengajar $beban): RedirectResponse
    {
        $pegawai = $request->user()->pegawai;
        abort_unless($pegawai && $beban->pegawai_id === $pegawai->id, 403);

        if ($beban->status_verifikasi === 'disetujui') {
            return back()->with('error', 'Beban mengajar yang sudah disetujui tidak dapat dihapus.');
        }

        $beban->delete();

        return back()->with('success', 'Data beban mengajar berhasil dihapus.');
    }
}
