<x-layouts.guest title="Lupa Kata Sandi">
    <h2 class="text-lg font-bold text-[#1A1A1A] mb-1">Reset Kata Sandi</h2>
    <p class="text-xs text-gray-500 mb-5">Masukkan NIP/NIDN dan email institusi Unika Anda untuk verifikasi.</p>

    <form action="{{ route('password.forgot.post') }}" method="POST" class="space-y-4">
        @csrf
        <div>
            <label class="block text-xs font-semibold mb-1">NIP / NIDN</label>
            <input type="text" name="nip_nidn" value="{{ old('nip_nidn') }}" required class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm focus:border-[#FFD500] focus:outline-none">
            @error('nip_nidn') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="block text-xs font-semibold mb-1">Email Institusi</label>
            <input type="email" name="email" value="{{ old('email') }}" placeholder="nama@unika.ac.id" required class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm focus:border-[#FFD500] focus:outline-none">
            @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
        <button type="submit" class="w-full rounded-xl bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold py-2.5 text-sm">
            Verifikasi & Buat Kata Sandi Baru
        </button>
        <div class="text-center">
            <a href="{{ route('login') }}" class="text-xs text-gray-600 hover:text-[#1A1A1A] underline">Kembali ke Halaman Login</a>
        </div>
    </form>
</x-layouts.guest>
