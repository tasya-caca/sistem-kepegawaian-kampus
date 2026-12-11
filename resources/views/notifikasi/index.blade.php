<x-layouts.app title="Notifikasi" :breadcrumbs="[['label' => 'Notifikasi']]">
    <x-card title="Pusat Notifikasi">
        <x-slot:actions>
            <form action="{{ route('notifikasi.read-all') }}" method="POST">
                @csrf
                <button type="submit" class="rounded-xl bg-[#FAF7FC] hover:bg-[#43125F] hover:text-white px-3 py-1.5 text-xs font-semibold cursor-pointer">
                    Tandai Semua Dibaca
                </button>
            </form>
        </x-slot:actions>

        @if($notifikasis->isEmpty())
            <x-empty-state title="Tidak Ada Notifikasi" description="Semua pemberitahuan sistem akan muncul di sini." />
        @else
            <div class="divide-y divide-gray-100">
                @foreach($notifikasis as $n)
                    <div class="py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 {{ $n->dibaca_pada ? 'opacity-70' : 'bg-amber-50/40 -mx-2 px-2 rounded-xl' }}">
                        <div>
                            <div class="flex items-center gap-2">
                                <x-badge :type="$n->tipe">{{ strtoupper($n->tipe) }}</x-badge>
                                <span class="font-semibold text-sm text-[#1F082E]">{{ $n->judul }}</span>
                                @if(!$n->dibaca_pada)
                                    <span class="w-2 h-2 rounded-full bg-[#43125F]"></span>
                                @endif
                            </div>
                            <p class="text-xs text-gray-600 mt-1">{{ $n->pesan }}</p>
                            <span class="text-[11px] text-gray-400">{{ $n->created_at->diffForHumans() }}</span>
                        </div>
                        <form action="{{ route('notifikasi.read', $n->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="rounded-lg bg-white border border-gray-200 hover:bg-[#43125F] hover:text-white px-3 py-1.5 text-xs font-semibold cursor-pointer">
                                {{ $n->url ? 'Buka' : 'Tandai Dibaca' }}
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
            <div class="mt-4">{{ $notifikasis->links() }}</div>
        @endif
    </x-card>
</x-layouts.app>
