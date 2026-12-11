<div class="pl-4 border-l-2 border-gray-200 my-2" x-data="{ open: {{ $level < 2 ? 'true' : 'false' }} }">
    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-[#FAF7FC] px-3 py-2 hover:bg-purple-50/60">
        <div class="flex items-center gap-2">
            @if($unit->childrenRecursive->isNotEmpty())
                <button type="button" @click="open = !open" class="w-5 h-5 rounded bg-white border border-gray-300 text-[10px] font-bold flex items-center justify-center cursor-pointer">
                    <span x-text="open ? '−' : '+'"></span>
                </button>
            @else
                <span class="w-5 h-5 inline-flex items-center justify-center text-gray-400 text-xs">&bull;</span>
            @endif
            <span class="font-mono text-[11px] px-1.5 py-0.5 rounded bg-white border border-gray-200 text-gray-700">{{ $unit->kode }}</span>
            <span class="font-semibold text-sm text-[#1F082E]">{{ $unit->nama }}</span>
            <x-badge type="neutral">{{ $unit->tipe_label }}</x-badge>
            @if($unit->jenjang)
                <x-badge type="unika">{{ $unit->jenjang }}</x-badge>
            @endif
            <span class="text-xs text-gray-500">({{ $unit->pegawai_count ?? $unit->pegawai()->count() }} pegawai)</span>
        </div>

        <div class="flex items-center gap-1.5">
            <button type="button"
                    @click="$dispatch('edit-unit', {{ json_encode($unit->only(['id','parent_id','kode','nama','tipe','jenjang','deskripsi','urutan','is_aktif'])) }})"
                    class="px-2.5 py-1 rounded-lg bg-white border border-gray-200 text-xs font-semibold hover:bg-gray-100 cursor-pointer">
                Ubah
            </button>
            @if($unit->childrenRecursive->isEmpty())
                <form action="{{ route('admin.unit-kerja.destroy', $unit->id) }}" method="POST" onsubmit="return confirm('Hapus unit {{ $unit->nama }}?')">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 text-xs font-semibold hover:bg-rose-100 cursor-pointer">Hapus</button>
                </form>
            @endif
        </div>
    </div>

    @if($unit->childrenRecursive->isNotEmpty())
        <div x-show="open" class="mt-1">
            @foreach($unit->childrenRecursive as $child)
                @include('admin.unit_kerja._tree_node', ['unit' => $child, 'level' => $level + 1])
            @endforeach
        </div>
    @endif
</div>
