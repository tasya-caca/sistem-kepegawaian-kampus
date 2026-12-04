<x-layouts.app title="Profil Saya" :breadcrumbs="[['label' => 'Profil Saya']]">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <x-card title="Pembaruan Kontak & Foto Profil">
            <form action="{{ route('profil.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold mb-1">Nama Lengkap</label>
                    <input type="text" value="{{ $user->pegawai?->nama_bergelar ?? $user->name }}" disabled class="w-full rounded-xl border border-gray-200 bg-[#F5F6F8] px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Nomor HP</label>
                    <input type="text" name="no_hp" value="{{ old('no_hp', $user->pegawai?->no_hp) }}" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Alamat Domisili</label>
                    <textarea name="alamat" rows="3" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">{{ old('alamat', $user->pegawai?->alamat) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Unggah Foto Baru</label>
                    <input type="file" name="foto" accept="image/*" class="text-xs text-gray-600">
                </div>
                <button type="submit" class="rounded-xl bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold px-5 py-2 text-sm cursor-pointer">
                    Simpan Profil
                </button>
            </form>
        </x-card>

        <x-card title="Ubah Kata Sandi">
            <form action="{{ route('profil.password') }}" method="POST" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-semibold mb-1">Kata Sandi Saat Ini</label>
                    <input type="password" name="current_password" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    @error('current_password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Kata Sandi Baru</label>
                    <input type="password" name="password" required minlength="8" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Konfirmasi Kata Sandi Baru</label>
                    <input type="password" name="password_confirmation" required minlength="8" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <button type="submit" class="rounded-xl bg-[#1A1A1A] text-white font-bold px-5 py-2 text-sm cursor-pointer">
                    Ubah Kata Sandi
                </button>
            </form>
        </x-card>
    </div>
</x-layouts.app>
