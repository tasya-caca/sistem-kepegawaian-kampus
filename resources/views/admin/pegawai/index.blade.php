<x-layouts.app title="Master Data Pegawai" :breadcrumbs="[['label' => 'Admin SDM'], ['label' => 'Master Pegawai']]">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5" x-data>
        <div>
            <h1 class="text-xl font-bold text-[#1F082E]">Master Data Pegawai</h1>
            <p class="text-xs text-gray-500 mt-1">Kelola data dosen, tenaga kependidikan, jabatan rangkap, dan unit penempatan.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.pegawai.export') }}"
               class="inline-flex items-center justify-center rounded-xl border border-gray-300 bg-white hover:bg-gray-50 text-[#1F082E] font-semibold px-3.5 py-2.5 text-xs">
                Ekspor CSV/Excel
            </a>
            <button type="button" @click="$refs.modalImport.showModal()"
                    class="inline-flex items-center justify-center rounded-xl bg-[#29093C] text-white font-semibold px-3.5 py-2.5 text-xs cursor-pointer">
                Impor Massal
            </button>
            <a href="{{ route('admin.pegawai.create') }}"
               class="inline-flex items-center justify-center rounded-xl bg-[#43125F] hover:bg-[#340D4B] text-white font-bold px-4 py-2.5 text-sm shadow-xs">
                + Tambah Pegawai
            </a>
        </div>

        <dialog x-ref="modalImport" class="rounded-2xl p-0 w-full max-w-md backdrop:bg-black/50 m-auto">
            <form action="{{ route('admin.pegawai.import') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-4">
                @csrf
                <div class="flex items-center justify-between border-b border-gray-100 pb-3">
                    <h3 class="text-base font-bold">Impor Massal Pegawai</h3>
                    <button type="button" @click="$refs.modalImport.close()" class="text-gray-400 hover:text-black text-xl">&times;</button>
                </div>
                <p class="text-xs text-gray-600">
                    Unduh template CSV terlebih dahulu, isi data pegawai, lalu unggah kembali di bawah ini.
                </p>
                <div>
                    <a href="{{ route('admin.pegawai.template') }}" class="text-xs font-bold text-sky-700 underline">Unduh Template Impor (.CSV)</a>
                </div>
                <div>
                    <input type="file" name="file" accept=".csv,.txt" required class="w-full text-xs text-gray-700">
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="$refs.modalImport.close()" class="rounded-xl border border-gray-300 px-4 py-2 text-xs font-semibold">Batal</button>
                    <button type="submit" class="rounded-xl bg-[#43125F] text-white font-bold px-5 py-2 text-xs cursor-pointer">Proses Impor</button>
                </div>
            </form>
        </dialog>
    </div>

    <x-card class="mb-5">
        <form method="GET" action="{{ route('admin.pegawai.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="lg:col-span-2">
                <input type="text" name="q" value="{{ $search }}" placeholder="Cari NIP / NIDN / Nama..."
                       class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:border-[#43125F] focus:outline-none">
            </div>
            <select name="unit_id" class="rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">
                <option value="">Semua Unit Kerja</option>
                @foreach($units as $u)
                    <option value="{{ $u->id }}" @selected($unitId == $u->id)>{{ $u->nama }}</option>
                @endforeach
            </select>
            <select name="tipe" class="rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">
                <option value="">Semua Tipe</option>
                <option value="dosen" @selected($tipe === 'dosen')>Dosen</option>
                <option value="tendik" @selected($tipe === 'tendik')>Tendik</option>
            </select>
            <div class="flex gap-2">
                <select name="status" class="flex-1 rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">
                    <option value="">Semua Status</option>
                    <option value="tetap" @selected($status === 'tetap')>Tetap</option>
                    <option value="tidak_tetap" @selected($status === 'tidak_tetap')>Tidak Tetap</option>
                    <option value="kontrak" @selected($status === 'kontrak')>Kontrak</option>
                </select>
                <button type="submit" class="rounded-xl bg-[#29093C] text-white px-4 py-2 text-sm font-semibold cursor-pointer">Filter</button>
            </div>
        </form>
    </x-card>

    <x-card title="Daftar Pegawai ({{ $pegawais->total() }})">
        @if($pegawais->isEmpty())
            <x-empty-state title="Belum Ada Data Pegawai" description="Belum ada pegawai yang sesuai dengan kriteria filter." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 bg-[#FAF7FC]">
                            <th class="py-3 px-4">Nama & NIP</th>
                            <th class="py-3 px-4">Unit Kerja</th>
                            <th class="py-3 px-4">Jabatan</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($pegawais as $p)
                            <tr class="hover:bg-gray-50">
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-3">
                                        <x-avatar :pegawai="$p" size="sm" />
                                        <div>
                                            <div class="font-semibold text-[#1F082E]">{{ $p->nama_bergelar }}</div>
                                            <div class="text-xs font-mono text-gray-500">{{ $p->nip }} {{ $p->nidn ? '· NIDN ' . $p->nidn : '' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-xs text-gray-700">{{ $p->unitKerja?->nama ?? '-' }}</td>
                                <td class="py-3 px-4 text-xs text-gray-700">{{ $p->ringkasan_jabatan }}</td>
                                <td class="py-3 px-4">
                                    <x-badge :type="$p->is_aktif ? 'aktif' : 'nonaktif'">
                                        {{ $p->is_aktif ? strtoupper($p->tipe_pegawai) . ' · ' . ucfirst(str_replace('_', ' ', $p->status_kepegawaian)) : 'Nonaktif' }}
                                    </x-badge>
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap space-x-1">
                                    <a href="{{ route('pegawai.kartu', $p->id) }}" class="px-2.5 py-1 rounded-lg bg-[#FAF7FC] hover:bg-[#43125F] hover:text-white text-xs font-semibold text-[#1F082E]">Lihat</a>
                                    <a href="{{ route('admin.pegawai.edit', $p->id) }}" class="px-2.5 py-1 rounded-lg bg-gray-100 hover:bg-gray-200 text-xs font-semibold text-gray-700">Ubah</a>
                                    @if($p->is_aktif)
                                        <form action="{{ route('admin.pegawai.destroy', $p->id) }}" method="POST" class="inline" onsubmit="return confirm('Nonaktifkan pegawai {{ $p->nama_lengkap }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-xs font-semibold text-rose-700 cursor-pointer">Nonaktifkan</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $pegawais->links() }}</div>
        @endif
    </x-card>
</x-layouts.app>
