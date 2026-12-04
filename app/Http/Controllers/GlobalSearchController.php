<?php

namespace App\Http\Controllers;

use App\Models\Pegawai;
use App\Models\UnitKerja;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class GlobalSearchController extends Controller
{
    public function autocomplete(Request $request): JsonResponse
    {
        $keyword = trim((string) $request->query('q', ''));
        $unitId = $request->query('unit_id');
        $tipe = $request->query('tipe');

        $query = Pegawai::with(['unitKerja', 'jabatans'])
            ->where('is_aktif', true);

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('nip', 'like', "%{$keyword}%")
                    ->orWhere('nidn', 'like', "%{$keyword}%")
                    ->orWhere('nama_lengkap', 'like', "%{$keyword}%")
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

        $results = $query->orderBy('nama_lengkap')
            ->limit(10)
            ->get()
            ->map(function (Pegawai $p) {
                return [
                    'id' => $p->id,
                    'nip' => $p->nip,
                    'nidn' => $p->nidn,
                    'nama' => $p->nama_bergelar,
                    'tipe' => strtoupper($p->tipe_pegawai),
                    'unit' => $p->unitKerja?->nama ?? '-',
                    'jabatan' => $p->ringkasan_jabatan,
                    'url' => route('pegawai.kartu', $p->id),
                ];
            });

        return response()->json(['data' => $results]);
    }

    public function index(Request $request): View
    {
        $keyword = trim((string) $request->query('q', ''));
        $unitId = $request->query('unit_id');
        $tipe = $request->query('tipe');

        $query = Pegawai::with(['unitKerja', 'jabatans', 'atasan'])
            ->where('is_aktif', true);

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('nip', 'like', "%{$keyword}%")
                    ->orWhere('nidn', 'like', "%{$keyword}%")
                    ->orWhere('nama_lengkap', 'like', "%{$keyword}%")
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

        $pegawais = $query->orderBy('nama_lengkap')->paginate(15)->withQueryString();
        $units = UnitKerja::orderBy('urutan')->orderBy('nama')->get();

        return view('search.index', compact('pegawais', 'units', 'keyword', 'unitId', 'tipe'));
    }
}
