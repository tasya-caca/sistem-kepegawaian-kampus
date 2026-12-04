<div class="ml-4 pl-4 border-l-2 border-[#FFD500] my-3" x-data="{ expanded: {{ $depth < 2 ? 'true' : 'false' }} }">
    <div class="rounded-xl border border-gray-200 bg-white p-3.5 shadow-2xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                @if($node->childrenRecursive->isNotEmpty())
                    <button type="button" @click="expanded = !expanded" class="w-6 h-6 rounded-lg bg-[#1A1A1A] text-[#FFD500] text-xs font-bold flex items-center justify-center cursor-pointer">
                        <span x-text="expanded ? '−' : '+'"></span>
                    </button>
                @endif
                <div>
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-sm text-[#1A1A1A]">{{ $node->nama }}</span>
                        <x-badge type="neutral">{{ $node->tipe_label }}</x-badge>
                        @if($node->jenjang) <x-badge type="unika">{{ $node->jenjang }}</x-badge> @endif
                    </div>
                    <div class="text-[11px] text-gray-500">{{ $node->kode }} &middot; {{ $node->pegawai->count() }} pegawai langsung</div>
                </div>
            </div>
        </div>

        @if($node->pegawai->isNotEmpty())
            <div class="mt-2.5 flex flex-wrap gap-1.5">
                @foreach($node->pegawai->take(8) as $p)
                    <a href="{{ route('pegawai.kartu', $p->id) }}" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-[#F5F6F8] hover:bg-amber-50 text-xs">
                        <span class="font-semibold text-[#1A1A1A]">{{ $p->nama_bergelar }}</span>
                        <span class="text-[10px] text-gray-500">({{ $p->jabatan_utama?->nama ?? $p->tipe_pegawai }})</span>
                    </a>
                @endforeach
                @if($node->pegawai->count() > 8)
                    <span class="text-[11px] text-gray-400 self-center">+{{ $node->pegawai->count() - 8 }} lainnya</span>
                @endif
            </div>
        @endif
    </div>

    @if($node->childrenRecursive->isNotEmpty())
        <div x-show="expanded">
            @foreach($node->childrenRecursive as $child)
                @include('organisasi._org_node', ['node' => $child, 'depth' => $depth + 1])
            @endforeach
        </div>
    @endif
</div>
