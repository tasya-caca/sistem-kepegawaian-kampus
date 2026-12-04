<x-layouts.app title="Pengumuman Internal" :breadcrumbs="[['label' => 'Admin SDM'], ['label' => 'Pengumuman']]">
    <div class="mb-5">
        <h1 class="text-xl font-bold text-[#1A1A1A]">Manajemen Pengumuman Internal Kampus</h1>
        <p class="text-xs text-gray-500 mt-1">Pengumuman yang diterbitkan akan tampil di dashboard seluruh pegawai dan dikirimkan sebagai notifikasi.</p>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <x-card title="Terbitkan Pengumuman Baru" class="lg:col-span-1">
            <form action="{{ route('pengumuman.store') }}" method="POST" class="space-y-3.5">
                @csrf
                <div>
                    <label class="block text-xs font-semibold mb-1">Judul *</label>
                    <input type="text" name="judul" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="block text-xs font-semibold mb-1">Kategori</label>
                        <select name="kategori" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                            <option value="umum">Umum</option>
                            <option value="akademik">Akademik</option>
                            <option value="sdm">SDM</option>
                            <option value="keuangan">Keuangan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold mb-1">Prioritas</label>
                        <select name="prioritas" class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                            <option value="normal">Normal</option>
                            <option value="penting">Penting</option>
                            <option value="mendesak">Mendesak</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Tanggal Terbit</label>
                    <input type="date" name="tanggal_terbit" value="{{ date('Y-m-d') }}" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Isi Pengumuman *</label>
                    <textarea name="isi" rows="4" required class="w-full rounded-xl border border-gray-300 px-3 py-2 text-sm"></textarea>
                </div>
                <button type="submit" class="w-full rounded-xl bg-[#FFD500] hover:bg-[#E6C000] text-[#1A1A1A] font-bold py-2.5 text-sm cursor-pointer">
                    Terbitkan & Kirim Notifikasi
                </button>
            </form>
        </x-card>

        <x-card title="Daftar Pengumuman ({{ $pengumumans->total() }})" class="lg:col-span-2">
            <div class="space-y-3">
                @foreach($pengumumans as $p)
                    <div class="rounded-xl border border-gray-200 p-4 flex justify-between gap-3 bg-[#F5F6F8]">
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <x-badge :type="$p->prioritas === 'mendesak' ? 'danger' : ($p->prioritas === 'penting' ? 'warning' : 'info')">{{ strtoupper($p->prioritas) }}</x-badge>
                                <span class="text-xs text-gray-500">{{ $p->tanggal_terbit->translatedFormat('d M Y') }} &middot; {{ ucfirst($p->kategori) }}</span>
                            </div>
                            <h3 class="font-bold text-sm text-[#1A1A1A]">{{ $p->judul }}</h3>
                            <p class="text-xs text-gray-600 mt-1">{{ $p->isi }}</p>
                        </div>
                        <form action="{{ route('pengumuman.destroy', $p->id) }}" method="POST" onsubmit="return confirm('Hapus pengumuman ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-rose-600 font-semibold hover:underline cursor-pointer">Hapus</button>
                        </form>
                    </div>
                @endforeach
            </div>
            <div class="mt-4">{{ $pengumumans->links() }}</div>
        </x-card>
    </div>
</x-layouts.app>
