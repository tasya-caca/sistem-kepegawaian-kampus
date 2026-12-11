<x-layouts.app title="Pengaturan Sistem & Backup" :breadcrumbs="[['label' => 'Super Admin (BMSI)'], ['label' => 'Pengaturan & Backup']]">
    <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-[#1F082E]">Pengaturan Sistem & Backup Database</h1>
            <p class="text-xs text-gray-500 mt-1">Konfigurasi jam kerja, toleransi keterlambatan, identitas institusi, dan pencadangan basis data.</p>
        </div>
        <a href="{{ route('superadmin.backup') }}" class="rounded-xl bg-[#29093C] hover:bg-[#1F082E] text-[#FDE047] font-bold px-4 py-2.5 text-sm">
            Unduh Backup Database (.SQL)
        </a>
    </div>

    <x-card title="Parameter Operasional SIMPEG">
        <form action="{{ route('superadmin.pengaturan.update') }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($pengaturans as $p)
                    <div>
                        <label class="block text-xs font-semibold mb-1">{{ $p->label ?? $p->kunci }} <span class="text-gray-400 font-mono">({{ $p->grup }})</span></label>
                        <input type="text" name="settings[{{ $p->kunci }}]" value="{{ $p->nilai }}"
                               class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm focus:border-[#43125F] focus:outline-none">
                    </div>
                @endforeach
            </div>
            <button type="submit" class="rounded-xl bg-[#43125F] hover:bg-[#340D4B] text-white font-bold px-6 py-2.5 text-sm cursor-pointer">
                Simpan Pengaturan
            </button>
        </form>
    </x-card>
</x-layouts.app>
