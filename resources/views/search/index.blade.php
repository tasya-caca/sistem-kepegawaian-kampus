<x-layouts.app title="Direktori Pegawai" :breadcrumbs="[['label' => 'Direktori Pegawai']]">
    <div class="mb-5">
        <h1 class="text-xl font-bold text-[#1A1A1A]">Direktori Pegawai</h1>
        <p class="text-xs text-gray-500 mt-1">Cari pegawai aktif berdasarkan NIP, NIDN, Nama, Unit Kerja, atau Jabatan. Detail informasi yang ditampilkan menyesuaikan hak akses peran Anda.</p>
    </div>

    <x-card class="mb-5">
        <form method="GET" action="{{ route('pencarian.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
            <div class="md:col-span-2">
                <label class="block text-xs font-semibold mb-1">Kata Kunci</label>
                <input type="text" name="q" value="{{ $keyword }}" placeholder="NIP / NIDN / Nama / Unit Kerja / Jabatan..."
                       class="w-full rounded-xl border border-gray-300 px-3.5 py-2 text-sm focus:border-[#FFD500] focus:outline-none">
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Unit Kerja</label>
                <select name="unit_id" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#FFD500] focus:outline-none">
                    <option value="">Semua Unit Kerja</option>
                    @foreach($units as $u)
                        <option value="{{ $u->id }}" @selected($unitId == $u->id)>{{ $u->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold mb-1">Tipe Pegawai</label>
                <div class="flex gap-2">
                    <select name="tipe" class="flex-1 rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#FFD500] focus:outline-none">
                        <option value="">Semua</option>
                        <option value="dosen" @selected($tipe === 'dosen')>Dosen</option>
                        <option value="tendik" @selected($tipe === 'tendik')>Tendik</option>
                    </select>
                    <button type="submit" class="rounded-xl bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold px-4 py-2 text-sm cursor-pointer">
                        Cari
                    </button>
                </div>
            </div>
        </form>
    </x-card>

    <x-card title="Daftar Pegawai ({{ $pegawais->total() }} Pegawai)">
        @if($pegawais->isEmpty())
            <x-empty-state title="Pegawai Tidak Ditemukan" description="Coba ubah kata kunci pencarian atau filter unit kerja." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 bg-[#F5F6F8]">
                            <th class="py-3 px-4">Pegawai</th>
                            <th class="py-3 px-4">Unit Kerja</th>
                            <th class="py-3 px-4">Jabatan</th>
                            <th class="py-3 px-4">Tipe</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($pegawais as $p)
                            @php($bolehLihatLengkap = auth()->user()->can('viewFull', $p))
                            <tr class="hover:bg-gray-50">
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-3">
                                        <x-avatar :pegawai="$p" size="sm" :sub="$p->unitKerja?->nama ?? ''" />
                                        <div>
                                            <div class="font-semibold text-[#1A1A1A]">{{ $p->nama_bergelar }}</div>
                                            @if($bolehLihatLengkap)
                                                <div class="font-mono text-[11px] text-gray-500">
                                                    {{ $p->nip }} {{ $p->nidn ? '· NIDN: ' . $p->nidn : '' }}
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-xs text-gray-700">{{ $p->unitKerja?->nama ?? '-' }}</td>
                                <td class="py-3 px-4 text-xs text-gray-700">{{ $p->ringkasan_jabatan }}</td>
                                <td class="py-3 px-4">
                                    <x-badge :type="$p->tipe_pegawai === 'dosen' ? 'info' : 'neutral'">
                                        {{ strtoupper($p->tipe_pegawai) }}
                                    </x-badge>
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    @if($bolehLihatLengkap)
                                        <a href="{{ route('pegawai.kartu', $p->id) }}"
                                           class="inline-flex items-center px-3 py-1.5 rounded-lg bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] text-xs font-bold">
                                            Kartu Profil
                                        </a>
                                    @else
                                        <a href="{{ route('pegawai.publik', $p->id) }}"
                                           class="inline-flex items-center px-3 py-1.5 rounded-lg bg-[#F5F6F8] hover:bg-amber-50 border border-gray-200 text-[#1A1A1A] text-xs font-semibold">
                                            Profil Publik
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">
                {{ $pegawais->links() }}
            </div>
        @endif
    </x-card>
</x-layouts.app>
