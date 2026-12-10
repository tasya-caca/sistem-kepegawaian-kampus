<x-layouts.app title="Inbox Persetujuan Cuti" :breadcrumbs="[['label' => 'Atasan'], ['label' => 'Inbox Cuti Tim']]">
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#1A1A1A]">Inbox Persetujuan Cuti & Izin</h1>
            <p class="text-xs text-gray-500 mt-1">Tinjau permohonan cuti bawahan langsung Anda. Persetujuan otomatis memperbarui status presensi.</p>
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

    <x-card title="Daftar Permohonan Cuti">
        @if($daftarCuti->isEmpty())
            <x-empty-state title="Tidak Ada Permohonan" description="Belum ada pengajuan cuti tim pada status yang dipilih." />
        @else
            <div class="space-y-4">
                @foreach($daftarCuti as $c)
                    <div class="rounded-xl border border-gray-200 p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        <div class="flex items-start gap-3">
                            <x-avatar :pegawai="$c->pegawai" size="md" class="mt-0.5" />
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-bold text-sm text-[#1A1A1A]">{{ $c->pegawai->nama_bergelar }}</span>
                                    <x-badge :type="$c->status">{{ ucfirst($c->status) }}</x-badge>
                                    <x-badge type="neutral">{{ $c->jenisCuti->nama }}</x-badge>
                                </div>
                                <div class="text-xs text-gray-500">
                                    {{ $c->pegawai->unitKerja?->nama }} &middot;
                                    {{ $c->tanggal_mulai->translatedFormat('d M Y') }} s.d. {{ $c->tanggal_selesai->translatedFormat('d M Y') }}
                                    (<strong>{{ $c->jumlah_hari }} hari kerja</strong>)
                                </div>
                                <p class="text-xs text-gray-700 mt-1">Alasan: {{ $c->alasan }}</p>
                                @if($c->lampiran_path)
                                    <a href="{{ asset('storage/' . $c->lampiran_path) }}" target="_blank" class="inline-block text-xs text-sky-700 underline mt-1">Lihat Dokumen Lampiran</a>
                                @endif
                            </div>
                        </div>

                        @if($c->status === 'menunggu')
                            <form action="{{ route('atasan.cuti.decide', $c->id) }}" method="POST" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 shrink-0">
                                @csrf
                                <input type="text" name="catatan_atasan" placeholder="Catatan atasan (opsional)"
                                       class="rounded-xl border border-gray-300 px-3 py-1.5 text-xs">
                                <button type="submit" name="status" value="disetujui"
                                        class="rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-semibold px-3.5 py-1.5 text-xs cursor-pointer">
                                    Setujui
                                </button>
                                <button type="submit" name="status" value="ditolak"
                                        class="rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-semibold px-3.5 py-1.5 text-xs cursor-pointer">
                                    Tolak
                                </button>
                            </form>
                        @else
                            <div class="text-xs text-gray-500 text-right">
                                <div>Diproses oleh: <strong>{{ $c->penyetuju?->name ?? '-' }}</strong></div>
                                <div>{{ $c->catatan_atasan }}</div>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
            <div class="mt-4">{{ $daftarCuti->links() }}</div>
        @endif
    </x-card>
</x-layouts.app>
