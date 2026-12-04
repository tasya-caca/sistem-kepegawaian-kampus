<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangePasswordRequest;
use App\Models\User;
use App\Services\AuditLoggerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user()->load('pegawai.unitKerja', 'pegawai.jabatans', 'pegawai.atasan');

        return view('profile.show', compact('user'));
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $pegawai = $user->pegawai;

        $validated = $request->validate([
            'no_hp' => ['nullable', 'string', 'max:30'],
            'alamat' => ['nullable', 'string'],
            'foto' => ['nullable', 'image', 'max:2048'],
        ]);

        if ($pegawai) {
            if ($request->hasFile('foto')) {
                $path = $request->file('foto')->store('foto-pegawai', 'public');
                $validated['foto_path'] = $path;
            }
            unset($validated['foto']);
            $pegawai->update($validated);
        }

        return back()->with('success', 'Profil Anda berhasil diperbarui.');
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
