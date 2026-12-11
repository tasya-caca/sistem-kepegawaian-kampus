<?php

namespace App\Http\Controllers\Atasan;

use App\Http\Controllers\Controller;
use App\Models\MataKuliah;
use App\Models\UnitKerja;
use App\Services\AuditLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MataKuliahController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', MataKuliah::class);

        $pegawai = $request->user()->pegawai;
        $allowedUnitIds = $pegawai->managedAcademicUnitIds();
        $units = UnitKerja::whereIn('id', $allowedUnitIds)
            ->orderBy('urutan')
            ->orderBy('nama')
            ->get();

        $keyword = trim((string) $request->query('q', ''));
        $unitFilter = $request->query('unit_id', '');
        $statusFilter = $request->query('status', 'aktif');

        $query = MataKuliah::with('unitKerja')
            ->whereIn('unit_kerja_id', $allowedUnitIds);

        if ($keyword !== '') {
            $query->where(function ($q) use ($keyword) {
                $q->where('kode_mk', 'like', "%{$keyword}%")
                    ->orWhere('nama_mk', 'like', "%{$keyword}%");
            });
        }

        if ($unitFilter !== '' && in_array((int) $unitFilter, $allowedUnitIds, true)) {
            $query->where('unit_kerja_id', (int) $unitFilter);
        }

        if ($statusFilter === 'aktif') {
            $query->where('is_aktif', true);
        } elseif ($statusFilter === 'nonaktif') {
            $query->where('is_aktif', false);
        }

        $mataKuliahs = $query->orderBy('kode_mk')->paginate(15)->withQueryString();
        $isDekan = $pegawai->unitKerja?->tipe === 'fakultas';

        return view('atasan.mata_kuliah.index', compact(
            'mataKuliahs',
            'units',
            'keyword',
            'unitFilter',
            'statusFilter',
            'isDekan',
            'pegawai'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', MataKuliah::class);

        $pegawai = $request->user()->pegawai;
        $allowedUnitIds = $pegawai->managedAcademicUnitIds();

        $validated = $request->validate([
            'unit_kerja_id' => ['required', 'integer', Rule::in($allowedUnitIds)],
            'kode_mk' => ['required', 'string', 'max:30', Rule::unique('mata_kuliah', 'kode_mk')],
            'nama_mk' => ['required', 'string', 'max:150'],
            'sks' => ['required', 'integer', 'min:1', 'max:8'],
            'semester_rekomendasi' => ['required', Rule::in(['gasal', 'genap', 'fleksibel'])],
        ], [
            'unit_kerja_id.required' => 'Program studi / unit mata kuliah wajib dipilih.',
            'unit_kerja_id.in' => 'Anda hanya dapat menambahkan mata kuliah pada prodi/fakultas Anda sendiri.',
            'kode_mk.required' => 'Kode mata kuliah wajib diisi.',
            'kode_mk.unique' => 'Kode mata kuliah tersebut sudah terdaftar.',
            'nama_mk.required' => 'Nama mata kuliah wajib diisi.',
            'sks.required' => 'Jumlah SKS wajib diisi.',
            'sks.min' => 'Minimal 1 SKS.',
            'sks.max' => 'Maksimal 8 SKS.',
        ]);

        $mk = MataKuliah::create([
            'unit_kerja_id' => (int) $validated['unit_kerja_id'],
            'kode_mk' => strtoupper(trim($validated['kode_mk'])),
            'nama_mk' => trim($validated['nama_mk']),
            'sks' => (int) $validated['sks'],
            'semester_rekomendasi' => $validated['semester_rekomendasi'],
            'is_aktif' => true,
            'dibuat_oleh' => $request->user()->id,
        ]);

        AuditLoggerService::log('TAMBAH_MATA_KULIAH', MataKuliah::class, $mk->id, null, $mk->toArray());

        return back()->with('success', "Mata kuliah {$mk->kode_mk} — {$mk->nama_mk} ({$mk->sks} SKS) berhasil ditambahkan dan langsung aktif.");
    }

    public function update(Request $request, MataKuliah $mataKuliah): RedirectResponse
    {
        Gate::authorize('update', $mataKuliah);

        $pegawai = $request->user()->pegawai;
        $allowedUnitIds = $pegawai->managedAcademicUnitIds();

        $validated = $request->validate([
            'unit_kerja_id' => ['required', 'integer', Rule::in($allowedUnitIds)],
            'kode_mk' => ['required', 'string', 'max:30', Rule::unique('mata_kuliah', 'kode_mk')->ignore($mataKuliah->id)],
            'nama_mk' => ['required', 'string', 'max:150'],
            'sks' => ['required', 'integer', 'min:1', 'max:8'],
            'semester_rekomendasi' => ['required', Rule::in(['gasal', 'genap', 'fleksibel'])],
        ], [
            'unit_kerja_id.in' => 'Unit kerja berada di luar wewenang prodi/fakultas Anda.',
            'kode_mk.unique' => 'Kode mata kuliah sudah digunakan oleh mata kuliah lain.',
            'nama_mk.required' => 'Nama mata kuliah wajib diisi.',
            'sks.required' => 'Jumlah SKS wajib diisi.',
        ]);

        $old = $mataKuliah->toArray();
        $mataKuliah->update([
            'unit_kerja_id' => (int) $validated['unit_kerja_id'],
            'kode_mk' => strtoupper(trim($validated['kode_mk'])),
            'nama_mk' => trim($validated['nama_mk']),
            'sks' => (int) $validated['sks'],
            'semester_rekomendasi' => $validated['semester_rekomendasi'],
        ]);

        AuditLoggerService::log('UBAH_MATA_KULIAH', MataKuliah::class, $mataKuliah->id, $old, $mataKuliah->fresh()->toArray());

        return back()->with('success', "Kurikulum mata kuliah {$mataKuliah->kode_mk} berhasil diperbarui.");
    }

    public function toggleStatus(Request $request, MataKuliah $mataKuliah): RedirectResponse
    {
        Gate::authorize('update', $mataKuliah);

        $old = $mataKuliah->toArray();
        $mataKuliah->update([
            'is_aktif' => ! $mataKuliah->is_aktif,
        ]);

        $label = $mataKuliah->is_aktif ? 'diaktifkan kembali' : 'dinonaktifkan';
        AuditLoggerService::log('STATUS_MATA_KULIAH', MataKuliah::class, $mataKuliah->id, $old, $mataKuliah->fresh()->toArray());

        return back()->with('success', "Mata kuliah {$mataKuliah->kode_mk} berhasil {$label}.");
    }
}
