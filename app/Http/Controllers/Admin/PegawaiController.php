<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePegawaiRequest;
use App\Http\Requests\UpdatePegawaiRequest;
use App\Models\Jabatan;
use App\Models\Pegawai;
use App\Models\RiwayatJabatan;
use App\Models\UnitKerja;
use App\Models\User;
use App\Services\AuditLoggerService;
use App\Services\PegawaiFotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class PegawaiController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $unitId = $request->query('unit_id');
        $tipe = $request->query('tipe');
        $status = $request->query('status');

        $query = Pegawai::with(['unitKerja', 'jabatans', 'atasan', 'user']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nip', 'like', "%{$search}%")
                    ->orWhere('nidn', 'like', "%{$search}%")
                    ->orWhere('nama_lengkap', 'like', "%{$search}%");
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

        if (in_array($status, ['tetap', 'tidak_tetap', 'kontrak'])) {
            $query->where('status_kepegawaian', $status);
        }

        $pegawais = $query->orderBy('nama_lengkap')->paginate(15)->withQueryString();
        $units = UnitKerja::orderBy('urutan')->orderBy('nama')->get();

        return view('admin.pegawai.index', compact('pegawais', 'units', 'search', 'unitId', 'tipe', 'status'));
    }

    public function create(): View
    {
        $units = UnitKerja::orderBy('urutan')->orderBy('nama')->get();
        $jabatans = Jabatan::orderBy('level')->orderBy('nama')->get();
        $atasans = Pegawai::where('is_aktif', true)->orderBy('nama_lengkap')->get();
        $roles = Role::orderBy('name')->get();

        return view('admin.pegawai.create', compact('units', 'jabatans', 'atasans', 'roles'));
    }

    public function store(StorePegawaiRequest $request, PegawaiFotoService $fotoService): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($request, $data, $fotoService) {
            $userId = null;
            if ($request->boolean('buat_akun', true)) {
                $user = User::create([
                    'nip_nidn' => $data['nip'],
                    'name' => $data['nama_lengkap'],
                    'email' => $data['email_institusi'],
                    'password' => Hash::make('Password123!'),
                    'must_change_password' => true,
                    'is_active' => true,
                ]);
                $user->assignRole($data['role_akun'] ?? 'pegawai');
                $userId = $user->id;
            }

            $pegawai = Pegawai::create([
                'user_id' => $userId,
                'nip' => $data['nip'],
                'nidn' => $data['nidn'] ?? null,
                'nama_lengkap' => $data['nama_lengkap'],
                'gelar_depan' => $data['gelar_depan'] ?? null,
                'gelar_belakang' => $data['gelar_belakang'] ?? null,
                'jenis_kelamin' => $data['jenis_kelamin'],
                'tempat_lahir' => $data['tempat_lahir'] ?? null,
                'tanggal_lahir' => $data['tanggal_lahir'] ?? null,
                'alamat' => $data['alamat'] ?? null,
                'no_hp' => $data['no_hp'] ?? null,
                'email_institusi' => $data['email_institusi'],
                'foto_path' => null,
                'tipe_pegawai' => $data['tipe_pegawai'],
                'status_kepegawaian' => $data['status_kepegawaian'],
                'unit_kerja_id' => $data['unit_kerja_id'],
                'atasan_id' => $data['atasan_id'] ?? null,
                'golongan' => $data['golongan'] ?? null,
                'pangkat' => $data['pangkat'] ?? null,
                'no_rekening' => $data['no_rekening'] ?? null,
                'nama_bank' => $data['nama_bank'] ?? null,
                'tanggal_masuk' => $data['tanggal_masuk'],
                'is_aktif' => true,
            ]);

            $syncData = [];
            $unit = UnitKerja::find($data['unit_kerja_id']);
            foreach ($data['jabatan_ids'] as $jabId) {
                $isUtama = (int) $jabId === (int) $data['jabatan_utama_id'];
                $syncData[$jabId] = [
                    'unit_kerja_id' => $data['unit_kerja_id'],
                    'is_utama' => $isUtama,
                    'tanggal_mulai' => $data['tanggal_masuk'],
                ];

                $jab = Jabatan::find($jabId);
                RiwayatJabatan::create([
                    'pegawai_id' => $pegawai->id,
                    'jabatan_id' => $jabId,
                    'unit_kerja_id' => $data['unit_kerja_id'],
                    'jenis_perubahan' => $isUtama ? 'pengangkatan' : 'rangkap',
                    'jabatan_nama' => $jab?->nama ?? '-',
                    'unit_nama' => $unit?->nama ?? '-',
                    'tanggal_efektif' => $data['tanggal_masuk'],
                    'keterangan' => 'Pengangkatan awal pegawai baru',
                ]);
            }
            $pegawai->jabatans()->sync($syncData);

            if ($request->hasFile('foto')) {
                $fotoService->upload($request->file('foto'), $pegawai, $request->user()->id);
            }

            AuditLoggerService::log('TAMBAH_PEGAWAI', Pegawai::class, $pegawai->id, null, $pegawai->toArray());
        });

        return redirect()->route('admin.pegawai.index')
            ->with('success', 'Data pegawai baru berhasil ditambahkan.');
    }

    public function edit(Pegawai $pegawai): View
    {
        $pegawai->load(['jabatans', 'user', 'kontrak', 'riwayatJabatan']);
        $units = UnitKerja::orderBy('urutan')->orderBy('nama')->get();
        $jabatans = Jabatan::orderBy('level')->orderBy('nama')->get();
        $atasans = Pegawai::where('id', '!=', $pegawai->id)->where('is_aktif', true)->orderBy('nama_lengkap')->get();

        return view('admin.pegawai.edit', compact('pegawai', 'units', 'jabatans', 'atasans'));
    }

    public function update(UpdatePegawaiRequest $request, Pegawai $pegawai, PegawaiFotoService $fotoService): RedirectResponse
    {
        Gate::authorize('updateFoto', $pegawai);

        $data = $request->validated();
        $oldSnapshot = $pegawai->load('jabatans')->toArray();

        DB::transaction(function () use ($request, $data, $pegawai, $oldSnapshot, $fotoService): void {
            $isAktif = $request->has('is_aktif') ? $request->boolean('is_aktif') : $pegawai->is_aktif;

            $updatePayload = [
                'nip' => $data['nip'],
                'nidn' => array_key_exists('nidn', $data) ? $data['nidn'] : $pegawai->nidn,
                'nama_lengkap' => $data['nama_lengkap'],
                'gelar_depan' => array_key_exists('gelar_depan', $data) ? $data['gelar_depan'] : $pegawai->gelar_depan,
                'gelar_belakang' => array_key_exists('gelar_belakang', $data) ? $data['gelar_belakang'] : $pegawai->gelar_belakang,
                'jenis_kelamin' => $data['jenis_kelamin'],
                'tempat_lahir' => array_key_exists('tempat_lahir', $data) ? $data['tempat_lahir'] : $pegawai->tempat_lahir,
                'tanggal_lahir' => array_key_exists('tanggal_lahir', $data) ? $data['tanggal_lahir'] : $pegawai->tanggal_lahir,
                'alamat' => array_key_exists('alamat', $data) ? $data['alamat'] : $pegawai->alamat,
                'no_hp' => array_key_exists('no_hp', $data) ? $data['no_hp'] : $pegawai->no_hp,
                'email_institusi' => $data['email_institusi'],
                'tipe_pegawai' => $data['tipe_pegawai'],
                'status_kepegawaian' => $data['status_kepegawaian'],
                'unit_kerja_id' => $data['unit_kerja_id'],
                'atasan_id' => array_key_exists('atasan_id', $data) ? $data['atasan_id'] : $pegawai->atasan_id,
                'golongan' => array_key_exists('golongan', $data) ? $data['golongan'] : $pegawai->golongan,
                'pangkat' => array_key_exists('pangkat', $data) ? $data['pangkat'] : $pegawai->pangkat,
                'no_rekening' => array_key_exists('no_rekening', $data) ? $data['no_rekening'] : $pegawai->no_rekening,
                'nama_bank' => array_key_exists('nama_bank', $data) ? $data['nama_bank'] : $pegawai->nama_bank,
                'tanggal_masuk' => $data['tanggal_masuk'],
                'is_aktif' => $isAktif,
            ];

            $oldUnitId = $pegawai->unit_kerja_id;
            $existingPivots = $pegawai->jabatans->keyBy('id');
            $oldUtamaJabId = $pegawai->jabatans->firstWhere('pivot.is_utama', true)?->id;

            $pegawai->update($updatePayload);

            if ($request->hasFile('foto')) {
                $fotoService->upload($request->file('foto'), $pegawai, $request->user()->id);
            }

            if ($pegawai->user) {
                $pegawai->user->update([
                    'nip_nidn' => $data['nip'],
                    'name' => $data['nama_lengkap'],
                    'email' => $data['email_institusi'],
                    'is_active' => $isAktif,
                ]);
            }

            $oldJabIds = collect($oldSnapshot['jabatans'])->pluck('id')->sort()->values()->all();
            $newJabIds = collect($data['jabatan_ids'])->map(fn ($id) => (int) $id)->sort()->values()->all();
            $unitBerubah = (int) $oldUnitId !== (int) $data['unit_kerja_id'];

            $syncData = [];
            foreach ($data['jabatan_ids'] as $jabId) {
                $existingPivot = $existingPivots->get((int) $jabId)?->pivot;
                $keepPivotMeta = $existingPivot && ! $unitBerubah;

                $syncData[$jabId] = [
                    'unit_kerja_id' => $data['unit_kerja_id'],
                    'is_utama' => (int) $jabId === (int) $data['jabatan_utama_id'],
                    'tanggal_mulai' => $keepPivotMeta
                        ? ($existingPivot->tanggal_mulai ?? now()->format('Y-m-d'))
                        : now()->format('Y-m-d'),
                    'tanggal_selesai' => $keepPivotMeta ? $existingPivot->tanggal_selesai : null,
                    'nomor_sk' => $keepPivotMeta ? $existingPivot->nomor_sk : null,
                ];
            }
            $pegawai->jabatans()->sync($syncData);

            // Catat riwayat mutasi/promosi jika unit, daftar jabatan, atau jabatan utama berubah
            if ($unitBerubah || $oldJabIds !== $newJabIds || (int) $oldUtamaJabId !== (int) $data['jabatan_utama_id']) {
                $unit = UnitKerja::find($data['unit_kerja_id']);
                $jabUtama = Jabatan::find($data['jabatan_utama_id']);
                RiwayatJabatan::create([
                    'pegawai_id' => $pegawai->id,
                    'jabatan_id' => $data['jabatan_utama_id'],
                    'unit_kerja_id' => $data['unit_kerja_id'],
                    'jenis_perubahan' => $unitBerubah ? 'mutasi' : 'promosi',
                    'jabatan_nama' => $jabUtama?->nama ?? '-',
                    'unit_nama' => $unit?->nama ?? '-',
                    'tanggal_efektif' => now()->format('Y-m-d'),
                    'keterangan' => 'Pembaruan data unit kerja atau jabatan oleh Admin SDM',
                ]);
            }

            AuditLoggerService::log('UBAH_PEGAWAI', Pegawai::class, $pegawai->id, $oldSnapshot, $pegawai->fresh('jabatans')->toArray());
        });

        return redirect()->route('admin.pegawai.index')
            ->with('success', 'Data pegawai berhasil diperbarui.');
    }

    public function destroy(Pegawai $pegawai): RedirectResponse
    {
        $old = $pegawai->toArray();
        $pegawai->update(['is_aktif' => false]);
        if ($pegawai->user) {
            $pegawai->user->update(['is_active' => false]);
        }

        AuditLoggerService::log('NONAKTIF_PEGAWAI', Pegawai::class, $pegawai->id, $old, ['is_aktif' => false]);

        return redirect()->route('admin.pegawai.index')
            ->with('success', 'Pegawai telah dinonaktifkan (diarsipkan).');
    }

    public function destroyFoto(Request $request, Pegawai $pegawai, PegawaiFotoService $fotoService): RedirectResponse
    {
        Gate::authorize('deleteFoto', $pegawai);

        if (! $fotoService->delete($pegawai, 'HAPUS_FOTO_PEGAWAI', $request->user()->id)) {
            return back()->with('warning', 'Pegawai tersebut belum memiliki foto yang diunggah.');
        }

        return back()->with('success', "Foto profil {$pegawai->nama_lengkap} berhasil dihapus.");
    }
}
