<x-layouts.app title="Kelola User & Hak Akses" :breadcrumbs="[['label' => 'Sistem'], ['label' => 'Kelola User & Role']]">
    <div class="mb-5">
        <h1 class="text-xl font-bold text-[#1F082E]">Kelola User & Hak Akses (RBAC)</h1>
        <p class="text-xs text-gray-500 mt-1">Atur role pengguna, blokir/aktifkan akun, atau reset kata sandi (wajib ganti saat login pertama).</p>
    </div>

    <x-card class="mb-5">
        <form method="GET" class="flex flex-col sm:flex-row gap-3">
            <input type="text" name="q" value="{{ $search }}" placeholder="Cari NIP/NIDN, Nama, atau Email..."
                   class="flex-1 rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:border-[#43125F] focus:outline-none">
            <select name="role" class="rounded-xl border border-gray-300 px-3 py-2 text-sm">
                <option value="">Semua Role</option>
                @foreach($roles as $r)
                    <option value="{{ $r->name }}" @selected($roleFilter === $r->name)>{{ $r->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-xl bg-[#43125F] hover:bg-[#340D4B] text-white font-bold px-5 py-2 text-sm cursor-pointer">Saring</button>
        </form>
    </x-card>

    <x-card title="Daftar Akun ({{ $users->total() }})">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left border-collapse">
                <thead>
                    <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 bg-[#FAF7FC]">
                        <th class="py-3 px-4">Pengguna</th>
                        <th class="py-3 px-4">Unit Kerja</th>
                        <th class="py-3 px-4">Role Aktif</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($users as $u)
                        <tr class="hover:bg-gray-50">
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-3">
                                    <x-avatar :pegawai="$u->pegawai" :name="$u->name" size="sm" />
                                    <div>
                                        <div class="font-semibold text-[#1F082E]">{{ $u->name }}</div>
                                        <div class="font-mono text-xs text-gray-500">{{ $u->nip_nidn }} &middot; {{ $u->email }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-xs text-gray-600">{{ $u->pegawai?->unitKerja?->nama ?? '-' }}</td>
                            <td class="py-3 px-4">
                                @php
                                    $isActorSuperAdmin = auth()->user()->hasRole('super_admin');
                                    $isTargetPrivileged = $u->hasAnyRole(\App\Http\Controllers\Admin\UserAccountController::PRIVILEGED_ROLES);
                                    $isTargetAdminSdm = $u->hasRole('admin_sdm');
                                    $canManageRole = $u->id !== auth()->id() && ($isActorSuperAdmin || (! $isTargetPrivileged && ! $isTargetAdminSdm));
                                    $canManageSecurity = $u->id !== auth()->id() && ($isActorSuperAdmin || ! $isTargetPrivileged);
                                @endphp
                                @if($canManageRole)
                                    <form action="{{ route('admin.users.role', $u->id) }}" method="POST" class="flex items-center gap-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <select name="role" class="rounded-lg border border-gray-300 px-2 py-1 text-xs">
                                            @foreach($assignableRoles as $r)
                                                <option value="{{ $r->name }}" @selected($u->hasRole($r->name))>{{ $r->name }}</option>
                                            @endforeach
                                        </select>
                                        <button type="submit" class="px-2 py-1 rounded-lg bg-gray-100 hover:bg-[#43125F] hover:text-white text-xs font-semibold cursor-pointer">Simpan</button>
                                    </form>
                                @else
                                    <x-badge type="unika">{{ $u->getRoleNames()->first() ?? 'pegawai' }}</x-badge>
                                @endif
                            </td>
                            <td class="py-3 px-4">
                                <x-badge :type="$u->is_active ? 'aktif' : 'nonaktif'">{{ $u->is_active ? 'Aktif' : 'Diblokir' }}</x-badge>
                                @if($u->must_change_password)
                                    <x-badge type="warning">Wajib Ganti Sandi</x-badge>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
                                @if($isActorSuperAdmin && $u->pegawai?->foto_path)
                                    <form action="{{ route('admin.users.reset-foto', $u->id) }}" method="POST" class="inline" onsubmit="return confirm('Reset foto profil {{ $u->name }} kembali ke avatar inisial?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-xs font-semibold text-slate-700 cursor-pointer">Reset Foto</button>
                                    </form>
                                @endif
                                @if($canManageSecurity || $u->id === auth()->id())
                                    @if($isActorSuperAdmin || ! $isTargetPrivileged)
                                        <form action="{{ route('admin.users.reset-password', $u->id) }}" method="POST" class="inline" onsubmit="return confirm('Reset kata sandi {{ $u->name }} ke Password123!?')">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-xs font-semibold text-amber-800 cursor-pointer">Reset Sandi</button>
                                        </form>
                                    @endif
                                @endif
                                @if($canManageSecurity)
                                    <form action="{{ route('admin.users.toggle-active', $u->id) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="px-2.5 py-1 rounded-lg {{ $u->is_active ? 'bg-rose-50 text-rose-700 hover:bg-rose-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }} text-xs font-semibold cursor-pointer">
                                            {{ $u->is_active ? 'Blokir' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $users->links() }}</div>
    </x-card>
</x-layouts.app>
