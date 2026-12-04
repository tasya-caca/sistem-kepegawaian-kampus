<x-layouts.app title="Rincian Slip Gaji" :breadcrumbs="[['label' => 'Slip Gaji Saya', 'url' => route('slip-gaji.index')], ['label' => $slip->penggajian->periode_label]]">
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#1A1A1A]">Slip Gaji Periode {{ $slip->penggajian->periode_label }}</h1>
            <p class="text-xs text-gray-500 mt-1">{{ $slip->nama_snapshot }} &middot; NIP {{ $slip->nip_snapshot }}</p>
        </div>
        <a href="{{ route('slip-gaji.pdf', $slip->id) }}" class="inline-flex items-center justify-center rounded-xl bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold px-5 py-2.5 text-sm">
            Unduh Slip Gaji (PDF)
        </a>
    </div>

    <x-card>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
            <div class="rounded-xl border border-gray-200 p-4">
                <h3 class="text-xs font-bold uppercase text-emerald-700 mb-3">Rincian Pendapatan</h3>
                <div class="space-y-2 text-sm">
                    @foreach($slip->rincian_json['pendapatan'] ?? [] as $item)
                        <div class="flex justify-between">
                            <span class="text-gray-600">{{ $item['nama'] }}</span>
                            <span class="font-semibold">Rp {{ number_format($item['nominal'], 0, ',', '.') }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="rounded-xl border border-gray-200 p-4">
                <h3 class="text-xs font-bold uppercase text-rose-700 mb-3">Rincian Potongan</h3>
                <div class="space-y-2 text-sm">
                    @forelse($slip->rincian_json['potongan'] ?? [] as $item)
                        <div class="flex justify-between">
                            <span class="text-gray-600">{{ $item['nama'] }}</span>
                            <span class="font-semibold text-rose-600">- Rp {{ number_format($item['nominal'], 0, ',', '.') }}</span>
                        </div>
                    @empty
                        <p class="text-xs text-gray-400">Tidak ada potongan.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <div class="rounded-xl bg-[#1A1A1A] text-white p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
                <div class="text-xs text-gray-300">Total Gaji Bersih Diterima</div>
                <div class="text-xs text-gray-400">Transfer ke {{ $slip->pegawai?->nama_bank ?? '-' }} &middot; {{ $slip->pegawai?->no_rekening ?? '-' }}</div>
            </div>
            <div class="text-2xl font-bold text-[#FFD500]">Rp {{ number_format($slip->total_diterima, 0, ',', '.') }}</div>
        </div>
    </x-card>
</x-layouts.app>
