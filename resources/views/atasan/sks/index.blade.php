<x-layouts.app title="Verifikasi SKS Dosen" :breadcrumbs="[['label' => 'Atasan'], ['label' => 'Verifikasi SKS Tim']]">
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#1A1A1A]">Verifikasi Beban Mengajar (SKS) Dosen</h1>
            <p class="text-xs text-gray-500 mt-1">Hanya SKS yang telah disetujui yang akan dihitung dalam penggajian dosen.</p>
        </div>
        <div class="flex gap-1.5 text-xs">
            @foreach(['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'semua' => 'Semua'] as $val => $lbl)
                <a href="?status={{ $val }}"
                   class="px-3 py-1.5 rounded-xl font-semibold border {{ $statusFilter === $val ? 'bg-[#FFD500] border-[#E6C000] text-[#1A1A1A]' : 'bg-white border-gray-200 text-gray-600' }}">
                    {{ $lbl }}
                </a>
            @endforeach
        </div>
    </div>

    <x-card title="Daftar Input SKS Dosen Unit">
        @if($daftarSks->isEmpty())
            <x-empty-state title="Tidak Ada Data" description="Belum ada beban mengajar dosen dengan status tersebut." />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left border-collapse">
                    <thead>
                        <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 bg-[#F5F6F8]">
                            <th class="py-3 px-4">Dosen</th>
                            <th class="py-3 px-4">Mata Kuliah</th>
                            <th class="py-3 px-4">SKS / Kelas</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4 text-right">Keputusan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($daftarSks as $b)
                            <tr class="hover:bg-gray-50">
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-3">
                                        <x-avatar :pegawai="$b->pegawai" size="sm" />
                                        <div>
                                            <div class="font-semibold">{{ $b->pegawai->nama_bergelar }}</div>
                                            <div class="text-xs text-gray-500">{{ $b->pegawai->unitKerja?->nama }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-semibold">{{ $b->nama_mk }}</div>
                                    <div class="text-xs font-mono text-gray-500">{{ $b->kode_mk }} &middot; {{ ucfirst($b->semester) }} {{ $b->tahun_akademik }}</div>
                                </td>
                                <td class="py-3 px-4 text-xs"><strong>{{ $b->sks }} SKS</strong> &middot; Kelas {{ $b->kelas }}</td>
                                <td class="py-3 px-4"><x-badge :type="$b->status_verifikasi">{{ ucfirst($b->status_verifikasi) }}</x-badge></td>
                                <td class="py-3 px-4 text-right">
                                    @if($b->status_verifikasi === 'menunggu')
                                        <form action="{{ route('atasan.sks.decide', $b->id) }}" method="POST" class="inline-flex gap-1.5">
                                            @csrf
                                            <button type="submit" name="status_verifikasi" value="disetujui" class="px-3 py-1 rounded-lg bg-emerald-600 text-white text-xs font-semibold cursor-pointer">Setujui</button>
                                            <button type="submit" name="status_verifikasi" value="ditolak" class="px-3 py-1 rounded-lg bg-rose-600 text-white text-xs font-semibold cursor-pointer">Tolak</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-gray-500">{{ $b->verifikator?->name ?? '-' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $daftarSks->links() }}</div>
        @endif
    </x-card>
</x-layouts.app>
