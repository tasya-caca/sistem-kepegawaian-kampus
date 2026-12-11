<x-layouts.app title="Master Mata Kuliah" :breadcrumbs="[['label' => 'Akademik Atasan'], ['label' => 'Master Mata Kuliah']]">
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#1F082E]">Master Daftar Mata Kuliah</h1>
            <p class="text-xs text-gray-500 mt-1">
                Dikelola oleh {{ $isDekan ? 'Dekan Fakultas untuk seluruh program studi di bawahnya' : 'Ketua Program Studi (Kaprodi)' }}.
                Perubahan mata kuliah langsung aktif sebagai pilihan resmi bagi dosen saat menginput SKS mengajar.
            </p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5"
         x-data="{
             editOpen: false,
             editUrl: '',
             editForm: { unit_kerja_id: '', kode_mk: '', nama_mk: '', sks: 3, semester_rekomendasi: 'fleksibel' },
             openEdit(mk, url) {
                 this.editUrl = url;
                 this.editForm = {
                     unit_kerja_id: String(mk.unit_kerja_id),
                     kode_mk: mk.kode_mk,
                     nama_mk: mk.nama_mk,
                     sks: mk.sks,
                     semester_rekomendasi: mk.semester_rekomendasi
                 };
                 this.editOpen = true;
             }
         }">
        <!-- Form Tambah Mata Kuliah -->
        <div class="lg:col-span-1">
            <x-card title="Tambah Mata Kuliah Baru">
                <form action="{{ route('atasan.mata-kuliah.store') }}" method="POST" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold mb-1">Program Studi / Unit *</label>
                        <select name="unit_kerja_id" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">
                            @foreach($units as $u)
                                <option value="{{ $u->id }}" @selected(old('unit_kerja_id', $pegawai->unit_kerja_id) == $u->id)>
                                    {{ $u->kode }} — {{ $u->nama }}
                                </option>
                            @endforeach
                        </select>
                        @error('unit_kerja_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Kode Mata Kuliah *</label>
                        <input type="text" name="kode_mk" value="{{ old('kode_mk') }}" required placeholder="Contoh: SI-208"
                               class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm uppercase focus:border-[#43125F] focus:outline-none">
                        @error('kode_mk') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-semibold mb-1">Nama Mata Kuliah *</label>
                        <input type="text" name="nama_mk" value="{{ old('nama_mk') }}" required placeholder="Contoh: Arsitektur Sistem Informasi"
                               class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">
                        @error('nama_mk') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Bobot SKS *</label>
                            <input type="number" name="sks" value="{{ old('sks', 3) }}" min="1" max="8" required
                                   class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">
                            @error('sks') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Semester Acuan</label>
                            <select name="semester_rekomendasi" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">
                                <option value="fleksibel" @selected(old('semester_rekomendasi', 'fleksibel') === 'fleksibel')>Fleksibel</option>
                                <option value="gasal" @selected(old('semester_rekomendasi') === 'gasal')>Gasal</option>
                                <option value="genap" @selected(old('semester_rekomendasi') === 'genap')>Genap</option>
                            </select>
                        </div>
                    </div>

                    <button type="submit" class="w-full rounded-xl bg-[#43125F] hover:bg-[#340D4B] text-white font-bold py-2.5 text-sm cursor-pointer">
                        Simpan ke Daftar Kurikulum
                    </button>
                </form>
            </x-card>
        </div>

        <!-- Tabel Daftar Mata Kuliah -->
        <div class="lg:col-span-2">
            <x-card title="Daftar Mata Kuliah Kurikulum ({{ $mataKuliahs->total() }})">
                <x-slot:actions>
                    <form method="GET" class="flex flex-wrap items-center gap-2 text-xs">
                        <input type="text" name="q" value="{{ $keyword }}" placeholder="Cari kode / nama MK..."
                               class="rounded-lg border border-gray-300 px-2.5 py-1.5 w-40">
                        @if($units->count() > 1)
                            <select name="unit_id" onchange="this.form.submit()" class="rounded-lg border border-gray-300 px-2.5 py-1.5 max-w-[180px]">
                                <option value="">Semua Prodi / Unit</option>
                                @foreach($units as $u)
                                    <option value="{{ $u->id }}" @selected((string) $unitFilter === (string) $u->id)>{{ $u->kode }}</option>
                                @endforeach
                            </select>
                        @endif
                        <select name="status" onchange="this.form.submit()" class="rounded-lg border border-gray-300 px-2.5 py-1.5">
                            <option value="aktif" @selected($statusFilter === 'aktif')>Aktif</option>
                            <option value="nonaktif" @selected($statusFilter === 'nonaktif')>Nonaktif</option>
                            <option value="semua" @selected($statusFilter === 'semua')>Semua</option>
                        </select>
                        <button type="submit" class="rounded-lg bg-[#43125F] text-white px-3 py-1.5 font-semibold cursor-pointer">Filter</button>
                    </form>
                </x-slot:actions>

                @if($mataKuliahs->isEmpty())
                    <x-empty-state title="Belum Ada Mata Kuliah" description="Tambahkan daftar mata kuliah prodi agar dosen dapat memilihnya di menu Beban Mengajar (SKS)." />
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left border-collapse">
                            <thead>
                                <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 bg-[#FAF7FC]">
                                    <th class="py-3 px-4">Kode &amp; Nama MK</th>
                                    <th class="py-3 px-4">Prodi / Unit</th>
                                    <th class="py-3 px-4 text-center">SKS</th>
                                    <th class="py-3 px-4 text-center">Status</th>
                                    <th class="py-3 px-4 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100">
                                @foreach($mataKuliahs as $mk)
                                    <tr class="hover:bg-gray-50">
                                        <td class="py-3 px-4">
                                            <div class="font-semibold text-[#1F082E]">{{ $mk->nama_mk }}</div>
                                            <div class="text-xs font-mono text-gray-500">
                                                {{ $mk->kode_mk }} &middot;
                                                <span class="font-sans capitalize">Sem. {{ $mk->semester_rekomendasi }}</span>
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 text-xs text-gray-600">
                                            <span class="font-semibold text-[#1F082E]">{{ $mk->unitKerja?->kode }}</span>
                                            <div class="text-[11px] text-gray-500">{{ $mk->unitKerja?->nama }}</div>
                                        </td>
                                        <td class="py-3 px-4 text-center font-bold text-[#43125F]">{{ $mk->sks }}</td>
                                        <td class="py-3 px-4 text-center">
                                            <x-badge :type="$mk->is_aktif ? 'aktif' : 'nonaktif'">
                                                {{ $mk->is_aktif ? 'Aktif' : 'Nonaktif' }}
                                            </x-badge>
                                        </td>
                                        <td class="py-3 px-4 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                <button type="button"
                                                        @click="openEdit(@js($mk->only(['id', 'unit_kerja_id', 'kode_mk', 'nama_mk', 'sks', 'semester_rekomendasi'])), '{{ route('atasan.mata-kuliah.update', $mk->id) }}')"
                                                        class="px-2.5 py-1 rounded-lg bg-[#FAF7FC] hover:bg-purple-100 text-[#43125F] text-xs font-semibold cursor-pointer">
                                                    Ubah
                                                </button>
                                                <form action="{{ route('atasan.mata-kuliah.toggle', $mk->id) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                            class="px-2.5 py-1 rounded-lg text-xs font-semibold cursor-pointer {{ $mk->is_aktif ? 'bg-amber-50 text-amber-800 hover:bg-amber-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                                        {{ $mk->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-4">{{ $mataKuliahs->links() }}</div>
                @endif
            </x-card>
        </div>

        <!-- Modal Ubah Mata Kuliah -->
        <div x-show="editOpen" x-cloak @click="editOpen = false"
             class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div @click.stop class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-gray-200">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-base font-bold text-[#1F082E]">Perbarui Mata Kuliah Kurikulum</h3>
                    <button type="button" @click="editOpen = false" class="text-gray-400 hover:text-gray-700 text-lg font-bold">&times;</button>
                </div>
                <form :action="editUrl" method="POST" class="space-y-3.5">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block text-xs font-semibold mb-1">Program Studi / Unit *</label>
                        <select name="unit_kerja_id" x-model="editForm.unit_kerja_id" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                            @foreach($units as $u)
                                <option value="{{ $u->id }}">{{ $u->kode }} — {{ $u->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Kode Mata Kuliah *</label>
                        <input type="text" name="kode_mk" x-model="editForm.kode_mk" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm uppercase">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Nama Mata Kuliah *</label>
                        <input type="text" name="nama_mk" x-model="editForm.nama_mk" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold mb-1">Bobot SKS *</label>
                            <input type="number" name="sks" x-model="editForm.sks" min="1" max="8" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold mb-1">Semester Acuan</label>
                            <select name="semester_rekomendasi" x-model="editForm.semester_rekomendasi" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                                <option value="fleksibel">Fleksibel</option>
                                <option value="gasal">Gasal</option>
                                <option value="genap">Genap</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="editOpen = false" class="px-4 py-2 rounded-xl border border-gray-200 text-xs font-semibold">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-[#43125F] hover:bg-[#340D4B] text-white text-xs font-bold cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
