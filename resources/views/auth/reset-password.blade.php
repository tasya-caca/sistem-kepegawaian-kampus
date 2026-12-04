<x-layouts.guest title="Atur Ulang Kata Sandi">
    <h2 class="text-lg font-bold text-[#1A1A1A] mb-1">Buat Kata Sandi Baru</h2>
    <p class="text-xs text-gray-500 mb-5">Silakan masukkan kata sandi baru untuk akun <strong>{{ $email }}</strong>.</p>

    <form action="{{ route('password.reset.post') }}" method="POST" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="email" value="{{ $email }}">
        @error('email') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror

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
            Simpan Kata Sandi Baru
        </button>
    </form>
</x-layouts.guest>
