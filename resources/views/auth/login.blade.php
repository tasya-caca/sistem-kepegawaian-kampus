<x-layouts.guest title="Masuk Sistem">
    <h2 class="text-lg font-bold text-[#1F082E] mb-1">Portal Login Terpadu</h2>
    <p class="text-xs text-gray-500 mb-5">Masuk menggunakan NIP atau NIDN dan kata sandi Anda.</p>

    <form id="login-form" action="{{ route('login.post') }}" method="POST" class="space-y-4" x-data="{ loading: false }" @submit="loading = true">
        @csrf

        <div>
            <label for="nip_nidn" class="block text-xs font-semibold text-[#1F082E] mb-1">NIP / NIDN</label>
            <input type="text" id="nip_nidn" name="nip_nidn" value="{{ old('nip_nidn') }}"
                   placeholder="Contoh: 199208152020122001" required autofocus
                   class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm focus:border-[#43125F] focus:outline-none">
            @error('nip_nidn')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <div class="flex items-center justify-between mb-1">
                <label for="password" class="block text-xs font-semibold text-[#1F082E]">Kata Sandi</label>
                <a href="{{ route('password.forgot') }}" class="text-xs text-gray-600 hover:text-[#1F082E] underline">Lupa kata sandi?</a>
            </div>
            <input type="password" id="password" name="password" placeholder="Masukkan kata sandi" required
                   class="w-full rounded-xl border border-gray-300 px-3.5 py-2.5 text-sm focus:border-[#43125F] focus:outline-none">
            @error('password')
                <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <label class="flex items-center gap-2 text-xs text-gray-600">
            <input type="checkbox" name="remember" class="rounded border-gray-300">
            <span>Ingat sesi saya</span>
        </label>

        <button type="submit" :disabled="loading"
                class="w-full rounded-xl bg-[#43125F] hover:bg-[#340D4B] text-white font-bold py-2.5 text-sm transition cursor-pointer disabled:opacity-60">
            <span x-show="!loading">Masuk ke SIMPEG</span>
            <span x-show="loading" x-cloak>Memverifikasi...</span>
        </button>
    </form>

    <!-- Akun Contoh Pengujian (Klik 1x untuk Isi Otomatis & Langsung Masuk) -->
    <div class="mt-6 pt-5 border-t border-gray-100" x-data="{ showDemo: true }">
        <button type="button" @click="showDemo = !showDemo"
                class="w-full flex items-center justify-between text-xs font-semibold text-[#43125F] hover:text-[#1F082E] cursor-pointer">
            <span>Akun Demo Login Cepat (Klik 1x Langsung Masuk)</span>
            <span x-text="showDemo ? 'Tutup ▲' : 'Buka ▼'"></span>
        </button>
        <div x-show="showDemo" x-cloak class="mt-3 space-y-1.5 text-xs">
            @php
                $demos = [
                    ['Super Admin (BMSI)', '198801012015011001'],
                    ['Admin SDM (LPSDM)', '198902142016032001'],
                    ['Admin Payroll (BAK)', '199003202017042001'],
                    ['Pimpinan (Rektor)', '197206152000031001'],
                    ['Dekan FIKOM (Multi-Prodi)', '197808182005011001'],
                    ['Kaprodi SI / SIEGA (FIKOM)', '198405102012081001'],
                    ['Kaprodi TI (FIKOM)', '198307142010081029'],
                    ['Dekan Psikologi (1 Prodi)', '197805042003022043'],
                    ['Kaprodi S1 Psikologi', '198611162013092044'],
                    ['Pegawai (Dosen SI - FIKOM)', '199208152020122001'],
                    ['Pegawai (Dosen S1 Psikologi)', '198301252010052045'],
                ];
            @endphp
            @foreach($demos as $d)
                <button type="button"
                        onclick="document.getElementById('nip_nidn').value='{{ $d[1] }}'; document.getElementById('password').value='Password123!'; document.getElementById('login-form').requestSubmit();"
                        class="w-full text-left px-3 py-2 rounded-lg bg-[#FAF7FC] hover:bg-purple-100 border border-transparent hover:border-[#E2CCF0] flex justify-between items-center gap-2 transition cursor-pointer group">
                    <span class="font-medium text-[#1F082E] truncate">{{ $d[0] }}</span>
                    <span class="flex items-center gap-2 shrink-0">
                        <span class="font-mono text-[11px] text-gray-500">{{ $d[1] }}</span>
                        <span class="text-[10px] font-bold text-[#43125F] opacity-70 group-hover:opacity-100">Masuk &rarr;</span>
                    </span>
                </button>
            @endforeach
            <p class="text-[11px] text-gray-400 pt-1">Password default semua akun contoh: <code>Password123!</code></p>
        </div>
    </div>
</x-layouts.guest>
