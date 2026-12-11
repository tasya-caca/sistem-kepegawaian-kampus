<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\UnitKerja;
use App\Support\AvatarHelper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class GlobalSearchController extends Controller
{
    public function autocomplete(Request $request): JsonResponse
    {
        $query = $this->buildFilteredQuery($request);

        $results = $query->orderBy('nama_lengkap')
            ->limit(10)
            ->get()
            ->map(function (Pegawai $p) {
                $colors = AvatarHelper::colors($p);
                $canViewFull = Gate::allows('viewFull', $p);

                return [
                    'id' => $p->id,
                    'nip' => $canViewFull ? $p->nip : null,
                    'nama' => $p->nama_bergelar,
                    'tipe' => strtoupper($p->tipe_pegawai),
                    'unit' => $p->unitKerja?->nama ?? '-',
                    'jabatan' => $p->ringkasan_jabatan,
                    'foto_url' => AvatarHelper::photoUrl($p),
                    'initials' => AvatarHelper::initials($p->nama_lengkap),
                    'avatar_bg' => $colors['bg'],
                    'avatar_text' => $colors['text'],
                    'can_view_full' => $canViewFull,
                    'url' => $canViewFull ? route('pegawai.kartu', $p->id) : route('pegawai.publik', $p->id),
                ];
            });

        return response()->json(['data' => $results]);
    }

    public function index(Request $request): View
    {
        $keyword = trim((string) $request->query('q', ''));
        $unitId = $request->query('unit_id');
        $tipe = $request->query('tipe');

        $pegawais = $this->buildFilteredQuery($request)
            ->with('atasan')
            ->orderBy('nama_lengkap')
            ->paginate(15)
            ->withQueryString();

        $units = UnitKerja::orderBy('urutan')->orderBy('nama')->get();

        return view('search.index', compact('pegawais', 'units', 'keyword', 'unitId', 'tipe'));
    }

    /**
     * Direktori pegawai hanya untuk Admin SDM, Admin Payroll, Pimpinan, dan Atasan (khusus bawahannya).
     */
    protected function buildFilteredQuery(Request $request): Builder
    {
        $user = $request->user();
        abort_unless(
            $user && $user->hasAnyRole(['admin_sdm', 'admin_payroll', 'pimpinan', 'atasan']),
            403,
            'Anda tidak memiliki hak akses untuk mencari data pegawai lain.'
        );

        $keyword = trim((string) $request->query('q', ''));
        $unitId = $request->query('unit_id');
        $tipe = $request->query('tipe');

        $query = Pegawai::with(['unitKerja', 'jabatans'])
            ->where('is_aktif', true);

        // Atasan hanya boleh mencari bawahan langsungnya sendiri
        if ($user->hasRole('atasan') && ! $user->hasAnyRole(['admin_sdm', 'admin_payroll', 'pimpinan'])) {
            $atasanPegawai = $user->pegawai;
            if ($atasanPegawai) {
                $query->where('atasan_id', $atasanPegawai->id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('nama_lengkap', 'like', "%{$keyword}%")
                    ->orWhere('nip', 'like', "%{$keyword}%")
                    ->orWhere('nidn', 'like', "%{$keyword}%")
                    ->orWhereHas('unitKerja', fn ($u) => $u->where('nama', 'like', "%{$keyword}%")->orWhere('kode', 'like', "%{$keyword}%"))
                    ->orWhereHas('jabatans', fn ($j) => $j->where('nama', 'like', "%{$keyword}%"));
            });
        }

        if (! empty($unitId)) {
            $unit = UnitKerja::with('childrenRecursive')->find($unitId);
            if ($unit) {
                $query->whereIn('unit_kerja_id', $unit->descendantIds());
            }
        }

        if (in_array($tipe, ['dosen', 'tendik'])) {
            $query->where('tipe_pegawai', $tipe);
        }

        return $query;
    }
}
