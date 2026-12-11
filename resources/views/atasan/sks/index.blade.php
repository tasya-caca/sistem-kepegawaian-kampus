<x-layouts.app title="Verifikasi SKS Dosen" :breadcrumbs="[['label' => 'Atasan'], ['label' => 'Verifikasi SKS Tim']]">
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#1F082E]">Verifikasi &amp; Riwayat Beban Mengajar (SKS)</h1>
            <p class="text-xs text-gray-500 mt-1">Hanya SKS aktif yang telah disetujui yang dihitung dalam penggajian. Jika ada pertukaran dosen tengah semester, gunakan tombol Akhiri / Alihkan.</p>
        </div>
        <div class="flex flex-wrap gap-1.5 text-xs">
            @foreach(['menunggu' => 'Menunggu', 'disetujui' => 'Disetujui Aktif', 'selesai' => 'Selesai / Dialihkan', 'ditolak' => 'Ditolak', 'dihapus' => 'Dihapus Dosen', 'semua' => 'Semua'] as $val => $lbl)
                <a href="?status={{ $val }}"
                   class="px-3 py-1.5 rounded-xl font-semibold border {{ $statusFilter === $val ? 'bg-[#43125F] border-[#340D4B] text-white' : 'bg-white border-gray-200 text-gray-600' }}">
                    {{ $lbl }}
                </a>
            @endforeach
        </div>
    </div>

    <div x-data="{
        stopOpen: false,
        stopUrl: '',
        stopLabel: '',
        tanggalSelesai: '{{ date('Y-m-d') }}',
        catatanPenghentian: '',
        openStop(url, label) {
            this.stopUrl = url;
            this.stopLabel = label;
            this.catatanPenghentian = '';
            this.stopOpen = true;
        }
    }">
        <x-card title="Daftar Input SKS Dosen Unit">
            @if($daftarSks->isEmpty())
                <x-empty-state title="Tidak Ada Data" description="Belum ada beban mengajar dosen dengan status tersebut." />
            @else
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left border-collapse">
                        <thead>
                            <tr class="border-b border-gray-200 text-xs uppercase text-gray-500 bg-[#FAF7FC]">
                                <th class="py-3 px-4">Dosen</th>
                                <th class="py-3 px-4">Mata Kuliah</th>
                                <th class="py-3 px-4">SKS / Skema</th>
                                <th class="py-3 px-4">Status &amp; Riwayat Tanggal</th>
                                <th class="py-3 px-4 text-right">Keputusan / Aksi</th>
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
                                        <div class="text-xs font-mono text-gray-500">{{ $b->kode_mk }} &middot; <span class="font-sans capitalize">{{ $b->semester }} {{ $b->tahun_akademik }}</span></div>
                                    </td>
                                    <td class="py-3 px-4 text-xs">
                                        <div><strong>{{ $b->sks }} SKS</strong> &middot; Kelas {{ $b->kelas }}</div>
                                        <div class="text-[11px] text-purple-800 mt-0.5">{{ $b->skema_label }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-xs space-y-1">
                                        <div class="flex flex-wrap items-center gap-1">
                                            @if($b->trashed())
                                                <x-badge type="danger">Dihapus Dosen</x-badge>
                                            @else
                                                <x-badge :type="$b->status_verifikasi">{{ ucfirst($b->status_verifikasi) }}</x-badge>
                                                @if($b->tanggal_selesai)
                                                    <x-badge type="warning">Selesai / Dialihkan</x-badge>
                                                @endif
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-gray-500 space-y-0.5">
                                            <div>Diajukan: {{ $b->created_at?->format('d/m/Y H:i') ?? '-' }}</div>
                                            @if($b->diverifikasi_pada)
                                                <div>{{ $b->status_verifikasi === 'disetujui' ? 'Disetujui' : 'Ditolak' }}: {{ $b->diverifikasi_pada->format('d/m/Y H:i') }} ({{ $b->verifikator?->name ?? '-' }})</div>
                                            @endif
                                            @if($b->tanggal_selesai)
                                                <div class="text-amber-800 font-medium">Selesai: {{ $b->tanggal_selesai->format('d/m/Y') }} &mdash; {{ $b->catatan_penghentian }}</div>
                                            @endif
                                            @if($b->trashed())
                                                <div class="text-rose-700 font-medium">Dihapus: {{ $b->deleted_at?->format('d/m/Y H:i') }} &mdash; {{ $b->alasan_hapus ?? '-' }}</div>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                        @if($b->trashed())
                                            <span class="text-xs text-gray-400">Dibatalkan</span>
                                        @elseif($b->status_verifikasi === 'menunggu')
                                            <form action="{{ route('atasan.sks.decide', $b->id) }}" method="POST" class="inline-flex gap-1.5">
                                                @csrf
                                                <button type="submit" name="status_verifikasi" value="disetujui" class="px-3 py-1 rounded-lg bg-emerald-600 text-white text-xs font-semibold cursor-pointer">Setujui</button>
                                                <button type="submit" name="status_verifikasi" value="ditolak" class="px-3 py-1 rounded-lg bg-rose-600 text-white text-xs font-semibold cursor-pointer">Tolak</button>
                                            </form>
                                        @elseif($b->status_verifikasi === 'disetujui' && ! $b->tanggal_selesai)
                                            <button type="button"
                                                    @click="openStop('{{ route('atasan.sks.stop', $b->id) }}', @js($b->pegawai->nama_lengkap . ' — ' . $b->kode_mk . ' Kelas ' . $b->kelas))"
                                                    class="px-3 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100 text-xs font-semibold cursor-pointer">
                                                Akhiri / Alihkan
                                            </button>
                                        @else
                                            <span class="text-xs text-gray-500">{{ $b->penghenti?->name ?? $b->verifikator?->name ?? '-' }}</span>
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

        <!-- Modal Akhiri / Alihkan Pengampuan Tengah Semester -->
        <div x-show="stopOpen" x-cloak @click="stopOpen = false"
             class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
            <div @click.stop class="bg-white rounded-2xl max-w-md w-full p-6 shadow-xl border border-gray-200">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="text-base font-bold text-[#1F082E]">Akhiri / Alihkan Pengampuan SKS</h3>
                    <button type="button" @click="stopOpen = false" class="text-gray-400 hover:text-gray-700 text-lg font-bold">&times;</button>
                </div>
                <p class="text-xs text-gray-600 mb-4">
                    Gunakan aksi ini jika terjadi pertukaran dosen di tengah semester untuk <strong x-text="stopLabel"></strong>.
                    Honor SKS hingga tanggal selesai tetap tercatat; mulai bulan berikutnya SKS tidak lagi dihitung.
                </p>
                <form :action="stopUrl" method="POST" class="space-y-3.5">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold mb-1">Tanggal Efektif Selesai *</label>
                        <input type="date" name="tanggal_selesai" x-model="tanggalSelesai" required
                               class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Alasan Penghentian / Dosen Pengganti *</label>
                        <textarea name="catatan_penghentian" x-model="catatanPenghentian" rows="3" required minlength="5"
                                  placeholder="Contoh: Pertukaran pengampu pasca-UTS dialihkan ke Dr. ..."
                                  class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="stopOpen = false" class="px-4 py-2 rounded-xl border border-gray-200 text-xs font-semibold">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-[#43125F] hover:bg-[#340D4B] text-white text-xs font-bold cursor-pointer">Simpan Pengakhiran</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts.app>
