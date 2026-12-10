<x-layouts.app title="Profil Saya" :breadcrumbs="[['label' => 'Profil Saya']]">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <x-card title="Pembaruan Kontak & Foto Profil"
                x-data="{
                    previewUrl: null,
                    handleFile(e) {
                        const file = e.target.files[0];
                        this.previewUrl = file ? URL.createObjectURL(file) : null;
                    }
                }">
            <div class="flex items-center gap-4 pb-4 mb-4 border-b border-gray-100">
                <template x-if="previewUrl">
                    <img :src="previewUrl" alt="Pratinjau foto baru"
                         class="w-20 h-20 rounded-full object-cover ring-2 ring-[#FFD500] shrink-0">
                </template>
                <div x-show="!previewUrl">
                    <x-avatar :pegawai="$user->pegawai" :name="$user->name" size="xl" :border="true" />
                </div>
                <div class="space-y-1.5">
                    <div class="text-sm font-bold text-[#1A1A1A]">{{ $user->pegawai?->nama_bergelar ?? $user->name }}</div>
                    <div class="text-xs text-gray-500">Format JPG/PNG/WEBP, maks. 2 MB (otomatis dipotong persegi 400&times;400 px).</div>
                    @if($user->pegawai?->foto_path)
                        <form action="{{ route('profil.foto.destroy') }}" method="POST" onsubmit="return confirm('Hapus foto profil Anda dan kembali ke avatar inisial?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="px-3 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold cursor-pointer">
                                Hapus Foto Profil
                            </button>
                        </form>
                    @endif
                </div>
            </div>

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
                    @error('no_hp') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Alamat Domisili</label>
                    <textarea name="alamat" rows="3" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">{{ old('alamat', $user->pegawai?->alamat) }}</textarea>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Unggah / Ganti Foto Profil</label>
                    <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" @change="handleFile($event)" class="text-xs text-gray-600">
                    @error('foto') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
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
