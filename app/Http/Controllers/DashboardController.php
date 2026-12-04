<?php

namespace App\Http\Controllers;

use App\Models\BebanMengajar;
use App\Models\JenisCuti;
use App\Models\Kontrak;
use App\Models\Pegawai;
use App\Models\PengajuanCuti;
use App\Models\Penggajian;
use App\Models\Pengumuman;
use App\Models\Presensi;
use App\Models\UnitKerja;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user()->load('pegawai.unitKerja', 'pegawai.jabatans', 'pegawai.atasan');
        $pegawai = $user->pegawai;
        $role = $user->getRoleNames()->first() ?? 'pegawai';

        $pengumuman = Pengumuman::where('is_aktif', true)
            ->orderByDesc('tanggal_terbit')
            ->limit(4)
            ->get();

        // Data ringkas presensi & cuti pribadi (tersedia bagi semua user yang memiliki profil pegawai)
        $presensiHariIni = $pegawai
            ? Presensi::where('pegawai_id', $pegawai->id)->whereDate('tanggal', today())->first()
            : null;

        $rekapPribadi = $pegawai
            ? [
                'hadir' => Presensi::where('pegawai_id', $pegawai->id)->whereMonth('tanggal', now()->month)->whereYear('tanggal', now()->year)->whereIn('status', ['hadir', 'terlambat'])->count(),
                'terlambat' => Presensi::where('pegawai_id', $pegawai->id)->whereMonth('tanggal', now()->month)->whereYear('tanggal', now()->year)->where('status', 'terlambat')->count(),
                'izin' => Presensi::where('pegawai_id', $pegawai->id)->whereMonth('tanggal', now()->month)->whereYear('tanggal', now()->year)->where('status', 'izin')->count(),
                'sakit' => Presensi::where('pegawai_id', $pegawai->id)->whereMonth('tanggal', now()->month)->whereYear('tanggal', now()->year)->where('status', 'sakit')->count(),
            ]
            : ['hadir' => 0, 'terlambat' => 0, 'izin' => 0, 'sakit' => 0];

        $kuotaTahunan = JenisCuti::where('kode', 'CT')->value('kuota_tahunan') ?? 12;
        $cutiTerpakai = $pegawai
            ? (int) PengajuanCuti::where('pegawai_id', $pegawai->id)
                ->whereYear('tanggal_mulai', now()->year)
                ->where('status', 'disetujui')
                ->whereHas('jenisCuti', fn ($q) => $q->where('potong_kuota', true))
                ->sum('jumlah_hari')
            : 0;
        $sisaCuti = max(0, $kuotaTahunan - $cutiTerpakai);

        $dataRole = [];

        if ($role === 'admin_sdm') {
            $dataRole = [
                'total_pegawai' => Pegawai::where('is_aktif', true)->count(),
                'total_dosen' => Pegawai::where('is_aktif', true)->where('tipe_pegawai', 'dosen')->count(),
                'total_tendik' => Pegawai::where('is_aktif', true)->where('tipe_pegawai', 'tendik')->count(),
                'pegawai_baru' => Pegawai::where('tanggal_masuk', '>=', now()->subDays(90))->count(),
                'kontrak_30' => Kontrak::with('pegawai.unitKerja')->where('status', 'aktif')->whereBetween('tanggal_selesai', [today(), today()->addDays(30)])->get(),
                'kontrak_60' => Kontrak::with('pegawai.unitKerja')->where('status', 'aktif')->whereBetween('tanggal_selesai', [today()->addDays(31), today()->addDays(60)])->get(),
                'kontrak_90' => Kontrak::with('pegawai.unitKerja')->where('status', 'aktif')->whereBetween('tanggal_selesai', [today()->addDays(61), today()->addDays(90)])->get(),
                'per_unit' => UnitKerja::whereIn('tipe', ['biro', 'lembaga', 'upt', 'fakultas', 'rektorat'])
                    ->with('childrenRecursive')
                    ->get()
                    ->map(function (UnitKerja $u) {
                        return (object) [
                            'kode' => $u->kode,
                            'nama' => $u->nama,
                            'pegawai_count' => Pegawai::where('is_aktif', true)->whereIn('unit_kerja_id', $u->descendantIds())->count(),
                        ];
                    }),
            ];
        } elseif ($role === 'pimpinan') {
            $totalAktif = Pegawai::where('is_aktif', true)->count();
            $hadirBulanIni = Presensi::whereMonth('tanggal', now()->month)->whereYear('tanggal', now()->year)->whereIn('status', ['hadir', 'terlambat'])->count();
            $totalLogBulanIni = max(1, Presensi::whereMonth('tanggal', now()->month)->whereYear('tanggal', now()->year)->count());
            $payrollTerbaru = Penggajian::orderByDesc('tahun')->orderByDesc('bulan')->first();

            // Sebaran pegawai per Unit Induk (Rektorat/Biro/Lembaga/UPT/Fakultas)
            $unitUtama = UnitKerja::whereIn('tipe', ['rektorat', 'biro', 'lembaga', 'upt', 'fakultas'])
                ->with('childrenRecursive')
                ->get()
                ->map(function (UnitKerja $u) {
                    $ids = $u->descendantIds();
                    return [
                        'nama' => $u->kode,
                        'nama_lengkap' => $u->nama,
                        'jumlah' => Pegawai::where('is_aktif', true)->whereIn('unit_kerja_id', $ids)->count(),
                    ];
                })->filter(fn ($u) => $u['jumlah'] > 0)->values();

            // Tren kehadiran 6 bulan terakhir
            $trenKehadiran = collect(range(5, 0))->map(function ($m) {
                $dt = now()->subMonths($m);
                $total = Presensi::whereMonth('tanggal', $dt->month)->whereYear('tanggal', $dt->year)->count();
                $hadir = Presensi::whereMonth('tanggal', $dt->month)->whereYear('tanggal', $dt->year)->whereIn('status', ['hadir', 'terlambat'])->count();
                return [
                    'label' => $dt->translatedFormat('M Y'),
                    'persen' => $total > 0 ? round(($hadir / $total) * 100, 1) : 0,
                ];
            });

            // Tren anggaran gaji
            $trenGaji = Penggajian::orderBy('tahun')->orderBy('bulan')->limit(6)->get()->map(fn ($pg) => [
                'label' => $pg->periode_label,
                'anggaran' => (float) $pg->total_anggaran,
            ]);

            $dataRole = [
                'total_pegawai' => $totalAktif,
                'total_dosen' => Pegawai::where('is_aktif', true)->where('tipe_pegawai', 'dosen')->count(),
                'total_tendik' => Pegawai::where('is_aktif', true)->where('tipe_pegawai', 'tendik')->count(),
                'tingkat_kehadiran' => round(($hadirBulanIni / $totalLogBulanIni) * 100, 1),
                'anggaran_gaji_bulan_ini' => $payrollTerbaru?->total_anggaran ?? 0,
                'periode_anggaran' => $payrollTerbaru?->periode_label ?? '-',
                'chart_unit' => $unitUtama,
                'chart_kehadiran' => $trenKehadiran,
                'chart_gaji' => $trenGaji,
            ];
        } elseif ($role === 'atasan' && $pegawai) {
            $bawahanIds = Pegawai::where('atasan_id', $pegawai->id)->pluck('id');
            $dataRole = [
                'jumlah_bawahan' => $bawahanIds->count(),
                'cuti_menunggu' => PengajuanCuti::whereIn('pegawai_id', $bawahanIds)->where('status', 'menunggu')->count(),
                'sks_menunggu' => BebanMengajar::whereIn('pegawai_id', $bawahanIds)->where('status_verifikasi', 'menunggu')->count(),
                'bawahan' => Pegawai::with(['unitKerja', 'jabatans'])->where('atasan_id', $pegawai->id)->get(),
            ];
        } elseif ($role === 'admin_payroll') {
            $dataRole = [
                'periode_terakhir' => Penggajian::orderByDesc('tahun')->orderByDesc('bulan')->first(),
                'total_pegawai_aktif' => Pegawai::where('is_aktif', true)->count(),
            ];
        } elseif ($role === 'super_admin') {
            $dataRole = [
                'total_user' => DB::table('users')->count(),
                'user_aktif' => DB::table('users')->where('is_active', true)->count(),
                'user_blokir' => DB::table('users')->where('is_active', false)->count(),
                'log_hari_ini' => DB::table('audit_log')->whereDate('created_at', today())->count(),
            ];
        }

        return view('dashboard.index', compact(
            'user',
            'pegawai',
            'role',
            'pengumuman',
            'presensiHariIni',
            'rekapPribadi',
            'sisaCuti',
            'dataRole'
        ));
    }
}
