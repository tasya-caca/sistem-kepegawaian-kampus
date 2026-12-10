<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\UpdateFotoProfilRequest;
use App\Models\User;
use App\Services\AuditLoggerService;
use App\Services\PegawaiFotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user()->load('pegawai.unitKerja', 'pegawai.jabatans', 'pegawai.atasan');

        return view('profile.show', compact('user'));
    }

    public function updateProfile(UpdateFotoProfilRequest $request, PegawaiFotoService $fotoService): RedirectResponse
    {
        $user = $request->user();
        $pegawai = $user->pegawai;
        $data = $request->validated();

        if ($pegawai) {
            Gate::authorize('updateFoto', $pegawai);

            $pegawai->update([
                'no_hp' => $data['no_hp'] ?? $pegawai->no_hp,
                'alamat' => $data['alamat'] ?? $pegawai->alamat,
            ]);

            if ($request->hasFile('foto')) {
                $fotoService->upload($request->file('foto'), $pegawai, $user->id);
            }
        }

        return back()->with('success', 'Profil Anda berhasil diperbarui.');
    }

    public function destroyFoto(Request $request, PegawaiFotoService $fotoService): RedirectResponse
    {
        $pegawai = $request->user()->pegawai;
        abort_if(! $pegawai, 403, 'Profil pegawai tidak ditemukan.');

        Gate::authorize('deleteFoto', $pegawai);

        if (! $fotoService->delete($pegawai, 'HAPUS_FOTO_PEGAWAI', $request->user()->id)) {
            return back()->with('warning', 'Tidak ada foto profil yang perlu dihapus.');
        }

        return back()->with('success', 'Foto profil berhasil dihapus dan dikembalikan ke avatar inisial.');
    }

    public function updatePassword(ChangePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->update([
            'password' => Hash::make($request->input('password')),
            'must_change_password' => false,
        ]);

        AuditLoggerService::log('GANTI_PASSWORD', User::class, $user->id);

        return back()->with('success', 'Kata sandi Anda berhasil diubah.');
    }
}
