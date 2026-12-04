<x-layouts.app title="Beban Mengajar Dosen (SKS)" :breadcrumbs="[['label' => 'Beban Mengajar SKS']]">
    <div class="mb-5">
        <h1 class="text-xl font-bold text-[#1A1A1A]">Beban Mengajar Dosen (SKS)</h1>
        <p class="text-xs text-gray-500 mt-1">Input mata kuliah yang diampu sebagai dasar perhitungan honor mengajar SKS setelah diverifikasi atasan.</p>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-6">
        <x-stat-card label="SKS Terverifikasi (Disetujui)" :value="$totalSksDisetujui . ' SKS'" sub="Masuk perhitungan honor SKS" :accent="true" />
        <x-stat-card label="Menunggu Verifikasi" :value="$totalSksMenunggu . ' SKS'" sub="Dalam tinjauan Kaprodi/Dekan" />
        <x-stat-card label="Periode Tampilan" :value="strtoupper($semester) . ' ' . $tahunAkademik" sub="Filter semester aktif/arsip" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="lg:col-span-1">
            <x-card title="Tambah Mata Kuliah Diampu">
                <form action="{{ route('sks.store') }}" method="POST" class="space-y-3.5">
                    @csrf
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Semester *</label>
                            <select name="semester" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                                <option value="gasal" @selected($semester === 'gasal')>Gasal</option>
                                <option value="genap" @selected($semester === 'genap')>Genap</option>
                                <option value="pendek" @selected($semester === 'pendek')>Pendek</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Tahun Akademik *</label>
                            <input type="text" name="tahun_akademik" value="{{ old('tahun_akademik', $tahunAkademik !== 'semua' ? $tahunAkademik : '2026/2027') }}" required
                                   class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Kode Mata Kuliah *</label>
                        <input type="text" name="kode_mk" value="{{ old('kode_mk') }}" required placeholder="Contoh: SI-204"
                               class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        @error('kode_mk') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Nama Mata Kuliah *</label>
                        <input type="text" name="nama_mk" value="{{ old('nama_mk') }}" required placeholder="Contoh: Manajemen Proyek SI"
                               class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        @error('nama_mk') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Jumlah SKS *</label>
                            <input type="number" name="sks" value="{{ old('sks', 3) }}" min="1" max="8" required
                                   class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Kelas *</label>
                            <input type="text" name="kelas" value="{{ old('kelas', 'A') }}" required
                                   class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        </div>
                    </div>
                    <button type="submit" class="w-full rounded-xl bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold py-2.5 text-sm cursor-pointer">
                        Simpan Beban Mengajar
                    </button>
                </form>
            </x-card>
        </div>

        <div class="lg:col-span-2">
            <x-card title="Daftar Beban Mengajar Saya">
                <x-slot:actions>
                    <form method="GET" class="flex items-center gap-2 text-xs">
                        <select name="semester" onchange="this.form.submit()" class="rounded-lg border border-gray-300 px-2.5 py-1.5">
                            <option value="gasal" @selected($semester === 'gasal')>Gasal</option>
                            <option value="genap" @selected($semester === 'genap')>Genap</option>
                            <option value="pendek" @selected($semester === 'pendek')>Pendek</option>
                            <option value="semua" @selected($semester === 'semua')>Semua Semester</option>
                        </select>
                        <select name="tahun_akademik" onchange="this.form.submit()" class="rounded-lg border border-gray-300 px-2.5 py-1.5">
                            <option value="2026/2027" @selected($tahunAkademik === '2026/2027')>2026/2027</option>
                            <option value="2025/2026" @selected($tahunAkademik === '2025/2026')>2025/2026</option>
                            <option value="semua" @selected($tahunAkademik === 'semua')>Semua T.A.</option>
                        </select>
                    </form>
                </x-slot:actions>

                @if($bebans->isEmpty())
                    <x-empty-state title="Belum Ada Data SKS" description="Belum ada mata kuliah yang diinput untuk periode ini." />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left border-collapse">
                            <thead>
                                <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 bg-[#F5F6F8]">
                                    <th class="py-3 px-4">Mata Kuliah</th>
                                    <th class="py-3 px-4">Periode</th>
                                    <th class="py-3 px-4">SKS / Kelas</th>
                                    <th class="py-3 px-4">Verifikasi</th>
                                    <th class="py-3 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($bebans as $b)
                                    <tr class="hover:bg-gray-50">
                                        <td class="py-3 px-4">
                                            <div class="font-semibold text-[#1A1A1A]">{{ $b->nama_mk }}</div>
                                            <div class="font-mono text-xs text-gray-500">{{ $b->kode_mk }}</div>
                                        </td>
                                        <td class="py-3 px-4 text-xs capitalize">{{ $b->semester }} {{ $b->tahun_akademik }}</td>
                                        <td class="py-3 px-4 text-xs"><strong>{{ $b->sks }} SKS</strong> &middot; Kelas {{ $b->kelas }}</td>
                                        <td class="py-3 px-4">
                                            <x-badge :type="$b->status_verifikasi">{{ ucfirst($b->status_verifikasi) }}</x-badge>
                                        </td>
                                        <td class="py-3 px-4 text-right">
                                            @if($b->status_verifikasi !== 'disetujui')
                                                <form action="{{ route('sks.destroy', $b->id) }}" method="POST" onsubmit="return confirm('Hapus mata kuliah ini?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="px-2.5 py-1 rounded bg-rose-50 text-rose-700 text-xs font-semibold cursor-pointer">Hapus</button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>
        </div>
    </div>
</x-layouts.app>
