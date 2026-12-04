<x-layouts.guest title="Wajib Ganti Kata Sandi">
    <h2 class="text-lg font-bold text-[#1A1A1A] mb-1">Ganti Kata Sandi Login Pertama</h2>
    <p class="text-xs text-gray-500 mb-5">Untuk keamanan akun Anda, silakan buat kata sandi baru minimal 8 karakter.</p>

    <form action="{{ route('password.first.update') }}" method="POST" class="space-y-4">
        @csrf
        <div>
            <label class="block text-xs font-semibold mb-1">Kata Sandi Saat Ini</label>
            <input type="password" name="current_password" required class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm focus:border-[#FFD500] focus:outline-none">
            @error('current_password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="block text-xs font-semibold mb-1">Kata Sandi Baru</label>
            <input type="password" name="password" required minlength="8" class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm focus:border-[#FFD500] focus:outline-none">
            @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="block text-xs font-semibold mb-1">Konfirmasi Kata Sandi Baru</label>
            <input type="password" name="password_confirmation" required minlength="8" class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm focus:border-[#FFD500] focus:outline-none">
        </div>
        <button type="submit" class="w-full rounded-xl bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold py-2.5 text-sm">
            Simpan Kata Sandi & Lanjutkan
        </button>
    </form>
</x-layouts.guest>
