<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLoggerService;
use App\Services\PegawaiFotoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserAccountController extends Controller
{
    public const PRIVILEGED_ROLES = ['super_admin', 'admin_payroll', 'pimpinan'];

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $roleFilter = $request->query('role');

        $query = User::with(['roles', 'pegawai.unitKerja']);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nip_nidn', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (! empty($roleFilter)) {
            $query->role($roleFilter);
        }

        $users = $query->orderBy('name')->paginate(15)->withQueryString();
        $roles = Role::orderBy('name')->get();
        $assignableRoles = $request->user()->hasRole('super_admin')
            ? $roles
            : $roles->reject(fn ($r) => in_array($r->name, self::PRIVILEGED_ROLES, true))->values();

        return view('admin.users.index', compact('users', 'roles', 'assignableRoles', 'search', 'roleFilter'));
    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        abort_if($user->id === $actor->id, 403, 'Anda tidak dapat mengubah role akun Anda sendiri.');

        $request->validate(['role' => ['required', 'exists:roles,name']]);
        $targetRole = (string) $request->input('role');

        if (! $actor->hasRole('super_admin')) {
            abort_if(
                in_array($targetRole, self::PRIVILEGED_ROLES, true),
                403,
                'Admin SDM tidak diperbolehkan menetapkan role Super Admin, Admin Payroll, atau Pimpinan.'
            );
            abort_if(
                $user->hasAnyRole(array_merge(self::PRIVILEGED_ROLES, ['admin_sdm'])),
                403,
                'Admin SDM tidak diperbolehkan mengubah role akun dengan hak akses setara atau lebih tinggi.'
            );
        }

        $oldRole = $user->getRoleNames()->first();
        $user->syncRoles([$targetRole]);

        AuditLoggerService::log('UBAH_ROLE_AKUN', User::class, $user->id, ['role' => $oldRole], ['role' => $targetRole]);

        return back()->with('success', "Role akun {$user->name} berhasil diubah menjadi {$targetRole}.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        abort_if($user->id === $actor->id, 403, 'Anda tidak dapat memblokir akun Anda sendiri.');

        if (! $actor->hasRole('super_admin')) {
            abort_if(
                $user->hasAnyRole(self::PRIVILEGED_ROLES),
                403,
                'Admin SDM tidak diperbolehkan memblokir atau mengaktifkan akun Super Admin, Admin Payroll, atau Pimpinan.'
            );
        }

        $old = ['is_active' => $user->is_active];
        $user->update(['is_active' => ! $user->is_active]);

        AuditLoggerService::log(
            $user->is_active ? 'AKTIFKAN_AKUN' : 'BLOKIR_AKUN',
            User::class,
            $user->id,
            $old,
            ['is_active' => $user->is_active]
        );

        $statusText = $user->is_active ? 'diaktifkan kembali' : 'diblokir';

        return back()->with('success', "Akun {$user->name} berhasil {$statusText}.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        if (! $actor->hasRole('super_admin')) {
            abort_if(
                $user->hasAnyRole(self::PRIVILEGED_ROLES),
                403,
                'Admin SDM tidak diperbolehkan mereset kata sandi akun Super Admin, Admin Payroll, atau Pimpinan.'
            );
        }

        $user->update([
            'password' => Hash::make('Password123!'),
            'must_change_password' => true,
        ]);

        AuditLoggerService::log('RESET_PASSWORD_ADMIN', User::class, $user->id, null, ['must_change_password' => true]);

        return back()->with('success', "Kata sandi akun {$user->name} direset ke 'Password123!' (wajib ganti saat login berikutnya).");
    }

    public function resetFoto(Request $request, User $user, PegawaiFotoService $fotoService): RedirectResponse
    {
        abort_if(! $user->pegawai, 404, 'Profil pegawai untuk akun ini tidak ditemukan.');
        Gate::authorize('deleteFoto', $user->pegawai);

        if (! $fotoService->delete($user->pegawai, 'RESET_FOTO_ADMIN', $request->user()->id)) {
            return back()->with('warning', "Akun {$user->name} saat ini sudah menggunakan avatar inisial default.");
        }

        return back()->with('success', "Foto profil {$user->name} berhasil direset ke avatar inisial default.");
    }
}
